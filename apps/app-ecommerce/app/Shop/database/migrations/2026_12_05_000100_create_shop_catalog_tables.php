<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Catalog and stock (spec 30 §4–5). Money in whole rupiah, weight in grams. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('shop_categories')->nullOnDelete();
            $table->json('nama');
            $table->string('slug', 120)->unique();
            $table->json('deskripsi')->nullable();
            $table->string('gambar')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('shop_brands', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('slug', 120)->unique();
            $table->string('logo')->nullable();
            $table->timestamps();
        });

        Schema::create('shop_attributes', function (Blueprint $table) {
            $table->id();
            $table->json('nama');
            $table->string('kode', 60)->unique();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('shop_attribute_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attribute_id')->constrained('shop_attributes')->cascadeOnDelete();
            $table->string('nilai', 80);
            $table->unsignedInteger('urutan')->default(0);
            $table->unique(['attribute_id', 'nilai']);
        });

        Schema::create('shop_products', function (Blueprint $table) {
            $table->id();
            $table->string('tipe', 20);
            $table->json('nama');
            $table->string('slug', 160)->unique();
            $table->json('ringkasan')->nullable();
            $table->json('deskripsi')->nullable();
            $table->foreignId('brand_id')->nullable()->constrained('shop_brands')->nullOnDelete();
            $table->string('status', 10)->default('draf')->index();
            $table->boolean('unggulan')->default(false);
            $table->string('gambar')->nullable();
            $table->json('galeri')->nullable();
            $table->string('file_digital')->nullable();
            $table->string('url_digital', 2000)->nullable();
            $table->unsignedInteger('batas_unduh')->nullable();
            $table->unsignedInteger('masa_unduh_hari')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('shop_category_product', function (Blueprint $table) {
            $table->foreignId('category_id')->constrained('shop_categories')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();
            $table->primary(['category_id', 'product_id']);
        });

        Schema::create('shop_product_attributes', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();
            $table->foreignId('attribute_id')->constrained('shop_attributes')->cascadeOnDelete();
            $table->unsignedInteger('urutan')->default(0);
            $table->primary(['product_id', 'attribute_id']);
        });

        Schema::create('shop_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();
            $table->string('sku', 64)->unique();
            $table->string('barcode', 64)->nullable()->unique();
            $table->unsignedBigInteger('harga')->default(0);
            $table->unsignedBigInteger('harga_coret')->nullable();
            $table->unsignedBigInteger('harga_modal')->nullable();
            $table->unsignedInteger('berat')->default(0);
            $table->unsignedInteger('panjang')->nullable();
            $table->unsignedInteger('lebar')->nullable();
            $table->unsignedInteger('tinggi')->nullable();
            $table->integer('stok')->default(0);
            $table->boolean('kelola_stok')->default(true);
            $table->boolean('izinkan_habis')->default(false);
            $table->boolean('aktif')->default(true);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('shop_variant_values', function (Blueprint $table) {
            $table->foreignId('variant_id')->constrained('shop_variants')->cascadeOnDelete();
            $table->foreignId('attribute_value_id')->constrained('shop_attribute_values')->cascadeOnDelete();
            $table->primary(['variant_id', 'attribute_value_id']);
        });

        Schema::create('shop_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('shop_variants')->cascadeOnDelete();
            $table->integer('jumlah');
            $table->integer('stok_setelah');
            $table->string('jenis', 20)->index();
            $table->string('referensi_type', 60)->nullable();
            $table->unsignedBigInteger('referensi_id')->nullable();
            $table->string('catatan', 255)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable()->index();
            $table->index(['referensi_type', 'referensi_id']);
        });
    }

    public function down(): void
    {
        foreach (['shop_stock_movements', 'shop_variant_values', 'shop_variants', 'shop_product_attributes', 'shop_category_product',
            'shop_products', 'shop_attribute_values', 'shop_attributes', 'shop_brands', 'shop_categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
