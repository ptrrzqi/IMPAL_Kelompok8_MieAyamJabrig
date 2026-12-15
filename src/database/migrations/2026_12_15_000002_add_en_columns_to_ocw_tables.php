<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bilingual content support (ID & EN) for FR-08 OpenCourseWare materials and chapters.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('open_course_ware', function (Blueprint $table) {
            $table->string('judul_materi_en')->nullable()->after('judul_materi');
            $table->text('pengantar_en')->nullable()->after('pengantar');
        });

        Schema::table('ocw_bab', function (Blueprint $table) {
            $table->string('judul_bab_en')->nullable()->after('judul_bab');
            $table->text('deskripsi_bab_en')->nullable()->after('deskripsi_bab');
        });
    }

    public function down(): void
    {
        Schema::table('ocw_bab', function (Blueprint $table) {
            $table->dropColumn(['judul_bab_en', 'deskripsi_bab_en']);
        });

        Schema::table('open_course_ware', function (Blueprint $table) {
            $table->dropColumn(['judul_materi_en', 'pengantar_en']);
        });
    }
};
