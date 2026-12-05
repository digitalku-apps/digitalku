<?php

return [
    'permissions' => [
        'group' => 'Toko',
        'settings' => 'Pengaturan toko',
    ],
    'roles' => [
        'manajer-toko' => 'Manajer toko',
        'staf-gudang' => 'Staf gudang',
        'kasir' => 'Kasir',
        'cs' => 'Layanan pelanggan',
    ],
    'menu' => [
        'group_toko' => 'Penjualan',
        'group_katalog' => 'Katalog',
        'group_laporan' => 'Laporan toko',
    ],
    'settings' => [
        'label' => 'Toko',
        'kontak' => [
            'label' => 'Kontak toko',
            'description' => 'Ditampilkan di situs toko. Nama, alamat, telepon dan email diambil dari Umum → Identitas.',
            'whatsapp' => 'Nomor WhatsApp',
            'whatsapp_help' => 'Untuk tombol chat di situs, mis. +6281234567890.',
            'jam' => 'Jam buka',
            'jam_help' => 'Satu baris per hari/rentang, mis. "Senin–Jumat 08.00–17.00".',
        ],
        'pesanan' => [
            'label' => 'Pesanan & checkout',
            'description' => 'Aturan pembuatan pesanan di toko online.',
            'batas_bayar_jam' => 'Batas waktu bayar (jam)',
            'batas_bayar_jam_help' => 'Pesanan yang belum dibayar setelah batas ini dibatalkan otomatis dan stoknya dilepas.',
            'checkout_tamu' => 'Izinkan checkout tamu',
            'checkout_tamu_help' => 'Pembeli bisa memesan tanpa membuat akun.',
            'registrasi' => 'Izinkan pelanggan mendaftar',
            'registrasi_help' => 'Pembeli bisa membuat akun sendiri (dengan verifikasi email).',
            'format_nomor' => 'Format nomor pesanan',
            'format_nomor_help' => '{Ymd} = tanggal, {urut} = nomor urut harian (wajib).',
        ],
    ],
    'situs' => [
        'welcome' => 'Selamat datang di toko kami.',
        'login' => 'Masuk admin',
    ],
];
