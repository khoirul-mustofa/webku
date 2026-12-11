<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Membuat slug unik untuk sebuah tabel, menambahkan sufiks -2, -3, ... bila sudah terpakai.
 */
final class UniqueSlug
{
    /**
     * @param  class-string<Model>  $modelClass
     */
    public static function make(string $modelClass, string $source, ?int $ignoreId = null, int $maxLength = 160): string
    {
        $base = Str::limit(Str::slug($source), $maxLength, '') ?: Str::lower(Str::random(8));
        $slug = $base;
        $suffix = 2;

        while ($modelClass::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
