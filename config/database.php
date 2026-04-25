<?php
// config/database.php
// ตั้งค่าเชื่อมต่อฐานข้อมูล MySQL

define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // เปลี่ยนตาม XAMPP ของคุณ
define('DB_PASS', '');           // ค่าเริ่มต้น XAMPP ไม่มีรหัสผ่าน
define('DB_NAME', 'user_registration');
define('DB_CHARSET', 'utf8mb4');

class Database {
    private static ?PDO $instance = null;

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                http_response_code(500);
                die(json_encode([
                    'success' => false,
                    'message' => 'Database connection failed: ' . $e->getMessage()
                ]));
            }
        }
        return self::$instance;
    }

    // ป้องกัน clone และ unserialize
    private function __clone() {}
    public function __wakeup() {}
}
