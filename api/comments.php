<?php
/**
 * 留言 CRUD 处理函数
 *
 * 依赖：core/db.php, core/helpers.php, config.php
 */

// ---- 列表（支持嵌套回复） ----
function handleCommentList(): void {
    $cfg = require __DIR__ . '/../config.php';

    $page   = max(1, (int)($_GET['page'] ?? 1));
    $size   = min($cfg['max_page_size'], max(1, (int)($_GET['size'] ?? $cfg['page_size'])));
    $sort   = $_GET['sort'] ?? 'newest';
    $offset = ($page - 1) * $size;

    $orderBy = match ($sort) {
        'oldest'  => 'c.created_at ASC',
        'popular' => 'c.like_count DESC, c.created_at DESC',
        default   => 'c.is_pinned DESC, c.created_at DESC',
    };

    $pdo = getDB();

    $total = (int)$pdo->query("SELECT COUNT(*) FROM comments c WHERE c.status = 1 AND c.parent_id IS NULL")->fetchColumn();

    $sql = "SELECT c.id, c.parent_id, c.username, c.content, c.image_path, c.like_count,
                   c.is_pinned, c.is_edited, c.created_at, c.updated_at,
                   (SELECT COUNT(*) FROM comments r WHERE r.parent_id = c.id AND r.status = 1) AS reply_count
            FROM comments c
            WHERE c.status = 1 AND c.parent_id IS NULL
            ORDER BY $orderBy
            LIMIT $size OFFSET $offset";
    $rows = $pdo->query($sql)->fetchAll();

    foreach ($rows as &$row) {
        $row['time_ago'] = timeAgo($row['created_at']);
        $row['content_html'] = markdown($row['content']);
        // 加载前 3 条回复
        $row['replies'] = loadReplies($pdo, $row['id'], 0, 3);
    }
    unset($row);

    jsonResponse(true, '', [
        'data'  => $rows,
        'total' => $total,
        'page'  => $page,
        'size'  => $size,
        'pages' => (int)ceil($total / $size),
    ]);
}

function loadReplies(PDO $pdo, int $parentId, int $offset, int $limit): array {
    // LIMIT/OFFSET 使用整数拼接（值已验证为 int，PDO 原生 prepared statement 不支持整数参数绑定）
    $sql = "SELECT id, parent_id, username, content, image_path, like_count, is_edited, created_at
            FROM comments WHERE parent_id = ? AND status = 1
            ORDER BY created_at ASC
            LIMIT $limit OFFSET $offset";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$parentId]);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$row) {
        $row['time_ago'] = timeAgo($row['created_at']);
        $row['content_html'] = markdown($row['content']);
    }
    unset($row);
    return $rows;
}

// ---- 加载更多回复 ----
function handleCommentReplies(): void {
    $parentId = (int)($_GET['parent_id'] ?? 0);
    $offset   = max(0, (int)($_GET['offset'] ?? 0));
    $limit    = 10;

    if ($parentId <= 0) {
        jsonResponse(false, '无效的留言 ID');
    }

    $pdo = getDB();
    $replies = loadReplies($pdo, $parentId, $offset, $limit);
    jsonResponse(true, '', ['data' => $replies]);
}

// ---- 搜索 ----
function handleCommentSearch(): void {
    $keyword = trim($_GET['q'] ?? '');
    if ($keyword === '') {
        jsonResponse(false, '请输入搜索关键词');
    }

    $pdo   = getDB();
    $like  = "%{$keyword}%";
    $stmt  = $pdo->prepare("SELECT id, parent_id, username, content, image_path, like_count, is_pinned, is_edited, created_at
        FROM comments
        WHERE status = 1 AND parent_id IS NULL AND (content LIKE ? OR username LIKE ?)
        ORDER BY is_pinned DESC, created_at DESC
        LIMIT 50");
    $stmt->execute([$like, $like]);
    $rows = $stmt->fetchAll();

    foreach ($rows as &$row) {
        $row['time_ago'] = timeAgo($row['created_at']);
        $row['content_html'] = markdown($row['content']);
        $row['replies'] = loadReplies($pdo, $row['id'], 0, 2);
    }
    unset($row);

    jsonResponse(true, '', ['data' => $rows, 'total' => count($rows)]);
}

// ---- 发表留言 ----
function handleCommentPost(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, '请求方式错误');
    }

    $cfg = require __DIR__ . '/../config.php';
    $ip  = getClientIp();
    $pdo = getDB();

    // 防刷
    $stmt = $pdo->prepare("SELECT created_at FROM comments WHERE ip_address = ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$ip]);
    $last = $stmt->fetch();
    if ($last) {
        $diff = time() - strtotime($last['created_at']);
        if ($diff < $cfg['rate_limit_seconds']) {
            jsonResponse(false, '提交太频繁，请 ' . ($cfg['rate_limit_seconds'] - $diff) . ' 秒后再试');
        }
    }

    $username  = trim($_POST['username'] ?? '');
    $content   = trim($_POST['content'] ?? '');
    $parentId  = (int)($_POST['parent_id'] ?? 0);
    $imagePath = $_POST['image_path'] ?? null;

    if ($content === '') {
        jsonResponse(false, '留言内容不能为空');
    }
    if (mb_strlen($content) > 2000) {
        jsonResponse(false, '留言内容不能超过 2000 字');
    }
    if ($username === '') {
        $username = '匿名用户';
    }
    if (mb_strlen($username) > 50) {
        jsonResponse(false, '昵称不能超过 50 字');
    }

    // 验证父留言
    if ($parentId > 0) {
        $check = $pdo->prepare("SELECT id FROM comments WHERE id = ? AND status = 1");
        $check->execute([$parentId]);
        if (!$check->fetch()) {
            jsonResponse(false, '被回复的留言不存在');
        }
    } else {
        $parentId = null;
    }

    // 验证图片路径：必须以 uploads/ 开头且文件存在，防止路径穿越
    if ($imagePath) {
        if (!preg_match('#^uploads/[a-f0-9]+\.\w+$#', $imagePath)) {
            $imagePath = null;
        } else {
            $fullPath = __DIR__ . '/../' . $imagePath;
            if (!file_exists($fullPath) || !is_file($fullPath)) {
                $imagePath = null;
            }
        }
    }

    $stmt = $pdo->prepare("INSERT INTO comments (parent_id, username, content, image_path, ip_address) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$parentId, $username, $content, $imagePath, $ip]);
    $newId = (int)$pdo->lastInsertId();

    // 创建通知
    if ($parentId > 0) {
        createNotification('reply', $username, $newId, $parentId, mb_substr($content, 0, 100));
    }

    jsonResponse(true, '留言发表成功', ['id' => $newId]);
}

// ---- 点赞（A04: 增加防刷限制） ----
function handleCommentLike(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, '请求方式错误');
    }

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(false, '无效的留言 ID');
    }

    $pdo = getDB();
    $ip  = getClientIp();

    // 防刷：同一 IP 对同一留言 60 秒内只能点赞一次
    $stmt = $pdo->prepare("SELECT 1 FROM comment_likes WHERE comment_id = ? AND ip_address = ? AND created_at > DATE_SUB(NOW(), INTERVAL 60 SECOND)");
    $stmt->execute([$id, $ip]);
    if ($stmt->fetch()) {
        jsonResponse(false, '点赞太频繁，请稍后再试');
    }

    // 记录点赞
    $insert = $pdo->prepare("INSERT INTO comment_likes (comment_id, ip_address) VALUES (?, ?)");
    $insert->execute([$id, $ip]);

    $stmt = $pdo->prepare("UPDATE comments SET like_count = like_count + 1 WHERE id = ? AND status = 1");
    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        // 回滚点赞记录
        $pdo->prepare("DELETE FROM comment_likes WHERE comment_id = ? AND ip_address = ? AND created_at > DATE_SUB(NOW(), INTERVAL 60 SECOND)")->execute([$id, $ip]);
        jsonResponse(false, '留言不存在');
    }

    // 创建通知
    $row = $pdo->prepare("SELECT username FROM comments WHERE id = ?");
    $row->execute([$id]);
    $owner = $row->fetchColumn();
    if ($owner) {
        createNotification('like', '匿名用户', $id, $id, '赞了你的留言');
    }

    $count = $pdo->prepare("SELECT like_count FROM comments WHERE id = ?");
    $count->execute([$id]);
    jsonResponse(true, '', ['like_count' => (int)$count->fetchColumn()]);
}

// ---- 编辑留言（A01: 增加 IP 所有权验证） ----
function handleCommentEdit(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, '请求方式错误');
    }

    $id      = (int)($_POST['id'] ?? 0);
    $content = trim($_POST['content'] ?? '');

    if ($id <= 0) jsonResponse(false, '无效的留言 ID');
    if ($content === '') jsonResponse(false, '留言内容不能为空');
    if (mb_strlen($content) > 2000) jsonResponse(false, '留言内容不能超过 2000 字');

    $pdo  = getDB();
    $ip   = getClientIp();

    // A01: 验证所有权 - 必须是原作者 IP 或管理员
    require_once __DIR__ . '/../core/auth.php';
    $stmt = $pdo->prepare("SELECT ip_address FROM comments WHERE id = ? AND status = 1");
    $stmt->execute([$id]);
    $comment = $stmt->fetch();
    if (!$comment) {
        jsonResponse(false, '留言不存在');
    }
    if ($comment['ip_address'] !== $ip && !isLoggedIn()) {
        jsonResponse(false, '无权编辑此留言');
    }

    $stmt = $pdo->prepare("UPDATE comments SET content = ?, is_edited = 1, updated_at = NOW() WHERE id = ? AND status = 1");
    $stmt->execute([$content, $id]);

    jsonResponse(true, '编辑成功');
}

// ---- 删除留言 ----
function handleCommentDelete(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, '请求方式错误');
    }

    $cfg      = require __DIR__ . '/../config.php';
    $id       = (int)($_POST['id'] ?? 0);
    $password = $_POST['password'] ?? '';

    if ($id <= 0) jsonResponse(false, '无效的留言 ID');
    if ($password !== $cfg['delete_password']) jsonResponse(false, '密码错误');

    $pdo  = getDB();
    $stmt = $pdo->prepare("UPDATE comments SET status = -1 WHERE id = ? AND status = 1");
    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        jsonResponse(false, '留言不存在或已被删除');
    }

    jsonResponse(true, '删除成功');
}

// ---- 管理员：置顶 ----
function handleCommentPin(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, '请求方式错误');
    require_once __DIR__ . '/../core/auth.php';
    requireLogin();

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) jsonResponse(false, '无效的留言 ID');

    $pdo  = getDB();
    $row  = $pdo->prepare("SELECT is_pinned FROM comments WHERE id = ? AND status = 1");
    $row->execute([$id]);
    $current = (int)$row->fetchColumn();

    $newVal = $current ? 0 : 1;
    $stmt = $pdo->prepare("UPDATE comments SET is_pinned = ? WHERE id = ? AND status = 1");
    $stmt->execute([$newVal, $id]);

    jsonResponse(true, $newVal ? '已置顶' : '已取消置顶', ['is_pinned' => $newVal]);
}

// ---- 管理员：隐藏 ----
function handleCommentHide(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, '请求方式错误');
    require_once __DIR__ . '/../core/auth.php';
    requireLogin();

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) jsonResponse(false, '无效的留言 ID');

    $pdo  = getDB();
    $row  = $pdo->prepare("SELECT status FROM comments WHERE id = ?");
    $row->execute([$id]);
    $current = (int)$row->fetchColumn();

    $newStatus = ($current === 0) ? 1 : 0;
    $stmt = $pdo->prepare("UPDATE comments SET status = ? WHERE id = ?");
    $stmt->execute([$newStatus, $id]);

    jsonResponse(true, $newStatus ? '已显示' : '已隐藏', ['status' => $newStatus]);
}

// ---- 创建通知 ----
function createNotification(string $type, string $fromUser, int $commentId, int $targetId, ?string $content): void {
    $pdo = getDB();
    $stmt = $pdo->prepare("INSERT INTO notifications (type, from_user, comment_id, target_id, content) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$type, $fromUser, $commentId, $targetId, $content]);
}
