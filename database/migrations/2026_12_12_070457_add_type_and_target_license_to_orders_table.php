<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tipe order (RTD-063, ADR 0006 bagian 2): selain pembelian, order bisa berupa
 * upgrade lisensi yang sudah ada. `target_license_id` menunjuk lisensi itu, dan
 * `license_changes` menyimpan nilai lisensi sebelum/sesudah agar refund bisa
 * mengembalikannya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('type', 20)->default('purchase')->after('reference');
            $table->foreignId('target_license_id')->nullable()->after('product_id')->constrained('licenses')->nullOnDelete();
            $table->json('license_changes')->nullable()->after('target_license_id');
        });
    }
};
