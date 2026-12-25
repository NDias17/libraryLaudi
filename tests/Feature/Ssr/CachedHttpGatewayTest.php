<?php

namespace Tests\Feature\Ssr;

use App\Models\User;
use App\Services\Ssr\CachedHttpGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\MessageBag;
use Illuminate\Support\Str;
use Inertia\Ssr\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CachedHttpGatewayTest extends TestCase
{
    private string $cachePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cachePath = sys_get_temp_dir().'/laudi-ssr-cache-'.Str::random(12);
        File::ensureDirectoryExists($this->cachePath);

        config([
            'cache.stores.file' => [
                'driver' => 'file',
                'path' => $this->cachePath,
                'lock_path' => $this->cachePath.'/locks',
            ],
            'inertia.ssr.enabled' => true,
            'inertia.ssr.ensure_bundle_exists' => false,
            'inertia.ssr.throw_on_error' => false,
            'inertia.ssr.url' => 'http://127.0.0.1:13714',
        ]);

        Cache::forgetDriver('file');
        Cache::store('file')->flush();

        $request = Request::create('/biblioteca');
        $request->setUserResolver(static fn () => null);
        $this->app->instance('request', $request);
    }

    protected function tearDown(): void
    {
        Cache::forgetDriver('file');
        File::deleteDirectory($this->cachePath);

        parent::tearDown();
    }

    public function test_valid_cache_entries_reuse_the_rendered_ssr_response(): void
    {
        $this->fakeSsr('<div>HTML em cache</div>');

        $gateway = new CachedHttpGateway;
        $page = $this->publicPage(['title' => 'Biblioteca']);

        $first = $gateway->dispatch($page);
        $second = $gateway->dispatch($page);

        $this->assertInstanceOf(Response::class, $first);
        $this->assertInstanceOf(Response::class, $second);
        $this->assertSame('<meta name="ssr" content="teste">', $first->head);
        $this->assertSame('<div>HTML em cache</div>', $second->body);
        $this->assertSame($first->head, $second->head);
        $this->assertSame($first->body, $second->body);
        Http::assertSentCount(1);
    }

    public function test_a_changed_page_payload_generates_a_new_cache_entry(): void
    {
        Http::fakeSequence()
            ->push(['head' => ['<meta name="ssr" content="a">'], 'body' => '<div>Versão A</div>'], 200)
            ->push(['head' => ['<meta name="ssr" content="b">'], 'body' => '<div>Versão B</div>'], 200);

        $gateway = new CachedHttpGateway;
        $pageA = $this->publicPage(['title' => 'Versão A']);
        $pageB = $this->publicPage(['title' => 'Versão B']);

        $first = $gateway->dispatch($pageA);
        $second = $gateway->dispatch($pageB);
        $third = $gateway->dispatch($pageA);

        $this->assertSame('<div>Versão A</div>', $first?->body);
        $this->assertSame('<div>Versão B</div>', $second?->body);
        $this->assertSame('<div>Versão A</div>', $third?->body);
        Http::assertSentCount(2);
    }

    public function test_authenticated_requests_bypass_the_cache(): void
    {
        $this->fakeSsr();
        request()->setUserResolver(static fn () => new User(['name' => 'Leitora QA']));

        $gateway = new CachedHttpGateway;
        $page = $this->publicPage(['title' => 'A minha conta']);

        $gateway->dispatch($page);
        $gateway->dispatch($page);

        Http::assertSentCount(2);
    }

    #[DataProvider('uncacheableResponses')]
    public function test_flash_and_error_responses_bypass_the_cache(array $props): void
    {
        $this->fakeSsr();

        $gateway = new CachedHttpGateway;
        $page = $this->publicPage($props);

        $gateway->dispatch($page);
        $gateway->dispatch($page);

        Http::assertSentCount(2);
    }

    /**
     * @return array<string, array{0: array<string, mixed>}>
     */
    public static function uncacheableResponses(): array
    {
        return [
            'flash de sucesso' => [['flash' => ['success' => 'Guardado.', 'error' => null]]],
            'flash de erro' => [['flash' => ['success' => null, 'error' => 'Falhou.']]],
            'erros em array' => [['errors' => ['email' => ['Email inválido.']]]],
            'erros em MessageBag' => [['errors' => new MessageBag(['email' => ['Email inválido.']])]],
        ];
    }

    public function test_components_outside_the_public_allowlist_bypass_the_cache(): void
    {
        $this->fakeSsr();

        $gateway = new CachedHttpGateway;
        $page = $this->publicPage([], 'Notes/Index');

        $gateway->dispatch($page);
        $gateway->dispatch($page);

        Http::assertSentCount(2);
    }

    public function test_falls_back_to_normal_ssr_when_cache_read_fails(): void
    {
        $store = new FailingCacheStore(failReads: true);
        $this->useCacheStore($store);
        $this->fakeSsr('<div>SSR sem leitura de cache</div>');

        $gateway = new CachedHttpGateway;
        $page = $this->publicPage();

        $first = $gateway->dispatch($page);
        $second = $gateway->dispatch($page);

        $this->assertSame('<div>SSR sem leitura de cache</div>', $first?->body);
        $this->assertSame('<div>SSR sem leitura de cache</div>', $second?->body);
        $this->assertSame(2, $store->reads);
        Http::assertSentCount(2);
    }

    public function test_falls_back_to_normal_ssr_when_cache_write_fails(): void
    {
        $store = new FailingCacheStore(failWrites: true);
        $this->useCacheStore($store);
        $this->fakeSsr('<div>SSR sem escrita de cache</div>');

        $gateway = new CachedHttpGateway;
        $page = $this->publicPage();

        $first = $gateway->dispatch($page);
        $second = $gateway->dispatch($page);

        $this->assertSame('<div>SSR sem escrita de cache</div>', $first?->body);
        $this->assertSame('<div>SSR sem escrita de cache</div>', $second?->body);
        $this->assertSame(2, $store->writes);
        Http::assertSentCount(2);
    }

    private function fakeSsr(string $body = '<div>SSR</div>'): void
    {
        Http::fake([
            'http://127.0.0.1:13714/render' => Http::response([
                'head' => ['<meta name="ssr" content="teste">'],
                'body' => $body,
            ]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $props
     * @return array<string, mixed>
     */
    private function publicPage(array $props = [], string $component = 'Catalog/Index'): array
    {
        return [
            'component' => $component,
            'props' => array_replace([
                'flash' => ['success' => null, 'error' => null],
                'errors' => [],
                'title' => 'Biblioteca',
            ], $props),
            'url' => '/biblioteca',
            'version' => 'teste',
            'encryptHistory' => false,
            'clearHistory' => false,
        ];
    }

    private function useCacheStore(FailingCacheStore $store): void
    {
        config(['cache.stores.file' => ['driver' => 'failing']]);

        Cache::extend('failing', fn ($app, array $config) => Cache::repository($store, $config));
        Cache::forgetDriver('file');
    }
}
