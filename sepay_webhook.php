<?php
declare(strict_types=1);

/**
 * SePay Automatic Bank Transfer Webhook Endpoint.
 * Configure in SePay Dashboard -> Webhooks:
 *   URL:    https://nexusaivn.site/sepay_webhook.php
 *   Method: POST (application/json)
 *   Header: Authorization: Apikey <SEPAY_API_KEY>
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__ . '/core.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    ks_json_out(['success' => false, 'error' => 'Method Not Allowed'], 405);
}

$in = ks_read_input();
$res = ks_process_sepay_webhook($ksPdo, $in, ks_extract_sepay_apikey());
ks_json_out($res['body'], $res['http']);
