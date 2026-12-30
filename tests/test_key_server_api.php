<?php
declare(strict_types=1);

/**
 * TDD Backend & Security Test Suite for Nexus Key Server
 * Covers: Health/Auth boundary, Admin Link4m config, GetKey 24h without HWID + anti-bypass,
 *         1 Key = 1 Device enforcement (auto-bind, device_mismatch, admin_reset_device),
 *         Full Key Lifecycle (Create/Lock/Unlock/Extend/Delete/Purge),
 *         Public API Server, Win11 Light UI markers, & download.php whitelist.
 */

$tmpDir = sys_get_temp_dir() . '/ks_test_' . getmypid() . '_' . random_int(1000, 9999);
mkdir($tmpDir, 0777, true);

$mockLog = $tmpDir . '/link4m_mock.jsonl';
touch($mockLog);

$mockRouter = $tmpDir . '/mock_link4m.php';
file_put_contents($mockRouter, <<<'PHP'
<?php
$logFile = getenv('MOCK_LOG_FILE') ?: sys_get_temp_dir() . '/link4m_mock.jsonl';
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($uri, PHP_URL_PATH) ?: '/';
parse_str((string)(parse_url($uri, PHP_URL_QUERY) ?? ''), $qs);
header('Content-Type: application/json; charset=utf-8');

if ($path === '/api-shorten/v2') {
    $api = (string)($qs['api'] ?? '');
    $targetUrl = (string)($qs['url'] ?? '');
    $id = substr(sha1($targetUrl . microtime(true)), 0, 8);
    $host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
    $shortUrl = "http://{$host}/go/{$id}";
    file_put_contents($logFile, json_encode([
        'api' => $api,
        'target_url' => $targetUrl,
        'short_url' => $shortUrl,
        'id' => $id,
    ], JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND);

    if ($api !== 'L4M_TEST_TOKEN_2026') {
        echo json_encode(['status' => 'error', 'message' => 'Invalid API token']);
        exit;
    }
    echo json_encode(['status' => 'success', 'shortenedUrl' => $shortUrl]);
    exit;
}

if ($path === '/sepay-mock/transactions/list') {
    $auth = (string)($_SERVER['HTTP_AUTHORIZATION'] ?? '');
    if ($auth !== 'Bearer SEPAY_CRON_TOKEN_2026') {
        http_response_code(401);
        echo json_encode(['status' => 401, 'error' => 'Unauthorized']);
        exit;
    }
    $txFile = dirname($logFile) . '/sepay_txs.json';
    $txs = is_file($txFile) ? json_decode((string)file_get_contents($txFile), true) : [];
    if (!is_array($txs)) $txs = [];
    echo json_encode(['status' => 200, 'transactions' => $txs]);
    exit;
}

http_response_code(404);
echo json_encode(['status' => 'error', 'message' => 'Not found']);
PHP);

$envFile = $tmpDir . '/env.php';
file_put_contents($envFile, <<<'PHP'
<?php
return [
    'ADMIN_PASSWORD' => 'secretAdmin123',
    'APP_SECRET'     => 'ks_test_secret_2026',
];
PHP);

$mockPort = random_int(18100, 18499);
$appPort  = $mockPort + 500;
$docRoot  = dirname(__DIR__);

// Router for built-in PHP server to emulate .htaccess blocking of core.php
$appRouter = $tmpDir . '/app_router.php';
file_put_contents($appRouter, sprintf(<<<'PHP'
<?php
$docRoot = %s;
$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$filePath = realpath($docRoot . $uriPath);
if ($uriPath === '/core.php') {
    $_SERVER['SCRIPT_FILENAME'] = $docRoot . '/core.php';
    require $docRoot . '/core.php';
    exit;
}
if ($uriPath === '/' || $uriPath === '/getkey' || $uriPath === '/getkey/') {
    require $docRoot . '/index.php';
    exit;
}
if ($uriPath === '/admin' || $uriPath === '/admin/') {
    require $docRoot . '/admin.php';
    exit;
}
if (in_array($uriPath, ['/api-server', '/api-server/', '/api-key', '/api-key/', '/api-docs', '/api-docs/'], true)) {
    require $docRoot . '/api-server.php';
    exit;
}
if ($uriPath === '/verify' || $uriPath === '/verify/') {
    require $docRoot . '/verify.php';
    exit;
}
if ($uriPath === '/download-dylib' || $uriPath === '/download-dylib/') {
    $_GET['file'] = 'dylib';
    require $docRoot . '/download.php';
    exit;
}
if ($filePath && is_file($filePath) && str_starts_with($filePath, realpath($docRoot))) {
    return false;
}
http_response_code(404);
echo 'Not found';
PHP, var_export($docRoot, true)));

$cmdMock = sprintf('MOCK_LOG_FILE=%s php -S 127.0.0.1:%d %s >/dev/null 2>&1 & echo $!', escapeshellarg($mockLog), $mockPort, escapeshellarg($mockRouter));
$pidMock = trim((string)shell_exec($cmdMock));

$cmdApp = sprintf('KEY_DATA_DIR=%s php -S 127.0.0.1:%d -t %s %s >/dev/null 2>&1 & echo $!', escapeshellarg($tmpDir), $appPort, escapeshellarg($docRoot), escapeshellarg($appRouter));
$pidApp = trim((string)shell_exec($cmdApp));

register_shutdown_function(function () use ($pidMock, $pidApp, $tmpDir) {
    if ($pidMock) @posix_kill((int)$pidMock, 15);
    if ($pidApp) @posix_kill((int)$pidApp, 15);
    @shell_exec('rm -rf ' . escapeshellarg($tmpDir));
});

usleep(400000);

function req(string $url, string $method = 'GET', $body = null, array $headers = [], string $cookieFile = ''): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_FOLLOWLOCATION => false,
    ]);
    $hdrs = [];
    if (is_array($body) || is_object($body)) {
        $hdrs[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    } elseif ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    foreach ($headers as $k => $v) {
        $hdrs[] = "$k: $v";
    }
    if ($hdrs) curl_setopt($ch, CURLOPT_HTTPHEADER, $hdrs);
    if ($cookieFile !== '') {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    $respHeaders = [];
    curl_setopt($ch, CURLOPT_HEADERFUNCTION, function ($curl, string $headerLine) use (&$respHeaders): int {
        $len = strlen($headerLine);
        $parts = explode(':', $headerLine, 2);
        if (count($parts) === 2) {
            $respHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
        }
        return $len;
    });
    $raw = (string)curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $code, 'raw' => $raw, 'json' => json_decode($raw, true), 'headers' => $respHeaders];
}

function assert_true(bool $cond, string $msg): void {
    if (!$cond) {
        fwrite(STDERR, "FAIL: $msg\n");
        exit(1);
    }
}

$baseRoot = "http://127.0.0.1:$appPort";
$api = "$baseRoot/api.php";

// =========================================================================
// SUITE 1: Public Health & Auth Boundary
// =========================================================================
$health = req("$api?action=health");
assert_true($health['code'] === 200 && ($health['json']['ok'] ?? false) === true, 'Suite 1a: health must return 200 ok (' . $health['raw'] . ')');
assert_true(($health['json']['status'] ?? '') === 'online' && ($health['json']['link4m_ready'] ?? true) === false, 'Suite 1b: health reports online & link4m_ready=false initially');
assert_true(
    is_int($health['json']['server_time'] ?? null)
    && ($health['json']['server_time'] ?? 0) > 1700000000
    && preg_match('/^\d{2}\/\d{2}\/\d{4} \d{2}:\d{2}:\d{2}$/', (string)($health['json']['server_time_vn'] ?? '')) === 1,
    'Suite 1b2: health includes server_time and server_time_vn (' . $health['raw'] . ')'
);
assert_true(!str_contains($health['raw'], 'secretAdmin123') && !str_contains($health['raw'], 'ks_test_secret_2026'), 'Suite 1c: health must never leak secrets');

$unauthDash = req("$api?action=admin_dashboard");
assert_true($unauthDash['code'] === 401, 'Suite 1d: admin_dashboard without auth must return 401');

$coreDirect = req("$baseRoot/core.php");
assert_true($coreDirect['code'] === 403, 'Suite 1e: direct access to core.php must return 403 (got ' . $coreDirect['code'] . ')');

// =========================================================================
// SUITE 2: Admin Auth & Link4m Configuration
// =========================================================================
$badLogin = req("$api?action=admin_login", 'POST', ['password' => 'wrong']);
assert_true($badLogin['code'] === 401, 'Suite 2a: wrong admin password returns 401');

$login = req("$api?action=admin_login", 'POST', ['password' => 'secretAdmin123']);
assert_true($login['code'] === 200 && !empty($login['json']['token']), 'Suite 2b: valid admin login returns token (' . $login['raw'] . ')');
$authHdr = ['Authorization' => 'Bearer ' . $login['json']['token']];

$saveSettings = req("$api?action=admin_save_settings", 'POST', [
    'link4m_api_token'   => 'L4M_TEST_TOKEN_2026',
    'link4m_api_url'     => "http://127.0.0.1:$mockPort/api-shorten/v2?api={token}&url={url}",
    'min_bypass_seconds' => 2,
    'free_key_hours'     => 24,
    'free_key_prefix'    => 'FREE',
    'vip_key_prefix'     => 'VIP',
], $authHdr);
assert_true($saveSettings['code'] === 200 && ($saveSettings['json']['ok'] ?? false) === true, 'Suite 2c: admin_save_settings persists Link4m config');

$healthAfter = req("$api?action=health");
assert_true(($healthAfter['json']['link4m_ready'] ?? false) === true, 'Suite 2d: health reports link4m_ready=true after token saved');

$testL4m = req("$api?action=admin_test_link4m", 'POST', [], $authHdr);
assert_true($testL4m['code'] === 200 && ($testL4m['json']['ok'] ?? false) === true && str_contains((string)($testL4m['json']['short_url'] ?? ''), '/go/'), 'Suite 2e: admin_test_link4m returns shortened URL (' . $testL4m['raw'] . ')');

// =========================================================================
// SUITE 3: GetKey Free 24h via Link4m (NO HWID) + Anti-Bypass
// =========================================================================
$cookieJar = $tmpDir . '/user_cookies.txt';
$startGk = req("$api?action=start_getkey", 'POST', new stdClass(), [], $cookieJar);
assert_true($startGk['code'] === 200 && ($startGk['json']['ok'] ?? false) === true && str_contains((string)($startGk['json']['short_url'] ?? ''), '/go/'), 'Suite 3a: start_getkey without HWID returns Link4m short_url (' . $startGk['raw'] . ')');

$mockLines = array_filter(explode("\n", trim((string)file_get_contents($mockLog))));
$lastMock = json_decode((string)end($mockLines), true);
$callbackUrl = (string)($lastMock['target_url'] ?? '');
assert_true(str_contains($callbackUrl, 'step=verify') && str_contains($callbackUrl, 'token=') && str_contains($callbackUrl, 'sig='), 'Suite 3b: Link4m received signed verify callback URL (' . $callbackUrl . ')');

// Tampered signature must fail
$tamperedUrl = preg_replace('/sig=([a-f0-9]+)/', 'sig=deadbeef00000000', $callbackUrl);
$tamperedRes = req((string)$tamperedUrl, 'GET', null, [], $cookieJar);
assert_true(preg_match('/id="issuedKeyText">\s*FREE-[A-Z0-9]{4}-[A-Z0-9]{4}\s*</', $tamperedRes['raw']) === 0, 'Suite 3c: tampered callback signature must NOT issue a key');

// Immediate hit (0s < min_bypass_seconds=2) must warn anti-bypass & NOT burn challenge
$tooFastRes = req($callbackUrl, 'GET', null, [], $cookieJar);
assert_true(preg_match('/id="issuedKeyText">\s*FREE-[A-Z0-9]{4}-[A-Z0-9]{4}\s*</', $tooFastRes['raw']) === 0, 'Suite 3d: bypassing too quickly (< min_bypass_seconds) must NOT issue a key');

// Wait past min_bypass_seconds and complete cleanly
sleep(2);
usleep(300000);
$okCallback = req($callbackUrl, 'GET', null, [], $cookieJar);
assert_true($okCallback['code'] === 200 && preg_match('/id="issuedKeyText">\s*(FREE-[A-Z0-9]{4}-[A-Z0-9]{4})\s*</', $okCallback['raw'], $mFreeKey) === 1, 'Suite 3e: valid Link4m callback issues FREE-XXXX-XXXX 24h key');
$issuedFreeKey = $mFreeKey[1];

// Newly issued Free key starts unbound (max_devices=1, bound_devices=0, device_bound=false)
$chkIssued = req("$api?action=check&key=" . rawurlencode($issuedFreeKey));
assert_true(
    ($chkIssued['json']['max_devices'] ?? 0) === 1
    && ($chkIssued['json']['bound_devices'] ?? -1) === 0
    && ($chkIssued['json']['device_bound'] ?? true) === false,
    'Suite 3e2: new Free 24h key starts unbound for 1 device (' . $chkIssued['raw'] . ')'
);

// Reloading same callback URL must return the EXACT same key idempotently
$reloadCallback = req($callbackUrl, 'GET', null, [], $cookieJar);
assert_true($reloadCallback['code'] === 200 && str_contains($reloadCallback['raw'], $issuedFreeKey), 'Suite 3f: reloading completed callback returns same key idempotently');

// Calling start_getkey again with same session returns already_has_key=true
$repeatGk = req("$api?action=start_getkey", 'POST', new stdClass(), [], $cookieJar);
assert_true(
    $repeatGk['code'] === 200
    && ($repeatGk['json']['already_has_key'] ?? false) === true
    && ($repeatGk['json']['key']['key_code'] ?? '') === $issuedFreeKey
    && (int)($repeatGk['json']['key']['remaining_seconds'] ?? 0) > 80000,
    'Suite 3g: repeat start_getkey returns existing active 24h key (' . $repeatGk['raw'] . ')'
);

// =========================================================================
// SUITE 4: 1 Key = 1 Device Enforcement & Full Admin Key Lifecycle
// =========================================================================
$batchVip = req("$api?action=admin_create_keys", 'POST', [
    'key_type'       => 'vip',
    'prefix'         => 'VIP',
    'quantity'       => 3,
    'duration_hours' => 168,
    'max_devices'    => 5, // Server MUST clamp strictly to 1 device!
    'note'           => 'Khach VIP',
], $authHdr);
assert_true(
    $batchVip['code'] === 200
    && count($batchVip['json']['keys'] ?? []) === 3
    && (int)($batchVip['json']['keys'][0]['max_devices'] ?? 0) === 1
    && ($batchVip['json']['keys'][0]['device_bound'] ?? true) === false
    && ($batchVip['json']['keys_text'] ?? '') === implode("\n", array_column($batchVip['json']['keys'] ?? [], 'key_code')),
    'Suite 4a: admin_create_keys creates 3 VIP keys strictly locked to max_devices=1 and unbound (' . $batchVip['raw'] . ')'
);
$vipKey1 = (string)$batchVip['json']['keys'][0]['key_code'];
$vipId1  = (int)$batchVip['json']['keys'][0]['id'];
$vipId2  = (int)$batchVip['json']['keys'][1]['id'];
$vipKey2 = (string)$batchVip['json']['keys'][1]['key_code'];
$vipKey3 = (string)$batchVip['json']['keys'][2]['key_code'];

$lifeVip = req("$api?action=admin_create_keys", 'POST', [
    'key_type'       => 'vip',
    'custom_key'     => 'VIP-LIFETIME-2026',
    'duration_hours' => 0,
    'max_devices'    => 3,
    'note'           => 'Key Vinh Vien',
], $authHdr);
assert_true(
    $lifeVip['code'] === 200
    && ($lifeVip['json']['keys'][0]['key_code'] ?? '') === 'VIP-LIFETIME-2026'
    && (int)($lifeVip['json']['keys'][0]['max_devices'] ?? 0) === 1,
    'Suite 4b: custom lifetime key created strictly with max_devices=1'
);

$firstUseVip = req("$api?action=admin_create_keys", 'POST', [
    'key_type'              => 'vip',
    'custom_key'            => 'VIP-FIRSTUSE-48H',
    'duration_hours'        => 48,
    'activate_on_first_use' => true,
], $authHdr);
assert_true($firstUseVip['code'] === 200, 'Suite 4c: activate_on_first_use key created');

// Verify binds DEV_A & returns decrypt_key + rich time metadata + device_bound=true
$vA = req("$api?action=verify", 'POST', ['key' => $vipKey1, 'device_id' => 'DEV_A']);
assert_true(
    $vA['code'] === 200
    && ($vA['json']['status'] ?? '') === 'valid'
    && ($vA['json']['is_valid'] ?? false) === true
    && ($vA['json']['is_expired'] ?? true) === false
    && ($vA['json']['device_bound'] ?? false) === true
    && (int)($vA['json']['bound_devices'] ?? 0) === 1
    && (int)($vA['json']['max_devices'] ?? 0) === 1
    && !empty($vA['json']['decrypt_key'])
    && (int)($vA['json']['remaining_seconds'] ?? 0) > 600000
    && is_int($vA['json']['server_time'] ?? null)
    && ($vA['json']['server_time'] ?? 0) > 1700000000
    && !empty($vA['json']['server_time_iso'])
    && !empty($vA['json']['server_time_vn'])
    && !empty($vA['json']['expires_vn'])
    && ($vA['json']['expires_vn'] ?? '') !== 'Vĩnh viễn'
    && (str_contains((string)($vA['json']['remaining_human'] ?? ''), 'ngày') || str_contains((string)($vA['json']['remaining_human'] ?? ''), 'giờ'))
    && is_array($vA['json']['remaining'] ?? null)
    && is_int($vA['json']['remaining']['days'] ?? null)
    && ($vA['json']['remaining']['days'] ?? 0) >= 6
    && is_int($vA['json']['remaining']['hours'] ?? null)
    && is_int($vA['json']['remaining']['minutes'] ?? null)
    && is_int($vA['json']['remaining']['seconds'] ?? null),
    'Suite 4d: verify binds DEV_A (1/1) and returns decrypt_key + rich time metadata (' . $vA['raw'] . ')'
);

// Mismatched second device rejected with device_mismatch
$vB = req("$api?action=verify", 'POST', ['key' => $vipKey1, 'device_id' => 'DEV_B']);
assert_true(
    ($vB['json']['status'] ?? '') === 'device_mismatch'
    && ($vB['json']['is_valid'] ?? true) === false
    && ($vB['json']['device_bound'] ?? false) === true
    && is_int($vB['json']['server_time'] ?? null)
    && ($vB['json']['server_time'] ?? 0) > 1700000000
    && !empty($vB['json']['server_time_vn']),
    'Suite 4e: verify rejects DEV_B with device_mismatch + server_time (' . $vB['raw'] . ')'
);

// Admin reset device allows DEV_B
$rst = req("$api?action=admin_reset_device", 'POST', ['id' => $vipId1], $authHdr);
assert_true($rst['code'] === 200 && ($rst['json']['key']['device_bound'] ?? true) === false, 'Suite 4f: admin_reset_device clears device binding');
$vB2 = req("$api?action=verify", 'POST', ['key' => $vipKey1, 'device_id' => 'DEV_B']);
assert_true(($vB2['json']['status'] ?? '') === 'valid' && ($vB2['json']['device_bound'] ?? false) === true, 'Suite 4g: after reset device, DEV_B verifies valid');

// Key-only verify (no device_id) auto-binds 1 device fingerprint and rejects a different device
$vAuto = req("$api?action=verify", 'POST', ['key' => $vipKey3]);
assert_true(
    ($vAuto['json']['status'] ?? '') === 'valid'
    && ($vAuto['json']['device_bound'] ?? false) === true
    && (int)($vAuto['json']['bound_devices'] ?? 0) === 1,
    'Suite 4g2: key-only verify without device_id auto-binds 1 device (' . $vAuto['raw'] . ')'
);
$vAutoOther = req("$api?action=verify", 'POST', ['key' => $vipKey3, 'device_id' => 'OTHER_DEV']);
assert_true(
    ($vAutoOther['json']['status'] ?? '') === 'device_mismatch',
    'Suite 4g3: second different device rejected on auto-bound key (' . $vAutoOther['raw'] . ')'
);

// Lock key with reason & unlock
$lk = req("$api?action=admin_lock_key", 'POST', ['id' => $vipId1, 'locked' => true, 'reason' => 'Share key'], $authHdr);
assert_true($lk['code'] === 200, 'Suite 4h: admin_lock_key locks key');
$vLk = req("$api?action=verify", 'POST', ['key' => $vipKey1, 'device_id' => 'DEV_B']);
assert_true(
    ($vLk['json']['status'] ?? '') === 'locked'
    && ($vLk['json']['is_valid'] ?? true) === false
    && is_int($vLk['json']['server_time'] ?? null)
    && ($vLk['json']['server_time'] ?? 0) > 1700000000
    && !empty($vLk['json']['server_time_vn'])
    && str_contains((string)($vLk['json']['msg'] ?? ''), 'Share key'),
    'Suite 4i: locked key returns locked status with reason + server_time (' . $vLk['raw'] . ')'
);

$unlk = req("$api?action=admin_lock_key", 'POST', ['id' => $vipId1, 'locked' => false], $authHdr);
assert_true($unlk['code'] === 200, 'Suite 4j: unlock key');
$vUnlk = req("$api?action=verify", 'POST', ['key' => $vipKey1, 'device_id' => 'DEV_B']);
assert_true(($vUnlk['json']['status'] ?? '') === 'valid', 'Suite 4k: unlocked key returns valid');

// Extend +72h & set lifetime
$beforeExp = (int)($vUnlk['json']['expires_at'] ?? 0);
$ext = req("$api?action=admin_extend_key", 'POST', ['id' => $vipId1, 'add_hours' => 72, 'max_devices' => 10], $authHdr);
assert_true(
    $ext['code'] === 200
    && (int)($ext['json']['key']['expires_at'] ?? 0) >= $beforeExp + 72 * 3600 - 5
    && (int)($ext['json']['key']['max_devices'] ?? 0) === 1,
    'Suite 4l: admin_extend_key adds +72h and keeps max_devices=1'
);

$setLife = req("$api?action=admin_extend_key", 'POST', ['id' => $vipId1, 'set_lifetime' => true], $authHdr);
assert_true($setLife['code'] === 200 && ($setLife['json']['key']['is_lifetime'] ?? false) === true, 'Suite 4m: admin_extend_key sets lifetime');

// Delete key
$del = req("$api?action=admin_delete_key", 'POST', ['id' => $vipId2], $authHdr);
assert_true($del['code'] === 200, 'Suite 4n: admin_delete_key removes key');
$vDel = req("$api?action=verify", 'POST', ['key' => $vipKey2, 'device_id' => 'DEV_X']);
assert_true(
    ($vDel['json']['status'] ?? '') === 'invalid'
    && ($vDel['json']['is_valid'] ?? true) === false
    && is_int($vDel['json']['server_time'] ?? null)
    && ($vDel['json']['server_time'] ?? 0) > 1700000000
    && !empty($vDel['json']['server_time_vn']),
    'Suite 4o: deleted key returns invalid + server_time (' . $vDel['raw'] . ')'
);

// Expired key verify returns rich expired metadata before purge
$pdoTest = new PDO('sqlite:' . $tmpDir . '/keys.sqlite');
$pdoTest->prepare("INSERT INTO license_keys(key_code, key_type, max_devices, bound_hwids, duration_seconds, expires_at, created_at) VALUES('EXP-OLD-001', 'free', 1, '[]', 86400, :exp, :crt)")
    ->execute([':exp' => time() - 3600, ':crt' => time() - 90000]);
$vExp = req("$api?action=verify", 'POST', ['key' => 'EXP-OLD-001', 'device_id' => 'DEV_EXP']);
assert_true(
    ($vExp['json']['status'] ?? '') === 'expired'
    && ($vExp['json']['is_expired'] ?? false) === true
    && ($vExp['json']['is_valid'] ?? true) === false
    && ($vExp['json']['remaining_seconds'] ?? -1) === 0
    && ($vExp['json']['remaining_human'] ?? '') === 'Đã hết hạn'
    && is_int($vExp['json']['server_time'] ?? null)
    && ($vExp['json']['server_time'] ?? 0) > 1700000000,
    'Suite 4p0: expired verify returns expired metadata (' . $vExp['raw'] . ')'
);

$purge = req("$api?action=admin_purge_expired", 'POST', [], $authHdr);
assert_true($purge['code'] === 200 && (int)($purge['json']['deleted'] ?? 0) >= 1, 'Suite 4p: admin_purge_expired deletes expired keys (' . $purge['raw'] . ')');

// =========================================================================
// SUITE 5: Public API Server, Win11 + Noel Pages, Admin-Only Dylib & Aliases
// =========================================================================
$indexPage = req("$baseRoot/index.php");
assert_true(
    $indexPage['code'] === 200
    && !str_contains($indexPage['raw'], 'id="hwidInput"')
    && !str_contains($indexPage['raw'], 'api-server.php')
    && !str_contains($indexPage['raw'], 'toggleSnowBtn')
    && !str_contains($indexPage['raw'], 'Tuyết rơi')
    && !str_contains($indexPage['raw'], 'download.php?file=dylib')
    && !str_contains($indexPage['raw'], 'downloadDylibBtn')
    && !str_contains($indexPage['raw'], '#download-dylib')
    && str_contains($indexPage['raw'], 'appsShowcaseGrid')
    && str_contains($indexPage['raw'], 'appDetailModal')
    && str_contains($indexPage['raw'], 'snowCanvas')
    && str_contains($indexPage['raw'], 'noel-garland')
    && str_contains($indexPage['raw'], 'packagesGrid')
    && str_contains($indexPage['raw'], 'authModal')
    && str_contains($indexPage['raw'], 'termsModal')
    && str_contains($indexPage['raw'], 'topupModal')
    && str_contains(strtolower($indexPage['raw']), '#0067c0'),
    'Suite 5a0: index.php hides api-server/Dylib/snow-toggle, shows Store + Auth/Terms + SePay + App Showcase + Noel'
);

$apiServerPage = req("$baseRoot/api-server.php");
assert_true(
    $apiServerPage['code'] === 403
    && !str_contains($apiServerPage['raw'], 'api.php?action=verify')
    && !str_contains($apiServerPage['raw'], 'apiTestForm')
    && !str_contains($apiServerPage['raw'], 'downloadDylibBtn')
    && !str_contains($apiServerPage['raw'], 'download.php?file=dylib'),
    'Suite 5a: unauthenticated /api-server.php returns 403 without leaking API docs or Dylib (got ' . $apiServerPage['code'] . ')'
);

$apiServerAdmin = req("$baseRoot/api-server.php", 'GET', null, $authHdr);
assert_true(
    $apiServerAdmin['code'] === 200
    && str_contains($apiServerAdmin['raw'], 'api.php?action=verify')
    && str_contains($apiServerAdmin['raw'], 'verify.php')
    && str_contains($apiServerAdmin['raw'], 'apiTestForm')
    && str_contains($apiServerAdmin['raw'], 'copyFullDocsBtn')
    && str_contains($apiServerAdmin['raw'], 'apiTestSummary')
    && str_contains($apiServerAdmin['raw'], 'downloadDylibBtn')
    && str_contains($apiServerAdmin['raw'], 'download.php?file=dylib')
    && !str_contains($apiServerAdmin['raw'], 'toggleSnowBtn')
    && str_contains($apiServerAdmin['raw'], 'device_mismatch')
    && str_contains($apiServerAdmin['raw'], 'remaining_seconds')
    && str_contains($apiServerAdmin['raw'], 'expires_vn'),
    'Suite 5a2: authenticated Admin /api-server.php reveals full API docs & Dylib download'
);

$chkLife = req("$api?action=check&key=VIP-LIFETIME-2026");
assert_true(
    $chkLife['code'] === 200
    && ($chkLife['json']['status'] ?? '') === 'valid'
    && ($chkLife['json']['is_valid'] ?? false) === true
    && ($chkLife['json']['is_lifetime'] ?? false) === true
    && ($chkLife['json']['remaining_human'] ?? '') === 'Vĩnh viễn'
    && ($chkLife['json']['expires_vn'] ?? '') === 'Vĩnh viễn'
    && is_int($chkLife['json']['server_time'] ?? null)
    && ($chkLife['json']['server_time'] ?? 0) > 1700000000
    && !isset($chkLife['json']['decrypt_key']),
    'Suite 5b: public check endpoint returns rich lifetime metadata without leaking decrypt_key (' . $chkLife['raw'] . ')'
);

// Check read-only device_allowed accuracy without mutating bound devices
$chkAllowedFull = req("$api?action=check&key=" . rawurlencode($vipKey1) . '&device_id=DEV_NEW');
assert_true(
    ($chkAllowedFull['json']['device_allowed'] ?? true) === false
    && (int)($chkAllowedFull['json']['bound_devices'] ?? 0) === 1,
    'Suite 5b2: check with device_id reports device_allowed=false when locked to another device (' . $chkAllowedFull['raw'] . ')'
);
$chkAllowedSame = req("$api?action=check&key=" . rawurlencode($vipKey1) . '&device_id=DEV_B');
assert_true(
    ($chkAllowedSame['json']['device_allowed'] ?? false) === true,
    'Suite 5b3: check with matching bound device_id reports device_allowed=true (' . $chkAllowedSame['raw'] . ')'
);

// download.php is strictly Admin-only + whitelist protected
$dlUnauth = req("$baseRoot/download.php?file=dylib");
assert_true($dlUnauth['code'] === 401, 'Suite 5b3b: unauthenticated download.php?file=dylib must return 401 (got ' . $dlUnauth['code'] . ')');
$dlTrav = req("$baseRoot/download.php?file=../core.php", 'GET', null, $authHdr);
assert_true($dlTrav['code'] === 404, 'Suite 5b4: admin download.php blocks path traversal (got ' . $dlTrav['code'] . ')');
$dlBad = req("$baseRoot/download.php?file=unknown", 'GET', null, $authHdr);
assert_true($dlBad['code'] === 404, 'Suite 5b5: admin download.php rejects unknown file key (got ' . $dlBad['code'] . ')');
$dylibPath = $docRoot . '/downloads/NexusKeyAuth.dylib';
if (is_file($dylibPath) && filesize($dylibPath) > 0) {
    $dlOk = req("$baseRoot/download.php?file=dylib", 'GET', null, $authHdr);
    assert_true($dlOk['code'] === 200 && strlen($dlOk['raw']) > 4096, 'Suite 5b6: admin download.php serves compiled NexusKeyAuth.dylib');
}

$verifyAlias = req("$baseRoot/verify.php", 'POST', ['key' => 'VIP-LIFETIME-2026', 'device_id' => 'DEV_C']);
assert_true(
    $verifyAlias['code'] === 200
    && ($verifyAlias['json']['status'] ?? '') === 'valid'
    && (int)($verifyAlias['json']['bound_devices'] ?? 0) === 1,
    'Suite 5c: /verify.php alias binds DEV_C cleanly (' . $verifyAlias['raw'] . ')'
);

// Activate-on-first-use: check does NOT start timer; first verify DOES
$chkFirst = req("$api?action=check&key=VIP-FIRSTUSE-48H");
assert_true(($chkFirst['json']['status'] ?? '') === 'valid' && (int)($chkFirst['json']['expires_at'] ?? -1) === 0, 'Suite 5d: check does not activate first-use timer (' . $chkFirst['raw'] . ')');
$verFirst = req("$api?action=verify", 'POST', ['key' => 'VIP-FIRSTUSE-48H', 'device_id' => 'DEV_FU']);
assert_true(
    ($verFirst['json']['status'] ?? '') === 'valid'
    && (int)($verFirst['json']['expires_at'] ?? 0) > time() + 47 * 3600,
    'Suite 5e: first verify activates 48h countdown (' . $verFirst['raw'] . ')'
);

$dash = req("$api?action=admin_dashboard", 'GET', null, $authHdr);
assert_true(
    $dash['code'] === 200
    && (int)($dash['json']['stats']['total_keys'] ?? 0) >= 5
    && count($dash['json']['verify_logs'] ?? []) >= 6,
    'Suite 5f: admin_dashboard returns accurate KPI stats and verify logs'
);

// =========================================================================
// SUITE 6: Admin App Showcase CRUD, Image Upload & Shared-Key Visibility
// =========================================================================
$pubApps = req("$api?action=apps");
assert_true(
    $pubApps['code'] === 200
    && ($pubApps['json']['ok'] ?? false) === true
    && is_array($pubApps['json']['apps'] ?? null)
    && count($pubApps['json']['apps']) >= 1,
    'Suite 6a: public apps endpoint returns seeded apps (' . $pubApps['raw'] . ')'
);

$unauthSaveApp = req("$api?action=admin_save_app", 'POST', ['name' => 'Hack App']);
assert_true($unauthSaveApp['code'] === 401, 'Suite 6b: admin_save_app without auth must return 401');

// 1x1 transparent PNG
$tinyPngB64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';
$uploadRes = req("$api?action=admin_upload_app_image", 'POST', ['image_base64' => $tinyPngB64], $authHdr);
assert_true(
    $uploadRes['code'] === 200
    && ($uploadRes['json']['ok'] ?? false) === true
    && str_starts_with((string)($uploadRes['json']['image_url'] ?? ''), 'media.php?f='),
    'Suite 6c: admin_upload_app_image saves PNG and returns media.php URL (' . $uploadRes['raw'] . ')'
);
$uploadedImgUrl = (string)$uploadRes['json']['image_url'];

$servedImg = req("$baseRoot/$uploadedImgUrl");
assert_true(
    $servedImg['code'] === 200 && str_starts_with($servedImg['raw'], "\x89PNG"),
    'Suite 6d: media.php serves uploaded PNG bytes'
);
$mediaTrav = req("$baseRoot/media.php?f=../keys.sqlite");
assert_true($mediaTrav['code'] === 404, 'Suite 6d2: media.php blocks path traversal (got ' . $mediaTrav['code'] . ')');

$createdApp = req("$api?action=admin_save_app", 'POST', [
    'name'         => 'Apex Patch Test',
    'subtitle'     => 'Bản Noel siêu mượt',
    'platform'     => 'iOS · IPA',
    'version'      => '3.0',
    'image_url'    => $uploadedImgUrl,
    'download_url' => 'https://example.com/apex.ipa',
    'getkey_url'   => '',
    'description'  => 'Test app dùng chung Key toàn hệ thống',
    'is_active'    => true,
], $authHdr);
assert_true(
    $createdApp['code'] === 200
    && ($createdApp['json']['ok'] ?? false) === true
    && (int)($createdApp['json']['app']['id'] ?? 0) > 0,
    'Suite 6e: admin_save_app creates new app (' . $createdApp['raw'] . ')'
);
$newAppId = (int)$createdApp['json']['app']['id'];

$pubAppsAfter = req("$api?action=apps");
assert_true(
    str_contains($pubAppsAfter['raw'], 'Apex Patch Test')
    && str_contains($pubAppsAfter['raw'], 'https://example.com/apex.ipa')
    && str_contains($pubAppsAfter['raw'], $uploadedImgUrl),
    'Suite 6f: public apps list contains created app, download URL, and image'
);

$indexWithApp = req("$baseRoot/index.php");
assert_true(
    str_contains($indexWithApp['raw'], 'Apex Patch Test')
    && str_contains($indexWithApp['raw'], $uploadedImgUrl),
    'Suite 6g: index.php renders created app card and image frame'
);

$updatedApp = req("$api?action=admin_save_app", 'POST', [
    'id'           => $newAppId,
    'name'         => 'Apex Patch v3.1',
    'platform'     => 'iOS · IPA',
    'version'      => '3.1',
    'image_url'    => $uploadedImgUrl,
    'download_url' => 'https://example.com/apex31.ipa',
    'is_active'    => false,
], $authHdr);
assert_true($updatedApp['code'] === 200 && ($updatedApp['json']['app']['is_active'] ?? true) === false, 'Suite 6h: admin_save_app updates and hides app');

$pubAppsHidden = req("$api?action=apps");
assert_true(!str_contains($pubAppsHidden['raw'], 'Apex Patch v3.1'), 'Suite 6i: inactive app is hidden from public apps API');
$dashApps = req("$api?action=admin_dashboard", 'GET', null, $authHdr);
assert_true(str_contains($dashApps['raw'], 'Apex Patch v3.1'), 'Suite 6j: inactive app remains visible inside admin_dashboard');

$delApp = req("$api?action=admin_delete_app", 'POST', ['id' => $newAppId], $authHdr);
assert_true($delApp['code'] === 200 && (int)($delApp['json']['deleted'] ?? 0) === 1, 'Suite 6k: admin_delete_app deletes app cleanly');

// =========================================================================
// SUITE 7: Gmail Auth, Legal Terms, SePay Auto Top-up & VIP Key Purchase
// =========================================================================
$badEmail = req("$api?action=user_register", 'POST', [
    'email'        => 'user@yahoo.com',
    'password'     => 'pass1234',
    'accept_terms' => true,
]);
assert_true($badEmail['code'] === 400, 'Suite 7a: non-Gmail address must be rejected (' . $badEmail['raw'] . ')');

$noTerms = req("$api?action=user_register", 'POST', [
    'email'        => 'buyer@gmail.com',
    'password'     => 'pass1234',
    'accept_terms' => false,
]);
assert_true($noTerms['code'] === 400, 'Suite 7b: registration without accepting legal terms must fail');

$regOk = req("$api?action=user_register", 'POST', [
    'display_name' => 'Khach Gmail',
    'email'        => 'Buyer@Gmail.com',
    'password'     => 'buyerPass123',
    'accept_terms' => true,
]);
assert_true(
    $regOk['code'] === 200
    && ($regOk['json']['ok'] ?? false) === true
    && !empty($regOk['json']['token'])
    && ($regOk['json']['user']['email'] ?? '') === 'buyer@gmail.com'
    && !isset($regOk['json']['user']['password_hash']),
    'Suite 7c: valid Gmail registration returns token & normalized user without password_hash'
);
$userHdr = ['X-User-Token' => (string)$regOk['json']['token']];
$buyerId = (int)$regOk['json']['user']['id'];

$loginUser = req("$api?action=user_login", 'POST', [
    'email'    => 'buyer@gmail.com',
    'password' => 'buyerPass123',
]);
assert_true($loginUser['code'] === 200 && !empty($loginUser['json']['token']), 'Suite 7d: Gmail user login succeeds');

// Configure SePay settings via Admin
$saveSp = req("$api?action=admin_save_settings", 'POST', [
    'sepay_bank_code'      => 'MBBank',
    'sepay_account_number' => '0987654321',
    'sepay_account_name'   => 'NGUYEN TEST',
    'sepay_api_key'        => 'SEPAY_TEST_SECRET_2026',
    'sepay_memo_prefix'    => 'NEXUS',
    'sepay_min_amount'     => 10000,
    'support_gmail'        => 'hotro@gmail.com',
], $authHdr);
assert_true($saveSp['code'] === 200, 'Suite 7e: admin saves SePay config');

$pubPkgs = req("$api?action=packages");
assert_true(
    $pubPkgs['code'] === 200
    && ($pubPkgs['json']['sepay_ready'] ?? false) === true
    && count($pubPkgs['json']['packages'] ?? []) >= 4
    && !str_contains($pubPkgs['raw'], 'SEPAY_TEST_SECRET_2026'),
    'Suite 7f: public packages endpoint returns seeded VIP plans without leaking SePay API key'
);
$firstPkg = $pubPkgs['json']['packages'][0];
$firstPkgId = (int)$firstPkg['id'];
$firstPkgPrice = (int)$firstPkg['price_vnd'];

$buyNoBal = req("$api?action=buy_key", 'POST', ['package_id' => $firstPkgId], $userHdr);
assert_true(
    $buyNoBal['code'] === 400 && ($buyNoBal['json']['code'] ?? '') === 'insufficient_balance',
    'Suite 7g: buy_key with 0 balance returns insufficient_balance'
);

$topupRes = req("$api?action=create_topup", 'POST', ['amount' => 50000], $userHdr);
assert_true(
    $topupRes['code'] === 200
    && !empty($topupRes['json']['order']['order_code'])
    && str_contains((string)($topupRes['json']['bank']['qr_url'] ?? ''), 'qr.sepay.vn'),
    'Suite 7h: create_topup generates order_code and SePay VietQR URL'
);
$orderCode = (string)$topupRes['json']['order']['order_code'];

$whBad = req("$baseRoot/sepay_webhook.php", 'POST', [
    'id'             => 9001,
    'transferType'   => 'in',
    'transferAmount' => 50000,
    'content'        => 'CK ' . $orderCode,
], ['Authorization' => 'Apikey WRONG_KEY']);
assert_true($whBad['code'] === 401, 'Suite 7i: sepay_webhook rejects wrong Apikey with 401');

$whPayload = [
    'id'             => 9001,
    'gateway'        => 'MBBank',
    'accountNumber'  => '0987654321',
    'transferType'   => 'in',
    'transferAmount' => 50000,
    'content'        => 'Chuyen tien ' . $orderCode . ' cam on',
    'referenceCode'  => 'FT2026TEST',
];
$whOk = req("$baseRoot/sepay_webhook.php", 'POST', $whPayload, ['Authorization' => 'Apikey SEPAY_TEST_SECRET_2026']);
assert_true(
    $whOk['code'] === 200 && ($whOk['json']['credited'] ?? false) === true && ($whOk['json']['order_code'] ?? '') === $orderCode,
    'Suite 7j: valid SePay webhook matches order and credits balance (' . $whOk['raw'] . ')'
);

// Duplicate replay must NOT double-credit
$whDup = req("$baseRoot/sepay_webhook.php", 'POST', $whPayload, ['Authorization' => 'Apikey SEPAY_TEST_SECRET_2026']);
assert_true(
    $whDup['code'] === 200 && ($whDup['json']['duplicate'] ?? false) === true && ($whDup['json']['credited'] ?? true) === false,
    'Suite 7k: duplicate SePay webhook replay is idempotent (no double credit)'
);

$chkTp = req("$api?action=check_topup&order_code=" . rawurlencode($orderCode), 'GET', null, $userHdr);
assert_true(
    $chkTp['code'] === 200
    && ($chkTp['json']['order']['status'] ?? '') === 'paid'
    && (int)($chkTp['json']['balance'] ?? 0) === 50000,
    'Suite 7l: check_topup reports paid and balance is exactly 50000'
);

$buyOk = req("$api?action=buy_key", 'POST', ['package_id' => $firstPkgId], $userHdr);
assert_true(
    $buyOk['code'] === 200
    && ($buyOk['json']['ok'] ?? false) === true
    && (int)($buyOk['json']['balance'] ?? -1) === (50000 - $firstPkgPrice)
    && !empty($buyOk['json']['key']['key_code']),
    'Suite 7m: buy_key deducts balance atomically and mints VIP key (' . $buyOk['raw'] . ')'
);
$boughtKey = (string)$buyOk['json']['key']['key_code'];

$verBought = req("$baseRoot/verify.php", 'POST', ['key' => $boughtKey, 'device_id' => 'BUYER_DEV_1']);
assert_true(($verBought['json']['status'] ?? '') === 'valid', 'Suite 7n: purchased VIP key verifies valid on 1 device');

// Admin package CRUD + adjust balance + manual approve top-up
$newPkg = req("$api?action=admin_save_package", 'POST', [
    'name'           => 'Test Flash Pack',
    'duration_hours' => 12,
    'price_vnd'      => 5000,
    'is_active'      => true,
], $authHdr);
assert_true($newPkg['code'] === 200 && (int)($newPkg['json']['package']['id'] ?? 0) > 0, 'Suite 7o: admin_save_package creates package');
$newPkgId = (int)$newPkg['json']['package']['id'];
$delPkg = req("$api?action=admin_delete_package", 'POST', ['id' => $newPkgId], $authHdr);
assert_true($delPkg['code'] === 200 && (int)($delPkg['json']['deleted'] ?? 0) === 1, 'Suite 7p: admin_delete_package removes package');

$adjBal = req("$api?action=admin_adjust_balance", 'POST', ['user_id' => $buyerId, 'delta' => 15000], $authHdr);
assert_true(
    $adjBal['code'] === 200 && (int)($adjBal['json']['user']['balance'] ?? 0) === (50000 - $firstPkgPrice + 15000),
    'Suite 7q: admin_adjust_balance updates user balance cleanly'
);

$tp2 = req("$api?action=create_topup", 'POST', ['amount' => 20000], $userHdr);
$dash2 = req("$api?action=admin_dashboard", 'GET', null, $authHdr);
$pendingOrd = null;
foreach (($dash2['json']['topup_orders'] ?? []) as $o) {
    if (($o['order_code'] ?? '') === ($tp2['json']['order']['order_code'] ?? '')) $pendingOrd = $o;
}
assert_true($pendingOrd !== null, 'Suite 7r: admin_dashboard exposes pending SePay order');
$appRes = req("$api?action=admin_approve_topup", 'POST', ['id' => (int)$pendingOrd['id'], 'amount' => 20000], $authHdr);
assert_true($appRes['code'] === 200 && (int)($appRes['json']['amount_paid'] ?? 0) === 20000, 'Suite 7s: admin_approve_topup approves pending order');

// =========================================================================
// SUITE 8: Bulk Extend Keys (2 Scopes: vip_only vs all_active, skip expired)
// =========================================================================
$unauthBulk = req("$api?action=admin_bulk_extend_keys", 'POST', ['scope' => 'vip_only', 'add_days' => 1]);
assert_true($unauthBulk['code'] === 401, 'Suite 8a: unauthenticated admin_bulk_extend_keys returns 401');

$badScope = req("$api?action=admin_bulk_extend_keys", 'POST', ['scope' => 'bad', 'add_days' => 1], $authHdr);
assert_true($badScope['code'] === 400, 'Suite 8b: invalid scope returns 400');

$nowTs = time();
$pdoTest->prepare("INSERT INTO license_keys(key_code, key_type, max_devices, bound_hwids, is_locked, duration_seconds, activate_on_first_use, expires_at, created_at) VALUES('BULK-VIP-ACT', 'vip', 1, '[]', 0, 86400, 0, :exp, :crt)")
    ->execute([':exp' => $nowTs + 86400, ':crt' => $nowTs]);
$pdoTest->prepare("INSERT INTO license_keys(key_code, key_type, max_devices, bound_hwids, is_locked, duration_seconds, activate_on_first_use, expires_at, created_at) VALUES('BULK-VIP-LIFE', 'vip', 1, '[]', 0, 0, 0, 0, :crt)")
    ->execute([':crt' => $nowTs]);
$pdoTest->prepare("INSERT INTO license_keys(key_code, key_type, max_devices, bound_hwids, is_locked, duration_seconds, activate_on_first_use, expires_at, created_at) VALUES('BULK-VIP-LOCK', 'vip', 1, '[]', 1, 86400, 0, :exp, :crt)")
    ->execute([':exp' => $nowTs + 86400, ':crt' => $nowTs]);
$pdoTest->prepare("INSERT INTO license_keys(key_code, key_type, max_devices, bound_hwids, is_locked, duration_seconds, activate_on_first_use, expires_at, created_at) VALUES('BULK-FREE-ACT', 'free', 1, '[]', 0, 86400, 0, :exp, :crt)")
    ->execute([':exp' => $nowTs + 3600, ':crt' => $nowTs]);
$pdoTest->prepare("INSERT INTO license_keys(key_code, key_type, max_devices, bound_hwids, is_locked, duration_seconds, activate_on_first_use, expires_at, created_at) VALUES('BULK-FREE-EXP', 'free', 1, '[]', 0, 86400, 0, :exp, :crt)")
    ->execute([':exp' => $nowTs - 7200, ':crt' => $nowTs - 90000]);

$getExp = function(string $code) use ($pdoTest): int {
    $st = $pdoTest->prepare('SELECT expires_at FROM license_keys WHERE key_code = :c LIMIT 1');
    $st->execute([':c' => $code]);
    return (int)$st->fetchColumn();
};

$vipExp0 = $getExp('BULK-VIP-ACT');
$vipLockExp0 = $getExp('BULK-VIP-LOCK');
$freeActExp0 = $getExp('BULK-FREE-ACT');
$freeExpExp0 = $getExp('BULK-FREE-EXP');

// Scope 1: vip_only +3 days
$bVip = req("$api?action=admin_bulk_extend_keys", 'POST', ['scope' => 'vip_only', 'add_days' => 3], $authHdr);
assert_true(
    $bVip['code'] === 200
    && (int)($bVip['json']['updated_vip'] ?? 0) >= 1
    && (int)($bVip['json']['updated_free'] ?? -1) === 0
    && $getExp('BULK-VIP-ACT') === $vipExp0 + 3 * 86400
    && $getExp('BULK-VIP-LIFE') === 0
    && $getExp('BULK-VIP-LOCK') === $vipLockExp0
    && $getExp('BULK-FREE-ACT') === $freeActExp0
    && $getExp('BULK-FREE-EXP') === $freeExpExp0,
    'Suite 8c: vip_only adds +3d ONLY to unlocked active VIP keys (' . $bVip['raw'] . ')'
);

// Scope 2: all_active +2 days (active VIP + active Free; skip expired Free!)
$vipExp1 = $getExp('BULK-VIP-ACT');
$bAll = req("$api?action=admin_bulk_extend_keys", 'POST', ['scope' => 'all_active', 'add_days' => 2], $authHdr);
assert_true(
    $bAll['code'] === 200
    && (int)($bAll['json']['updated_vip'] ?? 0) >= 1
    && (int)($bAll['json']['updated_free'] ?? 0) >= 1
    && $getExp('BULK-VIP-ACT') === $vipExp1 + 2 * 86400
    && $getExp('BULK-FREE-ACT') === $freeActExp0 + 2 * 86400
    && $getExp('BULK-FREE-EXP') === $freeExpExp0
    && $getExp('BULK-VIP-LIFE') === 0
    && $getExp('BULK-VIP-LOCK') === $vipLockExp0,
    'Suite 8d: all_active adds +2d to active VIP + active Free while skipping expired Free & locked/lifetime (' . $bAll['raw'] . ')'
);

echo "ALL 8 OK — running Suite 9 (SePay Cron1s)...\n";

// =========================================================================
// SUITE 9: SePay Cron1s Sync, 1s Throttle, Idempotency & check_topup Auto-Sync
// =========================================================================
$txFile = $tmpDir . '/sepay_txs.json';
$saveCron = req("$api?action=admin_save_settings", 'POST', [
    'sepay_api_token'     => 'SEPAY_CRON_TOKEN_2026',
    'sepay_api_url'       => "http://127.0.0.1:$mockPort/sepay-mock/transactions/list",
    'sepay_cron_enabled'  => true,
    'sepay_cron_interval' => 1,
], $authHdr);
assert_true($saveCron['code'] === 200, 'Suite 9a: admin saves SePay Cron1s settings');

$dashCron = req("$api?action=admin_dashboard", 'GET', null, $authHdr);
$cronKey = (string)($dashCron['json']['settings']['sepay_cron_key'] ?? '');
assert_true(
    strlen($cronKey) >= 16
    && str_contains((string)($dashCron['json']['settings']['sepay_cron_url'] ?? ''), 'cron1s.php?key='),
    'Suite 9b: admin_dashboard exposes sepay_cron_key & cron1s.php URL'
);

$pubPkgs2 = req("$api?action=packages");
assert_true(
    !str_contains($pubPkgs2['raw'], 'SEPAY_CRON_TOKEN_2026')
    && !str_contains($pubPkgs2['raw'], $cronKey),
    'Suite 9c: public packages endpoint never leaks SePay Bearer token or cron key'
);

$cronBad = req("$baseRoot/cron1s.php?key=WRONG_KEY");
assert_true($cronBad['code'] === 401, 'Suite 9d: cron1s.php rejects invalid cron key with 401');

// Pending order #3 (30,000đ) matched by Cron1s
$uMeBefore = req("$api?action=user_me", 'GET', null, $userHdr);
$balBefore9 = (int)($uMeBefore['json']['user']['balance'] ?? 0);

$tpCron1 = req("$api?action=create_topup", 'POST', ['amount' => 30000], $userHdr);
$codeCron1 = (string)$tpCron1['json']['order']['order_code'];
file_put_contents($txFile, json_encode([
    [
        'id'                  => 'SP_CRON_101',
        'bank_brand_name'     => 'MBBank',
        'account_number'      => '0987654321',
        'amount_in'           => '30000.00',
        'amount_out'          => '0.00',
        'transaction_content' => 'MB ' . $codeCron1 . ' CK',
        'reference_number'    => 'FTCRON101',
    ],
]));

$cronOk = req("$baseRoot/cron1s.php?key=" . rawurlencode($cronKey));
assert_true(
    $cronOk['code'] === 200
    && ($cronOk['json']['ok'] ?? false) === true
    && ($cronOk['json']['credited'] ?? 0) === 1
    && ($cronOk['json']['fetched'] ?? 0) >= 1,
    'Suite 9e: cron1s.php syncs SePay v1 tx and credits matching order (' . $cronOk['raw'] . ')'
);

$uMeAfter1 = req("$api?action=user_me", 'GET', null, $userHdr);
assert_true(
    (int)($uMeAfter1['json']['user']['balance'] ?? 0) === $balBefore9 + 30000,
    'Suite 9f: balance credited exactly +30000 after Cron1s'
);

// Immediate hit (<1s) must be throttled safely
$cronThrot = req("$baseRoot/cron1s.php?key=" . rawurlencode($cronKey));
assert_true(
    $cronThrot['code'] === 200
    && ($cronThrot['json']['skipped'] ?? false) === true
    && ($cronThrot['json']['reason'] ?? '') === 'throttled',
    'Suite 9g: immediate second cron1s hit is throttled (' . $cronThrot['raw'] . ')'
);

// Forced manual run from Admin must NOT double-credit
$cronForce = req("$api?action=admin_run_sepay_cron", 'POST', [], $authHdr);
assert_true(
    $cronForce['code'] === 200
    && ($cronForce['json']['credited'] ?? -1) === 0
    && ($cronForce['json']['duplicates'] ?? 0) >= 1,
    'Suite 9h: admin_run_sepay_cron is idempotent with 0 double-credit (' . $cronForce['raw'] . ')'
);

$uMeAfterDup = req("$api?action=user_me", 'GET', null, $userHdr);
assert_true(
    (int)($uMeAfterDup['json']['user']['balance'] ?? 0) === $balBefore9 + 30000,
    'Suite 9i: balance unchanged after duplicate Cron1s replay'
);

// Auto-sync via check_topup on pending order #4 (25,000đ)
$tpCron2 = req("$api?action=create_topup", 'POST', ['amount' => 25000], $userHdr);
$codeCron2 = (string)$tpCron2['json']['order']['order_code'];
file_put_contents($txFile, json_encode([
    [
        'id'                  => 'SP_CRON_102',
        'bank_brand_name'     => 'MBBank',
        'account_number'      => '0987654321',
        'amount_in'           => '25000.00',
        'amount_out'          => '0.00',
        'transaction_content' => 'QR ' . $codeCron2,
        'reference_number'    => 'FTCRON102',
    ],
]));
usleep(1150000);
$chkAuto = req("$api?action=check_topup&order_code=" . rawurlencode($codeCron2), 'GET', null, $userHdr);
assert_true(
    $chkAuto['code'] === 200
    && ($chkAuto['json']['order']['status'] ?? '') === 'paid'
    && (int)($chkAuto['json']['balance'] ?? 0) === $balBefore9 + 55000,
    'Suite 9j: check_topup auto-syncs pending order and credits +25000 (' . $chkAuto['raw'] . ')'
);

echo "ALL 9 OK — running Suite 10 (Auto-Purge Expired Keys > 1 Day)...\n";

// =========================================================================
// SUITE 10: Auto-Purge Free & VIP Keys Expired > 1 Day
// =========================================================================
$tNow10 = time();
$ins10 = $pdoTest->prepare("INSERT INTO license_keys(key_code, key_type, max_devices, bound_hwids, is_locked, duration_seconds, activate_on_first_use, expires_at, created_at) VALUES(:kc, :kt, 1, '[]', 0, :dur, :fu, :exp, :crt)");
$ins10->execute([':kc' => 'AUTO-FREE-2D',  ':kt' => 'free', ':dur' => 86400, ':fu' => 0, ':exp' => $tNow10 - 90000,  ':crt' => $tNow10 - 200000]);
$ins10->execute([':kc' => 'AUTO-VIP-2D',   ':kt' => 'vip',  ':dur' => 86400, ':fu' => 0, ':exp' => $tNow10 - 172800, ':crt' => $tNow10 - 300000]);
$ins10->execute([':kc' => 'AUTO-FREE-12H', ':kt' => 'free', ':dur' => 86400, ':fu' => 0, ':exp' => $tNow10 - 43200,  ':crt' => $tNow10 - 130000]);
$ins10->execute([':kc' => 'AUTO-VIP-LIFE', ':kt' => 'vip',  ':dur' => 0,     ':fu' => 0, ':exp' => 0,                ':crt' => $tNow10 - 300000]);
$ins10->execute([':kc' => 'AUTO-VIP-PEND', ':kt' => 'vip',  ':dur' => 86400, ':fu' => 1, ':exp' => 0,                ':crt' => $tNow10 - 300000]);

// Any normal request triggers automatic purge via core.php
req("$api?action=health");

$vFree2d = req("$api?action=verify", 'POST', ['key' => 'AUTO-FREE-2D', 'device_id' => 'DEV_A1']);
$vVip2d  = req("$api?action=verify", 'POST', ['key' => 'AUTO-VIP-2D',  'device_id' => 'DEV_A2']);
$vFree12 = req("$api?action=verify", 'POST', ['key' => 'AUTO-FREE-12H','device_id' => 'DEV_A3']);
$cLife10 = req("$api?action=check&key=AUTO-VIP-LIFE");
$cPend10 = req("$api?action=check&key=AUTO-VIP-PEND");

assert_true(
    ($vFree2d['json']['status'] ?? '') === 'invalid' && ($vVip2d['json']['status'] ?? '') === 'invalid',
    'Suite 10a: Free & VIP keys expired > 1 day are automatically deleted from server'
);
assert_true(
    ($vFree12['json']['status'] ?? '') === 'expired',
    'Suite 10b: Free key expired < 1 day (12h) is kept as expired'
);
assert_true(
    ($cLife10['json']['status'] ?? '') === 'valid' && ($cLife10['json']['is_lifetime'] ?? false) === true,
    'Suite 10c: Lifetime VIP key is never auto-purged'
);
assert_true(
    ($cPend10['json']['status'] ?? '') === 'valid' && ($cPend10['json']['state'] ?? '') === 'pending',
    'Suite 10d: Pending first-use VIP key is never auto-purged'
);
$dash10 = req("$api?action=admin_dashboard", 'GET', null, $authHdr);
assert_true(
    (int)($dash10['json']['settings']['auto_purge_expired_days'] ?? -1) === 1
    && (int)($dash10['json']['settings']['auto_purge_total_deleted'] ?? 0) >= 2,
    'Suite 10e: admin_dashboard reports auto_purge_expired_days=1 and deleted count >= 2'
);

$bulk120 = req("$api?action=admin_create_keys", 'POST', [
    'key_type'       => 'vip',
    'prefix'         => 'BULK',
    'quantity'       => 120,
    'duration_hours' => 24,
    'note'           => 'Test SLL 120',
], $authHdr);
$bulkLines = array_values(array_filter(explode("\n", (string)($bulk120['json']['keys_text'] ?? '')), fn($l) => $l !== ''));
assert_true(
    $bulk120['code'] === 200
    && (int)($bulk120['json']['created'] ?? 0) === 120
    && count($bulk120['json']['keys'] ?? []) === 120
    && count($bulkLines) === 120
    && count(array_unique($bulkLines)) === 120,
    'Suite 10f: bulk creation of 120 keys returns 120 unique lines in keys_text'
);

$pkgBefore10g = req("$api?action=packages");
assert_true(
    $pkgBefore10g['code'] === 200
    && ($pkgBefore10g['json']['telegram_group_url'] ?? '') === 'https://t.me/apexchat3'
    && ($pkgBefore10g['json']['noel_notice_enabled'] ?? false) === true,
    'Suite 10g-1: packages returns default telegram_group_url and noel_notice_enabled=true'
);
$saveNoel = req("$api?action=admin_save_settings", 'POST', [
    'telegram_group_url'  => 't.me/apexchat3',
    'noel_notice_enabled' => true,
    'noel_notice_title'   => 'Noel Test 2026',
    'noel_notice_body'    => 'Share đồ free mỗi ngày!',
], $authHdr);
$pkgAfter10g = req("$api?action=packages");
$dash10g = req("$api?action=admin_dashboard", 'GET', null, $authHdr);
assert_true(
    $saveNoel['code'] === 200
    && ($pkgAfter10g['json']['telegram_group_url'] ?? '') === 'https://t.me/apexchat3'
    && ($pkgAfter10g['json']['noel_notice_title'] ?? '') === 'Noel Test 2026'
    && ($dash10g['json']['settings']['noel_notice_body'] ?? '') === 'Share đồ free mỗi ngày!',
    'Suite 10g-2: admin_save_settings persists normalized telegram_group_url and Noel notice fields'
);

echo "ALL 10 OK — running Suite 11 (Buy-to-Unlock Apps & User Profile Center)...\n";

// =========================================================================
// SUITE 11: Buy-to-Unlock Paid Apps & User Profile Editing
// =========================================================================
$paidAppUrl = 'https://cdn.example.com/secret-paid-ipa-v2.ipa';
$savePaidApp = req("$api?action=admin_save_app", 'POST', [
    'name'         => 'Nexus Paid VIP App',
    'subtitle'     => 'Mua 1 lần tải vĩnh viễn',
    'platform'     => 'iOS · IPA',
    'version'      => '3.0',
    'app_mode'     => 'buy',
    'price_vnd'    => 30000,
    'download_url' => $paidAppUrl,
    'is_active'    => true,
], $authHdr);
assert_true(
    $savePaidApp['code'] === 200
    && ($savePaidApp['json']['app']['app_mode'] ?? '') === 'buy'
    && (int)($savePaidApp['json']['app']['price_vnd'] ?? 0) === 30000
    && ($savePaidApp['json']['app']['download_url'] ?? '') === $paidAppUrl,
    'Suite 11a: admin_save_app persists buy mode, price_vnd=30000, and returns download_url to admin'
);
$paidAppId = (int)$savePaidApp['json']['app']['id'];

// Guest & unpurchased user MUST NOT see download_url
$guestApps = req("$api?action=apps");
$gPaid = array_values(array_filter($guestApps['json']['apps'] ?? [], fn($a) => (int)$a['id'] === $paidAppId))[0] ?? [];
assert_true(
    ($gPaid['app_mode'] ?? '') === 'buy'
    && ($gPaid['download_url'] ?? 'LEAK') === ''
    && ($gPaid['is_owned'] ?? true) === false,
    'Suite 11b: unpurchased viewer cannot see download_url of buy-mode app'
);

// Create fresh user with 10,000đ -> insufficient_balance for 30,000đ app
$reg11 = req("$api?action=user_register", 'POST', [
    'display_name' => 'Buyer 11',
    'email'        => 'buyer11@gmail.com',
    'password'     => 'pass123456',
    'accept_terms' => true,
]);
$uTok11 = (string)($reg11['json']['token'] ?? '');
$uHdr11 = ['X-User-Token' => $uTok11];
$uId11 = (int)($reg11['json']['user']['id'] ?? 0);
req("$api?action=admin_adjust_balance", 'POST', ['user_id' => $uId11, 'delta' => 10000], $authHdr);

$buyFail = req("$api?action=buy_app", 'POST', ['app_id' => $paidAppId], $uHdr11);
assert_true(
    $buyFail['code'] === 400
    && ($buyFail['json']['code'] ?? '') === 'insufficient_balance'
    && (int)($buyFail['json']['shortfall'] ?? 0) === 20000,
    'Suite 11c: buy_app rejects insufficient_balance with accurate shortfall=20000'
);

// Top up +50,000đ (total 60,000đ) and purchase app
req("$api?action=admin_adjust_balance", 'POST', ['user_id' => $uId11, 'delta' => 50000], $authHdr);
$buyOk = req("$api?action=buy_app", 'POST', ['app_id' => $paidAppId], $uHdr11);
assert_true(
    $buyOk['code'] === 200
    && ($buyOk['json']['ok'] ?? false) === true
    && ($buyOk['json']['already_owned'] ?? true) === false
    && ($buyOk['json']['download_url'] ?? '') === $paidAppUrl
    && (int)($buyOk['json']['balance'] ?? -1) === 30000,
    'Suite 11d: buy_app deducts 30,000đ and unlocks download_url (' . $buyOk['raw'] . ')'
);

// Second buy_app must be idempotent (never double-charge)
$buyDup = req("$api?action=buy_app", 'POST', ['app_id' => $paidAppId], $uHdr11);
assert_true(
    $buyDup['code'] === 200
    && ($buyDup['json']['already_owned'] ?? false) === true
    && (int)($buyDup['json']['balance'] ?? -1) === 30000
    && ($buyDup['json']['download_url'] ?? '') === $paidAppUrl,
    'Suite 11e: repeat buy_app is idempotent and does not double-charge'
);

// Owned user sees unlocked download_url in apps & user_me.app_purchases
$ownedApps = req("$api?action=apps", 'GET', null, $uHdr11);
$oPaid = array_values(array_filter($ownedApps['json']['apps'] ?? [], fn($a) => (int)$a['id'] === $paidAppId))[0] ?? [];
$me11 = req("$api?action=user_me", 'GET', null, $uHdr11);
assert_true(
    ($oPaid['is_owned'] ?? false) === true
    && ($oPaid['download_url'] ?? '') === $paidAppUrl
    && count($me11['json']['app_purchases'] ?? []) === 1
    && ($me11['json']['app_purchases'][0]['download_url'] ?? '') === $paidAppUrl,
    'Suite 11f: owned user sees unlocked download_url in apps and user_me.app_purchases'
);

// Profile update + password change checks
$profBadPw = req("$api?action=user_update_profile", 'POST', [
    'display_name'     => 'Buyer Pro',
    'telegram_handle'  => '@buyerpro',
    'bio'              => 'VIP Member',
    'avatar_color'     => '#c42b1c',
    'current_password' => 'wrongpass',
    'new_password'     => 'newpass999',
], $uHdr11);
assert_true($profBadPw['code'] === 400, 'Suite 11g: user_update_profile rejects wrong current_password');

$profOk = req("$api?action=user_update_profile", 'POST', [
    'display_name'     => 'Buyer Pro',
    'telegram_handle'  => '@buyerpro',
    'bio'              => 'VIP Member Noel',
    'avatar_color'     => '#c42b1c',
    'current_password' => 'pass123456',
    'new_password'     => 'newpass999',
], $uHdr11);
$loginNewPw = req("$api?action=user_login", 'POST', ['email' => 'buyer11@gmail.com', 'password' => 'newpass999']);
assert_true(
    $profOk['code'] === 200
    && ($profOk['json']['user']['display_name'] ?? '') === 'Buyer Pro'
    && ($profOk['json']['user']['telegram_handle'] ?? '') === '@buyerpro'
    && ($profOk['json']['user']['avatar_color'] ?? '') === '#c42b1c'
    && $loginNewPw['code'] === 200,
    'Suite 11h: user_update_profile updates profile fields and password cleanly'
);

echo "ALL 11 OK — running Suite 12 (Security, Anti-DDoS, Brute-Force, CSRF & Token Revocation)...\n";

// =========================================================================
// SUITE 12: Security, Anti-DDoS, Brute-Force, CSRF & Token Revocation
// =========================================================================
// 12a: Old user token from BEFORE password change in Suite 11h MUST be revoked
$oldUserMe = req("$api?action=user_me", 'GET', null, $uHdr11);
$newUserTok = (string)($profOk['json']['token'] ?? '');
$newUserMe = req("$api?action=user_me", 'GET', null, ['X-User-Token' => $newUserTok]);
assert_true(
    ($oldUserMe['json']['authenticated'] ?? true) === false
    && $newUserTok !== ''
    && ($newUserMe['json']['authenticated'] ?? false) === true,
    'Suite 12a: changing user password immediately revokes old token and keeps refreshed token valid'
);

// 12b: Changing admin password returns fresh token and revokes old admin token immediately
$oldAdminHdr = $authHdr;
$chgAdminPw = req("$api?action=admin_save_settings", 'POST', [
    'new_admin_password' => 'SuperAdmin!2026',
    'antiddos_max_rpm'   => 240,
], $oldAdminHdr);
$newAdminTok = (string)($chgAdminPw['json']['token'] ?? '');
$oldAdminChk = req("$api?action=admin_dashboard", 'GET', null, $oldAdminHdr);
$newAdminHdr = ['Authorization' => 'Bearer ' . $newAdminTok];
$newAdminChk = req("$api?action=admin_dashboard", 'GET', null, $newAdminHdr);
assert_true(
    $chgAdminPw['code'] === 200
    && $newAdminTok !== ''
    && $oldAdminChk['code'] === 401
    && $newAdminChk['code'] === 200
    && (int)($newAdminChk['json']['settings']['antiddos_max_rpm'] ?? 0) === 240,
    'Suite 12b: changing admin password revokes old token and issues refreshed valid token'
);
$authHdr = $newAdminHdr;

// 12c: Cookie-authenticated cross-origin POST MUST be blocked with HTTP 403
$csrfRes = req("$api?action=admin_clear_logs", 'POST', [], [
    'Cookie' => 'ks_admin_token=' . $newAdminTok,
    'Origin' => 'https://evil.example',
]);
assert_true(
    $csrfRes['code'] === 403 && ($csrfRes['json']['code'] ?? '') === 'csrf_blocked',
    'Suite 12c: cross-origin cookie-authenticated POST is blocked with 403 (' . $csrfRes['raw'] . ')'
);

// 12d: Brute-force admin_login (9 failed attempts -> 429 & IP blocklist), then admin_unblock_ip
$bfRes = null;
for ($i = 0; $i < 9; $i++) {
    $bfRes = req("$api?action=admin_login", 'POST', ['password' => 'wrong_guess_' . $i]);
}
$dashBlocks = req("$api?action=admin_dashboard", 'GET', null, $authHdr);
$blockedIps = array_column($dashBlocks['json']['security_blocks'] ?? [], 'ip');
assert_true(
    ($bfRes['code'] ?? 0) === 429
    && ($bfRes['json']['code'] ?? '') === 'rate_limited'
    && in_array('127.0.0.1', $blockedIps, true),
    'Suite 12d-1: brute-force admin_login triggers 429 and records IP in security_blocks (' . ($bfRes['raw'] ?? '') . ')'
);

$unblk = req("$api?action=admin_unblock_ip", 'POST', ['ip' => '127.0.0.1'], $authHdr);
$loginAfterUnblk = req("$api?action=admin_login", 'POST', ['password' => 'SuperAdmin!2026']);
assert_true(
    $unblk['code'] === 200
    && $loginAfterUnblk['code'] === 200
    && ($loginAfterUnblk['json']['ok'] ?? false) === true,
    'Suite 12d-2: admin_unblock_ip clears IP block so valid admin_login succeeds'
);

// 12e: Security headers present & wildcard CORS NOT emitted on admin_status
$admStat = req("$api?action=admin_status", 'GET', null, $authHdr);
assert_true(
    strtolower((string)($admStat['headers']['x-frame-options'] ?? '')) === 'sameorigin'
    && strtolower((string)($admStat['headers']['x-content-type-options'] ?? '')) === 'nosniff'
    && ($admStat['headers']['access-control-allow-origin'] ?? '') === '',
    'Suite 12e: security headers set and wildcard CORS omitted on admin_status'
);

echo "ALL 12 OK — running Suite 13 (Master Overview Board & Export Unused Admin-Only Keys)...\n";

// =========================================================================
// SUITE 13: Master Overview Board & Export Unused Admin-Created Keys ONLY
// =========================================================================
// Create 2 unused Admin keys (1 timed VIP, 1 pending first-use VIP) + 1 used Admin key
$admUnused1 = req("$api?action=admin_create_keys", 'POST', [
    'key_type'              => 'vip',
    'duration_hours'        => 48,
    'quantity'              => 1,
    'custom_key'            => 'ADMIN-UNUSED-1',
    'note'                  => 'Lô Admin chưa dùng 1',
    'activate_on_first_use' => false,
], $authHdr);
$admUnused2 = req("$api?action=admin_create_keys", 'POST', [
    'key_type'              => 'vip',
    'duration_hours'        => 72,
    'quantity'              => 1,
    'custom_key'            => 'ADMIN-UNUSED-2',
    'note'                  => 'Lô Admin chờ kích hoạt',
    'activate_on_first_use' => true,
], $authHdr);
$admUsed1 = req("$api?action=admin_create_keys", 'POST', [
    'key_type'              => 'vip',
    'duration_hours'        => 24,
    'quantity'              => 1,
    'custom_key'            => 'ADMIN-USED-1',
    'note'                  => 'Đã dùng trên DEV_S13',
    'activate_on_first_use' => false,
], $authHdr);
assert_true(
    $admUnused1['code'] === 200 && $admUnused2['code'] === 200 && $admUsed1['code'] === 200,
    'Suite 13setup: created Admin test keys cleanly'
);
$verAdmUsed = req("$baseRoot/verify.php", 'POST', ['key' => 'ADMIN-USED-1', 'device_id' => 'DEV_S13']);
assert_true(($verAdmUsed['json']['status'] ?? '') === 'valid', 'Suite 13setup: ADMIN-USED-1 verified on DEV_S13');

// Also buy a brand-new web-purchased VIP key (NEVER verified, NEVER bound) to ensure source exclusion
req("$api?action=admin_adjust_balance", 'POST', ['user_id' => $buyerId, 'delta' => 50000], $authHdr);
$buyUnused = req("$api?action=buy_key", 'POST', ['package_id' => $firstPkgId], $userHdr);
$boughtUnusedKey = (string)($buyUnused['json']['key']['key_code'] ?? '');
assert_true($buyUnused['code'] === 200 && $boughtUnusedKey !== '', 'Suite 13setup: minted unused web-purchased VIP key');

// Fetch dashboard to get overview & any Link4m Free keys
$dashS13 = req("$api?action=admin_dashboard", 'GET', null, $authHdr);
$link4mKeys = array_values(array_filter(
    $dashS13['json']['keys'] ?? [],
    fn($k) => ($k['created_source'] ?? '') === 'link4m'
));
assert_true(count($link4mKeys) >= 1, 'Suite 13setup: at least 1 Link4m Free key exists in DB');
$link4mSample = (string)($link4mKeys[0]['key_code'] ?? '');

// 13a: Export includes both unused Admin keys in keys_text and csv_text
$expAll = req("$api?action=admin_export_unused_admin_keys", 'POST', [
    'key_type'        => 'all',
    'duration_filter' => 'all',
], $authHdr);
$expText = (string)($expAll['json']['keys_text'] ?? '');
$expCsv = (string)($expAll['json']['csv_text'] ?? '');
$expLines = array_filter(array_map('trim', explode("\n", $expText)));
assert_true(
    $expAll['code'] === 200
    && ($expAll['json']['ok'] ?? false) === true
    && in_array('ADMIN-UNUSED-1', $expLines, true)
    && in_array('ADMIN-UNUSED-2', $expLines, true)
    && str_contains($expCsv, 'ADMIN-UNUSED-1')
    && str_contains($expCsv, 'ADMIN-UNUSED-2')
    && str_contains($expCsv, 'key_code,key_type,duration'),
    'Suite 13a: admin_export_unused_admin_keys includes ADMIN-UNUSED-1 & ADMIN-UNUSED-2 in TXT & CSV'
);

// 13b: Export STRICTLY EXCLUDES used Admin key, web-purchased VIP keys (even unused!), and Link4m Free keys
assert_true(
    !in_array('ADMIN-USED-1', $expLines, true)
    && !in_array($boughtKey, $expLines, true)
    && !in_array($boughtUnusedKey, $expLines, true)
    && !in_array($link4mSample, $expLines, true)
    && !str_contains($expCsv, $boughtUnusedKey)
    && !str_contains($expCsv, $link4mSample),
    'Suite 13b: export strictly excludes used Admin key, web-purchased VIP keys (used & unused), and Link4m Free key'
);

// 13c: Filter duration_filter=pending, timed, and search work properly with unique PDO placeholders
$expPending = req("$api?action=admin_export_unused_admin_keys", 'POST', [
    'duration_filter' => 'pending',
], $authHdr);
$pendLines = array_filter(array_map('trim', explode("\n", (string)($expPending['json']['keys_text'] ?? ''))));
$expTimed = req("$api?action=admin_export_unused_admin_keys", 'POST', [
    'duration_filter' => 'timed',
    'search'          => 'ADMIN-UNUSED',
], $authHdr);
$timedLines = array_filter(array_map('trim', explode("\n", (string)($expTimed['json']['keys_text'] ?? ''))));
assert_true(
    $expPending['code'] === 200
    && in_array('ADMIN-UNUSED-2', $pendLines, true)
    && !in_array('ADMIN-UNUSED-1', $pendLines, true)
    && $expTimed['code'] === 200
    && in_array('ADMIN-UNUSED-1', $timedLines, true)
    && !in_array('ADMIN-UNUSED-2', $timedLines, true),
    'Suite 13c: duration_filter (pending/timed) and search filter accurately'
);

// 13d: admin_dashboard returns complete overview aggregates
$ov = $dashS13['json']['overview'] ?? [];
$ks = $ov['keys_summary'] ?? [];
$rv = $ov['revenue_summary'] ?? [];
$sy = $ov['system_summary'] ?? [];
assert_true(
    (int)($ks['admin_unused'] ?? 0) >= 2
    && (int)($ks['web_purchased'] ?? 0) >= 2
    && (int)($ks['link4m_free'] ?? 0) >= 1
    && (int)($rv['sepay_total_vnd'] ?? 0) > 0
    && (int)($rv['app_sales_count'] ?? 0) >= 1
    && count($ov['daily_7d'] ?? []) === 7
    && (int)($sy['db_size_bytes'] ?? 0) > 0,
    'Suite 13d: admin_dashboard.overview returns full DB aggregates (keys, revenue, 7d chart, system)'
);

echo "ALL 13 NEXUS KEY SERVER BACKEND TDD SUITES PASSED 100%!\n";
