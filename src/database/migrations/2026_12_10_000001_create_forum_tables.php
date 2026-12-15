<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Entity layer FR-07 (Forum Diskusi di dalam Mata Kuliah).
 * Tabel: forum_diskusi, forum_post.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forum_diskusi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matakuliah_id')->constrained('mata_kuliah')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('minggu_ke')->nullable();
            $table->string('topik');
            $table->text('deskripsi');
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_locked')->default(false);
            $table->timestamps();

            $table->index(['matakuliah_id', 'is_pinned', 'created_at']);
            $table->index(['matakuliah_id', 'minggu_ke']);
        });

        Schema::create('forum_post', function (Blueprint $table) {
            $table->id();
            $table->foreignId('forum_id')->constrained('forum_diskusi')->cascadeOnDelete();
            $table->foreignId('pengirim_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('forum_post')->nullOnDelete();
            $table->text('isi_pesan');
            $table->dateTime('waktu_post');
            $table->timestamps();

            $table->index(['forum_id', 'waktu_post']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forum_post');
        Schema::dropIfExists('forum_diskusi');
    }
};
