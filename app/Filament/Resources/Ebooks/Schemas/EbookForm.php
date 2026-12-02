<?php

namespace App\Filament\Resources\Ebooks\Schemas;

use App\Enums\EbookStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class EbookForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Título')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $old, ?string $state): void {
                        $currentSlug = $get('slug');

                        if (blank($currentSlug) || $currentSlug === Str::slug((string) $old)) {
                            $set('slug', Str::slug((string) $state));
                        }
                    })
                    ->validationMessages([
                        'required' => 'O título é obrigatório.',
                        'max' => 'O título não pode ter mais de :max caracteres.',
                    ]),
                TextInput::make('slug')
                    ->label('Slug')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->helperText('Gerado a partir do título. Pode ser editado.')
                    ->validationMessages([
                        'required' => 'O slug é obrigatório.',
                        'unique' => 'Já existe um Ebook com este slug.',
                        'max' => 'O slug não pode ter mais de :max caracteres.',
                    ]),
                Textarea::make('description')
                    ->label('Descrição')
                    ->rows(5)
                    ->columnSpanFull(),
                TextInput::make('price_kz')
                    ->label('Preço (Kz)')
                    ->required()
                    ->integer()
                    ->minValue(0)
                    ->default(0)
                    ->validationMessages([
                        'required' => 'O preço é obrigatório.',
                        'integer' => 'O preço deve ser um número inteiro.',
                        'min' => 'O preço não pode ser negativo.',
                    ]),
                TextInput::make('preview_pages')
                    ->label('Páginas de degustação')
                    ->required()
                    ->integer()
                    ->minValue(0)
                    ->default(0)
                    ->validationMessages([
                        'required' => 'O número de páginas de degustação é obrigatório.',
                        'integer' => 'O número de páginas de degustação deve ser um número inteiro.',
                        'min' => 'O número de páginas de degustação não pode ser negativo.',
                    ]),
                Select::make('status')
                    ->label('Estado')
                    ->options(EbookStatus::options())
                    ->default(EbookStatus::Rascunho->value)
                    ->disabled()
                    ->dehydrated(false)
                    ->helperText('Gerido pelo upload e pela publicação.'),
                DateTimePicker::make('published_at')
                    ->label('Publicado em')
                    ->disabled()
                    ->dehydrated(false)
                    ->helperText('Preenchido quando o Ebook é publicado.'),
            ]);
    }
}
