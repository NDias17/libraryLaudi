<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\CouponRule;
use App\Models\Medal;
use App\Models\User;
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
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Regras de cupões por medalha de sequência.
 *
 * Só `admin` edita; `developer` consulta. As alterações afectam apenas
 * emissões futuras; cupões já emitidos conservam percentagem e validade.
 *
 * @property-read Schema $form
 */
class CouponRulesSettings extends Page
{
    /**
     * @var array<string, string>
     */
    private const MEDALS = [
        'streak_5' => 'Cinco dias',
        'streak_10' => 'Dez dias',
        'streak_20' => 'Vinte dias',
        'streak_30' => 'Trinta dias',
        'streak_60' => 'Sessenta dias',
        'streak_100' => 'Cem dias',
    ];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'Leitura';

    protected static ?string $navigationLabel = 'Regras de cupões';

    protected static ?string $title = 'Regras de cupões';

    protected static ?int $navigationSort = 11;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->role->canAccessPanel();
    }

    public function mount(): void
    {
        $medals = $this->medals();
        $rules = CouponRule::query()
            ->whereIn('minimum_medal_id', $medals->pluck('id'))
            ->get()
            ->keyBy('minimum_medal_id');

        $values = [];

        foreach (self::MEDALS as $code => $name) {
            $medal = $medals->get($code);
            $rule = $medal instanceof Medal ? $rules->get($medal->id) : null;

            $values["percentage_{$code}"] = $rule instanceof CouponRule ? $rule->percentage : null;
            $values["valid_days_{$code}"] = $rule instanceof CouponRule ? $rule->valid_days : null;
            $values["active_{$code}"] = $rule instanceof CouponRule && $rule->active;
        }

        $this->form->fill($values);
    }

    public function form(Schema $schema): Schema
    {
        $sections = [];

        foreach (self::MEDALS as $code => $name) {
            $sections[] = Section::make($name)
                ->description('Aplica-se apenas a novas emissões.')
                ->schema([
                    Grid::make(2)->schema([
                        TextInput::make("percentage_{$code}")
                            ->label('Percentagem')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(100)
                            ->suffix('%')
                            ->disabled($this->isReadOnly()),
                        TextInput::make("valid_days_{$code}")
                            ->label('Dias de validade')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(3650)
                            ->suffix('dias')
                            ->disabled($this->isReadOnly()),
                        Toggle::make("active_{$code}")
                            ->label('Activa')
                            ->helperText('Uma regra activa exige percentagem e dias preenchidos.')
                            ->disabled($this->isReadOnly()),
                    ]),
                ]);
        }

        return $schema
            ->components([
                Placeholder::make('aviso')
                    ->hiddenLabel()
                    ->content(fn (): HtmlString => new HtmlString(
                        '<div class="laudi-info-callout"><span class="laudi-info-dot" aria-hidden="true"></span><p>Alterações só afectam novas emissões. Cupões já emitidos conservam a percentagem e a validade originais.</p></div>',
                    ))
                    ->columnSpanFull(),
                Placeholder::make('sem_regras')
                    ->hiddenLabel()
                    ->content(fn (): HtmlString => new HtmlString(
                        '<div class="laudi-empty-inline"><p class="laudi-empty-inline-title">Ainda não existem regras activas</p><p>Os valores dependem da confirmação da Laura.</p></div>',
                    ))
                    ->visible(fn (): bool => CouponRule::query()->where('active', true)->doesntExist())
                    ->columnSpanFull(),
                ...$sections,
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('coupon-rules-form')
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
                ->submit('save')
                ->keyBindings(['mod+s']),
        ];
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $state = $this->form->getState();
        $this->validateRules($state);

        $medals = $this->medals();

        DB::transaction(function () use ($state, $medals): void {
            foreach (self::MEDALS as $code => $name) {
                $medal = $medals->get($code);

                if (! $medal instanceof Medal) {
                    continue;
                }

                $rule = CouponRule::query()
                    ->where('minimum_medal_id', $medal->id)
                    ->first();

                $percentage = $state["percentage_{$code}"] ?? null;
                $validDays = $state["valid_days_{$code}"] ?? null;
                $active = (bool) ($state["active_{$code}"] ?? false);
                $hasValues = $percentage !== null && $percentage !== ''
                    && $validDays !== null && $validDays !== '';

                if (! $hasValues) {
                    $rule?->update(['active' => false]);

                    continue;
                }

                CouponRule::query()->updateOrCreate(
                    ['minimum_medal_id' => $medal->id],
                    [
                        'percentage' => (int) $percentage,
                        'valid_days' => (int) $validDays,
                        'active' => $active,
                    ],
                );
            }
        });

        Notification::make()
            ->success()
            ->title('Regras de cupões guardadas.')
            ->body('As alterações aplicam-se apenas a novas emissões.')
            ->send();

        $this->form->fill($state);
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function validateRules(array $state): void
    {
        $errors = [];

        foreach (self::MEDALS as $code => $name) {
            $percentage = $state["percentage_{$code}"] ?? null;
            $validDays = $state["valid_days_{$code}"] ?? null;
            $active = (bool) ($state["active_{$code}"] ?? false);
            $hasValues = $percentage !== null && $percentage !== ''
                && $validDays !== null && $validDays !== '';

            if ($active && ! $hasValues) {
                $errors["data.active_{$code}"] = 'Preenche a percentagem e os dias antes de activar.';

                continue;
            }

            if ($percentage !== null && $percentage !== ''
                && ((int) $percentage < 1 || (int) $percentage > 100)) {
                $errors["data.percentage_{$code}"] = 'A percentagem tem de estar entre 1 e 100.';
            }

            if ($validDays !== null && $validDays !== ''
                && (int) $validDays < 1) {
                $errors["data.valid_days_{$code}"] = 'Os dias de validade têm de ser positivos.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @return Collection<string, Medal>
     */
    private function medals(): Collection
    {
        return Medal::query()
            ->whereIn('code', array_keys(self::MEDALS))
            ->get()
            ->keyBy('code');
    }

    private function isReadOnly(): bool
    {
        return ! auth()->user()?->isAdmin();
    }
}
