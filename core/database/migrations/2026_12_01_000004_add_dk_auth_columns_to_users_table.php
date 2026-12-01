<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $missing = fn (string $column) => ! Schema::hasColumn('users', $column);

        Schema::table('users', function (Blueprint $table) use ($missing) {
            if ($missing('username')) {
                $table->string('username', 50)->nullable()->unique()->after('id');
            }
            $table->string('email')->nullable()->change();
            if ($missing('email_verified_at')) {
                $table->timestamp('email_verified_at')->nullable();
            }
            if ($missing('two_factor_method')) {
                $table->string('two_factor_method', 10)->nullable();
                $table->text('two_factor_secret')->nullable();
                $table->text('two_factor_recovery_codes')->nullable();
                $table->timestamp('two_factor_confirmed_at')->nullable();
            }
            if ($missing('is_active')) {
                $table->boolean('is_active')->default(true);
            }
            if ($missing('locale')) {
                $table->string('locale', 10)->nullable();
            }
            if ($missing('last_login_at')) {
                $table->timestamp('last_login_at')->nullable();
                $table->string('last_login_ip', 45)->nullable();
            }
        });

        Schema::create('dk_user_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->index();
            $table->string('fingerprint', 64);
            $table->text('user_agent')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('first_seen_at');
            $table->timestamp('last_seen_at');
            $table->unique(['user_id', 'fingerprint']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dk_user_devices');

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn([
                'username', 'two_factor_method', 'two_factor_secret', 'two_factor_recovery_codes',
                'two_factor_confirmed_at', 'is_active', 'locale', 'last_login_at', 'last_login_ip',
            ]);
        });
    }
};
