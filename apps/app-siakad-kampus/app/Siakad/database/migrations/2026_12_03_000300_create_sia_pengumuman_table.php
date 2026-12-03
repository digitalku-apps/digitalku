<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Announcements (spec 20 §11): audience = every filter that is set (program, intake year, role).
        Schema::create('sia_pengumuman', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 200);
            $table->text('isi');
            $table->foreignId('prodi_id')->nullable()->constrained('sia_prodi')->cascadeOnDelete();
            $table->unsignedSmallInteger('angkatan')->nullable();
            $table->string('peran', 20)->nullable();
            $table->boolean('publik')->default(false);
            $table->dateTime('terbit_at');
            $table->date('berakhir')->nullable();
            $table->dateTime('dikirim_at')->nullable();
            $table->foreignId('user_id')->nullable()->comment('Penulis');
            $table->timestamps();
            $table->index(['terbit_at', 'berakhir']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sia_pengumuman');
    }
};
