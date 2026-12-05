<?php

// Overrides for module-updater (defaults: vendor/digitalku-apps/module-updater/config/updater.php).
return [
    // Official Ed25519 public key for app-ecommerce releases (tools/build/sign.php keygen).
    // DK_UPDATE_PUBLIC_KEY overrides it (e.g. a fork with its own releases).
    'public_key' => env('DK_UPDATE_PUBLIC_KEY', 'CZToKWzd7KvFVHX/mc+kWgXsvLui742A/CHxwCfabOo='),
];
