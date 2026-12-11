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

    /** Format keluaran per MIME yang diizinkan. */
    private const FORMATS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /** Pola path hasil upload; dipakai juga untuk memvalidasi path yang dikirim form. */
    public const PATH_PATTERN = '#^uploads/\d{4}/\d{2}/[0-9a-f-]{36}\.(jpg|png|webp)$#';

    /**
     * @return array{path: string, url: string, width: int, height: int}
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

        return [
            'path' => $path,
            'url' => self::url($path),
            'width' => imagesx($image),
            'height' => imagesy($image),
        ];
    }

    /** URL relatif (tanpa domain) agar konten tetap benar bila domain berubah. */
    public static function url(string $path): string
    {
        return '/storage/'.$path;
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

    private function encode(GdImage $image, string $extension): string
    {
        imagesavealpha($image, true);
        ob_start();

        match ($extension) {
            'jpg' => imagejpeg($image, null, 85),
            'png' => imagepng($image, null, 6),
            'webp' => imagewebp($image, null, 85),
        };

        return (string) ob_get_clean();
    }
}
