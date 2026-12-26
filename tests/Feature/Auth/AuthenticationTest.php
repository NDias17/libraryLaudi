<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_staff_authenticate_directly_into_the_panel(): void
    {
        $admin = User::factory()->admin()->create();
        $developer = User::factory()->developer()->create();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('filament.admin.pages.dashboard'));

        $this->post('/logout');

        $this->post('/login', [
            'email' => $developer->email,
            'password' => 'password',
        ])->assertRedirect(route('filament.admin.pages.dashboard'));
    }

    public function test_staff_login_preserves_a_non_dashboard_intended_url(): void
    {
        $admin = User::factory()->admin()->create();

        $this->get('/profile')->assertRedirect(route('login'));

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect('/profile');
    }

    public function test_staff_login_ignores_the_dashboard_as_intended_url(): void
    {
        $admin = User::factory()->admin()->create();

        $this->get('/dashboard')->assertRedirect(route('login'));

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ], [
            'X-Inertia' => 'true',
        ])
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', route('filament.admin.pages.dashboard'));
    }

    public function test_staff_login_preserves_an_intended_panel_url_as_a_full_navigation(): void
    {
        $admin = User::factory()->admin()->create();
        $intended = route('filament.admin.pages.reading-rules-settings');

        $this->withSession(['url.intended' => $intended])
            ->post('/login', [
                'email' => $admin->email,
                'password' => 'password',
            ], [
                'X-Inertia' => 'true',
            ])
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', $intended);
    }

    public function test_staff_login_from_inertia_forces_a_full_page_navigation_to_the_panel(): void
    {
        $admin = User::factory()->admin()->create();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ], [
            'X-Inertia' => 'true',
        ])
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', route('filament.admin.pages.dashboard'));
    }

    public function test_staff_login_with_an_explicit_panel_redirect_forces_full_navigation(): void
    {
        $admin = User::factory()->admin()->create();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
            'redirect' => '/painel/ebooks',
        ], [
            'X-Inertia' => 'true',
        ])
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', '/painel/ebooks');
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
