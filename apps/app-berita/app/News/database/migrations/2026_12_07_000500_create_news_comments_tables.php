<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Reader comments (spec 40 §7): plain text, one reply level, moderated.
        Schema::create('news_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('news_articles')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('news_comments')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama', 100);
            $table->string('email', 150);
            $table->text('isi');
            $table->string('status', 20)->default('menunggu');
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();
            $table->index(['article_id', 'status']);
            $table->index(['status', 'created_at']);
        });

        // Blocked commenters by email or IP.
        Schema::create('news_comment_blocks', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 10);
            $table->string('nilai', 150);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['jenis', 'nilai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_comment_blocks');
        Schema::dropIfExists('news_comments');
    }
};
