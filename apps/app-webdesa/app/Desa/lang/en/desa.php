<?php

return [
    'permissions' => [
        'group' => 'Village',
        'settings' => 'Village settings',
    ],
    'roles' => [
        'kepala-desa' => 'Village head',
        'sekretaris' => 'Village secretary',
        'operator' => 'Site operator',
        'pelayanan' => 'Service officer',
        'penulis' => 'News writer',
    ],
    'menu' => [
        'group_desa' => 'Village',
        'group_situs' => 'Site',
        'group_layanan' => 'Services',
        'group_laporan' => 'Village reports',
    ],
    'settings' => [
        'label' => 'Village',
        'profil' => [
            'label' => 'Village profile',
            'description' => 'The administrative area shown on the site, on letterheads and to search engines. Name, office address, phone and email are set in General → Identity.',
            'jenis' => 'Type',
            'jenis_desa' => 'Village (desa)',
            'jenis_kelurahan' => 'Urban village (kelurahan)',
            'kecamatan' => 'District',
            'kabupaten' => 'Regency/city',
            'kabupaten_help' => 'Write it in full, e.g. "Kabupaten Bandung" or "Kota Bogor".',
            'provinsi' => 'Province',
            'kode_desa' => 'Village code',
            'kode_desa_help' => 'Ministry of Home Affairs area code, e.g. 32.04.12.2001.',
            'kode_pos' => 'Postal code',
            'jam_layanan' => 'Office hours',
            'jam_layanan_help' => 'E.g. "Monday–Friday, 08:00–15:00".',
        ],
        'kabar' => [
            'label' => 'Village news',
            'description' => 'Writing rules and how news lists are shown.',
            'terbit_sendiri' => 'Writers may publish on their own',
            'terbit_sendiri_help' => 'When off, news from writers must be published by an operator or the secretary.',
            'per_halaman' => 'News items per page',
        ],
    ],
    'situs' => [
        'welcome' => 'The village website is being prepared.',
        'masuk_admin' => 'Admin sign-in',
    ],
];
