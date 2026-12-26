<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_registrations_are_readers(): void
    {
        $this->post('/register', [
            'name' => 'Leitora de Teste',
            'email' => 'leitora@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $user = User::query()->where('email', 'leitora@example.com')->firstOrFail();

        $this->assertSame(UserRole::Leitor, $user->role);
    }

    public function test_registration_cannot_escalate_role(): void
    {
        $this->post('/register', [
            'name' => 'Leitora Curiosa',
            'email' => 'curiosa@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => UserRole::Admin->value,
        ]);

        $user = User::query()->where('email', 'curiosa@example.com')->firstOrFail();

        $this->assertSame(UserRole::Leitor, $user->role);
    }

    public function test_profile_update_cannot_change_role(): void
    {
        $reader = User::factory()->create();

        $this->actingAs($reader)
            ->patch('/profile', [
                'name' => 'Leitora Actualizada',
                'email' => $reader->email,
                'role' => UserRole::Admin->value,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(UserRole::Leitor, $reader->fresh()->role);
        $this->assertSame('Leitora Actualizada', $reader->fresh()->name);
    }

    public function test_admin_and_developer_can_access_the_panel(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/painel')
            ->assertOk();

        $this->actingAs(User::factory()->developer()->create())
            ->get('/painel')
            ->assertOk();
    }

    public function test_readers_cannot_access_the_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/painel')
            ->assertForbidden();
    }

    public function test_admin_seeder_creates_an_admin_from_configuration(): void
    {
        config([
            'admin.name' => 'Administradora de Teste',
            'admin.email' => 'admin@example.com',
            'admin.password' => 'password',
        ]);

        $this->seed(AdminUserSeeder::class);

        $user = User::query()->where('email', 'admin@example.com')->firstOrFail();

        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertSame('Administradora de Teste', $user->name);
        $this->assertTrue(Hash::check('password', $user->password));
    }

    public function test_admin_seeder_does_nothing_without_credentials(): void
    {
        config([
            'admin.email' => null,
            'admin.password' => null,
        ]);

        $this->seed(AdminUserSeeder::class);

        $this->assertDatabaseCount('users', 0);
    }
}
