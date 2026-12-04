<?php

use App\Siakad\Akademik\Models\Kurikulum;
use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Akademik\Models\Ruang;
use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Keuangan\Akses as KeuanganAkses;
use App\Siakad\Keuangan\KeuanganController;
use App\Siakad\Keuangan\Models\Tagihan;
use App\Siakad\Krs\Akses;
use App\Siakad\Krs\KrsService;
use App\Siakad\Krs\Models\Krs;
use App\Siakad\Nilai\Akses as NilaiAkses;
use App\Siakad\Nilai\NilaiController;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Pengumuman\Penerima;
use App\Siakad\Perkuliahan\Models\Jadwal;
use App\Siakad\Perkuliahan\Models\Kelas;
use App\Siakad\Pmb\BerkasController as PmbBerkas;
use App\Siakad\Pmb\Models\Pendaftar;
use App\Siakad\Presensi\Akses as PresensiAkses;
use App\Siakad\Presensi\Kehadiran;
use App\Siakad\Presensi\Models\Pertemuan;
use App\Siakad\Presensi\Models\Presensi;
use App\Siakad\Wisuda\Models\Periode as WisudaPeriode;
use App\Siakad\Wisuda\Models\Peserta as WisudaPeserta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

foreach (['fakultas', 'prodi', 'semester', 'ruang', 'matakuliah', 'kurikulum', 'dosen', 'mahasiswa', 'kelas', 'tarif', 'dispensasi', 'pengumuman', 'halaman'] as $master) {
    Route::view($master, 'siakad::admin.master', ['master' => $master])
        ->middleware("can:siakad.{$master}.view")->name($master);
}

Route::get('kurikulum/{kurikulum}', fn (int $kurikulum) => view('siakad::admin.kurikulum', ['kurikulum' => Kurikulum::query()->findOrFail($kurikulum)]))
    ->whereNumber('kurikulum')->middleware('can:siakad.kurikulum.view')->name('kurikulum.show');

Route::get('kelas/{kelas}', fn (int $kelas) => view('siakad::admin.kelas', ['kelas' => Kelas::query()->with(['semester', 'prodi', 'mataKuliah'])->findOrFail($kelas)]))
    ->whereNumber('kelas')->middleware('can:siakad.kelas.view')->name('kelas.show');

Route::view('jadwal', 'siakad::admin.jadwal')->middleware('can:siakad.kelas.view')->name('jadwal');

Route::get('jadwal/cetak', function (Request $request) {
    $filters = ['semester' => (string) $request->query('semester', (string) Semester::active()?->id), 'prodi' => (string) $request->query('prodi', ''),
        'dosen' => (string) $request->query('dosen', ''), 'ruang' => (string) $request->query('ruang', '')];
    $subtitle = array_filter([
        $filters['prodi'] !== '' ? Prodi::query()->find((int) $filters['prodi'])?->label() : null,
        $filters['dosen'] !== '' ? Dosen::withoutDataScope()->find((int) $filters['dosen'])?->namaLengkap() : null,
        $filters['ruang'] !== '' ? Ruang::query()->find((int) $filters['ruang'])?->kode : null,
    ]);

    return view('siakad::print.jadwal', ['slots' => Jadwal::forTimetable($filters), 'semester' => Semester::query()->find((int) $filters['semester']), 'subtitle' => $subtitle]);
})->middleware('can:siakad.kelas.view')->name('jadwal.cetak');

// KRS (spec 20 §7). Access to one KRS is decided by Akses (owner / advisor / scoped staff).
Route::get('krs-saya', function () {
    $mahasiswa = app(Akses::class)->mahasiswaOf(auth()->user());
    $semester = Semester::active();
    $krs = null;
    $reason = null;
    if ($mahasiswa === null) {
        $reason = __('siakad::siakad.krs.not_student');
    } elseif ($semester === null) {
        $reason = __('siakad::siakad.krs.err.no_semester');
    } else {
        $krs = app(KrsService::class)->forMahasiswa($mahasiswa, $semester);
    }

    return view('siakad::admin.krs-saya', ['krs' => $krs, 'semester' => $semester, 'reason' => $reason]);
})->middleware('can:siakad.krs.isi')->name('krs.saya');

Route::view('krs', 'siakad::admin.krs-index')->middleware('can:siakad.krs.view')->name('krs');
Route::view('perwalian', 'siakad::admin.perwalian')->middleware('can:siakad.krs.approve')->name('perwalian');

Route::get('krs/{krs}', function (int $krs) {
    $record = Krs::withoutDataScope()->with(['mahasiswa.prodi', 'semester'])->findOrFail($krs);
    $akses = app(Akses::class);
    abort_unless($akses->canView(auth()->user(), $record), 403);
    $back = $akses->isOwner(auth()->user(), $record) ? route('dk.siakad.admin.krs.saya')
        : (auth()->user()?->can('siakad.krs.view') ? route('dk.siakad.admin.krs') : route('dk.siakad.admin.perwalian'));

    return view('siakad::admin.krs', ['krs' => $record, 'back' => $back]);
})->whereNumber('krs')->name('krs.show');

Route::get('krs/{krs}/cetak', function (int $krs) {
    $record = Krs::withoutDataScope()->with(['mahasiswa.prodi', 'semester', 'dosenWali', 'detail.mataKuliah', 'detail.kelas.jadwal.ruang'])->findOrFail($krs);
    abort_unless(app(Akses::class)->canView(auth()->user(), $record) && $record->status === Krs::DISETUJUI, 403);

    return view('siakad::print.krs', ['krs' => $record]);
})->whereNumber('krs')->name('krs.cetak');

// Presensi (spec 20 §8). Per-class access is decided by Presensi\Akses.
Route::get('presensi/kelas/{kelas}', function (int $kelas) {
    $record = Kelas::withoutDataScope()->with(['semester', 'prodi', 'mataKuliah'])->findOrFail($kelas);
    $akses = app(PresensiAkses::class);
    abort_unless($akses->canView(auth()->user(), $record), 403);
    $back = $akses->isPengampu(auth()->user(), $record) ? route('dk.siakad.admin.mengajar') : route('dk.siakad.admin.kelas');

    return view('siakad::admin.presensi', ['kelas' => $record, 'back' => $back]);
})->whereNumber('kelas')->name('presensi.kelas');

Route::get('mengajar', function () {
    $dosen = app(Akses::class)->dosenOf(auth()->user());
    $semester = Semester::active();
    $kelas = $dosen === null || $semester === null ? collect() : Kelas::withoutDataScope()->where('semester_id', $semester->id)
        ->whereHas('dosen', fn ($q) => $q->whereKey($dosen->id))->with(['mataKuliah', 'jadwal.ruang'])->withCount('pertemuan')->get()
        ->sortBy(fn (Kelas $k) => $k->label())->values();
    $kehadiran = app(Kehadiran::class);
    $peserta = $kelas->mapWithKeys(fn (Kelas $k) => [$k->id => $kehadiran->peserta($k)->count()])->all();

    return view('siakad::admin.mengajar', ['dosen' => $dosen, 'semester' => $semester, 'kelas' => $kelas, 'peserta' => $peserta]);
})->middleware('can:siakad.presensi.isi')->name('mengajar');

Route::get('presensi-saya', function () {
    $mahasiswa = app(Akses::class)->mahasiswaOf(auth()->user());
    $semester = Semester::active();
    $rows = [];
    if ($mahasiswa !== null && $semester !== null) {
        $kehadiran = app(Kehadiran::class);
        $kelasIds = DB::table('sia_krs_detail as d')->join('sia_krs as k', 'k.id', '=', 'd.krs_id')
            ->where('k.mahasiswa_id', $mahasiswa->id)->where('k.semester_id', $semester->id)->where('k.status', Krs::DISETUJUI)->pluck('d.kelas_id');
        foreach (Kelas::withoutDataScope()->whereIn('id', $kelasIds)->with('mataKuliah')->get() as $k) {
            $pertemuan = Pertemuan::query()->where('kelas_id', $k->id)->orderBy('ke')->get();
            $persen = $kehadiran->persen($mahasiswa, $k);
            $rows[] = [
                'kelas' => $k, 'pertemuan' => $pertemuan, 'persen' => $persen,
                'memenuhi' => $persen === null || $persen >= Kehadiran::minimal(),
                'status' => Presensi::query()->where('mahasiswa_id', $mahasiswa->id)->whereIn('pertemuan_id', $pertemuan->pluck('id'))->pluck('status', 'pertemuan_id')->all(),
            ];
        }
    }

    return view('siakad::admin.presensi-saya', ['mahasiswa' => $mahasiswa, 'semester' => $semester, 'rows' => $rows, 'minimal' => Kehadiran::minimal()]);
})->middleware('can:siakad.presensi.self')->name('presensi.saya');

// Nilai, KHS, transkrip (spec 20 §9). Access: Nilai\Akses.
Route::get('nilai/kelas/{kelas}', function (int $kelas) {
    $record = Kelas::withoutDataScope()->with(['semester', 'prodi', 'mataKuliah'])->findOrFail($kelas);
    $akses = app(NilaiAkses::class);
    abort_unless($akses->canView(auth()->user(), $record), 403);
    $back = $akses->isPengampu(auth()->user(), $record) ? route('dk.siakad.admin.mengajar') : route('dk.siakad.admin.kelas');

    return view('siakad::admin.nilai', ['kelas' => $record, 'back' => $back]);
})->whereNumber('kelas')->name('nilai.kelas');

Route::get('khs', [NilaiController::class, 'khs'])->middleware('can:siakad.nilai.self')->name('khs');
Route::get('transkrip', [NilaiController::class, 'transkrip'])->middleware('can:siakad.nilai.self')->name('transkrip');
Route::get('nilai/mahasiswa/{mahasiswa}/khs', [NilaiController::class, 'khs'])->whereNumber('mahasiswa')->name('nilai.mahasiswa.khs');
Route::get('nilai/mahasiswa/{mahasiswa}/transkrip', [NilaiController::class, 'transkrip'])->whereNumber('mahasiswa')->name('nilai.mahasiswa.transkrip');

// Keuangan (spec 20 §10). Access: Keuangan\Akses.
Route::get('keuangan/pembayaran/{pembayaran}/kuitansi', [KeuanganController::class, 'kuitansi'])->whereNumber('pembayaran')->name('keuangan.kuitansi');
Route::get('keuangan/pembayaran/{pembayaran}/bukti', [KeuanganController::class, 'bukti'])->whereNumber('pembayaran')->name('keuangan.bukti');
Route::view('keuangan/tagihan', 'siakad::admin.tagihan')->middleware('can:siakad.tagihan.view')->name('keuangan.tagihan');
Route::view('keuangan/tagihan/massal', 'siakad::admin.tagihan-massal')->middleware('can:siakad.tagihan.create')->name('keuangan.massal');
Route::view('keuangan/laporan', 'siakad::admin.laporan-penerimaan')->middleware('can:siakad.tagihan.view')->name('keuangan.laporan');
Route::view('keuangan/pembayaran', 'siakad::admin.pembayaran')->middleware('can:siakad.tagihan.verify')->name('keuangan.pembayaran');
Route::get('keuangan/tagihan/{tagihan}', function (int $tagihan) {
    $record = Tagihan::withoutDataScope()->with('mahasiswa')->findOrFail($tagihan);
    $akses = app(KeuanganAkses::class);
    abort_unless($akses->canViewTagihan(auth()->user(), $record), 403);

    return view('siakad::admin.tagihan-detail', ['tagihan' => $record, 'staff' => ! $akses->isOwner(auth()->user(), $record)]);
})->whereNumber('tagihan')->name('keuangan.tagihan.show');
Route::get('tagihan-saya', function () {
    $mahasiswa = app(KeuanganAkses::class)->mahasiswaOf(auth()->user());
    $tagihan = $mahasiswa === null ? collect() : Tagihan::withoutDataScope()->with('semester')->where('mahasiswa_id', $mahasiswa->id)
        ->where('user_id', auth()->id())->latest('id')->get();

    return view('siakad::admin.tagihan-saya', ['tagihan' => $tagihan, 'sisa' => $tagihan->filter->terbuka()->sum(fn (Tagihan $t) => $t->sisa())]);
})->middleware('can:siakad.tagihan.self')->name('tagihan.saya');

// Announcements for the signed-in user (students, lecturers, staff) — spec 20 §11.
Route::get('pengumuman/baca', fn () => view('siakad::admin.pengumuman-baca', [
    'pengumuman' => app(Penerima::class)->untuk(auth()->user())->with('prodi')->paginate(20),
]))->name('pengumuman.baca');

// Lecturer evaluation by students (EDOM).
Route::view('edom', 'siakad::admin.edom', ['page' => 'isi'])->middleware('can:siakad.edom.isi')->name('edom.isi');
Route::view('edom/hasil', 'siakad::admin.edom', ['page' => 'hasil'])->name('edom.hasil'); // lecturers (own) or staff (scope): checked by the component
Route::view('edom/pertanyaan', 'siakad::admin.edom', ['page' => 'pertanyaan'])->middleware('can:siakad.edom.view')->name('edom.pertanyaan');

// PMB (spec 22 §2): applicants (scoped by first-choice program) and admission waves.
Route::view('pmb', 'siakad::admin.pmb', ['page' => 'pendaftar'])->middleware('can:siakad.pmb.view')->name('pmb');
Route::view('pmb/gelombang', 'siakad::admin.pmb', ['page' => 'gelombang'])->middleware('can:siakad.pmb.view')->name('pmb.gelombang');
Route::get('pmb/{pendaftar}', fn (int $pendaftar) => view('siakad::admin.pmb', ['page' => 'detail', 'pendaftar' => Pendaftar::query()->findOrFail($pendaftar)]))
    ->whereNumber('pendaftar')->middleware('can:siakad.pmb.view')->name('pmb.show');
Route::get('pmb/{pendaftar}/berkas/{jenis}', PmbBerkas::class)->whereNumber('pendaftar')->whereIn('jenis', ['foto', 'ijazah'])
    ->middleware('can:siakad.pmb.view')->name('pmb.berkas');

// Graduation & yudisium (spec 22 §3).
Route::view('wisuda-saya', 'siakad::admin.wisuda', ['page' => 'saya'])->middleware('can:siakad.wisuda.daftar')->name('wisuda.saya');
Route::view('wisuda', 'siakad::admin.wisuda', ['page' => 'peserta'])->middleware('can:siakad.wisuda.view')->name('wisuda');
Route::view('wisuda/periode', 'siakad::admin.wisuda', ['page' => 'periode'])->middleware('can:siakad.wisuda.view')->name('wisuda.periode');
Route::get('wisuda/{periode}/cetak', fn (int $periode) => view('siakad::print.wisuda', [
    'periode' => $p = WisudaPeriode::query()->findOrFail($periode),
    'peserta' => WisudaPeserta::query()->with(['mahasiswa', 'prodi'])->where('periode_id', $p->id)->where('status', WisudaPeserta::DISETUJUI)
        ->get()->sortBy(fn (WisudaPeserta $x) => [(string) $x->prodi?->kode, (string) $x->mahasiswa?->nim])->values(),
]))->whereNumber('periode')->middleware('can:siakad.wisuda.view')->name('wisuda.cetak');
// Diplomas: one graduate, or every graduate of a period (yudisium done).
Route::get('wisuda/ijazah/{peserta}', fn (int $peserta) => view('siakad::print.ijazah', [
    'lulusan' => WisudaPeserta::query()->with(['mahasiswa', 'prodi.fakultas'])->whereNotNull('tanggal_yudisium')->whereKey($peserta)->get()->all() ?: abort(404),
]))->whereNumber('peserta')->middleware('can:siakad.wisuda.view')->name('wisuda.ijazah');
Route::get('wisuda/{periode}/ijazah', fn (int $periode) => view('siakad::print.ijazah', [
    'lulusan' => WisudaPeserta::query()->with(['mahasiswa', 'prodi.fakultas'])->where('periode_id', WisudaPeriode::query()->findOrFail($periode)->id)
        ->whereNotNull('tanggal_yudisium')->get()->sortBy(fn (WisudaPeserta $x) => [(string) $x->prodi?->kode, (string) $x->mahasiswa?->nim])->values()->all(),
]))->whereNumber('periode')->middleware('can:siakad.wisuda.view')->name('wisuda.ijazah.periode');

// Alumni & tracer study (spec 22 §4).
Route::view('tracer-study', 'siakad::admin.tracer', ['page' => 'isi'])->middleware('can:siakad.tracer.isi')->name('tracer.isi');
Route::view('alumni', 'siakad::admin.tracer', ['page' => 'alumni'])->middleware('can:siakad.tracer.view')->name('tracer.alumni');
