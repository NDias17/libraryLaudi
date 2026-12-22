<?php

namespace Tests\Feature\Legal;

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
            '/termos' => 'Termos e condições',
            '/privacidade' => 'Privacidade',
        ] as $url => $title) {
            $this->get($url)
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Legal/Show')
                    ->where('title', $title)
                    ->where('site.name', 'Laudi Maison')
                    ->where('provisional', true)
                );
        }
    }
}
