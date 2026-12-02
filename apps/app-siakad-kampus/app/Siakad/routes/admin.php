<?php

use App\Siakad\Akademik\Models\Kurikulum;
use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Akademik\Models\Ruang;
use App\Siakad\Akademik\Models\Semester;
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
