<?php

namespace Tests\Feature;

use App\Models\CdnSyncedFile;
use App\Models\Instance;
use App\Models\OptionsCdn;
use App\Models\OptionsIgnore;
use App\Models\User;
use App\Support\R2S3Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class InstanceMenuAndIgnoreBrowserTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_loader_vanilla_clears_builds_and_general_preserves_removed_switches(): void
    {
        $admin = $this->adminUser();
        $instance = \App\Support\ActiveInstance::current();
        $instance->update([
            'minecraft_version' => '1.20.1',
            'loader_type' => 'forge',
            'loader_activation' => true,
            'loader_build_version' => '47.2.20',
            'loader_forge_version' => '47.2.20',
            'mods_enabled' => true,
            'embedded_java' => false,
            'file_verification' => false,
            'min_ram' => 2048,
            'max_ram' => 4096,
        ]);

        // General options no longer renders mods_enabled / embedded_java / file_verification
        $this->actingAs($admin)
            ->get(route('admin.general'))
            ->assertOk()
            ->assertDontSee('name="mods_enabled"', false)
            ->assertDontSee('name="embedded_java"', false)
            ->assertDontSee('name="file_verification"', false);

        // Saving general options preserves existing values of removed switches
        $this->actingAs($admin)
            ->post(route('admin.general.update'), [
                'game_folder_name' => 'centralcorp',
                'min_ram' => 2048,
                'max_ram' => 4096,
            ])
            ->assertRedirect(route('admin.general'));

        $instance->refresh();
        $this->assertTrue((bool) $instance->mods_enabled);
        $this->assertFalse((bool) $instance->embedded_java);
        $this->assertFalse((bool) $instance->file_verification);

        // Loader handles vanilla by disabling loader_activation and clearing build versions,
        // and updates min_ram / max_ram / file_verification / embedded_java.
        $this->actingAs($admin)
            ->from(route('admin.loader'))
            ->post(route('admin.loader.update'), [
                'minecraft_version' => '1.21.1',
                'loader_type' => 'vanilla',
                'loader_build_version' => '47.2.20',
                'min_ram' => 3072,
                'max_ram' => 6144,
                'embedded_java' => '1',
                'file_verification' => '1',
            ])
            ->assertRedirect(route('admin.loader'));

        $instance->refresh();
        $this->assertSame('vanilla', $instance->loader_type);
        $this->assertFalse((bool) $instance->loader_activation);
        $this->assertNull($instance->loader_build_version);
        $this->assertNull($instance->loader_forge_version);
        $this->assertSame(3072, (int) $instance->min_ram);
        $this->assertSame(6144, (int) $instance->max_ram);
        $this->assertTrue((bool) $instance->embedded_java);
        $this->assertTrue((bool) $instance->file_verification);

        // Instance edit form does not render duplicate Loader / Maintenance cards
        $this->actingAs($admin)
            ->get(route('admin.instances.edit', $instance))
            ->assertOk()
            ->assertDontSee('name="loader_type"', false)
            ->assertDontSee('name="maintenance"', false);

        // Updating instance metadata without Loader/RAM/Maintenance preserves them
        $this->actingAs($admin)
            ->put(route('admin.instances.update', $instance), [
                'name' => 'Renamed Survival',
                'slug' => $instance->slug,
                'is_enabled' => '1',
                'is_default' => '1',
            ])
            ->assertRedirect(route('admin.instances'));

        $instance->refresh();
        $this->assertSame('Renamed Survival', $instance->name);
        $this->assertSame('1.21.1', $instance->minecraft_version);
        $this->assertSame(3072, (int) $instance->min_ram);
        $this->assertSame(6144, (int) $instance->max_ram);
    }

    public function test_global_vs_instance_maintenance_and_sidebar_organization(): void
    {
        $admin = $this->adminUser();
        $instance = \App\Support\ActiveInstance::current();

        // Security page shows global maintenance only and links to instance maintenance hint
        $this->actingAs($admin)
            ->get(route('admin.security'))
            ->assertOk()
            ->assertSee('name="scope" value="global"', false)
            ->assertDontSee('name="scope" value="instance"', false);

        // Dedicated per-instance maintenance page inside Instances hub
        $this->actingAs($admin)
            ->get(route('admin.instances.maintenance'))
            ->assertOk()
            ->assertSee('name="scope" value="instance"', false)
            ->assertSee(route('admin.whitelist'), false)
            ->assertSee(route('admin.instances.maintenance'), false);

        // Updating instance maintenance persists without redirecting to global security
        $this->actingAs($admin)
            ->from(route('admin.instances.maintenance'))
            ->post(route('admin.instances.maintenance.update'), [
                'scope' => 'instance',
                'instance_maintenance' => '1',
                'instance_maintenance_message' => 'Updating mods',
                'instance_bypass_users_text' => 'Riptiaz',
            ])
            ->assertRedirect(route('admin.instances.maintenance'));

        $instance->refresh();
        $this->assertTrue((bool) $instance->maintenance);
        $this->assertSame('Updating mods', $instance->maintenance_message);
        $this->assertSame(['Riptiaz'], $instance->maintenance_bypass_users);

        // Players hub no longer includes Whitelist tab
        $this->actingAs($admin)
            ->get(route('admin.players'))
            ->assertOk()
            ->assertSee(route('admin.roles'), false);
    }

    public function test_ignore_browse_lists_entries_toggles_and_blocks_traversal(): void
    {
        $admin = $this->adminUser();
        $instance = \App\Support\ActiveInstance::current();
        $root = $instance->resolvedStoragePath();
        File::deleteDirectory($root);
        File::makeDirectory($root . '/config', 0755, true);
        File::put($root . '/options.txt', 'fov:70');
        File::put($root . '/config/client.toml', 'test = true');

        OptionsIgnore::query()->create([
            'instance_id' => $instance->id,
            'folder_name' => 'options.txt',
        ]);

        // Root listing shows config dir and options.txt marked ignored
        $res = $this->actingAs($admin)
            ->getJson(route('admin.ignore.browse'));
        $res->assertOk()
            ->assertJsonPath('path', '')
            ->assertJsonPath('parent', null);

        $entries = collect($res->json('entries'))->keyBy('path');
        $this->assertSame('dir', $entries['config']['type']);
        $this->assertFalse($entries['config']['ignored']);
        $this->assertSame('file', $entries['options.txt']['type']);
        $this->assertTrue($entries['options.txt']['ignored']);

        // Subfolder listing works
        $sub = $this->actingAs($admin)
            ->getJson(route('admin.ignore.browse', ['path' => 'config']));
        $sub->assertOk()
            ->assertJsonPath('path', 'config')
            ->assertJsonPath('parent', '')
            ->assertJsonPath('entries.0.path', 'config/client.toml');

        // Path traversal is blocked
        $this->actingAs($admin)
            ->getJson(route('admin.ignore.browse', ['path' => '../secret']))
            ->assertStatus(400);

        // JSON store & destroyFolder toggle support
        $store = $this->actingAs($admin)
            ->postJson(route('admin.ignore.store'), [
                'ignored_folders' => 'config/client.toml',
                'scope' => 'instance',
            ])
            ->assertOk()
            ->assertJsonPath('items.0.folder_name', 'config/client.toml');

        $newId = (int) $store->json('items.0.id');
        $this->actingAs($admin)
            ->deleteJson(route('admin.ignore.destroyFolder', $newId))
            ->assertOk()
            ->assertJsonPath('deleted_id', $newId);

        File::deleteDirectory($root);
    }

    public function test_r2_prune_supports_chunked_ids_array(): void
    {
        $admin = $this->adminUser();
        $instance = \App\Support\ActiveInstance::current();

        OptionsCdn::current()->fill([
            'enabled' => true,
            'endpoint' => 'https://acct.r2.cloudflarestorage.com',
            'bucket' => 'my-bucket',
            'region' => 'auto',
            'access_key' => 'AKIA_TEST',
            'secret_key' => 'SECRET_TEST',
            'public_url' => 'https://cdn.example.com',
            'path_prefix' => 'mc',
            'sync_mode' => 'packages_and_files',
            'fallback_to_origin' => false,
            'use_path_style_endpoint' => true,
            'config_version' => 2,
        ])->save();

        $scope = app(\App\Services\CdnSyncService::class)->scopeFor($instance);
        $a = CdnSyncedFile::query()->create([
            'scope' => $scope,
            'kind' => 'file',
            'relative_path' => 'mods/a.jar',
            'remote_key' => "mc/{$scope}/mods/a.jar",
            'size' => 10,
            'hash' => 'aaa',
            'config_version' => 2,
        ]);
        $b = CdnSyncedFile::query()->create([
            'scope' => $scope,
            'kind' => 'file',
            'relative_path' => 'mods/b.jar',
            'remote_key' => "mc/{$scope}/mods/b.jar",
            'size' => 10,
            'hash' => 'bbb',
            'config_version' => 2,
        ]);

        R2S3Client::fake(static fn (): array => [204, '']);

        try {
            $this->actingAs($admin)
                ->postJson(route('admin.cdn.prune', $instance), ['ids' => [$a->id]])
                ->assertOk()
                ->assertJsonPath('deleted', 1);

            $this->assertDatabaseMissing('cdn_synced_files', ['id' => $a->id]);
            $this->assertDatabaseHas('cdn_synced_files', ['id' => $b->id]);
        } finally {
            R2S3Client::fake(null);
        }
    }
}
