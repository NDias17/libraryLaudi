<?php

namespace Tests\Feature\Filament;

use App\Models\User;
use Filament\Enums\ThemeMode;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelUxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_panel_opens_in_light_mode_by_default(): void
    {
        $this->assertSame(ThemeMode::Light, Filament::getPanel('admin')->getDefaultThemeMode());

        $this->get('/painel/login')
            ->assertOk()
            ->assertSee('--default-theme-mode: light', false);
    }

    public function test_panel_exposes_a_visible_theme_toggle(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/painel')
            ->assertOk()
            ->assertSee('laudi-theme-toggle', false)
            ->assertSee('theme-changed', false);
    }

    public function test_panel_brand_links_back_to_the_landing_page(): void
    {
        $this->assertSame('/', Filament::getPanel('admin')->getHomeUrl());

        $this->get('/painel/login')
            ->assertOk()
            ->assertSee('href="'.url('/').'"', false)
            ->assertSee('laudi-brand-link', false);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/painel')
            ->assertOk()
            ->assertSee('laudi-brand-link', false);
    }

    public function test_staff_logout_redirects_to_the_landing_page(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post(route('filament.admin.auth.logout'))
            ->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_panel_includes_history_handling_for_the_notifications_drawer(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/painel')
            ->assertOk()
            ->assertSee('laudiPanelModal', false)
            ->assertSee('database-notifications', false);
    }
}
