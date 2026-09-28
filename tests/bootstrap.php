<?php

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

// Force test environment regardless of Docker container env vars
putenv('APP_ENV=test');
$_SERVER['APP_ENV'] = 'test';
$_ENV['APP_ENV'] = 'test';

// Remove DATABASE_URL so .env.test can supply the test database URL
putenv('DATABASE_URL');
unset($_SERVER['DATABASE_URL'], $_ENV['DATABASE_URL']);

(new Dotenv())->bootEnv(dirname(__DIR__).'/.env');

if ($_SERVER['APP_DEBUG'] ?? false) {
    umask(0000);
}
