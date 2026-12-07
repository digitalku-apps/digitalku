<?php

use App\Desa\Situs\BerandaController;
use App\Desa\Situs\HalamanController;
use App\Desa\Situs\KabarController;
use App\Desa\Situs\LayananController;
use App\Desa\Situs\PengaduanController;
use App\Desa\Situs\PotensiController;
use App\Desa\Situs\ProfilController;
use App\Desa\Situs\StatistikController;
use App\Desa\Situs\TransparansiController;
use Illuminate\Support\Facades\Route;

$slug = '[a-z0-9]+(?:-[a-z0-9]+)*';

Route::dkLocalized(function () use ($slug) {
    Route::get('/', [BerandaController::class, 'index'])->name('home');

    Route::get('profil', [ProfilController::class, 'profil'])->name('profil');
    Route::get('pemerintahan', [ProfilController::class, 'pemerintahan'])->name('pemerintahan');
    Route::get('lembaga', [ProfilController::class, 'lembaga'])->name('lembaga');
    Route::get('lembaga/{slug}', [ProfilController::class, 'lembagaShow'])->where('slug', $slug)->name('lembaga.show');

    Route::get('kabar', [KabarController::class, 'index'])->name('kabar');
    Route::get('kabar/kategori/{slug}', [KabarController::class, 'kategori'])->where('slug', $slug)->name('kabar.kategori');
    Route::get('kabar/{slug}', [KabarController::class, 'show'])->where('slug', $slug)->name('kabar.show');
    Route::get('pengumuman', [KabarController::class, 'pengumuman'])->name('pengumuman');
    Route::get('agenda', [KabarController::class, 'agenda'])->name('agenda');
    Route::get('rss', [KabarController::class, 'rss'])->name('rss');

    Route::get('potensi', [PotensiController::class, 'potensi'])->name('potensi');
    Route::get('potensi/{slug}', [PotensiController::class, 'potensiShow'])->where('slug', $slug)->name('potensi.show');
    Route::get('umkm', [PotensiController::class, 'umkm'])->name('umkm');
    Route::get('umkm/{slug}', [PotensiController::class, 'umkmShow'])->where('slug', $slug)->name('umkm.show');
    Route::get('galeri', [PotensiController::class, 'galeri'])->name('galeri');
    Route::get('galeri/{slug}', [PotensiController::class, 'album'])->where('slug', $slug)->name('galeri.album');

    Route::get('transparansi', [TransparansiController::class, 'apbdes'])->name('transparansi');
    Route::get('transparansi/dokumen', [TransparansiController::class, 'dokumen'])->name('transparansi.dokumen');
    Route::get('transparansi/dokumen/{slug}/unduh', [TransparansiController::class, 'unduh'])->where('slug', $slug)->name('transparansi.unduh');

    Route::get('statistik', [StatistikController::class, 'index'])->name('statistik');

    Route::get('layanan', [LayananController::class, 'index'])->name('layanan');
    Route::get('layanan/surat', [LayananController::class, 'ajukan'])->name('layanan.ajukan');
    Route::post('layanan/surat/verifikasi', [LayananController::class, 'verifikasi'])->middleware('throttle:desa-layanan')->name('layanan.verifikasi');
    Route::post('layanan/surat/kirim', [LayananController::class, 'kirim'])->middleware('throttle:desa-layanan')->name('layanan.kirim');
    Route::post('layanan/surat/keluar', [LayananController::class, 'keluar'])->name('layanan.keluar');
    Route::get('layanan/surat/terkirim', [LayananController::class, 'terkirim'])->name('layanan.terkirim');
    Route::get('layanan/surat/status', [LayananController::class, 'status'])->middleware('throttle:30,1')->name('layanan.status');
    Route::post('layanan/surat/unduh', [LayananController::class, 'unduh'])->middleware('throttle:desa-layanan')->name('layanan.unduh');
    Route::get('surat/cek/{kode}', [LayananController::class, 'cek'])->middleware('throttle:30,1')->name('surat.cek');
    Route::get('pengaduan', [PengaduanController::class, 'index'])->name('pengaduan');
    Route::get('pengaduan/buat', [PengaduanController::class, 'form'])->name('pengaduan.buat');
    Route::post('pengaduan/buat', [PengaduanController::class, 'kirim'])->middleware('throttle:desa-layanan')->name('pengaduan.kirim');
    Route::get('pengaduan/terkirim', [PengaduanController::class, 'terkirim'])->name('pengaduan.terkirim');
    Route::get('pengaduan/status', [PengaduanController::class, 'status'])->middleware('throttle:30,1')->name('pengaduan.status');

    Route::get('halaman/{slug}', [HalamanController::class, 'halaman'])->where('slug', $slug)->name('halaman');
    Route::get('kontak', [HalamanController::class, 'kontak'])->name('kontak');
    Route::post('kontak', [HalamanController::class, 'kirim'])->middleware('throttle:desa-layanan')->name('kontak.kirim');
});
