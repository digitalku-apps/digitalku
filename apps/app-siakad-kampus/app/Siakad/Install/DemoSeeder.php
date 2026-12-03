<?php

declare(strict_types=1);

namespace App\Siakad\Install;

use App\Siakad\Akademik\Models\Fakultas;
use App\Siakad\Akademik\Models\Kurikulum;
use App\Siakad\Akademik\Models\MataKuliah;
use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Akademik\Models\Ruang;
use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Akademik\Skala;
use App\Siakad\Keuangan\Models\Pembayaran;
use App\Siakad\Keuangan\Models\Tagihan;
use App\Siakad\Keuangan\Models\Tarif;
use App\Siakad\Krs\KrsService;
use App\Siakad\Krs\Models\Krs;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Perkuliahan\Models\Jadwal;
use App\Siakad\Perkuliahan\Models\Kelas;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Demo campus (spec 20 §13): 2 faculties, 4 programs, curricula, 40 courses,
 * 10 lecturers, 200 students, classes + timetable for last and current term,
 * KRS (last term graded and published, current term partly submitted/approved)
 * and current-term tuition bills, some paid. Deterministic (fixed random seed).
 * Records are created in dependency order so "remove demo data" (newest first) works.
 */
class DemoSeeder extends Seeder
{
    /** NIDN of the lecturer the demo "dosen" account is linked to. */
    public const DOSEN_NIDN = '0001019001';

    /** NIM of the student the demo "mahasiswa" account is linked to. */
    public const NIM = 'DEMO-0001';

    private const PRODI = [
        ['FT', 'Fakultas Teknik', 'Faculty of Engineering', [['55201', 'Informatika', 'Informatics'], ['57201', 'Sistem Informasi', 'Information Systems']]],
        ['FEB', 'Fakultas Ekonomi dan Bisnis', 'Faculty of Economics and Business', [['61201', 'Manajemen', 'Management'], ['62201', 'Akuntansi', 'Accounting']]],
    ];

    private const MK = ['Pengantar', 'Matematika', 'Bahasa Indonesia', 'Pancasila', 'Bahasa Inggris', 'Statistika', 'Metodologi', 'Etika Profesi', 'Kewirausahaan', 'Praktikum'];

    private const DEPAN = ['Ahmad', 'Siti', 'Budi', 'Dewi', 'Rizky', 'Putri', 'Fajar', 'Nur', 'Agus', 'Rina', 'Hendra', 'Ayu', 'Dimas', 'Lestari', 'Yoga', 'Intan', 'Bayu', 'Wulan', 'Arif', 'Maya'];

    private const BELAKANG = ['Pratama', 'Saputra', 'Wijaya', 'Lestari', 'Hidayat', 'Kusuma', 'Santoso', 'Nugroho', 'Rahmawati', 'Permata'];

    private const KOTA = ['Bandung', 'Jakarta', 'Surabaya', 'Yogyakarta', 'Semarang', 'Medan', 'Makassar', 'Malang'];

    public function run(): void
    {
        mt_srand(131);
        DB::transaction(function () {
            [$lalu, $kini] = $this->semesters();
            $ruang = $this->ruang();
            $prodi = $this->prodi();
            $mk = $this->mataKuliah($prodi);
            $kurikulum = $this->kurikulum($prodi, $mk, $lalu);
            $dosen = $this->dosen($prodi);
            $mahasiswa = $this->mahasiswa($prodi, $dosen, $kurikulum, $lalu);
            $kelasLalu = $this->kelas($prodi, $mk, $dosen, $ruang, $lalu, 1);
            $kelasKini = $this->kelas($prodi, $mk, $dosen, $ruang, $kini, 2);
            $this->krs($mahasiswa, $kelasLalu, $kelasKini, $lalu, $kini);
            $this->tagihan($prodi, $mahasiswa, $kini);
        });
    }

    /** @return array{0: Semester, 1: Semester} last term and the active term (created when missing) */
    private function semesters(): array
    {
        $kini = Semester::active();
        if ($kini === null) {
            [$tahun, $jenis] = TahunAkademikStep::defaultTerm();
            $kini = Semester::query()->firstOrCreate(['tahun' => $tahun, 'jenis' => $jenis]);
            $kini->activate();
        }
        [$tahun, $jenis] = $kini->jenis === 1 ? [$kini->tahun - 1, 2] : [$kini->tahun, 1];
        $lalu = Semester::query()->firstOrCreate(['tahun' => $tahun, 'jenis' => $jenis]);

        return [$lalu, $kini->fresh() ?? $kini];
    }

    /** @return list<Ruang> */
    private function ruang(): array
    {
        $list = [];
        foreach (range(1, 6) as $i) {
            $list[] = Ruang::query()->firstOrCreate(['kode' => 'DEMO-R'.$i], ['nama' => 'Ruang Demo '.$i, 'gedung' => 'Gedung Demo', 'kapasitas' => 50]);
        }

        return $list;
    }

    /** @return list<Prodi> */
    private function prodi(): array
    {
        $list = [];
        foreach (self::PRODI as [$kode, $id, $en, $programs]) {
            $fakultas = Fakultas::query()->create(['kode' => 'DEMO-'.$kode, 'nama' => ['id' => $id.' (Demo)', 'en' => $en.' (Demo)']]);
            foreach ($programs as [$kodeProdi, $pid, $pen]) {
                $list[] = Prodi::query()->create(['fakultas_id' => $fakultas->id, 'kode' => 'D'.$kodeProdi, 'jenjang' => 'S1', 'gelar' => 'S.Kom.',
                    'nama' => ['id' => $pid.' (Demo)', 'en' => $pen.' (Demo)']]);
            }
        }

        return $list;
    }

    /**
     * 10 courses per program: 1–5 for the first term of study, 6–10 for the second.
     *
     * @param  list<Prodi>  $prodi
     * @return array<int, list<MataKuliah>> prodi id → courses
     */
    private function mataKuliah(array $prodi): array
    {
        $list = [];
        foreach ($prodi as $p) {
            foreach (self::MK as $i => $nama) {
                $label = $nama.' '.str_replace(' (Demo)', '', $p->getTranslation('nama', 'id'));
                $list[$p->id][] = MataKuliah::query()->create(['prodi_id' => $p->id, 'kode' => substr($p->kode, 1, 3).sprintf('%03d', $i + 101),
                    'nama' => ['id' => $label, 'en' => $label], 'sks_tatap_muka' => $i === 9 ? 1 : ($i % 3 === 0 ? 3 : 2), 'sks_praktikum' => $i === 9 ? 1 : 0]);
            }
        }

        return $list;
    }

    /**
     * @param  list<Prodi>  $prodi
     * @param  array<int, list<MataKuliah>>  $mk
     * @return array<int, int> prodi id → curriculum id
     */
    private function kurikulum(array $prodi, array $mk, Semester $lalu): array
    {
        $list = [];
        foreach ($prodi as $p) {
            $k = Kurikulum::query()->create(['prodi_id' => $p->id, 'nama' => 'Kurikulum '.$lalu->tahun.' (Demo)', 'tahun_mulai' => $lalu->tahun]);
            foreach ($mk[$p->id] as $i => $m) {
                $k->mataKuliah()->attach($m->id, ['semester' => $i < 5 ? 1 : 2, 'wajib' => true]);
            }
            $list[$p->id] = $k->id;
        }

        return $list;
    }

    /**
     * @param  list<Prodi>  $prodi
     * @return array<int, list<Dosen>> prodi id → lecturers (10 in total)
     */
    private function dosen(array $prodi): array
    {
        $list = [];
        $n = 0;
        foreach ($prodi as $pi => $p) {
            foreach (range(1, $pi < 2 ? 3 : 2) as $j) {
                $n++;
                $list[$p->id][] = Dosen::query()->create(['prodi_id' => $p->id, 'nidn' => $n === 1 ? self::DOSEN_NIDN : sprintf('00010190%02d', $n),
                    'nama' => self::DEPAN[($n * 3) % 20].' '.self::BELAKANG[$n % 10], 'gelar_belakang' => 'M.Kom.', 'jenis_kelamin' => $n % 2 === 0 ? 'P' : 'L',
                    'jabatan_fungsional' => 'Lektor', 'status' => 'aktif']);
            }
        }

        return $list;
    }

    /**
     * 50 students per program, admitted last term, complete Feeder biodata.
     *
     * @param  list<Prodi>  $prodi
     * @param  array<int, list<Dosen>>  $dosen
     * @param  array<int, int>  $kurikulum
     * @return array<int, list<Mahasiswa>> prodi id → students
     */
    private function mahasiswa(array $prodi, array $dosen, array $kurikulum, Semester $lalu): array
    {
        $list = [];
        $n = 0;
        foreach ($prodi as $p) {
            foreach (range(1, 50) as $i) {
                $n++;
                $nim = $n === 1 ? self::NIM : 'DEMO-'.sprintf('%04d', $n);
                $list[$p->id][] = Mahasiswa::query()->create([
                    'nim' => $nim, 'nama' => self::DEPAN[$n % 20].' '.self::BELAKANG[($n * 7) % 10], 'prodi_id' => $p->id, 'kurikulum_id' => $kurikulum[$p->id], 'angkatan' => $lalu->tahun,
                    'semester_masuk_id' => $lalu->id, 'dosen_wali_id' => $dosen[$p->id][$i % count($dosen[$p->id])]->id, 'jalur_masuk' => ['SNBP', 'SNBT', 'Mandiri'][$n % 3],
                    'jenis_kelamin' => $n % 2 === 0 ? 'P' : 'L', 'tempat_lahir' => self::KOTA[$n % 8], 'tanggal_lahir' => sprintf('%d-%02d-%02d', $lalu->tahun - 18, ($n % 12) + 1, ($n % 27) + 1),
                    'agama' => ['islam', 'islam', 'islam', 'kristen', 'katolik', 'hindu', 'buddha'][$n % 7], 'nik' => '3273'.sprintf('%012d', 100000 + $n),
                    'nama_ibu' => self::DEPAN[($n + 5) % 20].' '.self::BELAKANG[($n + 3) % 10], 'kelurahan' => 'Kelurahan Demo', 'alamat' => 'Jl. Contoh No. '.$n,
                ]);
            }
        }

        return $list;
    }

    /**
     * One class per course of the term's half of the curriculum, with lecturer and timetable.
     *
     * @param  list<Prodi>  $prodi
     * @param  array<int, list<MataKuliah>>  $mk
     * @param  array<int, list<Dosen>>  $dosen
     * @param  list<Ruang>  $ruang
     * @return array<int, list<Kelas>> prodi id → classes
     */
    private function kelas(array $prodi, array $mk, array $dosen, array $ruang, Semester $semester, int $semesterKe): array
    {
        $list = [];
        $slot = 0;
        foreach ($prodi as $pi => $p) {
            foreach (array_slice($mk[$p->id], $semesterKe === 1 ? 0 : 5, 5) as $i => $m) {
                $k = Kelas::query()->create(['semester_id' => $semester->id, 'mata_kuliah_id' => $m->id, 'prodi_id' => $p->id, 'nama' => 'A', 'kuota' => 60]);
                $k->dosen()->attach($dosen[$p->id][$i % count($dosen[$p->id])]->id, ['rencana_pertemuan' => 16]);
                $hari = ($i % 5) + 1;
                $jam = 7 + (($pi * 2 + intdiv($i, 5)) % 4) * 2;
                Jadwal::query()->create(['kelas_id' => $k->id, 'hari' => $hari, 'jam_mulai' => sprintf('%02d:00', $jam), 'jam_selesai' => sprintf('%02d:40', $jam + 1),
                    'ruang_id' => $ruang[$slot++ % count($ruang)]->id]);
                $list[$p->id][] = $k;
            }
        }

        return $list;
    }

    /**
     * Last term: everyone took the 5 classes, approved and graded (published).
     * Current term: 20 per program approved, 20 submitted, 10 not started.
     *
     * @param  array<int, list<Mahasiswa>>  $mahasiswa
     * @param  array<int, list<Kelas>>  $kelasLalu
     * @param  array<int, list<Kelas>>  $kelasKini
     */
    private function krs(array $mahasiswa, array $kelasLalu, array $kelasKini, Semester $lalu, Semester $kini): void
    {
        foreach ($mahasiswa as $prodiId => $students) {
            $skala = Skala::untuk($prodiId);
            foreach ($students as $m) {
                $krs = Krs::withoutDataScope()->create(['mahasiswa_id' => $m->id, 'semester_id' => $lalu->id, 'prodi_id' => $prodiId, 'dosen_wali_id' => $m->dosen_wali_id,
                    'status' => Krs::DISETUJUI, 'batas_sks' => 24]);
                foreach ($kelasLalu[$prodiId] as $k) {
                    $angka = (float) mt_rand(50, 98);
                    $nilai = $skala->nilai($angka);
                    $krs->detail()->create(['kelas_id' => $k->id, 'mata_kuliah_id' => $k->mata_kuliah_id, 'sks' => $k->mataKuliah->sks ?? 2,
                        'nilai_angka' => $angka, 'nilai_huruf' => $nilai['huruf'], 'bobot' => $nilai['bobot']]);
                }
            }
        }
        foreach ($kelasLalu as $classes) {
            foreach ($classes as $k) {
                $k->forceFill(['nilai_dikunci_at' => $lalu->selesai ?? now()->subMonths(2)])->save();
            }
        }

        // Current term: credit limit and last-term IPS as the KRS screen computes them.
        $service = app(KrsService::class);
        foreach ($mahasiswa as $prodiId => $students) {
            foreach (array_slice($students, 0, 40) as $i => $m) {
                $batas = $service->batasSks($m, $kini);
                $now = Krs::withoutDataScope()->create(['mahasiswa_id' => $m->id, 'semester_id' => $kini->id, 'prodi_id' => $prodiId, 'dosen_wali_id' => $m->dosen_wali_id,
                    'status' => $i < 20 ? Krs::DISETUJUI : Krs::DIAJUKAN, 'batas_sks' => $batas['sks'], 'ips_lalu' => $batas['ips']]);
                foreach ($kelasKini[$prodiId] as $k) {
                    $now->detail()->create(['kelas_id' => $k->id, 'mata_kuliah_id' => $k->mata_kuliah_id, 'sks' => $k->mataKuliah->sks ?? 2]);
                }
            }
        }
    }

    /**
     * UKT rate per program and a bill for every student this term; 30 of 50 paid.
     *
     * @param  list<Prodi>  $prodi
     * @param  array<int, list<Mahasiswa>>  $mahasiswa
     */
    private function tagihan(array $prodi, array $mahasiswa, Semester $kini): void
    {
        foreach ($prodi as $pi => $p) {
            $nominal = 4000000 + $pi * 500000;
            Tarif::query()->create(['prodi_id' => $p->id, 'jenis' => 'ukt', 'nama' => 'UKT '.str_replace(' (Demo)', '', $p->getTranslation('nama', 'id')), 'nominal' => $nominal, 'aktif' => true]);
            foreach ($mahasiswa[$p->id] as $i => $m) {
                $t = Tagihan::withoutDataScope()->create(['mahasiswa_id' => $m->id, 'prodi_id' => $p->id, 'semester_id' => $kini->id, 'jenis' => 'ukt',
                    'subtotal' => $nominal, 'total' => $nominal, 'jatuh_tempo' => now()->addDays(30)->toDateString()]);
                $t->items()->create(['nama' => 'UKT', 'nominal' => $nominal]);
                if ($i < 30) {
                    Pembayaran::withoutDataScope()->create(['tagihan_id' => $t->id, 'prodi_id' => $p->id, 'jumlah' => $nominal, 'metode' => 'transfer',
                        'tanggal' => now()->subDays(mt_rand(1, 20)), 'status' => Pembayaran::DITERIMA]);
                    $t->hitungUlang();
                }
            }
        }
    }
}
