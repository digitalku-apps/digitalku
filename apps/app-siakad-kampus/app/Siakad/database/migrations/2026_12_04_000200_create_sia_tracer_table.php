<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tracer study: one answer sheet per graduate (updatable), core questions of the national tracer study.
        Schema::create('sia_tracer', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->unique()->constrained('sia_mahasiswa')->cascadeOnDelete();
            $table->foreignId('prodi_id')->nullable()->constrained('sia_prodi')->nullOnDelete(); // data scope
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // self scope
            $table->string('status', 20); // bekerja | wiraswasta | studi_lanjut | mencari_kerja | belum_bekerja
            $table->unsignedSmallInteger('waktu_tunggu')->nullable(); // months from graduation to first job / business
            $table->string('instansi', 150)->nullable(); // employer, business or university
            $table->string('jenis_instansi', 20)->nullable(); // pemerintah | bumn | swasta | nirlaba | sendiri | lainnya
            $table->string('tingkat', 20)->nullable(); // lokal | nasional | multinasional
            $table->string('jabatan', 100)->nullable();
            $table->string('kota', 100)->nullable();
            $table->unsignedTinyInteger('kesesuaian')->nullable(); // 1 (none) … 5 (very close) field relevance
            $table->string('pendapatan', 20)->nullable(); // income range key
            $table->string('email', 255)->nullable();
            $table->string('telepon', 30)->nullable();
            $table->text('saran')->nullable();
            $table->timestamps();
            $table->index(['prodi_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sia_tracer');
    }
};
