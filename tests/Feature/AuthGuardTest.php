<?php

namespace Tests\Feature;

use App\Models\AuthGuardEvent;
use App\Models\AuthGuardKey;
use App\Models\AuthGuardManifest;
use App\Models\AuthGuardServerToken;
use App\Models\AuthGuardSetting;
use App\Models\AuthGuardTicket;
use App\Models\Instance;
use App\Models\MicrosoftPlayer;
use App\Models\OptionsGeneral;
use App\Models\OptionsSecurity;
use App\Models\OptionsWhitelist;
use App\Models\PanelAdminRole;
use App\Models\PanelRole;
use App\Models\PlayerApiToken;
use App\Models\User;
use App\Services\AuthGuardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class AuthGuardTest extends TestCase
{
    use RefreshDatabase;

    private Instance $instance;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        OptionsGeneral::query()->create([
            'mods_enabled' => true,
            'file_verification' => true,
            'embedded_java' => true,
            'game_folder_name' => 'centralcorp',
            'auth_mode' => 'both',
            'azuriom_url' => 'https://site.example.test',
        ]);

        OptionsSecurity::query()->create([
            'maintenance' => false,
            'maintenance_message' => 'Maintenance active',
            'maintenance_bypass_roles' => [],
            'maintenance_bypass_users' => [],
            'whitelist' => false,
            'player_api_enabled' => false,
        ]);

        $this->instance = Instance::query()->create([
            'slug' => 'survival',
            'name' => 'Survival',
            'is_default' => true,
            'is_enabled' => true,
            'position' => 0,
            'minecraft_version' => '1.20.1',
            'loader_type' => 'fabric',
            'loader_activation' => true,
            'auth_guard_mode' => 'inherit',
        ]);

        AuthGuardSetting::setMany([
            'enabled' => true,
            'default_mode' => 'strict',
            'ticket_ttl_seconds' => 60,
            'min_launcher_version' => null,
            'enforce_build_manifest' => false,
            'bind_ip' => false,
            'allow_offline_fallback' => true,
            'event_retention_days' => 30,
            'github_repo' => 'CentralCorp/CentralCorp-Launcher',
        ]);
    }

    public function test_jwks_auto_generates_key_returns_etag_and_supports_304(): void
    {
        $res = $this->getJson('/utils/auth-guard/jwks');
        $res->assertOk()
            ->assertJsonPath('version', 1)
            ->assertJsonCount(1, 'keys')
            ->assertJsonPath('keys.0.kty', 'OKP')
            ->assertJsonPath('keys.0.crv', 'Ed25519')
            ->assertJsonPath('keys.0.alg', 'EdDSA')
            ->assertJsonPath('keys.0.use', 'sig')
            ->assertJsonPath('keys.0.status', 'active');

        $etag = $res->headers->get('ETag');
        $this->assertNotEmpty($etag);

        $key = AuthGuardKey::firstOrFail();
        $rawPk = AuthGuardService::base64UrlDecode($key->public_key);
        $this->assertSame(32, strlen((string) $rawPk));
        $this->assertSame(substr(hash('sha256', (string) $rawPk), 0, 16), $key->kid);
        $this->assertSame($key->kid, $res->json('keys.0.kid'));
        $this->assertSame($key->public_key, $res->json('keys.0.x'));

        $this->withHeaders(['If-None-Match' => $etag])
            ->getJson('/utils/auth-guard/jwks')
            ->assertStatus(304);
    }

    public function test_discovery_block_is_exposed_in_utils_api_with_instance_overrides(): void
    {
        Instance::query()->create([
            'slug' => 'creative',
            'name' => 'Creative',
            'is_default' => false,
            'is_enabled' => true,
            'position' => 1,
            'minecraft_version' => '1.20.1',
            'loader_type' => 'vanilla',
            'loader_activation' => false,
            'auth_guard_mode' => 'off',
        ]);

        $res = $this->getJson('/utils/api')->assertOk();
        $res->assertJsonPath('auth_guard.enabled', true)
            ->assertJsonPath('auth_guard.mode', 'strict')
            ->assertJsonPath('auth_guard.enforce_build_manifest', false);
        $this->assertStringEndsWith('/utils/auth-guard/jwks', (string) $res->json('auth_guard.jwks_url'));
        $this->assertStringEndsWith('/utils/auth-guard/ticket', (string) $res->json('auth_guard.ticket_url'));

        $instances = collect($res->json('instances'));
        $this->assertSame('strict', $instances->firstWhere('slug', 'survival')['auth_guard']['mode']);
        $this->assertSame('off', $instances->firstWhere('slug', 'creative')['auth_guard']['mode']);
        $this->assertFalse($instances->firstWhere('slug', 'creative')['auth_guard']['enabled']);
    }

    public function test_azuriom_ticket_issuance_signature_and_single_use_verify_with_proof(): void
    {
        Http::fake([
            'https://site.example.test/api/auth/verify' => Http::response([
                'id' => 42,
                'uuid' => '550e8400e29b41d4a716446655440000',
                'username' => 'AzPlayer',
                'banned' => false,
                'role' => ['name' => 'Member'],
            ], 200),
            'https://api.mojang.com/users/profiles/minecraft/*' => Http::response('', 204),
        ]);

        $issueRes = $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'azuriom',
            'access_token' => 'az_valid_tok',
            'instance' => 'survival',
            'launcher_version' => '2.5.1',
            'binary_hash' => str_repeat('a', 64),
        ])->assertOk();

        $ticket = (string) $issueRes->json('ticket');
        $jti = (string) $issueRes->json('jti');
        $this->assertStringStartsWith('ccag1.', $ticket);

        // Independently verify Ed25519 detached signature via ext-sodium & JWKS
        $parts = explode('.', $ticket);
        $this->assertCount(3, $parts);
        $payload = json_decode((string) AuthGuardService::base64UrlDecode($parts[1]), true);
        $sig = AuthGuardService::base64UrlDecode($parts[2]);
        $jwks = $this->getJson('/utils/auth-guard/jwks')->json('keys.0');
        $pk = AuthGuardService::base64UrlDecode($jwks['x']);

        $this->assertTrue(sodium_crypto_sign_verify_detached((string) $sig, 'ccag1.' . $parts[1], (string) $pk));
        $this->assertSame(1, $payload['v']);
        $this->assertSame($jti, $payload['jti']);
        $this->assertSame('550e8400-e29b-41d4-a716-446655440000', $payload['sub']);
        $this->assertSame('AzPlayer', $payload['name']);
        $this->assertSame('azuriom', $payload['provider']);
        $this->assertSame('survival', $payload['instance']);
        $this->assertSame('2.5.1', $payload['lver']);
        $this->assertSame(str_repeat('a', 64), $payload['bhash']);
        $this->assertArrayNotHasKey('ip_hash', $payload);

        $serverTok = AuthGuardServerToken::generateToken('Survival MC', 'survival');
        $nonce = 'server-nonce-123';
        $proof = hash('sha256', $nonce . ':' . $ticket);

        // Bad proof rejected without consuming ticket
        $this->withToken($serverTok['plain_text'])
            ->postJson('/utils/auth-guard/verify', [
                'ticket' => $ticket,
                'instance' => 'survival',
                'username' => 'AzPlayer',
                'nonce' => $nonce,
                'proof' => str_repeat('0', 64),
            ])
            ->assertStatus(403)
            ->assertJsonPath('reason', 'invalid_proof');

        // Valid proof consumes ticket atomically
        $this->withToken($serverTok['plain_text'])
            ->postJson('/utils/auth-guard/verify', [
                'ticket' => $ticket,
                'instance' => 'survival',
                'username' => 'azplayer',
                'nonce' => $nonce,
                'proof' => $proof,
            ])
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('name', 'AzPlayer')
            ->assertJsonPath('provider', 'azuriom');

        // Second use rejected as replay
        $this->withToken($serverTok['plain_text'])
            ->postJson('/utils/auth-guard/verify', [
                'ticket' => $ticket,
                'instance' => 'survival',
                'username' => 'AzPlayer',
            ])
            ->assertStatus(403)
            ->assertJsonPath('reason', 'ticket_replayed');
    }

    public function test_microsoft_ticket_key_rotation_grace_and_revocation(): void
    {
        Http::fake([
            'https://api.minecraftservices.com/minecraft/profile' => Http::response([
                'id' => '123e4567e89b12d3a456426614174000',
                'name' => 'MsHero',
            ], 200),
        ]);

        $issue = $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'microsoft',
            'access_token' => 'ms_ok',
            'instance' => 'survival',
            'launcher_version' => '2.5.0',
        ])->assertOk();

        $oldTicket = (string) $issue->json('ticket');
        $oldKid = (string) $issue->json('kid');

        // Rotate key with 24h grace period
        $service = app(AuthGuardService::class);
        $newKey = $service->rotateKey(24);
        $this->assertNotSame($oldKid, $newKey->kid);

        // JWKS exposes both active and grace keys
        $jwks = $this->getJson('/utils/auth-guard/jwks')->assertOk();
        $this->assertCount(2, $jwks->json('keys'));

        // Old ticket signed by grace key still verifies when uuid matches
        $serverTok = AuthGuardServerToken::generateToken('Wildcard Server', null);
        $this->withToken($serverTok['plain_text'])
            ->postJson('/utils/auth-guard/verify', [
                'ticket' => $oldTicket,
                'instance' => 'survival',
                'username' => 'MsHero',
                'uuid' => '00000000-0000-0000-0000-000000000000',
            ])
            ->assertStatus(403)
            ->assertJsonPath('reason', 'uuid_mismatch');

        $this->withToken($serverTok['plain_text'])
            ->postJson('/utils/auth-guard/verify', [
                'ticket' => $oldTicket,
                'instance' => 'survival',
                'username' => 'MsHero',
                'uuid' => '123e4567-e89b-12d3-a456-426614174000',
            ])
            ->assertOk()
            ->assertJsonPath('valid', true);

        // Issue another ticket on new active key, then revoke that key -> verify fails with key_revoked
        $issue2 = $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'microsoft',
            'access_token' => 'ms_ok',
            'instance' => 'survival',
            'launcher_version' => '2.5.0',
        ])->assertOk();

        $service->revokeKey($newKey);

        $this->withToken($serverTok['plain_text'])
            ->postJson('/utils/auth-guard/verify', [
                'ticket' => $issue2->json('ticket'),
                'instance' => 'survival',
                'username' => 'MsHero',
                'uuid' => '123e4567-e89b-12d3-a456-426614174000',
            ])
            ->assertStatus(403)
            ->assertJsonPath('reason', 'key_revoked');
    }

    public function test_issue_policies_ban_maintenance_whitelist_version_and_manifest(): void
    {
        $role = PanelRole::query()->create([
            'name' => 'Staff',
            'color' => '#00ff00',
            'power' => 50,
            'is_default' => false,
            'bypass_maintenance' => true,
        ]);

        MicrosoftPlayer::query()->create([
            'uuid' => 'abcdef0123456789abcdef0123456789',
            'username' => 'BannedGuy',
            'is_banned' => true,
            'ban_reason' => 'Cheats',
        ]);

        MicrosoftPlayer::query()->create([
            'uuid' => '11111111222233334444555555555555',
            'username' => 'StaffGuy',
            'role_id' => $role->id,
            'is_banned' => false,
        ]);

        Http::fake([
            'https://api.minecraftservices.com/minecraft/profile' => function ($request) {
                $auth = $request->header('Authorization')[0] ?? '';

                return match ($auth) {
                    'Bearer banned' => Http::response(['id' => 'abcdef0123456789abcdef0123456789', 'name' => 'BannedGuy'], 200),
                    'Bearer staff' => Http::response(['id' => '11111111222233334444555555555555', 'name' => 'StaffGuy'], 200),
                    'Bearer player' => Http::response(['id' => '99999999888877776666555555555555', 'name' => 'NormalPlayer'], 200),
                    default => Http::response(['error' => 'Unauthorized'], 401),
                };
            },
        ]);

        // Invalid token
        $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'microsoft',
            'access_token' => 'nope',
            'instance' => 'survival',
        ])->assertStatus(401)->assertJsonPath('reason', 'invalid_token');

        // Banned player
        $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'microsoft',
            'access_token' => 'banned',
            'instance' => 'survival',
        ])->assertStatus(403)->assertJsonPath('reason', 'user_banned');

        // Maintenance blocks normal player, allows staff bypass
        OptionsSecurity::first()->update(['maintenance' => true]);
        $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'microsoft',
            'access_token' => 'player',
            'instance' => 'survival',
        ])->assertStatus(403)->assertJsonPath('reason', 'maintenance');

        $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'microsoft',
            'access_token' => 'staff',
            'instance' => 'survival',
        ])->assertOk();
        OptionsSecurity::first()->update(['maintenance' => false]);

        // Whitelist enforced
        $this->instance->update(['whitelist_activate' => true]);
        $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'microsoft',
            'access_token' => 'player',
            'instance' => 'survival',
        ])->assertStatus(403)->assertJsonPath('reason', 'not_whitelisted');

        OptionsWhitelist::query()->create(['instance_id' => $this->instance->id, 'users' => 'NormalPlayer']);
        $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'microsoft',
            'access_token' => 'player',
            'instance' => 'survival',
        ])->assertOk();

        // Min launcher version & build manifest enforcement
        $goodHash = hash('sha256', 'official-launcher-binary');
        AuthGuardSetting::setMany([
            'min_launcher_version' => '2.5.0',
            'enforce_build_manifest' => true,
        ]);
        AuthGuardManifest::query()->create([
            'version' => '2.5.0',
            'platform' => 'linux-x64',
            'binary_hash' => $goodHash,
            'is_active' => true,
        ]);

        $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'microsoft',
            'access_token' => 'player',
            'instance' => 'survival',
            'launcher_version' => '2.4.9',
            'binary_hash' => $goodHash,
            'platform' => 'linux-x64',
        ])->assertStatus(403)->assertJsonPath('reason', 'launcher_outdated');

        $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'microsoft',
            'access_token' => 'player',
            'instance' => 'survival',
            'launcher_version' => '2.5.0',
            'binary_hash' => str_repeat('b', 64),
            'platform' => 'linux-x64',
        ])->assertStatus(403)->assertJsonPath('reason', 'invalid_build_manifest');

        $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'microsoft',
            'access_token' => 'player',
            'instance' => 'survival',
            'launcher_version' => '2.5.0',
            'binary_hash' => $goodHash,
            'platform' => 'linux-x64',
        ])->assertOk();
    }

    public function test_verify_enforces_token_auth_scope_bind_ip_expiry_tamper_and_revocation(): void
    {
        AuthGuardSetting::setMany(['bind_ip' => true]);

        Http::fake([
            'https://site.example.test/api/auth/verify' => Http::response([
                'uuid' => '550e8400-e29b-41d4-a716-446655440000',
                'username' => 'IpUser',
                'banned' => false,
            ], 200),
            'https://api.mojang.com/users/profiles/minecraft/*' => Http::response('', 204),
        ]);

        $issue = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->postJson('/utils/auth-guard/ticket', [
                'provider' => 'azuriom',
                'access_token' => 'tok',
                'instance' => 'survival',
                'launcher_version' => '2.5.0',
            ])->assertOk();

        $ticket = (string) $issue->json('ticket');
        $jti = (string) $issue->json('jti');

        // Missing & invalid server token -> 401
        $this->postJson('/utils/auth-guard/verify', ['ticket' => $ticket, 'username' => 'IpUser'])->assertStatus(401);
        $this->withToken('bad_token')->postJson('/utils/auth-guard/verify', ['ticket' => $ticket, 'username' => 'IpUser'])->assertStatus(401);

        // Revoked server token -> 401
        $revokedTok = AuthGuardServerToken::generateToken('Old', 'survival');
        $revokedTok['token']->update(['revoked_at' => now()]);
        $this->withToken($revokedTok['plain_text'])
            ->postJson('/utils/auth-guard/verify', ['ticket' => $ticket, 'username' => 'IpUser'])
            ->assertStatus(401);

        // Wrong-instance token scope -> 403
        $otherScopeTok = AuthGuardServerToken::generateToken('Other', 'creative');
        $this->withToken($otherScopeTok['plain_text'])
            ->postJson('/utils/auth-guard/verify', ['ticket' => $ticket, 'instance' => 'survival', 'username' => 'IpUser'])
            ->assertStatus(403)
            ->assertJsonPath('reason', 'token_scope_mismatch');

        $goodTok = AuthGuardServerToken::generateToken('Survival', 'survival');

        // Wrong instance & wrong username & tampered signature
        $this->withToken($goodTok['plain_text'])
            ->postJson('/utils/auth-guard/verify', ['ticket' => $ticket, 'instance' => 'creative', 'username' => 'IpUser', 'client_ip' => '203.0.113.10'])
            ->assertStatus(403)
            ->assertJsonPath('reason', 'token_scope_mismatch');

        $this->withToken($goodTok['plain_text'])
            ->postJson('/utils/auth-guard/verify', ['ticket' => $ticket, 'instance' => 'survival', 'username' => 'SomeoneElse', 'client_ip' => '203.0.113.10'])
            ->assertStatus(403)
            ->assertJsonPath('reason', 'username_mismatch');

        $parts = explode('.', $ticket);
        $tampered = $parts[0] . '.' . $parts[1] . '.' . AuthGuardService::base64UrlEncode(str_repeat("\x01", 64));
        $this->withToken($goodTok['plain_text'])
            ->postJson('/utils/auth-guard/verify', ['ticket' => $tampered, 'instance' => 'survival', 'username' => 'IpUser', 'client_ip' => '203.0.113.10'])
            ->assertStatus(403)
            ->assertJsonPath('reason', 'invalid_signature');

        // bind_ip mismatch denied
        $this->withToken($goodTok['plain_text'])
            ->postJson('/utils/auth-guard/verify', ['ticket' => $ticket, 'instance' => 'survival', 'username' => 'IpUser', 'client_ip' => '198.51.100.77'])
            ->assertStatus(403)
            ->assertJsonPath('reason', 'ip_mismatch');

        // Expired ticket denied
        $this->travel(120)->seconds();
        $this->withToken($goodTok['plain_text'])
            ->postJson('/utils/auth-guard/verify', ['ticket' => $ticket, 'instance' => 'survival', 'username' => 'IpUser', 'client_ip' => '203.0.113.10'])
            ->assertStatus(403)
            ->assertJsonPath('reason', 'ticket_expired');

        // Fresh ticket revoked by jti denied
        $this->travelBack();
        $issue2 = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->postJson('/utils/auth-guard/ticket', [
                'provider' => 'azuriom',
                'access_token' => 'tok',
                'instance' => 'survival',
                'launcher_version' => '2.5.0',
            ])->assertOk();
        $jti2 = (string) $issue2->json('jti');
        app(AuthGuardService::class)->revokeJti($jti2);

        $this->withToken($goodTok['plain_text'])
            ->postJson('/utils/auth-guard/verify', ['ticket' => $issue2->json('ticket'), 'instance' => 'survival', 'username' => 'IpUser', 'client_ip' => '203.0.113.10'])
            ->assertStatus(403)
            ->assertJsonPath('reason', 'ticket_revoked');

        // Also ensure original ticket passes when IP matches and not expired
        $this->withToken($goodTok['plain_text'])
            ->postJson('/utils/auth-guard/verify', ['ticket' => $ticket, 'instance' => 'survival', 'username' => 'IpUser', 'client_ip' => '203.0.113.10'])
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('jti', $jti);
    }

    public function test_ci_manifest_sync_api_and_ssrf_protection(): void
    {
        // player_api_enabled is false, CI webhook still works independently
        $wrongAbility = PlayerApiToken::generateToken('BanBot', [PlayerApiToken::ABILITY_BAN]);
        $this->withToken($wrongAbility['plain_text'])
            ->postJson('/api/v1/auth-guard/manifests', [])
            ->assertStatus(403);

        $ciTok = PlayerApiToken::generateToken('GitHub Actions', [PlayerApiToken::ABILITY_AUTH_GUARD_MANIFESTS]);
        $hashWin = hash('sha256', 'win-build');
        $hashLin = hash('sha256', 'lin-build');

        $this->withToken($ciTok['plain_text'])
            ->postJson('/api/v1/auth-guard/manifests', [
                'version' => '2.6.0',
                'commit_sha' => 'deadbeef',
                'artifacts' => [
                    ['platform' => 'windows-x64', 'sha256' => $hashWin],
                    ['platform' => 'linux-x64', 'binary_hash' => $hashLin],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('synced', 2);

        $this->assertDatabaseHas('auth_guard_manifests', ['version' => '2.6.0', 'platform' => 'windows-x64', 'binary_hash' => $hashWin]);
        $this->assertDatabaseHas('auth_guard_manifests', ['version' => '2.6.0', 'platform' => 'linux-x64', 'binary_hash' => $hashLin]);

        // SSRF protection checks
        foreach ([
            'http://example.com/manifest.json',
            'https://localhost/manifest.json',
            'https://127.0.0.1/manifest.json',
            'https://169.254.169.254/latest/meta-data',
        ] as $unsafeUrl) {
            try {
                AuthGuardService::validatePublicHttpsUrl($unsafeUrl);
                $this->fail("Expected SSRF rejection for {$unsafeUrl}");
            } catch (RuntimeException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_admin_ui_rbac_and_mutations(): void
    {
        $unprivileged = User::factory()->create(['is_admin' => false]);
        $this->actingAs($unprivileged)->get('/admin/auth-guard')->assertForbidden();

        $role = PanelAdminRole::query()->create([
            'name' => 'Security Lead',
            'slug' => 'security-lead',
            'permissions' => ['auth_guard.manage'],
            'is_system' => false,
        ]);
        $scopedUser = User::factory()->create(['is_admin' => false, 'panel_role_id' => $role->id]);

        foreach (['settings', 'keys', 'tokens', 'manifests', 'events'] as $tab) {
            $this->actingAs($scopedUser)->get('/admin/auth-guard?tab=' . $tab)->assertOk();
        }

        $this->assertTrue(AuthGuardSetting::allTyped()['block_azuriom_microsoft_username_collision']);

        $this->actingAs($scopedUser)->post('/admin/auth-guard/settings', [
            'enabled' => '1',
            'default_mode' => 'permissive',
            'ticket_ttl_seconds' => 90,
            'min_launcher_version' => '2.5.0',
            'block_azuriom_microsoft_username_collision' => '0',
            'event_retention_days' => 14,
            'github_repo' => 'CentralCorp/CentralCorp-Launcher',
        ])->assertRedirect(route('admin.auth-guard', ['tab' => 'settings']));

        $this->assertSame('permissive', AuthGuardSetting::allTyped()['default_mode']);
        $this->assertFalse(AuthGuardSetting::allTyped()['block_azuriom_microsoft_username_collision']);

        $this->actingAs($scopedUser)->post('/admin/auth-guard/keys/rotate', ['grace_hours' => 12])
            ->assertRedirect(route('admin.auth-guard', ['tab' => 'keys']));

        $this->actingAs($scopedUser)->post('/admin/auth-guard/tokens', [
            'name' => 'Prod Server',
            'instance_slug' => 'survival',
        ])->assertRedirect(route('admin.auth-guard', ['tab' => 'tokens']))
            ->assertSessionHas('new_ag_server_token');

        $this->actingAs($scopedUser)->post('/admin/auth-guard/manifests', [
            'version' => '2.5.0',
            'platform' => 'windows-x64',
            'binary_hash' => hash('sha256', 'admin-added'),
        ])->assertRedirect(route('admin.auth-guard', ['tab' => 'manifests']));

        $this->assertDatabaseHas('auth_guard_events', ['event' => AuthGuardEvent::EVENT_KEY_ROTATED]);
        $this->assertDatabaseHas('auth_guard_server_tokens', ['name' => 'Prod Server', 'instance_slug' => 'survival']);
        $this->assertDatabaseHas('auth_guard_manifests', ['version' => '2.5.0', 'platform' => 'windows-x64']);
    }

    public function test_test_vector_helper_self_verifies(): void
    {
        $vec = AuthGuardService::generateTestVector();
        $parts = explode('.', $vec['ticket']);
        $pk = AuthGuardService::base64UrlDecode($vec['public_key_b64u']);
        $sig = AuthGuardService::base64UrlDecode($parts[2]);

        $this->assertTrue(sodium_crypto_sign_verify_detached((string) $sig, 'ccag1.' . $parts[1], (string) $pk));
        $this->assertSame(hash('sha256', $vec['nonce'] . ':' . $vec['ticket']), $vec['proof']);
    }

    public function test_hybrid_azuriom_denies_mojang_reserved_username_and_caches_result(): void
    {
        $mojangCalls = 0;
        Http::fake([
            'https://site.example.test/api/auth/verify' => Http::response([
                'uuid' => '550e8400-e29b-41d4-a716-446655440000',
                'username' => 'Notch',
                'banned' => false,
            ], 200),
            'https://api.mojang.com/users/profiles/minecraft/Notch' => function () use (&$mojangCalls) {
                $mojangCalls++;

                return Http::response([
                    'id' => '069a79f444e94726a5befca90e38aaf5',
                    'name' => 'Notch',
                ], 200);
            },
        ]);

        $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'azuriom',
            'access_token' => 'az_tok',
            'instance' => 'survival',
            'launcher_version' => '2.5.0',
        ])
            ->assertStatus(403)
            ->assertJsonPath('reason', 'username_reserved_microsoft')
            ->assertJsonPath('message', 'This username belongs to an official Microsoft account. Please sign in with Microsoft or choose another username.');

        // Second request must hit Laravel cache instead of Mojang API
        $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'azuriom',
            'access_token' => 'az_tok',
            'instance' => 'survival',
            'launcher_version' => '2.5.0',
        ])
            ->assertStatus(403)
            ->assertJsonPath('reason', 'username_reserved_microsoft');

        $this->assertSame(1, $mojangCalls);
    }

    public function test_hybrid_azuriom_denies_local_microsoft_player_without_calling_mojang(): void
    {
        MicrosoftPlayer::query()->create([
            'uuid' => '11111111222233334444555555555555',
            'username' => 'RealMsOwner',
            'is_banned' => false,
        ]);

        $mojangCalls = 0;
        Http::fake([
            'https://site.example.test/api/auth/verify' => Http::response([
                'uuid' => '550e8400-e29b-41d4-a716-446655440000',
                'username' => 'realmsowner',
                'banned' => false,
            ], 200),
            'https://api.mojang.com/*' => function () use (&$mojangCalls) {
                $mojangCalls++;

                return Http::response('', 204);
            },
        ]);

        $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'azuriom',
            'access_token' => 'az_tok',
            'instance' => 'survival',
            'launcher_version' => '2.5.0',
        ])
            ->assertStatus(403)
            ->assertJsonPath('reason', 'username_reserved_microsoft')
            ->assertJsonPath('message', 'This username belongs to an official Microsoft account. Please sign in with Microsoft or choose another username.');

        $this->assertSame(0, $mojangCalls);
    }

    public function test_hybrid_azuriom_allows_free_username_from_mojang_204_and_404_and_caches(): void
    {
        $calls204 = 0;
        $calls404 = 0;
        Http::fake([
            'https://site.example.test/api/auth/verify' => function ($request) {
                $tok = $request['access_token'] ?? '';

                return Http::response([
                    'uuid' => '550e8400-e29b-41d4-a716-446655440000',
                    'username' => $tok === 'tok_404' ? 'FreeUser404' : 'FreeUser204',
                    'banned' => false,
                ], 200);
            },
            'https://api.mojang.com/users/profiles/minecraft/FreeUser204' => function () use (&$calls204) {
                $calls204++;

                return Http::response('', 204);
            },
            'https://api.mojang.com/users/profiles/minecraft/FreeUser404' => function () use (&$calls404) {
                $calls404++;

                return Http::response(['errorMessage' => 'Not found'], 404);
            },
        ]);

        $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'azuriom',
            'access_token' => 'tok_204',
            'instance' => 'survival',
            'launcher_version' => '2.5.0',
        ])->assertOk();

        // Cached free result must not hit Mojang again
        $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'azuriom',
            'access_token' => 'tok_204',
            'instance' => 'survival',
            'launcher_version' => '2.5.0',
        ])->assertOk();

        $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'azuriom',
            'access_token' => 'tok_404',
            'instance' => 'survival',
            'launcher_version' => '2.5.0',
        ])->assertOk();

        $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'azuriom',
            'access_token' => 'tok_404',
            'instance' => 'survival',
            'launcher_version' => '2.5.0',
        ])->assertOk();

        $this->assertSame(1, $calls204);
        $this->assertSame(1, $calls404);
    }

    public function test_hybrid_azuriom_fails_open_on_mojang_503_and_timeout_without_caching(): void
    {
        $outageCalls = 0;
        Http::fake([
            'https://site.example.test/api/auth/verify' => function ($request) {
                $tok = $request['access_token'] ?? '';

                return Http::response([
                    'uuid' => '550e8400-e29b-41d4-a716-446655440000',
                    'username' => $tok === 'tok_timeout' ? 'TimeoutUser' : 'OutageUser',
                    'banned' => false,
                ], 200);
            },
            'https://api.mojang.com/users/profiles/minecraft/OutageUser' => function () use (&$outageCalls) {
                $outageCalls++;
                if ($outageCalls === 1) {
                    return Http::response(['error' => 'Service Unavailable'], 503);
                }

                return Http::response([
                    'id' => '069a79f444e94726a5befca90e38aaf5',
                    'name' => 'OutageUser',
                ], 200);
            },
            'https://api.mojang.com/users/profiles/minecraft/TimeoutUser' => function () {
                throw new ConnectionException('Connection timed out');
            },
        ]);

        // 503 fails open
        $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'azuriom',
            'access_token' => 'tok_503',
            'instance' => 'survival',
            'launcher_version' => '2.5.0',
        ])->assertOk();

        // 503 must NOT have been cached, so next call re-hits Mojang and denies
        $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'azuriom',
            'access_token' => 'tok_503',
            'instance' => 'survival',
            'launcher_version' => '2.5.0',
        ])->assertStatus(403)->assertJsonPath('reason', 'username_reserved_microsoft');

        $this->assertSame(2, $outageCalls);

        // Network timeout fails open
        $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'azuriom',
            'access_token' => 'tok_timeout',
            'instance' => 'survival',
            'launcher_version' => '2.5.0',
        ])->assertOk();

        $this->assertNull(Cache::get('auth_guard:mojang_username:timeoutuser'));
    }

    public function test_hybrid_azuriom_allows_when_toggle_disabled_or_non_hybrid_mode(): void
    {
        $mojangCalls = 0;
        Http::fake([
            'https://site.example.test/api/auth/verify' => Http::response([
                'uuid' => '550e8400-e29b-41d4-a716-446655440000',
                'username' => 'Notch',
                'banned' => false,
            ], 200),
            'https://api.mojang.com/*' => function () use (&$mojangCalls) {
                $mojangCalls++;

                return Http::response([
                    'id' => '069a79f444e94726a5befca90e38aaf5',
                    'name' => 'Notch',
                ], 200);
            },
        ]);

        // Hybrid mode with toggle OFF
        AuthGuardSetting::setMany(['block_azuriom_microsoft_username_collision' => false]);
        $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'azuriom',
            'access_token' => 'az_tok',
            'instance' => 'survival',
            'launcher_version' => '2.5.0',
        ])->assertOk();

        // Non-hybrid (azuriom-only) mode even with toggle ON
        AuthGuardSetting::setMany(['block_azuriom_microsoft_username_collision' => true]);
        OptionsGeneral::first()->update(['auth_mode' => 'azuriom']);
        $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'azuriom',
            'access_token' => 'az_tok',
            'instance' => 'survival',
            'launcher_version' => '2.5.0',
        ])->assertOk();

        $this->assertSame(0, $mojangCalls);
    }

    public function test_microsoft_ticket_accepts_empty_and_offline_uuid_in_hybrid_mode(): void
    {
        Http::fake([
            'https://api.minecraftservices.com/minecraft/profile' => Http::response([
                'id' => '123e4567e89b12d3a456426614174000',
                'name' => 'Riptiaz_off',
            ], 200),
        ]);

        $serverTok = AuthGuardServerToken::generateToken('Hybrid Server', null);
        OptionsGeneral::first()->update(['auth_mode' => 'both']);

        // Empty UUID (Forge/Fabric online-mode=false GameProfile.id=<null>) succeeds in hybrid mode
        $ticket1 = (string) $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'microsoft',
            'access_token' => 'ms_ok',
            'instance' => 'survival',
            'launcher_version' => '2.5.0',
        ])->assertOk()->json('ticket');

        $this->withToken($serverTok['plain_text'])
            ->postJson('/utils/auth-guard/verify', [
                'ticket' => $ticket1,
                'instance' => 'survival',
                'username' => 'Riptiaz_off',
                'uuid' => '',
            ])
            ->assertOk()
            ->assertJsonPath('valid', true);

        // Deterministic OfflinePlayer v3 UUID (Paper/Velocity online-mode=false) succeeds in hybrid mode
        $ticket2 = (string) $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'microsoft',
            'access_token' => 'ms_ok',
            'instance' => 'survival',
            'launcher_version' => '2.5.0',
        ])->assertOk()->json('ticket');

        $offlineUuid = AuthGuardService::computeOfflinePlayerUuid('Riptiaz_off');
        $this->withToken($serverTok['plain_text'])
            ->postJson('/utils/auth-guard/verify', [
                'ticket' => $ticket2,
                'instance' => 'survival',
                'username' => 'Riptiaz_off',
                'uuid' => $offlineUuid,
            ])
            ->assertOk()
            ->assertJsonPath('valid', true);

        // Mismatched non-offline UUID is still strictly denied in hybrid mode
        $ticket3 = (string) $this->postJson('/utils/auth-guard/ticket', [
            'provider' => 'microsoft',
            'access_token' => 'ms_ok',
            'instance' => 'survival',
            'launcher_version' => '2.5.0',
        ])->assertOk()->json('ticket');

        $this->withToken($serverTok['plain_text'])
            ->postJson('/utils/auth-guard/verify', [
                'ticket' => $ticket3,
                'instance' => 'survival',
                'username' => 'Riptiaz_off',
                'uuid' => '00000000-0000-0000-0000-000000000000',
            ])
            ->assertStatus(403)
            ->assertJsonPath('reason', 'uuid_mismatch');

        // Pure microsoft-only (online-mode=true) still requires a matching online UUID
        OptionsGeneral::first()->update(['auth_mode' => 'microsoft']);
        $this->withToken($serverTok['plain_text'])
            ->postJson('/utils/auth-guard/verify', [
                'ticket' => $ticket3,
                'instance' => 'survival',
                'username' => 'Riptiaz_off',
                'uuid' => '',
            ])
            ->assertStatus(403)
            ->assertJsonPath('reason', 'uuid_mismatch');
    }
}
