<?php

use App\Desa\Penduduk\PendudukController;
use App\Desa\Pengaduan\PengaduanController;
use App\Desa\Surat\SuratController;
use Illuminate\Support\Facades\Route;

// Master pages: table + create/edit drawer (pengurus uses the institution permissions).
foreach (['wilayah' => 'wilayah', 'perangkat' => 'perangkat', 'lembaga' => 'lembaga', 'pengurus' => 'lembaga',
    'kabar' => 'kabar', 'kategori' => 'kategori', 'pengumuman' => 'pengumuman', 'agenda' => 'agenda',
    'potensi' => 'potensi', 'potensi-kategori' => 'potensi', 'umkm' => 'umkm', 'produk' => 'umkm', 'album' => 'galeri', 'video' => 'galeri',
    'apbdes' => 'apbdes', 'apbdes-baris' => 'apbdes', 'dokumen' => 'dokumen', 'penduduk' => 'penduduk', 'surat-jenis' => 'surat-jenis', 'halaman' => 'halaman'] as $master => $permission) {
    $grup = match (true) {
        in_array($master, ['wilayah', 'perangkat', 'lembaga', 'pengurus'], true) => 'group_desa',
        in_array($master, ['apbdes', 'apbdes-baris', 'dokumen'], true) => 'group_transparansi',
        in_array($master, ['penduduk', 'surat-jenis'], true) => 'group_layanan',
        default => 'group_situs',
    };
    Route::view($master, 'desa::admin.master', ['master' => $master, 'izin' => $permission, 'grup' => $grup])
        ->middleware("can:desa.{$permission}.view")->name($master);
}

// Village profile texts & geography (spec 50 §4).
Route::view('profil', 'desa::admin.profil')->middleware('can:desa.profil.update')->name('profil');

// Resident detail (spec 50 §9).
Route::get('penduduk/{penduduk}', [PendudukController::class, 'show'])->whereNumber('penduduk')
    ->middleware('can:desa.penduduk.view')->name('penduduk.show');

// Letters: requests, archive, private downloads (spec 50 §10).
Route::get('surat', [SuratController::class, 'index'])->middleware('can:desa.surat.view')->name('surat');
Route::get('surat/{surat}/unduh', [SuratController::class, 'unduh'])->whereNumber('surat')->middleware('can:desa.surat.view')->name('surat.unduh');
Route::get('surat/{surat}/lampiran/{index}', [SuratController::class, 'lampiran'])->whereNumber(['surat', 'index'])
    ->middleware('can:desa.surat.view')->name('surat.lampiran');

// Complaints (spec 50 §11).
Route::get('pengaduan', [PengaduanController::class, 'index'])->middleware('can:desa.pengaduan.view')->name('pengaduan');
Route::get('pengaduan/{pengaduan}/foto/{index}', [PengaduanController::class, 'foto'])->whereNumber(['pengaduan', 'index'])
    ->middleware('can:desa.pengaduan.view')->name('pengaduan.foto');

// Village reports (spec 50 §16 step 10).
Route::view('laporan', 'desa::admin.laporan')->middleware('can:desa.laporan.view')->name('laporan');
