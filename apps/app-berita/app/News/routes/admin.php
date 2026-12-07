<?php

use App\News\Artikel\Models\Article;
use Illuminate\Support\Facades\Route;

foreach (['rubrik', 'tag', 'topik', 'penulis', 'halaman', 'iklan'] as $master) {
    Route::view($master, 'news::admin.master', ['master' => $master])
        ->middleware("can:news.{$master}.view")->name($master);
}

// Articles (spec 40 §4–5): list, full-page editor.
Route::view('artikel', 'news::admin.artikel')->middleware('can:news.artikel.view')->name('artikel');
Route::get('artikel/baru', fn () => view('news::admin.artikel-editor', ['artikel' => null]))
    ->middleware('can:news.artikel.create')->name('artikel.create');
Route::get('artikel/{artikel}', fn (int $artikel) => view('news::admin.artikel-editor', ['artikel' => Article::query()->findOrFail($artikel)]))
    ->whereNumber('artikel')->middleware('can:news.artikel.view')->name('artikel.edit');

// Comment moderation + blocked commenters (spec 40 §7).
Route::view('komentar', 'news::admin.komentar')->middleware('can:news.komentar.view')->name('komentar');
