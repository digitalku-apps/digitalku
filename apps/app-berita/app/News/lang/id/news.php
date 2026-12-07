<?php

return [
    'permissions' => [
        'group' => 'Berita',
        'settings' => 'Pengaturan berita',
    ],
    'roles' => [
        'pemimpin-redaksi' => 'Pemimpin redaksi',
        'editor' => 'Editor',
        'penulis' => 'Penulis',
        'kontributor' => 'Kontributor',
        'iklan' => 'Pengelola iklan',
    ],
    'menu' => [
        'group_berita' => 'Berita',
        'group_situs' => 'Situs',
        'group_laporan' => 'Laporan berita',
    ],
    'settings' => [
        'label' => 'Berita',
        'media' => [
            'label' => 'Media',
            'description' => 'Identitas media yang tampil di situs dan dibaca mesin pencari. Nama, alamat, dan kontak redaksi diatur di Umum → Identitas.',
            'tagline' => 'Tagline',
            'nama_google_news' => 'Nama di Google News',
            'nama_google_news_help' => 'Nama publikasi di Google News sitemap. Kosongkan untuk memakai nama situs.',
        ],
        'redaksi' => [
            'label' => 'Redaksi',
            'description' => 'Aturan alur redaksi dan tampilan daftar artikel.',
            'terbit_sendiri' => 'Penulis boleh menerbitkan sendiri',
            'terbit_sendiri_help' => 'Bila mati, artikel penulis harus disetujui editor sebelum terbit.',
            'format_url' => 'Format URL artikel',
            'format_url_help' => 'Mengubah format tidak mematahkan tautan lama: alamat lama dialihkan ke alamat baru.',
            'per_halaman' => 'Artikel per halaman',
            'batas_revisi' => 'Batas revisi per artikel',
            'batas_revisi_help' => 'Revisi tertua dihapus bila jumlahnya melewati batas ini.',
        ],
    ],
    'situs' => [
        'welcome' => 'Portal berita sedang disiapkan.',
        'masuk_redaksi' => 'Masuk redaksi',
    ],
];
