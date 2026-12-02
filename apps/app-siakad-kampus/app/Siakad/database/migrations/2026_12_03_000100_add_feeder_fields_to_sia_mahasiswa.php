<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sia_mahasiswa', function (Blueprint $table) {
            // Address as Feeder wants it: kelurahan text + kecamatan-level id_wilayah (reference "wilayah").
            $table->string('kelurahan', 60)->nullable()->after('alamat');
            $table->string('id_wilayah', 10)->nullable()->after('kelurahan');
            // Graduation (InsertMahasiswaLulusDO).
            $table->string('nomor_sk_yudisium', 80)->nullable()->after('tanggal_lulus');
            $table->date('tanggal_sk_yudisium')->nullable()->after('nomor_sk_yudisium');
            $table->string('nomor_ijazah', 80)->nullable()->after('tanggal_sk_yudisium');
        });
    }

    public function down(): void
    {
        Schema::table('sia_mahasiswa', function (Blueprint $table) {
            $table->dropColumn(['kelurahan', 'id_wilayah', 'nomor_sk_yudisium', 'tanggal_sk_yudisium', 'nomor_ijazah']);
        });
    }
};
