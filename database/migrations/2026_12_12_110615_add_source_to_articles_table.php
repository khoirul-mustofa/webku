<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Asal artikel (ADR 0008): `manual` dari panel admin, `mcp` dari AI lewat server MCP.
 * Hanya dipakai di admin; tidak pernah dikirim ke halaman publik.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('source', 20)->default('manual')->after('status');
            $table->string('source_client', 100)->nullable()->after('source');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn(['source', 'source_client']);
        });
    }
};
