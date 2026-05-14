<?php
/**
 * 应用配置 - 所有可配置项集中管理
 */

return [
    // 数据库
    'db' => [
        'host'    => 'localhost',
        'port'    => 3306,
        'name'    => 'db',
        'user'    => 'root',
        'pass'    => 'root',
        'charset' => 'utf8mb4',
    ],

    // 删除密码（生产环境应存入数据库或环境变量）
    'delete_password' => '123456',

    // 防刷：同一 IP 提交间隔（秒）
    'rate_limit_seconds' => 30,

    // 分页
    'page_size'     => 10,
    'max_page_size' => 50,

    // 上传
    'upload_dir'       => __DIR__ . '/uploads',
    'upload_max_size'  => 5 * 1024 * 1024, // 5MB
    'upload_allowed'   => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],

    // 管理员默认密码（首次部署后应修改）
    'admin_default_password' => 'admin123',
];
