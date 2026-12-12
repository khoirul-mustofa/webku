<?php

namespace App\Models;

use App\Enums\LicenseEdition;
use App\Enums\LicenseStatus;
use Database\Factories\LicenseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Lisensi satu produk untuk satu pembeli (ADR 0004: sekali bayar + update 1 tahun).
 * Tidak ada kolom fillable: lisensi hanya dibuat oleh App\Services\Licenses\LicenseIssuer.
 */
class License extends Model
{
    /** @use HasFactory<LicenseFactory> */
    use HasFactory;

    /** Lama masa update sejak pembayaran. */
    public const UPDATE_PERIOD_MONTHS = 12;

    /** Huruf kunci tanpa karakter yang mudah tertukar (0/O, 1/I/L). */
    private const KEY_ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    protected $fillable = [];

    protected $hidden = ['key'];

    protected function casts(): array
    {
        return [
            'activation_limit' => 'integer',
            'edition' => LicenseEdition::class,
            'status' => LicenseStatus::class,
            'updates_until' => 'datetime',
            'renewal_reminded_for' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (License $license): void {
            $license->public_id ??= Str::lower((string) Str::ulid());
        });
    }

    /** Kunci acak 25 karakter (~124 bit), format XXXXX-XXXXX-XXXXX-XXXXX-XXXXX. */
    public static function newKey(): string
    {
        $alphabetLength = strlen(self::KEY_ALPHABET);

        $groups = [];
        for ($group = 0; $group < 5; $group++) {
            $chunk = '';
            for ($i = 0; $i < 5; $i++) {
                $chunk .= self::KEY_ALPHABET[random_int(0, $alphabetLength - 1)];
            }
            $groups[] = $chunk;
        }

        return implode('-', $groups);
    }

    /** Hanya grup terakhir yang terlihat, untuk tampilan admin. */
    public function maskedKey(): string
    {
        return '*****-*****-*****-*****-'.Str::afterLast($this->key, '-');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function activations(): HasMany
    {
        return $this->hasMany(LicenseActivation::class);
    }

    /** Domain yang sedang memakai kuota (belum dilepas). */
    public function activeActivations(): HasMany
    {
        return $this->activations()->whereNull('released_at');
    }

    public function downloads(): HasMany
    {
        return $this->hasMany(LicenseDownload::class);
    }

    public function isActive(): bool
    {
        return $this->status === LicenseStatus::Active;
    }

    /** Masih berhak atas update produk. */
    public function hasUpdateEntitlement(): bool
    {
        return $this->isActive() && $this->updates_until->isFuture();
    }
}
