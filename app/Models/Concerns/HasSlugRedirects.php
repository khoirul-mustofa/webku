<?php

namespace App\Models\Concerns;

use App\Models\SlugRedirect;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Menyimpan slug lama saat slug berubah, agar URL lama bisa diarahkan (301) ke URL baru.
 *
 * Slug yang dipakai lagi sebagai slug aktif (oleh model mana pun bertipe sama) dihapus
 * dari daftar redirect, sehingga URL aktif selalu menang.
 */
trait HasSlugRedirects
{
    public static function bootHasSlugRedirects(): void
    {
        static::created(function (self $model): void {
            $model->releaseSlugFromRedirects();
        });

        static::updated(function (self $model): void {
            if (! $model->wasChanged('slug')) {
                return;
            }

            $model->releaseSlugFromRedirects();

            $oldSlug = (string) $model->getOriginal('slug');
            if ($oldSlug !== '') {
                $model->slugRedirects()->updateOrCreate(['old_slug' => $oldSlug]);
            }
        });

        static::deleted(function (self $model): void {
            $model->slugRedirects()->delete();
        });
    }

    /** Slug aktif tidak boleh sekaligus menjadi slug redirect. */
    protected function releaseSlugFromRedirects(): void
    {
        SlugRedirect::query()
            ->where('redirectable_type', $this->getMorphClass())
            ->where('old_slug', $this->slug)
            ->delete();
    }

    public function slugRedirects(): MorphMany
    {
        return $this->morphMany(SlugRedirect::class, 'redirectable');
    }

    /**
     * Cari model (dari query terfilter, mis. hanya yang tampil publik) yang dulu memakai slug ini.
     *
     * @param  Builder<static>  $query
     */
    public static function findBySlugRedirect(Builder $query, string $oldSlug): ?static
    {
        return $query
            ->whereHas('slugRedirects', fn (Builder $redirects) => $redirects->where('old_slug', $oldSlug))
            ->first();
    }
}
