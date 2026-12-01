<?php

return [
    'roles' => [
        'super-admin' => 'Super Admin',
        'admin' => 'Admin',
        'user' => 'User',
    ],
    'groups' => [
        'core' => 'Core',
    ],
    'resources' => [
        'users' => 'Users',
        'roles' => 'Roles',
        'settings' => 'Settings',
        'modules' => 'Modules',
        'translations' => 'Translations',
        'audit' => 'Audit log',
        'health' => 'System health',
        'logs' => 'System logs',
    ],
    'scopes' => [
        'self' => 'Own records only',
    ],
    'cli' => [
        'role_not_found' => 'Role ":role" not found.',
        'role_assigned' => 'Role ":role" given to ":username".',
    ],
];
