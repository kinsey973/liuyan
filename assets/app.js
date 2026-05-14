/**
 * 留言板前端交互 - 完整版
 */
(function () {
  'use strict';

  const API = 'api/index.php';
  const UPLOAD_API = 'api/upload.php';
  const PAGE_SIZE = 10;
  const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || '';

  // 状态
  let currentPage = 1;
  let currentSort = 'newest';
  let totalPages = 1;
  let loading = false;
  let deleteTargetId = null;
  let editingId = null;
  let uploadedImagePath = null;
  let searchMode = false;
  let searchKeyword = '';
  let isAdmin = false;

  // DOM
  const $list         = document.getElementById('commentsList');
  const $count        = document.getElementById('commentsCount');
  const $sortSelect   = document.getElementById('sortSelect');
  const $loadMoreWrap = document.getElementById('loadMoreWrap');
  const $btnLoadMore  = document.getElementById('btnLoadMore');
  const $spinner      = document.getElementById('loadingSpinner');
  const $postForm     = document.getElementById('postForm');
  const $inputName    = document.getElementById('inputName');
  const $inputContent = document.getElementById('inputContent');
  const $charCount    = document.getElementById('charCount');
  const $btnSubmit    = document.getElementById('btnSubmit');
  const $formAvatar   = document.getElementById('formAvatar');
  const $deleteModal  = document.getElementById('deleteModal');
  const $deletePwd    = document.getElementById('deletePassword');
  const $editModal    = document.getElementById('editModal');
  const $editContent  = document.getElementById('editContent');
  const $toast        = document.getElementById('toastContainer');
  const $searchInput  = document.getElementById('searchInput');
  const $btnSearch    = document.getElementById('btnSearch');
  const $btnClearSearch = document.getElementById('btnClearSearch');

  // ========================================
  // 初始化
  // ========================================
  loadComments();
  checkAdmin();
  pollNotifications();

  // 排序
  $sortSelect.addEventListener('change', () => {
    currentSort = $sortSelect.value;
    currentPage = 1;
    $list.innerHTML = '';
    if (searchMode) clearSearch();
    else loadComments();
  });

  // 加载更多
  $btnLoadMore.addEventListener('click', () => { if (!loading) loadComments(); });

  // 表单
  $postForm.addEventListener('submit', submitComment);
  $inputContent.addEventListener('input', () => {
    const len = $inputContent.value.length;
    $charCount.textContent = len + ' / 2000';
    $charCount.classList.toggle('warn', len > 1800);
  });
  $inputName.addEventListener('input', () => {
    $formAvatar.textContent = $inputName.value.trim().charAt(0) || '匿';
  });

  // 删除弹窗
  document.getElementById('btnCancelDelete').addEventListener('click', () => closeModal($deleteModal));
  document.getElementById('btnConfirmDelete').addEventListener('click', confirmDelete);
  $deleteModal.addEventListener('click', (e) => { if (e.target === $deleteModal) closeModal($deleteModal); });

  // 编辑弹窗
  document.getElementById('btnCancelEdit').addEventListener('click', () => closeModal($editModal));
  document.getElementById('btnConfirmEdit').addEventListener('click', confirmEdit);
  $editModal.addEventListener('click', (e) => { if (e.target === $editModal) closeModal($editModal); });

  // 搜索
  $btnSearch.addEventListener('click', doSearch);
  $searchInput.addEventListener('keydown', (e) => { if (e.key === 'Enter') doSearch(); });
  $btnClearSearch.addEventListener('click', clearSearch);

  // 回到顶部
  document.getElementById('btnScrollTop').addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

  // 图片上传
  document.getElementById('btnUploadImage').addEventListener('click', () => document.getElementById('imageInput').click());
  document.getElementById('imageInput').addEventListener('change', handleImageUpload);
  document.getElementById('btnRemoveImage').addEventListener('click', removeImage);

  // 管理员
  document.getElementById('btnAdmin').addEventListener('click', (e) => {
    e.stopPropagation();
    document.getElementById('adminDropdown').classList.toggle('active');
    document.getElementById('notificationDropdown').classList.remove('active');
  });
  document.getElementById('adminDropdown').addEventListener('click', (e) => e.stopPropagation());
  document.getElementById('btnAdminLogin').addEventListener('click', doAdminLogin);
  document.getElementById('btnAdminLogout').addEventListener('click', doAdminLogout);

  // 通知
  document.getElementById('btnNotifications').addEventListener('click', (e) => {
    e.stopPropagation();
    document.getElementById('notificationDropdown').classList.toggle('active');
    document.getElementById('adminDropdown').classList.remove('active');
    loadNotifications();
  });
  document.getElementById('notificationDropdown').addEventListener('click', (e) => e.stopPropagation());
  document.getElementById('btnReadAll').addEventListener('click', markAllRead);

  // 点击外部关闭弹出
  document.addEventListener('click', () => {
    document.getElementById('adminDropdown').classList.remove('active');
    document.getElementById('notificationDropdown').classList.remove('active');
  });

  // ========================================
  // 加载留言
  // ========================================
  async function loadComments() {
    if (loading) return;
    loading = true;
    showSpinner(true);

    try {
      const res = await fetch(`${API}?action=list&page=${currentPage}&size=${PAGE_SIZE}&sort=${currentSort}`);
      const json = await res.json();
      if (!json.ok) throw new Error(json.msg);

      const { data, total, pages } = json;
      totalPages = pages;
      $count.textContent = `共 ${total} 条留言`;

      if (currentPage === 1) $list.innerHTML = '';

      if (data.length === 0 && currentPage === 1) {
        showEmpty();
      } else {
        data.forEach((item, i) => {
          const card = createCommentCard(item);
          card.style.animationDelay = (i * 0.04) + 's';
          $list.appendChild(card);
        });
        $loadMoreWrap.style.display = currentPage < pages ? 'block' : 'none';
      }
    } catch (err) {
      toast('加载失败: ' + err.message, 'error');
    } finally {
      loading = false;
      showSpinner(false);
    }
  }

  // ========================================
  // 创建留言卡片
  // ========================================
  function createCommentCard(item, isReply = false) {
    const div = document.createElement('div');
    div.className = 'comment-card' + (isReply ? ' reply-card' : '') + (item.is_pinned == 1 ? ' pinned' : '');
    div.dataset.id = item.id;

    const initial = item.username ? item.username.charAt(0) : '匿';
    const hue = hashCode(item.username || '') % 360;
    const contentHtml = item.content_html || escapeHtml(item.content);
    const editedBadge = item.is_edited == 1 ? '<span class="edited-badge">已编辑</span>' : '';
    const pinnedBadge = item.is_pinned == 1 && !isReply ? '<span class="pinned-badge">置顶</span>' : '';
    const imageHtml = item.image_path ? `<div class="comment-image"><img src="${escapeHtml(item.image_path)}" alt="图片" loading="lazy"></div>` : '';

    div.innerHTML = `
      <div class="comment-top">
        <div class="comment-avatar" style="background:hsl(${hue},55%,55%)">${escapeHtml(initial)}</div>
        <div class="comment-meta">
          <div class="comment-author">${escapeHtml(item.username)} ${pinnedBadge} ${editedBadge}</div>
          <div class="comment-time" title="${escapeHtml(item.created_at || '')}">${escapeHtml(item.time_ago || '')}</div>
        </div>
      </div>
      <div class="comment-body">${contentHtml}</div>
      ${imageHtml}
      <div class="comment-actions">
        <button class="action-btn like-btn" data-id="${item.id}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg>
          <span class="like-count">${item.like_count > 0 ? item.like_count : '赞'}</span>
        </button>
        ${!isReply ? `<button class="action-btn reply-btn" data-id="${item.id}" data-user="${escapeHtml(item.username)}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
          回复${item.reply_count > 0 ? ' (' + item.reply_count + ')' : ''}
        </button>` : ''}
        <button class="action-btn edit-btn" data-id="${item.id}" data-content="${escapeHtml(item.content)}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
          编辑
        </button>
        <button class="action-btn danger delete-btn" data-id="${item.id}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg>
          删除
        </button>
        ${!isReply && isAdmin ? `<button class="action-btn pin-btn" data-id="${item.id}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2L12 22M12 2L8 6M12 2L16 6"/></svg>
          ${item.is_pinned == 1 ? '取消置顶' : '置顶'}
        </button>
        <button class="action-btn hide-btn" data-id="${item.id}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          隐藏
        </button>` : ''}
      </div>`;

    // 事件
    div.querySelector('.like-btn').addEventListener('click', function () { likeComment(this, item.id); });
    div.querySelector('.delete-btn').addEventListener('click', function () { openDeleteModal(item.id); });
    div.querySelector('.edit-btn').addEventListener('click', function () { openEditModal(item.id, item.content); });

    const pinBtn = div.querySelector('.pin-btn');
    if (pinBtn) {
      pinBtn.addEventListener('click', function () { pinComment(this, item.id); });
    }
    const hideBtn = div.querySelector('.hide-btn');
    if (hideBtn) {
      hideBtn.addEventListener('click', function () { hideComment(this, item.id); });
    }

    const replyBtn = div.querySelector('.reply-btn');
    if (replyBtn) {
      replyBtn.addEventListener('click', function () {
        startReply(item.id, item.username);
      });
    }

    // 回复列表
    if (!isReply && item.replies && item.replies.length > 0) {
      const replyWrap = document.createElement('div');
      replyWrap.className = 'replies-wrap';
      item.replies.forEach(r => replyWrap.appendChild(createCommentCard(r, true)));
      if (item.reply_count > 3) {
        const moreBtn = document.createElement('button');
        moreBtn.className = 'btn btn-ghost btn-sm load-replies-btn';
        moreBtn.textContent = `查看全部 ${item.reply_count} 条回复`;
        moreBtn.addEventListener('click', () => loadMoreReplies(item.id, replyWrap, moreBtn));
        replyWrap.appendChild(moreBtn);
      }
      div.appendChild(replyWrap);
    }

    return div;
  }

  // ========================================
  // 加载更多回复
  // ========================================
  async function loadMoreReplies(parentId, container, btn) {
    btn.disabled = true;
    btn.textContent = '加载中...';
    try {
      const offset = container.querySelectorAll('.reply-card').length;
      const res = await fetch(`${API}?action=replies&parent_id=${parentId}&offset=${offset}`);
      const json = await res.json();
      if (!json.ok) throw new Error(json.msg);
      json.data.forEach(r => container.insertBefore(createCommentCard(r, true), btn));
      if (json.data.length < 10) btn.remove();
      else { btn.disabled = false; btn.textContent = '加载更多回复'; }
    } catch (err) {
      toast(err.message, 'error');
      btn.remove();
    }
  }

  // ========================================
  // 回复
  // ========================================
  let replyToId = null;
  function startReply(parentId, username) {
    replyToId = parentId;
    $inputContent.placeholder = `回复 @${username}...`;
    $inputContent.focus();
    document.getElementById('commentForm').scrollIntoView({ behavior: 'smooth' });
    // 取消回复
    let cancelBtn = document.getElementById('btnCancelReply');
    if (!cancelBtn) {
      cancelBtn = document.createElement('button');
      cancelBtn.id = 'btnCancelReply';
      cancelBtn.className = 'btn btn-ghost btn-sm';
      cancelBtn.textContent = '取消回复';
      cancelBtn.style.marginLeft = '8px';
      $btnSubmit.parentNode.appendChild(cancelBtn);
      cancelBtn.addEventListener('click', () => {
        replyToId = null;
        $inputContent.placeholder = '写下你想说的... 支持 **粗体** *斜体* `代码` > 引用 [链接](url) ![图片](url)';
        cancelBtn.remove();
      });
    }
  }

  // ========================================
  // 搜索
  // ========================================
  async function doSearch() {
    const q = $searchInput.value.trim();
    if (!q) return;
    searchMode = true;
    searchKeyword = q;
    $btnClearSearch.style.display = '';
    $list.innerHTML = '';
    showSpinner(true);

    try {
      const res = await fetch(`${API}?action=search&q=${encodeURIComponent(q)}`);
      const json = await res.json();
      if (!json.ok) throw new Error(json.msg);
      $count.textContent = `搜索 "${q}" - 找到 ${json.total} 条结果`;
      if (json.data.length === 0) showEmpty('没有找到相关留言');
      else json.data.forEach((item, i) => {
        const card = createCommentCard(item);
        card.style.animationDelay = (i * 0.04) + 's';
        $list.appendChild(card);
      });
      $loadMoreWrap.style.display = 'none';
    } catch (err) {
      toast(err.message, 'error');
    } finally {
      showSpinner(false);
    }
  }

  function clearSearch() {
    searchMode = false;
    searchKeyword = '';
    $searchInput.value = '';
    $btnClearSearch.style.display = 'none';
    $list.innerHTML = '';
    currentPage = 1;
    loadComments();
  }

  // ========================================
  // 图片上传
  // ========================================
  async function handleImageUpload(e) {
    const file = e.target.files[0];
    if (!file) return;
    if (file.size > 5 * 1024 * 1024) { toast('图片不能超过 5MB', 'error'); return; }

    const fd = new FormData();
    fd.append('csrf_token', CSRF_TOKEN);
    fd.append('image', file);

    try {
      toast('上传中...', 'info');
      const res = await fetch(UPLOAD_API, { method: 'POST', body: fd });
      const json = await res.json();
      if (!json.ok) throw new Error(json.msg);
      uploadedImagePath = json.path;
      document.getElementById('previewImg').src = json.path;
      document.getElementById('imagePreview').style.display = '';
      document.getElementById('btnUploadImage').style.display = 'none';
      toast('图片上传成功', 'success');
    } catch (err) {
      toast(err.message, 'error');
    }
  }

  function removeImage() {
    uploadedImagePath = null;
    document.getElementById('imageInput').value = '';
    document.getElementById('imagePreview').style.display = 'none';
    document.getElementById('btnUploadImage').style.display = '';
  }

  // ========================================
  // 发表留言
  // ========================================
  let submitting = false;
  async function submitComment(e) {
    e.preventDefault();
    if (submitting) return;

    const content = $inputContent.value.trim();
    if (!content) { toast('请输入留言内容', 'error'); $inputContent.focus(); return; }

    const username = $inputName.value.trim() || '匿名用户';
    submitting = true;
    $btnSubmit.disabled = true;
    $btnSubmit.innerHTML = '<div class="loading-spinner" style="width:16px;height:16px;border-width:2px;"></div> 发送中...';

    try {
      const fd = new FormData();
      fd.append('csrf_token', CSRF_TOKEN);
      fd.append('action', 'post');
      fd.append('username', username);
      fd.append('content', content);
      if (replyToId) fd.append('parent_id', replyToId);
      if (uploadedImagePath) fd.append('image_path', uploadedImagePath);

      const res = await fetch(API, { method: 'POST', body: fd });
      const json = await res.json();
      if (!json.ok) throw new Error(json.msg);

      toast(replyToId ? '回复成功' : '留言发表成功', 'success');
      $inputContent.value = '';
      $inputName.value = '';
      $charCount.textContent = '0 / 2000';
      $charCount.classList.remove('warn');
      $formAvatar.textContent = '匿';
      removeImage();
      replyToId = null;
      $inputContent.placeholder = '写下你想说的... 支持 **粗体** *斜体* `代码` > 引用 [链接](url) ![图片](url)';
      const cancelReply = document.getElementById('btnCancelReply');
      if (cancelReply) cancelReply.remove();

      currentPage = 1;
      currentSort = 'newest';
      $sortSelect.value = 'newest';
      $list.innerHTML = '';
      loadComments();
    } catch (err) {
      toast(err.message, 'error');
    } finally {
      submitting = false;
      $btnSubmit.disabled = false;
      $btnSubmit.innerHTML = `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 2L11 13"/><path d="M22 2L15 22L11 13L2 9L22 2Z"/></svg> 发表留言`;
    }
  }

  // ========================================
  // 点赞
  // ========================================
  async function likeComment(btn, id) {
    btn.disabled = true;
    try {
      const fd = new FormData();
      fd.append('csrf_token', CSRF_TOKEN);
      fd.append('action', 'like');
      fd.append('id', id);
      const res = await fetch(API, { method: 'POST', body: fd });
      const json = await res.json();
      if (!json.ok) throw new Error(json.msg);
      btn.classList.add('liked');
      btn.querySelector('.like-count').textContent = json.like_count;
    } catch (err) { toast(err.message, 'error'); }
    finally { btn.disabled = false; }
  }

  // ========================================
  // 置顶 / 隐藏（管理员）
  // ========================================
  async function pinComment(btn, id) {
    btn.disabled = true;
    try {
      const fd = new FormData();
      fd.append('csrf_token', CSRF_TOKEN);
      fd.append('action', 'pin');
      fd.append('id', id);
      const res = await fetch(API, { method: 'POST', body: fd });
      const json = await res.json();
      if (!json.ok) throw new Error(json.msg);
      toast(json.msg, 'success');
      refreshList();
    } catch (err) { toast(err.message, 'error'); }
    finally { btn.disabled = false; }
  }

  async function hideComment(btn, id) {
    btn.disabled = true;
    try {
      const fd = new FormData();
      fd.append('csrf_token', CSRF_TOKEN);
      fd.append('action', 'hide');
      fd.append('id', id);
      const res = await fetch(API, { method: 'POST', body: fd });
      const json = await res.json();
      if (!json.ok) throw new Error(json.msg);
      toast(json.msg, 'success');
      refreshList();
    } catch (err) { toast(err.message, 'error'); }
    finally { btn.disabled = false; }
  }

  // ========================================
  // 编辑
  // ========================================
  function openEditModal(id, content) {
    editingId = id;
    $editContent.value = content;
    openModal($editModal);
    setTimeout(() => $editContent.focus(), 200);
  }

  async function confirmEdit() {
    if (!editingId) return;
    const content = $editContent.value.trim();
    if (!content) { toast('内容不能为空', 'error'); return; }

    try {
      const fd = new FormData();
      fd.append('csrf_token', CSRF_TOKEN);
      fd.append('action', 'edit');
      fd.append('id', editingId);
      fd.append('content', content);
      const res = await fetch(API, { method: 'POST', body: fd });
      const json = await res.json();
      if (!json.ok) throw new Error(json.msg);
      toast('编辑成功', 'success');
      closeModal($editModal);
      editingId = null;
      refreshList();
    } catch (err) { toast(err.message, 'error'); }
  }

  // ========================================
  // 删除
  // ========================================
  function openDeleteModal(id) {
    deleteTargetId = id;
    $deletePwd.value = '';
    openModal($deleteModal);
    setTimeout(() => $deletePwd.focus(), 200);
  }

  async function confirmDelete() {
    if (!deleteTargetId) return;
    const password = $deletePwd.value;
    if (!password) { toast('请输入删除密码', 'error'); return; }

    try {
      const fd = new FormData();
      fd.append('csrf_token', CSRF_TOKEN);
      fd.append('action', 'delete');
      fd.append('id', deleteTargetId);
      fd.append('password', password);
      const res = await fetch(API, { method: 'POST', body: fd });
      const json = await res.json();
      if (!json.ok) throw new Error(json.msg);
      toast('删除成功', 'success');
      closeModal($deleteModal);
      const card = $list.querySelector(`[data-id="${deleteTargetId}"]`);
      if (card) {
        card.style.transition = 'all .3s ease';
        card.style.opacity = '0';
        card.style.transform = 'translateX(40px)';
        setTimeout(() => {
          card.remove();
          const currentCount = parseInt($count.textContent.match(/\d+/)?.[0] || '0');
          $count.textContent = `共 ${Math.max(0, currentCount - 1)} 条留言`;
          if ($list.children.length === 0) refreshList();
        }, 300);
      }
    } catch (err) { toast(err.message, 'error'); }
  }

  // ========================================
  // 管理员
  // ========================================
  async function checkAdmin() {
    try {
      const res = await fetch(`${API}?action=admin_check`);
      const json = await res.json();
      if (json.ok && json.logged_in) {
        isAdmin = true;
        document.getElementById('adminLoggedOut').style.display = 'none';
        document.getElementById('adminLoggedIn').style.display = '';
        document.getElementById('adminName').textContent = json.username;
        document.getElementById('btnAdmin').classList.add('admin-active');
        document.getElementById('notificationWrap').style.display = '';
      } else {
        isAdmin = false;
      }
    } catch (e) { isAdmin = false; }
  }

  async function doAdminLogin() {
    const username = document.getElementById('adminUsername').value.trim();
    const password = document.getElementById('adminPassword').value;
    if (!username || !password) { toast('请输入用户名和密码', 'error'); return; }

    try {
      const fd = new FormData();
      fd.append('csrf_token', CSRF_TOKEN);
      fd.append('action', 'admin_login');
      fd.append('username', username);
      fd.append('password', password);
      const res = await fetch(API, { method: 'POST', body: fd });
      const json = await res.json();
      if (!json.ok) throw new Error(json.msg);
      toast('登录成功', 'success');
      await checkAdmin();
      refreshList();
    } catch (err) { toast(err.message, 'error'); }
  }

  async function doAdminLogout() {
    try {
      const fd = new FormData();
      fd.append('csrf_token', CSRF_TOKEN);
      fd.append('action', 'admin_logout');
      await fetch(API, { method: 'POST', body: fd });
      isAdmin = false;
      document.getElementById('adminLoggedOut').style.display = '';
      document.getElementById('adminLoggedIn').style.display = 'none';
      document.getElementById('btnAdmin').classList.remove('admin-active');
      document.getElementById('notificationWrap').style.display = 'none';
      document.getElementById('notificationDropdown').classList.remove('active');
      toast('已退出', 'info');
      refreshList();
    } catch (e) {}
  }

  // ========================================
  // 通知
  // ========================================
  async function pollNotifications() {
    if (!isAdmin) { setTimeout(pollNotifications, 30000); return; }
    try {
      const res = await fetch(`${API}?action=notifications_unread`);
      const json = await res.json();
      if (json.ok) {
        const badge = document.getElementById('notificationBadge');
        if (json.count > 0) {
          badge.textContent = json.count > 99 ? '99+' : json.count;
          badge.style.display = '';
        } else {
          badge.style.display = 'none';
        }
      }
    } catch (e) {}
    setTimeout(pollNotifications, 30000);
  }

  async function loadNotifications() {
    try {
      const res = await fetch(`${API}?action=notifications_list`);
      const json = await res.json();
      if (!json.ok) return;
      const list = document.getElementById('notificationList');
      if (json.data.length === 0) {
        list.innerHTML = '<div class="notification-empty">暂无通知</div>';
        return;
      }
      list.innerHTML = json.data.map(n => `
        <div class="notification-item ${n.is_read == 0 ? 'unread' : ''}" data-id="${n.id}">
          <div class="notification-icon">${n.type === 'reply' ? '回复' : '赞'}</div>
          <div class="notification-body">
            <strong>${escapeHtml(n.from_user)}</strong> ${n.type === 'reply' ? '回复了你' : '赞了你的留言'}
            ${n.content ? '<div class="notification-content">' + escapeHtml(n.content) + '</div>' : ''}
            <div class="notification-time">${escapeHtml(n.time_ago)}</div>
          </div>
        </div>
      `).join('');
      // 点击标记已读
      list.querySelectorAll('.notification-item').forEach(el => {
        el.addEventListener('click', async () => {
          const id = el.dataset.id;
          el.classList.remove('unread');
          const fd = new FormData();
          fd.append('csrf_token', CSRF_TOKEN);
          fd.append('action', 'notifications_read');
          fd.append('id', id);
          await fetch(API, { method: 'POST', body: fd });
          pollNotifications();
        });
      });
    } catch (e) {}
  }

  async function markAllRead() {
    const fd = new FormData();
    fd.append('csrf_token', CSRF_TOKEN);
    fd.append('action', 'notifications_read_all');
    await fetch(API, { method: 'POST', body: fd });
    document.getElementById('notificationBadge').style.display = 'none';
    document.querySelectorAll('.notification-item.unread').forEach(el => el.classList.remove('unread'));
    toast('已全部标记为已读', 'success');
  }

  // ========================================
  // 工具函数
  // ========================================
  function refreshList() {
    currentPage = 1;
    $list.innerHTML = '';
    if (searchMode) doSearch();
    else loadComments();
  }

  function showSpinner(show) {
    $spinner.style.display = show ? 'block' : 'none';
    if (show) { $loadMoreWrap.style.display = 'none'; }
  }

  function showEmpty(msg) {
    $list.innerHTML = `
      <div class="empty-state">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
        <p>${msg || '暂无留言，来发表第一条吧'}</p>
      </div>`;
    $loadMoreWrap.style.display = 'none';
  }

  function openModal(el) { el.classList.add('active'); }
  function closeModal(el) { el.classList.remove('active'); }

  function toast(msg, type = 'info') {
    const el = document.createElement('div');
    el.className = 'toast ' + type;
    el.textContent = msg;
    $toast.appendChild(el);
    setTimeout(() => el.remove(), 3200);
  }

  function escapeHtml(str) {
    const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
    return String(str).replace(/[&<>"']/g, c => map[c]);
  }

  function hashCode(str) {
    let h = 0;
    for (let i = 0; i < str.length; i++) h = ((h << 5) - h + str.charCodeAt(i)) | 0;
    return Math.abs(h);
  }

})();
