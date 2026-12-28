<?php
declare(strict_types=1);
require_once __DIR__ . '/core.php';

$siteName = ks_get_setting($ksPdo, 'site_name', 'NEXUS KEY SERVER');
$baseUrl = ks_base_url();
$isAdmin = ks_check_admin($ksPdo);
$apiNote = ks_get_setting($ksPdo, 'public_api_note', 'API Key Server công khai — hướng dẫn tích hợp xác thực License Key (1 Key = 1 Thiết bị) & kiểm tra thời gian thực.');
$serverTime = time();
$serverTimeVn = ks_format_vn_time($serverTime);

// Read optional CI-generated Dylib metadata (shown only to authenticated Admin)
$dylibMeta = $isAdmin ? ks_read_dylib_meta(__DIR__) : null;
$dylibSizeKb = $dylibMeta && !empty($dylibMeta['size_bytes'])
    ? number_format(((int)$dylibMeta['size_bytes']) / 1024, 1) . ' KB'
    : 'Đang chờ build CI';
$dylibShaShort = $dylibMeta && !empty($dylibMeta['sha256'])
    ? substr((string)$dylibMeta['sha256'], 0, 12) . '…'
    : '—';
$dylibBuiltVn = $dylibMeta && !empty($dylibMeta['built_at_vn'])
    ? (string)$dylibMeta['built_at_vn']
    : 'Tự động build qua macOS Xcode';

$e = fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>API Key Server — <?= $e($siteName) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg: #f3f6fc;
      --surface: rgba(255, 255, 255, 0.82);
      --surface-subtle: rgba(255, 255, 255, 0.58);
      --code-bg: #f4f7fc;
      --border: rgba(15, 23, 42, 0.085);
      --border-strong: rgba(15, 23, 42, 0.16);
      --fg: #191c22;
      --fg-muted: #525c6e;
      --accent: #0067c0;
      --accent-hover: #005a9e;
      --accent-soft: rgba(0, 103, 192, 0.09);
      --success: #0f7b0f;
      --success-bg: #dff6dd;
      --info: #005fb8;
      --info-bg: #ebf5ff;
      --warn: #8a5000;
      --warn-bg: #fff4ce;
      --danger: #c42b1c;
      --danger-bg: #fde7e9;
      --purple: #6b21a8;
      --purple-bg: #f3e8ff;
      --shadow-card: 0 2px 6px rgba(15, 23, 42, 0.04), 0 12px 32px rgba(15, 23, 42, 0.055), inset 0 1px 0 rgba(255,255,255,0.96);
      --shadow-hover: 0 6px 16px rgba(15, 23, 42, 0.06), 0 18px 40px rgba(0, 103, 192, 0.08), inset 0 1px 0 #ffffff;
      --font-sans: 'Segoe UI Variable', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
      --font-mono: 'JetBrains Mono', ui-monospace, monospace;
      --radius: 16px;
      --ease-win: cubic-bezier(0.16, 1, 0.3, 1);
    }
    *, *::before, *::after { box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    html, body {
      margin: 0; padding: 0; min-height: 100vh;
      font-family: var(--font-sans); font-size: 15px; line-height: 1.56; color: var(--fg);
      background:
        radial-gradient(640px 420px at 8% 6%, rgba(191, 219, 254, 0.68), transparent 70%),
        radial-gradient(580px 400px at 90% 10%, rgba(221, 214, 254, 0.56), transparent 68%),
        radial-gradient(540px 380px at 50% 96%, rgba(187, 247, 208, 0.44), transparent 72%),
        var(--bg);
      background-attachment: fixed;
    }
    @media (prefers-reduced-motion: reduce) {
      html { scroll-behavior: auto; }
      *, *::before, *::after { transition: none !important; animation: none !important; }
    }
    @keyframes winEnter {
      from { opacity: 0; transform: translateY(12px) scale(0.99); }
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

    .topbar {
      position: sticky; top: 0; z-index: 30;
      background: rgba(248, 250, 255, 0.80);
      backdrop-filter: blur(26px) saturate(190%);
      -webkit-backdrop-filter: blur(26px) saturate(190%);
      border-bottom: 1px solid var(--border);
    }
    .topbar-inner {
      max-width: 1180px; margin: 0 auto; padding: 11px 18px;
      display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
    }
    .brand { display: flex; align-items: center; gap: 11px; }
    .brand-icon {
      width: 40px; height: 40px; border-radius: 11px;
      background: linear-gradient(145deg, #0078d4, #005a9e);
      color: #ffffff; display: grid; place-items: center; flex-shrink: 0;
      box-shadow: 0 4px 12px rgba(0, 103, 192, 0.25), inset 0 1px 0 rgba(255,255,255,0.3);
    }
    .brand-title { font-weight: 800; font-size: 0.98rem; letter-spacing: -0.015em; }
    .brand-sub { font-size: 0.76rem; color: var(--fg-muted); display: flex; align-items: center; gap: 7px; flex-wrap: wrap; }
    .dot { width: 8px; height: 8px; border-radius: 50%; background: var(--success); display: inline-block; animation: pulseDot 2.4s ease-in-out infinite; }

    button, .btn {
      font: inherit; font-weight: 600; font-size: 0.86rem;
      min-height: 44px; padding: 0 15px; border-radius: 10px;
      border: 1px solid var(--border-strong); border-bottom-color: rgba(15, 23, 42, 0.22);
      background: rgba(255, 255, 255, 0.85); color: var(--fg);
      cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 7px;
      box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04), inset 0 1px 0 rgba(255,255,255,0.92);
      transition: background 170ms var(--ease-win), box-shadow 170ms var(--ease-win), transform 130ms var(--ease-win);
      text-decoration: none;
    }
    button:hover, .btn:hover { background: #ffffff; border-color: rgba(0, 103, 192, 0.3); box-shadow: 0 4px 12px rgba(15, 23, 42, 0.07); text-decoration: none; }
    button:active, .btn:active { transform: scale(0.985); }
    .btn-primary {
      background: linear-gradient(180deg, #0b73d1 0%, var(--accent) 100%);
      color: #ffffff; border-color: #005a9e; border-bottom-color: #00437a;
      box-shadow: 0 3px 10px rgba(0, 103, 192, 0.26), inset 0 1px 0 rgba(255,255,255,0.28);
    }
    .btn-primary:hover { background: linear-gradient(180deg, #0067c0 0%, var(--accent-hover) 100%); }
    .btn-subtle { background: var(--accent-soft); border-color: rgba(0, 103, 192, 0.22); color: var(--accent); box-shadow: none; }
    .btn-subtle:hover { background: rgba(0, 103, 192, 0.14); }
    .btn-sm { min-height: 36px; padding: 0 12px; font-size: 0.8rem; border-radius: 9px; }

    .container { max-width: 1180px; margin: 0 auto; padding: 26px 18px 66px; }
    .hero { margin-bottom: 18px; display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; animation: winEnter 460ms var(--ease-win) both; }
    .hero h1 { font-size: clamp(1.65rem, 3.2vw, 2.3rem); font-weight: 800; margin: 0 0 8px; letter-spacing: -0.025em; line-height: 1.18; }
    .hero p { color: var(--fg-muted); margin: 0; max-width: 720px; }

    .quick-nav { display: flex; gap: 7px; flex-wrap: wrap; margin-bottom: 20px; }
    .nav-pill {
      display: inline-flex; align-items: center; gap: 6px; padding: 6px 13px; border-radius: 999px;
      font-size: 0.8rem; font-weight: 600;
      background: rgba(255,255,255,0.75); border: 1px solid var(--border); color: var(--fg-muted);
      backdrop-filter: blur(12px);
      transition: border-color 160ms ease, color 160ms ease, background 160ms ease;
    }
    .nav-pill:hover { border-color: rgba(0, 103, 192, 0.35); color: var(--accent); background: #ffffff; text-decoration: none; }

    .pill {
      display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 999px;
      font-size: 0.74rem; font-weight: 700; font-family: var(--font-mono);
      border: 1px solid var(--border); background: rgba(255,255,255,0.8); color: var(--fg);
    }
    .pill-live { color: var(--success); border-color: rgba(15, 123, 15, 0.22); background: var(--success-bg); }
    .pill-method { color: var(--info); border-color: rgba(0, 103, 192, 0.22); background: var(--info-bg); }
    .pill-browser { color: var(--purple); border-color: rgba(107, 33, 168, 0.2); background: var(--purple-bg); }
    .pill-warn { color: var(--warn); border-color: rgba(138, 80, 0, 0.22); background: var(--warn-bg); }
    .pill-danger { color: var(--danger); border-color: rgba(196, 43, 28, 0.24); background: var(--danger-bg); }

    .card {
      position: relative; overflow: hidden;
      background: var(--surface);
      backdrop-filter: blur(24px) saturate(180%);
      -webkit-backdrop-filter: blur(24px) saturate(180%);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 22px; margin-bottom: 18px;
      scroll-margin-top: 84px;
      box-shadow: var(--shadow-card);
      transition: box-shadow 220ms var(--ease-win);
      animation: winEnter 480ms var(--ease-win) both;
    }
    .card::before {
      content: ''; position: absolute; inset: 0; pointer-events: none;
      background: radial-gradient(380px circle at var(--mx, 50%) var(--my, -20%), rgba(0, 103, 192, 0.055), transparent 65%);
      opacity: 0; transition: opacity 240ms ease;
    }
    .card:hover { box-shadow: var(--shadow-hover); }
    .card:hover::before { opacity: 1; }
    .card > * { position: relative; z-index: 1; }
    .card-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 14px; }
    .card-title { font-size: 1.08rem; font-weight: 800; display: flex; align-items: center; gap: 9px; margin: 0; letter-spacing: -0.015em; }
    .card-desc { color: var(--fg-muted); font-size: 0.88rem; margin: -6px 0 14px; }

    .step-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px; }
    @media (max-width: 820px) { .step-grid { grid-template-columns: 1fr; } }
    .step-card {
      background: var(--surface-subtle); border: 1px solid var(--border);
      border-radius: 13px; padding: 16px; display: flex; flex-direction: column; gap: 8px;
      box-shadow: inset 0 1px 0 rgba(255,255,255,0.92);
      transition: background 180ms ease, transform 180ms var(--ease-win);
    }
    .step-card:hover { background: rgba(255,255,255,0.9); transform: translateY(-2px); }
    .step-num { display: inline-flex; align-items: center; gap: 8px; font-family: var(--font-mono); font-size: 0.77rem; font-weight: 700; color: var(--accent); }
    .step-badge {
      width: 25px; height: 25px; border-radius: 8px; display: grid; place-items: center;
      background: var(--info-bg); border: 1px solid rgba(0, 103, 192, 0.22); color: var(--accent);
    }
    .step-card h3 { margin: 0; font-size: 0.98rem; font-weight: 700; }
    .step-card p { margin: 0; font-size: 0.85rem; color: var(--fg-muted); }
    .formula-box {
      background: var(--code-bg); border: 1px solid var(--border-strong);
      border-radius: 10px; padding: 10px 12px;
      font-family: var(--font-mono); font-size: 0.78rem; color: #0f172a;
      overflow-x: auto; white-space: pre-wrap;
    }

    .callout {
      margin-top: 14px; padding: 13px 15px; border-radius: 12px;
      border: 1px solid rgba(0, 103, 192, 0.2); background: var(--info-bg);
      font-size: 0.85rem; color: #003e7c;
    }

    .ep-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; }
    @media (max-width: 820px) { .ep-grid { grid-template-columns: 1fr; } }
    .ep-card {
      background: var(--surface-subtle); border: 1px solid var(--border);
      border-radius: 13px; padding: 14px; display: flex; flex-direction: column; gap: 8px;
      box-shadow: inset 0 1px 0 rgba(255,255,255,0.92);
    }
    .ep-card.span-2 { grid-column: 1 / -1; }
    .ep-url {
      background: var(--code-bg); border: 1px solid var(--border); border-radius: 9px;
      padding: 8px 10px; font-family: var(--font-mono); font-size: 0.78rem; color: #0f172a; word-break: break-all;
    }

    .form-row { display: grid; grid-template-columns: 205px 1fr 1fr auto; gap: 10px; align-items: end; }
    @media (max-width: 860px) { .form-row { grid-template-columns: 1fr; } }
    label { display: block; font-size: 0.8rem; font-weight: 600; color: #334155; margin-bottom: 5px; }
    input, select {
      width: 100%; min-height: 44px; padding: 9px 12px; border-radius: 9px;
      border: 1px solid var(--border-strong); border-bottom: 1.5px solid rgba(15, 23, 42, 0.32);
      background: rgba(255,255,255,0.92); color: var(--fg);
      font-family: var(--font-mono); font-size: 0.85rem;
      transition: border-color 160ms ease, box-shadow 160ms ease, background 160ms ease;
    }
    input:focus, select:focus {
      outline: none; background: #ffffff;
      border-color: rgba(0, 103, 192, 0.32); border-bottom: 2px solid var(--accent);
      box-shadow: 0 3px 10px rgba(0, 103, 192, 0.12);
    }

    .curl-bar {
      margin-top: 12px; display: flex; gap: 10px; align-items: center; flex-wrap: wrap;
      background: var(--code-bg); border: 1px solid var(--border); border-radius: 10px; padding: 9px 12px;
    }
    .curl-bar code { flex: 1; min-width: 220px; font-size: 0.76rem; color: #0f172a; word-break: break-all; }

    .summary-grid {
      margin-top: 12px; display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px;
      background: var(--surface-subtle); border: 1px solid var(--border); border-radius: 13px; padding: 13px;
    }
    @media (max-width: 820px) { .summary-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 480px) { .summary-grid { grid-template-columns: 1fr; } }
    .sum-item { background: #ffffff; border: 1px solid var(--border); border-radius: 10px; padding: 10px 12px; }
    .sum-label { font-size: 0.71rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--fg-muted); margin-bottom: 4px; }
    .sum-val { font-family: var(--font-mono); font-size: 0.88rem; font-weight: 700; color: var(--fg); word-break: break-word; }

    pre.code-out {
      margin: 12px 0 0; padding: 15px; border-radius: 11px;
      background: var(--code-bg); border: 1px solid var(--border-strong);
      font-family: var(--font-mono); font-size: 0.79rem; line-height: 1.56;
      color: #0f172a; overflow-x: auto; white-space: pre;
    }

    .table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 0.84rem; }
    th, td { text-align: left; padding: 10px 11px; border-bottom: 1px solid var(--border); vertical-align: top; }
    th { color: var(--fg-muted); font-size: 0.74rem; text-transform: uppercase; letter-spacing: 0.04em; background: rgba(243, 246, 252, 0.75); }
    tr.group-row td { background: var(--info-bg); color: var(--info); font-weight: 700; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.04em; }
    code { font-family: var(--font-mono); font-size: 0.81rem; color: var(--accent); background: rgba(0, 103, 192, 0.07); padding: 1px 5px; border-radius: 5px; }
    .curl-bar code { background: transparent; padding: 0; color: #0f172a; }

    .tabs { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 8px; }
    .tab-btn, .sample-tab { min-height: 36px; padding: 0 13px; font-size: 0.79rem; font-family: var(--font-mono); }
    .tab-btn.active, .sample-tab.active { background: var(--accent); color: #ffffff; border-color: var(--accent); font-weight: 700; }

    /* Download Dylib Section */
    .dylib-hero {
      display: grid; grid-template-columns: 1.25fr 0.95fr; gap: 18px; align-items: center;
      background: linear-gradient(145deg, rgba(235, 245, 255, 0.78), rgba(243, 232, 255, 0.56));
      border: 1px solid rgba(0, 103, 192, 0.18); border-radius: 15px; padding: 20px;
      box-shadow: inset 0 1px 0 rgba(255,255,255,0.92);
    }
    @media (max-width: 840px) { .dylib-hero { grid-template-columns: 1fr; } }
    .dylib-features { margin: 10px 0 16px; padding: 0; list-style: none; display: grid; gap: 7px; font-size: 0.87rem; color: #2d3544; }
    .dylib-features li { display: flex; align-items: flex-start; gap: 8px; }
    .dylib-meta { display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px; margin-bottom: 14px; }
    .dylib-meta-tile { background: rgba(255,255,255,0.82); border: 1px solid var(--border); border-radius: 10px; padding: 9px 11px; }
    .dylib-preview {
      background: rgba(255, 255, 255, 0.42);
      backdrop-filter: blur(20px) saturate(180%);
      -webkit-backdrop-filter: blur(20px) saturate(180%);
      border: 1px solid rgba(255, 255, 255, 0.92);
      border-radius: 20px; padding: 18px;
      box-shadow: 0 14px 36px rgba(15, 23, 42, 0.10), inset 0 1px 0 #ffffff;
    }
    .preview-row {
      display: flex; justify-content: space-between; align-items: center; gap: 8px;
      padding: 7px 10px; border-radius: 9px; background: rgba(255,255,255,0.68);
      border: 1px solid rgba(15,23,42,0.06); margin-top: 6px; font-size: 0.78rem;
    }

    #snowCanvas { position: fixed; inset: 0; width: 100%; height: 100%; pointer-events: none; z-index: 15; }
    .container { position: relative; z-index: 20; }
    @keyframes twinkle {
      0%, 100% { opacity: 1; transform: scale(1); }
      50%      { opacity: 0.42; transform: scale(0.84); }
    }
    .noel-garland {
      position: relative; height: 11px; width: 100%; overflow: hidden;
      display: flex; align-items: flex-start; justify-content: space-around;
      background: linear-gradient(180deg, rgba(15,23,42,0.04), transparent);
      border-top: 1px solid rgba(15,23,42,0.05); pointer-events: none;
    }
    .bulb { width: 7px; height: 9px; border-radius: 50% 50% 55% 55%; margin-top: 1px; animation: twinkle 2.6s ease-in-out infinite; }
    .bulb.r { background: #ef4444; box-shadow: 0 0 8px rgba(239,68,68,0.7); }
    .bulb.g { background: #22c55e; box-shadow: 0 0 8px rgba(34,197,94,0.7); animation-delay: 0.55s; }
    .bulb.y { background: #f59e0b; box-shadow: 0 0 8px rgba(245,158,11,0.7); animation-delay: 1.1s; }
    .bulb.b { background: #38bdf8; box-shadow: 0 0 8px rgba(56,189,248,0.7); animation-delay: 1.65s; }

    #toast {
      position: fixed; bottom: 22px; right: 22px; z-index: 90;
      padding: 12px 18px; border-radius: 12px;
      background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(20px);
      border: 1px solid rgba(15, 123, 15, 0.28); color: var(--success);
      font-size: 0.85rem; font-weight: 700;
      box-shadow: 0 12px 32px rgba(15, 23, 42, 0.14);
    }
  </style>
</head>
<body>
  <canvas id="snowCanvas" aria-hidden="true"></canvas>
  <header class="topbar">
    <div class="topbar-inner">
      <div class="brand">
        <div class="brand-icon" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>
          </svg>
        </div>
        <div>
          <div class="brand-title">API KEY SERVER · <?= $e($siteName) ?></div>
          <div class="brand-sub">
            <span class="dot"></span>
            <span>Công khai — 1 Key / 1 Thiết bị</span>
            <span class="pill pill-live" id="liveServerClock"><?= $e($serverTimeVn) ?> · Unix <?= $serverTime ?></span>
          </div>
        </div>
      </div>

      <nav style="display:flex; gap:8px; flex-wrap:wrap;">
        <button type="button" id="toggleSnowBtn" class="btn btn-sm" aria-pressed="true">Tuyết rơi</button>
        <?php if ($isAdmin): ?>
          <a href="#download-dylib" class="btn btn-sm">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
            </svg>
            Tải Dylib (Admin)
          </a>
        <?php endif; ?>
        <button type="button" class="btn-subtle btn-sm" id="copyFullDocsBtn">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
          </svg>
          Copy Hướng Dẫn (.md)
        </button>
        <a href="index.php" class="btn btn-primary btn-sm">← Lấy Key Free 24h</a>
      </nav>
    </div>
    <div class="noel-garland" aria-hidden="true">
      <span class="bulb r"></span><span class="bulb g"></span><span class="bulb y"></span><span class="bulb b"></span>
      <span class="bulb r"></span><span class="bulb g"></span><span class="bulb y"></span><span class="bulb b"></span>
      <span class="bulb r"></span><span class="bulb g"></span><span class="bulb y"></span><span class="bulb b"></span>
      <span class="bulb r"></span><span class="bulb g"></span><span class="bulb y"></span><span class="bulb b"></span>
      <span class="bulb r"></span><span class="bulb g"></span><span class="bulb y"></span><span class="bulb b"></span>
    </div>
  </header>

  <main class="container">
    <section class="hero">
      <div>
        <h1><?= $isAdmin ? 'API Key Server &amp; Tải Dylib (Admin)' : 'API Key Server — Hướng Dẫn Tích Hợp' ?></h1>
        <p><?= $e($apiNote) ?> Base URL chính thức: <code><?= $e($baseUrl) ?></code></p>
      </div>
      <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <span class="pill pill-live">CORS: *</span>
        <span class="pill pill-method">1 Key = 1 Thiết bị</span>
        <span class="pill">Noel 2026 · UTC+7</span>
      </div>
    </section>

    <nav class="quick-nav" aria-label="Điều hướng nhanh">
      <a class="nav-pill" href="#steps">1. Quy trình 4 bước</a>
      <a class="nav-pill" href="#endpoints">2. Endpoints</a>
      <a class="nav-pill" href="#tester">3. Live API Tester</a>
      <a class="nav-pill" href="#schema">4. JSON &amp; Thời gian</a>
      <a class="nav-pill" href="#snippets">5. Code mẫu (7 ngôn ngữ)</a>
      <a class="nav-pill" href="#statuses">6. Mã trạng thái</a>
      <?php if ($isAdmin): ?>
        <a class="nav-pill" href="#download-dylib">7. Tải Dylib Key (Admin)</a>
      <?php endif; ?>
    </nav>

    <!-- 1. Step-by-Step Guide -->
    <section class="card" id="steps">
      <div class="card-head">
        <h2 class="card-title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0067c0" stroke-width="2" aria-hidden="true">
            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
            <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
          </svg>
          1. Quy Trình Tích Hợp 4 Bước (1 Key = 1 Thiết Bị Tự Động)
        </h2>
      </div>
      <p class="card-desc">Người dùng không cần nhập mã máy. App hoặc Dylib gửi ngầm <code>device_id</code> (hoặc để server tự nhận diện thiết bị) để khoá chặt <strong>1 Key cho đúng 1 thiết bị</strong>.</p>

      <div class="step-grid">
        <div class="step-card">
          <div class="step-num"><span class="step-badge">1</span> BƯỚC 1 · LẤY KEY FREE 24H</div>
          <h3>Mở trang GetKey cho người dùng</h3>
          <p>Nếu khách chưa có Key, mở trình duyệt tới URL gốc dưới đây. Khách vượt Link4m xong sẽ nhận Key Free 24h (mới tạo chưa gắn máy nào).</p>
          <div class="formula-box"><?= $e($baseUrl) ?>/</div>
        </div>

        <div class="step-card">
          <div class="step-num"><span class="step-badge">2</span> BƯỚC 2 · KÍCH HOẠT &amp; LƯU 1 THIẾT BỊ</div>
          <h3>Gọi <code>POST /verify.php</code></h3>
          <p>Gửi <code>key</code> kèm <code>device_id</code> ẩn (lưu trong Keychain / SharedPrefs / UUID file). Lần kích hoạt đầu tiên server tự lưu cố định thiết bị đó — máy thứ 2 nhập vào sẽ bị chặn bằng <code>device_mismatch</code>.</p>
          <div class="formula-box">POST <?= $e($baseUrl) ?>/verify.php
{"key": "FREE-XXXX-XXXX", "device_id": "IOS-UUID-01"}</div>
        </div>

        <div class="step-card">
          <div class="step-num"><span class="step-badge">3</span> BƯỚC 3 · HIỂN THỊ NGÀY GIỜ CHỐNG TUA GIỜ</div>
          <h3>Dùng <code>remaining_seconds</code> &amp; <code>server_time</code></h3>
          <p><strong>Không</strong> so sánh <code>expires_at</code> trực tiếp với đồng hồ máy khách. Dùng <code>monotonic clock</code> hoặc bù lệch giờ từ <code>server_time</code> để hiển thị ngày giờ VN và thời gian còn lại chuẩn xác:</p>
          <div class="formula-box">Nếu is_lifetime == true  → "Vĩnh viễn"
Cách A: deadline = monotonic_now + remaining_seconds
Cách B: offset   = server_time - local_now
        left     = expires_at - (local_now + offset)</div>
        </div>

        <div class="step-card">
          <div class="step-num"><span class="step-badge">4</span> BƯỚC 4 · KIỂM TRA ĐỊNH KỲ (REAL-TIME)</div>
          <h3>Re-check mỗi 5–10 phút hoặc khi mở lại app</h3>
          <p>Khi Admin khoá Key (<code>locked</code>), gỡ máy để đổi thiết bị (<code>device_mismatch</code>), hoặc Key hết hạn (<code>expired</code>), app phát hiện ngay và khoá tính năng tức thì.</p>
          <div class="formula-box">if status in ("locked", "expired", "device_mismatch", "invalid"):
    xoá Key đã lưu / hiện msg từ server</div>
        </div>
      </div>

      <div class="callout">
        <strong>Lưu ý bảo mật:</strong> Endpoint <code>verify.php</code> trả kèm <code>decrypt_key</code> khi hợp lệ và tự lưu thiết bị. Endpoint <code>api.php?action=check</code> là <strong>chỉ đọc</strong> — không gắn thiết bị, không kích hoạt Key dùng lần đầu, và <strong>không bao giờ lộ <code>decrypt_key</code></strong>.
      </div>
    </section>

    <!-- 2. Endpoints -->
    <section class="card" id="endpoints">
      <div class="card-head">
        <h2 class="card-title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0067c0" stroke-width="2" aria-hidden="true">
            <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/>
            <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>
          </svg>
          2. Danh Sách Endpoint &amp; Tham Số
        </h2>
      </div>

      <div class="ep-grid">
        <div class="ep-card">
          <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
            <span class="pill pill-method">POST / GET</span>
            <button type="button" class="btn-sm" data-copy="<?= $e($baseUrl . '/verify.php') ?>">Copy URL</button>
          </div>
          <strong>Xác thực Key &amp; Lưu 1 thiết bị (Khuyên dùng)</strong>
          <div class="ep-url"><?= $e($baseUrl) ?>/verify.php</div>
          <div style="font-size:0.82rem; color:var(--fg-muted);">Gửi <code>key</code> + <code>device_id</code> (ẩn). Trả đầy đủ ngày giờ VN, <code>remaining_human</code>, <code>server_time</code>, <code>device_bound</code> &amp; <code>decrypt_key</code>.</div>
        </div>

        <div class="ep-card">
          <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
            <span class="pill pill-method">POST / GET</span>
            <button type="button" class="btn-sm" data-copy="<?= $e($baseUrl . '/api.php?action=verify') ?>">Copy URL</button>
          </div>
          <strong>Xác thực Key (Endpoint chuẩn đầy đủ)</strong>
          <div class="ep-url"><?= $e($baseUrl) ?>/api.php?action=verify</div>
          <div style="font-size:0.82rem; color:var(--fg-muted);">Hoạt động y hệt <code>/verify.php</code>. Hỗ trợ JSON, form-data hoặc query string.</div>
        </div>

        <div class="ep-card">
          <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
            <span class="pill pill-live">GET</span>
            <button type="button" class="btn-sm" data-copy="<?= $e($baseUrl . '/api.php?action=check&key=YOUR_KEY&device_id=DEVICE_01') ?>">Copy URL</button>
          </div>
          <strong>Check thời hạn &amp; trạng thái (Chỉ đọc)</strong>
          <div class="ep-url"><?= $e($baseUrl) ?>/api.php?action=check&amp;key=YOUR_KEY&amp;device_id=DEVICE_01</div>
          <div style="font-size:0.82rem; color:var(--fg-muted);">Không gắn thiết bị, không kích hoạt Key dùng lần đầu, không lộ <code>decrypt_key</code>. Trả thêm <code>device_allowed</code> nếu truyền <code>device_id</code>.</div>
        </div>

        <div class="ep-card">
          <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
            <span class="pill pill-live">GET</span>
            <button type="button" class="btn-sm" data-copy="<?= $e($baseUrl . '/api.php?action=health') ?>">Copy URL</button>
          </div>
          <strong>Kiểm tra Server Online &amp; Giờ Server</strong>
          <div class="ep-url"><?= $e($baseUrl) ?>/api.php?action=health</div>
          <div style="font-size:0.82rem; color:var(--fg-muted);">Trả <code>status: "online"</code>, <code>server_time</code>, <code>server_time_vn</code> &amp; trạng thái Link4m.</div>
        </div>

        <div class="ep-card span-2">
          <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
            <span class="pill pill-browser">BROWSER · GET</span>
            <button type="button" class="btn-sm" data-copy="<?= $e($baseUrl . '/') ?>">Copy URL</button>
          </div>
          <strong>Trang GetKey Free 24h (Không cần mã máy)</strong>
          <div class="ep-url"><?= $e($baseUrl) ?>/</div>
          <div style="font-size:0.82rem; color:var(--fg-muted);">Khách vượt Link4m nhận Key Free 24h ngay. Khi nhập Key vào app hoặc Dylib iOS, hệ thống tự động khoá đúng thiết bị đầu tiên kích hoạt.</div>
        </div>
      </div>

      <div class="callout">
        <strong>Tham số thay thế hỗ trợ tự động:</strong>
        Key: <code>key</code> / <code>key_code</code> / <code>license</code> · Thiết bị: <code>device_id</code> / <code>uuid</code> (vẫn tương thích ngược nếu client cũ gửi <code>hwid</code>). Nếu bỏ trống <code>device_id</code>, server tự nhận diện thiết bị theo IP + User-Agent.
      </div>
    </section>

    <!-- 3. Live API Tester -->
    <section class="card" id="tester">
      <div class="card-head">
        <h2 class="card-title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0f7b0f" stroke-width="2.1" aria-hidden="true">
            <polygon points="5 3 19 12 5 21 5 3"/>
          </svg>
          3. Live API Tester (Test Check Key &amp; Đếm Ngược Trực Tiếp)
        </h2>
        <button type="button" class="btn-sm" id="copyTestJsonBtn">Copy JSON Kết Quả</button>
      </div>

      <form id="apiTestForm">
        <div class="form-row">
          <div>
            <label for="testAction">Endpoint</label>
            <select id="testAction">
              <option value="verify">verify (Xác thực + Lưu 1 máy)</option>
              <option value="check">check (Chỉ đọc thời hạn)</option>
              <option value="health">health (Trạng thái Server)</option>
            </select>
          </div>
          <div>
            <label for="testKey">Mã Key</label>
            <input type="text" id="testKey" placeholder="VD: FREE-XXXX-XXXX">
          </div>
          <div>
            <label for="testDeviceId">ID thiết bị test (tuỳ chọn)</label>
            <input type="text" id="testDeviceId" placeholder="VD: IOS-TEST-01 (để trống tự nhận)">
          </div>
          <button type="submit" class="btn-primary" id="apiTestSubmitBtn">Gửi Request Test</button>
        </div>
      </form>

      <div class="curl-bar">
        <span class="pill">cURL</span>
        <code id="liveCurlPreview"></code>
        <button type="button" class="btn-sm" id="copyCurlPreviewBtn">Copy</button>
      </div>

      <div id="apiTestMeta" class="hidden" style="margin-top:12px; display:flex; gap:8px; align-items:center; flex-wrap:wrap;"></div>
      <div id="apiTestSummary" class="summary-grid hidden" aria-live="polite"></div>
      <pre id="apiTestOutput" class="code-out">// Chọn endpoint, nhập Key rồi bấm "Gửi Request Test" để xem phản hồi JSON &amp; đồng hồ đếm ngược...</pre>
    </section>

    <!-- 4. Sample JSON & Field Table -->
    <section class="card" id="schema">
      <div class="card-head">
        <h2 class="card-title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#6b21a8" stroke-width="2" aria-hidden="true">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>
          </svg>
          4. Phản Hồi JSON Mẫu &amp; Bảng Giải Thích Trường Dữ Liệu
        </h2>
        <button type="button" class="btn-sm btn-subtle" id="copySampleJsonBtn">Copy JSON Mẫu</button>
      </div>

      <div class="tabs" role="tablist" aria-label="Chọn mẫu phản hồi JSON">
        <button type="button" class="sample-tab active" data-sample="valid_24h">Valid (24h)</button>
        <button type="button" class="sample-tab" data-sample="valid_lifetime">Valid (Vĩnh viễn)</button>
        <button type="button" class="sample-tab" data-sample="locked">Locked (Bị khoá)</button>
        <button type="button" class="sample-tab" data-sample="expired">Expired (Hết hạn)</button>
        <button type="button" class="sample-tab" data-sample="device_mismatch">Device Mismatch</button>
        <button type="button" class="sample-tab" data-sample="invalid">Invalid</button>
      </div>
      <pre id="sampleJsonBox" class="code-out"></pre>

      <h3 style="margin:20px 0 10px; font-size:0.96rem;">Bảng Giải Thích Chi Tiết Các Trường Trả Về</h3>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th style="width:230px;">Trường JSON</th>
              <th style="width:110px;">Kiểu</th>
              <th>Ý nghĩa &amp; cách sử dụng</th>
            </tr>
          </thead>
          <tbody>
            <tr class="group-row"><td colspan="3">Nhóm 1 — Trạng thái &amp; định danh Key</td></tr>
            <tr><td><code>ok</code> / <code>is_valid</code></td><td><code>bool</code></td><td><code>true</code> khi Key dùng được, <code>false</code> ở mọi lỗi.</td></tr>
            <tr><td><code>status</code></td><td><code>string</code></td><td><code>valid</code>, <code>invalid</code>, <code>locked</code>, <code>expired</code>, <code>device_mismatch</code>.</td></tr>
            <tr><td><code>is_expired</code> / <code>is_lifetime</code></td><td><code>bool</code></td><td>Xác định Key đã hết hạn hay là gói Vĩnh viễn.</td></tr>
            <tr><td><code>key_code</code> / <code>key_type</code></td><td><code>string</code></td><td>Mã Key và loại gói (<code>free</code> hoặc <code>vip</code>).</td></tr>
            <tr><td><code>msg</code> / <code>lock_reason</code></td><td><code>string</code></td><td>Thông báo tiếng Việt &amp; lý do Admin khoá Key (nếu bị khoá).</td></tr>

            <tr class="group-row"><td colspan="3">Nhóm 2 — Thời gian thực &amp; đếm ngược (Chống chỉnh giờ máy)</td></tr>
            <tr><td><code>server_time</code></td><td><code>int</code></td><td>Unix timestamp của Server — <strong>luôn có ở mọi phản hồi</strong>.</td></tr>
            <tr><td><code>server_time_vn</code> / <code>server_time_iso</code></td><td><code>string</code></td><td>Ngày giờ hiện tại của Server (giờ VN <code>dd/mm/yyyy HH:MM:SS</code> / UTC ISO).</td></tr>
            <tr><td><code>expires_at</code> / <code>expires_vn</code></td><td><code>int / string</code></td><td>Unix timestamp hết hạn và ngày giờ hết hạn VN (<code>Vĩnh viễn</code> hoặc <code>Chưa kích hoạt</code>).</td></tr>
            <tr><td><code>remaining_seconds</code></td><td><code>int</code></td><td>Số giây còn lại (<code>-1</code> = Vĩnh viễn, <code>0</code> = Đã hết hạn).</td></tr>
            <tr><td><code>remaining_human</code></td><td><code>string</code></td><td>Chuỗi thời gian tiếng Việt dựng sẵn (vd: <code>"23 giờ 59 phút 45 giây"</code>).</td></tr>
            <tr><td><code>remaining.{days,hours,minutes,seconds}</code></td><td><code>object</code></td><td>Tách sẵn 4 số nguyên để hiển thị đồng hồ đếm ngược.</td></tr>

            <tr class="group-row"><td colspan="3">Nhóm 3 — Khoá 1 Thiết bị &amp; Giải mã</td></tr>
            <tr><td><code>device_bound</code></td><td><code>bool</code></td><td><code>true</code> khi Key đã lưu cố định 1 thiết bị.</td></tr>
            <tr><td><code>device_status</code></td><td><code>string</code></td><td>Nhãn trạng thái: <code>"Đã khoá 1/1 thiết bị"</code> hoặc <code>"Chưa gắn thiết bị"</code>.</td></tr>
            <tr><td><code>device_allowed</code></td><td><code>bool</code></td><td>Chỉ có ở <code>action=check&amp;device_id=...</code>: cho biết máy đó có được phép dùng Key không.</td></tr>
            <tr><td><code>decrypt_key</code></td><td><code>string</code></td><td>Khoá giải mã XOR (chỉ trả ở <code>verify</code> khi <code>valid</code>, không bao giờ lộ ở <code>check</code>).</td></tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- 5. Complete Code Snippets -->
    <section class="card" id="snippets">
      <div class="card-head">
        <h2 class="card-title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#8a5000" stroke-width="2" aria-hidden="true">
            <polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>
          </svg>
          5. Code Mẫu Hoàn Chỉnh (Check Key + Đếm Ngược Thời Gian + 1 Thiết Bị)
        </h2>
        <button type="button" class="btn-sm btn-subtle" id="copySnippetBtn">Copy Code Mẫu</button>
      </div>

      <div class="tabs" role="tablist" aria-label="Chọn ngôn ngữ lập trình">
        <button type="button" class="tab-btn active" data-lang="curl">cURL</button>
        <button type="button" class="tab-btn" data-lang="python">Python</button>
        <button type="button" class="tab-btn" data-lang="javascript">JavaScript</button>
        <button type="button" class="tab-btn" data-lang="php">PHP</button>
        <button type="button" class="tab-btn" data-lang="csharp">C#</button>
        <button type="button" class="tab-btn" data-lang="cpp">C++ / iOS</button>
        <button type="button" class="tab-btn" data-lang="lua">Lua</button>
      </div>
      <pre id="snippetBox" class="code-out"></pre>
    </section>

    <!-- 6. Status Codes -->
    <section class="card" id="statuses">
      <div class="card-head">
        <h2 class="card-title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#525c6e" stroke-width="2" aria-hidden="true">
            <rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/>
          </svg>
          6. Bảng Mã Trạng Thái (<code>status</code>) &amp; Xử Lý Phía Client
        </h2>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th><code>status</code></th>
              <th><code>ok</code></th>
              <th>Ý nghĩa</th>
              <th>Hành động khuyến nghị</th>
            </tr>
          </thead>
          <tbody>
            <tr><td><code>valid</code></td><td><code>true</code></td><td>Key hợp lệ, đúng thiết bị đã lưu (hoặc vừa tự lưu thiết bị đầu tiên).</td><td>Hiển thị <code>server_time_vn</code>, <code>expires_vn</code>, đếm ngược theo <code>remaining_seconds</code>.</td></tr>
            <tr><td><code>invalid</code></td><td><code>false</code></td><td>Key không tồn tại, trống hoặc đã bị Admin xoá.</td><td>Báo sai Key và mở nút GetKey: <code><?= $e($baseUrl) ?>/</code>.</td></tr>
            <tr><td><code>locked</code></td><td><code>false</code></td><td>Key đã bị Admin khoá (kèm <code>lock_reason</code> nếu có).</td><td>Chặn ngay lập tức, xoá Key đã lưu và hiện thông báo lý do.</td></tr>
            <tr><td><code>expired</code></td><td><code>false</code></td><td>Key đã hết hạn (<code>remaining_seconds: 0</code>, <code>is_expired: true</code>).</td><td>Mời người dùng lấy Key mới tại trang GetKey Free.</td></tr>
            <tr><td><code>device_mismatch</code></td><td><code>false</code></td><td>Key đã được kích hoạt trên thiết bị khác (giới hạn 1 Key = 1 Thiết bị).</td><td>Chặn đăng nhập; hướng dẫn liên hệ Admin bấm <strong>Gỡ máy</strong>.</td></tr>
          </tbody>
        </table>
      </div>
    </section>

    <?php if ($isAdmin): ?>
    <!-- 7. Download Transparent iOS Key Dylib (Admin Only) -->
    <section class="card" id="download-dylib">
      <div class="card-head">
        <h2 class="card-title">
          <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#0067c0" stroke-width="2.1" aria-hidden="true">
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
          </svg>
          7. Tải Dylib Key cho iOS (Nền Kính Mờ Trong Suốt)
        </h2>
        <span class="pill pill-method">iOS 13+ · arm64</span>
      </div>

      <div class="dylib-hero">
        <div>
          <h3 style="margin:0 0 6px; font-size:1.2rem; font-weight:800;">NexusKeyAuth.dylib — Tích Hợp Sẵn <?= $e($siteName) ?></h3>
          <p style="margin:0; font-size:0.88rem; color:var(--fg-muted);">Thư viện iOS biên dịch sẵn trên macOS Xcode (<code>arm64</code>), nhúng trực tiếp vào ứng dụng cá nhân của bạn qua Xcode / Sideloadly / ESign / TrollStore.</p>

          <ul class="dylib-features">
            <li>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0f7b0f" stroke-width="2.4" style="flex-shrink:0; margin-top:2px;" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
              <span><strong>Nền trong suốt kính mờ</strong> (<code>UltraThinMaterialLight</code>), có ô nhập Key, nút Dán &amp; nút <strong>Lấy Key Free 24h</strong>.</span>
            </li>
            <li>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0f7b0f" stroke-width="2.4" style="flex-shrink:0; margin-top:2px;" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
              <span><strong>1 Key = 1 Thiết bị tự động</strong> qua iOS Keychain (không hiện mã máy rườm rà, gỡ cài lại vẫn nhớ).</span>
            </li>
            <li>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0f7b0f" stroke-width="2.4" style="flex-shrink:0; margin-top:2px;" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
              <span><strong>Hiển thị ngày giờ hiện tại, ngày hết hạn &amp; đếm ngược trực tiếp</strong> chống chỉnh giờ máy (<code>CACurrentMediaTime</code>).</span>
            </li>
            <li>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0f7b0f" stroke-width="2.4" style="flex-shrink:0; margin-top:2px;" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
              <span><strong>Bong bóng nổi trong suốt kéo thả</strong> sau khi vào app; chạm lại để xem thời gian hoặc đổi Key.</span>
            </li>
          </ul>

          <div class="dylib-meta">
            <div class="dylib-meta-tile">
              <div class="sum-label">Dung lượng file</div>
              <div class="sum-val"><?= $e($dylibSizeKb) ?></div>
            </div>
            <div class="dylib-meta-tile">
              <div class="sum-label">Cập nhật bản build</div>
              <div class="sum-val" style="font-size:0.78rem;"><?= $e($dylibBuiltVn) ?></div>
            </div>
          </div>

          <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a id="downloadDylibBtn" href="download.php?file=dylib" class="btn btn-primary" style="flex:1; min-width:210px;">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
              </svg>
              Tải NexusKeyAuth.dylib (.dylib)
            </a>
            <a id="downloadDylibSourceBtn" href="download.php?file=source" class="btn btn-subtle" style="min-width:190px;">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>
              </svg>
              Tải Mã Nguồn (.zip)
            </a>
          </div>
          <div style="font-size:0.76rem; color:var(--fg-muted); margin-top:9px; font-family:var(--font-mono);">SHA-256: <?= $e($dylibShaShort) ?> · Kiến trúc: arm64 (iOS 13+)</div>
        </div>

        <!-- Frosted Glass Dylib UI Preview -->
        <div class="dylib-preview" aria-label="Xem trước giao diện kính mờ của NexusKeyAuth.dylib">
          <div style="text-align:center; font-size:0.72rem; font-weight:700; color:var(--fg-muted); text-transform:uppercase; letter-spacing:0.06em; margin-bottom:6px;">Xem trước giao diện Dylib</div>
          <div style="text-align:center; font-weight:800; font-size:1.1rem; color:var(--success);">Kích hoạt thành công</div>
          <div style="text-align:center; font-family:var(--font-mono); font-size:0.84rem; font-weight:700; margin:2px 0 10px;">FREE-AB12-CD34</div>
          <div class="preview-row"><span style="color:var(--fg-muted);">Giờ hiện tại (VN)</span><strong class="mono"><?= $e($serverTimeVn) ?></strong></div>
          <div class="preview-row"><span style="color:var(--fg-muted);">Hết hạn lúc</span><strong class="mono"><?= $e(ks_format_vn_time($serverTime + 86400)) ?></strong></div>
          <div class="preview-row"><span style="color:var(--fg-muted);">Thời gian còn lại</span><strong class="mono" style="color:var(--accent);">23 giờ 59 phút 52 giây</strong></div>
          <div class="preview-row"><span style="color:var(--fg-muted);">Thiết bị đã lưu</span><strong style="color:var(--success);">1 / 1 thiết bị</strong></div>
          <div style="margin-top:11px; padding:9px; border-radius:10px; background:var(--accent); color:#fff; text-align:center; font-weight:700; font-size:0.84rem;">Vào ứng dụng (Hiện thanh nổi trong suốt)</div>
        </div>
      </div>
    </section>
    <?php endif; ?>
  </main>

  <div id="toast" class="hidden" role="status" aria-live="polite"></div>

  <script>
    (() => {
      const BASE = <?= json_encode($baseUrl, JSON_UNESCAPED_SLASHES) ?>;
      const INIT_SERVER_TS = <?= (int)$serverTime ?>;
      const INIT_CLIENT_MS = Date.now();
      const $ = (id) => document.getElementById(id);
      let toastTimer = null;
      let countdownTimer = null;
      let lastTestRaw = '';

      if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.querySelectorAll('.card').forEach((card) => {
          card.addEventListener('pointermove', (e) => {
            const r = card.getBoundingClientRect();
            card.style.setProperty('--mx', (e.clientX - r.left) + 'px');
            card.style.setProperty('--my', (e.clientY - r.top) + 'px');
          });
        });
      }

      function esc(val) {
        return String(val ?? '').replace(/[&<>"']/g, (c) => ({
          '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[c]));
      }

      function toast(msg) {
        const el = $('toast');
        el.textContent = msg;
        el.classList.remove('hidden');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => el.classList.add('hidden'), 2600);
      }

      async function copyText(txt, okMsg = 'Đã copy vào Clipboard!') {
        try { await navigator.clipboard.writeText(txt); }
        catch (_) {
          const ta = document.createElement('textarea');
          ta.value = txt; document.body.appendChild(ta); ta.select();
          document.execCommand('copy'); ta.remove();
        }
        toast(okMsg);
      }

      function formatVnClock(unixSec) {
        const d = new Date((unixSec + 7 * 3600) * 1000);
        const pad = (n) => String(n).padStart(2, '0');
        return `${pad(d.getUTCDate())}/${pad(d.getUTCMonth() + 1)}/${d.getUTCFullYear()} ${pad(d.getUTCHours())}:${pad(d.getUTCMinutes())}:${pad(d.getUTCSeconds())}`;
      }

      function formatRemaining(sec) {
        if (sec < 0) return 'Vĩnh viễn';
        if (sec <= 0) return 'Đã hết hạn';
        const d = Math.floor(sec / 86400);
        const h = Math.floor((sec % 86400) / 3600);
        const m = Math.floor((sec % 3600) / 60);
        const s = Math.floor(sec % 60);
        if (d > 0) return `${d} ngày ${h} giờ ${m} phút ${s} giây`;
        if (h > 0) return `${h} giờ ${m} phút ${s} giây`;
        if (m > 0) return `${m} phút ${s} giây`;
        return `${s} giây`;
      }

      function updateServerClock() {
        const nowServer = INIT_SERVER_TS + Math.floor((Date.now() - INIT_CLIENT_MS) / 1000);
        $('liveServerClock').textContent = `${formatVnClock(nowServer)} · Unix ${nowServer}`;
      }
      updateServerClock();
      setInterval(updateServerClock, 1000);

      document.querySelectorAll('[data-copy]').forEach((btn) => {
        btn.addEventListener('click', () => copyText(btn.dataset.copy));
      });

      const SAMPLES = {
        valid_24h: {
          ok: true,
          status: 'valid',
          is_valid: true,
          is_expired: false,
          is_locked: false,
          lock_reason: '',
          key_code: 'FREE-AB12-CD34',
          key_type: 'free',
          state: 'active',
          is_lifetime: false,
          server_time: INIT_SERVER_TS,
          server_time_vn: formatVnClock(INIT_SERVER_TS),
          expires_at: INIT_SERVER_TS + 86385,
          expires_vn: formatVnClock(INIT_SERVER_TS + 86385),
          remaining_seconds: 86385,
          remaining_human: '23 giờ 59 phút 45 giây',
          remaining: { days: 0, hours: 23, minutes: 59, seconds: 45 },
          device_bound: true,
          device_status: 'Đã khoá 1/1 thiết bị',
          max_devices: 1,
          bound_devices: 1,
          decrypt_key: 'SAMPLE_DECRYPT_KEY_FROM_ADMIN',
          msg: 'Xác thực Key thành công!'
        },
        valid_lifetime: {
          ok: true,
          status: 'valid',
          is_valid: true,
          is_expired: false,
          key_code: 'VIP-LIFE-2026',
          key_type: 'vip',
          is_lifetime: true,
          server_time: INIT_SERVER_TS,
          server_time_vn: formatVnClock(INIT_SERVER_TS),
          expires_at: 0,
          expires_vn: 'Vĩnh viễn',
          remaining_seconds: -1,
          remaining_human: 'Vĩnh viễn',
          remaining: { days: -1, hours: 0, minutes: 0, seconds: 0 },
          device_bound: true,
          device_status: 'Đã khoá 1/1 thiết bị',
          max_devices: 1,
          bound_devices: 1,
          decrypt_key: 'SAMPLE_DECRYPT_KEY_FROM_ADMIN',
          msg: 'Xác thực Key thành công!'
        },
        locked: {
          ok: false,
          status: 'locked',
          is_valid: false,
          is_expired: false,
          server_time: INIT_SERVER_TS,
          server_time_vn: formatVnClock(INIT_SERVER_TS),
          lock_reason: 'Chia sẻ Key trái phép',
          msg: 'Key đã bị Admin khoá: Chia sẻ Key trái phép'
        },
        expired: {
          ok: false,
          status: 'expired',
          is_valid: false,
          is_expired: true,
          server_time: INIT_SERVER_TS,
          server_time_vn: formatVnClock(INIT_SERVER_TS),
          expires_at: INIT_SERVER_TS - 3600,
          expires_vn: formatVnClock(INIT_SERVER_TS - 3600),
          remaining_seconds: 0,
          remaining_human: 'Đã hết hạn',
          remaining: { days: 0, hours: 0, minutes: 0, seconds: 0 },
          msg: 'Key đã hết hạn sử dụng.'
        },
        device_mismatch: {
          ok: false,
          status: 'device_mismatch',
          is_valid: false,
          is_expired: false,
          device_bound: true,
          max_devices: 1,
          bound_devices: 1,
          server_time: INIT_SERVER_TS,
          server_time_vn: formatVnClock(INIT_SERVER_TS),
          msg: 'Key đã được kích hoạt trên thiết bị khác (chỉ dùng cho 1 thiết bị). Liên hệ Admin để gỡ thiết bị.'
        },
        invalid: {
          ok: false,
          status: 'invalid',
          is_valid: false,
          is_expired: false,
          server_time: INIT_SERVER_TS,
          server_time_vn: formatVnClock(INIT_SERVER_TS),
          msg: 'Mã Key không tồn tại hoặc đã bị xoá.'
        }
      };

      function renderSample(name) {
        $('sampleJsonBox').textContent = JSON.stringify(SAMPLES[name] || SAMPLES.valid_24h, null, 2);
        document.querySelectorAll('.sample-tab').forEach((b) => b.classList.toggle('active', b.dataset.sample === name));
      }
      document.querySelectorAll('.sample-tab').forEach((b) => b.addEventListener('click', () => renderSample(b.dataset.sample)));
      $('copySampleJsonBtn').addEventListener('click', () => copyText($('sampleJsonBox').textContent, 'Đã copy JSON mẫu!'));
      renderSample('valid_24h');

      const PHP_OPEN = '<' + '?php';
      const SNIPPETS = {
        curl: `# 1. Xác thực Key (tự lưu cố định 1 thiết bị ở lần đầu)
curl -X POST "${BASE}/verify.php" \\
  -H "Content-Type: application/json" \\
  -d '{"key":"FREE-XXXX-XXXX","device_id":"IOS-UUID-01"}'

# 2. Chỉ đọc trạng thái + ngày giờ còn lại
curl "${BASE}/api.php?action=check&key=FREE-XXXX-XXXX&device_id=IOS-UUID-01"

# 3. Kiểm tra trạng thái & giờ Server
curl "${BASE}/api.php?action=health"`,

        python: `import time, requests

BASE_URL = "${BASE}"
data = requests.post(
    f"{BASE_URL}/verify.php",
    json={"key": "FREE-XXXX-XXXX", "device_id": "DEVICE_01"},
    timeout=10,
).json()

if data.get("ok") and data.get("status") == "valid":
    is_life = bool(data.get("is_lifetime"))
    # Chống chỉnh giờ máy: dùng monotonic + remaining_seconds từ Server
    deadline = None if is_life else time.monotonic() + int(data.get("remaining_seconds", 0))
    print("OK | Hien tai VN:", data.get("server_time_vn"))
    print("Het han VN:", data.get("expires_vn"), "| Con lai:", data.get("remaining_human"))
    print("Thiet bi:", data.get("device_status"))
else:
    print(f"LOI [{data.get('status')}]:", data.get("msg"))
    if data.get("status") in ("invalid", "expired"):
        print("Lay Key Free 24h:", BASE_URL + "/")`,

        javascript: `const BASE_URL = "${BASE}";
const data = await fetch(BASE_URL + "/verify.php", {
  method: "POST",
  headers: { "Content-Type": "application/json" },
  body: JSON.stringify({ key: "FREE-XXXX-XXXX", device_id: "DEVICE_01" }),
}).then((r) => r.json());

if (data.ok && data.status === "valid") {
  const startPerf = performance.now();
  const baseRem = Number(data.remaining_seconds);
  console.log("Hợp lệ!", data.server_time_vn, "-> Hết hạn:", data.expires_vn);
  console.log("Còn lại:", data.is_lifetime ? "Vĩnh viễn" : data.remaining_human);
  // Mọi thời điểm: left = Math.max(0, baseRem - Math.floor((performance.now() - startPerf) / 1000))
} else {
  console.warn("Lỗi:", data.status, data.msg);
}`,

        php: `${PHP_OPEN}
$baseUrl = '${BASE}';
$ch = curl_init($baseUrl . '/verify.php');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 10,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS     => json_encode(['key' => 'FREE-XXXX-XXXX', 'device_id' => 'DEVICE_01']),
]);
$data = json_decode((string)curl_exec($ch), true) ?: [];
curl_close($ch);

if (!empty($data['ok']) && ($data['status'] ?? '') === 'valid') {
    $offset = (int)($data['server_time'] ?? time()) - time();
    $left = !empty($data['is_lifetime']) ? -1 : max(0, (int)($data['expires_at'] ?? 0) - (time() + $offset));
    echo "HOP LE | Het han: " . ($data['expires_vn'] ?? '') . " | Con lai: " . ($data['remaining_human'] ?? '') . " ({$left}s)\\n";
} else {
    echo "LOI [" . ($data['status'] ?? 'invalid') . "]: " . ($data['msg'] ?? '') . "\\n";
}`,

        csharp: `using System;
using System.Diagnostics;
using System.Net.Http;
using System.Text;
using System.Text.Json;

using var client = new HttpClient { Timeout = TimeSpan.FromSeconds(10) };
var payload = JsonSerializer.Serialize(new { key = "FREE-XXXX-XXXX", device_id = "DEVICE_01" });
var resp = await client.PostAsync("${BASE}/verify.php", new StringContent(payload, Encoding.UTF8, "application/json"));
var json = JsonDocument.Parse(await resp.Content.ReadAsStringAsync()).RootElement;

if (json.GetProperty("ok").GetBoolean() && json.GetProperty("status").GetString() == "valid") {
    var sw = Stopwatch.StartNew(); // Chống chỉnh giờ hệ thống
    var rem = json.GetProperty("remaining_seconds").GetInt64();
    Console.WriteLine($"OK | Hết hạn VN: {json.GetProperty("expires_vn").GetString()} | Còn lại: {json.GetProperty("remaining_human").GetString()}");
} else {
    Console.WriteLine($"LỖI [{json.GetProperty("status").GetString()}]: {json.GetProperty("msg").GetString()}");
}`,

        cpp: `// Objective-C++ (iOS / macOS)<?= $isAdmin ? ' — có sẵn file NexusKeyAuth.dylib ở mục 7 bên dưới!' : ' — xác thực Key qua HTTPS POST' ?>
NSURL *url = [NSURL URLWithString:@"${BASE}/verify.php"];
NSMutableURLRequest *req = [NSMutableURLRequest requestWithURL:url];
req.HTTPMethod = @"POST";
[req setValue:@"application/json" forHTTPHeaderField:@"Content-Type"];
NSDictionary *body = @{@"key": @"FREE-XXXX-XXXX", @"device_id": @"IOS-KEYCHAIN-UUID"};
req.HTTPBody = [NSJSONSerialization dataWithJSONObject:body options:0 error:nil];

[[[NSURLSession sharedSession] dataTaskWithRequest:req completionHandler:^(NSData *d, NSURLResponse *r, NSError *e) {
    if (e || !d) return;
    NSDictionary *json = [NSJSONSerialization JSONObjectWithData:d options:0 error:nil];
    if ([json[@"ok"] boolValue] && [json[@"status"] isEqualToString:@"valid"]) {
        // Dùng CACurrentMediaTime() + [json[@"remaining_seconds"] doubleValue] chống chỉnh giờ máy
        NSLog(@"OK | Het han VN: %@ | Con lai: %@", json[@"expires_vn"], json[@"remaining_human"]);
    } else {
        NSLog(@"LOI [%@]: %@", json[@"status"], json[@"msg"]);
    }
}] resume];`,

        lua: `local http = require("socket.http")
local ltn12 = require("ltn12")
local json = require("cjson")
local payload = json.encode({ key = "FREE-XXXX-XXXX", device_id = "DEVICE_01" })
local out = {}
http.request{
  url = "${BASE}/verify.php",
  method = "POST",
  headers = { ["Content-Type"] = "application/json", ["Content-Length"] = #payload },
  source = ltn12.source.string(payload),
  sink = ltn12.sink.table(out)
}
local res = json.decode(table.concat(out))
if res and res.ok and res.status == "valid" then
  print("OK | Het han VN: " .. tostring(res.expires_vn) .. " | Con lai: " .. tostring(res.remaining_human))
else
  print("LOI [" .. tostring(res and res.status) .. "]: " .. tostring(res and res.msg))
end`
      };

      let curLang = 'curl';
      function renderSnippet(lang) {
        curLang = lang;
        $('snippetBox').textContent = SNIPPETS[lang] || SNIPPETS.curl;
        document.querySelectorAll('.tab-btn').forEach((b) => b.classList.toggle('active', b.dataset.lang === lang));
      }
      document.querySelectorAll('.tab-btn').forEach((b) => b.addEventListener('click', () => renderSnippet(b.dataset.lang)));
      $('copySnippetBtn').addEventListener('click', () => copyText(SNIPPETS[curLang], `Đã copy code mẫu ${curLang}!`));
      renderSnippet('curl');

      function updateCurlPreview() {
        const act = $('testAction').value;
        const key = $('testKey').value.trim() || 'FREE-XXXX-XXXX';
        const dev = $('testDeviceId').value.trim();
        let cmd = '';
        if (act === 'verify') {
          const obj = dev ? { key, device_id: dev } : { key };
          cmd = `curl -X POST "${BASE}/verify.php" -H "Content-Type: application/json" -d '${JSON.stringify(obj)}'`;
        } else if (act === 'check') {
          cmd = `curl "${BASE}/api.php?action=check&key=${encodeURIComponent(key)}${dev ? '&device_id=' + encodeURIComponent(dev) : ''}"`;
        } else {
          cmd = `curl "${BASE}/api.php?action=health"`;
        }
        $('liveCurlPreview').textContent = cmd;
      }
      ['testAction', 'testKey', 'testDeviceId'].forEach((id) => {
        $(id).addEventListener('input', updateCurlPreview);
        $(id).addEventListener('change', updateCurlPreview);
      });
      $('copyCurlPreviewBtn').addEventListener('click', () => copyText($('liveCurlPreview').textContent, 'Đã copy lệnh cURL!'));
      $('copyTestJsonBtn').addEventListener('click', () => copyText(lastTestRaw || $('apiTestOutput').textContent, 'Đã copy JSON kết quả!'));
      updateCurlPreview();

      function renderTestSummary(act, data) {
        const box = $('apiTestSummary');
        clearInterval(countdownTimer);
        countdownTimer = null;
        if (!data || typeof data !== 'object') { box.classList.add('hidden'); return; }
        box.classList.remove('hidden');

        if (act === 'health') {
          box.innerHTML = `
            <div class="sum-item"><div class="sum-label">Trạng thái</div><div class="sum-val"><span class="pill pill-live">${esc(data.status || 'online')}</span></div></div>
            <div class="sum-item"><div class="sum-label">Giờ Server (VN)</div><div class="sum-val">${esc(data.server_time_vn || '')}</div></div>
            <div class="sum-item"><div class="sum-label">Key Free 24h</div><div class="sum-val">${data.free_key_enabled ? 'Đang bật' : 'Tắt'} · ${esc(data.free_key_hours)}h</div></div>
            <div class="sum-item"><div class="sum-label">Link4m Token</div><div class="sum-val">${data.link4m_ready ? 'Sẵn sàng' : 'Chưa cấu hình'}</div></div>
          `;
          return;
        }

        const st = String(data.status || 'unknown');
        const pillCls = st === 'valid' ? 'pill-live' : (st === 'locked' || st === 'invalid' ? 'pill-danger' : 'pill-warn');
        const isLife = Boolean(data.is_lifetime);
        const startPerf = performance.now();
        const baseRem = typeof data.remaining_seconds === 'number' ? data.remaining_seconds : (isLife ? -1 : 0);
        const devText = data.device_status || (data.device_bound ? 'Đã khoá 1/1 thiết bị' : '—');
        const localNowSec = Math.floor(Date.now() / 1000);
        const deltaSec = typeof data.server_time === 'number' ? (data.server_time - localNowSec) : 0;
        const deltaText = data.server_time_vn ? `${data.server_time_vn} (lệch ${deltaSec >= 0 ? '+' : ''}${deltaSec}s)` : '—';

        box.innerHTML = `
          <div class="sum-item"><div class="sum-label">Trạng thái · Loại</div><div class="sum-val"><span class="pill ${pillCls}">${esc(st.toUpperCase())}</span> ${data.key_type ? esc(String(data.key_type).toUpperCase()) : ''}</div></div>
          <div class="sum-item"><div class="sum-label">Thời gian còn lại (Live)</div><div class="sum-val" id="liveCountdownVal">${esc(isLife ? 'Vĩnh viễn' : (data.remaining_human || formatRemaining(baseRem)))}</div></div>
          <div class="sum-item"><div class="sum-label">Hạn dùng (VN) · Thiết bị</div><div class="sum-val">${esc(data.expires_vn || '—')} · ${esc(devText)}</div></div>
          <div class="sum-item"><div class="sum-label">Đồng bộ giờ Server</div><div class="sum-val">${esc(deltaText)}</div></div>
        `;

        if (st === 'valid' && !isLife && baseRem > 0 && data.state !== 'pending') {
          countdownTimer = setInterval(() => {
            const el = $('liveCountdownVal');
            if (!el) { clearInterval(countdownTimer); return; }
            const left = Math.max(0, baseRem - Math.floor((performance.now() - startPerf) / 1000));
            el.textContent = formatRemaining(left);
            if (left === 0) clearInterval(countdownTimer);
          }, 1000);
        }
      }

      $('apiTestForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const act = $('testAction').value;
        const key = $('testKey').value.trim();
        const dev = $('testDeviceId').value.trim();
        const btn = $('apiTestSubmitBtn');
        btn.disabled = true;
        const t0 = performance.now();
        try {
          let res;
          if (act === 'verify') {
            const payload = dev ? { key, device_id: dev } : { key };
            res = await fetch('verify.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify(payload)
            });
          } else if (act === 'check') {
            let url = 'api.php?action=check&key=' + encodeURIComponent(key);
            if (dev) url += '&device_id=' + encodeURIComponent(dev);
            res = await fetch(url);
          } else {
            res = await fetch('api.php?action=health');
          }
          const ms = Math.round(performance.now() - t0);
          const data = await res.json();
          lastTestRaw = JSON.stringify(data, null, 2);
          const meta = $('apiTestMeta');
          meta.classList.remove('hidden');
          meta.innerHTML = `<span class="pill pill-live">HTTP ${res.status}</span><span class="pill">${ms} ms</span><span class="pill">action=${esc(act)}</span>`;
          $('apiTestOutput').textContent = lastTestRaw;
          renderTestSummary(act, data);
        } catch (err) {
          $('apiTestSummary').classList.add('hidden');
          $('apiTestOutput').textContent = 'Lỗi kết nối: ' + err.message;
        } finally {
          btn.disabled = false;
        }
      });

      function buildFullMarkdownDocs() {
        return [
          `# Nexus Key Server — Tài Liệu Tích Hợp API (1 Key = 1 Thiết Bị)`,
          ``,
          `- **Base URL:** \`${BASE}\``,
          <?php if ($isAdmin): ?>
          `- **Tải Dylib iOS (arm64):** \`${BASE}/download.php?file=dylib\``,
          `- **Tải Mã Nguồn Dylib (.zip):** \`${BASE}/download.php?file=source\``,
          <?php endif; ?>
          `- **Trang GetKey Free 24h:** \`${BASE}/\``,
          ``,
          `## Quy Trình 4 Bước`,
          `1. Mở \`${BASE}/\` để người dùng vượt Link4m nhận Key Free 24h.`,
          `2. Gọi \`POST ${BASE}/verify.php\` với JSON \`{"key":"FREE-XXXX-XXXX","device_id":"IOS-UUID"}\`. Key tự động lưu cố định 1 thiết bị ở lần kích hoạt đầu.`,
          `3. Chống chỉnh giờ máy: dùng \`remaining_seconds\` + monotonic clock (hoặc \`offset = server_time - local_now\`). Hiển thị \`server_time_vn\`, \`expires_vn\`, \`remaining_human\`.`,
          `4. Kiểm tra lại định kỳ (5–10 phút) để phát hiện \`locked\`, \`expired\`, \`device_mismatch\`, \`invalid\`.`,
          ``,
          `## Mẫu JSON Hợp Lệ (24h)`,
          '```json',
          JSON.stringify(SAMPLES.valid_24h, null, 2),
          '```',
          `## Mẫu JSON Sai Thiết Bị (1 Key = 1 Thiết Bị)`,
          '```json',
          JSON.stringify(SAMPLES.device_mismatch, null, 2),
          '```',
        ].join('\n');
      }

      $('copyFullDocsBtn').addEventListener('click', () => {
        copyText(buildFullMarkdownDocs(), 'Đã copy toàn bộ tài liệu API (.md)!');
      });

      // Snowfall canvas
      const snowCanvas = $('snowCanvas');
      const sctx = snowCanvas.getContext('2d');
      let snowOn = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      let flakes = [], rafId = null;
      function resizeSnow() {
        snowCanvas.width = window.innerWidth; snowCanvas.height = window.innerHeight;
        const count = Math.min(60, Math.max(24, Math.floor(window.innerWidth / 25)));
        flakes = Array.from({ length: count }, () => ({
          x: Math.random() * snowCanvas.width, y: Math.random() * snowCanvas.height,
          r: 1.3 + Math.random() * 2.5, vy: 0.4 + Math.random() * 1.0,
          vx: (Math.random() - 0.5) * 0.4, w: Math.random() * Math.PI * 2, a: 0.4 + Math.random() * 0.45
        }));
      }
      function drawSnow() {
        sctx.clearRect(0, 0, snowCanvas.width, snowCanvas.height);
        if (!snowOn) { rafId = null; return; }
        for (const f of flakes) {
          f.w += 0.014; f.x += f.vx + Math.sin(f.w) * 0.3; f.y += f.vy;
          if (f.y > snowCanvas.height + 6) { f.y = -6; f.x = Math.random() * snowCanvas.width; }
          if (f.x > snowCanvas.width + 6) f.x = -6;
          if (f.x < -6) f.x = snowCanvas.width + 6;
          sctx.beginPath(); sctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
          sctx.fillStyle = `rgba(255,255,255,${f.a})`; sctx.fill();
        }
        rafId = requestAnimationFrame(drawSnow);
      }
      resizeSnow(); window.addEventListener('resize', resizeSnow);
      if (snowOn) drawSnow();
      const sBtn = $('toggleSnowBtn');
      sBtn.setAttribute('aria-pressed', String(snowOn));
      sBtn.addEventListener('click', () => {
        snowOn = !snowOn; sBtn.setAttribute('aria-pressed', String(snowOn));
        if (snowOn && !rafId) drawSnow();
        else if (!snowOn) sctx.clearRect(0, 0, snowCanvas.width, snowCanvas.height);
      });
    })();
  </script>
</body>
</html>
