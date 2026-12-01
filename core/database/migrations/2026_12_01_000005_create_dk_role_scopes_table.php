<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dk_role_scopes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->unsignedBigInteger('role_id')->index();
            $table->string('scope_type', 50);
            $table->json('scope_ids')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'role_id', 'scope_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dk_role_scopes');
    }
};
