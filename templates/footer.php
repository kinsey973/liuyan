</main>

<!-- 删除确认弹窗 -->
<div class="modal-overlay" id="deleteModal">
  <div class="modal-box">
    <div class="modal-title">确认删除</div>
    <div class="modal-desc">请输入删除密码以确认操作，此操作不可撤销。</div>
    <div class="modal-field">
      <label class="field-label" for="deletePassword">删除密码</label>
      <input type="password" id="deletePassword" placeholder="请输入密码">
    </div>
    <div class="modal-actions">
      <button class="btn btn-outline" id="btnCancelDelete">取消</button>
      <button class="btn btn-danger" id="btnConfirmDelete">确认删除</button>
    </div>
  </div>
</div>

<!-- 编辑弹窗 -->
<div class="modal-overlay" id="editModal">
  <div class="modal-box">
    <div class="modal-title">编辑留言</div>
    <div class="modal-field">
      <textarea id="editContent" rows="5" maxlength="2000" placeholder="编辑留言内容..."></textarea>
    </div>
    <div class="modal-actions">
      <button class="btn btn-outline" id="btnCancelEdit">取消</button>
      <button class="btn btn-primary" id="btnConfirmEdit">保存</button>
    </div>
  </div>
</div>

<!-- Toast 容器 -->
<div class="toast-container" id="toastContainer"></div>

<script src="assets/app.js"></script>
</body>
</html>
