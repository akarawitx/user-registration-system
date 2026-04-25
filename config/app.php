<?php
// config/app.php
// ค่าตั้งค่าทั่วไปของแอปพลิเคชัน

define('APP_NAME', 'ระบบลงทะเบียนผู้ใช้งาน');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/user-registration-system');

// Pagination
define('RECORDS_PER_PAGE', 10);

// Timezone
date_default_timezone_set('Asia/Bangkok');

// Error reporting (ปิดใน Production)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Headers สำหรับ security
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
