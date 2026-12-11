<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Slug lama sebuah model publik. Dicatat otomatis oleh trait HasSlugRedirects.
 */
class SlugRedirect extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['old_slug'];

    public function redirectable(): MorphTo
    {
        return $this->morphTo();
    }
}
