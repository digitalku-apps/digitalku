<?php

use App\News\Iklan\KlikController;
use App\News\Komentar\KomentarController;
use App\News\Situs\ArsipController;
use App\News\Situs\ArtikelController;
use App\News\Situs\BerandaController;
use App\News\Situs\FeedController;
use App\News\Situs\HalamanController;
use App\News\Situs\Portal;
use App\News\Situs\SitemapNewsController;
use App\News\Statistik\BacaController;
use Digitalku\Core\Localization\Locales;
use Illuminate\Support\Facades\Route;

// Google News sitemap (content is single-language: no language prefix).
// Read counter beacon (spec 40 §9): sent after the article page has loaded; CSRF-exempt in bootstrap/app.php.
Route::post('baca/{artikel}', BacaController::class)->whereNumber('artikel')->middleware('throttle:60,1')->name('news.baca');

// Ad click: counted, then redirected to the advertiser (spec 40 §8).
Route::get('iklan/{iklan}/klik', KlikController::class)->whereNumber('iklan')->middleware('throttle:60,1')->name('iklan.klik');

Route::get('sitemap-news.xml', SitemapNewsController::class)->middleware(['dk.frontend'])->name('sitemap.news');

// Section slugs never equal a language code or a fixed route (spec 40 §4).
$rubrik = '(?!(?:'.implode('|', array_map('preg_quote', [...array_keys(Locales::all()), ...Portal::RESERVED])).')$)[a-z0-9]+(?:-[a-z0-9]+)*';
$slug = '[a-z0-9]+(?:-[a-z0-9]+)*';

Route::dkLocalized(function () use ($rubrik, $slug) {
    Route::get('/', [BerandaController::class, 'index'])->name('home');

    Route::get('cari', [ArsipController::class, 'cari'])->name('cari');
    Route::get('indeks', [ArsipController::class, 'indeks'])->name('indeks');
    Route::get('tag/{slug}', [ArsipController::class, 'tag'])->where('slug', $slug)->name('tag');
    Route::get('topik/{slug}', [ArsipController::class, 'topik'])->where('slug', $slug)->name('topik');
    Route::get('penulis/{slug}', [ArsipController::class, 'penulis'])->where('slug', $slug)->name('penulis');

    Route::get('halaman/{slug}', [HalamanController::class, 'halaman'])->where('slug', $slug)->name('halaman');
    Route::get('kontak', [HalamanController::class, 'kontak'])->name('kontak');
    Route::post('kontak', [HalamanController::class, 'kirim'])->middleware('throttle:5,10')->name('kontak.kirim');

    Route::post('komentar/{artikel}', [KomentarController::class, 'kirim'])->whereNumber('artikel')->middleware('throttle:5,10')->name('komentar.kirim');

    Route::get('rss', [FeedController::class, 'semua'])->name('rss');
    Route::get('rss/{rubrik}', [FeedController::class, 'rubrik'])->where('rubrik', $slug)->name('rss.rubrik');

    Route::get('berita/{tahun}/{bulan}/{tanggal}/{slug}', [ArtikelController::class, 'show'])
        ->where(['tahun' => '\d{4}', 'bulan' => '\d{2}', 'tanggal' => '\d{2}', 'slug' => $slug])->name('artikel.tanggal');
    Route::get('{rubrik}', [ArsipController::class, 'rubrik'])->where('rubrik', $rubrik)->name('rubrik');
    Route::get('{rubrik}/{slug}', [ArtikelController::class, 'show'])->where(['rubrik' => $rubrik, 'slug' => $slug])->name('artikel');
});
