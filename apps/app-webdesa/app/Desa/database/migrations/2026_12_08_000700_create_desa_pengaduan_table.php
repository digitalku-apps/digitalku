<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Public complaints with a ticket code, staff response and optional public listing (spec 50 §11). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('desa_pengaduan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 12)->unique();
            $table->string('nama', 100);
            $table->string('telepon', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('kategori', 20)->index();
            $table->string('judul', 150);
            $table->text('isi');
            $table->json('foto')->nullable();
            $table->boolean('publik')->default(false);
            $table->string('status', 20)->default('baru')->index();
            $table->text('tanggapan')->nullable();
            $table->timestamp('ditanggapi_at')->nullable();
            $table->foreignId('petugas_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('desa_pengaduan');
    }
};
