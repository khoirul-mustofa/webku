<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Server lisensi (RTD-047, ADR 0006): edisi Lite/Pro per produk dan lisensi, ID publik
     * lisensi untuk klaim token, dan pencatatan domain yang memakai lisensi.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Kode aplikasi yang memakai server lisensi (mis. web-school); null untuk produk biasa.
            $table->string('app_code', 50)->nullable()->after('version');
            // lite, pro (App\Enums\LicenseEdition); hanya bermakna bila app_code terisi.
            $table->string('license_edition', 10)->nullable()->after('app_code');
        });

        Schema::table('licenses', function (Blueprint $table) {
            // ID publik untuk klaim `sub` token dan watermark; kunci lisensi tidak pernah dipakai di sana.
            $table->string('public_id', 26)->nullable()->unique()->after('key');
            $table->string('app_code', 50)->nullable()->after('product_version');
            $table->string('edition', 10)->nullable()->after('app_code');
        });

        DB::table('licenses')->whereNull('public_id')->orderBy('id')->each(function (object $license): void {
            DB::table('licenses')->where('id', $license->id)->update(['public_id' => Str::lower((string) Str::ulid())]);
        });

        Schema::create('license_activations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('license_id')->constrained()->cascadeOnDelete();
            // Domain yang dihitung untuk kuota: huruf kecil, tanpa www, port, dan path.
            $table->string('domain', 255);
            // Domain persis seperti dikirim aplikasi terakhir kali (klaim `aud`).
            $table->string('reported_domain', 255);
            $table->string('app_url', 255)->nullable();
            $table->string('app_version', 30)->nullable();
            $table->string('last_ip', 45)->nullable();
            $table->timestamp('activated_at');
            $table->timestamp('last_checked_at');
            // Domain yang dilepas tidak lagi memakai kuota; baris disimpan sebagai riwayat.
            $table->timestamp('released_at')->nullable();
            $table->foreignId('released_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['license_id', 'released_at']);
            $table->index(['license_id', 'domain']);
        });
    }
};
