<?php

declare(strict_types=1);

namespace Tests\Feature\Coupons;

use App\Enums\LegacyPublicationStatus;
use App\Jobs\IssueCouponsForEbook;
use App\Models\Coupon;
use App\Models\CouponRule;
use App\Models\Ebook;
use App\Models\Medal;
use App\Models\Purchase;
use App\Models\User;
use App\Models\UserMedal;
use App\Notifications\Coupons\CouponIssued;
use App\Services\Coupons\CouponIssuer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CouponIssuanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-09 10:00:00', 'Africa/Luanda'));
    }

    public function test_it_issues_one_coupon_using_the_highest_eligible_sequence_rule(): void
    {
        Notification::fake();

        $five = $this->sequenceMedal(5);
        $twenty = $this->sequenceMedal(20);
        $thirty = $this->sequenceMedal(30);

        $this->rule($five, 5, 10);
        $twentyRule = $this->rule($twenty, 20, 5);

        $readerFive = $this->readerWith($five);
        $readerTwenty = $this->readerWith($twenty);
        $readerThirty = $this->readerWith($thirty);
        $ebook = $this->ebook();

        $created = $this->issue($ebook);

        $this->assertSame(3, $created);
        $this->assertSame(5, $readerFive->coupons()->sole()->percentage);
        $this->assertSame(20, $readerTwenty->coupons()->sole()->percentage);
        $this->assertSame(20, $readerThirty->coupons()->sole()->percentage);

        $coupon = $readerTwenty->coupons()->sole();
        $this->assertSame($twentyRule->id, $coupon->coupon_rule_id);
        $this->assertTrue($coupon->valid_from->equalTo($ebook->first_published_at));
        $this->assertTrue(
            $coupon->valid_until->equalTo(
                $ebook->first_published_at->copy()->addDays(5),
            ),
        );
        $this->assertNull($coupon->status);

        Notification::assertSentTo(
            $readerTwenty,
            CouponIssued::class,
            fn (CouponIssued $notification): bool => $notification->via($readerTwenty) === ['mail', 'database'],
        );
        Notification::assertNotSentTo(
            $readerTwenty,
            CouponIssued::class,
            fn (CouponIssued $notification): bool => $notification->coupon->isNot($coupon),
        );
    }

    public function test_it_skips_readers_who_own_the_ebook_or_have_only_volume_medals(): void
    {
        Notification::fake();

        $sequence = $this->sequenceMedal(5);
        $this->rule($sequence, 10, 7);

        $owner = $this->readerWith($sequence);
        $ebook = $this->ebook();
        Purchase::factory()
            ->for($owner, 'user')
            ->for($ebook, 'ebook')
            ->approved()
            ->create();

        $noMedal = User::factory()->create();
        $volumeReader = $this->readerWith(Medal::factory()->volume(100)->create());
        $eligible = $this->readerWith($sequence);

        $created = $this->issue($ebook);

        $this->assertSame(1, $created);
        $this->assertTrue($eligible->coupons()->exists());
        $this->assertFalse($owner->coupons()->exists());
        $this->assertFalse($noMedal->coupons()->exists());
        $this->assertFalse($volumeReader->coupons()->exists());

        Notification::assertSentTo($eligible, CouponIssued::class);
        Notification::assertNotSentTo($owner, CouponIssued::class);
        Notification::assertNotSentTo($noMedal, CouponIssued::class);
    }

    public function test_it_is_idempotent_and_does_not_notify_twice(): void
    {
        Notification::fake();

        $medal = $this->sequenceMedal(5);
        $this->rule($medal, 10, 7);
        $reader = $this->readerWith($medal);
        $ebook = $this->ebook();

        $this->assertSame(1, $this->issue($ebook));
        $this->assertSame(0, $this->issue($ebook));

        $this->assertSame(1, $reader->coupons()->count());
        Notification::assertSentTimes(CouponIssued::class, 1);
    }

    public function test_it_ignores_inactive_rules_and_rules_that_are_not_for_sequence_medals(): void
    {
        Notification::fake();

        $sequence = $this->sequenceMedal(5);
        $this->rule($sequence, 10, 7, active: false);

        $volume = Medal::factory()->volume(100)->create();
        $this->rule($volume, 20, 5);
        $reader = $this->readerWith($volume);
        $ebook = $this->ebook();

        $this->assertSame(0, $this->issue($ebook));
        $this->assertFalse($reader->coupons()->exists());
        Notification::assertNothingSent();
    }

    public function test_publishing_dispatches_issuance_and_republishing_retries_until_issued(): void
    {
        Queue::fake();

        $ebook = Ebook::factory()->create();
        $ebook->publish();

        $this->assertNotNull($ebook->first_published_at);
        $this->assertNotNull($ebook->coupon_snapshot);
        $this->assertNull($ebook->coupons_issued_at);
        Queue::assertPushed(IssueCouponsForEbook::class, 1);

        $firstPublishedAt = $ebook->first_published_at->copy();

        $this->travel(1)->minutes();
        $ebook->unpublish();
        $ebook->publish();

        $this->assertTrue($ebook->first_published_at->equalTo($firstPublishedAt));
        Queue::assertPushed(IssueCouponsForEbook::class, 2);
    }

    public function test_the_snapshot_freezes_rules_and_medals_at_publication(): void
    {
        Notification::fake();

        $five = $this->sequenceMedal(5);
        $fiveRule = $this->rule($five, 10, 7);
        $reader = $this->readerWith($five);
        $ebook = $this->ebook();

        $issuer = app(CouponIssuer::class);
        $issuer->capture($ebook);

        // Alterações depois da publicação não podem mudar a fotografia.
        $fiveRule->update(['active' => false, 'percentage' => 50]);
        $twenty = $this->sequenceMedal(20);
        $this->rule($twenty, 30, 5);
        UserMedal::factory()
            ->for($reader, 'user')
            ->for($twenty, 'medal')
            ->create();

        $this->assertSame(1, $issuer->issueFor($ebook));

        $coupon = $reader->coupons()->sole();
        $this->assertSame(10, $coupon->percentage);
        $this->assertSame($fiveRule->id, $coupon->coupon_rule_id);
        $this->assertTrue($coupon->valid_until->equalTo(
            $ebook->first_published_at->copy()->addDays(7),
        ));
    }

    public function test_unpublishing_before_the_job_does_not_lose_issuance_on_republish(): void
    {
        Queue::fake();

        $medal = $this->sequenceMedal(5);
        $this->rule($medal, 10, 7);
        $reader = $this->readerWith($medal);
        $ebook = Ebook::factory()->create();

        $ebook->publish();
        $ebook->unpublish();

        $issuer = app(CouponIssuer::class);

        $this->assertSame(0, $issuer->issueFor($ebook));
        $this->assertNull($ebook->fresh()->coupons_issued_at);
        $this->assertFalse($reader->coupons()->exists());

        $ebook->publish();

        Queue::assertPushed(IssueCouponsForEbook::class, 2);
        $this->assertSame(1, $issuer->issueFor($ebook));
        $this->assertNotNull($ebook->fresh()->coupons_issued_at);
        $this->assertTrue($reader->coupons()->exists());
    }

    public function test_legacy_ebooks_marked_as_processed_do_not_issue_on_republish(): void
    {
        Queue::fake();

        $ebook = Ebook::factory()->create();
        $ebook->forceFill([
            'first_published_at' => now()->subYear(),
            'coupons_issued_at' => now(),
            'coupon_snapshot' => null,
            'legacy_publication_status' => LegacyPublicationStatus::PreviouslyPublished,
        ])->save();

        $ebook->publish();

        Queue::assertNotPushed(IssueCouponsForEbook::class);
        $this->assertSame(0, app(CouponIssuer::class)->issueFor($ebook));
        $this->assertSame(0, Coupon::query()->count());
    }

    public function test_a_coupon_is_not_issued_for_an_ebook_that_is_not_published(): void
    {
        $medal = $this->sequenceMedal(5);
        $this->rule($medal, 10, 7);
        $this->readerWith($medal);
        $ebook = Ebook::factory()->create(['first_published_at' => now()]);

        $this->assertSame(0, $this->issue($ebook));
        $this->assertSame(0, Coupon::query()->count());
    }

    public function test_an_unclassified_legacy_draft_cannot_be_published(): void
    {
        Queue::fake();

        $ebook = Ebook::factory()->create();
        $ebook->forceFill([
            'legacy_publication_status' => LegacyPublicationStatus::Unclassified,
        ])->save();

        $this->assertFalse($ebook->canBePublished());
        $this->expectException(\DomainException::class);
        $ebook->publish();
    }

    private function issue(Ebook $ebook): int
    {
        $issuer = app(CouponIssuer::class);
        $issuer->capture($ebook);

        return $issuer->issueFor($ebook);
    }

    private function sequenceMedal(int $threshold): Medal
    {
        return Medal::factory()->streak($threshold)->create();
    }

    private function rule(Medal $medal, int $percentage, int $days, bool $active = true): CouponRule
    {
        return CouponRule::factory()->create([
            'minimum_medal_id' => $medal->id,
            'percentage' => $percentage,
            'valid_days' => $days,
            'active' => $active,
        ]);
    }

    private function readerWith(Medal $medal): User
    {
        $reader = User::factory()->create();

        UserMedal::factory()
            ->for($reader, 'user')
            ->for($medal, 'medal')
            ->create();

        return $reader;
    }

    private function ebook(): Ebook
    {
        return Ebook::factory()->published()->create([
            'first_published_at' => now(),
        ]);
    }
}
