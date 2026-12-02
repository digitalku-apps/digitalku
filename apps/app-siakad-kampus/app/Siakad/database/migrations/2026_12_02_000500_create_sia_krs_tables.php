<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // KRS per mahasiswa per semester (spec 20 §7).
        Schema::create('sia_krs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('sia_mahasiswa')->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained('sia_semester')->restrictOnDelete();
            $table->foreignId('prodi_id')->comment('Salinan prodi mahasiswa, untuk scope')->constrained('sia_prodi')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->comment('Akun mahasiswa, untuk scope self');
            $table->string('status', 20)->default('draf')->index()->comment('draf | diajukan | disetujui | dikembalikan');
            $table->unsignedTinyInteger('batas_sks');
            $table->decimal('ips_lalu', 3, 2)->nullable();
            $table->foreignId('dosen_wali_id')->nullable()->constrained('sia_dosen')->nullOnDelete();
            $table->text('catatan')->nullable()->comment('Catatan dosen wali saat mengembalikan / menyetujui');
            $table->timestamp('diajukan_at')->nullable();
            $table->timestamp('disetujui_at')->nullable();
            $table->foreignId('disetujui_oleh')->nullable();
            $table->timestamps();
            $table->unique(['mahasiswa_id', 'semester_id']);
        });

        Schema::create('sia_krs_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('krs_id')->constrained('sia_krs')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('sia_kelas')->restrictOnDelete();
            $table->foreignId('mata_kuliah_id')->constrained('sia_mata_kuliah')->restrictOnDelete();
            $table->unsignedTinyInteger('sks');
            // Filled by the grades feature (spec 20 §9).
            $table->decimal('nilai_angka', 5, 2)->nullable();
            $table->string('nilai_huruf', 3)->nullable();
            $table->decimal('bobot', 3, 2)->nullable();
            $table->timestamps();
            $table->unique(['krs_id', 'mata_kuliah_id']);
            $table->index('kelas_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sia_krs_detail');
        Schema::dropIfExists('sia_krs');
    }
};
