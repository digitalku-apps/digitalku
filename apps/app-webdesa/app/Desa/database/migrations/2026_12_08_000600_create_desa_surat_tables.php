<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** Letter service: letter types with templates, letters (online requests + counter letters), signature & stamp (spec 50 §10). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('desa_surat_jenis', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('kode', 30);
            $table->string('slug', 170)->unique();
            $table->longText('templat')->nullable();
            $table->json('isian')->nullable();
            $table->text('syarat')->nullable();
            $table->boolean('online')->default(true);
            $table->boolean('perlu_ttd')->default(false);
            $table->boolean('aktif')->default(true);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('desa_surat', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 12)->unique();
            $table->string('kode_verifikasi', 32)->unique();
            $table->foreignId('jenis_id')->constrained('desa_surat_jenis')->restrictOnDelete();
            $table->foreignId('penduduk_id')->constrained('desa_penduduk')->restrictOnDelete();
            $table->string('sumber', 10)->default('online');
            $table->string('status', 20)->default('diajukan')->index();
            $table->json('isian')->nullable();
            $table->json('lampiran')->nullable();
            $table->string('email', 150)->nullable();
            $table->string('telepon', 30)->nullable();
            $table->string('nomor', 100)->nullable()->unique();
            $table->unsignedSmallInteger('tahun')->nullable();
            $table->unsignedInteger('urut')->nullable();
            $table->date('tanggal_surat')->nullable();
            $table->json('penandatangan')->nullable();
            $table->string('berkas')->nullable();
            $table->text('alasan_tolak')->nullable();
            $table->foreignId('petugas_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamps();
            $table->index(['tahun', 'jenis_id', 'urut']);
        });

        Schema::table('desa_perangkat', fn (Blueprint $table) => $table->string('tanda_tangan')->nullable()->after('foto'));
        Schema::table('desa_profil', fn (Blueprint $table) => $table->string('stempel')->nullable()->after('foto_kantor'));

        $this->jenisBawaan();
    }

    public function down(): void
    {
        Schema::table('desa_profil', fn (Blueprint $table) => $table->dropColumn('stempel'));
        Schema::table('desa_perangkat', fn (Blueprint $table) => $table->dropColumn('tanda_tangan'));
        Schema::dropIfExists('desa_surat');
        Schema::dropIfExists('desa_surat_jenis');
    }

    /** Starting letter types (spec 50 §10); villages edit the wording, fields and requirements. */
    private function jenisBawaan(): void
    {
        $identitas = '<table><tbody>'
            .'<tr><td>Nama</td><td>: {nama}</td></tr><tr><td>NIK</td><td>: {nik}</td></tr>'
            .'<tr><td>Tempat, tanggal lahir</td><td>: {ttl}</td></tr><tr><td>Jenis kelamin</td><td>: {jenis_kelamin}</td></tr>'
            .'<tr><td>Agama</td><td>: {agama}</td></tr><tr><td>Pekerjaan</td><td>: {pekerjaan}</td></tr>'
            .'<tr><td>Status perkawinan</td><td>: {status_perkawinan}</td></tr><tr><td>Alamat</td><td>: {alamat}</td></tr>'
            .'</tbody></table>';
        $buka = '<p>Yang bertanda tangan di bawah ini, Kepala {wilayah_desa}, menerangkan bahwa:</p>'.$identitas;
        $tutup = '<p>Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p>';
        $keperluan = ['kunci' => 'keperluan', 'label' => 'Keperluan', 'tipe' => 'text', 'wajib' => true];
        $syaratUmum = "Fotokopi KTP\nFotokopi Kartu Keluarga";
        $jenis = [
            ['Surat Keterangan Domisili', 'SKD', $buka.'<p>adalah benar penduduk yang berdomisili di alamat tersebut di atas. Surat keterangan ini dibuat untuk keperluan {keperluan}.</p>'.$tutup, [$keperluan], $syaratUmum, false],
            ['Surat Keterangan Usaha', 'SKU', $buka.'<p>adalah benar memiliki usaha <strong>{nama_usaha}</strong> yang berlokasi di {lokasi_usaha} sejak {mulai_usaha}. Surat keterangan ini dibuat untuk keperluan {keperluan}.</p>'.$tutup,
                [['kunci' => 'nama_usaha', 'label' => 'Nama/jenis usaha', 'tipe' => 'text', 'wajib' => true], ['kunci' => 'lokasi_usaha', 'label' => 'Lokasi usaha', 'tipe' => 'text', 'wajib' => true],
                    ['kunci' => 'mulai_usaha', 'label' => 'Mulai usaha (tahun)', 'tipe' => 'text', 'wajib' => false], $keperluan], $syaratUmum."\nFoto tempat usaha", false],
            ['Surat Keterangan Tidak Mampu', 'SKTM', $buka.'<p>adalah benar warga kami yang tergolong keluarga tidak mampu. Surat keterangan ini dibuat untuk keperluan {keperluan}.</p>'.$tutup, [$keperluan], $syaratUmum."\nSurat pengantar RT/RW", true],
            ['Surat Pengantar SKCK', 'SKCK', $buka.'<p>adalah benar warga kami yang berkelakuan baik dan tidak sedang tersangkut perkara pidana. Surat pengantar ini diberikan untuk mengurus Surat Keterangan Catatan Kepolisian (SKCK) guna {keperluan}.</p>'.$tutup, [$keperluan], $syaratUmum."\nPas foto 4x6", false],
            ['Surat Keterangan Kelahiran', 'SKL', '<p>Yang bertanda tangan di bawah ini, Kepala {desa}, menerangkan bahwa telah lahir seorang anak:</p><table><tbody><tr><td>Nama</td><td>: {nama_anak}</td></tr><tr><td>Jenis kelamin</td><td>: {jk_anak}</td></tr><tr><td>Tempat, tanggal lahir</td><td>: {tempat_lahir_anak}, {tanggal_lahir_anak}</td></tr></tbody></table><p>dari seorang ibu/ayah:</p>'.$identitas.$tutup,
                [['kunci' => 'nama_anak', 'label' => 'Nama anak', 'tipe' => 'text', 'wajib' => true], ['kunci' => 'jk_anak', 'label' => 'Jenis kelamin anak', 'tipe' => 'text', 'wajib' => true],
                    ['kunci' => 'tempat_lahir_anak', 'label' => 'Tempat lahir anak', 'tipe' => 'text', 'wajib' => true], ['kunci' => 'tanggal_lahir_anak', 'label' => 'Tanggal lahir anak', 'tipe' => 'date', 'wajib' => true]],
                $syaratUmum."\nSurat keterangan lahir dari bidan/rumah sakit", false],
            ['Surat Keterangan Kematian', 'SKM', '<p>Yang bertanda tangan di bawah ini, Kepala {desa}, menerangkan atas laporan:</p>'.$identitas.'<p>bahwa <strong>{nama_almarhum}</strong> telah meninggal dunia pada tanggal {tanggal_meninggal} di {tempat_meninggal} karena {sebab}.</p>'.$tutup,
                [['kunci' => 'nama_almarhum', 'label' => 'Nama almarhum/almarhumah', 'tipe' => 'text', 'wajib' => true], ['kunci' => 'tanggal_meninggal', 'label' => 'Tanggal meninggal', 'tipe' => 'date', 'wajib' => true],
                    ['kunci' => 'tempat_meninggal', 'label' => 'Tempat meninggal', 'tipe' => 'text', 'wajib' => true], ['kunci' => 'sebab', 'label' => 'Sebab meninggal', 'tipe' => 'text', 'wajib' => false]],
                $syaratUmum."\nKTP almarhum/almarhumah", false],
            ['Surat Pengantar Nikah (N1)', 'N1', $buka.'<p>adalah benar warga kami yang akan melangsungkan pernikahan dengan <strong>{nama_pasangan}</strong> ({alamat_pasangan}). Surat pengantar ini diberikan untuk keperluan pengurusan pernikahan di KUA/Kantor Catatan Sipil.</p>'.$tutup,
                [['kunci' => 'nama_pasangan', 'label' => 'Nama calon pasangan', 'tipe' => 'text', 'wajib' => true], ['kunci' => 'alamat_pasangan', 'label' => 'Alamat calon pasangan', 'tipe' => 'textarea', 'wajib' => true]],
                $syaratUmum."\nFotokopi akta kelahiran\nPas foto 3x4", true],
            ['Surat Keterangan Umum', 'SKET', $buka.'<p>{keterangan}</p>'.$tutup, [['kunci' => 'keterangan', 'label' => 'Isi keterangan', 'tipe' => 'textarea', 'wajib' => true]], $syaratUmum, true],
        ];
        $now = now();
        foreach ($jenis as $i => [$nama, $kode, $templat, $isian, $syarat, $perluTtd]) {
            DB::table('desa_surat_jenis')->insert([
                'nama' => $nama, 'kode' => $kode, 'slug' => Str::slug($nama), 'templat' => $templat, 'isian' => json_encode($isian),
                'syarat' => $syarat, 'online' => true, 'perlu_ttd' => $perluTtd, 'aktif' => true, 'urutan' => $i, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }
};
