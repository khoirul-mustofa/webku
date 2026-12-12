<?php

namespace Tests\Concerns;

/**
 * Private key RSA sementara untuk test server lisensi. Dibuat sekali per proses test
 * (pembuatan RSA lambat) dan dipasang ke `licensing.signing_key_path`.
 */
trait UsesLicenseSigningKey
{
    private static ?string $licenseKeyPath = null;

    protected function useLicenseSigningKey(): string
    {
        if (self::$licenseKeyPath === null || ! is_file(self::$licenseKeyPath)) {
            $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
            openssl_pkey_export($key, $pem);

            self::$licenseKeyPath = tempnam(sys_get_temp_dir(), 'license-key-');
            file_put_contents(self::$licenseKeyPath, $pem);
        }

        config(['licensing.signing_key_path' => self::$licenseKeyPath, 'licensing.signing_key_id' => 'test-key']);

        return self::$licenseKeyPath;
    }

    /** Public key PEM pasangan key test. */
    protected function licensePublicKey(): string
    {
        $key = openssl_pkey_get_private(file_get_contents($this->useLicenseSigningKey()));

        return openssl_pkey_get_details($key)['key'];
    }

    /**
     * Verifikasi tanda tangan RS256 dan kembalikan header + klaim token.
     *
     * @return array{header: array<string, mixed>, claims: array<string, mixed>}
     */
    protected function decodeLicenseToken(string $token): array
    {
        [$header, $payload, $signature] = explode('.', $token);
        $decode = fn (string $part): string => base64_decode(strtr($part, '-_', '+/'));

        $verified = openssl_verify($header.'.'.$payload, $decode($signature), $this->licensePublicKey(), OPENSSL_ALGO_SHA256);
        $this->assertSame(1, $verified, 'Tanda tangan token lisensi tidak sah.');

        return [
            'header' => json_decode($decode($header), true),
            'claims' => json_decode($decode($payload), true),
        ];
    }
}
