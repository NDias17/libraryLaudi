<?php

namespace Tests\Feature\SiteContent;

use App\Models\SiteContent;
use App\Models\User;
use App\Support\SiteContent\SiteContentSchema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

class SiteContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_empty_table_uses_the_design_fallbacks(): void
    {
        $this->assertSame('Laudi Maison', SiteContent::get('site.name'));
        $this->assertSame(3, count(SiteContent::get('landing.how.steps')));
        $this->assertCount(4, SiteContent::get('landing.faq.items'));
        $this->assertFalse(SiteContent::get('landing.books.prices_validated'));
        $this->assertSame([], SiteContent::get('landing.books.featured_slugs'));
        $this->assertNull(SiteContent::get('landing.hero.image_path'));
    }

    public function test_stored_values_are_typed_and_override_the_fallback(): void
    {
        $admin = User::factory()->admin()->create();

        SiteContent::put('site.name', 'Laudi Editorial', $admin);
        SiteContent::put('landing.books.prices_validated', true, $admin);
        SiteContent::put('landing.how.steps', [
            ['title' => 'Passo único', 'body' => 'Texto do passo.'],
        ], $admin);

        $this->assertSame('Laudi Editorial', SiteContent::get('site.name'));
        $this->assertTrue(SiteContent::get('landing.books.prices_validated'));
        $this->assertSame([
            ['title' => 'Passo único', 'body' => 'Texto do passo.'],
        ], SiteContent::get('landing.how.steps'));

        $this->assertDatabaseHas('site_contents', [
            'key' => 'site.name',
            'value' => 'Laudi Editorial',
            'edited_by' => $admin->id,
        ]);
    }

    public function test_blank_values_remove_the_override_and_fall_back(): void
    {
        SiteContent::put('site.name', 'Outro Nome');

        $this->assertDatabaseHas('site_contents', ['key' => 'site.name']);

        SiteContent::put('site.name', '   ');

        $this->assertDatabaseMissing('site_contents', ['key' => 'site.name']);
        $this->assertSame('Laudi Maison', SiteContent::get('site.name'));
    }

    public function test_empty_json_removes_the_override_and_falls_back(): void
    {
        SiteContent::put('landing.how.steps', [
            ['title' => 'Passo único', 'body' => 'Texto do passo.'],
        ]);

        $this->assertDatabaseHas('site_contents', ['key' => 'landing.how.steps']);

        SiteContent::put('landing.how.steps', []);

        $this->assertDatabaseMissing('site_contents', ['key' => 'landing.how.steps']);
        $this->assertCount(3, SiteContent::get('landing.how.steps'));
    }

    public function test_cache_is_invalidated_on_save_and_delete(): void
    {
        $this->assertSame('Laudi Maison', SiteContent::get('site.name'));
        $this->assertTrue(Cache::has(SiteContent::CACHE_KEY));

        SiteContent::put('site.name', 'Outro Nome');

        $this->assertSame('Outro Nome', SiteContent::get('site.name'));

        SiteContent::query()->where('key', 'site.name')->firstOrFail()->delete();

        $this->assertSame('Laudi Maison', SiteContent::get('site.name'));
    }

    public function test_values_are_memoized_per_request_and_invalidated_by_changes(): void
    {
        $this->app->instance('request', Request::create('/'));
        DB::enableQueryLog();

        $this->assertSame('Laudi Maison', SiteContent::get('site.name'));
        $queriesAfterFirstRead = count(DB::getQueryLog());

        $this->assertSame('Laudi Maison', SiteContent::get('site.name'));
        $this->assertCount($queriesAfterFirstRead, DB::getQueryLog());

        SiteContent::put('site.name', 'Outro Nome');
        $this->assertSame('Outro Nome', SiteContent::get('site.name'));

        $stored = SiteContent::query()->where('key', 'site.name')->firstOrFail();
        $stored->update(['value' => 'Terceiro Nome']);
        $this->assertSame('Terceiro Nome', SiteContent::get('site.name'));
    }

    public function test_saving_the_default_removes_the_override(): void
    {
        $admin = User::factory()->admin()->create();

        SiteContent::put('site.name', 'Outro Nome', $admin);

        $this->assertDatabaseHas('site_contents', ['key' => 'site.name']);

        SiteContent::put('site.name', 'Laudi Maison', $admin);

        $this->assertDatabaseMissing('site_contents', ['key' => 'site.name']);
        $this->assertSame('Laudi Maison', SiteContent::get('site.name'));
    }

    public function test_put_many_saves_every_key_with_the_editor(): void
    {
        $admin = User::factory()->admin()->create();

        SiteContent::putMany([
            'site.name' => 'Laudi em Lote',
            'landing.contact.whatsapp_number' => '+244 900 000 000',
            'landing.books.prices_validated' => true,
        ], $admin);

        $this->assertSame('Laudi em Lote', SiteContent::get('site.name'));
        $this->assertSame('+244 900 000 000', SiteContent::get('landing.contact.whatsapp_number'));
        $this->assertTrue(SiteContent::get('landing.books.prices_validated'));
        $this->assertSame(3, SiteContent::query()->where('edited_by', $admin->id)->count());
    }

    public function test_unknown_keys_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        SiteContent::put('landing.desconhecida', 'valor');
    }

    public function test_every_design_key_has_a_reversible_form_field(): void
    {
        foreach (SiteContentSchema::keys() as $key) {
            $field = SiteContentSchema::fieldName($key);

            $this->assertSame($key, SiteContentSchema::keyFromField($field));
        }
    }

    public function test_the_design_contract_keys_are_registered(): void
    {
        $expected = [
            'site.name',
            'site.logo_path',
            'site.default_meta_title',
            'landing.hero.title',
            'landing.how.steps',
            'landing.books.featured_slugs',
            'landing.books.prices_validated',
            'landing.sample.body',
            'landing.faq.items',
            'landing.contact.email',
            'landing.contact.whatsapp_number',
            'landing.final_cta.title',
            'landing.footer.copyright',
        ];

        foreach ($expected as $key) {
            $this->assertArrayHasKey($key, SiteContentSchema::definitions());
        }
    }
}
