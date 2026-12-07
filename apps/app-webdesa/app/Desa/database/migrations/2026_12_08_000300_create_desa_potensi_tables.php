<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Village potential, local businesses (UMKM) and the photo/video gallery (spec 50 §6–7). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('desa_potensi_kategori', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('slug', 120)->unique();
            $table->string('ikon', 40)->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        // Starting categories (spec 50 §6); they can be renamed, removed or extended.
        $now = now();
        DB::table('desa_potensi_kategori')->insert(collect([
            ['Wisata', 'wisata', 'mountain'], ['Pertanian', 'pertanian', 'wheat'], ['Peternakan', 'peternakan', 'beef'],
            ['Perikanan', 'perikanan', 'fish'], ['Kerajinan', 'kerajinan', 'scissors'], ['Lainnya', 'lainnya', 'sparkles'],
        ])->map(fn ($k, $i) => ['nama' => $k[0], 'slug' => $k[1], 'ikon' => $k[2], 'urutan' => $i, 'created_at' => $now, 'updated_at' => $now])->all());

        Schema::create('desa_potensi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kategori_id')->nullable()->constrained('desa_potensi_kategori')->nullOnDelete();
            $table->string('judul', 200);
            $table->string('slug', 220)->unique();
            $table->text('ringkasan')->nullable();
            $table->longText('isi')->nullable();
            $table->string('gambar')->nullable();
            $table->json('galeri')->nullable();
            $table->string('lokasi', 255)->nullable();
            $table->string('peta_url', 2048)->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('desa_umkm', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('slug', 170)->unique();
            $table->string('pemilik', 150)->nullable();
            $table->string('kategori', 30);
            $table->text('deskripsi')->nullable();
            $table->string('foto')->nullable();
            $table->string('whatsapp', 20)->nullable();
            $table->string('alamat', 255)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('desa_umkm_produk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('umkm_id')->constrained('desa_umkm')->cascadeOnDelete();
            $table->string('nama', 150);
            $table->decimal('harga', 14, 2)->nullable();
            $table->string('satuan', 30)->nullable();
            $table->text('deskripsi')->nullable();
            $table->string('foto')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('desa_album', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 200);
            $table->string('slug', 220)->unique();
            $table->text('deskripsi')->nullable();
            $table->date('tanggal')->nullable();
            $table->json('foto')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('desa_video', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 200);
            $table->string('url', 500);
            $table->date('tanggal')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('desa_video');
        Schema::dropIfExists('desa_album');
        Schema::dropIfExists('desa_umkm_produk');
        Schema::dropIfExists('desa_umkm');
        Schema::dropIfExists('desa_potensi');
        Schema::dropIfExists('desa_potensi_kategori');
    }
};
