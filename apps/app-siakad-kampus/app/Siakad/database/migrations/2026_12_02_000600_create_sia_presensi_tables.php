<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Meetings of a class with their minutes (berita acara) — spec 20 §8.
        Schema::create('sia_pertemuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('sia_kelas')->cascadeOnDelete();
            $table->unsignedTinyInteger('ke');
            $table->string('jenis', 10)->default('kuliah')->comment('kuliah | uts | uas');
            $table->date('tanggal');
            $table->string('topik', 255);
            $table->text('catatan')->nullable();
            $table->foreignId('dosen_id')->nullable()->constrained('sia_dosen')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->comment('Yang membuka pertemuan');
            $table->timestamps();
            $table->unique(['kelas_id', 'ke']);
        });

        Schema::create('sia_presensi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pertemuan_id')->constrained('sia_pertemuan')->cascadeOnDelete();
            $table->foreignId('mahasiswa_id')->constrained('sia_mahasiswa')->cascadeOnDelete();
            $table->string('status', 10)->default('hadir')->comment('hadir | izin | sakit | alpa');
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();
            $table->unique(['pertemuan_id', 'mahasiswa_id']);
            $table->index('mahasiswa_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sia_presensi');
        Schema::dropIfExists('sia_pertemuan');
    }
};
