<?php

use App\Models\AuditLog;
use App\Models\Instance;
use App\Models\OptionsCdn;
use App\Services\CdnSyncService;
use App\Support\PanelOptions;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Artisan::command('audit:prune {--days= : Override configured retention days}', function () {
    if (!Schema::hasTable('audit_logs')) {
        $this->info('audit_logs table does not exist.');
        return 0;
    }

    $general = Schema::hasTable('options_general') && Schema::hasColumn('options_general', 'audit_log_retention_days')
        ? PanelOptions::general()
        : null;

    if ($this->option('days') === null && $general && !$general->audit_log_auto_prune) {
        $this->info('Automatic audit log pruning is disabled.');
        return 0;
    }

    $days = max(7, min(3650, (int) ($this->option('days') ?? $general?->audit_log_retention_days ?? 90)));
    $deleted = AuditLog::query()->where('created_at', '<', now()->subDays($days))->delete();

    if ($general) {
        $general->forceFill(['audit_log_last_pruned_at' => now()])->save();
    }

    $this->info("Deleted {$deleted} audit log entries older than {$days} days.");
    return 0;
})->purpose('Delete old audit log entries based on configured retention');

Artisan::command('cdn:sync {--instance= : Sync only a specific instance slug} {--prune : Also delete orphaned R2 objects}', function (CdnSyncService $cdn) {
    $cfg = OptionsCdn::current();
    if (!$cfg->isConfigured()) {
        $this->error('Cloudflare R2 CDN is not configured.');
        return 1;
    }

    $query = Instance::query()->orderBy('position')->orderBy('id');
    if ($slug = $this->option('instance')) {
        $query->where('slug', (string) $slug);
    }

    foreach ($query->get() as $inst) {
        $plan = $cdn->prepareInstance($inst, $cfg);
        $this->info("Instance {$inst->slug}: {$plan['total_local']} local, {$plan['up_to_date']} up-to-date, " . count($plan['to_upload']) . ' to upload');
        $chunks = array_chunk($plan['to_upload'], 10);
        foreach ($chunks as $chunk) {
            $res = $cdn->uploadBatch($inst, $chunk, $cfg);
            $this->line("  uploaded={$res['uploaded']} bytes={$res['bytes']} errors=" . count($res['errors']));
            foreach ($res['errors'] as $err) {
                $this->error("    {$err}");
            }
        }
        if ($this->option('prune')) {
            $p = $cdn->pruneOrphans($inst, $cfg);
            $this->line("  pruned={$p['deleted']} errors=" . count($p['errors']));
        }
    }

    return 0;
})->purpose('Synchronize instance game files and ZIP packages to Cloudflare R2');

Schedule::command('audit:prune')->daily();
