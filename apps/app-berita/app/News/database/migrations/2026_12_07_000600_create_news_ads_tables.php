<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ads in fixed theme slots (spec 40 §8): image banner or raw code (super-admin only).
        Schema::create('news_ads', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('slot', 30)->index();
            $table->string('tipe', 10)->default('gambar');
            $table->string('gambar')->nullable();
            $table->string('gambar_mobile')->nullable();
            $table->string('tautan', 500)->nullable();
            $table->boolean('tab_baru')->default(true);
            $table->text('kode')->nullable();
            $table->dateTime('mulai_at')->nullable();
            $table->dateTime('selesai_at')->nullable();
            $table->unsignedTinyInteger('prioritas')->default(5);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        // Daily impressions and clicks per ad.
        Schema::create('news_ad_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ad_id')->constrained('news_ads')->cascadeOnDelete();
            $table->date('tanggal');
            $table->unsignedInteger('tayang')->default(0);
            $table->unsignedInteger('klik')->default(0);
            $table->unique(['ad_id', 'tanggal']);
            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_ad_stats');
        Schema::dropIfExists('news_ads');
    }
};
