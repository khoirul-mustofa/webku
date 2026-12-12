<?php

namespace App\Services\Licenses;

use OpenSSLAsymmetricKey;
use RuntimeException;

/**
 * Menandatangani token aktivasi sebagai JWT RS256 (ADR 0006) dengan ekstensi OpenSSL
 * bawaan PHP. Format kompatibel dengan `firebase/php-jwt` di sisi aplikasi pembeli.
 */
class LicenseTokenSigner
{
    private ?OpenSSLAsymmetricKey $privateKey = null;

    /**
     * @param  array<string, mixed>  $claims
     */
    public function sign(array $claims): string
    {
        $header = ['typ' => 'JWT', 'alg' => 'RS256', 'kid' => (string) config('licensing.signing_key_id')];

        $signingInput = self::base64UrlEncode(json_encode($header, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES))
            .'.'.self::base64UrlEncode(json_encode($claims, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));

        if (! openssl_sign($signingInput, $signature, $this->privateKey(), OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Gagal menandatangani token lisensi.');
        }

        return $signingInput.'.'.self::base64UrlEncode($signature);
    }

    /** Public key PEM pasangan private key, untuk dibundel di aplikasi pembeli. */
    public function publicKeyPem(): string
    {
        $details = openssl_pkey_get_details($this->privateKey());

        if ($details === false || ! isset($details['key'])) {
            throw new RuntimeException('Public key lisensi tidak bisa dibaca.');
        }

        return $details['key'];
    }

    /** True bila private key ada dan bisa dibaca (dipakai `app:preflight`). */
    public function isConfigured(): bool
    {
        try {
            $this->privateKey();

            return true;
        } catch (RuntimeException) {
            return false;
        }
    }

    private function privateKey(): OpenSSLAsymmetricKey
    {
        if ($this->privateKey !== null) {
            return $this->privateKey;
        }

        $path = (string) config('licensing.signing_key_path');
        $pem = is_readable($path) ? file_get_contents($path) : false;
        $key = $pem === false ? false : openssl_pkey_get_private($pem);

        if ($key === false) {
            throw new RuntimeException('Private key lisensi tidak ditemukan. Jalankan `php artisan license:generate-key`.');
        }

        return $this->privateKey = $key;
    }

    private static function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
