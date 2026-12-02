<?php

use Illuminate\Support\Facades\Route;

foreach (['fakultas', 'prodi', 'semester', 'ruang'] as $master) {
    Route::view($master, 'siakad::admin.master', ['master' => $master])
        ->middleware("can:siakad.{$master}.view")->name($master);
}
