<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application identity
    |--------------------------------------------------------------------------
    |
    | Machine name of the host application, e.g. "app-siakad-kampus".
    | Used by the theme engine, installer and updater.
    |
    */

    'app' => env('DK_APP', 'app'),

    /*
    |--------------------------------------------------------------------------
    | Admin area
    |--------------------------------------------------------------------------
    */

    'admin' => [
        'prefix' => env('DK_ADMIN_PREFIX', 'admin'),
        'middleware' => ['web'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Database table prefix for Digitalku tables
    |--------------------------------------------------------------------------
    */

    'table_prefix' => 'dk_',

];
