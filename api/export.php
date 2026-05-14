<?php
/**
 * 数据导出（CSV / JSON）
 */

require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/auth.php';

// 管理员才能导出
requireLogin();

$format = $_GET['format'] ?? 'json';
$pdo    = getDB();

$stmt = $pdo->query("SELECT id, parent_id, username, content, image_path, like_count, is_pinned, is_edited, status, created_at, updated_at FROM comments ORDER BY created_at DESC");
$rows = $stmt->fetchAll();

if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="comments_' . date('Ymd_His') . '.csv"');
    echo "\xEF\xBB\xBF"; // UTF-8 BOM
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', '父ID', '昵称', '内容', '图片', '点赞', '置顶', '已编辑', '状态', '创建时间', '更新时间']);
    foreach ($rows as $row) {
        fputcsv($output, [
            $row['id'], $row['parent_id'] ?? '', $row['username'], $row['content'],
            $row['image_path'] ?? '', $row['like_count'], $row['is_pinned'], $row['is_edited'],
            $row['status'], $row['created_at'], $row['updated_at'] ?? ''
        ]);
    }
    fclose($output);
    exit;
}

// 默认 JSON
header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="comments_' . date('Ymd_His') . '.json"');
echo json_encode([
    'exported_at' => date('Y-m-d H:i:s'),
    'total'       => count($rows),
    'data'        => $rows,
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
exit;
