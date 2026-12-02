<?php

use App\Siakad\Akademik\Models\Kurikulum;
use Illuminate\Support\Facades\Route;

foreach (['fakultas', 'prodi', 'semester', 'ruang', 'matakuliah', 'kurikulum', 'dosen', 'mahasiswa'] as $master) {
    Route::view($master, 'siakad::admin.master', ['master' => $master])
        ->middleware("can:siakad.{$master}.view")->name($master);
}

Route::get('kurikulum/{kurikulum}', fn (int $kurikulum) => view('siakad::admin.kurikulum', ['kurikulum' => Kurikulum::query()->findOrFail($kurikulum)]))
    ->whereNumber('kurikulum')->middleware('can:siakad.kurikulum.view')->name('kurikulum.show');
