<?php

namespace App\Services\Releases;

use App\Models\AuditLog;
use App\Models\License;
use App\Models\LicenseDownload;
use App\Models\Product;
use App\Models\ProductRelease;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use ZipArchive;

/**
 * Rilis produk dan unduhan ber-watermark (RTD-064, ADR 0006 bagian 6).
 *
 * ZIP asli disimpan di disk `local` (storage/app/private/releases). Saat diunduh, entri
 * yang memuat ProductRelease::WATERMARK_PLACEHOLDER diganti sidik jari lisensi pada
 * salinan sementara, sehingga salinan yang bocor bisa dilacak ke lisensinya.
 */
class ProductReleaseService
{
    /** Entri lebih besar dari ini tidak dipindai (aset biner, bukan kode). */
    private const SCAN_ENTRY_LIMIT = 2 * 1024 * 1024;

    private const DISK = 'local';

    /**
     * @throws ValidationException
     */
    public function store(Product $product, string $sourcePath, string $originalName, string $version, ?string $notes, Carbon $releasedAt, ?User $actor = null): ProductRelease
    {
        if ($product->releases()->where('version', $version)->exists()) {
            throw ValidationException::withMessages(['version' => 'Versi '.$version.' sudah ada untuk produk ini.']);
        }

        $watermarkEntries = $this->scanWatermarkEntries($sourcePath);
        $path = 'releases/'.$product->id.'/'.Str::uuid().'.zip';

        $stream = fopen($sourcePath, 'rb');
        Storage::disk(self::DISK)->writeStream($path, $stream);
        if (is_resource($stream)) {
            fclose($stream);
        }

        try {
            $release = DB::transaction(function () use ($product, $path, $sourcePath, $originalName, $version, $notes, $releasedAt, $watermarkEntries, $actor): ProductRelease {
                $release = new ProductRelease;
                $release->forceFill([
                    'product_id' => $product->id,
                    'version' => $version,
                    'notes' => filled($notes) ? $notes : null,
                    'released_at' => $releasedAt,
                    'file_path' => $path,
                    'file_name' => Str::limit(basename($originalName), 150, ''),
                    'file_size' => filesize($sourcePath),
                    'checksum' => hash_file('sha256', $sourcePath),
                    'watermark_entries' => $watermarkEntries ?: null,
                ])->save();

                AuditLog::record('release.created', $product, ['version' => ['from' => null, 'to' => $version]], $actor);

                return $release;
            });
        } catch (\Throwable $e) {
            Storage::disk(self::DISK)->delete($path);

            throw $e;
        }

        return $release;
    }

    public function delete(ProductRelease $release, ?User $actor = null): void
    {
        DB::transaction(function () use ($release, $actor): void {
            $release->loadMissing('product');
            $release->delete();

            AuditLog::record('release.deleted', $release->product, ['version' => ['from' => $release->version, 'to' => null]], $actor);
        });

        Storage::disk(self::DISK)->delete($release->file_path);
    }

    /**
     * Salinan ZIP ber-watermark di file sementara; pemanggil menghapusnya setelah dikirim.
     */
    public function watermarkedCopy(ProductRelease $release, License $license): string
    {
        $temporary = tempnam(sys_get_temp_dir(), 'release-');

        $source = Storage::disk(self::DISK)->readStream($release->file_path);
        if ($source === null) {
            throw new RuntimeException('File rilis tidak ditemukan: '.$release->file_path);
        }
        $target = fopen($temporary, 'wb');
        stream_copy_to_stream($source, $target);
        fclose($target);
        fclose($source);

        if (! empty($release->watermark_entries)) {
            $zip = new ZipArchive;
            if ($zip->open($temporary) !== true) {
                throw new RuntimeException('File rilis bukan ZIP yang valid.');
            }

            foreach ($release->watermark_entries as $entry) {
                $content = $zip->getFromName($entry);
                if ($content !== false) {
                    $zip->addFromString($entry, str_replace(ProductRelease::WATERMARK_PLACEHOLDER, self::fingerprint($license), $content));
                }
            }

            $zip->close();
        }

        return $temporary;
    }

    public function recordDownload(ProductRelease $release, License $license, ?string $ip, ?string $userAgent): void
    {
        $download = new LicenseDownload;
        $download->forceFill([
            'license_id' => $license->id,
            'product_release_id' => $release->id,
            'ip_address' => $ip,
            'user_agent' => $userAgent === null ? null : Str::limit($userAgent, 250, ''),
            'created_at' => now(),
        ])->save();
    }

    /** Sidik jari lisensi di file rilis: ID publik, bukan kunci lisensi. */
    public static function fingerprint(License $license): string
    {
        return 'RKI-'.$license->public_id;
    }

    /**
     * @return list<string>
     *
     * @throws ValidationException
     */
    private function scanWatermarkEntries(string $path): array
    {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw ValidationException::withMessages(['file' => 'File bukan ZIP yang valid.']);
        }

        $entries = [];
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $stat = $zip->statIndex($index);
            if ($stat === false || str_ends_with($stat['name'], '/') || $stat['size'] > self::SCAN_ENTRY_LIMIT) {
                continue;
            }

            $content = $zip->getFromIndex($index);
            if ($content !== false && str_contains($content, ProductRelease::WATERMARK_PLACEHOLDER)) {
                $entries[] = $stat['name'];
            }
        }

        $zip->close();

        return $entries;
    }
}
