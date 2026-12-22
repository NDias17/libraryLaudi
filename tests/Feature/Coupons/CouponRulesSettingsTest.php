<?php

declare(strict_types=1);

namespace Tests\Feature\Coupons;

use App\Filament\Pages\CouponRulesSettings;
use App\Models\CouponRule;
use App\Models\User;
use Database\Seeders\MedalSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CouponRulesSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->seed(MedalSeeder::class);
    }

    public function test_admin_opens_the_rules_page(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CouponRulesSettings::class)
            ->assertSuccessful()
            ->assertFormFieldExists('percentage_streak_5')
            ->assertFormFieldExists('valid_days_streak_5')
            ->assertFormFieldExists('active_streak_5')
            ->assertFormFieldExists('percentage_streak_100');
    }

    public function test_admin_saves_rules_and_only_affects_future_emissions(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CouponRulesSettings::class)
            ->fillForm([
                'percentage_streak_5' => 10,
                'valid_days_streak_5' => 7,
                'active_streak_5' => true,
                'percentage_streak_10' => 20,
                'valid_days_streak_10' => 5,
                'active_streak_10' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(2, CouponRule::query()->count());

        $five = CouponRule::query()
            ->whereHas('minimumMedal', fn ($query) => $query->where('code', 'streak_5'))
            ->sole();

        $this->assertSame(10, $five->percentage);
        $this->assertSame(7, $five->valid_days);
        $this->assertTrue($five->active);

        $ten = CouponRule::query()
            ->whereHas('minimumMedal', fn ($query) => $query->where('code', 'streak_10'))
            ->sole();

        $this->assertSame(20, $ten->percentage);
        $this->assertFalse($ten->active);

        // Guardar de novo actualiza a mesma regra em vez de duplicar.
        Livewire::test(CouponRulesSettings::class)
            ->fillForm([
                'percentage_streak_5' => 15,
                'valid_days_streak_5' => 9,
                'active_streak_5' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(2, CouponRule::query()->count());
        $this->assertSame(15, $five->fresh()->percentage);
    }

    public function test_an_active_rule_requires_percentage_and_days(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CouponRulesSettings::class)
            ->fillForm([
                'percentage_streak_5' => null,
                'valid_days_streak_5' => null,
                'active_streak_5' => true,
            ])
            ->call('save')
            ->assertHasFormErrors(['active_streak_5']);

        $this->assertDatabaseCount('coupon_rules', 0);
    }

    public function test_percentage_must_be_between_one_and_one_hundred(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CouponRulesSettings::class)
            ->fillForm([
                'percentage_streak_5' => 101,
                'valid_days_streak_5' => 7,
                'active_streak_5' => true,
            ])
            ->call('save')
            ->assertHasFormErrors(['percentage_streak_5']);

        $this->assertDatabaseCount('coupon_rules', 0);
    }

    public function test_developer_reads_but_does_not_save(): void
    {
        $developer = User::factory()->developer()->create();

        Livewire::actingAs($developer)
            ->test(CouponRulesSettings::class)
            ->assertSuccessful()
            ->assertFormFieldExists(
                'percentage_streak_5',
                fn ($field): bool => $field->isDisabled(),
            );

        Livewire::actingAs($developer)
            ->test(CouponRulesSettings::class)
            ->call('save')
            ->assertForbidden();

        $this->assertDatabaseCount('coupon_rules', 0);
    }

    public function test_reader_cannot_open_the_coupon_rules_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/painel/coupon-rules-settings')
            ->assertForbidden();
    }
}
