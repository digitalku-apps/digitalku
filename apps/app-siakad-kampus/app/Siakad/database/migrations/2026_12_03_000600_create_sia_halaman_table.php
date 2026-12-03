<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Static pages of the public website (profile, vision & mission, history, …).
        Schema::create('sia_halaman', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->json('judul');
            $table->json('isi')->nullable(); // sanitized rich text per language
            $table->string('gambar')->nullable(); // public disk path or media library URL
            $table->boolean('tampil_di_menu')->default(true);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('terbit')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sia_halaman');
    }
};
