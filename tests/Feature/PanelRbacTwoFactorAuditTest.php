<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\PanelAdminRole;
use App\Models\User;
use App\Support\LauncherLayout;
use App\Support\PanelPermissions;
use App\Support\QrCodeSvg;
use App\Support\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PanelRbacTwoFactorAuditTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(array $attrs = []): User
    {
        $adminRole = PanelPermissions::ensureDefaults();

        return User::factory()->create(array_merge([
            'is_admin' => true,
            'panel_role_id' => $adminRole->id,
            'password' => Hash::make('password123'),
        ], $attrs));
    }

    public function test_default_home_navbar_is_responsive_and_linked_to_sidebar_elements(): void
    {
        $preset = LauncherLayout::defaultPreset();
        $home = collect($preset['elements']['home']);

        $navbar = $home->firstWhere('id', 'home_navbar');
        $this->assertNotNull($navbar);
        $this->assertSame('default', $navbar['layout']['mode']);

        foreach (['player_avatar', 'player_role', 'player_money', 'instance_selector', 'play_button', 'settings_button'] as $id) {
            $item = $home->firstWhere('id', $id);
            $this->assertNotNull($item, "Missing {$id}");
            $this->assertSame('home_navbar', $item['layout']['parent_id'], "{$id} must default to parent_id=home_navbar");
        }
    }

    public function test_totp_service_matches_rfc6238_vectors_and_prevents_replay(): void
    {
        // RFC 6238 SHA-1 test key: "12345678901234567890"
        $secret = TotpService::base32Encode('12345678901234567890');
        $this->assertSame('12345678901234567890', TotpService::base32Decode($secret));

        $vectors = [
            59 => '287082',
            1111111109 => '081804',
            1111111111 => '050471',
            1234567890 => '005924',
            2000000000 => '279037',
        ];

        foreach ($vectors as $ts => $expected6) {
            $slice = intdiv($ts, 30);
            $this->assertSame($expected6, TotpService::getCode($secret, $slice), "RFC 6238 vector failed at ts={$ts}");
            $matched = TotpService::verifyCode($secret, $expected6, 0, $ts);
            $this->assertSame($slice, $matched);
            // Replay check: same slice must be rejected
            $this->assertNull(TotpService::verifyCode($secret, $expected6, 0, $ts, $matched));
        }

        $uri = TotpService::getOtpAuthUri('CentralCorp Panel', 'admin@example.com', $secret);
        $this->assertStringStartsWith('otpauth://totp/', $uri);
        $this->assertStringContainsString('secret=' . $secret, $uri);

        $svg = QrCodeSvg::render($uri, 200, 4);
        $this->assertStringStartsWith('<svg ', $svg);
        $this->assertStringContainsString('fill="#000000"', $svg);
        $this->assertStringContainsString('shape-rendering="crispEdges"', $svg);

        // Verify exact finder pattern corners, timing pattern & v7+ alignment patterns on matrix
        $matrix = QrCodeSvg::encode($uri);
        $size = count($matrix);
        $this->assertGreaterThanOrEqual(21, $size);
        $this->assertTrue($matrix[0][0]);
        $this->assertTrue($matrix[3][3]); // center of top-left finder
        $this->assertTrue($matrix[$size - 8][8]); // ISO dark module
        $this->assertFalse($matrix[1][1]); // inner white ring of finder

        // Timing pattern must strictly alternate across row 6 and col 6
        for ($i = 8; $i < $size - 8; $i++) {
            $this->assertSame($i % 2 === 0, $matrix[6][$i], "Horizontal timing mismatch at {$i}");
            $this->assertSame($i % 2 === 0, $matrix[$i][6], "Vertical timing mismatch at {$i}");
        }

        // For Versions 7-10 (typical otpauth URI length), verify (6, middle) and (middle, 6) alignment patterns exist
        // (off the timing row/col so the test proves the real 5x5 alignment ring was placed!)
        $mid = $size === 53 ? 26 : ($size === 49 ? 24 : 22);
        $this->assertContains($size, [45, 49, 53], 'Expected QR Version 7/8/9-M for standard CentralCorp otpauth URI');
        $this->assertTrue($matrix[4][$mid]);
        $this->assertTrue($matrix[8][$mid]);
        $this->assertFalse($matrix[5][$mid]);
        $this->assertFalse($matrix[7][$mid]);
        $this->assertTrue($matrix[$mid][4]);
        $this->assertTrue($matrix[$mid][8]);
        $this->assertFalse($matrix[$mid][5]);
        $this->assertFalse($matrix[$mid][7]);
    }

    public function test_rbac_permissions_restrict_viewer_and_protect_last_admin(): void
    {
        $admin = $this->createAdmin();
        $viewerRole = PanelAdminRole::query()->where('slug', 'viewer')->firstOrFail();

        $viewer = User::factory()->create([
            'is_admin' => false,
            'panel_role_id' => $viewerRole->id,
        ]);

        // Viewer can access dashboard and profile, but NOT users/roles/audit/config/ui-builder
        $this->actingAs($viewer)->withSession(['two_factor_passed_user_id' => $viewer->id])
            ->get(route('admin.index'))
            ->assertOk();

        $this->actingAs($viewer)->withSession(['two_factor_passed_user_id' => $viewer->id])
            ->get(route('admin.profile'))
            ->assertOk();

        foreach (['admin.users', 'admin.panel-roles', 'admin.audit-logs', 'admin.config', 'admin.ui-builder', 'admin.curseforge'] as $route) {
            $this->actingAs($viewer)->withSession(['two_factor_passed_user_id' => $viewer->id])
                ->get(route($route))
                ->assertForbidden();
        }

        // Verify forbidden accesses were logged
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $viewer->id,
            'action' => 'auth.forbidden',
            'severity' => 'warning',
        ]);

        // Admin cannot delete self or demote last admin
        $this->actingAs($admin)->withSession(['two_factor_passed_user_id' => $admin->id])
            ->delete(route('admin.users.delete', $admin->id))
            ->assertRedirect(route('admin.users'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        $this->actingAs($admin)->withSession(['two_factor_passed_user_id' => $admin->id])
            ->put(route('admin.users.update', $admin->id), [
                'name' => $admin->name,
                'email' => $admin->email,
                'panel_role_id' => $viewerRole->id,
            ])
            ->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->isAdmin());

        // Cannot delete built-in admin role
        $adminRole = PanelAdminRole::query()->where('slug', 'admin')->firstOrFail();
        $this->actingAs($admin)->withSession(['two_factor_passed_user_id' => $admin->id])
            ->delete(route('admin.panel-roles.destroy', $adminRole->id))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('panel_admin_roles', ['id' => $adminRole->id]);
    }

    public function test_panel_role_crud_creates_updates_and_deletes_custom_role(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->withSession(['two_factor_passed_user_id' => $admin->id])
            ->post(route('admin.panel-roles.store'), [
                'name' => 'News Manager',
                'description' => 'Handles news only',
                'color' => '#198754',
                'permissions' => ['dashboard.view', 'news.manage'],
            ])
            ->assertRedirect(route('admin.panel-roles'));

        $role = PanelAdminRole::query()->where('name', 'News Manager')->firstOrFail();
        $this->assertSame(['dashboard.view', 'news.manage'], $role->permissions);

        $this->actingAs($admin)->withSession(['two_factor_passed_user_id' => $admin->id])
            ->put(route('admin.panel-roles.update', $role->id), [
                'name' => 'News & BG',
                'color' => '#0dcaf0',
                'permissions' => ['dashboard.view', 'news.manage', 'bg.manage'],
            ])
            ->assertRedirect(route('admin.panel-roles'));

        $this->assertSame(['dashboard.view', 'news.manage', 'bg.manage'], $role->fresh()->permissions);

        $this->actingAs($admin)->withSession(['two_factor_passed_user_id' => $admin->id])
            ->delete(route('admin.panel-roles.destroy', $role->id))
            ->assertRedirect(route('admin.panel-roles'));

        $this->assertDatabaseMissing('panel_admin_roles', ['id' => $role->id]);
    }

    public function test_two_factor_setup_challenge_recovery_forced_and_admin_reset(): void
    {
        $admin = $this->createAdmin();
        $user = $this->createAdmin(['email' => 'forced@example.com', 'two_factor_required' => true]);

        // Forced user without 2FA is redirected to profile from dashboard
        $this->actingAs($user)->withSession(['two_factor_passed_user_id' => $user->id])
            ->get(route('admin.index'))
            ->assertRedirect(route('admin.profile'));

        // Visiting profile generates QR SVG and stores setup secret in session
        $profileResp = $this->actingAs($user)->withSession(['two_factor_passed_user_id' => $user->id])
            ->get(route('admin.profile'));
        $profileResp->assertOk()->assertSee('<svg ', false);

        $secret = (string) session('two_factor_setup_secret');
        $this->assertNotEmpty($secret);

        // Enabling with valid code returns 8 recovery codes
        $validCode = TotpService::getCode($secret);
        $enableResp = $this->actingAs($user)
            ->post(route('admin.profile.2fa.enable'), ['code' => $validCode]);
        $enableResp->assertRedirect(route('admin.profile'));
        $recoveryCodes = session('new_recovery_codes');
        $this->assertCount(8, $recoveryCodes);
        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());

        // Cannot disable while forced by admin
        $this->actingAs($user)->withSession(['two_factor_passed_user_id' => $user->id])
            ->post(route('admin.profile.2fa.disable'), ['current_password' => 'password123'])
            ->assertSessionHas('error');
        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());

        // Without two_factor_passed_user_id, dashboard redirects to 2FA challenge
        $this->actingAs($user)->withSession(['two_factor_passed_user_id' => null])
            ->get(route('admin.index'))
            ->assertRedirect(route('two-factor.challenge'));

        // Wrong code fails challenge and logs auth.2fa_failed
        $this->actingAs($user)->withSession(['two_factor_passed_user_id' => null])
            ->post(route('two-factor.verify'), ['code' => '000000'])
            ->assertSessionHasErrors('code');
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'auth.2fa_failed']);

        // Valid recovery code passes challenge and decrements remaining recovery codes to 7
        $this->actingAs($user)->withSession(['two_factor_passed_user_id' => null])
            ->post(route('two-factor.verify'), ['code' => $recoveryCodes[0]])
            ->assertRedirect(route('admin.index'));
        $this->assertCount(7, $user->fresh()->two_factor_recovery_codes);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'auth.2fa_recovery_used']);

        // Admin can reset 2FA for locked-out user
        $this->actingAs($admin)->withSession(['two_factor_passed_user_id' => $admin->id])
            ->post(route('admin.users.reset-2fa', $user->id))
            ->assertRedirect(route('admin.users.edit', $user->id));
        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
        $this->assertDatabaseHas('audit_logs', ['action' => 'users.2fa_reset']);
    }

    public function test_audit_logs_viewer_csv_export_and_prune(): void
    {
        $admin = $this->createAdmin();

        AuditLog::query()->create([
            'user_id' => $admin->id,
            'user_name' => $admin->name,
            'user_email' => $admin->email,
            'action' => 'auth.login',
            'severity' => 'success',
            'description' => '=SUM(1,2) suspicious formula',
            'ip_address' => '203.0.113.10',
            'created_at' => now()->subDays(120),
        ]);

        $this->actingAs($admin)->withSession(['two_factor_passed_user_id' => $admin->id])
            ->get(route('admin.audit-logs', ['q' => '203.0.113.10']))
            ->assertOk()
            ->assertSee('203.0.113.10');

        $csv = $this->actingAs($admin)->withSession(['two_factor_passed_user_id' => $admin->id])
            ->get(route('admin.audit-logs.export', ['q' => '203.0.113.10']))
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString("'=SUM(1,2) suspicious formula", $csv);

        $this->actingAs($admin)->withSession(['two_factor_passed_user_id' => $admin->id])
            ->post(route('admin.audit-logs.prune'), ['days' => 90])
            ->assertRedirect(route('admin.audit-logs'));

        $this->assertDatabaseMissing('audit_logs', ['ip_address' => '203.0.113.10']);
    }

    public function test_all_five_locales_have_100_percent_recursive_parity(): void
    {
        $flatten = static function (array $arr, string $p = '') use (&$flatten): array {
            $out = [];
            foreach ($arr as $k => $v) {
                $kp = $p === '' ? (string) $k : "{$p}.{$k}";
                if (is_array($v)) {
                    $out = array_merge($out, $flatten($v, $kp));
                } else {
                    $out[$kp] = (string) $v;
                }
            }
            return $out;
        };

        $en = $flatten(require base_path('lang/en/messages.php'));
        foreach (['fr', 'es', 'de', 'ru'] as $loc) {
            $cur = $flatten(require base_path("lang/{$loc}/messages.php"));
            $this->assertSame([], array_values(array_diff(array_keys($en), array_keys($cur))), "Missing in {$loc}");
            $this->assertSame([], array_values(array_diff(array_keys($cur), array_keys($en))), "Extra in {$loc}");
        }
    }
}
