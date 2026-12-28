<?php
declare(strict_types=1);
require_once __DIR__ . '/core.php';

$siteName = ks_get_setting($ksPdo, 'site_name', 'NEXUS KEY SERVER');
$freeHours = max(1, (int)ks_get_setting($ksPdo, 'free_key_hours', '24'));
$freeEnabled = ks_get_setting($ksPdo, 'free_key_enabled', '1') === '1';
$link4mReady = ks_get_setting($ksPdo, 'link4m_api_token') !== '';
$minWait = max(0, (int)ks_get_setting($ksPdo, 'min_bypass_seconds', '15'));
$fp = ks_get_or_set_fingerprint();
$appsList = ks_list_apps($ksPdo, true);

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
  <title><?= $e($siteName) ?> — Noel 2026 · Lấy Key Free <?= (int)$freeHours ?>h &amp; Kho App</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg: #f3f6fc;
      --surface: rgba(255, 255, 255, 0.80);
      --surface-solid: #ffffff;
      --surface-subtle: rgba(255, 255, 255, 0.58);
      --border: rgba(15, 23, 42, 0.085);
      --border-strong: rgba(15, 23, 42, 0.16);
      --fg: #191c22;
      --fg-muted: #525c6e;
      --accent: #0067c0;
      --accent-hover: #005a9e;
      --accent-active: #004c87;
      --accent-soft: rgba(0, 103, 192, 0.09);
      --noel-red: #c42b1c;
      --noel-red-soft: rgba(196, 43, 28, 0.09);
      --noel-pine: #0f7b0f;
      --noel-gold: #b45309;
      --success: #0f7b0f;
      --success-bg: #dff6dd;
      --info: #005fb8;
      --info-bg: #ebf5ff;
      --warn: #8a5000;
      --warn-bg: #fff4ce;
      --danger: #c42b1c;
      --danger-bg: #fde7e9;
      --shadow-card: 0 2px 6px rgba(15, 23, 42, 0.04), 0 12px 32px rgba(15, 23, 42, 0.06), inset 0 1px 0 rgba(255, 255, 255, 0.96);
      --shadow-hover: 0 8px 22px rgba(15, 23, 42, 0.07), 0 22px 46px rgba(0, 103, 192, 0.10), inset 0 1px 0 #ffffff;
      --font-sans: 'Segoe UI Variable', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
      --font-mono: 'JetBrains Mono', ui-monospace, monospace;
      --radius: 16px;
      --ease-win: cubic-bezier(0.16, 1, 0.3, 1);
    }
    *, *::before, *::after { box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    html, body {
      margin: 0; padding: 0; min-height: 100vh;
      font-family: var(--font-sans);
      font-size: 15px; line-height: 1.56; color: var(--fg);
      background:
        radial-gradient(640px 440px at 12% 6%, rgba(191, 219, 254, 0.72), transparent 70%),
        radial-gradient(540px 380px at 88% 10%, rgba(254, 215, 215, 0.44), transparent 68%),
        radial-gradient(560px 400px at 54% 96%, rgba(187, 247, 208, 0.50), transparent 72%),
        var(--bg);
      background-attachment: fixed;
    }
    @media (prefers-reduced-motion: reduce) {
      html { scroll-behavior: auto; }
      *, *::before, *::after { transition: none !important; animation: none !important; }
    }
    @keyframes winEnter {
      from { opacity: 0; transform: translateY(16px) scale(0.985); }
      to   { opacity: 1; transform: translateY(0) scale(1); }
    }
    @keyframes pulseDot {
      0%, 100% { box-shadow: 0 0 0 0 rgba(15, 123, 15, 0.38); }
      50%      { box-shadow: 0 0 0 6px rgba(15, 123, 15, 0); }
    }
    @keyframes twinkle {
      0%, 100% { opacity: 1; transform: scale(1); }
      50%      { opacity: 0.42; transform: scale(0.84); }
    }
    @keyframes shimmerSweep {
      0%   { transform: translateX(-120%) skewX(-18deg); }
      100% { transform: translateX(220%) skewX(-18deg); }
    }
    @keyframes gentleFloat {
      0%, 100% { transform: translateY(0); }
      50%      { transform: translateY(-4px); }
    }
    :focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
    a { color: var(--accent); text-decoration: none; }
    a:hover { text-decoration: underline; }
    .hidden { display: none !important; }

    /* Snow Canvas */
    #snowCanvas {
      position: fixed; inset: 0; width: 100%; height: 100%;
      pointer-events: none; z-index: 15;
    }

    /* Sticky Mica Topbar + Noel Garland */
    .topbar {
      position: sticky; top: 0; z-index: 30;
      background: rgba(248, 250, 255, 0.78);
      backdrop-filter: blur(26px) saturate(190%);
      -webkit-backdrop-filter: blur(26px) saturate(190%);
      border-bottom: 1px solid var(--border);
    }
    .topbar-inner {
      max-width: 1080px; margin: 0 auto; padding: 11px 18px;
      display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
    }
    .noel-garland {
      position: relative; height: 12px; width: 100%; overflow: hidden;
      display: flex; align-items: flex-start; justify-content: space-around;
      background: linear-gradient(180deg, rgba(15, 23, 42, 0.04), transparent);
      border-top: 1px solid rgba(15, 23, 42, 0.05);
      pointer-events: none;
    }
    .bulb {
      width: 7px; height: 9px; border-radius: 50% 50% 55% 55%;
      margin-top: 1px; flex-shrink: 0;
      animation: twinkle 2.6s ease-in-out infinite;
    }
    .bulb.r { background: #ef4444; box-shadow: 0 0 8px rgba(239, 68, 68, 0.75); }
    .bulb.g { background: #22c55e; box-shadow: 0 0 8px rgba(34, 197, 94, 0.75); animation-delay: 0.55s; }
    .bulb.y { background: #f59e0b; box-shadow: 0 0 8px rgba(245, 158, 11, 0.75); animation-delay: 1.1s; }
    .bulb.b { background: #38bdf8; box-shadow: 0 0 8px rgba(56, 189, 248, 0.75); animation-delay: 1.65s; }

    .brand { display: flex; align-items: center; gap: 11px; }
    .brand-icon {
      position: relative; width: 40px; height: 40px; border-radius: 11px;
      background: linear-gradient(145deg, #0078d4, #005a9e);
      color: #ffffff; display: grid; place-items: center; flex-shrink: 0;
      box-shadow: 0 4px 12px rgba(0, 103, 192, 0.28), inset 0 1px 0 rgba(255,255,255,0.35);
    }
    .santa-hat-svg {
      position: absolute; top: -11px; left: -7px; width: 24px; height: 20px;
      transform: rotate(-18deg); pointer-events: none;
      filter: drop-shadow(0 2px 3px rgba(15, 23, 42, 0.18));
      animation: gentleFloat 3.6s ease-in-out infinite;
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
      font: inherit; font-weight: 600; font-size: 0.88rem;
      min-height: 44px; padding: 0 16px; border-radius: 10px;
      border: 1px solid var(--border-strong); border-bottom-color: rgba(15, 23, 42, 0.22);
      background: rgba(255, 255, 255, 0.86); color: var(--fg);
      cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 8px;
      box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05), inset 0 1px 0 rgba(255,255,255,0.9);
      transition: background 180ms var(--ease-win), box-shadow 180ms var(--ease-win), transform 140ms var(--ease-win), border-color 180ms var(--ease-win);
      text-decoration: none; position: relative; overflow: hidden;
    }
    button:hover, .btn:hover {
      background: #ffffff; border-color: rgba(0, 103, 192, 0.32);
      box-shadow: 0 5px 14px rgba(15, 23, 42, 0.08); text-decoration: none;
    }
    button:active, .btn:active { transform: scale(0.985); }
    button:disabled { opacity: 0.55; cursor: not-allowed; }
    .btn-primary {
      background: linear-gradient(180deg, #0b73d1 0%, var(--accent) 100%);
      color: #ffffff; border-color: #005a9e; border-bottom-color: #00437a;
      box-shadow: 0 3px 10px rgba(0, 103, 192, 0.28), inset 0 1px 0 rgba(255,255,255,0.28);
    }
    .btn-primary:hover {
      background: linear-gradient(180deg, #0067c0 0%, var(--accent-hover) 100%);
      border-color: var(--accent-active);
      box-shadow: 0 7px 20px rgba(0, 103, 192, 0.34);
    }
    .btn-shimmer::after {
      content: ''; position: absolute; inset: 0; width: 45%;
      background: linear-gradient(90deg, transparent, rgba(255,255,255,0.34), transparent);
      animation: shimmerSweep 3.8s ease-in-out infinite;
      pointer-events: none;
    }
    .btn-noel {
      background: linear-gradient(180deg, #d93b2b 0%, var(--noel-red) 100%);
      color: #ffffff; border-color: #a62215;
      box-shadow: 0 3px 10px rgba(196, 43, 28, 0.26), inset 0 1px 0 rgba(255,255,255,0.26);
    }
    .btn-noel:hover { background: linear-gradient(180deg, #c42b1c 0%, #9f2014 100%); border-color: #881a0f; }
    .btn-subtle {
      background: var(--accent-soft); border-color: rgba(0, 103, 192, 0.22);
      color: var(--accent); box-shadow: none;
    }
    .btn-subtle:hover { background: rgba(0, 103, 192, 0.14); border-color: rgba(0, 103, 192, 0.38); }
    .btn-sm { min-height: 36px; padding: 0 13px; font-size: 0.82rem; border-radius: 9px; }

    /* Layout */
    .container { position: relative; z-index: 20; max-width: 1080px; margin: 0 auto; padding: 28px 18px 66px; }
    .hero {
      text-align: center; max-width: 720px; margin: 0 auto 26px;
      animation: winEnter 520ms var(--ease-win) both;
    }
    .hero-badges { display: flex; gap: 8px; justify-content: center; flex-wrap: wrap; margin-bottom: 14px; }
    .hero-badge {
      display: inline-flex; align-items: center; gap: 7px;
      padding: 6px 14px; border-radius: 999px; font-size: 0.79rem; font-weight: 700;
      background: var(--info-bg); color: var(--info);
      border: 1px solid rgba(0, 103, 192, 0.18);
      box-shadow: inset 0 1px 0 rgba(255,255,255,0.85);
    }
    .hero-badge-noel {
      background: linear-gradient(135deg, #fde7e9, #fff4ce);
      color: var(--noel-red); border-color: rgba(196, 43, 28, 0.22);
    }
    .hero h1 {
      font-size: clamp(1.8rem, 4.2vw, 2.55rem);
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
      padding: 24px; margin-bottom: 18px;
      box-shadow: var(--shadow-card);
      transition: box-shadow 240ms var(--ease-win), transform 240ms var(--ease-win);
      animation: winEnter 540ms var(--ease-win) both;
      scroll-margin-top: 90px;
    }
    .card::before {
      content: ''; position: absolute; inset: 0; pointer-events: none;
      background: radial-gradient(360px circle at var(--mx, 50%) var(--my, -20%), rgba(0, 103, 192, 0.065), transparent 65%);
      opacity: 0; transition: opacity 240ms ease;
    }
    .card:hover { box-shadow: var(--shadow-hover); }
    .card:hover::before { opacity: 1; }
    .card > * { position: relative; z-index: 1; }
    .card-title { font-size: 1.06rem; font-weight: 800; display: flex; align-items: center; gap: 9px; margin: 0 0 6px; letter-spacing: -0.01em; }
    .card-desc { color: var(--fg-muted); font-size: 0.88rem; margin: 0 0 16px; }

    /* Steps */
    .steps { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 22px; }
    @media (max-width: 700px) { .steps { grid-template-columns: 1fr; } }
    .step-item {
      background: var(--surface-subtle); border: 1px solid var(--border);
      border-radius: 13px; padding: 14px; display: flex; gap: 11px; align-items: flex-start;
      box-shadow: inset 0 1px 0 rgba(255,255,255,0.9);
      transition: background 180ms ease, transform 200ms var(--ease-win);
    }
    .step-item:hover { background: rgba(255,255,255,0.9); transform: translateY(-2px); }
    .step-num {
      width: 28px; height: 28px; border-radius: 9px;
      background: var(--info-bg); color: var(--accent);
      border: 1px solid rgba(0, 103, 192, 0.18);
      font-family: var(--font-mono); font-weight: 700; font-size: 0.82rem;
      display: grid; place-items: center; flex-shrink: 0;
    }
    .step-label { font-weight: 700; font-size: 0.89rem; }
    .step-sub { color: var(--fg-muted); font-size: 0.79rem; margin-top: 2px; }

    input[type="text"] {
      width: 100%; min-height: 44px; padding: 10px 14px; border-radius: 9px;
      border: 1px solid var(--border-strong); border-bottom: 1.5px solid rgba(15, 23, 42, 0.34);
      background: rgba(255, 255, 255, 0.92); color: var(--fg);
      font-family: var(--font-mono); font-size: 0.9rem;
      transition: border-color 160ms ease, box-shadow 160ms ease, background 160ms ease;
    }
    input[type="text"]:hover { background: #ffffff; }
    input[type="text"]:focus {
      outline: none; background: #ffffff;
      border-color: rgba(0, 103, 192, 0.35); border-bottom: 2px solid var(--accent);
      box-shadow: 0 3px 10px rgba(0, 103, 192, 0.12);
    }

    .infobar {
      border-radius: 12px; padding: 13px 15px; margin-bottom: 16px;
      font-size: 0.88rem; border: 1px solid transparent; display: flex; flex-direction: column; gap: 6px;
    }
    .infobar-err { background: var(--danger-bg); border-color: rgba(196, 43, 28, 0.22); color: #7a1b12; }
    .infobar-warn { background: var(--warn-bg); border-color: rgba(138, 80, 0, 0.22); color: #613a00; }
    .infobar-info { background: var(--info-bg); border-color: rgba(0, 103, 192, 0.2); color: #003e7c; }

    .key-box {
      background: linear-gradient(145deg, rgba(223, 246, 221, 0.72), rgba(235, 245, 255, 0.72));
      border: 1px solid rgba(15, 123, 15, 0.24); border-radius: 15px;
      padding: 22px 18px; text-align: center; margin: 14px 0 18px;
      box-shadow: inset 0 1px 0 rgba(255,255,255,0.92);
    }
    .key-value {
      font-family: var(--font-mono); font-size: clamp(1.3rem, 3.8vw, 1.9rem);
      font-weight: 800; color: var(--success); letter-spacing: 0.05em; word-break: break-all; margin: 6px 0 14px;
    }
    .key-meta-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-top: 12px; }
    @media (max-width: 640px) { .key-meta-grid { grid-template-columns: 1fr; } }
    .meta-tile {
      background: rgba(255, 255, 255, 0.88); border: 1px solid var(--border);
      border-radius: 11px; padding: 11px 13px; text-align: left;
    }
    .meta-k { font-size: 0.72rem; font-weight: 700; color: var(--fg-muted); text-transform: uppercase; letter-spacing: 0.04em; }
    .meta-v { font-family: var(--font-mono); font-size: 0.9rem; font-weight: 700; margin-top: 3px; word-break: break-word; }

    .two-col { display: grid; grid-template-columns: 1.15fr 1fr; gap: 16px; }
    @media (max-width: 780px) { .two-col { grid-template-columns: 1fr; } }
    .row-flex { display: flex; gap: 10px; align-items: stretch; flex-wrap: wrap; }
    .row-flex input { flex: 1; min-width: 190px; }

    .check-result {
      margin-top: 12px; padding: 12px 14px; border-radius: 11px;
      background: rgba(255, 255, 255, 0.9); border: 1px solid var(--border); font-size: 0.85rem;
    }

    /* App Showcase Grid */
    .showcase-head {
      display: flex; align-items: flex-end; justify-content: space-between;
      gap: 12px; flex-wrap: wrap; margin: 28px 0 14px;
    }
    .showcase-head h2 { margin: 0 0 4px; font-size: 1.35rem; font-weight: 800; letter-spacing: -0.02em; display: flex; align-items: center; gap: 9px; }
    .showcase-head p { margin: 0; color: var(--fg-muted); font-size: 0.9rem; }
    .apps-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
    @media (max-width: 960px) { .apps-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 600px) { .apps-grid { grid-template-columns: 1fr; } }

    .app-card {
      position: relative; overflow: hidden;
      background: var(--surface); backdrop-filter: blur(22px) saturate(180%);
      -webkit-backdrop-filter: blur(22px) saturate(180%);
      border: 1px solid var(--border); border-radius: 18px;
      box-shadow: var(--shadow-card); display: flex; flex-direction: column;
      transition: transform 260ms var(--ease-win), box-shadow 260ms var(--ease-win), border-color 220ms ease;
      animation: winEnter 560ms var(--ease-win) both;
      cursor: pointer;
    }
    .app-card:hover {
      transform: translateY(-6px);
      border-color: rgba(0, 103, 192, 0.30);
      box-shadow: 0 16px 36px rgba(15, 23, 42, 0.11), 0 0 0 1px rgba(0, 103, 192, 0.12);
    }
    .app-thumb {
      position: relative; aspect-ratio: 16 / 10; width: 100%; overflow: hidden;
      background: linear-gradient(135deg, #e0f2fe 0%, #ede9fe 52%, #dcfce7 100%);
      border-bottom: 1px solid var(--border);
    }
    .app-thumb img {
      width: 100%; height: 100%; object-fit: cover; display: block;
      transition: transform 420ms var(--ease-win);
    }
    .app-card:hover .app-thumb img { transform: scale(1.06); }
    .app-thumb-fallback {
      width: 100%; height: 100%; display: flex; flex-direction: column;
      align-items: center; justify-content: center; gap: 8px; padding: 18px; text-align: center;
      color: var(--accent);
    }
    .app-thumb-fallback strong { font-size: 1.02rem; font-weight: 800; color: var(--fg); }
    .app-overlay {
      position: absolute; inset: 0; display: flex; align-items: center; justify-content: center;
      background: rgba(15, 23, 42, 0.36); backdrop-filter: blur(4px);
      color: #ffffff; font-weight: 700; font-size: 0.85rem; gap: 6px;
      opacity: 0; transition: opacity 220ms ease;
    }
    .app-card:hover .app-overlay { opacity: 1; }
    .app-badges {
      position: absolute; top: 10px; left: 10px; right: 10px;
      display: flex; justify-content: space-between; gap: 6px; flex-wrap: wrap; pointer-events: none; z-index: 2;
    }
    .mini-pill {
      padding: 3px 9px; border-radius: 999px; font-size: 0.7rem; font-weight: 700;
      background: rgba(255, 255, 255, 0.88); backdrop-filter: blur(10px);
      color: var(--fg); border: 1px solid rgba(255,255,255,0.9);
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.12);
    }
    .mini-pill-shared { color: var(--success); }
    .app-body { padding: 15px 16px 16px; display: flex; flex-direction: column; gap: 8px; flex: 1; }
    .app-name { font-weight: 800; font-size: 1.04rem; margin: 0; letter-spacing: -0.01em; }
    .app-sub { font-size: 0.82rem; color: var(--fg-muted); margin: 0; flex: 1; }
    .app-actions { display: flex; gap: 8px; margin-top: 6px; }
    .app-actions .btn { flex: 1; min-height: 38px; padding: 0 10px; font-size: 0.81rem; border-radius: 9px; }

    /* Modal */
    .modal-backdrop {
      position: fixed; inset: 0; z-index: 70;
      background: rgba(15, 23, 42, 0.36); backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      display: grid; place-items: center; padding: 18px;
      opacity: 0; transition: opacity 220ms ease;
    }
    .modal-backdrop.open { opacity: 1; }
    .modal-panel {
      width: 100%; max-width: 560px; max-height: 90vh; overflow-y: auto;
      background: rgba(255, 255, 255, 0.92); backdrop-filter: blur(28px) saturate(190%);
      border: 1px solid rgba(255,255,255,0.95); border-radius: 20px;
      box-shadow: 0 24px 60px rgba(15, 23, 42, 0.24);
      transform: translateY(16px) scale(0.96);
      transition: transform 280ms var(--ease-win);
    }
    .modal-backdrop.open .modal-panel { transform: translateY(0) scale(1); }
    .modal-media { position: relative; aspect-ratio: 16 / 10; background: linear-gradient(135deg, #e0f2fe, #ede9fe, #dcfce7); overflow: hidden; }
    .modal-media img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .modal-close {
      position: absolute; top: 12px; right: 12px; width: 38px; height: 38px; min-height: 38px; padding: 0;
      border-radius: 50%; background: rgba(255,255,255,0.9); border: 1px solid rgba(15,23,42,0.12);
      color: var(--fg); z-index: 3;
    }
    .modal-content { padding: 20px 22px 22px; }
    .modal-title { margin: 0 0 6px; font-size: 1.32rem; font-weight: 800; letter-spacing: -0.02em; }
    .modal-desc { margin: 10px 0 16px; color: #334155; font-size: 0.9rem; line-height: 1.6; white-space: pre-line; }

    #toast {
      position: fixed; bottom: 22px; right: 22px; z-index: 90;
      padding: 12px 18px; border-radius: 12px;
      background: rgba(255, 255, 255, 0.94); backdrop-filter: blur(20px);
      border: 1px solid rgba(15, 123, 15, 0.28); color: var(--success);
      font-size: 0.86rem; font-weight: 700; box-shadow: 0 12px 32px rgba(15, 23, 42, 0.14);
    }
    #toast.err { border-color: rgba(196, 43, 28, 0.35); color: var(--danger); }
    .footer-note { text-align: center; color: var(--fg-muted); font-size: 0.8rem; margin-top: 30px; }
  </style>
</head>
<body>
  <canvas id="snowCanvas" aria-hidden="true"></canvas>

  <header class="topbar">
    <div class="topbar-inner">
      <div class="brand">
        <div class="brand-icon" aria-hidden="true">
          <svg class="santa-hat-svg" viewBox="0 0 36 28" fill="none" aria-hidden="true">
            <path d="M5 20C7 9 16 4 27 8L21 20H5Z" fill="#dc2626"/>
            <path d="M27 8C30 9 32 13 30 16" stroke="#dc2626" stroke-width="3.5" stroke-linecap="round"/>
            <rect x="3" y="18" width="21" height="5.5" rx="2.75" fill="#ffffff" stroke="#e2e8f0" stroke-width="0.8"/>
            <circle cx="30" cy="17" r="3.4" fill="#ffffff" stroke="#e2e8f0" stroke-width="0.8"/>
          </svg>
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/>
          </svg>
        </div>
        <div>
          <div class="brand-title"><?= $e($siteName) ?></div>
          <div class="brand-sub"><span class="dot"></span>1 Key dùng chung toàn bộ App · 1 Thiết bị</div>
        </div>
      </div>

      <nav class="nav-actions" aria-label="Điều hướng">
        <button type="button" id="toggleSnowBtn" class="btn btn-sm" aria-pressed="true" title="Bật hoặc tắt hiệu ứng tuyết rơi">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#0067c0" stroke-width="2" aria-hidden="true">
            <line x1="12" y1="2" x2="12" y2="22"/><line x1="2" y1="12" x2="22" y2="12"/>
            <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/><line x1="19.07" y1="4.93" x2="4.93" y2="19.07"/>
          </svg>
          <span>Tuyết rơi</span>
        </button>
        <a href="#appsShowcaseSection" class="btn btn-sm">Kho App</a>
        <a href="api-server.php" class="btn btn-subtle btn-sm">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>
          </svg>
          API Key Server
        </a>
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
      <div class="hero-badges">
        <div class="hero-badge hero-badge-noel">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <polygon points="12 2 15 8.5 22 9.3 17 14 18.2 21 12 17.5 5.8 21 7 14 2 9.3 9 8.5 12 2"/>
          </svg>
          Giáng Sinh An Lành · Noel 2026
        </div>
        <div class="hero-badge">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
          </svg>
          Key Free <?= (int)$freeHours ?>h · Dùng chung mọi App
        </div>
      </div>
      <h1>Lấy Key Free <?= (int)$freeHours ?>h &amp; Tải Ứng Dụng</h1>
      <p>Chỉ cần vượt 1 liên kết <strong>Link4m</strong> để nhận mã Key sử dụng chung cho toàn bộ ứng dụng bên dưới — hệ thống tự động lưu cố định <strong>1 Key cho 1 thiết bị</strong>.</p>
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
            <div class="step-label">Dùng chung mọi App</div>
            <div class="step-sub">Tự khoá 1 thiết bị khi kích hoạt trong app.</div>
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

      <div id="keyResultCard" class="<?= $activeKey ? '' : 'hidden' ?>">
        <div class="card-title" style="color: var(--success);">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
          </svg>
          Key Free <?= (int)$freeHours ?>h của bạn đã sẵn sàng!
        </div>
        <div class="key-box">
          <div style="font-size: 0.76rem; font-weight: 700; color: var(--fg-muted); text-transform: uppercase; letter-spacing: 0.06em;">Mã License Key (Dùng chung tất cả App)</div>
          <div class="key-value" id="issuedKeyText"><?= $e($activeKey['key_code'] ?? '') ?></div>
          <div class="row-flex" style="justify-content: center;">
            <button type="button" class="btn-primary btn-shimmer" id="copyKeyBtn">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
              </svg>
              Copy Key Ngay
            </button>
            <a href="#appsShowcaseSection" class="btn btn-subtle">Chọn App Tải Xuống ↓</a>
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

      <div id="getKeyFormWrap" class="<?= $activeKey ? 'hidden' : '' ?>">
        <?php if (!$freeEnabled): ?>
          <div class="infobar infobar-warn">Hệ thống cấp Key Free tạm thời đang bảo trì. Vui lòng quay lại sau!</div>
        <?php elseif (!$link4mReady): ?>
          <div class="infobar infobar-warn">Chưa cấu hình API Token <strong>Link4m</strong>. Quản trị viên cần thêm Token Link4m trong trang quản trị trước khi cấp link rút gọn.</div>
        <?php else: ?>
          <div class="infobar infobar-info">
            <div><strong>Quy tắc 1 Key = 1 Thiết bị (Dùng chung mọi App):</strong> Chỉ cần 1 mã Key là đăng nhập được các ứng dụng bên dưới trên thiết bị đã lưu.</div>
          </div>
        <?php endif; ?>

        <button type="button" class="btn-primary btn-shimmer" id="getKeyBtn" style="width: 100%; min-height: 50px; font-size: 1rem;" <?= (!$freeEnabled) ? 'disabled' : '' ?>>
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
      <section class="card">
        <div class="card-title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0067c0" stroke-width="2.1" aria-hidden="true">
            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
          </svg>
          Kiểm Tra Thời Hạn Key
        </div>
        <p class="card-desc">Tra cứu ngày giờ hết hạn, thời gian còn lại và trạng thái khoá thiết bị (không chiếm slot máy).</p>
        <form id="checkKeyForm" class="row-flex">
          <input type="text" id="checkKeyInput" placeholder="Nhập mã Key (VD: FREE-XXXX-XXXX)..." required>
          <button type="submit" class="btn-subtle">Kiểm Tra</button>
        </form>
        <div id="checkKeyResult" class="check-result hidden"></div>
      </section>

      <section class="card" style="display: flex; flex-direction: column; justify-content: space-between;">
        <div>
          <div class="card-title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0f7b0f" stroke-width="2.1" aria-hidden="true">
              <rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>
            </svg>
            API Key Server Công Khai
          </div>
          <p class="card-desc">Tài liệu hướng dẫn tích hợp API đầy đủ (7 ngôn ngữ), mẫu JSON kiểm tra thời gian &amp; Live API Tester dành cho mọi lập trình viên.</p>
        </div>
        <a href="api-server.php" class="btn btn-subtle" style="width: 100%;">Mở Tài Liệu API Key Server →</a>
      </section>
    </div>

    <!-- App Showcase Section (Admin-managed, Shared Key) -->
    <section id="appsShowcaseSection">
      <div class="showcase-head">
        <div>
          <h2>
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#c42b1c" stroke-width="2.1" aria-hidden="true">
              <path d="M20 12v10H4V12"/><rect x="2" y="7" width="20" height="5"/><line x1="12" y1="22" x2="12" y2="7"/>
              <path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"/><path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"/>
            </svg>
            Kho Ứng Dụng (Dùng Chung Key)
          </h2>
          <p>Chạm vào khung ảnh từng ứng dụng để xem ảnh minh hoạ, tải xuống và lấy Key ngay.</p>
        </div>
        <span class="hero-badge" style="margin:0;"><?= count($appsList) ?> ứng dụng sẵn sàng</span>
      </div>

      <div class="apps-grid" id="appsShowcaseGrid">
        <?php if (empty($appsList)): ?>
          <div class="card" style="grid-column: 1 / -1; text-align:center; color:var(--fg-muted);">
            Chưa có ứng dụng nào được hiển thị. Admin có thể thêm ứng dụng mới trong trang quản trị.
          </div>
        <?php else: ?>
          <?php foreach ($appsList as $idx => $app): ?>
            <?php
              $dlUrl = ks_validate_safe_url($app['download_url']);
              $gkUrl = ks_validate_safe_url($app['getkey_url']);
              $imgUrl = ks_validate_safe_url($app['image_url']);
            ?>
            <article class="app-card" data-app-id="<?= (int)$app['id'] ?>" style="animation-delay: <?= min(400, $idx * 70) ?>ms;" tabindex="0" role="button" aria-label="Xem chi tiết <?= $e($app['name']) ?>">
              <div class="app-thumb">
                <div class="app-badges">
                  <span class="mini-pill"><?= $e($app['platform']) ?> · v<?= $e($app['version']) ?></span>
                  <span class="mini-pill mini-pill-shared"><?= $e($app['badge'] ?: 'Dùng chung Key') ?></span>
                </div>
                <?php if ($imgUrl !== ''): ?>
                  <img src="<?= $e($imgUrl) ?>" alt="Ảnh minh hoạ <?= $e($app['name']) ?>" loading="lazy">
                <?php else: ?>
                  <div class="app-thumb-fallback">
                    <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                      <rect x="5" y="2" width="14" height="20" rx="3"/><line x1="12" y1="18" x2="12.01" y2="18"/>
                    </svg>
                    <strong><?= $e($app['name']) ?></strong>
                    <span style="font-size:0.74rem; color:var(--fg-muted);">Chạm để xem chi tiết</span>
                  </div>
                <?php endif; ?>
                <div class="app-overlay">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                  Xem ảnh &amp; Tải xuống
                </div>
              </div>
              <div class="app-body">
                <h3 class="app-name"><?= $e($app['name']) ?></h3>
                <p class="app-sub"><?= $e($app['subtitle'] !== '' ? $app['subtitle'] : mb_substr($app['description'], 0, 90)) ?></p>
                <div class="app-actions">
                  <?php if ($dlUrl !== ''): ?>
                    <a href="<?= $e($dlUrl) ?>" target="_blank" rel="noopener" class="btn btn-primary" data-stop-modal="1">Tải xuống</a>
                  <?php else: ?>
                    <button type="button" class="btn-primary" data-open-modal="<?= (int)$app['id'] ?>">Tải xuống</button>
                  <?php endif; ?>
                  <?php if ($gkUrl !== ''): ?>
                    <a href="<?= $e($gkUrl) ?>" target="_blank" rel="noopener" class="btn btn-subtle" data-stop-modal="1">Get Key</a>
                  <?php else: ?>
                    <button type="button" class="btn-subtle" data-scroll-getkey="1">Get Key</button>
                  <?php endif; ?>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>

    <div class="footer-note">
      <?= $e($siteName) ?> · Noel 2026 · Windows 11 Light Mica · 1 Key dùng chung toàn bộ App
    </div>
  </main>

  <!-- App Detail Modal -->
  <div id="appDetailModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="modalAppName">
    <div class="modal-panel">
      <div class="modal-media" id="modalMediaWrap">
        <button type="button" class="modal-close" id="closeAppModalBtn" aria-label="Đóng">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
        <img id="modalAppImg" src="" alt="" class="hidden">
        <div id="modalAppFallback" class="app-thumb-fallback hidden">
          <svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
            <rect x="5" y="2" width="14" height="20" rx="3"/><line x1="12" y1="18" x2="12.01" y2="18"/>
          </svg>
          <strong id="modalFallbackTitle"></strong>
        </div>
      </div>
      <div class="modal-content">
        <div style="display:flex; gap:7px; flex-wrap:wrap; margin-bottom:8px;">
          <span class="hero-badge" style="padding:3px 10px; font-size:0.74rem;" id="modalAppPlatform"></span>
          <span class="hero-badge hero-badge-noel" style="padding:3px 10px; font-size:0.74rem;" id="modalAppBadge"></span>
        </div>
        <h2 class="modal-title" id="modalAppName"></h2>
        <div style="color:var(--fg-muted); font-size:0.86rem; font-weight:600;" id="modalAppSub"></div>
        <div class="modal-desc" id="modalAppDesc"></div>
        <div class="infobar infobar-info" style="margin-bottom:14px;">
          <div><strong>Dùng chung Key toàn hệ thống:</strong> Chỉ cần 1 mã Key (Free 24h hoặc VIP) để kích hoạt ứng dụng trên thiết bị của bạn.</div>
        </div>
        <div class="row-flex">
          <a id="modalDownloadBtn" href="#" target="_blank" rel="noopener" class="btn btn-primary btn-shimmer" style="flex:1;">Tải Xuống Ngay</a>
          <a id="modalGetKeyBtn" href="#getkeyMainCard" class="btn btn-noel" style="flex:1;">Get Key Free <?= (int)$freeHours ?>h</a>
        </div>
      </div>
    </div>
  </div>

  <div id="toast" class="hidden" role="status" aria-live="polite"></div>

  <script>
    (() => {
      const APPS = <?= json_encode($appsList, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
      const $ = (id) => document.getElementById(id);
      let toastTimer = null;

      // Fluent Reveal pointer glow
      const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      if (!reducedMotion) {
        document.querySelectorAll('.card').forEach((card) => {
          card.addEventListener('pointermove', (e) => {
            const r = card.getBoundingClientRect();
            card.style.setProperty('--mx', (e.clientX - r.left) + 'px');
            card.style.setProperty('--my', (e.clientY - r.top) + 'px');
          });
        });
      }

      // Smooth 60fps Noel Snowfall Canvas
      const canvas = $('snowCanvas');
      const ctx = canvas.getContext('2d');
      let snowOn = !reducedMotion;
      let flakes = [];
      let rafId = null;

      function resizeSnow() {
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
        const count = Math.min(72, Math.max(28, Math.floor(window.innerWidth / 22)));
        flakes = Array.from({ length: count }, () => ({
          x: Math.random() * canvas.width,
          y: Math.random() * canvas.height,
          r: 1.4 + Math.random() * 2.8,
          vy: 0.45 + Math.random() * 1.15,
          vx: (Math.random() - 0.5) * 0.45,
          wobble: Math.random() * Math.PI * 2,
          alpha: 0.45 + Math.random() * 0.45
        }));
      }

      function drawSnow() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        if (!snowOn) { rafId = null; return; }
        for (const f of flakes) {
          f.wobble += 0.015;
          f.x += f.vx + Math.sin(f.wobble) * 0.35;
          f.y += f.vy;
          if (f.y > canvas.height + 8) { f.y = -8; f.x = Math.random() * canvas.width; }
          if (f.x > canvas.width + 8) f.x = -8;
          if (f.x < -8) f.x = canvas.width + 8;

          ctx.beginPath();
          ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
          ctx.fillStyle = `rgba(255, 255, 255, ${f.alpha})`;
          ctx.shadowColor = 'rgba(56, 189, 248, 0.35)';
          ctx.shadowBlur = 4;
          ctx.fill();
        }
        rafId = requestAnimationFrame(drawSnow);
      }

      resizeSnow();
      window.addEventListener('resize', resizeSnow);
      if (snowOn) drawSnow();
      const snowBtn = $('toggleSnowBtn');
      snowBtn.setAttribute('aria-pressed', String(snowOn));
      snowBtn.addEventListener('click', () => {
        snowOn = !snowOn;
        snowBtn.setAttribute('aria-pressed', String(snowOn));
        if (snowOn && !rafId) drawSnow();
        else if (!snowOn) ctx.clearRect(0, 0, canvas.width, canvas.height);
      });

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

      // App Detail Modal
      const modal = $('appDetailModal');
      function openAppModal(id) {
        const app = APPS.find((a) => Number(a.id) === Number(id));
        if (!app) return;
        $('modalAppName').textContent = app.name;
        $('modalAppSub').textContent = app.subtitle || '';
        $('modalAppDesc').textContent = app.description || 'Ứng dụng dùng chung License Key từ hệ thống Nexus Key Server.';
        $('modalAppPlatform').textContent = `${app.platform} · v${app.version}`;
        $('modalAppBadge').textContent = app.badge || 'Dùng chung Key';

        const img = $('modalAppImg');
        const fb = $('modalAppFallback');
        if (app.image_url) {
          img.src = app.image_url;
          img.alt = 'Ảnh minh hoạ ' + app.name;
          img.classList.remove('hidden');
          fb.classList.add('hidden');
        } else {
          img.classList.add('hidden');
          $('modalFallbackTitle').textContent = app.name;
          fb.classList.remove('hidden');
        }

        const dlBtn = $('modalDownloadBtn');
        if (app.download_url) {
          dlBtn.href = app.download_url;
          dlBtn.target = '_blank';
          dlBtn.textContent = 'Tải Xuống Ngay';
          dlBtn.style.opacity = '1';
          dlBtn.onclick = null;
        } else {
          dlBtn.href = '#';
          dlBtn.removeAttribute('target');
          dlBtn.textContent = 'Chưa gắn link tải (Admin)';
          dlBtn.style.opacity = '0.72';
          dlBtn.onclick = (ev) => { ev.preventDefault(); toast('Admin chưa cập nhật link tải cho ứng dụng này.', true); };
        }

        const gkBtn = $('modalGetKeyBtn');
        if (app.getkey_url) {
          gkBtn.href = app.getkey_url;
          gkBtn.target = '_blank';
          gkBtn.onclick = null;
        } else {
          gkBtn.href = '#getkeyMainCard';
          gkBtn.removeAttribute('target');
          gkBtn.onclick = () => closeAppModal();
        }

        modal.classList.remove('hidden');
        requestAnimationFrame(() => modal.classList.add('open'));
      }

      function closeAppModal() {
        modal.classList.remove('open');
        setTimeout(() => modal.classList.add('hidden'), 220);
      }

      $('closeAppModalBtn').addEventListener('click', closeAppModal);
      modal.addEventListener('click', (e) => { if (e.target === modal) closeAppModal(); });
      document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeAppModal(); });

      $('appsShowcaseGrid').addEventListener('click', (e) => {
        if (e.target.closest('[data-stop-modal="1"]')) return;
        if (e.target.closest('[data-scroll-getkey="1"]')) {
          $('getkeyMainCard').scrollIntoView({ behavior: 'smooth' });
          return;
        }
        const card = e.target.closest('.app-card');
        if (card) openAppModal(card.dataset.appId);
      });
      $('appsShowcaseGrid').addEventListener('keydown', (e) => {
        if (e.key !== 'Enter' && e.key !== ' ') return;
        const card = e.target.closest('.app-card');
        if (card) { e.preventDefault(); openAppModal(card.dataset.appId); }
      });
    })();
  </script>
</body>
</html>
