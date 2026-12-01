<?php

// Overrides for module-updater (defaults: vendor/digitalku-apps/module-updater/config/updater.php).
return [
    // Official Ed25519 public key for app-siakad-kampus releases (tools/build/sign.php keygen).
    // Empty = updates are refused until the key is set here or in DK_UPDATE_PUBLIC_KEY.
    'public_key' => env('DK_UPDATE_PUBLIC_KEY', ''),
];
