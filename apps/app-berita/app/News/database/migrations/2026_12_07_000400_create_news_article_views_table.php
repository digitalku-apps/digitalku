<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Daily read counts per article (unique visitor per day); the running total lives in news_articles.jumlah_baca.
        Schema::create('news_article_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('news_articles')->cascadeOnDelete();
            $table->date('tanggal');
            $table->unsignedInteger('jumlah')->default(0);
            $table->unique(['article_id', 'tanggal']);
            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_article_views');
    }
};
