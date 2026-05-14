<?php
/**
 * Session 认证与管理员管理
 */

require_once __DIR__ . '/db.php';

function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        // HTTPS 时启用 secure 标志
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            ini_set('session.cookie_secure', '1');
        }
        session_start();
    }
}

function isLoggedIn(): bool {
    startSession();
    return !empty($_SESSION['admin']['login']);
}

function getAdminUser(): ?string {
    startSession();
    return $_SESSION['admin']['username'] ?? null;
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        jsonResponse(false, '请先登录管理员');
    }
}

function adminLogin(string $username, string $password): bool {
    $pdo = getDB();

    // A07 防暴力破解：5 分钟内最多 5 次尝试
    startSession();
    $loginAttempts = $_SESSION['login_attempts'] ?? [];
    $now = time();
    // 清理 5 分钟前的记录
    $loginAttempts = array_filter($loginAttempts, fn($t) => $now - $t < 300);
    if (count($loginAttempts) >= 5) {
        $oldest = min($loginAttempts);
        $wait = 300 - ($now - $oldest);
        jsonResponse(false, "登录尝试过多，请 {$wait} 秒后再试");
    }

    $stmt = $pdo->prepare("SELECT id, username, password FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        // 登录成功，清除尝试记录
        unset($_SESSION['login_attempts']);
        session_regenerate_id(true);
        $_SESSION['admin'] = [
            'login'    => true,
            'username' => $admin['username'],
            'id'       => $admin['id'],
        ];
        return true;
    }

    // 登录失败，记录尝试
    $loginAttempts[] = $now;
    $_SESSION['login_attempts'] = array_values($loginAttempts);
    return false;
}

function adminLogout(): void {
    startSession();
    unset($_SESSION['admin'], $_SESSION['login_attempts']);
    session_destroy();
}
