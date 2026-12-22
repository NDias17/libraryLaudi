<?php

namespace Tests\Feature\Reading;

use App\Models\ReadingSetting;
use App\Services\Reading\ReadingRules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReadingRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_without_a_settings_row_the_configuration_is_the_fallback(): void
    {
        config([
            'reading.pages_per_day' => 7,
            'reading.seconds_per_page' => 3,
            'reading.weekly_grace_enabled' => false,
            'reading.show_grace' => false,
        ]);

        $rules = app(ReadingRules::class)->effective();

        $this->assertSame(7, $rules['pages_per_day']);
        $this->assertSame(3, $rules['seconds_per_page']);
        $this->assertFalse($rules['weekly_grace_enabled']);
        $this->assertFalse($rules['show_grace']);
    }

    public function test_pending_pages_and_grace_apply_on_the_next_luanda_day(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 09:00:00', 'UTC'));

        ReadingSetting::query()->create([
            'pages_per_day' => 5,
            'seconds_per_page' => 5,
            'weekly_grace_enabled' => true,
            'show_grace' => true,
            'pending_pages_per_day' => 8,
            'pending_weekly_grace_enabled' => false,
            'pending_apply_from' => '2026-12-08',
        ]);

        $before = app(ReadingRules::class)->effective();

        $this->assertSame(5, $before['pages_per_day']);
        $this->assertTrue($before['weekly_grace_enabled']);

        $this->travelTo(Carbon::parse('2026-12-08 09:00:00', 'UTC'));

        $after = app(ReadingRules::class)->effective();

        $this->assertSame(8, $after['pages_per_day']);
        $this->assertFalse($after['weekly_grace_enabled']);

        $settings = ReadingSetting::query()->firstOrFail();

        $this->assertSame(8, $settings->pages_per_day);
        $this->assertFalse($settings->weekly_grace_enabled);
        $this->assertNull($settings->pending_pages_per_day);
        $this->assertNull($settings->pending_weekly_grace_enabled);
        $this->assertNull($settings->pending_apply_from);
    }

    public function test_seconds_and_show_grace_are_immediate(): void
    {
        $settings = ReadingSetting::query()->create([
            'pages_per_day' => 5,
            'seconds_per_page' => 5,
            'weekly_grace_enabled' => true,
            'show_grace' => true,
        ]);

        $settings->update([
            'seconds_per_page' => 9,
            'show_grace' => false,
        ]);

        $rules = app(ReadingRules::class)->effective();

        $this->assertSame(9, $rules['seconds_per_page']);
        $this->assertFalse($rules['show_grace']);
    }
}
