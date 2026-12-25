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

    public function test_brand_icons_have_the_expected_formats_and_dimensions(): void
    {
        $pngs = [
            'favicon-16.png' => [16, 16],
            'favicon-32x32.png' => [32, 32],
            'apple-touch-icon.png' => [180, 180],
            'icon-192.png' => [192, 192],
            'icon-512.png' => [512, 512],
            'icon-maskable-512.png' => [512, 512],
        ];

        foreach ($pngs as $file => [$width, $height]) {
            $contents = (string) file_get_contents(public_path($file));

            $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $contents, "{$file} não é PNG.");
            $dimensions = unpack('Nwidth/Nheight', substr($contents, 16, 8)) ?: [];

            $this->assertSame($width, $dimensions['width'] ?? null, "{$file}: largura inesperada.");
            $this->assertSame($height, $dimensions['height'] ?? null, "{$file}: altura inesperada.");
        }

        $ico = (string) file_get_contents(public_path('favicon.ico'));
        $header = unpack('vreserved/vtype/vcount', substr($ico, 0, 6)) ?: [];

        $this->assertSame(0, $header['reserved'] ?? null);
        $this->assertSame(1, $header['type'] ?? null);
        $this->assertSame(3, $header['count'] ?? null);

        $sizes = [];

        for ($index = 0; $index < ($header['count'] ?? 0); $index++) {
            $entry = substr($ico, 6 + ($index * 16), 16);
            $sizes[] = [ord($entry[0]) ?: 256, ord($entry[1]) ?: 256];
        }

        sort($sizes);

        $this->assertSame([[16, 16], [32, 32], [48, 48]], $sizes);

        foreach (['favicon.svg', 'icon-maskable.svg'] as $file) {
            $contents = trim((string) file_get_contents(public_path($file)));

            $this->assertStringStartsWith('<svg', $contents, "{$file} não é SVG.");
            $this->assertMatchesRegularExpression('/viewBox="[^"]+"/', $contents);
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
