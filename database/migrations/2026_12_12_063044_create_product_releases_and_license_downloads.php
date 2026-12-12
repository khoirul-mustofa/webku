<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rilis produk dan unduhan pemegang lisensi (RTD-064, ADR 0006 bagian 6).
     */
    public function up(): void
    {
        Schema::create('product_releases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('version', 30);
            // Catatan rilis (Markdown, dirender lewat App\Support\Markdown).
            $table->text('notes')->nullable();
            $table->timestamp('released_at');
            // ZIP asli di disk `local` (storage/app/private), tidak pernah disajikan langsung.
            $table->string('file_path', 255);
            $table->string('file_name', 150);
            $table->unsignedBigInteger('file_size');
            $table->char('checksum', 64);
            // Entri ZIP yang memuat penanda watermark, dicatat saat unggah agar unduhan
            // tidak perlu memindai seluruh arsip.
            $table->json('watermark_entries')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'version']);
            $table->index(['product_id', 'released_at']);
        });

        Schema::create('license_downloads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('license_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_release_id')->constrained()->cascadeOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at');

            $table->index(['license_id', 'created_at']);
        });
    }
};
