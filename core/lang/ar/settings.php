<?php

return [
    'general' => [
        'label' => 'عام',
        'identity' => [
            'label' => 'الهوية',
            'name' => 'اسم المؤسسة',
            'short_name' => 'الاسم المختصر',
            'address' => 'العنوان',
            'phone' => 'الهاتف',
            'email' => 'البريد الإلكتروني',
            'website' => 'الموقع الإلكتروني',
        ],
        'regional' => [
            'label' => 'الإعدادات الإقليمية',
            'timezone' => 'المنطقة الزمنية',
            'date_format' => 'تنسيق التاريخ',
            'currency' => 'العملة',
        ],
    ],
    'branding' => [
        'label' => 'الهوية البصرية',
        'logos' => [
            'label' => 'الشعارات والأيقونة المفضلة',
            'logo_light' => 'الشعار (خلفية فاتحة)',
            'logo_dark' => 'الشعار (خلفية داكنة)',
            'logo_icon' => 'شعار الأيقونة (مربع)',
            'favicon' => 'أيقونة الموقع (Favicon)',
            'logo_document' => 'شعار المستندات',
        ],
        'colors' => [
            'label' => 'الألوان',
            'primary' => 'اللون الأساسي',
            'secondary' => 'اللون الثانوي',
            'accent' => 'لون التمييز',
            'auto_help' => 'اتركه فارغًا لاشتقاقه من اللون الأساسي.',
            'mode' => 'وضع العرض',
            'mode_light' => 'فاتح',
            'mode_dark' => 'داكن',
            'mode_system' => 'حسب النظام',
        ],
        'fonts' => [
            'label' => 'الخطوط',
            'heading' => 'خط العناوين',
            'body' => 'خط النص',
        ],
    ],
    'appearance' => [
        'label' => 'المظهر',
        'admin' => [
            'label' => 'لوحة الإدارة',
            'density' => 'كثافة الجداول',
            'density_compact' => 'مضغوطة',
            'density_normal' => 'عادية',
        ],
    ],
    'security' => [
        'label' => 'الأمان',
        'password' => [
            'label' => 'كلمة المرور',
            'min_length' => 'الحد الأدنى للطول',
            'require_uppercase' => 'اشتراط حرف كبير',
            'require_number' => 'اشتراط رقم',
            'require_symbol' => 'اشتراط رمز',
            'reject_breached' => 'رفض كلمات المرور المسرّبة',
            'reject_breached_help' => 'يتحقق عبر Have I Been Pwned (يتطلب اتصالًا بالإنترنت).',
        ],
        'two_factor' => [
            'label' => 'المصادقة الثنائية',
            'required_roles' => 'الأدوار الملزمة باستخدام 2FA',
            'methods' => 'الطرق المسموح بها',
            'method_totp' => 'تطبيق المصادقة (TOTP)',
            'method_email' => 'رمز عبر البريد الإلكتروني',
        ],
        'session' => [
            'label' => 'الجلسة',
            'lifetime' => 'مدة الجلسة (بالدقائق)',
            'notify_new_device' => 'التنبيه عند تسجيل الدخول من جهاز جديد',
        ],
        'login' => [
            'label' => 'تسجيل الدخول',
            'max_attempts' => 'عدد المحاولات الفاشلة المسموح بها في الدقيقة',
        ],
    ],
    'email' => [
        'label' => 'البريد الإلكتروني',
        'smtp' => [
            'label' => 'SMTP',
            'host' => 'الخادم',
            'port' => 'المنفذ',
            'encryption' => 'التشفير',
            'encryption_none' => 'بدون',
            'username' => 'اسم المستخدم',
            'password' => 'كلمة المرور',
        ],
        'sender' => [
            'label' => 'المرسل',
            'from_name' => 'اسم المرسل',
            'from_address' => 'عنوان المرسل',
            'reply_to' => 'عنوان الرد',
        ],
    ],
    'language' => [
        'label' => 'اللغة',
        'default' => [
            'label' => 'اللغات',
            'locale' => 'اللغة الافتراضية',
            'active' => 'اللغات المفعّلة',
        ],
    ],
    'system' => [
        'label' => 'النظام',
        'maintenance' => [
            'label' => 'وضع الصيانة',
            'enabled' => 'تفعيل وضع الصيانة',
            'title' => 'العنوان',
            'message' => 'الرسالة',
        ],
        'retention' => [
            'label' => 'الاحتفاظ بالبيانات',
            'audit_days' => 'سجل التدقيق (بالأيام)',
            'notification_days' => 'الإشعارات (بالأيام)',
            'log_days' => 'ملفات السجل (بالأيام)',
            'zero_forever' => 'أدخل 0 للاحتفاظ بها دائمًا.',
        ],
    ],
];
