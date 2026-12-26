<?php

namespace App\Filament\Resources\Ebooks\Schemas;

use App\Enums\EbookStatus;
use App\Models\Ebook;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class EbookForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(['default' => 1, 'lg' => 2])
                    ->schema([
                        Section::make('Informação')
                            ->schema([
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
                                    ->helperText('Gerado a partir do título. Pode ser editado.')
                                    ->rule('regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                                    ->validationMessages([
                                        'required' => 'O slug é obrigatório.',
                                        'unique' => 'Já existe um Ebook com este slug.',
                                        'max' => 'O slug não pode ter mais de :max caracteres.',
                                        'regex' => 'O slug só pode conter letras minúsculas, números e hífens, sem espaços no início ou no fim.',
                                    ]),
                                Textarea::make('description')
                                    ->label('Descrição')
                                    ->rows(4),
                                Grid::make(2)
                                    ->schema([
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
                                    ]),
                            ])
                            ->columnSpan(1),

                        Grid::make(1)
                            ->schema([
                                Section::make('Ficheiros')
                                    ->schema([
                                        FileUpload::make('cover_path')
                                            ->label('Capa')
                                            ->placeholder('Arrasta um ficheiro ou selecciona')
                                            ->disk(Ebook::COVER_DISK)
                                            ->directory('capas')
                                            ->image()
                                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                            ->maxSize((int) config('ebooks.cover_max_kb'))
                                            ->deletable(false)
                                            ->preventFilePathTampering()
                                            ->imagePreviewHeight('180')
                                            ->panelLayout('grid')
                                            ->helperText('JPG, PNG ou WebP até '.((int) config('ebooks.cover_max_kb') / 1024).' MB. A capa anterior é apagada quando é substituída.')
                                            ->validationMessages([
                                                'image' => 'A capa tem de ser uma imagem.',
                                                'mimetypes' => 'A capa deve ser JPG, PNG ou WebP.',
                                                'max' => 'A capa não pode ter mais de :max KB.',
                                            ]),
                                        FileUpload::make('pdf_upload')
                                            ->label('PDF do Ebook')
                                            ->placeholder('Arrasta um ficheiro ou selecciona')
                                            ->disk(Ebook::CONTENT_DISK)
                                            ->directory('originals')
                                            ->acceptedFileTypes(['application/pdf'])
                                            ->maxSize((int) config('ebooks.pdf_max_kb'))
                                            ->preventFilePathTampering()
                                            // O PDF vive no disco privado e não tem pré-visualização
                                            // de imagem no FilePond; o original actual abre pela rota
                                            // autenticada indicada abaixo.
                                            ->previewable(false)
                                            ->helperText('Apenas PDF até '.((int) config('ebooks.pdf_max_kb') / 1024).' MB. O processamento começa depois de gravar.')
                                            ->validationMessages([
                                                'mimetypes' => 'O ficheiro tem de ser um PDF.',
                                                'max' => 'O PDF não pode ter mais de :max KB.',
                                            ]),
                                        Placeholder::make('current_pdf')
                                            ->hiddenLabel()
                                            ->visible(fn (?Ebook $record): bool => $record instanceof Ebook && filled($record->original_path))
                                            ->content(fn (?Ebook $record): HtmlString|string => $record instanceof Ebook && filled($record->original_path)
                                                ? new HtmlString(view('filament.ebook-current-pdf', ['ebook' => $record])->render())
                                                : '')
                                            ->columnSpanFull(),
                                    ])
                                    ->columnSpanFull(),

                                Section::make('Publicação')
                                    ->heading(function (?Ebook $record): HtmlString {
                                        if (! $record instanceof Ebook) {
                                            return new HtmlString('<span class="laudi-section-title-row"><span>Publicação</span><span class="laudi-badge laudi-badge-rascunho">Rascunho</span></span>');
                                        }

                                        $status = $record->status;

                                        return new HtmlString(
                                            '<span class="laudi-section-title-row"><span>Publicação</span><span class="laudi-badge laudi-badge-'.e($status->value).'">'.e($status->label()).'</span></span>',
                                        );
                                    })
                                    ->schema([
                                        Grid::make(2)
                                            ->schema([
                                                TextInput::make('page_count')
                                                    ->label('Páginas processadas')
                                                    ->numeric()
                                                    ->disabled()
                                                    ->dehydrated(false)
                                                    ->helperText('Preenchido pelo processamento do PDF.'),
                                                TextInput::make('published_at')
                                                    ->label('Publicado em')
                                                    ->disabled()
                                                    ->dehydrated(false)
                                                    ->formatStateUsing(fn (mixed $state): string => blank($state)
                                                        ? '—'
                                                        : Carbon::parse($state)->format('d/m/Y H:i'))
                                                    ->helperText('Preenchido na publicação.'),
                                            ]),
                                        Select::make('status')
                                            ->label('Estado')
                                            ->options(EbookStatus::options())
                                            ->default(EbookStatus::Rascunho->value)
                                            ->disabled()
                                            ->dehydrated(false)
                                            ->hidden(),
                                        Placeholder::make('processing_state')
                                            ->hiddenLabel()
                                            ->visible(fn (?Ebook $record): bool => $record === null || $record->status === EbookStatus::AProcessar)
                                            ->content(fn (?Ebook $record): HtmlString => new HtmlString(view('filament.ebook-processing-state', [
                                                'ebook' => $record?->refresh(),
                                            ])->render()))
                                            ->columnSpanFull(),
                                        Placeholder::make('publication_blockers')
                                            ->hiddenLabel()
                                            ->content(function (?Ebook $record): HtmlString|string {
                                                if (! $record) {
                                                    return '';
                                                }

                                                return new HtmlString(view('filament.ebook-publication-status', [
                                                    'ebook' => $record->refresh(),
                                                ])->render());
                                            })
                                            ->columnSpanFull(),
                                        Textarea::make('processing_error')
                                            ->label('Erro de processamento')
                                            ->disabled()
                                            ->dehydrated(false)
                                            ->visible(fn (?Ebook $record): bool => $record instanceof Ebook && filled($record->processing_error))
                                            ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Str::limit($state, 500))
                                            ->placeholder('—')
                                            ->columnSpanFull()
                                            ->helperText('Visível apenas no painel.'),
                                    ])
                                    ->columnSpanFull(),
                            ])
                            ->columnSpan(1),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
