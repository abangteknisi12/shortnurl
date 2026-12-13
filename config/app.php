<?php

declare(strict_types=1);

use App\Support\Env;

Env::load(dirname(__DIR__) . '/.env');

return [
    'name' => Env::get('APP_NAME', 'ShortnURL'),
    'env' => Env::get('APP_ENV', 'production'),
    'debug' => Env::bool('APP_DEBUG', false),
    'url' => Env::get('APP_URL', 'http://localhost'),

    'database' => [
        'host' => Env::get('DB_HOST', '127.0.0.1'),
        'port' => (int) Env::get('DB_PORT', '3306'),
        'database' => Env::get('DB_DATABASE', 'shortnurl'),
        'username' => Env::get('DB_USERNAME', 'shortnurl'),
        'password' => Env::get('DB_PASSWORD', ''),
    ],

    'timezone' => 'Asia/Jakarta',
];
