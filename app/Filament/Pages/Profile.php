<?php

namespace App\Filament\Pages;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Auth\Pages\EditProfile;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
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
