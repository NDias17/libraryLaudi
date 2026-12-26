<?php

namespace Tests\Feature\Filament;

use App\Filament\Pages\Profile;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ProfilePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_admin_and_developer_can_open_their_panel_profile(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/painel/profile')
            ->assertOk()
            ->assertSee('Perfil')
            ->assertSee('Dados da conta')
            ->assertSee('Alterar palavra-passe')
            ->assertSee('Guardar alterações');

        $this->actingAs(User::factory()->developer()->create())
            ->get('/painel/profile')
            ->assertOk();

        $this->assertStringContainsString(
            route('filament.admin.auth.profile'),
            view('filament.sidebar-footer')->render(),
        );
    }

    public function test_reader_cannot_open_the_panel_profile(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/painel/profile')
            ->assertForbidden();

        auth()->logout();

        $this->get('/painel/profile')
            ->assertRedirect(route('filament.admin.auth.login'));
    }

    public function test_staff_can_update_name_and_email_and_email_verification_is_reset(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@example.com']);

        $this->actingAs($admin);

        Livewire::test(Profile::class)
            ->fillForm([
                'name' => 'Laura Actualizada',
                'email' => 'nova@example.com',
                'currentPassword' => 'password',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $admin->refresh();

        $this->assertSame('Laura Actualizada', $admin->name);
        $this->assertSame('nova@example.com', $admin->email);
        $this->assertNull($admin->email_verified_at);
    }

    public function test_staff_can_change_password_after_confirming_current_password(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        Livewire::test(Profile::class)
            ->fillForm([
                'name' => $admin->name,
                'email' => $admin->email,
                'currentPassword' => 'password',
                'password' => 'new-password',
                'passwordConfirmation' => 'new-password',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('new-password', $admin->fresh()->password));
    }

    public function test_staff_can_delete_their_own_account_with_password_confirmation(): void
    {
        $developer = User::factory()->developer()->create();

        $this->actingAs($developer);

        $component = Livewire::test(Profile::class)
            ->call('mountAction', 'deleteAccount', [], [
                'recordKey' => (string) $developer->id,
                'schemaComponent' => 'form',
            ]);

        $component
            ->fillForm(['password' => 'password'])
            ->call('callMountedAction')
            ->assertHasNoActionErrors();

        $this->assertDatabaseMissing('users', ['id' => $developer->id]);
        $this->assertGuest();
    }

    public function test_deleting_own_account_requires_the_correct_password(): void
    {
        $developer = User::factory()->developer()->create();

        $this->actingAs($developer);

        $component = Livewire::test(Profile::class)
            ->call('mountAction', 'deleteAccount', [], [
                'recordKey' => (string) $developer->id,
                'schemaComponent' => 'form',
            ]);

        $component
            ->fillForm(['password' => 'errada'])
            ->call('callMountedAction')
            ->assertHasActionErrors(['password']);

        $this->assertDatabaseHas('users', ['id' => $developer->id]);
    }

    public function test_the_last_admin_cannot_delete_their_own_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        $component = Livewire::test(Profile::class)
            ->call('mountAction', 'deleteAccount', [], [
                'recordKey' => (string) $admin->id,
                'schemaComponent' => 'form',
            ]);

        $component
            ->fillForm(['password' => 'password'])
            ->call('callMountedAction')
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_current_password_must_be_correct_to_change_email(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@example.com']);

        $this->actingAs($admin);

        Livewire::test(Profile::class)
            ->fillForm([
                'name' => 'Laura',
                'email' => 'outra@example.com',
                'currentPassword' => 'errada',
            ])
            ->call('save')
            ->assertHasFormErrors(['currentPassword']);

        $this->assertSame('admin@example.com', $admin->fresh()->email);
    }
}
