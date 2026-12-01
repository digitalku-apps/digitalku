<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dk_audit_log', function (Blueprint $table) {
            $table->id();
            $table->string('log_name', 50)->nullable()->index();
            $table->text('description');
            $table->nullableMorphs('subject', 'dk_audit_log_subject');
            $table->string('event', 100)->nullable()->index();
            $table->nullableMorphs('causer', 'dk_audit_log_causer');
            $table->unsignedBigInteger('impersonator_id')->nullable();
            $table->json('attribute_changes')->nullable();
            $table->json('properties')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dk_audit_log');
    }
};
