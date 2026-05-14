# 配置说明

## 配置文件位置

所有配置项集中在 `config.php` 文件中：

```php
<?php
return [
    // 数据库配置
    'db' => [...],
    
    // 删除密码
    'delete_password' => '123456',
    
    // 防刷配置
    'rate_limit_seconds' => 30,
    
    // 分页配置
    'page_size' => 10,
    'max_page_size' => 50,
    
    // 上传配置
    'upload_dir' => __DIR__ . '/uploads',
    'upload_max_size' => 5 * 1024 * 1024,
    'upload_allowed' => [...],
    
    // 管理员配置
    'admin_default_password' => 'admin123',
];
```

## 配置项详解

### 数据库配置

| 配置项 | 类型 | 默认值 | 说明 |
|--------|------|--------|------|
| `db.host` | string | `localhost` | 数据库主机地址 |
| `db.port` | int | `3306` | 数据库端口 |
| `db.name` | string | `db` | 数据库名称 |
| `db.user` | string | `root` | 数据库用户名 |
| `db.pass` | string | `root` | 数据库密码 |
| `db.charset` | string | `utf8mb4` | 字符集 |

### 安全配置

| 配置项 | 类型 | 默认值 | 说明 |
|--------|------|--------|------|
| `delete_password` | string | `123456` | 删除留言所需密码 |
| `rate_limit_seconds` | int | `30` | 同一 IP 发言间隔（秒） |
| `admin_default_password` | string | `admin123` | 管理员默认密码 |

### 分页配置

| 配置项 | 类型 | 默认值 | 说明 |
|--------|------|--------|------|
| `page_size` | int | `10` | 每页显示数量 |
| `max_page_size` | int | `50` | 每页最大数量 |

### 上传配置

| 配置项 | 类型 | 默认值 | 说明 |
|--------|------|--------|------|
| `upload_dir` | string | `__DIR__ . '/uploads'` | 上传目录路径 |
| `upload_max_size` | int | `5242880` (5MB) | 最大上传大小（字节） |
| `upload_allowed` | array | `['image/jpeg', 'image/png', 'image/gif', 'image/webp']` | 允许的 MIME 类型 |

## 生产环境建议

### 修改默认密码

```php
// 修改删除密码
'delete_password' => 'your-strong-password',

// 管理员密码需要在数据库中修改
// 使用 password_hash() 生成新密码哈希
```

### 调整防刷参数

```php
// 降低发言间隔（防止滥用）
'rate_limit_seconds' => 60,

// 降低分页大小（减少性能压力）
'page_size' => 20,
'max_page_size' => 30,
```

### 限制上传

```php
// 限制上传大小
'upload_max_size' => 2 * 1024 * 1024, // 2MB

// 限制允许的类型
'upload_allowed' => ['image/jpeg', 'image/png'], // 仅 JPG/PNG
```

## 环境变量

项目当前使用配置文件方式，不支持环境变量。如需使用环境变量，可修改 `config.php`：

```php
<?php
return [
    'db' => [
        'host' => getenv('DB_HOST') ?: 'localhost',
        'port' => (int)(getenv('DB_PORT') ?: 3306),
        'name' => getenv('DB_NAME') ?: 'db',
        'user' => getenv('DB_USER') ?: 'root',
        'pass' => getenv('DB_PASS') ?: 'root',
        'charset' => 'utf8mb4',
    ],
    // ...
];
```

## 安全头配置

系统自动添加以下安全头（在 `core/helpers.php` 的 `sendSecurityHeaders()` 中）：

- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: DENY`
- `X-X-Content-Type-Options: nosniff`
- `X-XSS-Protection: 1; mode=block`
- `Referrer-Policy: strict-origin-when-cross-origin`

## Session 配置

在 `core/auth.php` 中配置：

```php
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
// HTTPS 时启用
ini_set('session.cookie_secure', '1');
```
