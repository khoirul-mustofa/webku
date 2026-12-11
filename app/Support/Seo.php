<?php

namespace App\Support;

/**
 * Metadata SEO per halaman. Dirender di root Blade (`resources/views/app.blade.php`)
 * sehingga title, meta, canonical, Open Graph, dan JSON-LD selalu ada di HTML awal.
 */
final class Seo
{
    /**
     * @param  array<string, mixed>|null  $jsonLd
     * @param  string|null  $image  URL/path gambar Open Graph (relatif boleh)
     * @return array<string, mixed>
     */
    public static function make(
        ?string $title = null,
        ?string $description = null,
        ?string $canonical = null,
        string $type = 'website',
        ?array $jsonLd = null,
        bool $noindex = false,
        ?string $image = null,
    ): array {
        $site = config('app.name');

        return [
            'title' => $title ? $title.' | '.$site : $site.': Artikel, Tutorial & Aplikasi Digital',
            'ogTitle' => $title ?: $site,
            'description' => $description ?: 'Artikel dan tutorial pemrograman berbahasa Indonesia, serta aplikasi digital siap pakai dari '.$site.'.',
            'canonical' => $canonical ?: url()->current(),
            'type' => $type,
            'jsonLd' => $jsonLd,
            'noindex' => $noindex,
            // og:image wajib URL absolut.
            'image' => $image ? url($image) : null,
        ];
    }
}
