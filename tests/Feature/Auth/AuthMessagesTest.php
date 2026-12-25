<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthMessagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->setLocale('pt');
    }

    public function test_failed_login_message_is_in_portuguese(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'errada'])
            ->assertSessionHasErrors([
                'email' => 'O email ou a palavra-passe não estão correctos.',
            ]);
    }

    public function test_registration_errors_are_in_portuguese(): void
    {
        $this->post('/register', [
            'name' => '',
            'email' => 'leitora@example.test',
            'password' => 'password',
            'password_confirmation' => 'diferente',
        ])->assertSessionHasErrors([
            'name' => 'O campo nome é obrigatório.',
            'password' => 'A confirmação do campo palavra-passe não coincide.',
        ]);
    }

    public function test_unknown_recovery_email_message_is_in_portuguese(): void
    {
        $this->post('/forgot-password', ['email' => 'ninguem@example.test'])
            ->assertSessionHasErrors([
                'email' => 'Não encontrámos nenhuma conta com este email.',
            ]);
    }
}
