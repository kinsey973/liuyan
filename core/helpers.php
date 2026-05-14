<?php
/**
 * 工具函数 - 纯函数，无副作用
 */

function jsonResponse(bool $ok, string $msg, array $extra = []): void {
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    echo json_encode(array_merge(['ok' => $ok, 'msg' => $msg], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

function getClientIp(): string {
    // 仅使用 REMOTE_ADDR 防止 IP 伪造绕过限流
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

function timeAgo(string $datetime): string {
    $diff = time() - strtotime($datetime);

    if ($diff < 60)     return '刚刚';
    if ($diff < 3600)   return floor($diff / 60) . ' 分钟前';
    if ($diff < 86400)  return floor($diff / 3600) . ' 小时前';
    if ($diff < 604800) return floor($diff / 86400) . ' 天前';
    if ($diff < 2592000) return floor($diff / 604800) . ' 周前';
    if ($diff < 31536000) return floor($diff / 2592000) . ' 个月前';
    return floor($diff / 31536000) . ' 年前';
}

function escapeHtml(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

/**
 * 简易 Markdown 转 HTML（加粗、斜体、行内代码、链接、图片、代码块、引用）
 */
function markdown(string $text): string {
    $text = escapeHtml($text);

    // 代码块 ```...```
    $text = preg_replace_callback('/```(\w*)\n(.*?)```/s', function ($m) {
        return '<pre><code class="lang-' . $m[1] . '">' . $m[2] . '</code></pre>';
    }, $text);

    // 行内代码 `...`
    $text = preg_replace('/`([^`]+)`/', '<code>$1</code>', $text);

    // 粗体 **...**
    $text = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text);

    // 斜体 *...*
    $text = preg_replace('/\*(.+?)\*/', '<em>$1</em>', $text);

    // 删除线 ~~...~~
    $text = preg_replace('/~~(.+?)~~/', '<del>$1</del>', $text);

    // 图片 ![alt](src) - 过滤危险协议
    $text = preg_replace_callback('/!\[([^\]]*)\]\(([^)]+)\)/', function ($m) {
        $url = $m[2];
        if (preg_match('/^\s*(javascript|data|vbscript):/i', $url)) {
            return escapeHtml($m[0]);
        }
        return '<img src="' . $url . '" alt="' . $m[1] . '" style="max-width:100%;border-radius:8px;margin:8px 0;">';
    }, $text);

    // 链接 [text](url) - 过滤危险协议
    $text = preg_replace_callback('/\[([^\]]+)\]\(([^)]+)\)/', function ($m) {
        $url = $m[2];
        if (preg_match('/^\s*(javascript|data|vbscript):/i', $url)) {
            return $m[1];
        }
        return '<a href="' . $url . '" target="_blank" rel="noopener">' . $m[1] . '</a>';
    }, $text);

    // 引用 > ...
    $text = preg_replace('/^&gt; (.+)$/m', '<blockquote style="border-left:3px solid var(--accent);padding-left:12px;color:var(--text-secondary);margin:8px 0;">$1</blockquote>', $text);

    // 换行
    $text = nl2br($text);

    return $text;
}

/**
 * 生成随机文件名
 */
function generateFilename(string $original): string {
    $ext = pathinfo($original, PATHINFO_EXTENSION);
    return bin2hex(random_bytes(16)) . '.' . strtolower($ext);
}

// ============================================================
// CSRF Token
// ============================================================

function generateCsrfToken(): string {
    startSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCsrfToken(): void {
    startSession();
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        jsonResponse(false, 'CSRF 验证失败，请刷新页面重试');
    }
}

// ============================================================
// 安全响应头（在页面渲染前调用）
// ============================================================

function sendSecurityHeaders(): void {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}
