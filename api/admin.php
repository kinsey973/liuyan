<?php
/**
 * 管理员登录/登出
 *
 * 注意：此文件通过 api/index.php 路由调用
 * action 值为 admin_login / admin_logout / admin_check
 */

function handleAdminLogin(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, '请求方式错误');

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        jsonResponse(false, '用户名和密码不能为空');
    }

    if (adminLogin($username, $password)) {
        jsonResponse(true, '登录成功');
    } else {
        jsonResponse(false, '用户名或密码错误');
    }
}

function handleAdminLogout(): void {
    adminLogout();
    jsonResponse(true, '已退出');
}

function handleAdminCheck(): void {
    jsonResponse(true, '', [
        'logged_in' => isLoggedIn(),
        'username'  => getAdminUser(),
    ]);
}
