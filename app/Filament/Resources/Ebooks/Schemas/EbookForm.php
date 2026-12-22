<?php

namespace App\Filament\Resources\Ebooks\Schemas;

use App\Enums\EbookStatus;
use App\Models\Ebook;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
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
                FileUpload::make('cover_path')
                    ->label('Capa')
                    ->disk(Ebook::COVER_DISK)
                    ->directory('capas')
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize((int) config('ebooks.cover_max_kb'))
                    ->deletable(false)
                    ->preventFilePathTampering()
                    ->helperText('JPG, PNG ou WebP até '.((int) config('ebooks.cover_max_kb') / 1024).' MB. A capa anterior é apagada quando é substituída.')
                    ->validationMessages([
                        'image' => 'A capa tem de ser uma imagem.',
                        'mimetypes' => 'A capa deve ser JPG, PNG ou WebP.',
                        'max' => 'A capa não pode ter mais de :max KB.',
                    ]),
                FileUpload::make('pdf_upload')
                    ->label('PDF do Ebook')
                    ->disk(Ebook::CONTENT_DISK)
                    ->directory('originals')
                    ->acceptedFileTypes(['application/pdf'])
                    ->maxSize((int) config('ebooks.pdf_max_kb'))
                    ->preventFilePathTampering()
                    ->helperText('Apenas PDF até '.((int) config('ebooks.pdf_max_kb') / 1024).' MB. O processamento começa depois de gravar o Ebook.')
                    ->validationMessages([
                        'mimetypes' => 'O ficheiro tem de ser um PDF.',
                        'max' => 'O PDF não pode ter mais de :max KB.',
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
                TextInput::make('page_count')
                    ->label('Páginas processadas')
                    ->numeric()
                    ->disabled()
                    ->dehydrated(false)
                    ->helperText('Preenchido pelo processamento do PDF.'),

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
                Textarea::make('processing_error')
                    ->label('Erro de processamento')
                    ->disabled()
                    ->dehydrated(false)
                    ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Str::limit($state, 500))
                    ->placeholder('—')
                    ->columnSpanFull()
                    ->helperText('Visível apenas no painel; o texto é truncado.'),

            ]);
    }
}
