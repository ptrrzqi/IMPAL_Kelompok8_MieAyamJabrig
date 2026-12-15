<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Entity layer FR-08: OpenCourseWare (OCW) + multi-chapter materials (P003 - P005).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('open_course_ware', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('judul_materi');
            $table->string('banner_img')->nullable();
            $table->text('pengantar');
            $table->timestamps();
        });

        Schema::create('ocw_bab', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ocw_id')->constrained('open_course_ware')->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->string('judul_bab');
            $table->text('deskripsi_bab')->nullable();
            $table->string('file_path')->nullable();
            $table->string('nama_file')->nullable();
            $table->timestamps();

            $table->index(['ocw_id', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ocw_bab');
        Schema::dropIfExists('open_course_ware');
    }
};
