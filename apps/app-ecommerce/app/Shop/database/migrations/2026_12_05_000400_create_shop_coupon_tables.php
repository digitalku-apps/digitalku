<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Coupons (spec 30 §10) and the tax snapshot on orders (one global rate, §1). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_coupons', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 40)->unique();
            $table->string('deskripsi', 255)->nullable();
            $table->string('jenis', 20); // persen | nominal | ongkir
            $table->unsignedBigInteger('nilai')->default(0);
            $table->unsignedBigInteger('maks_potongan')->nullable();
            $table->unsignedBigInteger('min_belanja')->default(0);
            $table->json('produk')->nullable();
            $table->json('kategori')->nullable();
            $table->json('kecuali_produk')->nullable();
            $table->json('kecuali_kategori')->nullable();
            $table->unsignedInteger('batas_total')->nullable();
            $table->unsignedInteger('batas_per_pelanggan')->nullable();
            $table->timestamp('mulai_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('shop_coupon_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained('shop_coupons')->restrictOnDelete();
            $table->foreignId('order_id')->unique()->constrained('shop_orders')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('shop_customers')->nullOnDelete();
            $table->string('email')->nullable()->index();
            $table->unsignedBigInteger('potongan');
            $table->timestamp('created_at')->nullable();
        });

        Schema::table('shop_orders', function (Blueprint $table) {
            $table->decimal('pajak_tarif', 5, 2)->nullable()->after('pajak');
            $table->boolean('pajak_termasuk')->default(false)->after('pajak_tarif');
        });
    }

    public function down(): void
    {
        Schema::table('shop_orders', fn (Blueprint $table) => $table->dropColumn(['pajak_tarif', 'pajak_termasuk']));
        Schema::dropIfExists('shop_coupon_usages');
        Schema::dropIfExists('shop_coupons');
    }
};
