<?php

// Force clean root script path so Laravel asset() and /api/* routes resolve from '/' instead of '/api'
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/../public/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

// Prepare writable /tmp directories for Vercel Serverless read-only filesystem
$tmpDirs = [
    '/tmp/storage/app/public',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/framework/testing',
    '/tmp/storage/framework/views',
    '/tmp/storage/logs',
];

foreach ($tmpDirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
}

// Copy pre-seeded SQLite database into writable /tmp on cold start
$tmpDb = '/tmp/database.sqlite';
$seedDb = __DIR__ . '/../database/seed.sqlite';
if (!file_exists($tmpDb) && file_exists($seedDb)) {
    copy($seedDb, $tmpDb);
    chmod($tmpDb, 0666);
}

require __DIR__ . '/../public/index.php';
