<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kelas kuliah = mata kuliah × semester × nama kelas (spec 20 §6).
        Schema::create('sia_kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained('sia_semester')->restrictOnDelete();
            $table->foreignId('mata_kuliah_id')->constrained('sia_mata_kuliah')->restrictOnDelete();
            $table->foreignId('prodi_id')->constrained('sia_prodi')->restrictOnDelete();
            $table->string('nama', 10);
            $table->unsignedSmallInteger('kuota')->nullable();
            $table->string('bahasa', 5)->default('id');
            $table->string('feeder_id', 40)->nullable();
            $table->timestamps();
            $table->unique(['semester_id', 'mata_kuliah_id', 'nama']);
        });

        Schema::create('sia_kelas_dosen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('sia_kelas')->cascadeOnDelete();
            $table->foreignId('dosen_id')->constrained('sia_dosen')->restrictOnDelete();
            $table->unsignedTinyInteger('rencana_pertemuan')->default(16);
            $table->timestamps();
            $table->unique(['kelas_id', 'dosen_id']);
        });

        Schema::create('sia_jadwal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('sia_kelas')->cascadeOnDelete();
            $table->unsignedTinyInteger('hari')->comment('1 Senin … 7 Minggu');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->foreignId('ruang_id')->nullable()->constrained('sia_ruang')->restrictOnDelete();
            $table->timestamps();
            $table->index(['hari', 'jam_mulai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sia_jadwal');
        Schema::dropIfExists('sia_kelas_dosen');
        Schema::dropIfExists('sia_kelas');
    }
};
