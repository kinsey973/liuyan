<?php
/**
 * 自动化测试脚本 - 模拟真实用户操作路径
 */

$base = 'http://localhost:8000';
$results = [];

function log_result($step, $desc, $expected, $actual, $ok) {
    global $results;
    $results[] = compact('step', 'desc', 'expected', 'actual', 'ok');
    $status = $ok ? '✅ PASS' : '❌ FAIL';
    echo "{$status} [{$step}] {$desc}\n";
    if (!$ok) {
        echo "   期望: {$expected}\n";
        echo "   实际: {$actual}\n";
    }
}

function http_get($url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEFILE => '/tmp/test_cookies.txt',
        CURLOPT_COOKIEJAR => '/tmp/test_cookies.txt',
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ]);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['body' => $resp, 'code' => $code];
}

function http_post($url, $data) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $data,
        CURLOPT_COOKIEFILE => '/tmp/test_cookies.txt',
        CURLOPT_COOKIEJAR => '/tmp/test_cookies.txt',
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ]);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['body' => $resp, 'code' => $code];
}

function get_csrf() {
    global $base;
    $page = http_get($base . '/');
    if (preg_match('/csrf-token" content="([a-f0-9]+)"/', $page['body'], $m)) {
        return $m[1];
    }
    return '';
}

echo "========================================\n";
echo "  留言板自动化测试 - 开始\n";
echo "========================================\n\n";

// ============================
// Path 1: 首页加载
// ============================
echo "--- Path 1: 首页加载 ---\n";
$r = http_get($base . '/');
log_result('1.1', '首页HTTP状态码', '200', $r['code'], $r['code'] === 200);

$hasDoctype = strpos($r['body'], '<!DOCTYPE html>') !== false;
log_result('1.2', '包含DOCTYPE', '存在', $hasDoctype ? '存在' : '缺失', $hasDoctype);

$hasCsrf = preg_match('/csrf-token" content="[a-f0-9]{32,}"/', $r['body']);
log_result('1.3', 'CSRF token存在', '存在', $hasCsrf ? '存在' : '缺失', (bool)$hasCsrf);

$hasForm = strpos($r['body'], 'id="postForm"') !== false;
log_result('1.4', '留言表单存在', '存在', $hasForm ? '存在' : '缺失', $hasForm);

$hasJs = strpos($r['body'], 'assets/app.js') !== false;
log_result('1.5', 'JS引入', '存在', $hasJs ? '存在' : '缺失', $hasJs);

$hasCss = strpos($r['body'], 'assets/style.css') !== false;
log_result('1.6', 'CSS引入', '存在', $hasCss ? '存在' : '缺失', $hasCss);

$noPhpError = strpos($r['body'], 'Fatal error') === false && strpos($r['body'], 'Warning') === false && strpos($r['body'], 'Notice') === false;
log_result('1.7', '无PHP错误', '无错误', $noPhpError ? '无错误' : '有错误', $noPhpError);

echo "\n";

// ============================
// Path 2: 发表留言
// ============================
echo "--- Path 2: 发表留言 ---\n";
$csrf = get_csrf();

// 2.1 正常发表
$r = http_post($base . '/api/index.php', [
    'action' => 'post',
    'username' => '自动化测试用户',
    'content' => '这是一条自动化测试留言 #' . time(),
    'csrf_token' => $csrf,
]);
$json = json_decode($r['body'], true);
log_result('2.1', '正常发表留言', 'ok=true', "ok={$json['ok']}, msg={$json['msg']}", $json['ok'] === true);
$commentId = $json['id'] ?? 0;

// 2.2 不带CSRF
$csrf2 = get_csrf();
$r = http_post($base . '/api/index.php', [
    'action' => 'post',
    'username' => '黑客',
    'content' => '绕过CSRF',
]);
$json = json_decode($r['body'], true);
log_result('2.2', '无CSRF被拒绝', 'ok=false', "ok={$json['ok']}, msg={$json['msg']}", $json['ok'] === false);

// 2.3 空内容
$csrf3 = get_csrf();
$r = http_post($base . '/api/index.php', [
    'action' => 'post',
    'username' => '测试',
    'content' => '',
    'csrf_token' => $csrf3,
]);
$json = json_decode($r['body'], true);
log_result('2.3', '空内容被拒绝', 'ok=false', "ok={$json['ok']}, msg={$json['msg']}", $json['ok'] === false);

// 2.4 超长内容
$csrf4 = get_csrf();
$longContent = str_repeat('A', 2001);
$r = http_post($base . '/api/index.php', [
    'action' => 'post',
    'username' => '测试',
    'content' => $longContent,
    'csrf_token' => $csrf4,
]);
$json = json_decode($r['body'], true);
log_result('2.4', '超长内容被拒绝', 'ok=false', "ok={$json['ok']}, msg={$json['msg']}", $json['ok'] === false);

// 2.5 列表查看
$r = http_get($base . '/api/index.php?action=list&page=1&size=10');
$json = json_decode($r['body'], true);
log_result('2.5', '获取留言列表', 'ok=true, data有内容', "ok={$json['ok']}, total={$json['total']}", $json['ok'] === true && $json['total'] > 0);

echo "\n";

// ============================
// Path 3: 回复留言
// ============================
echo "--- Path 3: 回复留言 ---\n";
if ($commentId > 0) {
    $csrf5 = get_csrf();
    $r = http_post($base . '/api/index.php', [
        'action' => 'post',
        'username' => '回复者',
        'content' => '这是一条回复',
        'parent_id' => $commentId,
        'csrf_token' => $csrf5,
    ]);
    $json = json_decode($r['body'], true);
    log_result('3.1', '回复留言', 'ok=true', "ok={$json['ok']}, msg={$json['msg']}", $json['ok'] === true);

    // 3.2 回复不存在的留言
    $csrf6 = get_csrf();
    $r = http_post($base . '/api/index.php', [
        'action' => 'post',
        'username' => '测试',
        'content' => '回复不存在的',
        'parent_id' => 99999,
        'csrf_token' => $csrf6,
    ]);
    $json = json_decode($r['body'], true);
    log_result('3.2', '回复不存在留言被拒', 'ok=false', "ok={$json['ok']}, msg={$json['msg']}", $json['ok'] === false);

    // 3.3 加载回复
    $r = http_get($base . "/api/index.php?action=replies&parent_id={$commentId}&offset=0");
    $json = json_decode($r['body'], true);
    log_result('3.3', '加载回复列表', 'ok=true', "ok={$json['ok']}, count=" . count($json['data'] ?? []), $json['ok'] === true);
} else {
    log_result('3.1', '回复测试', '跳过', '无留言ID', false);
}

echo "\n";

// ============================
// Path 4: 点赞
// ============================
echo "--- Path 4: 点赞 ---\n";
if ($commentId > 0) {
    $csrf7 = get_csrf();
    $r = http_post($base . '/api/index.php', [
        'action' => 'like',
        'id' => $commentId,
        'csrf_token' => $csrf7,
    ]);
    $json = json_decode($r['body'], true);
    log_result('4.1', '点赞', 'ok=true', "ok={$json['ok']}, like_count={$json['like_count']}", $json['ok'] === true);

    // 4.2 重复点赞（60秒内应被拒）
    $csrf8 = get_csrf();
    $r = http_post($base . '/api/index.php', [
        'action' => 'like',
        'id' => $commentId,
        'csrf_token' => $csrf8,
    ]);
    $json = json_decode($r['body'], true);
    log_result('4.2', '重复点赞被拒', 'ok=false', "ok={$json['ok']}, msg={$json['msg']}", $json['ok'] === false);

    // 4.3 点赞不存在的留言
    $csrf9 = get_csrf();
    $r = http_post($base . '/api/index.php', [
        'action' => 'like',
        'id' => 99999,
        'csrf_token' => $csrf9,
    ]);
    $json = json_decode($r['body'], true);
    log_result('4.3', '点赞不存在留言', 'ok=false', "ok={$json['ok']}, msg={$json['msg']}", $json['ok'] === false);
} else {
    log_result('4.1', '点赞测试', '跳过', '无留言ID', false);
}

echo "\n";

// ============================
// Path 5: 管理员登录
// ============================
echo "--- Path 5: 管理员登录 ---\n";

// 5.1 错误密码登录
$csrf10 = get_csrf();
$r = http_post($base . '/api/index.php', [
    'action' => 'admin_login',
    'username' => 'admin',
    'password' => 'wrongpassword',
    'csrf_token' => $csrf10,
]);
$json = json_decode($r['body'], true);
log_result('5.1', '错误密码被拒', 'ok=false', "ok={$json['ok']}, msg={$json['msg']}", $json['ok'] === false);

// 5.2 正确密码登录
$csrf11 = get_csrf();
$r = http_post($base . '/api/index.php', [
    'action' => 'admin_login',
    'username' => 'admin',
    'password' => 'admin123',
    'csrf_token' => $csrf11,
]);
$json = json_decode($r['body'], true);
log_result('5.2', '正确密码登录', 'ok=true', "ok={$json['ok']}, msg={$json['msg']}", $json['ok'] === true);

// 5.3 检查登录状态
$r = http_get($base . '/api/index.php?action=admin_check');
$json = json_decode($r['body'], true);
log_result('5.3', '检查登录状态', 'logged_in=true', "logged_in={$json['logged_in']}, username={$json['username']}", ($json['logged_in'] ?? false) === true);

echo "\n";

// ============================
// Path 6: 管理员操作（置顶/隐藏）
// ============================
echo "--- Path 6: 管理员操作 ---\n";
if ($commentId > 0) {
    // 6.1 置顶
    $csrf12 = get_csrf();
    $r = http_post($base . '/api/index.php', [
        'action' => 'pin',
        'id' => $commentId,
        'csrf_token' => $csrf12,
    ]);
    $json = json_decode($r['body'], true);
    log_result('6.1', '置顶留言', 'ok=true', "ok={$json['ok']}, msg={$json['msg']}", $json['ok'] === true);

    // 6.2 取消置顶
    $csrf13 = get_csrf();
    $r = http_post($base . '/api/index.php', [
        'action' => 'pin',
        'id' => $commentId,
        'csrf_token' => $csrf13,
    ]);
    $json = json_decode($r['body'], true);
    log_result('6.2', '取消置顶', 'ok=true', "ok={$json['ok']}, msg={$json['msg']}", $json['ok'] === true);

    // 6.3 隐藏
    $csrf14 = get_csrf();
    $r = http_post($base . '/api/index.php', [
        'action' => 'hide',
        'id' => $commentId,
        'csrf_token' => $csrf14,
    ]);
    $json = json_decode($r['body'], true);
    log_result('6.3', '隐藏留言', 'ok=true', "ok={$json['ok']}, msg={$json['msg']}", $json['ok'] === true);

    // 6.4 恢复显示
    $csrf15 = get_csrf();
    $r = http_post($base . '/api/index.php', [
        'action' => 'hide',
        'id' => $commentId,
        'csrf_token' => $csrf15,
    ]);
    $json = json_decode($r['body'], true);
    log_result('6.4', '恢复显示', 'ok=true', "ok={$json['ok']}, msg={$json['msg']}", $json['ok'] === true);
} else {
    log_result('6.1', '管理员操作', '跳过', '无留言ID', false);
}

echo "\n";

// ============================
// Path 7: 通知系统
// ============================
echo "--- Path 7: 通知系统 ---\n";

// 7.1 未读数
$r = http_get($base . '/api/index.php?action=notifications_unread');
$json = json_decode($r['body'], true);
log_result('7.1', '获取未读通知数', 'ok=true', "ok={$json['ok']}, count={$json['count']}", $json['ok'] === true);

// 7.2 通知列表
$r = http_get($base . '/api/index.php?action=notifications_list');
$json = json_decode($r['body'], true);
log_result('7.2', '获取通知列表', 'ok=true', "ok={$json['ok']}, count=" . count($json['data'] ?? []), $json['ok'] === true);

echo "\n";

// ============================
// Path 8: 搜索
// ============================
echo "--- Path 8: 搜索 ---\n";

// 8.1 正常搜索
$r = http_get($base . '/api/index.php?action=search&q=' . urlencode('测试'));
$json = json_decode($r['body'], true);
log_result('8.1', '搜索关键词', 'ok=true', "ok={$json['ok']}, total={$json['total']}", $json['ok'] === true);

// 8.2 空搜索
$r = http_get($base . '/api/index.php?action=search&q=');
$json = json_decode($r['body'], true);
log_result('8.2', '空搜索被拒', 'ok=false', "ok={$json['ok']}, msg={$json['msg']}", $json['ok'] === false);

// 8.3 无结果搜索
$r = http_get($base . '/api/index.php?action=search&q=' . urlencode('不存在的内容xyz'));
$json = json_decode($r['body'], true);
log_result('8.3', '无结果搜索', 'ok=true, total=0', "ok={$json['ok']}, total={$json['total']}", $json['ok'] === true && $json['total'] === 0);

echo "\n";

// ============================
// Path 9: 排序
// ============================
echo "--- Path 9: 排序 ---\n";

$r = http_get($base . '/api/index.php?action=list&page=1&size=5&sort=oldest');
$json = json_decode($r['body'], true);
log_result('9.1', '最早优先排序', 'ok=true', "ok={$json['ok']}", $json['ok'] === true);

$r = http_get($base . '/api/index.php?action=list&page=1&size=5&sort=popular');
$json = json_decode($r['body'], true);
log_result('9.2', '最多点赞排序', 'ok=true', "ok={$json['ok']}", $json['ok'] === true);

echo "\n";

// ============================
// Path 10: 编辑留言
// ============================
echo "--- Path 10: 编辑留言 ---\n";
if ($commentId > 0) {
    // 10.1 编辑（同IP）
    $csrf16 = get_csrf();
    $r = http_post($base . '/api/index.php', [
        'action' => 'edit',
        'id' => $commentId,
        'content' => '编辑后的留言内容',
        'csrf_token' => $csrf16,
    ]);
    $json = json_decode($r['body'], true);
    log_result('10.1', '编辑留言（同IP）', 'ok=true', "ok={$json['ok']}, msg={$json['msg']}", $json['ok'] === true);

    // 10.2 编辑空内容
    $csrf17 = get_csrf();
    $r = http_post($base . '/api/index.php', [
        'action' => 'edit',
        'id' => $commentId,
        'content' => '',
        'csrf_token' => $csrf17,
    ]);
    $json = json_decode($r['body'], true);
    log_result('10.2', '编辑空内容被拒', 'ok=false', "ok={$json['ok']}, msg={$json['msg']}", $json['ok'] === false);
} else {
    log_result('10.1', '编辑测试', '跳过', '无留言ID', false);
}

echo "\n";

// ============================
// Path 11: 删除留言
// ============================
echo "--- Path 11: 删除留言 ---\n";

// 11.1 错误密码删除
if ($commentId > 0) {
    $csrf18 = get_csrf();
    $r = http_post($base . '/api/index.php', [
        'action' => 'delete',
        'id' => $commentId,
        'password' => 'wrongpwd',
        'csrf_token' => $csrf18,
    ]);
    $json = json_decode($r['body'], true);
    log_result('11.1', '错误密码删除被拒', 'ok=false', "ok={$json['ok']}, msg={$json['msg']}", $json['ok'] === false);

    // 11.2 正确密码删除
    $csrf19 = get_csrf();
    $r = http_post($base . '/api/index.php', [
        'action' => 'delete',
        'id' => $commentId,
        'password' => '123456',
        'csrf_token' => $csrf19,
    ]);
    $json = json_decode($r['body'], true);
    log_result('11.2', '正确密码删除', 'ok=true', "ok={$json['ok']}, msg={$json['msg']}", $json['ok'] === true);

    // 11.3 删除后确认列表
    $r = http_get($base . '/api/index.php?action=list&page=1&size=10');
    $json = json_decode($r['body'], true);
    $found = false;
    foreach ($json['data'] ?? [] as $item) {
        if ($item['id'] == $commentId) { $found = true; break; }
    }
    log_result('11.3', '删除后列表中不存在', '不存在', $found ? '仍存在' : '不存在', !$found);
} else {
    log_result('11.1', '删除测试', '跳过', '无留言ID', false);
}

echo "\n";

// ============================
// Path 12: 管理员登出
// ============================
echo "--- Path 12: 管理员登出 ---\n";
$csrf20 = get_csrf();
$r = http_post($base . '/api/index.php', [
    'action' => 'admin_logout',
    'csrf_token' => $csrf20,
]);
$json = json_decode($r['body'], true);
log_result('12.1', '管理员登出', 'ok=true', "ok={$json['ok']}", $json['ok'] === true);

$r = http_get($base . '/api/index.php?action=admin_check');
$json = json_decode($r['body'], true);
log_result('12.2', '登出后状态', 'logged_in=false', "logged_in={$json['logged_in']}", ($json['logged_in'] ?? true) === false);

echo "\n";

// ============================
// Path 13: 未登录访问管理员接口
// ============================
echo "--- Path 13: 权限控制 ---\n";

// 13.1 未登录访问通知列表
$r = http_get($base . '/api/index.php?action=notifications_list');
$json = json_decode($r['body'], true);
log_result('13.1', '未登录访问通知列表', 'ok=false', "ok={$json['ok']}, msg={$json['msg']}", $json['ok'] === false);

// 13.2 未登录执行置顶
$csrf21 = get_csrf();
$r = http_post($base . '/api/index.php', [
    'action' => 'pin',
    'id' => 1,
    'csrf_token' => $csrf21,
]);
$json = json_decode($r['body'], true);
log_result('13.2', '未登录执行置顶', 'ok=false', "ok={$json['ok']}, msg={$json['msg']}", $json['ok'] === false);

echo "\n";

// ============================
// 汇总
// ============================
echo "========================================\n";
$pass = count(array_filter($results, fn($r) => $r['ok']));
$fail = count(array_filter($results, fn($r) => !$r['ok']));
$total = count($results);
echo "  测试结果: {$pass}/{$total} 通过, {$fail} 失败\n";
echo "========================================\n";

if ($fail > 0) {
    echo "\n失败项:\n";
    foreach ($results as $r) {
        if (!$r['ok']) {
            echo "  ❌ [{$r['step']}] {$r['desc']}\n";
            echo "     期望: {$r['expected']}\n";
            echo "     实际: {$r['actual']}\n";
        }
    }
}
