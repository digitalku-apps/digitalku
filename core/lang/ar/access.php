<?php

return [
    'roles' => [
        'super-admin' => 'مدير عام',
        'admin' => 'مدير',
        'user' => 'مستخدم',
    ],
    'groups' => [
        'core' => 'الأساسي',
    ],
    'resources' => [
        'users' => 'المستخدمون',
        'roles' => 'الأدوار',
        'settings' => 'الإعدادات',
        'modules' => 'الوحدات',
        'translations' => 'الترجمات',
        'audit' => 'سجل التدقيق',
        'health' => 'صحة النظام',
        'logs' => 'سجلات النظام',
    ],
    'scopes' => [
        'self' => 'سجلاته الخاصة فقط',
    ],
    'cli' => [
        'role_not_found' => 'الدور ":role" غير موجود.',
        'role_assigned' => 'تم منح الدور ":role" للمستخدم ":username".',
    ],
];
