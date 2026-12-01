<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dk_custom_code_versions', function (Blueprint $table) {
            $table->id();
            $table->longText('css')->nullable();
            $table->longText('js_head')->nullable();
            $table->longText('js_body')->nullable();
            $table->foreignId('user_id')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dk_custom_code_versions');
    }
};
