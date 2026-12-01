<?php

return [
    'general' => [
        'label' => 'General',
        'identity' => [
            'label' => 'Identity',
            'name' => 'Institution name',
            'short_name' => 'Short name',
            'address' => 'Address',
            'phone' => 'Phone',
            'email' => 'Email',
            'website' => 'Website',
        ],
        'regional' => [
            'label' => 'Regional',
            'timezone' => 'Time zone',
            'date_format' => 'Date format',
            'currency' => 'Currency',
        ],
    ],
    'branding' => [
        'label' => 'Branding',
        'logos' => [
            'label' => 'Logos & favicon',
            'logo_light' => 'Logo (light background)',
            'logo_dark' => 'Logo (dark background)',
            'logo_icon' => 'Icon logo (square)',
            'favicon' => 'Favicon',
            'logo_document' => 'Document logo',
        ],
        'colors' => [
            'label' => 'Colors',
            'primary' => 'Primary color',
            'secondary' => 'Secondary color',
            'accent' => 'Accent color',
            'auto_help' => 'Leave empty to derive it from the primary color.',
            'mode' => 'Display mode',
            'mode_light' => 'Light',
            'mode_dark' => 'Dark',
            'mode_system' => 'Follow system',
        ],
        'fonts' => [
            'label' => 'Fonts',
            'heading' => 'Heading font',
            'body' => 'Body font',
        ],
    ],
    'appearance' => [
        'label' => 'Appearance',
        'admin' => [
            'label' => 'Admin',
            'density' => 'Table density',
            'density_compact' => 'Compact',
            'density_normal' => 'Normal',
        ],
    ],
    'security' => [
        'label' => 'Security',
        'password' => [
            'label' => 'Password',
            'min_length' => 'Minimum length',
            'require_uppercase' => 'Require uppercase letter',
            'require_number' => 'Require number',
            'require_symbol' => 'Require symbol',
            'reject_breached' => 'Reject breached passwords',
            'reject_breached_help' => 'Checks against Have I Been Pwned (requires internet).',
        ],
        'two_factor' => [
            'label' => 'Two-factor authentication',
            'required_roles' => 'Roles that must use 2FA',
            'methods' => 'Allowed methods',
            'method_totp' => 'Authenticator app (TOTP)',
            'method_email' => 'Email code',
        ],
        'session' => [
            'label' => 'Session',
            'lifetime' => 'Session lifetime (minutes)',
            'notify_new_device' => 'Notify on login from a new device',
        ],
        'login' => [
            'label' => 'Login',
            'max_attempts' => 'Failed attempts allowed per minute',
        ],
    ],
    'email' => [
        'label' => 'Email',
        'smtp' => [
            'label' => 'SMTP',
            'host' => 'Host',
            'port' => 'Port',
            'encryption' => 'Encryption',
            'encryption_none' => 'None',
            'username' => 'Username',
            'password' => 'Password',
        ],
        'sender' => [
            'label' => 'Sender',
            'from_name' => 'From name',
            'from_address' => 'From address',
            'reply_to' => 'Reply-to address',
        ],
    ],
    'language' => [
        'label' => 'Language',
        'default' => [
            'label' => 'Languages',
            'locale' => 'Default language',
            'active' => 'Active languages',
        ],
    ],
    'system' => [
        'label' => 'System',
        'maintenance' => [
            'label' => 'Maintenance mode',
            'enabled' => 'Enable maintenance mode',
            'title' => 'Title',
            'message' => 'Message',
        ],
        'retention' => [
            'label' => 'Data retention',
            'audit_days' => 'Audit log (days)',
            'notification_days' => 'Notifications (days)',
            'log_days' => 'Log files (days)',
            'zero_forever' => 'Use 0 to keep forever.',
        ],
    ],
];
