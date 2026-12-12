<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ikon produk (path hasil upload) dan galeri screenshot:
     * JSON berurutan `[{"path": "...", "alt": "..."}]`, maksimal 8 item (RTD-060).
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('icon_image')->nullable()->after('tagline');
            $table->json('gallery')->nullable()->after('icon_image');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['icon_image', 'gallery']);
        });
    }
};
