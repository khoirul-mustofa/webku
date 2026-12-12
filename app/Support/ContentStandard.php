<?php

namespace App\Support;

use App\Rules\UploadedImagePath;
use Illuminate\Support\Facades\Validator;

/**
 * Aturan bertanda [cek otomatis] di `docs/15-CONTENT-STANDARD.md` untuk draf artikel dari
 * server MCP (ADR 0008). Aturan lain diperiksa editor manusia saat review.
 */
class ContentStandard
{
    public const TITLE_MIN = 30;

    public const TITLE_MAX = 70;

    public const EXCERPT_MIN = 80;

    public const EXCERPT_MAX = 300;

    public const META_DESCRIPTION_MIN = 120;

    public const META_DESCRIPTION_MAX = 160;

    public const MIN_WORDS = 300;

    /** Path tautan internal yang dihitung (relatif, tanpa domain). */
    private const INTERNAL_LINK_PATTERN = '#\]\(/(artikel|produk|kategori)(/[^)\s]*)?\)#';

    /** Tag HTML pembuka/penutup atau komentar; autolink `<https://...>` tidak cocok karena ada `:`. */
    private const HTML_PATTERN = '#<!--|</?[a-zA-Z][a-zA-Z0-9-]*(\s[^>]*)?/?>#';

    private const IMAGE_PATTERN = '#!\[([^\]]*)\]\(\s*([^)\s]+)[^)]*\)#';

    /**
     * Daftar pelanggaran per kolom. Array kosong berarti lolos.
     *
     * @param  array{title?: ?string, excerpt?: ?string, meta_description?: ?string, category_id?: mixed, body?: ?string}  $article
     * @return array<string, list<string>>
     */
    public static function violations(array $article): array
    {
        $errors = [];
        $add = function (string $field, string $message) use (&$errors): void {
            $errors[$field][] = $message;
        };

        self::checkLength($add, 'title', 'Judul', $article['title'] ?? null, self::TITLE_MIN, self::TITLE_MAX);
        self::checkLength($add, 'excerpt', 'Ringkasan', $article['excerpt'] ?? null, self::EXCERPT_MIN, self::EXCERPT_MAX);
        self::checkLength($add, 'meta_description', 'Meta description', $article['meta_description'] ?? null, self::META_DESCRIPTION_MIN, self::META_DESCRIPTION_MAX);

        if (blank($article['category_id'] ?? null)) {
            $add('category_id', 'Kategori wajib dipilih. Lihat daftar dengan tool list_categories.');
        }

        $body = (string) ($article['body'] ?? '');
        $text = self::withoutCode($body);

        $words = self::wordCount($text);
        if ($words < self::MIN_WORDS) {
            $add('body', sprintf('Isi artikel minimal %d kata (sekarang %d).', self::MIN_WORDS, $words));
        }

        foreach (self::headingProblems($text) as $problem) {
            $add('body', $problem);
        }

        if (preg_match(self::HTML_PATTERN, $text) === 1) {
            $add('body', 'Jangan memakai HTML mentah; tulis dalam Markdown saja.');
        }

        foreach (self::imageProblems($text) as $problem) {
            $add('body', $problem);
        }

        if (preg_match(self::INTERNAL_LINK_PATTERN, $text) !== 1) {
            $add('body', 'Tambahkan minimal satu tautan internal relatif ke /artikel/..., /produk/..., atau /kategori/... yang relevan.');
        }

        return $errors;
    }

    /** Jumlah kata isi artikel (tanpa blok kode). */
    public static function wordCount(string $markdown): int
    {
        $plain = preg_replace('/[#*_>`|\[\]()!-]+/u', ' ', $markdown) ?? '';

        return count(preg_split('/\s+/u', trim($plain), -1, PREG_SPLIT_NO_EMPTY) ?: []);
    }

    /**
     * @param  callable(string, string): void  $add
     */
    private static function checkLength(callable $add, string $field, string $label, ?string $value, int $min, int $max): void
    {
        $length = mb_strlen(trim((string) $value));

        if ($length < $min || $length > $max) {
            $add($field, sprintf('%s harus %d sampai %d karakter (sekarang %d).', $label, $min, $max, $length));
        }
    }

    /** Buang blok kode berpagar dan kode inline agar isinya tidak dianggap heading/HTML. */
    private static function withoutCode(string $markdown): string
    {
        $markdown = str_replace("\r\n", "\n", $markdown);
        $markdown = preg_replace('/^(```|~~~).*?^\1[^\n]*$/ms', '', $markdown) ?? $markdown;

        return preg_replace('/`[^`\n]*`/', '', $markdown) ?? $markdown;
    }

    /**
     * @return list<string>
     */
    private static function headingProblems(string $text): array
    {
        $problems = [];

        if (preg_match('/^\S[^\n]*\n=+[ \t]*$/m', $text) === 1 || preg_match('/^#[ \t]/m', $text) === 1) {
            $problems[] = 'Jangan memakai heading H1 (#) di isi; judul artikel sudah menjadi H1. Mulai dari ##.';
        }

        preg_match_all('/^(#{2,6})[ \t]+\S/m', $text, $matches);
        $previous = 1;

        foreach ($matches[1] as $hashes) {
            $level = strlen($hashes);

            if ($level > $previous + 1) {
                $problems[] = sprintf('Level heading melompat dari H%d ke H%d; gunakan urutan ## lalu ###.', $previous, $level);
                break;
            }

            $previous = $level;
        }

        return $problems;
    }

    /**
     * @return list<string>
     */
    private static function imageProblems(string $text): array
    {
        $problems = [];
        preg_match_all(self::IMAGE_PATTERN, $text, $images, PREG_SET_ORDER);

        foreach ($images as [, $alt, $src]) {
            if (trim($alt) === '') {
                $problems[] = sprintf('Gambar %s wajib punya teks alternatif: ![penjelasan gambar](...).', $src);
            }

            $path = str_starts_with($src, '/storage/') ? substr($src, strlen('/storage/')) : null;

            if ($path === null || Validator::make(['path' => $path], ['path' => [new UploadedImagePath]])->fails()) {
                $problems[] = sprintf('Gambar %s harus hasil upload RakitIde (tool upload_image), bukan URL luar.', $src);
            }
        }

        return $problems;
    }
}
