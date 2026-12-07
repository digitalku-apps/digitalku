<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Articles, their sections/tags/topics, revisions, old slugs and newsroom notes (spec 40 §4–5). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_articles', function (Blueprint $table) {
            $table->id();
            $table->string('tipe', 10)->default('standar');
            $table->string('judul', 200);
            $table->string('slug', 220)->unique();
            $table->string('judul_seo', 200)->nullable();
            $table->text('ringkasan')->nullable();
            $table->longText('isi')->nullable();
            $table->string('gambar')->nullable();
            $table->string('gambar_keterangan', 300)->nullable();
            $table->string('gambar_kredit', 150)->nullable();
            $table->json('galeri')->nullable();
            $table->string('video_url', 500)->nullable();
            $table->string('dateline', 100)->nullable();
            $table->string('sumber', 150)->nullable();
            $table->string('sumber_url', 500)->nullable();
            $table->foreignId('category_id')->nullable()->constrained('news_categories')->nullOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('byline_tamu', 100)->nullable();
            $table->foreignId('editor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 10)->default('draf');
            $table->timestamp('diterbitkan_at')->nullable();
            $table->boolean('headline')->default(false);
            $table->boolean('breaking')->default(false);
            $table->boolean('pilihan')->default(false);
            $table->boolean('disematkan')->default(false);
            $table->boolean('komentar')->default(true);
            $table->boolean('noindex')->default(false);
            $table->unsignedBigInteger('jumlah_baca')->default(0);
            $table->foreignId('dikunci_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dikunci_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'diterbitkan_at']);
        });

        Schema::create('news_article_category', function (Blueprint $table) {
            $table->foreignId('article_id')->constrained('news_articles')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('news_categories')->cascadeOnDelete();
            $table->primary(['article_id', 'category_id']);
        });

        Schema::create('news_article_tag', function (Blueprint $table) {
            $table->foreignId('article_id')->constrained('news_articles')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('news_tags')->cascadeOnDelete();
            $table->primary(['article_id', 'tag_id']);
        });

        Schema::create('news_article_topic', function (Blueprint $table) {
            $table->foreignId('article_id')->constrained('news_articles')->cascadeOnDelete();
            $table->foreignId('topic_id')->constrained('news_topics')->cascadeOnDelete();
            $table->primary(['article_id', 'topic_id']);
        });

        Schema::create('news_article_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('news_articles')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('judul', 200);
            $table->longText('isi')->nullable();
            $table->json('data');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('news_article_slugs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('news_articles')->cascadeOnDelete();
            $table->string('slug', 220)->unique();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('news_article_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('news_articles')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('jenis', 12)->default('catatan');
            $table->text('isi');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['news_article_notes', 'news_article_slugs', 'news_article_revisions', 'news_article_topic', 'news_article_tag', 'news_article_category', 'news_articles'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
