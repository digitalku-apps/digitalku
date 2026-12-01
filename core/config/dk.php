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

    /*
    |--------------------------------------------------------------------------
    | Modules
    |--------------------------------------------------------------------------
    |
    | Modules are discovered from Composer packages of type "digitalku-module".
    | Extra directories (glob patterns) containing a module.json can be added
    | here, e.g. base_path('modules/*') for app-local modules.
    |
    */

    'modules' => [
        'paths' => [],
    ],

];
