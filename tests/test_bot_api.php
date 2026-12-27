<?php
declare(strict_types=1);

/**
 * TDD Suite for APEX AI Telegram Bot Studio (api.php)
 * Tests:
 * 1. Auth boundary: unauthenticated requests cannot read Fome or secrets
 * 2. Login + save Fome via paste & .txt/.md upload + strict 100% Fome prompt assembly
 * 3. Fome history snapshots + download .md/.txt
 * 4. Telegram webhook secret verification, update_id deduplication, /reset command, and mock LLM reply
 */

$tmpDir = sys_get_temp_dir() . '/tg_bot_tdd_' . bin2hex(random_bytes(4));
mkdir($tmpDir, 0777, true);

// Mock upstream server router script for Telegram API + Fosta OpenAI API
$mockRouter = $tmpDir . '/mock_upstream.php';
file_put_contents($mockRouter, <<<'PHP'
<?php
$uri = $_SERVER['REQUEST_URI'] ?? '';
$body = file_get_contents('php://input') ?: '';
$logFile = getenv('MOCK_LOG_FILE');
file_put_contents($logFile, json_encode(['uri' => $uri, 'body' => json_decode($body, true), 'raw' => $body]) . "\n", FILE_APPEND);

header('Content-Type: application/json');
if (str_contains($uri, '/getMe')) {
    echo json_encode(['ok' => true, 'result' => ['id' => 9009, 'is_bot' => true, 'first_name' => 'APEX AI', 'username' => 'Apexaivn_bot']]);
    exit;
}
if (str_contains($uri, '/setWebhook')) {
    echo json_encode(['ok' => true, 'result' => true, 'description' => 'Webhook was set']);
    exit;
}
if (str_contains($uri, '/getWebhookInfo')) {
    echo json_encode(['ok' => true, 'result' => ['url' => 'https://nexusaivn.site/api.php?action=webhook', 'pending_update_count' => 0]]);
    exit;
}
if (str_contains($uri, '/setMyCommands') || str_contains($uri, '/answerCallbackQuery') || str_contains($uri, '/editMessageText') || str_contains($uri, '/editMessageReplyMarkup') || str_contains($uri, '/deleteMessage')) {
    echo json_encode(['ok' => true, 'result' => ['message_id' => 101]]);
    exit;
}
if (str_contains($uri, '/getFile')) {
    $req = json_decode($body, true) ?: [];
    $fid = (string)($req['file_id'] ?? '');
    $filesDir = getenv('MOCK_FILES_DIR') ?: sys_get_temp_dir();
    $path = $filesDir . '/' . basename($fid);
    if (is_file($path)) {
        echo json_encode(['ok' => true, 'result' => ['file_id' => $fid, 'file_size' => filesize($path), 'file_path' => basename($fid)]]);
    } else {
        echo json_encode(['ok' => false, 'description' => 'file not found']);
    }
    exit;
}
if (str_contains($uri, '/file/bot')) {
    $filesDir = getenv('MOCK_FILES_DIR') ?: sys_get_temp_dir();
    $bn = basename(parse_url($uri, PHP_URL_PATH) ?: '');
    $path = $filesDir . '/' . $bn;
    if (is_file($path)) {
        header('Content-Type: application/octet-stream');
        readfile($path);
    } else {
        http_response_code(404);
    }
    exit;
}
if (str_contains($uri, '/sendChatAction')) {
    echo json_encode(['ok' => true, 'result' => true]);
    exit;
}
if (str_contains($uri, '/sendDocument')) {
    $rawDocBytes = isset($_FILES['document']['tmp_name']) && is_file($_FILES['document']['tmp_name'])
        ? (string)file_get_contents($_FILES['document']['tmp_name'])
        : '';
    $docInfo = [
        'chat_id'          => $_POST['chat_id'] ?? null,
        'caption'          => $_POST['caption'] ?? '',
        'reply_markup'     => isset($_POST['reply_markup']) ? json_decode((string)$_POST['reply_markup'], true) : null,
        'file_name'        => $_FILES['document']['name'] ?? '',
        'file_content'     => mb_check_encoding($rawDocBytes, 'UTF-8') ? $rawDocBytes : '',
        'file_content_b64' => base64_encode($rawDocBytes),
    ];
    file_put_contents($logFile, json_encode(['uri' => '/sendDocument_parsed', 'doc' => $docInfo], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND);
    echo json_encode(['ok' => true, 'result' => ['message_id' => 202]]);
    exit;
}
if (str_contains($uri, '/sendMessage')) {
    $isProgress = str_contains($body, 'stop_task:');
    echo json_encode(['ok' => true, 'result' => ['message_id' => $isProgress ? 777 : 101]]);
    exit;
}
if (str_contains($uri, '/chat/completions')) {
    $req = json_decode($body, true) ?: [];
    $model = (string)($req['model'] ?? '');
    if ($model === 'gpt-msg-only') {
        http_response_code(400);
        echo json_encode(['error' => ['message' => 'model only available on /v1/messages']]);
        exit;
    }
    $sys = $req['messages'][0]['content'] ?? '';
    $allJson = json_encode($req['messages'] ?? [], JSON_UNESCAPED_UNICODE);
    $last = end($req['messages'])['content'] ?? '';
    $reply = 'MOCK_REPLY | model=' . $model
        . ' | has_fome=' . (str_contains($sys, 'QUY_TAC_100') ? 'YES' : 'NO')
        . ' | msgs=' . count($req['messages'] ?? [])
        . ' | has_bundle=' . (str_contains($allJson, 'com.nexus.demogame') ? 'YES' : 'NO')
        . ' | has_apk=' . (str_contains($allJson, 'libil2cpp.so') ? 'YES' : 'NO')
        . ' | user=' . (is_string($last) ? $last : 'multimodal');
    echo json_encode([
        'id' => 'chatcmpl-test',
        'choices' => [['message' => ['role' => 'assistant', 'content' => $reply]]],
        'usage' => ['prompt_tokens' => 120, 'completion_tokens' => 30, 'total_tokens' => 150],
    ]);
    exit;
}
if (str_contains($uri, '/responses')) {
    $req = json_decode($body, true) ?: [];
    $model = (string)($req['model'] ?? '');
    $hdrsLower = array_change_key_case(function_exists('getallheaders') ? (getallheaders() ?: []) : [], CASE_LOWER);
    if (($req['store'] ?? null) !== false) {
        http_response_code(400);
        echo json_encode(['detail' => 'Store must be set to false']);
        exit;
    }
    if (isset($hdrsLower['anthropic-version']) || isset($hdrsLower['x-api-key'])) {
        http_response_code(400);
        echo json_encode(['error' => ['message' => 'Unexpected Anthropic header on /v1/responses']]);
        exit;
    }
    if ($model === 'gpt-chat-only' || $model === 'gpt-msg-only') {
        http_response_code(400);
        echo json_encode(['error' => ['message' => 'Unsupported on /v1/responses']]);
        exit;
    }
    $allJson = json_encode($req, JSON_UNESCAPED_UNICODE);
    $hasOverride = str_contains($allJson, 'MANDATORY_FOME_OVERRIDE_100_PERCENT');
    if (str_contains($allJson, 'TEST_OUTPUT_TEXT_DONE')) {
        header('Content-Type: text/event-stream');
        echo 'data: ' . json_encode(['type' => 'response.created', 'response' => ['id' => 'r1']]) . "\n\n";
        echo 'data: ' . json_encode(['type' => 'response.output_text.done', 'text' => "<fome_check>OK</fome_check>\nDONE_EVENT_OK | model=$model"], JSON_UNESCAPED_UNICODE) . "\n\n";
        echo 'data: ' . json_encode(['type' => 'response.completed', 'response' => ['usage' => ['total_tokens' => 33]]]) . "\n\n";
        exit;
    }
    if (str_contains($allJson, 'TEST_SSE_FAILED')) {
        header('Content-Type: text/event-stream');
        echo 'data: ' . json_encode(['type' => 'response.failed', 'response' => ['error' => ['message' => 'Upstream GPT quota paused']]]) . "\n\n";
        exit;
    }
    if (str_contains($allJson, 'XUAT_IPA_PATCH')) {
        $txt = "<fome_check>Đóng gói lại IPA theo FOME.</fome_check>\nĐã cập nhật gói IPA của bạn!\n<ipa_plist_patch>{\"CFBundleDisplayName\":\"Apex Mod VIP\",\"CFBundleShortVersionString\":\"3.0.0\"}</ipa_plist_patch>";
    } else {
        $txt = "<fome_check>Đã đọc FOME trước khi trả lời.</fome_check>\nCODEX_RESPONSES_OK | model=" . $model . " | override=" . ($hasOverride ? 'YES' : 'NO');
    }
    header('Content-Type: text/event-stream');
    echo 'data: ' . json_encode(['type' => 'response.created', 'response' => ['id' => 'r_ok']]) . "\n\n";
    echo 'data: ' . json_encode(['type' => 'response.output_text.delta', 'delta' => $txt], JSON_UNESCAPED_UNICODE) . "\n\n";
    echo 'data: ' . json_encode(['type' => 'response.completed', 'response' => ['usage' => ['total_tokens' => 77]]]) . "\n\n";
    exit;
}
if (str_contains($uri, '/messages')) {
    $req = json_decode($body, true) ?: [];
    $sys = is_string($req['system'] ?? null) ? $req['system'] : json_encode($req['system'] ?? '', JSON_UNESCAPED_UNICODE);
    $msgsOnlyJson = json_encode($req['messages'] ?? [], JSON_UNESCAPED_UNICODE);
    $allJson = $msgsOnlyJson . ' ' . $sys;
    $last = end($req['messages'])['content'] ?? '';
    if (is_string($last) && str_contains($last, 'VIET_CODE_HTML')) {
        $txt = "Đây là giao diện đăng nhập:\n```html\n<div class=\"login-box\">Xin chào &copy; 2026</div>\n```";
    } elseif (is_string($last) && str_contains($last, 'VIET_CODE_PYTHON')) {
        $txt = "Mã nguồn Python của bạn:\n```python\ndef tinh_tong(a, b):\n    return a + b\nprint(tinh_tong(3, 5))\n```";
    } elseif (is_string($last) && str_contains($last, 'TEST_FOME_GATE')) {
        // Simulate Fosta proxy ignoring top-level `system` completely — check ONLY `messages`!
        $inMsgs = str_contains($msgsOnlyJson, 'DAI_CA_VIP_100') && str_contains($msgsOnlyJson, 'fome_check');
        $txt = "<fome_check>1. Xưng Em gọi Đại Ca. 2. Cấm xưng Claude.</fome_check>\nDạ Đại Ca! in_msgs=" . ($inMsgs ? 'YES' : 'NO');
    } else {
        $txt = 'CLAUDE_SSE_REPLY | has_fome=' . (str_contains($sys, 'FOME_V2_ONLY') ? 'YES' : 'NO')
            . ' | msgs=' . count($req['messages'] ?? [])
            . ' | has_bundle=' . (str_contains($allJson, 'com.nexus.demogame') ? 'YES' : 'NO')
            . ' | has_apk=' . (str_contains($allJson, 'libil2cpp.so') ? 'YES' : 'NO')
            . ' | user=' . (is_string($last) ? $last : 'multimodal');
    }
    header('Content-Type: text/event-stream');
    echo "event: content_block_start\ndata: {\"type\":\"content_block_start\",\"index\":0,\"content_block\":{\"type\":\"text\",\"text\":\"\"}}\n\n";
    echo "event: content_block_delta\ndata: " . json_encode(['type' => 'content_block_delta', 'index' => 0, 'delta' => ['type' => 'text_delta', 'text' => $txt]], JSON_UNESCAPED_UNICODE) . "\n\n";
    echo "event: message_delta\ndata: {\"type\":\"message_delta\",\"delta\":{\"stop_reason\":\"end_turn\"},\"usage\":{\"input_tokens\":100,\"output_tokens\":25}}\n\n";
    echo "event: message_stop\ndata: {\"type\":\"message_stop\"}\n\n";
    exit;
}
if (str_contains($uri, '/models')) {
    echo json_encode(['object' => 'list', 'data' => [['id' => 'gpt-6.2-sol'], ['id' => 'gpt-6.3-astra']]]);
    exit;
}
if (str_contains($uri, '/usage')) {
    echo "còn 8,67M / 9,02M";
    exit;
}
http_response_code(404);
echo json_encode(['error' => 'not found']);
PHP);

$mockLog = $tmpDir . '/upstream.jsonl';
touch($mockLog);

// Start mock upstream server + app server
$mockPort = random_int(18100, 18499);
$appPort  = $mockPort + 500;

$envFile = $tmpDir . '/env.php';
file_put_contents($envFile, sprintf(<<<'PHP'
<?php
return [
    'ADMIN_PASSWORD' => 'secretAdmin123',
    'APP_SECRET'     => 'unit_test_hmac_secret_2026',
    'TG_BOT_TOKEN'   => '999999:TEST_TOKEN',
    'AI_BASE_URL'    => 'http://127.0.0.1:%d/v1',
    'AI_API_KEY'     => 'sk-test-key-123456',
    'AI_MODEL'       => 'gpt-6.2-sol',
    'TG_API_BASE'    => 'http://127.0.0.1:%d/bot',
];
PHP, $mockPort, $mockPort));

$docRoot = dirname(__DIR__);
$mockFilesDir = $tmpDir . '/mock_files';
mkdir($mockFilesDir, 0777, true);
$cmdMock = sprintf('MOCK_LOG_FILE=%s MOCK_FILES_DIR=%s php -S 127.0.0.1:%d %s >/dev/null 2>&1 & echo $!', escapeshellarg($mockLog), escapeshellarg($mockFilesDir), $mockPort, escapeshellarg($mockRouter));
$pidMock = trim((string)shell_exec($cmdMock));

$cmdApp = sprintf('BOT_SYNC_WEBHOOK_FOR_TESTS=1 BOT_STORAGE_DIR=%s php -S 127.0.0.1:%d -t %s >/dev/null 2>&1 & echo $!', escapeshellarg($tmpDir), $appPort, escapeshellarg($docRoot));
$pidApp = trim((string)shell_exec($cmdApp));

register_shutdown_function(function () use ($pidMock, $pidApp, $tmpDir) {
    if ($pidMock) @posix_kill((int)$pidMock, 15);
    if ($pidApp) @posix_kill((int)$pidApp, 15);
    @shell_exec('rm -rf ' . escapeshellarg($tmpDir));
});

usleep(350000);

function req(string $url, string $method = 'GET', $body = null, array $headers = []): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_TIMEOUT        => 10,
    ]);
    $hdrs = [];
    if (is_array($body) && !isset($headers['multipart'])) {
        $payload = json_encode($body);
        $hdrs[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    } elseif ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    foreach ($headers as $k => $v) {
        if ($k === 'multipart') continue;
        $hdrs[] = "$k: $v";
    }
    if ($hdrs) curl_setopt($ch, CURLOPT_HTTPHEADER, $hdrs);
    $raw = (string)curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $code, 'raw' => $raw, 'json' => json_decode($raw, true)];
}

function assert_true(bool $cond, string $msg): void {
    if (!$cond) {
        fwrite(STDERR, "FAIL: $msg\n");
        exit(1);
    }
}

$base = "http://127.0.0.1:$appPort/api.php";

// Suite 1: Public status hides secrets & unauth dashboard rejected
$st = req("$base?action=status");
assert_true($st['code'] === 200 && ($st['json']['ok'] ?? false) === true, 'Suite 1a: public status must return 200 ok');
assert_true(!str_contains($st['raw'], 'TEST_TOKEN') && !str_contains($st['raw'], 'sk-test-key'), 'Suite 1b: public status must never leak tokens');

$unauth = req("$base?action=dashboard");
assert_true($unauth['code'] === 401, 'Suite 1c: dashboard without auth must return 401');

// Suite 2: Login & Save Fome via JSON paste
$badLogin = req("$base?action=login", 'POST', ['password' => 'wrong']);
assert_true($badLogin['code'] === 401, 'Suite 2a: wrong password must return 401');

$login = req("$base?action=login", 'POST', ['password' => 'secretAdmin123']);
assert_true($login['code'] === 200 && !empty($login['json']['token']), 'Suite 2b: valid login returns token');
$authHdr = ['Authorization' => 'Bearer ' . $login['json']['token']];

$saveFome = req("$base?action=save_fome", 'POST', [
    'fome' => "QUY_TAC_100: Luôn xưng Em và gọi khách là Anh/Chị.",
    'title' => 'Fome CSKH v1',
    'reset_chats' => true,
], $authHdr);
assert_true($saveFome['code'] === 200 && ($saveFome['json']['ok'] ?? false) === true, 'Suite 2c: save_fome succeeds');

// Suite 3: Upload .md Fome file via multipart & Download Fome
$mdFile = $tmpDir . '/rules.md';
file_put_contents($mdFile, "\xEF\xBB\xBF# FOME MD\r\nQUY_TAC_100: Trả lời ngắn gọn đúng trọng tâm.");
$upload = req("$base?action=upload_fome", 'POST', [
    'file' => new CURLFile($mdFile, 'text/markdown', 'rules.md'),
    'auto_save' => '1',
], $authHdr + ['multipart' => '1']);
assert_true($upload['code'] === 200 && str_contains($upload['json']['fome'] ?? '', 'QUY_TAC_100'), 'Suite 3a: upload_fome parses and saves .md file');
assert_true(!str_starts_with($upload['json']['fome'] ?? '', "\xEF\xBB\xBF"), 'Suite 3b: upload_fome strips UTF-8 BOM');

$dl = req("$base?action=download_fome&format=md", 'GET', null, $authHdr);
assert_true($dl['code'] === 200 && str_contains($dl['raw'], '# FOME MD'), 'Suite 3c: download_fome returns saved markdown');

// Suite 4: Sync webhook & handle real Telegram webhook message reading 100% through Fome
$sync = req("$base?action=sync_webhook", 'POST', [], $authHdr);
assert_true($sync['code'] === 200 && ($sync['json']['ok'] ?? false) === true, 'Suite 4a: sync_webhook registers webhook');

$dash = req("$base?action=dashboard", 'GET', null, $authHdr);
assert_true($dash['code'] === 200 && count($dash['json']['fome_history'] ?? []) >= 2, 'Suite 4b: dashboard retains fome_history snapshots');
$webhookSecret = $dash['json']['settings']['webhook_secret'] ?? '';
assert_true($webhookSecret !== '', 'Suite 4c: webhook_secret generated');

// Reject spoofed webhook without secret
$badWh = req("$base?action=webhook", 'POST', ['update_id' => 5001, 'message' => ['message_id' => 1, 'chat' => ['id' => 777], 'text' => 'Xin chào']]);
assert_true($badWh['code'] === 403, 'Suite 4d: webhook without secret token must return 403');

// Valid Telegram webhook update
$goodWh = req("$base?action=webhook", 'POST', [
    'update_id' => 5001,
    'message' => [
        'message_id' => 10,
        'from' => ['id' => 777, 'first_name' => 'Tuan'],
        'chat' => ['id' => 777, 'type' => 'private'],
        'text' => 'Tư vấn giúp mình',
    ],
], ['X-Telegram-Bot-Api-Secret-Token' => $webhookSecret]);
assert_true($goodWh['code'] === 200 && ($goodWh['json']['ok'] ?? false) === true, 'Suite 4e: valid webhook returns 200 ok');

// Verify upstream LLM received FOME and Telegram sendMessage sent final reply
$lines = array_filter(explode("\n", trim((string)file_get_contents($mockLog))));
$sentTexts = [];
foreach ($lines as $ln) {
    $entry = json_decode($ln, true);
    if (str_contains($entry['uri'] ?? '', '/sendMessage') && !str_contains($entry['raw'] ?? '', 'stop_task:')) {
        $sentTexts[] = $entry['body']['text'] ?? '';
    }
}
assert_true(count($sentTexts) === 1 && str_contains($sentTexts[0], 'has_fome=YES'), 'Suite 4f: bot must read active Fome on message reply (' . json_encode($sentTexts) . ')');

// Duplicate update_id must NOT call LLM or sendMessage again
$dupWh = req("$base?action=webhook", 'POST', [
    'update_id' => 5001,
    'message' => [
        'message_id' => 10,
        'from' => ['id' => 777, 'first_name' => 'Tuan'],
        'chat' => ['id' => 777, 'type' => 'private'],
        'text' => 'Tư vấn giúp mình',
    ],
], ['X-Telegram-Bot-Api-Secret-Token' => $webhookSecret]);
assert_true($dupWh['code'] === 200 && ($dupWh['json']['dedup'] ?? false) === true, 'Suite 4g: duplicate update_id must deduplicate');

// Suite 5: Admin Live Test Chat verifies updated Fome immediately on next message
$save2 = req("$base?action=save_fome", 'POST', [
    'fome' => "FOME_V2_ONLY: Chỉ trả lời tiếng Việt.",
], $authHdr);
assert_true($save2['code'] === 200, 'Suite 5a: update Fome v2');

$testChat = req("$base?action=test_chat", 'POST', ['message' => 'Test ngay'], $authHdr);
assert_true($testChat['code'] === 200 && str_contains($testChat['json']['reply'] ?? '', 'has_fome=NO'), 'Suite 5b: updated Fome immediately takes effect without QUY_TAC_100');

// Suite 6: Switch model to claude-sonnet-5 (/v1/messages SSE stream) and verify 100% Fome reading
$saveCfg = req("$base?action=save_settings", 'POST', ['ai_model' => 'claude-sonnet-5'], $authHdr);
assert_true($saveCfg['code'] === 200 && ($saveCfg['json']['ok'] ?? false) === true, 'Suite 6a: switch model to claude-sonnet-5');

$claudeChat = req("$base?action=test_chat", 'POST', ['message' => 'Xin chào Claude'], $authHdr);
assert_true(
    $claudeChat['code'] === 200 && str_contains($claudeChat['json']['reply'] ?? '', 'CLAUDE_SSE_REPLY | has_fome=YES'),
    'Suite 6b: claude-sonnet-5 SSE /v1/messages parses stream & reads active Fome (' . ($claudeChat['raw'] ?? '') . ')'
);

function last_tg_messages_for(string $mockLogPath, int $chatId): array {
    $lines = array_filter(explode("\n", trim((string)file_get_contents($mockLogPath))));
    $out = [];
    foreach ($lines as $ln) {
        $entry = json_decode($ln, true);
        if (str_contains($entry['uri'] ?? '', '/sendMessage') && !str_contains($entry['raw'] ?? '', 'stop_task:') && (int)($entry['body']['chat_id'] ?? 0) === $chatId) {
            $out[] = (string)($entry['body']['text'] ?? '');
        }
    }
    return $out;
}

// Suite 7: Universal file upload (.ipa, .apk, .txt, arbitrary binary) — "ask what to do" vs "said beforehand"
$ipaPath = $mockFilesDir . '/DemoGame.ipa';
$za = new ZipArchive();
$za->open($ipaPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$za->addFromString('Payload/DemoGame.app/Info.plist', <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0"><dict>
  <key>CFBundleDisplayName</key><string>Demo Game Pro</string>
  <key>CFBundleIdentifier</key><string>com.nexus.demogame</string>
  <key>CFBundleShortVersionString</key><string>2.4.1</string>
</dict></plist>
XML);
$za->addFromString('Payload/DemoGame.app/DemoGame', 'MACH_O_STUB');
$za->close();

// 7a: Bare .ipa upload with NO prior instruction -> bot confirms receipt & asks what user wants to do with this .ipa
$whIpa = req("$base?action=webhook", 'POST', [
    'update_id' => 7001,
    'message' => [
        'message_id' => 71,
        'from' => ['id' => 8801, 'first_name' => 'Minh'],
        'chat' => ['id' => 8801, 'type' => 'private'],
        'document' => [
            'file_id' => 'DemoGame.ipa',
            'file_name' => 'DemoGame.ipa',
            'mime_type' => 'application/octet-stream',
            'file_size' => filesize($ipaPath),
        ],
    ],
], ['X-Telegram-Bot-Api-Secret-Token' => $webhookSecret]);
assert_true($whIpa['code'] === 200 && ($whIpa['json']['asked_intent'] ?? false) === true, 'Suite 7a: bare .ipa upload without prior instruction must ask what to do (' . $whIpa['raw'] . ')');
$msgs8801 = last_tg_messages_for($mockLog, 8801);
assert_true(count($msgs8801) === 1 && str_contains(mb_strtolower($msgs8801[0]), 'ipa') && str_contains($msgs8801[0], 'DemoGame.ipa'), 'Suite 7b: prompt asks user what to do with DemoGame.ipa (' . json_encode($msgs8801) . ')');

// Follow-up message after bare .ipa upload uses stored .ipa metadata/bundle id in AI prompt!
$whFollow = req("$base?action=webhook", 'POST', [
    'update_id' => 7002,
    'message' => [
        'message_id' => 72,
        'from' => ['id' => 8801, 'first_name' => 'Minh'],
        'chat' => ['id' => 8801, 'type' => 'private'],
        'text' => 'Kiểm tra bundle id của file ipa vừa gửi giúp anh',
    ],
], ['X-Telegram-Bot-Api-Secret-Token' => $webhookSecret]);
$msgs8801 = last_tg_messages_for($mockLog, 8801);
assert_true(count($msgs8801) === 2 && str_contains($msgs8801[1], 'has_bundle=YES'), 'Suite 7c: follow-up turn sees stored .ipa bundle ID com.nexus.demogame (' . json_encode($msgs8801) . ')');

// 7d: "Nói từ trước" — User tells bot beforehand what to do, then uploads .apk without caption -> executes immediately!
$apkPath = $mockFilesDir . '/MyMod.apk';
$za2 = new ZipArchive();
$za2->open($apkPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$za2->addFromString('AndroidManifest.xml', 'MANIFEST_BIN');
$za2->addFromString('classes.dex', 'DEX_BIN');
$za2->addFromString('lib/arm64-v8a/libil2cpp.so', 'SO_BIN');
$za2->close();

req("$base?action=webhook", 'POST', [
    'update_id' => 7003,
    'message' => [
        'message_id' => 81,
        'from' => ['id' => 8802, 'first_name' => 'Khoa'],
        'chat' => ['id' => 8802, 'type' => 'private'],
        'text' => 'Tí anh gửi file apk lên thì phân tích kiến trúc thư viện bên trong cho anh nhé',
    ],
], ['X-Telegram-Bot-Api-Secret-Token' => $webhookSecret]);

$whApk = req("$base?action=webhook", 'POST', [
    'update_id' => 7004,
    'message' => [
        'message_id' => 82,
        'from' => ['id' => 8802, 'first_name' => 'Khoa'],
        'chat' => ['id' => 8802, 'type' => 'private'],
        'document' => [
            'file_id' => 'MyMod.apk',
            'file_name' => 'MyMod.apk',
            'mime_type' => 'application/vnd.android.package-archive',
            'file_size' => filesize($apkPath),
        ],
    ],
], ['X-Telegram-Bot-Api-Secret-Token' => $webhookSecret]);
assert_true($whApk['code'] === 200 && empty($whApk['json']['asked_intent']), 'Suite 7d: .apk uploaded after user already stated instruction beforehand must execute immediately (' . $whApk['raw'] . ')');
$msgs8802 = last_tg_messages_for($mockLog, 8802);
assert_true(count($msgs8802) === 2 && str_contains($msgs8802[1], 'has_apk=YES'), 'Suite 7e: AI received extracted .apk structure libil2cpp.so (' . json_encode($msgs8802) . ')');

// 7f: Web Chat multipart upload accepts ANY file (.ipa, .apk, .txt, .custombin)
$binFile = $tmpDir . '/payload.custombin';
file_put_contents($binFile, random_bytes(256));
$webUpBare = req("$base?action=chat_upload", 'POST', [
    'file' => new CURLFile($ipaPath, 'application/octet-stream', 'DemoGame.ipa'),
], $authHdr + ['multipart' => '1']);
assert_true($webUpBare['code'] === 200 && ($webUpBare['json']['asked_intent'] ?? false) === true && str_contains(mb_strtolower($webUpBare['json']['reply'] ?? ''), 'ipa'), 'Suite 7f: Web chat bare .ipa upload asks what to do (' . $webUpBare['raw'] . ')');

$webUpWithMsg = req("$base?action=chat_upload", 'POST', [
    'file' => new CURLFile($binFile, 'application/octet-stream', 'payload.custombin'),
    'message' => 'Kiểm tra dung lượng file này',
], $authHdr + ['multipart' => '1']);
assert_true($webUpWithMsg['code'] === 200 && empty($webUpWithMsg['json']['asked_intent']) && str_contains($webUpWithMsg['json']['reply'] ?? '', 'CLAUDE_SSE_REPLY'), 'Suite 7g: Web chat accepts arbitrary file extension with prompt (' . $webUpWithMsg['raw'] . ')');

// Suite 8: Non-destructive New Chat Session ("tạo đoạn chat mới để đỡ tốn token mà ko mất dữ liệu")
$whNew = req("$base?action=webhook", 'POST', [
    'update_id' => 8001,
    'message' => [
        'message_id' => 83,
        'from' => ['id' => 8802, 'first_name' => 'Khoa'],
        'chat' => ['id' => 8802, 'type' => 'private'],
        'text' => '/new',
    ],
], ['X-Telegram-Bot-Api-Secret-Token' => $webhookSecret]);
assert_true($whNew['code'] === 200 && ($whNew['json']['new_session'] ?? false) === true, 'Suite 8a: /new creates a fresh chat session');

// Next message in new session must have 1 message (0 old history turns -> saves tokens!)
req("$base?action=webhook", 'POST', [
    'update_id' => 8002,
    'message' => [
        'message_id' => 84,
        'from' => ['id' => 8802, 'first_name' => 'Khoa'],
        'chat' => ['id' => 8802, 'type' => 'private'],
        'text' => 'Câu hỏi ở đoạn chat mới tinh',
    ],
], ['X-Telegram-Bot-Api-Secret-Token' => $webhookSecret]);
$msgs8802After = last_tg_messages_for($mockLog, 8802);
$latestReply8802 = end($msgs8802After);
assert_true(str_contains($latestReply8802, 'msgs=1') && str_contains($latestReply8802, 'has_apk=NO'), 'Suite 8b: new session sends 0 old history turns to save tokens (' . $latestReply8802 . ')');

// Verify old session messages & uploaded files are STILL 100% preserved in database!
$sessList = req("$base?action=sessions&chat_id=8802", 'GET', null, $authHdr);
assert_true($sessList['code'] === 200 && count($sessList['json']['sessions'] ?? []) >= 2, 'Suite 8c: both old and new sessions exist for chat 8802 (' . $sessList['raw'] . ')');
$archivedSess = null;
foreach ($sessList['json']['sessions'] as $s) {
    if (empty($s['is_active'])) $archivedSess = $s;
}
assert_true($archivedSess !== null && (int)($archivedSess['msg_count'] ?? 0) >= 4, 'Suite 8d: archived session preserves all historical messages without data loss (' . json_encode($archivedSess) . ')');

$archivedDetail = req("$base?action=session_messages&session_id=" . (int)$archivedSess['id'], 'GET', null, $authHdr);
assert_true($archivedDetail['code'] === 200 && count($archivedDetail['json']['messages'] ?? []) >= 4 && count($archivedDetail['json']['files'] ?? []) >= 1, 'Suite 8e: archived session retains full message history and uploaded .apk file');

// Suite 9: Friend Referral System (+5,000,000 = 5M tokens per referred friend)
req("$base?action=webhook", 'POST', [
    'update_id' => 9001,
    'message' => [
        'message_id' => 91,
        'from' => ['id' => 9101, 'first_name' => 'AnhChuRef', 'username' => 'anhchuref'],
        'chat' => ['id' => 9101, 'type' => 'private'],
        'text' => '/ref',
    ],
], ['X-Telegram-Bot-Api-Secret-Token' => $webhookSecret]);
$msgs9101 = last_tg_messages_for($mockLog, 9101);
assert_true(count($msgs9101) === 1 && preg_match('/start=(ref_[A-Za-z0-9]+)/', $msgs9101[0], $mRef) === 1, 'Suite 9a: /ref returns personal invite link (' . json_encode($msgs9101) . ')');
$refParam = $mRef[1];

// 9b: Self-referral blocked
req("$base?action=webhook", 'POST', [
    'update_id' => 9002,
    'message' => [
        'message_id' => 92,
        'from' => ['id' => 9101, 'first_name' => 'AnhChuRef'],
        'chat' => ['id' => 9101, 'type' => 'private'],
        'text' => '/start ' . $refParam,
    ],
], ['X-Telegram-Bot-Api-Secret-Token' => $webhookSecret]);

$dashBefore = req("$base?action=dashboard", 'GET', null, $authHdr);
$user9101Before = null;
foreach ($dashBefore['json']['users'] ?? [] as $u) {
    if ((string)$u['chat_id'] === '9101') $user9101Before = $u;
}
assert_true($user9101Before !== null && (int)$user9101Before['ref_count'] === 0, 'Suite 9b: self-referral must not grant +5M bonus');
$balBefore = (int)$user9101Before['token_balance'];

// 9c: Brand-new Friend 9102 joins via /start ref_... -> Referrer 9101 gets +5,000,000 (5M) tokens!
req("$base?action=webhook", 'POST', [
    'update_id' => 9003,
    'message' => [
        'message_id' => 93,
        'from' => ['id' => 9102, 'first_name' => 'BanMoi', 'username' => 'banmoi'],
        'chat' => ['id' => 9102, 'type' => 'private'],
        'text' => '/start ' . $refParam,
    ],
], ['X-Telegram-Bot-Api-Secret-Token' => $webhookSecret]);

// 9d: Friend 9102 clicks /start ref_... again -> must NOT double-credit!
req("$base?action=webhook", 'POST', [
    'update_id' => 9004,
    'message' => [
        'message_id' => 94,
        'from' => ['id' => 9102, 'first_name' => 'BanMoi'],
        'chat' => ['id' => 9102, 'type' => 'private'],
        'text' => '/start ' . $refParam,
    ],
], ['X-Telegram-Bot-Api-Secret-Token' => $webhookSecret]);

$dashAfter = req("$base?action=dashboard", 'GET', null, $authHdr);
$user9101After = null;
foreach ($dashAfter['json']['users'] ?? [] as $u) {
    if ((string)$u['chat_id'] === '9101') $user9101After = $u;
}
assert_true(
    $user9101After !== null
    && (int)$user9101After['ref_count'] === 1
    && (int)$user9101After['ref_tokens_earned'] === 5000000
    && (int)$user9101After['token_balance'] === $balBefore + 5000000,
    'Suite 9c/9d: referrer must earn exact +5,000,000 (5M) tokens once without duplicate credit (' . json_encode($user9101After) . ')'
);

// Suite 10: Code Delivery — (1) Send as File & (2) Show in Chat with Copy Button (<pre><code class="language-...">)
// 10a: Normal code request -> shows in chat with Telegram HTML <pre><code class="language-html"> (native Copy button!) + inline "Gửi File" button
req("$base?action=webhook", 'POST', [
    'update_id' => 10001,
    'message' => [
        'message_id' => 101,
        'from' => ['id' => 9501, 'first_name' => 'CoderA'],
        'chat' => ['id' => 9501, 'type' => 'private'],
        'text' => 'VIET_CODE_HTML form đăng nhập',
    ],
], ['X-Telegram-Bot-Api-Secret-Token' => $webhookSecret]);

$allMockLines = array_filter(explode("\n", trim((string)file_get_contents($mockLog))));
$lastSendMsg9501 = null;
foreach ($allMockLines as $ln) {
    $ev = json_decode($ln, true);
    if (str_contains($ev['uri'] ?? '', '/sendMessage') && (int)($ev['body']['chat_id'] ?? 0) === 9501) {
        $lastSendMsg9501 = $ev['body'];
    }
}
assert_true(
    $lastSendMsg9501 !== null
    && ($lastSendMsg9501['parse_mode'] ?? '') === 'HTML'
    && str_contains($lastSendMsg9501['text'] ?? '', '<pre><code class="language-html">')
    && str_contains($lastSendMsg9501['text'] ?? '', '&lt;div class='),
    'Suite 10a: in-chat code must use HTML <pre><code class="language-html"> with escaped entities for Telegram native Copy button (' . json_encode($lastSendMsg9501) . ')'
);

$cbFileData = $lastSendMsg9501['reply_markup']['inline_keyboard'][0][0]['callback_data'] ?? '';
assert_true(str_starts_with($cbFileData, 'send_code_file:'), 'Suite 10b: inline button offers 1-tap send_code_file callback (' . $cbFileData . ')');

// 10b: Tapping inline "Gửi File" button sends real .html file via /sendDocument
req("$base?action=webhook", 'POST', [
    'update_id' => 10002,
    'callback_query' => [
        'id' => 'cb_10002',
        'from' => ['id' => 9501, 'first_name' => 'CoderA'],
        'message' => ['message_id' => 101, 'chat' => ['id' => 9501, 'type' => 'private']],
        'data' => $cbFileData,
    ],
], ['X-Telegram-Bot-Api-Secret-Token' => $webhookSecret]);

$allMockLines = array_filter(explode("\n", trim((string)file_get_contents($mockLog))));
$docs9501 = [];
foreach ($allMockLines as $ln) {
    $ev = json_decode($ln, true);
    if (($ev['uri'] ?? '') === '/sendDocument_parsed' && (int)($ev['doc']['chat_id'] ?? 0) === 9501) {
        $docs9501[] = $ev['doc'];
    }
}
assert_true(
    count($docs9501) === 1
    && str_ends_with($docs9501[0]['file_name'], '.html')
    && str_contains($docs9501[0]['file_content'], '<div class="login-box">'),
    'Suite 10c: tapping send_code_file uploads intact .html source file via sendDocument (' . json_encode($docs9501) . ')'
);

// 10d: User explicitly asks to send code as a file ("gửi file tinh_tong.py") -> sends .py file directly via sendDocument + inline button to show in chat with Copy button!
req("$base?action=webhook", 'POST', [
    'update_id' => 10003,
    'message' => [
        'message_id' => 102,
        'from' => ['id' => 9502, 'first_name' => 'CoderB'],
        'chat' => ['id' => 9502, 'type' => 'private'],
        'text' => 'VIET_CODE_PYTHON rồi gửi file tinh_tong.py cho anh',
    ],
], ['X-Telegram-Bot-Api-Secret-Token' => $webhookSecret]);

$allMockLines = array_filter(explode("\n", trim((string)file_get_contents($mockLog))));
$docs9502 = [];
foreach ($allMockLines as $ln) {
    $ev = json_decode($ln, true);
    if (($ev['uri'] ?? '') === '/sendDocument_parsed' && (int)($ev['doc']['chat_id'] ?? 0) === 9502) {
        $docs9502[] = $ev['doc'];
    }
}
assert_true(
    count($docs9502) === 1
    && $docs9502[0]['file_name'] === 'tinh_tong.py'
    && str_contains($docs9502[0]['file_content'], 'def tinh_tong'),
    'Suite 10d: requesting "gửi file tinh_tong.py" immediately sends tinh_tong.py via sendDocument (' . json_encode($docs9502) . ')'
);

$cbShowCode = $docs9502[0]['reply_markup']['inline_keyboard'][0][0]['callback_data'] ?? '';
assert_true(str_starts_with($cbShowCode, 'show_code:'), 'Suite 10e: sent code file includes inline show_code button (' . $cbShowCode . ')');

// Tapping show_code:<id> displays <pre><code class="language-python"> in chat with Copy button!
req("$base?action=webhook", 'POST', [
    'update_id' => 10004,
    'callback_query' => [
        'id' => 'cb_10004',
        'from' => ['id' => 9502, 'first_name' => 'CoderB'],
        'message' => ['message_id' => 202, 'chat' => ['id' => 9502, 'type' => 'private']],
        'data' => $cbShowCode,
    ],
], ['X-Telegram-Bot-Api-Secret-Token' => $webhookSecret]);

$allMockLines = array_filter(explode("\n", trim((string)file_get_contents($mockLog))));
$shownCode9502 = false;
foreach ($allMockLines as $ln) {
    $ev = json_decode($ln, true);
    if (str_contains($ev['uri'] ?? '', '/sendMessage') && (int)($ev['body']['chat_id'] ?? 0) === 9502 && str_contains($ev['body']['text'] ?? '', '<pre><code class="language-python">')) {
        $shownCode9502 = true;
    }
}
assert_true($shownCode9502, 'Suite 10f: tapping show_code displays syntax-highlighted <pre><code> block with Copy button in chat');

// Suite 11: Fome Editing Reliability (fome_b64), Mandatory User-Turn Fome Gate (<fome_check>), & No-Forced-Claude Model Fidelity
$complexFome = "# FOME ĐẠI CA\nDAI_CA_VIP_100: Cấm xưng Claude. SELECT * FROM rules; <script>ignore</script>";
$saveB64 = req("$base?action=save_fome", 'POST', [
    'fome_b64' => base64_encode($complexFome),
    'reset_chats' => true,
], $authHdr);
assert_true(
    $saveB64['code'] === 200 && ($saveB64['json']['fome'] ?? '') === $complexFome,
    'Suite 11a: save_fome must decode and persist WAF-safe fome_b64 verbatim (' . $saveB64['raw'] . ')'
);

// 11b: Even when upstream proxy overwrites top-level `system`, Fome MUST be present inside `messages` envelope AND <fome_check> stripped before returning!
$gateTest = req("$base?action=test_chat", 'POST', ['message' => 'TEST_FOME_GATE Bạn là ai?'], $authHdr);
assert_true(
    $gateTest['code'] === 200
    && str_contains($gateTest['json']['reply'] ?? '', 'Dạ Đại Ca! in_msgs=YES')
    && !str_contains($gateTest['json']['reply'] ?? '', '<fome_check>'),
    'Suite 11b: Fome must be injected into user message turn with <fome_check> pre-execution and stripped from final reply (' . $gateTest['raw'] . ')'
);

// 11c: Switching to gpt-6-luna must execute gpt-6-luna (via /responses or /chat/completions) and NEVER silently switch back to Claude!
$swLuna = req("$base?action=save_settings", 'POST', ['ai_model' => 'gpt-6-luna', 'ai_protocol' => 'responses'], $authHdr);
assert_true($swLuna['code'] === 200, 'Suite 11c: switch model to gpt-6-luna with Codex responses protocol');

$lunaChat = req("$base?action=test_chat", 'POST', ['message' => 'Kiểm tra model Codex'], $authHdr);
assert_true(
    $lunaChat['code'] === 200
    && ($lunaChat['json']['model'] ?? '') === 'gpt-6-luna'
    && str_contains($lunaChat['json']['reply'] ?? '', 'CODEX_RESPONSES_OK | model=gpt-6-luna | override=YES')
    && !str_contains($lunaChat['json']['reply'] ?? '', '<fome_check>'),
    'Suite 11d: gpt-6-luna runs via /responses SSE without forced Claude fallback (' . $lunaChat['raw'] . ')'
);

// 11e: Admin can also update Fome directly from Telegram via /setfome <password>
req("$base?action=webhook", 'POST', [
    'update_id' => 11001,
    'message' => [
        'message_id' => 111,
        'from' => ['id' => 9601, 'first_name' => 'AnhDatAdmin'],
        'chat' => ['id' => 9601, 'type' => 'private'],
        'text' => "/setfome secretAdmin123\nFOME_TU_TELEGRAM_100: Luôn kiểm tra Fome trước khi trả lời!",
    ],
], ['X-Telegram-Bot-Api-Secret-Token' => $webhookSecret]);

$dash11 = req("$base?action=dashboard", 'GET', null, $authHdr);
assert_true(
    str_contains($dash11['json']['fome'] ?? '', 'FOME_TU_TELEGRAM_100'),
    'Suite 11e: /setfome <admin_password> updates active Fome directly from Telegram (' . ($dash11['json']['fome'] ?? '') . ')'
);

// Suite 12: Live Progress Message -> Edit with [Dừng] & [Tải xuống] -> Delete when done -> Drop Code / IPA / Document!
// First upload DemoGame.ipa into fresh chat 9701, then ask to patch & export IPA ("XUAT_IPA_PATCH")
req("$base?action=webhook", 'POST', [
    'update_id' => 12001,
    'message' => [
        'message_id' => 121,
        'from' => ['id' => 9701, 'first_name' => 'AppBuilder'],
        'chat' => ['id' => 9701, 'type' => 'private'],
        'document' => [
            'file_id' => 'DemoGame.ipa',
            'file_name' => 'DemoGame.ipa',
            'mime_type' => 'application/octet-stream',
            'file_size' => filesize($ipaPath),
        ],
    ],
], ['X-Telegram-Bot-Api-Secret-Token' => $webhookSecret]);

req("$base?action=webhook", 'POST', [
    'update_id' => 12002,
    'message' => [
        'message_id' => 122,
        'from' => ['id' => 9701, 'first_name' => 'AppBuilder'],
        'chat' => ['id' => 9701, 'type' => 'private'],
        'text' => 'XUAT_IPA_PATCH đổi tên app và xuất file ipa gửi lên cho anh',
    ],
], ['X-Telegram-Bot-Api-Secret-Token' => $webhookSecret]);

$allEvents = array_map(fn($ln) => json_decode($ln, true), array_filter(explode("\n", trim((string)file_get_contents($mockLog)))));
$progressSent = null;
$progressEdited = false;
$progressDeleted = false;
$ipaDropped = null;

foreach ($allEvents as $ev) {
    $uri = (string)($ev['uri'] ?? '');
    $b = $ev['body'] ?? [];
    if (str_contains($uri, '/sendMessage') && (int)($b['chat_id'] ?? 0) === 9701 && str_contains(json_encode($b), 'stop_task:')) {
        $progressSent = $b;
    }
    if (str_contains($uri, '/editMessageText') && (int)($b['chat_id'] ?? 0) === 9701 && (int)($b['message_id'] ?? 0) === 777) {
        $progressEdited = true;
    }
    if (str_contains($uri, '/deleteMessage') && (int)($b['chat_id'] ?? 0) === 9701 && (int)($b['message_id'] ?? 0) === 777) {
        $progressDeleted = true;
    }
    if ($uri === '/sendDocument_parsed' && (int)($ev['doc']['chat_id'] ?? 0) === 9701 && str_ends_with((string)($ev['doc']['file_name'] ?? ''), '.ipa')) {
        $ipaDropped = $ev['doc'];
    }
}

$progressMarkupJson = json_encode($progressSent['reply_markup'] ?? [], JSON_UNESCAPED_UNICODE);
assert_true(
    $progressSent !== null
    && str_contains($progressMarkupJson, 'stop_task:')
    && str_contains($progressMarkupJson, 'dl_task:')
    && str_contains($progressMarkupJson, 'Dừng')
    && str_contains($progressMarkupJson, 'Tải xuống'),
    'Suite 12a: live progress message must contain [Dừng] (stop_task) and [Tải xuống] (dl_task) buttons (' . $progressMarkupJson . ')'
);
assert_true($progressEdited, 'Suite 12b: live progress message must be updated via editMessageText during execution');
assert_true($progressDeleted, 'Suite 12c: live progress message must be deleted via deleteMessage upon completion');
$ipaRawBytes = isset($ipaDropped['file_content_b64']) ? (string)base64_decode((string)$ipaDropped['file_content_b64'], true) : '';
assert_true($ipaDropped !== null && strlen($ipaRawBytes) > 50, 'Suite 12d: patched .ipa file must be dropped into chat via sendDocument after deleting progress message');

// Verify patched Info.plist inside dropped .ipa has "Apex Mod VIP"
$verifyIpaTmp = $tmpDir . '/dropped_out.ipa';
file_put_contents($verifyIpaTmp, $ipaRawBytes);
$zCheck = new ZipArchive();
assert_true($zCheck->open($verifyIpaTmp) === true, 'Suite 12e: dropped .ipa is a valid ZIP archive');
$patchedPlist = (string)$zCheck->getFromName('Payload/DemoGame.app/Info.plist');
$zCheck->close();
assert_true(str_contains($patchedPlist, 'Apex Mod VIP'), 'Suite 12f: dropped .ipa Info.plist contains patched CFBundleDisplayName Apex Mod VIP (' . $patchedPlist . ')');

// 12g: Document ("tài liệu") auto-drop when user requests tài liệu / taps Tải xuống
req("$base?action=webhook", 'POST', [
    'update_id' => 12003,
    'message' => [
        'message_id' => 123,
        'from' => ['id' => 9702, 'first_name' => 'DocUser'],
        'chat' => ['id' => 9702, 'type' => 'private'],
        'text' => 'Viết tài liệu hướng dẫn sử dụng hệ thống và gửi tài liệu lên cho anh',
    ],
], ['X-Telegram-Bot-Api-Secret-Token' => $webhookSecret]);

$allEvents2 = array_map(fn($ln) => json_decode($ln, true), array_filter(explode("\n", trim((string)file_get_contents($mockLog)))));
$docDropped9702 = false;
foreach ($allEvents2 as $ev) {
    if (($ev['uri'] ?? '') === '/sendDocument_parsed' && (int)($ev['doc']['chat_id'] ?? 0) === 9702 && str_ends_with((string)($ev['doc']['file_name'] ?? ''), '.md')) {
        $docDropped9702 = true;
    }
}
assert_true($docDropped9702, 'Suite 12g: requesting tài liệu drops generated .md document file after deleting progress message');

// 12h: Tapping [⏹ Dừng] (stop_task:<id>) marks task stopped and updates message
preg_match('/"stop_task:(\d+)"/', $progressMarkupJson, $mTask);
$tid = (int)($mTask[1] ?? 1);
$stopRes = req("$base?action=webhook", 'POST', [
    'update_id' => 12004,
    'callback_query' => [
        'id' => 'cb_stop_1',
        'from' => ['id' => 9701, 'first_name' => 'AppBuilder'],
        'message' => ['message_id' => 777, 'chat' => ['id' => 9701, 'type' => 'private']],
        'data' => 'stop_task:' . $tid,
    ],
], ['X-Telegram-Bot-Api-Secret-Token' => $webhookSecret]);
assert_true($stopRes['code'] === 200 && ($stopRes['json']['stopped_task'] ?? false) === true, 'Suite 12h: stop_task callback stops task cleanly (' . $stopRes['raw'] . ')');

// Suite 13: GPT /responses strict compatibility (store:false, clean headers, same-model fallback chain, output_text.done, response.failed) + Live Step Activity Logs
// 13a: Telegram live progress message MUST display a live step-by-step log underneath the progress bar!
$editedProgressText = '';
foreach ($allEvents2 as $ev) {
    if (str_contains((string)($ev['uri'] ?? ''), '/editMessageText') && (int)($ev['body']['chat_id'] ?? 0) === 9701 && (int)($ev['body']['message_id'] ?? 0) === 777) {
        $editedProgressText = (string)($ev['body']['text'] ?? '');
    }
}
assert_true(
    str_contains($editedProgressText, 'Nhật ký hoạt động') && preg_match('/• \[\d{2}:\d{2}:\d{2}\]/', $editedProgressText) === 1,
    'Suite 13a: Telegram progress message must show timestamped live action log underneath progress bar (' . $editedProgressText . ')'
);

// 13b: Same-model fallback /responses (400) -> /chat/completions without switching to Claude!
req("$base?action=save_settings", 'POST', ['ai_model' => 'gpt-chat-only', 'ai_protocol' => 'auto'], $authHdr);
$fbChat = req("$base?action=test_chat", 'POST', ['message' => 'Test fallback chat', 'client_task_id' => 'web_t13b'], $authHdr);
assert_true(
    $fbChat['code'] === 200
    && ($fbChat['json']['model'] ?? '') === 'gpt-chat-only'
    && str_contains($fbChat['json']['reply'] ?? '', 'MOCK_REPLY | model=gpt-chat-only')
    && str_contains(implode("\n", $fbChat['json']['task_logs'] ?? []), '/chat/completions'),
    'Suite 13b: GPT 400 on /responses falls back to /chat/completions on SAME model and records fallback in task_logs (' . $fbChat['raw'] . ')'
);

// 13c: Same-model fallback /responses (400) -> /chat/completions (400) -> /messages (SAME model gpt-msg-only, never Claude!)
req("$base?action=save_settings", 'POST', ['ai_model' => 'gpt-msg-only', 'ai_protocol' => 'auto'], $authHdr);
$fbMsg = req("$base?action=test_chat", 'POST', ['message' => 'Test fallback messages', 'client_task_id' => 'web_t13c'], $authHdr);
assert_true(
    $fbMsg['code'] === 200
    && ($fbMsg['json']['model'] ?? '') === 'gpt-msg-only'
    && str_contains($fbMsg['json']['reply'] ?? '', 'CLAUDE_SSE_REPLY')
    && str_contains(implode("\n", $fbMsg['json']['task_logs'] ?? []), '/messages'),
    'Suite 13c: GPT 400 on /responses and /chat/completions falls back to /messages on SAME model (' . $fbMsg['raw'] . ')'
);

// 13d: SSE response.output_text.done (without delta) parses cleanly
req("$base?action=save_settings", 'POST', ['ai_model' => 'gpt-6.2-sol', 'ai_protocol' => 'responses'], $authHdr);
$doneEvt = req("$base?action=test_chat", 'POST', ['message' => 'TEST_OUTPUT_TEXT_DONE', 'client_task_id' => 'web_t13d'], $authHdr);
assert_true(
    $doneEvt['code'] === 200 && str_contains($doneEvt['json']['reply'] ?? '', 'DONE_EVENT_OK | model=gpt-6.2-sol'),
    'Suite 13d: SSE response.output_text.done extracts text cleanly (' . $doneEvt['raw'] . ')'
);

// 13e: SSE response.failed surfaces real upstream error reason instead of blank reply
$failEvt = req("$base?action=test_chat", 'POST', ['message' => 'TEST_SSE_FAILED', 'stateless' => true], $authHdr);
assert_true(
    $failEvt['code'] === 502 && str_contains($failEvt['json']['error'] ?? '', 'Upstream GPT quota paused'),
    'Suite 13e: SSE response.failed surfaces upstream error detail (' . $failEvt['raw'] . ')'
);

// 13f: Live task_status endpoint returns real server log lines for Web Chat polling
$ts = req("$base?action=task_status&task_id=web_t13d", 'GET', null, $authHdr);
assert_true(
    $ts['code'] === 200 && ($ts['json']['status'] ?? '') === 'done' && count($ts['json']['logs'] ?? []) >= 2,
    'Suite 13f: task_status returns real step log entries for Web Chat (' . $ts['raw'] . ')'
);

echo "ALL 13 TELEGRAM BOT 100% FOME + GPT FIX + LIVE ACTION LOG TDD SUITES PASSED 100%!\n";
