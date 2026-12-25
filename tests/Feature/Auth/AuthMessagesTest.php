<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Usa o locale configurado (`APP_LOCALE`), sem o forçar: se a configuração
 * deixar de ser `pt`, estes testes têm de falhar.
 */
class AuthMessagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_configured_locale_is_portuguese(): void
    {
        $this->assertSame('pt', config('app.locale'));
        $this->assertSame('pt', $this->app->getLocale());
    }

    public function test_failed_login_message_is_in_portuguese(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'errada'])
            ->assertSessionHasErrors([
                'email' => 'O email ou a palavra-passe não estão correctos.',
            ]);
    }

    public function test_unknown_recovery_email_message_is_in_portuguese(): void
    {
        $this->post('/forgot-password', ['email' => 'ninguem@example.test'])
            ->assertSessionHasErrors([
                'email' => 'Não encontrámos nenhuma conta com este email.',
            ]);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('invalidRegistrations')]
    public function test_registration_errors_are_in_portuguese(array $input, string $field, string $message): void
    {
        $this->post('/register', [
            'name' => 'Leitora',
            'email' => 'leitora@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            ...$input,
        ])->assertSessionHasErrors([$field => $message]);

        $this->assertGuest();
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidRegistrations(): array
    {
        return [
            'nome vazio' => [['name' => ''], 'name', 'O campo nome é obrigatório.'],
            'nome em lista' => [['name' => ['a']], 'name', 'O campo nome tem de ser texto.'],
            'nome longo' => [['name' => str_repeat('a', 256)], 'name', 'O campo nome não pode ter mais de 255 caracteres.'],
            'email inválido' => [['email' => 'leitora'], 'email', 'O campo email tem de ser um endereço de email válido.'],
            'email em maiúsculas' => [['email' => 'Leitora@example.test'], 'email', 'O campo email tem de estar em minúsculas.'],
            'palavra-passe curta' => [
                ['password' => 'abc', 'password_confirmation' => 'abc'],
                'password',
                'O campo palavra-passe tem de ter pelo menos 8 caracteres.',
            ],
            'confirmação diferente' => [
                ['password_confirmation' => 'diferente'],
                'password',
                'A confirmação do campo palavra-passe não coincide.',
            ],
        ];
    }

    public function test_profile_errors_are_in_portuguese(): void
    {
        $other = User::factory()->create();

        $this->actingAs(User::factory()->create())
            ->patch('/profile', ['name' => ['a'], 'email' => $other->email])
            ->assertSessionHasErrors([
                'name' => 'O campo nome tem de ser texto.',
                'email' => 'Este valor do campo email já está a ser utilizado.',
            ]);
    }

    public function test_stricter_password_rules_are_translated(): void
    {
        $rule = Password::min(8)->letters()->mixedCase()->numbers()->symbols();

        $this->assertEqualsCanonicalizing([
            'O campo palavra-passe tem de ter pelo menos uma letra.',
            'O campo palavra-passe tem de ter pelo menos uma maiúscula e uma minúscula.',
            'O campo palavra-passe tem de ter pelo menos um símbolo.',
        ], Validator::make(['password' => '12345678'], ['password' => $rule])->errors()->get('password'));

        $this->assertSame([
            'O campo palavra-passe tem de ter pelo menos um número.',
        ], Validator::make(['password' => 'Abcdefg!'], ['password' => $rule])->errors()->get('password'));
    }
}
