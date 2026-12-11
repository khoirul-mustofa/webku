<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lisensi yang terbit dari order lunas (RTD-044, ADR 0004). Satu order menghasilkan
     * tepat satu lisensi (unique order_id), sehingga penerbitan ulang akibat webhook
     * ganda tidak membuat lisensi kedua. Data produk disalin saat terbit.
     */
    public function up(): void
    {
        Schema::create('licenses', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name', 150);
            $table->string('product_version', 30)->nullable();
            // Null berarti tanpa batas aktivasi.
            $table->unsignedSmallInteger('activation_limit')->nullable();
            // Akhir masa update (1 tahun sejak pembayaran); lisensi tetap berlaku setelahnya.
            $table->timestamp('updates_until');
            // active, revoked (App\Enums\LicenseStatus).
            $table->string('status', 20)->default('active');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }
};
