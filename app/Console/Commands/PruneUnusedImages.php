<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\Product;
use App\Support\ImageUploader;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Hapus gambar upload yang tidak dipakai artikel atau produk mana pun (sampul, ikon, galeri,
 * atau gambar di dalam isi Markdown), beserta thumbnail-nya.
 *
 * File yang lebih muda dari --days tidak disentuh: gambar yang baru diunggah tetapi formnya
 * belum disimpan tidak boleh ikut terhapus. Backup harian tetap menyimpan salinan 14 hari.
 */
class PruneUnusedImages extends Command
{
    protected $signature = 'images:prune
        {--days=2 : Hanya hapus file yang lebih tua dari sekian hari}
        {--dry-run : Tampilkan yang akan dihapus tanpa menghapus}';

    protected $description = 'Hapus gambar upload yang tidak lagi dipakai konten';

    /** Path upload di dalam teks (Markdown memuat `/storage/uploads/...`). */
    private const PATH_IN_TEXT = '#uploads/\d{4}/\d{2}/[0-9a-f-]{36}\.(?:jpg|png|webp)#';

    public function handle(): int
    {
        $disk = Storage::disk('public');
        $days = max(0, (int) $this->option('days'));
        $cutoff = now()->subDays($days)->getTimestamp();
        $dryRun = (bool) $this->option('dry-run');
        $used = $this->usedPaths();
        $deleted = 0;

        foreach ($disk->allFiles('uploads') as $file) {
            $original = $this->originalOf($file);

            if ($original === null || isset($used[$original]) || $disk->lastModified($file) > $cutoff) {
                continue;
            }

            $this->line(($dryRun ? '[dry-run] ' : '').$file);

            if (! $dryRun) {
                $disk->delete($file);
            }
            $deleted++;
        }

        $this->info(($dryRun ? 'Akan dihapus' : 'Dihapus').": {$deleted} file.");

        return self::SUCCESS;
    }

    /**
     * Path gambar asli dari sebuah file upload (thumbnail dipetakan ke aslinya);
     * null untuk file yang bukan hasil ImageUploader, yang tidak pernah dihapus.
     */
    private function originalOf(string $file): ?string
    {
        if (preg_match(ImageUploader::PATH_PATTERN, $file) === 1) {
            return $file;
        }

        if (preg_match('#^(uploads/\d{4}/\d{2}/[0-9a-f-]{36})\.thumb\.webp$#', $file, $match) === 1) {
            // Thumbnail ikut aslinya; cocokkan ke ekstensi asli mana pun yang dipakai.
            foreach (['jpg', 'png', 'webp'] as $extension) {
                if (Storage::disk('public')->exists("{$match[1]}.{$extension}")) {
                    return "{$match[1]}.{$extension}";
                }
            }

            return "{$match[1]}.orphan";
        }

        return null;
    }

    /**
     * @return array<string, true>
     */
    private function usedPaths(): array
    {
        $used = [];
        $collect = function (?string $text) use (&$used): void {
            if ($text !== null && preg_match_all(self::PATH_IN_TEXT, $text, $matches) > 0) {
                foreach ($matches[0] as $path) {
                    $used[$path] = true;
                }
            }
        };

        foreach (Article::query()->select(['id', 'cover_image', 'body'])->lazyById() as $article) {
            $collect($article->cover_image);
            $collect($article->body);
        }

        foreach (Product::query()->select(['id', 'icon_image', 'gallery', 'description'])->lazyById() as $product) {
            $collect($product->icon_image);
            $collect($product->description);

            foreach ($product->gallery ?? [] as $image) {
                $collect($image['path'] ?? null);
            }
        }

        return $used;
    }
}
