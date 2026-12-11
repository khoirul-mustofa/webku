<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

/**
 * Order pembelian satu produk. Kolom status/pembayaran sengaja tidak fillable:
 * hanya diubah oleh App\Services\Payments\OrderPaymentService.
 */
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'status' => OrderStatus::class,
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public static function newReference(): string
    {
        return 'RI-'.Str::upper((string) Str::ulid());
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function license(): HasOne
    {
        return $this->hasOne(License::class);
    }

    public function formattedAmount(): string
    {
        return Number::currency($this->amount, in: $this->currency, locale: 'id', precision: 0);
    }

    /** Masih bisa dibayar lewat tautan yang sama. */
    public function isPayable(): bool
    {
        return $this->status === OrderStatus::Pending
            && $this->payment_url !== null
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}
