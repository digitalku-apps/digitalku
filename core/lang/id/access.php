<?php

return [
    'roles' => [
        'super-admin' => 'Super Admin',
        'admin' => 'Admin',
        'user' => 'Pengguna',
    ],
    'groups' => [
        'core' => 'Inti',
    ],
    'resources' => [
        'users' => 'Pengguna',
        'roles' => 'Peran',
        'settings' => 'Pengaturan',
        'modules' => 'Modul',
        'translations' => 'Terjemahan',
        'audit' => 'Log audit',
        'health' => 'Kesehatan sistem',
        'logs' => 'Log sistem',
    ],
    'scopes' => [
        'self' => 'Data milik sendiri',
    ],
    'cli' => [
        'role_not_found' => 'Peran ":role" tidak ditemukan.',
        'role_assigned' => 'Peran ":role" diberikan ke ":username".',
    ],
];
