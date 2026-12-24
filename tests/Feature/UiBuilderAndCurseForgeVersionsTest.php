<?php

namespace Tests\Feature;

use App\Models\Instance;
use App\Models\OptionsGeneral;
use App\Models\OptionsUI;
use App\Models\User;
use App\Support\LauncherLayout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UiBuilderAndCurseForgeVersionsTest extends TestCase
{
    use RefreshDatabase;

    private function actingAdmin(): User
    {
        $user = User::factory()->create(['is_admin' => true]);
        $this->actingAs($user);

        return $user;
    }

    public function test_api_returns_default_ui_layout_preset_when_unset(): void
    {
        OptionsGeneral::create(['game_folder_name' => 'centralcorp', 'auth_mode' => 'both']);
        OptionsUI::create(['accent_color' => '#00bd7a']);

        $res = $this->getJson('/utils/api');
        $res->assertOk();
        $res->assertJsonPath('ui_layout.version', 1);
        $res->assertJsonPath('ui_layout.theme.accent_color', '#00bd7a');

        $homeIds = array_column($res->json('ui_layout.elements.home'), 'id');
        $this->assertContains('play_button', $homeIds);
        $this->assertContains('settings_button', $homeIds);
        $this->assertContains('instance_selector', $homeIds);
    }

    public function test_ui_builder_save_enforces_security_and_protects_essential_elements(): void
    {
        $this->actingAdmin();
        OptionsUI::create(['accent_color' => '#00bd7a']);

        $malicious = [
            'version' => 1,
            'preset_name' => '<script>alert(1)</script>Custom',
            'theme' => [
                'accent_color' => 'javascript:evil()',
                'font_family' => 'MaliciousFont',
                'bg_image' => 'javascript:alert(1)',
                'sidebar_position' => 'right',
            ],
            'elements' => [
                'home' => [
                    [
                        'id' => 'play_button',
                        'type' => 'system',
                        'visible' => false,
                        'text' => '<b>LANCER</b>',
                        'layout' => ['mode' => 'free', 'x' => 500, 'y' => -20, 'w' => 1, 'h' => 999],
                    ],
                    [
                        'id' => 'xss_script',
                        'type' => 'script',
                        'text' => 'alert(1)',
                    ],
                ],
                'login' => [],
            ],
            'custom_pages' => [
                [
                    'id' => 'home',
                    'title' => 'Forbidden',
                    'icon' => 'book',
                    'elements' => [],
                ],
                [
                    'id' => 'page_rules',
                    'title' => 'Règles',
                    'icon' => 'bad_icon',
                    'elements' => [
                        [
                            'id' => 'vid_bad',
                            'type' => 'video',
                            'content' => ['url' => 'https://evil.example/payload.html'],
                        ],
                        [
                            'id' => 'vid_yt',
                            'type' => 'video',
                            'content' => ['url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'],
                        ],
                        [
                            'id' => 'img_bad',
                            'type' => 'image',
                            'content' => ['url' => 'data:image/svg+xml,<svg onload=alert(1)>'],
                        ],
                    ],
                ],
            ],
        ];

        $res = $this->postJson(route('admin.ui-builder.save'), ['layout' => $malicious]);
        $res->assertOk()->assertJsonPath('status', 'ok');

        $layout = $res->json('layout');
        $this->assertSame('alert(1)Custom', $layout['preset_name']);
        $this->assertSame('#00bd7a', $layout['theme']['accent_color']);
        $this->assertSame('Poppins', $layout['theme']['font_family']);
        $this->assertSame('', $layout['theme']['bg_image']);
        $this->assertSame('right', $layout['theme']['sidebar_position']);

        $homeById = collect($layout['elements']['home'])->keyBy('id');
        $this->assertTrue($homeById->has('play_button'));
        $this->assertTrue($homeById->has('settings_button'));
        $this->assertTrue($homeById->get('play_button')['visible']);
        $this->assertSame('LANCER', $homeById->get('play_button')['text']);
        $this->assertSame(95, (int) $homeById->get('play_button')['layout']['x']);
        $this->assertFalse($homeById->has('xss_script'));

        $this->assertCount(1, $layout['custom_pages']);
        $this->assertSame('page_rules', $layout['custom_pages'][0]['id']);
        $this->assertSame('file-text', $layout['custom_pages'][0]['icon']);
        $this->assertSame('', $layout['custom_pages'][0]['elements'][0]['content']['url']);
        $this->assertSame('youtube', $layout['custom_pages'][0]['elements'][1]['content']['video_kind']);
        $this->assertSame('', $layout['custom_pages'][0]['elements'][2]['content']['url']);
    }

    public function test_ui_builder_export_import_and_reset_cycle(): void
    {
        $this->actingAdmin();
        OptionsUI::create(['accent_color' => '#00bd7a']);

        $exportRes = $this->get(route('admin.ui-builder.export'));
        $exportRes->assertOk();
        $exported = json_decode($exportRes->getContent(), true);
        $this->assertSame(LauncherLayout::SCHEMA, $exported['schema']);
        $this->assertSame(1, $exported['version']);

        $exported['preset']['preset_name'] = 'Imported Preset';
        $exported['preset']['theme']['font_family'] = 'Outfit';

        $importRes = $this->postJson(route('admin.ui-builder.import'), [
            'preset_json' => json_encode($exported),
        ]);
        $importRes->assertOk()
            ->assertJsonPath('layout.preset_name', 'Imported Preset')
            ->assertJsonPath('layout.theme.font_family', 'Outfit');

        // Reject invalid schema
        $badRes = $this->postJson(route('admin.ui-builder.import'), [
            'preset_json' => json_encode(['schema' => 'unknown-schema', 'version' => 1, 'preset' => []]),
        ]);
        $badRes->assertStatus(422);

        $resetRes = $this->postJson(route('admin.ui-builder.reset'));
        $resetRes->assertOk()->assertJsonPath('layout.preset_name', 'CentralCorp Défaut');
    }

    public function test_curseforge_list_compatible_versions_for_forge_with_default_latest(): void
    {
        $this->actingAdmin();
        OptionsGeneral::create(['curseforge_api_key' => 'test-key-123']);
        $instance = Instance::create([
            'slug' => 'forge-pack',
            'name' => 'Forge Pack',
            'minecraft_version' => '1.16.5',
            'loader_type' => 'forge',
            'loader_activation' => true,
            'is_default' => true,
            'is_enabled' => true,
        ]);

        Http::fake([
            'https://api.curseforge.com/v1/mods/238222/files*' => Http::response([
                'data' => [
                    [
                        'id' => 1001,
                        'displayName' => 'JEI 1.16.5-7.7.1',
                        'fileName' => 'jei-1.16.5-7.7.1.jar',
                        'fileDate' => '2024-01-10T10:00:00Z',
                        'fileLength' => 812345,
                        'releaseType' => 1,
                        'gameVersions' => ['1.16.5', 'Forge'],
                    ],
                    [
                        'id' => 1003,
                        'displayName' => 'JEI 1.16.5-7.8.0',
                        'fileName' => 'jei-1.16.5-7.8.0.jar',
                        'fileDate' => '2024-06-15T10:00:00Z',
                        'fileLength' => 912345,
                        'releaseType' => 1,
                        'gameVersions' => ['1.16.5', 'Forge'],
                    ],
                    [
                        'id' => 1002,
                        'displayName' => 'JEI 1.16.5-fabric',
                        'fileName' => 'jei-1.16.5-fabric.jar',
                        'fileDate' => '2024-08-01T10:00:00Z',
                        'fileLength' => 912345,
                        'releaseType' => 1,
                        'gameVersions' => ['1.16.5', 'Fabric'],
                    ],
                ],
            ], 200),
        ]);

        $res = $this->getJson(route('admin.curseforge.mods.files', ['modId' => 238222]));
        $res->assertOk();
        $res->assertJsonPath('default_file_id', 1003);
        $files = $res->json('files');
        $this->assertCount(2, $files);
        $this->assertSame(1003, $files[0]['id']);
        $this->assertTrue($files[0]['is_default']);
        $this->assertSame(1001, $files[1]['id']);
        $this->assertFalse($files[1]['is_default']);

        // Also check modpacks endpoint
        $packRes = $this->getJson(route('admin.curseforge.modpacks.files', ['modpackId' => 238222]));
        $packRes->assertOk()->assertJsonPath('default_file_id', 1003);
    }
}
