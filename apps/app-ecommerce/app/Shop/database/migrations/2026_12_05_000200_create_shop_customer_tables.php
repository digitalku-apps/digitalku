<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Store customers: their own table and guard, never admin users (spec 30 §6).
        Schema::create('shop_customers', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('email')->unique();
            $table->string('telepon', 30)->nullable();
            $table->string('password');
            $table->timestamp('email_verified_at')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamp('login_terakhir_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('shop_customer_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('shop_customers')->cascadeOnDelete();
            $table->string('label', 50)->nullable();
            $table->string('penerima', 150);
            $table->string('telepon', 30);
            $table->text('alamat');
            $table->string('provinsi', 100);
            $table->string('kota', 100);
            $table->string('kecamatan', 100)->nullable();
            $table->string('kode_pos', 10)->nullable();
            $table->string('kode_wilayah', 20)->nullable(); // filled by module-shipping (region lookup)
            $table->boolean('utama')->default(false);
            $table->timestamps();
        });

        Schema::create('shop_customer_password_resets', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_customer_password_resets');
        Schema::dropIfExists('shop_customer_addresses');
        Schema::dropIfExists('shop_customers');
    }
};
