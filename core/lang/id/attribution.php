<?php

return [
    'banner' => 'Credit "Powered by Digitalku" tidak ditemukan di halaman :page. Kembalikan sebelum :time; setelah itu halaman tersebut berhenti dilayani (syarat lisensi).',
    'banner_blocked' => 'Credit "Powered by Digitalku" tidak ditemukan di :page dan batas waktu terlewati: halaman tersebut menampilkan 503 sampai credit dikembalikan.',
    'learn_more' => 'Lisensi & atribusi',
    'health' => [
        'ok' => 'Credit tampil di semua halaman yang diperiksa.',
        'missing' => 'Credit hilang di :page. Batas: :time.',
        'blocked' => 'Credit hilang di :page; halaman menampilkan 503.',
        'hint' => 'Kembalikan <x-dk::credit /> di layout atau theme. Pulih otomatis begitu credit tampil lagi.',
    ],
    'notification' => [
        'title' => 'Credit atribusi tidak ditemukan',
        'body' => 'Credit "Powered by Digitalku" tidak ditemukan di halaman :page.',
        'deadline' => 'Kembalikan sebelum :time agar situs tetap dilayani.',
    ],
    'blocked' => [
        'title' => 'Situs dihentikan sementara',
        'body' => 'Credit "Powered by Digitalku" yang diwajibkan lisensi aplikasi ini telah dihapus atau diubah.',
        'fix' => 'Pengelola situs perlu mengembalikan credit; situs akan langsung berjalan normal kembali.',
    ],
    'notice' => [
        'title' => 'Lisensi & atribusi',
        'license' => 'Aplikasi ini perangkat lunak bebas berlisensi GNU AGPL-3.0 dengan syarat tambahan atribusi (Pasal 7(b)).',
        'credit' => 'Credit "Powered by Digitalku" beserta tautannya wajib tetap tampil di footer setiap halaman web.',
        'consequence' => 'Jika credit dihapus, disembunyikan, atau diubah, aplikasi menampilkan peringatan lalu berhenti melayani halaman tersebut setelah :days hari sampai credit dikembalikan.',
        'accept' => 'Saya memahami dan menyetujui ketentuan lisensi ini.',
    ],
];
