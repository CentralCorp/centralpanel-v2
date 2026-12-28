<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('options_cdn')) {
            Schema::create('options_cdn', function (Blueprint $table) {
                $table->id();
                $table->boolean('enabled')->default(false);
                $table->string('endpoint')->nullable();
                $table->string('bucket')->nullable();
                $table->string('region', 64)->default('auto');
                $table->text('access_key')->nullable();
                $table->text('secret_key')->nullable();
                $table->string('public_url')->nullable();
                $table->string('path_prefix', 120)->nullable();
                $table->string('sync_mode', 32)->default('packages_and_files');
                $table->boolean('fallback_to_origin')->default(true);
                $table->boolean('use_path_style_endpoint')->default(true);
                $table->unsignedInteger('config_version')->default(1);
                $table->timestamp('last_tested_at')->nullable();
                $table->timestamp('last_synced_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('cdn_synced_files')) {
            Schema::create('cdn_synced_files', function (Blueprint $table) {
                $table->id();
                $table->string('scope', 120)->index();
                $table->string('kind', 24)->default('file');
                $table->string('relative_path', 512);
                $table->unsignedBigInteger('size')->default(0);
                $table->string('hash', 64)->default('');
                $table->string('remote_key', 640);
                $table->timestamp('synced_at')->nullable();
                $table->unique(['scope', 'kind', 'relative_path'], 'cdn_synced_unique');
            });
        }

        if (Schema::hasTable('options_general')) {
            Schema::table('options_general', function (Blueprint $table) {
                if (!Schema::hasColumn('options_general', 'audit_log_retention_days')) {
                    $table->unsignedInteger('audit_log_retention_days')->default(90);
                }
                if (!Schema::hasColumn('options_general', 'audit_log_auto_prune')) {
                    $table->boolean('audit_log_auto_prune')->default(true);
                }
                if (!Schema::hasColumn('options_general', 'audit_log_last_pruned_at')) {
                    $table->timestamp('audit_log_last_pruned_at')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('options_general')) {
            Schema::table('options_general', function (Blueprint $table) {
                foreach (['audit_log_retention_days', 'audit_log_auto_prune', 'audit_log_last_pruned_at'] as $col) {
                    if (Schema::hasColumn('options_general', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::dropIfExists('cdn_synced_files');
        Schema::dropIfExists('options_cdn');
    }
};
