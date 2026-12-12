<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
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

    /** Batas pengajuan refund sejak pembayaran (ADR 0004). */
    public const REFUND_WINDOW_DAYS = 7;

    protected $fillable = [];

    /** Sama dengan default kolom, agar model baru langsung bertipe pembelian. */
    protected $attributes = ['type' => 'purchase'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'status' => OrderStatus::class,
            'type' => OrderType::class,
            'license_changes' => 'array',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'refunded_at' => 'datetime',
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

    /** Lisensi yang terbit dari order pembelian. */
    public function license(): HasOne
    {
        return $this->hasOne(License::class);
    }

    /** Lisensi yang diubah oleh order upgrade (RTD-063) atau perpanjangan (RTD-069). */
    public function targetLicense(): BelongsTo
    {
        return $this->belongsTo(License::class, 'target_license_id');
    }

    /** Lisensi yang berkaitan dengan order ini, apa pun tipenya. */
    public function relatedLicense(): ?License
    {
        return $this->type === OrderType::Purchase ? $this->license : $this->targetLicense;
    }

    public function formattedAmount(): string
    {
        return Number::currency($this->amount, in: $this->currency, locale: 'id', precision: 0);
    }

    /** Batas akhir pengajuan refund oleh pembeli; null bila belum lunas. */
    public function refundDeadline(): ?Carbon
    {
        return $this->paid_at?->copy()->addDays(self::REFUND_WINDOW_DAYS);
    }

    /** Masih bisa dibayar lewat tautan yang sama. */
    public function isPayable(): bool
    {
        return $this->status === OrderStatus::Pending
            && $this->payment_url !== null
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}
