<?php

namespace App\Services\Licenses;

use App\Models\AuditLog;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Aturan aktivasi lisensi aplikasi (RTD-047, ADR 0006): satu-satunya tempat yang
 * mencatat, memperbarui, dan melepas domain lisensi serta menerbitkan token.
 */
class LicenseActivationService
{
    /** Pesan sama untuk kunci tak dikenal, dicabut, atau aplikasi lain, agar kunci tidak bisa ditebak. */
    public const INVALID_KEY_MESSAGE = 'Kunci lisensi tidak valid atau sudah tidak aktif. Periksa kunci di halaman Akun RakitIde.';

    public function __construct(private LicenseTokenSigner $signer) {}

    /**
     * @return array{token: string, message: string}
     *
     * @throws LicenseActivationException
     */
    public function activate(
        string $licenseKey,
        string $reportedDomain,
        ?string $appUrl = null,
        ?string $appCode = null,
        ?string $appVersion = null,
        ?string $ip = null,
    ): array {
        $reportedDomain = trim($reportedDomain);
        $domain = LicenseDomain::normalize($reportedDomain);

        if ($domain === null) {
            throw new LicenseActivationException('Domain website tidak valid.', 422);
        }

        $license = DB::transaction(function () use ($licenseKey, $reportedDomain, $domain, $appUrl, $appCode, $appVersion, $ip): License {
            $license = License::query()->where('key', Str::upper(trim($licenseKey)))->lockForUpdate()->first();

            if ($license === null || ! $license->isActive() || ($appCode !== null && $license->app_code !== null && $license->app_code !== $appCode)) {
                throw new LicenseActivationException(self::INVALID_KEY_MESSAGE, 403);
            }

            if (LicenseDomain::isFree($domain)) {
                return $license;
            }

            $details = [
                'reported_domain' => Str::limit($reportedDomain, 250, ''),
                'app_url' => $appUrl === null ? null : Str::limit($appUrl, 250, ''),
                'app_version' => $appVersion,
                'last_ip' => $ip,
                'last_checked_at' => now(),
            ];

            $active = $license->activeActivations()->get();
            $existing = $active->firstWhere('domain', $domain);

            if ($existing !== null) {
                // Cek ulang dari domain yang sama tidak memakai kuota.
                $existing->forceFill($details)->save();

                return $license;
            }

            if ($license->activation_limit !== null && $active->count() >= $license->activation_limit) {
                throw new LicenseActivationException(sprintf(
                    'Lisensi ini sudah dipakai di %s. Lepas domain lama di halaman Akun RakitIde, lalu aktifkan lagi.',
                    $active->pluck('domain')->implode(', '),
                ), 403);
            }

            $activation = new LicenseActivation;
            $activation->forceFill([
                ...$details,
                'license_id' => $license->id,
                'domain' => $domain,
                'activated_at' => now(),
            ])->save();

            return $license;
        });

        return [
            'token' => $this->signer->sign($this->claims($license, $reportedDomain)),
            'message' => sprintf('Lisensi %s aktif untuk %s.', $license->product_name, $reportedDomain),
        ];
    }

    /**
     * Lepas domain agar kuotanya bisa dipakai domain lain. Pembeli dibatasi sekali per
     * `licensing.customer_release_cooldown_days`; staf tanpa batas.
     *
     * @throws ValidationException
     */
    public function release(LicenseActivation $activation, User $actor): void
    {
        DB::transaction(function () use ($activation, $actor): void {
            $license = License::query()->whereKey($activation->license_id)->lockForUpdate()->firstOrFail();
            $activation = LicenseActivation::query()->whereKey($activation->id)->lockForUpdate()->firstOrFail();

            if ($activation->isReleased()) {
                return;
            }

            if (! $actor->isStaff()) {
                $cooldownDays = (int) config('licensing.customer_release_cooldown_days');
                $lastRelease = $license->activations()
                    ->where('released_by', $actor->id)
                    ->where('released_at', '>', now()->subDays($cooldownDays))
                    ->max('released_at');

                if ($lastRelease !== null) {
                    throw ValidationException::withMessages([
                        'activation' => sprintf(
                            'Domain lisensi ini baru saja dilepas. Pelepasan berikutnya bisa dilakukan setelah %s. Hubungi kami bila mendesak.',
                            now()->parse($lastRelease)->addDays($cooldownDays)->timezone(config('app.display_timezone'))->translatedFormat('d M Y'),
                        ),
                    ]);
                }
            }

            $activation->forceFill(['released_at' => now(), 'released_by' => $actor->id])->save();

            AuditLog::record('license.activation_released', $license, [
                'domain' => ['from' => $activation->domain, 'to' => null],
            ], $actor);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function claims(License $license, string $reportedDomain): array
    {
        $now = now()->getTimestamp();

        return [
            'iss' => rtrim((string) config('app.url'), '/'),
            'aud' => $reportedDomain,
            'sub' => $license->public_id,
            'app' => $license->app_code,
            'edition' => $license->edition?->value,
            'updates_until' => $license->updates_until->toIso8601String(),
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + (int) config('licensing.token_ttl_days') * 86400,
            'jti' => (string) Str::uuid(),
        ];
    }
}
