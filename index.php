<?php
declare(strict_types=1);
require_once __DIR__ . '/core.php';

$siteName = ks_get_setting($ksPdo, 'site_name', 'NEXUS KEY SERVER');
$freeHours = max(1, (int)ks_get_setting($ksPdo, 'free_key_hours', '24'));
$freeEnabled = ks_get_setting($ksPdo, 'free_key_enabled', '1') === '1';
$link4mReady = ks_get_setting($ksPdo, 'link4m_api_token') !== '';
$minWait = max(0, (int)ks_get_setting($ksPdo, 'min_bypass_seconds', '15'));
$fp = ks_get_or_set_fingerprint();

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
    $found = ks_find_active_free_key($ksPdo, '', $fp);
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
  <title><?= $e($siteName) ?> — Lấy Key Free <?= (int)$freeHours ?>h</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg: #f3f6fc;
      --surface: rgba(255, 255, 255, 0.80);
      --surface-solid: #ffffff;
      --surface-subtle: rgba(255, 255, 255, 0.56);
      --border: rgba(15, 23, 42, 0.085);
      --border-strong: rgba(15, 23, 42, 0.16);
      --fg: #191c22;
      --fg-muted: #525c6e;
      --accent: #0067c0;
      --accent-hover: #005a9e;
      --accent-active: #004c87;
      --accent-soft: rgba(0, 103, 192, 0.09);
      --success: #0f7b0f;
      --success-bg: #dff6dd;
      --info: #005fb8;
      --info-bg: #ebf5ff;
      --warn: #8a5000;
      --warn-bg: #fff4ce;
      --danger: #c42b1c;
      --danger-bg: #fde7e9;
      --shadow-card: 0 2px 6px rgba(15, 23, 42, 0.04), 0 12px 32px rgba(15, 23, 42, 0.06), inset 0 1px 0 rgba(255, 255, 255, 0.96);
      --shadow-hover: 0 6px 16px rgba(15, 23, 42, 0.06), 0 18px 40px rgba(0, 103, 192, 0.09), inset 0 1px 0 rgba(255, 255, 255, 1);
      --font-sans: 'Segoe UI Variable', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
      --font-mono: 'JetBrains Mono', ui-monospace, monospace;
      --radius: 16px;
      --ease-win: cubic-bezier(0.16, 1, 0.3, 1);
    }
    *, *::before, *::after { box-sizing: border-box; }
    html, body {
      margin: 0; padding: 0; min-height: 100vh;
      font-family: var(--font-sans);
      font-size: 15px; line-height: 1.56; color: var(--fg);
      background:
        radial-gradient(620px 420px at 14% 8%, rgba(191, 219, 254, 0.72), transparent 70%),
        radial-gradient(560px 400px at 88% 12%, rgba(221, 214, 254, 0.58), transparent 68%),
        radial-gradient(520px 380px at 56% 96%, rgba(187, 247, 208, 0.45), transparent 70%),
        var(--bg);
      background-attachment: fixed;
    }
    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after { transition: none !important; animation: none !important; }
    }
    @keyframes winEnter {
      from { opacity: 0; transform: translateY(14px) scale(0.985); }
      to   { opacity: 1; transform: translateY(0) scale(1); }
    }
    @keyframes pulseDot {
      0%, 100% { box-shadow: 0 0 0 0 rgba(15, 123, 15, 0.35); }
      50%      { box-shadow: 0 0 0 6px rgba(15, 123, 15, 0); }
    }
    :focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
    a { color: var(--accent); text-decoration: none; }
    a:hover { text-decoration: underline; }
    .hidden { display: none !important; }

    /* Topbar — Mica */
    .topbar {
      position: sticky; top: 0; z-index: 25;
      background: rgba(248, 250, 255, 0.76);
      backdrop-filter: blur(26px) saturate(190%);
      -webkit-backdrop-filter: blur(26px) saturate(190%);
      border-bottom: 1px solid var(--border);
    }
    .topbar-inner {
      max-width: 1020px; margin: 0 auto; padding: 11px 18px;
      display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
    }
    .brand { display: flex; align-items: center; gap: 11px; }
    .brand-icon {
      width: 40px; height: 40px; border-radius: 11px;
      background: linear-gradient(145deg, #0078d4, #005a9e);
      color: #ffffff; display: grid; place-items: center; flex-shrink: 0;
      box-shadow: 0 4px 12px rgba(0, 103, 192, 0.28), inset 0 1px 0 rgba(255,255,255,0.35);
    }
    .brand-title { font-weight: 800; font-size: 0.98rem; letter-spacing: -0.015em; }
    .brand-sub { font-size: 0.77rem; color: var(--fg-muted); display: flex; align-items: center; gap: 7px; }
    .dot {
      width: 8px; height: 8px; border-radius: 50%; background: var(--success); display: inline-block;
      animation: pulseDot 2.4s ease-in-out infinite;
    }
    .nav-actions { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }

    /* Win11 Fluent Buttons */
    button, .btn {
      font: inherit; font-weight: 600; font-size: 0.89rem;
      min-height: 44px; padding: 0 17px; border-radius: 10px;
      border: 1px solid var(--border-strong);
      border-bottom-color: rgba(15, 23, 42, 0.22);
      background: rgba(255, 255, 255, 0.82);
      color: var(--fg);
      cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 8px;
      box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05), inset 0 1px 0 rgba(255,255,255,0.9);
      transition: background 180ms var(--ease-win), box-shadow 180ms var(--ease-win), transform 140ms var(--ease-win), border-color 180ms var(--ease-win);
      text-decoration: none;
    }
    button:hover, .btn:hover {
      background: #ffffff;
      border-color: rgba(0, 103, 192, 0.32);
      box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
      text-decoration: none;
    }
    button:active, .btn:active { transform: scale(0.985); }
    button:disabled { opacity: 0.55; cursor: not-allowed; }
    .btn-primary {
      background: linear-gradient(180deg, #0b73d1 0%, var(--accent) 100%);
      color: #ffffff;
      border-color: #005a9e;
      border-bottom-color: #00437a;
      box-shadow: 0 3px 10px rgba(0, 103, 192, 0.28), inset 0 1px 0 rgba(255,255,255,0.28);
    }
    .btn-primary:hover {
      background: linear-gradient(180deg, #0067c0 0%, var(--accent-hover) 100%);
      border-color: var(--accent-active);
      box-shadow: 0 6px 18px rgba(0, 103, 192, 0.34);
    }
    .btn-subtle {
      background: var(--accent-soft);
      border-color: rgba(0, 103, 192, 0.22);
      color: var(--accent);
      box-shadow: none;
    }
    .btn-subtle:hover { background: rgba(0, 103, 192, 0.14); border-color: rgba(0, 103, 192, 0.38); }
    .btn-sm { min-height: 36px; padding: 0 13px; font-size: 0.82rem; border-radius: 9px; }

    /* Layout */
    .container { max-width: 1020px; margin: 0 auto; padding: 30px 18px 60px; }
    .hero {
      text-align: center; max-width: 680px; margin: 0 auto 26px;
      animation: winEnter 480ms var(--ease-win) both;
    }
    .hero-badge {
      display: inline-flex; align-items: center; gap: 7px;
      padding: 6px 14px; border-radius: 999px;
      font-size: 0.79rem; font-weight: 600;
      background: var(--info-bg); color: var(--info);
      border: 1px solid rgba(0, 103, 192, 0.18);
      box-shadow: inset 0 1px 0 rgba(255,255,255,0.8);
      margin-bottom: 14px;
    }
    .hero h1 {
      font-size: clamp(1.75rem, 4vw, 2.5rem);
      font-weight: 800; line-height: 1.18; margin: 0 0 12px; letter-spacing: -0.025em;
    }
    .hero p { color: var(--fg-muted); margin: 0; font-size: 0.98rem; }

    /* Mica / Acrylic Card with Fluent Reveal */
    .card {
      position: relative; overflow: hidden;
      background: var(--surface);
      backdrop-filter: blur(24px) saturate(180%);
      -webkit-backdrop-filter: blur(24px) saturate(180%);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 24px;
      margin-bottom: 18px;
      box-shadow: var(--shadow-card);
      transition: box-shadow 220ms var(--ease-win), transform 220ms var(--ease-win);
      animation: winEnter 520ms var(--ease-win) both;
    }
    .card::before {
      content: ''; position: absolute; inset: 0; pointer-events: none;
      background: radial-gradient(360px circle at var(--mx, 50%) var(--my, -20%), rgba(0, 103, 192, 0.065), transparent 65%);
      opacity: 0; transition: opacity 240ms ease;
    }
    .card:hover { box-shadow: var(--shadow-hover); }
    .card:hover::before { opacity: 1; }
    .card > * { position: relative; z-index: 1; }
    .card-title { font-size: 1.06rem; font-weight: 700; display: flex; align-items: center; gap: 9px; margin: 0 0 6px; letter-spacing: -0.01em; }
    .card-desc { color: var(--fg-muted); font-size: 0.88rem; margin: 0 0 16px; }

    /* Steps */
    .steps { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 22px; }
    @media (max-width: 700px) { .steps { grid-template-columns: 1fr; } }
    .step-item {
      background: var(--surface-subtle);
      border: 1px solid var(--border);
      border-radius: 13px; padding: 14px;
      display: flex; gap: 11px; align-items: flex-start;
      box-shadow: inset 0 1px 0 rgba(255,255,255,0.9);
      transition: background 180ms ease, transform 180ms var(--ease-win);
    }
    .step-item:hover { background: rgba(255,255,255,0.88); transform: translateY(-2px); }
    .step-num {
      width: 28px; height: 28px; border-radius: 9px;
      background: var(--info-bg); color: var(--accent);
      border: 1px solid rgba(0, 103, 192, 0.18);
      font-family: var(--font-mono); font-weight: 700; font-size: 0.82rem;
      display: grid; place-items: center; flex-shrink: 0;
    }
    .step-label { font-weight: 700; font-size: 0.89rem; }
    .step-sub { color: var(--fg-muted); font-size: 0.79rem; margin-top: 2px; }

    /* Win11 TextBox */
    input[type="text"] {
      width: 100%; min-height: 44px; padding: 10px 14px;
      border-radius: 9px;
      border: 1px solid var(--border-strong);
      border-bottom: 1.5px solid rgba(15, 23, 42, 0.34);
      background: rgba(255, 255, 255, 0.9);
      color: var(--fg);
      font-family: var(--font-mono); font-size: 0.9rem;
      transition: border-color 160ms ease, box-shadow 160ms ease, background 160ms ease;
    }
    input[type="text"]:hover { background: #ffffff; }
    input[type="text"]:focus {
      outline: none; background: #ffffff;
      border-color: rgba(0, 103, 192, 0.35);
      border-bottom: 2px solid var(--accent);
      box-shadow: 0 3px 10px rgba(0, 103, 192, 0.12);
    }

    /* InfoBar */
    .infobar {
      border-radius: 12px; padding: 13px 15px; margin-bottom: 16px;
      font-size: 0.88rem; border: 1px solid transparent;
      display: flex; flex-direction: column; gap: 6px;
    }
    .infobar-err { background: var(--danger-bg); border-color: rgba(196, 43, 28, 0.22); color: #7a1b12; }
    .infobar-warn { background: var(--warn-bg); border-color: rgba(138, 80, 0, 0.22); color: #613a00; }
    .infobar-info { background: var(--info-bg); border-color: rgba(0, 103, 192, 0.2); color: #003e7c; }

    /* Issued Key Result */
    .key-box {
      background: linear-gradient(145deg, rgba(223, 246, 221, 0.65), rgba(235, 245, 255, 0.68));
      border: 1px solid rgba(15, 123, 15, 0.24);
      border-radius: 15px; padding: 22px 18px; text-align: center; margin: 14px 0 18px;
      box-shadow: inset 0 1px 0 rgba(255,255,255,0.92);
    }
    .key-value {
      font-family: var(--font-mono);
      font-size: clamp(1.3rem, 3.8vw, 1.9rem);
      font-weight: 800; color: var(--success);
      letter-spacing: 0.05em; word-break: break-all; margin: 6px 0 14px;
    }
    .key-meta-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-top: 12px; }
    @media (max-width: 640px) { .key-meta-grid { grid-template-columns: 1fr; } }
    .meta-tile {
      background: rgba(255, 255, 255, 0.85);
      border: 1px solid var(--border);
      border-radius: 11px; padding: 11px 13px; text-align: left;
      box-shadow: inset 0 1px 0 rgba(255,255,255,0.95);
    }
    .meta-k { font-size: 0.72rem; font-weight: 700; color: var(--fg-muted); text-transform: uppercase; letter-spacing: 0.04em; }
    .meta-v { font-family: var(--font-mono); font-size: 0.9rem; font-weight: 700; margin-top: 3px; word-break: break-word; color: var(--fg); }

    .two-col { display: grid; grid-template-columns: 1.15fr 1fr; gap: 16px; }
    @media (max-width: 780px) { .two-col { grid-template-columns: 1fr; } }
    .row-flex { display: flex; gap: 10px; align-items: stretch; flex-wrap: wrap; }
    .row-flex input { flex: 1; min-width: 190px; }

    .check-result {
      margin-top: 12px; padding: 12px 14px; border-radius: 11px;
      background: rgba(255, 255, 255, 0.88);
      border: 1px solid var(--border); font-size: 0.85rem;
    }

    #toast {
      position: fixed; bottom: 22px; right: 22px; z-index: 90;
      padding: 12px 18px; border-radius: 12px;
      background: rgba(255, 255, 255, 0.92);
      backdrop-filter: blur(20px);
      border: 1px solid rgba(15, 123, 15, 0.28);
      color: var(--success); font-size: 0.86rem; font-weight: 700;
      box-shadow: 0 12px 32px rgba(15, 23, 42, 0.14);
    }
    #toast.err { border-color: rgba(196, 43, 28, 0.35); color: var(--danger); }
    .footer-note { text-align: center; color: var(--fg-muted); font-size: 0.79rem; margin-top: 26px; }
  </style>
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <div class="brand">
        <div class="brand-icon" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/>
          </svg>
        </div>
        <div>
          <div class="brand-title"><?= $e($siteName) ?></div>
          <div class="brand-sub"><span class="dot"></span>1 Key · 1 Thiết bị · Tự động 24/7</div>
        </div>
      </div>

      <nav class="nav-actions" aria-label="Điều hướng">
        <a href="api-server.php#download-dylib" class="btn btn-sm">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
          </svg>
          Tải Dylib iOS
        </a>
        <a href="api-server.php" class="btn btn-subtle btn-sm">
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
      <div class="hero-badge">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
          <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
        </svg>
        Cấp Key Free <?= (int)$freeHours ?> giờ tự động qua Link4m
      </div>
      <h1>Lấy Key Free <?= (int)$freeHours ?>h Nhanh &amp; Mượt</h1>
      <p>Không cần nhập mã máy. Chỉ cần vượt 1 liên kết <strong>Link4m</strong> để nhận Key — hệ thống tự động lưu cố định <strong>1 Key cho 1 thiết bị</strong> khi bạn kích hoạt.</p>
    </section>

    <section class="card" id="getkeyMainCard">
      <div class="steps" aria-label="Quy trình lấy Key">
        <div class="step-item">
          <div class="step-num">1</div>
          <div>
            <div class="step-label">Tạo liên kết Link4m</div>
            <div class="step-sub">Bấm nút bên dưới để mở link rút gọn.</div>
          </div>
        </div>
        <div class="step-item">
          <div class="step-num">2</div>
          <div>
            <div class="step-label">Hoàn thành vượt link</div>
            <div class="step-sub">Chống bypass tối thiểu <?= (int)$minWait ?>s an toàn.</div>
          </div>
        </div>
        <div class="step-item">
          <div class="step-num">3</div>
          <div>
            <div class="step-label">Nhận Key <?= (int)$freeHours ?>h</div>
            <div class="step-sub">Tự khoá đúng 1 thiết bị khi nhập vào app.</div>
          </div>
        </div>
      </div>

      <?php if ($callbackError !== ''): ?>
        <div class="infobar infobar-err" role="alert">
          <div>
            <strong><?= $callbackCode === 'bypass_detected' ? 'Phát hiện vượt link quá nhanh' : 'Xác thực chưa thành công' ?>:</strong>
            <?= $e($callbackError) ?>
          </div>
          <div>
            <a href="index.php" class="btn btn-sm">Quay lại Lấy Key</a>
          </div>
        </div>
      <?php endif; ?>

      <!-- Result Card -->
      <div id="keyResultCard" class="<?= $activeKey ? '' : 'hidden' ?>">
        <div class="card-title" style="color: var(--success);">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
          </svg>
          Key Free <?= (int)$freeHours ?>h của bạn đã sẵn sàng!
        </div>
        <div class="key-box">
          <div style="font-size: 0.76rem; font-weight: 700; color: var(--fg-muted); text-transform: uppercase; letter-spacing: 0.06em;">Mã License Key</div>
          <div class="key-value" id="issuedKeyText"><?= $e($activeKey['key_code'] ?? '') ?></div>
          <div class="row-flex" style="justify-content: center;">
            <button type="button" class="btn-primary" id="copyKeyBtn">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
              </svg>
              Copy Key Ngay
            </button>
            <a href="api-server.php#download-dylib" class="btn btn-subtle">Tải Dylib Key iOS</a>
          </div>
        </div>

        <div class="key-meta-grid">
          <div class="meta-tile">
            <div class="meta-k">Thời gian còn lại</div>
            <div class="meta-v" id="countdownText" data-expires="<?= (int)($activeKey['expires_at'] ?? 0) ?>">--:--:--</div>
          </div>
          <div class="meta-tile">
            <div class="meta-k">Hết hạn lúc (VN)</div>
            <div class="meta-v" id="expiresAtText"><?= $activeKey && $activeKey['expires_at'] > 0 ? $e(ks_format_vn_time((int)$activeKey['expires_at'])) : 'Vĩnh viễn' ?></div>
          </div>
          <div class="meta-tile">
            <div class="meta-k">Thiết bị sử dụng</div>
            <div class="meta-v" id="issuedDeviceText"><?= $e($activeKey['device_status'] ?? '1 Key / 1 Thiết bị') ?></div>
          </div>
        </div>
      </div>

      <!-- GetKey Action -->
      <div id="getKeyFormWrap" class="<?= $activeKey ? 'hidden' : '' ?>">
        <?php if (!$freeEnabled): ?>
          <div class="infobar infobar-warn">Hệ thống cấp Key Free tạm thời đang bảo trì. Vui lòng quay lại sau!</div>
        <?php elseif (!$link4mReady): ?>
          <div class="infobar infobar-warn">Chưa cấu hình API Token <strong>Link4m</strong>. Quản trị viên cần thêm Token Link4m trong trang quản trị trước khi cấp link rút gọn.</div>
        <?php else: ?>
          <div class="infobar infobar-info">
            <div><strong>Quy tắc 1 Key = 1 Thiết bị:</strong> Sau khi vượt Link4m và nhập Key vào ứng dụng (hoặc Dylib iOS), hệ thống tự động lưu thiết bị đó và hiển thị đầy đủ ngày giờ sử dụng.</div>
          </div>
        <?php endif; ?>

        <button type="button" class="btn-primary" id="getKeyBtn" style="width: 100%; min-height: 50px; font-size: 1rem;" <?= (!$freeEnabled) ? 'disabled' : '' ?>>
          <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/>
            <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>
          </svg>
          Lấy Key Free <?= (int)$freeHours ?>h (Vượt Link4m)
        </button>

        <div id="shortUrlBox" class="infobar infobar-info hidden" style="margin-top: 14px;">
          <div>Đã tạo liên kết Link4m thành công! Nếu trình duyệt chưa tự chuyển trang, bấm nút bên dưới:</div>
          <div><a href="#" id="shortUrlAnchor" class="btn btn-primary btn-sm" rel="noopener">Mở Link4m Ngay →</a></div>
        </div>
        <div id="getKeyErrorBox" class="infobar infobar-err hidden" style="margin-top: 14px;" role="alert"></div>
      </div>
    </section>

    <div class="two-col">
      <!-- Public Key Lookup -->
      <section class="card">
        <div class="card-title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0067c0" stroke-width="2.1" aria-hidden="true">
            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
          </svg>
          Kiểm Tra Thời Hạn Key
        </div>
        <p class="card-desc">Tra cứu ngay ngày giờ hết hạn, thời gian còn lại và trạng thái khoá thiết bị (không kích hoạt hay chiếm máy).</p>
        <form id="checkKeyForm" class="row-flex">
          <input type="text" id="checkKeyInput" placeholder="Nhập mã Key (VD: FREE-XXXX-XXXX)..." required>
          <button type="submit" class="btn-subtle">Kiểm Tra</button>
        </form>
        <div id="checkKeyResult" class="check-result hidden"></div>
      </section>

      <!-- API Key Server & Dylib Card -->
      <section class="card" style="display: flex; flex-direction: column; justify-content: space-between;">
        <div>
          <div class="card-title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0f7b0f" stroke-width="2.1" aria-hidden="true">
              <rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>
            </svg>
            API Key Server &amp; Dylib iOS
          </div>
          <p class="card-desc">Tài liệu API công khai đầy đủ (7 ngôn ngữ), Live Tester và nút tải <strong>NexusKeyAuth.dylib</strong> nền kính mờ trong suốt cho iOS.</p>
        </div>
        <div class="row-flex">
          <a href="api-server.php" class="btn btn-subtle" style="flex:1;">Mở API Key Server →</a>
          <a href="api-server.php#download-dylib" class="btn btn-primary" style="flex:1;">Tải Dylib Key</a>
        </div>
      </section>
    </div>

    <div class="footer-note">
      <?= $e($siteName) ?> · Giao diện Windows 11 Fluent Light · 1 Key / 1 Thiết bị · Link4m <?= (int)$freeHours ?>h
    </div>
  </main>

  <div id="toast" class="hidden" role="status" aria-live="polite"></div>

  <script>
    (() => {
      const $ = (id) => document.getElementById(id);
      let toastTimer = null;

      // Fluent Reveal pointer glow
      if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.querySelectorAll('.card').forEach((card) => {
          card.addEventListener('pointermove', (e) => {
            const r = card.getBoundingClientRect();
            card.style.setProperty('--mx', (e.clientX - r.left) + 'px');
            card.style.setProperty('--my', (e.clientY - r.top) + 'px');
          });
        });
      }

      function toast(msg, isErr = false) {
        const el = $('toast');
        el.textContent = msg;
        el.className = isErr ? 'err' : '';
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => el.classList.add('hidden'), 3200);
      }

      async function copyText(txt) {
        try { await navigator.clipboard.writeText(txt); }
        catch (_) {
          const ta = document.createElement('textarea');
          ta.value = txt; document.body.appendChild(ta); ta.select();
          document.execCommand('copy'); ta.remove();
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
              body: JSON.stringify({})
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
              throw new Error(data.error || 'Không thể tạo liên kết Link4m.');
            }
            if (data.already_has_key && data.key) {
              $('issuedKeyText').textContent = data.key.key_code;
              $('countdownText').dataset.expires = String(data.key.expires_at || 0);
              $('issuedDeviceText').textContent = data.key.device_status || '1 Key / 1 Thiết bị';
              if (data.key.expires_vn) $('expiresAtText').textContent = data.key.expires_vn;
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
          const colorMap = { valid: '#0f7b0f', locked: '#c42b1c', expired: '#8a5000', invalid: '#c42b1c', device_mismatch: '#8a5000' };
          const col = colorMap[d.status] || '#525c6e';
          const extra = d.status === 'valid'
            ? `<div style="color:var(--fg-muted); margin-top:5px; font-family:var(--font-mono); font-size:0.79rem;">Loại: ${esc((d.key_type || '').toUpperCase())} · Hết hạn: ${esc(d.expires_vn || '')} · Còn lại: ${esc(d.remaining_human || (d.is_lifetime ? 'Vĩnh viễn' : fmtCountdown(Number(d.remaining_seconds || 0))))} · ${esc(d.device_status || '')}</div>`
            : '';
          box.innerHTML = `<strong style="color:${col};">[${esc(String(d.status || 'error').toUpperCase())}]</strong> ${esc(d.msg || '')}${extra}`;
        } catch (err) {
          box.innerHTML = `<span style="color:var(--danger);">Lỗi: ${esc(err.message)}</span>`;
        }
      });
    })();
  </script>
</body>
</html>
