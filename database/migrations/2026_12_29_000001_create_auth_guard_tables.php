<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('auth_guard_settings')) {
            Schema::create('auth_guard_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key', 64)->unique();
                $table->text('value')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('auth_guard_keys')) {
            Schema::create('auth_guard_keys', function (Blueprint $table) {
                $table->id();
                $table->string('kid', 16)->unique();
                $table->text('public_key');
                $table->text('secret_key_encrypted');
                $table->string('status', 16)->default('active')->index();
                $table->timestamp('activated_at')->nullable();
                $table->timestamp('grace_until')->nullable()->index();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('auth_guard_tickets')) {
            Schema::create('auth_guard_tickets', function (Blueprint $table) {
                $table->id();
                $table->string('jti', 64)->unique();
                $table->string('kid', 16)->index();
                $table->string('instance_slug', 100)->index();
                $table->string('uuid', 64)->index();
                $table->string('username', 64)->index();
                $table->string('provider', 24);
                $table->string('launcher_version', 64)->default('');
                $table->string('binary_hash', 64)->nullable();
                $table->string('ip_hash', 64)->nullable();
                $table->timestamp('issued_at');
                $table->timestamp('expires_at')->index();
                $table->timestamp('consumed_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->unsignedBigInteger('consumed_by_token_id')->nullable();
            });
        }

        if (!Schema::hasTable('auth_guard_server_tokens')) {
            Schema::create('auth_guard_server_tokens', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('instance_slug', 100)->nullable()->index();
                $table->string('token_prefix', 16);
                $table->string('token_hash', 64)->unique();
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('auth_guard_manifests')) {
            Schema::create('auth_guard_manifests', function (Blueprint $table) {
                $table->id();
                $table->string('version', 64)->index();
                $table->string('platform', 32)->default('any');
                $table->string('binary_hash', 64)->index();
                $table->string('commit_sha', 64)->nullable();
                $table->text('source_url')->nullable();
                $table->longText('attestation_json')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();

                $table->unique(['version', 'platform', 'binary_hash'], 'auth_guard_manifests_vpb_unique');
            });
        }

        if (!Schema::hasTable('auth_guard_events')) {
            Schema::create('auth_guard_events', function (Blueprint $table) {
                $table->id();
                $table->string('event', 32)->index();
                $table->string('instance_slug', 100)->nullable()->index();
                $table->string('username', 64)->nullable()->index();
                $table->string('uuid', 64)->nullable();
                $table->string('provider', 24)->nullable();
                $table->string('launcher_version', 64)->nullable();
                $table->string('binary_hash', 64)->nullable();
                $table->string('jti', 64)->nullable()->index();
                $table->string('reason', 120)->nullable();
                $table->string('ip_hash', 64)->nullable();
                $table->timestamp('created_at')->nullable()->index();
            });
        }

        if (Schema::hasTable('instances') && !Schema::hasColumn('instances', 'auth_guard_mode')) {
            Schema::table('instances', function (Blueprint $table) {
                $table->string('auth_guard_mode', 16)->default('inherit');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('instances') && Schema::hasColumn('instances', 'auth_guard_mode')) {
            Schema::table('instances', function (Blueprint $table) {
                $table->dropColumn('auth_guard_mode');
            });
        }

        Schema::dropIfExists('auth_guard_events');
        Schema::dropIfExists('auth_guard_manifests');
        Schema::dropIfExists('auth_guard_server_tokens');
        Schema::dropIfExists('auth_guard_tickets');
        Schema::dropIfExists('auth_guard_keys');
        Schema::dropIfExists('auth_guard_settings');
    }
};
