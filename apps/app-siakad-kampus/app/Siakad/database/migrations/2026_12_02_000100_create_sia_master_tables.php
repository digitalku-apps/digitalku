<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sia_fakultas', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->json('nama');
            $table->string('singkatan', 20)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('sia_prodi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fakultas_id')->constrained('sia_fakultas')->restrictOnDelete();
            $table->string('kode', 20)->unique()->comment('Kode prodi PDDikti');
            $table->json('nama');
            $table->string('jenjang', 10);
            $table->string('akreditasi', 30)->nullable();
            $table->date('akreditasi_berlaku')->nullable();
            $table->string('gelar', 30)->nullable();
            $table->unsignedSmallInteger('sks_lulus')->default(144);
            $table->string('nilai_lulus', 3)->default('C');
            $table->boolean('aktif')->default(true);
            $table->string('feeder_id', 40)->nullable();
            $table->timestamps();
        });

        Schema::create('sia_semester', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 5)->unique()->comment('Format PDDikti: 20251 = 2025/2026 Ganjil');
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('jenis')->comment('1 ganjil, 2 genap, 3 pendek');
            $table->date('mulai')->nullable();
            $table->date('selesai')->nullable();
            $table->date('krs_mulai')->nullable();
            $table->date('krs_selesai')->nullable();
            $table->date('revisi_mulai')->nullable();
            $table->date('revisi_selesai')->nullable();
            $table->date('uts_mulai')->nullable();
            $table->date('uas_mulai')->nullable();
            $table->date('nilai_batas')->nullable();
            $table->boolean('aktif')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('sia_ruang', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 100);
            $table->string('gedung', 100)->nullable();
            $table->unsignedSmallInteger('kapasitas')->default(40);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sia_ruang');
        Schema::dropIfExists('sia_semester');
        Schema::dropIfExists('sia_prodi');
        Schema::dropIfExists('sia_fakultas');
    }
};
