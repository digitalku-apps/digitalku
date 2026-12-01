<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Laravel's standard table for in-app notifications (apps may already have it).
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        Schema::create('dk_mail_log', function (Blueprint $table) {
            $table->id();
            $table->string('to', 500);
            $table->string('subject', 500)->nullable();
            $table->string('status', 10); // sent | failed
            $table->text('error')->nullable();
            $table->string('notification', 191)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dk_mail_log');
    }
};
