<?php

use Illuminate\Support\Facades\Route;

foreach (['rubrik', 'tag', 'topik', 'penulis'] as $master) {
    Route::view($master, 'news::admin.master', ['master' => $master])
        ->middleware("can:news.{$master}.view")->name($master);
}
