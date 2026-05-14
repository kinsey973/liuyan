# Liuyan - 现代留言板系统

一个基于 PHP + MySQL 的轻量级留言板系统，支持 Markdown、图片上传、回复、点赞、搜索、管理员后台等功能。

## 快速开始

```bash
# 1. 克隆项目
git clone https://github.com/your-username/liuyan.git
cd liuyan

# 2. 导入数据库
mysql -uroot -p < schema.sql

# 3. 修改配置（编辑 config.php 中的数据库信息）

# 4. 启动开发服务器
php -S localhost:8000

# 5. 访问 http://localhost:8000
```

## 功能特性

- **留言发布** - 支持 Markdown 语法（粗体、斜体、代码、引用、链接、图片）
- **图片上传** - 支持 JPG/PNG/GIF/WebP，最大 5MB
- **回复功能** - 支持嵌套回复，查看全部回复
- **点赞系统** - IP 防刷，60 秒冷却
- **搜索功能** - 按内容和昵称搜索
- **排序切换** - 最新优先 / 最早优先 / 最多点赞
- **编辑删除** - IP 所有权验证，删除需密码确认
- **管理员后台** - 登录 / 置顶 / 隐藏 / 导出数据（CSV/JSON）
- **通知系统** - 回复和点赞通知，仅管理员可见
- **安全防护** - CSRF 防护、防刷限流、XSS 过滤、暴力破解防护
- **响应式设计** - 适配移动端和桌面端

## 文档导航

| 文档 | 说明 |
|------|------|
| [安装指南](guide/installation.md) | 环境要求、安装步骤、常见问题 |
| [使用说明](guide/usage.md) | 功能使用、操作流程、示例 |
| [配置说明](guide/config.md) | 所有配置项详解 |
| [API 接口](api/endpoints.md) | 后端 API 接口文档 |
| [常见问题](faq.md) | FAQ 和故障排除 |

## 技术栈

| 层级 | 技术 |
|------|------|
| 后端 | PHP 8.0+ |
| 数据库 | MySQL 5.7+ / 8.0+ |
| 前端 | 原生 HTML/CSS/JS（无框架依赖） |
| 样式 | CSS Variables + 响应式布局 |
| 图标 | SVG（内联） |

## 默认账号

| 角色 | 用户名 | 密码 |
|------|--------|------|
| 管理员 | admin | admin123 |
| 删除密码 | - | 123456 |

> 部署生产环境后请立即修改默认密码

## License

MIT License
