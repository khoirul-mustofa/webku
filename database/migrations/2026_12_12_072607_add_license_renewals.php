<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Perpanjangan masa update (RTD-069): harga per produk, dan penanda pengingat
 * agar email pengingat terkirim sekali per masa update.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('renewal_price')->nullable()->after('sale_ends_at');
        });

        Schema::table('licenses', function (Blueprint $table) {
            // Berisi nilai `updates_until` saat pengingat dikirim; beda nilai berarti masa baru.
            $table->timestamp('renewal_reminded_for')->nullable()->after('updates_until');
        });
    }
};
