<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Path gambar sampul di disk `public` (mis. `uploads/2026/12/<uuid>.webp`).
     * Tanpa down(): menghapus kolom akan menghilangkan data; buat migration terpisah bila perlu.
     */
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('cover_image')->nullable()->after('excerpt');
        });
    }
};
