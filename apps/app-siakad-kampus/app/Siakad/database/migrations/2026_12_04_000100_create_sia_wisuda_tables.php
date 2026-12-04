<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Graduation: ceremony periods and participants; yudisium makes approved participants graduates.
        Schema::create('sia_wisuda_periode', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->date('tanggal')->nullable(); // ceremony day
            $table->string('tempat', 150)->nullable();
            $table->date('daftar_mulai');
            $table->date('daftar_selesai');
            $table->text('keterangan')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('sia_wisuda_peserta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('sia_wisuda_periode')->restrictOnDelete();
            $table->foreignId('mahasiswa_id')->constrained('sia_mahasiswa')->cascadeOnDelete();
            $table->foreignId('prodi_id')->nullable()->constrained('sia_prodi')->nullOnDelete(); // data scope
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // self scope
            $table->string('status', 20)->default('diajukan'); // diajukan | disetujui | ditolak
            $table->string('judul_ta', 500);
            $table->decimal('ipk', 3, 2)->nullable(); // snapshot at registration, refreshed at yudisium
            $table->unsignedSmallInteger('sks')->default(0);
            $table->string('predikat', 30)->nullable();
            $table->text('catatan')->nullable();
            $table->string('nomor_sk', 80)->nullable();
            $table->date('tanggal_yudisium')->nullable();
            $table->timestamps();
            $table->unique(['periode_id', 'mahasiswa_id']);
            $table->index(['status', 'tanggal_yudisium']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sia_wisuda_peserta');
        Schema::dropIfExists('sia_wisuda_periode');
    }
};
