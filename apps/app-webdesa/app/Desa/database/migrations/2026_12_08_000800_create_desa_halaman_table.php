<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Static pages at /halaman/{slug} (spec 50 §12). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('desa_halaman', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 150);
            $table->string('slug', 160)->unique();
            $table->longText('isi')->nullable();
            $table->string('layout', 40)->nullable();
            $table->boolean('tampil_menu')->default(true);
            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('terbit')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('desa_halaman');
    }
};
