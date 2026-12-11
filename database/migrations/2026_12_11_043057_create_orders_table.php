<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Order pembelian satu produk (RTD-043). Nominal dan snapshot produk disalin dari
     * database saat checkout; status pembayaran hanya diubah oleh server setelah
     * status sesi Xendit terverifikasi.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            // Reference unik yang dikirim ke Xendit sebagai reference_id.
            $table->string('reference', 40)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name', 150);
            $table->string('product_version', 30)->nullable();
            $table->unsignedBigInteger('amount');
            $table->char('currency', 3);
            // pending, paid, expired, failed, refunded (App\Enums\OrderStatus).
            $table->string('status', 20)->default('pending');
            $table->string('payment_session_id', 64)->nullable()->unique();
            $table->string('payment_url', 255)->nullable();
            $table->string('payment_id', 64)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'created_at']);
        });
    }
};
