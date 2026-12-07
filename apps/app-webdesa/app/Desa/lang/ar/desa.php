<?php

return [
    'permissions' => [
        'group' => 'القرية',
        'settings' => 'إعدادات القرية',
    ],
    'roles' => [
        'kepala-desa' => 'رئيس القرية',
        'sekretaris' => 'سكرتير القرية',
        'operator' => 'مشغل الموقع',
        'pelayanan' => 'موظف الخدمات',
        'penulis' => 'كاتب الأخبار',
    ],
    'menu' => [
        'group_desa' => 'القرية',
        'group_situs' => 'الموقع',
        'group_layanan' => 'الخدمات',
        'group_laporan' => 'تقارير القرية',
    ],
    'settings' => [
        'label' => 'القرية',
        'profil' => [
            'label' => 'ملف القرية',
            'description' => 'المنطقة الإدارية التي تظهر في الموقع وترويسة الرسائل ولمحركات البحث. يُضبط الاسم وعنوان المكتب والهاتف والبريد في عام ← الهوية.',
            'jenis' => 'النوع',
            'jenis_desa' => 'قرية (ديسا)',
            'jenis_kelurahan' => 'حي حضري (كيلوراهان)',
            'kecamatan' => 'الناحية',
            'kabupaten' => 'المحافظة/المدينة',
            'kabupaten_help' => 'اكتبها كاملة، مثل "Kabupaten Bandung" أو "Kota Bogor".',
            'provinsi' => 'الإقليم',
            'kode_desa' => 'رمز القرية',
            'kode_desa_help' => 'رمز المنطقة لدى وزارة الداخلية، مثل 32.04.12.2001.',
            'kode_pos' => 'الرمز البريدي',
            'jam_layanan' => 'ساعات عمل المكتب',
            'jam_layanan_help' => 'مثل "الاثنين–الجمعة، 08:00–15:00".',
        ],
        'kabar' => [
            'label' => 'أخبار القرية',
            'description' => 'قواعد الكتابة وطريقة عرض قوائم الأخبار.',
            'terbit_sendiri' => 'يمكن للكتّاب النشر بأنفسهم',
            'terbit_sendiri_help' => 'عند الإيقاف، يجب أن ينشر المشغل أو السكرتير أخبار الكتّاب.',
            'per_halaman' => 'عدد الأخبار في الصفحة',
        ],
    ],
    'situs' => [
        'welcome' => 'موقع القرية قيد الإعداد.',
        'masuk_admin' => 'دخول الإدارة',
    ],
];
