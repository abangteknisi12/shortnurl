<?php

declare(strict_types=1);

use App\Database;

require dirname(__DIR__) . '/vendor/autoload.php';

/** @var array<string, mixed> $config */
$config = require dirname(__DIR__) . '/config/app.php';

date_default_timezone_set($config['timezone']);

$checks = [];

$checks[] = [
    'label' => 'PHP ' . PHP_VERSION,
    'ok' => version_compare(PHP_VERSION, '8.3.0', '>='),
    'detail' => 'Minimal PHP 8.3',
];

foreach (['pdo_mysql', 'mbstring', 'curl', 'openssl', 'json'] as $extension) {
    $checks[] = [
        'label' => 'Ekstensi ' . $extension,
        'ok' => extension_loaded($extension),
        'detail' => extension_loaded($extension) ? 'terpasang' : 'belum terpasang',
    ];
}

try {
    $pdo = Database::connect($config['database']);
    $pdo->query('SELECT 1');

    $checks[] = [
        'label' => 'Koneksi MySQL',
        'ok' => true,
        'detail' => sprintf('%s@%s/%s', $config['database']['username'], $config['database']['host'], $config['database']['database']),
    ];
} catch (Throwable $exception) {
    $checks[] = [
        'label' => 'Koneksi MySQL',
        'ok' => false,
        'detail' => $exception->getMessage(),
    ];
}

$allOk = !in_array(false, array_column($checks, 'ok'), true);

header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');

?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars((string) $config['name'], ENT_QUOTES, 'UTF-8') ?> &mdash; Status Setup</title>
    <style>
        :root { color-scheme: light dark; }
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; margin: 0; padding: 3rem 1.5rem; background: #0f172a; color: #e2e8f0; }
        main { max-width: 640px; margin: 0 auto; }
        h1 { font-size: 1.5rem; margin: 0 0 .25rem; }
        p.sub { margin: 0 0 2rem; color: #94a3b8; }
        ul { list-style: none; padding: 0; margin: 0; border: 1px solid #1e293b; border-radius: .75rem; overflow: hidden; }
        li { display: flex; gap: 1rem; align-items: baseline; padding: .9rem 1.1rem; border-bottom: 1px solid #1e293b; background: #111c33; }
        li:last-child { border-bottom: 0; }
        .badge { font-weight: 600; font-size: .8rem; padding: .15rem .5rem; border-radius: 999px; white-space: nowrap; }
        .ok { background: #064e3b; color: #6ee7b7; }
        .fail { background: #7f1d1d; color: #fca5a5; }
        .detail { margin-left: auto; color: #94a3b8; font-size: .85rem; text-align: right; }
        .summary { margin-top: 1.5rem; padding: 1rem 1.1rem; border-radius: .75rem; background: <?= $allOk ? '#064e3b' : '#7f1d1d' ?>; }
    </style>
</head>
<body>
<main>
    <h1><?= htmlspecialchars((string) $config['name'], ENT_QUOTES, 'UTF-8') ?></h1>
    <p class="sub">Status kesiapan environment PHP &amp; MySQL</p>

    <ul>
        <?php foreach ($checks as $check): ?>
            <li>
                <span class="badge <?= $check['ok'] ? 'ok' : 'fail' ?>"><?= $check['ok'] ? 'OK' : 'GAGAL' ?></span>
                <span><?= htmlspecialchars($check['label'], ENT_QUOTES, 'UTF-8') ?></span>
                <span class="detail"><?= htmlspecialchars($check['detail'], ENT_QUOTES, 'UTF-8') ?></span>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="summary">
        <?= $allOk
            ? 'Environment siap. Tahap berikutnya: implementasi fitur URL shortener.'
            : 'Ada komponen yang belum siap. Periksa detail di atas.' ?>
    </div>
</main>
</body>
</html>
