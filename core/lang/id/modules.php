<?php

return [
    'intro' => 'Aktifkan, nonaktifkan, atau copot modul yang terpasang.',
    'core_version' => 'Versi core: :version',
    'requires' => 'Membutuhkan',
    'needed_by' => 'Dibutuhkan oleh: :modules',
    'empty' => 'Belum ada modul terpasang.',
    'status' => [
        'enabled' => 'Aktif',
        'disabled' => 'Nonaktif',
        'not_installed' => 'Belum terpasang',
    ],
    'actions' => [
        'enable' => 'Aktifkan',
        'install' => 'Pasang',
        'disable' => 'Nonaktifkan',
        'uninstall' => 'Copot',
    ],
    'uninstall' => [
        'title' => 'Copot :name?',
        'message' => 'Semua tabel dan data milik modul ini akan dihapus permanen, begitu juga permission-nya. Buat cadangan dulu bila datanya masih diperlukan. File modul tetap ada sampai dihapus lewat Composer.',
    ],
    'messages' => [
        'enabled' => 'Modul :name diaktifkan.',
        'disabled' => 'Modul :name dinonaktifkan. Datanya tetap tersimpan.',
        'uninstalled' => 'Modul :name dicopot.',
    ],
];
