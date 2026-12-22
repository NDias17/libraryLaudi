<?php

namespace Tests\Feature\Reviews;

use App\Enums\PurchaseStatus;
use App\Filament\Resources\Reviews\Pages\ListReviews;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Models\Ebook;
use App\Models\PageRead;
use App\Models\Purchase;
use App\Models\Review;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;
use Tests\TestCase;

class ReviewFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    private function ebook(): Ebook
    {
        return Ebook::factory()->published()->create(['title' => 'Livro Avaliado']);
    }

    public function test_an_eligible_reader_can_create_and_edit_one_review(): void
    {
        $reader = User::factory()->create(['name' => 'Laura Maria Fumança']);
        $ebook = $this->ebook();
        Purchase::factory()
            ->for($reader, 'user')
            ->for($ebook)
            ->create(['status' => PurchaseStatus::Aprovada]);

        $this->actingAs($reader)
            ->post(route('reviews.store', $ebook), [
                'rating' => 4,
                'comment' => '  Gostei muito. <script>alert(1)</script>  ',
            ])
            ->assertRedirect();

        $review = Review::query()->where('user_id', $reader->id)->firstOrFail();
        $this->assertSame(4, $review->rating);
        $this->assertSame('Gostei muito. alert(1)', $review->comment);

        $this->actingAs($reader)
            ->post(route('reviews.store', $ebook), ['rating' => 5, 'comment' => ''])
            ->assertRedirect();

        $this->assertSame(1, Review::query()->count());
        $this->assertSame(5, $review->fresh()->rating);
        $this->assertNull($review->fresh()->comment);
    }

    public function test_a_reader_is_eligible_with_an_accepted_page_read(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebook();
        PageRead::factory()->for($reader, 'user')->for($ebook)->create();

        $this->actingAs($reader)
            ->get(route('biblioteca.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('reviews.can_review', true));

        $this->actingAs($reader)
            ->post(route('reviews.store', $ebook), ['rating' => 3])
            ->assertRedirect();

        $review = Review::query()->firstOrFail();
        $this->assertSame(3, $review->rating);
        $this->assertTrue($review->user->is($reader));
    }

    public function test_an_ineligible_reader_gets_a_clear_error(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebook();

        $this->actingAs($reader)
            ->post(route('reviews.store', $ebook), ['rating' => 5])
            ->assertSessionHasErrors('review');

        $this->assertSame(0, Review::query()->count());
    }

    public function test_rating_and_comment_are_validated(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebook();
        Purchase::factory()->for($reader, 'user')->for($ebook)->approved()->create();

        $this->actingAs($reader)
            ->post(route('reviews.store', $ebook), [
                'rating' => 6,
                'comment' => str_repeat('a', 1001),
            ])
            ->assertSessionHasErrors(['rating', 'comment']);
    }

    public function test_guests_cannot_write_reviews(): void
    {
        $ebook = $this->ebook();

        $this->post(route('reviews.store', $ebook))->assertRedirect(route('login'));
        $this->assertSame(0, Review::query()->count());
    }

    public function test_a_reader_cannot_edit_or_delete_another_readers_review(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $ebook = $this->ebook();
        $review = Review::factory()->for($owner, 'user')->for($ebook)->create(['rating' => 3]);

        $this->assertFalse(\Gate::forUser($other)->allows('viewAny', Review::class));

        $this->actingAs($other)
            ->patch(route('reviews.update', $review), ['rating' => 1])
            ->assertForbidden();

        $this->actingAs($other)
            ->delete(route('reviews.destroy', $review))
            ->assertForbidden();

        $this->assertSame(3, $review->fresh()->rating);
    }

    public function test_hidden_reviews_are_excluded_from_public_list_and_average(): void
    {
        $ebook = $this->ebook();
        $visible = Review::factory()->for($ebook, 'ebook')->create(['rating' => 5]);
        $hidden = Review::factory()->for($ebook, 'ebook')->hidden('Motivo de moderação.')->create(['rating' => 1]);

        $this->get(route('biblioteca.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('reviews.summary.count', 1)
                ->where('reviews.summary.average', '5,0')
                ->where('reviews.items.0.id', $visible->id)
                ->where('reviews.items.0.created_at', $visible->created_at->format('d/m/Y'))
                ->missing('reviews.items.1')
                ->etc());

        $this->assertFalse($hidden->fresh()->isVisible());
    }

    public function test_the_author_sees_the_hidden_reason_but_no_purchase_data(): void
    {
        $reader = User::factory()->create(['name' => 'Laura Maria']);
        $ebook = $this->ebook();
        $purchase = Purchase::factory()->for($reader, 'user')->for($ebook)->approved()->create();
        Review::factory()->for($reader, 'user')->for($ebook)->hidden('Comentário fora de tom.')->create();

        $this->actingAs($reader)
            ->get(route('biblioteca.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('reviews.own.hidden', true)
                ->where('reviews.own.hidden_reason', 'Comentário fora de tom.')
                ->where('reviews.public_name', 'Laura')
                ->where('reviews.verified', true)
                ->etc())
            ->assertDontSee($purchase->reference_code);
    }

    public function test_only_admin_can_hide_and_restore_with_a_reason(): void
    {
        $review = Review::factory()->create();
        $developer = User::factory()->developer()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($developer)
            ->get(ReviewResource::getUrl('index'))
            ->assertOk();

        $this->assertFalse(\Gate::forUser($developer)->allows('hide', $review));

        $this->actingAs($admin)
            ->assertTrue(\Gate::allows('hide', $review));

        $review->forceFill([
            'hidden_at' => now(),
            'hidden_reason' => 'Motivo da ocultação.',
        ])->save();

        $this->assertTrue(\Gate::forUser($admin)->allows('restore', $review->fresh()));
        $this->assertFalse(\Gate::forUser($developer)->allows('restore', $review->fresh()));
    }

    public function test_admin_can_hide_and_restore_through_the_panel_actions(): void
    {
        $review = Review::factory()->create();
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ListReviews::class)
            ->callTableAction('hide', $review, data: ['reason' => 'Comentário fora de tom.']);

        $review->refresh();
        $this->assertNotNull($review->hidden_at);
        $this->assertSame('Comentário fora de tom.', $review->hidden_reason);

        Livewire::test(ListReviews::class)
            ->callTableAction('restore', $review);

        $review->refresh();
        $this->assertNull($review->hidden_at);
        $this->assertNull($review->hidden_reason);
    }

    public function test_a_developer_cannot_run_moderation_actions(): void
    {
        $review = Review::factory()->create();
        $developer = User::factory()->developer()->create();
        $this->actingAs($developer);

        // A acção não é oferecida ao developer e o servidor volta a recusar
        // qualquer tentativa de a invocar.
        $this->assertFalse(\Gate::forUser($developer)->allows('hide', $review));

        Livewire::test(ListReviews::class)
            ->assertTableActionHidden('hide', $review)
            ->assertTableActionHidden('restore', $review);

        $this->expectException(AuthorizationException::class);

        \Gate::forUser($developer)->authorize('hide', $review);
    }

    public function test_developer_table_shows_only_public_data(): void
    {
        $visibleUser = User::factory()->create(['name' => 'Ana Maria Silva']);
        $hidden = Review::factory()->hidden('Motivo interno.')->create();
        $visible = Review::factory()->for($visibleUser, 'user')->create(['rating' => 4]);

        $this->actingAs(User::factory()->developer()->create());

        Livewire::test(ListReviews::class)
            ->assertCanSeeTableRecords([$visible])
            ->assertCanNotSeeTableRecords([$hidden])
            ->assertSee('Ana')
            ->assertDontSee('Motivo interno.')
            ->assertDontSee('Maria Silva');
    }

    public function test_admin_table_shows_the_full_name_for_moderation(): void
    {
        $reader = User::factory()->create(['name' => 'Ana Maria Silva']);
        $review = Review::factory()->for($reader, 'user')->create();

        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ListReviews::class)
            ->assertCanSeeTableRecords([$review])
            ->assertSee('Ana Maria Silva')
            ->assertSee('Visível');
    }

    public function test_the_second_page_of_reviews_is_reachable(): void
    {
        $ebook = $this->ebook();

        for ($index = 0; $index < 11; $index++) {
            Review::factory()->for($ebook, 'ebook')->create(['rating' => 5]);
        }

        $this->get(route('biblioteca.show', $ebook).'?reviews_page=2')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('reviews.summary.count', 11)
                ->where('reviews.page', 2)
                ->where('reviews.has_more', false)
                ->where('reviews.items.0.rating', 5)
                ->etc());
    }

    public function test_links_in_comments_are_rejected(): void
    {
        $reader = User::factory()->create();
        $ebook = $this->ebook();
        Purchase::factory()->for($reader, 'user')->for($ebook)->approved()->create();

        foreach (['https://exemplo.com', 'www.exemplo.com', 'exemplo.com'] as $link) {
            $this->actingAs($reader)
                ->post(route('reviews.store', $ebook), [
                    'rating' => 5,
                    'comment' => 'Lê mais em '.$link,
                ])
                ->assertSessionHasErrors('comment');
        }
    }
}
