<?php

namespace App\Console\Commands;

use App\Services\Licenses\LicenseTokenSigner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Membuat pasangan kunci RSA penanda tangan token lisensi (RTD-047, ADR 0006).
 * Private key tidak pernah dicetak; public key ditulis di sebelahnya untuk dibundel
 * di aplikasi pembeli.
 */
class GenerateLicenseSigningKey extends Command
{
    protected $signature = 'license:generate-key {--force : Timpa kunci yang sudah ada (semua instalasi butuh public key baru)}';

    protected $description = 'Buat private key RSA untuk menandatangani token lisensi';

    public function handle(): int
    {
        $path = (string) config('licensing.signing_key_path');
        $publicPath = preg_replace('/\.pem$/', '', $path).'.pub.pem';

        if (File::exists($path) && ! $this->option('force')) {
            $this->components->error('Private key sudah ada di '.$path.'. Mengganti kunci membuat semua instalasi pembeli butuh public key baru; pakai --force bila memang disengaja.');

            return self::FAILURE;
        }

        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 3072]);

        if ($key === false || ! openssl_pkey_export($key, $privatePem)) {
            $this->components->error('OpenSSL gagal membuat kunci.');

            return self::FAILURE;
        }

        File::ensureDirectoryExists(dirname($path), 0700);
        File::put($path, $privatePem);
        chmod($path, 0600);

        $publicPem = app(LicenseTokenSigner::class)->publicKeyPem();
        File::put($publicPath, $publicPem);

        $this->components->info('Private key dibuat: '.$path);
        $this->components->info('Public key (untuk aplikasi pembeli): '.$publicPath);
        $this->components->warn('Cadangkan private key ke tempat aman di luar server. Bila hilang, instalasi pembeli tidak bisa menerima token baru.');

        return self::SUCCESS;
    }
}
