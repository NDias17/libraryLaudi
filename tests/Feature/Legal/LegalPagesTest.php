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

    public function test_legal_pages_remain_provisional_and_noindex_by_default(): void
    {
        foreach ([
            '/termos' => 'Termos e condições',
            '/privacidade' => 'Política de privacidade',
        ] as $url => $title) {
            $this->get($url)
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Legal/Show')
                    ->where('title', $title)
                    ->where('site.name', 'Laudi Maison')
                    ->where('published', false)
                    ->where('provisional', true)
                    ->where('seo.robots', 'noindex, follow')
                );
        }
    }

    public function test_legal_pages_render_configured_site_content_without_enabling_publication(): void
    {
        SiteContent::putMany([
            'legal.terms.title' => 'Termos e condições — Laudi Maison',
            'legal.terms.body' => "Secção 1\n\nConteúdo aprovado para revisão.",
            'legal.terms.published' => false,
            'legal.privacy.title' => 'Política de privacidade — Laudi Maison',
            'legal.privacy.body' => "Secção 1\n\nConteúdo de privacidade.",
            'legal.privacy.published' => false,
        ]);

        SiteContent::flushCache();

        $this->get('/termos')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Legal/Show')
                ->where('title', 'Termos e condições — Laudi Maison')
                ->where('body', "Secção 1\n\nConteúdo aprovado para revisão.")
                ->where('published', false)
                ->where('provisional', true)
                ->where('seo.robots', 'noindex, follow')
            );

        $this->get('/privacidade')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Legal/Show')
                ->where('title', 'Política de privacidade — Laudi Maison')
                ->where('body', "Secção 1\n\nConteúdo de privacidade.")
                ->where('published', false)
                ->where('provisional', true)
                ->where('seo.robots', 'noindex, follow')
            );
    }
}
