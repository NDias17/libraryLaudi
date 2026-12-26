<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Auth\Pages\EditProfile;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * Perfil da conta de staff dentro do painel Filament. Mantém os dados de
 * acesso (nome, email) e a palavra-passe sem sair do tema dos artboards.
 */
final class Profile extends EditProfile
{
    protected static ?string $title = 'Perfil';

    /**
     * @return array<string>
     */
    public function getPageClasses(): array
    {
        return ['laudi-settings', 'laudi-settings-profile'];
    }

    public function getTitle(): string
    {
        return 'Perfil';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->model($this->getUser())
            ->operation('edit')
            ->inlineLabel(false)
            ->statePath('data')
            ->components([
                Grid::make(1)
                    ->schema([
                        Section::make('Dados da conta')
                            ->description('Nome e email usados para entrar no painel.')
                            ->schema([
                                Grid::make(['default' => 1, 'md' => 2])
                                    ->schema([
                                        $this->getNameFormComponent(),
                                        $this->getEmailFormComponent(),
                                    ]),
                                Placeholder::make('role')
                                    ->label('Papel')
                                    ->content(fn (): string => $this->currentUser()->role->label()),
                            ]),
                        Section::make('Alterar palavra-passe')
                            ->description('Deixa em branco para manter a palavra-passe actual. Ao mudar o email ou a palavra-passe, confirma a palavra-passe actual.')
                            ->schema([
                                $this->getCurrentPasswordFormComponent(),
                                Grid::make(['default' => 1, 'md' => 2])
                                    ->schema([
                                        $this->getPasswordFormComponent(),
                                        $this->getPasswordConfirmationFormComponent(),
                                    ]),
                            ]),
                        Section::make('Eliminar conta')
                            ->description('Ao eliminar a conta, os dados associados são apagados permanentemente. Se fores o último administrador, promove outro primeiro.')
                            ->schema([
                                Actions::make([
                                    Action::make('deleteAccount')
                                        ->label('Eliminar conta')
                                        ->icon('heroicon-o-trash')
                                        ->color('ameixa')
                                        ->requiresConfirmation()
                                        ->modalHeading('Eliminar a tua conta?')
                                        ->modalDescription('Todos os dados associados serão apagados permanentemente. Introduz a palavra-passe para confirmar.')
                                        ->modalSubmitActionLabel('Eliminar conta')
                                        ->modalSubmitAction(fn (Action $action): Action => $action->icon('heroicon-o-trash')->color('ameixa'))
                                        ->modalCancelAction(fn (Action $action): Action => $action->label('Cancelar')->color('rubor'))
                                        ->form([
                                            TextInput::make('password')
                                                ->label('Palavra-passe')
                                                ->password()
                                                ->required()
                                                ->currentPassword(guard: filament()->getAuthGuard())
                                                ->validationMessages([
                                                    'required' => 'A palavra-passe é obrigatória.',
                                                    'current_password' => 'A palavra-passe actual não está correcta.',
                                                ]),
                                        ])
                                        ->action(function (): void {
                                            $user = $this->currentUser();

                                            if ($user->isAdmin() && User::query()->where('role', UserRole::Admin)->count() <= 1) {
                                                Notification::make()
                                                    ->title('Não é possível eliminar a última conta de administração.')
                                                    ->body('Promove outro utilizador a administrador antes de eliminares a tua conta.')
                                                    ->danger()
                                                    ->send();

                                                return;
                                            }

                                            filament()->auth()->logout();
                                            $user->delete();
                                            session()->invalidate();
                                            session()->regenerateToken();
                                            $this->redirect('/');
                                        }),
                                ]),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    protected function getEmailFormComponent(): TextInput
    {
        return TextInput::make('email')
            ->label('Email')
            ->email()
            ->notRegex('/[<>]/')
            ->required()
            ->maxLength(255)
            ->unique(ignoreRecord: true)
            ->live(debounce: 500);
    }

    protected function getCurrentPasswordFormComponent(): TextInput
    {
        return TextInput::make('currentPassword')
            ->label('Palavra-passe actual')
            ->validationAttribute('palavra-passe actual')
            ->belowContent('Por segurança, confirma a tua palavra-passe actual.')
            ->password()
            ->autocomplete('current-password')
            ->currentPassword(guard: filament()->getAuthGuard())
            ->revealable(filament()->arePasswordsRevealable())
            ->required()
            ->visible(fn (Get $get): bool => filled($get('password'))
                || ($get('email') !== $this->getUser()->getAttributeValue('email')));
    }

    protected function getSavedNotificationTitle(): string
    {
        return 'Perfil actualizado.';
    }

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()->color('rubor');
    }

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()->icon('heroicon-m-check');
    }

    private function currentUser(): User
    {
        $user = $this->getUser();

        return $user instanceof User ? $user : abort(403);
    }
}
