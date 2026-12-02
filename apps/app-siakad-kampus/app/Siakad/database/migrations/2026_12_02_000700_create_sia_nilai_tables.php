<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sia_prodi', function (Blueprint $table) {
            $table->text('skala_nilai')->nullable()->comment('Skala nilai prodi (kosong = Settings)');
        });

        // Lock & publish (spec 20 §9): students only see grades of locked classes.
        Schema::table('sia_kelas', function (Blueprint $table) {
            $table->timestamp('nilai_dikunci_at')->nullable();
            $table->foreignId('nilai_dikunci_oleh')->nullable();
        });

        Schema::create('sia_kelas_komponen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('sia_kelas')->cascadeOnDelete();
            $table->string('nama', 50);
            $table->decimal('bobot', 5, 2);
            $table->string('sumber', 20)->nullable()->comment('presensi = diisi otomatis dari persentase kehadiran');
            $table->unsignedTinyInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('sia_nilai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('krs_detail_id')->constrained('sia_krs_detail')->cascadeOnDelete();
            $table->foreignId('komponen_id')->constrained('sia_kelas_komponen')->cascadeOnDelete();
            $table->decimal('nilai', 5, 2);
            $table->timestamps();
            $table->unique(['krs_detail_id', 'komponen_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sia_nilai');
        Schema::dropIfExists('sia_kelas_komponen');
        Schema::table('sia_kelas', fn (Blueprint $table) => $table->dropColumn(['nilai_dikunci_at', 'nilai_dikunci_oleh']));
        Schema::table('sia_prodi', fn (Blueprint $table) => $table->dropColumn('skala_nilai'));
    }
};
