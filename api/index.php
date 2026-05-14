<?php
/**
 * API 路由入口
 *
 * GET/POST ?action=...
 *
 * 留言: list, post, like, delete, edit, search, replies, pin, hide
 * 上传: upload (独立文件 api/upload.php)
 * 管理: admin_login, admin_logout, admin_check
 * 导出: export
 * 通知: notifications_list, notifications_read, notifications_read_all, notifications_unread
 */

require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/comments.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// 所有 POST 请求必须通过 CSRF 验证
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfToken();
}

switch ($action) {
    // 留言
    case 'list':
        handleCommentList();
        break;
    case 'post':
        handleCommentPost();
        break;
    case 'like':
        handleCommentLike();
        break;
    case 'delete':
        handleCommentDelete();
        break;
    case 'edit':
        handleCommentEdit();
        break;
    case 'search':
        handleCommentSearch();
        break;
    case 'replies':
        handleCommentReplies();
        break;
    case 'pin':
        handleCommentPin();
        break;
    case 'hide':
        handleCommentHide();
        break;

    // 管理员
    case 'admin_login':
        require_once __DIR__ . '/admin.php';
        handleAdminLogin();
        break;
    case 'admin_logout':
        require_once __DIR__ . '/admin.php';
        handleAdminLogout();
        break;
    case 'admin_check':
        require_once __DIR__ . '/admin.php';
        handleAdminCheck();
        break;

    // 通知
    case 'notifications_list':
        require_once __DIR__ . '/notifications.php';
        handleNotificationList();
        break;
    case 'notifications_read':
        require_once __DIR__ . '/notifications.php';
        handleNotificationRead();
        break;
    case 'notifications_read_all':
        require_once __DIR__ . '/notifications.php';
        handleNotificationReadAll();
        break;
    case 'notifications_unread':
        require_once __DIR__ . '/notifications.php';
        handleNotificationUnreadCount();
        break;

    // 导出
    case 'export':
        require_once __DIR__ . '/export.php';
        break;

    default:
        jsonResponse(false, '无效的操作');
}
