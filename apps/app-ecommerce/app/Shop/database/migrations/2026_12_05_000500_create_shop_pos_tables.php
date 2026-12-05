<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Cashier (spec 30 §11): shifts, cash movements, payments, returns; POS sales are orders on channel "kasir". */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_pos_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('kas_awal');
            $table->unsignedBigInteger('kas_seharusnya')->nullable();
            $table->unsignedBigInteger('kas_dihitung')->nullable();
            $table->bigInteger('selisih')->nullable();
            $table->string('catatan', 500)->nullable();
            $table->timestamp('dibuka_at');
            $table->timestamp('ditutup_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'ditutup_at']);
        });

        Schema::create('shop_pos_cash_moves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shift_id')->constrained('shop_pos_shifts')->cascadeOnDelete();
            $table->string('jenis', 20); // masuk | keluar | setor | retur
            $table->unsignedBigInteger('jumlah');
            $table->string('catatan', 255)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });

        Schema::table('shop_orders', function (Blueprint $table) {
            $table->foreignId('shift_id')->nullable()->after('customer_id')->constrained('shop_pos_shifts')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->after('shift_id')->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('kembalian')->default(0)->after('dibayar');
        });

        Schema::table('shop_order_items', function (Blueprint $table) {
            $table->unsignedBigInteger('diskon')->default(0)->after('qty');
            $table->unsignedInteger('qty_retur')->default(0)->after('diskon');
        });

        Schema::create('shop_pos_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('shop_orders')->cascadeOnDelete();
            $table->string('metode', 20); // tunai | qris | transfer | kartu
            $table->unsignedBigInteger('jumlah');
            $table->string('referensi', 100)->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('shop_order_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('shop_orders')->cascadeOnDelete();
            $table->foreignId('shift_id')->nullable()->constrained('shop_pos_shifts')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nomor', 40)->unique();
            $table->unsignedBigInteger('total');
            $table->string('metode', 20);
            $table->string('alasan', 500);
            $table->json('items'); // [{order_item_id, nama, qty, jumlah}]
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_order_returns');
        Schema::dropIfExists('shop_pos_payments');
        Schema::table('shop_order_items', fn (Blueprint $table) => $table->dropColumn(['diskon', 'qty_retur']));
        Schema::table('shop_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shift_id');
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('kembalian');
        });
        Schema::dropIfExists('shop_pos_cash_moves');
        Schema::dropIfExists('shop_pos_shifts');
    }
};
