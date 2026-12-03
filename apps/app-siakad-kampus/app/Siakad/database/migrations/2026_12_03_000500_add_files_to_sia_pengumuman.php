<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sia_pengumuman', function (Blueprint $table) {
            $table->string('gambar')->nullable()->after('isi'); // path on the public disk, or a media library URL
            $table->string('lampiran')->nullable()->after('gambar'); // path on the private (local) disk
            $table->string('lampiran_nama')->nullable()->after('lampiran'); // original file name for the download
        });
    }

    public function down(): void
    {
        Schema::table('sia_pengumuman', function (Blueprint $table) {
            $table->dropColumn(['gambar', 'lampiran', 'lampiran_nama']);
        });
    }
};
