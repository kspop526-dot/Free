<?php
// ========================================
// auth.php — จัดการ Login / Auto Register
// ========================================

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'config.php';

// รับ action จาก POST
$input  = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? $_POST['action'] ?? '';

match ($action) {
    'login'  => handleLogin($input),
    'logout' => handleLogout(),
    'check'  => checkSession(),
    default  => respond(false, 'action ไม่ถูกต้อง'),
};

// ─── Login + Auto Register ────────────────────────────────────────────────────
function handleLogin(array $input): void {
    $username = trim($input['username'] ?? '');
    $password = $input['password'] ?? '';

    // Validate
    if (strlen($username) < 3)  respond(false, 'ชื่อผู้ใช้ต้องมีอย่างน้อย 3 ตัวอักษร');
    if (strlen($password) < 6)  respond(false, 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร');
    if (!preg_match('/^[a-zA-Z0-9_ก-๙\s]+$/u', $username)) {
        respond(false, 'ชื่อผู้ใช้มีอักขระที่ไม่อนุญาต');
    }

    $db   = getDB();
    $stmt = $db->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user) {
        // ── มีผู้ใช้แล้ว → ตรวจรหัสผ่าน ──
        if (!password_verify($password, $user['password'])) {
            respond(false, 'รหัสผ่านไม่ถูกต้อง');
        }
        // อัปเดต last_login
        $db->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([$user['id']]);
        startUserSession($user['id'], $user['username'], false);
        respond(true, 'เข้าสู่ระบบสำเร็จ', ['username' => $user['username'], 'isNew' => false]);

    } else {
        // ── ยังไม่มีผู้ใช้ → สร้าง account ใหม่อัตโนมัติ ──
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $ins  = $db->prepare('INSERT INTO users (username, password, last_login) VALUES (?, ?, NOW())');
        $ins->execute([$username, $hash]);
        $newId = (int)$db->lastInsertId();
        startUserSession($newId, $username, true);
        respond(true, 'สร้างบัญชีและเข้าสู่ระบบสำเร็จ', ['username' => $username, 'isNew' => true]);
    }
}

// ─── Logout ───────────────────────────────────────────────────────────────────
function handleLogout(): void {
    session_destroy();
    respond(true, 'ออกจากระบบแล้ว');
}

// ─── Check session ────────────────────────────────────────────────────────────
function checkSession(): void {
    if (!empty($_SESSION['user_id'])) {
        respond(true, 'logged_in', ['username' => $_SESSION['username']]);
    }
    respond(false, 'not_logged_in');
}

// ─── Helpers ──────────────────────────────────────────────────────────────────
function startUserSession(int $id, string $username, bool $isNew): void {
    session_regenerate_id(true);
    $_SESSION['user_id']  = $id;
    $_SESSION['username'] = $username;
    $_SESSION['is_new']   = $isNew;
}

function respond(bool $success, string $message, array $data = []): never {
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit;
}
