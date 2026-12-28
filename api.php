<?php
declare(strict_types=1);

/**
 * Nexus Key Server — Public & Admin REST API Router.
 * Public actions: health, verify, check, start_getkey, my_free_key
 * Admin actions: admin_login, admin_logout, admin_status, admin_dashboard,
 *                admin_create_keys, admin_lock_key, admin_reset_hwid,
 *                admin_extend_key, admin_delete_key, admin_purge_expired,
 *                admin_save_settings, admin_test_link4m, admin_clear_logs
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/core.php';

$action = (string)($_GET['action'] ?? 'health');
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
        $keyCode = (string)($in['key'] ?? $in['key_code'] ?? $in['license'] ?? '');
        $hwid    = (string)($in['hwid'] ?? $in['device_id'] ?? $in['uuid'] ?? '');
        $res = ks_verify_license_key($ksPdo, $keyCode, $hwid, ks_client_ip(), true);
        ks_json_out($res, 200);

    case 'check':
        $keyCode = (string)($in['key'] ?? $in['key_code'] ?? $in['license'] ?? '');
        $hwid    = (string)($in['hwid'] ?? $in['device_id'] ?? $in['uuid'] ?? '');
        $res = ks_check_key_readonly($ksPdo, $keyCode, $hwid);
        ks_json_out($res, 200);

    case 'my_free_key':
        $fp = ks_get_or_set_fingerprint();
        $hwid = (string)($in['hwid'] ?? '');
        $existing = ks_find_active_free_key($ksPdo, $hwid, $fp);
        ks_json_out([
            'ok'  => true,
            'key' => $existing !== null ? ks_format_key_public($existing) : null,
        ]);

    case 'start_getkey':
        $fp = ks_get_or_set_fingerprint();
        $hwid = (string)($in['hwid'] ?? '');
        $res = ks_start_link4m_challenge($ksPdo, $hwid, $fp, ks_client_ip());
        ks_json_out($res, $res['ok'] ? 200 : 400);

    // =========================================================================
    // ADMIN AUTHENTICATION
    // =========================================================================
    case 'admin_status':
        ks_json_out(['ok' => true, 'authenticated' => ks_check_admin($ksPdo)]);

    case 'admin_login':
        $pw = (string)($in['password'] ?? '');
        $hash = ks_get_setting($ksPdo, 'admin_password_hash');
        if ($pw === '' || $hash === '' || !password_verify($pw, $hash)) {
            ks_json_out(['ok' => false, 'error' => 'Mật khẩu Admin không chính xác.'], 401);
        }
        $token = ks_make_admin_token(ks_get_setting($ksPdo, 'app_secret'));
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        setcookie('ks_admin_token', $token, [
            'expires'  => time() + 86400 * 30,
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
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

        $stats = [
            'total_keys'     => (int)$ksPdo->query('SELECT COUNT(*) FROM license_keys')->fetchColumn(),
            'active_keys'    => (int)$ksPdo->query("SELECT COUNT(*) FROM license_keys WHERE is_locked = 0 AND (expires_at = 0 OR expires_at > {$now})")->fetchColumn(),
            'free_keys'      => (int)$ksPdo->query("SELECT COUNT(*) FROM license_keys WHERE key_type = 'free'")->fetchColumn(),
            'vip_keys'       => (int)$ksPdo->query("SELECT COUNT(*) FROM license_keys WHERE key_type = 'vip'")->fetchColumn(),
            'locked_keys'    => (int)$ksPdo->query('SELECT COUNT(*) FROM license_keys WHERE is_locked = 1')->fetchColumn(),
            'expired_keys'   => (int)$ksPdo->query("SELECT COUNT(*) FROM license_keys WHERE expires_at > 0 AND expires_at <= {$now}")->fetchColumn(),
            'total_verifies' => (int)$ksPdo->query('SELECT COUNT(*) FROM verify_logs')->fetchColumn(),
        ];

        $logs = $ksPdo->query('SELECT * FROM verify_logs ORDER BY id DESC LIMIT 100')->fetchAll();
        $l4mTok = ks_get_setting($ksPdo, 'link4m_api_token');

        ks_json_out([
            'ok'          => true,
            'stats'       => $stats,
            'keys'        => $keys,
            'verify_logs' => $logs,
            'settings'    => [
                'site_name'             => ks_get_setting($ksPdo, 'site_name', 'NEXUS KEY SERVER'),
                'link4m_api_token_set'  => $l4mTok !== '',
                'link4m_api_token_mask' => ks_mask_secret($l4mTok),
                'link4m_api_url'        => ks_get_setting($ksPdo, 'link4m_api_url', 'https://link4m.co/api-shorten/v2?api={token}&url={url}'),
                'free_key_enabled'      => ks_get_setting($ksPdo, 'free_key_enabled', '1') === '1',
                'free_key_hours'        => max(1, (int)ks_get_setting($ksPdo, 'free_key_hours', '24')),
                'free_key_prefix'       => ks_get_setting($ksPdo, 'free_key_prefix', 'FREE'),
                'vip_key_prefix'        => ks_get_setting($ksPdo, 'vip_key_prefix', 'VIP'),
                'min_bypass_seconds'    => max(0, (int)ks_get_setting($ksPdo, 'min_bypass_seconds', '15')),
                'decrypt_key'           => ks_get_setting($ksPdo, 'decrypt_key'),
                'public_api_note'       => ks_get_setting($ksPdo, 'public_api_note'),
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
        $quantity = $customKey !== '' ? 1 : max(1, min(100, (int)($in['quantity'] ?? 1)));
        $durationHours = max(0, (int)($in['duration_hours'] ?? 24));
        $durationSec = $durationHours * 3600;
        $maxDevices = max(1, min(50, (int)($in['max_devices'] ?? 1)));
        $hwid = ks_clean_hwid((string)($in['hwid'] ?? ''));
        $note = mb_substr(trim((string)($in['note'] ?? '')), 0, 120);
        $firstUse = !empty($in['activate_on_first_use']) && $durationSec > 0 ? 1 : 0;

        $now = time();
        $expiresAt = ($durationSec === 0 || $firstUse === 1) ? 0 : ($now + $durationSec);
        $boundJson = $hwid !== '' ? json_encode([$hwid]) : '[]';

        $created = [];
        $ksPdo->exec('BEGIN IMMEDIATE');
        try {
            $ins = $ksPdo->prepare('INSERT INTO license_keys(key_code, key_type, note, hwid, bound_hwids, max_devices, is_locked, lock_reason, duration_seconds, activate_on_first_use, expires_at, owner_fingerprint, source_ip, verify_count, last_verified_at, created_at) VALUES(:kc, :kt, :nt, :hw, :bh, :md, 0, \'\', :dur, :fu, :exp, \'\', :ip, 0, 0, :crt)');
            $sel = $ksPdo->prepare('SELECT * FROM license_keys WHERE id = :id LIMIT 1');

            for ($i = 0; $i < $quantity; $i++) {
                $code = $customKey !== '' ? strtoupper($customKey) : ks_generate_key_code($ksPdo, $prefix);
                $ins->execute([
                    ':kc'  => $code,
                    ':kt'  => $keyType,
                    ':nt'  => $note,
                    ':hw'  => $hwid,
                    ':bh'  => $boundJson,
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
            $errMsg = str_contains($e->getMessage(), 'UNIQUE') ? 'Mã Key tuỳ chỉnh đã tồn tại trên hệ thống.' : ('Lỗi tạo Key: ' . $e->getMessage());
            ks_json_out(['ok' => false, 'error' => $errMsg], 400);
        }

        ks_json_out(['ok' => true, 'created' => count($created), 'keys' => $created]);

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

    case 'admin_reset_hwid':
        ks_require_admin($ksPdo);
        $id = (int)($in['id'] ?? 0);
        if ($id <= 0) ks_json_out(['ok' => false, 'error' => 'Thiếu ID Key.'], 400);
        $ksPdo->prepare("UPDATE license_keys SET hwid = '', bound_hwids = '[]' WHERE id = :id")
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
            $ksPdo->prepare('UPDATE license_keys SET duration_seconds = 0, expires_at = 0, activate_on_first_use = 0 WHERE id = :id')
                ->execute([':id' => $id]);
        } elseif (isset($in['add_hours'])) {
            $addSec = max(1, (int)$in['add_hours']) * 3600;
            $baseExp = max(time(), (int)$row['expires_at']);
            $newExp = $baseExp + $addSec;
            $newDur = max((int)$row['duration_seconds'], $addSec);
            $ksPdo->prepare('UPDATE license_keys SET expires_at = :exp, duration_seconds = :dur, activate_on_first_use = 0 WHERE id = :id')
                ->execute([':exp' => $newExp, ':dur' => $newDur, ':id' => $id]);
        }
        if (isset($in['note'])) {
            $ksPdo->prepare('UPDATE license_keys SET note = :nt WHERE id = :id')
                ->execute([':nt' => mb_substr(trim((string)$in['note']), 0, 120), ':id' => $id]);
        }
        if (isset($in['max_devices'])) {
            $ksPdo->prepare('UPDATE license_keys SET max_devices = :md WHERE id = :id')
                ->execute([':md' => max(1, min(50, (int)$in['max_devices'])), ':id' => $id]);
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
        if (!empty($in['new_admin_password'])) {
            $npw = (string)$in['new_admin_password'];
            if (strlen($npw) < 6) {
                ks_json_out(['ok' => false, 'error' => 'Mật khẩu Admin mới phải từ 6 ký tự trở lên.'], 400);
            }
            ks_set_setting($ksPdo, 'admin_password_hash', password_hash($npw, PASSWORD_DEFAULT));
        }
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

    default:
        ks_json_out(['ok' => false, 'error' => 'Unknown API action'], 404);
}
