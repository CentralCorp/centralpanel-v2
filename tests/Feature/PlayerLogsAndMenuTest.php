<?php

namespace Tests\Feature;

use App\Models\PlayerLog;
use App\Models\User;
use App\Support\LogAnonymizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlayerLogsAndMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_log_anonymizer_strips_sensitive_data_and_preserves_versions(): void
    {
        $raw = implode("\n", [
            '[12:00:01] [LAUNCHER] Authorization: Bearer eyJhbGciOiJIUzI1NiJ9.abcdefghij.klmnopqrstuv',
            '[12:00:02] [LAUNCHER] --accessToken secret_tok_123 --uuid 550e8400-e29b-41d4-a716-446655440000 --username Riptiaz',
            '[12:00:03] [MC] Setting user: Riptiaz',
            '[12:00:04] [MC] Email test.player@example.com on C:\\Users\\Riptiaz\\AppData\\Roaming\\.mc',
            '[12:00:05] [MC] Linux path /home/riptiaz/.centralcorp and IP 192.168.1.42 vs local 127.0.0.1',
            '[12:00:06] [MC] Loading Minecraft 1.20.1 with Forge 47.2.20',
        ]);

        $clean = LogAnonymizer::sanitize($raw);

        $this->assertStringNotContainsString('eyJhbGciOiJIUzI1NiJ9', $clean);
        $this->assertStringNotContainsString('secret_tok_123', $clean);
        $this->assertStringNotContainsString('550e8400-e29b-41d4-a716-446655440000', $clean);
        $this->assertStringNotContainsString('Riptiaz', $clean);
        $this->assertStringNotContainsString('test.player@example.com', $clean);
        $this->assertStringNotContainsString('192.168.1.42', $clean);
        $this->assertStringNotContainsString('/home/riptiaz', $clean);
        $this->assertStringContainsString('127.0.0.1', $clean);
        $this->assertStringContainsString('Minecraft 1.20.1', $clean);
        $this->assertStringContainsString('Forge 47.2.20', $clean);
        $this->assertMatchesRegularExpression('/^CC-[A-Z0-9]{4}-[A-Z0-9]{4}$/', LogAnonymizer::generateReportId());
    }

    public function test_public_submission_anonymizes_and_admin_can_view_download_delete_and_prune(): void
    {
        $res = $this->postJson('/utils/logs', [
            'content' => 'Setting user: SecretHero UUID=123e4567-e89b-12d3-a456-426614174000 email=hero@example.org',
            'source' => 'combined',
            'instance_slug' => 'survival',
            'mc_version' => '1.20.1',
            'loader' => 'forge',
        ]);

        $res->assertCreated()->assertJsonPath('status', 'ok');
        $reportId = (string) $res->json('report_id');
        $this->assertMatchesRegularExpression('/^CC-[A-Z0-9]{4}-[A-Z0-9]{4}$/', $reportId);

        $log = PlayerLog::query()->where('report_id', $reportId)->firstOrFail();
        $this->assertStringNotContainsString('SecretHero', $log->content);
        $this->assertStringNotContainsString('123e4567-e89b-12d3-a456-426614174000', $log->content);
        $this->assertStringNotContainsString('hero@example.org', $log->content);

        // Non-admin without player_logs.view gets 403
        $viewer = User::factory()->create(['is_admin' => false]);
        $this->actingAs($viewer)->get('/admin/player-logs')->assertForbidden();

        // Admin can view list, detail, download, and delete
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get('/admin/player-logs?q=' . $reportId)
            ->assertOk()
            ->assertSee($reportId);

        $this->actingAs($admin)->get("/admin/player-logs/{$log->id}")
            ->assertOk()
            ->assertSee($reportId)
            ->assertSee('***');

        $this->actingAs($admin)->get("/admin/player-logs/{$log->id}/download")
            ->assertOk()
            ->assertHeader('content-type', 'text/plain; charset=utf-8');

        $this->actingAs($admin)->delete("/admin/player-logs/{$log->id}")
            ->assertRedirect(route('admin.player-logs'));
        $this->assertDatabaseMissing('player_logs', ['id' => $log->id]);

        // Prune old logs
        $old = PlayerLog::query()->create([
            'report_id' => 'CC-OLD1-TEST',
            'source' => 'launcher',
            'content' => 'old log',
            'size_bytes' => 7,
        ]);
        PlayerLog::query()->where('id', $old->id)->update(['created_at' => now()->subDays(45)]);

        $this->actingAs($admin)->post('/admin/player-logs/prune', ['days' => 30])
            ->assertRedirect(route('admin.player-logs'));
        $this->assertDatabaseMissing('player_logs', ['id' => $old->id]);
    }
}
