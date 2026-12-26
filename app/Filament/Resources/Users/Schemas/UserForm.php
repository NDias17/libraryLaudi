<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

final class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Dados da conta')
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                TextInput::make('name')
                                    ->label('Nome')
                                    ->required()
                                    ->maxLength(255)
                                    ->autofocus()
                                    ->validationMessages([
                                        'required' => 'O nome é obrigatório.',
                                        'max' => 'O nome não pode ter mais de :max caracteres.',
                                    ]),
                                TextInput::make('email')
                                    ->label('Email')
                                    ->email()
                                    ->required()
                                    ->maxLength(255)
                                    ->unique(ignoreRecord: true)
                                    ->dehydrateStateUsing(fn (?string $state): string => Str::lower(trim((string) $state)))
                                    ->validationMessages([
                                        'required' => 'O email é obrigatório.',
                                        'email' => 'Introduz um email válido.',
                                        'unique' => 'Já existe uma conta com este email.',
                                        'max' => 'O email não pode ter mais de :max caracteres.',
                                    ]),
                            ]),
                        Select::make('role')
                            ->label('Papel')
                            ->options(UserRole::options())
                            ->required()
                            ->default(UserRole::Leitor->value)
                            ->disabled(fn (?User $record): bool => $record instanceof User && $record->is(auth()->user()))
                            ->dehydrated(fn (?User $record): bool => $record === null || ! $record->is(auth()->user()))
                            ->helperText(fn (?User $record): string => $record instanceof User && $record->is(auth()->user())
                                ? 'Não podes alterar o teu próprio papel.'
                                : 'Administração gere o painel; developer consulta o estado técnico; leitora usa a área de leitura.')
                            ->validationMessages([
                                'required' => 'O papel é obrigatório.',
                            ]),
                    ])
                    ->columnSpanFull(),

                Section::make('Palavra-passe')
                    ->description(fn (?User $record): string => $record instanceof User
                        ? 'Deixa em branco para manter a palavra-passe actual.'
                        : 'Define a palavra-passe inicial da conta.')
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                TextInput::make('password')
                                    ->label('Palavra-passe')
                                    ->password()
                                    ->revealable()
                                    ->nullable()
                                    ->required(fn (string $operation): bool => $operation === 'create')
                                    ->rule(Password::defaults())
                                    ->same('password_confirmation')
                                    ->dehydrated(fn (?string $state): bool => filled($state))
                                    ->dehydrateStateUsing(fn (string $state): string => Hash::make($state))
                                    ->validationMessages([
                                        'required' => 'A palavra-passe é obrigatória.',
                                        'same' => 'A confirmação não corresponde à palavra-passe.',
                                    ]),
                                TextInput::make('password_confirmation')
                                    ->label('Confirmar palavra-passe')
                                    ->password()
                                    ->revealable()
                                    ->required(fn (Get $get): bool => filled($get('password')))
                                    ->dehydrated(false)
                                    ->validationMessages([
                                        'required' => 'Confirma a palavra-passe.',
                                    ]),
                            ]),
                    ])
                    ->columnSpanFull()
                    ->hidden(fn (?User $record): bool => $record instanceof User && $record->is(auth()->user())),
            ]);
    }
}
