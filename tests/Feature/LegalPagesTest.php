<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function legalPages(): array
    {
        return [
            'syarat & ketentuan' => ['pages.terms', 'Syarat & Ketentuan'],
            'kebijakan privasi' => ['pages.privacy', 'Kebijakan Privasi'],
            'kebijakan refund' => ['pages.refund', 'Kebijakan Refund'],
        ];
    }

    #[DataProvider('legalPages')]
    public function test_legal_page_is_rendered_from_markdown_with_owner_filled_in(string $route, string $title): void
    {
        config(['app.name' => 'RakitIde', 'site.owner' => 'Pemilik Contoh']);

        $this->get(route($route))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.route($route).'">', false)
            ->assertDontSee('<meta name="robots"', false)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Legal/Show')
                ->where('document.title', $title)
                ->where('document.bodyHtml', fn (string $html) => str_contains($html, '<h2>')
                    && ! str_contains($html, '{app}')
                    && ! str_contains($html, '{owner}'))
                ->has('legalLinks', 3));
    }

    public function test_terms_name_the_site_owner(): void
    {
        config(['site.owner' => 'Pemilik Contoh']);

        $this->get(route('pages.terms'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('document.bodyHtml', fn (string $html) => str_contains($html, 'Pemilik Contoh')));
    }

    public function test_terms_and_contact_show_the_owner_address_when_configured(): void
    {
        config(['site.owner' => 'Pemilik Contoh', 'site.contact.address' => 'Jl. Contoh No. 1, Bengkulu']);

        $this->get(route('pages.terms'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('document.bodyHtml', fn (string $html) => str_contains($html, 'Pemilik Contoh, beralamat di Jl. Contoh No. 1, Bengkulu')));

        $this->get(route('pages.contact'))
            ->assertInertia(fn (Assert $page) => $page->where('address', 'Jl. Contoh No. 1, Bengkulu'));
    }

    public function test_contact_page_shows_only_configured_channels(): void
    {
        config(['site.contact' => ['email' => 'halo@contoh.test', 'whatsapp' => null, 'city' => 'Yogyakarta']]);

        $this->get(route('pages.contact'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Contact')
                ->where('email', 'halo@contoh.test')
                ->where('whatsapp', null)
                ->where('city', 'Yogyakarta'));
    }

    public function test_sitemap_lists_legal_and_contact_pages(): void
    {
        $response = $this->get(route('sitemap'))->assertOk();

        foreach (['pages.contact', 'pages.terms', 'pages.privacy', 'pages.refund'] as $route) {
            $response->assertSee(route($route), false);
        }
    }
}
