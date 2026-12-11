<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jejak webhook pembayaran yang lolos verifikasi token (RTD-043), untuk audit dan
     * rekonsiliasi. Append-only; webhook dengan token salah tidak disimpan.
     */
    public function up(): void
    {
        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 20);
            $table->string('event', 60);
            $table->string('payment_session_id', 64)->nullable()->index();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->json('payload');
            // processed, ignored, mismatch, error.
            $table->string('result', 20);
            $table->string('note', 255)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }
};
