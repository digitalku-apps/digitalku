<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // New student admission (PMB): registration waves and online applicants.
        Schema::create('sia_pmb_gelombang', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->unsignedSmallInteger('angkatan'); // intake year of accepted applicants
            $table->date('mulai');
            $table->date('selesai');
            $table->decimal('biaya', 14, 2)->nullable(); // registration fee, information only
            $table->text('keterangan')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('sia_pmb_pendaftar', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 30)->unique();
            $table->foreignId('gelombang_id')->constrained('sia_pmb_gelombang')->restrictOnDelete();
            $table->string('nama', 150);
            $table->string('email')->nullable();
            $table->string('telepon', 30);
            $table->string('nik', 16)->nullable();
            $table->char('jenis_kelamin', 1)->nullable();
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir');
            $table->text('alamat')->nullable();
            $table->string('nama_ibu', 150)->nullable();
            $table->string('asal_sekolah', 150)->nullable();
            $table->unsignedSmallInteger('tahun_lulus')->nullable();
            $table->foreignId('prodi1_id')->constrained('sia_prodi')->restrictOnDelete();
            $table->foreignId('prodi2_id')->nullable()->constrained('sia_prodi')->nullOnDelete();
            $table->string('kelas_program', 30)->default('reguler');
            $table->string('berkas_foto')->nullable(); // private disk
            $table->string('berkas_ijazah')->nullable(); // private disk
            $table->string('status', 20)->default('baru')->index(); // baru | diverifikasi | diterima | ditolak
            $table->foreignId('prodi_diterima_id')->nullable()->constrained('sia_prodi')->nullOnDelete();
            $table->text('catatan')->nullable(); // shown to the applicant with the decision
            $table->timestamp('keputusan_at')->nullable();
            $table->foreignId('mahasiswa_id')->nullable()->constrained('sia_mahasiswa')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sia_pmb_pendaftar');
        Schema::dropIfExists('sia_pmb_gelombang');
    }
};
