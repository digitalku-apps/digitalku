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
    | Front-end assets
    |--------------------------------------------------------------------------
    |
    | Vite entry points of the host app. They must import the core styles and
    | script (resources/css/dk.css and resources/js/dk.js).
    |
    */

    'assets' => [
        'vite' => ['resources/css/app.css', 'resources/js/app.js'],
    ],

    /* Locales written right-to-left. */
    'rtl_locales' => ['ar'],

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

    /*
    |--------------------------------------------------------------------------
    | Audit log
    |--------------------------------------------------------------------------
    |
    | Extra key fragments whose values are never written to the audit log
    | (password, secret, token, recovery_codes, api_key, private_key are
    | always masked). Retention: Settings → System → Data retention.
    |
    */

    'audit' => [
        'sensitive' => [],
    ],

];
