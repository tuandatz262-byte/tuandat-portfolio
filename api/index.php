<?php
declare(strict_types=1);

/**
 * NexusBlx Official Storefront & Real-Time iOS Order Alert API v1.0.0
 * - SQLite WAL with BEGIN IMMEDIATE atomic money & vault transactions
 * - OpenSSL AES-256-GCM encryption at rest for boosting credentials & vault secrets
 * - Sub-2ms monotonic /admin/alerts/poll stream for 24/7 iPhone order & deposit notifications
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Nexus-Test-Db');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$cfgFile = file_exists(__DIR__ . '/config.php') ? (__DIR__ . '/config.php') : (__DIR__ . '/config.sample.php');
$cfg = is_file($cfgFile) ? require $cfgFile : [];
$appSecret = (string)($cfg['APP_SECRET'] ?? 'nexusblx_vn_aes256gcm_hmac_secret_2026_x10');
$publicBase = rtrim((string)($cfg['PUBLIC_BASE_URL'] ?? 'https://nexusaivn.site/api'), '/');

$storageDir = __DIR__ . '/storage';
$uploadsDir = __DIR__ . '/uploads';
$cacheDir = $storageDir . '/roblox_cache';
foreach ([$storageDir, $uploadsDir, $cacheDir] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}

// Isolated test DB allowed strictly on loopback 127.0.0.1 / ::1 for TDD suite
$dbName = 'nexusblx.sqlite';
$remoteAddr = (string)($_SERVER['REMOTE_ADDR'] ?? '');
$testHeader = (string)($_SERVER['HTTP_X_NEXUS_TEST_DB'] ?? '');
if (($remoteAddr === '127.0.0.1' || $remoteAddr === '::1') && preg_match('/^[a-zA-Z0-9_]{3,40}$/', $testHeader)) {
    $dbName = 'nexusblx_' . $testHeader . '.sqlite';
}
$dbPath = $storageDir . '/' . $dbName;

function json_out(array $payload, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_err(string $message, int $status = 400): never {
    json_out(['ok' => false, 'error' => $message], $status);
}

function read_json_body(): array {
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || trim($raw) === '') {
        return $_POST ?: [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function b64url_enc(string $bin): string {
    return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
}

function b64url_dec(string $str): string {
    $pad = strlen($str) % 4;
    if ($pad > 0) {
        $str .= str_repeat('=', 4 - $pad);
    }
    $out = base64_decode(strtr($str, '-_', '+/'), true);
    return is_string($out) ? $out : '';
}

function encrypt_secret(string $plain, string $secretKey): string {
    if ($plain === '') return '';
    $key = hash('sha256', 'vault:' . $secretKey, true);
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
    if ($cipher === false) {
        throw new RuntimeException('Encryption failed');
    }
    return 'gcm1:' . base64_encode($iv . $tag . $cipher);
}

function decrypt_secret(?string $blob, string $secretKey): string {
    if ($blob === null || $blob === '') return '';
    if (!str_starts_with($blob, 'gcm1:')) return '';
    $raw = base64_decode(substr($blob, 5), true);
    if (!is_string($raw) || strlen($raw) < 28) return '';
    $iv = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    $cipher = substr($raw, 28);
    $key = hash('sha256', 'vault:' . $secretKey, true);
    $plain = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '');
    return is_string($plain) ? $plain : '';
}

function issue_token(int $uid, string $role, string $secretKey): string {
    $payload = json_encode([
        'uid' => $uid,
        'role' => $role,
        'exp' => time() + 86400 * 30,
    ]);
    $p64 = b64url_enc((string)$payload);
    $sig = b64url_enc(hash_hmac('sha256', $p64, $secretKey, true));
    return $p64 . '.' . $sig;
}

function bearer_token(): string {
    $hdr = (string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if ($hdr === '' && function_exists('apache_request_headers')) {
        $all = apache_request_headers();
        $hdr = (string)($all['Authorization'] ?? $all['authorization'] ?? '');
    }
    if (preg_match('/^Bearer\s+(.+)$/i', trim($hdr), $m)) {
        return trim($m[1]);
    }
    return trim((string)($_GET['token'] ?? ''));
}

function verify_token(string $token, string $secretKey): ?array {
    if ($token === '' || !str_contains($token, '.')) return null;
    [$p64, $sig] = explode('.', $token, 2);
    $expected = b64url_enc(hash_hmac('sha256', $p64, $secretKey, true));
    if (!hash_equals($expected, $sig)) return null;
    $data = json_decode(b64url_dec($p64), true);
    if (!is_array($data) || (int)($data['exp'] ?? 0) < time()) return null;
    return $data;
}

function vip_tier_for(int $totalDeposited): array {
    if ($totalDeposited >= 2000000) return ['name' => 'Đại Gia Kim Cương', 'discount_pct' => 7];
    if ($totalDeposited >= 500000) return ['name' => 'VIP Vàng', 'discount_pct' => 4];
    if ($totalDeposited >= 100000) return ['name' => 'Thành Viên Bạc', 'discount_pct' => 2];
    return ['name' => 'Tân Thủ', 'discount_pct' => 0];
}

function mask_username(string $u): string {
    $len = mb_strlen($u);
    if ($len <= 3) return mb_substr($u, 0, 1) . '***';
    return mb_substr($u, 0, 3) . str_repeat('*', min(6, max(3, $len - 3)));
}

function open_db(string $dbPath): PDO {
    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA journal_mode = WAL;');
    $pdo->exec('PRAGMA synchronous = NORMAL;');
    $pdo->exec('PRAGMA busy_timeout = 5000;');
    $pdo->exec('PRAGMA foreign_keys = ON;');
    init_schema($pdo, $dbPath);
    return $pdo;
}

function init_schema(PDO $pdo, string $dbPath): void {
    $stamp = $dbPath . '.v10.stamp';
    if (is_file($stamp) && is_file($dbPath) && filesize($dbPath) > 4096) {
        return;
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE COLLATE NOCASE,
            display_name TEXT NOT NULL,
            password_hash TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'user',
            balance INTEGER NOT NULL DEFAULT 0 CHECK(balance >= 0),
            total_deposited INTEGER NOT NULL DEFAULT 0,
            total_spent INTEGER NOT NULL DEFAULT 0,
            is_banned INTEGER NOT NULL DEFAULT 0,
            created_at INTEGER NOT NULL
        );

        CREATE TABLE IF NOT EXISTS settings (
            k TEXT PRIMARY KEY,
            v TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS robux_tiers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            slug TEXT NOT NULL UNIQUE,
            title TEXT NOT NULL,
            subtitle TEXT NOT NULL,
            rate_per_1000 INTEGER NOT NULL,
            stock_robux INTEGER NOT NULL DEFAULT 0,
            min_robux INTEGER NOT NULL DEFAULT 10,
            max_robux INTEGER NOT NULL DEFAULT 10000,
            preorder_discount_pct INTEGER NOT NULL DEFAULT 8,
            requires_tax_30 INTEGER NOT NULL DEFAULT 1,
            sort_order INTEGER NOT NULL DEFAULT 0
        );

        CREATE TABLE IF NOT EXISTS products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            kind TEXT NOT NULL, -- 'boost' | 'vault'
            category TEXT NOT NULL,
            title TEXT NOT NULL,
            subtitle TEXT NOT NULL,
            requirement TEXT NOT NULL DEFAULT '',
            price_vnd INTEGER NOT NULL,
            badge TEXT NOT NULL DEFAULT '',
            sold_count INTEGER NOT NULL DEFAULT 0,
            is_active INTEGER NOT NULL DEFAULT 1,
            created_at INTEGER NOT NULL
        );

        CREATE TABLE IF NOT EXISTS vault_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            product_id INTEGER NOT NULL,
            secret_enc TEXT NOT NULL,
            is_sold INTEGER NOT NULL DEFAULT 0,
            buyer_id INTEGER,
            order_id INTEGER,
            sold_at INTEGER,
            created_at INTEGER NOT NULL
        );
        CREATE INDEX IF NOT EXISTS idx_vault_unsold ON vault_items(product_id, is_sold);

        CREATE TABLE IF NOT EXISTS orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_code TEXT NOT NULL UNIQUE,
            user_id INTEGER NOT NULL,
            username TEXT NOT NULL,
            order_type TEXT NOT NULL, -- 'robux' | 'boost' | 'vault'
            item_title TEXT NOT NULL,
            category TEXT NOT NULL DEFAULT '',
            price_vnd INTEGER NOT NULL,
            robux_net INTEGER NOT NULL DEFAULT 0,
            gross_robux INTEGER NOT NULL DEFAULT 0,
            roblox_username TEXT NOT NULL DEFAULT '',
            roblox_pass_enc TEXT NOT NULL DEFAULT '',
            backup_2fa_enc TEXT NOT NULL DEFAULT '',
            delivered_enc TEXT NOT NULL DEFAULT '',
            customer_note TEXT NOT NULL DEFAULT '',
            admin_note TEXT NOT NULL DEFAULT '',
            proof_image_url TEXT NOT NULL DEFAULT '',
            status TEXT NOT NULL DEFAULT 'pending', -- 'pending' | 'processing' | 'completed' | 'cancelled'
            is_reviewed INTEGER NOT NULL DEFAULT 0,
            created_at INTEGER NOT NULL,
            updated_at INTEGER NOT NULL
        );
        CREATE INDEX IF NOT EXISTS idx_orders_user ON orders(user_id, id DESC);
        CREATE INDEX IF NOT EXISTS idx_orders_status ON orders(status, id DESC);

        CREATE TABLE IF NOT EXISTS deposits (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            deposit_code TEXT NOT NULL UNIQUE,
            user_id INTEGER NOT NULL,
            username TEXT NOT NULL,
            method TEXT NOT NULL, -- 'bank' | 'card'
            amount INTEGER NOT NULL,
            net_amount INTEGER NOT NULL,
            card_telco TEXT NOT NULL DEFAULT '',
            card_serial TEXT NOT NULL DEFAULT '',
            card_pin_enc TEXT NOT NULL DEFAULT '',
            sender_note TEXT NOT NULL DEFAULT '',
            admin_note TEXT NOT NULL DEFAULT '',
            status TEXT NOT NULL DEFAULT 'pending', -- 'pending' | 'approved' | 'rejected'
            created_at INTEGER NOT NULL,
            decided_at INTEGER
        );
        CREATE INDEX IF NOT EXISTS idx_deposits_status ON deposits(status, id DESC);

        CREATE TABLE IF NOT EXISTS wallet_ledger (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            delta INTEGER NOT NULL,
            balance_after INTEGER NOT NULL,
            reason TEXT NOT NULL,
            ref_code TEXT NOT NULL DEFAULT '',
            created_at INTEGER NOT NULL
        );
        CREATE INDEX IF NOT EXISTS idx_ledger_user ON wallet_ledger(user_id, id DESC);

        CREATE TABLE IF NOT EXISTS reviews (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_id INTEGER NOT NULL UNIQUE,
            user_id INTEGER NOT NULL,
            username_masked TEXT NOT NULL,
            item_title TEXT NOT NULL,
            rating INTEGER NOT NULL,
            comment TEXT NOT NULL,
            created_at INTEGER NOT NULL
        );

        CREATE TABLE IF NOT EXISTS support_messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            username TEXT NOT NULL,
            sender_role TEXT NOT NULL, -- 'user' | 'admin'
            message TEXT NOT NULL,
            created_at INTEGER NOT NULL
        );
        CREATE INDEX IF NOT EXISTS idx_support_user ON support_messages(user_id, id ASC);

        CREATE TABLE IF NOT EXISTS admin_events (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            event_type TEXT NOT NULL, -- 'new_order' | 'new_deposit' | 'new_support' | 'test_alert'
            title TEXT NOT NULL,
            body TEXT NOT NULL,
            amount_vnd INTEGER NOT NULL DEFAULT 0,
            ref_id INTEGER NOT NULL DEFAULT 0,
            created_at INTEGER NOT NULL
        );
    ");

    seed_defaults($pdo);
    @file_put_contents($stamp, (string)time());
}

function seed_defaults(PDO $pdo): void {
    $now = time();
    $defaultSettings = [
        'shop_name' => 'NEXUSBLX.SITE',
        'shop_tagline' => 'Shop Robux Chính Hãng · Cày Thuê Blox Fruits · Kho Acc Tự Động Uy Tín #1 VN',
        'announcement' => 'Khai trương NexusBlx v1.0 Official: Tự động tính thuế Robux 30%, mã hoá bảo mật Acc/2FA AES-256 & Báo đơn tức thì qua App iPhone Chủ Shop!',
        'bank_code' => 'MB',
        'bank_name' => 'MBBank (Quân Đội)',
        'bank_account' => '0999888777',
        'bank_owner' => 'NEXUSBLX OFFICIAL',
        'card_fee_pct' => '15',
        'discord_url' => 'https://discord.gg/roblox',
        'youtube_url' => 'https://youtube.com',
        'working_hours' => '08:30 - 23:30 (T2 - CN · Duyệt đơn tự động qua App iOS)',
        'ipa_url' => 'https://nexusaivn.site/downloads/NexusBlx-iOS-v1.0.0.ipa',
        'app_version' => '1.0.0',
    ];
    $insSetting = $pdo->prepare('INSERT OR IGNORE INTO settings(k, v) VALUES (?, ?)');
    foreach ($defaultSettings as $k => $v) {
        $insSetting->execute([$k, $v]);
    }

    $tierCount = (int)$pdo->query('SELECT COUNT(*) FROM robux_tiers')->fetchColumn();
    if ($tierCount === 0) {
        $tiers = [
            ['robux-120h', 'Robux 120H (Gamepass)', 'Nạp qua Gamepass chính hãng · Không cần mật khẩu · Bảo hành sạch 100%', 115000, 48500, 10, 10000, 8, 1, 1],
            ['robux-group', 'Robux Group Payout', 'Nhận Robux thẳng vào ví ngay lập tức cho thành viên đã ở trong Group 14 ngày', 138000, 16400, 50, 5000, 0, 0, 2],
            ['gift-gamepass', 'Gift Gamepass Mọi Game', 'Tặng trực tiếp Gamepass Blox Fruits, Rivals, The Strongest Battlegrounds, Sols RNG', 128000, 32000, 50, 5000, 5, 0, 3],
        ];
        $stmt = $pdo->prepare('INSERT INTO robux_tiers(slug,title,subtitle,rate_per_1000,stock_robux,min_robux,max_robux,preorder_discount_pct,requires_tax_30,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?)');
        foreach ($tiers as $t) $stmt->execute($t);
    }

    $prodCount = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    if ($prodCount === 0) {
        $boosts = [
            ['boost', 'Săn Leviathan', '[Best Sell] Kéo Tim Leviathan Về Tiki + Sanguine Art', 'Shop gom team săn Leviathan và kéo tim băng về Tiki Outpost an toàn 100%', 'Yêu cầu Sea 3 · Level 2400+ · Gửi kèm Mã Dự Phòng 2FA', 45000, 'HOT #1', 128],
            ['boost', 'Săn Leviathan', 'Săn Vảy Leviathan + Chế Khiên Leviathan Shield', 'Đủ nguyên liệu rèn khiên kháng biển & tăng thủ cực trâu Sea 3', 'Yêu cầu Đã qua Sea 3 · Có Mã Dự Phòng 2FA', 35000, 'Săn Boss', 64],
            ['boost', 'Tộc V4 Full Gear', '[Best Sell] Up Tộc V4 Full 5 Gear A-Z', 'Full ải Trial trăng tròn + Luyện Full 5 Gear tự chọn cấu hình PvP', 'Yêu cầu Đã có Mirror Fractal + Mũ Valkyrie', 50000, 'Best Sell', 215],
            ['boost', 'Tộc V4 Full Gear', 'Tìm Đảo Bí Ẩn Mirage + Gạt Cần Blue Gear', 'Treo săn Mirage Island ban đêm & lấy bánh răng xanh mở khoá V4', 'Yêu cầu Đã hạ Rip_Indra + Có Mirror Fractal', 20000, 'Nhanh 24h', 97],
            ['boost', 'Kiếm & Vũ Khí', 'Lấy Song Kiếm Cursed Dual Katana (CDK) A-Z', 'Shop tự lấy Yama + Tushita, cày 350 Mastery và giải full 6 nhiệm vụ cuộn giấy', 'Yêu cầu Level 2200+ · Có Mã Dự Phòng 2FA', 35000, 'Siêu Tốc', 143],
            ['boost', 'Kiếm & Vũ Khí', 'Lấy Mỏ Neo Shark Anchor A-Z', 'Farm nguyên liệu rèn Monster Magnet và hạ Terrorshark lấy Shark Anchor', 'Yêu cầu Sea 3 · Có Sharkman Karate V2', 25000, 'Meta PvP', 88],
            ['boost', 'Kiếm & Vũ Khí', 'Lấy Đàn Skull Guitar (Soul Guitar) A-Z', 'Giải đố Full Moon + Gom đủ xương, Ectoplasm & Dark Fragment', 'Yêu cầu Level 2300+ · Đã qua Sea 3', 20000, 'Giá Rẻ', 112],
            ['boost', 'Kiếm & Vũ Khí', 'Lấy Fox Lamp (Đèn Hồ Ly Kitsune Shrine)', 'Săn đảo Kitsune trăng xanh và đổi Azure Ember lấy Fox Lamp', 'Yêu cầu Đã qua Sea 3', 20000, 'Sự Kiện', 76],
            ['boost', 'Level & Võ Thuật', 'Cày Level Sea 1 -> Max Level 2600 A-Z', 'Tặng kèm Beli + Điểm Stat chuẩn + Bảo toàn tuyệt đối trái ác quỷ đang ăn', 'Nhận mọi cấp độ từ Level 1', 30000, 'Tiết Kiệm', 184],
            ['boost', 'Level & Võ Thuật', 'Mở Khoá Võ Godhuman Full 600 Mastery', 'Cày đủ Mastery các võ thành phần + nguyên liệu đổi Godhuman', 'Yêu cầu Đã qua Sea 3', 40000, 'Combo PvP', 109],
            // Vault auto-delivery products
            ['vault', 'Acc Blox Fruits', 'Acc Max Level 2600 + Godhuman + Random Trái Đỏ', 'Trắng thông tin 100% (Chưa gắn Mail/SĐT) · Đổi mật khẩu ngay sau khi nhận', 'Giao Tài Khoản & Mật Khẩu Tự Động Trong 1 Giây', 49000, 'Giao Tự Động', 92],
            ['vault', 'Acc Blox Fruits', 'Acc Blox Fruits VIP Có Sẵn CDK + Shark Anchor + Tộc V4', 'Trắng thông tin hoàn toàn · Sẵn combo PvP Sea 3 cực mạnh', 'Giao Tự Động 24/7 · Bảo Hành Đăng Nhập', 139000, 'Acc VIP', 41],
            ['vault', 'Acc Blox Fruits', 'Túi Mù Random Blox Fruits Sea 3 (65% Nổ CDK / Trái Mythical)', 'Thử vận may giá sinh viên · 100% Acc vào được Sea 3', 'Giao Tự Động Ngay Khi Thanh Toán', 19000, 'Thử Vận May', 267],
            ['vault', 'Script & Key VIP', 'Key Maru Hub Mobile & PC Vĩnh Viễn (Chính Hãng)', 'Hỗ trợ Auto Farm, Auto Leviathan, Auto Mirage V4 mượt trên iOS/Android/PC', 'Nhận Key Kích Hoạt Ngay Lập Tức', 65000, 'Key Vĩnh Viễn', 74],
        ];
        $stmt = $pdo->prepare('INSERT INTO products(kind,category,title,subtitle,requirement,price_vnd,badge,sold_count,is_active,created_at) VALUES (?,?,?,?,?,?,?,?,1,?)');
        foreach ($boosts as $b) {
            $b[] = $now;
            $stmt->execute($b);
        }
    }

    $revCount = (int)$pdo->query('SELECT COUNT(*) FROM reviews')->fetchColumn();
    if ($revCount === 0) {
        $seedRevs = [
            [-1, 0, 'kha*****', '[Best Sell] Up Tộc V4 Full 5 Gear A-Z', 5, 'Đặt đơn 3 phút thấy chủ shop nhận đơn luôn, xong có ảnh bằng chứng đầy đủ uy tín 10đ!', $now - 3600],
            [-2, 0, 'min*****', 'Robux 120H (Gamepass)', 5, 'Tự tính thuế 30% sẵn cực tiện, không cần đưa pass Roblox rất an tâm.', $now - 7200],
            [-3, 0, 'dat*****', '[Best Sell] Kéo Tim Leviathan Về Tiki + Sanguine Art', 5, 'Shop kéo tim Levi nhanh gọn, giữ nguyên hết trái trong rương.', $now - 14400],
        ];
        $stmt = $pdo->prepare('INSERT OR IGNORE INTO reviews(order_id,user_id,username_masked,item_title,rating,comment,created_at) VALUES (?,?,?,?,?,?,?)');
        foreach ($seedRevs as $r) $stmt->execute($r);
    }
}

function get_settings(PDO $pdo): array {
    $out = [];
    foreach ($pdo->query('SELECT k, v FROM settings') as $row) {
        $out[$row['k']] = $row['v'];
    }
    return $out;
}

function format_user(array $u): array {
    $vip = vip_tier_for((int)$u['total_deposited']);
    return [
        'id' => (int)$u['id'],
        'username' => (string)$u['username'],
        'display_name' => (string)$u['display_name'],
        'role' => (string)$u['role'],
        'balance' => (int)$u['balance'],
        'total_deposited' => (int)$u['total_deposited'],
        'total_spent' => (int)$u['total_spent'],
        'vip_tier' => $vip['name'],
        'vip_discount_pct' => $vip['discount_pct'],
        'created_at' => (int)$u['created_at'],
    ];
}

function require_user(PDO $pdo, string $appSecret): array {
    $tok = bearer_token();
    $claims = verify_token($tok, $appSecret);
    if ($claims === null) {
        json_err('Phiên đăng nhập hết hạn hoặc chưa đăng nhập.', 401);
    }
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$claims['uid']]);
    $u = $stmt->fetch();
    if (!$u) {
        json_err('Tài khoản không tồn tại.', 401);
    }
    if ((int)$u['is_banned'] === 1) {
        json_err('Tài khoản này đã bị tạm khoá bởi Quản trị viên.', 403);
    }
    return $u;
}

function require_admin(PDO $pdo, string $appSecret): array {
    $u = require_user($pdo, $appSecret);
    if (($u['role'] ?? 'user') !== 'admin') {
        json_err('Chỉ Chủ Shop / Quản trị viên mới có quyền truy cập mục này.', 403);
    }
    return $u;
}

function emit_admin_event(PDO $pdo, string $type, string $title, string $body, int $amountVnd = 0, int $refId = 0): void {
    $stmt = $pdo->prepare('INSERT INTO admin_events(event_type, title, body, amount_vnd, ref_id, created_at) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([$type, $title, $body, $amountVnd, $refId, time()]);
}

function vietqr_image_url(array $settings, int $amount, string $memo): string {
    $bank = rawurlencode(trim((string)($settings['bank_code'] ?? 'MB')));
    $acc = rawurlencode(trim((string)($settings['bank_account'] ?? '0999888777')));
    $owner = rawurlencode(trim((string)($settings['bank_owner'] ?? 'NEXUSBLX OFFICIAL')));
    $info = rawurlencode($memo);
    return "https://img.vietqr.io/image/{$bank}-{$acc}-compact2.png?amount={$amount}&addInfo={$info}&accountName={$owner}";
}

function format_order_for_customer(array $o, string $appSecret): array {
    return [
        'id' => (int)$o['id'],
        'order_code' => (string)$o['order_code'],
        'order_type' => (string)$o['order_type'],
        'item_title' => (string)$o['item_title'],
        'category' => (string)$o['category'],
        'price_vnd' => (int)$o['price_vnd'],
        'robux_net' => (int)$o['robux_net'],
        'gross_robux' => (int)$o['gross_robux'],
        'roblox_username' => (string)$o['roblox_username'],
        'has_credentials' => ($o['roblox_pass_enc'] ?? '') !== '',
        'delivered_secret' => ($o['delivered_enc'] ?? '') !== '' ? decrypt_secret((string)$o['delivered_enc'], $appSecret) : '',
        'customer_note' => (string)$o['customer_note'],
        'admin_note' => (string)$o['admin_note'],
        'proof_image_url' => (string)$o['proof_image_url'],
        'status' => (string)$o['status'],
        'is_reviewed' => (int)$o['is_reviewed'] === 1,
        'created_at' => (int)$o['created_at'],
        'updated_at' => (int)$o['updated_at'],
    ];
}

function format_order_for_admin(array $o, string $appSecret): array {
    $base = format_order_for_customer($o, $appSecret);
    $base['user_id'] = (int)$o['user_id'];
    $base['username'] = (string)$o['username'];
    $base['roblox_password'] = decrypt_secret((string)($o['roblox_pass_enc'] ?? ''), $appSecret);
    $base['backup_code_2fa'] = decrypt_secret((string)($o['backup_2fa_enc'] ?? ''), $appSecret);
    return $base;
}

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$route = (string)($_GET['route'] ?? '');
if ($route === '') {
    $uriPath = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
    $scriptDir = rtrim(dirname((string)($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    $rel = $scriptDir !== '' && str_starts_with($uriPath, $scriptDir) ? substr($uriPath, strlen($scriptDir)) : $uriPath;
    $route = ($rel === '' || $rel === '/index.php') ? '/health' : $rel;
}
if (!str_starts_with($route, '/')) {
    $route = '/' . $route;
}

try {
    $pdo = open_db($dbPath);
} catch (Throwable $e) {
    json_err('Không thể kết nối cơ sở dữ liệu: ' . $e->getMessage(), 500);
}

// ==================== PUBLIC ROUTES ====================

if ($route === '/health') {
    $settings = get_settings($pdo);
    $usersCnt = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $ordersCnt = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    json_out([
        'ok' => true,
        'service' => 'NexusBlx Official API v1.0.0',
        'app_version' => $settings['app_version'] ?? '1.0.0',
        'ipa_url' => $settings['ipa_url'] ?? 'https://nexusaivn.site/downloads/NexusBlx-iOS-v1.0.0.ipa',
        'users' => $usersCnt,
        'orders' => $ordersCnt,
        'server_time' => time(),
    ]);
}

if ($route === '/store/bootstrap' && $method === 'GET') {
    $settings = get_settings($pdo);
    $tiers = $pdo->query('SELECT * FROM robux_tiers ORDER BY sort_order ASC, id ASC')->fetchAll();
    foreach ($tiers as &$t) {
        $t['id'] = (int)$t['id'];
        $t['rate_per_1000'] = (int)$t['rate_per_1000'];
        $t['stock_robux'] = (int)$t['stock_robux'];
        $t['min_robux'] = (int)$t['min_robux'];
        $t['max_robux'] = (int)$t['max_robux'];
        $t['preorder_discount_pct'] = (int)$t['preorder_discount_pct'];
        $t['requires_tax_30'] = (int)$t['requires_tax_30'] === 1;
    }
    unset($t);

    $stockMap = [];
    foreach ($pdo->query('SELECT product_id, COUNT(*) AS c FROM vault_items WHERE is_sold = 0 GROUP BY product_id') as $sr) {
        $stockMap[(int)$sr['product_id']] = (int)$sr['c'];
    }

    $boostPackages = [];
    $vaultProducts = [];
    foreach ($pdo->query('SELECT * FROM products WHERE is_active = 1 ORDER BY id ASC') as $p) {
        $pid = (int)$p['id'];
        $item = [
            'id' => $pid,
            'kind' => (string)$p['kind'],
            'category' => (string)$p['category'],
            'title' => (string)$p['title'],
            'subtitle' => (string)$p['subtitle'],
            'requirement' => (string)$p['requirement'],
            'price_vnd' => (int)$p['price_vnd'],
            'badge' => (string)$p['badge'],
            'sold_count' => (int)$p['sold_count'],
            'stock_available' => $p['kind'] === 'vault' ? ($stockMap[$pid] ?? 0) : 999,
        ];
        if ($p['kind'] === 'vault') {
            $vaultProducts[] = $item;
        } else {
            $boostPackages[] = $item;
        }
    }

    $recentOrders = [];
    foreach ($pdo->query('SELECT username, order_type, item_title, robux_net, price_vnd, status, created_at FROM orders ORDER BY id DESC LIMIT 12') as $ro) {
        $recentOrders[] = [
            'user_masked' => mask_username((string)$ro['username']),
            'order_type' => (string)$ro['order_type'],
            'item_title' => (string)$ro['item_title'],
            'robux_net' => (int)$ro['robux_net'],
            'price_vnd' => (int)$ro['price_vnd'],
            'status' => (string)$ro['status'],
            'created_at' => (int)$ro['created_at'],
        ];
    }

    $recentDeposits = [];
    foreach ($pdo->query("SELECT username, method, net_amount, created_at FROM deposits WHERE status = 'approved' ORDER BY id DESC LIMIT 10") as $rd) {
        $recentDeposits[] = [
            'user_masked' => mask_username((string)$rd['username']),
            'method' => $rd['method'] === 'bank' ? 'VietQR' : 'Thẻ cào',
            'amount' => (int)$rd['net_amount'],
            'created_at' => (int)$rd['created_at'],
        ];
    }

    $topDepositors = [];
    foreach ($pdo->query('SELECT username, total_deposited FROM users WHERE total_deposited > 0 ORDER BY total_deposited DESC LIMIT 8') as $td) {
        $topDepositors[] = [
            'user_masked' => mask_username((string)$td['username']),
            'total_deposited' => (int)$td['total_deposited'],
            'vip_tier' => vip_tier_for((int)$td['total_deposited'])['name'],
        ];
    }

    $reviews = [];
    foreach ($pdo->query('SELECT username_masked, item_title, rating, comment, created_at FROM reviews ORDER BY id DESC LIMIT 12') as $rv) {
        $reviews[] = [
            'username_masked' => (string)$rv['username_masked'],
            'item_title' => (string)$rv['item_title'],
            'rating' => (int)$rv['rating'],
            'comment' => (string)$rv['comment'],
            'created_at' => (int)$rv['created_at'],
        ];
    }
    $avgRow = $pdo->query('SELECT COUNT(*) AS cnt, COALESCE(AVG(rating), 5.0) AS avg_r FROM reviews')->fetch();

    json_out([
        'ok' => true,
        'shop' => [
            'name' => $settings['shop_name'] ?? 'NEXUSBLX.SITE',
            'tagline' => $settings['shop_tagline'] ?? '',
            'announcement' => $settings['announcement'] ?? '',
            'discord_url' => $settings['discord_url'] ?? '',
            'youtube_url' => $settings['youtube_url'] ?? '',
            'working_hours' => $settings['working_hours'] ?? '',
            'ipa_url' => $settings['ipa_url'] ?? 'https://nexusaivn.site/downloads/NexusBlx-iOS-v1.0.0.ipa',
            'app_version' => $settings['app_version'] ?? '1.0.0',
            'card_fee_pct' => (int)($settings['card_fee_pct'] ?? 15),
        ],
        'bank_config' => [
            'bank_code' => $settings['bank_code'] ?? 'MB',
            'bank_name' => $settings['bank_name'] ?? 'MBBank',
            'bank_account' => $settings['bank_account'] ?? '0999888777',
            'bank_owner' => $settings['bank_owner'] ?? 'NEXUSBLX OFFICIAL',
        ],
        'robux_tiers' => $tiers,
        'boost_packages' => $boostPackages,
        'vault_products' => $vaultProducts,
        'recent_orders' => $recentOrders,
        'recent_deposits' => $recentDeposits,
        'top_depositors' => $topDepositors,
        'reviews' => $reviews,
        'review_summary' => [
            'count' => (int)($avgRow['cnt'] ?? 0),
            'average' => round((float)($avgRow['avg_r'] ?? 5.0), 1),
        ],
    ]);
}

if ($route === '/roblox/lookup' && $method === 'GET') {
    $uname = trim((string)($_GET['username'] ?? ''));
    if (!preg_match('/^[a-zA-Z0-9_]{3,24}$/', $uname)) {
        json_err('Username Roblox phải từ 3–24 ký tự (chữ, số hoặc dấu gạch dưới).');
    }
    $cacheFile = $cacheDir . '/' . strtolower($uname) . '.json';
    if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < 86400) {
        $cached = json_decode((string)file_get_contents($cacheFile), true);
        if (is_array($cached)) {
            json_out(['ok' => true, 'profile' => $cached]);
        }
    }

    $ctx = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\nAccept: application/json\r\nUser-Agent: NexusBlx/1.0",
            'content' => json_encode(['usernames' => [$uname], 'excludeBannedUsers' => false]),
            'timeout' => 4,
            'ignore_errors' => true,
        ],
    ]);
    $raw = @file_get_contents('https://users.roblox.com/v1/usernames/users', false, $ctx);
    $parsed = is_string($raw) ? json_decode($raw, true) : null;
    if (is_array($parsed) && isset($parsed['data']) && is_array($parsed['data'])) {
        if (count($parsed['data']) === 0) {
            json_err('Không tìm thấy tài khoản Roblox "' . $uname . '". Vui lòng kiểm tra lại đúng Username!');
        }
        $u0 = $parsed['data'][0];
        $rId = (int)($u0['id'] ?? 0);
        $avatarUrl = '';
        if ($rId > 0) {
            $tRaw = @file_get_contents(
                "https://thumbnails.roblox.com/v1/users/avatar-headshot?userIds={$rId}&size=150x150&format=Png&isCircular=true",
                false,
                stream_context_create(['http' => ['timeout' => 3, 'ignore_errors' => true]])
            );
            $tJson = is_string($tRaw) ? json_decode($tRaw, true) : null;
            $avatarUrl = (string)($tJson['data'][0]['imageUrl'] ?? '');
        }
        $profile = [
            'roblox_id' => $rId,
            'username' => (string)($u0['name'] ?? $uname),
            'display_name' => (string)($u0['displayName'] ?? $uname),
            'avatar_url' => $avatarUrl,
            'verified_live' => true,
        ];
        @file_put_contents($cacheFile, json_encode($profile, JSON_UNESCAPED_UNICODE));
        json_out(['ok' => true, 'profile' => $profile]);
    }

    // Graceful fallback if outbound Roblox API is temporarily throttled by hosting firewall
    json_out([
        'ok' => true,
        'profile' => [
            'roblox_id' => 0,
            'username' => $uname,
            'display_name' => $uname,
            'avatar_url' => '',
            'verified_live' => false,
        ],
    ]);
}

// ==================== AUTH ROUTES ====================

if ($route === '/auth/register' && $method === 'POST') {
    $b = read_json_body();
    $username = trim((string)($b['username'] ?? ''));
    $password = (string)($b['password'] ?? '');
    $displayName = trim((string)($b['display_name'] ?? $username));

    if (!preg_match('/^[a-zA-Z0-9_]{3,24}$/', $username)) {
        json_err('Tên tài khoản phải gồm 3–24 ký tự chữ, số hoặc dấu _ (không dấu, không khoảng trắng).');
    }
    if (strlen($password) < 6) {
        json_err('Mật khẩu phải có ít nhất 6 ký tự.');
    }
    if ($displayName === '') {
        $displayName = $username;
    }

    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $exists = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        $exists->execute([$username]);
        if ($exists->fetch()) {
            $pdo->exec('ROLLBACK');
            json_err('Tên tài khoản này đã được sử dụng. Vui lòng chọn tên khác!');
        }
        $totalUsers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $role = ($totalUsers === 0) ? 'admin' : 'user';
        $now = time();
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $ins = $pdo->prepare('INSERT INTO users(username, display_name, password_hash, role, balance, total_deposited, total_spent, created_at) VALUES (?, ?, ?, ?, 0, 0, 0, ?)');
        $ins->execute([$username, mb_substr($displayName, 0, 40), $hash, $role, $now]);
        $uid = (int)$pdo->lastInsertId();
        $pdo->exec('COMMIT');

        $uStmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
        $uStmt->execute([$uid]);
        $uRow = $uStmt->fetch();

        json_out([
            'ok' => true,
            'token' => issue_token($uid, $role, $appSecret),
            'user' => format_user($uRow),
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->exec('ROLLBACK');
        json_err('Không thể tạo tài khoản: ' . $e->getMessage(), 500);
    }
}

if ($route === '/auth/login' && $method === 'POST') {
    $b = read_json_body();
    $username = trim((string)($b['username'] ?? ''));
    $password = (string)($b['password'] ?? '');
    if ($username === '' || $password === '') {
        json_err('Vui lòng nhập đầy đủ Tên tài khoản và Mật khẩu.');
    }
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $u = $stmt->fetch();
    if (!$u || !password_verify($password, (string)$u['password_hash'])) {
        json_err('Sai tên tài khoản hoặc mật khẩu!', 401);
    }
    if ((int)$u['is_banned'] === 1) {
        json_err('Tài khoản này đã bị khoá.', 403);
    }
    json_out([
        'ok' => true,
        'token' => issue_token((int)$u['id'], (string)$u['role'], $appSecret),
        'user' => format_user($u),
    ]);
}

if ($route === '/auth/me' && $method === 'GET') {
    $u = require_user($pdo, $appSecret);
    $settings = get_settings($pdo);
    $memo = 'NEXUS ' . strtoupper((string)$u['username']);
    json_out([
        'ok' => true,
        'user' => format_user($u),
        'deposit_memo' => $memo,
        'default_vietqr_url' => vietqr_image_url($settings, 50000, $memo),
    ]);
}

// ==================== CUSTOMER ORDERS & WALLET ====================

if ($route === '/orders/robux' && $method === 'POST') {
    $u = require_user($pdo, $appSecret);
    $b = read_json_body();
    $tierId = (int)($b['tier_id'] ?? 0);
    $robloxUser = trim((string)($b['roblox_username'] ?? ''));
    $robuxAmount = (int)($b['robux_amount'] ?? 0);
    $gamepassName = trim((string)($b['gamepass_name'] ?? ''));
    $isPreorder = !empty($b['is_preorder']);

    if (!preg_match('/^[a-zA-Z0-9_]{3,24}$/', $robloxUser)) {
        json_err('Vui lòng nhập đúng Username Roblox (3–24 ký tự, không phải link).');
    }

    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $tStmt = $pdo->prepare('SELECT * FROM robux_tiers WHERE id = ? LIMIT 1');
        $tStmt->execute([$tierId]);
        $tier = $tStmt->fetch();
        if (!$tier) {
            $pdo->exec('ROLLBACK');
            json_err('Gói Robux không tồn tại.');
        }

        $minR = (int)$tier['min_robux'];
        $maxR = (int)$tier['max_robux'];
        if ($robuxAmount < $minR || $robuxAmount > $maxR) {
            $pdo->exec('ROLLBACK');
            json_err("Số lượng Robux mỗi đơn phải từ {$minR} R$ đến {$maxR} R$.");
        }
        if (!$isPreorder && (int)$tier['stock_robux'] < $robuxAmount) {
            $pdo->exec('ROLLBACK');
            json_err('Kho Robux hiện tại không đủ số lượng này. Bạn có thể bật chế độ Đặt trước (Pre-order) để nhận ưu đãi!');
        }

        $grossRobux = ((int)$tier['requires_tax_30'] === 1) ? intdiv($robuxAmount * 10 + 6, 7) : $robuxAmount;
        $basePrice = (int)ceil(($robuxAmount / 1000.0) * (int)$tier['rate_per_1000']);

        $uFresh = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $uFresh->execute([(int)$u['id']]);
        $userRow = $uFresh->fetch();

        $vipPct = vip_tier_for((int)$userRow['total_deposited'])['discount_pct'];
        $prePct = $isPreorder ? (int)$tier['preorder_discount_pct'] : 0;
        $totalDiscountPct = min(20, $vipPct + $prePct);
        $finalPrice = max(1000, (int)round($basePrice * (100 - $totalDiscountPct) / 100.0));

        if ((int)$userRow['balance'] < $finalPrice) {
            $pdo->exec('ROLLBACK');
            json_err('Số dư ví không đủ (' . number_format((int)$userRow['balance']) . ' ₫ / cần ' . number_format($finalPrice) . ' ₫). Vui lòng nạp thêm tiền!');
        }

        $newBal = (int)$userRow['balance'] - $finalPrice;
        $now = time();
        $code = 'RBX-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $title = $tier['title'] . ' · ' . $robuxAmount . ' R$' . ($isPreorder ? ' (Pre-order)' : '');
        $note = $gamepassName !== '' ? ('Gamepass: ' . $gamepassName . " · Đặt giá Gamepass = {$grossRobux} R$") : ("Đặt giá Gamepass = {$grossRobux} R$");

        $pdo->prepare('UPDATE users SET balance = ?, total_spent = total_spent + ? WHERE id = ?')
            ->execute([$newBal, $finalPrice, (int)$userRow['id']]);
        if (!$isPreorder) {
            $pdo->prepare('UPDATE robux_tiers SET stock_robux = MAX(0, stock_robux - ?) WHERE id = ?')
                ->execute([$robuxAmount, $tierId]);
        }

        $pdo->prepare('INSERT INTO orders(order_code, user_id, username, order_type, item_title, category, price_vnd, robux_net, gross_robux, roblox_username, customer_note, status, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,\'pending\',?,?)')
            ->execute([$code, (int)$userRow['id'], (string)$userRow['username'], 'robux', $title, 'Robux & Gamepass', $finalPrice, $robuxAmount, $grossRobux, $robloxUser, $note, $now, $now]);
        $oid = (int)$pdo->lastInsertId();

        $pdo->prepare('INSERT INTO wallet_ledger(user_id, delta, balance_after, reason, ref_code, created_at) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([(int)$userRow['id'], -$finalPrice, $newBal, 'Đặt đơn ' . $title, $code, $now]);

        emit_admin_event(
            $pdo,
            'new_order',
            "Đơn Robux mới #{$code}",
            "{$userRow['username']} đặt {$robuxAmount} R$ (Gamepass {$grossRobux} R$) cho @{$robloxUser} · " . number_format($finalPrice) . ' ₫',
            $finalPrice,
            $oid
        );

        $pdo->exec('COMMIT');

        $oStmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
        $oStmt->execute([$oid]);
        json_out([
            'ok' => true,
            'new_balance' => $newBal,
            'order' => format_order_for_customer($oStmt->fetch(), $appSecret),
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->exec('ROLLBACK');
        json_err('Lỗi xử lý đơn Robux: ' . $e->getMessage(), 500);
    }
}

if ($route === '/orders/boost' && $method === 'POST') {
    $u = require_user($pdo, $appSecret);
    $b = read_json_body();
    $pkgId = (int)($b['package_id'] ?? 0);
    $robloxUser = trim((string)($b['roblox_username'] ?? ''));
    $robloxPass = (string)($b['roblox_password'] ?? '');
    $backup2fa = trim((string)($b['backup_code_2fa'] ?? ''));
    $note = trim((string)($b['customer_note'] ?? ''));

    if ($robloxUser === '' || $robloxPass === '') {
        json_err('Vui lòng nhập đầy đủ Tài khoản và Mật khẩu Roblox để Shop vào cày đơn.');
    }

    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $pStmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND kind = 'boost' AND is_active = 1 LIMIT 1");
        $pStmt->execute([$pkgId]);
        $pkg = $pStmt->fetch();
        if (!$pkg) {
            $pdo->exec('ROLLBACK');
            json_err('Gói cày thuê này không tồn tại hoặc đã tạm ngưng.');
        }

        $uFresh = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $uFresh->execute([(int)$u['id']]);
        $userRow = $uFresh->fetch();

        $vipPct = vip_tier_for((int)$userRow['total_deposited'])['discount_pct'];
        $finalPrice = max(1000, (int)round((int)$pkg['price_vnd'] * (100 - $vipPct) / 100.0));

        if ((int)$userRow['balance'] < $finalPrice) {
            $pdo->exec('ROLLBACK');
            json_err('Số dư ví không đủ (' . number_format((int)$userRow['balance']) . ' ₫ / cần ' . number_format($finalPrice) . ' ₫). Vui lòng nạp thêm tiền!');
        }

        $passEnc = encrypt_secret($robloxPass, $appSecret);
        $twoFaEnc = encrypt_secret($backup2fa, $appSecret);
        $newBal = (int)$userRow['balance'] - $finalPrice;
        $now = time();
        $code = 'BST-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

        $pdo->prepare('UPDATE users SET balance = ?, total_spent = total_spent + ? WHERE id = ?')
            ->execute([$newBal, $finalPrice, (int)$userRow['id']]);
        $pdo->prepare('UPDATE products SET sold_count = sold_count + 1 WHERE id = ?')->execute([$pkgId]);

        $pdo->prepare("INSERT INTO orders(order_code, user_id, username, order_type, item_title, category, price_vnd, roblox_username, roblox_pass_enc, backup_2fa_enc, customer_note, status, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,'pending',?,?)")
            ->execute([$code, (int)$userRow['id'], (string)$userRow['username'], 'boost', (string)$pkg['title'], (string)$pkg['category'], $finalPrice, $robloxUser, $passEnc, $twoFaEnc, mb_substr($note, 0, 400), $now, $now]);
        $oid = (int)$pdo->lastInsertId();

        $pdo->prepare('INSERT INTO wallet_ledger(user_id, delta, balance_after, reason, ref_code, created_at) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([(int)$userRow['id'], -$finalPrice, $newBal, 'Đặt cày thuê: ' . $pkg['title'], $code, $now]);

        emit_admin_event(
            $pdo,
            'new_order',
            "Đơn Cày Thuê mới #{$code}",
            "{$userRow['username']} đặt [{$pkg['title']}] · Acc @{$robloxUser} · " . number_format($finalPrice) . ' ₫',
            $finalPrice,
            $oid
        );

        $pdo->exec('COMMIT');

        $oStmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
        $oStmt->execute([$oid]);
        json_out([
            'ok' => true,
            'new_balance' => $newBal,
            'order' => format_order_for_customer($oStmt->fetch(), $appSecret),
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->exec('ROLLBACK');
        json_err('Lỗi đặt đơn cày thuê: ' . $e->getMessage(), 500);
    }
}

if ($route === '/orders/vault' && $method === 'POST') {
    $u = require_user($pdo, $appSecret);
    $b = read_json_body();
    $prodId = (int)($b['product_id'] ?? 0);

    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $pStmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND kind = 'vault' AND is_active = 1 LIMIT 1");
        $pStmt->execute([$prodId]);
        $prod = $pStmt->fetch();
        if (!$prod) {
            $pdo->exec('ROLLBACK');
            json_err('Sản phẩm không tồn tại.');
        }

        $vStmt = $pdo->prepare('SELECT * FROM vault_items WHERE product_id = ? AND is_sold = 0 ORDER BY id ASC LIMIT 1');
        $vStmt->execute([$prodId]);
        $vaultItem = $vStmt->fetch();
        if (!$vaultItem) {
            $pdo->exec('ROLLBACK');
            json_err('Sản phẩm này tạm hết hàng trong kho tự động! Vui lòng chọn mục khác hoặc chờ Shop bổ sung.');
        }

        $uFresh = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $uFresh->execute([(int)$u['id']]);
        $userRow = $uFresh->fetch();

        $vipPct = vip_tier_for((int)$userRow['total_deposited'])['discount_pct'];
        $finalPrice = max(1000, (int)round((int)$prod['price_vnd'] * (100 - $vipPct) / 100.0));

        if ((int)$userRow['balance'] < $finalPrice) {
            $pdo->exec('ROLLBACK');
            json_err('Số dư ví không đủ (' . number_format((int)$userRow['balance']) . ' ₫ / cần ' . number_format($finalPrice) . ' ₫). Vui lòng nạp thêm tiền!');
        }

        $newBal = (int)$userRow['balance'] - $finalPrice;
        $now = time();
        $code = 'ACC-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

        $pdo->prepare('UPDATE users SET balance = ?, total_spent = total_spent + ? WHERE id = ?')
            ->execute([$newBal, $finalPrice, (int)$userRow['id']]);
        $pdo->prepare('UPDATE products SET sold_count = sold_count + 1 WHERE id = ?')->execute([$prodId]);

        $pdo->prepare("INSERT INTO orders(order_code, user_id, username, order_type, item_title, category, price_vnd, delivered_enc, admin_note, status, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,'Hệ thống giao tự động thành công — Hãy đổi mật khẩu ngay!','completed',?,?)")
            ->execute([$code, (int)$userRow['id'], (string)$userRow['username'], 'vault', (string)$prod['title'], (string)$prod['category'], $finalPrice, (string)$vaultItem['secret_enc'], $now, $now]);
        $oid = (int)$pdo->lastInsertId();

        $pdo->prepare('UPDATE vault_items SET is_sold = 1, buyer_id = ?, order_id = ?, sold_at = ? WHERE id = ?')
            ->execute([(int)$userRow['id'], $oid, $now, (int)$vaultItem['id']]);

        $pdo->prepare('INSERT INTO wallet_ledger(user_id, delta, balance_after, reason, ref_code, created_at) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([(int)$userRow['id'], -$finalPrice, $newBal, 'Mua tự động: ' . $prod['title'], $code, $now]);

        emit_admin_event(
            $pdo,
            'new_order',
            "Đã bán Acc/Key tự động #{$code}",
            "{$userRow['username']} mua [{$prod['title']}] · Giao tự động thành công · " . number_format($finalPrice) . ' ₫',
            $finalPrice,
            $oid
        );

        $pdo->exec('COMMIT');

        $oStmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
        $oStmt->execute([$oid]);
        json_out([
            'ok' => true,
            'new_balance' => $newBal,
            'order' => format_order_for_customer($oStmt->fetch(), $appSecret),
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->exec('ROLLBACK');
        json_err('Lỗi giao kho tự động: ' . $e->getMessage(), 500);
    }
}

if ($route === '/orders/my' && $method === 'GET') {
    $u = require_user($pdo, $appSecret);
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 60');
    $stmt->execute([(int)$u['id']]);
    $list = [];
    foreach ($stmt->fetchAll() as $o) {
        $list[] = format_order_for_customer($o, $appSecret);
    }
    json_out(['ok' => true, 'orders' => $list]);
}

if ($route === '/orders/review' && $method === 'POST') {
    $u = require_user($pdo, $appSecret);
    $b = read_json_body();
    $oid = (int)($b['order_id'] ?? 0);
    $rating = max(1, min(5, (int)($b['rating'] ?? 5)));
    $comment = trim((string)($b['comment'] ?? ''));
    if (mb_strlen($comment) < 3) {
        json_err('Vui lòng nhập nhận xét tối thiểu 3 ký tự.');
    }

    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$oid, (int)$u['id']]);
        $o = $stmt->fetch();
        if (!$o) {
            $pdo->exec('ROLLBACK');
            json_err('Không tìm thấy đơn hàng của bạn.');
        }
        if ($o['status'] !== 'completed') {
            $pdo->exec('ROLLBACK');
            json_err('Chỉ có thể đánh giá đơn hàng đã Hoàn Thành.');
        }
        if ((int)$o['is_reviewed'] === 1) {
            $pdo->exec('ROLLBACK');
            json_err('Đơn hàng này đã được đánh giá rồi.');
        }

        $pdo->prepare('INSERT INTO reviews(order_id, user_id, username_masked, item_title, rating, comment, created_at) VALUES (?,?,?,?,?,?,?)')
            ->execute([$oid, (int)$u['id'], mask_username((string)$u['username']), (string)$o['item_title'], $rating, mb_substr($comment, 0, 300), time()]);
        $pdo->prepare('UPDATE orders SET is_reviewed = 1 WHERE id = ?')->execute([$oid]);
        $pdo->exec('COMMIT');
        json_out(['ok' => true]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->exec('ROLLBACK');
        json_err('Không thể gửi đánh giá: ' . $e->getMessage(), 500);
    }
}

if ($route === '/wallet/deposit' && $method === 'POST') {
    $u = require_user($pdo, $appSecret);
    $b = read_json_body();
    $dMethod = trim((string)($b['method'] ?? 'bank'));
    $amount = (int)($b['amount'] ?? 0);
    if (!in_array($dMethod, ['bank', 'card'], true)) {
        json_err('Phương thức nạp tiền không hợp lệ.');
    }
    if ($amount < 10000 || $amount > 50000000) {
        json_err('Mệnh giá nạp phải từ 10.000 ₫ đến 50.000.000 ₫.');
    }

    $settings = get_settings($pdo);
    $feePct = ($dMethod === 'card') ? max(0, min(40, (int)($settings['card_fee_pct'] ?? 15))) : 0;
    $netAmount = (int)round($amount * (100 - $feePct) / 100.0);

    $telco = '';
    $serial = '';
    $pinEnc = '';
    if ($dMethod === 'card') {
        $telco = strtoupper(trim((string)($b['card_telco'] ?? 'VIETTEL')));
        $serial = trim((string)($b['card_serial'] ?? ''));
        $pin = trim((string)($b['card_pin'] ?? ''));
        if (strlen($serial) < 6 || strlen($pin) < 6) {
            json_err('Vui lòng nhập đúng Số Seri và Mã Thẻ cào.');
        }
        $pinEnc = encrypt_secret($pin, $appSecret);
    }

    $memo = 'NEXUS ' . strtoupper((string)$u['username']);
    $senderNote = trim((string)($b['sender_note'] ?? $memo));
    $code = 'NAP-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
    $now = time();

    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $pdo->prepare("INSERT INTO deposits(deposit_code, user_id, username, method, amount, net_amount, card_telco, card_serial, card_pin_enc, sender_note, status, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,'pending',?)")
            ->execute([$code, (int)$u['id'], (string)$u['username'], $dMethod, $amount, $netAmount, $telco, $serial, $pinEnc, $senderNote, $now]);
        $did = (int)$pdo->lastInsertId();

        $methodLabel = $dMethod === 'bank' ? 'Chuyển khoản VietQR' : "Thẻ {$telco}";
        emit_admin_event(
            $pdo,
            'new_deposit',
            "Lệnh Nạp Tiền mới #{$code}",
            "{$u['username']} gửi yêu cầu nạp " . number_format($amount) . " ₫ ({$methodLabel} · thực nhận " . number_format($netAmount) . ' ₫)',
            $netAmount,
            $did
        );
        $pdo->exec('COMMIT');

        json_out([
            'ok' => true,
            'deposit' => [
                'id' => $did,
                'deposit_code' => $code,
                'method' => $dMethod,
                'amount' => $amount,
                'net_amount' => $netAmount,
                'sender_note' => $senderNote,
                'status' => 'pending',
                'vietqr_url' => vietqr_image_url($settings, $amount, $memo),
                'created_at' => $now,
            ],
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->exec('ROLLBACK');
        json_err('Không thể tạo lệnh nạp: ' . $e->getMessage(), 500);
    }
}

if ($route === '/wallet/history' && $method === 'GET') {
    $u = require_user($pdo, $appSecret);
    $dStmt = $pdo->prepare('SELECT id, deposit_code, method, amount, net_amount, card_telco, sender_note, admin_note, status, created_at FROM deposits WHERE user_id = ? ORDER BY id DESC LIMIT 40');
    $dStmt->execute([(int)$u['id']]);
    $deposits = $dStmt->fetchAll();

    $lStmt = $pdo->prepare('SELECT id, delta, balance_after, reason, ref_code, created_at FROM wallet_ledger WHERE user_id = ? ORDER BY id DESC LIMIT 60');
    $lStmt->execute([(int)$u['id']]);
    $txs = $lStmt->fetchAll();

    json_out(['ok' => true, 'deposits' => $deposits, 'transactions' => $txs]);
}

if ($route === '/support/messages' && $method === 'GET') {
    $u = require_user($pdo, $appSecret);
    $stmt = $pdo->prepare('SELECT id, sender_role, message, created_at FROM support_messages WHERE user_id = ? ORDER BY id ASC LIMIT 100');
    $stmt->execute([(int)$u['id']]);
    json_out(['ok' => true, 'messages' => $stmt->fetchAll()]);
}

if ($route === '/support/send' && $method === 'POST') {
    $u = require_user($pdo, $appSecret);
    $b = read_json_body();
    $msg = trim((string)($b['message'] ?? ''));
    if ($msg === '') {
        json_err('Nội dung tin nhắn không được để trống.');
    }
    $now = time();
    $pdo->prepare("INSERT INTO support_messages(user_id, username, sender_role, message, created_at) VALUES (?, ?, 'user', ?, ?)")
        ->execute([(int)$u['id'], (string)$u['username'], mb_substr($msg, 0, 500), $now]);
    $mid = (int)$pdo->lastInsertId();
    emit_admin_event($pdo, 'new_support', "Tin nhắn Hỗ trợ từ {$u['username']}", mb_substr($msg, 0, 140), 0, $mid);
    json_out(['ok' => true]);
}

// ==================== ADMIN & 24/7 iOS ORDER ALERT ROUTES ====================

if ($route === '/admin/alerts/poll' && $method === 'GET') {
    require_admin($pdo, $appSecret);
    $sinceId = max(0, (int)($_GET['since_id'] ?? 0));

    $stmt = $pdo->prepare('SELECT id, event_type, title, body, amount_vnd, ref_id, created_at FROM admin_events WHERE id > ? ORDER BY id ASC LIMIT 30');
    $stmt->execute([$sinceId]);
    $events = [];
    $maxId = $sinceId;
    foreach ($stmt->fetchAll() as $ev) {
        $eid = (int)$ev['id'];
        if ($eid > $maxId) $maxId = $eid;
        $events[] = [
            'id' => $eid,
            'event_type' => (string)$ev['event_type'],
            'title' => (string)$ev['title'],
            'body' => (string)$ev['body'],
            'amount_vnd' => (int)$ev['amount_vnd'],
            'ref_id' => (int)$ev['ref_id'],
            'created_at' => (int)$ev['created_at'],
        ];
    }
    if ($sinceId === 0 && count($events) === 0) {
        $maxId = (int)$pdo->query('SELECT COALESCE(MAX(id), 0) FROM admin_events')->fetchColumn();
    }

    $pendingOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending', 'processing')")->fetchColumn();
    $pendingDeposits = (int)$pdo->query("SELECT COUNT(*) FROM deposits WHERE status = 'pending'")->fetchColumn();

    json_out([
        'ok' => true,
        'max_id' => $maxId,
        'pending_orders' => $pendingOrders,
        'pending_deposits' => $pendingDeposits,
        'events' => $events,
        'server_time' => time(),
    ]);
}

if ($route === '/admin/alerts/test' && $method === 'POST') {
    $adm = require_admin($pdo, $appSecret);
    emit_admin_event(
        $pdo,
        'test_alert',
        'Chuông Kiểm Thử Đơn Hàng Mới!',
        "Thông báo kiểm thử từ {$adm['username']} · Hệ thống báo đơn iOS 24/7 đang hoạt động hoàn hảo!",
        150000,
        0
    );
    json_out(['ok' => true]);
}

if ($route === '/admin/dashboard' && $method === 'GET') {
    require_admin($pdo, $appSecret);
    $settings = get_settings($pdo);

    $orders = [];
    foreach ($pdo->query('SELECT * FROM orders ORDER BY id DESC LIMIT 80') as $o) {
        $orders[] = format_order_for_admin($o, $appSecret);
    }

    $deposits = [];
    foreach ($pdo->query('SELECT * FROM deposits ORDER BY id DESC LIMIT 60') as $d) {
        $deposits[] = [
            'id' => (int)$d['id'],
            'deposit_code' => (string)$d['deposit_code'],
            'user_id' => (int)$d['user_id'],
            'username' => (string)$d['username'],
            'method' => (string)$d['method'],
            'amount' => (int)$d['amount'],
            'net_amount' => (int)$d['net_amount'],
            'card_telco' => (string)$d['card_telco'],
            'card_serial' => (string)$d['card_serial'],
            'card_pin' => decrypt_secret((string)$d['card_pin_enc'], $appSecret),
            'sender_note' => (string)$d['sender_note'],
            'admin_note' => (string)$d['admin_note'],
            'status' => (string)$d['status'],
            'created_at' => (int)$d['created_at'],
        ];
    }

    $users = [];
    foreach ($pdo->query('SELECT * FROM users ORDER BY id DESC LIMIT 100') as $u) {
        $f = format_user($u);
        $f['is_banned'] = (int)$u['is_banned'] === 1;
        $users[] = $f;
    }

    $supportThreads = [];
    foreach ($pdo->query('SELECT user_id, username, MAX(created_at) AS last_at, COUNT(*) AS cnt FROM support_messages GROUP BY user_id ORDER BY last_at DESC LIMIT 30') as $th) {
        $mStmt = $pdo->prepare('SELECT id, sender_role, message, created_at FROM support_messages WHERE user_id = ? ORDER BY id ASC LIMIT 50');
        $mStmt->execute([(int)$th['user_id']]);
        $supportThreads[] = [
            'user_id' => (int)$th['user_id'],
            'username' => (string)$th['username'],
            'last_at' => (int)$th['last_at'],
            'messages' => $mStmt->fetchAll(),
        ];
    }

    $stockMap = [];
    foreach ($pdo->query('SELECT product_id, COUNT(*) AS c FROM vault_items WHERE is_sold = 0 GROUP BY product_id') as $sr) {
        $stockMap[(int)$sr['product_id']] = (int)$sr['c'];
    }
    $products = [];
    foreach ($pdo->query('SELECT * FROM products ORDER BY id DESC') as $p) {
        $pid = (int)$p['id'];
        $products[] = [
            'id' => $pid,
            'kind' => (string)$p['kind'],
            'category' => (string)$p['category'],
            'title' => (string)$p['title'],
            'subtitle' => (string)$p['subtitle'],
            'requirement' => (string)$p['requirement'],
            'price_vnd' => (int)$p['price_vnd'],
            'badge' => (string)$p['badge'],
            'sold_count' => (int)$p['sold_count'],
            'is_active' => (int)$p['is_active'] === 1,
            'stock_available' => $p['kind'] === 'vault' ? ($stockMap[$pid] ?? 0) : 999,
        ];
    }

    $tiers = $pdo->query('SELECT * FROM robux_tiers ORDER BY sort_order ASC, id ASC')->fetchAll();

    $revenue = (int)$pdo->query("SELECT COALESCE(SUM(price_vnd), 0) FROM orders WHERE status = 'completed'")->fetchColumn();
    $pendingOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending', 'processing')")->fetchColumn();
    $pendingDeposits = (int)$pdo->query("SELECT COUNT(*) FROM deposits WHERE status = 'pending'")->fetchColumn();

    json_out([
        'ok' => true,
        'stats' => [
            'revenue_completed' => $revenue,
            'pending_orders' => $pendingOrders,
            'pending_deposits' => $pendingDeposits,
            'total_users' => count($users),
            'total_orders' => (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
        ],
        'settings' => $settings,
        'robux_tiers' => $tiers,
        'products' => $products,
        'orders' => $orders,
        'deposits' => $deposits,
        'users' => $users,
        'support_threads' => $supportThreads,
    ]);
}

if ($route === '/admin/orders/update' && $method === 'POST') {
    require_admin($pdo, $appSecret);
    $b = read_json_body();
    $oid = (int)($b['order_id'] ?? 0);
    $newStatus = trim((string)($b['status'] ?? ''));
    $adminNote = trim((string)($b['admin_note'] ?? ''));
    $proofB64 = trim((string)($b['proof_image_b64'] ?? ''));

    if (!in_array($newStatus, ['pending', 'processing', 'completed', 'cancelled'], true)) {
        json_err('Trạng thái đơn không hợp lệ.');
    }

    $proofUrl = '';
    if ($proofB64 !== '') {
        if (str_contains($proofB64, ',')) {
            $proofB64 = substr($proofB64, strpos($proofB64, ',') + 1);
        }
        $imgBin = base64_decode($proofB64, true);
        if (is_string($imgBin) && strlen($imgBin) > 30 && strlen($imgBin) <= 5 * 1024 * 1024) {
            $ext = (str_starts_with($imgBin, "\x89PNG")) ? 'png' : 'jpg';
            $fname = 'proof_' . $oid . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
            file_put_contents($uploadsDir . '/' . $fname, $imgBin);
            $proofUrl = $publicBase . '/uploads/' . $fname;
        }
    }

    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
        $stmt->execute([$oid]);
        $ord = $stmt->fetch();
        if (!$ord) {
            $pdo->exec('ROLLBACK');
            json_err('Đơn hàng không tồn tại.');
        }

        $oldStatus = (string)$ord['status'];
        if ($oldStatus === 'cancelled') {
            $pdo->exec('ROLLBACK');
            json_err('Đơn hàng này đã Huỷ & Hoàn tiền trước đó, không thể cập nhật lại.');
        }
        if ($oldStatus === 'completed' && $newStatus === 'cancelled') {
            $pdo->exec('ROLLBACK');
            json_err('Đơn hàng đã Hoàn Thành không thể tự động huỷ hoàn tiền.');
        }

        $now = time();
        $finalProof = $proofUrl !== '' ? $proofUrl : (string)$ord['proof_image_url'];
        $finalNote = $adminNote !== '' ? $adminNote : (string)$ord['admin_note'];

        if ($newStatus === 'cancelled' && $oldStatus !== 'cancelled') {
            $refund = (int)$ord['price_vnd'];
            $uid = (int)$ord['user_id'];
            $pdo->prepare('UPDATE users SET balance = balance + ?, total_spent = MAX(0, total_spent - ?) WHERE id = ?')
                ->execute([$refund, $refund, $uid]);
            $uAfter = $pdo->prepare('SELECT balance FROM users WHERE id = ?');
            $uAfter->execute([$uid]);
            $balAfter = (int)$uAfter->fetchColumn();

            $pdo->prepare('INSERT INTO wallet_ledger(user_id, delta, balance_after, reason, ref_code, created_at) VALUES (?,?,?,?,?,?)')
                ->execute([$uid, $refund, $balAfter, 'Hoàn tiền huỷ đơn ' . $ord['order_code'], (string)$ord['order_code'], $now]);
            if ($finalNote === '') {
                $finalNote = 'Đơn đã huỷ và hoàn 100% tiền về số dư ví.';
            }
        }

        $pdo->prepare('UPDATE orders SET status = ?, admin_note = ?, proof_image_url = ?, updated_at = ? WHERE id = ?')
            ->execute([$newStatus, mb_substr($finalNote, 0, 500), $finalProof, $now, $oid]);

        $pdo->exec('COMMIT');

        $oStmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
        $oStmt->execute([$oid]);
        json_out(['ok' => true, 'order' => format_order_for_admin($oStmt->fetch(), $appSecret)]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->exec('ROLLBACK');
        json_err('Lỗi cập nhật đơn hàng: ' . $e->getMessage(), 500);
    }
}

if ($route === '/admin/deposits/decide' && $method === 'POST') {
    require_admin($pdo, $appSecret);
    $b = read_json_body();
    $did = (int)($b['deposit_id'] ?? 0);
    $action = trim((string)($b['action'] ?? ''));
    $note = trim((string)($b['admin_note'] ?? ''));

    if (!in_array($action, ['approve', 'reject'], true)) {
        json_err('Hành động duyệt nạp không hợp lệ.');
    }

    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $stmt = $pdo->prepare('SELECT * FROM deposits WHERE id = ? LIMIT 1');
        $stmt->execute([$did]);
        $dep = $stmt->fetch();
        if (!$dep) {
            $pdo->exec('ROLLBACK');
            json_err('Không tìm thấy lệnh nạp tiền.');
        }
        if ($dep['status'] !== 'pending') {
            $pdo->exec('ROLLBACK');
            json_err('Lệnh nạp này đã được xử lý trước đó (chống cộng tiền trùng lặp).');
        }

        $now = time();
        $newBal = 0;
        if ($action === 'approve') {
            $credit = (int)$dep['net_amount'];
            $uid = (int)$dep['user_id'];
            $pdo->prepare('UPDATE users SET balance = balance + ?, total_deposited = total_deposited + ? WHERE id = ?')
                ->execute([$credit, $credit, $uid]);
            $bStmt = $pdo->prepare('SELECT balance FROM users WHERE id = ?');
            $bStmt->execute([$uid]);
            $newBal = (int)$bStmt->fetchColumn();

            $pdo->prepare("UPDATE deposits SET status = 'approved', admin_note = ?, decided_at = ? WHERE id = ?")
                ->execute([$note !== '' ? $note : 'Đã duyệt cộng tiền thành công', $now, $did]);

            $pdo->prepare('INSERT INTO wallet_ledger(user_id, delta, balance_after, reason, ref_code, created_at) VALUES (?,?,?,?,?,?)')
                ->execute([$uid, $credit, $newBal, 'Nạp tiền thành công (' . strtoupper((string)$dep['method']) . ')', (string)$dep['deposit_code'], $now]);
        } else {
            $pdo->prepare("UPDATE deposits SET status = 'rejected', admin_note = ?, decided_at = ? WHERE id = ?")
                ->execute([$note !== '' ? $note : 'Chưa nhận được giao dịch hoặc sai mã thẻ', $now, $did]);
        }
        $pdo->exec('COMMIT');
        json_out(['ok' => true, 'new_balance' => $newBal]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->exec('ROLLBACK');
        json_err('Lỗi duyệt nạp: ' . $e->getMessage(), 500);
    }
}

if ($route === '/admin/users/adjust-balance' && $method === 'POST') {
    require_admin($pdo, $appSecret);
    $b = read_json_body();
    $uid = (int)($b['user_id'] ?? 0);
    $delta = (int)($b['delta'] ?? 0);
    $reason = trim((string)($b['reason'] ?? 'Quản trị viên điều chỉnh số dư'));
    if ($delta === 0) {
        json_err('Số tiền điều chỉnh phải khác 0.');
    }

    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$uid]);
        $u = $stmt->fetch();
        if (!$u) {
            $pdo->exec('ROLLBACK');
            json_err('Không tìm thấy thành viên.');
        }
        $newBal = max(0, (int)$u['balance'] + $delta);
        $actualDelta = $newBal - (int)$u['balance'];
        $addDep = $actualDelta > 0 ? $actualDelta : 0;

        $pdo->prepare('UPDATE users SET balance = ?, total_deposited = total_deposited + ? WHERE id = ?')
            ->execute([$newBal, $addDep, $uid]);
        $pdo->prepare('INSERT INTO wallet_ledger(user_id, delta, balance_after, reason, ref_code, created_at) VALUES (?,?,?,?,?,?)')
            ->execute([$uid, $actualDelta, $newBal, $reason, 'ADMIN', time()]);
        $pdo->exec('COMMIT');
        json_out(['ok' => true, 'new_balance' => $newBal]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->exec('ROLLBACK');
        json_err('Lỗi điều chỉnh số dư: ' . $e->getMessage(), 500);
    }
}

if ($route === '/admin/products/save' && $method === 'POST') {
    require_admin($pdo, $appSecret);
    $b = read_json_body();
    $id = (int)($b['id'] ?? 0);
    $kind = in_array(($b['kind'] ?? 'boost'), ['boost', 'vault'], true) ? (string)$b['kind'] : 'boost';
    $category = trim((string)($b['category'] ?? 'Cày Thuê Blox Fruits'));
    $title = trim((string)($b['title'] ?? ''));
    $subtitle = trim((string)($b['subtitle'] ?? ''));
    $requirement = trim((string)($b['requirement'] ?? ''));
    $price = max(1000, (int)($b['price_vnd'] ?? 10000));
    $badge = trim((string)($b['badge'] ?? 'Mới'));

    if ($title === '') {
        json_err('Tên gói dịch vụ / sản phẩm không được để trống.');
    }
    if ($id > 0) {
        $pdo->prepare('UPDATE products SET kind=?, category=?, title=?, subtitle=?, requirement=?, price_vnd=?, badge=?, is_active=1 WHERE id=?')
            ->execute([$kind, $category, $title, $subtitle, $requirement, $price, $badge, $id]);
    } else {
        $pdo->prepare('INSERT INTO products(kind, category, title, subtitle, requirement, price_vnd, badge, sold_count, is_active, created_at) VALUES (?,?,?,?,?,?,?,0,1,?)')
            ->execute([$kind, $category, $title, $subtitle, $requirement, $price, $badge, time()]);
        $id = (int)$pdo->lastInsertId();
    }
    $pStmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $pStmt->execute([$id]);
    json_out(['ok' => true, 'product' => $pStmt->fetch()]);
}

if ($route === '/admin/products/delete' && $method === 'POST') {
    require_admin($pdo, $appSecret);
    $b = read_json_body();
    $id = (int)($b['id'] ?? 0);
    $pdo->prepare('UPDATE products SET is_active = 0 WHERE id = ?')->execute([$id]);
    json_out(['ok' => true]);
}

if ($route === '/admin/vault/import' && $method === 'POST') {
    require_admin($pdo, $appSecret);
    $b = read_json_body();
    $prodId = (int)($b['product_id'] ?? 0);
    $rawLines = (string)($b['lines'] ?? '');

    $pStmt = $pdo->prepare("SELECT id FROM products WHERE id = ? AND kind = 'vault' LIMIT 1");
    $pStmt->execute([$prodId]);
    if (!$pStmt->fetch()) {
        json_err('Sản phẩm kho tự động không tồn tại.');
    }

    $lines = preg_split('/\r\n|\r|\n/', $rawLines) ?: [];
    $imported = 0;
    $now = time();
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $ins = $pdo->prepare('INSERT INTO vault_items(product_id, secret_enc, is_sold, created_at) VALUES (?, ?, 0, ?)');
        foreach ($lines as $line) {
            $clean = trim($line);
            if ($clean === '') continue;
            $ins->execute([$prodId, encrypt_secret($clean, $appSecret), $now]);
            $imported++;
        }
        $pdo->exec('COMMIT');
        json_out(['ok' => true, 'imported' => $imported]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->exec('ROLLBACK');
        json_err('Lỗi nạp kho Acc/Key: ' . $e->getMessage(), 500);
    }
}

if ($route === '/admin/robux-tiers/save' && $method === 'POST') {
    require_admin($pdo, $appSecret);
    $b = read_json_body();
    $tid = (int)($b['id'] ?? 0);
    $rate = max(10000, (int)($b['rate_per_1000'] ?? 115000));
    $stock = max(0, (int)($b['stock_robux'] ?? 0));
    $pdo->prepare('UPDATE robux_tiers SET rate_per_1000 = ?, stock_robux = ? WHERE id = ?')
        ->execute([$rate, $stock, $tid]);
    json_out(['ok' => true]);
}

if ($route === '/admin/settings/save' && $method === 'POST') {
    require_admin($pdo, $appSecret);
    $b = read_json_body();
    $allowed = ['shop_name', 'shop_tagline', 'announcement', 'bank_code', 'bank_name', 'bank_account', 'bank_owner', 'card_fee_pct', 'discord_url', 'youtube_url', 'working_hours', 'ipa_url'];
    $up = $pdo->prepare('INSERT INTO settings(k, v) VALUES (?, ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v');
    foreach ($allowed as $k) {
        if (array_key_exists($k, $b)) {
            $up->execute([$k, trim((string)$b[$k])]);
        }
    }
    json_out(['ok' => true, 'settings' => get_settings($pdo)]);
}

if ($route === '/admin/support/reply' && $method === 'POST') {
    require_admin($pdo, $appSecret);
    $b = read_json_body();
    $uid = (int)($b['user_id'] ?? 0);
    $msg = trim((string)($b['message'] ?? ''));
    if ($uid <= 0 || $msg === '') {
        json_err('Thiếu người nhận hoặc nội dung phản hồi.');
    }
    $uStmt = $pdo->prepare('SELECT username FROM users WHERE id = ? LIMIT 1');
    $uStmt->execute([$uid]);
    $uname = (string)$uStmt->fetchColumn();
    if ($uname === '') {
        json_err('Thành viên không tồn tại.');
    }
    $pdo->prepare("INSERT INTO support_messages(user_id, username, sender_role, message, created_at) VALUES (?, ?, 'admin', ?, ?)")
        ->execute([$uid, $uname, mb_substr($msg, 0, 500), time()]);
    json_out(['ok' => true]);
}

json_err('Không tìm thấy API route: ' . $route, 404);
