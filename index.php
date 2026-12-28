<?php
declare(strict_types=1);
require_once __DIR__ . '/core.php';

$siteName = ks_get_setting($ksPdo, 'site_name', 'NEXUS KEY SERVER');
$freeHours = max(1, (int)ks_get_setting($ksPdo, 'free_key_hours', '24'));
$freeEnabled = ks_get_setting($ksPdo, 'free_key_enabled', '1') === '1';
$link4mReady = ks_get_setting($ksPdo, 'link4m_api_token') !== '';
$minWait = max(0, (int)ks_get_setting($ksPdo, 'min_bypass_seconds', '15'));
$fp = ks_get_or_set_fingerprint();
$hwidParam = ks_clean_hwid((string)($_GET['hwid'] ?? ''));

$activeKey = null;
$callbackError = '';
$callbackCode = '';

if (($_GET['step'] ?? '') === 'verify') {
    $res = ks_complete_link4m_challenge(
        $ksPdo,
        (string)($_GET['token'] ?? ''),
        (string)($_GET['sig'] ?? ''),
        $fp,
        ks_client_ip()
    );
    if (!empty($res['ok']) && !empty($res['key'])) {
        $activeKey = $res['key'];
    } else {
        $callbackError = (string)($res['error'] ?? 'Không thể xác thực liên kết.');
        $callbackCode = (string)($res['code'] ?? 'error');
    }
}

if ($activeKey === null && $callbackError === '') {
    $found = ks_find_active_free_key($ksPdo, $hwidParam, $fp);
    if ($found !== null) {
        $activeKey = ks_format_key_public($found);
    }
}

$e = fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $e($siteName) ?> — Lấy Key Free <?= (int)$freeHours ?>h (Link4m)</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg: #020617;
      --surface: #0e1223;
      --surface-2: #1a1e2f;
      --border: #334155;
      --fg: #f8fafc;
      --fg-muted: #94a3b8;
      --accent: #22c55e;
      --accent-hover: #16a34a;
      --accent-fg: #0f172a;
      --sky: #38bdf8;
      --amber: #f59e0b;
      --danger: #ef4444;
      --font-sans: 'IBM Plex Sans', system-ui, -apple-system, sans-serif;
      --font-mono: 'JetBrains Mono', ui-monospace, monospace;
      --radius: 14px;
    }
    *, *::before, *::after { box-sizing: border-box; }
    html, body {
      margin: 0;
      padding: 0;
      background: radial-gradient(circle at 20% 0%, rgba(34, 197, 94, 0.08), transparent 40%),
                  radial-gradient(circle at 85% 10%, rgba(56, 189, 248, 0.08), transparent 40%),
                  var(--bg);
      color: var(--fg);
      font-family: var(--font-sans);
      font-size: 15px;
      line-height: 1.55;
      min-height: 100vh;
    }
    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after { transition: none !important; animation: none !important; }
    }
    :focus-visible { outline: 2px solid var(--sky); outline-offset: 2px; }
    a { color: var(--sky); text-decoration: none; }
    a:hover { text-decoration: underline; }
    .hidden { display: none !important; }

    .topbar {
      position: sticky;
      top: 0;
      z-index: 20;
      background: rgba(2, 6, 23, 0.88);
      backdrop-filter: blur(12px);
      border-bottom: 1px solid rgba(51, 65, 85, 0.7);
    }
    .topbar-inner {
      max-width: 980px;
      margin: 0 auto;
      padding: 12px 18px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
    }
    .brand { display: flex; align-items: center; gap: 11px; }
    .brand-icon {
      width: 38px; height: 38px;
      border-radius: 10px;
      background: rgba(34, 197, 94, 0.14);
      border: 1px solid rgba(34, 197, 94, 0.4);
      color: var(--accent);
      display: grid;
      place-items: center;
      flex-shrink: 0;
    }
    .brand-title { font-weight: 700; font-size: 1rem; letter-spacing: 0.01em; }
    .brand-sub { font-size: 0.76rem; color: var(--fg-muted); display: flex; align-items: center; gap: 6px; }
    .dot { width: 8px; height: 8px; border-radius: 50%; background: var(--accent); display: inline-block; box-shadow: 0 0 8px var(--accent); }
    .nav-actions { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }

    button, .btn {
      font: inherit;
      font-weight: 600;
      font-size: 0.9rem;
      min-height: 44px;
      padding: 0 18px;
      border-radius: 10px;
      border: 1px solid var(--border);
      background: var(--surface-2);
      color: var(--fg);
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      transition: background 180ms ease, border-color 180ms ease, transform 120ms ease;
      text-decoration: none;
    }
    button:hover, .btn:hover { background: #262d47; border-color: #475569; text-decoration: none; }
    button:active, .btn:active { transform: translateY(1px); }
    button:disabled { opacity: 0.55; cursor: not-allowed; }
    .btn-primary {
      background: var(--accent);
      color: var(--accent-fg);
      border-color: var(--accent);
      font-weight: 700;
    }
    .btn-primary:hover { background: var(--accent-hover); border-color: var(--accent-hover); }
    .btn-sky {
      background: rgba(56, 189, 248, 0.14);
      border-color: rgba(56, 189, 248, 0.45);
      color: #7dd3fc;
    }
    .btn-sky:hover { background: rgba(56, 189, 248, 0.24); }
    .btn-sm { min-height: 36px; padding: 0 13px; font-size: 0.82rem; }

    .container { max-width: 980px; margin: 0 auto; padding: 28px 18px 56px; }
    .hero { text-align: center; max-width: 680px; margin: 0 auto 24px; }
    .badge {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 5px 12px;
      border-radius: 999px;
      font-size: 0.78rem;
      font-weight: 600;
      background: rgba(34, 197, 94, 0.12);
      border: 1px solid rgba(34, 197, 94, 0.35);
      color: #86efac;
      margin-bottom: 12px;
    }
    .hero h1 { font-size: clamp(1.65rem, 3.8vw, 2.3rem); line-height: 1.2; margin: 0 0 10px; letter-spacing: -0.02em; }
    .hero p { color: var(--fg-muted); margin: 0; font-size: 0.96rem; }

    .card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 22px;
      margin-bottom: 18px;
    }
    .card-title { font-size: 1.05rem; font-weight: 700; display: flex; align-items: center; gap: 9px; margin: 0 0 6px; }
    .card-desc { color: var(--fg-muted); font-size: 0.87rem; margin: 0 0 16px; }

    .steps {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 12px;
      margin-bottom: 20px;
    }
    @media (max-width: 680px) { .steps { grid-template-columns: 1fr; } }
    .step-item {
      background: var(--surface-2);
      border: 1px solid var(--border);
      border-radius: 11px;
      padding: 13px 14px;
      display: flex;
      gap: 11px;
      align-items: flex-start;
    }
    .step-num {
      width: 26px; height: 26px;
      border-radius: 7px;
      background: rgba(56, 189, 248, 0.16);
      color: var(--sky);
      font-family: var(--font-mono);
      font-weight: 700;
      font-size: 0.82rem;
      display: grid;
      place-items: center;
      flex-shrink: 0;
    }
    .step-label { font-weight: 600; font-size: 0.88rem; }
    .step-sub { color: var(--fg-muted); font-size: 0.78rem; margin-top: 2px; }

    label { display: block; font-size: 0.83rem; font-weight: 600; color: #cbd5e1; margin-bottom: 6px; }
    input[type="text"] {
      width: 100%;
      min-height: 44px;
      padding: 10px 14px;
      border-radius: 10px;
      border: 1px solid var(--border);
      background: var(--bg);
      color: var(--fg);
      font-family: var(--font-mono);
      font-size: 0.9rem;
    }
    input[readonly] { opacity: 0.85; border-style: dashed; }

    .alert {
      border-radius: 11px;
      padding: 13px 15px;
      margin-bottom: 16px;
      font-size: 0.88rem;
      border: 1px solid var(--border);
      background: var(--surface-2);
    }
    .alert-err { border-color: rgba(239, 68, 68, 0.55); background: rgba(239, 68, 68, 0.12); color: #fca5a5; }
    .alert-warn { border-color: rgba(245, 158, 11, 0.5); background: rgba(245, 158, 11, 0.11); color: #fde68a; }

    .key-box {
      background: var(--bg);
      border: 1px solid rgba(34, 197, 94, 0.5);
      border-radius: 12px;
      padding: 18px;
      text-align: center;
      margin: 14px 0 18px;
    }
    .key-value {
      font-family: var(--font-mono);
      font-size: clamp(1.25rem, 3.8vw, 1.8rem);
      font-weight: 700;
      color: #4ade80;
      letter-spacing: 0.05em;
      word-break: break-all;
      margin: 6px 0 10px;
    }
    .key-meta-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 10px;
      margin-top: 12px;
    }
    @media (max-width: 600px) { .key-meta-grid { grid-template-columns: 1fr; } }
    .meta-tile {
      background: var(--surface-2);
      border: 1px solid var(--border);
      border-radius: 9px;
      padding: 10px 12px;
      text-align: left;
    }
    .meta-k { font-size: 0.72rem; color: var(--fg-muted); text-transform: uppercase; letter-spacing: 0.04em; }
    .meta-v { font-family: var(--font-mono); font-size: 0.9rem; font-weight: 600; margin-top: 2px; word-break: break-all; }

    .two-col { display: grid; grid-template-columns: 1.2fr 1fr; gap: 16px; }
    @media (max-width: 760px) { .two-col { grid-template-columns: 1fr; } }

    .row-flex { display: flex; gap: 10px; align-items: stretch; flex-wrap: wrap; }
    .row-flex input { flex: 1; min-width: 190px; }

    .check-result {
      margin-top: 12px;
      padding: 12px 14px;
      border-radius: 10px;
      background: var(--bg);
      border: 1px solid var(--border);
      font-size: 0.85rem;
    }

    #toast {
      position: fixed;
      bottom: 20px;
      right: 20px;
      z-index: 90;
      padding: 11px 16px;
      border-radius: 10px;
      background: #0f172a;
      border: 1px solid var(--accent);
      color: #bbf7d0;
      font-size: 0.85rem;
      font-weight: 600;
      box-shadow: 0 12px 30px rgba(0, 0, 0, 0.5);
    }
    #toast.err { border-color: var(--danger); color: #fca5a5; }
    .footer-note { text-align: center; color: var(--fg-muted); font-size: 0.78rem; margin-top: 26px; }
  </style>
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <div class="brand">
        <div class="brand-icon" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/>
          </svg>
        </div>
        <div>
          <div class="brand-title"><?= $e($siteName) ?></div>
          <div class="brand-sub"><span class="dot"></span>Hệ thống cấp Key tự động 24/7</div>
        </div>
      </div>

      <nav class="nav-actions" aria-label="Điều hướng">
        <a href="api-server.php" class="btn btn-sky btn-sm">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>
          </svg>
          API Key Server
        </a>
      </nav>
    </div>
  </header>

  <main class="container">
    <section class="hero">
      <div class="badge">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
          <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
        </svg>
        Tự động cấp Key Free <?= (int)$freeHours ?> giờ qua Link4m
      </div>
      <h1>Lấy Key Free <?= (int)$freeHours ?>h Nhanh Chóng</h1>
      <p>Hoàn thành 1 bước vượt liên kết <strong>Link4m</strong> để hệ thống tự động tạo mã License Key sử dụng ngay trong <?= (int)$freeHours ?> giờ.</p>
    </section>

    <section class="card" id="getkeyMainCard">
      <div class="steps" aria-label="Quy trình lấy Key">
        <div class="step-item">
          <div class="step-num">1</div>
          <div>
            <div class="step-label">Tạo liên kết Link4m</div>
            <div class="step-sub">Bấm nút bên dưới để mở trang vượt link.</div>
          </div>
        </div>
        <div class="step-item">
          <div class="step-num">2</div>
          <div>
            <div class="step-label">Hoàn thành vượt link</div>
            <div class="step-sub">Xác thực chống bypass tối thiểu <?= (int)$minWait ?>s.</div>
          </div>
        </div>
        <div class="step-item">
          <div class="step-num">3</div>
          <div>
            <div class="step-label">Nhận Key Free <?= (int)$freeHours ?>h</div>
            <div class="step-sub">Tự động cấp mã &amp; copy 1 chạm.</div>
          </div>
        </div>
      </div>

      <?php if ($callbackError !== ''): ?>
        <div class="alert alert-err" role="alert">
          <strong><?= $callbackCode === 'bypass_detected' ? 'Phát hiện vượt link quá nhanh' : 'Xác thực chưa thành công' ?>:</strong>
          <?= $e($callbackError) ?>
          <div style="margin-top: 10px;">
            <a href="index.php<?= $hwidParam !== '' ? '?hwid=' . urlencode($hwidParam) : '' ?>" class="btn btn-sm">Quay lại Lấy Key</a>
          </div>
        </div>
      <?php endif; ?>

      <!-- Result Card (shown if active key exists or after completing Link4m) -->
      <div id="keyResultCard" class="<?= $activeKey ? '' : 'hidden' ?>">
        <div class="card-title" style="color: #4ade80;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
          </svg>
          Key Free <?= (int)$freeHours ?>h của bạn đã sẵn sàng!
        </div>
        <div class="key-box">
          <div style="font-size: 0.78rem; color: var(--fg-muted); text-transform: uppercase; letter-spacing: 0.06em;">Mã License Key</div>
          <div class="key-value" id="issuedKeyText"><?= $e($activeKey['key_code'] ?? '') ?></div>
          <div class="row-flex" style="justify-content: center;">
            <button type="button" class="btn-primary" id="copyKeyBtn">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
              </svg>
              Copy Key Ngay
            </button>
            <a href="api-server.php" class="btn btn-sky">Xem API Xác Thực</a>
          </div>
        </div>

        <div class="key-meta-grid">
          <div class="meta-tile">
            <div class="meta-k">Thời gian còn lại</div>
            <div class="meta-v" id="countdownText" data-expires="<?= (int)($activeKey['expires_at'] ?? 0) ?>">--:--:--</div>
          </div>
          <div class="meta-tile">
            <div class="meta-k">Hết hạn lúc</div>
            <div class="meta-v" id="expiresAtText"><?= $activeKey && $activeKey['expires_at'] > 0 ? $e(gmdate('d/m/Y H:i', (int)$activeKey['expires_at'] + 7 * 3600) . ' (VN)') : 'Vĩnh viễn' ?></div>
          </div>
          <div class="meta-tile">
            <div class="meta-k">Thiết bị (HWID)</div>
            <div class="meta-v" id="issuedHwidText"><?= $e(($activeKey['hwid'] ?? '') !== '' ? $activeKey['hwid'] : 'Tự gắn khi đăng nhập') ?></div>
          </div>
        </div>
      </div>

      <!-- GetKey Action Form -->
      <div id="getKeyFormWrap" class="<?= $activeKey ? 'hidden' : '' ?>">
        <?php if (!$freeEnabled): ?>
          <div class="alert alert-warn">Hệ thống cấp Key Free tạm thời đang bảo trì. Vui lòng quay lại sau!</div>
        <?php elseif (!$link4mReady): ?>
          <div class="alert alert-warn">Chưa cấu hình API Token <strong>Link4m</strong>. Quản trị viên cần thêm Token Link4m trong trang quản trị trước khi cấp link rút gọn.</div>
        <?php endif; ?>

        <div style="margin-bottom: 14px;">
          <label for="hwidInput">Mã thiết bị / HWID <?= $hwidParam !== '' ? '(đã tự điền từ ứng dụng)' : '(tuỳ chọn — có thể để trống)' ?></label>
          <input
            type="text"
            id="hwidInput"
            value="<?= $e($hwidParam) ?>"
            placeholder="Ví dụ: A1B2-C3D4-E5F6 hoặc bỏ trống để tự gắn khi dùng"
            <?= $hwidParam !== '' ? 'readonly' : '' ?>
          >
        </div>

        <button type="button" class="btn-primary" id="getKeyBtn" style="width: 100%; min-height: 48px; font-size: 0.98rem;" <?= (!$freeEnabled) ? 'disabled' : '' ?>>
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/>
            <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>
          </svg>
          Lấy Key Free <?= (int)$freeHours ?>h (Vượt Link4m)
        </button>

        <div id="shortUrlBox" class="alert hidden" style="margin-top: 14px;">
          Đã tạo liên kết Link4m thành công! Nếu trình duyệt chưa tự chuyển trang, bấm nút bên dưới:
          <div style="margin-top: 10px;">
            <a href="#" id="shortUrlAnchor" class="btn btn-primary btn-sm" rel="noopener">Mở Link4m Ngay →</a>
          </div>
        </div>
        <div id="getKeyErrorBox" class="alert alert-err hidden" style="margin-top: 14px;" role="alert"></div>
      </div>
    </section>

    <div class="two-col">
      <!-- Public Key Lookup -->
      <section class="card">
        <div class="card-title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#38bdf8" stroke-width="2" aria-hidden="true">
            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
          </svg>
          Kiểm Tra Thời Hạn Key
        </div>
        <p class="card-desc">Tra cứu nhanh trạng thái, loại Key và thời gian còn lại (không chiếm slot thiết bị).</p>
        <form id="checkKeyForm" class="row-flex">
          <input type="text" id="checkKeyInput" placeholder="Nhập mã Key (VD: FREE-XXXX-XXXX)..." required>
          <button type="submit" class="btn-sky">Kiểm Tra</button>
        </form>
        <div id="checkKeyResult" class="check-result hidden"></div>
      </section>

      <!-- Public API Key Server Link Card -->
      <section class="card" style="display: flex; flex-direction: column; justify-content: space-between;">
        <div>
          <div class="card-title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="2" aria-hidden="true">
              <rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>
            </svg>
            API Key Server Công Khai
          </div>
          <p class="card-desc">Đường dẫn riêng dành cho mọi lập trình viên &amp; người dùng tích hợp xác thực Key (cURL, Python, JS, PHP, C#, C++, Lua) — ai cũng truy cập được.</p>
        </div>
        <a href="api-server.php" class="btn btn-sky" style="width: 100%;">Mở Trang API Key Server →</a>
      </section>
    </div>

    <div class="footer-note">
      <?= $e($siteName) ?> · Xác thực License Key thời gian thực · Tự động cấp Key <?= (int)$freeHours ?>h qua Link4m
    </div>
  </main>

  <div id="toast" class="hidden" role="status" aria-live="polite"></div>

  <script>
    (() => {
      const $ = (id) => document.getElementById(id);
      let toastTimer = null;

      function toast(msg, isErr = false) {
        const el = $('toast');
        el.textContent = msg;
        el.className = isErr ? 'err' : '';
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => el.classList.add('hidden'), 3200);
      }

      async function copyText(txt) {
        try {
          await navigator.clipboard.writeText(txt);
        } catch (_) {
          const ta = document.createElement('textarea');
          ta.value = txt;
          document.body.appendChild(ta);
          ta.select();
          document.execCommand('copy');
          ta.remove();
        }
      }

      function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, (c) => ({
          '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[c]));
      }

      function fmtCountdown(sec) {
        if (sec < 0) return 'Vĩnh viễn';
        if (sec === 0) return 'Đã hết hạn';
        const d = Math.floor(sec / 86400);
        const h = Math.floor((sec % 86400) / 3600);
        const m = Math.floor((sec % 3600) / 60);
        const s = sec % 60;
        const pad = (n) => String(n).padStart(2, '0');
        return (d > 0 ? d + ' ngày ' : '') + `${pad(h)}:${pad(m)}:${pad(s)}`;
      }

      function startCountdown() {
        const el = $('countdownText');
        if (!el) return;
        const exp = Number(el.dataset.expires || 0);
        if (exp <= 0) { el.textContent = 'Vĩnh viễn'; return; }
        const tick = () => {
          const left = Math.max(0, exp - Math.floor(Date.now() / 1000));
          el.textContent = fmtCountdown(left);
        };
        tick();
        setInterval(tick, 1000);
      }
      startCountdown();

      const copyBtn = $('copyKeyBtn');
      if (copyBtn) {
        copyBtn.addEventListener('click', async () => {
          const key = $('issuedKeyText').textContent.trim();
          if (!key) return;
          await copyText(key);
          toast('Đã copy mã Key: ' + key);
        });
      }

      const getKeyBtn = $('getKeyBtn');
      if (getKeyBtn) {
        getKeyBtn.addEventListener('click', async () => {
          const errBox = $('getKeyErrorBox');
          const shortBox = $('shortUrlBox');
          errBox.classList.add('hidden');
          shortBox.classList.add('hidden');
          getKeyBtn.disabled = true;
          const oldHtml = getKeyBtn.innerHTML;
          getKeyBtn.textContent = 'Đang tạo liên kết Link4m...';
          try {
            const res = await fetch('api.php?action=start_getkey', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ hwid: $('hwidInput').value.trim() })
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
              throw new Error(data.error || 'Không thể tạo liên kết Link4m.');
            }
            if (data.already_has_key && data.key) {
              $('issuedKeyText').textContent = data.key.key_code;
              $('countdownText').dataset.expires = String(data.key.expires_at || 0);
              $('issuedHwidText').textContent = data.key.hwid || 'Tự gắn khi đăng nhập';
              if (data.key.expires_at > 0) {
                const dt = new Date(data.key.expires_at * 1000);
                $('expiresAtText').textContent = dt.toLocaleString('vi-VN');
              }
              $('getKeyFormWrap').classList.add('hidden');
              $('keyResultCard').classList.remove('hidden');
              startCountdown();
              toast('Bạn vẫn đang có Key còn hạn!');
              return;
            }
            if (data.short_url) {
              $('shortUrlAnchor').href = data.short_url;
              shortBox.classList.remove('hidden');
              window.location.href = data.short_url;
            }
          } catch (e) {
            errBox.textContent = e.message;
            errBox.classList.remove('hidden');
          } finally {
            getKeyBtn.disabled = false;
            getKeyBtn.innerHTML = oldHtml;
          }
        });
      }

      $('checkKeyForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const k = $('checkKeyInput').value.trim();
        const box = $('checkKeyResult');
        box.classList.remove('hidden');
        box.textContent = 'Đang kiểm tra...';
        try {
          const res = await fetch('api.php?action=check&key=' + encodeURIComponent(k));
          const d = await res.json();
          const colorMap = { valid: '#4ade80', locked: '#fca5a5', expired: '#fde68a', invalid: '#fca5a5' };
          const col = colorMap[d.status] || '#cbd5e1';
          const extra = d.status === 'valid'
            ? `<div style="color:var(--fg-muted); margin-top:4px; font-family:var(--font-mono); font-size:0.78rem;">Loại: ${esc((d.key_type || '').toUpperCase())} · Còn lại: ${esc(d.is_lifetime ? 'Vĩnh viễn' : fmtCountdown(Number(d.remaining_seconds || 0)))} · Thiết bị: ${Number(d.bound_devices || 0)}/${Number(d.max_devices || 1)}</div>`
            : '';
          box.innerHTML = `<strong style="color:${col};">[${esc(String(d.status || 'error').toUpperCase())}]</strong> ${esc(d.msg || '')}${extra}`;
        } catch (err) {
          box.innerHTML = `<span style="color:#fca5a5;">Lỗi: ${esc(err.message)}</span>`;
        }
      });
    })();
  </script>
</body>
</html>
