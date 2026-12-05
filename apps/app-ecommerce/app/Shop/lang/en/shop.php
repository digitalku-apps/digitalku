<?php

return [
    'permissions' => [
        'group' => 'Store',
        'settings' => 'Store settings',
    ],
    'roles' => [
        'manajer-toko' => 'Store manager',
        'staf-gudang' => 'Warehouse staff',
        'kasir' => 'Cashier',
        'cs' => 'Customer service',
    ],
    'menu' => [
        'group_toko' => 'Sales',
        'group_katalog' => 'Catalog',
        'group_laporan' => 'Store reports',
    ],
    'settings' => [
        'label' => 'Store',
        'kontak' => [
            'label' => 'Store contact',
            'description' => 'Shown on the store website. Name, address, phone and email come from General → Identity.',
            'whatsapp' => 'WhatsApp number',
            'whatsapp_help' => 'For the chat button on the website, e.g. +6281234567890.',
            'jam' => 'Opening hours',
            'jam_help' => 'One line per day/range, e.g. "Monday–Friday 08:00–17:00".',
        ],
        'pesanan' => [
            'label' => 'Orders & checkout',
            'description' => 'Rules for placing orders in the online store.',
            'batas_bayar_jam' => 'Payment deadline (hours)',
            'batas_bayar_jam_help' => 'Orders still unpaid after this are cancelled automatically and their stock released.',
            'checkout_tamu' => 'Allow guest checkout',
            'checkout_tamu_help' => 'Buyers can order without creating an account.',
            'registrasi' => 'Allow customer sign-up',
            'registrasi_help' => 'Buyers can create their own account (with email verification).',
            'format_nomor' => 'Order number format',
            'format_nomor_help' => '{Ymd} = date, {urut} = daily sequence number (required).',
        ],
    ],
    'situs' => [
        'welcome' => 'Welcome to our store.',
        'login' => 'Admin login',
    ],
];
