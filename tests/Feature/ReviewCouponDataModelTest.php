<?php

namespace Tests\Feature;

use App\Enums\CouponStatus;
use App\Models\Coupon;
use App\Models\CouponRule;
use App\Models\Ebook;
use App\Models\Medal;
use App\Models\Purchase;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewCouponDataModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_review_belongs_to_a_reader_and_an_ebook_and_casts_its_fields(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();

        $review = Review::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->hidden('Motivo apresentado à autora.')
            ->create(['rating' => '4']);

        $this->assertTrue($review->user->is($reader));
        $this->assertTrue($review->ebook->is($ebook));
        $this->assertSame(4, $review->rating);
        $this->assertFalse($review->isVisible());
        $this->assertSame('Motivo apresentado à autora.', $review->hidden_reason);
        $this->assertNotNull($review->hidden_at);
        $this->assertSame(1, $reader->reviews()->count());
        $this->assertSame(1, $ebook->reviews()->count());
        $this->assertSame(0, Review::visible()->count());
    }

    public function test_a_reader_cannot_have_two_reviews_for_the_same_ebook(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();

        Review::factory()->for($reader, 'user')->for($ebook, 'ebook')->create();

        $this->expectException(QueryException::class);

        Review::factory()->for($reader, 'user')->for($ebook, 'ebook')->create();
    }

    public function test_a_coupon_rule_belongs_to_its_minimum_medal_and_is_inactive_by_default(): void
    {
        $rule = CouponRule::factory()->create();

        $this->assertInstanceOf(Medal::class, $rule->minimumMedal);
        $this->assertSame(10, $rule->percentage);
        $this->assertSame(7, $rule->valid_days);
        $this->assertFalse($rule->active);
        $this->assertSame(1, $rule->minimumMedal->couponRules()->count());

        $rule->update(['active' => true]);

        $this->assertTrue($rule->fresh()->active);
    }

    public function test_coupon_factories_cover_available_reserved_used_and_expired_states(): void
    {
        $available = Coupon::factory()->available()->create();
        $reserved = Coupon::factory()->reserved()->create();
        $used = Coupon::factory()->used()->create();
        $expired = Coupon::factory()->expired()->create();

        $this->assertTrue($available->isAvailable());
        $this->assertFalse($available->isExpired());
        $this->assertNull($available->status);

        $this->assertSame(CouponStatus::Reservado, $reserved->status);
        $this->assertNotNull($reserved->purchase_id);
        $this->assertFalse($reserved->isAvailable());
        $this->assertFalse($reserved->isExpired());
        $this->assertTrue($reserved->purchase->isActive());

        $this->assertSame(CouponStatus::Usado, $used->status);
        $this->assertNotNull($used->purchase_id);
        $this->assertTrue($used->purchase->isApproved());
        $this->assertTrue($used->purchase->coupon->is($used));

        $this->assertNull($expired->status);
        $this->assertFalse($expired->isAvailable());
        $this->assertTrue($expired->isExpired());
    }

    public function test_a_coupon_belongs_to_its_rule_reader_ebook_and_optional_purchase(): void
    {
        $coupon = Coupon::factory()->available()->create();

        $this->assertInstanceOf(CouponRule::class, $coupon->couponRule);
        $this->assertInstanceOf(User::class, $coupon->user);
        $this->assertInstanceOf(Ebook::class, $coupon->ebook);
        $this->assertNull($coupon->purchase);
        $this->assertSame(10, $coupon->percentage);
        $this->assertNotEmpty($coupon->code);
        $this->assertNotNull($coupon->valid_from);
        $this->assertNotNull($coupon->valid_until);
    }

    public function test_coupon_code_is_unique(): void
    {
        Coupon::factory()->create(['code' => 'LM-UNIQUE-CODE']);

        $this->expectException(QueryException::class);

        Coupon::factory()->create(['code' => 'LM-UNIQUE-CODE']);
    }

    public function test_a_rule_reader_and_ebook_combination_can_only_have_one_coupon(): void
    {
        $rule = CouponRule::factory()->create();
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();

        Coupon::factory()->for($rule, 'couponRule')->for($reader, 'user')->for($ebook, 'ebook')->create();

        $this->expectException(QueryException::class);

        Coupon::factory()->for($rule, 'couponRule')->for($reader, 'user')->for($ebook, 'ebook')->create();
    }

    public function test_a_reader_and_ebook_cannot_receive_coupons_from_different_rules(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();
        $firstRule = CouponRule::factory()->create();
        $secondRule = CouponRule::factory()->create();

        Coupon::factory()->for($firstRule, 'couponRule')->for($reader, 'user')->for($ebook, 'ebook')->create();

        $this->expectException(QueryException::class);

        Coupon::factory()->for($secondRule, 'couponRule')->for($reader, 'user')->for($ebook, 'ebook')->create();
    }

    public function test_a_purchase_can_be_associated_with_at_most_one_coupon(): void
    {
        $purchase = Purchase::factory()->create();

        Coupon::factory()->create(['purchase_id' => $purchase->id]);

        $this->expectException(QueryException::class);

        Coupon::factory()->create(['purchase_id' => $purchase->id]);
    }

    public function test_deleting_a_reader_cascades_their_reviews_and_coupons(): void
    {
        $reader = User::factory()->create();
        $review = Review::factory()->for($reader, 'user')->create();
        $coupon = Coupon::factory()->for($reader, 'user')->create();

        $reader->delete();

        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
        $this->assertDatabaseMissing('coupons', ['id' => $coupon->id]);
    }
}
