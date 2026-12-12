<?php

namespace App\Services\Licenses;

use Illuminate\Support\Str;

/**
 * Normalisasi domain untuk kuota aktivasi (ADR 0006): `https://WWW.Sekolah.sch.id:443/x`
 * dan `sekolah.sch.id` dihitung sebagai satu domain.
 */
final class LicenseDomain
{
    /** Domain yang dihitung, atau null bila input bukan host yang sah. */
    public static function normalize(string $input): ?string
    {
        $host = Str::lower(trim($input));
        $host = preg_replace('#^[a-z][a-z0-9+.-]*://#', '', $host) ?? '';
        $host = preg_replace('#[/?\#].*$#', '', $host) ?? '';
        $host = preg_replace('#^[^@]*@#', '', $host) ?? '';

        if (str_starts_with($host, '[')) {
            // IPv6 dengan kurung siku, mis. [::1]:8000.
            $host = Str::between($host, '[', ']');
        } elseif (substr_count($host, ':') === 1) {
            $host = Str::before($host, ':');
        }

        $host = rtrim($host, '.');

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return $host;
        }

        if (str_starts_with($host, 'www.')) {
            $host = substr($host, 4);
        }

        $isHostname = strlen($host) <= 253
            && preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)*[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $host) === 1;

        return $isHostname ? $host : null;
    }

    /** Domain uji coba (`localhost`, `*.test`) yang tidak memakai kuota. */
    public static function isFree(string $normalized): bool
    {
        if (in_array($normalized, config('licensing.free_hosts'), true)) {
            return true;
        }

        return Str::endsWith($normalized, config('licensing.free_suffixes'));
    }
}
