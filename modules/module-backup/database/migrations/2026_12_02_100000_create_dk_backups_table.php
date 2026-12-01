<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dk_backups', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);                 // database | files | full
            $table->json('disks');
            $table->string('path')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->string('checksum', 64)->nullable(); // sha256 of the zip
            $table->string('status', 20)->index();      // running | success | failed
            $table->string('trigger', 20);              // manual | scheduled | pre-update | pre-restore | upload
            $table->string('method', 20)->nullable();   // database dump method: native | php
            $table->boolean('encrypted')->default(false);
            $table->json('manifest')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->text('error')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dk_backups');
    }
};
