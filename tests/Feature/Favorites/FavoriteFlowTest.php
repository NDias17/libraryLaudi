<?php

namespace Tests\Feature\Favorites;

use App\Models\Ebook;
use App\Models\Favorite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FavoriteFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_when_favoriting(): void
    {
        $ebook = Ebook::factory()->published()->create();

        $this->post(route('favorites.store', $ebook))
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_guests_cannot_open_the_private_library(): void
    {
        $this->get(route('library.index'))
            ->assertRedirect(route('login'));
    }

    public function test_a_reader_can_favorite_a_published_ebook_idempotently(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();
        $bookUrl = route('biblioteca.show', $ebook);

        $this->actingAs($reader)
            ->from($bookUrl)
            ->post(route('favorites.store', $ebook))
            ->assertRedirect($bookUrl)
            ->assertSessionHas('success');

        $this->actingAs($reader)
            ->from($bookUrl)
            ->post(route('favorites.store', $ebook))
            ->assertRedirect($bookUrl);

        $this->assertDatabaseCount('favorites', 1);
        $this->assertDatabaseHas('favorites', [
            'user_id' => $reader->id,
            'ebook_id' => $ebook->id,
        ]);
    }

    public function test_a_reader_can_remove_a_favorite_idempotently(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();
        $bookUrl = route('biblioteca.show', $ebook);

        Favorite::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->create();

        $this->actingAs($reader)
            ->from($bookUrl)
            ->delete(route('favorites.destroy', $ebook))
            ->assertRedirect($bookUrl)
            ->assertSessionHas('success');

        $this->assertDatabaseCount('favorites', 0);

        $this->actingAs($reader)
            ->from($bookUrl)
            ->delete(route('favorites.destroy', $ebook))
            ->assertRedirect($bookUrl);
    }

    public function test_an_unpublished_ebook_cannot_be_favorited(): void
    {
        $reader = User::factory()->create();
        $ebook = Ebook::factory()->create();

        $this->actingAs($reader)
            ->post(route('favorites.store', $ebook))
            ->assertNotFound();

        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_the_private_library_lists_only_the_readers_published_favorites(): void
    {
        $reader = User::factory()->create();
        $otherReader = User::factory()->create();

        $first = Ebook::factory()->published()->create([
            'slug' => 'primeiro-favorito',
            'title' => 'Primeiro Favorito',
            'page_count' => 10,
            'cover_path' => 'capas/primeiro.png',
        ]);
        $second = Ebook::factory()->published()->create([
            'slug' => 'segundo-favorito',
            'title' => 'Segundo Favorito',
            'page_count' => 20,
            'cover_path' => null,
        ]);
        $draft = Ebook::factory()->create([
            'slug' => 'rascunho-favorito',
            'title' => 'Rascunho',
        ]);

        Favorite::factory()->for($reader, 'user')->for($first, 'ebook')->create();
        Favorite::factory()->for($reader, 'user')->for($second, 'ebook')->create();
        Favorite::factory()->for($reader, 'user')->for($draft, 'ebook')->create();
        Favorite::factory()->for($otherReader, 'user')->for($first, 'ebook')->create();

        $this->actingAs($reader)
            ->get(route('library.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Library/Index')
                ->has('favorites', 2)
                ->where('favorites.0.slug', $second->slug)
                ->where('favorites.0.title', $second->title)
                ->where('favorites.0.page_count', 20)
                ->where('favorites.0.cover_url', null)
                ->where('favorites.0.url', route('biblioteca.show', $second))
                ->where('favorites.0.store_url', route('favorites.store', $second))
                ->where('favorites.0.remove_url', route('favorites.destroy', $second))
                ->where('favorites.1.slug', $first->slug)
                ->where(
                    'favorites.1.cover_url',
                    Storage::disk(Ebook::COVER_DISK)->url($first->cover_path),
                )
                ->where('favorites.1.url', route('biblioteca.show', $first))
                ->missing('favorites.0.original_path')
                ->missing('favorites.0.cover_path')
                ->missing('favorites.0.processing_error')
            );
    }

    public function test_a_new_reader_sees_an_empty_private_library(): void
    {
        $reader = User::factory()->create();

        $this->actingAs($reader)
            ->get(route('library.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Library/Index')
                ->has('favorites', 0)
            );
    }

    public function test_a_reader_cannot_remove_another_readers_favorite(): void
    {
        $reader = User::factory()->create();
        $otherReader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();

        $favorite = Favorite::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->create();

        $this->actingAs($otherReader)
            ->delete(route('favorites.destroy', $ebook))
            ->assertRedirect();

        $this->assertDatabaseHas('favorites', ['id' => $favorite->id]);

        $this->actingAs($otherReader)
            ->get(route('library.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('favorites', 0)
            );
    }

    public function test_two_readers_can_favorite_the_same_ebook(): void
    {
        $reader = User::factory()->create();
        $otherReader = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();

        $this->actingAs($reader)
            ->post(route('favorites.store', $ebook))
            ->assertRedirect();

        $this->actingAs($otherReader)
            ->post(route('favorites.store', $ebook))
            ->assertRedirect();

        $this->assertDatabaseCount('favorites', 2);
    }

    public function test_staff_cannot_use_favorites(): void
    {
        $ebook = Ebook::factory()->published()->create();

        foreach ([User::factory()->admin()->create(), User::factory()->developer()->create()] as $staff) {
            $this->actingAs($staff)
                ->post(route('favorites.store', $ebook))
                ->assertForbidden();

            $this->actingAs($staff)
                ->get(route('library.index'))
                ->assertForbidden();
        }

        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_the_book_page_exposes_favorite_state_only_to_the_reader(): void
    {
        $reader = User::factory()->create();
        $otherReader = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $ebook = Ebook::factory()->published()->create();

        Favorite::factory()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->create();

        $this->get(route('biblioteca.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('favorite', null)
            );

        $this->actingAs($reader)
            ->get(route('biblioteca.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('favorite.is_favorite', true)
                ->where('favorite.store_url', route('favorites.store', $ebook))
                ->where('favorite.remove_url', route('favorites.destroy', $ebook))
            );

        $this->actingAs($otherReader)
            ->get(route('biblioteca.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('favorite.is_favorite', false)
            );

        $this->actingAs($admin)
            ->get(route('biblioteca.show', $ebook))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('favorite', null)
            );
    }
}
