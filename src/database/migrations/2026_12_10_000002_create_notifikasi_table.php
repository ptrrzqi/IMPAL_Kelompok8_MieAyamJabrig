<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Entity layer FR-02 (Notifikasi) & Log Pengiriman Admin (N005).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('matakuliah_id')->nullable()->constrained('mata_kuliah')->nullOnDelete();
            $table->foreignId('tugas_id')->nullable()->constrained('tugas')->nullOnDelete();
            $table->string('kategori', 30);
            $table->string('judul', 255);
            $table->text('isi_pesan');
            $table->string('tautan', 255)->nullable();
            $table->boolean('sudah_dibaca')->default(false);
            $table->string('status_kirim', 20)->default('berhasil');
            $table->text('keterangan_log')->nullable();
            $table->string('unique_key', 120)->nullable()->unique();
            $table->timestamp('waktu_dikirim')->useCurrent();
            $table->timestamps();

            $table->index(['user_id', 'status_kirim', 'sudah_dibaca'], 'notifikasi_user_status_baca_idx');
            $table->index(['status_kirim', 'waktu_dikirim'], 'notifikasi_status_waktu_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
    }
};
