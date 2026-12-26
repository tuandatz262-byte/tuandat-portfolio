<?php
declare(strict_types=1);

/**
 * APEX AI Telegram Bot Studio — Webhook & Fome Admin API (PHP 8 + SQLite WAL)
 * Every incoming message reads the active Fome fresh from SQLite and enforces 100% compliance.
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$storageDir = getenv('BOT_STORAGE_DIR') ?: (__DIR__ . '/storage');
if (!is_dir($storageDir)) {
    @mkdir($storageDir, 0755, true);
}
if (!is_file($storageDir . '/.htaccess')) {
    @file_put_contents($storageDir . '/.htaccess', "Options -Indexes\nRequire all denied\n");
}
if (!is_file($storageDir . '/index.html')) {
    @file_put_contents($storageDir . '/index.html', '');
}

$envPath = $storageDir . '/env.php';
$env = is_file($envPath) ? (array)(require $envPath) : [];

function json_out(array $data, int $status = 200): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function open_db(string $storageDir, array $env): PDO {
    $pdo = new PDO('sqlite:' . $storageDir . '/bot.sqlite', null, null, [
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
        CREATE TABLE IF NOT EXISTS fome_history (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            content TEXT NOT NULL,
            chars INTEGER NOT NULL,
            created_at TEXT NOT NULL
        );
        CREATE TABLE IF NOT EXISTS chat_messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            chat_id TEXT NOT NULL,
            role TEXT NOT NULL,
            content TEXT NOT NULL,
            created_at TEXT NOT NULL
        );
        CREATE INDEX IF NOT EXISTS idx_chat_messages_chat ON chat_messages(chat_id, id);
        CREATE TABLE IF NOT EXISTS processed_updates (
            update_id INTEGER PRIMARY KEY,
            created_at INTEGER NOT NULL
        );
        CREATE TABLE IF NOT EXISTS message_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            chat_id TEXT NOT NULL,
            sender_name TEXT NOT NULL,
            user_text TEXT NOT NULL,
            bot_reply TEXT NOT NULL,
            model_used TEXT NOT NULL,
            latency_ms INTEGER NOT NULL,
            status TEXT NOT NULL,
            created_at TEXT NOT NULL
        );
    SQL);

    $defaults = [
        'app_secret'         => (string)($env['APP_SECRET'] ?? bin2hex(random_bytes(24))),
        'webhook_secret'     => bin2hex(random_bytes(16)),
        'bot_enabled'        => '1',
        'bot_token'          => (string)($env['TG_BOT_TOKEN'] ?? ''),
        'bot_username'       => '',
        'bot_name'           => 'Telegram Bot',
        'ai_base_url'        => rtrim((string)($env['AI_BASE_URL'] ?? 'https://codex.fosta.app/v1'), '/'),
        'ai_api_key'         => (string)($env['AI_API_KEY'] ?? ''),
        'ai_model'           => (string)($env['AI_MODEL'] ?? 'claude-sonnet-5'),
        'max_history_turns'  => '10',
        'last_update_offset' => '0',
        'fome'               => "Bạn là trợ lý AI chuyên nghiệp trên Telegram.\n- Luôn đọc kỹ tin nhắn của người dùng và trả lời chính xác, rõ ràng bằng tiếng Việt.\n- Giữ thái độ lịch sự, ngắn gọn, đi thẳng vào trọng tâm.",
        'fome_updated_at'    => gmdate('Y-m-d\TH:i:s\Z'),
    ];

    $ins = $pdo->prepare('INSERT OR IGNORE INTO settings(key, val) VALUES(:k, :v)');
    foreach ($defaults as $k => $v) {
        $ins->execute([':k' => $k, ':v' => $v]);
    }

    // Backfill empty token/key if newly provided in env.php
    if (!empty($env['TG_BOT_TOKEN']) && get_setting($pdo, 'bot_token') === '') {
        set_setting($pdo, 'bot_token', (string)$env['TG_BOT_TOKEN']);
    }
    if (!empty($env['AI_API_KEY']) && get_setting($pdo, 'ai_api_key') === '') {
        set_setting($pdo, 'ai_api_key', (string)$env['AI_API_KEY']);
    }
    if (get_setting($pdo, 'admin_password_hash') === '') {
        $initPw = (string)($env['ADMIN_PASSWORD'] ?? 'admin@2026');
        set_setting($pdo, 'admin_password_hash', password_hash($initPw, PASSWORD_DEFAULT));
    }

    return $pdo;
}

function get_setting(PDO $pdo, string $key, string $default = ''): string {
    $st = $pdo->prepare('SELECT val FROM settings WHERE key = :k LIMIT 1');
    $st->execute([':k' => $key]);
    $row = $st->fetch();
    return $row !== false ? (string)$row['val'] : $default;
}

function set_setting(PDO $pdo, string $key, string $val): void {
    $st = $pdo->prepare('INSERT INTO settings(key, val) VALUES(:k, :v) ON CONFLICT(key) DO UPDATE SET val = excluded.val');
    $st->execute([':k' => $key, ':v' => $val]);
}

function mask_secret(string $s): string {
    $len = strlen($s);
    if ($len === 0) return '';
    if ($len <= 10) return substr($s, 0, 2) . '***';
    return substr($s, 0, 6) . '••••••••' . substr($s, -4);
}

function make_token(string $secret): string {
    $exp = time() + 86400 * 30;
    $payload = 'admin|' . $exp;
    return base64_encode($payload) . '.' . hash_hmac('sha256', $payload, $secret);
}

function check_auth(PDO $pdo): bool {
    $secret = get_setting($pdo, 'app_secret');
    $hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    $tok = '';
    if (preg_match('/^Bearer\s+(.+)$/i', trim($hdr), $m)) {
        $tok = trim($m[1]);
    } elseif (!empty($_COOKIE['tg_studio_token'])) {
        $tok = (string)$_COOKIE['tg_studio_token'];
    } elseif (!empty($_GET['token'])) {
        $tok = (string)$_GET['token'];
    }
    if ($tok === '' || !str_contains($tok, '.')) return false;
    [$b64, $sig] = explode('.', $tok, 2);
    $payload = base64_decode($b64, true);
    if (!is_string($payload) || !str_starts_with($payload, 'admin|')) return false;
    $expected = hash_hmac('sha256', $payload, $secret);
    if (!hash_equals($expected, $sig)) return false;
    $exp = (int)substr($payload, 6);
    return $exp > time();
}

function require_admin(PDO $pdo): void {
    if (!check_auth($pdo)) {
        json_out(['ok' => false, 'error' => 'Phiên đăng nhập hết hạn hoặc chưa đăng nhập Admin.'], 401);
    }
}

function read_json_body(): array {
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || trim($raw) === '') return [];
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function normalize_fome_text(string $raw): string {
    if (str_starts_with($raw, "\xEF\xBB\xBF")) {
        $raw = substr($raw, 3);
    }
    $raw = str_replace(["\r\n", "\r"], "\n", $raw);
    return trim($raw);
}

function detect_public_base_url(): string {
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'nexusaivn.site';
    if ($host !== '127.0.0.1' && !str_starts_with($host, '127.0.0.1:') && !str_starts_with($host, 'localhost')) {
        $proto = 'https';
    }
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/api.php')), '/');
    return $proto . '://' . $host . $dir;
}

function tg_api_call(PDO $pdo, array $env, string $method, array $params = [], int $timeout = 15): array {
    $token = get_setting($pdo, 'bot_token');
    if ($token === '') {
        return ['ok' => false, 'description' => 'Chưa cấu hình Telegram Bot Token'];
    }
    $apiBase = (string)($env['TG_API_BASE'] ?? 'https://api.telegram.org/bot');
    $url = $apiBase . $token . '/' . $method;

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => json_encode($params, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_CONNECTTIMEOUT => 8,
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if (!is_string($raw) || $raw === '') {
        return ['ok' => false, 'description' => 'Lỗi kết nối Telegram API: ' . $err];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : ['ok' => false, 'description' => 'Phản hồi không hợp lệ từ Telegram'];
}

function tg_download_file(PDO $pdo, array $env, string $fileId, int $maxBytes = 1572864): ?array {
    $info = tg_api_call($pdo, $env, 'getFile', ['file_id' => $fileId], 10);
    $filePath = $info['result']['file_path'] ?? '';
    if (empty($info['ok']) || $filePath === '') return null;
    $size = (int)($info['result']['file_size'] ?? 0);
    if ($size > $maxBytes) return null;

    $token = get_setting($pdo, 'bot_token');
    $fileBase = str_contains((string)($env['TG_API_BASE'] ?? ''), '127.0.0.1')
        ? rtrim((string)$env['TG_API_BASE'], '/bot') . '/file/bot'
        : 'https://api.telegram.org/file/bot';
    $ch = curl_init($fileBase . $token . '/' . ltrim($filePath, '/'));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 12,
    ]);
    $bytes = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if (!is_string($bytes) || $code !== 200) return null;
    return ['bytes' => $bytes, 'path' => $filePath];
}

function build_strict_system_prompt(string $fome): string {
    $clean = trim($fome);
    if ($clean === '') {
        return 'Bạn là trợ lý AI hữu ích trên Telegram. Hãy trả lời chính xác, lịch sự và rõ ràng.';
    }
    return "BẠN LÀ BOT TELEGRAM HOẠT ĐỘNG THEO BẢN FOME (QUY TẮC BẮT BUỘC 100%) DƯỚI ĐÂY.\n"
        . "MỖI KHI ĐỌC VÀ TRẢ LỜI TIN NHẮN CỦA NGƯỜI DÙNG, BẠN BẮT BUỘC PHẢI ĐỌC KỸ QUA TOÀN BỘ <FOME_RULES> VÀ THỰC HIỆN ĐÚNG 100% MỌI QUY TẮC, VAI TRÒ, GIỌNG ĐIỆU, XƯNG HÔ, CẤU TRÚC ĐẦU RA VÀ RÀNG BUỘC TRONG ĐÓ.\n"
        . "TUYỆT ĐỐI KHÔNG ĐƯỢC BỎ QUA, LÀM TRÁI HOẶC TỰ Ý THAY ĐỔI BẤT KỲ YÊU CẦU NÀO TRONG FOME:\n\n"
        . "<FOME_RULES>\n"
        . $clean . "\n"
        . "</FOME_RULES>";
}

function parse_ai_response_body(string $raw, bool $isAnthropic): string {
    $trimmed = trim($raw);
    if ($trimmed === '') return '';

    // 1. Standard JSON payload
    if (str_starts_with($trimmed, '{')) {
        $json = json_decode($trimmed, true);
        if (is_array($json)) {
            if ($isAnthropic && !empty($json['content']) && is_array($json['content'])) {
                $parts = [];
                foreach ($json['content'] as $blk) {
                    if (($blk['type'] ?? '') === 'text' && isset($blk['text'])) {
                        $parts[] = (string)$blk['text'];
                    }
                }
                if ($parts) return trim(implode('', $parts));
            }
            $choiceContent = $json['choices'][0]['message']['content'] ?? null;
            if (is_string($choiceContent)) return trim($choiceContent);
            if (isset($json['output_text']) && is_string($json['output_text'])) return trim($json['output_text']);
        }
    }

    // 2. SSE stream payload (data: {...} lines for both Anthropic /v1/messages and OpenAI /v1/chat/completions)
    $chunks = [];
    foreach (explode("\n", $raw) as $line) {
        $line = trim($line);
        if (!str_starts_with($line, 'data:')) continue;
        $dataStr = trim(substr($line, 5));
        if ($dataStr === '' || $dataStr === '[DONE]') continue;
        $ev = json_decode($dataStr, true);
        if (!is_array($ev)) continue;
        if (($ev['type'] ?? '') === 'content_block_delta' && isset($ev['delta']['text'])) {
            $chunks[] = (string)$ev['delta']['text'];
        } elseif (isset($ev['choices'][0]['delta']['content']) && is_string($ev['choices'][0]['delta']['content'])) {
            $chunks[] = $ev['choices'][0]['delta']['content'];
        } elseif (($ev['type'] ?? '') === 'response.output_text.delta' && isset($ev['delta'])) {
            $chunks[] = (string)$ev['delta'];
        }
    }
    return trim(implode('', $chunks));
}

function invoke_single_ai_model(string $baseUrl, string $apiKey, string $model, string $systemPrompt, array $history, string $userText, ?array $imagePayload = null, int $timeoutSec = 24): array {
    $isClaude = str_starts_with($model, 'claude-');
    $endpoint = $isClaude ? ($baseUrl . '/messages') : ($baseUrl . '/chat/completions');

    if ($isClaude) {
        $msgs = [];
        foreach ($history as $h) {
            $role = ($h['role'] === 'assistant') ? 'assistant' : 'user';
            if ($msgs && $msgs[count($msgs) - 1]['role'] === $role) {
                $msgs[count($msgs) - 1]['content'] .= "\n" . $h['content'];
            } else {
                $msgs[] = ['role' => $role, 'content' => (string)$h['content']];
            }
        }
        if ($msgs && $msgs[count($msgs) - 1]['role'] === 'user') {
            $msgs[] = ['role' => 'assistant', 'content' => 'Đã rõ.'];
        }
        if ($imagePayload !== null) {
            $userContent = [
                [
                    'type'   => 'image',
                    'source' => [
                        'type'       => 'base64',
                        'media_type' => $imagePayload['mime'],
                        'data'       => $imagePayload['b64'],
                    ],
                ],
                ['type' => 'text', 'text' => $userText !== '' ? $userText : 'Hãy xem ảnh này và phản hồi đúng 100% theo FOME.'],
            ];
        } else {
            $userContent = $userText;
        }
        $msgs[] = ['role' => 'user', 'content' => $userContent];

        $payload = [
            'model'      => $model,
            'max_tokens' => 4096,
            'system'     => $systemPrompt,
            'messages'   => $msgs,
        ];
    } else {
        $msgs = [['role' => 'system', 'content' => $systemPrompt]];
        foreach ($history as $h) {
            $msgs[] = [
                'role'    => ($h['role'] === 'assistant') ? 'assistant' : 'user',
                'content' => (string)$h['content'],
            ];
        }
        if (count($history) > 0) {
            $msgs[] = [
                'role'    => 'system',
                'content' => 'NHẮC LẠI BẮT BUỘC: Phải kiểm tra và tuân thủ đúng 100% toàn bộ <FOME_RULES> ở đầu cuộc hội thoại cho câu trả lời tiếp theo.',
            ];
        }
        if ($imagePayload !== null) {
            $userContent = [
                ['type' => 'text', 'text' => $userText !== '' ? $userText : 'Hãy xem ảnh này và phản hồi đúng 100% theo FOME.'],
                ['type' => 'image_url', 'image_url' => ['url' => 'data:' . $imagePayload['mime'] . ';base64,' . $imagePayload['b64']]],
            ];
        } else {
            $userContent = $userText;
        }
        $msgs[] = ['role' => 'user', 'content' => $userContent];

        $payload = [
            'model'    => $model,
            'messages' => $msgs,
        ];
    }

    $t0 = microtime(true);
    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $apiKey,
            'x-api-key: ' . $apiKey,
            'anthropic-version: 2023-06-01',
            'Content-Type: application/json',
            'User-Agent: TelegramBotStudio/2.0',
        ],
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT        => $timeoutSec,
        CURLOPT_CONNECTTIMEOUT => 8,
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $ms = (int)round((microtime(true) - $t0) * 1000);

    if (!is_string($raw) || $code < 200 || $code >= 300) {
        $errDetail = is_string($raw) && $raw !== '' ? mb_substr($raw, 0, 240) : $err;
        return ['ok' => false, 'error' => "HTTP $code ($model): $errDetail", 'latency_ms' => $ms, 'model' => $model];
    }

    $text = parse_ai_response_body($raw, $isClaude);
    if ($text === '') {
        return ['ok' => false, 'error' => "Phản hồi rỗng từ model $model", 'latency_ms' => $ms, 'model' => $model];
    }
    return ['ok' => true, 'reply' => $text, 'latency_ms' => $ms, 'model' => $model];
}

function generate_fome_reply(PDO $pdo, string $chatId, string $userText, ?string $overrideFome = null, ?array $imagePayload = null, bool $persistMemory = true): array {
    // Always read the latest Fome directly from SQLite right before answering
    $activeFome = $overrideFome !== null ? $overrideFome : get_setting($pdo, 'fome', '');
    $systemPrompt = build_strict_system_prompt($activeFome);

    $baseUrl = rtrim(get_setting($pdo, 'ai_base_url', 'https://codex.fosta.app/v1'), '/');
    $apiKey  = get_setting($pdo, 'ai_api_key', '');
    $model   = get_setting($pdo, 'ai_model', 'claude-sonnet-5');
    if ($apiKey === '') {
        return ['ok' => false, 'error' => 'Chưa cấu hình AI API Key trong mục Cài đặt AI.', 'latency_ms' => 0, 'model' => $model];
    }

    $maxTurns = max(0, min(30, (int)get_setting($pdo, 'max_history_turns', '10')));
    $history = [];
    if ($persistMemory && $maxTurns > 0) {
        $st = $pdo->prepare('SELECT role, content FROM chat_messages WHERE chat_id = :c ORDER BY id DESC LIMIT :lim');
        $st->bindValue(':c', $chatId, PDO::PARAM_STR);
        $st->bindValue(':lim', $maxTurns * 2, PDO::PARAM_INT);
        $st->execute();
        $history = array_reverse($st->fetchAll());
    }

    // shortcut: 18s primary timeout on non-Claude models so congested GPT upstream falls back to claude-sonnet-5 within Telegram's 60s webhook limit
    $primaryTimeout = str_starts_with($model, 'claude-') ? 28 : 18;
    $res = invoke_single_ai_model($baseUrl, $apiKey, $model, $systemPrompt, $history, $userText, $imagePayload, $primaryTimeout);

    if (!$res['ok'] && !str_starts_with($model, 'claude-') && str_contains($baseUrl, 'fosta.app')) {
        $fallback = invoke_single_ai_model($baseUrl, $apiKey, 'claude-sonnet-5', $systemPrompt, $history, $userText, $imagePayload, 25);
        if ($fallback['ok']) {
            $res = $fallback;
        }
    }

    if ($res['ok'] && $persistMemory) {
        $now = gmdate('Y-m-d\TH:i:s\Z');
        $ins = $pdo->prepare('INSERT INTO chat_messages(chat_id, role, content, created_at) VALUES(:c, :r, :m, :t)');
        $ins->execute([':c' => $chatId, ':r' => 'user', ':m' => $userText !== '' ? $userText : '[Hình ảnh]', ':t' => $now]);
        $ins->execute([':c' => $chatId, ':r' => 'assistant', ':m' => $res['reply'], ':t' => $now]);
    }
    return $res;
}

function send_long_telegram_message(PDO $pdo, array $env, $chatId, string $text, ?int $replyToId = null): void {
    $remaining = trim($text);
    if ($remaining === '') return;
    $first = true;
    while ($remaining !== '') {
        if (mb_strlen($remaining) <= 4000) {
            $chunk = $remaining;
            $remaining = '';
        } else {
            $slice = mb_substr($remaining, 0, 4000);
            $pos = mb_strrpos($slice, "\n");
            if ($pos === false || $pos < 1500) {
                $pos = 4000;
            }
            $chunk = trim(mb_substr($remaining, 0, $pos));
            $remaining = trim(mb_substr($remaining, $pos));
        }
        $params = [
            'chat_id' => $chatId,
            'text'    => $chunk,
        ];
        if ($first && $replyToId !== null) {
            $params['reply_to_message_id'] = $replyToId;
            $params['allow_sending_without_reply'] = true;
        }
        tg_api_call($pdo, $env, 'sendMessage', $params, 15);
        $first = false;
    }
}

function process_telegram_update(PDO $pdo, array $env, array $update): array {
    $updateId = (int)($update['update_id'] ?? 0);
    if ($updateId > 0) {
        $pdo->exec('DELETE FROM processed_updates WHERE created_at < ' . (time() - 604800));
        $dedup = $pdo->prepare('INSERT OR IGNORE INTO processed_updates(update_id, created_at) VALUES(:id, :t)');
        $dedup->execute([':id' => $updateId, ':t' => time()]);
        if ($dedup->rowCount() === 0) {
            return ['ok' => true, 'dedup' => true];
        }
    }

    if (get_setting($pdo, 'bot_enabled', '1') !== '1') {
        return ['ok' => true, 'paused' => true];
    }

    $msg = $update['message'] ?? $update['edited_message'] ?? null;
    if (!is_array($msg) || empty($msg['chat']['id'])) {
        return ['ok' => true, 'ignored' => true];
    }

    $chatId = $msg['chat']['id'];
    $chatIdStr = (string)$chatId;
    $msgId = isset($msg['message_id']) ? (int)$msg['message_id'] : null;
    $fromName = trim((string)($msg['from']['first_name'] ?? '') . ' ' . (string)($msg['from']['last_name'] ?? ''));
    if ($fromName === '') {
        $fromName = (string)($msg['from']['username'] ?? $chatIdStr);
    }

    $text = trim((string)($msg['text'] ?? $msg['caption'] ?? ''));

    // Handle /reset or /clear command to wipe conversation history for this chat
    if (preg_match('/^\/(reset|clear)(@\S+)?$/i', $text)) {
        $del = $pdo->prepare('DELETE FROM chat_messages WHERE chat_id = :c');
        $del->execute([':c' => $chatIdStr]);
        send_long_telegram_message($pdo, $env, $chatId, 'Đã làm mới bộ nhớ hội thoại. Tin nhắn tiếp theo sẽ áp dụng mới 100% theo bản Fome hiện tại.', $msgId);
        return ['ok' => true, 'reset' => true];
    }

    // Read attached .txt / .md document if sent in Telegram chat
    if (!empty($msg['document']['file_id'])) {
        $docName = strtolower((string)($msg['document']['file_name'] ?? ''));
        if (str_ends_with($docName, '.txt') || str_ends_with($docName, '.md')) {
            $dl = tg_download_file($pdo, $env, (string)$msg['document']['file_id'], 131072);
            if ($dl !== null) {
                $docContent = normalize_fome_text($dl['bytes']);
                $text = ($text !== '' ? $text . "\n\n" : '') . "[Nội dung file đính kèm {$docName}]:\n" . $docContent;
            }
        }
    }

    // Optional photo vision support
    $imagePayload = null;
    if (!empty($msg['photo']) && is_array($msg['photo'])) {
        $largestPhoto = end($msg['photo']);
        if (!empty($largestPhoto['file_id'])) {
            $dl = tg_download_file($pdo, $env, (string)$largestPhoto['file_id'], 1572864);
            if ($dl !== null) {
                $ext = strtolower(pathinfo($dl['path'], PATHINFO_EXTENSION));
                $mime = ($ext === 'png') ? 'image/png' : (($ext === 'webp') ? 'image/webp' : 'image/jpeg');
                $imagePayload = ['mime' => $mime, 'b64' => base64_encode($dl['bytes'])];
            }
        }
    }

    if ($text === '' && $imagePayload === null) {
        return ['ok' => true, 'ignored' => true];
    }

    if (preg_match('/^\/start(@\S+)?$/i', $text)) {
        $text = 'Người dùng vừa bấm /start bắt đầu trò chuyện. Hãy chào hỏi hoặc hướng dẫn đúng 100% theo FOME.';
    }

    // Show "typing..." immediately in Telegram
    tg_api_call($pdo, $env, 'sendChatAction', ['chat_id' => $chatId, 'action' => 'typing'], 5);

    $ai = generate_fome_reply($pdo, $chatIdStr, $text, null, $imagePayload, true);
    $now = gmdate('Y-m-d\TH:i:s\Z');

    if ($ai['ok']) {
        send_long_telegram_message($pdo, $env, $chatId, $ai['reply'], $msgId);
        $log = $pdo->prepare('INSERT INTO message_logs(chat_id, sender_name, user_text, bot_reply, model_used, latency_ms, status, created_at) VALUES(:c, :n, :u, :r, :m, :ms, :s, :t)');
        $log->execute([
            ':c'  => $chatIdStr,
            ':n'  => $fromName,
            ':u'  => mb_substr($text, 0, 1000),
            ':r'  => mb_substr($ai['reply'], 0, 2000),
            ':m'  => $ai['model'],
            ':ms' => $ai['latency_ms'],
            ':s'  => 'ok',
            ':t'  => $now,
        ]);
    } else {
        $log = $pdo->prepare('INSERT INTO message_logs(chat_id, sender_name, user_text, bot_reply, model_used, latency_ms, status, created_at) VALUES(:c, :n, :u, :r, :m, :ms, :s, :t)');
        $log->execute([
            ':c'  => $chatIdStr,
            ':n'  => $fromName,
            ':u'  => mb_substr($text, 0, 1000),
            ':r'  => mb_substr($ai['error'] ?? 'Error', 0, 1000),
            ':m'  => $ai['model'],
            ':ms' => $ai['latency_ms'],
            ':s'  => 'error',
            ':t'  => $now,
        ]);
    }
    $pdo->exec('DELETE FROM message_logs WHERE id NOT IN (SELECT id FROM message_logs ORDER BY id DESC LIMIT 150)');

    return ['ok' => true, 'replied' => $ai['ok'], 'model' => $ai['model'], 'latency_ms' => $ai['latency_ms']];
}

function sync_telegram_webhook(PDO $pdo, array $env): array {
    $me = tg_api_call($pdo, $env, 'getMe', [], 10);
    if (empty($me['ok'])) {
        return ['ok' => false, 'error' => $me['description'] ?? 'Bot Token không hợp lệ'];
    }
    $botUsername = (string)($me['result']['username'] ?? '');
    $botName = (string)($me['result']['first_name'] ?? 'Telegram Bot');
    set_setting($pdo, 'bot_username', $botUsername);
    set_setting($pdo, 'bot_name', $botName);

    $secret = get_setting($pdo, 'webhook_secret');
    if ($secret === '') {
        $secret = bin2hex(random_bytes(16));
        set_setting($pdo, 'webhook_secret', $secret);
    }

    $webhookUrl = detect_public_base_url() . '/api.php?action=webhook';
    $setWh = tg_api_call($pdo, $env, 'setWebhook', [
        'url'             => $webhookUrl,
        'secret_token'    => $secret,
        'allowed_updates' => ['message', 'edited_message'],
        'max_connections' => 40,
    ], 12);

    $whInfo = tg_api_call($pdo, $env, 'getWebhookInfo', [], 10);

    return [
        'ok'           => !empty($setWh['ok']),
        'bot_username' => $botUsername,
        'bot_name'     => $botName,
        'webhook_url'  => $webhookUrl,
        'set_webhook'  => $setWh,
        'webhook_info' => $whInfo['result'] ?? [],
    ];
}

@set_time_limit(55);
$pdo = open_db($storageDir, $env);
$action = (string)($_GET['action'] ?? 'status');

switch ($action) {
    case 'status':
        $fome = get_setting($pdo, 'fome');
        json_out([
            'ok'             => true,
            'authenticated'  => check_auth($pdo),
            'bot_configured' => get_setting($pdo, 'bot_token') !== '',
            'bot_enabled'    => get_setting($pdo, 'bot_enabled', '1') === '1',
            'bot_username'   => get_setting($pdo, 'bot_username'),
            'bot_name'       => get_setting($pdo, 'bot_name', 'APEX AI'),
            'ai_model'       => get_setting($pdo, 'ai_model'),
            'fome_chars'     => mb_strlen($fome),
            'fome_updated_at'=> get_setting($pdo, 'fome_updated_at'),
        ]);

    case 'login':
        $in = read_json_body();
        $pw = (string)($in['password'] ?? '');
        $hash = get_setting($pdo, 'admin_password_hash');
        if ($pw === '' || $hash === '' || !password_verify($pw, $hash)) {
            json_out(['ok' => false, 'error' => 'Mật khẩu Admin không chính xác.'], 401);
        }
        $token = make_token(get_setting($pdo, 'app_secret'));
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        setcookie('tg_studio_token', $token, [
            'expires'  => time() + 86400 * 30,
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        json_out(['ok' => true, 'token' => $token]);

    case 'logout':
        setcookie('tg_studio_token', '', ['expires' => time() - 3600, 'path' => '/']);
        json_out(['ok' => true]);

    case 'dashboard':
        require_admin($pdo);
        $fome = get_setting($pdo, 'fome');
        $hist = $pdo->query('SELECT id, title, content, chars, created_at FROM fome_history ORDER BY id DESC LIMIT 12')->fetchAll();
        $logs = $pdo->query('SELECT id, chat_id, sender_name, user_text, bot_reply, model_used, latency_ms, status, created_at FROM message_logs ORDER BY id DESC LIMIT 35')->fetchAll();
        $totalLogs = (int)$pdo->query('SELECT COUNT(*) FROM message_logs')->fetchColumn();
        $totalChats = (int)$pdo->query('SELECT COUNT(DISTINCT chat_id) FROM chat_messages')->fetchColumn();

        json_out([
            'ok'              => true,
            'fome'            => $fome,
            'fome_chars'      => mb_strlen($fome),
            'fome_updated_at' => get_setting($pdo, 'fome_updated_at'),
            'fome_history'    => $hist,
            'logs'            => $logs,
            'stats'           => [
                'total_messages' => $totalLogs,
                'active_chats'   => $totalChats,
            ],
            'settings'        => [
                'bot_enabled'       => get_setting($pdo, 'bot_enabled', '1') === '1',
                'bot_username'      => get_setting($pdo, 'bot_username'),
                'bot_name'          => get_setting($pdo, 'bot_name', 'APEX AI'),
                'bot_token_masked'  => mask_secret(get_setting($pdo, 'bot_token')),
                'ai_base_url'       => get_setting($pdo, 'ai_base_url'),
                'ai_api_key_masked' => mask_secret(get_setting($pdo, 'ai_api_key')),
                'ai_model'          => get_setting($pdo, 'ai_model'),
                'max_history_turns' => (int)get_setting($pdo, 'max_history_turns', '10'),
                'webhook_url'       => detect_public_base_url() . '/api.php?action=webhook',
                'webhook_secret'    => get_setting($pdo, 'webhook_secret'),
            ],
        ]);

    case 'save_fome':
        require_admin($pdo);
        $in = read_json_body();
        $fome = normalize_fome_text((string)($in['fome'] ?? ''));
        if ($fome === '') {
            json_out(['ok' => false, 'error' => 'Nội dung Fome không được để trống.'], 400);
        }
        $title = trim((string)($in['title'] ?? ''));
        if ($title === '') {
            $firstLine = trim(strtok($fome, "\n") ?: '');
            $title = mb_substr(ltrim($firstLine, "# \t-*"), 0, 48) ?: 'Bản cập nhật Fome';
        }
        $now = gmdate('Y-m-d\TH:i:s\Z');
        set_setting($pdo, 'fome', $fome);
        set_setting($pdo, 'fome_updated_at', $now);

        $ins = $pdo->prepare('INSERT INTO fome_history(title, content, chars, created_at) VALUES(:t, :c, :n, :d)');
        $ins->execute([':t' => $title, ':c' => $fome, ':n' => mb_strlen($fome), ':d' => $now]);
        $pdo->exec('DELETE FROM fome_history WHERE id NOT IN (SELECT id FROM fome_history ORDER BY id DESC LIMIT 15)');

        $clearedChats = false;
        if (!empty($in['reset_chats'])) {
            $pdo->exec('DELETE FROM chat_messages');
            $clearedChats = true;
        }

        json_out([
            'ok'              => true,
            'fome'            => $fome,
            'fome_chars'      => mb_strlen($fome),
            'fome_updated_at' => $now,
            'cleared_chats'   => $clearedChats,
        ]);

    case 'upload_fome':
        require_admin($pdo);
        if (empty($_FILES['file']['tmp_name']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
            json_out(['ok' => false, 'error' => 'Vui lòng chọn tệp .txt hoặc .md hợp lệ.'], 400);
        }
        $origName = (string)($_FILES['file']['name'] ?? 'fome.txt');
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['txt', 'md', 'markdown'], true)) {
            json_out(['ok' => false, 'error' => 'Chỉ chấp nhận tệp Fome định dạng .txt hoặc .md.'], 400);
        }
        $size = (int)($_FILES['file']['size'] ?? 0);
        if ($size <= 0 || $size > 524288) {
            json_out(['ok' => false, 'error' => 'Dung lượng tệp Fome phải từ 1 byte đến tối đa 512 KB.'], 400);
        }
        $rawBytes = (string)file_get_contents($_FILES['file']['tmp_name']);
        if (!mb_check_encoding($rawBytes, 'UTF-8')) {
            json_out(['ok' => false, 'error' => 'Tệp Fome phải có bảng mã UTF-8.'], 400);
        }
        $fome = normalize_fome_text($rawBytes);
        if ($fome === '') {
            json_out(['ok' => false, 'error' => 'Tệp Fome đang trống.'], 400);
        }

        $autoSave = !empty($_POST['auto_save']) && $_POST['auto_save'] !== '0';
        $now = gmdate('Y-m-d\TH:i:s\Z');
        if ($autoSave) {
            set_setting($pdo, 'fome', $fome);
            set_setting($pdo, 'fome_updated_at', $now);
            $ins = $pdo->prepare('INSERT INTO fome_history(title, content, chars, created_at) VALUES(:t, :c, :n, :d)');
            $ins->execute([':t' => 'Tải lên: ' . mb_substr($origName, 0, 40), ':c' => $fome, ':n' => mb_strlen($fome), ':d' => $now]);
            if (!empty($_POST['reset_chats'])) {
                $pdo->exec('DELETE FROM chat_messages');
            }
        }

        json_out([
            'ok'              => true,
            'filename'        => $origName,
            'fome'            => $fome,
            'fome_chars'      => mb_strlen($fome),
            'saved'           => $autoSave,
            'fome_updated_at' => $now,
        ]);

    case 'download_fome':
        require_admin($pdo);
        $fmt = strtolower((string)($_GET['format'] ?? 'md')) === 'txt' ? 'txt' : 'md';
        $fome = get_setting($pdo, 'fome');
        header('Content-Type: text/' . ($fmt === 'md' ? 'markdown' : 'plain') . '; charset=utf-8');
        header('Content-Disposition: attachment; filename="fome-bot.' . $fmt . '"');
        echo $fome;
        exit;

    case 'reset_memory':
        require_admin($pdo);
        $pdo->exec('DELETE FROM chat_messages');
        json_out(['ok' => true]);

    case 'clear_logs':
        require_admin($pdo);
        $pdo->exec('DELETE FROM message_logs');
        json_out(['ok' => true]);

    case 'save_settings':
        require_admin($pdo);
        $in = read_json_body();
        if (isset($in['bot_enabled'])) {
            set_setting($pdo, 'bot_enabled', !empty($in['bot_enabled']) ? '1' : '0');
        }
        if (!empty($in['bot_token']) && !str_contains((string)$in['bot_token'], '••')) {
            set_setting($pdo, 'bot_token', trim((string)$in['bot_token']));
        }
        if (!empty($in['ai_base_url'])) {
            set_setting($pdo, 'ai_base_url', rtrim(trim((string)$in['ai_base_url']), '/'));
        }
        if (!empty($in['ai_api_key']) && !str_contains((string)$in['ai_api_key'], '••')) {
            set_setting($pdo, 'ai_api_key', trim((string)$in['ai_api_key']));
        }
        if (!empty($in['ai_model'])) {
            set_setting($pdo, 'ai_model', trim((string)$in['ai_model']));
        }
        if (isset($in['max_history_turns'])) {
            $turns = max(0, min(30, (int)$in['max_history_turns']));
            set_setting($pdo, 'max_history_turns', (string)$turns);
        }
        if (!empty($in['new_admin_password'])) {
            $npw = (string)$in['new_admin_password'];
            if (strlen($npw) < 6) {
                json_out(['ok' => false, 'error' => 'Mật khẩu Admin mới phải từ 6 ký tự trở lên.'], 400);
            }
            set_setting($pdo, 'admin_password_hash', password_hash($npw, PASSWORD_DEFAULT));
        }
        json_out(['ok' => true]);

    case 'sync_webhook':
        require_admin($pdo);
        $res = sync_telegram_webhook($pdo, $env);
        json_out($res, $res['ok'] ? 200 : 400);

    case 'webhook_info':
        require_admin($pdo);
        $me = tg_api_call($pdo, $env, 'getMe', [], 8);
        $wh = tg_api_call($pdo, $env, 'getWebhookInfo', [], 8);
        if (!empty($me['ok'])) {
            set_setting($pdo, 'bot_username', (string)($me['result']['username'] ?? ''));
            set_setting($pdo, 'bot_name', (string)($me['result']['first_name'] ?? 'Telegram Bot'));
        }
        json_out([
            'ok'           => !empty($me['ok']),
            'bot'          => $me['result'] ?? null,
            'webhook_info' => $wh['result'] ?? null,
        ]);

    case 'poll_once':
        require_admin($pdo);
        $wh = tg_api_call($pdo, $env, 'getWebhookInfo', [], 8);
        if (!empty($wh['result']['url'])) {
            json_out(['ok' => true, 'mode' => 'webhook', 'pending' => (int)($wh['result']['pending_update_count'] ?? 0), 'last_error' => $wh['result']['last_error_message'] ?? '']);
        }
        $offset = (int)get_setting($pdo, 'last_update_offset', '0');
        $upd = tg_api_call($pdo, $env, 'getUpdates', ['offset' => $offset, 'limit' => 10, 'timeout' => 1], 10);
        $processed = 0;
        if (!empty($upd['ok']) && is_array($upd['result'])) {
            foreach ($upd['result'] as $u) {
                $uid = (int)($u['update_id'] ?? 0);
                process_telegram_update($pdo, $env, $u);
                if ($uid >= $offset) {
                    $offset = $uid + 1;
                }
                $processed++;
            }
            set_setting($pdo, 'last_update_offset', (string)$offset);
        }
        json_out(['ok' => true, 'mode' => 'polling', 'processed' => $processed]);

    case 'ai_info':
        require_admin($pdo);
        $baseUrl = rtrim(get_setting($pdo, 'ai_base_url', 'https://codex.fosta.app/v1'), '/');
        $apiKey  = get_setting($pdo, 'ai_api_key');
        $models  = [];
        $usageText = '';

        if ($apiKey !== '') {
            $ch = curl_init($baseUrl . '/models');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $apiKey, 'User-Agent: TelegramBotStudio/2.0'],
                CURLOPT_TIMEOUT        => 8,
            ]);
            $mRaw = curl_exec($ch);
            curl_close($ch);
            $mJson = is_string($mRaw) ? json_decode($mRaw, true) : null;
            if (!empty($mJson['data']) && is_array($mJson['data'])) {
                foreach ($mJson['data'] as $m) {
                    if (!empty($m['id'])) $models[] = (string)$m['id'];
                }
            }

            $ch2 = curl_init($baseUrl . '/usage?format=text');
            curl_setopt_array($ch2, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $apiKey, 'User-Agent: TelegramBotStudio/2.0'],
                CURLOPT_TIMEOUT        => 8,
            ]);
            $uRaw = curl_exec($ch2);
            $uCode = (int)curl_getinfo($ch2, CURLINFO_HTTP_CODE);
            curl_close($ch2);
            if (is_string($uRaw) && $uCode === 200) {
                $usageText = trim($uRaw);
            }
        }
        json_out(['ok' => true, 'models' => $models, 'usage_text' => $usageText]);

    case 'test_chat':
        require_admin($pdo);
        $in = read_json_body();
        $message = trim((string)($in['message'] ?? ''));
        if ($message === '') {
            json_out(['ok' => false, 'error' => 'Vui lòng nhập tin nhắn thử nghiệm.'], 400);
        }
        $draftFome = isset($in['draft_fome']) && trim((string)$in['draft_fome']) !== ''
            ? normalize_fome_text((string)$in['draft_fome'])
            : null;
        $res = generate_fome_reply($pdo, 'admin_playground', $message, $draftFome, null, empty($in['stateless']));
        json_out($res, $res['ok'] ? 200 : 502);

    case 'deploy_sync':
        $deployHdr = $_SERVER['HTTP_X_DEPLOY_SECRET'] ?? '';
        $expected  = (string)($env['APP_SECRET'] ?? '');
        if ($expected === '' || !hash_equals($expected, $deployHdr)) {
            json_out(['ok' => false, 'error' => 'Forbidden'], 403);
        }
        $res = sync_telegram_webhook($pdo, $env);
        json_out($res, $res['ok'] ? 200 : 500);

    case 'webhook':
        $expectedSecret = get_setting($pdo, 'webhook_secret');
        $gotSecret = $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? ($_GET['secret'] ?? '');
        if ($expectedSecret === '' || !hash_equals($expectedSecret, (string)$gotSecret)) {
            json_out(['ok' => false, 'error' => 'Forbidden webhook signature'], 403);
        }
        $update = read_json_body();
        $res = process_telegram_update($pdo, $env, $update);
        json_out($res);

    default:
        json_out(['ok' => false, 'error' => 'Unknown action'], 404);
}
