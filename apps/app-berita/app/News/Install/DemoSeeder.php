<?php

declare(strict_types=1);

namespace App\News\Install;

use App\Models\User;
use App\News\Artikel\Models\Article;
use App\News\Halaman\Models\Page;
use App\News\Iklan\Models\Ad;
use App\News\Komentar\Models\Comment;
use App\News\Penulis\Models\Author;
use App\News\Statistik\Pembaca;
use App\News\Taksonomi\Models\Category;
use App\News\Taksonomi\Models\Tag;
use App\News\Taksonomi\Models\Topic;
use Digitalku\Core\Access\PermissionRegistry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Demo newsroom (spec 40 §14): 6 sections (1 sub-section), 12 tags, 2 special topics, 3 writers
 * (inactive accounts, byline only), 30 published articles over the last two weeks with generated
 * pictures (headline, breaking, editor's picks, a photo story and a video), read statistics,
 * comments (some awaiting moderation), 2 sample ads and the static pages.
 * Deterministic (fixed random seed) and silent (no notifications). Every row is created through
 * Eloquent so "remove demo data" deletes exactly these rows; pictures go with their records and
 * read/ad statistics with their articles/ads. Existing sections/tags with the same slug are reused, not touched.
 */
class DemoSeeder extends Seeder
{
    /** key => [name, colour, parent key] */
    private const RUBRIK = [
        'nasional' => ['Nasional', '#c81e1e', null],
        'politik' => ['Politik', '#9b1c1c', 'nasional'],
        'ekonomi' => ['Ekonomi', '#047857', null],
        'teknologi' => ['Teknologi', '#1d4ed8', null],
        'olahraga' => ['Olahraga', '#c2410c', null],
        'gaya-hidup' => ['Gaya Hidup', '#a21caf', null],
        'internasional' => ['Internasional', '#0f766e', null],
    ];

    private const TAG = ['Infrastruktur', 'Pendidikan', 'UMKM', 'Transportasi', 'Kesehatan', 'Startup', 'Kecerdasan Buatan', 'Sepak Bola', 'Bulu Tangkis', 'Kuliner', 'Wisata', 'Iklim'];

    /** [name, job, bio] */
    private const PENULIS = [
        ['Rina Wulandari', 'Redaktur Pelaksana', 'Meliput isu kebijakan publik dan ekonomi daerah selama lebih dari sepuluh tahun.'],
        ['Dimas Pratama', 'Reporter', 'Menulis tentang teknologi, startup, dan budaya digital.'],
        ['Sari Hidayati', 'Reporter', 'Mengikuti perkembangan olahraga nasional dan gaya hidup urban.'],
    ];

    /**
     * [title, summary, section, writer index, tags, flags, minutes ago]
     * flags: h = headline, b = breaking, p = editor's pick, f = photo story, v = video
     */
    private const ARTIKEL = [
        ['Pemerintah Daerah Resmikan Jalur Bus Listrik Pertama', 'Jalur sepanjang 18 kilometer itu menghubungkan terminal kota dengan kawasan industri dan ditargetkan mengangkut 12.000 penumpang per hari.', 'nasional', 0, ['Transportasi', 'Infrastruktur', 'Iklim'], 'hb', 45],
        ['Harga Cabai Turun Menjelang Musim Panen Raya', 'Pedagang di pasar induk mencatat penurunan harga hingga 20 persen dalam sepekan seiring masuknya pasokan dari sentra produksi.', 'ekonomi', 0, ['UMKM'], 'h', 120],
        ['Tim Nasional Bulu Tangkis Raih Dua Gelar di Turnamen Asia', 'Ganda putra dan tunggal putri membawa pulang gelar setelah menang dalam laga final yang ketat.', 'olahraga', 2, ['Bulu Tangkis'], 'hp', 200],
        ['Startup Lokal Kembangkan Asisten Belajar Berbasis Kecerdasan Buatan', 'Aplikasi itu membantu siswa sekolah menengah berlatih soal dan mendapat penjelasan langkah demi langkah dalam bahasa Indonesia.', 'teknologi', 1, ['Startup', 'Kecerdasan Buatan', 'Pendidikan'], 'p', 300],
        ['DPRD Bahas Rancangan Perda Penataan Pedagang Kaki Lima', 'Rapat dengar pendapat menghadirkan perwakilan pedagang, akademisi, dan dinas terkait untuk mencari titik temu.', 'politik', 0, ['UMKM'], 'b', 360],
        ['Festival Kuliner Nusantara Hadirkan 150 Tenant UMKM', 'Pengunjung dapat mencicipi hidangan khas dari berbagai provinsi selama tiga hari di alun-alun kota.', 'gaya-hidup', 2, ['Kuliner', 'UMKM', 'Wisata'], 'f', 480],
        ['Musim Hujan Datang Lebih Awal, Warga Diminta Waspada Banjir', 'Badan meteorologi memprakirakan curah hujan tinggi pada pekan depan di sebagian besar wilayah barat.', 'nasional', 0, ['Iklim'], '', 600],
        ['Ekspor Produk Kerajinan Meningkat 15 Persen', 'Permintaan dari pasar Eropa dan Timur Tengah mendorong kenaikan nilai ekspor kerajinan tangan sepanjang triwulan ketiga.', 'ekonomi', 0, ['UMKM'], '', 900],
        ['Klub Lokal Lolos ke Babak Delapan Besar Piala Nasional', 'Gol tunggal di menit-menit akhir memastikan langkah tim kebanggaan kota ke babak berikutnya.', 'olahraga', 2, ['Sepak Bola'], 'v', 1100],
        ['Sekolah Mulai Terapkan Kurikulum Literasi Digital', 'Siswa belajar mengenali hoaks, menjaga data pribadi, dan beretika di media sosial.', 'nasional', 1, ['Pendidikan'], 'p', 1400],
        ['Pemerintah Siapkan Insentif untuk Kendaraan Listrik Roda Dua', 'Skema insentif diharapkan mempercepat peralihan ke kendaraan rendah emisi di kota-kota besar.', 'ekonomi', 0, ['Transportasi', 'Iklim'], '', 1700],
        ['Ponsel Lipat Generasi Baru Makin Ringan dan Tahan Lama', 'Produsen mengklaim engsel baru mampu dilipat hingga 400.000 kali tanpa penurunan kualitas layar.', 'teknologi', 1, [], '', 2000],
        ['Konferensi Iklim Regional Sepakati Target Pengurangan Emisi', 'Negara-negara peserta berkomitmen memperluas energi terbarukan dan melindungi hutan mangrove.', 'internasional', 0, ['Iklim'], '', 2300],
        ['Rumah Sakit Daerah Buka Layanan Telemedisin 24 Jam', 'Warga dapat berkonsultasi dengan dokter melalui video tanpa harus datang ke rumah sakit.', 'nasional', 1, ['Kesehatan'], '', 2700],
        ['Tren Bersepeda ke Kantor Kembali Naik', 'Jalur sepeda yang makin lengkap membuat semakin banyak pekerja memilih mengayuh ke tempat kerja.', 'gaya-hidup', 2, ['Transportasi', 'Kesehatan'], 'p', 3100],
        ['Pemilihan Ketua Organisasi Pemuda Berlangsung Damai', 'Ratusan peserta dari berbagai kecamatan mengikuti musyawarah yang berjalan tertib hingga larut malam.', 'politik', 0, [], '', 3600],
        ['Pasar Saham Ditutup Menguat Didorong Sektor Perbankan', 'Indeks naik 0,8 persen pada akhir perdagangan setelah rilis data pertumbuhan kredit.', 'ekonomi', 0, [], '', 4200],
        ['Atlet Muda Pecahkan Rekor Lari 100 Meter Tingkat Pelajar', 'Catatan waktu 10,52 detik menjadi yang tercepat dalam sejarah kejuaraan pelajar nasional.', 'olahraga', 2, [], '', 4800],
        ['Pusat Data Baru Dibangun dengan Tenaga Surya', 'Fasilitas itu dirancang memenuhi sebagian kebutuhan listriknya dari panel surya di atap dan lahan sekitar.', 'teknologi', 1, ['Iklim', 'Infrastruktur'], '', 5500],
        ['Desa Wisata Raih Penghargaan Pariwisata Berkelanjutan', 'Pengelolaan sampah berbasis warga dan homestay ramah lingkungan menjadi nilai lebih desa itu.', 'gaya-hidup', 2, ['Wisata', 'Iklim'], '', 6200],
        ['Kerja Sama Perdagangan Bilateral Diperpanjang Lima Tahun', 'Perjanjian baru mencakup pengurangan tarif untuk produk pertanian dan perikanan.', 'internasional', 0, [], '', 7000],
        ['Pelatihan Digital Gratis untuk 5.000 Pelaku UMKM', 'Peserta belajar membuka toko daring, memotret produk, dan mengelola keuangan sederhana.', 'ekonomi', 1, ['UMKM', 'Pendidikan'], '', 7900],
        ['Jembatan Penghubung Dua Kecamatan Mulai Dibangun', 'Pembangunan ditargetkan selesai dalam 14 bulan dan memangkas waktu tempuh hingga 40 menit.', 'nasional', 0, ['Infrastruktur'], '', 8800],
        ['Turnamen Esports Antarkampus Diikuti 64 Tim', 'Final akan digelar luring dan disiarkan langsung melalui kanal daring penyelenggara.', 'teknologi', 1, ['Pendidikan'], '', 9800],
        ['Kampanye Makan Sayur di Sekolah Dasar Diperluas', 'Program menyasar 200 sekolah dengan melibatkan orang tua dan kantin sekolah.', 'gaya-hidup', 2, ['Kesehatan', 'Pendidikan'], '', 11000],
        ['Pertemuan Menteri Luar Negeri Bahas Keamanan Maritim', 'Para menteri sepakat memperkuat patroli bersama dan berbagi informasi di perairan perbatasan.', 'internasional', 0, [], '', 12500],
        ['Liga Bola Voli Putri Musim Ini Dimulai Pekan Depan', 'Sepuluh klub akan bertanding dalam format kandang dan tandang selama empat bulan.', 'olahraga', 2, [], '', 14000],
        ['Perpustakaan Kota Perpanjang Jam Buka hingga Malam', 'Warga kini dapat membaca dan meminjam buku sampai pukul 21.00 pada hari kerja.', 'nasional', 1, ['Pendidikan'], '', 15500],
        ['Aplikasi Transportasi Umum Terpadu Diluncurkan', 'Satu aplikasi untuk merencanakan perjalanan, membayar tiket, dan memantau posisi armada secara langsung.', 'teknologi', 1, ['Transportasi', 'Startup'], '', 17500],
        ['Petani Muda Kembangkan Kebun Hidroponik di Atap Gedung', 'Sayuran segar dipasok langsung ke restoran dan pasar swalayan di sekitar pusat kota.', 'ekonomi', 2, ['UMKM', 'Iklim'], '', 19500],
    ];

    /** Generic body paragraphs (the article summary opens the body). */
    private const PARAGRAF = [
        'Dalam keterangan kepada wartawan, pihak terkait menyampaikan bahwa rencana ini telah melalui kajian dan konsultasi dengan berbagai pemangku kepentingan.',
        'Sejumlah warga yang ditemui menyambut baik langkah tersebut. Mereka berharap pelaksanaannya berjalan konsisten dan hasilnya dapat dirasakan dalam waktu dekat.',
        'Pengamat menilai keberhasilan program bergantung pada pengawasan yang ketat serta keterbukaan informasi kepada publik.',
        'Ke depan, evaluasi berkala akan dilakukan untuk memastikan target yang ditetapkan tercapai dan kendala di lapangan segera diatasi.',
        'Data yang dihimpun redaksi menunjukkan tren serupa terjadi di beberapa daerah lain dalam dua tahun terakhir.',
        'Pemerintah juga membuka kanal pengaduan agar masyarakat dapat menyampaikan masukan secara langsung.',
    ];

    private const KOMENTAR = [
        ['Andi', 'Semoga cepat terealisasi dan merata ke daerah lain.'],
        ['Maya', 'Beritanya informatif, terima kasih redaksi.'],
        ['Yusuf', 'Perlu juga dibahas soal anggarannya dari mana.'],
        ['Lestari', 'Akhirnya! Sudah lama ditunggu warga.'],
        ['Budi', 'Mudah-mudahan tidak hanya ramai di awal saja.'],
    ];

    private Carbon $sekarang;

    public function run(): void
    {
        mt_srand(4040);
        $this->sekarang = now();

        $rubrik = $this->rubrik();
        $tag = $this->tag();
        $topik = $this->topik();
        $penulis = $this->penulis();
        $artikel = $this->artikel($rubrik, $tag, $topik, $penulis);
        $this->statistik($artikel);
        $this->komentar($artikel);
        $this->iklan();
        $this->halaman();
    }

    /** @return array<string, Category> */
    private function rubrik(): array
    {
        $hasil = [];
        $urutan = 0;
        foreach (self::RUBRIK as $slug => [$nama, $warna, $induk]) {
            $hasil[$slug] = Category::query()->firstOrCreate(['slug' => $slug], [
                'nama' => $nama, 'warna' => $warna, 'parent_id' => $induk !== null ? $hasil[$induk]->id : null,
                'urutan' => $urutan += 10, 'tampil_menu' => true, 'aktif' => true,
            ]);
        }

        return $hasil;
    }

    /** @return array<string, Tag> */
    private function tag(): array
    {
        $hasil = [];
        foreach (self::TAG as $nama) {
            $hasil[$nama] = Tag::query()->firstOrCreate(['slug' => Str::slug($nama)], ['nama' => $nama]);
        }

        return $hasil;
    }

    /** @return array<string, Topic> */
    private function topik(): array
    {
        return [
            'kota-hijau' => Topic::query()->firstOrCreate(['slug' => 'kota-hijau'], [
                'judul' => 'Kota Hijau', 'deskripsi' => 'Liputan khusus tentang transportasi bersih, energi terbarukan, dan ruang hijau kota.',
                'gambar' => $this->gambar('berita/topik/demo-kota-hijau.png', [4, 120, 87], 1, 1200, 675), 'urutan' => 10, 'aktif' => true,
            ]),
            'ekonomi-rakyat' => Topic::query()->firstOrCreate(['slug' => 'ekonomi-rakyat'], [
                'judul' => 'Ekonomi Rakyat', 'deskripsi' => 'Cerita UMKM, petani, dan pedagang yang menggerakkan ekonomi daerah.',
                'gambar' => $this->gambar('berita/topik/demo-ekonomi-rakyat.png', [194, 65, 12], 2, 1200, 675), 'urutan' => 20, 'aktif' => true,
            ]),
        ];
    }

    /** @return list<User> */
    private function penulis(): array
    {
        app(PermissionRegistry::class)->sync();
        $hasil = [];
        foreach (self::PENULIS as $i => [$nama, $jabatan, $bio]) {
            $slug = Str::slug($nama);
            $user = new User;
            // Byline-only account: inactive, random password, nobody signs in with it.
            $user->forceFill(['name' => $nama, 'username' => 'demo-'.$slug, 'email' => null, 'password' => Str::password(24), 'is_active' => false])->save();
            $user->assignRole('penulis');
            Author::query()->create([
                'user_id' => $user->id, 'nama' => $nama, 'slug' => $this->slugUnik(Author::class, $slug), 'jabatan' => $jabatan, 'bio' => $bio,
                'foto' => $this->gambar('berita/penulis/demo-'.$slug.'.png', [[200, 30, 30], [29, 78, 216], [162, 28, 175]][$i], $i, 400, 400),
                'tampil_redaksi' => true, 'urutan' => ($i + 1) * 10,
            ]);
            $hasil[] = $user;
        }

        return $hasil;
    }

    /**
     * @param  array<string, Category>  $rubrik
     * @param  array<string, Tag>  $tag
     * @param  array<string, Topic>  $topik
     * @param  list<User>  $penulis
     * @return list<Article>
     */
    private function artikel(array $rubrik, array $tag, array $topik, array $penulis): array
    {
        $hasil = [];
        foreach (self::ARTIKEL as $i => [$judul, $ringkasan, $r, $p, $tags, $flag, $menit]) {
            $slug = $this->slugUnik(Article::class, Str::slug($judul));
            $warna = sscanf(self::RUBRIK[$r][1], '#%02x%02x%02x');
            $paragraf = collect(self::PARAGRAF)->shuffle()->take(4)->all();
            $isi = '<p>'.e($ringkasan).'</p>'.implode('', array_map(fn ($x) => '<p>'.e($x).'</p>', $paragraf));
            $galeri = null;
            if (str_contains($flag, 'f')) {
                $galeri = [];
                foreach ([1, 2, 3] as $n) {
                    $galeri[] = ['url' => $this->gambar("berita/artikel/demo-{$slug}-{$n}.png", $warna, $i + $n), 'keterangan' => 'Suasana festival hari ke-'.$n.'.'];
                }
            }
            $waktu = $this->sekarang->copy()->subMinutes($menit);

            $a = Article::query()->create([
                'tipe' => str_contains($flag, 'v') ? Article::VIDEO : ($galeri !== null ? Article::FOTO : Article::STANDAR),
                'judul' => $judul, 'slug' => $slug, 'ringkasan' => $ringkasan, 'isi' => $isi,
                'gambar' => $this->gambar("berita/artikel/demo-{$slug}.png", $warna, $i),
                'gambar_keterangan' => 'Ilustrasi: '.$judul, 'gambar_kredit' => 'Redaksi (gambar demo)',
                'galeri' => $galeri,
                'video_url' => str_contains($flag, 'v') ? 'https://www.youtube.com/watch?v=aqz-KE-bpKQ' : null,
                'dateline' => strtoupper(['Jakarta', 'Bandung', 'Surabaya', 'Yogyakarta', 'Makassar'][$i % 5]),
                'category_id' => $rubrik[$r]->id, 'author_id' => $penulis[$p]->id,
                'status' => Article::TERBIT, 'diterbitkan_at' => $waktu,
                'headline' => str_contains($flag, 'h'), 'breaking' => str_contains($flag, 'b'), 'pilihan' => str_contains($flag, 'p'),
                'komentar' => true,
            ]);
            $a->forceFill(['created_at' => $waktu, 'updated_at' => $waktu])->saveQuietly();
            $a->tags()->attach(collect($tags)->map(fn ($t) => $tag[$t]->id)->all());
            $a->categories()->attach($r === 'politik' ? [$rubrik['nasional']->id] : []);
            if (in_array('Iklim', $tags, true) || in_array('Transportasi', $tags, true)) {
                $a->topics()->attach($topik['kota-hijau']->id);
            } elseif (in_array('UMKM', $tags, true)) {
                $a->topics()->attach($topik['ekonomi-rakyat']->id);
            }
            $hasil[] = $a;
        }

        return $hasil;
    }

    /**
     * Daily read counts since publication (newer articles and headlines read more).
     *
     * @param  list<Article>  $artikel
     */
    private function statistik(array $artikel): void
    {
        $zona = (string) setting('general.regional.timezone', config('app.timezone'));
        $hariIni = Carbon::parse(app(Pembaca::class)->hariIni(), $zona);
        foreach ($artikel as $i => $a) {
            $total = 0;
            $mulai = $a->diterbitkan_at?->copy()->timezone($zona)->startOfDay() ?? $hariIni->copy();
            for ($d = $mulai->copy(); $d->lte($hariIni); $d->addDay()) {
                $n = (int) round(mt_rand(40, 400) * ($a->headline ? 2.5 : 1) * (1 - min($i, 25) / 30));
                DB::table('news_article_views')->insert(['article_id' => $a->id, 'tanggal' => $d->toDateString(), 'jumlah' => $n]);
                $total += $n;
            }
            DB::table('news_articles')->where('id', $a->id)->update(['jumlah_baca' => $total]);
        }
    }

    /** @param list<Article> $artikel */
    private function komentar(array $artikel): void
    {
        foreach (array_slice($artikel, 0, 6) as $i => $a) {
            $pertama = null;
            foreach (array_slice(self::KOMENTAR, $i % 2, 3) as $j => [$nama, $isi]) {
                $c = Comment::query()->create([
                    'article_id' => $a->id, 'nama' => $nama, 'email' => Str::slug($nama).'@contoh.test', 'isi' => $isi,
                    'status' => $i === 5 && $j === 2 ? Comment::MENUNGGU : Comment::TERBIT,
                ]);
                $pertama ??= $c;
            }
            if ($i < 2 && $pertama !== null) {
                Comment::query()->create([
                    'article_id' => $a->id, 'parent_id' => $pertama->id, 'user_id' => $a->author_id, 'nama' => 'Redaksi',
                    'email' => 'redaksi@contoh.test', 'isi' => 'Terima kasih atas tanggapannya. Kami akan terus mengikuti perkembangan berita ini.', 'status' => Comment::TERBIT,
                ]);
            }
        }
    }

    private function iklan(): void
    {
        $hariIni = app(Pembaca::class)->hariIni();
        foreach ([['header', 'Banner Demo Header', 728, 90, [29, 78, 216]], ['sidebar', 'Banner Demo Samping', 300, 250, [4, 120, 87]]] as $k => [$slot, $nama, $w, $h, $warna]) {
            $ad = Ad::query()->create([
                'nama' => $nama, 'slot' => $slot, 'tipe' => Ad::GAMBAR,
                'gambar' => $this->gambar('berita/iklan/demo-'.$slot.'.png', $warna, $k, $w, $h, 'IKLAN DEMO'),
                'tautan' => 'https://www.digitalku.com', 'tab_baru' => true, 'prioritas' => 5, 'aktif' => true,
            ]);
            for ($d = 13; $d >= 0; $d--) {
                $tayang = mt_rand(300, 1200);
                DB::table('news_ad_stats')->insert(['ad_id' => $ad->id, 'tanggal' => Carbon::parse($hariIni)->subDays($d)->toDateString(), 'tayang' => $tayang, 'klik' => (int) round($tayang * mt_rand(5, 25) / 1000)]);
            }
        }
    }

    private function halaman(): void
    {
        $halaman = [
            ['Tentang Kami', 'tentang-kami', '<p>Kami adalah media daring yang menyajikan berita terkini, mendalam, dan berimbang untuk pembaca di seluruh Indonesia.</p><p>Situs ini berisi data demo yang bisa dihapus dari Pengaturan.</p>', false, 10],
            ['Redaksi', 'redaksi', '<p>Susunan redaksi dan kontak penanggung jawab pemberitaan.</p>', true, 20],
            ['Pedoman Media Siber', 'pedoman-media-siber', '<p>Redaksi berpegang pada kode etik jurnalistik: akurat, berimbang, dan memberi ruang hak jawab serta koreksi.</p>', false, 30],
        ];
        foreach ($halaman as [$judul, $slug, $isi, $redaksi, $urutan]) {
            if (! Page::query()->where('slug', $slug)->exists()) {
                Page::query()->create(['judul' => $judul, 'slug' => $slug, 'isi' => $isi, 'tampil_redaksi' => $redaksi, 'tampil_menu' => true, 'urutan' => $urutan, 'terbit' => true]);
            }
        }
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
     * Simple generated picture (PNG): section colour, soft shapes; optional ASCII label (ads).
     *
     * @param  array{0: int, 1: int, 2: int}|list<int>  $rgb
     */
    private function gambar(string $path, array $rgb, int $i, int $w = 1200, int $h = 675, ?string $label = null): ?string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }
        $img = imagecreatetruecolor($w, $h);
        $mix = fn (float $t) => (int) imagecolorallocate($img, (int) ($rgb[0] + (255 - $rgb[0]) * $t), (int) ($rgb[1] + (255 - $rgb[1]) * $t), (int) ($rgb[2] + (255 - $rgb[2]) * $t));
        imagefill($img, 0, 0, $mix(.15));
        imagefilledellipse($img, (int) ($w * (.2 + ($i % 4) * .2)), (int) ($h * .3), (int) ($w * .6), (int) ($w * .6), $mix(.35));
        imagefilledellipse($img, (int) ($w * (.85 - ($i % 3) * .2)), (int) ($h * .95), (int) ($w * .7), (int) ($h * .7), $mix(.55));
        imagefilledrectangle($img, 0, (int) ($h * .78), $w, $h, $mix(0));
        if ($label !== null) {
            imagestring($img, 5, (int) (($w - strlen($label) * 9) / 2), (int) ($h / 2 - 8), $label, (int) imagecolorallocate($img, 255, 255, 255));
        }
        ob_start();
        imagepng($img, null, 6);
        Storage::disk(Article::DISK)->put($path, (string) ob_get_clean());

        return $path;
    }
}
