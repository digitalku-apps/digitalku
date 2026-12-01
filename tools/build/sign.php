<?php

/*
 * Release signing (Ed25519, libsodium). Used by module-updater.
 *
 *   php tools/build/sign.php keygen              print a new keypair (run once; keep the secret key private)
 *   DK_SIGNING_KEY=... php tools/build/sign.php sign dist/app-v1.0.0.zip
 *                                                writes dist/app-v1.0.0.zip.sig
 *   php tools/build/sign.php verify <zip> <public key>
 *
 * The signed message is the zip's sha256 hex digest.
 * The public key goes into the app's config/dk-updater.php (public_key).
 */

$command = $argv[1] ?? '';

if ($command === 'keygen') {
    $pair = sodium_crypto_sign_keypair();
    echo 'Public key (commit it, config dk-updater.public_key):'.PHP_EOL.base64_encode(sodium_crypto_sign_publickey($pair)).PHP_EOL.PHP_EOL;
    echo 'Secret key (keep private, e.g. GitHub secret DK_SIGNING_KEY):'.PHP_EOL.base64_encode(sodium_crypto_sign_secretkey($pair)).PHP_EOL;
    exit(0);
}

if ($command === 'sign') {
    $file = $argv[2] ?? '';
    $secret = base64_decode((string) getenv('DK_SIGNING_KEY'), true);
    if (! is_file($file) || $secret === false || strlen($secret) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
        fwrite(STDERR, "Usage: DK_SIGNING_KEY=<base64 secret> php tools/build/sign.php sign <file>\n");
        exit(1);
    }
    file_put_contents($file.'.sig', base64_encode(sodium_crypto_sign_detached(hash_file('sha256', $file), $secret)).PHP_EOL);
    echo "Signed: {$file}.sig".PHP_EOL;
    exit(0);
}

if ($command === 'verify') {
    [$file, $public] = [$argv[2] ?? '', base64_decode($argv[3] ?? '', true)];
    $sig = is_file($file.'.sig') ? base64_decode(trim((string) file_get_contents($file.'.sig')), true) : false;
    $ok = is_file($file) && $public !== false && $sig !== false
        && strlen($public) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES && strlen($sig) === SODIUM_CRYPTO_SIGN_BYTES
        && sodium_crypto_sign_verify_detached($sig, hash_file('sha256', $file), $public);
    echo ($ok ? 'OK' : 'INVALID').PHP_EOL;
    exit($ok ? 0 : 1);
}

fwrite(STDERR, "Usage: php tools/build/sign.php keygen | sign <file> | verify <file> <public key>\n");
exit(1);
