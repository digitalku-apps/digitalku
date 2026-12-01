<?php

return [
    'intro' => 'تفعيل الوحدات المثبتة أو تعطيلها أو إزالتها.',
    'core_version' => 'إصدار النواة: :version',
    'requires' => 'يتطلب',
    'needed_by' => 'مطلوبة من: :modules',
    'empty' => 'لا توجد وحدات مثبتة بعد.',
    'status' => [
        'enabled' => 'مفعّلة',
        'disabled' => 'معطّلة',
        'not_installed' => 'غير مثبتة',
    ],
    'actions' => [
        'enable' => 'تفعيل',
        'install' => 'تثبيت',
        'disable' => 'تعطيل',
        'uninstall' => 'إزالة',
    ],
    'uninstall' => [
        'title' => 'إزالة :name؟',
        'message' => 'سيتم حذف جميع جداول وبيانات هذه الوحدة نهائيًا مع صلاحياتها. أنشئ نسخة احتياطية أولًا إذا كنت لا تزال بحاجة إلى البيانات. تبقى ملفات الوحدة حتى تُحذف عبر Composer.',
    ],
    'messages' => [
        'enabled' => 'تم تفعيل الوحدة :name.',
        'disabled' => 'تم تعطيل الوحدة :name. بياناتها محفوظة.',
        'uninstalled' => 'تمت إزالة الوحدة :name.',
    ],
];
