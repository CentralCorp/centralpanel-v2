<?php

namespace Tests\Feature;

use App\Http\Controllers\InstallController;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class InstallRedirectTest extends TestCase
{
    private bool $installedFileExisted = false;
    private ?string $installedFileContent = null;

    protected function setUp(): void
    {
        parent::setUp();

        $path = storage_path('installed');
        $this->installedFileExisted = File::exists($path);
        $this->installedFileContent = $this->installedFileExisted ? File::get($path) : null;
    }

    protected function tearDown(): void
    {
        $path = storage_path('installed');

        if ($this->installedFileExisted) {
            File::put($path, $this->installedFileContent ?? '');
        } elseif (File::exists($path)) {
            File::delete($path);
        }

        parent::tearDown();
    }

    public function test_login_redirects_to_install_when_panel_is_not_installed(): void
    {
        $this->markPanelAsNotInstalled();

        $this->get('/login')
            ->assertRedirect(route('install.database'));
    }

    public function test_admin_redirects_to_install_before_auth_when_panel_is_not_installed(): void
    {
        $this->markPanelAsNotInstalled();

        $this->get('/admin')
            ->assertRedirect(route('install.database'));
    }

    public function test_install_page_stays_accessible_when_panel_is_not_installed(): void
    {
        $this->markPanelAsNotInstalled();

        $this->get('/install')
            ->assertOk();
    }

    public function test_language_switch_works_during_install_and_defaults_to_english(): void
    {
        $this->markPanelAsNotInstalled();

        $this->get('/install')
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('data-bs-toggle="dropdown"', false);

        foreach (['fr', 'es', 'de', 'ru', 'en'] as $locale) {
            $response = $this->from('/install')->get("/lang/{$locale}");
            $response->assertRedirect('/install');
            $response->assertSessionHas('locale', $locale);
            $response->assertCookie('cc_locale', $locale);

            $this->withSession(['locale' => $locale])
                ->get('/install')
                ->assertOk()
                ->assertSee("lang=\"{$locale}\"", false);
        }
    }

    private function markPanelAsNotInstalled(): void
    {
        File::delete(storage_path('installed'));
        Config::set('app.key', InstallController::TEMP_KEY);
    }
}
