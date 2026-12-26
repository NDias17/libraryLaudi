<?php

namespace Tests\Feature\Filament;

use App\Enums\UserRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UserResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_admin_can_list_users_and_filter_by_role_tabs(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Laura Admin']);
        $developer = User::factory()->developer()->create(['name' => 'Dev Técnico']);
        $reader = User::factory()->create(['name' => 'Leitora Uma']);

        $this->actingAs($admin)
            ->get('/painel/users')
            ->assertOk()
            ->assertSee('Utilizadores')
            ->assertSee('Laura Admin')
            ->assertSee('Dev Técnico')
            ->assertSee('Leitora Uma');

        Livewire::test(ListUsers::class)
            ->set('activeTab', 'admin')
            ->assertCanSeeTableRecords([$admin])
            ->assertCanNotSeeTableRecords([$developer, $reader]);

        Livewire::test(ListUsers::class)
            ->set('activeTab', 'developer')
            ->assertCanSeeTableRecords([$developer])
            ->assertCanNotSeeTableRecords([$admin, $reader]);

        Livewire::test(ListUsers::class)
            ->set('activeTab', 'leitoras')
            ->assertCanSeeTableRecords([$reader])
            ->assertCanNotSeeTableRecords([$admin, $developer]);
    }

    public function test_developer_and_reader_cannot_access_user_management(): void
    {
        foreach ([User::factory()->developer()->create(), User::factory()->create()] as $user) {
            $this->actingAs($user)
                ->get('/painel/users')
                ->assertForbidden();

            $this->actingAs($user)
                ->get('/painel/users/create')
                ->assertForbidden();
        }
    }

    public function test_admin_can_create_a_staff_user_with_hashed_password(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Novo Developer',
                'email' => 'dev.novo@laudi.test',
                'role' => UserRole::Developer->value,
                'password' => 'segredo123',
                'password_confirmation' => 'segredo123',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::query()->where('email', 'dev.novo@laudi.test')->firstOrFail();

        $this->assertSame('Novo Developer', $user->name);
        $this->assertSame(UserRole::Developer, $user->role);
        $this->assertTrue(Hash::check('segredo123', $user->password));
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_creating_a_user_validates_required_fields_and_unique_email(): void
    {
        User::factory()->create(['email' => 'repetido@laudi.test']);
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => '',
                'email' => 'repetido@laudi.test',
                'role' => UserRole::Leitor->value,
                'password' => '',
                'password_confirmation' => '',
            ])
            ->call('create')
            ->assertHasFormErrors(['name', 'email', 'password']);
    }

    public function test_admin_can_edit_a_user_and_change_role_without_changing_password(): void
    {
        $admin = User::factory()->admin()->create();
        $reader = User::factory()->create(['email' => 'leitora@laudi.test']);

        $this->actingAs($admin);

        Livewire::test(EditUser::class, ['record' => $reader->getRouteKey()])
            ->fillForm([
                'name' => 'Leitora Editada',
                'email' => 'leitora.editada@laudi.test',
                'role' => UserRole::Developer->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $reader->refresh();

        $this->assertSame('Leitora Editada', $reader->name);
        $this->assertSame('leitora.editada@laudi.test', $reader->email);
        $this->assertSame(UserRole::Developer, $reader->role);
        $this->assertNull($reader->email_verified_at);
        $this->assertTrue(Hash::check('password', $reader->password));
    }

    public function test_admin_can_reset_another_users_password(): void
    {
        $admin = User::factory()->admin()->create();
        $developer = User::factory()->developer()->create();

        $this->actingAs($admin);

        Livewire::test(EditUser::class, ['record' => $developer->getRouteKey()])
            ->fillForm([
                'name' => $developer->name,
                'email' => $developer->email,
                'role' => $developer->role->value,
                'password' => 'nova-passe123',
                'password_confirmation' => 'nova-passe123',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('nova-passe123', $developer->fresh()->password));
    }

    public function test_admin_cannot_change_their_own_role_or_password_from_user_management(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Original']);

        $this->actingAs($admin);

        Livewire::test(EditUser::class, ['record' => $admin->getRouteKey()])
            ->assertFormFieldExists('role', fn ($field): bool => $field->isDisabled())
            ->assertFormFieldDoesNotExist('password')
            ->fillForm([
                'name' => 'Admin Renomeado',
                'email' => $admin->email,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $admin->refresh();

        $this->assertSame('Admin Renomeado', $admin->name);
        $this->assertSame(UserRole::Admin, $admin->role);
    }
}
