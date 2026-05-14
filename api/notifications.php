<?php
/**
 * 通知 API
 */

function handleNotificationList(): void {
    require_once __DIR__ . '/../core/auth.php';
    requireLogin();

    $pdo  = getDB();
    $rows = $pdo->query("SELECT id, type, from_user, comment_id, target_id, content, is_read, created_at
        FROM notifications ORDER BY created_at DESC LIMIT 50")->fetchAll();

    foreach ($rows as &$row) {
        $row['time_ago'] = timeAgo($row['created_at']);
    }
    unset($row);

    jsonResponse(true, '', ['data' => $rows]);
}

function handleNotificationRead(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, '请求方式错误');
    require_once __DIR__ . '/../core/auth.php';
    requireLogin();

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) jsonResponse(false, '无效的通知 ID');

    $pdo  = getDB();
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
    $stmt->execute([$id]);
    jsonResponse(true, '已读');
}

function handleNotificationReadAll(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, '请求方式错误');
    require_once __DIR__ . '/../core/auth.php';
    requireLogin();

    $pdo = getDB();
    $pdo->exec("UPDATE notifications SET is_read = 1 WHERE is_read = 0");
    jsonResponse(true, '全部已读');
}

function handleNotificationUnreadCount(): void {
    // 未读数可以公开（用于铃铛 badge 显示），但也可以限制为管理员
    $pdo   = getDB();
    $count = (int)$pdo->query("SELECT COUNT(*) FROM notifications WHERE is_read = 0")->fetchColumn();
    jsonResponse(true, '', ['count' => $count]);
}
