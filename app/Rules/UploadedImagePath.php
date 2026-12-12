<?php

namespace App\Rules;

use App\Support\ImageUploader;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Storage;

/**
 * Nilai harus path hasil `ImageUploader` yang benar-benar ada di disk `public`.
 * Mencegah form menunjuk file sembarang (mis. `../.env`) atau gambar yang sudah hilang.
 */
class UploadedImagePath implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || strlen($value) > 255 || preg_match(ImageUploader::PATH_PATTERN, $value) !== 1) {
            $fail('Gambar tidak valid. Unggah ulang gambarnya.');

            return;
        }

        if (! Storage::disk('public')->exists($value)) {
            $fail('Gambar tidak ditemukan. Unggah ulang gambarnya.');
        }
    }
}
