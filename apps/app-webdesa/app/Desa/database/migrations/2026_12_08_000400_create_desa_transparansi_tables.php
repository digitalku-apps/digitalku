<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Village budget (APBDes) per fiscal year and public documents (spec 50 §8). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('desa_apbdes', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->unique();
            $table->string('status', 20)->default('rancangan');
            $table->string('nomor_perdes', 100)->nullable();
            $table->date('tanggal_penetapan')->nullable();
            $table->text('keterangan')->nullable();
            $table->boolean('terbit')->default(true);
            $table->timestamps();
        });

        Schema::create('desa_apbdes_baris', function (Blueprint $table) {
            $table->id();
            $table->foreignId('apbdes_id')->constrained('desa_apbdes')->cascadeOnDelete();
            $table->string('jenis', 30);
            $table->string('kode', 30)->nullable();
            $table->string('kelompok', 150);
            $table->string('uraian', 255);
            $table->decimal('anggaran', 18, 2)->default(0);
            $table->decimal('realisasi', 18, 2)->default(0);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
            $table->index(['apbdes_id', 'jenis']);
        });

        Schema::create('desa_dokumen', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 200);
            $table->string('slug', 220)->unique();
            $table->string('kategori', 20);
            $table->unsignedSmallInteger('tahun')->nullable();
            $table->string('nomor', 100)->nullable();
            $table->date('tanggal_terbit')->nullable();
            $table->text('deskripsi')->nullable();
            $table->string('berkas');
            $table->unsignedBigInteger('ukuran')->nullable();
            $table->unsignedInteger('unduhan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->index(['kategori', 'tahun']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('desa_dokumen');
        Schema::dropIfExists('desa_apbdes_baris');
        Schema::dropIfExists('desa_apbdes');
    }
};
