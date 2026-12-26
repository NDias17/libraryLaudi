<?php

namespace App\Filament\Pages;

use App\Enums\MedalType;
use App\Models\Medal;
use App\Models\PageRead;
use App\Models\ReadingSetting;
use App\Models\User;
use App\Services\Reading\ReadingRules;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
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
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Regras globais de leitura e limiares das medalhas.
 *
 * Só `admin` edita; `developer` consulta. Páginas por dia e folga aplicam-se
 * no dia seguinte em Luanda; segundos e visibilidade da folga são imediatos.
 *
 * @property-read Schema $form
 */
class ReadingRulesSettings extends Page
{
    /**
     * Medalhas cujo limiar é editável. As automáticas ficam de fora.
     *
     * @var array<string, array{name: string, type: MedalType, icon: string, threshold: int}>
     */
    private const MEDALS = [
        'streak_5' => ['name' => 'Cinco dias', 'type' => MedalType::Sequencia, 'icon' => 'flame', 'threshold' => 5],
        'streak_10' => ['name' => 'Dez dias', 'type' => MedalType::Sequencia, 'icon' => 'flame', 'threshold' => 10],
        'streak_20' => ['name' => 'Vinte dias', 'type' => MedalType::Sequencia, 'icon' => 'flame', 'threshold' => 20],
        'streak_30' => ['name' => 'Trinta dias', 'type' => MedalType::Sequencia, 'icon' => 'flame', 'threshold' => 30],
        'streak_60' => ['name' => 'Sessenta dias', 'type' => MedalType::Sequencia, 'icon' => 'flame', 'threshold' => 60],
        'streak_100' => ['name' => 'Cem dias', 'type' => MedalType::Sequencia, 'icon' => 'flame', 'threshold' => 100],
        'volume_100_pages' => ['name' => '100 páginas', 'type' => MedalType::Volume, 'icon' => 'award', 'threshold' => 100],
        'volume_500_pages' => ['name' => '500 páginas', 'type' => MedalType::Volume, 'icon' => 'award', 'threshold' => 500],
    ];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|UnitEnum|null $navigationGroup = 'Leitura';

    protected static ?string $navigationLabel = 'Regras de leitura';

    protected static ?string $title = 'Regras de leitura';

    protected static ?int $navigationSort = 10;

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
        return ['laudi-settings', 'laudi-settings-reading'];
    }

    public function mount(): void
    {
        $rules = app(ReadingRules::class)->effective();
        $settings = ReadingSetting::current();
        $hasPendingRules = $this->pendingApplyFrom() !== null;
        $pagesPerDay = $hasPendingRules && $settings?->pending_pages_per_day !== null
            ? $settings->pending_pages_per_day
            : $rules['pages_per_day'];
        $graceEnabled = $hasPendingRules && $settings?->pending_weekly_grace_enabled !== null
            ? $settings->pending_weekly_grace_enabled
            : $rules['weekly_grace_enabled'];

        $values = [
            'pages_per_day' => $pagesPerDay,
            'seconds_per_page' => $rules['seconds_per_page'],
            'weekly_grace_enabled' => $graceEnabled,
            'show_grace' => $rules['show_grace'],
        ];

        foreach (self::MEDALS as $code => $definition) {
            $medal = Medal::query()->where('code', $code)->first();

            $values["medal_{$code}"] = $medal instanceof Medal ? ($medal->threshold ?? $definition['threshold']) : $definition['threshold'];
        }

        $this->form->fill($values);
    }

    public function form(Schema $schema): Schema
    {
        $sequence = [];
        $volume = [];

        foreach (self::MEDALS as $code => $definition) {
            $field = TextInput::make("medal_{$code}")
                ->label($definition['name'])
                ->integer()
                ->minValue(1)
                ->maxValue(100000)
                ->required()
                ->disabled($this->isReadOnly());

            if ($definition['type'] === MedalType::Sequencia) {
                $sequence[] = $field;
            } else {
                $volume[] = $field;
            }
        }

        return $schema
            ->components([
                Tabs::make('regras')
                    ->contained(false)
                    ->tabs([
                        Tab::make('Contagem diária')->schema([
                            Placeholder::make('agendamento')
                                ->hiddenLabel()
                                ->content(fn (): HtmlString => new HtmlString(
                                    '<div class="laudi-info-callout laudi-info-callout-warning"><span class="laudi-info-dot" aria-hidden="true"></span><p>Páginas por dia e folga estão agendadas para '.e((string) $this->pendingApplyFrom()).'. Guardar outras regras mantém este agendamento.</p></div>',
                                ))
                                ->visible(fn (): bool => $this->pendingApplyFrom() !== null),
                            TextInput::make('pages_per_day')
                                ->label('Páginas por dia')
                                ->helperText('Aplica-se a partir do dia seguinte, em Luanda.')
                                ->integer()
                                ->minValue(1)
                                ->maxValue(50)
                                ->required()
                                ->disabled($this->isReadOnly()),
                            TextInput::make('seconds_per_page')
                                ->label('Segundos por página')
                                ->helperText('Aplica-se aos novos registos assim que guardares.')
                                ->integer()
                                ->minValue(1)
                                ->maxValue(60)
                                ->required()
                                ->disabled($this->isReadOnly()),
                            Toggle::make('weekly_grace_enabled')
                                ->label('Folga automática semanal')
                                ->helperText('Uma pausa por semana não quebra a sequência.')
                                ->disabled($this->isReadOnly()),
                            Toggle::make('show_grace')
                                ->label('Mostrar folga na biblioteca')
                                ->helperText('Só controla a apresentação.')
                                ->disabled($this->isReadOnly()),
                        ]),
                        Tab::make('Medalhas de sequência')->schema($sequence),
                        Tab::make('Medalhas de volume')->schema([
                            ...$volume,
                            Placeholder::make('automaticas')
                                ->content('«Primeira página» e «Primeiro livro» são automáticas e não têm limiar.'),
                        ]),
                    ])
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
                ->id('reading-rules-form')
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
                ->label('Guardar regras')
                ->icon('heroicon-m-check')
                ->submit('save')
                ->keyBindings(['mod+s']),
        ];
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $state = $this->form->getState();

        $this->validateThresholds($state);

        DB::transaction(function () use ($state): void {
            $this->saveRules($state);
            $this->saveMedals($state);
        });

        Notification::make()
            ->success()
            ->title('Regras guardadas.')
            ->body('Páginas por dia e folga aplicam-se a partir do dia seguinte; os limiares só afectam medalhas futuras.')
            ->send();

        $this->form->fill($state);
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function saveRules(array $state): void
    {
        // Aplica pendentes que já venceram antes de agendar novas alterações.
        app(ReadingRules::class)->effective();

        $settings = ReadingSetting::current();

        if ($settings === null) {
            $settings = new ReadingSetting([
                'pages_per_day' => (int) config('reading.pages_per_day', 5),
                'seconds_per_page' => (int) config('reading.seconds_per_page', 5),
                'weekly_grace_enabled' => (bool) config('reading.weekly_grace_enabled', true),
                'show_grace' => (bool) config('reading.show_grace', true),
            ]);
        }

        $settings->seconds_per_page = (int) $state['seconds_per_page'];
        $settings->show_grace = (bool) $state['show_grace'];

        $newPages = (int) $state['pages_per_day'];
        $newGrace = (bool) $state['weekly_grace_enabled'];
        $pendingPages = $settings->pending_pages_per_day;
        $pendingGrace = $settings->pending_weekly_grace_enabled;
        $effectivePages = $pendingPages ?? $settings->pages_per_day;
        $effectiveGrace = $pendingGrace ?? $settings->weekly_grace_enabled;

        if ($newPages !== $effectivePages || $newGrace !== $effectiveGrace) {
            $settings->pending_pages_per_day = $newPages;
            $settings->pending_weekly_grace_enabled = $newGrace;
            $settings->pending_apply_from = PageRead::dayFor(now())->addDay()->toDateString();
        } elseif (
            ($pendingPages !== null || $pendingGrace !== null)
            && $newPages === $settings->pages_per_day
            && $newGrace === $settings->weekly_grace_enabled
        ) {
            $settings->pending_pages_per_day = null;
            $settings->pending_weekly_grace_enabled = null;
            $settings->pending_apply_from = null;
        }

        $settings->save();
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function saveMedals(array $state): void
    {
        foreach (self::MEDALS as $code => $definition) {
            Medal::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => $definition['name'],
                    'type' => $definition['type'],
                    'icon' => $definition['icon'],
                    'threshold' => (int) $state["medal_{$code}"],
                ],
            );
        }
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function validateThresholds(array $state): void
    {
        $previous = 0;

        foreach (self::MEDALS as $code => $definition) {
            if ($definition['type'] !== MedalType::Sequencia) {
                continue;
            }

            $value = (int) $state["medal_{$code}"];

            if ($value <= $previous) {
                throw ValidationException::withMessages([
                    "data.medal_{$code}" => 'Os limiares de sequência têm de ser estritamente crescentes.',
                ]);
            }

            $previous = $value;
        }

        if ((int) $state['medal_volume_100_pages'] >= (int) $state['medal_volume_500_pages']) {
            throw ValidationException::withMessages([
                'data.medal_volume_500_pages' => 'O limiar de 500 páginas tem de ser superior ao de 100.',
            ]);
        }
    }

    private function pendingApplyFrom(): ?string
    {
        $settings = ReadingSetting::current();

        if ($settings?->pending_apply_from === null) {
            return null;
        }

        $applyFrom = Carbon::parse($settings->pending_apply_from)->toDateString();

        return PageRead::dayFor(now())->toDateString() < $applyFrom
            ? $applyFrom
            : null;
    }

    private function isReadOnly(): bool
    {
        return ! auth()->user()?->isAdmin();
    }
}
