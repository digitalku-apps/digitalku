<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Village profile, administrative areas, officials and village institutions (spec 50 §4). */
return new class extends Migration
{
    public function up(): void
    {
        // One row: the profile texts and geography (identity fields live in settings).
        Schema::create('desa_profil', function (Blueprint $table) {
            $table->id();
            $table->longText('sejarah')->nullable();
            $table->longText('visi')->nullable();
            $table->longText('misi')->nullable();
            $table->longText('sambutan')->nullable();
            $table->decimal('luas_wilayah', 12, 2)->nullable();
            $table->string('batas_utara', 150)->nullable();
            $table->string('batas_selatan', 150)->nullable();
            $table->string('batas_timur', 150)->nullable();
            $table->string('batas_barat', 150)->nullable();
            $table->string('peta_url', 2048)->nullable();
            $table->string('foto_kantor')->nullable();
            $table->timestamps();
        });

        // Dusun → RW → RT in one tree.
        Schema::create('desa_wilayah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('desa_wilayah')->restrictOnDelete();
            $table->string('tingkat', 10);
            $table->string('nama', 100);
            $table->string('ketua', 100)->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
            $table->index(['tingkat', 'parent_id']);
        });

        Schema::create('desa_perangkat', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('jabatan', 100);
            $table->string('foto')->nullable();
            $table->string('nip', 30)->nullable();
            $table->string('pendidikan', 50)->nullable();
            $table->date('mulai_jabatan')->nullable();
            $table->date('selesai_jabatan')->nullable();
            $table->boolean('kepala_desa')->default(false);
            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('desa_lembaga', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('singkatan', 30)->nullable();
            $table->string('slug', 160)->unique();
            $table->longText('deskripsi')->nullable();
            $table->string('logo')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('desa_lembaga_pengurus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lembaga_id')->constrained('desa_lembaga')->cascadeOnDelete();
            $table->string('nama', 150);
            $table->string('jabatan', 100);
            $table->string('foto')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('desa_lembaga_pengurus');
        Schema::dropIfExists('desa_lembaga');
        Schema::dropIfExists('desa_perangkat');
        Schema::dropIfExists('desa_wilayah');
        Schema::dropIfExists('desa_profil');
    }
};
