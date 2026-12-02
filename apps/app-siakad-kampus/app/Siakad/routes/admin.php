<?php

use App\Siakad\Akademik\Models\Kurikulum;
use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Akademik\Models\Ruang;
use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Krs\Akses;
use App\Siakad\Krs\KrsService;
use App\Siakad\Krs\Models\Krs;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Perkuliahan\Models\Jadwal;
use App\Siakad\Perkuliahan\Models\Kelas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

foreach (['fakultas', 'prodi', 'semester', 'ruang', 'matakuliah', 'kurikulum', 'dosen', 'mahasiswa', 'kelas'] as $master) {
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
