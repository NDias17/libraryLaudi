<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandAssetsTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private const ICONS = [
        'favicon.ico',
        'favicon.svg',
        'favicon-16.png',
        'favicon-32x32.png',
        'apple-touch-icon.png',
        'icon-192.png',
        'icon-512.png',
        'icon-maskable-512.png',
        'icon-maskable.svg',
        'site.webmanifest',
    ];

    public function test_brand_icon_files_exist_and_are_not_empty(): void
    {
        foreach (self::ICONS as $icon) {
            $path = public_path($icon);

            $this->assertFileExists($path);
            $this->assertGreaterThan(0, filesize($path), "{$icon} está vazio.");
        }
    }

    public function test_the_web_manifest_points_to_existing_icons(): void
    {
        $manifest = json_decode(
            (string) file_get_contents(public_path('site.webmanifest')),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $this->assertSame('Laudi Maison', $manifest['name'] ?? null);
        $this->assertNotEmpty($manifest['icons'] ?? []);

        foreach ($manifest['icons'] as $icon) {
            $path = public_path(ltrim((string) ($icon['src'] ?? ''), '/'));

            $this->assertFileExists($path);
            $this->assertGreaterThan(0, filesize($path));
        }
    }

    public function test_the_layout_links_the_final_favicon_and_app_icons(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();

        foreach ([
            '/favicon.ico',
            '/favicon.svg',
            '/favicon-16.png',
            '/favicon-32x32.png',
            '/apple-touch-icon.png',
            '/site.webmanifest',
        ] as $href) {
            $response->assertSee('href="'.$href.'"', false);
        }
    }
}
