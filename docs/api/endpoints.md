# API 接口文档

## 基础信息

- **基础路径**: `api/index.php`
- **请求格式**: GET（查询）/ POST（提交）
- **响应格式**: JSON
- **字符编码**: UTF-8

## 响应格式

```json
{
    "ok": true,
    "msg": "操作成功",
    "data": {}
}
```

| 字段 | 类型 | 说明 |
|------|------|------|
| `ok` | bool | 操作是否成功 |
| `msg` | string | 提示信息 |
| `data` | object/array | 返回数据（可选） |

## 留言接口

### 获取留言列表

**请求**

```
GET ?action=list&page=1&size=10&sort=newest
```

**参数**

| 参数 | 类型 | 必填 | 默认值 | 说明 |
|------|------|------|--------|------|
| `page` | int | 否 | 1 | 页码 |
| `size` | int | 否 | 10 | 每页数量 |
| `sort` | string | 否 | `newest` | 排序方式：`newest`/`oldest`/`popular` |

**响应**

```json
{
    "ok": true,
    "msg": "",
    "data": [
        {
            "id": 1,
            "parent_id": null,
            "username": "用户A",
            "content": "留言内容",
            "image_path": "uploads/abc.jpg",
            "like_count": 5,
            "is_pinned": 1,
            "is_edited": 0,
            "created_at": "2026-05-14 10:00:00",
            "updated_at": null,
            "time_ago": "2 小时前",
            "content_html": "<p>留言内容</p>",
            "reply_count": 3,
            "replies": []
        }
    ],
    "total": 100,
    "page": 1,
    "size": 10,
    "pages": 10
}
```

### 搜索留言

**请求**

```
GET ?action=search&q=关键词
```

**参数**

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| `q` | string | 是 | 搜索关键词（匹配内容和昵称） |

**响应**

```json
{
    "ok": true,
    "msg": "",
    "data": [...],
    "total": 5
}
```

### 获取回复列表

**请求**

```
GET ?action=replies&parent_id=1&offset=0
```

**参数**

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| `parent_id` | int | 是 | 父留言 ID |
| `offset` | int | 否 | 偏移量（用于分页） |

**响应**

```json
{
    "ok": true,
    "msg": "",
    "data": [
        {
            "id": 2,
            "parent_id": 1,
            "username": "用户B",
            "content": "回复内容",
            "like_count": 0,
            "is_edited": 0,
            "created_at": "2026-05-14 10:30:00",
            "time_ago": "1 小时前",
            "content_html": "<p>回复内容</p>"
        }
    ]
}
```

### 发表留言

**请求**

```
POST ?action=post
Content-Type: multipart/form-data
```

**参数**

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| `csrf_token` | string | 是 | CSRF token |
| `username` | string | 否 | 昵称（默认"匿名用户"） |
| `content` | string | 是 | 留言内容（最长 2000 字符） |
| `parent_id` | int | 否 | 父留言 ID（回复时使用） |
| `image_path` | string | 否 | 图片路径 |

**响应**

```json
{
    "ok": true,
    "msg": "留言发表成功",
    "data": {
        "id": 101
    }
}
```

**错误响应**

```json
{
    "ok": false,
    "msg": "提交太频繁，请 20 秒后再试"
}
```

### 编辑留言

**请求**

```
POST ?action=edit
Content-Type: multipart/form-data
```

**参数**

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| `csrf_token` | string | 是 | CSRF token |
| `id` | int | 是 | 留言 ID |
| `content` | string | 是 | 新内容 |

**权限**: 仅原留言者 IP 或管理员

### 删除留言

**请求**

```
POST ?action=delete
Content-Type: multipart/form-data
```

**参数**

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| `csrf_token` | string | 是 | CSRF token |
| `id` | int | 是 | 留言 ID |
| `password` | string | 是 | 删除密码 |

### 点赞

**请求**

```
POST ?action=like
Content-Type: multipart/form-data
```

**参数**

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| `csrf_token` | string | 是 | CSRF token |
| `id` | int | 是 | 留言 ID |

**响应**

```json
{
    "ok": true,
    "msg": "",
    "data": {
        "like_count": 6
    }
}
```

**限制**: 同一 IP 对同一留言 60 秒内只能点赞一次

## 管理员接口

### 管理员登录

**请求**

```
POST ?action=admin_login
Content-Type: multipart/form-data
```

**参数**

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| `csrf_token` | string | 是 | CSRF token |
| `username` | string | 是 | 用户名 |
| `password` | string | 是 | 密码 |

**限制**: 5 分钟内最多 5 次尝试

### 管理员登出

**请求**

```
POST ?action=admin_logout
Content-Type: multipart/form-data
```

### 检查登录状态

**请求**

```
GET ?action=admin_check
```

**响应**

```json
{
    "ok": true,
    "msg": "",
    "logged_in": true,
    "username": "admin"
}
```

### 置顶留言

**请求**

```
POST ?action=pin
Content-Type: multipart/form-data
```

**参数**

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| `csrf_token` | string | 是 | CSRF token |
| `id` | int | 是 | 留言 ID |

**权限**: 仅管理员

### 隐藏留言

**请求**

```
POST ?action=hide
Content-Type: multipart/form-data
```

**参数**

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| `csrf_token` | string | 是 | CSRF token |
| `id` | int | 是 | 留言 ID |

**权限**: 仅管理员

## 通知接口

### 获取未读通知数

**请求**

```
GET ?action=notifications_unread
```

**响应**

```json
{
    "ok": true,
    "msg": "",
    "count": 3
}
```

### 获取通知列表

**请求**

```
GET ?action=notifications_list
```

**权限**: 仅管理员

**响应**

```json
{
    "ok": true,
    "msg": "",
    "data": [
        {
            "id": 1,
            "type": "reply",
            "from_user": "用户A",
            "comment_id": 10,
            "target_id": 5,
            "content": "回复内容摘要",
            "is_read": 0,
            "created_at": "2026-05-14 10:00:00",
            "time_ago": "2 小时前"
        }
    ]
}
```

### 标记通知已读

**请求**

```
POST ?action=notifications_read
Content-Type: multipart/form-data
```

**参数**

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| `csrf_token` | string | 是 | CSRF token |
| `id` | int | 是 | 通知 ID |

### 标记全部已读

**请求**

```
POST ?action=notifications_read_all
Content-Type: multipart/form-data
```

## 导出接口

### 导出数据

**请求**

```
GET ?action=export&format=csv
GET ?action=export&format=json
```

**参数**

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| `format` | string | 否 | 导出格式：`csv`/`json`（默认 json） |

**权限**: 仅管理员

## 图片上传接口

**请求**

```
POST api/upload.php
Content-Type: multipart/form-data
```

**参数**

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| `csrf_token` | string | 是 | CSRF token |
| `image` | file | 是 | 图片文件 |

**限制**:
- 最大 5MB
- 仅支持 JPG/PNG/GIF/WebP

**响应**

```json
{
    "ok": true,
    "msg": "上传成功",
    "data": {
        "path": "uploads/abc123.jpg",
        "width": 800,
        "height": 600
    }
}
```

## 错误码

| 错误信息 | 说明 |
|----------|------|
| `请求方式错误` | 非法的 HTTP 方法 |
| `CSRF 验证失败，请刷新页面重试` | CSRF token 无效或过期 |
| `留言内容不能为空` | 内容为空 |
| `留言内容不能超过 2000 字` | 内容超长 |
| `昵称不能超过 50 字` | 昵称超长 |
| `提交太频繁，请 X 秒后再试` | 触发防刷限制 |
| `密码错误` | 删除密码错误 |
| `留言不存在` | 留言 ID 无效 |
| `无权编辑此留言` | 非原作者也非管理员 |
| `请先登录管理员` | 需要管理员权限 |
| `用户名或密码错误` | 管理员登录失败 |
| `登录尝试过多，请 X 秒后再试` | 触发暴力破解防护 |
| `点赞太频繁，请稍后再试` | 点赞冷却中 |
