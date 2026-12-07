<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Village news, announcements and events (spec 50 §5). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('desa_kabar_kategori', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('slug', 120)->unique();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('desa_kabar', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 200);
            $table->string('slug', 220)->unique();
            $table->text('ringkasan')->nullable();
            $table->longText('isi')->nullable();
            $table->string('gambar')->nullable();
            $table->string('gambar_keterangan', 255)->nullable();
            $table->foreignId('kategori_id')->nullable()->constrained('desa_kabar_kategori')->nullOnDelete();
            $table->foreignId('penulis_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 10)->default('draf');
            $table->timestamp('diterbitkan_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'diterbitkan_at']);
        });

        // Old slugs keep working (301 to the current address).
        Schema::create('desa_kabar_slug_lama', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kabar_id')->constrained('desa_kabar')->cascadeOnDelete();
            $table->string('slug', 220)->unique();
            $table->timestamps();
        });

        Schema::create('desa_pengumuman', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 200);
            $table->longText('isi')->nullable();
            $table->date('mulai');
            $table->date('selesai')->nullable();
            $table->boolean('disematkan')->default(false);
            $table->string('lampiran')->nullable();
            $table->timestamps();
            $table->index(['mulai', 'selesai']);
        });

        Schema::create('desa_agenda', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 200);
            $table->text('deskripsi')->nullable();
            $table->dateTime('mulai');
            $table->dateTime('selesai')->nullable();
            $table->string('lokasi', 200)->nullable();
            $table->string('penyelenggara', 150)->nullable();
            $table->timestamps();
            $table->index('mulai');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('desa_agenda');
        Schema::dropIfExists('desa_pengumuman');
        Schema::dropIfExists('desa_kabar_slug_lama');
        Schema::dropIfExists('desa_kabar');
        Schema::dropIfExists('desa_kabar_kategori');
    }
};
