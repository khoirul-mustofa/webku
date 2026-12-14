<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Support\Markdown;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman statis: dokumen hukum (Markdown di `resources/markdown/`) dan kontak.
 */
class PageController extends Controller
{
    /**
     * Dokumen hukum, berurutan sesuai tampilan di footer.
     * Perbarui `updated` setiap isi dokumen berubah.
     *
     * @var array<string, array{route: string, title: string, description: string, updated: string}>
     */
    public const LEGAL_PAGES = [
        'syarat-ketentuan' => [
            'route' => 'pages.terms',
            'title' => 'Syarat & Ketentuan',
            'description' => 'Aturan penggunaan situs, pembelian, dan lisensi aplikasi digital.',
            'updated' => '2026-12-14',
        ],
        'kebijakan-privasi' => [
            'route' => 'pages.privacy',
            'title' => 'Kebijakan Privasi',
            'description' => 'Data apa yang kami kumpulkan, untuk apa, dan hak Anda atas data tersebut.',
            'updated' => '2026-12-14',
        ],
        'kebijakan-refund' => [
            'route' => 'pages.refund',
            'title' => 'Kebijakan Refund',
            'description' => 'Kapan pembelian bisa dikembalikan dan bagaimana prosesnya.',
            'updated' => '2026-12-12',
        ],
    ];

    public function legal(Request $request): Response
    {
        $slug = $request->route()->parameter('page');
        $meta = self::LEGAL_PAGES[$slug];

        $markdown = strtr(File::get(resource_path("markdown/{$slug}.md")), [
            '{app}' => config('app.name'),
            '{owner}' => $this->ownerWithAddress(),
        ]);

        $updated = Carbon::parse($meta['updated']);

        return Inertia::render('Legal/Show', [
            'document' => [
                'title' => $meta['title'],
                'bodyHtml' => Markdown::toHtml($markdown),
                'updatedAt' => $updated->toDateString(),
                'updatedAtHuman' => $updated->translatedFormat('d F Y'),
            ],
            'legalLinks' => $this->legalLinks(),
            'seo' => Seo::make(title: $meta['title'], description: $meta['description'], canonical: route($meta['route'])),
        ]);
    }

    public function contact(): Response
    {
        $contact = config('site.contact');

        return Inertia::render('Contact', [
            'owner' => config('site.owner'),
            'email' => $contact['email'],
            'whatsapp' => $contact['whatsapp'],
            'city' => $contact['city'],
            'address' => $contact['address'] ?? null,
            'legalLinks' => $this->legalLinks(),
            'seo' => Seo::make(
                title: 'Kontak',
                description: 'Hubungi '.config('app.name').' untuk pertanyaan produk, pesanan, lisensi, atau refund.',
                canonical: route('pages.contact'),
            ),
        ]);
    }

    /** Nama pengelola untuk dokumen hukum, beserta alamat bila diisi. */
    private function ownerWithAddress(): string
    {
        $address = config('site.contact.address');

        return config('site.owner').($address ? ', beralamat di '.$address : '');
    }

    /**
     * @return list<array{label: string, href: string}>
     */
    private function legalLinks(): array
    {
        return collect(self::LEGAL_PAGES)
            ->map(fn (array $meta): array => ['label' => $meta['title'], 'href' => route($meta['route'], absolute: false)])
            ->values()
            ->all();
    }
}
