<?php
declare(strict_types=1);

/**
 * Nexus Key Server — Public & Admin REST API Router.
 * Public actions: health, verify, check, start_getkey, my_free_key, apps, packages
 * User actions: user_register, user_login, user_logout, user_me, create_topup, check_topup, buy_key
 * Webhook action: sepay_webhook
 * Admin actions: admin_login, admin_logout, admin_status, admin_dashboard,
 *                admin_create_keys, admin_lock_key, admin_reset_hwid,
 *                admin_extend_key, admin_delete_key, admin_purge_expired,
 *                admin_save_settings, admin_test_link4m, admin_clear_logs,
 *                admin_save_app, admin_delete_app, admin_upload_app_image,
 *                admin_save_package, admin_delete_package, admin_adjust_balance,
 *                admin_approve_topup, admin_toggle_user_ban
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$action = (string)($_GET['action'] ?? 'health');
$publicCorsActions = ['health', 'verify', 'check', 'apps', 'packages'];
if (in_array($action, $publicCorsActions, true)) {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-User-Token, X-SePay-ApiKey');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/core.php';

$reqIp = ks_client_ip();
if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST'
    && !in_array($action, ['verify', 'check', 'sepay_webhook', 'start_getkey'], true)) {
    ks_check_same_origin();
}

$in = ks_read_input();

switch ($action) {
    // =========================================================================
    // PUBLIC ENDPOINTS (Anyone can access)
    // =========================================================================
    case 'health':
        $totalActive = (int)$ksPdo->query('SELECT COUNT(*) FROM license_keys WHERE is_locked = 0 AND (expires_at = 0 OR expires_at > ' . time() . ')')->fetchColumn();
        ks_json_out([
            'ok'               => true,
            'status'           => 'online',
            'site_name'        => ks_get_setting($ksPdo, 'site_name', 'NEXUS KEY SERVER'),
            'server_time'      => time(),
            'server_time_iso'  => gmdate('Y-m-d\TH:i:s\Z'),
            'server_time_vn'   => ks_format_vn_time(time()),
            'free_key_enabled' => ks_get_setting($ksPdo, 'free_key_enabled', '1') === '1',
            'free_key_hours'   => max(1, (int)ks_get_setting($ksPdo, 'free_key_hours', '24')),
            'link4m_ready'     => ks_get_setting($ksPdo, 'link4m_api_token') !== '',
            'active_keys'      => $totalActive,
        ]);

    case 'verify':
        $rl = ks_rate_limit_hit($ksPdo, 'verify', $reqIp, 90, 60);
        if (!$rl['allowed']) {
            header('Retry-After: ' . $rl['retry_after']);
            ks_json_out(['ok' => false, 'status' => 'rate_limited', 'code' => 'rate_limited', 'error' => 'Quá nhiều lượt kiểm tra Key. Vui lòng thử lại sau.'], 429);
        }
        $keyCode  = (string)($in['key'] ?? $in['key_code'] ?? $in['license'] ?? '');
        $deviceId = (string)($in['device_id'] ?? $in['uuid'] ?? $in['hwid'] ?? '');
        $res = ks_verify_license_key($ksPdo, $keyCode, $deviceId, $reqIp, true);
        ks_json_out($res, 200);

    case 'check':
        $rl = ks_rate_limit_hit($ksPdo, 'verify', $reqIp, 90, 60);
        if (!$rl['allowed']) {
            header('Retry-After: ' . $rl['retry_after']);
            ks_json_out(['ok' => false, 'status' => 'rate_limited', 'code' => 'rate_limited', 'error' => 'Quá nhiều lượt tra cứu Key. Vui lòng thử lại sau.'], 429);
        }
        $keyCode  = (string)($in['key'] ?? $in['key_code'] ?? $in['license'] ?? '');
        $deviceId = (string)($in['device_id'] ?? $in['uuid'] ?? $in['hwid'] ?? '');
        $res = ks_check_key_readonly($ksPdo, $keyCode, $deviceId);
        ks_json_out($res, 200);

    case 'my_free_key':
        $fp = ks_get_or_set_fingerprint();
        $existing = ks_find_active_free_key($ksPdo, '', $fp);
        ks_json_out([
            'ok'  => true,
            'key' => $existing !== null ? ks_format_key_public($existing) : null,
        ]);

    case 'start_getkey':
        $rl = ks_rate_limit_hit($ksPdo, 'write_pub', $reqIp, 25, 300);
        if (!$rl['allowed']) {
            header('Retry-After: ' . $rl['retry_after']);
            ks_json_out(['ok' => false, 'code' => 'rate_limited', 'error' => 'Bạn thao tác quá nhanh. Vui lòng thử lại sau ít phút.'], 429);
        }
        $fp = ks_get_or_set_fingerprint();
        $res = ks_start_link4m_challenge($ksPdo, '', $fp, $reqIp);
        ks_json_out($res, $res['ok'] ? 200 : 400);

    case 'apps':
        $viewer = ks_current_user($ksPdo);
        ks_json_out([
            'ok'   => true,
            'apps' => ks_list_apps($ksPdo, true, $viewer ? (int)$viewer['id'] : null, false),
        ]);

    case 'packages':
        $bankCode = trim(ks_get_setting($ksPdo, 'sepay_bank_code', 'MBBank'));
        $accNo = trim(ks_get_setting($ksPdo, 'sepay_account_number', ''));
        $sepayKey = trim(ks_get_setting($ksPdo, 'sepay_api_key', ''));
        $sepayToken = trim(ks_get_setting($ksPdo, 'sepay_api_token', ''));
        ks_json_out([
            'ok'               => true,
            'packages'         => ks_list_packages($ksPdo, true),
            'sepay_ready'      => ($bankCode !== '' && $accNo !== '' && ($sepayKey !== '' || $sepayToken !== '')),
            'sepay_bank_set'   => ($bankCode !== '' && $accNo !== ''),
            'sepay_min_amount' => max(1000, (int)ks_get_setting($ksPdo, 'sepay_min_amount', '10000')),
            'support_gmail'       => ks_get_setting($ksPdo, 'support_gmail', 'support@nexusaivn.site'),
            'support_telegram'    => ks_get_setting($ksPdo, 'support_telegram', 'https://t.me/tuandatz168'),
            'telegram_group_url'  => ks_get_setting($ksPdo, 'telegram_group_url', 'https://t.me/apexchat3'),
            'noel_notice_enabled' => ks_get_setting($ksPdo, 'noel_notice_enabled', '1') === '1',
            'noel_notice_title'   => ks_get_setting($ksPdo, 'noel_notice_title', 'Chúc Mừng Năm Mới — Xuân Đinh Mùi 2027'),
            'noel_notice_body'    => ks_get_setting($ksPdo, 'noel_notice_body', ''),
        ]);

    // =========================================================================
    // USER AUTH (GMAIL + LEGAL TERMS), SEPAY TOP-UP & BUY KEY
    // =========================================================================
    case 'user_register':
        $rl = ks_rate_limit_hit($ksPdo, 'write_pub', $reqIp, 25, 300);
        if (!$rl['allowed']) {
            header('Retry-After: ' . $rl['retry_after']);
            ks_json_out(['ok' => false, 'code' => 'rate_limited', 'error' => 'Bạn thao tác quá nhanh. Vui lòng thử lại sau ít phút.'], 429);
        }
        $email = ks_validate_gmail((string)($in['email'] ?? ''));
        if ($email === '') {
            ks_json_out(['ok' => false, 'error' => 'Vui lòng nhập địa chỉ Gmail hợp lệ (@gmail.com).'], 400);
        }
        $pw = (string)($in['password'] ?? '');
        if (strlen($pw) < 6) {
            ks_json_out(['ok' => false, 'error' => 'Mật khẩu phải từ 6 ký tự trở lên.'], 400);
        }
        if (empty($in['accept_terms'])) {
            ks_json_out(['ok' => false, 'error' => 'Bạn phải đồng ý với Điều khoản sử dụng hợp pháp trước khi đăng ký.'], 400);
        }
        $displayName = mb_substr(trim((string)($in['display_name'] ?? '')), 0, 60);
        if ($displayName === '') {
            $displayName = explode('@', $email)[0];
        }

        $chk = $ksPdo->prepare('SELECT id FROM users WHERE email = :e LIMIT 1');
        $chk->execute([':e' => $email]);
        if ($chk->fetchColumn() !== false) {
            ks_json_out(['ok' => false, 'error' => 'Gmail này đã được đăng ký. Vui lòng đăng nhập.'], 409);
        }

        $now = time();
        $pwHash = password_hash($pw, PASSWORD_DEFAULT);
        $ins = $ksPdo->prepare(
            'INSERT INTO users(email, display_name, password_hash, balance, terms_accepted, terms_accepted_at, is_banned, created_at, last_login_at)
             VALUES(:e, :dn, :ph, 0, 1, :ta, 0, :ct, :ll)'
        );
        $ins->execute([
            ':e'  => $email,
            ':dn' => $displayName,
            ':ph' => $pwHash,
            ':ta' => $now,
            ':ct' => $now,
            ':ll' => $now,
        ]);
        $uid = (int)$ksPdo->lastInsertId();
        $tok = ks_make_user_token($uid, ks_get_setting($ksPdo, 'app_secret'), $pwHash);
        setcookie('ks_user_token', $tok, [
            'expires'  => $now + 86400 * 30,
            'path'     => '/',
            'secure'   => ks_is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $sel = $ksPdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $sel->execute([':id' => $uid]);
        ks_json_out(['ok' => true, 'token' => $tok, 'user' => ks_format_user_public((array)$sel->fetch())]);

    case 'user_login':
        $blk = ks_is_ip_blocked($ksPdo, $reqIp);
        if ($blk !== null) {
            $retry = max(1, (int)$blk['blocked_until'] - time());
            header('Retry-After: ' . $retry);
            ks_json_out(['ok' => false, 'code' => 'rate_limited', 'error' => "Đăng nhập sai quá nhiều lần. Vui lòng thử lại sau {$retry}s."], 429);
        }
        $email = ks_validate_gmail((string)($in['email'] ?? ''));
        $pw = (string)($in['password'] ?? '');
        if ($email === '' || $pw === '') {
            ks_json_out(['ok' => false, 'error' => 'Vui lòng nhập đầy đủ Gmail (@gmail.com) và mật khẩu.'], 400);
        }
        $st = $ksPdo->prepare('SELECT * FROM users WHERE email = :e LIMIT 1');
        $st->execute([':e' => $email]);
        $row = $st->fetch();
        if ($row === false || !password_verify($pw, (string)$row['password_hash'])) {
            $rl = ks_rate_limit_hit($ksPdo, 'auth_fail', $reqIp, 8, 300, true, 300);
            if (!$rl['allowed']) {
                header('Retry-After: ' . $rl['retry_after']);
                ks_json_out(['ok' => false, 'code' => 'rate_limited', 'error' => 'Sai mật khẩu quá nhiều lần. IP bị tạm khoá 5 phút.'], 429);
            }
            ks_json_out(['ok' => false, 'error' => 'Gmail hoặc mật khẩu không chính xác.'], 401);
        }
        if (!empty($row['is_banned'])) {
            ks_json_out(['ok' => false, 'error' => 'Tài khoản này đã bị tạm khoá. Vui lòng liên hệ Admin.'], 403);
        }
        ks_rate_limit_clear('auth_fail', $reqIp);
        $now = time();
        $ksPdo->prepare('UPDATE users SET last_login_at = :t WHERE id = :id')
            ->execute([':t' => $now, ':id' => (int)$row['id']]);
        $row['last_login_at'] = $now;
        $tok = ks_make_user_token((int)$row['id'], ks_get_setting($ksPdo, 'app_secret'), (string)$row['password_hash']);
        setcookie('ks_user_token', $tok, [
            'expires'  => $now + 86400 * 30,
            'path'     => '/',
            'secure'   => ks_is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ks_json_out(['ok' => true, 'token' => $tok, 'user' => ks_format_user_public($row)]);

    case 'user_logout':
        setcookie('ks_user_token', '', ['expires' => time() - 3600, 'path' => '/']);
        ks_json_out(['ok' => true]);

    case 'user_me':
        $u = ks_current_user($ksPdo);
        if ($u === null) {
            ks_json_out(['ok' => true, 'authenticated' => false, 'user' => null, 'purchases' => [], 'app_purchases' => [], 'topups' => []]);
        }
        $uid = (int)$u['id'];
        $pSt = $ksPdo->prepare(
            'SELECT p.*, k.id AS live_key_id, k.expires_at, k.is_locked, k.hwid, k.bound_hwids, k.duration_seconds, k.activate_on_first_use, k.key_type, k.verify_count
             FROM key_purchases p
             LEFT JOIN license_keys k ON k.id = p.key_id
             WHERE p.user_id = :uid
             ORDER BY p.id DESC LIMIT 50'
        );
        $pSt->execute([':uid' => $uid]);
        $purchases = [];
        foreach ($pSt->fetchAll() as $pr) {
            $kInfo = !empty($pr['live_key_id']) ? ks_format_key_public($pr, false) : null;
            $purchases[] = [
                'id'             => (int)$pr['id'],
                'package_name'   => (string)$pr['package_name'],
                'key_code'       => (string)$pr['key_code'],
                'price_vnd'      => (int)$pr['price_vnd'],
                'price_label'    => ks_format_vnd((int)$pr['price_vnd']),
                'duration_hours' => (int)$pr['duration_hours'],
                'created_at'     => (int)$pr['created_at'],
                'created_vn'     => ks_format_vn_time((int)$pr['created_at']),
                'expires_vn'     => $kInfo['expires_vn'] ?? 'Đã hết hạn (tự xoá)',
                'state'          => $kInfo['state'] ?? 'deleted',
                'remaining_human'=> $kInfo['remaining_human'] ?? 'Đã hết hạn',
            ];
        }
        $apSt = $ksPdo->prepare(
            'SELECT ap.*, a.download_url AS live_download_url, a.platform, a.version
             FROM app_purchases ap
             LEFT JOIN apps a ON a.id = ap.app_id
             WHERE ap.user_id = :uid
             ORDER BY ap.id DESC LIMIT 50'
        );
        $apSt->execute([':uid' => $uid]);
        $appPurchases = array_map(fn($ap) => [
            'id'           => (int)$ap['id'],
            'app_id'       => (int)$ap['app_id'],
            'app_name'     => (string)$ap['app_name'],
            'price_vnd'    => (int)$ap['price_vnd'],
            'price_label'  => ks_format_vnd((int)$ap['price_vnd']),
            'download_url' => (string)(($ap['live_download_url'] ?? '') !== '' ? $ap['live_download_url'] : $ap['download_url']),
            'platform'     => (string)($ap['platform'] ?? ''),
            'version'      => (string)($ap['version'] ?? ''),
            'created_at'   => (int)$ap['created_at'],
            'created_vn'   => ks_format_vn_time((int)$ap['created_at']),
        ], $apSt->fetchAll());
        $tSt = $ksPdo->prepare('SELECT id, order_code, amount_expected, amount_paid, status, bank_gateway, created_at, paid_at FROM topup_orders WHERE user_id = :uid ORDER BY id DESC LIMIT 50');
        $tSt->execute([':uid' => $uid]);
        $topups = array_map(fn($t) => [
            'id'              => (int)$t['id'],
            'order_code'      => (string)$t['order_code'],
            'amount_expected' => (int)$t['amount_expected'],
            'amount_paid'     => (int)$t['amount_paid'],
            'status'          => (string)$t['status'],
            'bank_gateway'    => (string)$t['bank_gateway'],
            'created_at'      => (int)$t['created_at'],
            'created_vn'      => ks_format_vn_time((int)$t['created_at']),
            'paid_at'         => (int)$t['paid_at'],
            'paid_vn'         => ks_format_vn_time((int)$t['paid_at']),
        ], $tSt->fetchAll());

        ks_json_out([
            'ok'            => true,
            'authenticated' => true,
            'user'          => ks_format_user_public($u),
            'purchases'     => $purchases,
            'app_purchases' => $appPurchases,
            'topups'        => $topups,
        ]);

    case 'create_topup':
        $rl = ks_rate_limit_hit($ksPdo, 'write_pub', $reqIp, 25, 300);
        if (!$rl['allowed']) {
            header('Retry-After: ' . $rl['retry_after']);
            ks_json_out(['ok' => false, 'code' => 'rate_limited', 'error' => 'Bạn tạo đơn quá nhanh. Vui lòng thử lại sau ít phút.'], 429);
        }
        $u = ks_require_user($ksPdo);
        $minAmt = max(1000, (int)ks_get_setting($ksPdo, 'sepay_min_amount', '10000'));
        $amount = (int)($in['amount'] ?? 0);
        if ($amount < $minAmt || $amount > 50000000) {
            ks_json_out(['ok' => false, 'error' => 'Số tiền nạp phải từ ' . ks_format_vnd($minAmt) . ' đến 50.000.000đ.'], 400);
        }
        $bankCode = trim(ks_get_setting($ksPdo, 'sepay_bank_code', 'MBBank'));
        $accNo = trim(ks_get_setting($ksPdo, 'sepay_account_number', ''));
        $accName = trim(ks_get_setting($ksPdo, 'sepay_account_name', ''));
        if ($bankCode === '' || $accNo === '') {
            ks_json_out(['ok' => false, 'error' => 'Hệ thống nạp SePay chưa được Admin cấu hình tài khoản ngân hàng.'], 503);
        }
        $memoPrefix = ks_clean_prefix(ks_get_setting($ksPdo, 'sepay_memo_prefix', 'NEXUS'), 'NEXUS');
        $orderCode = ks_generate_order_code($ksPdo, $memoPrefix);
        $now = time();
        $ksPdo->prepare(
            "INSERT INTO topup_orders(order_code, user_id, amount_expected, amount_paid, status, created_at)
             VALUES(:oc, :uid, :am, 0, 'pending', :t)"
        )->execute([':oc' => $orderCode, ':uid' => (int)$u['id'], ':am' => $amount, ':t' => $now]);

        ks_json_out([
            'ok'    => true,
            'order' => [
                'order_code'      => $orderCode,
                'amount_expected' => $amount,
                'amount_paid'     => 0,
                'status'          => 'pending',
                'created_at'      => $now,
                'created_vn'      => ks_format_vn_time($now),
            ],
            'bank'  => [
                'bank_code'      => $bankCode,
                'account_number' => $accNo,
                'account_name'   => $accName,
                'amount'         => $amount,
                'amount_label'   => ks_format_vnd($amount),
                'order_code'     => $orderCode,
                'qr_url'         => ks_build_sepay_qr_url($bankCode, $accNo, $amount, $orderCode),
            ],
        ]);

    case 'check_topup':
        $u = ks_require_user($ksPdo);
        $orderCode = strtoupper(trim((string)($in['order_code'] ?? '')));
        if ($orderCode === '') {
            ks_json_out(['ok' => false, 'error' => 'Thiếu mã đơn nạp tiền.'], 400);
        }
        $st = $ksPdo->prepare('SELECT * FROM topup_orders WHERE UPPER(order_code) = :c AND user_id = :uid LIMIT 1');
        $st->execute([':c' => $orderCode, ':uid' => (int)$u['id']]);
        $ord = $st->fetch();
        if ($ord === false) {
            ks_json_out(['ok' => false, 'error' => 'Không tìm thấy đơn nạp tiền.'], 404);
        }
        // Opportunistic throttled Cron1s sync if order is still pending
        if (($ord['status'] ?? '') === 'pending' && ks_get_setting($ksPdo, 'sepay_cron_enabled', '1') === '1') {
            $hasTok = trim(ks_get_setting($ksPdo, 'sepay_api_token', '')) !== '' || trim(ks_get_setting($ksPdo, 'sepay_api_key', '')) !== '';
            if ($hasTok) {
                ks_sync_sepay_transactions($ksPdo, false);
                $st->execute([':c' => $orderCode, ':uid' => (int)$u['id']]);
                $freshOrd = $st->fetch();
                if ($freshOrd !== false) $ord = $freshOrd;
            }
        }
        $uFresh = $ksPdo->prepare('SELECT balance FROM users WHERE id = :id LIMIT 1');
        $uFresh->execute([':id' => (int)$u['id']]);
        $bal = (int)$uFresh->fetchColumn();
        ks_json_out([
            'ok'          => true,
            'order'       => [
                'order_code'      => (string)$ord['order_code'],
                'amount_expected' => (int)$ord['amount_expected'],
                'amount_paid'     => (int)$ord['amount_paid'],
                'status'          => (string)$ord['status'],
                'paid_at'         => (int)$ord['paid_at'],
                'paid_vn'         => ks_format_vn_time((int)$ord['paid_at']),
            ],
            'balance'     => $bal,
            'balance_vnd' => ks_format_vnd($bal),
        ]);

    case 'buy_key':
        $u = ks_require_user($ksPdo);
        $pkgId = (int)($in['package_id'] ?? 0);
        if ($pkgId <= 0) {
            ks_json_out(['ok' => false, 'error' => 'Vui lòng chọn gói Key hợp lệ.'], 400);
        }
        $uid = (int)$u['id'];
        $now = time();

        $ksPdo->exec('BEGIN IMMEDIATE');
        try {
            $pSt = $ksPdo->prepare('SELECT * FROM key_packages WHERE id = :id AND is_active = 1 LIMIT 1');
            $pSt->execute([':id' => $pkgId]);
            $pkg = $pSt->fetch();
            if ($pkg === false) {
                $ksPdo->exec('ROLLBACK');
                ks_json_out(['ok' => false, 'error' => 'Gói Key này không tồn tại hoặc đã ngừng bán.'], 404);
            }

            $price = max(0, (int)$pkg['price_vnd']);
            $uSt = $ksPdo->prepare('SELECT balance, email FROM users WHERE id = :id LIMIT 1');
            $uSt->execute([':id' => $uid]);
            $uRow = $uSt->fetch();
            $bal = (int)($uRow['balance'] ?? 0);
            if ($bal < $price) {
                $ksPdo->exec('ROLLBACK');
                ks_json_out([
                    'ok'        => false,
                    'code'      => 'insufficient_balance',
                    'error'     => 'Số dư không đủ. Cần thêm ' . ks_format_vnd($price - $bal) . ' để mua gói này.',
                    'shortfall' => $price - $bal,
                    'balance'   => $bal,
                ], 400);
            }

            $newBal = $bal - $price;
            $ksPdo->prepare('UPDATE users SET balance = :b WHERE id = :id')->execute([':b' => $newBal, ':id' => $uid]);

            $durHours = max(0, (int)$pkg['duration_hours']);
            $durSec = $durHours * 3600;
            $expiresAt = $durSec > 0 ? ($now + $durSec) : 0;
            $prefix = ks_clean_prefix((string)($pkg['prefix'] ?? 'VIP'), 'VIP');
            $keyCode = ks_generate_key_code($ksPdo, $prefix);
            $note = mb_substr('Mua bởi ' . (string)$uRow['email'] . ' (' . (string)$pkg['name'] . ')', 0, 120);

            $ksPdo->prepare(
                "INSERT INTO license_keys(key_code, key_type, created_source, note, hwid, bound_hwids, max_devices, is_locked, lock_reason, duration_seconds, activate_on_first_use, expires_at, owner_fingerprint, source_ip, verify_count, last_verified_at, created_at)
                 VALUES(:kc, 'vip', 'purchase', :nt, '', '[]', 1, 0, '', :dur, 0, :exp, :fp, :ip, 0, 0, :crt)"
            )->execute([
                ':kc'  => $keyCode,
                ':nt'  => $note,
                ':dur' => $durSec,
                ':exp' => $expiresAt,
                ':fp'  => 'user:' . $uid,
                ':ip'  => ks_client_ip(),
                ':crt' => $now,
            ]);
            $keyId = (int)$ksPdo->lastInsertId();

            $ksPdo->prepare(
                'INSERT INTO key_purchases(user_id, package_id, package_name, key_id, key_code, price_vnd, duration_hours, created_at)
                 VALUES(:uid, :pid, :pn, :kid, :kc, :pr, :dh, :t)'
            )->execute([
                ':uid' => $uid,
                ':pid' => $pkgId,
                ':pn'  => (string)$pkg['name'],
                ':kid' => $keyId,
                ':kc'  => $keyCode,
                ':pr'  => $price,
                ':dh'  => $durHours,
                ':t'   => $now,
            ]);
            $purchaseId = (int)$ksPdo->lastInsertId();

            $kSel = $ksPdo->prepare('SELECT * FROM license_keys WHERE id = :id LIMIT 1');
            $kSel->execute([':id' => $keyId]);
            $keyRow = (array)$kSel->fetch();

            $ksPdo->exec('COMMIT');
            ks_json_out([
                'ok'          => true,
                'balance'     => $newBal,
                'balance_vnd' => ks_format_vnd($newBal),
                'key'         => ks_format_key_public($keyRow, false),
                'purchase'    => [
                    'id'           => $purchaseId,
                    'package_name' => (string)$pkg['name'],
                    'key_code'     => $keyCode,
                    'price_vnd'    => $price,
                    'price_label'  => ks_format_vnd($price),
                    'created_at'   => $now,
                    'created_vn'   => ks_format_vn_time($now),
                ],
            ]);
        } catch (Throwable $e) {
            if ($ksPdo->inTransaction()) $ksPdo->exec('ROLLBACK');
            ks_json_out(['ok' => false, 'error' => 'Lỗi hệ thống khi mua Key, vui lòng thử lại sau.'], 500);
        }

    case 'buy_app':
        $u = ks_require_user($ksPdo);
        $appId = (int)($in['app_id'] ?? 0);
        if ($appId <= 0) {
            ks_json_out(['ok' => false, 'error' => 'Vui lòng chọn ứng dụng hợp lệ.'], 400);
        }
        $uid = (int)$u['id'];
        $now = time();

        $ksPdo->exec('BEGIN IMMEDIATE');
        try {
            $aSt = $ksPdo->prepare('SELECT * FROM apps WHERE id = :id AND is_active = 1 LIMIT 1');
            $aSt->execute([':id' => $appId]);
            $app = $aSt->fetch();
            if ($app === false) {
                $ksPdo->exec('ROLLBACK');
                ks_json_out(['ok' => false, 'error' => 'Ứng dụng không tồn tại hoặc đang ẩn.'], 404);
            }
            if ((string)($app['app_mode'] ?? 'key') !== 'buy') {
                $ksPdo->exec('ROLLBACK');
                ks_json_out(['ok' => false, 'error' => 'Ứng dụng này dùng chung Key, không cần mua riêng.'], 400);
            }

            $ownSt = $ksPdo->prepare('SELECT * FROM app_purchases WHERE user_id = :uid AND app_id = :aid LIMIT 1');
            $ownSt->execute([':uid' => $uid, ':aid' => $appId]);
            $existing = $ownSt->fetch();
            if ($existing !== false) {
                $uBalSt = $ksPdo->prepare('SELECT balance FROM users WHERE id = :id LIMIT 1');
                $uBalSt->execute([':id' => $uid]);
                $curBal = (int)($uBalSt->fetchColumn() ?: 0);
                $ksPdo->exec('COMMIT');
                ks_json_out([
                    'ok'            => true,
                    'already_owned' => true,
                    'app_id'        => $appId,
                    'download_url'  => (string)($app['download_url'] ?: $existing['download_url']),
                    'balance'       => $curBal,
                    'balance_vnd'   => ks_format_vnd($curBal),
                ]);
            }

            $price = max(0, (int)($app['price_vnd'] ?? 0));
            $uSt = $ksPdo->prepare('SELECT balance FROM users WHERE id = :id LIMIT 1');
            $uSt->execute([':id' => $uid]);
            $bal = (int)($uSt->fetchColumn() ?: 0);
            if ($bal < $price) {
                $ksPdo->exec('ROLLBACK');
                ks_json_out([
                    'ok'        => false,
                    'code'      => 'insufficient_balance',
                    'error'     => 'Số dư không đủ. Cần thêm ' . ks_format_vnd($price - $bal) . ' để mua ứng dụng này.',
                    'shortfall' => $price - $bal,
                    'balance'   => $bal,
                ], 400);
            }

            $newBal = $bal - $price;
            $ksPdo->prepare('UPDATE users SET balance = :b WHERE id = :id')
                ->execute([':b' => $newBal, ':id' => $uid]);

            $dlUrl = (string)($app['download_url'] ?? '');
            $ksPdo->prepare(
                'INSERT INTO app_purchases(user_id, app_id, app_name, price_vnd, download_url, created_at)
                 VALUES(:uid, :aid, :an, :pr, :dl, :t)'
            )->execute([
                ':uid' => $uid,
                ':aid' => $appId,
                ':an'  => (string)$app['name'],
                ':pr'  => $price,
                ':dl'  => $dlUrl,
                ':t'   => $now,
            ]);
            $purchaseId = (int)$ksPdo->lastInsertId();
            $ksPdo->exec('COMMIT');

            ks_json_out([
                'ok'            => true,
                'already_owned' => false,
                'app_id'        => $appId,
                'download_url'  => $dlUrl,
                'balance'       => $newBal,
                'balance_vnd'   => ks_format_vnd($newBal),
                'purchase'      => [
                    'id'           => $purchaseId,
                    'app_id'       => $appId,
                    'app_name'     => (string)$app['name'],
                    'price_vnd'    => $price,
                    'price_label'  => ks_format_vnd($price),
                    'download_url' => $dlUrl,
                    'created_at'   => $now,
                    'created_vn'   => ks_format_vn_time($now),
                ],
            ]);
        } catch (Throwable $e) {
            if ($ksPdo->inTransaction()) $ksPdo->exec('ROLLBACK');
            ks_json_out(['ok' => false, 'error' => 'Lỗi hệ thống khi mua ứng dụng, vui lòng thử lại sau.'], 500);
        }

    case 'user_update_profile':
        $u = ks_require_user($ksPdo);
        $uid = (int)$u['id'];
        $displayName = mb_substr(trim((string)($in['display_name'] ?? '')), 0, 60);
        if ($displayName === '') {
            ks_json_out(['ok' => false, 'error' => 'Tên hiển thị không được để trống.'], 400);
        }
        $telegramHandle = mb_substr(trim((string)($in['telegram_handle'] ?? '')), 0, 60);
        $bio = mb_substr(trim((string)($in['bio'] ?? '')), 0, 200);
        $allowedColors = ['#0067c0', '#c42b1c', '#0f7b0f', '#7c3aed', '#b45309', '#0f766e'];
        $avatarColor = strtolower(trim((string)($in['avatar_color'] ?? '#0067c0')));
        if (!in_array($avatarColor, $allowedColors, true)) {
            $avatarColor = '#0067c0';
        }

        $newPw = (string)($in['new_password'] ?? '');
        $curPw = (string)($in['current_password'] ?? '');
        $newTok = null;
        if ($newPw !== '') {
            if (!password_verify($curPw, (string)$u['password_hash'])) {
                ks_json_out(['ok' => false, 'error' => 'Mật khẩu hiện tại không chính xác.'], 400);
            }
            if (strlen($newPw) < 6) {
                ks_json_out(['ok' => false, 'error' => 'Mật khẩu mới phải từ 6 ký tự trở lên.'], 400);
            }
            $newHash = password_hash($newPw, PASSWORD_DEFAULT);
            $ksPdo->prepare('UPDATE users SET display_name = :dn, telegram_handle = :tg, bio = :bio, avatar_color = :ac, password_hash = :ph WHERE id = :id')
                ->execute([
                    ':dn'  => $displayName,
                    ':tg'  => $telegramHandle,
                    ':bio' => $bio,
                    ':ac'  => $avatarColor,
                    ':ph'  => $newHash,
                    ':id'  => $uid,
                ]);
            $newTok = ks_make_user_token($uid, ks_get_setting($ksPdo, 'app_secret'), $newHash);
            setcookie('ks_user_token', $newTok, [
                'expires'  => time() + 86400 * 30,
                'path'     => '/',
                'secure'   => ks_is_https(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        } else {
            $ksPdo->prepare('UPDATE users SET display_name = :dn, telegram_handle = :tg, bio = :bio, avatar_color = :ac WHERE id = :id')
                ->execute([
                    ':dn'  => $displayName,
                    ':tg'  => $telegramHandle,
                    ':bio' => $bio,
                    ':ac'  => $avatarColor,
                    ':id'  => $uid,
                ]);
        }

        $sel = $ksPdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $sel->execute([':id' => $uid]);
        $fresh = (array)$sel->fetch();
        $out = ['ok' => true, 'user' => ks_format_user_public($fresh)];
        if ($newTok !== null) {
            $out['token'] = $newTok;
        }
        ks_json_out($out);

    case 'sepay_webhook':
        $res = ks_process_sepay_webhook($ksPdo, $in, ks_extract_sepay_apikey());
        ks_json_out($res['body'], $res['http']);

    // =========================================================================
    // ADMIN AUTHENTICATION
    // =========================================================================
    case 'admin_status':
        ks_json_out(['ok' => true, 'authenticated' => ks_check_admin($ksPdo)]);

    case 'admin_login':
        $blk = ks_is_ip_blocked($ksPdo, $reqIp);
        if ($blk !== null) {
            $retry = max(1, (int)$blk['blocked_until'] - time());
            header('Retry-After: ' . $retry);
            ks_json_out(['ok' => false, 'code' => 'rate_limited', 'error' => "Đăng nhập Admin sai quá nhiều lần. Thử lại sau {$retry}s."], 429);
        }
        $pw = (string)($in['password'] ?? '');
        $hash = ks_get_setting($ksPdo, 'admin_password_hash');
        if ($pw === '' || $hash === '' || !password_verify($pw, $hash)) {
            $rl = ks_rate_limit_hit($ksPdo, 'auth_fail', $reqIp, 8, 300, true, 300);
            ks_log_security_event($ksPdo, $reqIp, 'admin_login_fail', "Sai mật khẩu Admin (lần {$rl['count']})");
            if (!$rl['allowed']) {
                header('Retry-After: ' . $rl['retry_after']);
                ks_json_out(['ok' => false, 'code' => 'rate_limited', 'error' => 'Sai mật khẩu Admin quá nhiều lần. IP bị tạm khoá 5 phút.'], 429);
            }
            ks_json_out(['ok' => false, 'error' => 'Mật khẩu Admin không chính xác.'], 401);
        }
        ks_rate_limit_clear('auth_fail', $reqIp);
        $token = ks_make_admin_token(ks_get_setting($ksPdo, 'app_secret'), $hash);
        setcookie('ks_admin_token', $token, [
            'expires'  => time() + 86400 * 30,
            'path'     => '/',
            'secure'   => ks_is_https(),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        ks_json_out(['ok' => true, 'token' => $token]);

    case 'admin_logout':
        setcookie('ks_admin_token', '', ['expires' => time() - 3600, 'path' => '/']);
        ks_json_out(['ok' => true]);

    // =========================================================================
    // ADMIN MANAGEMENT ENDPOINTS (Protected)
    // =========================================================================
    case 'admin_dashboard':
        ks_require_admin($ksPdo);
        $now = time();

        $allKeysRaw = $ksPdo->query('SELECT * FROM license_keys ORDER BY id DESC LIMIT 500')->fetchAll();
        $keys = array_map(fn($r) => ks_format_key_public($r, false), $allKeysRaw);

        $unusedAdminWhere = "created_source = 'admin' AND COALESCE(owner_fingerprint, '') = '' AND id NOT IN (SELECT key_id FROM key_purchases) AND verify_count = 0 AND last_verified_at = 0 AND COALESCE(hwid, '') = '' AND COALESCE(bound_hwids, '[]') IN ('', '[]') AND is_locked = 0 AND (expires_at = 0 OR expires_at > {$now})";

        $tzOffset = 7 * 3600;
        $vnTodayStart = (int)(floor(($now + $tzOffset) / 86400) * 86400 - $tzOffset);
        $vn7dStart = $vnTodayStart - 6 * 86400;
        $vn30dStart = $vnTodayStart - 29 * 86400;
        $ago24h = $now - 86400;

        $adminTotalKeys = (int)$ksPdo->query("SELECT COUNT(*) FROM license_keys WHERE created_source = 'admin' AND COALESCE(owner_fingerprint, '') = '' AND id NOT IN (SELECT key_id FROM key_purchases)")->fetchColumn();
        $adminUnusedKeys = (int)$ksPdo->query("SELECT COUNT(*) FROM license_keys WHERE {$unusedAdminWhere}")->fetchColumn();
        $adminUsedKeys = (int)$ksPdo->query("SELECT COUNT(*) FROM license_keys WHERE created_source = 'admin' AND COALESCE(owner_fingerprint, '') = '' AND id NOT IN (SELECT key_id FROM key_purchases) AND (verify_count > 0 OR last_verified_at > 0 OR COALESCE(hwid, '') != '' OR COALESCE(bound_hwids, '[]') NOT IN ('', '[]'))")->fetchColumn();
        $webPurchasedKeys = (int)$ksPdo->query("SELECT COUNT(*) FROM license_keys WHERE created_source = 'purchase' OR owner_fingerprint LIKE 'user:%' OR id IN (SELECT key_id FROM key_purchases)")->fetchColumn();
        $link4mFreeKeys = (int)$ksPdo->query("SELECT COUNT(*) FROM license_keys WHERE created_source = 'link4m'")->fetchColumn();
        $boundKeysCount = (int)$ksPdo->query("SELECT COUNT(*) FROM license_keys WHERE COALESCE(hwid, '') != '' OR COALESCE(bound_hwids, '[]') NOT IN ('', '[]')")->fetchColumn();
        $pendingKeysCount = (int)$ksPdo->query("SELECT COUNT(*) FROM license_keys WHERE activate_on_first_use = 1 AND expires_at = 0 AND is_locked = 0")->fetchColumn();
        $lifetimeKeysCount = (int)$ksPdo->query("SELECT COUNT(*) FROM license_keys WHERE duration_seconds = 0 AND expires_at = 0")->fetchColumn();

        $sepayTotalVnd = (int)$ksPdo->query("SELECT COALESCE(SUM(amount_paid), 0) FROM topup_orders WHERE status = 'paid'")->fetchColumn();
        $sepayTodayVnd = (int)$ksPdo->query("SELECT COALESCE(SUM(amount_paid), 0) FROM topup_orders WHERE status = 'paid' AND paid_at >= {$vnTodayStart}")->fetchColumn();
        $sepay7dVnd = (int)$ksPdo->query("SELECT COALESCE(SUM(amount_paid), 0) FROM topup_orders WHERE status = 'paid' AND paid_at >= {$vn7dStart}")->fetchColumn();
        $sepay30dVnd = (int)$ksPdo->query("SELECT COALESCE(SUM(amount_paid), 0) FROM topup_orders WHERE status = 'paid' AND paid_at >= {$vn30dStart}")->fetchColumn();
        $keySalesVnd = (int)$ksPdo->query('SELECT COALESCE(SUM(price_vnd), 0) FROM key_purchases')->fetchColumn();
        $keySalesCount = (int)$ksPdo->query('SELECT COUNT(*) FROM key_purchases')->fetchColumn();
        $appSalesVnd = (int)$ksPdo->query('SELECT COALESCE(SUM(price_vnd), 0) FROM app_purchases')->fetchColumn();
        $appSalesCount = (int)$ksPdo->query('SELECT COUNT(*) FROM app_purchases')->fetchColumn();
        $usersWalletTotal = (int)$ksPdo->query('SELECT COALESCE(SUM(balance), 0) FROM users')->fetchColumn();
        $usersNew7d = (int)$ksPdo->query("SELECT COUNT(*) FROM users WHERE created_at >= {$vn7dStart}")->fetchColumn();
        $usersBanned = (int)$ksPdo->query('SELECT COUNT(*) FROM users WHERE is_banned = 1')->fetchColumn();

        $daily7d = [];
        for ($d = 6; $d >= 0; $d--) {
            $ds = $vnTodayStart - $d * 86400;
            $de = $ds + 86400;
            $rev = (int)$ksPdo->query("SELECT COALESCE(SUM(amount_paid), 0) FROM topup_orders WHERE status = 'paid' AND paid_at >= {$ds} AND paid_at < {$de}")->fetchColumn();
            $kc = (int)$ksPdo->query("SELECT COUNT(*) FROM license_keys WHERE created_at >= {$ds} AND created_at < {$de}")->fetchColumn();
            $oc = (int)$ksPdo->query("SELECT COUNT(*) FROM key_purchases WHERE created_at >= {$ds} AND created_at < {$de}")->fetchColumn()
                + (int)$ksPdo->query("SELECT COUNT(*) FROM app_purchases WHERE created_at >= {$ds} AND created_at < {$de}")->fetchColumn();
            $daily7d[] = [
                'label'        => gmdate('d/m', $ds + $tzOffset),
                'revenue_vnd'  => $rev,
                'keys_created' => $kc,
                'orders_count' => $oc,
            ];
        }

        $topPackages = $ksPdo->query('SELECT package_name AS name, COUNT(*) AS sales_count, COALESCE(SUM(price_vnd), 0) AS revenue_vnd FROM key_purchases GROUP BY package_name ORDER BY revenue_vnd DESC LIMIT 5')->fetchAll();
        $topApps = $ksPdo->query('SELECT app_name AS name, COUNT(*) AS sales_count, COALESCE(SUM(price_vnd), 0) AS revenue_vnd FROM app_purchases GROUP BY app_name ORDER BY revenue_vnd DESC LIMIT 5')->fetchAll();

        $dbPath = ($GLOBALS['ksDataDir'] ?? (__DIR__ . '/data')) . '/keys.sqlite';
        $dbSizeBytes = is_file($dbPath) ? (int)@filesize($dbPath) : 0;
        $appsTotal = (int)$ksPdo->query('SELECT COUNT(*) FROM apps')->fetchColumn();
        $appsPaid = (int)$ksPdo->query("SELECT COUNT(*) FROM apps WHERE app_mode = 'buy'")->fetchColumn();
        $verifyValid24h = (int)$ksPdo->query("SELECT COUNT(*) FROM verify_logs WHERE result = 'valid' AND created_at >= {$ago24h}")->fetchColumn();
        $verifyFail24h = (int)$ksPdo->query("SELECT COUNT(*) FROM verify_logs WHERE result != 'valid' AND created_at >= {$ago24h}")->fetchColumn();
        $blockedIpsCount = (int)$ksPdo->query("SELECT COUNT(*) FROM ip_blocks WHERE blocked_until > {$now}")->fetchColumn();

        $stats = [
            'total_keys'        => (int)$ksPdo->query('SELECT COUNT(*) FROM license_keys')->fetchColumn(),
            'active_keys'       => (int)$ksPdo->query("SELECT COUNT(*) FROM license_keys WHERE is_locked = 0 AND (expires_at = 0 OR expires_at > {$now})")->fetchColumn(),
            'admin_unused_keys' => $adminUnusedKeys,
            'free_keys'         => (int)$ksPdo->query("SELECT COUNT(*) FROM license_keys WHERE key_type = 'free'")->fetchColumn(),
            'vip_keys'          => (int)$ksPdo->query("SELECT COUNT(*) FROM license_keys WHERE key_type = 'vip'")->fetchColumn(),
            'locked_keys'       => (int)$ksPdo->query('SELECT COUNT(*) FROM license_keys WHERE is_locked = 1')->fetchColumn(),
            'expired_keys'      => (int)$ksPdo->query("SELECT COUNT(*) FROM license_keys WHERE expires_at > 0 AND expires_at <= {$now}")->fetchColumn(),
            'total_verifies'    => (int)$ksPdo->query('SELECT COUNT(*) FROM verify_logs')->fetchColumn(),
            'total_users'       => (int)$ksPdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
            'total_revenue_vnd' => $sepayTotalVnd,
            'pending_topups'    => (int)$ksPdo->query("SELECT COUNT(*) FROM topup_orders WHERE status = 'pending'")->fetchColumn(),
            'total_purchases'   => $keySalesCount,
            'app_sales_count'   => $appSalesCount,
        ];

        $overview = [
            'keys_summary' => [
                'total'             => $stats['total_keys'],
                'active'            => $stats['active_keys'],
                'admin_total'       => $adminTotalKeys,
                'admin_unused'      => $adminUnusedKeys,
                'admin_used'        => $adminUsedKeys,
                'web_purchased'     => $webPurchasedKeys,
                'link4m_free'       => $link4mFreeKeys,
                'device_bound'      => $boundKeysCount,
                'pending_first_use' => $pendingKeysCount,
                'lifetime'          => $lifetimeKeysCount,
                'locked'            => $stats['locked_keys'],
                'expired'           => $stats['expired_keys'],
                'auto_purged_total' => (int)ks_get_setting($ksPdo, 'auto_purge_total_deleted', '0'),
            ],
            'revenue_summary' => [
                'sepay_today_vnd'        => $sepayTodayVnd,
                'sepay_7d_vnd'           => $sepay7dVnd,
                'sepay_30d_vnd'          => $sepay30dVnd,
                'sepay_total_vnd'        => $sepayTotalVnd,
                'key_sales_vnd'          => $keySalesVnd,
                'key_sales_count'        => $keySalesCount,
                'app_sales_vnd'          => $appSalesVnd,
                'app_sales_count'        => $appSalesCount,
                'users_wallet_total_vnd' => $usersWalletTotal,
                'users_new_7d'           => $usersNew7d,
                'users_banned'           => $usersBanned,
            ],
            'daily_7d' => $daily7d,
            'top_products' => [
                'packages' => $topPackages,
                'apps'     => $topApps,
            ],
            'system_summary' => [
                'db_size_bytes'     => $dbSizeBytes,
                'apps_total'        => $appsTotal,
                'apps_paid'         => $appsPaid,
                'apps_key'          => max(0, $appsTotal - $appsPaid),
                'blocked_ips_count' => $blockedIpsCount,
                'verify_valid_24h'  => $verifyValid24h,
                'verify_fail_24h'   => $verifyFail24h,
                'server_time_vn'    => ks_format_vn_time($now),
            ],
        ];

        $logs = $ksPdo->query('SELECT * FROM verify_logs ORDER BY id DESC LIMIT 100')->fetchAll();
        $usersRaw = $ksPdo->query('SELECT id, email, display_name, telegram_handle, bio, avatar_color, balance, terms_accepted, terms_accepted_at, is_banned, created_at, last_login_at FROM users ORDER BY id DESC LIMIT 200')->fetchAll();
        $usersList = array_map('ks_format_user_public', $usersRaw);

        $topupsList = $ksPdo->query(
            'SELECT t.*, u.email AS user_email FROM topup_orders t LEFT JOIN users u ON u.id = t.user_id ORDER BY t.id DESC LIMIT 150'
        )->fetchAll();
        $sepayLogs = $ksPdo->query('SELECT * FROM sepay_transactions ORDER BY id DESC LIMIT 150')->fetchAll();
        $purchasesList = $ksPdo->query(
            'SELECT p.*, u.email AS user_email FROM key_purchases p LEFT JOIN users u ON u.id = p.user_id ORDER BY p.id DESC LIMIT 150'
        )->fetchAll();

        $l4mTok = ks_get_setting($ksPdo, 'link4m_api_token');
        $spKey = ks_get_setting($ksPdo, 'sepay_api_key');
        $spTok = ks_get_setting($ksPdo, 'sepay_api_token');
        $cronKey = ks_get_setting($ksPdo, 'sepay_cron_key');
        if ($cronKey === '') {
            $cronKey = bin2hex(random_bytes(12));
            ks_set_setting($ksPdo, 'sepay_cron_key', $cronKey);
        }
        $cronLastAt = (int)ks_get_setting($ksPdo, 'sepay_cron_last_run_at', '0');

        $secBlocks = $ksPdo->query('SELECT * FROM ip_blocks WHERE blocked_until > ' . $now . ' ORDER BY blocked_until DESC LIMIT 100')->fetchAll();
        $secEvents = $ksPdo->query('SELECT * FROM security_events ORDER BY id DESC LIMIT 40')->fetchAll();

        ks_json_out([
            'ok'                 => true,
            'stats'              => $stats,
            'overview'           => $overview,
            'keys'               => $keys,
            'apps'               => ks_list_apps($ksPdo, false, null, true),
            'packages'           => ks_list_packages($ksPdo, false),
            'users'              => $usersList,
            'topup_orders'       => $topupsList,
            'sepay_transactions' => $sepayLogs,
            'key_purchases'      => $purchasesList,
            'dylib_meta'         => ks_read_dylib_meta(__DIR__),
            'verify_logs'        => $logs,
            'security_blocks'    => $secBlocks,
            'security_events'    => $secEvents,
            'settings'           => [
                'site_name'             => ks_get_setting($ksPdo, 'site_name', 'NEXUS KEY SERVER'),
                'link4m_api_token_set'  => $l4mTok !== '',
                'link4m_api_token_mask' => ks_mask_secret($l4mTok),
                'link4m_api_url'        => ks_get_setting($ksPdo, 'link4m_api_url', 'https://link4m.co/api-shorten/v2?api={token}&url={url}'),
                'free_key_enabled'      => ks_get_setting($ksPdo, 'free_key_enabled', '1') === '1',
                'free_key_hours'        => max(1, (int)ks_get_setting($ksPdo, 'free_key_hours', '24')),
                'free_key_prefix'       => ks_get_setting($ksPdo, 'free_key_prefix', 'FREE'),
                'vip_key_prefix'        => ks_get_setting($ksPdo, 'vip_key_prefix', 'VIP'),
                'min_bypass_seconds'       => max(0, (int)ks_get_setting($ksPdo, 'min_bypass_seconds', '15')),
                'auto_purge_expired_days'  => max(0, (int)ks_get_setting($ksPdo, 'auto_purge_expired_days', '1')),
                'auto_purge_total_deleted' => (int)ks_get_setting($ksPdo, 'auto_purge_total_deleted', '0'),
                'antiddos_max_rpm'         => max(30, min(2000, (int)ks_get_setting($ksPdo, 'antiddos_max_rpm', '180'))),
                'decrypt_key'              => ks_get_setting($ksPdo, 'decrypt_key'),
                'public_api_note'       => ks_get_setting($ksPdo, 'public_api_note'),
                'sepay_bank_code'       => ks_get_setting($ksPdo, 'sepay_bank_code', 'MBBank'),
                'sepay_account_number'  => ks_get_setting($ksPdo, 'sepay_account_number', ''),
                'sepay_account_name'    => ks_get_setting($ksPdo, 'sepay_account_name', ''),
                'sepay_api_key_set'     => $spKey !== '',
                'sepay_api_key_mask'    => ks_mask_secret($spKey),
                'sepay_api_token_set'   => $spTok !== '',
                'sepay_api_token_mask'  => ks_mask_secret($spTok),
                'sepay_api_url'         => ks_get_setting($ksPdo, 'sepay_api_url', 'https://my.sepay.vn/userapi/transactions/list'),
                'sepay_cron_enabled'    => ks_get_setting($ksPdo, 'sepay_cron_enabled', '1') === '1',
                'sepay_cron_interval'   => max(1, min(60, (int)ks_get_setting($ksPdo, 'sepay_cron_interval', '1'))),
                'sepay_cron_key'        => $cronKey,
                'sepay_cron_url'        => ks_base_url() . '/cron1s.php?key=' . rawurlencode($cronKey),
                'sepay_cron_last_run_at'=> $cronLastAt,
                'sepay_cron_last_run_vn'=> ks_format_vn_time($cronLastAt),
                'sepay_cron_last_status'=> ks_get_setting($ksPdo, 'sepay_cron_last_status', ''),
                'sepay_cron_run_count'  => (int)ks_get_setting($ksPdo, 'sepay_cron_run_count', '0'),
                'sepay_memo_prefix'     => ks_get_setting($ksPdo, 'sepay_memo_prefix', 'NEXUS'),
                'sepay_min_amount'      => max(1000, (int)ks_get_setting($ksPdo, 'sepay_min_amount', '10000')),
                'support_gmail'         => ks_get_setting($ksPdo, 'support_gmail', 'support@nexusaivn.site'),
                'support_telegram'      => ks_get_setting($ksPdo, 'support_telegram', 'https://t.me/tuandatz168'),
                'telegram_group_url'    => ks_get_setting($ksPdo, 'telegram_group_url', 'https://t.me/apexchat3'),
                'noel_notice_enabled'   => ks_get_setting($ksPdo, 'noel_notice_enabled', '1') === '1',
                'noel_notice_title'     => ks_get_setting($ksPdo, 'noel_notice_title', 'Chúc Mừng Năm Mới — Xuân Đinh Mùi 2027'),
                'noel_notice_body'      => ks_get_setting($ksPdo, 'noel_notice_body', ''),
                'sepay_webhook_url'     => ks_base_url() . '/sepay_webhook.php',
                'base_url'              => ks_base_url(),
            ],
        ]);

    case 'admin_create_keys':
        ks_require_admin($ksPdo);
        $keyType = (($in['key_type'] ?? 'vip') === 'free') ? 'free' : 'vip';
        $defaultPrefix = $keyType === 'free'
            ? ks_get_setting($ksPdo, 'free_key_prefix', 'FREE')
            : ks_get_setting($ksPdo, 'vip_key_prefix', 'VIP');
        $prefix = ks_clean_prefix((string)($in['prefix'] ?? $defaultPrefix), $defaultPrefix);
        $customKey = trim((string)($in['custom_key'] ?? ''));
        $quantity = $customKey !== '' ? 1 : max(1, min(500, (int)($in['quantity'] ?? 1)));
        $durationHours = max(0, (int)($in['duration_hours'] ?? 24));
        $durationSec = $durationHours * 3600;
        // Strictly enforce 1 Key = 1 Device (auto-bound on first activation)
        $maxDevices = 1;
        $note = mb_substr(trim((string)($in['note'] ?? '')), 0, 120);
        $firstUse = !empty($in['activate_on_first_use']) && $durationSec > 0 ? 1 : 0;

        $now = time();
        $expiresAt = ($durationSec === 0 || $firstUse === 1) ? 0 : ($now + $durationSec);

        $created = [];
        $ksPdo->exec('BEGIN IMMEDIATE');
        try {
            $ins = $ksPdo->prepare('INSERT INTO license_keys(key_code, key_type, created_source, note, hwid, bound_hwids, max_devices, is_locked, lock_reason, duration_seconds, activate_on_first_use, expires_at, owner_fingerprint, source_ip, verify_count, last_verified_at, created_at) VALUES(:kc, :kt, \'admin\', :nt, \'\', \'[]\', :md, 0, \'\', :dur, :fu, :exp, \'\', :ip, 0, 0, :crt)');
            $sel = $ksPdo->prepare('SELECT * FROM license_keys WHERE id = :id LIMIT 1');

            for ($i = 0; $i < $quantity; $i++) {
                $code = $customKey !== '' ? strtoupper($customKey) : ks_generate_key_code($ksPdo, $prefix);
                $ins->execute([
                    ':kc'  => $code,
                    ':kt'  => $keyType,
                    ':nt'  => $note,
                    ':md'  => $maxDevices,
                    ':dur' => $durationSec,
                    ':fu'  => $firstUse,
                    ':exp' => $expiresAt,
                    ':ip'  => ks_client_ip(),
                    ':crt' => $now,
                ]);
                $id = (int)$ksPdo->lastInsertId();
                $sel->execute([':id' => $id]);
                $row = $sel->fetch();
                if ($row !== false) {
                    $created[] = ks_format_key_public($row, false);
                }
            }
            $ksPdo->exec('COMMIT');
        } catch (Throwable $e) {
            if ($ksPdo->inTransaction()) $ksPdo->exec('ROLLBACK');
            $errMsg = str_contains($e->getMessage(), 'UNIQUE') ? 'Mã Key tuỳ chỉnh đã tồn tại trên hệ thống.' : 'Lỗi hệ thống khi tạo Key.';
            ks_json_out(['ok' => false, 'error' => $errMsg], 400);
        }

        ks_json_out([
            'ok'        => true,
            'created'   => count($created),
            'keys'      => $created,
            'keys_text' => implode("\n", array_column($created, 'key_code')),
        ]);

    case 'admin_export_unused_admin_keys':
        ks_require_admin($ksPdo);
        $now = time();
        $keyType = strtolower(trim((string)($in['key_type'] ?? 'all')));
        $durFilter = strtolower(trim((string)($in['duration_filter'] ?? 'all')));
        $search = mb_strtolower(trim((string)($in['search'] ?? '')));
        $limit = max(1, min(5000, (int)($in['limit'] ?? 5000)));

        $where = [
            "created_source = 'admin'",
            "COALESCE(owner_fingerprint, '') = ''",
            'id NOT IN (SELECT key_id FROM key_purchases)',
            'verify_count = 0',
            'last_verified_at = 0',
            "COALESCE(hwid, '') = ''",
            "COALESCE(bound_hwids, '[]') IN ('', '[]')",
            'is_locked = 0',
            '(expires_at = 0 OR expires_at > :now)',
        ];
        $params = [':now' => $now];

        if ($keyType === 'vip' || $keyType === 'free') {
            $where[] = 'key_type = :kt';
            $params[':kt'] = $keyType;
        }
        if ($durFilter === 'pending') {
            $where[] = 'activate_on_first_use = 1 AND expires_at = 0 AND duration_seconds > 0';
        } elseif ($durFilter === 'lifetime') {
            $where[] = 'duration_seconds = 0 AND expires_at = 0';
        } elseif ($durFilter === 'timed') {
            $where[] = 'duration_seconds > 0 AND expires_at > :now2';
            $params[':now2'] = $now;
        }
        if ($search !== '') {
            $where[] = '(LOWER(key_code) LIKE :sq1 OR LOWER(COALESCE(note, \'\')) LIKE :sq2)';
            $params[':sq1'] = '%' . $search . '%';
            $params[':sq2'] = '%' . $search . '%';
        }

        $sql = 'SELECT * FROM license_keys WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC LIMIT ' . $limit;
        $st = $ksPdo->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll();

        $formatted = array_map(fn($r) => ks_format_key_public($r, false), $rows);
        $keysText = implode("\n", array_column($formatted, 'key_code'));

        $csvHandle = fopen('php://temp', 'r+');
        fputcsv($csvHandle, ['key_code', 'key_type', 'duration', 'expires_vn', 'note', 'created_vn']);
        foreach ($formatted as $fk) {
            fputcsv($csvHandle, [
                $fk['key_code'],
                strtoupper((string)$fk['key_type']),
                $fk['duration_label'],
                $fk['expires_vn'],
                $fk['note'],
                $fk['created_vn'],
            ]);
        }
        rewind($csvHandle);
        $csvText = (string)stream_get_contents($csvHandle);
        fclose($csvHandle);

        ks_json_out([
            'ok'        => true,
            'total'     => count($formatted),
            'keys'      => $formatted,
            'keys_text' => $keysText,
            'csv_text'  => $csvText,
        ]);

    case 'admin_lock_key':
        ks_require_admin($ksPdo);
        $id = (int)($in['id'] ?? 0);
        if ($id <= 0) ks_json_out(['ok' => false, 'error' => 'Thiếu ID Key.'], 400);
        $locked = !empty($in['locked']) ? 1 : 0;
        $reason = $locked ? mb_substr(trim((string)($in['reason'] ?? '')), 0, 140) : '';
        $ksPdo->prepare('UPDATE license_keys SET is_locked = :lk, lock_reason = :rs WHERE id = :id')
            ->execute([':lk' => $locked, ':rs' => $reason, ':id' => $id]);
        $st = $ksPdo->prepare('SELECT * FROM license_keys WHERE id = :id LIMIT 1');
        $st->execute([':id' => $id]);
        $row = $st->fetch();
        if ($row === false) ks_json_out(['ok' => false, 'error' => 'Không tìm thấy Key.'], 404);
        ks_json_out(['ok' => true, 'key' => ks_format_key_public($row, false)]);

    case 'admin_reset_device':
    case 'admin_reset_hwid':
        ks_require_admin($ksPdo);
        $id = (int)($in['id'] ?? 0);
        if ($id <= 0) ks_json_out(['ok' => false, 'error' => 'Thiếu ID Key.'], 400);
        $ksPdo->prepare("UPDATE license_keys SET hwid = '', bound_hwids = '[]', max_devices = 1 WHERE id = :id")
            ->execute([':id' => $id]);
        $st = $ksPdo->prepare('SELECT * FROM license_keys WHERE id = :id LIMIT 1');
        $st->execute([':id' => $id]);
        $row = $st->fetch();
        if ($row === false) ks_json_out(['ok' => false, 'error' => 'Không tìm thấy Key.'], 404);
        ks_json_out(['ok' => true, 'key' => ks_format_key_public($row, false)]);

    case 'admin_extend_key':
        ks_require_admin($ksPdo);
        $id = (int)($in['id'] ?? 0);
        if ($id <= 0) ks_json_out(['ok' => false, 'error' => 'Thiếu ID Key.'], 400);
        $st = $ksPdo->prepare('SELECT * FROM license_keys WHERE id = :id LIMIT 1');
        $st->execute([':id' => $id]);
        $row = $st->fetch();
        if ($row === false) ks_json_out(['ok' => false, 'error' => 'Không tìm thấy Key.'], 404);

        if (!empty($in['set_lifetime'])) {
            $ksPdo->prepare('UPDATE license_keys SET duration_seconds = 0, expires_at = 0, activate_on_first_use = 0, max_devices = 1 WHERE id = :id')
                ->execute([':id' => $id]);
        } elseif (isset($in['add_hours'])) {
            $addSec = max(1, (int)$in['add_hours']) * 3600;
            $baseExp = max(time(), (int)$row['expires_at']);
            $newExp = $baseExp + $addSec;
            $newDur = max((int)$row['duration_seconds'], $addSec);
            $ksPdo->prepare('UPDATE license_keys SET expires_at = :exp, duration_seconds = :dur, activate_on_first_use = 0, max_devices = 1 WHERE id = :id')
                ->execute([':exp' => $newExp, ':dur' => $newDur, ':id' => $id]);
        }
        if (isset($in['note'])) {
            $ksPdo->prepare('UPDATE license_keys SET note = :nt WHERE id = :id')
                ->execute([':nt' => mb_substr(trim((string)$in['note']), 0, 120), ':id' => $id]);
        }

        $st->execute([':id' => $id]);
        ks_json_out(['ok' => true, 'key' => ks_format_key_public((array)$st->fetch(), false)]);

    case 'admin_delete_key':
        ks_require_admin($ksPdo);
        $id = (int)($in['id'] ?? 0);
        if ($id <= 0) ks_json_out(['ok' => false, 'error' => 'Thiếu ID Key.'], 400);
        $del = $ksPdo->prepare('DELETE FROM license_keys WHERE id = :id');
        $del->execute([':id' => $id]);
        ks_json_out(['ok' => true, 'deleted' => $del->rowCount()]);

    case 'admin_purge_expired':
        ks_require_admin($ksPdo);
        $del = $ksPdo->prepare('DELETE FROM license_keys WHERE expires_at > 0 AND expires_at <= :now');
        $del->execute([':now' => time()]);
        ks_json_out(['ok' => true, 'deleted' => $del->rowCount()]);

    case 'admin_save_settings':
        ks_require_admin($ksPdo);
        if (isset($in['site_name']) && trim((string)$in['site_name']) !== '') {
            ks_set_setting($ksPdo, 'site_name', mb_substr(trim((string)$in['site_name']), 0, 60));
        }
        if (isset($in['link4m_api_token'])) {
            $tok = trim((string)$in['link4m_api_token']);
            if ($tok !== '' && !str_contains($tok, '••')) {
                ks_set_setting($ksPdo, 'link4m_api_token', $tok);
            }
        }
        if (isset($in['link4m_api_url']) && trim((string)$in['link4m_api_url']) !== '') {
            ks_set_setting($ksPdo, 'link4m_api_url', trim((string)$in['link4m_api_url']));
        }
        if (isset($in['free_key_enabled'])) {
            ks_set_setting($ksPdo, 'free_key_enabled', !empty($in['free_key_enabled']) ? '1' : '0');
        }
        if (isset($in['free_key_hours'])) {
            ks_set_setting($ksPdo, 'free_key_hours', (string)max(1, min(720, (int)$in['free_key_hours'])));
        }
        if (isset($in['free_key_prefix'])) {
            ks_set_setting($ksPdo, 'free_key_prefix', ks_clean_prefix((string)$in['free_key_prefix'], 'FREE'));
        }
        if (isset($in['vip_key_prefix'])) {
            ks_set_setting($ksPdo, 'vip_key_prefix', ks_clean_prefix((string)$in['vip_key_prefix'], 'VIP'));
        }
        if (isset($in['min_bypass_seconds'])) {
            ks_set_setting($ksPdo, 'min_bypass_seconds', (string)max(0, min(180, (int)$in['min_bypass_seconds'])));
        }
        if (isset($in['decrypt_key']) && trim((string)$in['decrypt_key']) !== '') {
            ks_set_setting($ksPdo, 'decrypt_key', mb_substr(trim((string)$in['decrypt_key']), 0, 128));
        }
        if (isset($in['public_api_note'])) {
            ks_set_setting($ksPdo, 'public_api_note', mb_substr(trim((string)$in['public_api_note']), 0, 200));
        }
        if (isset($in['sepay_bank_code']) && trim((string)$in['sepay_bank_code']) !== '') {
            ks_set_setting($ksPdo, 'sepay_bank_code', mb_substr(trim((string)$in['sepay_bank_code']), 0, 40));
        }
        if (isset($in['sepay_account_number'])) {
            ks_set_setting($ksPdo, 'sepay_account_number', mb_substr(preg_replace('/\s+/', '', trim((string)$in['sepay_account_number'])) ?? '', 0, 40));
        }
        if (isset($in['sepay_account_name'])) {
            ks_set_setting($ksPdo, 'sepay_account_name', mb_substr(strtoupper(trim((string)$in['sepay_account_name'])), 0, 80));
        }
        if (isset($in['sepay_api_key'])) {
            $sk = trim((string)$in['sepay_api_key']);
            if ($sk !== '' && !str_contains($sk, '••')) {
                ks_set_setting($ksPdo, 'sepay_api_key', mb_substr($sk, 0, 160));
            }
        }
        if (isset($in['sepay_api_token'])) {
            $st = trim((string)$in['sepay_api_token']);
            if ($st !== '' && !str_contains($st, '••')) {
                ks_set_setting($ksPdo, 'sepay_api_token', mb_substr($st, 0, 260));
            }
        }
        if (isset($in['sepay_api_url']) && trim((string)$in['sepay_api_url']) !== '') {
            ks_set_setting($ksPdo, 'sepay_api_url', mb_substr(trim((string)$in['sepay_api_url']), 0, 240));
        }
        if (isset($in['sepay_cron_enabled'])) {
            ks_set_setting($ksPdo, 'sepay_cron_enabled', !empty($in['sepay_cron_enabled']) ? '1' : '0');
        }
        if (isset($in['sepay_cron_interval'])) {
            ks_set_setting($ksPdo, 'sepay_cron_interval', (string)max(1, min(60, (int)$in['sepay_cron_interval'])));
        }
        if (!empty($in['regenerate_cron_key'])) {
            ks_set_setting($ksPdo, 'sepay_cron_key', bin2hex(random_bytes(12)));
        }
        if (isset($in['sepay_memo_prefix'])) {
            ks_set_setting($ksPdo, 'sepay_memo_prefix', substr(ks_clean_prefix((string)$in['sepay_memo_prefix'], 'NEXUS'), 0, 8));
        }
        if (isset($in['sepay_min_amount'])) {
            ks_set_setting($ksPdo, 'sepay_min_amount', (string)max(1000, min(10000000, (int)$in['sepay_min_amount'])));
        }
        if (isset($in['support_gmail'])) {
            ks_set_setting($ksPdo, 'support_gmail', mb_substr(trim((string)$in['support_gmail']), 0, 120));
        }
        if (isset($in['support_telegram'])) {
            $tg = trim((string)$in['support_telegram']);
            if ($tg !== '' && preg_match('#^t\.me/#i', $tg)) {
                $tg = 'https://' . $tg;
            }
            $safeTg = ks_validate_safe_url($tg);
            if ($safeTg !== '') {
                ks_set_setting($ksPdo, 'support_telegram', $safeTg);
            }
        }
        if (isset($in['telegram_group_url'])) {
            $tgGrp = trim((string)$in['telegram_group_url']);
            if ($tgGrp !== '' && preg_match('#^t\.me/#i', $tgGrp)) {
                $tgGrp = 'https://' . $tgGrp;
            }
            $safeTgGrp = ks_validate_safe_url($tgGrp);
            if ($safeTgGrp !== '') {
                ks_set_setting($ksPdo, 'telegram_group_url', $safeTgGrp);
            }
        }
        if (isset($in['noel_notice_enabled'])) {
            ks_set_setting($ksPdo, 'noel_notice_enabled', !empty($in['noel_notice_enabled']) ? '1' : '0');
        }
        if (isset($in['noel_notice_title'])) {
            ks_set_setting($ksPdo, 'noel_notice_title', mb_substr(trim((string)$in['noel_notice_title']), 0, 120));
        }
        if (isset($in['noel_notice_body'])) {
            ks_set_setting($ksPdo, 'noel_notice_body', mb_substr(trim((string)$in['noel_notice_body']), 0, 600));
        }
        if (isset($in['auto_purge_expired_days'])) {
            ks_set_setting($ksPdo, 'auto_purge_expired_days', (string)max(0, min(365, (int)$in['auto_purge_expired_days'])));
        }
        if (isset($in['antiddos_max_rpm'])) {
            ks_set_setting($ksPdo, 'antiddos_max_rpm', (string)max(30, min(2000, (int)$in['antiddos_max_rpm'])));
        }
        $newAdminTok = null;
        if (!empty($in['new_admin_password'])) {
            $npw = (string)$in['new_admin_password'];
            if (strlen($npw) < 6) {
                ks_json_out(['ok' => false, 'error' => 'Mật khẩu Admin mới phải từ 6 ký tự trở lên.'], 400);
            }
            $newHash = password_hash($npw, PASSWORD_DEFAULT);
            ks_set_setting($ksPdo, 'admin_password_hash', $newHash);
            $newAdminTok = ks_make_admin_token(ks_get_setting($ksPdo, 'app_secret'), $newHash);
            setcookie('ks_admin_token', $newAdminTok, [
                'expires'  => time() + 86400 * 30,
                'path'     => '/',
                'secure'   => ks_is_https(),
                'httponly' => true,
                'samesite' => 'Strict',
            ]);
        }
        $resp = ['ok' => true];
        if ($newAdminTok !== null) {
            $resp['token'] = $newAdminTok;
        }
        ks_json_out($resp);

    case 'admin_unblock_ip':
        ks_require_admin($ksPdo);
        $ip = trim((string)($in['ip'] ?? ''));
        if ($ip === '' || !filter_var($ip, FILTER_VALIDATE_IP)) {
            ks_json_out(['ok' => false, 'error' => 'Địa chỉ IP không hợp lệ.'], 400);
        }
        $ksPdo->prepare('DELETE FROM ip_blocks WHERE ip = :ip')->execute([':ip' => $ip]);
        ks_rate_limit_clear('auth_fail', $ip);
        ks_rate_limit_clear('global', $ip);
        ks_rate_limit_clear('verify', $ip);
        ks_rate_limit_clear('write_pub', $ip);
        ks_log_security_event($ksPdo, $ip, 'ip_unblocked', 'Admin đã gỡ chặn thủ công');
        ks_json_out(['ok' => true, 'ip' => $ip]);

    case 'admin_clear_security_logs':
        ks_require_admin($ksPdo);
        $ksPdo->exec('DELETE FROM security_events');
        $ksPdo->exec('DELETE FROM ip_blocks WHERE blocked_until <= ' . time());
        ks_json_out(['ok' => true]);

    case 'admin_test_link4m':
        ks_require_admin($ksPdo);
        $overrideTok = isset($in['link4m_api_token']) && !str_contains((string)$in['link4m_api_token'], '••') && trim((string)$in['link4m_api_token']) !== ''
            ? trim((string)$in['link4m_api_token'])
            : null;
        $overrideUrl = isset($in['link4m_api_url']) && trim((string)$in['link4m_api_url']) !== ''
            ? trim((string)$in['link4m_api_url'])
            : null;
        $sampleTarget = ks_base_url() . '/?test_link4m=' . time();
        $res = ks_shorten_via_link4m($ksPdo, $sampleTarget, $overrideTok, $overrideUrl);
        ks_json_out($res, $res['ok'] ? 200 : 400);

    case 'admin_clear_logs':
        ks_require_admin($ksPdo);
        $ksPdo->exec('DELETE FROM verify_logs');
        ks_json_out(['ok' => true]);

    case 'admin_save_app':
        ks_require_admin($ksPdo);
        $id = (int)($in['id'] ?? 0);
        $name = mb_substr(trim((string)($in['name'] ?? '')), 0, 80);
        if ($name === '') {
            ks_json_out(['ok' => false, 'error' => 'Vui lòng nhập tên ứng dụng.'], 400);
        }
        $subtitle = mb_substr(trim((string)($in['subtitle'] ?? '')), 0, 100);
        $description = mb_substr(trim((string)($in['description'] ?? '')), 0, 600);
        $platform = mb_substr(trim((string)($in['platform'] ?? 'iOS · IPA')), 0, 40) ?: 'iOS · IPA';
        $version = mb_substr(trim((string)($in['version'] ?? '1.0')), 0, 30) ?: '1.0';
        $badge = mb_substr(trim((string)($in['badge'] ?? 'Dùng chung Key')), 0, 40) ?: 'Dùng chung Key';
        $appMode = (($in['app_mode'] ?? 'key') === 'buy') ? 'buy' : 'key';
        $priceVnd = max(0, min(100000000, (int)($in['price_vnd'] ?? 0)));
        $imageUrl = ks_validate_safe_url((string)($in['image_url'] ?? ''));
        $downloadUrl = ks_validate_safe_url((string)($in['download_url'] ?? ''));
        $getkeyUrl = ks_validate_safe_url((string)($in['getkey_url'] ?? ''));
        $sortOrder = (int)($in['sort_order'] ?? 0);
        $isActive = array_key_exists('is_active', $in) ? (!empty($in['is_active']) ? 1 : 0) : 1;
        $now = time();

        if ($id > 0) {
            $chk = $ksPdo->prepare('SELECT id FROM apps WHERE id = :id LIMIT 1');
            $chk->execute([':id' => $id]);
            if ($chk->fetchColumn() === false) {
                ks_json_out(['ok' => false, 'error' => 'Không tìm thấy ứng dụng.'], 404);
            }
            $upd = $ksPdo->prepare(
                'UPDATE apps SET name = :n, subtitle = :sub, description = :dsc, platform = :pl, version = :ver,
                 image_url = :img, download_url = :dl, getkey_url = :gk, badge = :bd, app_mode = :am, price_vnd = :pr,
                 sort_order = :so, is_active = :act, updated_at = :ut WHERE id = :id'
            );
            $upd->execute([
                ':n'   => $name,
                ':sub' => $subtitle,
                ':dsc' => $description,
                ':pl'  => $platform,
                ':ver' => $version,
                ':img' => $imageUrl,
                ':dl'  => $downloadUrl,
                ':gk'  => $getkeyUrl,
                ':bd'  => $badge,
                ':am'  => $appMode,
                ':pr'  => $priceVnd,
                ':so'  => $sortOrder,
                ':act' => $isActive,
                ':ut'  => $now,
                ':id'  => $id,
            ]);
        } else {
            $ins = $ksPdo->prepare(
                'INSERT INTO apps(name, subtitle, description, platform, version, image_url, download_url, getkey_url, badge, app_mode, price_vnd, sort_order, is_active, created_at, updated_at)
                 VALUES(:n, :sub, :dsc, :pl, :ver, :img, :dl, :gk, :bd, :am, :pr, :so, :act, :ct, :ut)'
            );
            $ins->execute([
                ':n'   => $name,
                ':sub' => $subtitle,
                ':dsc' => $description,
                ':pl'  => $platform,
                ':ver' => $version,
                ':img' => $imageUrl,
                ':dl'  => $downloadUrl,
                ':gk'  => $getkeyUrl,
                ':bd'  => $badge,
                ':am'  => $appMode,
                ':pr'  => $priceVnd,
                ':so'  => $sortOrder,
                ':act' => $isActive,
                ':ct'  => $now,
                ':ut'  => $now,
            ]);
            $id = (int)$ksPdo->lastInsertId();
        }

        $sel = $ksPdo->prepare('SELECT * FROM apps WHERE id = :id LIMIT 1');
        $sel->execute([':id' => $id]);
        ks_json_out(['ok' => true, 'app' => ks_format_app_row((array)$sel->fetch(), false, true)]);

    case 'admin_delete_app':
        ks_require_admin($ksPdo);
        $id = (int)($in['id'] ?? 0);
        if ($id <= 0) ks_json_out(['ok' => false, 'error' => 'Thiếu ID ứng dụng.'], 400);

        $sel = $ksPdo->prepare('SELECT image_url FROM apps WHERE id = :id LIMIT 1');
        $sel->execute([':id' => $id]);
        $oldImg = (string)($sel->fetchColumn() ?: '');

        $del = $ksPdo->prepare('DELETE FROM apps WHERE id = :id');
        $del->execute([':id' => $id]);
        $deleted = $del->rowCount();

        if ($deleted > 0 && preg_match('/^media\.php\?f=([a-f0-9]{24}\.(png|jpe?g|webp|gif))$/i', $oldImg, $mm)) {
            $refChk = $ksPdo->prepare('SELECT COUNT(*) FROM apps WHERE image_url = :img');
            $refChk->execute([':img' => $oldImg]);
            if ((int)$refChk->fetchColumn() === 0) {
                $oldPath = ks_uploads_dir() . '/' . $mm[1];
                if (is_file($oldPath)) @unlink($oldPath);
            }
        }
        ks_json_out(['ok' => true, 'deleted' => $deleted]);

    case 'admin_upload_app_image':
        ks_require_admin($ksPdo);
        $maxBytes = 5 * 1024 * 1024;
        $rawBytes = '';

        if (!empty($_FILES['image']['tmp_name']) && is_uploaded_file($_FILES['image']['tmp_name'])) {
            if ((int)($_FILES['image']['size'] ?? 0) > $maxBytes) {
                ks_json_out(['ok' => false, 'error' => 'Ảnh vượt quá giới hạn 5MB.'], 400);
            }
            $rawBytes = (string)file_get_contents($_FILES['image']['tmp_name']);
        } elseif (!empty($in['image_base64'])) {
            $b64 = trim((string)$in['image_base64']);
            if (preg_match('/^data:image\/[a-zA-Z0-9.+-]+;base64,(.+)$/s', $b64, $dm)) {
                $b64 = $dm[1];
            }
            $decoded = base64_decode($b64, true);
            if ($decoded === false) {
                ks_json_out(['ok' => false, 'error' => 'Dữ liệu ảnh base64 không hợp lệ.'], 400);
            }
            $rawBytes = $decoded;
        } else {
            ks_json_out(['ok' => false, 'error' => 'Vui lòng chọn file ảnh để tải lên.'], 400);
        }

        if ($rawBytes === '' || strlen($rawBytes) > $maxBytes) {
            ks_json_out(['ok' => false, 'error' => 'Dung lượng ảnh không hợp lệ (tối đa 5MB).'], 400);
        }

        $info = @getimagesizefromstring($rawBytes);
        if (!is_array($info) || empty($info['mime'])) {
            ks_json_out(['ok' => false, 'error' => 'File tải lên không phải là ảnh hợp lệ.'], 400);
        }
        $extMap = [
            'image/png'  => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
        ];
        $mime = strtolower((string)$info['mime']);
        if (!isset($extMap[$mime])) {
            ks_json_out(['ok' => false, 'error' => 'Chỉ hỗ trợ ảnh PNG, JPG, WEBP hoặc GIF.'], 400);
        }

        $filename = bin2hex(random_bytes(12)) . '.' . $extMap[$mime];
        $dest = ks_uploads_dir() . '/' . $filename;
        if (file_put_contents($dest, $rawBytes) === false) {
            ks_json_out(['ok' => false, 'error' => 'Không lưu được ảnh trên hosting.'], 500);
        }
        ks_json_out(['ok' => true, 'image_url' => 'media.php?f=' . $filename]);

    case 'admin_save_package':
        ks_require_admin($ksPdo);
        $id = (int)($in['id'] ?? 0);
        $name = mb_substr(trim((string)($in['name'] ?? '')), 0, 80);
        if ($name === '') {
            ks_json_out(['ok' => false, 'error' => 'Vui lòng nhập tên gói Key.'], 400);
        }
        $subtitle = mb_substr(trim((string)($in['subtitle'] ?? '')), 0, 120);
        $durHours = max(0, (int)($in['duration_hours'] ?? 24));
        $priceVnd = max(0, (int)($in['price_vnd'] ?? 0));
        $prefix = ks_clean_prefix((string)($in['prefix'] ?? 'VIP'), 'VIP');
        $badge = mb_substr(trim((string)($in['badge'] ?? '')), 0, 40);
        $highlight = !empty($in['highlight']) ? 1 : 0;
        $sortOrder = (int)($in['sort_order'] ?? 0);
        $isActive = array_key_exists('is_active', $in) ? (!empty($in['is_active']) ? 1 : 0) : 1;
        $now = time();

        if ($id > 0) {
            $chk = $ksPdo->prepare('SELECT id FROM key_packages WHERE id = :id LIMIT 1');
            $chk->execute([':id' => $id]);
            if ($chk->fetchColumn() === false) {
                ks_json_out(['ok' => false, 'error' => 'Không tìm thấy gói Key.'], 404);
            }
            $ksPdo->prepare(
                'UPDATE key_packages SET name = :n, subtitle = :sub, duration_hours = :dur, price_vnd = :pr,
                 prefix = :pfx, badge = :bd, highlight = :hl, sort_order = :so, is_active = :act, updated_at = :ut
                 WHERE id = :id'
            )->execute([
                ':n' => $name, ':sub' => $subtitle, ':dur' => $durHours, ':pr' => $priceVnd,
                ':pfx' => $prefix, ':bd' => $badge, ':hl' => $highlight, ':so' => $sortOrder,
                ':act' => $isActive, ':ut' => $now, ':id' => $id,
            ]);
        } else {
            $ksPdo->prepare(
                'INSERT INTO key_packages(name, subtitle, duration_hours, price_vnd, prefix, badge, highlight, sort_order, is_active, created_at, updated_at)
                 VALUES(:n, :sub, :dur, :pr, :pfx, :bd, :hl, :so, :act, :ct, :ut)'
            )->execute([
                ':n' => $name, ':sub' => $subtitle, ':dur' => $durHours, ':pr' => $priceVnd,
                ':pfx' => $prefix, ':bd' => $badge, ':hl' => $highlight, ':so' => $sortOrder,
                ':act' => $isActive, ':ct' => $now, ':ut' => $now,
            ]);
            $id = (int)$ksPdo->lastInsertId();
        }
        $sel = $ksPdo->prepare('SELECT * FROM key_packages WHERE id = :id LIMIT 1');
        $sel->execute([':id' => $id]);
        ks_json_out(['ok' => true, 'package' => ks_format_package_row((array)$sel->fetch())]);

    case 'admin_delete_package':
        ks_require_admin($ksPdo);
        $id = (int)($in['id'] ?? 0);
        if ($id <= 0) ks_json_out(['ok' => false, 'error' => 'Thiếu ID gói Key.'], 400);
        $del = $ksPdo->prepare('DELETE FROM key_packages WHERE id = :id');
        $del->execute([':id' => $id]);
        ks_json_out(['ok' => true, 'deleted' => $del->rowCount()]);

    case 'admin_adjust_balance':
        ks_require_admin($ksPdo);
        $uid = (int)($in['user_id'] ?? 0);
        $delta = (int)($in['delta'] ?? 0);
        if ($uid <= 0 || $delta === 0) {
            ks_json_out(['ok' => false, 'error' => 'Vui lòng chọn thành viên và nhập số tiền cộng/trừ khác 0.'], 400);
        }
        $ksPdo->exec('BEGIN IMMEDIATE');
        try {
            $st = $ksPdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
            $st->execute([':id' => $uid]);
            $uRow = $st->fetch();
            if ($uRow === false) {
                $ksPdo->exec('ROLLBACK');
                ks_json_out(['ok' => false, 'error' => 'Không tìm thấy thành viên.'], 404);
            }
            $newBal = max(0, (int)$uRow['balance'] + $delta);
            $ksPdo->prepare('UPDATE users SET balance = :b WHERE id = :id')->execute([':b' => $newBal, ':id' => $uid]);
            $note = mb_substr(trim((string)($in['note'] ?? 'Admin điều chỉnh thủ công')), 0, 120);
            if ($delta > 0) {
                $oc = ks_generate_order_code($ksPdo, 'ADM');
                $ksPdo->prepare(
                    "INSERT INTO topup_orders(order_code, user_id, amount_expected, amount_paid, status, bank_gateway, note, created_at, paid_at)
                     VALUES(:oc, :uid, :am, :am, 'paid', 'ADMIN', :nt, :t, :t)"
                )->execute([':oc' => $oc, ':uid' => $uid, ':am' => $delta, ':nt' => $note, ':t' => time()]);
            }
            $ksPdo->exec('COMMIT');
            $uRow['balance'] = $newBal;
            ks_json_out(['ok' => true, 'user' => ks_format_user_public($uRow)]);
        } catch (Throwable $e) {
            if ($ksPdo->inTransaction()) $ksPdo->exec('ROLLBACK');
            ks_json_out(['ok' => false, 'error' => 'Lỗi hệ thống khi điều chỉnh số dư.'], 500);
        }

    case 'admin_approve_topup':
        ks_require_admin($ksPdo);
        $id = (int)($in['id'] ?? 0);
        if ($id <= 0) ks_json_out(['ok' => false, 'error' => 'Thiếu ID đơn nạp.'], 400);
        $ksPdo->exec('BEGIN IMMEDIATE');
        try {
            $st = $ksPdo->prepare('SELECT * FROM topup_orders WHERE id = :id LIMIT 1');
            $st->execute([':id' => $id]);
            $ord = $st->fetch();
            if ($ord === false) {
                $ksPdo->exec('ROLLBACK');
                ks_json_out(['ok' => false, 'error' => 'Không tìm thấy đơn nạp.'], 404);
            }
            if (($ord['status'] ?? '') === 'paid') {
                $ksPdo->exec('COMMIT');
                ks_json_out(['ok' => true, 'already_paid' => true]);
            }
            $amount = max(0, (int)($in['amount'] ?? $ord['amount_expected']));
            $now = time();
            $ksPdo->prepare('UPDATE users SET balance = balance + :am WHERE id = :uid')
                ->execute([':am' => $amount, ':uid' => (int)$ord['user_id']]);
            $ksPdo->prepare("UPDATE topup_orders SET status = 'paid', amount_paid = :ap, bank_gateway = 'MANUAL_ADMIN', paid_at = :t WHERE id = :id")
                ->execute([':ap' => $amount, ':t' => $now, ':id' => $id]);
            $ksPdo->exec('COMMIT');
            ks_json_out(['ok' => true, 'amount_paid' => $amount]);
        } catch (Throwable $e) {
            if ($ksPdo->inTransaction()) $ksPdo->exec('ROLLBACK');
            ks_json_out(['ok' => false, 'error' => 'Lỗi hệ thống khi duyệt đơn nạp.'], 500);
        }

    case 'admin_toggle_user_ban':
        ks_require_admin($ksPdo);
        $uid = (int)($in['user_id'] ?? 0);
        $banned = !empty($in['is_banned']) ? 1 : 0;
        if ($uid <= 0) ks_json_out(['ok' => false, 'error' => 'Thiếu ID thành viên.'], 400);
        $ksPdo->prepare('UPDATE users SET is_banned = :b WHERE id = :id')->execute([':b' => $banned, ':id' => $uid]);
        $st = $ksPdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $st->execute([':id' => $uid]);
        $row = $st->fetch();
        if ($row === false) ks_json_out(['ok' => false, 'error' => 'Không tìm thấy thành viên.'], 404);
        ks_json_out(['ok' => true, 'user' => ks_format_user_public($row)]);

    case 'admin_bulk_extend_keys':
        ks_require_admin($ksPdo);
        $scope = (string)($in['scope'] ?? 'vip_only');
        if (!in_array($scope, ['vip_only', 'all_active'], true)) {
            ks_json_out(['ok' => false, 'error' => 'Phạm vi cộng ngày không hợp lệ (chỉ nhận vip_only hoặc all_active).'], 400);
        }
        $addDays = (float)($in['add_days'] ?? 0);
        $addHours = (int)($in['add_hours'] ?? 0);
        $addSec = $addDays > 0 ? (int)round($addDays * 86400) : ($addHours * 3600);
        if ($addSec < 3600 || $addSec > 3650 * 86400) {
            ks_json_out(['ok' => false, 'error' => 'Thời gian cộng thêm phải từ 1 giờ đến 3650 ngày.'], 400);
        }

        $now = time();
        $updatedVip = 0;
        $updatedFree = 0;
        $ksPdo->exec('BEGIN IMMEDIATE');
        try {
            // 1. Active VIP keys (not locked, not expired, not lifetime)
            $stVipActive = $ksPdo->prepare(
                "UPDATE license_keys
                 SET expires_at = expires_at + :add,
                     duration_seconds = CASE WHEN duration_seconds > 0 THEN duration_seconds + :add ELSE :add END
                 WHERE key_type = 'vip' AND is_locked = 0 AND expires_at > :now"
            );
            $stVipActive->execute([':add' => $addSec, ':now' => $now]);
            $vipActive = $stVipActive->rowCount();

            // 2. Pending first-use VIP keys (not locked, not lifetime)
            $stVipPending = $ksPdo->prepare(
                "UPDATE license_keys
                 SET duration_seconds = duration_seconds + :add
                 WHERE key_type = 'vip' AND is_locked = 0 AND activate_on_first_use = 1 AND expires_at = 0 AND duration_seconds > 0"
            );
            $stVipPending->execute([':add' => $addSec]);
            $vipPending = $stVipPending->rowCount();

            $updatedVip = $vipActive + $vipPending;

            // 3. If scope == all_active, also extend ONLY active (non-expired, non-locked) Free keys
            if ($scope === 'all_active') {
                $stFreeActive = $ksPdo->prepare(
                    "UPDATE license_keys
                     SET expires_at = expires_at + :add,
                         duration_seconds = duration_seconds + :add
                     WHERE key_type = 'free' AND is_locked = 0 AND expires_at > :now"
                );
                $stFreeActive->execute([':add' => $addSec, ':now' => $now]);
                $updatedFree = $stFreeActive->rowCount();
            }

            $ksPdo->exec('COMMIT');
        } catch (Throwable $e) {
            if ($ksPdo->inTransaction()) $ksPdo->exec('ROLLBACK');
            ks_json_out(['ok' => false, 'error' => 'Lỗi hệ thống khi cộng ngày hàng loạt.'], 500);
        }

        ks_json_out([
            'ok'            => true,
            'scope'         => $scope,
            'add_days'      => round($addSec / 86400, 2),
            'add_seconds'   => $addSec,
            'updated_vip'   => $updatedVip,
            'updated_free'  => $updatedFree,
            'updated_total' => $updatedVip + $updatedFree,
        ]);

    case 'admin_run_sepay_cron':
        ks_require_admin($ksPdo);
        $res = ks_sync_sepay_transactions($ksPdo, true);
        $http = (int)($res['http'] ?? 200);
        unset($res['http']);
        ks_json_out($res, $http);

    default:
        ks_json_out(['ok' => false, 'error' => 'Unknown API action'], 404);
}
