<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sia_dosen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique();
            $table->foreignId('prodi_id')->nullable()->constrained('sia_prodi')->nullOnDelete();
            $table->string('nidn', 20)->nullable()->unique();
            $table->string('nidk', 20)->nullable()->unique();
            $table->string('nuptk', 20)->nullable()->unique();
            $table->string('nip', 30)->nullable()->unique();
            $table->string('nama', 150);
            $table->string('gelar_depan', 30)->nullable();
            $table->string('gelar_belakang', 50)->nullable();
            $table->char('jenis_kelamin', 1)->nullable();
            $table->string('jabatan_fungsional', 30)->nullable();
            $table->string('status', 20)->default('aktif');
            $table->string('email')->nullable();
            $table->string('telepon', 30)->nullable();
            $table->string('feeder_id', 40)->nullable();
            $table->timestamps();
        });

        Schema::create('sia_mahasiswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique();
            $table->string('nim', 30)->unique();
            $table->string('nama', 150);
            $table->foreignId('prodi_id')->constrained('sia_prodi')->restrictOnDelete();
            $table->foreignId('kurikulum_id')->nullable()->constrained('sia_kurikulum')->nullOnDelete();
            $table->unsignedSmallInteger('angkatan');
            $table->foreignId('semester_masuk_id')->nullable()->constrained('sia_semester')->nullOnDelete();
            $table->string('kelas_program', 30)->default('reguler');
            $table->string('jalur_masuk', 50)->nullable();
            $table->string('status_masuk', 20)->default('baru');
            $table->foreignId('dosen_wali_id')->nullable()->constrained('sia_dosen')->nullOnDelete();
            $table->string('status', 30)->default('aktif')->index();
            $table->date('tanggal_lulus')->nullable();
            // Biodata (Feeder)
            $table->string('nik', 16)->nullable();
            $table->string('nisn', 10)->nullable();
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->char('jenis_kelamin', 1)->nullable();
            $table->string('agama', 20)->nullable();
            $table->string('kewarganegaraan', 2)->default('ID');
            $table->text('alamat')->nullable();
            $table->string('telepon', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('nama_ibu', 150)->nullable();
            $table->string('nik_ibu', 16)->nullable();
            $table->string('nama_ayah', 150)->nullable();
            $table->string('nama_wali', 150)->nullable();
            $table->string('feeder_id', 40)->nullable();
            $table->timestamps();
            $table->index(['prodi_id', 'angkatan']);
        });

        Schema::create('sia_mahasiswa_status', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('sia_mahasiswa')->cascadeOnDelete();
            $table->string('dari', 30)->nullable();
            $table->string('ke', 30);
            $table->foreignId('semester_id')->nullable()->constrained('sia_semester')->nullOnDelete();
            $table->date('tanggal');
            $table->string('keterangan', 255)->nullable();
            $table->foreignId('user_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sia_mahasiswa_status');
        Schema::dropIfExists('sia_mahasiswa');
        Schema::dropIfExists('sia_dosen');
    }
};
