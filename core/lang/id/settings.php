<?php

return [
    'general' => [
        'label' => 'Umum',
        'identity' => [
            'label' => 'Identitas',
            'name' => 'Nama institusi',
            'short_name' => 'Nama singkat',
            'address' => 'Alamat',
            'phone' => 'Telepon',
            'email' => 'Email',
            'website' => 'Situs web',
        ],
        'regional' => [
            'label' => 'Regional',
            'timezone' => 'Zona waktu',
            'date_format' => 'Format tanggal',
            'currency' => 'Mata uang',
        ],
    ],
    'branding' => [
        'label' => 'Branding',
        'logos' => [
            'label' => 'Logo & favicon',
            'logo_light' => 'Logo (latar terang)',
            'logo_dark' => 'Logo (latar gelap)',
            'logo_icon' => 'Logo ikon (persegi)',
            'favicon' => 'Favicon',
            'logo_document' => 'Logo dokumen',
        ],
        'colors' => [
            'label' => 'Warna',
            'primary' => 'Warna utama',
            'secondary' => 'Warna sekunder',
            'accent' => 'Warna aksen',
            'auto_help' => 'Kosongkan untuk dibuat otomatis dari warna utama.',
            'mode' => 'Mode tampilan',
            'mode_light' => 'Terang',
            'mode_dark' => 'Gelap',
            'mode_system' => 'Ikuti sistem',
        ],
        'fonts' => [
            'label' => 'Font',
            'heading' => 'Font judul',
            'body' => 'Font teks',
        ],
    ],
    'appearance' => [
        'label' => 'Tampilan',
        'admin' => [
            'label' => 'Admin',
            'density' => 'Kepadatan tabel',
            'density_compact' => 'Padat',
            'density_normal' => 'Normal',
        ],
    ],
    'security' => [
        'label' => 'Keamanan',
        'password' => [
            'label' => 'Kata sandi',
            'min_length' => 'Panjang minimal',
            'require_uppercase' => 'Wajib huruf besar',
            'require_number' => 'Wajib angka',
            'require_symbol' => 'Wajib simbol',
            'reject_breached' => 'Tolak kata sandi yang pernah bocor',
            'reject_breached_help' => 'Memeriksa ke layanan Have I Been Pwned (butuh internet).',
        ],
        'two_factor' => [
            'label' => 'Verifikasi dua langkah',
            'required_roles' => 'Peran yang wajib 2FA',
            'methods' => 'Metode yang diizinkan',
            'method_totp' => 'Aplikasi authenticator (TOTP)',
            'method_email' => 'Kode lewat email',
        ],
        'session' => [
            'label' => 'Sesi',
            'lifetime' => 'Masa berlaku sesi (menit)',
            'notify_new_device' => 'Beri tahu saat login dari perangkat baru',
        ],
        'login' => [
            'label' => 'Login',
            'max_attempts' => 'Batas percobaan gagal per menit',
        ],
    ],
    'email' => [
        'label' => 'Email',
        'smtp' => [
            'label' => 'SMTP',
            'host' => 'Host',
            'port' => 'Port',
            'encryption' => 'Enkripsi',
            'encryption_none' => 'Tanpa enkripsi',
            'username' => 'Nama pengguna',
            'password' => 'Kata sandi',
        ],
        'sender' => [
            'label' => 'Pengirim',
            'from_name' => 'Nama pengirim',
            'from_address' => 'Alamat pengirim',
            'reply_to' => 'Alamat balasan',
        ],
    ],
    'language' => [
        'label' => 'Bahasa',
        'default' => [
            'label' => 'Bahasa',
            'locale' => 'Bahasa default',
            'active' => 'Bahasa aktif',
        ],
    ],
    'system' => [
        'label' => 'Sistem',
        'maintenance' => [
            'label' => 'Mode pemeliharaan',
            'enabled' => 'Aktifkan mode pemeliharaan',
            'title' => 'Judul',
            'message' => 'Pesan',
        ],
        'retention' => [
            'label' => 'Masa simpan data',
            'audit_days' => 'Log audit (hari)',
            'notification_days' => 'Notifikasi (hari)',
            'log_days' => 'File log (hari)',
            'zero_forever' => 'Isi 0 untuk menyimpan selamanya.',
        ],
    ],
];
