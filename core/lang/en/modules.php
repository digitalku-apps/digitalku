<?php

return [
    'intro' => 'Enable, disable or uninstall installed modules.',
    'core_version' => 'Core version: :version',
    'requires' => 'Requires',
    'needed_by' => 'Required by: :modules',
    'empty' => 'No modules installed yet.',
    'status' => [
        'enabled' => 'Enabled',
        'disabled' => 'Disabled',
        'not_installed' => 'Not installed',
    ],
    'actions' => [
        'enable' => 'Enable',
        'install' => 'Install',
        'disable' => 'Disable',
        'uninstall' => 'Uninstall',
    ],
    'uninstall' => [
        'title' => 'Uninstall :name?',
        'message' => 'All tables and data of this module will be permanently deleted, along with its permissions. Make a backup first if you still need the data. The module files stay until removed with Composer.',
    ],
    'messages' => [
        'enabled' => 'Module :name enabled.',
        'disabled' => 'Module :name disabled. Its data is kept.',
        'uninstalled' => 'Module :name uninstalled.',
    ],
];
