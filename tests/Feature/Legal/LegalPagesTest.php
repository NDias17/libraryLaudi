<?php

namespace Tests\Feature\Legal;

use App\Models\SiteContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_the_legal_placeholders_keep_the_footer_links_working(): void
    {
        foreach ([
            '/termos' => ['title' => 'Termos e condições', 'body' => 'Os termos e condições serão publicados depois da aprovação da Laura.'],
            '/privacidade' => ['title' => 'Privacidade', 'body' => 'A política de privacidade será publicada depois da aprovação da Laura.'],
        ] as $url => $expected) {
            $this->get($url)
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Legal/Show')
                    ->where('title', $expected['title'])
                    ->where('body', fn (string $body): bool => str_starts_with($body, $expected['body']))
                    ->where('site.name', 'Laudi Maison')
                    ->where('provisional', true)
                );
        }
    }

    public function test_legal_pages_use_the_site_content_values(): void
    {
        SiteContent::put('legal.terms.title', 'Termos finais');
        SiteContent::put('legal.terms.body', "Parágrafo um.\n\nParágrafo dois.");
        SiteContent::put('legal.privacy.title', 'Privacidade final');
        SiteContent::put('legal.privacy.body', 'Texto aprovado pela Laura.');

        $this->get('/termos')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('title', 'Termos finais')
                ->where('body', "Parágrafo um.\n\nParágrafo dois.")
            );

        $this->get('/privacidade')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('title', 'Privacidade final')
                ->where('body', 'Texto aprovado pela Laura.')
            );
    }
}
