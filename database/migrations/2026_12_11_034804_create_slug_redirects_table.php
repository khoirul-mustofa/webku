<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Slug lama artikel/produk yang diarahkan (301) ke slug terkini pemiliknya.
     */
    public function up(): void
    {
        Schema::create('slug_redirects', function (Blueprint $table) {
            $table->id();
            $table->string('redirectable_type', 40);
            $table->unsignedBigInteger('redirectable_id');
            $table->string('old_slug', 200);
            $table->timestamp('created_at')->useCurrent();

            // Satu slug lama per tipe hanya boleh menunjuk ke satu pemilik.
            $table->unique(['redirectable_type', 'old_slug']);
            $table->index(['redirectable_type', 'redirectable_id']);
        });
    }
};
