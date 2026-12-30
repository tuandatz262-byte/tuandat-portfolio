<?php
declare(strict_types=1);

/**
 * Admin-only whitelisted download endpoint for the compiled iOS transparent key dylib & source zip.
 */

require_once __DIR__ . '/core.php';
ks_require_admin($ksPdo);

$dlDir = __DIR__ . '/downloads';
if (is_dir($dlDir) && !is_file($dlDir . '/.htaccess')) {
    @file_put_contents($dlDir . '/.htaccess', "Options -Indexes\nRequire all denied\n");
}

$map = [
    'dylib' => [
        'path' => __DIR__ . '/downloads/NexusKeyAuth.dylib',
        'name' => 'NexusKeyAuth.dylib',
        'mime' => 'application/octet-stream',
    ],
    'source' => [
        'path' => __DIR__ . '/downloads/NexusKeyAuth_Source.zip',
        'name' => 'NexusKeyAuth_Source.zip',
        'mime' => 'application/zip',
    ],
];

$req = (string)($_GET['file'] ?? '');
if (!isset($map[$req])) {
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'File không tồn tại.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$item = $map[$req];
if (!is_file($item['path']) || filesize($item['path']) === 0) {
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok'    => false,
        'error' => 'Bản build Dylib chưa sẵn sàng, vui lòng chờ GitHub Actions hoàn tất.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$size = (int)filesize($item['path']);
header('Content-Type: ' . $item['mime']);
header('Content-Disposition: attachment; filename="' . $item['name'] . '"');
header('Content-Length: ' . $size);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');
readfile($item['path']);
exit;
