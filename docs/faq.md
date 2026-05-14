# 常见问题

## 安装问题

### Q: 数据库连接失败

**错误信息**: `SQLSTATE[HY000] [1045] Access denied for user`

**解决方案**:

1. 检查 `config.php` 中的数据库配置
2. 确认 MySQL 服务正在运行
3. 确认用户名和密码正确
4. 确认用户有访问数据库的权限

```bash
# 测试数据库连接
mysql -uroot -p -e "SELECT 1"
```

### Q: 数据库不存在

**错误信息**: `SQLSTATE[42000] [1049] Unknown database 'db'`

**解决方案**:

```bash
# 导入数据库
mysql -uroot -p < schema.sql
```

### Q: 表不存在

**错误信息**: `SQLSTATE[42S02] Base table or view not found`

**解决方案**:

重新导入数据库：

```bash
mysql -uroot -p < schema.sql
```

## 上传问题

### Q: 图片上传失败

**可能原因**:

1. `uploads/` 目录不存在或不可写
2. PHP 配置限制

**解决方案**:

```bash
# 创建上传目录
mkdir -p uploads
chmod 755 uploads

# 检查 PHP 配置
php -i | grep upload_max_filesize
php -i | grep post_max_size
```

修改 `php.ini`：

```ini
upload_max_filesize = 5M
post_max_size = 8M
```

### Q: 图片格式不支持

**错误信息**: `不支持的文件类型，仅支持 JPG/PNG/GIF/WebP`

**解决方案**: 仅支持以下格式：

- image/jpeg
- image/png
- image/gif
- image/webp

## 功能问题

### Q: 留言发表后没有显示

**可能原因**:

1. 触发了防刷限制（30 秒间隔）
2. CSRF 验证失败

**解决方案**:

1. 等待 30 秒后重试
2. 刷新页面获取新的 CSRF token

### Q: 编辑留言时提示"无权编辑"

**原因**: 仅原留言者 IP 或管理员可编辑

**解决方案**:

1. 使用原发言的设备/IP 编辑
2. 或使用管理员账号登录后编辑

### Q: 删除留言时提示"密码错误"

**原因**: 删除密码不正确

**解决方案**:

默认删除密码为 `123456`，如已修改请使用新密码。

### Q: 点赞没有反应

**可能原因**:

1. 同一 IP 60 秒内已点赞过
2. 留言已被删除或隐藏

**解决方案**: 等待 60 秒后重试

### Q: 搜索没有结果

**可能原因**:

1. 关键词不匹配
2. 搜索的留言已被隐藏或删除

**解决方案**: 尝试更短或不同的关键词

## 管理员问题

### Q: 无法登录管理员

**可能原因**:

1. 5 分钟内尝试次数过多（最多 5 次）
2. 用户名或密码错误

**解决方案**:

1. 等待 5 分钟后重试
2. 确认用户名：`admin`
3. 确认密码：`admin123`

### Q: 通知没有显示

**原因**: 通知功能仅管理员可见

**解决方案**: 登录管理员账号后查看

### Q: 导出数据失败

**原因**: 需要管理员权限

**解决方案**: 登录管理员账号后导出

## 性能问题

### Q: 页面加载慢

**可能原因**:

1. 留言数量过多
2. 图片未优化

**解决方案**:

1. 调整 `config.php` 中的 `page_size`
2. 优化上传的图片大小

### Q: 图片加载慢

**解决方案**:

1. 上传前压缩图片
2. 使用 WebP 格式（更小）

## 安全问题

### Q: 如何修改默认密码

**修改删除密码**:

编辑 `config.php`：

```php
'delete_password' => 'your-new-password',
```

**修改管理员密码**:

```sql
-- 生成新密码哈希
php -r "echo password_hash('new-password', PASSWORD_DEFAULT);"

-- 更新数据库
UPDATE admins SET password = '$2y$10$...' WHERE username = 'admin';
```

### Q: 如何启用 HTTPS

1. 获取 SSL 证书
2. 配置 Web 服务器启用 HTTPS
3. 系统会自动启用 secure cookie

### Q: CSRF 验证失败

**原因**: CSRF token 过期或无效

**解决方案**: 刷新页面获取新的 token

## 开发问题

### Q: 如何添加新功能

1. 在 `api/` 目录创建新的处理文件
2. 在 `api/index.php` 中添加路由
3. 在 `assets/app.js` 中添加前端交互

### Q: 如何修改样式

编辑 `assets/style.css`，使用 CSS 变量进行主题定制：

```css
:root {
    --accent: #0071e3;      /* 主题色 */
    --danger: #ff3b30;      /* 危险色 */
    --success: #34c759;     /* 成功色 */
}
```

### Q: 如何添加新的 API 接口

1. 在 `api/` 目录创建处理函数
2. 在 `api/index.php` 的 switch 中添加路由
3. 使用 `jsonResponse()` 返回结果

## 获取帮助

如果以上方案无法解决你的问题：

1. 检查 PHP 错误日志
2. 检查 Web 服务器错误日志
3. 在 GitHub Issues 中提问
