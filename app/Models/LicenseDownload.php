<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Jejak setiap unduhan rilis oleh pemegang lisensi (RTD-064). */
class LicenseDownload extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [];

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }

    public function release(): BelongsTo
    {
        return $this->belongsTo(ProductRelease::class, 'product_release_id');
    }
}
