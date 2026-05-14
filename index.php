<?php require_once __DIR__ . '/templates/header.php'; ?>

  <!-- 发表留言表单 -->
  <section class="comment-form-card" id="commentForm">
    <div class="form-header">
      <div class="form-avatar" id="formAvatar">匿</div>
      <div class="form-header-text">发表你的留言</div>
    </div>
    <form id="postForm" autocomplete="off">
      <div class="form-row">
        <div class="form-field">
          <label class="field-label" for="inputName">昵称</label>
          <input type="text" id="inputName" name="username" placeholder="留空则显示为匿名用户" maxlength="50">
        </div>
      </div>
      <div class="form-field">
        <label class="field-label" for="inputContent">留言内容 <span style="font-weight:400;text-transform:none;opacity:0.6;">(支持 Markdown)</span></label>
        <textarea id="inputContent" name="content" placeholder="写下你想说的... 支持 **粗体** *斜体* `代码` > 引用 [链接](url) ![图片](url)" rows="4" maxlength="2000" required></textarea>
      </div>
      <!-- 图片上传 -->
      <div class="form-field">
        <div class="image-upload-area" id="imageUploadArea">
          <input type="file" id="imageInput" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none;">
          <div class="image-preview" id="imagePreview" style="display:none;">
            <img id="previewImg" src="" alt="预览">
            <button type="button" class="image-remove-btn" id="btnRemoveImage">&times;</button>
          </div>
          <button type="button" class="btn btn-outline btn-sm" id="btnUploadImage">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>
            添加图片
          </button>
        </div>
      </div>
      <div class="form-footer">
        <span class="char-count" id="charCount">0 / 2000</span>
        <button type="submit" class="btn btn-primary" id="btnSubmit">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 2L11 13"/><path d="M22 2L15 22L11 13L2 9L22 2Z"/></svg>
          发表留言
        </button>
      </div>
    </form>
  </section>

  <!-- 留言列表 -->
  <section>
    <div class="comments-header">
      <span class="comments-count" id="commentsCount">加载中...</span>
      <div class="comments-header-right">
        <select class="sort-select" id="sortSelect">
          <option value="newest">最新优先</option>
          <option value="oldest">最早优先</option>
          <option value="popular">最多点赞</option>
        </select>
      </div>
    </div>
    <div class="comments-list" id="commentsList"></div>
    <div class="load-more-wrap" id="loadMoreWrap" style="display:none;">
      <button class="btn btn-outline" id="btnLoadMore">加载更多</button>
    </div>
    <div id="loadingSpinner" style="text-align:center;padding:30px;display:none;">
      <div class="loading-spinner"></div>
    </div>
  </section>

<?php require_once __DIR__ . '/templates/footer.php'; ?>
