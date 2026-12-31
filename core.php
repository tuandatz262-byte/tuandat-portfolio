<?php
declare(strict_types=1);

/**
 * Nexus Key Server — Core Database, Auth, Link4m Anti-Bypass & License Verification Engine.
 * Direct HTTP access is strictly denied.
 */

if (realpath(__FILE__) === realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? ''))) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'Forbidden'], JSON_UNESCAPED_UNICODE);
    exit;
}

@ini_set('display_errors', '0');
@ini_set('expose_php', '0');

function ks_is_https(): bool {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443);
}

function ks_send_security_headers(bool $isHtml = false): void {
    if (headers_sent() || PHP_SAPI === 'cli') return;
    @header_remove('X-Powered-By');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    header('X-XSS-Protection: 1; mode=block');
    if (ks_is_https()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
    if ($isHtml) {
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' https: data: blob:; media-src 'self' blob: data:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
    }
}

ks_send_security_headers(false);

$ksDataDir = getenv('KEY_DATA_DIR') ?: (__DIR__ . '/data');
if (!is_dir($ksDataDir)) {
    @mkdir($ksDataDir, 0755, true);
}
if (!is_file($ksDataDir . '/.htaccess')) {
    @file_put_contents($ksDataDir . '/.htaccess', "Options -Indexes\nRequire all denied\n");
}
if (!is_file($ksDataDir . '/index.html')) {
    @file_put_contents($ksDataDir . '/index.html', '');
}

$ksEnvPath = $ksDataDir . '/env.php';
$ksEnv = is_file($ksEnvPath) ? (array)(require $ksEnvPath) : [];

function ks_json_out(array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function ks_read_input(): array {
    $raw = file_get_contents('php://input', false, null, 0, 1048576);
    $json = (is_string($raw) && trim($raw) !== '') ? json_decode($raw, true) : null;
    if (!is_array($json)) {
        $json = [];
    }
    return array_merge($_GET, $_POST, $json);
}

function ks_open_db(string $dataDir, array $env): PDO {
    $pdo = new PDO('sqlite:' . $dataDir . '/keys.sqlite', null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA journal_mode = WAL;');
    $pdo->exec('PRAGMA busy_timeout = 5000;');

    $pdo->exec(<<<'SQL'
        CREATE TABLE IF NOT EXISTS settings (
            key TEXT PRIMARY KEY,
            val TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS license_keys (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            key_code TEXT UNIQUE NOT NULL,
            key_type TEXT NOT NULL DEFAULT 'vip',
            note TEXT NOT NULL DEFAULT '',
            hwid TEXT NOT NULL DEFAULT '',
            bound_hwids TEXT NOT NULL DEFAULT '[]',
            max_devices INTEGER NOT NULL DEFAULT 1,
            is_locked INTEGER NOT NULL DEFAULT 0,
            lock_reason TEXT NOT NULL DEFAULT '',
            duration_seconds INTEGER NOT NULL DEFAULT 86400,
            activate_on_first_use INTEGER NOT NULL DEFAULT 0,
            expires_at INTEGER NOT NULL DEFAULT 0,
            owner_fingerprint TEXT NOT NULL DEFAULT '',
            source_ip TEXT NOT NULL DEFAULT '',
            verify_count INTEGER NOT NULL DEFAULT 0,
            last_verified_at INTEGER NOT NULL DEFAULT 0,
            created_at INTEGER NOT NULL
        );
        CREATE INDEX IF NOT EXISTS idx_keys_code ON license_keys(key_code);
        CREATE INDEX IF NOT EXISTS idx_keys_hwid ON license_keys(hwid);
        CREATE INDEX IF NOT EXISTS idx_keys_fp ON license_keys(owner_fingerprint);
        CREATE INDEX IF NOT EXISTS idx_keys_expires ON license_keys(expires_at);

        CREATE TABLE IF NOT EXISTS getkey_challenges (
            token TEXT PRIMARY KEY,
            sig TEXT NOT NULL,
            hwid TEXT NOT NULL DEFAULT '',
            fingerprint TEXT NOT NULL DEFAULT '',
            source_ip TEXT NOT NULL DEFAULT '',
            short_url TEXT NOT NULL DEFAULT '',
            issued_key TEXT NOT NULL DEFAULT '',
            status TEXT NOT NULL DEFAULT 'pending',
            created_at INTEGER NOT NULL,
            completed_at INTEGER NOT NULL DEFAULT 0
        );
        CREATE INDEX IF NOT EXISTS idx_challenges_fp ON getkey_challenges(fingerprint, created_at);

        CREATE TABLE IF NOT EXISTS verify_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            key_code TEXT NOT NULL,
            hwid TEXT NOT NULL DEFAULT '',
            ip TEXT NOT NULL DEFAULT '',
            result TEXT NOT NULL,
            message TEXT NOT NULL DEFAULT '',
            created_at INTEGER NOT NULL
        );
        CREATE INDEX IF NOT EXISTS idx_verify_logs_time ON verify_logs(id DESC);

        CREATE TABLE IF NOT EXISTS apps (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            subtitle TEXT NOT NULL DEFAULT '',
            description TEXT NOT NULL DEFAULT '',
            platform TEXT NOT NULL DEFAULT 'iOS · IPA',
            version TEXT NOT NULL DEFAULT '1.0',
            image_url TEXT NOT NULL DEFAULT '',
            download_url TEXT NOT NULL DEFAULT '',
            getkey_url TEXT NOT NULL DEFAULT '',
            badge TEXT NOT NULL DEFAULT 'Dùng chung Key',
            sort_order INTEGER NOT NULL DEFAULT 0,
            is_active INTEGER NOT NULL DEFAULT 1,
            created_at INTEGER NOT NULL,
            updated_at INTEGER NOT NULL
        );
        CREATE INDEX IF NOT EXISTS idx_apps_sort ON apps(is_active, sort_order ASC, id DESC);

        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            email TEXT UNIQUE NOT NULL,
            display_name TEXT NOT NULL DEFAULT '',
            password_hash TEXT NOT NULL,
            balance INTEGER NOT NULL DEFAULT 0,
            terms_accepted INTEGER NOT NULL DEFAULT 1,
            terms_accepted_at INTEGER NOT NULL DEFAULT 0,
            is_banned INTEGER NOT NULL DEFAULT 0,
            created_at INTEGER NOT NULL,
            last_login_at INTEGER NOT NULL DEFAULT 0
        );
        CREATE INDEX IF NOT EXISTS idx_users_email ON users(email);

        CREATE TABLE IF NOT EXISTS key_packages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            subtitle TEXT NOT NULL DEFAULT '',
            duration_hours INTEGER NOT NULL DEFAULT 24,
            price_vnd INTEGER NOT NULL DEFAULT 10000,
            prefix TEXT NOT NULL DEFAULT 'VIP',
            badge TEXT NOT NULL DEFAULT '',
            highlight INTEGER NOT NULL DEFAULT 0,
            sort_order INTEGER NOT NULL DEFAULT 0,
            is_active INTEGER NOT NULL DEFAULT 1,
            created_at INTEGER NOT NULL,
            updated_at INTEGER NOT NULL
        );
        CREATE INDEX IF NOT EXISTS idx_pkg_sort ON key_packages(is_active, sort_order ASC, id ASC);

        CREATE TABLE IF NOT EXISTS topup_orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_code TEXT UNIQUE NOT NULL,
            user_id INTEGER NOT NULL,
            amount_expected INTEGER NOT NULL,
            amount_paid INTEGER NOT NULL DEFAULT 0,
            status TEXT NOT NULL DEFAULT 'pending',
            sepay_tx_id TEXT NOT NULL DEFAULT '',
            sepay_ref TEXT NOT NULL DEFAULT '',
            bank_gateway TEXT NOT NULL DEFAULT '',
            note TEXT NOT NULL DEFAULT '',
            created_at INTEGER NOT NULL,
            paid_at INTEGER NOT NULL DEFAULT 0
        );
        CREATE INDEX IF NOT EXISTS idx_topup_user ON topup_orders(user_id, id DESC);
        CREATE INDEX IF NOT EXISTS idx_topup_code ON topup_orders(order_code);

        CREATE TABLE IF NOT EXISTS sepay_transactions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            sepay_tx_id TEXT UNIQUE NOT NULL,
            gateway TEXT NOT NULL DEFAULT '',
            account_number TEXT NOT NULL DEFAULT '',
            transfer_amount INTEGER NOT NULL DEFAULT 0,
            transfer_type TEXT NOT NULL DEFAULT '',
            content TEXT NOT NULL DEFAULT '',
            reference_code TEXT NOT NULL DEFAULT '',
            matched_order_code TEXT NOT NULL DEFAULT '',
            matched_user_id INTEGER NOT NULL DEFAULT 0,
            status TEXT NOT NULL DEFAULT 'unmatched',
            raw_payload TEXT NOT NULL DEFAULT '',
            created_at INTEGER NOT NULL
        );
        CREATE INDEX IF NOT EXISTS idx_sepay_tx_time ON sepay_transactions(id DESC);

        CREATE TABLE IF NOT EXISTS key_purchases (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            package_id INTEGER NOT NULL DEFAULT 0,
            package_name TEXT NOT NULL,
            key_id INTEGER NOT NULL,
            key_code TEXT NOT NULL,
            price_vnd INTEGER NOT NULL,
            duration_hours INTEGER NOT NULL DEFAULT 24,
            created_at INTEGER NOT NULL
        );
        CREATE INDEX IF NOT EXISTS idx_purchases_user ON key_purchases(user_id, id DESC);

        CREATE TABLE IF NOT EXISTS app_purchases (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            app_id INTEGER NOT NULL,
            app_name TEXT NOT NULL,
            price_vnd INTEGER NOT NULL DEFAULT 0,
            download_url TEXT NOT NULL DEFAULT '',
            created_at INTEGER NOT NULL,
            UNIQUE(user_id, app_id)
        );
        CREATE INDEX IF NOT EXISTS idx_app_purchases_user ON app_purchases(user_id, id DESC);

        CREATE TABLE IF NOT EXISTS ip_blocks (
            ip TEXT PRIMARY KEY,
            reason TEXT NOT NULL,
            hits INTEGER NOT NULL DEFAULT 1,
            blocked_until INTEGER NOT NULL,
            created_at INTEGER NOT NULL
        );

        CREATE TABLE IF NOT EXISTS security_events (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ip TEXT NOT NULL,
            action TEXT NOT NULL,
            reason TEXT NOT NULL,
            created_at INTEGER NOT NULL
        );
        CREATE INDEX IF NOT EXISTS idx_security_events_time ON security_events(id DESC);
    SQL);

    // Idempotent column migrations for existing hosting databases
    $appCols = [];
    foreach ($pdo->query('PRAGMA table_info(apps)')->fetchAll() as $col) {
        $appCols[(string)$col['name']] = true;
    }
    if (!isset($appCols['app_mode'])) {
        $pdo->exec("ALTER TABLE apps ADD COLUMN app_mode TEXT NOT NULL DEFAULT 'key'");
    }
    if (!isset($appCols['price_vnd'])) {
        $pdo->exec("ALTER TABLE apps ADD COLUMN price_vnd INTEGER NOT NULL DEFAULT 0");
    }

    $userCols = [];
    foreach ($pdo->query('PRAGMA table_info(users)')->fetchAll() as $col) {
        $userCols[(string)$col['name']] = true;
    }
    if (!isset($userCols['telegram_handle'])) {
        $pdo->exec("ALTER TABLE users ADD COLUMN telegram_handle TEXT NOT NULL DEFAULT ''");
    }
    if (!isset($userCols['bio'])) {
        $pdo->exec("ALTER TABLE users ADD COLUMN bio TEXT NOT NULL DEFAULT ''");
    }
    if (!isset($userCols['avatar_color'])) {
        $pdo->exec("ALTER TABLE users ADD COLUMN avatar_color TEXT NOT NULL DEFAULT '#0067c0'");
    }

    $keyCols = [];
    foreach ($pdo->query('PRAGMA table_info(license_keys)')->fetchAll() as $col) {
        $keyCols[(string)$col['name']] = true;
    }
    if (!isset($keyCols['created_source'])) {
        $pdo->exec("ALTER TABLE license_keys ADD COLUMN created_source TEXT NOT NULL DEFAULT 'admin'");
        $pdo->exec("UPDATE license_keys SET created_source = 'purchase' WHERE owner_fingerprint LIKE 'user:%' OR id IN (SELECT key_id FROM key_purchases)");
        $pdo->exec("UPDATE license_keys SET created_source = 'link4m' WHERE created_source = 'admin' AND COALESCE(owner_fingerprint, '') != ''");
    }
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_keys_source ON license_keys(created_source, is_locked, verify_count)');

    $defaults = [
        'site_name'            => 'NEXUS KEY SERVER',
        'app_secret'           => (string)($env['APP_SECRET'] ?? bin2hex(random_bytes(24))),
        'link4m_api_token'     => (string)($env['LINK4M_API_TOKEN'] ?? ''),
        'link4m_api_url'       => 'https://link4m.co/api-shorten/v2?api={token}&url={url}',
        'free_key_enabled'     => '1',
        'free_key_hours'       => '24',
        'free_key_prefix'      => 'FREE',
        'vip_key_prefix'       => 'VIP',
        'min_bypass_seconds'   => '15',
        'decrypt_key'          => bin2hex(random_bytes(16)),
        'public_api_note'      => 'API Key Server dành riêng cho Quản trị viên — tích hợp xác thực License Key cho mọi ứng dụng.',
        'sepay_bank_code'      => (string)($env['SEPAY_BANK_CODE'] ?? 'MBBank'),
        'sepay_account_number' => (string)($env['SEPAY_ACCOUNT_NUMBER'] ?? ''),
        'sepay_account_name'   => (string)($env['SEPAY_ACCOUNT_NAME'] ?? ''),
        'sepay_api_key'        => (string)($env['SEPAY_API_KEY'] ?? ''),
        'sepay_api_token'      => (string)($env['SEPAY_API_TOKEN'] ?? ''),
        'sepay_api_url'        => 'https://my.sepay.vn/userapi/transactions/list',
        'sepay_cron_enabled'   => '1',
        'sepay_cron_key'       => bin2hex(random_bytes(12)),
        'sepay_cron_interval'  => '1',
        'sepay_cron_last_run_at' => '0',
        'sepay_cron_last_status' => '',
        'sepay_cron_run_count' => '0',
        'sepay_memo_prefix'    => 'NEXUS',
        'sepay_min_amount'     => '10000',
        'support_gmail'            => 'support@nexusaivn.site',
        'support_telegram'         => 'https://t.me/tuandatz168',
        'telegram_group_url'       => 'https://t.me/apexchat3',
        'noel_notice_enabled'      => '1',
        'noel_notice_title'        => 'Chúc Mừng Năm Mới — Xuân Đinh Mùi 2027',
        'noel_notice_body'         => "Chúc Mừng Năm Mới Đinh Mùi 2027 — An Khang Thịnh Vượng!\nTham gia ngay Nhóm Telegram Share Đồ Free để nhận Lì Xì IPA, Tool, Config & Key miễn phí cập nhật mỗi ngày.",
        'auto_purge_expired_days'  => '1',
        'auto_purge_total_deleted' => '0',
        'antiddos_max_rpm'         => '180',
    ];

    $ins = $pdo->prepare('INSERT OR IGNORE INTO settings(key, val) VALUES(:k, :v)');
    foreach ($defaults as $k => $v) {
        $ins->execute([':k' => $k, ':v' => $v]);
    }

    if (!empty($env['LINK4M_API_TOKEN']) && ks_get_setting($pdo, 'link4m_api_token') === '') {
        ks_set_setting($pdo, 'link4m_api_token', (string)$env['LINK4M_API_TOKEN']);
    }
    foreach ([
        'SEPAY_BANK_CODE'      => 'sepay_bank_code',
        'SEPAY_ACCOUNT_NUMBER' => 'sepay_account_number',
        'SEPAY_ACCOUNT_NAME'   => 'sepay_account_name',
        'SEPAY_API_KEY'        => 'sepay_api_key',
        'SEPAY_API_TOKEN'      => 'sepay_api_token',
    ] as $envKey => $setKey) {
        if (!empty($env[$envKey]) && ks_get_setting($pdo, $setKey) === '') {
            ks_set_setting($pdo, $setKey, (string)$env[$envKey]);
        }
    }
    if (ks_get_setting($pdo, 'admin_password_hash') === '') {
        $initPw = (string)($env['ADMIN_PASSWORD'] ?? 'admin@2026');
        ks_set_setting($pdo, 'admin_password_hash', password_hash($initPw, PASSWORD_DEFAULT));
    }

    if (ks_get_setting($pdo, 'seeded_default_apps') === '') {
        $now = time();
        $insApp = $pdo->prepare(
            'INSERT INTO apps(name, subtitle, description, platform, version, image_url, download_url, getkey_url, badge, sort_order, is_active, created_at, updated_at)
             VALUES(:n, :sub, :dsc, :pl, :ver, :img, :dl, :gk, :bd, :so, 1, :ct, :ut)'
        );
        $starters = [
            [
                ':n'   => 'Nexus Patch iOS',
                ':sub' => 'Phiên bản Tết 2027 · Mượt nhẹ',
                ':dsc' => 'Ứng dụng iOS hỗ trợ đăng nhập bằng Key chung toàn hệ thống (1 Key = 1 Thiết bị tự động lưu khi kích hoạt). Admin có thể thay ảnh minh hoạ, đổi link tải và chỉnh mô tả trực tiếp.',
                ':pl'  => 'iOS · IPA',
                ':ver' => '2.0',
                ':img' => '',
                ':dl'  => '',
                ':gk'  => '',
                ':bd'  => 'Dùng chung Key',
                ':so'  => 1,
                ':ct'  => $now,
                ':ut'  => $now,
            ],
            [
                ':n'   => 'Nexus Tool Pro',
                ':sub' => 'Hỗ trợ đa nền tảng · Kiểm tra giờ thực',
                ':dsc' => 'Công cụ dùng chung mã License Key từ Nexus Key Server. Chỉ cần lấy 1 Key Free 24h hoặc Key VIP là kích hoạt mượt mà trên thiết bị đã gắn.',
                ':pl'  => 'iOS / Android',
                ':ver' => '1.5',
                ':img' => '',
                ':dl'  => '',
                ':gk'  => '',
                ':bd'  => 'Dùng chung Key',
                ':so'  => 2,
                ':ct'  => $now,
                ':ut'  => $now,
            ],
        ];
        foreach ($starters as $row) {
            $insApp->execute($row);
        }
        ks_set_setting($pdo, 'seeded_default_apps', '1');
    }

    if (ks_get_setting($pdo, 'seeded_default_packages') === '') {
        $now = time();
        $insPkg = $pdo->prepare(
            'INSERT INTO key_packages(name, subtitle, duration_hours, price_vnd, prefix, badge, highlight, sort_order, is_active, created_at, updated_at)
             VALUES(:n, :sub, :dur, :pr, :pfx, :bd, :hl, :so, 1, :ct, :ut)'
        );
        $pkgs = [
            [':n' => 'Key VIP 1 Ngày',     ':sub' => 'Dùng thử tốc độ cao · 1 Thiết bị',          ':dur' => 24,  ':pr' => 10000,  ':pfx' => 'VIP', ':bd' => '',         ':hl' => 0, ':so' => 1, ':ct' => $now, ':ut' => $now],
            [':n' => 'Key VIP 7 Ngày',     ':sub' => 'Lựa chọn cân bằng · Dùng chung mọi App',    ':dur' => 168, ':pr' => 45000,  ':pfx' => 'VIP', ':bd' => 'Phổ biến', ':hl' => 1, ':so' => 2, ':ct' => $now, ':ut' => $now],
            [':n' => 'Key VIP 30 Ngày',    ':sub' => 'Tiết kiệm nhất mỗi ngày · Hỗ trợ ưu tiên',  ':dur' => 720, ':pr' => 120000, ':pfx' => 'VIP', ':bd' => 'Tiết kiệm',':hl' => 0, ':so' => 3, ':ct' => $now, ':ut' => $now],
            [':n' => 'Key VIP Vĩnh Viễn',  ':sub' => 'Thanh toán 1 lần · Sử dụng trọn đời',       ':dur' => 0,   ':pr' => 350000, ':pfx' => 'VIP', ':bd' => 'Tết 2027', ':hl' => 0, ':so' => 4, ':ct' => $now, ':ut' => $now],
        ];
        foreach ($pkgs as $p) {
            $insPkg->execute($p);
        }
        ks_set_setting($pdo, 'seeded_default_packages', '1');
    }

    if (ks_get_setting($pdo, 'migrated_tet_2027') === '') {
        if (ks_get_setting($pdo, 'noel_notice_title') === 'Thông Báo Giáng Sinh 2026') {
            ks_set_setting($pdo, 'noel_notice_title', 'Chúc Mừng Năm Mới — Xuân Đinh Mùi 2027');
        }
        if (str_contains(ks_get_setting($pdo, 'noel_notice_body'), 'Chào mừng bạn đến với hệ thống Key tự động!')) {
            ks_set_setting(
                $pdo,
                'noel_notice_body',
                "Chúc Mừng Năm Mới Đinh Mùi 2027 — An Khang Thịnh Vượng!\nTham gia ngay Nhóm Telegram Share Đồ Free để nhận Lì Xì IPA, Tool, Config & Key miễn phí cập nhật mỗi ngày."
            );
        }
        $pdo->exec("UPDATE key_packages SET badge = 'Tết 2027' WHERE badge = 'Noel Special'");
        ks_set_setting($pdo, 'migrated_tet_2027', '1');
    }

    return $pdo;
}

function ks_uploads_dir(): string {
    $dir = ($GLOBALS['ksDataDir'] ?? (__DIR__ . '/data')) . '/uploads';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    if (!is_file($dir . '/.htaccess')) {
        @file_put_contents($dir . '/.htaccess', "Options -Indexes\nRequire all denied\n");
    }
    if (!is_file($dir . '/index.html')) {
        @file_put_contents($dir . '/index.html', '');
    }
    return $dir;
}

function ks_validate_safe_url(string $url): string {
    $u = trim($url);
    if ($u === '') return '';
    if (preg_match('/^(javascript|data|vbscript):/i', $u)) return '';
    if (preg_match('#^https?://#i', $u)) return mb_substr($u, 0, 500);
    if (preg_match('#^media\.php\?f=[a-f0-9]{24}\.(png|jpe?g|webp|gif)$#i', $u)) return $u;
    if (str_starts_with($u, '#') || str_starts_with($u, '/')) return mb_substr($u, 0, 300);
    return '';
}

function ks_format_app_row(array $row, bool $isOwned = false, bool $isAdmin = false): array {
    $appMode = (($row['app_mode'] ?? 'key') === 'buy') ? 'buy' : 'key';
    $priceVnd = max(0, (int)($row['price_vnd'] ?? 0));
    $downloadUnlocked = $isAdmin || $appMode !== 'buy' || $isOwned;
    return [
        'id'                => (int)($row['id'] ?? 0),
        'name'              => (string)($row['name'] ?? ''),
        'subtitle'          => (string)($row['subtitle'] ?? ''),
        'description'       => (string)($row['description'] ?? ''),
        'platform'          => (string)($row['platform'] ?? 'iOS · IPA'),
        'version'           => (string)($row['version'] ?? '1.0'),
        'image_url'         => (string)($row['image_url'] ?? ''),
        'download_url'      => $downloadUnlocked ? (string)($row['download_url'] ?? '') : '',
        'getkey_url'        => (string)($row['getkey_url'] ?? ''),
        'badge'             => (string)($row['badge'] ?? 'Dùng chung Key'),
        'app_mode'          => $appMode,
        'price_vnd'         => $priceVnd,
        'price_label'       => ks_format_vnd($priceVnd),
        'is_owned'          => $isOwned,
        'download_unlocked' => $downloadUnlocked,
        'sort_order'        => (int)($row['sort_order'] ?? 0),
        'is_active'         => !empty($row['is_active']),
        'created_at'        => (int)($row['created_at'] ?? 0),
        'updated_at'        => (int)($row['updated_at'] ?? 0),
    ];
}

function ks_list_apps(PDO $pdo, bool $onlyActive = true, ?int $viewerUserId = null, bool $isAdmin = false): array {
    $sql = $onlyActive
        ? 'SELECT * FROM apps WHERE is_active = 1 ORDER BY sort_order ASC, id DESC'
        : 'SELECT * FROM apps ORDER BY sort_order ASC, id DESC';
    $rows = $pdo->query($sql)->fetchAll();
    $ownedMap = [];
    if ($viewerUserId !== null && $viewerUserId > 0) {
        $st = $pdo->prepare('SELECT app_id FROM app_purchases WHERE user_id = :uid');
        $st->execute([':uid' => $viewerUserId]);
        foreach ($st->fetchAll() as $own) {
            $ownedMap[(int)$own['app_id']] = true;
        }
    }
    return array_map(
        fn(array $r): array => ks_format_app_row($r, isset($ownedMap[(int)($r['id'] ?? 0)]), $isAdmin),
        $rows
    );
}

function ks_read_dylib_meta(string $rootDir): ?array {
    $metaPath = rtrim($rootDir, '/\\') . '/downloads/dylib_meta.json';
    if (!is_file($metaPath)) return null;
    $decoded = json_decode((string)file_get_contents($metaPath), true);
    return is_array($decoded) ? $decoded : null;
}

function ks_get_setting(PDO $pdo, string $key, string $default = ''): string {
    $st = $pdo->prepare('SELECT val FROM settings WHERE key = :k LIMIT 1');
    $st->execute([':k' => $key]);
    $row = $st->fetch();
    return $row !== false ? (string)$row['val'] : $default;
}

function ks_set_setting(PDO $pdo, string $key, string $val): void {
    $st = $pdo->prepare('INSERT INTO settings(key, val) VALUES(:k, :v) ON CONFLICT(key) DO UPDATE SET val = excluded.val');
    $st->execute([':k' => $key, ':v' => $val]);
}

function ks_base_url(): string {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443);
    $scheme = $https ? 'https' : 'http';
    $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
    $scriptDir = str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/')));
    $scriptDir = rtrim($scriptDir, '/');
    return $scheme . '://' . $host . ($scriptDir === '' || $scriptDir === '.' ? '' : $scriptDir);
}

function ks_client_ip(): string {
    // Only trust CF-Connecting-IP when request clearly passes through Cloudflare (CF-Ray present)
    if (!empty($_SERVER['HTTP_CF_RAY']) && !empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        $cfIp = trim((string)$_SERVER['HTTP_CF_CONNECTING_IP']);
        if (filter_var($cfIp, FILTER_VALIDATE_IP)) {
            return $cfIp;
        }
    }
    $remote = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
    if (filter_var($remote, FILTER_VALIDATE_IP)) {
        return $remote;
    }
    return '0.0.0.0';
}

function ks_get_or_set_fingerprint(): string {
    $existing = (string)($_COOKIE['ks_fp'] ?? '');
    if (preg_match('/^[a-f0-9]{32}$/', $existing)) {
        return $existing;
    }
    $fp = bin2hex(random_bytes(16));
    if (!headers_sent()) {
        setcookie('ks_fp', $fp, [
            'expires'  => time() + 86400 * 30,
            'path'     => '/',
            'secure'   => ks_is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    $_COOKIE['ks_fp'] = $fp;
    return $fp;
}

function ks_pw_digest(string $pwHash): string {
    return substr(hash('sha256', $pwHash), 0, 12);
}

function ks_make_admin_token(string $secret, string $pwHash = ''): string {
    $exp = time() + 86400 * 30;
    $pvd = ks_pw_digest($pwHash);
    $payload = 'admin|' . $exp . '|' . $pvd;
    $sig = hash_hmac('sha256', $payload, $secret);
    return base64_encode($payload . '|' . $sig);
}

function ks_extract_admin_token(): string {
    $hdr = (string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if (preg_match('/Bearer\s+(\S+)/i', $hdr, $m)) {
        return trim($m[1]);
    }
    if (!empty($_COOKIE['ks_admin_token'])) {
        return (string)$_COOKIE['ks_admin_token'];
    }
    return '';
}

function ks_check_admin(PDO $pdo): bool {
    $tok = ks_extract_admin_token();
    if ($tok === '') return false;
    $decoded = base64_decode($tok, true);
    if (!is_string($decoded)) return false;
    $parts = explode('|', $decoded);
    if (count($parts) !== 4 || $parts[0] !== 'admin') return false;
    $exp = (int)$parts[1];
    $pvd = (string)$parts[2];
    $sig = (string)$parts[3];
    if ($exp < time()) return false;
    $curHash = ks_get_setting($pdo, 'admin_password_hash');
    if (!hash_equals(ks_pw_digest($curHash), $pvd)) return false;
    $expected = hash_hmac('sha256', 'admin|' . $exp . '|' . $pvd, ks_get_setting($pdo, 'app_secret'));
    return hash_equals($expected, $sig);
}

function ks_require_admin(PDO $pdo): void {
    if (!ks_check_admin($pdo)) {
        ks_json_out(['ok' => false, 'error' => 'Phiên đăng nhập Admin không hợp lệ hoặc đã hết hạn.'], 401);
    }
}

function ks_clean_hwid(string $hwid): string {
    $h = trim($hwid);
    if ($h === '') return '';
    return mb_substr(preg_replace('/[^\w.\-:@]/u', '', $h) ?? $h, 0, 96);
}

function ks_clean_prefix(string $prefix, string $fallback = 'KEY'): string {
    $p = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim($prefix)) ?? '');
    return $p !== '' ? substr($p, 0, 12) : $fallback;
}

function ks_generate_key_code(PDO $pdo, string $prefix = 'VIP'): string {
    $pfx = ks_clean_prefix($prefix, 'KEY');
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $maxIdx = strlen($alphabet) - 1;
    $chk = $pdo->prepare('SELECT 1 FROM license_keys WHERE key_code = :k LIMIT 1');

    for ($attempt = 0; $attempt < 20; $attempt++) {
        $seg1 = '';
        $seg2 = '';
        for ($i = 0; $i < 4; $i++) {
            $seg1 .= $alphabet[random_int(0, $maxIdx)];
            $seg2 .= $alphabet[random_int(0, $maxIdx)];
        }
        $code = "{$pfx}-{$seg1}-{$seg2}";
        $chk->execute([':k' => $code]);
        if ($chk->fetchColumn() === false) {
            return $code;
        }
    }
    return $pfx . '-' . strtoupper(bin2hex(random_bytes(5)));
}

function ks_mask_secret(string $secret): string {
    $s = trim($secret);
    if ($s === '') return '';
    $len = strlen($s);
    if ($len <= 8) return str_repeat('•', $len);
    return substr($s, 0, 4) . str_repeat('•', min(12, $len - 8)) . substr($s, -4);
}

function ks_format_duration_vn(int $seconds): string {
    if ($seconds <= 0) return 'Vĩnh viễn';
    if ($seconds >= 86400) {
        $d = intdiv($seconds, 86400);
        $h = intdiv($seconds % 86400, 3600);
        return $h > 0 ? "{$d} ngày {$h} giờ" : "{$d} ngày";
    }
    if ($seconds >= 3600) {
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        return $m > 0 ? "{$h} giờ {$m} phút" : "{$h} giờ";
    }
    return max(1, intdiv($seconds, 60)) . ' phút';
}

function ks_format_vn_time(int $ts): string {
    return $ts > 0 ? gmdate('d/m/Y H:i:s', $ts + 7 * 3600) : '';
}

function ks_format_remaining_parts(int $seconds, bool $isLifetime = false, bool $isPending = false): array {
    if ($isLifetime || $seconds < 0) {
        return ['days' => -1, 'hours' => 0, 'minutes' => 0, 'seconds' => 0, 'human' => 'Vĩnh viễn'];
    }
    if ($seconds <= 0) {
        return ['days' => 0, 'hours' => 0, 'minutes' => 0, 'seconds' => 0, 'human' => 'Đã hết hạn'];
    }
    $days = intdiv($seconds, 86400);
    $hours = intdiv($seconds % 86400, 3600);
    $minutes = intdiv($seconds % 3600, 60);
    $secs = $seconds % 60;

    if ($days > 0) {
        $human = "{$days} ngày {$hours} giờ {$minutes} phút";
    } elseif ($hours > 0) {
        $human = "{$hours} giờ {$minutes} phút {$secs} giây";
    } elseif ($minutes > 0) {
        $human = "{$minutes} phút {$secs} giây";
    } else {
        $human = "{$secs} giây";
    }
    if ($isPending) {
        $human .= ' (chưa kích hoạt)';
    }

    return ['days' => $days, 'hours' => $hours, 'minutes' => $minutes, 'seconds' => $secs, 'human' => $human];
}

function ks_resolve_device_id(string $rawDeviceId, string $ip): string {
    $clean = ks_clean_hwid($rawDeviceId);
    if ($clean !== '') {
        return $clean;
    }
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? 'client');
    return 'DEV-' . strtoupper(substr(hash('sha256', $ip . '|' . $ua), 0, 16));
}

function ks_format_key_public(array $row, bool $includeSecret = false, string $decryptKey = ''): array {
    $now = time();
    $exp = (int)($row['expires_at'] ?? 0);
    $dur = (int)($row['duration_seconds'] ?? 0);
    $locked = !empty($row['is_locked']);
    $firstUse = !empty($row['activate_on_first_use']);
    $isLifetime = ($dur === 0 && $exp === 0);
    $remaining = $isLifetime ? -1 : ($exp > 0 ? max(0, $exp - $now) : $dur);

    $hwids = json_decode((string)($row['bound_hwids'] ?? '[]'), true);
    if (!is_array($hwids)) $hwids = [];
    if (!$hwids && trim((string)($row['hwid'] ?? '')) !== '') {
        $hwids = [trim((string)$row['hwid'])];
    }
    $deviceBound = count($hwids) > 0;
    $primaryDev = $hwids[0] ?? '';

    $state = 'active';
    if ($locked) {
        $state = 'locked';
    } elseif ($exp > 0 && $exp <= $now) {
        $state = 'expired';
    } elseif ($firstUse && $exp === 0) {
        $state = 'pending';
    }

    $isPending = ($state === 'pending');
    $remParts = ks_format_remaining_parts($remaining, $isLifetime, $isPending);

    $rawSrc = strtolower(trim((string)($row['created_source'] ?? '')));
    if (in_array($rawSrc, ['admin', 'purchase', 'link4m'], true)) {
        $source = $rawSrc;
    } else {
        $fp = (string)($row['owner_fingerprint'] ?? '');
        $source = str_starts_with($fp, 'user:') ? 'purchase' : ($fp !== '' ? 'link4m' : 'admin');
    }
    $sourceLabel = $source === 'purchase' ? 'Web bán VIP' : ($source === 'link4m' ? 'Link4m Free' : 'Admin tạo');
    $isUsed = ((int)($row['verify_count'] ?? 0) > 0) || ((int)($row['last_verified_at'] ?? 0) > 0) || $deviceBound;

    $out = [
        'id'                    => (int)($row['id'] ?? 0),
        'key_code'              => (string)($row['key_code'] ?? ''),
        'key_type'              => (string)($row['key_type'] ?? 'vip'),
        'created_source'        => $source,
        'source_label'          => $sourceLabel,
        'is_used'               => $isUsed,
        'note'                  => (string)($row['note'] ?? ''),
        'state'                 => $state,
        'is_valid'              => ($state === 'active' || $state === 'pending'),
        'is_expired'            => ($state === 'expired'),
        'is_locked'             => $locked,
        'lock_reason'           => (string)($row['lock_reason'] ?? ''),
        'is_lifetime'           => $isLifetime,
        'activate_on_first_use' => $firstUse,
        'duration_seconds'      => $dur,
        'duration_label'        => ks_format_duration_vn($dur),
        'server_time'           => $now,
        'server_time_iso'       => gmdate('Y-m-d\TH:i:s\Z', $now),
        'server_time_vn'        => ks_format_vn_time($now),
        'expires_at'            => $exp,
        'expires_iso'           => $exp > 0 ? gmdate('Y-m-d\TH:i:s\Z', $exp) : '',
        'expires_vn'            => $isLifetime ? 'Vĩnh viễn' : ($exp > 0 ? ks_format_vn_time($exp) : 'Chưa kích hoạt'),
        'remaining_seconds'     => $remaining,
        'remaining_human'       => $remParts['human'],
        'remaining'             => [
            'days'    => $remParts['days'],
            'hours'   => $remParts['hours'],
            'minutes' => $remParts['minutes'],
            'seconds' => $remParts['seconds'],
        ],
        'device_bound'          => $deviceBound,
        'device_id'             => $primaryDev,
        'device_status'         => $deviceBound ? 'Đã khoá 1/1 thiết bị' : 'Chưa gắn thiết bị',
        'max_devices'           => 1,
        'bound_devices'         => count($hwids),
        'bound_hwids'           => $hwids,
        'hwid'                  => $primaryDev,
        'verify_count'          => (int)($row['verify_count'] ?? 0),
        'last_verified_at'      => (int)($row['last_verified_at'] ?? 0),
        'created_at'            => (int)($row['created_at'] ?? 0),
        'created_vn'            => ks_format_vn_time((int)($row['created_at'] ?? 0)),
    ];
    if ($includeSecret && $decryptKey !== '') {
        $out['decrypt_key'] = $decryptKey;
    }
    return $out;
}

function ks_call_shorten_url(string $reqUrl): array {
    $ch = curl_init($reqUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_HTTPHEADER     => ['Accept: application/json, text/plain;q=0.9', 'User-Agent: NexusKeyServer/1.0'],
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['raw' => is_string($raw) ? trim($raw) : '', 'err' => $err, 'code' => $code];
}

function ks_parse_shortened_url(string $raw): array {
    if ($raw === '') {
        return ['ok' => false, 'error' => 'Link4m trả về phản hồi rỗng.'];
    }
    if (preg_match('#^https?://\S+$#i', $raw)) {
        return ['ok' => true, 'short_url' => $raw];
    }
    $json = json_decode($raw, true);
    if (is_array($json)) {
        if (isset($json['status']) && in_array(strtolower((string)$json['status']), ['error', 'fail', 'failed'], true)) {
            return ['ok' => false, 'error' => (string)($json['message'] ?? $json['msg'] ?? 'Link4m từ chối yêu cầu.')];
        }
        foreach (['shortenedUrl', 'short_url', 'shortlink', 'shortLink', 'url'] as $k) {
            if (!empty($json[$k]) && is_string($json[$k]) && preg_match('#^https?://#i', $json[$k])) {
                return ['ok' => true, 'short_url' => trim($json[$k])];
            }
        }
        if (!empty($json['data']['url']) && is_string($json['data']['url']) && preg_match('#^https?://#i', $json['data']['url'])) {
            return ['ok' => true, 'short_url' => trim($json['data']['url'])];
        }
        $msg = (string)($json['message'] ?? $json['msg'] ?? 'Không tìm thấy shortenedUrl trong phản hồi Link4m.');
        return ['ok' => false, 'error' => $msg];
    }
    return ['ok' => false, 'error' => 'Phản hồi Link4m không hợp lệ: ' . mb_substr($raw, 0, 140)];
}

function ks_build_shorten_endpoint(string $template, string $token, string $targetUrl): string {
    $tpl = trim($template);
    if ($tpl === '') {
        $tpl = 'https://link4m.co/api-shorten/v2?api={token}&url={url}';
    }
    if (str_contains($tpl, '{token}') || str_contains($tpl, '{url}')) {
        return str_replace(['{token}', '{url}'], [rawurlencode($token), rawurlencode($targetUrl)], $tpl);
    }
    if (str_ends_with($tpl, 'url=')) {
        return $tpl . rawurlencode($targetUrl);
    }
    $sep = str_contains($tpl, '?') ? '&' : '?';
    return $tpl . $sep . 'api=' . rawurlencode($token) . '&url=' . rawurlencode($targetUrl);
}

function ks_shorten_via_link4m(PDO $pdo, string $targetUrl, ?string $overrideToken = null, ?string $overrideApiUrl = null): array {
    $token = trim($overrideToken !== null ? $overrideToken : ks_get_setting($pdo, 'link4m_api_token'));
    $apiUrl = trim($overrideApiUrl !== null ? $overrideApiUrl : ks_get_setting($pdo, 'link4m_api_url'));

    if ($token === '') {
        return ['ok' => false, 'error' => 'Chưa cấu hình API Token Link4m. Vui lòng vào trang Admin để thêm Token.'];
    }

    $reqUrl = ks_build_shorten_endpoint($apiUrl, $token, $targetUrl);
    $resp = ks_call_shorten_url($reqUrl);

    // Retry once with link4m.com mirror if primary link4m.co encounters a network/DNS failure
    if ($resp['code'] === 0 && str_contains($reqUrl, 'link4m.co/')) {
        $mirrorUrl = str_replace('link4m.co/', 'link4m.com/', $reqUrl);
        $resp = ks_call_shorten_url($mirrorUrl);
    }

    if ($resp['code'] === 0) {
        return ['ok' => false, 'error' => 'Không kết nối được tới Link4m: ' . ($resp['err'] ?: 'Timeout')];
    }
    if ($resp['code'] < 200 || $resp['code'] >= 300) {
        return ['ok' => false, 'error' => 'Link4m trả về HTTP ' . $resp['code'] . ': ' . mb_substr($resp['raw'], 0, 140)];
    }

    return ks_parse_shortened_url($resp['raw']);
}

function ks_find_active_free_key(PDO $pdo, string $hwid, string $fingerprint): ?array {
    $now = time();
    $cleanHwid = ks_clean_hwid($hwid);
    if ($cleanHwid !== '') {
        $st = $pdo->prepare("SELECT * FROM license_keys WHERE key_type = 'free' AND is_locked = 0 AND (expires_at = 0 OR expires_at > :now) AND (hwid = :h OR bound_hwids LIKE :hl) ORDER BY id DESC LIMIT 1");
        $st->execute([':now' => $now, ':h' => $cleanHwid, ':hl' => '%"' . $cleanHwid . '"%']);
        $row = $st->fetch();
        if ($row !== false) return $row;
    }
    if ($fingerprint !== '') {
        $st = $pdo->prepare("SELECT * FROM license_keys WHERE key_type = 'free' AND is_locked = 0 AND (expires_at = 0 OR expires_at > :now) AND owner_fingerprint = :fp ORDER BY id DESC LIMIT 1");
        $st->execute([':now' => $now, ':fp' => $fingerprint]);
        $row = $st->fetch();
        if ($row !== false) return $row;
    }
    return null;
}

function ks_start_link4m_challenge(PDO $pdo, string $hwid = '', string $fingerprint = '', string $ip = ''): array {
    if (ks_get_setting($pdo, 'free_key_enabled', '1') !== '1') {
        return ['ok' => false, 'error' => 'Hệ thống cấp Key Free tạm thời đang bảo trì.'];
    }
    $cleanHwid = '';

    // Return existing active 24h free key immediately if still valid
    $existing = ks_find_active_free_key($pdo, $cleanHwid, $fingerprint);
    if ($existing !== null) {
        return [
            'ok'              => true,
            'already_has_key' => true,
            'key'             => ks_format_key_public($existing),
        ];
    }

    $pdo->exec('DELETE FROM getkey_challenges WHERE created_at < ' . (time() - 86400));

    $token = bin2hex(random_bytes(16));
    $secret = ks_get_setting($pdo, 'app_secret');
    $sig = hash_hmac('sha256', "link4m|{$token}|{$cleanHwid}", $secret);
    $callbackUrl = ks_base_url() . '/index.php?step=verify&token=' . rawurlencode($token) . '&sig=' . rawurlencode($sig);

    $short = ks_shorten_via_link4m($pdo, $callbackUrl);
    if (!$short['ok']) {
        return ['ok' => false, 'error' => $short['error']];
    }

    $ins = $pdo->prepare("INSERT INTO getkey_challenges(token, sig, hwid, fingerprint, source_ip, short_url, issued_key, status, created_at, completed_at) VALUES(:tk, :sg, :hw, :fp, :ip, :su, '', 'pending', :t, 0)");
    $ins->execute([
        ':tk' => $token,
        ':sg' => $sig,
        ':hw' => $cleanHwid,
        ':fp' => $fingerprint,
        ':ip' => $ip,
        ':su' => $short['short_url'],
        ':t'  => time(),
    ]);

    return [
        'ok'              => true,
        'already_has_key' => false,
        'short_url'       => $short['short_url'],
        'token'           => $token,
        'min_wait'        => max(0, (int)ks_get_setting($pdo, 'min_bypass_seconds', '15')),
        'free_hours'      => max(1, (int)ks_get_setting($pdo, 'free_key_hours', '24')),
    ];
}

function ks_complete_link4m_challenge(PDO $pdo, string $token, string $sig, string $fingerprint, string $ip): array {
    $token = trim($token);
    $sig = trim($sig);
    if (!preg_match('/^[a-f0-9]{32}$/', $token) || !preg_match('/^[a-f0-9]{64}$/', $sig)) {
        return ['ok' => false, 'code' => 'invalid_link', 'error' => 'Liên kết xác thực Link4m không hợp lệ. Vui lòng tạo lại link mới.'];
    }

    $st = $pdo->prepare('SELECT * FROM getkey_challenges WHERE token = :tk LIMIT 1');
    $st->execute([':tk' => $token]);
    $ch = $st->fetch();
    if ($ch === false) {
        return ['ok' => false, 'code' => 'not_found', 'error' => 'Phiên vượt link không tồn tại hoặc đã hết hạn. Vui lòng bấm Lấy Key lại.'];
    }

    $secret = ks_get_setting($pdo, 'app_secret');
    $expectedSig = hash_hmac('sha256', "link4m|{$ch['token']}|{$ch['hwid']}", $secret);
    if (!hash_equals($expectedSig, $sig) || !hash_equals((string)$ch['sig'], $sig)) {
        return ['ok' => false, 'code' => 'bad_sig', 'error' => 'Chữ ký bảo mật không khớp (nghi vấn giả mạo link).'];
    }

    // Idempotent reload: return the already-issued key
    if (($ch['status'] ?? '') === 'completed' && !empty($ch['issued_key'])) {
        $kst = $pdo->prepare('SELECT * FROM license_keys WHERE key_code = :k LIMIT 1');
        $kst->execute([':k' => (string)$ch['issued_key']]);
        $existingKey = $kst->fetch();
        if ($existingKey !== false) {
            return ['ok' => true, 'reused' => true, 'key' => ks_format_key_public($existingKey)];
        }
    }

    $now = time();
    $createdAt = (int)$ch['created_at'];
    if (($now - $createdAt) > 1800) {
        return ['ok' => false, 'code' => 'expired_link', 'error' => 'Phiên vượt link đã quá 30 phút. Vui lòng tạo link mới.'];
    }

    // Anti-bypass check: do NOT mark challenge completed on early hit so Link4m link-preview bots cannot burn it!
    $minWait = max(0, (int)ks_get_setting($pdo, 'min_bypass_seconds', '15'));
    $elapsed = $now - $createdAt;
    if ($minWait > 0 && $elapsed < $minWait) {
        $waitLeft = $minWait - $elapsed;
        return [
            'ok'        => false,
            'code'      => 'bypass_detected',
            'wait_left' => $waitLeft,
            'error'     => "Hệ thống phát hiện bạn vượt link quá nhanh ({$elapsed}s / tối thiểu {$minWait}s). Vui lòng hoàn thành đầy đủ bước Link4m rồi thử lại!",
        ];
    }

    // Atomic Free 24h key issuance — starts unbound for 1 device
    $freeHours = max(1, (int)ks_get_setting($pdo, 'free_key_hours', '24'));
    $prefix = ks_clean_prefix(ks_get_setting($pdo, 'free_key_prefix', 'FREE'), 'FREE');
    $durSec = $freeHours * 3600;
    $expiresAt = $now + $durSec;
    $ownerFp = $fingerprint !== '' ? $fingerprint : (string)($ch['fingerprint'] ?? '');

    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $rechk = $pdo->prepare('SELECT status, issued_key FROM getkey_challenges WHERE token = :tk LIMIT 1');
        $rechk->execute([':tk' => $token]);
        $cur = $rechk->fetch();
        if ($cur !== false && ($cur['status'] ?? '') === 'completed' && !empty($cur['issued_key'])) {
            $pdo->exec('COMMIT');
            $kst = $pdo->prepare('SELECT * FROM license_keys WHERE key_code = :k LIMIT 1');
            $kst->execute([':k' => (string)$cur['issued_key']]);
            $kRow = $kst->fetch();
            if ($kRow !== false) {
                return ['ok' => true, 'reused' => true, 'key' => ks_format_key_public($kRow)];
            }
        }

        $keyCode = ks_generate_key_code($pdo, $prefix);
        $insKey = $pdo->prepare("INSERT INTO license_keys(key_code, key_type, created_source, note, hwid, bound_hwids, max_devices, is_locked, lock_reason, duration_seconds, activate_on_first_use, expires_at, owner_fingerprint, source_ip, verify_count, last_verified_at, created_at) VALUES(:kc, 'free', 'link4m', :nt, '', '[]', 1, 0, '', :dur, 0, :exp, :fp, :ip, 0, 0, :crt)");
        $insKey->execute([
            ':kc'  => $keyCode,
            ':nt'  => "Free {$freeHours}h qua Link4m",
            ':dur' => $durSec,
            ':exp' => $expiresAt,
            ':fp'  => $ownerFp,
            ':ip'  => $ip,
            ':crt' => $now,
        ]);
        $keyId = (int)$pdo->lastInsertId();

        $pdo->prepare("UPDATE getkey_challenges SET status = 'completed', issued_key = :kc, completed_at = :t WHERE token = :tk")
            ->execute([':kc' => $keyCode, ':t' => $now, ':tk' => $token]);

        $pdo->exec('COMMIT');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->exec('ROLLBACK');
        return ['ok' => false, 'code' => 'db_error', 'error' => 'Lỗi hệ thống khi tạo Key: ' . $e->getMessage()];
    }

    $stKey = $pdo->prepare('SELECT * FROM license_keys WHERE id = :id LIMIT 1');
    $stKey->execute([':id' => $keyId]);
    $newRow = $stKey->fetch();
    return ['ok' => true, 'reused' => false, 'key' => ks_format_key_public((array)$newRow)];
}

function ks_log_verify(PDO $pdo, string $keyCode, string $hwid, string $ip, string $result, string $message): void {
    $ins = $pdo->prepare('INSERT INTO verify_logs(key_code, hwid, ip, result, message, created_at) VALUES(:k, :h, :ip, :r, :m, :t)');
    $ins->execute([
        ':k'  => mb_substr($keyCode, 0, 80),
        ':h'  => mb_substr($hwid, 0, 96),
        ':ip' => $ip,
        ':r'  => $result,
        ':m'  => mb_substr($message, 0, 200),
        ':t'  => time(),
    ]);
    $pdo->exec('DELETE FROM verify_logs WHERE id NOT IN (SELECT id FROM verify_logs ORDER BY id DESC LIMIT 300)');
}

function ks_check_key_readonly(PDO $pdo, string $keyCode, string $deviceId = ''): array {
    $k = trim($keyCode);
    $now = time();
    $timeMeta = [
        'server_time'     => $now,
        'server_time_iso' => gmdate('Y-m-d\TH:i:s\Z', $now),
        'server_time_vn'  => ks_format_vn_time($now),
    ];
    if ($k === '') {
        return array_merge($timeMeta, [
            'ok'         => false,
            'status'     => 'invalid',
            'is_valid'   => false,
            'is_expired' => false,
            'msg'        => 'Vui lòng nhập mã Key.',
        ]);
    }
    $st = $pdo->prepare('SELECT * FROM license_keys WHERE UPPER(key_code) = UPPER(:k) LIMIT 1');
    $st->execute([':k' => $k]);
    $row = $st->fetch();
    if ($row === false) {
        return array_merge($timeMeta, [
            'ok'         => false,
            'status'     => 'invalid',
            'is_valid'   => false,
            'is_expired' => false,
            'msg'        => 'Mã Key không tồn tại trên hệ thống.',
        ]);
    }
    $pub = ks_format_key_public($row, false);
    $cleanDev = ks_clean_hwid($deviceId);
    if ($cleanDev !== '') {
        $pub['device_allowed'] = (count($pub['bound_hwids']) === 0 || in_array($cleanDev, $pub['bound_hwids'], true));
    }
    if ($pub['is_locked']) {
        $reason = $pub['lock_reason'] !== '' ? " ({$pub['lock_reason']})" : '';
        return array_merge($pub, ['ok' => false, 'status' => 'locked', 'msg' => 'Key đã bị khoá bởi Admin' . $reason]);
    }
    if ($pub['state'] === 'expired') {
        return array_merge($pub, ['ok' => false, 'status' => 'expired', 'msg' => 'Key đã hết hạn sử dụng.']);
    }
    $msg = $pub['state'] === 'pending'
        ? 'Key hợp lệ (chưa kích hoạt — sẽ bắt đầu đếm giờ và lưu 1 thiết bị khi đăng nhập lần đầu).'
        : ($pub['is_lifetime'] ? 'Key hợp lệ (Vĩnh viễn).' : 'Key hợp lệ.');
    return array_merge($pub, ['ok' => true, 'status' => 'valid', 'msg' => $msg]);
}

function ks_verify_license_key(PDO $pdo, string $keyCode, string $deviceId, string $ip, bool $recordLog = true): array {
    $k = trim($keyCode);
    $resolvedDev = ks_resolve_device_id($deviceId, $ip);
    $now = time();
    $timeMeta = [
        'server_time'     => $now,
        'server_time_iso' => gmdate('Y-m-d\TH:i:s\Z', $now),
        'server_time_vn'  => ks_format_vn_time($now),
    ];

    if ($k === '') {
        if ($recordLog) ks_log_verify($pdo, '(trống)', $resolvedDev, $ip, 'invalid', 'Thiếu tham số key');
        return array_merge($timeMeta, [
            'ok'         => false,
            'status'     => 'invalid',
            'is_valid'   => false,
            'is_expired' => false,
            'msg'        => 'Thiếu mã Key xác thực.',
        ]);
    }

    $st = $pdo->prepare('SELECT * FROM license_keys WHERE UPPER(key_code) = UPPER(:k) LIMIT 1');
    $st->execute([':k' => $k]);
    $row = $st->fetch();

    if ($row === false) {
        if ($recordLog) ks_log_verify($pdo, $k, $resolvedDev, $ip, 'invalid', 'Key không tồn tại');
        return array_merge($timeMeta, [
            'ok'         => false,
            'status'     => 'invalid',
            'is_valid'   => false,
            'is_expired' => false,
            'msg'        => 'Mã Key không tồn tại hoặc đã bị xoá.',
        ]);
    }

    if (!empty($row['is_locked'])) {
        $reason = trim((string)($row['lock_reason'] ?? ''));
        $msg = 'Key đã bị Admin khoá' . ($reason !== '' ? ": {$reason}" : '.');
        if ($recordLog) ks_log_verify($pdo, (string)$row['key_code'], $resolvedDev, $ip, 'locked', $msg);
        return array_merge($timeMeta, [
            'ok'          => false,
            'status'      => 'locked',
            'is_valid'    => false,
            'is_expired'  => false,
            'lock_reason' => $reason,
            'msg'         => $msg,
        ]);
    }

    $dur = (int)($row['duration_seconds'] ?? 0);
    $exp = (int)($row['expires_at'] ?? 0);
    $firstUse = !empty($row['activate_on_first_use']);

    // Check expiration before mutating anything
    if ($exp > 0 && $exp <= $now) {
        if ($recordLog) ks_log_verify($pdo, (string)$row['key_code'], $resolvedDev, $ip, 'expired', 'Key đã hết hạn');
        return array_merge($timeMeta, [
            'ok'                => false,
            'status'            => 'expired',
            'is_valid'          => false,
            'is_expired'        => true,
            'expires_at'        => $exp,
            'expires_vn'        => ks_format_vn_time($exp),
            'remaining_seconds' => 0,
            'remaining_human'   => 'Đã hết hạn',
            'remaining'         => ['days' => 0, 'hours' => 0, 'minutes' => 0, 'seconds' => 0],
            'msg'               => 'Key đã hết hạn sử dụng.',
        ]);
    }

    $bound = json_decode((string)($row['bound_hwids'] ?? '[]'), true);
    if (!is_array($bound)) $bound = [];
    if (!$bound && trim((string)($row['hwid'] ?? '')) !== '') {
        $bound = [trim((string)$row['hwid'])];
    }

    // Strictly enforce 1 Key = 1 Device (auto-bound silently on first activation)
    if (!in_array($resolvedDev, $bound, true)) {
        if (count($bound) >= 1) {
            $msg = 'Key đã được kích hoạt trên thiết bị khác (chỉ dùng cho 1 thiết bị). Liên hệ Admin để gỡ thiết bị.';
            if ($recordLog) ks_log_verify($pdo, (string)$row['key_code'], $resolvedDev, $ip, 'device_mismatch', $msg);
            return array_merge($timeMeta, [
                'ok'            => false,
                'status'        => 'device_mismatch',
                'is_valid'      => false,
                'is_expired'    => false,
                'device_bound'  => true,
                'max_devices'   => 1,
                'bound_devices' => count($bound),
                'msg'           => $msg,
            ]);
        }
        $bound = [$resolvedDev];
    }

    // Activate on first valid verify if configured
    if ($firstUse && $exp === 0 && $dur > 0) {
        $exp = $now + $dur;
    }

    $primaryDev = $bound[0] ?? '';
    $upd = $pdo->prepare('UPDATE license_keys SET hwid = :hw, bound_hwids = :bh, max_devices = 1, expires_at = :exp, verify_count = verify_count + 1, last_verified_at = :t WHERE id = :id');
    $upd->execute([
        ':hw'  => $primaryDev,
        ':bh'  => json_encode(array_values($bound)),
        ':exp' => $exp,
        ':t'   => $now,
        ':id'  => (int)$row['id'],
    ]);

    $row['hwid'] = $primaryDev;
    $row['bound_hwids'] = json_encode(array_values($bound));
    $row['max_devices'] = 1;
    $row['expires_at'] = $exp;
    $row['verify_count'] = (int)($row['verify_count'] ?? 0) + 1;
    $row['last_verified_at'] = $now;

    $decryptKey = ks_get_setting($pdo, 'decrypt_key');
    $pub = ks_format_key_public($row, true, $decryptKey);

    if ($recordLog) ks_log_verify($pdo, (string)$row['key_code'], $resolvedDev, $ip, 'valid', 'Xác thực thành công');

    return array_merge($pub, [
        'ok'     => true,
        'status' => 'valid',
        'expire' => $exp > 0 ? gmdate('Y-m-d H:i:s', $exp) : 'lifetime',
        'msg'    => 'Xác thực Key thành công!',
    ]);
}

function ks_validate_gmail(string $email): string {
    $e = strtolower(trim($email));
    if ($e === '' || mb_strlen($e) > 120) return '';
    if (!filter_var($e, FILTER_VALIDATE_EMAIL)) return '';
    if (!str_ends_with($e, '@gmail.com')) return '';
    return $e;
}

function ks_make_user_token(int $userId, string $secret, string $pwHash = ''): string {
    $exp = time() + 86400 * 30;
    $pvd = ks_pw_digest($pwHash);
    $payload = 'user|' . $userId . '|' . $exp . '|' . $pvd;
    $sig = hash_hmac('sha256', $payload, $secret);
    return base64_encode($payload . '|' . $sig);
}

function ks_extract_user_token(): string {
    $hdrCustom = trim((string)($_SERVER['HTTP_X_USER_TOKEN'] ?? ''));
    if ($hdrCustom !== '') return $hdrCustom;
    $hdr = (string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if (preg_match('/^User\s+(\S+)$/i', trim($hdr), $m)) {
        return trim($m[1]);
    }
    if (!empty($_COOKIE['ks_user_token'])) {
        return (string)$_COOKIE['ks_user_token'];
    }
    return '';
}

function ks_current_user(PDO $pdo): ?array {
    $tok = ks_extract_user_token();
    if ($tok === '') return null;
    $decoded = base64_decode($tok, true);
    if (!is_string($decoded)) return null;
    $parts = explode('|', $decoded);
    if (count($parts) !== 5 || $parts[0] !== 'user') return null;
    $uid = (int)$parts[1];
    $exp = (int)$parts[2];
    $pvd = (string)$parts[3];
    $sig = (string)$parts[4];
    if ($uid <= 0 || $exp < time()) return null;
    $expected = hash_hmac('sha256', 'user|' . $uid . '|' . $exp . '|' . $pvd, ks_get_setting($pdo, 'app_secret'));
    if (!hash_equals($expected, $sig)) return null;

    $st = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
    $st->execute([':id' => $uid]);
    $row = $st->fetch();
    if ($row === false || !empty($row['is_banned'])) return null;
    if (!hash_equals(ks_pw_digest((string)($row['password_hash'] ?? '')), $pvd)) return null;
    return $row;
}

function ks_require_user(PDO $pdo): array {
    $u = ks_current_user($pdo);
    if ($u === null) {
        ks_json_out(['ok' => false, 'code' => 'auth_required', 'error' => 'Vui lòng đăng nhập bằng Gmail để tiếp tục.'], 401);
    }
    return $u;
}

function ks_format_user_public(array $row): array {
    $avatarColor = (string)($row['avatar_color'] ?? '#0067c0');
    if ($avatarColor === '') $avatarColor = '#0067c0';
    return [
        'id'                => (int)($row['id'] ?? 0),
        'email'             => (string)($row['email'] ?? ''),
        'display_name'      => (string)($row['display_name'] ?? ''),
        'telegram_handle'   => (string)($row['telegram_handle'] ?? ''),
        'bio'               => (string)($row['bio'] ?? ''),
        'avatar_color'      => $avatarColor,
        'balance'           => (int)($row['balance'] ?? 0),
        'balance_vnd'       => ks_format_vnd((int)($row['balance'] ?? 0)),
        'terms_accepted'    => !empty($row['terms_accepted']),
        'terms_accepted_at' => (int)($row['terms_accepted_at'] ?? 0),
        'is_banned'         => !empty($row['is_banned']),
        'created_at'        => (int)($row['created_at'] ?? 0),
        'created_vn'        => ks_format_vn_time((int)($row['created_at'] ?? 0)),
        'last_login_at'     => (int)($row['last_login_at'] ?? 0),
    ];
}

function ks_format_vnd(int $amount): string {
    return number_format($amount, 0, ',', '.') . 'đ';
}

function ks_format_package_row(array $row): array {
    $durHours = (int)($row['duration_hours'] ?? 0);
    return [
        'id'             => (int)($row['id'] ?? 0),
        'name'           => (string)($row['name'] ?? ''),
        'subtitle'       => (string)($row['subtitle'] ?? ''),
        'duration_hours' => $durHours,
        'duration_label' => $durHours === 0 ? 'Vĩnh viễn' : ks_format_duration_vn($durHours * 3600),
        'price_vnd'      => (int)($row['price_vnd'] ?? 0),
        'price_label'    => ks_format_vnd((int)($row['price_vnd'] ?? 0)),
        'prefix'         => (string)($row['prefix'] ?? 'VIP'),
        'badge'          => (string)($row['badge'] ?? ''),
        'highlight'      => !empty($row['highlight']),
        'sort_order'     => (int)($row['sort_order'] ?? 0),
        'is_active'      => !empty($row['is_active']),
        'created_at'     => (int)($row['created_at'] ?? 0),
        'updated_at'     => (int)($row['updated_at'] ?? 0),
    ];
}

function ks_list_packages(PDO $pdo, bool $onlyActive = true): array {
    $sql = $onlyActive
        ? 'SELECT * FROM key_packages WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
        : 'SELECT * FROM key_packages ORDER BY sort_order ASC, id ASC';
    $rows = $pdo->query($sql)->fetchAll();
    return array_map('ks_format_package_row', $rows);
}

function ks_generate_order_code(PDO $pdo, string $prefix = 'NEXUS'): string {
    $pfx = ks_clean_prefix($prefix, 'NEXUS');
    $pfx = substr($pfx, 0, 8);
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $maxIdx = strlen($alphabet) - 1;
    $chk = $pdo->prepare('SELECT 1 FROM topup_orders WHERE order_code = :c LIMIT 1');
    for ($i = 0; $i < 20; $i++) {
        $rand = '';
        for ($j = 0; $j < 6; $j++) {
            $rand .= $alphabet[random_int(0, $maxIdx)];
        }
        $code = $pfx . $rand;
        $chk->execute([':c' => $code]);
        if ($chk->fetchColumn() === false) return $code;
    }
    return $pfx . strtoupper(bin2hex(random_bytes(4)));
}

function ks_build_sepay_qr_url(string $bankCode, string $accNo, int $amount, string $memo): string {
    return 'https://qr.sepay.vn/img?acc=' . rawurlencode($accNo)
        . '&bank=' . rawurlencode($bankCode)
        . '&amount=' . $amount
        . '&des=' . rawurlencode($memo)
        . '&template=compact';
}

function ks_extract_sepay_apikey(): string {
    $hdr = (string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if (preg_match('/^(?:Apikey|Bearer)\s+(\S+)$/i', trim($hdr), $m)) {
        return trim($m[1]);
    }
    $alt = trim((string)($_SERVER['HTTP_X_SEPAY_APIKEY'] ?? ''));
    return $alt;
}

function ks_ingest_sepay_tx(PDO $pdo, array $tx): array {
    $txId = trim((string)($tx['id'] ?? ''));
    $amount = (int)($tx['amount'] ?? 0);
    if ($txId === '' || $amount <= 0) {
        return ['ok' => false, 'credited' => false, 'duplicate' => false, 'ignored' => true, 'order_code' => '', 'amount' => 0];
    }
    $transferType = strtolower(trim((string)($tx['transfer_type'] ?? 'in')));
    $gateway = mb_substr(trim((string)($tx['gateway'] ?? '')), 0, 60);
    $accNo = mb_substr(trim((string)($tx['account_number'] ?? '')), 0, 60);
    $content = mb_substr(trim((string)($tx['content'] ?? '')), 0, 400);
    $codeField = mb_substr(trim((string)($tx['code'] ?? '')), 0, 100);
    $refCode = mb_substr(trim((string)($tx['reference_code'] ?? '')), 0, 100);
    $rawPayload = mb_substr((string)($tx['raw_payload'] ?? ''), 0, 2000);
    $now = time();

    if ($transferType !== 'in') {
        $insIgn = $pdo->prepare(
            'INSERT OR IGNORE INTO sepay_transactions(sepay_tx_id, gateway, account_number, transfer_amount, transfer_type, content, reference_code, matched_order_code, matched_user_id, status, raw_payload, created_at)
             VALUES(:tx, :gw, :ac, :am, :tp, :ct, :rf, \'\', 0, \'ignored\', :rw, :t)'
        );
        $insIgn->execute([
            ':tx' => $txId, ':gw' => $gateway, ':ac' => $accNo, ':am' => $amount,
            ':tp' => $transferType, ':ct' => $content, ':rf' => $refCode, ':rw' => $rawPayload, ':t' => $now,
        ]);
        return ['ok' => true, 'credited' => false, 'duplicate' => false, 'ignored' => true, 'order_code' => '', 'amount' => $amount];
    }

    $searchText = strtoupper($codeField . ' ' . $content);
    $pfx = preg_quote(ks_clean_prefix(ks_get_setting($pdo, 'sepay_memo_prefix', 'NEXUS'), 'NEXUS'), '/');

    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $dupChk = $pdo->prepare('SELECT id FROM sepay_transactions WHERE sepay_tx_id = :tx LIMIT 1');
        $dupChk->execute([':tx' => $txId]);
        if ($dupChk->fetchColumn() !== false) {
            $pdo->exec('COMMIT');
            return ['ok' => true, 'credited' => false, 'duplicate' => true, 'ignored' => false, 'order_code' => '', 'amount' => $amount];
        }

        $matchedOrder = null;
        if (preg_match('/\b(' . $pfx . '[A-Z0-9]{4,12})\b/', $searchText, $cm)) {
            $stOrd = $pdo->prepare("SELECT * FROM topup_orders WHERE UPPER(order_code) = :c AND status = 'pending' LIMIT 1");
            $stOrd->execute([':c' => $cm[1]]);
            $row = $stOrd->fetch();
            if ($row !== false) $matchedOrder = $row;
        }
        if ($matchedOrder === null && $searchText !== '') {
            $pendings = $pdo->query("SELECT * FROM topup_orders WHERE status = 'pending' ORDER BY id DESC LIMIT 200")->fetchAll();
            foreach ($pendings as $p) {
                $oc = strtoupper((string)$p['order_code']);
                if ($oc !== '' && str_contains($searchText, $oc)) {
                    $matchedOrder = $p;
                    break;
                }
            }
        }

        $matchedCode = '';
        $matchedUid = 0;
        $txStatus = 'unmatched';
        $credited = false;

        if ($matchedOrder !== null) {
            $matchedCode = (string)$matchedOrder['order_code'];
            $matchedUid = (int)$matchedOrder['user_id'];
            $pdo->prepare('UPDATE users SET balance = balance + :amt WHERE id = :uid')
                ->execute([':amt' => $amount, ':uid' => $matchedUid]);
            $pdo->prepare(
                "UPDATE topup_orders SET status = 'paid', amount_paid = :ap, sepay_tx_id = :tx, sepay_ref = :rf, bank_gateway = :gw, paid_at = :pt WHERE id = :id"
            )->execute([
                ':ap' => $amount, ':tx' => $txId, ':rf' => $refCode, ':gw' => $gateway, ':pt' => $now, ':id' => (int)$matchedOrder['id'],
            ]);
            $txStatus = 'credited';
            $credited = true;
        }

        $pdo->prepare(
            'INSERT INTO sepay_transactions(sepay_tx_id, gateway, account_number, transfer_amount, transfer_type, content, reference_code, matched_order_code, matched_user_id, status, raw_payload, created_at)
             VALUES(:tx, :gw, :ac, :am, :tp, :ct, :rf, :mc, :mu, :st, :rw, :t)'
        )->execute([
            ':tx' => $txId, ':gw' => $gateway, ':ac' => $accNo, ':am' => $amount,
            ':tp' => $transferType, ':ct' => $content, ':rf' => $refCode,
            ':mc' => $matchedCode, ':mu' => $matchedUid, ':st' => $txStatus, ':rw' => $rawPayload, ':t' => $now,
        ]);

        $pdo->exec('COMMIT');
        return [
            'ok'         => true,
            'credited'   => $credited,
            'duplicate'  => false,
            'ignored'    => false,
            'order_code' => $matchedCode,
            'amount'     => $amount,
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->exec('ROLLBACK');
        return ['ok' => false, 'error' => $e->getMessage(), 'credited' => false, 'duplicate' => false, 'ignored' => false, 'order_code' => '', 'amount' => 0];
    }
}

function ks_process_sepay_webhook(PDO $pdo, array $payload, string $providedApiKey): array {
    $configured = trim(ks_get_setting($pdo, 'sepay_api_key'));
    if ($configured === '') {
        return ['http' => 503, 'body' => ['success' => false, 'error' => 'SePay API Key chưa được cấu hình trong Admin.']];
    }
    if ($providedApiKey === '' || !hash_equals($configured, $providedApiKey)) {
        return ['http' => 401, 'body' => ['success' => false, 'error' => 'Apikey không hợp lệ.']];
    }

    $txId = trim((string)($payload['id'] ?? $payload['referenceCode'] ?? ''));
    $amount = (int)round((float)($payload['transferAmount'] ?? 0));
    if ($txId === '' || $amount <= 0) {
        return ['http' => 400, 'body' => ['success' => false, 'error' => 'Thiếu id hoặc transferAmount hợp lệ.']];
    }

    $res = ks_ingest_sepay_tx($pdo, [
        'id'             => $txId,
        'gateway'        => (string)($payload['gateway'] ?? ''),
        'account_number' => (string)($payload['accountNumber'] ?? ''),
        'amount'         => $amount,
        'transfer_type'  => strtolower(trim((string)($payload['transferType'] ?? 'in'))),
        'content'        => (string)($payload['content'] ?? ''),
        'code'           => (string)($payload['code'] ?? ''),
        'reference_code' => (string)($payload['referenceCode'] ?? ''),
        'raw_payload'    => (string)json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);
    if (!$res['ok']) {
        return ['http' => 500, 'body' => ['success' => false, 'error' => 'Lỗi xử lý webhook: ' . ($res['error'] ?? '')]];
    }
    if (!empty($res['ignored'])) {
        return ['http' => 200, 'body' => ['success' => true, 'ignored' => true]];
    }
    return [
        'http' => 200,
        'body' => [
            'success'    => true,
            'credited'   => $res['credited'],
            'duplicate'  => $res['duplicate'],
            'order_code' => $res['order_code'],
            'amount'     => $res['amount'],
        ],
    ];
}

function ks_sync_sepay_transactions(PDO $pdo, bool $force = false): array {
    $tStart = microtime(true);
    if (!$force && ks_get_setting($pdo, 'sepay_cron_enabled', '1') !== '1') {
        return ['ok' => true, 'http' => 200, 'skipped' => true, 'reason' => 'disabled'];
    }
    $token = trim(ks_get_setting($pdo, 'sepay_api_token'));
    if ($token === '') {
        $token = trim(ks_get_setting($pdo, 'sepay_api_key'));
    }
    if ($token === '') {
        return ['ok' => false, 'http' => 503, 'error' => 'Chưa cấu hình SePay API Token (Bearer) trong Admin.'];
    }

    $dataDir = $GLOBALS['ksDataDir'] ?? (__DIR__ . '/data');
    $lockPath = rtrim($dataDir, '/\\') . '/sepay_cron.lock';
    $fp = @fopen($lockPath, 'c+');
    if ($fp === false) {
        return ['ok' => false, 'http' => 500, 'error' => 'Không tạo được file khoá cron.'];
    }
    if (!@flock($fp, LOCK_EX | LOCK_NB)) {
        fclose($fp);
        return ['ok' => true, 'http' => 200, 'skipped' => true, 'reason' => 'busy'];
    }

    try {
        $interval = max(1, min(60, (int)ks_get_setting($pdo, 'sepay_cron_interval', '1')));
        rewind($fp);
        $lastStr = trim((string)stream_get_contents($fp));
        $lastTs = is_numeric($lastStr) ? (float)$lastStr : 0.0;
        $nowFloat = microtime(true);
        if (!$force && $lastTs > 0 && ($nowFloat - $lastTs) < ($interval - 0.05)) {
            return ['ok' => true, 'http' => 200, 'skipped' => true, 'reason' => 'throttled'];
        }
        rewind($fp);
        ftruncate($fp, 0);
        fwrite($fp, sprintf('%.4f', $nowFloat));
        fflush($fp);

        $baseApi = trim(ks_get_setting($pdo, 'sepay_api_url', 'https://my.sepay.vn/userapi/transactions/list'));
        if ($baseApi === '') {
            $baseApi = 'https://my.sepay.vn/userapi/transactions/list';
        }
        $sep = str_contains($baseApi, '?') ? '&' : '?';
        $url = $baseApi . $sep . 'limit=20';
        $accNo = trim(ks_get_setting($pdo, 'sepay_account_number', ''));
        if ($accNo !== '') {
            $url .= '&account_number=' . rawurlencode($accNo);
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $token,
                'Accept: application/json',
                'User-Agent: NexusKeyServer-Cron1s/1.0',
            ],
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $now = time();
        $runCount = (int)ks_get_setting($pdo, 'sepay_cron_run_count', '0') + 1;
        ks_set_setting($pdo, 'sepay_cron_last_run_at', (string)$now);
        ks_set_setting($pdo, 'sepay_cron_run_count', (string)$runCount);

        if ($httpCode === 0 || !is_string($raw)) {
            $msg = 'Lỗi kết nối SePay API: ' . ($err ?: 'Timeout');
            ks_set_setting($pdo, 'sepay_cron_last_status', $msg);
            return ['ok' => false, 'http' => 502, 'error' => $msg];
        }
        if ($httpCode < 200 || $httpCode >= 300) {
            $msg = 'SePay API trả HTTP ' . $httpCode;
            ks_set_setting($pdo, 'sepay_cron_last_status', $msg);
            return ['ok' => false, 'http' => 502, 'error' => $msg];
        }

        $json = json_decode($raw, true);
        if (!is_array($json)) {
            $msg = 'Phản hồi SePay API không phải JSON hợp lệ.';
            ks_set_setting($pdo, 'sepay_cron_last_status', $msg);
            return ['ok' => false, 'http' => 502, 'error' => $msg];
        }

        $items = [];
        if (isset($json['transactions']) && is_array($json['transactions'])) {
            $items = $json['transactions'];
        } elseif (isset($json['data']) && is_array($json['data'])) {
            $items = $json['data'];
        }

        $fetched = count($items);
        $credited = 0;
        $duplicates = 0;
        $unmatched = 0;
        $ignored = 0;

        foreach ($items as $it) {
            if (!is_array($it)) continue;
            $txId = trim((string)($it['id'] ?? $it['reference_number'] ?? $it['referenceCode'] ?? ''));
            $amountIn = (int)round((float)($it['amount_in'] ?? 0));
            $amountTransfer = (int)round((float)($it['transferAmount'] ?? 0));
            $amount = $amountIn > 0 ? $amountIn : $amountTransfer;
            $tType = strtolower(trim((string)($it['transferType'] ?? ($amountIn > 0 ? 'in' : 'out'))));

            if ($txId === '' || $amount <= 0 || $tType !== 'in') {
                $ignored++;
                continue;
            }

            $ing = ks_ingest_sepay_tx($pdo, [
                'id'             => $txId,
                'gateway'        => (string)($it['bank_brand_name'] ?? $it['gateway'] ?? ''),
                'account_number' => (string)($it['account_number'] ?? $it['accountNumber'] ?? ''),
                'amount'         => $amount,
                'transfer_type'  => 'in',
                'content'        => (string)($it['transaction_content'] ?? $it['content'] ?? ''),
                'code'           => (string)($it['code'] ?? ''),
                'reference_code' => (string)($it['reference_number'] ?? $it['referenceCode'] ?? ''),
                'raw_payload'    => (string)json_encode($it, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);

            if (!empty($ing['credited'])) {
                $credited++;
            } elseif (!empty($ing['duplicate'])) {
                $duplicates++;
            } elseif (!empty($ing['ignored'])) {
                $ignored++;
            } else {
                $unmatched++;
            }
        }

        $elapsedMs = (int)round((microtime(true) - $tStart) * 1000);
        $summary = "OK · +{$credited} đơn ({$fetched} GD, {$elapsedMs}ms)";
        ks_set_setting($pdo, 'sepay_cron_last_status', $summary);

        return [
            'ok'         => true,
            'http'       => 200,
            'skipped'    => false,
            'fetched'    => $fetched,
            'credited'   => $credited,
            'duplicates' => $duplicates,
            'unmatched'  => $unmatched,
            'ignored'    => $ignored,
            'elapsed_ms' => $elapsedMs,
            'status'     => $summary,
        ];
    } finally {
        @flock($fp, LOCK_UN);
        fclose($fp);
    }
}

function ks_auto_purge_expired_keys(PDO $pdo): int {
    $days = (int)ks_get_setting($pdo, 'auto_purge_expired_days', '1');
    if ($days <= 0) return 0;
    $cutoff = time() - ($days * 86400);
    // Fast indexed read-only check so normal requests never take a SQLite write lock
    $chk = $pdo->prepare('SELECT 1 FROM license_keys WHERE expires_at > 0 AND expires_at <= :cutoff LIMIT 1');
    $chk->execute([':cutoff' => $cutoff]);
    if ($chk->fetchColumn() === false) {
        return 0;
    }
    $del = $pdo->prepare('DELETE FROM license_keys WHERE expires_at > 0 AND expires_at <= :cutoff');
    $del->execute([':cutoff' => $cutoff]);
    $count = $del->rowCount();
    if ($count > 0) {
        $prev = (int)ks_get_setting($pdo, 'auto_purge_total_deleted', '0');
        ks_set_setting($pdo, 'auto_purge_total_deleted', (string)($prev + $count));
    }
    return $count;
}

function ks_ratelimit_dir(): string {
    $dir = ($GLOBALS['ksDataDir'] ?? (__DIR__ . '/data')) . '/ratelimit';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    if (!is_file($dir . '/.htaccess')) {
        @file_put_contents($dir . '/.htaccess', "Options -Indexes\nRequire all denied\n");
    }
    return $dir;
}

function ks_log_security_event(PDO $pdo, string $ip, string $action, string $reason): void {
    try {
        $pdo->prepare('INSERT INTO security_events(ip, action, reason, created_at) VALUES(:ip, :act, :rs, :t)')
            ->execute([
                ':ip'  => mb_substr($ip, 0, 64),
                ':act' => mb_substr($action, 0, 48),
                ':rs'  => mb_substr($reason, 0, 200),
                ':t'   => time(),
            ]);
        // Keep table compact (max 300 rows)
        $cnt = (int)$pdo->query('SELECT COUNT(*) FROM security_events')->fetchColumn();
        if ($cnt > 320) {
            $pdo->exec('DELETE FROM security_events WHERE id NOT IN (SELECT id FROM security_events ORDER BY id DESC LIMIT 300)');
        }
    } catch (Throwable $e) {
        // Never crash request due to audit logging
    }
}

function ks_block_ip(PDO $pdo, string $ip, string $reason, int $durationSec = 300): void {
    if ($ip === '' || $ip === '0.0.0.0') return;
    $now = time();
    $until = $now + max(30, $durationSec);
    try {
        $st = $pdo->prepare(
            'INSERT INTO ip_blocks(ip, reason, hits, blocked_until, created_at)
             VALUES(:ip, :rs, 1, :bu, :crt)
             ON CONFLICT(ip) DO UPDATE SET
               reason = excluded.reason,
               hits = ip_blocks.hits + 1,
               blocked_until = CASE WHEN excluded.blocked_until > ip_blocks.blocked_until THEN excluded.blocked_until ELSE ip_blocks.blocked_until END'
        );
        $st->execute([':ip' => $ip, ':rs' => mb_substr($reason, 0, 180), ':bu' => $until, ':crt' => $now]);
        ks_log_security_event($pdo, $ip, 'ip_blocked', $reason . " ({$durationSec}s)");
    } catch (Throwable $e) {
        // Ignore transient SQLite lock
    }
}

function ks_is_ip_blocked(PDO $pdo, string $ip): ?array {
    if ($ip === '' || $ip === '0.0.0.0') return null;
    try {
        $st = $pdo->prepare('SELECT * FROM ip_blocks WHERE ip = :ip AND blocked_until > :now LIMIT 1');
        $st->execute([':ip' => $ip, ':now' => time()]);
        $row = $st->fetch();
        return $row !== false ? $row : null;
    } catch (Throwable $e) {
        return null;
    }
}

function ks_rate_limit_file(string $bucket, string $ip): string {
    $safeBucket = preg_replace('/[^a-zA-Z0-9_-]/', '_', $bucket) ?: 'default';
    return ks_ratelimit_dir() . '/' . $safeBucket . '_' . sha1($ip) . '.json';
}

function ks_rate_limit_clear(string $bucket, string $ip): void {
    $f = ks_rate_limit_file($bucket, $ip);
    if (is_file($f)) {
        @unlink($f);
    }
}

function ks_rate_limit_hit(
    PDO $pdo,
    string $bucket,
    string $ip,
    int $maxHits,
    int $windowSec,
    bool $autoBan = false,
    int $banSec = 300
): array {
    $now = time();
    $file = ks_rate_limit_file($bucket, $ip);
    $fp = @fopen($file, 'c+');
    if ($fp === false) {
        return ['allowed' => true, 'remaining' => $maxHits, 'retry_after' => 0, 'count' => 1];
    }
    try {
        if (!@flock($fp, LOCK_EX)) {
            return ['allowed' => true, 'remaining' => $maxHits, 'retry_after' => 0, 'count' => 1];
        }
        $raw = stream_get_contents($fp);
        $timestamps = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
        if (!is_array($timestamps)) $timestamps = [];

        $cutoff = $now - max(1, $windowSec);
        $timestamps = array_values(array_filter($timestamps, fn($t): bool => is_int($t) && $t > $cutoff));
        $timestamps[] = $now;
        $count = count($timestamps);

        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, (string)json_encode(array_slice($timestamps, -max($maxHits * 3, 60))));
        fflush($fp);
    } finally {
        @flock($fp, LOCK_UN);
        fclose($fp);
    }

    if ($count > $maxHits) {
        $oldest = (int)($timestamps[0] ?? $now);
        $retryAfter = max(1, ($oldest + $windowSec) - $now);
        if ($autoBan) {
            ks_block_ip($pdo, $ip, "Vượt giới hạn [{$bucket}]: {$count}/{$maxHits} trong {$windowSec}s", $banSec);
        }
        return ['allowed' => false, 'remaining' => 0, 'retry_after' => $retryAfter, 'count' => $count];
    }
    return ['allowed' => true, 'remaining' => max(0, $maxHits - $count), 'retry_after' => 0, 'count' => $count];
}

function ks_check_same_origin(): void {
    $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if (!in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'], true)) return;

    // Allow token-header API clients (non-cookie bearer/X-User-Token)
    $hasAuthHdr = trim((string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '')) !== '';
    $hasUserHdr = trim((string)($_SERVER['HTTP_X_USER_TOKEN'] ?? '')) !== '';
    if ($hasAuthHdr || $hasUserHdr) return;

    $hasCookie = !empty($_COOKIE['ks_admin_token']) || !empty($_COOKIE['ks_user_token']);
    if (!$hasCookie) return;

    $origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
    if ($origin === '') return;

    $originHost = strtolower((string)(parse_url($origin, PHP_URL_HOST) ?? ''));
    $httpHost = strtolower((string)preg_replace('/:\d+$/', '', trim((string)($_SERVER['HTTP_HOST'] ?? ''))));
    if ($originHost === '' || $httpHost === '' || $originHost !== $httpHost) {
        ks_json_out(['ok' => false, 'code' => 'csrf_blocked', 'error' => 'Cross-origin request blocked.'], 403);
    }
}

function ks_antiddos_guard(PDO $pdo): void {
    if (PHP_SAPI === 'cli') return;
    $script = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
    if (in_array($script, ['sepay_webhook.php', 'cron_sepay.php', 'cron1s.php'], true)) {
        return;
    }
    if (($_GET['action'] ?? '') === 'sepay_webhook') {
        return;
    }
    // Never lock out a valid HMAC-authenticated Admin from managing firewall/unblocking IPs
    if (ks_check_admin($pdo)) {
        return;
    }
    $ip = ks_client_ip();
    $block = ks_is_ip_blocked($pdo, $ip);
    if ($block !== null) {
        $retry = max(1, (int)$block['blocked_until'] - time());
        if (!headers_sent()) {
            header('Retry-After: ' . $retry);
        }
        ks_json_out([
            'ok'          => false,
            'code'        => 'rate_limited',
            'error'       => "IP của bạn đang tạm khoá do gửi yêu cầu bất thường. Thử lại sau {$retry}s.",
            'retry_after' => $retry,
        ], 429);
    }

    $envMax = getenv('KS_RL_GLOBAL_MAX');
    $maxRpm = ($envMax !== false && (int)$envMax > 0)
        ? (int)$envMax
        : max(30, min(2000, (int)ks_get_setting($pdo, 'antiddos_max_rpm', '180')));

    $rl = ks_rate_limit_hit($pdo, 'global', $ip, $maxRpm, 60, false);
    if (!$rl['allowed']) {
        if ($rl['count'] >= $maxRpm * 2) {
            ks_block_ip($pdo, $ip, "DDoS flood detected: {$rl['count']} req/60s", 300);
        }
        if (!headers_sent()) {
            header('Retry-After: ' . $rl['retry_after']);
        }
        ks_json_out([
            'ok'          => false,
            'code'        => 'rate_limited',
            'error'       => 'Quá nhiều yêu cầu từ IP của bạn. Vui lòng chậm lại.',
            'retry_after' => $rl['retry_after'],
        ], 429);
    }
}

$ksPdo = ks_open_db($ksDataDir, $ksEnv);
$ksAutoPurgedKeys = ks_auto_purge_expired_keys($ksPdo);
ks_antiddos_guard($ksPdo);
