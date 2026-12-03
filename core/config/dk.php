<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application identity
    |--------------------------------------------------------------------------
    |
    | Machine name of the host application, e.g. "app-siakad-kampus".
    | Used by the theme engine, installer and updater. Falls back to the
    | "name" in the app's app.json (e.g. before .env exists during install).
    |
    */

    'app' => env('DK_APP', is_file(base_path('app.json'))
        ? (json_decode((string) file_get_contents(base_path('app.json')), true)['name'] ?? 'app')
        : 'app'),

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
    | Support contact
    |--------------------------------------------------------------------------
    |
    | Shown whenever the system fails (error pages, failed admin requests),
    | so users know whom to tell.
    |
    */

    'support' => [
        'email' => env('DK_SUPPORT_EMAIL', 'support@digitalku.com'),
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
    | Frontend themes
    |--------------------------------------------------------------------------
    |
    | Themes are discovered from Composer packages of type "digitalku-theme"
    | (the package folder or each sub-folder with a theme.json) and from the
    | extra directories below (globs). Views missing in the theme fall back
    | to the "fallback" folder of the app.
    |
    */

    'themes' => [
        'paths' => [],
        'fallback' => resource_path('views/frontend'),
    ],

    /*
    |--------------------------------------------------------------------------
    | API
    |--------------------------------------------------------------------------
    |
    | Middleware for modules' routes/api.php (/api/v1/{module}). Set by an API
    | module such as module-api; while empty, module API routes are not loaded.
    |
    */

    'api' => [
        'middleware' => [],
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
