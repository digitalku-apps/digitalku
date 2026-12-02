<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sia_mata_kuliah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prodi_id')->constrained('sia_prodi')->restrictOnDelete();
            $table->string('kode', 20);
            $table->json('nama');
            $table->unsignedTinyInteger('sks_tatap_muka')->default(0);
            $table->unsignedTinyInteger('sks_praktikum')->default(0);
            $table->unsignedTinyInteger('sks_lapangan')->default(0);
            $table->unsignedTinyInteger('sks_simulasi')->default(0);
            $table->unsignedTinyInteger('sks')->default(0);
            $table->string('jenis', 20)->default('wajib');
            $table->text('deskripsi')->nullable();
            $table->boolean('aktif')->default(true);
            $table->string('feeder_id', 40)->nullable();
            $table->timestamps();
            $table->unique(['prodi_id', 'kode']);
        });

        Schema::create('sia_prasyarat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mata_kuliah_id')->constrained('sia_mata_kuliah')->cascadeOnDelete();
            $table->foreignId('prasyarat_id')->constrained('sia_mata_kuliah')->cascadeOnDelete();
            $table->string('nilai_minimal', 3)->default('C');
            $table->unique(['mata_kuliah_id', 'prasyarat_id']);
        });

        Schema::create('sia_kurikulum', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prodi_id')->constrained('sia_prodi')->restrictOnDelete();
            $table->string('nama', 100);
            $table->unsignedSmallInteger('tahun_mulai');
            $table->boolean('aktif')->default(true);
            $table->string('feeder_id', 40)->nullable();
            $table->timestamps();
        });

        Schema::create('sia_kurikulum_mk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kurikulum_id')->constrained('sia_kurikulum')->cascadeOnDelete();
            $table->foreignId('mata_kuliah_id')->constrained('sia_mata_kuliah')->restrictOnDelete();
            $table->unsignedTinyInteger('semester');
            $table->boolean('wajib')->default(true);
            $table->unique(['kurikulum_id', 'mata_kuliah_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sia_kurikulum_mk');
        Schema::dropIfExists('sia_kurikulum');
        Schema::dropIfExists('sia_prasyarat');
        Schema::dropIfExists('sia_mata_kuliah');
    }
};
