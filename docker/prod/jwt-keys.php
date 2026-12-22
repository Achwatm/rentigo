<?php

declare(strict_types=1);

// Writes the JWT keypair from base64 env vars to config/jwt (where Lexik expects
// files) and verifies keypair + passphrase before the web server starts.

$dir        = dirname(__DIR__, 2) . '/config/jwt';
$passphrase = getenv('JWT_PASSPHRASE');

$fail = static function (string $message): never {
    fwrite(STDERR, "JWT check failed: {$message}\n");
    exit(1);
};

$files = [
    'JWT_PRIVATE_KEY_BASE64' => 'private.pem',
    'JWT_PUBLIC_KEY_BASE64'  => 'public.pem',
];

foreach ($files as $var => $file) {
    $encoded = getenv($var);
    if ($encoded === false || trim($encoded) === '') {
        $fail("{$var} is not set. Add it in Render → Environment.");
    }

    $pem = base64_decode(preg_replace('/\s+/', '', $encoded), true);
    if ($pem === false || !str_contains($pem, '-----BEGIN')) {
        $fail("{$var} is not a base64-encoded PEM key.");
    }

    $path = "{$dir}/{$file}";
    file_put_contents($path, $pem);
    chmod($path, 0600);
    if (function_exists('posix_getuid') && posix_getuid() === 0) {
        chown($path, 'www-data');
    }
}

if ($passphrase === false || $passphrase === '' || $passphrase === 'change-me-in-env-local') {
    $fail('JWT_PASSPHRASE is not set. Add it in Render → Environment.');
}

$private = openssl_pkey_get_private((string) file_get_contents("{$dir}/private.pem"), $passphrase);
if ($private === false) {
    $fail('cannot decrypt the private key with JWT_PASSPHRASE (wrong passphrase or invalid key).');
}

$public = openssl_pkey_get_public((string) file_get_contents("{$dir}/public.pem"));
if ($public === false || openssl_pkey_get_details($private)['key'] !== openssl_pkey_get_details($public)['key']) {
    $fail('the public key does not belong to the private key.');
}

echo "JWT keypair OK\n";
