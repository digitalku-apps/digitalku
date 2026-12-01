<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dk_translations', function (Blueprint $table) {
            $table->id();
            $table->string('locale', 10);
            $table->string('namespace', 50)->default('*');
            $table->string('group', 100);
            $table->string('key', 191);
            $table->text('value');
            $table->timestamps();
            $table->unique(['locale', 'namespace', 'group', 'key'], 'dk_translations_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dk_translations');
    }
};
