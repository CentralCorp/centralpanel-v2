<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CdnSyncedFile;
use App\Models\Instance;
use App\Models\OptionsCdn;
use App\Models\PanelAdminRole;
use App\Models\User;
use App\Services\CdnSyncService;
use App\Support\PanelOptions;
use App\Support\PanelPermissions;
use App\Support\R2S3Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CloudflareR2CdnAndAuditEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    private array $requests = [];
    private ?string $tempDir = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->requests = [];
        R2S3Client::fake(function (string $method, string $url, array $headers, ?string $filePath, ?string $rawBody, int $contentLength): array {
            $this->requests[] = [
                'method' => $method,
                'url' => $url,
                'headers' => $headers,
                'file' => $filePath,
                'body' => $rawBody,
                'length' => $contentLength,
            ];

            return [200, ''];
        });
    }

    protected function tearDown(): void
    {
        R2S3Client::fake(null);
        if ($this->tempDir && File::isDirectory($this->tempDir)) {
            File::deleteDirectory($this->tempDir);
        }
        parent::tearDown();
    }

    private function createAdmin(): User
    {
        $role = PanelPermissions::ensureDefaults();

        return User::factory()->create([
            'is_admin' => true,
            'panel_role_id' => $role->id,
            'password' => Hash::make('password123'),
        ]);
    }

    public function test_r2_client_validates_endpoints_signs_sigv4_and_runs_probe(): void
    {
        foreach (['http://r2.example.com', 'https://localhost', 'https://127.0.0.1', 'https://192.168.1.5'] as $bad) {
            try {
                R2S3Client::validateEndpointUrl($bad);
                $this->fail("Expected exception for {$bad}");
            } catch (\RuntimeException) {
                $this->addToAssertionCount(1);
            }
        }

        $client = new R2S3Client('https://acct.r2.cloudflarestorage.com', 'my-bucket', 'AKIA_TEST', 'SECRET_TEST', 'auto', true);
        $headers = $client->signRequest('PUT', 'prod/files/test.jar', 'UNSIGNED-PAYLOAD', ['content-type' => 'application/java-archive'], '20261228T120000Z');
        $joined = implode("\n", $headers);
        $this->assertStringContainsString('Authorization: AWS4-HMAC-SHA256 Credential=AKIA_TEST/20261228/auto/s3/aws4_request', $joined);
        $this->assertStringContainsString('x-amz-date: 20261228T120000Z', $joined);
        $this->assertStringContainsString('x-amz-content-sha256: UNSIGNED-PAYLOAD', $joined);

        $client->testConnection('prod');
        $methods = array_column($this->requests, 'method');
        $this->assertSame(['PUT', 'HEAD', 'DELETE'], $methods);
    }

    public function test_cdn_config_encrypts_secrets_preserves_blank_and_enforces_rbac(): void
    {
        $admin = $this->createAdmin();
        $viewerRole = PanelAdminRole::query()->where('slug', 'viewer')->firstOrFail();
        $viewer = User::factory()->create(['is_admin' => false, 'panel_role_id' => $viewerRole->id]);

        $this->actingAs($viewer)->withSession(['two_factor_passed_user_id' => $viewer->id])
            ->get(route('admin.cdn'))
            ->assertForbidden();

        $this->actingAs($admin)->withSession(['two_factor_passed_user_id' => $admin->id])
            ->post(route('admin.cdn.update'), [
                'enabled' => '1',
                'endpoint' => 'https://acct.r2.cloudflarestorage.com',
                'bucket' => 'cc-bucket',
                'region' => 'auto',
                'access_key' => 'MY_ACCESS_KEY',
                'secret_key' => 'MY_SUPER_SECRET',
                'public_url' => 'https://cdn.example.com',
                'path_prefix' => 'prod',
                'sync_mode' => 'packages_and_files',
                'fallback_to_origin' => '1',
                'use_path_style_endpoint' => '1',
            ])
            ->assertRedirect(route('admin.cdn'));

        $raw = DB::table('options_cdn')->where('id', 1)->first();
        $this->assertNotSame('MY_SUPER_SECRET', $raw->secret_key);
        $this->assertNotSame('MY_ACCESS_KEY', $raw->access_key);

        $cfg = OptionsCdn::current()->fresh();
        $this->assertSame('MY_SUPER_SECRET', $cfg->secret_key);
        $this->assertSame('MY_ACCESS_KEY', $cfg->access_key);

        // Updating with blank secrets preserves existing encrypted keys
        $this->actingAs($admin)->withSession(['two_factor_passed_user_id' => $admin->id])
            ->post(route('admin.cdn.update'), [
                'enabled' => '1',
                'endpoint' => 'https://acct.r2.cloudflarestorage.com',
                'bucket' => 'cc-bucket',
                'region' => 'auto',
                'access_key' => '',
                'secret_key' => '',
                'public_url' => 'https://cdn.example.com',
                'path_prefix' => 'prod',
                'sync_mode' => 'packages_and_files',
                'fallback_to_origin' => '0',
                'use_path_style_endpoint' => '1',
            ])
            ->assertRedirect(route('admin.cdn'));

        $this->assertSame('MY_SUPER_SECRET', OptionsCdn::current()->fresh()->secret_key);
        $this->assertFalse(OptionsCdn::current()->fresh()->fallback_to_origin);
    }

    public function test_differential_sync_manifest_rewrite_fallback_and_orphan_prune(): void
    {
        $admin = $this->createAdmin();
        $instance = Instance::query()->create([
            'name' => 'CDN Test',
            'slug' => 'cdn-test-' . uniqid(),
            'is_enabled' => true,
            'is_default' => true,
        ]);
        $slug = $instance->slug;
        $this->tempDir = $instance->resolvedStoragePath();
        File::makeDirectory($this->tempDir . '/mods', 0775, true);
        File::put($this->tempDir . '/mods/sodium.jar', 'fake-jar-content-1');
        File::put($this->tempDir . '/mods/lithium.jar', 'fake-jar-content-2');

        OptionsCdn::current()->fill([
            'enabled' => true,
            'endpoint' => 'https://acct.r2.cloudflarestorage.com',
            'bucket' => 'cc-bucket',
            'region' => 'auto',
            'access_key' => 'AKIA_TEST',
            'secret_key' => 'SECRET_TEST',
            'public_url' => 'https://cdn.example.com',
            'path_prefix' => 'prod',
            'sync_mode' => 'packages_and_files',
            'fallback_to_origin' => false,
            'use_path_style_endpoint' => true,
            'config_version' => 2,
        ])->save();

        /** @var CdnSyncService $svc */
        $svc = app(CdnSyncService::class);
        $plan1 = $svc->prepareInstance($instance);
        $this->assertGreaterThanOrEqual(3, count($plan1['to_upload'])); // 2 files + >=1 zip package

        // Before sync, with fallback_to_origin = false, manifest omits unsynced files to protect shared host bandwidth
        $manifestBefore = $this->getJson("/utils/instances/{$slug}/files")->assertOk()->json();
        $this->assertSame([], $manifestBefore);

        // Upload everything
        $batchItems = array_map(static fn ($x) => ['kind' => $x['kind'], 'relative_path' => $x['relative_path']], $plan1['to_upload']);
        $up = $svc->uploadBatch($instance, $batchItems);
        $this->assertSame([], $up['errors']);
        $this->assertSame(count($batchItems), $up['uploaded']);

        // Second prepare must report 0 items to upload (diff sync)
        $plan2 = $svc->prepareInstance($instance);
        $this->assertCount(0, $plan2['to_upload']);
        $this->assertCount(0, $plan2['to_delete']);

        // Raw manifest URLs now point to Cloudflare R2
        $manifestAfter = $this->getJson("/utils/instances/{$slug}/files")->assertOk()->json();
        $this->assertCount(2, $manifestAfter);
        foreach ($manifestAfter as $entry) {
            $this->assertStringStartsWith("https://cdn.example.com/prod/files/instance-{$slug}/", $entry['url']);
            $this->assertStringContainsString('?v=', $entry['url']);
        }

        // Packaged manifest ZIP URLs also point to Cloudflare R2
        $pkgManifest = $this->getJson("/utils/instances/{$slug}/files?packages=1")->assertOk()->json();
        $this->assertNotEmpty($pkgManifest['packages']);
        foreach ($pkgManifest['packages'] as $pkg) {
            $this->assertStringStartsWith("https://cdn.example.com/prod/packages/instance-{$slug}/", $pkg['url']);
        }

        // Verify Cache-Control headers sent to R2
        $putHeaders = implode("\n", array_merge(...array_column(
            array_filter($this->requests, static fn ($r) => $r['method'] === 'PUT'),
            'headers'
        )));
        $this->assertStringContainsString('immutable', $putHeaders);
        $this->assertStringContainsString('max-age=604800', $putHeaders);

        // Delete one local file -> becomes orphan -> prune removes from R2 and DB
        File::delete($this->tempDir . '/mods/lithium.jar');
        $plan3 = $svc->prepareInstance($instance);
        $this->assertNotEmpty($plan3['to_delete']);

        $this->requests = [];
        $pruneRes = $svc->pruneOrphans($instance);
        $this->assertGreaterThanOrEqual(1, $pruneRes['deleted']);
        $this->assertSame([], $pruneRes['errors']);
        $this->assertDatabaseMissing('cdn_synced_files', ['relative_path' => 'mods/lithium.jar']);

        // Check fallback_to_origin = true serves new unsynced file from origin
        OptionsCdn::current()->forceFill(['fallback_to_origin' => true, 'config_version' => 3])->save();
        File::put($this->tempDir . '/mods/newmod.jar', 'brand-new-mod');
        $manifestFallback = $this->getJson("/utils/instances/{$slug}/files")->assertOk()->json();
        $newEntry = collect($manifestFallback)->firstWhere('path', 'mods/newmod.jar');
        $this->assertNotNull($newEntry);
        $this->assertStringNotContainsString('cdn.example.com', $newEntry['url']);
        $this->assertGreaterThan(0, $admin->id);
    }

    public function test_audit_log_ip_click_to_reveal_and_auto_prune_retention(): void
    {
        $admin = $this->createAdmin();

        AuditLog::query()->create([
            'user_id' => $admin->id,
            'user_name' => $admin->name,
            'user_email' => $admin->email,
            'action' => 'auth.login',
            'severity' => 'success',
            'ip_address' => '203.0.113.42',
            'created_at' => now()->subDays(45),
        ]);
        AuditLog::query()->create([
            'user_id' => $admin->id,
            'user_name' => $admin->name,
            'user_email' => $admin->email,
            'action' => 'auth.login',
            'severity' => 'success',
            'ip_address' => '198.51.100.7',
            'created_at' => now(),
        ]);

        // Configure retention = 30 days & auto-prune enabled
        $this->actingAs($admin)->withSession(['two_factor_passed_user_id' => $admin->id])
            ->post(route('admin.audit-logs.retention'), [
                'audit_log_retention_days' => 30,
                'audit_log_auto_prune' => '1',
            ])
            ->assertRedirect(route('admin.audit-logs'));

        $general = PanelOptions::general()->fresh();
        $this->assertSame(30, $general->audit_log_retention_days);
        $this->assertTrue($general->audit_log_auto_prune);

        // Visiting audit logs triggers lazy auto-prune (deletes 45-day-old row) & masks IP behind click-to-reveal button
        $resp = $this->actingAs($admin)->withSession(['two_factor_passed_user_id' => $admin->id])
            ->get(route('admin.audit-logs'))
            ->assertOk();

        $resp->assertSee('js-reveal-ip', false);
        $resp->assertSee('•••.•••.•••.•••', false);
        $resp->assertSee('data-ip="198.51.100.7"', false);
        $this->assertDatabaseMissing('audit_logs', ['ip_address' => '203.0.113.42']);
        $this->assertDatabaseHas('audit_logs', ['ip_address' => '198.51.100.7']);

        // Artisan audit:prune command also runs cleanly
        AuditLog::query()->create([
            'action' => 'auth.login',
            'severity' => 'info',
            'ip_address' => '192.0.2.9',
            'created_at' => now()->subDays(60),
        ]);
        Artisan::call('audit:prune');
        $this->assertDatabaseMissing('audit_logs', ['ip_address' => '192.0.2.9']);
    }
}
