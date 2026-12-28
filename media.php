<?php
declare(strict_types=1);

/**
 * Public image reader for Admin-uploaded App Showcase thumbnails inside data/uploads/.
 */

require_once __DIR__ . '/core.php';

$f = (string)($_GET['f'] ?? '');
if (!preg_match('/^[a-f0-9]{24}\.(png|jpe?g|webp|gif)$/i', $f, $m)) {
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'Ảnh không tồn tại.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$path = ks_uploads_dir() . '/' . $f;
if (!is_file($path) || filesize($path) === 0) {
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'Ảnh không tồn tại.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$ext = strtolower($m[1]);
$mimeMap = [
    'png'  => 'image/png',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'webp' => 'image/webp',
    'gif'  => 'image/gif',
];

header('Content-Type: ' . ($mimeMap[$ext] ?? 'application/octet-stream'));
header('Content-Length: ' . (int)filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=86400');
readfile($path);
exit;
