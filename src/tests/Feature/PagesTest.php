<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // ビルド済みアセット（public/build/manifest.json）がなくても描画できるようにする
        $this->withoutVite();
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function pageProvider(): array
    {
        return [
            'トップ' => ['/', 'index', 'scramble-refresh'],
            'リスト' => ['/list', 'list', 'list-records'],
            'グラフ' => ['/graph', 'graph', 'graph-chart'],
            '記録' => ['/records', 'records', 'records-single'],
            '統計' => ['/stats', 'stats', 'stats-container'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function uriProvider(): array
    {
        return array_map(fn (array $page): array => [$page[0]], self::pageProvider());
    }

    #[DataProvider('pageProvider')]
    public function test_page_renders_view(string $uri, string $view, string $elementId): void
    {
        $response = $this->get($uri);

        $response->assertOk();
        $response->assertViewIs($view);
        $response->assertSee('id="'.$elementId.'"', false);
    }

    #[DataProvider('uriProvider')]
    public function test_page_uses_common_layout(string $uri): void
    {
        $response = $this->get($uri);

        $response->assertSee('<title>CUBELOG</title>', false);
        $response->assertSee('id="nav-drawer"', false);
        $response->assertSee('© CUBELOG', false);
    }

    #[DataProvider('uriProvider')]
    public function test_page_contains_navigation_links(string $uri): void
    {
        $response = $this->get($uri);

        foreach (['index', 'list', 'graph', 'records', 'stats'] as $name) {
            $response->assertSee('href="'.route($name).'"', false);
        }
    }

    #[DataProvider('uriProvider')]
    public function test_page_rejects_post(string $uri): void
    {
        $this->post($uri)->assertStatus(405);
    }

    public function test_named_routes_resolve_to_expected_paths(): void
    {
        $this->assertSame(url('/'), route('index'));
        $this->assertSame(url('/list'), route('list'));
        $this->assertSame(url('/graph'), route('graph'));
        $this->assertSame(url('/records'), route('records'));
        $this->assertSame(url('/stats'), route('stats'));
    }

    public function test_list_page_passes_configured_per_page(): void
    {
        config(['cube.list.per_page' => 25]);

        $response = $this->get('/list');

        $response->assertViewHas('per_page', 25);
        $response->assertSee('data-list-per-page="25"', false);
        $response->assertSee('data-per-page="25"', false);
    }

    public function test_list_page_uses_default_per_page(): void
    {
        $this->assertSame(50, config('cube.list.per_page'));

        $this->get('/list')->assertViewHas('per_page', 50);
    }

    public function test_unknown_page_returns_not_found(): void
    {
        $this->get('/not-exists')->assertNotFound();
    }

    public function test_health_check_endpoint_is_available(): void
    {
        $this->get('/up')->assertOk();
    }
}
