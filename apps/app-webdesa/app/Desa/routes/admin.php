<?php

use App\Desa\Penduduk\PendudukController;
use Illuminate\Support\Facades\Route;

// Master pages: table + create/edit drawer (pengurus uses the institution permissions).
foreach (['wilayah' => 'wilayah', 'perangkat' => 'perangkat', 'lembaga' => 'lembaga', 'pengurus' => 'lembaga',
    'kabar' => 'kabar', 'kategori' => 'kategori', 'pengumuman' => 'pengumuman', 'agenda' => 'agenda',
    'potensi' => 'potensi', 'potensi-kategori' => 'potensi', 'umkm' => 'umkm', 'produk' => 'umkm', 'album' => 'galeri', 'video' => 'galeri',
    'apbdes' => 'apbdes', 'apbdes-baris' => 'apbdes', 'dokumen' => 'dokumen', 'penduduk' => 'penduduk'] as $master => $permission) {
    $grup = match (true) {
        in_array($master, ['wilayah', 'perangkat', 'lembaga', 'pengurus'], true) => 'group_desa',
        in_array($master, ['apbdes', 'apbdes-baris', 'dokumen'], true) => 'group_transparansi',
        $master === 'penduduk' => 'group_layanan',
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
