<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Minimal resident data for letters and statistics (spec 50 §9). NIK and KK number are stored encrypted;
 * the HMAC hashes allow exact lookups and uniqueness without decrypting.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('desa_penduduk', function (Blueprint $table) {
            $table->id();
            $table->text('nik');
            $table->char('nik_hash', 64)->unique();
            $table->text('no_kk')->nullable();
            $table->char('kk_hash', 64)->nullable()->index();
            $table->string('nama', 150);
            $table->char('jenis_kelamin', 1);
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir');
            $table->foreignId('wilayah_id')->nullable()->constrained('desa_wilayah')->restrictOnDelete();
            $table->string('alamat', 255)->nullable();
            $table->string('agama', 20)->nullable();
            $table->string('pendidikan', 30)->nullable();
            $table->string('pekerjaan', 40)->nullable();
            $table->string('status_perkawinan', 20)->nullable();
            $table->string('status', 20)->default('hidup')->index();
            $table->timestamps();
            $table->index('nama');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('desa_penduduk');
    }
};
