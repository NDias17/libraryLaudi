<?php

declare(strict_types=1);

namespace Tests\Feature\Coupons;

use App\Models\Coupon;
use App\Models\Ebook;
use App\Models\Purchase;
use App\Models\User;
use App\Notifications\Coupons\CouponIssued;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CouponWalletTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_reader_sees_only_their_coupons_in_the_right_sections(): void
    {
        $reader = User::factory()->create();
        $other = User::factory()->create();

        $available = Coupon::factory()
            ->available()
            ->for($reader, 'user')
            ->for(Ebook::factory()->published()->create(), 'ebook')
            ->create();

        $reserved = Coupon::factory()
            ->reserved()
            ->for($reader, 'user')
            ->for(Ebook::factory()->published()->create(), 'ebook')
            ->create();

        $used = Coupon::factory()
            ->used()
            ->for($reader, 'user')
            ->for(Ebook::factory()->published()->create(), 'ebook')
            ->create();

        Coupon::factory()
            ->expired()
            ->for($reader, 'user')
            ->for(Ebook::factory()->published()->create(), 'ebook')
            ->create();

        $ownedEbook = Ebook::factory()->published()->create();
        Purchase::factory()
            ->for($reader, 'user')
            ->for($ownedEbook, 'ebook')
            ->approved()
            ->create();

        $owned = Coupon::factory()
            ->available()
            ->for($reader, 'user')
            ->for($ownedEbook, 'ebook')
            ->create();

        Coupon::factory()
            ->available()
            ->for($other, 'user')
            ->for(Ebook::factory()->published()->create(), 'ebook')
            ->create();

        $this->actingAs($reader)
            ->get(route('coupons.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Coupons/Index')
                ->where('wallet.counts.available', 1)
                ->where('wallet.counts.reserved', 1)
                ->where('wallet.counts.history', 3)
                ->where('wallet.available.0.id', $available->id)
                ->where('wallet.reserved.0.id', $reserved->id)
                ->where('wallet.history.0.id', $owned->id)
                ->where('wallet.history.1.id', $used->id)
                ->where(
                    'wallet.history.1.used_at_label',
                    $used->used_at?->copy()->timezone('Africa/Luanda')->format('d/m/Y'),
                )
                ->where('wallet.available.0.state_label', 'Disponível')
                ->where('wallet.reserved.0.state_label', 'Reservado')
                ->where('wallet.history.0.state_label', 'Já tens este Ebook')
            );
    }

    public function test_the_dashboard_counts_only_available_coupons_the_reader_can_use(): void
    {
        $reader = User::factory()->create();

        Coupon::factory()
            ->available()
            ->for($reader, 'user')
            ->for(Ebook::factory()->published()->create(), 'ebook')
            ->create();

        Coupon::factory()
            ->reserved()
            ->for($reader, 'user')
            ->for(Ebook::factory()->published()->create(), 'ebook')
            ->create();

        Coupon::factory()
            ->expired()
            ->for($reader, 'user')
            ->for(Ebook::factory()->published()->create(), 'ebook')
            ->create();

        $ownedEbook = Ebook::factory()->published()->create();
        Purchase::factory()
            ->for($reader, 'user')
            ->for($ownedEbook, 'ebook')
            ->approved()
            ->create();
        Coupon::factory()
            ->available()
            ->for($reader, 'user')
            ->for($ownedEbook, 'ebook')
            ->create();

        $this->actingAs($reader)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('dashboard.coupons_count', 1)
                ->where('dashboard.urls.coupons', route('coupons.index'))
            );
    }

    public function test_admin_and_developer_cannot_open_a_reader_wallet(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('coupons.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->developer()->create())
            ->get(route('coupons.index'))
            ->assertForbidden();
    }

    public function test_a_reader_without_coupons_sees_the_empty_wallet(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('coupons.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Coupons/Index')
                ->where('wallet.counts.available', 0)
                ->where('wallet.counts.reserved', 0)
                ->where('wallet.counts.history', 0)
            );
    }

    public function test_the_wallet_shows_unread_coupon_notifications_and_marks_them_read(): void
    {
        $reader = User::factory()->create();
        $coupon = Coupon::factory()
            ->available()
            ->for($reader, 'user')
            ->for(Ebook::factory()->published()->create(), 'ebook')
            ->create();

        $reader->notify(new CouponIssued($coupon));

        $this->assertDatabaseCount('notifications', 1);

        $this->actingAs($reader)
            ->get(route('coupons.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('inbox.unread_count', 1)
                ->where('inbox.items.0.title', 'Um benefício para a tua próxima leitura')
                ->where('inbox.items.0.url', route('coupons.index'))
            );

        $this->assertNotNull($reader->notifications()->first()?->read_at);

        $this->actingAs($reader)
            ->get(route('coupons.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('inbox.unread_count', 0)
            );
    }

    public function test_it_only_marks_the_notifications_shown_in_the_banner_as_read(): void
    {
        $reader = User::factory()->create();

        for ($index = 0; $index < 6; $index++) {
            $coupon = Coupon::factory()
                ->available()
                ->for($reader, 'user')
                ->for(Ebook::factory()->published()->create(), 'ebook')
                ->create();

            $reader->notify(new CouponIssued($coupon));
        }

        $this->assertSame(6, $reader->unreadNotifications()->count());

        $this->actingAs($reader)
            ->get(route('coupons.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('inbox.unread_count', 6)
                ->has('inbox.items', 5)
            );

        $reader->refresh();

        $this->assertSame(5, $reader->readNotifications()->count());
        $this->assertSame(1, $reader->unreadNotifications()->count());

        $this->actingAs($reader)
            ->get(route('coupons.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('inbox.unread_count', 1)
                ->has('inbox.items', 1)
            );

        $this->assertSame(6, $reader->fresh()->readNotifications()->count());
        $this->assertSame(0, $reader->fresh()->unreadNotifications()->count());
    }
}
