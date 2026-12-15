<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Entity layer FR-06 (Integrasi Eksternal - Zoom Meeting).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integrasi_eksternal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matakuliah_id')->constrained('mata_kuliah')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('kalender_id')->nullable()->constrained('kalender')->nullOnDelete();
            $table->unsignedTinyInteger('minggu_ke')->nullable();
            $table->string('judul_meeting', 200);
            $table->text('deskripsi')->nullable();
            $table->dateTime('waktu_mulai');
            $table->unsignedSmallInteger('durasi')->default(60)->comment('Durasi dalam menit');
            $table->string('provider', 30)->default('zoom');
            $table->string('zoom_meeting_id', 64)->nullable()->index();
            $table->string('tautan_zoom', 500);
            $table->text('start_url')->nullable();
            $table->string('passcode', 32)->nullable();
            $table->string('status', 20)->default('terjadwal');
            $table->timestamps();

            $table->index(['matakuliah_id', 'waktu_mulai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integrasi_eksternal');
    }
};
