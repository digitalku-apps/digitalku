<?php

return [
    'permissions' => [
        'group' => 'Desa',
        'settings' => 'Pengaturan desa',
    ],
    'roles' => [
        'kepala-desa' => 'Kepala desa',
        'sekretaris' => 'Sekretaris desa',
        'operator' => 'Operator situs',
        'pelayanan' => 'Petugas pelayanan',
        'penulis' => 'Penulis kabar',
    ],
    'menu' => [
        'group_desa' => 'Desa',
        'group_situs' => 'Situs',
        'group_layanan' => 'Layanan',
        'group_laporan' => 'Laporan desa',
    ],
    'settings' => [
        'label' => 'Desa',
        'profil' => [
            'label' => 'Profil desa',
            'description' => 'Wilayah administratif desa yang tampil di situs, kop surat, dan dibaca mesin pencari. Nama, alamat kantor, telepon, dan email diatur di Umum → Identitas.',
            'jenis' => 'Jenis',
            'jenis_desa' => 'Desa',
            'jenis_kelurahan' => 'Kelurahan',
            'kecamatan' => 'Kecamatan',
            'kabupaten' => 'Kabupaten/kota',
            'kabupaten_help' => 'Tulis lengkap, mis. "Kabupaten Bandung" atau "Kota Bogor".',
            'provinsi' => 'Provinsi',
            'kode_desa' => 'Kode desa',
            'kode_desa_help' => 'Kode wilayah Kemendagri, mis. 32.04.12.2001.',
            'kode_pos' => 'Kode pos',
            'jam_layanan' => 'Jam layanan kantor',
            'jam_layanan_help' => 'Mis. "Senin–Jumat, 08.00–15.00".',
        ],
        'kabar' => [
            'label' => 'Kabar desa',
            'description' => 'Aturan penulisan dan tampilan daftar kabar desa.',
            'terbit_sendiri' => 'Penulis boleh menerbitkan sendiri',
            'terbit_sendiri_help' => 'Bila mati, kabar dari penulis harus diterbitkan operator atau sekretaris.',
            'per_halaman' => 'Kabar per halaman',
        ],
    ],
    'situs' => [
        'welcome' => 'Situs desa sedang disiapkan.',
        'masuk_admin' => 'Masuk admin',
    ],
];
