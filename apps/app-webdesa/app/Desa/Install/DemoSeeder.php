<?php

declare(strict_types=1);

namespace App\Desa\Install;

use App\Desa\Galeri\Models\Album;
use App\Desa\Galeri\Models\Video;
use App\Desa\Halaman\Models\Halaman;
use App\Desa\Kabar\Models\Agenda;
use App\Desa\Kabar\Models\Kabar;
use App\Desa\Kabar\Models\Kategori;
use App\Desa\Kabar\Models\Pengumuman;
use App\Desa\Pemerintahan\Models\Lembaga;
use App\Desa\Pemerintahan\Models\Perangkat;
use App\Desa\Penduduk\Models\Penduduk;
use App\Desa\Pengaduan\Models\Pengaduan;
use App\Desa\Potensi\Models\KategoriPotensi;
use App\Desa\Potensi\Models\Potensi;
use App\Desa\Potensi\Models\Umkm;
use App\Desa\Profil\Models\Profil;
use App\Desa\Profil\Models\Wilayah;
use App\Desa\Surat\Alur;
use App\Desa\Surat\Models\JenisSurat;
use App\Desa\Surat\Models\Surat;
use App\Desa\Transparansi\Models\Apbdes;
use App\Desa\Transparansi\Models\Dokumen;
use App\Models\User;
use Dompdf\Dompdf;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Demo village (spec 50 §15): 3 hamlets (RW/RT), village officials, 4 institutions, 15 news items, announcements,
 * events, potential, UMKM with products, 2 photo albums and videos, APBDes for two years, public documents,
 * ±200 fictitious residents (fictitious NIK with region code 3201 99), a few letters and complaints, static pages.
 * Deterministic (fixed random seed) and silent (no notifications). Rows are created through Eloquent in dependency
 * order, so "remove demo data" (newest first) deletes exactly these rows. The village profile texts are only filled
 * when empty and stay after the demo is removed. Existing categories with the same slug are reused, not touched.
 */
class DemoSeeder extends Seeder
{
    private const HIJAU = [21, 128, 61];

    private const KATEGORI_KABAR = ['Pemerintahan', 'Pembangunan', 'Kesehatan', 'Pendidikan', 'Kegiatan Warga'];

    /** [title, summary, category index, days ago] */
    private const KABAR = [
        ['Musyawarah Desa Sepakati Prioritas Pembangunan Tahun Depan', 'Warga dan BPD menyepakati perbaikan jalan dusun, sumur bor, dan pelatihan UMKM sebagai prioritas.', 0, 1],
        ['Pengaspalan Jalan Dusun Krajan Rampung Lebih Cepat', 'Jalan sepanjang 1,2 kilometer kini mulus dan memperlancar angkutan hasil panen.', 1, 3],
        ['Posyandu Balita Catat Kenaikan Kunjungan', 'Kader posyandu mencatat 92 persen balita ditimbang bulan ini, naik dari bulan sebelumnya.', 2, 5],
        ['Karang Taruna Gelar Turnamen Voli Antar-RW', 'Sebanyak delapan tim ikut meramaikan turnamen yang digelar di lapangan desa selama sepekan.', 4, 7],
        ['Penyaluran BLT Dana Desa Tahap Ketiga Berjalan Tertib', 'Bantuan diterima 64 keluarga penerima manfaat di balai desa dengan pengawasan pendamping.', 0, 9],
        ['Pelatihan Pengolahan Kopi untuk Kelompok Tani', 'Petani belajar teknik pascapanen agar kopi desa bernilai jual lebih tinggi.', 4, 12],
        ['Sumur Bor Baru Atasi Kekeringan di Dusun Sukamulya', 'Dua sumur bor kini mengalirkan air bersih ke lebih dari 120 rumah.', 1, 15],
        ['Desa Raih Penghargaan Kampung Iklim Tingkat Kabupaten', 'Bank sampah dan penghijauan sempadan sungai menjadi nilai lebih desa.', 0, 18],
        ['Vaksinasi Ternak Gratis untuk Cegah Penyakit Mulut dan Kuku', 'Petugas kesehatan hewan memvaksin 340 ekor sapi dan kambing milik warga.', 2, 21],
        ['PAUD Desa Terima Bantuan Alat Permainan Edukatif', 'Bantuan dari dana desa melengkapi ruang bermain anak usia dini.', 3, 24],
        ['Kerja Bakti Bersihkan Saluran Irigasi Menjelang Musim Tanam', 'Ratusan warga turun membersihkan saluran agar air sampai ke sawah di hilir.', 4, 27],
        ['Pemutakhiran Data Penduduk Dibuka di Kantor Desa', 'Warga dapat memperbarui data kependudukan setiap hari kerja di loket pelayanan.', 0, 31],
        ['Festival Panen Raya Meriahkan Akhir Musim', 'Pawai hasil bumi dan lomba masak hidangan tradisional menarik ribuan pengunjung.', 4, 36],
        ['Kelas Literasi Digital untuk Pelaku UMKM', 'Pelaku usaha belajar memotret produk dan berjualan lewat pesan singkat.', 3, 42],
        ['Pembangunan Talud Penahan Longsor di RW 03 Dimulai', 'Talud sepanjang 80 meter dibangun untuk melindungi permukiman di lereng bukit.', 1, 48],
    ];

    private const PARAGRAF = [
        'Kepala desa menyampaikan terima kasih atas partisipasi warga dan berharap kegiatan serupa terus berlanjut.',
        'Kegiatan ini dibiayai dari Dana Desa dan swadaya masyarakat sesuai hasil musyawarah desa.',
        'Pemerintah desa akan melakukan evaluasi berkala agar manfaatnya dirasakan seluruh warga.',
        'Warga yang ingin menyampaikan masukan dapat datang ke kantor desa atau memakai layanan pengaduan di situs ini.',
        'Informasi lebih lanjut dapat ditanyakan kepada perangkat desa pada jam layanan.',
    ];

    private const NAMA_L = ['Ahmad', 'Budi', 'Dedi', 'Eko', 'Fajar', 'Gilang', 'Hendra', 'Irfan', 'Joko', 'Kurnia', 'Lukman', 'Rahmat', 'Surya', 'Taufik', 'Wahyu', 'Yusuf', 'Asep', 'Ujang', 'Dadang', 'Agus'];

    private const NAMA_P = ['Ani', 'Dewi', 'Eka', 'Fitri', 'Indah', 'Lestari', 'Nur', 'Putri', 'Rina', 'Sari', 'Siti', 'Tuti', 'Wulan', 'Yanti', 'Euis', 'Neneng', 'Imas', 'Ratna', 'Lilis', 'Desi'];

    private const NAMA_KELUARGA = ['Santoso', 'Hidayat', 'Saputra', 'Kurniawan', 'Permana', 'Gunawan', 'Nugraha', 'Setiawan', 'Wijaya', 'Hermawan', 'Rahayu', 'Suryana', 'Firmansyah', 'Ramdani', 'Maulana'];

    private Carbon $sekarang;

    private int $nomorNik = 0;

    public function run(): void
    {
        mt_srand(5050);
        $this->sekarang = now();

        $this->profil();
        $kategori = $this->kategoriKabar();
        $this->kabar($kategori);
        $this->pengumumanAgenda();
        $this->potensi();
        $this->umkm();
        $this->galeri();
        $this->perangkat();
        $this->lembaga();
        $this->apbdes();
        $this->dokumen();
        $rt = $this->wilayah();
        $penduduk = $this->penduduk($rt);
        $this->surat($penduduk);
        $this->pengaduan();
        $this->halaman();
    }

    private function profil(): void
    {
        $p = Profil::data();
        $isi = [
            'sambutan' => '<p>Assalamu\'alaikum dan salam sejahtera. Selamat datang di situs resmi desa kami. Melalui situs ini kami menyampaikan informasi pemerintahan, pembangunan, dan layanan secara terbuka.</p><p>Warga kini dapat mengajukan surat dan menyampaikan pengaduan dari rumah. Mari bersama membangun desa yang maju, mandiri, dan sejahtera.</p>',
            'sejarah' => '<p>Desa ini berdiri sejak awal abad ke-20 dari pemukiman petani di tepi sungai. Nama desa diambil dari mata air yang tidak pernah kering dan menjadi sumber kehidupan warga.</p>',
            'visi' => '<p>Terwujudnya desa yang maju, mandiri, dan sejahtera berlandaskan gotong royong.</p>',
            'misi' => '<ol><li>Meningkatkan pelayanan publik yang cepat dan terbuka.</li><li>Membangun infrastruktur yang merata.</li><li>Mengembangkan ekonomi warga berbasis potensi lokal.</li><li>Menjaga kelestarian lingkungan.</li></ol>',
        ];
        $kosong = array_filter($isi, fn ($v, string $k) => blank($p->getAttribute($k)), ARRAY_FILTER_USE_BOTH);
        if ($p->luas_wilayah === null) {
            $kosong += ['luas_wilayah' => 812.5, 'batas_utara' => 'Desa Mekarjaya', 'batas_selatan' => 'Hutan Lindung', 'batas_timur' => 'Desa Cijambu', 'batas_barat' => 'Sungai Cikaso'];
        }
        if (blank($p->foto_kantor)) {
            $kosong['foto_kantor'] = $this->gambar('desa/profil/demo-kantor.png', self::HIJAU, 1, Profil::DISK, 1600, 700);
        }
        if ($kosong !== []) {
            // Quietly: a profile row created here belongs to the village, not to the demo, so it is not recorded.
            $p->fill($kosong)->saveQuietly();
        }
    }

    /** @return list<Kategori> */
    private function kategoriKabar(): array
    {
        return array_map(fn (string $nama, int $i) => Kategori::query()->firstOrCreate(['slug' => Str::slug($nama)], ['nama' => $nama, 'urutan' => $i * 10]),
            self::KATEGORI_KABAR, array_keys(self::KATEGORI_KABAR));
    }

    /** @param  list<Kategori>  $kategori */
    private function kabar(array $kategori): void
    {
        foreach (array_reverse(self::KABAR, true) as $i => [$judul, $ringkasan, $k, $hari]) {
            $slug = $this->slugUnik(Kabar::class, Str::slug($judul));
            $waktu = $this->sekarang->copy()->subDays($hari)->setTime(8 + $i % 6, 15);
            $isi = '<p>'.e($ringkasan).'</p>'.implode('', array_map(fn ($x) => '<p>'.e($x).'</p>', collect(self::PARAGRAF)->shuffle()->take(3)->all()));
            $kabar = Kabar::query()->create([
                'judul' => $judul, 'slug' => $slug, 'ringkasan' => $ringkasan, 'isi' => $isi, 'kategori_id' => $kategori[$k]->id,
                'gambar' => $this->gambar("desa/kabar/demo-{$slug}.png", $this->warna($i), $i, Kabar::DISK), 'gambar_keterangan' => 'Ilustrasi: '.$judul,
                'status' => Kabar::TERBIT, 'diterbitkan_at' => $waktu,
            ]);
            $kabar->forceFill(['created_at' => $waktu, 'updated_at' => $waktu])->saveQuietly();
        }
    }

    private function pengumumanAgenda(): void
    {
        $hari = $this->sekarang->copy()->startOfDay();
        foreach ([
            ['Jadwal Pelayanan Kantor Desa Selama Libur Akhir Tahun', '<p>Pelayanan administrasi tetap buka pukul 08.00–12.00 kecuali hari libur nasional.</p>', -2, 20, true],
            ['Pendaftaran Pelatihan Menjahit untuk Ibu Rumah Tangga', '<p>Kuota 30 peserta. Daftar di kantor desa dengan membawa fotokopi KTP.</p>', -1, 14, false],
            ['Pemadaman Listrik Terjadwal di Dusun Cibeureum', '<p>Pemeliharaan jaringan pukul 09.00–14.00. Mohon maaf atas ketidaknyamanannya.</p>', 0, 3, false],
        ] as [$judul, $isi, $mulai, $selesai, $sematkan]) {
            Pengumuman::query()->create(['judul' => $judul, 'isi' => $isi, 'mulai' => $hari->copy()->addDays($mulai)->toDateString(), 'selesai' => $hari->copy()->addDays($selesai)->toDateString(), 'disematkan' => $sematkan]);
        }
        foreach ([
            ['Musyawarah Desa Rencana Kerja', 'Pembahasan RKPDes bersama BPD dan tokoh masyarakat.', 3, 'Balai Desa', 'Pemerintah Desa'],
            ['Posyandu Lansia', 'Pemeriksaan tekanan darah dan gula darah gratis.', 6, 'Posyandu Melati RW 02', 'Kader Posyandu'],
            ['Kerja Bakti Bersih Sungai', 'Membersihkan sampah di sepanjang sempadan sungai.', 10, 'Jembatan Dusun Krajan', 'Karang Taruna'],
            ['Pengajian Akbar Peringatan Hari Besar', 'Terbuka untuk seluruh warga.', 17, 'Masjid Jami Desa', 'DKM'],
            ['Lomba Kebersihan Antar-RT', 'Penilaian kebersihan lingkungan tiap RT.', -12, 'Seluruh wilayah desa', 'PKK'],
        ] as [$judul, $deskripsi, $hari, $lokasi, $penyelenggara]) {
            $mulai = $this->sekarang->copy()->addDays($hari)->setTime(8, 0);
            Agenda::query()->create(['judul' => $judul, 'deskripsi' => $deskripsi, 'mulai' => $mulai, 'selesai' => $mulai->copy()->addHours(3), 'lokasi' => $lokasi, 'penyelenggara' => $penyelenggara]);
        }
    }

    private function potensi(): void
    {
        foreach ([
            ['wisata', 'Curug Cikaso', 'Air terjun bertingkat setinggi 30 meter dengan kolam alami yang jernih.', 'Dusun Cibeureum'],
            ['pertanian', 'Kopi Arabika Lereng Gunung', 'Kopi petik merah dari ketinggian 1.200 mdpl dengan cita rasa buah.', 'Dusun Sukamulya'],
            ['kerajinan', 'Anyaman Bambu', 'Keranjang, tudung saji, dan hiasan rumah dari bambu hasil kebun warga.', 'Dusun Krajan'],
            ['peternakan', 'Peternakan Domba Garut', 'Kelompok ternak dengan 400 ekor domba, menyuplai kebutuhan kurban.', 'Dusun Krajan'],
        ] as $i => [$kat, $judul, $ringkasan, $lokasi]) {
            $slug = $this->slugUnik(Potensi::class, Str::slug($judul));
            Potensi::query()->create([
                'kategori_id' => KategoriPotensi::query()->where('slug', $kat)->value('id'), 'judul' => $judul, 'slug' => $slug, 'ringkasan' => $ringkasan,
                'isi' => '<p>'.e($ringkasan).'</p><p>Pengunjung dapat menghubungi kantor desa untuk informasi dan pemandu lokal.</p>', 'lokasi' => $lokasi,
                'gambar' => $this->gambar("desa/potensi/demo-{$slug}.png", $this->warna($i + 2), $i, Potensi::DISK),
                'galeri' => [
                    ['url' => $this->gambar("desa/potensi/demo-{$slug}-1.png", $this->warna($i + 3), $i + 1, Potensi::DISK), 'keterangan' => $judul.' (1)'],
                    ['url' => $this->gambar("desa/potensi/demo-{$slug}-2.png", $this->warna($i + 4), $i + 2, Potensi::DISK), 'keterangan' => $judul.' (2)'],
                ],
                'urutan' => $i * 10, 'aktif' => true,
            ]);
        }
    }

    private function umkm(): void
    {
        foreach ([
            ['Kopi Lereng', 'Bu Euis', 'kuliner', 'Kopi bubuk dan biji sangrai dari kebun warga.', [['Kopi bubuk 250 g', 45000, 'bungkus'], ['Biji sangrai 500 g', 85000, 'bungkus']]],
            ['Anyaman Bambu Pak Dadang', 'Dadang Suryana', 'kerajinan', 'Kerajinan bambu pesanan untuk rumah dan kafe.', [['Tudung saji', 35000, 'buah'], ['Keranjang parsel', 50000, 'buah'], ['Lampu hias', 120000, 'buah']]],
            ['Keripik Singkong Teh Imas', 'Imas Rahayu', 'kuliner', 'Keripik singkong pedas manis tanpa pengawet.', [['Keripik 200 g', 15000, 'bungkus'], ['Keripik 1 kg', 65000, 'bungkus']]],
            ['Sayur Organik Tani Mukti', 'Kelompok Tani Mukti', 'pertanian', 'Sayuran organik segar dipanen setiap pagi.', [['Paket sayur mingguan', 75000, 'paket']]],
        ] as $i => [$nama, $pemilik, $kategori, $deskripsi, $produk]) {
            $slug = $this->slugUnik(Umkm::class, Str::slug($nama));
            $u = Umkm::query()->create([
                'nama' => $nama, 'slug' => $slug, 'pemilik' => $pemilik, 'kategori' => $kategori, 'deskripsi' => $deskripsi,
                'whatsapp' => '628123450'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT), 'alamat' => 'Dusun Krajan RT 0'.($i + 1),
                'foto' => $this->gambar("desa/umkm/demo-{$slug}.png", $this->warna($i + 5), $i, Umkm::DISK, 800, 800), 'aktif' => true,
            ]);
            foreach ($produk as $j => [$pNama, $harga, $satuan]) {
                $u->produk()->create(['nama' => $pNama, 'harga' => $harga, 'satuan' => $satuan, 'urutan' => $j,
                    'foto' => $this->gambar("desa/umkm/demo-{$slug}-{$j}.png", $this->warna($i + $j + 6), $j, Umkm::DISK, 600, 600)]);
            }
        }
    }

    private function galeri(): void
    {
        foreach ([['Festival Panen Raya', 36, 5], ['Kerja Bakti Irigasi', 27, 4]] as $a => [$judul, $hari, $jumlah]) {
            $slug = $this->slugUnik(Album::class, Str::slug($judul));
            $foto = [];
            for ($n = 1; $n <= $jumlah; $n++) {
                $foto[] = ['url' => $this->gambar("desa/galeri/demo-{$slug}-{$n}.png", $this->warna($a * 3 + $n), $n, Album::DISK, 1200, 900), 'keterangan' => $judul.' — foto '.$n];
            }
            Album::query()->create(['judul' => $judul, 'slug' => $slug, 'deskripsi' => 'Dokumentasi kegiatan '.Str::lower($judul).'.', 'tanggal' => $this->sekarang->copy()->subDays($hari)->toDateString(), 'foto' => $foto, 'aktif' => true]);
        }
        foreach ([['Profil Desa dalam 3 Menit', 20], ['Liputan Festival Panen Raya', 35]] as [$judul, $hari]) {
            Video::query()->create(['judul' => $judul, 'url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ', 'tanggal' => $this->sekarang->copy()->subDays($hari)->toDateString(), 'aktif' => true]);
        }
    }

    private function perangkat(): void
    {
        $daftar = [
            ['Sekretaris Desa', 'Rina Wulandari', 'S1'], ['Kaur Keuangan', 'Dewi Lestari', 'D3'], ['Kaur Umum dan Perencanaan', 'Hendra Gunawan', 'S1'],
            ['Kasi Pemerintahan', 'Wahyu Permana', 'SMA'], ['Kasi Kesejahteraan', 'Siti Nurhaliza', 'S1'], ['Kasi Pelayanan', 'Asep Ramdani', 'SMA'],
            ['Kepala Dusun Krajan', 'Ujang Hidayat', 'SMA'], ['Kepala Dusun Sukamulya', 'Agus Setiawan', 'SMA'], ['Kepala Dusun Cibeureum', 'Dadang Nugraha', 'SMP'],
        ];
        if (Perangkat::kepalaDesa() === null) {
            array_unshift($daftar, [__('desa::desa.install.jabatan_kepala_desa'), 'H. Sukarman', 'S1', true]);
        }
        foreach ($daftar as $i => $p) {
            Perangkat::query()->create([
                'jabatan' => $p[0], 'nama' => $p[1], 'pendidikan' => $p[2], 'kepala_desa' => $p[3] ?? false, 'urutan' => ($i + 1) * 10, 'aktif' => true,
                'mulai_jabatan' => $this->sekarang->copy()->subYears(2)->startOfYear()->toDateString(),
                'foto' => $this->gambar('desa/perangkat/demo-'.Str::slug($p[1]).'.png', $this->warna($i), $i, Perangkat::DISK, 400, 500),
            ]);
        }
    }

    private function lembaga(): void
    {
        foreach ([
            ['Badan Permusyawaratan Desa', 'BPD', 'Menampung aspirasi warga dan bersama kepala desa membahas peraturan desa.', [['Ketua', 'Drs. Lukman Hakim'], ['Wakil Ketua', 'Fitri Handayani'], ['Sekretaris', 'Irfan Maulana']]],
            ['Lembaga Pemberdayaan Masyarakat', 'LPM', 'Mitra pemerintah desa dalam perencanaan dan pelaksanaan pembangunan.', [['Ketua', 'Taufik Saputra'], ['Sekretaris', 'Wulan Sari'], ['Bendahara', 'Yanti Kurnia']]],
            ['Tim Penggerak PKK', 'PKK', 'Menggerakkan program kesejahteraan keluarga, posyandu, dan pemberdayaan perempuan.', [['Ketua', 'Hj. Neneng Sukarman'], ['Sekretaris', 'Lilis Rahayu'], ['Bendahara', 'Ratna Dewi']]],
            ['Karang Taruna', 'Karang Taruna', 'Wadah kegiatan pemuda di bidang sosial, olahraga, dan kewirausahaan.', [['Ketua', 'Gilang Permana'], ['Wakil Ketua', 'Putri Ayu'], ['Sekretaris', 'Fajar Nugraha']]],
        ] as $i => [$nama, $singkatan, $deskripsi, $pengurus]) {
            $slug = $this->slugUnik(Lembaga::class, Str::slug($singkatan));
            $l = Lembaga::query()->create(['nama' => $nama, 'singkatan' => $singkatan, 'slug' => $slug, 'deskripsi' => '<p>'.e($deskripsi).'</p>', 'urutan' => $i * 10, 'aktif' => true,
                'logo' => $this->gambar("desa/lembaga/demo-{$slug}.png", $this->warna($i + 1), $i, Lembaga::DISK, 400, 400)]);
            foreach ($pengurus as $j => [$jabatan, $orang]) {
                $l->pengurus()->create(['jabatan' => $jabatan, 'nama' => $orang, 'urutan' => $j]);
            }
        }
    }

    private function apbdes(): void
    {
        $tahun = (int) $this->sekarang->format('Y');
        foreach ([$tahun - 1 => [1.0, 'ditetapkan'], $tahun => [0.62, 'ditetapkan']] as $th => [$capaian, $status]) {
            if (Apbdes::query()->where('tahun', $th)->exists()) {
                continue;
            }
            $a = Apbdes::query()->create(['tahun' => $th, 'status' => $status, 'nomor_perdes' => '2/'.($th - 1), 'tanggal_penetapan' => ($th - 1).'-12-20', 'terbit' => true]);
            foreach ([
                ['pendapatan', '4.1.1', 'Pendapatan Asli Desa', 'Hasil usaha BUMDes', 85_000_000],
                ['pendapatan', '4.2.1', 'Pendapatan Transfer', 'Dana Desa', 1_020_000_000],
                ['pendapatan', '4.2.2', 'Pendapatan Transfer', 'Alokasi Dana Desa', 420_000_000],
                ['pendapatan', '4.2.3', 'Pendapatan Transfer', 'Bagi hasil pajak dan retribusi', 46_000_000],
                ['belanja', '1.1.1', 'Bidang Penyelenggaraan Pemerintahan Desa', 'Penghasilan tetap dan tunjangan perangkat', 410_000_000],
                ['belanja', '1.2.1', 'Bidang Penyelenggaraan Pemerintahan Desa', 'Operasional kantor desa', 95_000_000],
                ['belanja', '2.1.1', 'Bidang Pelaksanaan Pembangunan Desa', 'Pengaspalan jalan dusun', 520_000_000],
                ['belanja', '2.2.1', 'Bidang Pelaksanaan Pembangunan Desa', 'Pembangunan sumur bor', 160_000_000],
                ['belanja', '3.1.1', 'Bidang Pembinaan Kemasyarakatan', 'Kegiatan PKK, karang taruna, dan keagamaan', 75_000_000],
                ['belanja', '4.1.1', 'Bidang Pemberdayaan Masyarakat', 'Pelatihan UMKM dan kelompok tani', 90_000_000],
                ['belanja', '5.1.1', 'Bidang Penanggulangan Bencana, Darurat dan Mendesak', 'BLT Dana Desa', 230_000_000],
                ['pembiayaan_penerimaan', '6.1.1', 'Penerimaan Pembiayaan', 'SILPA tahun sebelumnya', 64_000_000],
                ['pembiayaan_pengeluaran', '6.2.1', 'Pengeluaran Pembiayaan', 'Penyertaan modal BUMDes', 50_000_000],
            ] as $j => [$jenis, $kode, $kelompok, $uraian, $anggaran]) {
                $real = $jenis === 'pendapatan' || str_starts_with($jenis, 'pembiayaan') ? min(1.0, $capaian + .15) : $capaian;
                $a->baris()->create(['jenis' => $jenis, 'kode' => $kode, 'kelompok' => $kelompok, 'uraian' => $uraian, 'anggaran' => $anggaran,
                    'realisasi' => round($anggaran * $real * (mt_rand(92, 100) / 100), -3), 'urutan' => $j]);
            }
        }
    }

    private function dokumen(): void
    {
        $tahun = (int) $this->sekarang->format('Y');
        foreach ([
            ['Peraturan Desa tentang APBDes '.$tahun, 'perdes', '2/'.($tahun - 1)],
            ['RPJMDes '.($tahun - 2).'–'.($tahun + 3), 'rpjmdes', '5/'.($tahun - 2)],
            ['Laporan Realisasi APBDes '.($tahun - 1), 'lppd', null],
        ] as $i => [$judul, $kategori, $nomor]) {
            $slug = $this->slugUnik(Dokumen::class, Str::slug($judul));
            $path = "desa/dokumen/demo-{$slug}.pdf";
            $isi = $this->pdf($judul);
            Storage::disk(Dokumen::DISK)->put($path, $isi);
            Dokumen::query()->create(['judul' => $judul, 'slug' => $slug, 'kategori' => $kategori, 'tahun' => $tahun - ($i === 2 ? 1 : 0), 'nomor' => $nomor,
                'tanggal_terbit' => $this->sekarang->copy()->subMonths($i + 1)->toDateString(), 'deskripsi' => 'Dokumen demo.', 'berkas' => $path, 'ukuran' => strlen($isi), 'aktif' => true]);
        }
    }

    /** @return list<int> RT ids */
    private function wilayah(): array
    {
        $rt = [];
        foreach (['Krajan', 'Sukamulya', 'Cibeureum'] as $d => $dusun) {
            $du = Wilayah::query()->create(['tingkat' => Wilayah::DUSUN, 'nama' => $dusun, 'urutan' => $d]);
            foreach ([1, 2] as $w) {
                $rw = Wilayah::query()->create(['tingkat' => Wilayah::RW, 'nama' => str_pad((string) ($d * 2 + $w), 2, '0', STR_PAD_LEFT), 'parent_id' => $du->id, 'urutan' => $w]);
                foreach ([1, 2] as $r) {
                    $rt[] = Wilayah::query()->create(['tingkat' => Wilayah::RT, 'nama' => str_pad((string) $r, 2, '0', STR_PAD_LEFT), 'parent_id' => $rw->id, 'urutan' => $r])->id;
                }
            }
        }

        return $rt;
    }

    /**
     * ±200 fictitious residents in families (region code 3201 99 does not exist).
     *
     * @param  list<int>  $rt
     * @return list<Penduduk>
     */
    private function penduduk(array $rt): array
    {
        $hasil = [];
        $o = Penduduk::OPSI;
        for ($kk = 1; count($hasil) < 200; $kk++) {
            $noKk = '320199'.str_pad((string) $kk, 10, '0', STR_PAD_LEFT);
            $keluarga = self::NAMA_KELUARGA[mt_rand(0, count(self::NAMA_KELUARGA) - 1)];
            $wilayah = $rt[mt_rand(0, count($rt) - 1)];
            $alamat = 'Jl. '.['Melati', 'Mawar', 'Kenanga', 'Flamboyan', 'Cempaka'][mt_rand(0, 4)].' No. '.mt_rand(1, 80);
            $anggota = mt_rand(1, 5);
            for ($n = 0; $n < $anggota; $n++) {
                $jk = $n === 0 ? 'L' : ($n === 1 ? 'P' : ['L', 'P'][mt_rand(0, 1)]);
                $umur = $n < 2 ? mt_rand(25, 70) : mt_rand(0, 22);
                $lahir = $this->sekarang->copy()->subYears($umur)->subDays(mt_rand(0, 364));
                $nama = ($jk === 'L' ? self::NAMA_L : self::NAMA_P)[mt_rand(0, 19)].' '.$keluarga;
                $hasil[] = Penduduk::query()->create([
                    'nik' => $this->nik($lahir, $jk), 'no_kk' => $noKk, 'nama' => $nama, 'jenis_kelamin' => $jk,
                    'tempat_lahir' => ['Bogor', 'Sukabumi', 'Cianjur', 'Bandung'][mt_rand(0, 3)], 'tanggal_lahir' => $lahir->toDateString(),
                    'wilayah_id' => $wilayah, 'alamat' => $alamat, 'agama' => mt_rand(1, 100) <= 92 ? 'islam' : $o['agama'][mt_rand(1, 4)],
                    'pendidikan' => $umur < 6 ? null : ($umur < 13 ? 'sd' : $o['pendidikan'][mt_rand(2, 7)]),
                    'pekerjaan' => $umur < 18 ? ($umur < 6 ? 'belum_bekerja' : 'pelajar') : ['petani', 'pedagang', 'wiraswasta', 'buruh_tani', 'mengurus_rumah_tangga', 'karyawan_swasta', 'guru', 'peternak'][mt_rand(0, 7)],
                    'status_perkawinan' => $n < 2 && $anggota > 1 ? 'kawin' : ($umur >= 20 ? $o['status_perkawinan'][mt_rand(0, 1)] : 'belum_kawin'),
                    'status' => mt_rand(1, 100) <= 97 ? 'hidup' : 'pindah',
                ]);
            }
        }

        return $hasil;
    }

    /** @param  list<Penduduk>  $penduduk */
    private function surat(array $penduduk): void
    {
        $hidup = array_values(array_filter($penduduk, fn (Penduduk $p) => $p->status === 'hidup' && $p->tanggal_lahir->age >= 17));
        $jenis = fn (string $kode) => JenisSurat::query()->where('kode', $kode)->first();
        $petugas = User::query()->orderBy('id')->first();
        if ($petugas !== null && Perangkat::kepalaDesa() !== null && ($skd = $jenis('SKD')) !== null && ($sku = $jenis('SKU')) !== null) {
            $alur = app(Alur::class);
            $alur->buatLangsung($hidup[0], $skd, ['keperluan' => 'Melamar pekerjaan'], $petugas);
            $alur->buatLangsung($hidup[3], $sku, ['nama_usaha' => 'Warung kelontong', 'lokasi_usaha' => 'Dusun Krajan', 'mulai_usaha' => '2019', 'keperluan' => 'Pengajuan KUR'], $petugas);
        }
        foreach ([['SKD', 6, Surat::DIAJUKAN, ['keperluan' => 'Membuka rekening bank']], ['SKTM', 9, Surat::MENUNGGU_TTD, ['keperluan' => 'Beasiswa sekolah']], ['SKCK', 12, Surat::DIPROSES, ['keperluan' => 'Melamar kerja']]] as [$kode, $i, $status, $isian]) {
            if (($j = $jenis($kode)) !== null) {
                Surat::query()->create(['jenis_id' => $j->id, 'penduduk_id' => $hidup[$i]->id, 'sumber' => 'online', 'status' => $status, 'isian' => $isian]);
            }
        }
    }

    private function pengaduan(): void
    {
        foreach ([
            ['Lampu jalan mati di Jl. Melati', 'infrastruktur', 'Sudah seminggu lampu jalan dekat masjid mati sehingga gelap saat malam.', Pengaduan::SELESAI, 'Lampu sudah diganti petugas pada hari Senin. Terima kasih atas laporannya.', true],
            ['Saluran air tersumbat di RT 02', 'infrastruktur', 'Saluran depan rumah warga tersumbat sampah dan meluap ketika hujan.', Pengaduan::DIPROSES, 'Akan dibersihkan saat kerja bakti hari Minggu.', true],
            ['Usulan jadwal posyandu sore hari', 'pelayanan', 'Mohon posyandu sesekali dibuka sore agar ibu yang bekerja bisa datang.', Pengaduan::SELESAI, 'Mulai bulan depan posyandu RW 02 dibuka juga pukul 15.00.', true],
            ['Anjing liar berkeliaran di dekat sekolah', 'keamanan', 'Beberapa anjing liar sering mengejar anak-anak sepulang sekolah.', Pengaduan::BARU, null, false],
        ] as [$judul, $kategori, $isi, $status, $tanggapan, $publik]) {
            Pengaduan::query()->create(['nama' => self::NAMA_P[mt_rand(0, 19)].' '.self::NAMA_KELUARGA[mt_rand(0, 14)], 'telepon' => '0812000'.mt_rand(10000, 99999),
                'kategori' => $kategori, 'judul' => $judul, 'isi' => $isi, 'status' => $status, 'tanggapan' => $tanggapan, 'ditanggapi_at' => $tanggapan !== null ? $this->sekarang->copy()->subDay() : null, 'publik' => $publik]);
        }
    }

    private function halaman(): void
    {
        foreach ([
            ['Tentang Situs', 'tentang-situs', '<p>Situs ini dikelola pemerintah desa untuk menyampaikan informasi dan layanan kepada warga.</p><p>Situs berisi data demo yang bisa dihapus dari Pengaturan.</p>', 10],
            ['Kebijakan Privasi', 'kebijakan-privasi', '<p>Data pribadi warga (NIK, nomor KK, kontak) disimpan terenkripsi dan hanya dipakai untuk pelayanan. Halaman publik hanya menampilkan data agregat atau tersamar.</p>', 20],
        ] as [$judul, $slug, $isi, $urutan]) {
            if (! Halaman::query()->where('slug', $slug)->exists()) {
                Halaman::query()->create(['judul' => $judul, 'slug' => $slug, 'isi' => $isi, 'tampil_menu' => true, 'urutan' => $urutan, 'terbit' => true]);
            }
        }
    }

    /** Fictitious NIK: 3201 99 + date of birth (day + 40 for women) + running number. */
    private function nik(Carbon $lahir, string $jk): string
    {
        $hari = (int) $lahir->format('d') + ($jk === 'P' ? 40 : 0);

        return '320199'.str_pad((string) $hari, 2, '0', STR_PAD_LEFT).$lahir->format('my').str_pad((string) ++$this->nomorNik, 4, '0', STR_PAD_LEFT);
    }

    /** @return array{0: int, 1: int, 2: int} */
    private function warna(int $i): array
    {
        return [[21, 128, 61], [3, 105, 161], [180, 83, 9], [126, 34, 206], [13, 148, 136], [190, 18, 60], [77, 124, 15], [30, 64, 175]][$i % 8];
    }

    private function pdf(string $judul): string
    {
        $dompdf = new Dompdf;
        $dompdf->loadHtml('<h1 style="font-family:sans-serif">'.e($judul).'</h1><p style="font-family:sans-serif">Dokumen demo Digitalku Web Desa.</p>');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    /** @param class-string<Model> $model */
    private function slugUnik(string $model, string $slug): string
    {
        $hasil = $slug;
        for ($n = 2; $model::query()->where('slug', $hasil)->exists(); $n++) {
            $hasil = $slug.'-'.$n;
        }

        return $hasil;
    }

    /**
     * Generated picture (soft shapes in one colour); null when GD is missing.
     *
     * @param  array{0: int, 1: int, 2: int}  $rgb
     */
    private function gambar(string $path, array $rgb, int $i, string $disk, int $w = 1200, int $h = 750): ?string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }
        $img = imagecreatetruecolor($w, $h);
        $mix = fn (float $t) => (int) imagecolorallocate($img, (int) ($rgb[0] + (255 - $rgb[0]) * $t), (int) ($rgb[1] + (255 - $rgb[1]) * $t), (int) ($rgb[2] + (255 - $rgb[2]) * $t));
        imagefill($img, 0, 0, $mix(.55));
        imagefilledellipse($img, (int) ($w * (.2 + ($i % 4) * .2)), (int) ($h * .25), (int) ($w * .25), (int) ($w * .25), $mix(.85));
        imagefilledellipse($img, (int) ($w * .25), (int) ($h * 1.05), (int) ($w * .9), (int) ($h * .7), $mix(.25));
        imagefilledellipse($img, (int) ($w * .8), (int) ($h * 1.1), (int) ($w * 1.0), (int) ($h * .8), $mix(.05));
        ob_start();
        imagepng($img, null, 6);
        Storage::disk($disk)->put($path, (string) ob_get_clean());

        return $path;
    }
}
