# GitHub Pages 部署说明

## 方案选择

GitHub Pages 仅支持静态文件，而本项目是 PHP 动态应用。有以下方案：

### 方案一：静态文档站（推荐）

仅部署 `docs/` 目录下的 Markdown 文档，不部署应用本身。

**优点**：
- 零配置，GitHub 原生支持
- 无需服务器
- 自动 HTTPS

**适用场景**：
- 项目文档展示
- API 文档
- 使用说明

### 方案二：完整应用部署

将 PHP 应用部署到支持 PHP 的服务器。

**适用场景**：
- 实际使用留言板功能
- 生产环境部署

---

## 方案一：GitHub Pages 文档部署（最简单）

### 步骤 1：启用 GitHub Pages

1. 登录 GitHub，进入项目仓库
2. 点击 **Settings** → **Pages**
3. **Source** 选择 `Deploy from a branch`
4. **Branch** 选择 `main`，文件夹选择 `/docs`
5. 点击 **Save**

### 步骤 2：等待部署

- GitHub 会自动构建并部署
- 通常需要 1-5 分钟
- 部署完成后会显示访问地址

### 步骤 3：访问文档

访问地址格式：`https://your-username.github.io/liuyan/`

### 自定义域名（可选）

1. 在 `docs/` 目录创建 `CNAME` 文件
2. 文件内容为你的域名：`docs.example.com`
3. 在域名服务商配置 DNS 解析

---

## 方案二：完整应用部署

### 推荐平台

| 平台 | 类型 | PHP 支持 | 数据库 | 免费额度 |
|------|------|----------|--------|----------|
| **Railway** | PaaS | ✅ | MySQL | $5/月免费额度 |
| **Render** | PaaS | ✅ | PostgreSQL | 免费层 |
| **Fly.io** | PaaS | ✅ | MySQL（需外部） | 免费额度 |
| **Vercel** | Serverless | ✅ | 需外部数据库 | 免费层 |
| **传统 VPS** | 自建 | ✅ | ✅ | - |

### Railway 部署示例

**1. 创建 `Procfile`**

```
web: php -S 0.0.0.0:$PORT
```

**2. 创建 `railway.json`**

```json
{
  "$schema": "https://railway.app/railway.schema.json",
  "build": {
    "builder": "NIXPACKS"
  },
  "deploy": {
    "startCommand": "php -S 0.0.0.0:$PORT",
    "healthcheckPath": "/"
  }
}
```

**3. 部署**

```bash
# 安装 Railway CLI
npm install -g @railway/cli

# 登录
railway login

# 初始化项目
railway init

# 添加 MySQL 插件
railway add --plugin mysql

# 部署
railway up
```

**4. 配置环境变量**

在 Railway 控制台设置：

```
DB_HOST=mysql.railway.internal
DB_PORT=3306
DB_NAME=railway
DB_USER=root
DB_PASS=your-password
```

修改 `config.php` 支持环境变量：

```php
'db' => [
    'host'    => getenv('DB_HOST') ?: 'localhost',
    'port'    => (int)(getenv('DB_PORT') ?: 3306),
    'name'    => getenv('DB_NAME') ?: 'db',
    'user'    => getenv('DB_USER') ?: 'root',
    'pass'    => getenv('DB_PASS') ?: 'root',
    'charset' => 'utf8mb4',
],
```

### Docker 部署

**1. 创建 `Dockerfile`**

```dockerfile
FROM php:8.0-apache

# 安装扩展
RUN docker-php-ext-install pdo pdo_mysql

# 启用 Apache rewrite
RUN a2enmod rewrite

# 复制项目文件
COPY . /var/www/html/

# 设置权限
RUN chown -R www-data:www-data /var/www/html
RUN chmod -R 755 /var/www/html/uploads

EXPOSE 80
```

**2. 创建 `docker-compose.yml`**

```yaml
version: '3.8'

services:
  web:
    build: .
    ports:
      - "8000:80"
    depends_on:
      - db
    environment:
      - DB_HOST=db
      - DB_PORT=3306
      - DB_NAME=db
      - DB_USER=root
      - DB_PASS=root

  db:
    image: mysql:8.0
    environment:
      - MYSQL_ROOT_PASSWORD=root
      - MYSQL_DATABASE=db
    volumes:
      - mysql_data:/var/lib/mysql
      - ./schema.sql:/docker-entrypoint-initdb.d/schema.sql

volumes:
  mysql_data:
```

**3. 启动**

```bash
docker-compose up -d
```

### VPS 部署

**1. 安装环境**

```bash
# Ubuntu/Debian
sudo apt update
sudo apt install php php-mysql php-fpm mysql-server nginx

# CentOS
sudo yum install php php-mysql nginx mysql-server
```

**2. 配置 Nginx**

```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /var/www/liuyan;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.ht {
        deny all;
    }
}
```

**3. 部署代码**

```bash
cd /var/www
git clone https://github.com/your-username/liuyan.git
chmod -R 755 liuyan/uploads
```

**4. 配置 SSL（推荐）**

```bash
sudo apt install certbot python3-certbot-nginx
sudo certbot --nginx -d your-domain.com
```

---

## 常见问题

### Q: GitHub Pages 能运行 PHP 吗？

不能。GitHub Pages 仅支持静态文件。如需运行 PHP，需使用其他平台。

### Q: 如何选择部署方案？

- 仅需文档 → GitHub Pages
- 需要完整功能 → Railway / Render / VPS
- 学习/测试 → Docker 本地部署

### Q: 数据库如何迁移？

导出现有数据：

```bash
mysqldump -uroot -p db > backup.sql
```

导入到新环境：

```bash
mysql -uroot -p new_db < backup.sql
```

### Q: 如何更新部署？

**GitHub Pages**：推送代码后自动部署

**其他平台**：
```bash
# Railway
railway up

# Docker
docker-compose up -d --build

# VPS
cd /var/www/liuyan
git pull
```
