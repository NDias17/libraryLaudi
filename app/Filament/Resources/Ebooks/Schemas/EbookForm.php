<?php

namespace App\Filament\Resources\Ebooks\Schemas;

use App\Enums\EbookStatus;
use App\Models\Ebook;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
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
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Set $set, ?string $state): mixed => $set('slug', Str::slug((string) $state)))
                    ->helperText(fn (Get $get): string => 'URL: /biblioteca/'.(Str::slug((string) $get('slug')) ?: 'slug-do-ebook').'. Gerado a partir do título; use letras minúsculas, números e hífen.')
                    ->rule('regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                    ->validationMessages([
                        'required' => 'O slug é obrigatório.',
                        'unique' => 'Já existe um Ebook com este slug.',
                        'max' => 'O slug não pode ter mais de :max caracteres.',
                        'regex' => 'O slug só pode conter letras minúsculas, números e hífens, sem espaços no início ou no fim.',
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
                    ->rule(function (Get $get): \Closure {
                        return function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                            $pageCount = (int) $get('page_count');

                            if (filled($get('pdf_upload'))) {
                                return;
                            }

                            if ($pageCount > 0 && (int) $value > $pageCount) {
                                $fail("A degustação não pode ultrapassar as {$pageCount} páginas processadas.");
                            }
                        };
                    })
                    ->helperText(fn (Get $get): string => filled($get('pdf_upload'))
                        ? 'O total será actualizado depois do processamento deste PDF; a degustação será validada contra o novo total.'
                        : ((int) $get('page_count') > 0
                            ? 'Indica quantas páginas ficam disponíveis para degustação (máximo: '.$get('page_count').').'
                            : 'Indica quantas páginas ficam disponíveis para degustação. O limite será validado depois do processamento do PDF.'))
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
                Placeholder::make('publication_blockers')
                    ->label('Estado e próximo passo')
                    ->content(function (?Ebook $record): string {
                        if (! $record) {
                            return 'Depois de criar o Ebook e processar o PDF, esta área mostra o estado de publicação.';
                        }

                        $blockers = $record->publicationBlockers();

                        return $blockers === []
                            ? 'Pronto para publicar. Usa a acção «Publicar» no topo desta página.'
                            : implode(' ', $blockers);
                    })
                    ->columnSpanFull(),

            ]);
    }
}
