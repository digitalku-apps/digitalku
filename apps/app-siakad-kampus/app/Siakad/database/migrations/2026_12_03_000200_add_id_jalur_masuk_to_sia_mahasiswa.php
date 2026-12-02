<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sia_mahasiswa', function (Blueprint $table) {
            // Feeder id_jalur_daftar (reference "jalur_masuk"); jalur_masuk stays the free-text label.
            $table->string('id_jalur_masuk', 10)->nullable()->after('jalur_masuk');
        });
    }

    public function down(): void
    {
        Schema::table('sia_mahasiswa', function (Blueprint $table) {
            $table->dropColumn('id_jalur_masuk');
        });
    }
};
