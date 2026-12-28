<?php

namespace App\Filament\Pages;

use App\Models\Ebook;
use App\Models\SiteContent;
use App\Models\User;
use App\Support\SiteContent\SiteContentSchema;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Editor do conteúdo público definido em `docs/design/landing.md`.
 *
 * Só `admin` edita. `developer` entra em modo de leitura para conseguir
 * consultar a configuração sem alterar textos, contactos ou preços.
 *
 * @property-read Schema $form
 */
class SiteContentSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Conteúdo';

    protected static ?string $navigationLabel = 'Conteúdo do site';

    protected static ?string $title = 'Conteúdo do site';

    protected static ?int $navigationSort = 50;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->role->canAccessPanel();
    }

    /**
     * @return array<string>
     */
    public function getPageClasses(): array
    {
        return ['laudi-settings', 'laudi-settings-content'];
    }

    public function mount(): void
    {
        $this->form->fill(SiteContent::formValues());
    }

    public function form(Schema $schema): Schema
    {
        $tabs = [];

        foreach (SiteContentSchema::sections() as $title => $fields) {
            $components = [];

            foreach ($fields as $key => $definition) {
                if (($definition['hidden_in_panel'] ?? false) === true) {
                    continue;
                }

                $components[] = $this->field($key, $definition);
            }

            $tabs[] = Tab::make($title)->schema($components);
        }

        return $schema
            ->components([
                Tabs::make('conteudo')
                    ->contained(false)
                    ->tabs($tabs)
                    ->persistTabInQueryString(),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.partials.read-only-banner')
                ->visible(fn (): bool => $this->isReadOnly()),
            Form::make([EmbeddedSchema::make('form')])
                ->id('site-content-form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make($this->getFormActions())
                        ->key('form-actions'),
                ]),
        ]);
    }

    /**
     * @return array<int, Action>
     */
    protected function getFormActions(): array
    {
        if ($this->isReadOnly()) {
            return [];
        }

        return [
            Action::make('save')
                ->label('Guardar conteúdo')
                ->icon('heroicon-m-check')
                ->submit('save')
                ->keyBindings(['mod+s']),
        ];
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $state = $this->form->getState();
        $values = [];

        foreach ($state as $field => $value) {
            $key = SiteContentSchema::keyFromField((string) $field);

            if ($key !== null) {
                $values[$key] = $value;
            }
        }

        SiteContent::putMany($values, auth()->user());

        Notification::make()
            ->success()
            ->title('Conteúdo guardado.')
            ->body('A landing usa estes valores no próximo carregamento.')
            ->send();

        $this->form->fill(SiteContent::formValues());
    }

    private function isReadOnly(): bool
    {
        return ! auth()->user()?->isAdmin();
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function field(string $key, array $definition): mixed
    {
        $field = SiteContentSchema::fieldName($key);
        $label = $definition['label'];
        $help = $definition['help'] ?? null;
        $disabled = $this->isReadOnly();

        return match ($definition['type']) {
            'boolean' => Toggle::make($field)
                ->label($label)
                ->helperText($help)
                ->disabled($disabled),

            'textarea' => Textarea::make($field)
                ->label($label)
                ->helperText($help)
                ->rows(4)
                ->maxLength(5000)
                ->disabled($disabled)
                ->columnSpanFull(),

            'url' => TextInput::make($field)
                ->label($label)
                ->helperText($help)
                ->maxLength(2048)
                ->rules(['nullable', 'string', 'max:2048', 'regex:/^(\/|https?:\/\/).+$/i'])
                ->validationMessages([
                    'regex' => 'Indica um caminho interno (ex.: /biblioteca) ou um URL completo.',
                ])
                ->disabled($disabled),

            'email' => TextInput::make($field)
                ->label($label)
                ->helperText($help)
                ->email()
                ->maxLength(255)
                ->disabled($disabled),

            'image' => FileUpload::make($field)
                ->label($label)
                ->helperText($help)
                ->placeholder('Arrasta um ficheiro ou selecciona')
                ->image()
                ->maxSize(5120)
                ->disk('public')
                ->directory('site-content')
                ->visibility('public')
                ->disabled($disabled),

            'json' => $this->jsonField($field, $definition, $disabled),

            default => TextInput::make($field)
                ->label($label)
                ->helperText($help)
                ->maxLength(500)
                ->disabled($disabled),
        };
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function jsonField(string $field, array $definition, bool $disabled): mixed
    {
        return match ($definition['format'] ?? null) {
            'steps' => Repeater::make($field)
                ->label($definition['label'])
                ->helperText($definition['help'] ?? null)
                ->schema([
                    TextInput::make('title')
                        ->label('Título')
                        ->required()
                        ->maxLength(120),
                    Textarea::make('body')
                        ->label('Texto')
                        ->rows(2)
                        ->maxLength(500),
                ])
                ->maxItems(6)
                ->reorderable()
                ->collapsible()
                ->columnSpanFull()
                ->disabled($disabled),

            'faq' => Repeater::make($field)
                ->label($definition['label'])
                ->helperText($definition['help'] ?? null)
                ->schema([
                    TextInput::make('question')
                        ->label('Pergunta')
                        ->required()
                        ->maxLength(200),
                    Textarea::make('answer')
                        ->label('Resposta')
                        ->rows(3)
                        ->maxLength(2000),
                ])
                ->maxItems(10)
                ->reorderable()
                ->collapsible()
                ->columnSpanFull()
                ->disabled($disabled),

            'tags' => Select::make($field)
                ->label($definition['label'])
                ->helperText($definition['help'] ?? null)
                ->multiple()
                ->searchable()
                ->options(fn (): array => Ebook::query()
                    ->published()
                    ->orderBy('title')
                    ->pluck('title', 'slug')
                    ->all())
                ->disabled($disabled),

            default => Textarea::make($field)
                ->label($definition['label'])
                ->helperText($definition['help'] ?? null)
                ->rows(4)
                ->rules(['json'])
                ->columnSpanFull()
                ->disabled($disabled),
        };
    }
}
