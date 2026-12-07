<?php

use Illuminate\Support\Facades\Route;

// Master pages: table + create/edit drawer (pengurus uses the institution permissions).
foreach (['wilayah' => 'wilayah', 'perangkat' => 'perangkat', 'lembaga' => 'lembaga', 'pengurus' => 'lembaga',
    'kabar' => 'kabar', 'kategori' => 'kategori', 'pengumuman' => 'pengumuman', 'agenda' => 'agenda',
    'potensi' => 'potensi', 'potensi-kategori' => 'potensi', 'umkm' => 'umkm', 'produk' => 'umkm', 'album' => 'galeri', 'video' => 'galeri'] as $master => $permission) {
    $grup = ! in_array($master, ['wilayah', 'perangkat', 'lembaga', 'pengurus'], true) ? 'group_situs' : 'group_desa';
    Route::view($master, 'desa::admin.master', ['master' => $master, 'izin' => $permission, 'grup' => $grup])
        ->middleware("can:desa.{$permission}.view")->name($master);
}

// Village profile texts & geography (spec 50 §4).
Route::view('profil', 'desa::admin.profil')->middleware('can:desa.profil.update')->name('profil');
