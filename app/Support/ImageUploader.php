<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Simpan gambar upload staf ke disk `public` setelah diproses ulang dengan GD:
 * metadata (EXIF, termasuk lokasi GPS) dibuang, orientasi foto diperbaiki, sisi terpanjang
 * dibatasi, dan file yang bukan gambar sungguhan gagal diproses.
 */
class ImageUploader
{
    public const MAX_SIDE = 2000;

    /** Lebar thumbnail WebP untuk kartu, ikon, dan strip galeri (2x lebar tampil kartu). */
    public const THUMB_WIDTH = 800;

    /** Format keluaran per MIME yang diizinkan. */
    private const FORMATS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /** Pola path hasil upload; dipakai juga untuk memvalidasi path yang dikirim form. */
    public const PATH_PATTERN = '#^uploads/\d{4}/\d{2}/[0-9a-f-]{36}\.(jpg|png|webp)$#';

    /**
     * @return array{path: string, url: string, thumbUrl: string, width: int, height: int}
     */
    public function store(UploadedFile $file): array
    {
        $extension = self::FORMATS[$file->getMimeType()] ?? throw new RuntimeException('Format gambar tidak didukung.');
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if (! $image instanceof GdImage) {
            throw new RuntimeException('File bukan gambar yang valid.');
        }

        if ($extension === 'jpg') {
            $image = $this->applyExifOrientation($image, $file->getRealPath());
        }

        $image = $this->limitSize($image);
        $path = 'uploads/'.now()->format('Y/m').'/'.Str::uuid().'.'.$extension;

        Storage::disk('public')->put($path, $this->encode($image, $extension));
        $this->writeThumbnail($image, $path);

        return [
            'path' => $path,
            'url' => self::url($path),
            'thumbUrl' => self::url(self::thumbnailPath($path)),
            'width' => imagesx($image),
            'height' => imagesy($image),
        ];
    }

    /** URL relatif (tanpa domain) agar konten tetap benar bila domain berubah. */
    public static function url(string $path): string
    {
        return '/storage/'.$path;
    }

    /**
     * Path thumbnail milik sebuah gambar: `<uuid>.thumb.webp` di folder yang sama.
     * Sengaja tidak cocok dengan PATH_PATTERN agar tidak bisa dikirim sebagai gambar utama.
     */
    public static function thumbnailPath(string $path): string
    {
        return preg_replace('/\.(jpg|png|webp)$/', '.thumb.webp', $path);
    }

    /** URL thumbnail; jatuh ke gambar asli bila thumbnail belum dibuat (upload lama). */
    public static function thumbnailUrl(string $path): string
    {
        $thumbnail = self::thumbnailPath($path);

        return self::url(Storage::disk('public')->exists($thumbnail) ? $thumbnail : $path);
    }

    /**
     * Buat thumbnail untuk gambar yang sudah tersimpan (backfill upload lama).
     *
     * @return bool false bila file asli hilang atau tidak bisa dibaca sebagai gambar
     */
    public function createThumbnail(string $path): bool
    {
        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            return false;
        }

        $image = @imagecreatefromstring((string) $disk->get($path));

        if (! $image instanceof GdImage) {
            return false;
        }

        $this->writeThumbnail($image, $path);

        return true;
    }

    private function writeThumbnail(GdImage $image, string $path): void
    {
        $width = imagesx($image);
        $thumbnail = $width > self::THUMB_WIDTH ? imagescale($image, self::THUMB_WIDTH) : $image;

        Storage::disk('public')->put(
            self::thumbnailPath($path),
            $this->encode($thumbnail instanceof GdImage ? $thumbnail : $image, 'webp', 80),
        );
    }

    private function applyExifOrientation(GdImage $image, string $realPath): GdImage
    {
        $orientation = (int) (@exif_read_data($realPath)['Orientation'] ?? 1);

        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        return $rotated instanceof GdImage ? $rotated : $image;
    }

    private function limitSize(GdImage $image): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $longest = max($width, $height);

        if ($longest <= self::MAX_SIDE) {
            return $image;
        }

        $scale = self::MAX_SIDE / $longest;
        $resized = imagescale($image, (int) round($width * $scale), (int) round($height * $scale));

        return $resized instanceof GdImage ? $resized : $image;
    }

    private function encode(GdImage $image, string $extension, int $quality = 85): string
    {
        imagesavealpha($image, true);
        ob_start();

        match ($extension) {
            'jpg' => imagejpeg($image, null, $quality),
            'png' => imagepng($image, null, 6),
            'webp' => imagewebp($image, null, $quality),
        };

        return (string) ob_get_clean();
    }
}
