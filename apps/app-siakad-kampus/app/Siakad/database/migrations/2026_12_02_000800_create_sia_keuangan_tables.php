<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kelompok UKT dan potongan/beasiswa per mahasiswa (spec 20 §10).
        Schema::table('sia_mahasiswa', function (Blueprint $table) {
            $table->string('kelompok_ukt', 10)->nullable()->comment('Mis. I–VIII; kosong = tarif umum');
            $table->string('potongan_jenis', 10)->nullable()->comment('nominal | persen');
            $table->decimal('potongan_nilai', 14, 2)->nullable();
            $table->string('potongan_keterangan')->nullable()->comment('Mis. nama beasiswa');
        });

        // Tarif per prodi + angkatan (+ kelompok UKT); angkatan/kelompok kosong = berlaku umum.
        Schema::create('sia_tarif', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prodi_id')->constrained('sia_prodi')->cascadeOnDelete();
            $table->unsignedSmallInteger('angkatan')->nullable();
            $table->string('kelompok_ukt', 10)->nullable();
            $table->string('jenis', 20)->comment('ukt | daftar_ulang | praktikum | lain');
            $table->string('nama');
            $table->decimal('nominal', 14, 2);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->index(['prodi_id', 'jenis']);
        });

        Schema::create('sia_tagihan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 30)->nullable()->unique();
            $table->foreignId('mahasiswa_id')->constrained('sia_mahasiswa')->cascadeOnDelete();
            $table->foreignId('prodi_id')->comment('Salinan prodi mahasiswa, untuk scope')->constrained('sia_prodi')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->comment('Akun mahasiswa, untuk scope self');
            $table->foreignId('semester_id')->nullable()->constrained('sia_semester')->restrictOnDelete();
            $table->string('jenis', 20)->index();
            $table->string('keterangan')->nullable();
            $table->decimal('subtotal', 14, 2);
            $table->decimal('potongan', 14, 2)->default(0);
            $table->decimal('total', 14, 2);
            $table->decimal('dibayar', 14, 2)->default(0)->comment('Jumlah pembayaran yang diterima');
            $table->date('jatuh_tempo')->nullable();
            $table->string('status', 20)->default('belum')->index()->comment('belum | sebagian | lunas | batal');
            $table->string('alasan_batal')->nullable();
            $table->foreignId('dibuat_oleh')->nullable();
            $table->timestamps();
            $table->index(['mahasiswa_id', 'semester_id', 'jenis']);
        });

        Schema::create('sia_tagihan_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tagihan_id')->constrained('sia_tagihan')->cascadeOnDelete();
            $table->string('nama');
            $table->decimal('nominal', 14, 2);
        });

        Schema::create('sia_pembayaran', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 30)->nullable()->unique()->comment('Nomor kuitansi, diisi saat diterima');
            $table->foreignId('tagihan_id')->constrained('sia_tagihan')->cascadeOnDelete();
            $table->foreignId('prodi_id')->constrained('sia_prodi')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->comment('Akun mahasiswa, untuk scope self');
            $table->decimal('jumlah', 14, 2);
            $table->string('metode', 20)->comment('transfer | tunai');
            $table->date('tanggal');
            $table->string('bukti_path')->nullable()->comment('Bukti transfer (disk lokal privat)');
            $table->string('catatan')->nullable();
            $table->string('status', 20)->default('menunggu')->index()->comment('menunggu | diterima | ditolak');
            $table->string('alasan_tolak')->nullable();
            $table->foreignId('dicatat_oleh')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable();
            $table->timestamp('diverifikasi_at')->nullable();
            $table->timestamps();
        });

        // Izin KRS walau belum lunas, per mahasiswa per semester.
        Schema::create('sia_dispensasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('sia_mahasiswa')->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained('sia_semester')->cascadeOnDelete();
            $table->foreignId('prodi_id')->constrained('sia_prodi')->restrictOnDelete();
            $table->foreignId('user_id')->nullable();
            $table->text('alasan');
            $table->date('berlaku_sampai');
            $table->foreignId('dibuat_oleh')->nullable();
            $table->timestamps();
            $table->unique(['mahasiswa_id', 'semester_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sia_dispensasi');
        Schema::dropIfExists('sia_pembayaran');
        Schema::dropIfExists('sia_tagihan_item');
        Schema::dropIfExists('sia_tagihan');
        Schema::dropIfExists('sia_tarif');
        Schema::table('sia_mahasiswa', fn (Blueprint $table) => $table->dropColumn(['kelompok_ukt', 'potongan_jenis', 'potongan_nilai', 'potongan_keterangan']));
    }
};
