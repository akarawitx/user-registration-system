<?php
// config/app.php

// อ่านไฟล์ .env (ถ้า database.php โหลดก่อนแล้ว $_ENV มีค่าแล้ว)
// แต่ใส่ไว้ด้วยเผื่อ app.php ถูกเรียกก่อน
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile) && empty($_ENV['APP_ENV'])) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        [$key, $value] = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($value);
    }
}

define('APP_NAME',    'ระบบลงทะเบียนผู้ใช้งาน');
define('APP_VERSION', '1.0.0');
define('APP_ENV',     $_ENV['APP_ENV'] ?? 'local');
define('APP_URL',     $_ENV['APP_URL'] ?? 'http://localhost/user-registration-system');

// Pagination
define('RECORDS_PER_PAGE', 10);

// Timezone
date_default_timezone_set('Asia/Bangkok');

// Error reporting — เปิด/ปิดอัตโนมัติตาม environment
if (APP_ENV === 'production') {
    ini_set('display_errors', 0);
    error_reporting(0);
} else {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
}

// Headers สำหรับ security
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');