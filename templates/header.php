<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>留言板 - 现代社区评论系统</title>
  <link rel="stylesheet" href="assets/style.css">
  <?php require_once __DIR__ . '/../core/helpers.php'; require_once __DIR__ . '/../core/auth.php'; ?>
  <meta name="csrf-token" content="<?= generateCsrfToken() ?>">
</head>
<body>

<header class="site-header">
  <div class="header-inner">
    <div class="site-title">留言板</div>
    <div class="header-actions">
      <!-- 搜索 -->
      <div class="search-box" id="searchBox">
        <input type="text" id="searchInput" placeholder="搜索留言..." maxlength="100">
        <button class="btn btn-ghost btn-sm" id="btnSearch" title="搜索">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
        </button>
        <button class="btn btn-ghost btn-sm" id="btnClearSearch" title="清除搜索" style="display:none;">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>
      </div>
      <!-- 通知（仅管理员可见） -->
      <div class="notification-wrap" id="notificationWrap" style="display:none;">
        <button class="btn btn-ghost" id="btnNotifications" title="通知">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
          <span class="notification-badge" id="notificationBadge" style="display:none;">0</span>
        </button>
        <div class="notification-dropdown" id="notificationDropdown">
          <div class="notification-header">
            <span>通知</span>
            <button class="btn btn-ghost btn-sm" id="btnReadAll">全部已读</button>
          </div>
          <div class="notification-list" id="notificationList"></div>
        </div>
      </div>
      <!-- 管理员 -->
      <div class="admin-wrap" id="adminWrap">
        <button class="btn btn-ghost btn-sm" id="btnAdmin" title="管理员">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
        </button>
        <div class="admin-dropdown" id="adminDropdown">
          <div id="adminLoggedOut">
            <div class="modal-title" style="margin-bottom:12px;">管理员登录</div>
            <input type="text" id="adminUsername" placeholder="用户名" style="margin-bottom:8px;">
            <input type="password" id="adminPassword" placeholder="密码" style="margin-bottom:12px;">
            <button class="btn btn-primary btn-sm" id="btnAdminLogin" style="width:100%;">登录</button>
          </div>
          <div id="adminLoggedIn" style="display:none;">
            <div style="padding:8px 0;color:var(--text-secondary);font-size:0.88rem;">
              已登录: <strong id="adminName"></strong>
            </div>
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
              <a href="api/index.php?action=export&format=csv" class="btn btn-outline btn-sm" target="_blank">导出 CSV</a>
              <a href="api/index.php?action=export&format=json" class="btn btn-outline btn-sm" target="_blank">导出 JSON</a>
              <button class="btn btn-ghost btn-sm" id="btnAdminLogout">退出</button>
            </div>
          </div>
        </div>
      </div>
      <button class="btn btn-ghost" id="btnScrollTop" title="回到顶部">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
      </button>
    </div>
  </div>
</header>

<main class="main-container">
