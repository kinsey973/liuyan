# Liuyan - 现代留言板系统

一个基于 PHP + MySQL 的轻量级留言板系统，支持 Markdown、图片上传、回复、点赞、搜索、管理员后台等功能。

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

## 技术栈

| 层级 | 技术 |
|------|------|
| 后端 | PHP 8.0+ |
| 数据库 | MySQL 5.7+ / 8.0+ |
| 前端 | 原生 HTML/CSS/JS（无框架依赖） |
| 样式 | CSS Variables + 响应式布局 |
| 图标 | SVG（内联） |

## 项目结构

```
liuyan/
├── index.php              # 首页入口
├── config.php             # 应用配置
├── schema.sql             # 数据库建表语句
├── api/
│   ├── index.php          # API 路由入口
│   ├── comments.php       # 留言 CRUD 处理
│   ├── admin.php          # 管理员登录/登出
│   ├── upload.php         # 图片上传
│   ├── export.php         # 数据导出（CSV/JSON）
│   └── notifications.php  # 通知管理
├── core/
│   ├── db.php             # PDO 数据库连接
│   ├── helpers.php        # 工具函数（JSON/Markdown/CSRF）
│   └── auth.php           # Session 认证与管理员管理
├── templates/
│   ├── header.php         # 页面头部（导航/搜索/管理入口）
│   └── footer.php         # 页面底部（弹窗/Toast/脚本）
├── assets/
│   ├── style.css          # 全局样式
│   └── app.js             # 前端交互逻辑
└── uploads/               # 图片上传目录
```

## 安装与运行

### 环境要求

- PHP 8.0+
- MySQL 5.7+ / 8.0+
- Composer（可选）

### 快速开始

**1. 克隆项目**

```bash
git clone https://github.com/your-username/liuyan.git
cd liuyan
```

**2. 导入数据库**

```bash
mysql -uroot -p < schema.sql
```

**3. 修改配置**

编辑 `config.php`，修改数据库连接信息：

```php
'db' => [
    'host'    => 'localhost',
    'port'    => 3306,
    'name'    => 'db',
    'user'    => 'root',
    'pass'    => 'your_password',
    'charset' => 'utf8mb4',
],
```

**4. 启动开发服务器**

```bash
php -S localhost:8000
```

**5. 访问系统**

打开浏览器访问 `http://localhost:8000`

### 默认账号

| 角色 | 用户名 | 密码 |
|------|--------|------|
| 管理员 | admin | admin123 |
| 删除密码 | - | 123456 |

> 部署生产环境后请立即修改默认密码

## 使用说明

### 发表留言

1. 在首页顶部填写昵称（可选）和留言内容
2. 支持 Markdown 语法：`**粗体**` `*斜体*` `` `代码` `` `> 引用` `[链接](url)` `![图片](url)`
3. 可选添加图片（点击"添加图片"按钮）
4. 点击"发表留言"提交

### 回复留言

1. 点击留言卡片的"回复"按钮
2. 页面自动滚动到输入框，placeholder 变为"回复 @用户名..."
3. 输入回复内容并提交
4. 点击"取消回复"可退出回复模式

### 编辑留言

1. 点击自己留言的"编辑"按钮
2. 在弹窗中修改内容
3. 点击"保存"提交

> 仅原留言者 IP 或管理员可编辑

### 删除留言

1. 点击"删除"按钮
2. 输入删除密码（默认：123456）
3. 点击"确认删除"

### 管理员操作

1. 点击右上角盾牌图标
2. 输入管理员账号密码登录（admin / admin123）
3. 登录后可执行：
   - **置顶留言** - 将留言固定在列表顶部
   - **隐藏留言** - 从列表中隐藏留言
   - **导出数据** - 导出为 CSV 或 JSON 格式
   - **查看通知** - 查看回复和点赞通知

## 截图

![](https://insey.oss-cn-shenzhen.aliyuncs.com/kin/202605142008499.png)

## API 接口

| 方法 | 接口 | 说明 |
|------|------|------|
| GET | `?action=list` | 获取留言列表 |
| GET | `?action=search&q=关键词` | 搜索留言 |
| GET | `?action=replies&parent_id=ID` | 获取回复列表 |
| POST | `action=post` | 发表留言 |
| POST | `action=edit` | 编辑留言 |
| POST | `action=delete` | 删除留言 |
| POST | `action=like` | 点赞 |
| POST | `action=admin_login` | 管理员登录 |
| POST | `action=admin_logout` | 管理员登出 |
| GET | `?action=admin_check` | 检查登录状态 |
| GET | `?action=export&format=csv` | 导出 CSV |
| GET | `?action=export&format=json` | 导出 JSON |

详细 API 文档请参考 [docs/api/endpoints.md](docs/api/endpoints.md)

## 配置说明

详细配置项请参考 [docs/guide/config.md](docs/guide/config.md)

## License

[MIT License](LICENSE)
