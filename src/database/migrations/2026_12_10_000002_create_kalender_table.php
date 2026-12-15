<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Entity layer FR-03 (Kalender).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kalender', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            // null = event global (dibuat admin, terlihat oleh semua pengguna)
            $table->foreignId('matakuliah_id')->nullable()->constrained('mata_kuliah')->cascadeOnDelete();
            $table->string('judul_event');
            $table->text('deskripsi')->nullable();
            $table->dateTime('tanggal_mulai');
            $table->dateTime('tanggal_selesai');
            $table->string('jenis_kegiatan', 30)->default('lainnya');
            $table->timestamps();

            $table->index(['tanggal_mulai', 'tanggal_selesai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kalender');
    }
};
