<?php

namespace App\Console\Commands;

use App\Support\ImageUploader;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Buat thumbnail WebP untuk upload lama (sebelum RTD-061). Upload baru sudah membuat
 * thumbnail sendiri; command ini aman dijalankan berulang.
 */
class GenerateImageThumbnails extends Command
{
    protected $signature = 'images:thumbnails {--force : Buat ulang thumbnail yang sudah ada}';

    protected $description = 'Buat thumbnail untuk gambar upload yang belum punya';

    public function handle(ImageUploader $uploader): int
    {
        $disk = Storage::disk('public');
        $created = 0;
        $failed = 0;

        foreach ($disk->allFiles('uploads') as $path) {
            if (preg_match(ImageUploader::PATH_PATTERN, $path) !== 1) {
                continue;
            }

            if (! $this->option('force') && $disk->exists(ImageUploader::thumbnailPath($path))) {
                continue;
            }

            if ($uploader->createThumbnail($path)) {
                $created++;
            } else {
                $failed++;
                $this->warn("Gagal membaca {$path}");
            }
        }

        $this->info("Thumbnail dibuat: {$created}, gagal: {$failed}.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
