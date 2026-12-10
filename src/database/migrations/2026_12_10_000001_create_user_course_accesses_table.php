<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_course_accesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('matakuliah_id')->constrained('mata_kuliah')->cascadeOnDelete();
            $table->timestamp('last_accessed_at')->useCurrent()->index();
            $table->timestamps();

            $table->unique(['user_id', 'matakuliah_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_course_accesses');
    }
};
