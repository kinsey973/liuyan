<?php
/**
 * 图片上传处理
 */

require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/helpers.php';

header('Content-Type: application/json; charset=utf-8');

$cfg = require __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, '请求方式错误');
}

// CSRF 验证
validateCsrfToken();

if (empty($_FILES['image'])) {
    jsonResponse(false, '请选择图片');
}

$file = $_FILES['image'];

// 检查上传错误
if ($file['error'] !== UPLOAD_ERR_OK) {
    jsonResponse(false, '上传失败，请重试');
}

// 检查文件大小
if ($file['size'] > $cfg['upload_max_size']) {
    jsonResponse(false, '文件大小不能超过 ' . ($cfg['upload_max_size'] / 1024 / 1024) . 'MB');
}

// 检查 MIME 类型
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($file['tmp_name']);
if (!in_array($mimeType, $cfg['upload_allowed'])) {
    jsonResponse(false, '不支持的文件类型，仅支持 JPG/PNG/GIF/WebP');
}

// 检查图片是否合法
$imageInfo = getimagesize($file['tmp_name']);
if ($imageInfo === false) {
    jsonResponse(false, '无效的图片文件');
}

// 创建上传目录
$uploadDir = $cfg['upload_dir'];
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// 生成唯一文件名
$filename = generateFilename($file['name']);
$filepath = $uploadDir . '/' . $filename;

if (!move_uploaded_file($file['tmp_name'], $filepath)) {
    jsonResponse(false, '保存文件失败');
}

// 返回相对路径
$relativePath = 'uploads/' . $filename;
jsonResponse(true, '上传成功', ['path' => $relativePath, 'width' => $imageInfo[0], 'height' => $imageInfo[1]]);
