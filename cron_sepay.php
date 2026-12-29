<?php
declare(strict_types=1);

/**
 * SePay Cron1s Endpoint (1-second lock & throttle + SePay Transactions List API sync).
 * Configure on cron1s / cron-job.org / cPanel Cron:
 *   GET https://nexusaivn.site/cron1s.php?key=<SEPAY_CRON_KEY>
 *   (or https://nexusaivn.site/cron_sepay.php?key=<SEPAY_CRON_KEY>)
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__ . '/core.php';

$isAdmin = ks_check_admin($ksPdo);
$expectedKey = trim(ks_get_setting($ksPdo, 'sepay_cron_key', ''));
$providedKey = trim((string)($_GET['key'] ?? $_SERVER['HTTP_X_CRON_KEY'] ?? ''));

$keyOk = ($expectedKey !== '' && $providedKey !== '' && hash_equals($expectedKey, $providedKey));
if (!$isAdmin && !$keyOk) {
    ks_json_out(['ok' => false, 'error' => 'Invalid cron key'], 401);
}

$force = $isAdmin && !empty($_GET['force']);
$res = ks_sync_sepay_transactions($ksPdo, $force);
$http = (int)($res['http'] ?? 200);
unset($res['http']);
$res['auto_purged_keys'] = (int)($ksAutoPurgedKeys ?? 0);
ks_json_out($res, $http);
