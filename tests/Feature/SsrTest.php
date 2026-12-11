<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SsrTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config([
            'inertia.ssr.enabled' => true,
            'inertia.ssr.ensure_bundle_exists' => false,
            'inertia.ssr.url' => 'http://ssr.test',
        ]);
        Http::fake(['ssr.test/render' => Http::response(['head' => ['<title>SSR</title>'], 'body' => '<div data-server-rendered="true" id="app">SSR-MARKUP</div>'])]);
    }

    public function test_public_pages_are_server_rendered(): void
    {
        $this->get('/')->assertOk()->assertSee('SSR-MARKUP', false);

        Http::assertSent(fn ($request) => $request->url() === 'http://ssr.test/render');
    }

    public function test_admin_panel_skips_ssr(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk()->assertDontSee('SSR-MARKUP', false);

        Http::assertNothingSent();
    }
}
