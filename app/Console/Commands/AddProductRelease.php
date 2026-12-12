<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\Releases\ProductReleaseService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Menambah rilis dari file di server, untuk ZIP yang melebihi batas upload form
 * (RTD-064). Unggah dulu filenya dengan scp, lalu jalankan perintah ini.
 */
class AddProductRelease extends Command
{
    protected $signature = 'releases:add
        {product : Slug produk}
        {version : Nomor versi, mis. 3.0.0}
        {file : Path file ZIP di server}
        {--notes= : Path file Markdown catatan rilis}
        {--date= : Tanggal rilis (YYYY-MM-DD), default hari ini}';

    protected $description = 'Tambah rilis produk dari file ZIP di server';

    public function handle(ProductReleaseService $releases): int
    {
        $product = Product::query()->where('slug', $this->argument('product'))->first();
        $file = (string) $this->argument('file');
        $notesPath = $this->option('notes');

        if ($product === null) {
            $this->components->error('Produk tidak ditemukan.');

            return self::FAILURE;
        }

        if (! is_file($file) || ($notesPath !== null && ! is_file($notesPath))) {
            $this->components->error('File ZIP atau catatan rilis tidak ditemukan.');

            return self::FAILURE;
        }

        $timezone = config('app.display_timezone');
        $date = $this->option('date') ? Carbon::parse($this->option('date'), $timezone) : now($timezone);

        try {
            $release = $releases->store(
                product: $product,
                sourcePath: $file,
                originalName: basename($file),
                version: (string) $this->argument('version'),
                notes: $notesPath !== null ? file_get_contents($notesPath) : null,
                releasedAt: $date->startOfDay()->utc(),
            );
        } catch (ValidationException $e) {
            $this->components->error(collect($e->errors())->flatten()->implode(' '));

            return self::FAILURE;
        }

        $this->components->info("Rilis {$release->version} untuk {$product->name} ditambahkan. Watermark di ".count($release->watermark_entries ?? []).' file.');

        return self::SUCCESS;
    }
}
