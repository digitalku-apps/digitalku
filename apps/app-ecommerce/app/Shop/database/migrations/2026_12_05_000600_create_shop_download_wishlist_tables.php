<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Download right per digital order item (spec 30 §4): secret link, counter, limit, expiry.
        Schema::create('shop_downloads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->unique()->constrained('shop_order_items')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('shop_orders')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('shop_customers')->nullOnDelete();
            $table->string('token', 64)->unique();
            $table->unsignedInteger('jumlah')->default(0);
            $table->unsignedInteger('batas')->nullable();
            $table->timestamp('kedaluwarsa_at')->nullable();
            $table->timestamp('terakhir_at')->nullable();
            $table->timestamps();
        });

        Schema::create('shop_wishlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('shop_customers')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->unique(['customer_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_wishlists');
        Schema::dropIfExists('shop_downloads');
    }
};
