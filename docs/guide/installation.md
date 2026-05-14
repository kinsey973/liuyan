# 安装指南

## 环境要求

| 组件 | 最低版本 | 推荐版本 |
|------|----------|----------|
| PHP | 7.4+ | 8.0+ |
| MySQL | 5.7+ | 8.0+ |
| Web Server | Apache 2.4+ / Nginx 1.18+ | 最新版 |

### PHP 扩展要求

- PDO（MySQL 驱动）
- session
- fileinfo
- gd 或 imagick（图片处理）

## 安装步骤

### 方式一：PHP 内置服务器（开发推荐）

```bash
# 1. 克隆项目
git clone https://github.com/your-username/liuyan.git
cd liuyan

# 2. 导入数据库
mysql -uroot -p < schema.sql

# 3. 修改数据库配置
# 编辑 config.php，修改 db 部分的 host、port、name、user、pass

# 4. 启动服务器
php -S localhost:8000

# 5. 访问 http://localhost:8000
```

### 方式二：Apache/Nginx 部署

```bash
# 1. 将项目文件放到 Web 根目录
cp -r liuyan /var/www/html/

# 2. 导入数据库
mysql -uroot -p < /var/www/html/liuyan/schema.sql

# 3. 修改数据库配置
vim /var/www/html/liuyan/config.php

# 4. 确保 uploads 目录可写
chmod -R 755 /var/www/html/liuyan/uploads
```

**Apache 配置示例：**

```apache
<VirtualHost *:80>
    ServerName liuyan.local
    DocumentRoot /var/www/html/liuyan
    
    <Directory /var/www/html/liuyan>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

**Nginx 配置示例：**

```nginx
server {
    listen 80;
    server_name liuyan.local;
    root /var/www/html/liuyan;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

### 方式三：Docker（可选）

> 项目暂未提供 Dockerfile，如需容器化部署可参考以下结构

```dockerfile
FROM php:8.0-apache
RUN docker-php-ext-install pdo pdo_mysql
COPY . /var/www/html/
RUN chmod -R 755 /var/www/html/uploads
```

## 数据库初始化

`schema.sql` 会自动创建数据库 `db` 和所有必要的表：

- `comments` - 留言表
- `notifications` - 通知表
- `admins` - 管理员表
- `comment_likes` - 点赞记录表

默认管理员账号：`admin` / `admin123`

## 常见安装问题

### Q: 数据库连接失败

检查 `config.php` 中的数据库配置：

```php
'db' => [
    'host'    => 'localhost',  // 确认主机地址
    'port'    => 3306,         // 确认端口
    'name'    => 'db',         // 确认数据库名
    'user'    => 'root',       // 确认用户名
    'pass'    => 'root',       // 确认密码
],
```

### Q: 图片上传失败

1. 确保 `uploads/` 目录存在且可写
2. 检查 PHP 配置：
   ```ini
   upload_max_filesize = 5M
   post_max_size = 8M
   ```
3. 检查 `config.php` 中的上传配置

### Q: 中文乱码

确保数据库使用 utf8mb4 字符集：

```sql
CREATE DATABASE db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### Q: CSRF 验证失败

刷新页面获取新的 CSRF token，或检查 session 是否正常工作。

### Q: 权限不足

```bash
# Linux/Mac
chmod -R 755 uploads/
chown -R www-data:www-data uploads/

# Windows
# 确保 IIS/IUSR 对 uploads 目录有写入权限
```
