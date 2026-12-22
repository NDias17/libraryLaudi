<?php

namespace Tests\Feature\Filament;

use App\Filament\Pages\ReadingRulesSettings;
use App\Models\Medal;
use App\Models\ReadingSetting;
use App\Models\User;
use App\Services\Reading\ReadingRules;
use Database\Seeders\MedalSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class ReadingRulesSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->seed(MedalSeeder::class);
        $this->travelTo(Carbon::parse('2026-12-07 09:00:00', 'UTC'));
    }

    public function test_admin_opens_the_rules_page(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ReadingRulesSettings::class)
            ->assertSuccessful()
            ->assertFormFieldExists('pages_per_day')
            ->assertFormFieldExists('seconds_per_page')
            ->assertFormFieldExists('weekly_grace_enabled')
            ->assertFormFieldExists('medal_streak_5')
            ->assertFormFieldExists('medal_volume_500_pages');
    }

    public function test_admin_schedules_reading_rules_and_updates_medal_thresholds(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ReadingRulesSettings::class)
            ->fillForm($this->state([
                'pages_per_day' => 7,
                'seconds_per_page' => 9,
                'weekly_grace_enabled' => false,
                'show_grace' => false,
                'medal_streak_5' => 6,
                'medal_streak_10' => 11,
                'medal_volume_100_pages' => 150,
                'medal_volume_500_pages' => 600,
            ]))
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = ReadingSetting::query()->firstOrFail();

        $this->assertSame(5, $settings->pages_per_day);
        $this->assertSame(9, $settings->seconds_per_page);
        $this->assertTrue($settings->weekly_grace_enabled);
        $this->assertFalse($settings->show_grace);
        $this->assertSame(7, $settings->pending_pages_per_day);
        $this->assertFalse($settings->pending_weekly_grace_enabled);
        $this->assertSame('2026-12-08', $settings->pending_apply_from?->toDateString());

        $this->assertSame(6, Medal::query()->where('code', 'streak_5')->value('threshold'));
        $this->assertSame(11, Medal::query()->where('code', 'streak_10')->value('threshold'));

        $before = app(ReadingRules::class)->effective();
        $this->assertSame(5, $before['pages_per_day']);
        $this->assertTrue($before['weekly_grace_enabled']);

        $this->travelTo(Carbon::parse('2026-12-08 09:00:00', 'UTC'));

        $after = app(ReadingRules::class)->effective();
        $this->assertSame(7, $after['pages_per_day']);
        $this->assertFalse($after['weekly_grace_enabled']);
    }

    public function test_reopening_and_saving_an_immediate_rule_keeps_the_scheduled_rules(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ReadingRulesSettings::class)
            ->fillForm($this->state([
                'pages_per_day' => 7,
                'weekly_grace_enabled' => false,
            ]))
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = ReadingSetting::query()->firstOrFail();
        $this->assertSame(7, $settings->pending_pages_per_day);
        $this->assertFalse($settings->pending_weekly_grace_enabled);

        Livewire::test(ReadingRulesSettings::class)
            ->assertSet('data.pages_per_day', 7)
            ->assertSet('data.weekly_grace_enabled', false)
            ->fillForm($this->state([
                'pages_per_day' => 7,
                'weekly_grace_enabled' => false,
                'seconds_per_page' => 9,
            ]))
            ->call('save')
            ->assertHasNoFormErrors();

        $settings->refresh();

        $this->assertSame(5, $settings->pages_per_day);
        $this->assertSame(7, $settings->pending_pages_per_day);
        $this->assertFalse($settings->pending_weekly_grace_enabled);
        $this->assertSame(9, $settings->seconds_per_page);
        $this->assertSame('2026-12-08', $settings->pending_apply_from?->toDateString());
    }

    public function test_sequence_thresholds_must_be_strictly_increasing(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ReadingRulesSettings::class)
            ->fillForm($this->state([
                'medal_streak_5' => 10,
                'medal_streak_10' => 5,
            ]))
            ->call('save')
            ->assertHasFormErrors(['medal_streak_10']);

        $this->assertDatabaseCount('reading_settings', 0);
    }

    public function test_volume_thresholds_must_be_increasing(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ReadingRulesSettings::class)
            ->fillForm($this->state([
                'medal_volume_100_pages' => 500,
                'medal_volume_500_pages' => 100,
            ]))
            ->call('save')
            ->assertHasFormErrors(['medal_volume_500_pages']);

        $this->assertDatabaseCount('reading_settings', 0);
    }

    public function test_developer_reads_but_does_not_save(): void
    {
        $developer = User::factory()->developer()->create();

        Livewire::actingAs($developer)
            ->test(ReadingRulesSettings::class)
            ->assertSuccessful()
            ->assertFormFieldExists('pages_per_day', fn ($field): bool => $field->isDisabled());

        Livewire::actingAs($developer)
            ->test(ReadingRulesSettings::class)
            ->call('save')
            ->assertForbidden();

        $this->assertDatabaseCount('reading_settings', 0);
    }

    public function test_reader_cannot_open_the_rules_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/painel/reading-rules-settings')
            ->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function state(array $overrides = []): array
    {
        return array_merge([
            'pages_per_day' => 5,
            'seconds_per_page' => 5,
            'weekly_grace_enabled' => true,
            'show_grace' => true,
            'medal_streak_5' => 5,
            'medal_streak_10' => 10,
            'medal_streak_20' => 20,
            'medal_streak_30' => 30,
            'medal_streak_60' => 60,
            'medal_streak_100' => 100,
            'medal_volume_100_pages' => 100,
            'medal_volume_500_pages' => 500,
        ], $overrides);
    }
}
