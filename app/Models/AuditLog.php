<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Jejak tindakan staf (siapa, kapan, apa). Append-only: tidak ada fitur ubah/hapus.
 *
 * @property array<string, array{from: mixed, to: mixed}>|null $changes
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    /** Panjang maksimum nilai teks yang disimpan di diff; teks panjang (body) cukup terlihat berubah. */
    private const VALUE_LIMIT = 120;

    /** Kolom yang tidak pernah dicatat di diff. */
    private const IGNORED_ATTRIBUTES = ['created_at', 'updated_at'];

    protected $fillable = [
        'user_id', 'actor_name', 'action', 'subject_type', 'subject_id',
        'subject_label', 'changes', 'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Subjek saat ini; null bila sudah dihapus (label tetap ada di `subject_label`). */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Catat satu tindakan. Pelaku default: user yang login; tanpa user di CLI dicatat sebagai konsol.
     *
     * @param  array<string, array{from: mixed, to: mixed}>|null  $changes
     */
    public static function record(string $action, ?Model $subject = null, ?array $changes = null, ?User $actor = null): self
    {
        $actor ??= Auth::user();

        return static::create([
            'user_id' => $actor?->id,
            'actor_name' => $actor?->name ?? (app()->runningInConsole() ? 'Konsol (CLI)' : null),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'subject_label' => $subject ? self::labelFor($subject) : null,
            'changes' => $changes ?: null,
            'ip_address' => request()->ip(),
        ]);
    }

    /** Catat perubahan dari save() terakhir; dilewati bila tidak ada kolom yang berubah. */
    public static function recordChanges(string $action, Model $subject): ?self
    {
        $changes = self::diff($subject);

        return $changes === [] ? null : self::record($action, $subject, $changes);
    }

    /**
     * Diff dari save() terakhir: `['kolom' => ['from' => lama, 'to' => baru]]`.
     * Atribut hidden (password, secret 2FA) dan timestamp tidak pernah ikut.
     *
     * @return array<string, array{from: mixed, to: mixed}>
     */
    public static function diff(Model $model): array
    {
        $previous = $model->getPrevious();

        return collect($model->getChanges())
            ->except([...self::IGNORED_ATTRIBUTES, ...$model->getHidden()])
            ->map(fn (mixed $value, string $key): array => [
                'from' => self::summarize($previous[$key] ?? null),
                'to' => self::summarize($value),
            ])
            ->all();
    }

    private static function labelFor(Model $subject): ?string
    {
        $label = $subject->getAttribute('title') ?? $subject->getAttribute('name') ?? $subject->getAttribute('reference')
            ?? $subject->getAttribute('product_name');

        return $label === null ? null : Str::limit((string) $label, 250);
    }

    private static function summarize(mixed $value): mixed
    {
        return is_string($value) ? Str::limit($value, self::VALUE_LIMIT) : $value;
    }
}
