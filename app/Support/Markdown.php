<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Render Markdown konten (artikel, produk) menjadi HTML yang aman.
 * `Str::markdown` memakai GitHub Flavored Markdown, jadi tabel, coret (~~), dan daftar
 * centang yang dihasilkan editor admin ikut dirender.
 */
class Markdown
{
    public static function toHtml(string $markdown): string
    {
        return Str::markdown($markdown, [
            // HTML mentah dari database di-escape, link `javascript:` dan sejenisnya dibuang (XSS).
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);
    }
}
