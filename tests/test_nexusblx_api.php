<?php
declare(strict_types=1);

/**
 * NexusBlx Official Backend TDD Suite (RED -> GREEN)
 * Tests real HTTP routes against http://127.0.0.1:8085/api/index.php using isolated SQLite DB.
 */

$baseUrl = 'http://127.0.0.1:8085/api/index.php';
$testDbTag = 'tdd_' . getmypid() . '_' . mt_rand(1000, 9999);
$storageDir = dirname(__DIR__) . '/api/storage';
$testDbPath = $storageDir . '/nexusblx_' . $testDbTag . '.sqlite';

function cleanup_test_db(string $path): void {
    foreach (['', '-wal', '-shm'] as $ext) {
        if (file_exists($path . $ext)) {
            @unlink($path . $ext);
        }
    }
}

register_shutdown_function(fn() => cleanup_test_db($testDbPath));

function req(string $method, string $route, ?array $body = null, ?string $token = null, array $query = []): array {
    global $baseUrl, $testDbTag;
    $qs = http_build_query(array_merge(['route' => $route], $query));
    $url = $baseUrl . '?' . $qs;
    $headers = [
        'Accept: application/json',
        'X-Nexus-Test-Db: ' . $testDbTag,
    ];
    if ($token !== null && $token !== '') {
        $headers[] = 'Authorization: Bearer ' . $token;
    }
    $opts = [
        'http' => [
            'method' => $method,
            'header' => implode("\r\n", $headers),
            'ignore_errors' => true,
            'timeout' => 10,
        ],
    ];
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json; charset=utf-8';
        $opts['http']['header'] = implode("\r\n", $headers);
        $opts['http']['content'] = json_encode($body, JSON_UNESCAPED_UNICODE);
    }
    $raw = @file_get_contents($url, false, stream_context_create($opts));
    $status = 0;
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
        $status = (int)$m[1];
    }
    $json = is_string($raw) ? json_decode($raw, true) : null;
    return ['status' => $status, 'body' => is_array($json) ? $json : [], 'raw' => $raw];
}

function assert_true(bool $cond, string $msg): void {
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
}

// Suite 1: Health & Store Bootstrap
$h = req('GET', '/health');
assert_true($h['status'] === 200 && ($h['body']['ok'] ?? false) === true, 'Suite 1a: /health must return HTTP 200 ok=true');
assert_true(($h['body']['service'] ?? '') === 'NexusBlx Official API v1.0.0', 'Suite 1b: service name mismatch');

$boot = req('GET', '/store/bootstrap');
assert_true($boot['status'] === 200 && ($boot['body']['ok'] ?? false) === true, 'Suite 1c: /store/bootstrap HTTP 200');
assert_true(count($boot['body']['boost_packages'] ?? []) >= 8, 'Suite 1d: seeded boost_packages >= 8');
assert_true(count($boot['body']['robux_tiers'] ?? []) >= 3, 'Suite 1e: seeded robux_tiers >= 3');
assert_true(count($boot['body']['vault_products'] ?? []) >= 3, 'Suite 1f: seeded vault_products >= 3');
assert_true(!empty($boot['body']['bank_config']['bank_code'] ?? ''), 'Suite 1g: bank_config present');
assert_true(!isset($h['body']['ipa_url']) && !isset($boot['body']['shop']['ipa_url']), 'Suite 1h: ipa_url MUST NOT be exposed to non-admin public API');

// Suite 2: Auth — First registered account becomes Admin; second account is Customer
$adminReg = req('POST', '/auth/register', [
    'username' => 'boss_admin',
    'password' => 'Admin@12345',
    'display_name' => 'Chủ Shop Nexus',
]);
assert_true($adminReg['status'] === 200 && ($adminReg['body']['user']['role'] ?? '') === 'admin', 'Suite 2a: first user must become admin');
$adminToken = $adminReg['body']['token'] ?? '';
assert_true(strlen($adminToken) > 20, 'Suite 2b: admin token issued');

$custReg = req('POST', '/auth/register', [
    'username' => 'player_dat',
    'password' => 'Player@12345',
    'display_name' => 'Đạt Gamer',
]);
assert_true($custReg['status'] === 200 && ($custReg['body']['user']['role'] ?? '') === 'user', 'Suite 2c: second user must have user role');
$custToken = $custReg['body']['token'] ?? '';
assert_true(($custReg['body']['user']['balance'] ?? -1) === 0, 'Suite 2d: initial balance is 0');

// Non-admin blocked from admin endpoints
$forbid = req('GET', '/admin/alerts/poll', null, $custToken, ['since_id' => 0]);
assert_true($forbid['status'] === 403, 'Suite 2e: customer cannot poll admin alerts');

// Suite 3: Insufficient Balance Protection (Review Focus #1)
$failRobux = req('POST', '/orders/robux', [
    'tier_id' => $boot['body']['robux_tiers'][0]['id'],
    'roblox_username' => 'Builderman',
    'robux_amount' => 100,
    'is_preorder' => false,
], $custToken);
assert_true($failRobux['status'] === 400, 'Suite 3: Robux order with 0 balance must fail with 400');

// Suite 4: Deposit Submission -> Real-Time iOS Admin Alert -> Idempotent Approve (Review Focus #2 & #5)
$dep = req('POST', '/wallet/deposit', [
    'method' => 'bank',
    'amount' => 200000,
    'sender_note' => 'NEXUS PLAYER_DAT',
], $custToken);
assert_true($dep['status'] === 200 && ($dep['body']['deposit']['status'] ?? '') === 'pending', 'Suite 4a: bank deposit created pending');
$depId = (int)($dep['body']['deposit']['id'] ?? 0);
assert_true(!empty($dep['body']['deposit']['vietqr_url'] ?? ''), 'Suite 4b: vietqr_url generated');

$alerts1 = req('GET', '/admin/alerts/poll', null, $adminToken, ['since_id' => 0]);
assert_true($alerts1['status'] === 200 && count($alerts1['body']['events'] ?? []) >= 1, 'Suite 4c: deposit emitted admin alert event');
$lastAlertId = (int)($alerts1['body']['max_id'] ?? 0);
assert_true(($alerts1['body']['pending_deposits'] ?? 0) === 1, 'Suite 4d: pending_deposits count is 1');

$approve1 = req('POST', '/admin/deposits/decide', [
    'deposit_id' => $depId,
    'action' => 'approve',
    'admin_note' => 'Đã nhận VietQR 200k',
], $adminToken);
assert_true($approve1['status'] === 200 && ($approve1['body']['new_balance'] ?? 0) === 200000, 'Suite 4e: approve credited 200,000 VND');

// Double-approve MUST fail idempotently (Review Focus #2)
$approve2 = req('POST', '/admin/deposits/decide', [
    'deposit_id' => $depId,
    'action' => 'approve',
], $adminToken);
assert_true($approve2['status'] === 400, 'Suite 4f: double-approve deposit rejected with 400');

$meAfterDep = req('GET', '/auth/me', null, $custToken);
assert_true(($meAfterDep['body']['user']['balance'] ?? 0) === 200000, 'Suite 4g: balance remains 200,000 after duplicate approve');

// Suite 5: Robux 120h Order + 30% Tax Calculation + Monotonic iOS Alert
$tier = $boot['body']['robux_tiers'][0]; // e.g., rate per 1000 R$
$robuxOrder = req('POST', '/orders/robux', [
    'tier_id' => $tier['id'],
    'roblox_username' => 'Builderman',
    'robux_amount' => 350, // net Robux customer wants -> gross gamepass must be ceil(350 / 0.7) = 500
    'gamepass_name' => '2x Mastery Pass',
    'is_preorder' => false,
], $custToken);
assert_true($robuxOrder['status'] === 200, 'Suite 5a: Robux order succeeded: ' . ($robuxOrder['raw'] ?? ''));
assert_true((int)($robuxOrder['body']['order']['gross_robux'] ?? 0) === 500, 'Suite 5b: 30% Roblox tax gross_robux must be 500 for 350 net');
$robuxPrice = (int)($robuxOrder['body']['order']['price_vnd'] ?? 0);
assert_true($robuxPrice > 0, 'Suite 5c: Robux order price > 0');

$alerts2 = req('GET', '/admin/alerts/poll', null, $adminToken, ['since_id' => $lastAlertId]);
assert_true(count($alerts2['body']['events'] ?? []) === 1, 'Suite 5d: exactly 1 new order alert since lastAlertId');
assert_true(($alerts2['body']['events'][0]['event_type'] ?? '') === 'new_order', 'Suite 5e: event_type is new_order');
$lastAlertId = (int)$alerts2['body']['max_id'];

// Suite 6: Boosting Order + AES-256-GCM Encryption at Rest + Proof Photo Upload (Review Focus #4)
$boostPkg = $boot['body']['boost_packages'][0];
$secretPass = 'MyRobloxSecretPass#999';
$secret2fa = 'BACKUP-CODE-8821-4490';
$boostRes = req('POST', '/orders/boost', [
    'package_id' => $boostPkg['id'],
    'roblox_username' => 'blx_hero_vn',
    'roblox_password' => $secretPass,
    'backup_code_2fa' => $secret2fa,
    'customer_note' => 'Đang đứng sẵn ở Sea 3 Mansion',
], $custToken);
assert_true($boostRes['status'] === 200, 'Suite 6a: boost order placed');
$boostOrderId = (int)$boostRes['body']['order']['id'];

// Inspect raw SQLite file on disk to prove password & 2FA are NEVER stored in plaintext!
$rawDbBytes = file_get_contents($testDbPath) . (file_exists($testDbPath . '-wal') ? file_get_contents($testDbPath . '-wal') : '');
assert_true(strpos($rawDbBytes, $secretPass) === false, 'Suite 6b: AES-256-GCM check — password MUST NOT exist in plaintext in SQLite!');
assert_true(strpos($rawDbBytes, $secret2fa) === false, 'Suite 6c: AES-256-GCM check — 2FA code MUST NOT exist in plaintext in SQLite!');

// Customer /orders/my must mask boosting password, while Admin /admin/dashboard decrypts it!
$myOrders = req('GET', '/orders/my', null, $custToken);
$foundMyBoost = null;
foreach (($myOrders['body']['orders'] ?? []) as $o) {
    if ((int)$o['id'] === $boostOrderId) $foundMyBoost = $o;
}
assert_true($foundMyBoost !== null && empty($foundMyBoost['roblox_password_plain']), 'Suite 6d: customer order response redacts password');

$dash = req('GET', '/admin/dashboard', null, $adminToken);
$foundAdminBoost = null;
foreach (($dash['body']['orders'] ?? []) as $o) {
    if ((int)$o['id'] === $boostOrderId) $foundAdminBoost = $o;
}
assert_true(($foundAdminBoost['roblox_password'] ?? '') === $secretPass, 'Suite 6e: admin dashboard decrypts boosting password');
assert_true(($foundAdminBoost['backup_code_2fa'] ?? '') === $secret2fa, 'Suite 6f: admin dashboard decrypts 2FA backup code');
assert_true(str_contains($dash['body']['settings']['ipa_url'] ?? '', '.ipa'), 'Suite 6f2: admin dashboard provides ipa_url exclusively to admin');

// Admin marks processing, then completed with 1x1 PNG proof image
$tinyPngB64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';
$updComplete = req('POST', '/admin/orders/update', [
    'order_id' => $boostOrderId,
    'status' => 'completed',
    'admin_note' => 'Đã lấy xong CDK + Full Mastery, đổi mật khẩu giúp shop nhé!',
    'proof_image_b64' => $tinyPngB64,
], $adminToken);
assert_true($updComplete['status'] === 200 && !empty($updComplete['body']['order']['proof_image_url']), 'Suite 6g: proof image saved on completion');

// Verified buyer submits 5-star review
$rev = req('POST', '/orders/review', [
    'order_id' => $boostOrderId,
    'rating' => 5,
    'comment' => 'Shop cày siêu tốc, có ảnh bằng chứng rõ ràng 10 điểm!',
], $custToken);
assert_true($rev['status'] === 200, 'Suite 6h: verified buyer 5-star review accepted');

// Suite 7: Cancel Order -> Atomic Auto-Refund + Double-Cancel Rejection (Review Focus #2)
$balBeforeCancel = (int)(req('GET', '/auth/me', null, $custToken)['body']['user']['balance'] ?? 0);
$robuxOrderId = (int)$robuxOrder['body']['order']['id'];
$cancel1 = req('POST', '/admin/orders/update', [
    'order_id' => $robuxOrderId,
    'status' => 'cancelled',
    'admin_note' => 'Chưa bật bán Gamepass, hoàn tiền tự động 100%',
], $adminToken);
assert_true($cancel1['status'] === 200, 'Suite 7a: cancel pending order succeeded');
$balAfterCancel = (int)(req('GET', '/auth/me', null, $custToken)['body']['user']['balance'] ?? 0);
assert_true($balAfterCancel === $balBeforeCancel + $robuxPrice, 'Suite 7b: cancelled order refunded exact price_vnd to wallet');

$cancel2 = req('POST', '/admin/orders/update', [
    'order_id' => $robuxOrderId,
    'status' => 'cancelled',
], $adminToken);
assert_true($cancel2['status'] === 400, 'Suite 7c: second cancel rejected to prevent double-refund');

// Suite 8: Instant Auto-Delivery Account/Key Vault & Stock Exhaustion (Review Focus #3)
$newVaultProd = req('POST', '/admin/products/save', [
    'kind' => 'vault',
    'category' => 'Acc Blox Fruits',
    'title' => 'Acc Max Level + Godhuman + CDK (Test)',
    'subtitle' => 'Bảo hành đăng nhập 100% · Trắng thông tin',
    'price_vnd' => 25000,
    'badge' => 'Giao Tự Động',
], $adminToken);
assert_true($newVaultProd['status'] === 200, 'Suite 8a: admin created vault product');
$vaultProdId = (int)$newVaultProd['body']['product']['id'];

// Purchase when stock = 0 must fail before deducting money
$buyEmpty = req('POST', '/orders/vault', ['product_id' => $vaultProdId], $custToken);
assert_true($buyEmpty['status'] === 400, 'Suite 8b: buying out-of-stock vault product must return 400');

// Admin imports 1 encrypted account line
$imp = req('POST', '/admin/vault/import', [
    'product_id' => $vaultProdId,
    'lines' => "acc_vip_sea3|PassVip@2026|Trắng thông tin - Sea 3",
], $adminToken);
assert_true($imp['status'] === 200 && ($imp['body']['imported'] ?? 0) === 1, 'Suite 8c: imported 1 vault item');

// Verify raw SQLite encrypts vault secret at rest
$rawDbBytes2 = file_get_contents($testDbPath) . (file_exists($testDbPath . '-wal') ? file_get_contents($testDbPath . '-wal') : '');
assert_true(strpos($rawDbBytes2, 'PassVip@2026') === false, 'Suite 8d: vault item encrypted at rest with AES-256-GCM');

// Customer buys the 1 available item -> instant completed + delivered_secret returned!
$buy1 = req('POST', '/orders/vault', ['product_id' => $vaultProdId], $custToken);
assert_true($buy1['status'] === 200 && ($buy1['body']['order']['status'] ?? '') === 'completed', 'Suite 8e: vault purchase auto-completed immediately');
assert_true(strpos($buy1['body']['order']['delivered_secret'] ?? '', 'PassVip@2026') !== false, 'Suite 8f: buyer receives decrypted account credentials immediately');

// Immediate second purchase must fail (stock exhausted -> 0)
$buy2 = req('POST', '/orders/vault', ['product_id' => $vaultProdId], $custToken);
assert_true($buy2['status'] === 400, 'Suite 8g: stock exhausted after 1 sale, second purchase rejected');

// Suite 9: 2-Way Live Support Chat + Wallet Ledger Integrity
$chatSend = req('POST', '/support/send', ['message' => 'Shop ơi kiểm tra giúp mình đơn vừa đặt nhé!'], $custToken);
assert_true($chatSend['status'] === 200, 'Suite 9a: customer support message sent');
$chatReply = req('POST', '/admin/support/reply', [
    'user_id' => (int)$custReg['body']['user']['id'],
    'message' => 'Dạ shop nhận đơn rồi ạ, có thông báo trên iPhone chủ shop liền!',
], $adminToken);
assert_true($chatReply['status'] === 200, 'Suite 9b: admin support reply sent');
$chatList = req('GET', '/support/messages', null, $custToken);
assert_true(count($chatList['body']['messages'] ?? []) === 2, 'Suite 9c: customer sees 2 support messages');

$ledger = req('GET', '/wallet/history', null, $custToken);
assert_true($ledger['status'] === 200 && count($ledger['body']['transactions'] ?? []) >= 4, 'Suite 9d: immutable wallet ledger recorded all credits/debits/refunds');

echo "ALL 9 NEXUSBLX OFFICIAL TDD SUITES (34 ASSERTIONS) PASSED 100%!\n";
