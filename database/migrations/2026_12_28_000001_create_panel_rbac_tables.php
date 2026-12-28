<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('panel_admin_roles')) {
            Schema::create('panel_admin_roles', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->string('slug')->unique();
                $table->string('description')->nullable();
                $table->string('color', 32)->default('#0d6efd');
                $table->boolean('is_system')->default(false);
                $table->json('permissions')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'panel_role_id')) {
                    $table->foreignId('panel_role_id')->nullable()->after('is_admin')->constrained('panel_admin_roles')->nullOnDelete();
                }
                if (!Schema::hasColumn('users', 'two_factor_secret')) {
                    $table->text('two_factor_secret')->nullable()->after('password');
                }
                if (!Schema::hasColumn('users', 'two_factor_recovery_codes')) {
                    $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
                }
                if (!Schema::hasColumn('users', 'two_factor_confirmed_at')) {
                    $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
                }
                if (!Schema::hasColumn('users', 'two_factor_required')) {
                    $table->boolean('two_factor_required')->default(false)->after('two_factor_confirmed_at');
                }
                if (!Schema::hasColumn('users', 'two_factor_last_step')) {
                    $table->unsignedBigInteger('two_factor_last_step')->nullable()->after('two_factor_required');
                }
                if (!Schema::hasColumn('users', 'last_login_at')) {
                    $table->timestamp('last_login_at')->nullable()->after('remember_token');
                }
                if (!Schema::hasColumn('users', 'last_login_ip')) {
                    $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
                }
            });
        }

        // Seed built-in Admin role and starter roles if missing
        $now = now();
        $adminRoleId = DB::table('panel_admin_roles')->where('slug', 'admin')->value('id');
        if (!$adminRoleId) {
            $adminRoleId = DB::table('panel_admin_roles')->insertGetId([
                'name' => 'Admin',
                'slug' => 'admin',
                'description' => 'Full access to all panel features',
                'color' => '#dc3545',
                'is_system' => true,
                'permissions' => json_encode(['*']),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (!DB::table('panel_admin_roles')->where('slug', 'editor')->exists()) {
            DB::table('panel_admin_roles')->insert([
                'name' => 'Editor',
                'slug' => 'editor',
                'description' => 'Manage news, UI Studio, backgrounds and mods',
                'color' => '#0d6efd',
                'is_system' => false,
                'permissions' => json_encode([
                    'dashboard.view',
                    'instances.manage',
                    'mods.manage',
                    'curseforge.manage',
                    'ui_builder.manage',
                    'bg.manage',
                    'news.manage',
                ]),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (!DB::table('panel_admin_roles')->where('slug', 'viewer')->exists()) {
            DB::table('panel_admin_roles')->insert([
                'name' => 'Viewer',
                'slug' => 'viewer',
                'description' => 'Read-only dashboard access',
                'color' => '#6c757d',
                'is_system' => false,
                'permissions' => json_encode(['dashboard.view']),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Backfill all existing users as Admin so upgrades never lock anyone out
        if (Schema::hasTable('users')) {
            DB::table('users')
                ->whereNull('panel_role_id')
                ->update([
                    'panel_role_id' => $adminRoleId,
                    'is_admin' => true,
                ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'panel_role_id')) {
                    $table->dropConstrainedForeignId('panel_role_id');
                }
                $cols = [
                    'two_factor_secret',
                    'two_factor_recovery_codes',
                    'two_factor_confirmed_at',
                    'two_factor_required',
                    'two_factor_last_step',
                    'last_login_at',
                    'last_login_ip',
                ];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('users', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::dropIfExists('panel_admin_roles');
    }
};
