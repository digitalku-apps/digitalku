<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sections (rubrik), tags, topics and author profiles (spec 40 §6). Content is single-language. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('news_categories')->nullOnDelete();
            $table->string('nama', 100);
            $table->string('slug', 120)->unique();
            $table->text('deskripsi')->nullable();
            $table->string('warna', 7)->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('tampil_menu')->default(true);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('news_tags', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 80);
            $table->string('slug', 100)->unique();
            $table->timestamps();
        });

        Schema::create('news_topics', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 150);
            $table->string('slug', 160)->unique();
            $table->text('deskripsi')->nullable();
            $table->string('gambar')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('news_authors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('nama', 100);
            $table->string('slug', 120)->unique();
            $table->string('jabatan', 100)->nullable();
            $table->string('foto')->nullable();
            $table->text('bio')->nullable();
            $table->json('sosial')->nullable();
            $table->boolean('tampil_redaksi')->default(true);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_authors');
        Schema::dropIfExists('news_topics');
        Schema::dropIfExists('news_tags');
        Schema::dropIfExists('news_categories');
    }
};
