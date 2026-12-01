<?php

return [
    // Folder for backups on the "local" destination (outside storage/app, so file backups never include it).
    'local_path' => null, // default storage_path('dk-backups')

    // Folders (relative to the app root) included in file backups.
    'paths' => ['storage/app'],

    // Paths (relative to the app root) never included.
    'exclude' => ['storage/app/livewire-tmp', 'storage/app/private/livewire-tmp'],

    // Rows per INSERT statement in the pure PHP dumper.
    'rows_per_insert' => 100,

    // Command-line tools for the native dump (looked up in PATH when empty).
    'binaries' => [
        'mysqldump' => env('DK_BACKUP_MYSQLDUMP'),
        'mysql' => env('DK_BACKUP_MYSQL'),
        'pg_dump' => env('DK_BACKUP_PG_DUMP'),
        'psql' => env('DK_BACKUP_PSQL'),
        // MariaDB servers use these (MySQL's tools are not compatible with MariaDB).
        'mariadb-dump' => env('DK_BACKUP_MARIADB_DUMP'),
        'mariadb' => env('DK_BACKUP_MARIADB'),
    ],
];
