<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cart of a signed-in customer (guests keep theirs in the session).
        Schema::create('shop_cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('shop_customers')->cascadeOnDelete();
            $table->foreignId('variant_id')->constrained('shop_variants')->cascadeOnDelete();
            $table->unsignedInteger('qty');
            $table->timestamps();
            $table->unique(['customer_id', 'variant_id']);
        });

        Schema::create('shop_orders', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 40)->unique();
            $table->string('token', 64)->unique(); // secret link for the buyer (guest or customer)
            $table->foreignId('customer_id')->nullable()->constrained('shop_customers')->nullOnDelete();
            $table->string('kanal', 20)->default('online'); // online | kasir
            $table->string('status', 20)->index();
            $table->string('nama', 150);
            $table->string('email')->nullable()->index();
            $table->string('telepon', 30)->nullable();
            $table->json('alamat')->nullable(); // shipping address snapshot
            $table->string('pengiriman_kode', 50)->nullable();
            $table->string('pengiriman_label', 150)->nullable();
            $table->string('kurir', 50)->nullable();
            $table->string('layanan', 100)->nullable();
            $table->string('resi', 100)->nullable();
            $table->unsignedInteger('berat')->default(0); // grams
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('ongkir')->default(0);
            $table->unsignedBigInteger('diskon')->default(0);
            $table->unsignedBigInteger('pajak')->default(0);
            $table->unsignedBigInteger('total')->default(0);
            $table->unsignedBigInteger('dibayar')->default(0);
            $table->string('metode_bayar', 30);
            $table->string('kupon_kode', 50)->nullable();
            $table->text('catatan')->nullable();
            $table->text('catatan_admin')->nullable();
            $table->timestamp('batas_bayar_at')->nullable()->index();
            $table->timestamp('dibayar_at')->nullable();
            $table->timestamp('dikirim_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamp('dibatalkan_at')->nullable();
            $table->timestamps();
            $table->index(['customer_id', 'created_at']);
        });

        // Copies of the product data at order time (editing a product never changes old orders).
        Schema::create('shop_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('shop_orders')->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('shop_variants')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('shop_products')->nullOnDelete();
            $table->string('nama');
            $table->string('varian')->nullable();
            $table->string('sku', 100);
            $table->unsignedBigInteger('harga');
            $table->unsignedInteger('qty');
            $table->unsignedBigInteger('subtotal');
            $table->unsignedInteger('berat')->default(0);
            $table->boolean('digital')->default(false);
        });

        Schema::create('shop_order_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('shop_orders')->cascadeOnDelete();
            $table->string('dari', 20)->nullable();
            $table->string('ke', 20);
            $table->string('catatan', 500)->nullable();
            $table->string('oleh', 20); // pelanggan | admin | sistem
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('shop_payment_proofs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('shop_orders')->cascadeOnDelete();
            $table->string('path');
            $table->string('bank_tujuan', 150)->nullable();
            $table->string('nama_pengirim', 150);
            $table->unsignedBigInteger('jumlah');
            $table->date('tanggal');
            $table->string('status', 20)->default('menunggu'); // menunggu | diterima | ditolak
            $table->string('catatan', 500)->nullable();
            $table->foreignId('diperiksa_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diperiksa_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_payment_proofs');
        Schema::dropIfExists('shop_order_histories');
        Schema::dropIfExists('shop_order_items');
        Schema::dropIfExists('shop_orders');
        Schema::dropIfExists('shop_cart_items');
    }
};
