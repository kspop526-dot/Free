<?php
// ========================================
// config.php — ตั้งค่าเชื่อมต่อ Database
// ========================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // ค่า default ของ XAMPP
define('DB_PASS', '');           // ค่า default ของ XAMPP (ไม่มีรหัส)
define('DB_NAME', 'auth_db');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'เชื่อมต่อ Database ไม่ได้: ' . $e->getMessage()]);
            exit;
        }
    }
    return $pdo;
}
