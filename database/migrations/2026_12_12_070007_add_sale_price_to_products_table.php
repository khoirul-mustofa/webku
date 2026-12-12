<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Harga promo (RTD-068): bila terisi, menggantikan `price` saat checkout dan
 * `price` tampil dicoret. Berakhir otomatis pada `sale_ends_at` (UTC) bila diisi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('sale_price')->nullable()->after('price');
            $table->timestamp('sale_ends_at')->nullable()->after('sale_price');
        });
    }
};
