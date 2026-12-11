<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jejak tindakan staf. Append-only: aplikasi tidak pernah mengubah atau menghapus baris.
     * Sengaja tanpa down(): rollback tidak boleh menghapus jejak audit.
     */
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // Snapshot nama pelaku, tetap terbaca bila akunnya kelak dihapus.
            $table->string('actor_name')->nullable();
            $table->string('action', 60);
            $table->string('subject_type', 40)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            // Snapshot judul/nama subjek, tetap terbaca setelah subjek dihapus.
            $table->string('subject_label')->nullable();
            $table->json('changes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['subject_type', 'subject_id']);
        });
    }
};
