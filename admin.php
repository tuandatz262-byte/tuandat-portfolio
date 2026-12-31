<?php
declare(strict_types=1);
require_once __DIR__ . '/core.php';
ks_send_security_headers(true);
$siteName = ks_get_setting($ksPdo, 'site_name', 'NEXUS KEY SERVER');
$webhookUrl = ks_base_url() . '/sepay_webhook.php';
$e = fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
  <title>Admin Console — <?= $e($siteName) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg: #f1f5fb;
      --sidebar: rgba(255, 255, 255, 0.84);
      --surface: rgba(255, 255, 255, 0.86);
      --surface-solid: #ffffff;
      --border: rgba(15, 23, 42, 0.085);
      --border-strong: rgba(15, 23, 42, 0.16);
      --fg: #141923;
      --fg-muted: #526074;
      --accent: #0067c0;
      --accent-hover: #005a9e;
      --accent-soft: rgba(0, 103, 192, 0.10);
      --success: #0f7b0f;
      --success-bg: #dff6dd;
      --warn: #8a5000;
      --warn-bg: #fff4ce;
      --danger: #c42b1c;
      --danger-bg: #fde7e9;
      --shadow-card: 0 1px 3px rgba(15, 23, 42, 0.04), 0 10px 28px rgba(15, 23, 42, 0.055), inset 0 1px 0 rgba(255,255,255,0.95);
      --font-sans: 'Segoe UI Variable', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
      --font-mono: 'JetBrains Mono', ui-monospace, monospace;
      --radius: 15px;
      --ease-win: cubic-bezier(0.16, 1, 0.3, 1);
    }
    *, *::before, *::after { box-sizing: border-box; }
    html, body {
      margin: 0; padding: 0; min-height: 100vh; max-width: 100%; overflow-x: clip;
      font-family: var(--font-sans); font-size: 14px; line-height: 1.5; color: var(--fg);
      background:
        radial-gradient(640px 440px at 6% 4%, rgba(191, 219, 254, 0.58), transparent 70%),
        radial-gradient(560px 420px at 94% 8%, rgba(221, 214, 254, 0.45), transparent 68%),
        var(--bg);
      background-attachment: fixed;
    }
    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after { transition: none !important; animation: none !important; }
    }
    @keyframes fadeSlide {
      from { opacity: 0; transform: translateY(10px); }
      to   { opacity: 1; transform: translateY(0); }
    }
    :focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
    a { color: var(--accent); text-decoration: none; }
    a:hover { text-decoration: underline; }
    .hidden { display: none !important; }
    .mono { font-family: var(--font-mono); }

    /* Buttons */
    button, .btn {
      font: inherit; font-weight: 600; font-size: 0.84rem;
      min-height: 38px; padding: 0 14px; border-radius: 9px;
      border: 1px solid var(--border-strong); border-bottom-color: rgba(15, 23, 42, 0.22);
      background: rgba(255,255,255,0.92); color: var(--fg);
      cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 6px;
      box-shadow: 0 1px 2px rgba(15,23,42,0.04), inset 0 1px 0 #fff;
      transition: background 150ms var(--ease-win), box-shadow 150ms var(--ease-win), transform 120ms var(--ease-win), border-color 150ms var(--ease-win);
      text-decoration: none; white-space: nowrap;
    }
    button:hover, .btn:hover { background: #fff; border-color: rgba(0,103,192,0.34); box-shadow: 0 4px 12px rgba(15,23,42,0.07); text-decoration: none; }
    button:active, .btn:active { transform: scale(0.985); }
    button:disabled { opacity: 0.55; cursor: not-allowed; }
    .btn-primary { background: linear-gradient(180deg, #0b73d1 0%, var(--accent) 100%); color: #fff; border-color: #005a9e; box-shadow: 0 2px 8px rgba(0,103,192,0.22); }
    .btn-primary:hover { background: linear-gradient(180deg, #0067c0 0%, var(--accent-hover) 100%); color: #fff; }
    .btn-subtle { background: var(--accent-soft); border-color: rgba(0,103,192,0.22); color: var(--accent); box-shadow: none; }
    .btn-danger { background: var(--danger-bg); border-color: rgba(196,43,28,0.24); color: var(--danger); box-shadow: none; }
    .btn-warn { background: var(--warn-bg); border-color: rgba(138,80,0,0.24); color: var(--warn); box-shadow: none; }
    .btn-success { background: var(--success-bg); border-color: rgba(15,123,15,0.24); color: var(--success); box-shadow: none; }
    .btn-xs { min-height: 29px; padding: 0 9px; font-size: 0.75rem; border-radius: 7px; }

    /* Login View */
    .login-wrap { min-height: 100vh; display: grid; place-items: center; padding: 20px; }
    .login-card {
      width: 100%; max-width: 420px; padding: 28px 26px; border-radius: 18px;
      background: var(--surface); backdrop-filter: blur(26px) saturate(185%);
      border: 1px solid var(--border); box-shadow: var(--shadow-card);
      animation: fadeSlide 360ms var(--ease-win) both;
    }

    /* Enterprise Sidebar Shell */
    .shell { display: grid; grid-template-columns: 262px minmax(0, 1fr); min-height: 100vh; }
    .mobile-admin-bar { display: none; }
    .sidebar-backdrop { position: fixed; inset: 0; z-index: 50; background: rgba(15, 23, 42, 0.36); backdrop-filter: blur(4px); }

    .sidebar {
      position: sticky; top: 0; height: 100vh; overflow-y: auto;
      padding: 18px 14px; display: flex; flex-direction: column; gap: 18px;
      background: var(--sidebar);
      backdrop-filter: blur(28px) saturate(190%);
      -webkit-backdrop-filter: blur(28px) saturate(190%);
      border-right: 1px solid var(--border);
    }
    .drawer-close-btn { display: none; margin-left: auto; flex-shrink: 0; }
    .bulk-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-top: 12px; }
    .bulk-box {
      padding: 14px; border-radius: 12px;
      border: 1px solid var(--border); background: rgba(248, 250, 252, 0.9);
      display: flex; flex-direction: column; gap: 8px;
    }
    .bulk-box.vip { border-color: rgba(0, 103, 192, 0.25); background: rgba(235, 245, 255, 0.65); }
    .bulk-box.all { border-color: rgba(15, 123, 15, 0.25); background: rgba(223, 246, 221, 0.55); }
    .brand { display: flex; align-items: center; gap: 11px; padding: 4px 6px; min-width: 0; }
    .brand-icon {
      width: 38px; height: 38px; border-radius: 11px; flex-shrink: 0;
      background: linear-gradient(145deg, #0078d4, #004e8c);
      color: #fff; display: grid; place-items: center;
      box-shadow: 0 4px 14px rgba(0,103,192,0.26), inset 0 1px 0 rgba(255,255,255,0.3);
    }
    .brand-title { font-weight: 800; font-size: 0.92rem; line-height: 1.2; }
    .brand-sub { font-size: 0.72rem; color: var(--fg-muted); }

    .side-group-label {
      padding: 0 10px; margin: 4px 0 4px; font-size: 0.68rem; font-weight: 800;
      text-transform: uppercase; letter-spacing: 0.08em; color: var(--fg-muted);
    }
    .side-nav { display: flex; flex-direction: column; gap: 3px; }
    .side-item {
      position: relative; width: 100%; display: flex; align-items: center; justify-content: flex-start; gap: 9px;
      min-height: 40px; padding: 0 12px;
      background: transparent; border: 1px solid transparent; box-shadow: none;
      color: #334155; font-size: 0.85rem; font-weight: 600; border-radius: 10px;
      text-decoration: none; white-space: nowrap;
    }
    .side-item svg { flex-shrink: 0; }
    .side-item:hover { background: rgba(15,23,42,0.05); border-color: transparent; box-shadow: none; color: var(--fg); text-decoration: none; }
    .side-item.active {
      background: var(--accent-soft); color: var(--accent); font-weight: 700;
      border-color: rgba(0,103,192,0.16);
    }
    .side-item.active::before {
      content: ''; position: absolute; left: 3px; top: 10px; bottom: 10px; width: 3px;
      border-radius: 99px; background: var(--accent);
    }
    .side-badge {
      margin-left: auto; padding: 1px 7px; border-radius: 999px; font-size: 0.66rem; font-weight: 800;
      background: rgba(196,43,28,0.10); color: var(--danger);
    }
    .side-footer { margin-top: auto; display: flex; flex-direction: column; gap: 7px; padding-top: 12px; border-top: 1px solid var(--border); }

    /* Main Workspace */
    .workspace { padding: 20px 24px 60px; max-width: 1320px; width: 100%; min-width: 0; margin: 0 auto; }
    .tab-pane { min-width: 0; max-width: 100%; }
    .ws-head {
      display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap;
      margin-bottom: 18px;
    }
    .ws-title { margin: 0; font-size: 1.42rem; font-weight: 800; letter-spacing: -0.02em; }
    .ws-sub { margin: 2px 0 0; font-size: 0.84rem; color: var(--fg-muted); }

    /* KPI Grid */
    .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 12px; margin-bottom: 18px; }
    .kpi {
      min-width: 0; padding: 15px 16px; border-radius: 14px;
      background: var(--surface); backdrop-filter: blur(22px);
      border: 1px solid var(--border); box-shadow: var(--shadow-card);
    }
    .kpi-label { font-size: 0.74rem; font-weight: 700; color: var(--fg-muted); text-transform: uppercase; letter-spacing: 0.04em; }
    .kpi-val { font-size: 1.45rem; font-weight: 800; font-family: var(--font-mono); margin-top: 4px; color: var(--fg); word-break: break-word; }
    .kpi-val.accent { color: var(--accent); }
    .kpi-val.ok { color: var(--success); }
    .kpi-val.warn { color: var(--warn); }

    /* Cards & Forms */
    .card {
      min-width: 0; max-width: 100%;
      background: var(--surface); backdrop-filter: blur(24px) saturate(180%);
      border: 1px solid var(--border); border-radius: var(--radius);
      padding: 20px; margin-bottom: 16px; box-shadow: var(--shadow-card);
      animation: fadeSlide 280ms var(--ease-win) both;
    }
    .card-title { margin: 0 0 12px; font-size: 1.02rem; font-weight: 800; display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }

    .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; }
    .field { min-width: 0; }
    .field label { display: block; font-size: 0.76rem; font-weight: 700; color: #364152; margin-bottom: 5px; }
    .field input, .field select, .field textarea {
      width: 100%; min-height: 39px; padding: 8px 11px; border-radius: 9px;
      border: 1px solid var(--border-strong); background: rgba(255,255,255,0.92);
      font: inherit; font-size: 0.86rem; color: var(--fg);
    }
    .field textarea { min-height: 76px; resize: vertical; }
    .field input:focus, .field select:focus, .field textarea:focus {
      border-color: var(--accent); box-shadow: 0 0 0 3px rgba(0,103,192,0.14); outline: none;
    }

    /* Tables */
    .table-wrap { width: 100%; max-width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; border-radius: 12px; border: 1px solid var(--border); background: rgba(255,255,255,0.75); }
    table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
    th, td { text-align: left; padding: 10px 12px; border-bottom: 1px solid var(--border); vertical-align: middle; }
    th { font-size: 0.71rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: var(--fg-muted); background: rgba(241,245,251,0.85); white-space: nowrap; }
    tr:last-child td { border-bottom: none; }
    tr:hover td { background: rgba(0,103,192,0.025); }

    .pill { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 0.7rem; font-weight: 800; white-space: nowrap; }
    .pill-ok { background: var(--success-bg); color: var(--success); }
    .pill-warn { background: var(--warn-bg); color: var(--warn); }
    .pill-bad { background: var(--danger-bg); color: var(--danger); }
    .pill-blue { background: var(--accent-soft); color: var(--accent); }

    .apps-admin-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(270px, 1fr)); gap: 14px; }
    .app-adm-card {
      border-radius: 13px; overflow: hidden; background: rgba(255,255,255,0.92);
      border: 1px solid var(--border); display: flex; flex-direction: column;
    }
    .app-adm-thumb { aspect-ratio: 16/9; background: #e2e8f0; overflow: hidden; display: grid; place-items: center; color: #64748b; }
    .app-adm-thumb img { width: 100%; height: 100%; object-fit: cover; }
    .app-adm-body { padding: 13px; display: flex; flex-direction: column; gap: 6px; flex: 1; }
    .app-adm-actions { display: flex; gap: 6px; margin-top: auto; flex-wrap: wrap; }

    .webhook-box {
      display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;
      padding: 11px 14px; border-radius: 11px; background: #eef4fc;
      border: 1px solid rgba(0,103,192,0.22); margin-bottom: 14px;
    }

    .created-keys-box {
      margin-top: 14px; padding: 14px; border-radius: 12px;
      background: #f0f7ff; border: 1px solid rgba(0, 103, 192, 0.28);
      animation: fadeSlide 240ms var(--ease-win) both;
    }
    .created-keys-head {
      display: flex; align-items: center; justify-content: space-between;
      flex-wrap: wrap; gap: 8px; margin-bottom: 10px;
      font-size: 0.85rem; color: var(--fg);
    }
    .created-keys-actions { display: flex; gap: 6px; flex-wrap: wrap; }
    .created-keys-textarea {
      width: 100%; min-height: 130px; max-height: 360px;
      padding: 10px 12px; border-radius: 9px;
      border: 1px solid rgba(0, 103, 192, 0.25);
      background: rgba(255, 255, 255, 0.96);
      font-family: var(--font-mono); font-size: 0.84rem; line-height: 1.55;
      color: var(--fg); resize: vertical; white-space: pre; overflow: auto;
    }
    .created-keys-textarea:focus {
      border-color: var(--accent); box-shadow: 0 0 0 3px rgba(0, 103, 192, 0.14); outline: none;
    }

    /* Master Overview Board & Export Unused Admin Keys */
    .ov-highlight {
      display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap;
      padding: 18px 20px; border-radius: 15px; margin-bottom: 16px;
      background: linear-gradient(135deg, rgba(235, 245, 255, 0.92), rgba(223, 246, 221, 0.78));
      border: 1px solid rgba(0, 103, 192, 0.24); box-shadow: var(--shadow-card);
    }
    .overview-grid {
      display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin-bottom: 16px;
    }
    .overview-grid .card { margin-bottom: 0; }
    .stat-rows { display: flex; flex-direction: column; gap: 2px; }
    .stat-row {
      display: flex; align-items: center; justify-content: space-between; gap: 10px;
      padding: 8px 0; border-bottom: 1px dashed rgba(15, 23, 42, 0.08); font-size: 0.85rem;
    }
    .stat-row:last-child { border-bottom: none; }
    .stat-row strong { font-family: var(--font-mono); font-weight: 800; }
    .dist-list { display: flex; flex-direction: column; gap: 10px; margin-bottom: 14px; }
    .dist-bar-head { display: flex; justify-content: space-between; gap: 8px; font-size: 0.8rem; margin-bottom: 4px; }
    .dist-bar-track { height: 9px; border-radius: 999px; background: rgba(15, 23, 42, 0.07); overflow: hidden; }
    .dist-bar-fill { height: 100%; border-radius: 999px; transition: width 360ms var(--ease-win); min-width: 2px; }
    .dist-bar-fill.admin-unused { background: linear-gradient(90deg, #0f7b0f, #22c55e); }
    .dist-bar-fill.admin-used { background: linear-gradient(90deg, #0067c0, #38bdf8); }
    .dist-bar-fill.web-buy { background: linear-gradient(90deg, #7c3aed, #a78bfa); }
    .dist-bar-fill.link4m { background: linear-gradient(90deg, #d97706, #fbbf24); }

    .mini-chart {
      display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 10px;
      align-items: end; height: 165px; padding: 14px 8px 4px;
      border-radius: 12px; background: rgba(248, 250, 252, 0.9); border: 1px solid var(--border);
    }
    .mini-bar-col { display: flex; flex-direction: column; align-items: center; gap: 5px; height: 100%; justify-content: flex-end; min-width: 0; }
    .mini-bar-val { font-size: 0.68rem; font-weight: 700; font-family: var(--font-mono); color: var(--fg-muted); white-space: nowrap; }
    .mini-bar-wrap { width: 100%; max-width: 44px; flex: 1; display: flex; align-items: flex-end; }
    @keyframes barGrow {
      from { transform: scaleY(0); }
      to   { transform: scaleY(1); }
    }
    @keyframes fxRipple {
      to { transform: scale(2.8); opacity: 0; }
    }
    @keyframes toastIn {
      from { opacity: 0; transform: translateY(12px) scale(0.96); }
      to   { opacity: 1; transform: translateY(0) scale(1); }
    }
    @keyframes toastBar {
      from { transform: scaleX(1); }
      to   { transform: scaleX(0); }
    }
    .mini-bar {
      width: 100%; min-height: 6px; border-radius: 8px 8px 4px 4px;
      background: linear-gradient(180deg, #0b73d1 0%, #005a9e 100%);
      transform-origin: bottom center;
      transition: height 320ms var(--ease-win);
      animation: barGrow 520ms var(--ease-win) both;
    }
    .mini-bar-label { font-size: 0.72rem; font-weight: 700; color: var(--fg-muted); font-family: var(--font-mono); }
    .mini-bar-sub { font-size: 0.66rem; color: var(--accent); font-weight: 700; white-space: nowrap; }

    .kpi, .ov-highlight, .bulk-box, .app-adm-card {
      transition: transform 200ms var(--ease-win), box-shadow 200ms var(--ease-win), border-color 200ms var(--ease-win);
    }
    .kpi:hover, .ov-highlight:hover, .bulk-box:hover, .app-adm-card:hover {
      transform: translateY(-3px);
      border-color: rgba(0, 103, 192, 0.28);
      box-shadow: 0 10px 26px rgba(15, 23, 42, 0.08), inset 0 1px 0 #fff;
    }
    .btn, button:not(.side-item) { position: relative; overflow: hidden; }
    .fx-ripple {
      position: absolute; border-radius: 50%; transform: scale(0);
      background: currentColor; opacity: 0.20; pointer-events: none;
      animation: fxRipple 480ms cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }

    .export-box {
      border: 1px solid rgba(15, 123, 15, 0.25);
      background: linear-gradient(160deg, rgba(255, 255, 255, 0.92), rgba(223, 246, 221, 0.35));
    }
    .export-filter-row {
      display: grid; grid-template-columns: repeat(auto-fit, minmax(165px, 1fr)); gap: 10px;
      align-items: end; margin-bottom: 12px;
    }

    #toast {
      position: fixed; bottom: 20px; right: 20px; z-index: 95;
      padding: 11px 16px; border-radius: 11px; max-width: min(92vw, 380px);
      background: rgba(255,255,255,0.96); backdrop-filter: blur(20px);
      border: 1px solid rgba(15,123,15,0.28); color: var(--success);
      font-size: 0.84rem; font-weight: 700; box-shadow: 0 12px 28px rgba(15,23,42,0.14);
      overflow: hidden;
    }
    #toast.err { border-color: rgba(196,43,28,0.3); color: var(--danger); }
    #toast.toast-anim { animation: toastIn 240ms var(--ease-win) both; }
    #toast::after {
      content: ''; position: absolute; left: 0; right: 0; bottom: 0; height: 3px;
      background: currentColor; opacity: 0.35; transform-origin: left center; transform: scaleX(0);
    }
    #toast.toast-anim::after { animation: toastBar 3.2s linear forwards; }

    /* Mobile & Tablet Responsive Overrides (placed last so cascade always wins) */
    @media (max-width: 960px) {
      body.drawer-open { overflow: hidden; }
      .shell { display: block; width: 100%; max-width: 100vw; overflow-x: clip; }
      .mobile-admin-bar {
        display: flex; align-items: center; justify-content: space-between; gap: 8px;
        position: sticky; top: 0; z-index: 40; padding: 10px 12px;
        background: rgba(255,255,255,0.92); backdrop-filter: blur(24px);
        -webkit-backdrop-filter: blur(24px);
        border-bottom: 1px solid var(--border);
      }
      .mobile-admin-bar strong { font-size: 0.88rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
      .sidebar {
        position: fixed; top: 0; left: 0; bottom: 0;
        width: min(82vw, 290px); height: 100dvh; max-height: 100dvh; z-index: 60;
        padding: 16px 14px max(18px, env(safe-area-inset-bottom));
        transform: translateX(-105%); transition: transform 240ms var(--ease-win);
        box-shadow: 0 24px 60px rgba(15,23,42,0.24);
      }
      .sidebar.open { transform: translateX(0); }
      .drawer-close-btn { display: inline-flex; width: 32px; min-height: 32px; padding: 0; }
      .workspace { padding: 14px 12px 54px; max-width: 100%; }
      .ws-head { flex-direction: column; align-items: stretch; gap: 10px; margin-bottom: 14px; }
      .ws-title { font-size: 1.2rem; }
      .ws-head > div:last-child { display: flex; gap: 8px; }
      .ws-head > div:last-child .btn { flex: 1; }
      .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 9px; margin-bottom: 14px; }
      .kpi { padding: 12px; }
      .kpi-val { font-size: 1.15rem; }
      .card { padding: 15px 13px; border-radius: 14px; margin-bottom: 13px; }
      .card-title { font-size: 0.96rem; }
      .field input, .field select, .field textarea, #searchKeyInput { font-size: 16px; min-height: 42px; }
      .created-keys-textarea { font-size: 15px; }
      .overview-grid { grid-template-columns: 1fr; }
      .mini-chart { gap: 5px; height: 150px; padding: 12px 4px 4px; }
      .mini-bar-val, .mini-bar-sub { font-size: 0.61rem; }
      #searchKeyInput, #filterKeySource { width: 100% !important; min-width: 0 !important; }
      #toast { top: 62px; bottom: auto; left: 50%; right: auto; transform: translateX(-50%); text-align: center; }
    }
    @media (max-width: 680px) {
      .bulk-grid, .form-grid, .apps-admin-grid, .export-filter-row { grid-template-columns: 1fr; }
      .created-keys-actions { width: 100%; }
      .created-keys-actions .btn { flex: 1; }
      .webhook-box { flex-direction: column; align-items: flex-start; }
      .webhook-box .mono { word-break: break-all; }
      /* Stacked Native Mobile Cards for Admin Tables */
      .table-wrap { border: none; background: transparent; overflow-x: visible; border-radius: 0; }
      table.mobile-cards, table.mobile-cards tbody, table.mobile-cards tr, table.mobile-cards td { display: block; width: 100%; }
      table.mobile-cards thead { display: none; }
      table.mobile-cards tr {
        background: rgba(255,255,255,0.92); border: 1px solid var(--border);
        border-radius: 13px; padding: 10px 13px; margin-bottom: 10px;
        box-shadow: 0 2px 10px rgba(15,23,42,0.045);
      }
      table.mobile-cards td {
        display: flex; align-items: center; justify-content: space-between; gap: 10px;
        padding: 6px 0; border-bottom: 1px solid rgba(15,23,42,0.055);
        text-align: right; white-space: normal !important; word-break: break-word; font-size: 0.83rem;
      }
      table.mobile-cards td::before {
        content: attr(data-label); font-size: 0.7rem; font-weight: 800; color: var(--fg-muted);
        text-transform: uppercase; letter-spacing: 0.03em; text-align: left; flex-shrink: 0;
      }
      table.mobile-cards td:last-child {
        border-bottom: none; padding-top: 10px; justify-content: flex-start; flex-wrap: wrap; gap: 6px;
      }
      table.mobile-cards td.actions-cell::before { width: 100%; margin-bottom: 2px; }
      table.mobile-cards td[colspan] { justify-content: center; text-align: center; padding: 14px 4px; }
      table.mobile-cards td[colspan]::before { display: none; }
      table.mobile-cards .btn-xs { min-height: 34px; padding: 0 11px; font-size: 0.78rem; }
    }
  </style>
</head>
<body>
  <!-- LOGIN PANEL -->
  <section id="loginPanel" class="login-wrap">
    <div class="login-card">
      <div class="brand" style="justify-content:center; margin-bottom:16px;">
        <div class="brand-icon" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
        </div>
        <div>
          <div class="brand-title"><?= $e($siteName) ?></div>
          <div class="brand-sub">Quản trị viên (Enterprise Console)</div>
        </div>
      </div>
      <div id="loginError" class="hidden" style="padding:10px 12px;border-radius:9px;background:var(--danger-bg);color:var(--danger);font-size:0.82rem;font-weight:700;margin-bottom:12px;"></div>
      <form id="loginForm">
        <div class="field" style="margin-bottom:14px;">
          <label for="adminPassword">Mật khẩu Quản trị</label>
          <input id="adminPassword" type="password" required placeholder="Nhập mật khẩu Admin" autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Đăng nhập Admin</button>
      </form>
      <div style="text-align:center;margin-top:14px;font-size:0.8rem;">
        <a href="index.php">← Quay về trang chủ</a>
      </div>
    </div>
  </section>

  <!-- ADMIN APP SHELL -->
  <div id="adminApp" class="shell hidden">
    <div class="mobile-admin-bar">
      <button type="button" id="adminMenuToggle" class="btn btn-xs" aria-label="Mở menu quản trị">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        Menu
      </button>
      <strong style="font-size:0.9rem;"><?= $e($siteName) ?></strong>
      <button type="button" id="mobileRefreshBtn" class="btn btn-xs">Làm mới</button>
    </div>
    <div id="sidebarBackdrop" class="sidebar-backdrop hidden"></div>
    <aside class="sidebar" id="adminSidebar">
      <div class="brand">
        <div class="brand-icon" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
        </div>
        <div>
          <div class="brand-title"><?= $e($siteName) ?></div>
          <div class="brand-sub">Admin Console v3</div>
        </div>
        <button type="button" id="adminDrawerClose" class="btn btn-xs drawer-close-btn" aria-label="Đóng menu">✕</button>
      </div>

      <div>
        <div class="side-group-label">Điều hành</div>
        <nav class="side-nav" aria-label="Menu quản trị">
          <button type="button" class="side-item active" data-tab="tabOverview">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
            Bản dữ liệu tổng
          </button>
          <button type="button" class="side-item" data-tab="tabKeys">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="7.5" cy="15.5" r="5.5"/><path d="M21 2l-9.6 9.6"/><path d="M15.5 7.5l3 3"/></svg>
            Quản lý &amp; Xuất Key
          </button>
          <button type="button" class="side-item" data-tab="tabPackages">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
            Gói Key &amp; Giá bán
          </button>
          <button type="button" class="side-item" data-tab="tabFinance">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
            Thành viên &amp; SePay
          </button>
          <button type="button" class="side-item" data-tab="tabApps">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
            Quản Lý App
          </button>
        </nav>
      </div>

      <div>
        <div class="side-group-label">Nội bộ (Chỉ Admin)</div>
        <nav class="side-nav">
          <button type="button" class="side-item" data-tab="tabDylib">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Dylib Key iOS
            <span class="side-badge">Admin</span>
          </button>
          <a class="side-item" href="api-server.php">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
            API Key Server
            <span class="side-badge">Admin</span>
          </a>
          <button type="button" class="side-item" data-tab="tabSettings">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
            Cấu hình &amp; SePay
          </button>
          <button type="button" class="side-item" data-tab="tabLogs">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            Nhật ký xác thực
          </button>
        </nav>
      </div>

      <div class="side-footer">
        <a href="index.php" class="btn btn-subtle" style="width:100%;">← Xem trang chủ</a>
        <button type="button" id="logoutBtn" class="btn btn-danger" style="width:100%;">Đăng xuất</button>
      </div>
    </aside>

    <main class="workspace">
      <div class="ws-head">
        <div>
          <h1 class="ws-title" id="wsTitle">Bản Dữ Liệu Tổng Hệ Thống</h1>
          <p class="ws-sub">Chính sách: <strong>1 Key = 1 Thiết bị</strong> · Tự động xoá Key Free &amp; VIP hết hạn quá <strong id="autoPurgeBadge">1</strong> ngày.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <button type="button" id="refreshBtn" class="btn">Làm mới dữ liệu</button>
          <button type="button" id="purgeExpiredBtn" class="btn btn-warn">Xoá Key hết hạn</button>
        </div>
      </div>

      <!-- KPI Strip -->
      <section class="kpi-grid">
        <div class="kpi"><div class="kpi-label">Key đang hoạt động</div><div class="kpi-val ok" id="kpiActiveKeys">0</div></div>
        <div class="kpi"><div class="kpi-label">Admin tạo chưa dùng</div><div class="kpi-val accent" id="kpiAdminUnused">0</div></div>
        <div class="kpi"><div class="kpi-label">Tổng Key trên DB</div><div class="kpi-val" id="kpiTotalKeys">0</div></div>
        <div class="kpi"><div class="kpi-label">Thành viên</div><div class="kpi-val" id="kpiTotalUsers">0</div></div>
        <div class="kpi"><div class="kpi-label">Doanh thu SePay</div><div class="kpi-val ok" id="kpiRevenue">0đ</div></div>
        <div class="kpi"><div class="kpi-label">Key / App đã bán</div><div class="kpi-val accent" id="kpiPurchases">0</div></div>
      </section>

      <!-- TAB 0: MASTER OVERVIEW BOARD -->
      <section id="tabOverview" class="tab-pane">
        <div class="ov-highlight">
          <div>
            <div style="font-size:0.74rem;font-weight:800;text-transform:uppercase;letter-spacing:0.05em;color:var(--accent);">Kho Key tự tạo sẵn sàng phát / bán lẻ</div>
            <div style="font-size:1.05rem;font-weight:800;margin-top:2px;">
              Hiện có <span class="mono" style="color:var(--success);font-size:1.25rem;" id="ovAdminUnusedHighlight">0</span> Key chưa sử dụng do Admin tự tạo
              <span style="font-size:0.8rem;font-weight:600;color:var(--fg-muted);">(không tính Key Web bán VIP &amp; Link4m Free)</span>
            </div>
          </div>
          <button type="button" id="jumpExportUnusedBtn" class="btn btn-primary">Xuất danh sách Key Admin chưa dùng →</button>
        </div>

        <div class="overview-grid">
          <div class="card">
            <h2 class="card-title">Phân bổ Nguồn &amp; Trạng thái Key</h2>
            <div class="dist-list" id="ovKeyDistBars"></div>
            <div class="stat-rows" id="ovKeyStatsRows"></div>
          </div>

          <div class="card">
            <h2 class="card-title">Tổng hợp Doanh thu &amp; Ví Thành viên</h2>
            <div class="stat-rows" id="ovRevenueRows"></div>
          </div>
        </div>

        <div class="card">
          <h2 class="card-title">
            <span>Biểu đồ hoạt động 7 ngày gần nhất (Giờ VN)</span>
            <span class="pill pill-blue">Doanh thu SePay &amp; Key tạo mới</span>
          </h2>
          <div class="mini-chart" id="overview7dChart"></div>
        </div>

        <div class="overview-grid">
          <div class="card">
            <h2 class="card-title">Top Gói Key &amp; App bán chạy</h2>
            <div style="font-size:0.76rem;font-weight:800;color:var(--fg-muted);text-transform:uppercase;margin-bottom:6px;">Gói Key VIP</div>
            <div class="table-wrap" style="margin-bottom:12px;">
              <table class="mobile-cards">
                <thead><tr><th>Gói Key</th><th>Số lượt</th><th>Doanh thu</th></tr></thead>
                <tbody id="ovTopPackagesBody"></tbody>
              </table>
            </div>
            <div style="font-size:0.76rem;font-weight:800;color:var(--fg-muted);text-transform:uppercase;margin-bottom:6px;">Ứng dụng bán riêng</div>
            <div class="table-wrap">
              <table class="mobile-cards">
                <thead><tr><th>Ứng dụng</th><th>Số lượt</th><th>Doanh thu</th></tr></thead>
                <tbody id="ovTopAppsBody"></tbody>
              </table>
            </div>
          </div>

          <div class="card">
            <h2 class="card-title">Sức khoẻ Hệ thống &amp; Bảo mật 24h</h2>
            <div class="stat-rows" id="ovSystemRows"></div>
          </div>
        </div>
      </section>

      <!-- TAB 1: KEYS -->
      <section id="tabKeys" class="tab-pane hidden">
        <div class="card export-box" id="exportUnusedKeysCard">
          <h2 class="card-title">
            <span>Xuất danh sách Key chưa sử dụng (Chỉ Admin tự tạo)</span>
            <span class="pill pill-ok">Đã loại trừ Key Web bán &amp; Link4m Free</span>
          </h2>
          <p style="margin:0 0 12px;font-size:0.83rem;color:var(--fg-muted);">
            Chỉ lấy các mã Key <strong>do Admin tự tạo</strong>, còn hạn/chờ kích hoạt, chưa khoá, chưa gắn thiết bị và <code>verify_count = 0</code>. Tuyệt đối <strong>không bao gồm</strong> Key khách mua trên web hay Key Free từ Link4m.
          </p>
          <div class="export-filter-row">
            <div class="field">
              <label for="exportKeyType">Loại Key</label>
              <select id="exportKeyType">
                <option value="all">Tất cả (VIP + Free Admin tạo)</option>
                <option value="vip">Chỉ Key VIP</option>
                <option value="free">Chỉ Key Free Admin tạo</option>
              </select>
            </div>
            <div class="field">
              <label for="exportDurFilter">Kiểu thời hạn</label>
              <select id="exportDurFilter">
                <option value="all">Mọi thời hạn</option>
                <option value="pending">Chờ kích hoạt lần đầu</option>
                <option value="timed">Đang tính hạn sẵn</option>
                <option value="lifetime">Vĩnh viễn</option>
              </select>
            </div>
            <div class="field">
              <label for="exportSearchInput">Lọc Prefix / Ghi chú</label>
              <input id="exportSearchInput" type="search" placeholder="Ví dụ: VIP- hoặc tên lô">
            </div>
            <button type="button" id="loadUnusedKeysBtn" class="btn btn-primary" style="min-height:39px;">Tải / Lọc Key chưa dùng</button>
          </div>
          <div class="created-keys-head">
            <span>Tìm thấy <strong id="exportUnusedCount">0</strong> Key chưa dùng do Admin tự tạo</span>
            <div class="created-keys-actions">
              <button type="button" id="copyUnusedKeysBtn" class="btn btn-primary btn-xs">Copy toàn bộ (mỗi dòng 1 Key)</button>
              <button type="button" id="downloadUnusedTxtBtn" class="btn btn-subtle btn-xs">Tải .txt</button>
              <button type="button" id="downloadUnusedCsvBtn" class="btn btn-success btn-xs">Tải .csv chi tiết</button>
            </div>
          </div>
          <textarea id="exportUnusedOutput" class="created-keys-textarea" readonly spellcheck="false" rows="7" placeholder="Bấm 'Tải / Lọc Key chưa dùng' để xuất danh sách..."></textarea>
        </div>

        <div class="card" id="bulkExtendCard">
          <h2 class="card-title">
            <span>Cộng ngày hàng loạt cho Key</span>
            <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
              <input id="bulkExtendDays" type="number" min="1" max="3650" value="1" style="width:74px;min-height:33px;padding:0 9px;border-radius:8px;border:1px solid var(--border-strong);font:inherit;font-weight:700;text-align:center;">
              <span style="font-size:0.8rem;color:var(--fg-muted);">ngày</span>
              <button type="button" class="btn btn-xs bulk-preset" data-days="1">+1</button>
              <button type="button" class="btn btn-xs bulk-preset" data-days="3">+3</button>
              <button type="button" class="btn btn-xs bulk-preset" data-days="7">+7</button>
              <button type="button" class="btn btn-xs bulk-preset" data-days="30">+30</button>
            </div>
          </h2>
          <div class="bulk-grid">
            <div class="bulk-box vip">
              <strong style="color:var(--accent);">Mục 1: Chỉ Key VIP / Key mua</strong>
              <span style="font-size:0.79rem;color:var(--fg-muted);">Cộng thêm ngày cho tất cả Key VIP &amp; Key mua còn hạn (hoặc chờ kích hoạt). Không ảnh hưởng Key Free, Key đã khoá hoặc Vĩnh viễn.</span>
              <button type="button" id="bulkExtendVipBtn" class="btn btn-primary" style="margin-top:auto;">+ Cộng ngày cho Key VIP / Key mua</button>
            </div>
            <div class="bulk-box all">
              <strong style="color:var(--success);">Mục 2: All Key (VIP + Free còn hạn)</strong>
              <span style="font-size:0.79rem;color:var(--fg-muted);">Cộng ngày cho cả Key VIP / Key mua <strong>và Key Free đang còn hạn</strong>. Key Free đã hết hạn sẽ tự động bỏ qua.</span>
              <button type="button" id="bulkExtendAllBtn" class="btn btn-success" style="margin-top:auto;">+ Cộng ngày cho All Key còn hạn</button>
            </div>
          </div>
        </div>

        <div class="card">
          <h2 class="card-title">Tạo nhanh License Key (1 Key = 1 Thiết bị)</h2>
          <form id="createKeyForm">
            <div class="form-grid">
              <div class="field">
                <label for="newKeyType">Loại Key</label>
                <select id="newKeyType"><option value="vip">VIP</option><option value="free">Free</option></select>
              </div>
              <div class="field">
                <label for="newKeyPrefix">Tiền tố (Prefix)</label>
                <input id="newKeyPrefix" type="text" value="VIP" maxlength="12">
              </div>
              <div class="field">
                <label for="newKeyHours">Thời hạn (giờ, 0 = Vĩnh viễn)</label>
                <input id="newKeyHours" type="number" min="0" value="24">
              </div>
              <div class="field">
                <label for="newKeyQty">Số lượng tạo (tối đa 500)</label>
                <input id="newKeyQty" type="number" min="1" max="500" value="1">
              </div>
              <div class="field">
                <label for="newKeyCustom">Mã tuỳ chỉnh (tuỳ chọn)</label>
                <input id="newKeyCustom" type="text" placeholder="Để trống để sinh ngẫu nhiên">
              </div>
              <div class="field">
                <label for="newKeyNote">Ghi chú</label>
                <input id="newKeyNote" type="text" placeholder="Tên khách / đơn hàng">
              </div>
            </div>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:12px;">
              <label style="display:flex;align-items:center;gap:7px;font-size:0.82rem;cursor:pointer;">
                <input id="newKeyFirstUse" type="checkbox"> Bắt đầu đếm giờ khi kích hoạt lần đầu
              </label>
              <button type="submit" id="createKeySubmitBtn" class="btn btn-primary">+ Tạo License Key</button>
            </div>
          </form>
          <div id="createdKeysBox" class="created-keys-box hidden">
            <div class="created-keys-head">
              <span>Đã tạo <strong id="createdKeysCount">0</strong> Key (mỗi dòng 1 Key)</span>
              <div class="created-keys-actions">
                <button type="button" id="copyAllCreatedKeysBtn" class="btn btn-primary btn-xs">Copy tất cả</button>
                <button type="button" id="downloadCreatedKeysBtn" class="btn btn-subtle btn-xs">Tải .txt</button>
                <button type="button" id="closeCreatedKeysBtn" class="btn btn-xs">Ẩn</button>
              </div>
            </div>
            <textarea id="createdKeysOutput" class="created-keys-textarea" readonly spellcheck="false" rows="6" aria-label="Danh sách Key vừa tạo, mỗi dòng 1 Key"></textarea>
          </div>
        </div>

        <div class="card">
          <div class="card-title">
            <span>Danh sách Key</span>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;max-width:100%;">
              <select id="filterKeySource" style="min-height:34px;padding:0 10px;border-radius:8px;border:1px solid var(--border-strong);font:inherit;font-size:0.82rem;">
                <option value="all">Tất cả nguồn</option>
                <option value="admin">Chỉ Admin tạo</option>
                <option value="purchase">Web bán VIP</option>
                <option value="link4m">Link4m Free</option>
              </select>
              <input id="searchKeyInput" type="search" placeholder="Tìm mã Key hoặc ghi chú..." style="min-height:34px;padding:0 11px;border-radius:8px;border:1px solid var(--border-strong);font:inherit;font-size:0.82rem;min-width:200px;">
              <button type="button" id="copyFilteredKeysBtn" class="btn btn-subtle btn-xs">Copy DS đang lọc</button>
            </div>
          </div>
          <div class="table-wrap">
            <table class="mobile-cards">
              <thead><tr><th>Mã Key</th><th>Nguồn</th><th>Loại</th><th>Trạng thái</th><th>Thiết bị (1/1)</th><th>Hết hạn (VN)</th><th>Ghi chú</th><th>Thao tác</th></tr></thead>
              <tbody id="keysTableBody"><tr><td colspan="8" style="text-align:center;color:var(--fg-muted);">Đang tải...</td></tr></tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- TAB 2: PACKAGES -->
      <section id="tabPackages" class="tab-pane hidden">
        <div class="card">
          <h2 class="card-title">
            <span id="pkgFormHeading">Thêm / Sửa gói Key bán tự động</span>
            <button type="button" class="btn btn-xs" id="pkgResetBtn">Tạo mới</button>
          </h2>
          <form id="packageForm">
            <input type="hidden" id="pkgId" value="0">
            <div class="form-grid">
              <div class="field"><label for="pkgName">Tên gói *</label><input id="pkgName" type="text" required placeholder="Key VIP 7 Ngày"></div>
              <div class="field"><label for="pkgSubtitle">Mô tả ngắn</label><input id="pkgSubtitle" type="text" placeholder="Dùng chung mọi App"></div>
              <div class="field"><label for="pkgPrice">Giá bán (VNĐ)</label><input id="pkgPrice" type="number" min="0" value="45000"></div>
              <div class="field"><label for="pkgHours">Thời hạn (giờ, 0 = Vĩnh viễn)</label><input id="pkgHours" type="number" min="0" value="168"></div>
              <div class="field"><label for="pkgPrefix">Tiền tố Key</label><input id="pkgPrefix" type="text" value="VIP" maxlength="12"></div>
              <div class="field"><label for="pkgBadge">Nhãn nổi bật</label><input id="pkgBadge" type="text" placeholder="Phổ biến / Tết 2027"></div>
              <div class="field"><label for="pkgSort">Thứ tự</label><input id="pkgSort" type="number" value="0"></div>
              <div class="field" style="display:flex;align-items:flex-end;gap:14px;padding-bottom:8px;">
                <label style="display:flex;align-items:center;gap:6px;margin:0;cursor:pointer;"><input id="pkgHighlight" type="checkbox"> Nổi bật</label>
                <label style="display:flex;align-items:center;gap:6px;margin:0;cursor:pointer;"><input id="pkgActive" type="checkbox" checked> Đang bán</label>
              </div>
            </div>
            <div style="margin-top:12px;text-align:right;">
              <button type="submit" class="btn btn-primary">Lưu gói Key</button>
            </div>
          </form>
        </div>

        <div class="card">
          <h2 class="card-title">Danh sách gói Key đang cấu hình</h2>
          <div class="table-wrap">
            <table class="mobile-cards">
              <thead><tr><th>Tên gói</th><th>Giá bán</th><th>Thời hạn</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
              <tbody id="packagesAdminList"></tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- TAB 3: FINANCE (USERS + SEPAY ORDERS + WEBHOOK LOGS) -->
      <section id="tabFinance" class="tab-pane hidden">
        <div class="card">
          <h2 class="card-title">Danh sách Thành viên (Gmail)</h2>
          <div class="table-wrap">
            <table class="mobile-cards">
              <thead><tr><th>ID</th><th>Gmail</th><th>Tên hiển thị</th><th>Số dư</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
              <tbody id="usersTableBody"></tbody>
            </table>
          </div>
        </div>

        <div class="card">
          <h2 class="card-title">Đơn nạp tiền SePay</h2>
          <div class="table-wrap">
            <table class="mobile-cards">
              <thead><tr><th>Mã đơn</th><th>Gmail</th><th>Cần nạp</th><th>Đã nhận</th><th>Trạng thái</th><th>Cổng/Ghi chú</th><th>Thao tác</th></tr></thead>
              <tbody id="topupsTableBody"></tbody>
            </table>
          </div>
        </div>

        <div class="card">
          <h2 class="card-title">Nhật ký Webhook SePay</h2>
          <div class="table-wrap">
            <table class="mobile-cards">
              <thead><tr><th>TX ID</th><th>Ngân hàng</th><th>Số tiền</th><th>Nội dung CK</th><th>Khớp đơn</th><th>Trạng thái</th></tr></thead>
              <tbody id="sepayLogsTableBody"></tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- TAB 4: APPS MANAGER -->
      <section id="tabApps" class="tab-pane hidden">
        <div class="card">
          <h2 class="card-title">
            <span id="appFormHeading">Thêm / Sửa Ứng Dụng (Dùng chung Key)</span>
            <button type="button" class="btn btn-xs" id="appResetBtn">Tạo mới</button>
          </h2>
          <form id="appForm">
            <input type="hidden" id="appId" value="0">
            <div class="form-grid">
              <div class="field"><label for="appName">Tên ứng dụng *</label><input id="appName" type="text" required placeholder="Nexus Patch iOS"></div>
              <div class="field"><label for="appSubtitle">Phụ đề</label><input id="appSubtitle" type="text" placeholder="Nhẹ mượt · Dùng chung Key"></div>
              <div class="field"><label for="appPlatform">Nền tảng</label><input id="appPlatform" type="text" value="iOS · IPA"></div>
              <div class="field"><label for="appVersion">Phiên bản</label><input id="appVersion" type="text" value="1.0"></div>
              <div class="field"><label for="appBadge">Nhãn góc ảnh</label><input id="appBadge" type="text" value="Dùng chung Key"></div>
              <div class="field"><label for="appSortOrder">Thứ tự</label><input id="appSortOrder" type="number" value="0"></div>
              <div class="field">
                <label for="appMode">Chế độ mở khoá App</label>
                <select id="appMode">
                  <option value="key">Dùng chung Key (Tải xuống + Lấy Key)</option>
                  <option value="buy">Bán App (Chỉ 1 nút Mua → Mở khoá tải xuống)</option>
                </select>
              </div>
              <div class="field" id="appPriceField">
                <label for="appPriceVnd">Giá bán App (VNĐ — khi chọn Bán App)</label>
                <input id="appPriceVnd" type="number" min="0" step="1000" value="0">
              </div>
              <div class="field"><label for="appDownloadUrl">Link tải ứng dụng</label><input id="appDownloadUrl" type="url" placeholder="https://..."></div>
              <div class="field"><label for="appGetkeyUrl">Link GetKey (trống = #getkey)</label><input id="appGetkeyUrl" type="text" placeholder="#getkey hoặc https://..."></div>
              <div class="field">
                <label for="appImageUrl">Link ảnh minh hoạ</label>
                <input id="appImageUrl" type="text" placeholder="media.php?f=... hoặc https://...">
              </div>
              <div class="field">
                <label for="appImageFile">Hoặc tải ảnh trực tiếp (PNG/JPG/WEBP/GIF ≤ 5MB)</label>
                <input id="appImageFile" type="file" accept="image/png,image/jpeg,image/webp,image/gif">
              </div>
            </div>
            <div class="field" style="margin-top:10px;">
              <label for="appDescription">Mô tả chi tiết</label>
              <textarea id="appDescription" placeholder="Nhập hướng dẫn hoặc mô tả tính năng..."></textarea>
            </div>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:12px;">
              <label style="display:flex;align-items:center;gap:6px;cursor:pointer;"><input id="appIsActive" type="checkbox" checked> Hiển thị công khai</label>
              <div style="display:flex;gap:8px;align-items:center;">
                <img id="appImagePreview" src="" alt="" class="hidden" style="width:74px;height:42px;object-fit:cover;border-radius:7px;border:1px solid var(--border-strong);">
                <button type="submit" class="btn btn-primary">Lưu ứng dụng</button>
              </div>
            </div>
          </form>
        </div>

        <div class="card">
          <h2 class="card-title">Danh sách Ứng Dụng hiện có</h2>
          <div class="apps-admin-grid" id="appsAdminList"></div>
        </div>
      </section>

      <!-- TAB 5: ADMIN-ONLY DYLIB -->
      <section id="tabDylib" class="tab-pane hidden">
        <div class="card">
          <h2 class="card-title">
            <span>Tải Dylib Key iOS (Chỉ dành cho Admin)</span>
            <span class="pill pill-bad">Đã ẩn khỏi khách</span>
          </h2>
          <p style="margin:0 0 14px;color:var(--fg-muted);font-size:0.88rem;">Endpoint <code>download.php</code> đã được khoá bằng xác thực Admin. Chỉ bạn sau khi đăng nhập mới có thể tải thư viện <code>NexusKeyAuth.dylib</code> và mã nguồn.</p>
          <div class="kpi-grid" style="margin-bottom:14px;">
            <div class="kpi"><div class="kpi-label">Dung lượng</div><div class="kpi-val accent" id="dylibSizeMeta">—</div></div>
            <div class="kpi"><div class="kpi-label">Kiến trúc</div><div class="kpi-val">arm64</div></div>
            <div class="kpi"><div class="kpi-label">Build gần nhất</div><div class="kpi-val" style="font-size:0.95rem;" id="dylibBuiltMeta">—</div></div>
            <div class="kpi"><div class="kpi-label">SHA-256</div><div class="kpi-val" style="font-size:0.82rem;" id="dylibShaMeta">—</div></div>
          </div>
          <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <button type="button" id="adminDownloadDylibBtn" class="btn btn-primary">Tải NexusKeyAuth.dylib</button>
            <button type="button" id="adminDownloadSourceBtn" class="btn btn-subtle">Tải Mã Nguồn (.zip)</button>
            <a href="api-server.php" class="btn">Mở API Key Server (Admin)</a>
          </div>
        </div>
      </section>

      <!-- TAB 6: SETTINGS (LINK4M + SEPAY + SYSTEM) -->
      <section id="tabSettings" class="tab-pane hidden">
        <form id="settingsForm">
          <div class="card">
            <h2 class="card-title">Cấu hình Nạp tiền tự động SePay (Webhook &amp; Cron1s)</h2>
            <div class="webhook-box">
              <div>
                <div style="font-size:0.72rem;font-weight:800;color:var(--accent);text-transform:uppercase;">Webhook URL dán vào SePay Dashboard</div>
                <div class="mono" style="font-size:0.86rem;font-weight:700;" id="webhookUrlText"><?= $e($webhookUrl) ?></div>
                <div style="font-size:0.76rem;color:var(--fg-muted);">Kiểu xác thực: <strong>API Key</strong> (Header <code>Authorization: Apikey &lt;SEPAY_API_KEY&gt;</code>)</div>
              </div>
              <button type="button" class="btn btn-primary btn-xs" id="copyWebhookBtn">Copy URL</button>
            </div>
            <div class="webhook-box" id="cronBox" style="background:#eefaf0;border-color:rgba(15,123,15,0.28);">
              <div style="min-width:0;flex:1;">
                <div style="font-size:0.72rem;font-weight:800;color:var(--success);text-transform:uppercase;">Cron1s SePay Tự Động (1 giây)</div>
                <div class="mono" style="font-size:0.82rem;font-weight:700;word-break:break-all;" id="cronUrlText">—</div>
                <div style="font-size:0.76rem;color:var(--fg-muted);" id="cronStatusText">Chưa chạy lần nào · Cấu hình trên cron1s / cron-job.org (GET mỗi 1 giây)</div>
              </div>
              <div style="display:flex;gap:6px;flex-wrap:wrap;">
                <button type="button" class="btn btn-success btn-xs" id="copyCronUrlBtn">Copy Cron1s URL</button>
                <button type="button" class="btn btn-primary btn-xs" id="runSepayCronBtn">Chạy Cron ngay</button>
                <button type="button" class="btn btn-warn btn-xs" id="regenCronKeyBtn">Đổi Key Cron</button>
              </div>
            </div>
            <div class="form-grid">
              <div class="field"><label for="sepayBankCode">Mã ngân hàng (VD: MBBank, Vietcombank, ACB, TPBank)</label><input id="sepayBankCode" type="text" placeholder="MBBank"></div>
              <div class="field"><label for="sepayAccNo">Số tài khoản nhận tiền</label><input id="sepayAccNo" type="text" placeholder="0123456789"></div>
              <div class="field"><label for="sepayAccName">Tên chủ tài khoản (VIẾT HOA)</label><input id="sepayAccName" type="text" placeholder="NGUYEN VAN A"></div>
              <div class="field"><label for="sepayApiKey">SePay API Key (Webhook Auth)</label><input id="sepayApiKey" type="text" placeholder="Nhập để cập nhật"></div>
              <div class="field"><label for="sepayApiToken">SePay API Token (Bearer — cho Cron1s)</label><input id="sepayApiToken" type="text" placeholder="Token từ my.sepay.vn → API Access"></div>
              <div class="field"><label for="sepayCronInterval">Chu kỳ Cron tối thiểu (giây)</label><input id="sepayCronInterval" type="number" min="1" max="60" value="1"></div>
              <div class="field"><label for="sepayMemoPrefix">Tiền tố nội dung CK</label><input id="sepayMemoPrefix" type="text" value="NEXUS" maxlength="8"></div>
              <div class="field"><label for="sepayMinAmount">Số tiền nạp tối thiểu (VNĐ)</label><input id="sepayMinAmount" type="number" min="1000" value="10000"></div>
              <div class="field"><label for="supportGmailInput">Email hỗ trợ khách hàng</label><input id="supportGmailInput" type="email" placeholder="support@nexusaivn.site"></div>
              <div class="field"><label for="supportTelegramInput">Link hỗ trợ Telegram</label><input id="supportTelegramInput" type="text" placeholder="https://t.me/tuandatz168"></div>
              <div class="field"><label for="telegramGroupInput">Link Nhóm Telegram Share Đồ Free</label><input id="telegramGroupInput" type="text" placeholder="https://t.me/apexchat3"></div>
            </div>
            <label style="display:flex;align-items:center;gap:7px;font-size:0.84rem;margin-top:12px;cursor:pointer;">
              <input id="sepayCronEnabled" type="checkbox" checked> Bật SePay Cron1s &amp; tự đồng bộ khi khách mở QR
            </label>
          </div>

          <div class="card">
            <h2 class="card-title">
              <span>Cấu hình Link4m &amp; Hệ thống Key</span>
              <button type="button" id="testLink4mBtn" class="btn btn-subtle btn-xs">Test Link4m</button>
            </h2>
            <div class="form-grid">
              <div class="field"><label for="siteNameInput">Tên website</label><input id="siteNameInput" type="text"></div>
              <div class="field"><label for="link4mTokenInput">Link4m API Token</label><input id="link4mTokenInput" type="text" placeholder="Nhập để cập nhật Token"></div>
              <div class="field"><label for="link4mUrlInput">Link4m API URL</label><input id="link4mUrlInput" type="text"></div>
              <div class="field"><label for="freeHoursInput">Thời hạn Key Free (giờ)</label><input id="freeHoursInput" type="number" min="1" value="24"></div>
              <div class="field"><label for="freePrefixInput">Prefix Key Free</label><input id="freePrefixInput" type="text" value="FREE"></div>
              <div class="field"><label for="vipPrefixInput">Prefix Key VIP</label><input id="vipPrefixInput" type="text" value="VIP"></div>
              <div class="field"><label for="minWaitInput">Chống bypass tối thiểu (giây)</label><input id="minWaitInput" type="number" min="0" value="15"></div>
              <div class="field"><label for="autoPurgeDaysInput">Tự xoá Key Free &amp; VIP hết hạn quá (ngày, 0 = tắt)</label><input id="autoPurgeDaysInput" type="number" min="0" max="365" value="1"></div>
              <div class="field"><label for="antiddosRpmInput">Giới hạn Anti-DDoS (req/phút/IP)</label><input id="antiddosRpmInput" type="number" min="30" max="2000" value="180"></div>
              <div class="field"><label for="decryptKeyInput">Decrypt Key (nội bộ)</label><input id="decryptKeyInput" type="text" class="mono"></div>
              <div class="field"><label for="newAdminPw">Đổi mật khẩu Admin mới (để trống nếu giữ nguyên)</label><input id="newAdminPw" type="password" placeholder="Tối thiểu 6 ký tự"></div>
              <div class="field"><label for="noelNoticeTitleInput">Tiêu đề thông báo nổi Tết 2027</label><input id="noelNoticeTitleInput" type="text" maxlength="120" placeholder="Chúc Mừng Năm Mới — Xuân Đinh Mùi 2027"></div>
            </div>
            <div class="field" style="margin-top:12px;">
              <label for="noelNoticeBodyInput">Nội dung thông báo nổi Tết 2027</label>
              <textarea id="noelNoticeBodyInput" rows="3" maxlength="600" placeholder="Nội dung thông báo nổi trang chủ..."></textarea>
            </div>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:14px;">
              <div style="display:flex;gap:16px;flex-wrap:wrap;align-items:center;">
                <label style="display:flex;align-items:center;gap:6px;cursor:pointer;"><input id="freeEnabledInput" type="checkbox" checked> Mở tính năng lấy Key Free 24h</label>
                <label style="display:flex;align-items:center;gap:6px;cursor:pointer;"><input id="noelNoticeEnabledInput" type="checkbox" checked> Hiển thị thông báo nổi Tết 2027 khi khách vào trang</label>
              </div>
              <button type="submit" class="btn btn-primary">Lưu toàn bộ cấu hình</button>
            </div>
          </div>
        </form>
      </section>

      <!-- TAB 7: VERIFY LOGS & FIREWALL -->
      <section id="tabLogs" class="tab-pane hidden">
        <div class="card">
          <div class="card-title">
            <span>Tường lửa Anti-DDoS &amp; IP bị chặn</span>
            <button type="button" id="clearSecLogsBtn" class="btn btn-warn btn-xs">Xoá nhật ký bảo mật</button>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;">
            <span class="pill pill-ok">Khoá kín downloads/ &amp; data/</span>
            <span class="pill pill-ok">Anti-DDoS Rate Limit</span>
            <span class="pill pill-ok">Chống Brute-Force (8 lần/5p)</span>
            <span class="pill pill-ok">CSP · HSTS · Anti-CSRF</span>
            <span class="pill pill-blue">Chặn HTTrack &amp; Scanner</span>
          </div>
          <div class="table-wrap" style="margin-bottom:16px;">
            <table class="mobile-cards">
              <thead><tr><th>IP đang bị chặn</th><th>Lý do</th><th>Số lần</th><th>Mở khoá lúc</th><th>Thao tác</th></tr></thead>
              <tbody id="blockedIpsBody"><tr><td colspan="5" style="text-align:center;color:var(--fg-muted);">Không có IP nào đang bị chặn.</td></tr></tbody>
            </table>
          </div>
          <div class="card-title" style="font-size:0.94rem;margin-top:6px;">
            <span>Sự kiện bảo mật gần nhất</span>
          </div>
          <div class="table-wrap">
            <table class="mobile-cards">
              <thead><tr><th>Thời gian</th><th>IP</th><th>Hành động</th><th>Chi tiết</th></tr></thead>
              <tbody id="securityEventsBody"><tr><td colspan="4" style="text-align:center;color:var(--fg-muted);">Chưa có sự kiện bảo mật nào.</td></tr></tbody>
            </table>
          </div>
        </div>

        <div class="card">
          <div class="card-title">
            <span>Nhật ký xác thực gần nhất</span>
            <button type="button" id="clearLogsBtn" class="btn btn-danger btn-xs">Xoá nhật ký</button>
          </div>
          <div class="table-wrap">
            <table class="mobile-cards">
              <thead><tr><th>Thời gian</th><th>Mã Key</th><th>Thiết bị</th><th>IP</th><th>Kết quả</th><th>Chi tiết</th></tr></thead>
              <tbody id="logsTableBody"></tbody>
            </table>
          </div>
        </div>
      </section>
    </main>
  </div>

  <div id="toast" class="hidden" role="status" aria-live="polite"></div>

  <script>
    (() => {
      const $ = (id) => document.getElementById(id);
      let token = localStorage.getItem('ks_admin_token') || '';
      let state = { keys: [], apps: [], packages: [], users: [], topup_orders: [], sepay_transactions: [], verify_logs: [], overview: null };
      let unusedExportCache = { keys_text: '', csv_text: '', total: 0 };
      let toastTimer = null;

      const TAB_TITLES = {
        tabOverview: 'Bản Dữ Liệu Tổng Hệ Thống',
        tabKeys: 'Quản lý, Tạo & Xuất License Key',
        tabPackages: 'Quản lý Gói Key & Giá bán',
        tabFinance: 'Thành viên, Đơn nạp & Webhook SePay',
        tabApps: 'Quản lý Kho Ứng Dụng (Dùng chung Key)',
        tabDylib: 'Dylib Key iOS (Chỉ dành cho Admin)',
        tabSettings: 'Cấu hình SePay, Link4m & Hệ thống',
        tabLogs: 'Nhật ký xác thực API',
      };

      function toast(msg, isErr = false) {
        const el = $('toast');
        el.textContent = msg;
        el.classList.toggle('err', isErr);
        el.classList.remove('hidden', 'toast-anim');
        void el.offsetWidth;
        el.classList.add('toast-anim');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => el.classList.add('hidden'), 3200);
      }
      const adminReduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      function animateNumber(el, target, formatter = (v) => String(Math.round(v))) {
        if (!el) return;
        const end = Number(target || 0);
        if (adminReduceMotion || !Number.isFinite(end)) {
          el.textContent = formatter(end);
          el.dataset.numVal = String(end);
          return;
        }
        const start = Number(el.dataset.numVal || 0);
        el.dataset.numVal = String(end);
        if (start === end) { el.textContent = formatter(end); return; }
        const t0 = performance.now();
        const dur = 500;
        const step = (now) => {
          const p = Math.min(1, (now - t0) / dur);
          const eased = 1 - Math.pow(1 - p, 3);
          el.textContent = formatter(start + (end - start) * eased);
          if (p < 1) requestAnimationFrame(step);
          else el.textContent = formatter(end);
        };
        requestAnimationFrame(step);
      }
      if (!adminReduceMotion) {
        document.addEventListener('pointerdown', (e) => {
          const btn = e.target.closest('.btn, button:not(.side-item)');
          if (!btn || btn.disabled) return;
          const r = btn.getBoundingClientRect();
          const size = Math.max(r.width, r.height);
          const wave = document.createElement('span');
          wave.className = 'fx-ripple';
          wave.style.width = wave.style.height = size + 'px';
          wave.style.left = (e.clientX - r.left - size / 2) + 'px';
          wave.style.top = (e.clientY - r.top - size / 2) + 'px';
          btn.appendChild(wave);
          wave.addEventListener('animationend', () => wave.remove(), { once: true });
        }, { passive: true });
      }
      function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
      }
      function fmtVnd(n) { return Number(n || 0).toLocaleString('vi-VN') + 'đ'; }
      let lastCreatedBatch = { type: 'vip', count: 0 };

      function fmtTime(ts) {
        if (!ts) return '—';
        return new Date(ts * 1000).toLocaleString('vi-VN', { timeZone: 'Asia/Ho_Chi_Minh' });
      }
      async function copyText(text, successMsg, sourceEl = null) {
        if (!text) { toast('Không có dữ liệu để copy.', true); return false; }
        let ok = false;
        if (navigator.clipboard && navigator.clipboard.writeText) {
          try { await navigator.clipboard.writeText(text); ok = true; } catch (_) {}
        }
        if (!ok) {
          try {
            let ta = sourceEl;
            let temp = false;
            if (!ta) {
              ta = document.createElement('textarea');
              ta.value = text;
              ta.setAttribute('readonly', '');
              ta.style.position = 'fixed';
              ta.style.top = '-9999px';
              document.body.appendChild(ta);
              temp = true;
            }
            ta.focus();
            ta.select();
            ta.setSelectionRange(0, text.length);
            ok = document.execCommand('copy');
            if (temp) ta.remove();
          } catch (_) {}
        }
        toast(ok ? successMsg : 'Trình duyệt chặn tự copy — hãy bôi đen và copy thủ công.', !ok);
        return ok;
      }

      async function api(action, opts = {}) {
        const headers = { ...(opts.headers || {}) };
        if (token) headers['Authorization'] = 'Bearer ' + token;
        if (!(opts.body instanceof FormData)) headers['Content-Type'] = 'application/json';
        const r = await fetch(`api.php?action=${encodeURIComponent(action)}`, {
          method: opts.method || 'GET',
          headers,
          body: opts.body instanceof FormData ? opts.body : (opts.body ? JSON.stringify(opts.body) : undefined),
        });
        const data = await r.json().catch(() => ({ ok: false, error: 'Lỗi phản hồi server.' }));
        if (r.status === 401 && action !== 'admin_login') showLogin();
        return { status: r.status, data };
      }

      function showLogin() {
        $('loginPanel').classList.remove('hidden');
        $('adminApp').classList.add('hidden');
      }
      function showApp() {
        $('loginPanel').classList.add('hidden');
        $('adminApp').classList.remove('hidden');
      }

      // Sidebar Navigation & Mobile Drawer
      function closeDrawer() {
        $('adminSidebar')?.classList.remove('open');
        $('sidebarBackdrop')?.classList.add('hidden');
        document.body.classList.remove('drawer-open');
      }
      $('adminMenuToggle')?.addEventListener('click', () => {
        const open = $('adminSidebar')?.classList.toggle('open');
        $('sidebarBackdrop')?.classList.toggle('hidden', !open);
        document.body.classList.toggle('drawer-open', !!open);
      });
      $('adminDrawerClose')?.addEventListener('click', closeDrawer);
      $('sidebarBackdrop')?.addEventListener('click', closeDrawer);
      $('mobileRefreshBtn')?.addEventListener('click', () => { loadDashboard(); toast('Đã làm mới!'); });

      function switchAdminTab(target) {
        if (!target || !$(target)) return;
        document.querySelectorAll('.side-item[data-tab]').forEach((b) => {
          b.classList.toggle('active', b.getAttribute('data-tab') === target);
        });
        document.querySelectorAll('.tab-pane').forEach((p) => p.classList.add('hidden'));
        $(target)?.classList.remove('hidden');
        $('wsTitle').textContent = TAB_TITLES[target] || 'Admin Console';
        closeDrawer();
      }
      document.querySelectorAll('.side-item[data-tab]').forEach((btn) => {
        btn.addEventListener('click', () => switchAdminTab(btn.getAttribute('data-tab')));
      });
      $('jumpExportUnusedBtn')?.addEventListener('click', () => {
        switchAdminTab('tabKeys');
        const card = $('exportUnusedKeysCard');
        if (card) card.scrollIntoView({ behavior: 'smooth', block: 'start' });
        loadUnusedAdminKeys(false);
      });

      // Bulk Extend Keys (2 scopes: vip_only vs all_active)
      document.querySelectorAll('.bulk-preset').forEach((b) => {
        b.addEventListener('click', () => { $('bulkExtendDays').value = b.getAttribute('data-days'); });
      });
      async function runBulkExtend(scope) {
        const days = parseInt($('bulkExtendDays').value, 10) || 0;
        if (days < 1 || days > 3650) { toast('Số ngày cộng phải từ 1 đến 3650.', true); return; }
        const label = scope === 'vip_only'
          ? `tất cả Key VIP / Key mua còn hạn (không ảnh hưởng Key Free)?`
          : `ALL Key (gồm Key VIP + Key Free đang còn hạn, bỏ qua Key hết hạn)?`;
        if (!confirm(`Xác nhận cộng +${days} ngày cho ${label}`)) return;
        const { data } = await api('admin_bulk_extend_keys', { method: 'POST', body: { scope, add_days: days } });
        if (!data.ok) { toast(data.error || 'Lỗi cộng ngày hàng loạt.', true); return; }
        toast(`Đã cộng +${days} ngày cho ${data.updated_total} Key (${data.updated_vip} VIP, ${data.updated_free} Free còn hạn)!`);
        loadDashboard();
      }
      $('bulkExtendVipBtn')?.addEventListener('click', () => runBulkExtend('vip_only'));
      $('bulkExtendAllBtn')?.addEventListener('click', () => runBulkExtend('all_active'));

      // Login / Logout
      $('loginForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        if (document.activeElement && typeof document.activeElement.blur === 'function') document.activeElement.blur();
        $('loginError').classList.add('hidden');
        const { data } = await api('admin_login', { method: 'POST', body: { password: $('adminPassword').value } });
        if (!data.ok) {
          $('loginError').textContent = data.error || 'Sai mật khẩu.';
          $('loginError').classList.remove('hidden');
          return;
        }
        token = data.token || '';
        localStorage.setItem('ks_admin_token', token);
        showApp(); loadDashboard();
      });

      $('logoutBtn').addEventListener('click', async () => {
        await api('admin_logout', { method: 'POST', body: {} });
        token = ''; localStorage.removeItem('ks_admin_token');
        showLogin();
      });

      async function loadDashboard() {
        const { data } = await api('admin_dashboard');
        if (!data.ok) return;
        state = data;
        const st = data.stats || {};
        animateNumber($('kpiActiveKeys'), st.active_keys ?? 0);
        animateNumber($('kpiTotalKeys'), st.total_keys ?? 0);
        animateNumber($('kpiTotalUsers'), st.total_users ?? 0);
        animateNumber($('kpiRevenue'), st.total_revenue_vnd ?? 0, (v) => fmtVnd(Math.round(v)));
        if ($('kpiAdminUnused')) animateNumber($('kpiAdminUnused'), st.admin_unused_keys ?? 0);
        if ($('kpiPendingTopups')) animateNumber($('kpiPendingTopups'), st.pending_topups ?? 0);
        animateNumber($('kpiPurchases'), Number(st.total_purchases ?? 0) + Number(st.app_sales_count ?? 0));

        renderOverview();
        renderKeys();
        renderPackages();
        renderFinance();
        renderApps();
        renderLogs();
        loadUnusedAdminKeys(true);

        const dm = data.dylib_meta || null;
        $('dylibSizeMeta').textContent = dm && dm.size_bytes ? (dm.size_bytes / 1024).toFixed(1) + ' KB' : 'Chưa có';
        $('dylibBuiltMeta').textContent = dm && dm.built_at_vn ? dm.built_at_vn : '—';
        $('dylibShaMeta').textContent = dm && dm.sha256 ? dm.sha256.slice(0, 12) + '…' : '—';

        const cfg = data.settings || {};
        $('siteNameInput').value = cfg.site_name || '';
        $('link4mTokenInput').value = cfg.link4m_api_token_mask || '';
        $('link4mUrlInput').value = cfg.link4m_api_url || '';
        $('freeEnabledInput').checked = !!cfg.free_key_enabled;
        $('freeHoursInput').value = cfg.free_key_hours || 24;
        $('freePrefixInput').value = cfg.free_key_prefix || 'FREE';
        $('vipPrefixInput').value = cfg.vip_key_prefix || 'VIP';
        $('minWaitInput').value = cfg.min_bypass_seconds ?? 15;
        const apDays = cfg.auto_purge_expired_days ?? 1;
        $('autoPurgeDaysInput').value = apDays;
        $('autoPurgeBadge').textContent = apDays;
        $('antiddosRpmInput').value = cfg.antiddos_max_rpm ?? 180;
        $('decryptKeyInput').value = cfg.decrypt_key || '';
        $('sepayBankCode').value = cfg.sepay_bank_code || 'MBBank';
        $('sepayAccNo').value = cfg.sepay_account_number || '';
        $('sepayAccName').value = cfg.sepay_account_name || '';
        $('sepayApiKey').value = cfg.sepay_api_key_mask || '';
        $('sepayApiToken').value = cfg.sepay_api_token_mask || '';
        $('sepayCronInterval').value = cfg.sepay_cron_interval || 1;
        $('sepayCronEnabled').checked = cfg.sepay_cron_enabled !== false;
        $('sepayMemoPrefix').value = cfg.sepay_memo_prefix || 'NEXUS';
        $('sepayMinAmount').value = cfg.sepay_min_amount || 10000;
        $('supportGmailInput').value = cfg.support_gmail || 'support@nexusaivn.site';
        $('supportTelegramInput').value = cfg.support_telegram || 'https://t.me/tuandatz168';
        $('telegramGroupInput').value = cfg.telegram_group_url || 'https://t.me/apexchat3';
        $('noelNoticeTitleInput').value = cfg.noel_notice_title || 'Chúc Mừng Năm Mới — Xuân Đinh Mùi 2027';
        $('noelNoticeBodyInput').value = cfg.noel_notice_body || '';
        $('noelNoticeEnabledInput').checked = cfg.noel_notice_enabled !== false;
        if (cfg.sepay_webhook_url) $('webhookUrlText').textContent = cfg.sepay_webhook_url;
        if (cfg.sepay_cron_url) $('cronUrlText').textContent = cfg.sepay_cron_url;
        const cLast = cfg.sepay_cron_last_run_vn ? `Chạy gần nhất: ${cfg.sepay_cron_last_run_vn}` : 'Chưa chạy lần nào';
        const cStat = cfg.sepay_cron_last_status ? ` · ${cfg.sepay_cron_last_status}` : '';
        $('cronStatusText').textContent = `${cLast} · Tổng lượt: ${cfg.sepay_cron_run_count || 0}${cStat}`;
      }

      function fmtBytes(bytes) {
        const b = Number(bytes || 0);
        if (b < 1024) return b + ' B';
        if (b < 1024 * 1024) return (b / 1024).toFixed(1) + ' KB';
        return (b / (1024 * 1024)).toFixed(2) + ' MB';
      }

      function renderStatRows(items) {
        return items.map(([label, val, cls]) => `<div class="stat-row"><span>${esc(label)}</span><strong${cls ? ` class="${cls}"` : ''}>${esc(val)}</strong></div>`).join('');
      }

      // Render Master Data Summary Board
      function renderOverview() {
        const ov = state.overview || {};
        const ks = ov.keys_summary || {};
        const rv = ov.revenue_summary || {};
        const sy = ov.system_summary || {};
        const tp = ov.top_products || {};
        const daily = Array.isArray(ov.daily_7d) ? ov.daily_7d : [];

        if ($('ovAdminUnusedHighlight')) animateNumber($('ovAdminUnusedHighlight'), ks.admin_unused ?? 0);

        if ($('ovKeyDistBars')) {
          const denom = Math.max(1, Number(ks.total || 0));
          const bars = [
            { label: 'Admin tạo (chưa sử dụng)', count: Number(ks.admin_unused || 0), cls: 'admin-unused' },
            { label: 'Admin tạo (đã dùng / gắn máy)', count: Number(ks.admin_used || 0), cls: 'admin-used' },
            { label: 'Web bán VIP (khách mua)', count: Number(ks.web_purchased || 0), cls: 'web-buy' },
            { label: 'Link4m Free (vượt link)', count: Number(ks.link4m_free || 0), cls: 'link4m' },
          ];
          $('ovKeyDistBars').innerHTML = bars.map((b) => {
            const pct = ks.total ? Math.round((b.count / denom) * 100) : 0;
            return `<div>
              <div class="dist-bar-head"><span>${esc(b.label)}</span><strong class="mono">${b.count} (${pct}%)</strong></div>
              <div class="dist-bar-track"><div class="dist-bar-fill ${b.cls}" style="width:${Math.min(100, pct)}%;"></div></div>
            </div>`;
          }).join('');
        }

        if ($('ovKeyStatsRows')) {
          $('ovKeyStatsRows').innerHTML = renderStatRows([
            ['Tổng số Key trong DB', ks.total ?? 0, ''],
            ['Đang hoạt động', ks.active ?? 0, ''],
            ['Admin tự tạo (tổng)', ks.admin_total ?? 0, ''],
            ['Đã gắn thiết bị (1/1)', ks.device_bound ?? 0, ''],
            ['Chờ kích hoạt lần đầu', ks.pending_first_use ?? 0, ''],
            ['Key vĩnh viễn', ks.lifetime ?? 0, ''],
            ['Đang khoá', ks.locked ?? 0, ''],
            ['Hết hạn', ks.expired ?? 0, ''],
            ['Đã tự xoá (quá hạn)', ks.auto_purged_total ?? 0, ''],
          ]);
        }

        if ($('ovRevenueRows')) {
          $('ovRevenueRows').innerHTML = renderStatRows([
            ['SePay Hôm nay (VN)', fmtVnd(rv.sepay_today_vnd ?? 0)],
            ['SePay 7 ngày', fmtVnd(rv.sepay_7d_vnd ?? 0)],
            ['SePay 30 ngày', fmtVnd(rv.sepay_30d_vnd ?? 0)],
            ['Tổng nạp SePay', fmtVnd(rv.sepay_total_vnd ?? 0)],
            [`Bán Key VIP (${rv.key_sales_count ?? 0} lượt)`, fmtVnd(rv.key_sales_vnd ?? 0)],
            [`Bán App riêng (${rv.app_sales_count ?? 0} lượt)`, fmtVnd(rv.app_sales_vnd ?? 0)],
            ['Tổng số dư ví khách', fmtVnd(rv.users_wallet_total_vnd ?? 0)],
            ['Thành viên mới 7 ngày', rv.users_new_7d ?? 0],
            ['Tài khoản bị khoá', rv.users_banned ?? 0],
          ]);
        }

        if ($('overview7dChart')) {
          if (!daily.length) {
            $('overview7dChart').innerHTML = '<div style="grid-column:1/-1;text-align:center;color:var(--fg-muted);align-self:center;font-size:0.84rem;">Chưa có dữ liệu 7 ngày.</div>';
          } else {
            const maxRev = Math.max(1, ...daily.map((d) => Number(d.revenue_vnd || 0)));
            const maxKeys = Math.max(1, ...daily.map((d) => Number(d.keys_created || 0)));
            const useRevScale = daily.some((d) => Number(d.revenue_vnd || 0) > 0);
            $('overview7dChart').innerHTML = daily.map((d) => {
              const rev = Number(d.revenue_vnd || 0);
              const kc = Number(d.keys_created || 0);
              const oc = Number(d.orders_count || 0);
              const ratio = useRevScale ? (rev / maxRev) : (kc / maxKeys);
              const hPct = Math.max(8, Math.round(ratio * 100));
              const topLbl = rev > 0 ? (rev >= 1000 ? Math.round(rev / 1000) + 'k' : rev + 'đ') : '0đ';
              return `<div class="mini-bar-col" title="${esc(d.label)}: Nạp ${fmtVnd(rev)} · ${kc} Key tạo · ${oc} đơn">
                <div class="mini-bar-val">${esc(topLbl)}</div>
                <div class="mini-bar-wrap"><div class="mini-bar" style="height:${hPct}%;"></div></div>
                <div class="mini-bar-label">${esc(d.label)}</div>
                <div class="mini-bar-sub">+${kc} key</div>
              </div>`;
            }).join('');
          }
        }

        if ($('ovTopPackagesBody')) {
          const pkgs = Array.isArray(tp.packages) ? tp.packages : [];
          $('ovTopPackagesBody').innerHTML = pkgs.length
            ? pkgs.map((p) => `<tr>
                <td data-label="Gói Key"><strong>${esc(p.name || '—')}</strong></td>
                <td data-label="Số lượt" class="mono">${Number(p.sales_count || 0)}</td>
                <td data-label="Doanh thu" class="mono">${fmtVnd(p.revenue_vnd || 0)}</td>
              </tr>`).join('')
            : '<tr><td colspan="3" style="text-align:center;color:var(--fg-muted);">Chưa có lượt mua gói Key.</td></tr>';
        }

        if ($('ovTopAppsBody')) {
          const apps = Array.isArray(tp.apps) ? tp.apps : [];
          $('ovTopAppsBody').innerHTML = apps.length
            ? apps.map((a) => `<tr>
                <td data-label="Ứng dụng"><strong>${esc(a.name || '—')}</strong></td>
                <td data-label="Số lượt" class="mono">${Number(a.sales_count || 0)}</td>
                <td data-label="Doanh thu" class="mono">${fmtVnd(a.revenue_vnd || 0)}</td>
              </tr>`).join('')
            : '<tr><td colspan="3" style="text-align:center;color:var(--fg-muted);">Chưa có lượt mua App riêng.</td></tr>';
        }

        if ($('ovSystemRows')) {
          $('ovSystemRows').innerHTML = renderStatRows([
            ['Dung lượng DB SQLite', fmtBytes(sy.db_size_bytes ?? 0)],
            ['Số App (Key / Bán riêng)', `${sy.apps_total ?? 0} (${sy.apps_key ?? 0} / ${sy.apps_paid ?? 0})`],
            ['Xác thực hợp lệ (24h)', sy.verify_valid_24h ?? 0],
            ['Xác thực lỗi (24h)', sy.verify_fail_24h ?? 0],
            ['IP đang bị tường lửa chặn', sy.blocked_ips_count ?? 0],
            ['Giờ máy chủ (VN)', sy.server_time_vn || '—'],
          ]);
        }
      }

      // Export Unused Admin-Created Keys ONLY (excludes Web-purchased VIP & Link4m Free)
      async function loadUnusedAdminKeys(silent = false) {
        const out = $('exportUnusedOutput');
        const cntEl = $('exportUnusedCount');
        if (!out || !cntEl) return;
        const { data } = await api('admin_export_unused_admin_keys', {
          method: 'POST',
          body: {
            key_type: $('exportKeyType')?.value || 'all',
            duration_filter: $('exportDurFilter')?.value || 'all',
            search: ($('exportSearchInput')?.value || '').trim(),
          },
        });
        if (!data.ok) {
          if (!silent) toast(data.error || 'Không tải được danh sách Key chưa dùng.', true);
          return;
        }
        const total = Number(data.total || 0);
        unusedExportCache = {
          keys_text: String(data.keys_text || ''),
          csv_text: String(data.csv_text || ''),
          total,
        };
        cntEl.textContent = String(total);
        out.value = unusedExportCache.keys_text;
        out.rows = Math.min(14, Math.max(5, total || 5));
        if (!silent) toast(`Đã tải ${total} Key chưa dùng do Admin tự tạo.`);
      }

      function triggerDownloadText(filename, content, mime) {
        const blob = new Blob([content], { type: mime });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1500);
      }

      $('loadUnusedKeysBtn')?.addEventListener('click', () => loadUnusedAdminKeys(false));
      $('exportKeyType')?.addEventListener('change', () => loadUnusedAdminKeys(false));
      $('exportDurFilter')?.addEventListener('change', () => loadUnusedAdminKeys(false));
      $('exportSearchInput')?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') { e.preventDefault(); loadUnusedAdminKeys(false); }
      });
      $('copyUnusedKeysBtn')?.addEventListener('click', async () => {
        const out = $('exportUnusedOutput');
        const text = unusedExportCache.keys_text || (out ? out.value : '');
        const total = unusedExportCache.total || (text ? text.split('\n').filter(Boolean).length : 0);
        await copyText(text, `Đã copy ${total} Key Admin chưa dùng (mỗi dòng 1 Key)!`, out);
      });
      $('downloadUnusedTxtBtn')?.addEventListener('click', () => {
        const text = unusedExportCache.keys_text || '';
        if (!text) { toast('Không có Key Admin chưa dùng để tải.', true); return; }
        const count = unusedExportCache.total || text.split('\n').filter(Boolean).length;
        const fname = `nexus_unused_admin_keys_${count}.txt`;
        triggerDownloadText(fname, text + '\n', 'text/plain;charset=utf-8');
        toast(`Đã tải ${fname}`);
      });
      $('downloadUnusedCsvBtn')?.addEventListener('click', () => {
        const csv = unusedExportCache.csv_text || '';
        if (!csv || !unusedExportCache.total) { toast('Không có Key Admin chưa dùng để xuất CSV.', true); return; }
        const fname = `nexus_unused_admin_keys_${unusedExportCache.total}.csv`;
        triggerDownloadText(fname, '\uFEFF' + csv, 'text/csv;charset=utf-8');
        toast(`Đã tải ${fname}`);
      });

      function getFilteredKeys() {
        const q = ($('searchKeyInput').value || '').trim().toLowerCase();
        const src = $('filterKeySource')?.value || 'all';
        return (state.keys || []).filter((k) => {
          const kSrc = k.created_source || 'admin';
          if (src !== 'all' && kSrc !== src) return false;
          if (!q) return true;
          return k.key_code.toLowerCase().includes(q) || (k.note || '').toLowerCase().includes(q);
        });
      }

      // Render Keys
      function renderKeys() {
        const rows = getFilteredKeys();
        const tbody = $('keysTableBody');
        if (!rows.length) {
          tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;color:var(--fg-muted);">Chưa có Key phù hợp.</td></tr>';
          return;
        }
        tbody.innerHTML = rows.map((k) => {
          const stCls = k.state === 'active' || k.state === 'pending' ? 'pill-ok' : (k.state === 'locked' ? 'pill-bad' : 'pill-warn');
          const kSrc = k.created_source || 'admin';
          const srcCls = kSrc === 'purchase' ? 'pill-blue' : (kSrc === 'link4m' ? 'pill-warn' : 'pill-ok');
          const srcLbl = k.source_label || (kSrc === 'purchase' ? 'Web bán VIP' : (kSrc === 'link4m' ? 'Link4m Free' : 'Admin tạo'));
          return `<tr>
            <td data-label="Mã Key" class="mono"><strong>${esc(k.key_code)}</strong></td>
            <td data-label="Nguồn"><span class="pill ${srcCls}">${esc(srcLbl)}</span></td>
            <td data-label="Loại"><span class="pill ${k.key_type === 'vip' ? 'pill-blue' : 'pill-ok'}">${esc(k.key_type.toUpperCase())}</span></td>
            <td data-label="Trạng thái"><span class="pill ${stCls}">${esc(k.state)}</span></td>
            <td data-label="Thiết bị">${k.device_bound ? `<span class="pill pill-warn" title="${esc(k.device_id)}">1/1 đã khoá</span>` : '<span class="pill">Chưa gắn</span>'}</td>
            <td data-label="Hết hạn" class="mono">${esc(k.expires_vn)}</td>
            <td data-label="Ghi chú">${esc(k.note || '—')}</td>
            <td data-label="Thao tác" class="actions-cell" style="white-space:nowrap;">
              <button class="btn-xs" data-kact="copy" data-code="${esc(k.key_code)}">Copy</button>
              <button class="btn-xs" data-kact="reset" data-id="${k.id}">Gỡ máy</button>
              <button class="btn-xs btn-warn" data-kact="ext" data-id="${k.id}">+24h</button>
              <button class="btn-xs ${k.is_locked ? 'btn-success' : 'btn-danger'}" data-kact="lock" data-id="${k.id}" data-locked="${k.is_locked ? 1 : 0}">${k.is_locked ? 'Mở' : 'Khoá'}</button>
              <button class="btn-xs btn-danger" data-kact="del" data-id="${k.id}">Xoá</button>
            </td>
          </tr>`;
        }).join('');
        tbody.querySelectorAll('[data-kact]').forEach((b) => {
          b.addEventListener('click', async () => {
            const act = b.getAttribute('data-kact');
            const id = Number(b.getAttribute('data-id'));
            if (act === 'copy') { await copyText(b.getAttribute('data-code'), 'Đã copy Key!'); return; }
            if (act === 'reset') { await api('admin_reset_device', { method: 'POST', body: { id } }); toast('Đã gỡ thiết bị!'); loadDashboard(); }
            if (act === 'ext') { await api('admin_extend_key', { method: 'POST', body: { id, add_hours: 24 } }); toast('Đã cộng +24h!'); loadDashboard(); }
            if (act === 'lock') {
              const locked = b.getAttribute('data-locked') === '1';
              const reason = locked ? '' : (prompt('Lý do khoá Key (tuỳ chọn):', 'Vi phạm điều khoản') ?? '');
              await api('admin_lock_key', { method: 'POST', body: { id, locked: !locked, reason } });
              toast(locked ? 'Đã mở khoá Key!' : 'Đã khoá Key!'); loadDashboard();
            }
            if (act === 'del' && confirm('Xoá vĩnh viễn Key này?')) {
              await api('admin_delete_key', { method: 'POST', body: { id } }); toast('Đã xoá Key!'); loadDashboard();
            }
          });
        });
      }
      $('filterKeySource')?.addEventListener('change', renderKeys);
      $('searchKeyInput').addEventListener('input', renderKeys);
      $('copyFilteredKeysBtn')?.addEventListener('click', async () => {
        const rows = getFilteredKeys();
        if (!rows.length) { toast('Không có Key nào trong danh sách đang lọc.', true); return; }
        const text = rows.map((k) => k.key_code).join('\n');
        await copyText(text, `Đã copy ${rows.length} Key đang lọc (mỗi dòng 1 Key)!`);
      });

      $('createKeyForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = $('createKeySubmitBtn');
        const keyType = $('newKeyType').value;
        btn.disabled = true;
        try {
          const { data } = await api('admin_create_keys', {
            method: 'POST',
            body: {
              key_type: keyType,
              prefix: $('newKeyPrefix').value.trim(),
              duration_hours: Number($('newKeyHours').value || 0),
              quantity: Number($('newKeyQty').value || 1),
              custom_key: $('newKeyCustom').value.trim(),
              note: $('newKeyNote').value.trim(),
              activate_on_first_use: $('newKeyFirstUse').checked,
            },
          });
          if (!data.ok) { toast(data.error || 'Lỗi tạo Key.', true); return; }
          const list = Array.isArray(data.keys) ? data.keys : [];
          const count = Number(data.created || list.length);
          const lines = typeof data.keys_text === 'string' && data.keys_text
            ? data.keys_text
            : list.map((k) => k.key_code).join('\n');
          if (lines) {
            const out = $('createdKeysOutput');
            out.value = lines;
            out.rows = Math.min(14, Math.max(4, count));
            $('createdKeysCount').textContent = String(count);
            lastCreatedBatch = { type: keyType, count };
            const box = $('createdKeysBox');
            box.classList.remove('hidden');
            box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
          }
          toast(`Đã tạo ${count} Key!`);
          $('newKeyCustom').value = ''; $('newKeyNote').value = '';
          loadDashboard();
        } finally {
          btn.disabled = false;
        }
      });

      $('copyAllCreatedKeysBtn')?.addEventListener('click', async () => {
        const out = $('createdKeysOutput');
        const count = lastCreatedBatch.count || (out.value ? out.value.split('\n').filter(Boolean).length : 0);
        await copyText(out.value, `Đã copy toàn bộ ${count} Key (mỗi dòng 1 Key)!`, out);
        out.focus();
        out.select();
      });
      $('downloadCreatedKeysBtn')?.addEventListener('click', () => {
        const text = $('createdKeysOutput').value;
        if (!text) { toast('Không có Key để tải.', true); return; }
        const type = lastCreatedBatch.type || 'vip';
        const count = lastCreatedBatch.count || text.split('\n').filter(Boolean).length;
        const blob = new Blob([text + '\n'], { type: 'text/plain;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `nexus_keys_${type}_${count}.txt`;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1500);
        toast(`Đã tải file nexus_keys_${type}_${count}.txt`);
      });
      $('closeCreatedKeysBtn')?.addEventListener('click', () => {
        $('createdKeysBox').classList.add('hidden');
      });

      $('purgeExpiredBtn').addEventListener('click', async () => {
        if (!confirm('Xoá tất cả Key đã hết hạn?')) return;
        const { data } = await api('admin_purge_expired', { method: 'POST', body: {} });
        toast(`Đã xoá ${data.deleted || 0} Key hết hạn!`); loadDashboard();
      });
      $('refreshBtn').addEventListener('click', () => { loadDashboard(); toast('Đã làm mới!'); });

      // Packages CRUD
      function resetPkgForm() {
        $('pkgId').value = '0'; $('pkgName').value = ''; $('pkgSubtitle').value = '';
        $('pkgPrice').value = '45000'; $('pkgHours').value = '168'; $('pkgPrefix').value = 'VIP';
        $('pkgBadge').value = ''; $('pkgSort').value = '0';
        $('pkgHighlight').checked = false; $('pkgActive').checked = true;
        $('pkgFormHeading').textContent = 'Thêm / Sửa gói Key bán tự động';
      }
      $('pkgResetBtn').addEventListener('click', resetPkgForm);

      function renderPackages() {
        const tbody = $('packagesAdminList');
        const list = state.packages || [];
        if (!list.length) { tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;color:var(--fg-muted);">Chưa có gói nào.</td></tr>'; return; }
        tbody.innerHTML = list.map((p) => `<tr>
          <td data-label="Tên gói"><strong>${esc(p.name)}</strong> ${p.badge ? `<span class="pill pill-blue">${esc(p.badge)}</span>` : ''}</td>
          <td data-label="Giá bán" class="mono"><strong>${esc(p.price_label)}</strong></td>
          <td data-label="Thời hạn">${esc(p.duration_label)}</td>
          <td data-label="Trạng thái"><span class="pill ${p.is_active ? 'pill-ok' : 'pill-warn'}">${p.is_active ? 'Đang bán' : 'Đang ẩn'}</span></td>
          <td data-label="Thao tác" class="actions-cell">
            <button class="btn-xs" data-pact="edit" data-id="${p.id}">Sửa</button>
            <button class="btn-xs btn-danger" data-pact="del" data-id="${p.id}">Xoá</button>
          </td>
        </tr>`).join('');
        tbody.querySelectorAll('[data-pact]').forEach((b) => {
          b.addEventListener('click', async () => {
            const id = Number(b.getAttribute('data-id'));
            if (b.getAttribute('data-pact') === 'edit') {
              const p = list.find((x) => Number(x.id) === id); if (!p) return;
              $('pkgId').value = p.id; $('pkgName').value = p.name; $('pkgSubtitle').value = p.subtitle;
              $('pkgPrice').value = p.price_vnd; $('pkgHours').value = p.duration_hours; $('pkgPrefix').value = p.prefix;
              $('pkgBadge').value = p.badge; $('pkgSort').value = p.sort_order;
              $('pkgHighlight').checked = !!p.highlight; $('pkgActive').checked = !!p.is_active;
              $('pkgFormHeading').textContent = 'Đang sửa gói: ' + p.name;
            } else if (confirm('Xoá gói Key này?')) {
              await api('admin_delete_package', { method: 'POST', body: { id } });
              toast('Đã xoá gói Key!'); loadDashboard();
            }
          });
        });
      }

      $('packageForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const { data } = await api('admin_save_package', {
          method: 'POST',
          body: {
            id: Number($('pkgId').value || 0),
            name: $('pkgName').value.trim(),
            subtitle: $('pkgSubtitle').value.trim(),
            price_vnd: Number($('pkgPrice').value || 0),
            duration_hours: Number($('pkgHours').value || 0),
            prefix: $('pkgPrefix').value.trim(),
            badge: $('pkgBadge').value.trim(),
            sort_order: Number($('pkgSort').value || 0),
            highlight: $('pkgHighlight').checked,
            is_active: $('pkgActive').checked,
          },
        });
        if (!data.ok) { toast(data.error || 'Lỗi lưu gói.', true); return; }
        toast('Đã lưu gói Key!'); resetPkgForm(); loadDashboard();
      });

      // Finance: Users, Top-ups, SePay Logs
      function renderFinance() {
        const uBody = $('usersTableBody');
        const users = state.users || [];
        uBody.innerHTML = users.length ? users.map((u) => `<tr>
          <td data-label="ID" class="mono">#${u.id}</td>
          <td data-label="Gmail"><strong>${esc(u.email)}</strong></td>
          <td data-label="Tên">${esc(u.display_name)}</td>
          <td data-label="Số dư" class="mono" style="color:var(--success);font-weight:700;">${esc(u.balance_vnd)}</td>
          <td data-label="Trạng thái"><span class="pill ${u.is_banned ? 'pill-bad' : 'pill-ok'}">${u.is_banned ? 'Đã khoá' : 'Hoạt động'}</span></td>
          <td data-label="Thao tác" class="actions-cell" style="white-space:nowrap;">
            <button class="btn-xs btn-subtle" data-uact="bal" data-id="${u.id}">± Số dư</button>
            <button class="btn-xs ${u.is_banned ? 'btn-success' : 'btn-danger'}" data-uact="ban" data-id="${u.id}" data-banned="${u.is_banned ? 1 : 0}">${u.is_banned ? 'Mở khoá' : 'Khoá'}</button>
          </td>
        </tr>`).join('') : '<tr><td colspan="6" style="text-align:center;color:var(--fg-muted);">Chưa có thành viên nào.</td></tr>';
        uBody.querySelectorAll('[data-uact]').forEach((b) => {
          b.addEventListener('click', async () => {
            const uid = Number(b.getAttribute('data-id'));
            if (b.getAttribute('data-uact') === 'bal') {
              const raw = prompt('Nhập số tiền cộng (+) hoặc trừ (-), ví dụ: 50000 hoặc -10000:');
              if (!raw) return;
              const delta = parseInt(raw, 10);
              if (!delta) return;
              const { data } = await api('admin_adjust_balance', { method: 'POST', body: { user_id: uid, delta } });
              if (!data.ok) toast(data.error, true); else { toast('Đã cập nhật số dư!'); loadDashboard(); }
            } else {
              const banned = b.getAttribute('data-banned') === '1';
              await api('admin_toggle_user_ban', { method: 'POST', body: { user_id: uid, is_banned: !banned } });
              toast(banned ? 'Đã mở khoá tài khoản!' : 'Đã khoá tài khoản!'); loadDashboard();
            }
          });
        });

        const tBody = $('topupsTableBody');
        const orders = state.topup_orders || [];
        tBody.innerHTML = orders.length ? orders.map((o) => `<tr>
          <td data-label="Mã đơn" class="mono"><strong>${esc(o.order_code)}</strong></td>
          <td data-label="Email">${esc(o.user_email || ('#' + o.user_id))}</td>
          <td data-label="Cần nạp" class="mono">${esc(fmtVnd(o.amount_expected))}</td>
          <td data-label="Đã nhận" class="mono">${esc(fmtVnd(o.amount_paid))}</td>
          <td data-label="Trạng thái"><span class="pill ${o.status === 'paid' ? 'pill-ok' : 'pill-warn'}">${o.status === 'paid' ? 'Đã thanh toán' : 'Chờ CK'}</span></td>
          <td data-label="Cổng/Ghi chú">${esc(o.bank_gateway || o.note || '—')}</td>
          <td data-label="Thao tác" class="actions-cell">${o.status !== 'paid' ? `<button class="btn-xs btn-success" data-approve-id="${o.id}" data-amt="${o.amount_expected}">Duyệt tay</button>` : '—'}</td>
        </tr>`).join('') : '<tr><td colspan="7" style="text-align:center;color:var(--fg-muted);">Chưa có đơn nạp tiền nào.</td></tr>';
        tBody.querySelectorAll('[data-approve-id]').forEach((b) => {
          b.addEventListener('click', async () => {
            if (!confirm('Xác nhận duyệt tay đơn nạp tiền này?')) return;
            await api('admin_approve_topup', { method: 'POST', body: { id: Number(b.getAttribute('data-approve-id')), amount: Number(b.getAttribute('data-amt')) } });
            toast('Đã duyệt đơn nạp!'); loadDashboard();
          });
        });

        const sBody = $('sepayLogsTableBody');
        const txs = state.sepay_transactions || [];
        sBody.innerHTML = txs.length ? txs.map((tx) => `<tr>
          <td data-label="TX ID" class="mono">${esc(tx.sepay_tx_id)}</td>
          <td data-label="Ngân hàng">${esc(tx.gateway)}</td>
          <td data-label="Số tiền" class="mono">${esc(fmtVnd(tx.transfer_amount))}</td>
          <td data-label="Nội dung CK">${esc(tx.content)}</td>
          <td data-label="Khớp đơn" class="mono">${esc(tx.matched_order_code || '—')}</td>
          <td data-label="Trạng thái"><span class="pill ${tx.status === 'credited' ? 'pill-ok' : 'pill-warn'}">${esc(tx.status)}</span></td>
        </tr>`).join('') : '<tr><td colspan="6" style="text-align:center;color:var(--fg-muted);">Chưa nhận webhook SePay nào.</td></tr>';
      }

      // Apps Manager
      function syncAppModeUI() {
        const isBuy = $('appMode').value === 'buy';
        $('appPriceField').style.opacity = isBuy ? '1' : '0.62';
        $('appGetkeyUrl').closest('.field').style.opacity = isBuy ? '0.52' : '1';
      }
      $('appMode').addEventListener('change', syncAppModeUI);

      function resetAppForm() {
        $('appId').value = '0'; $('appName').value = ''; $('appSubtitle').value = '';
        $('appPlatform').value = 'iOS · IPA'; $('appVersion').value = '1.0'; $('appBadge').value = 'Dùng chung Key';
        $('appSortOrder').value = '0'; $('appMode').value = 'key'; $('appPriceVnd').value = '0';
        $('appDownloadUrl').value = ''; $('appGetkeyUrl').value = '';
        $('appImageUrl').value = ''; $('appDescription').value = ''; $('appIsActive').checked = true;
        $('appImagePreview').classList.add('hidden'); $('appImageFile').value = '';
        $('appFormHeading').textContent = 'Thêm / Sửa Ứng Dụng (Key hoặc Bán App)';
        syncAppModeUI();
      }
      $('appResetBtn').addEventListener('click', resetAppForm);

      $('appImageFile').addEventListener('change', async () => {
        const f = $('appImageFile').files?.[0]; if (!f) return;
        const fd = new FormData(); fd.append('image', f);
        const { data } = await api('admin_upload_app_image', { method: 'POST', body: fd });
        if (!data.ok) { toast(data.error || 'Lỗi tải ảnh.', true); return; }
        $('appImageUrl').value = data.image_url;
        $('appImagePreview').src = data.image_url;
        $('appImagePreview').classList.remove('hidden');
        toast('Đã tải ảnh minh hoạ!');
      });

      function renderApps() {
        const list = state.apps || [];
        const grid = $('appsAdminList');
        if (!list.length) { grid.innerHTML = '<div style="color:var(--fg-muted);">Chưa có ứng dụng nào.</div>'; return; }
        grid.innerHTML = list.map((a) => `<div class="app-adm-card">
          <div class="app-adm-thumb">${a.image_url ? `<img src="${esc(a.image_url)}" alt="${esc(a.name)}">` : 'Chưa có ảnh'}</div>
          <div class="app-adm-body">
            <strong>${esc(a.name)} <span class="pill ${a.is_active ? 'pill-ok' : 'pill-warn'}">${a.is_active ? 'Hiện' : 'Ẩn'}</span></strong>
            <div style="font-size:0.78rem;color:var(--fg-muted);display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
              <span>${esc(a.platform)} · v${esc(a.version)}</span>
              ${a.app_mode === 'buy'
                ? `<span class="pill pill-blue">Bán: ${esc(a.price_label || fmtVnd(a.price_vnd))}</span>`
                : `<span class="pill pill-ok">Dùng Key</span>`}
            </div>
            <div class="app-adm-actions">
              <button class="btn-xs" data-aact="edit" data-id="${a.id}">Sửa</button>
              <button class="btn-xs btn-danger" data-aact="del" data-id="${a.id}">Xoá</button>
            </div>
          </div>
        </div>`).join('');
        grid.querySelectorAll('[data-aact]').forEach((b) => {
          b.addEventListener('click', async () => {
            const id = Number(b.getAttribute('data-id'));
            if (b.getAttribute('data-aact') === 'edit') {
              const a = list.find((x) => Number(x.id) === id); if (!a) return;
              $('appId').value = a.id; $('appName').value = a.name; $('appSubtitle').value = a.subtitle;
              $('appPlatform').value = a.platform; $('appVersion').value = a.version; $('appBadge').value = a.badge;
              $('appSortOrder').value = a.sort_order;
              $('appMode').value = a.app_mode === 'buy' ? 'buy' : 'key';
              $('appPriceVnd').value = a.price_vnd || 0;
              $('appDownloadUrl').value = a.download_url; $('appGetkeyUrl').value = a.getkey_url;
              $('appImageUrl').value = a.image_url; $('appDescription').value = a.description; $('appIsActive').checked = !!a.is_active;
              if (a.image_url) { $('appImagePreview').src = a.image_url; $('appImagePreview').classList.remove('hidden'); }
              else $('appImagePreview').classList.add('hidden');
              $('appFormHeading').textContent = 'Đang sửa App: ' + a.name;
              syncAppModeUI();
            } else if (confirm('Xoá ứng dụng này?')) {
              await api('admin_delete_app', { method: 'POST', body: { id } });
              toast('Đã xoá ứng dụng!'); loadDashboard();
            }
          });
        });
      }

      $('appForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const { data } = await api('admin_save_app', {
          method: 'POST',
          body: {
            id: Number($('appId').value || 0),
            name: $('appName').value.trim(),
            subtitle: $('appSubtitle').value.trim(),
            platform: $('appPlatform').value.trim(),
            version: $('appVersion').value.trim(),
            badge: $('appBadge').value.trim(),
            sort_order: Number($('appSortOrder').value || 0),
            app_mode: $('appMode').value,
            price_vnd: Number($('appPriceVnd').value || 0),
            download_url: $('appDownloadUrl').value.trim(),
            getkey_url: $('appGetkeyUrl').value.trim(),
            image_url: $('appImageUrl').value.trim(),
            description: $('appDescription').value.trim(),
            is_active: $('appIsActive').checked,
          },
        });
        if (!data.ok) { toast(data.error || 'Lỗi lưu app.', true); return; }
        toast('Đã lưu ứng dụng!'); resetAppForm(); loadDashboard();
      });

      // Admin-only Dylib Blob Downloads
      async function downloadProtected(which, filename) {
        const res = await fetch(`download.php?file=${encodeURIComponent(which)}`, {
          headers: token ? { Authorization: 'Bearer ' + token } : {},
        });
        if (!res.ok) { toast('Không thể tải file (HTTP ' + res.status + ').', true); return; }
        const blob = await res.blob();
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a'); a.href = url; a.download = filename;
        document.body.appendChild(a); a.click(); a.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1500);
        toast('Đang tải ' + filename);
      }
      $('adminDownloadDylibBtn').addEventListener('click', () => downloadProtected('dylib', 'NexusKeyAuth.dylib'));
      $('adminDownloadSourceBtn').addEventListener('click', () => downloadProtected('source', 'NexusKeyAuth_Source.zip'));

      // Settings (SePay + Cron1s + Link4m)
      $('copyWebhookBtn').addEventListener('click', () => {
        navigator.clipboard.writeText($('webhookUrlText').textContent.trim());
        toast('Đã copy SePay Webhook URL!');
      });
      $('copyCronUrlBtn').addEventListener('click', () => {
        navigator.clipboard.writeText($('cronUrlText').textContent.trim());
        toast('Đã copy Link Cron1s SePay!');
      });
      $('runSepayCronBtn').addEventListener('click', async () => {
        const btn = $('runSepayCronBtn');
        btn.disabled = true;
        try {
          const { data } = await api('admin_run_sepay_cron', { method: 'POST', body: {} });
          if (!data.ok) { toast(data.error || 'Lỗi chạy Cron1s.', true); return; }
          toast(`Cron1s OK: +${data.credited || 0} đơn (${data.fetched || 0} GD, ${data.elapsed_ms || 0}ms)`);
          loadDashboard();
        } finally {
          btn.disabled = false;
        }
      });
      $('regenCronKeyBtn').addEventListener('click', async () => {
        if (!confirm('Đổi Key Cron mới? Link Cron1s cũ sẽ hết hiệu lực ngay.')) return;
        const { data } = await api('admin_save_settings', { method: 'POST', body: { regenerate_cron_key: true } });
        if (!data.ok) { toast(data.error || 'Lỗi đổi Key Cron.', true); return; }
        toast('Đã tạo Key Cron1s mới!'); loadDashboard();
      });

      $('settingsForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const { data } = await api('admin_save_settings', {
          method: 'POST',
          body: {
            site_name: $('siteNameInput').value.trim(),
            link4m_api_token: $('link4mTokenInput').value.trim(),
            link4m_api_url: $('link4mUrlInput').value.trim(),
            free_key_enabled: $('freeEnabledInput').checked,
            free_key_hours: Number($('freeHoursInput').value || 24),
            free_key_prefix: $('freePrefixInput').value.trim(),
            vip_key_prefix: $('vipPrefixInput').value.trim(),
            min_bypass_seconds: Number($('minWaitInput').value || 15),
            auto_purge_expired_days: Number($('autoPurgeDaysInput').value ?? 1),
            antiddos_max_rpm: Number($('antiddosRpmInput').value || 180),
            decrypt_key: $('decryptKeyInput').value.trim(),
            new_admin_password: $('newAdminPw').value,
            sepay_bank_code: $('sepayBankCode').value.trim(),
            sepay_account_number: $('sepayAccNo').value.trim(),
            sepay_account_name: $('sepayAccName').value.trim(),
            sepay_api_key: $('sepayApiKey').value.trim(),
            sepay_api_token: $('sepayApiToken').value.trim(),
            sepay_cron_interval: Number($('sepayCronInterval').value || 1),
            sepay_cron_enabled: $('sepayCronEnabled').checked,
            sepay_memo_prefix: $('sepayMemoPrefix').value.trim(),
            sepay_min_amount: Number($('sepayMinAmount').value || 10000),
            support_gmail: $('supportGmailInput').value.trim(),
            support_telegram: $('supportTelegramInput').value.trim(),
            telegram_group_url: $('telegramGroupInput').value.trim(),
            noel_notice_title: $('noelNoticeTitleInput').value.trim(),
            noel_notice_body: $('noelNoticeBodyInput').value.trim(),
            noel_notice_enabled: $('noelNoticeEnabledInput').checked,
          },
        });
        if (!data.ok) { toast(data.error || 'Lỗi lưu cấu hình.', true); return; }
        if (data.token) {
          token = data.token;
          localStorage.setItem('ks_admin_token', token);
        }
        $('newAdminPw').value = '';
        toast('Đã lưu toàn bộ cấu hình!'); loadDashboard();
      });

      $('testLink4mBtn').addEventListener('click', async () => {
        const { data } = await api('admin_test_link4m', {
          method: 'POST',
          body: { link4m_api_token: $('link4mTokenInput').value.trim(), link4m_api_url: $('link4mUrlInput').value.trim() },
        });
        if (!data.ok) toast(data.error || 'Test Link4m lỗi.', true);
        else toast('Link4m OK: ' + data.short_url);
      });

      // Logs & Anti-DDoS Firewall
      function renderLogs() {
        const blocks = state.security_blocks || [];
        const bBody = $('blockedIpsBody');
        if (bBody) {
          bBody.innerHTML = blocks.length ? blocks.map((b) => `<tr>
            <td data-label="IP bị chặn" class="mono"><strong>${esc(b.ip)}</strong></td>
            <td data-label="Lý do">${esc(b.reason)}</td>
            <td data-label="Số lần" class="mono">${esc(b.hits)}</td>
            <td data-label="Mở khoá lúc" class="mono">${esc(fmtTime(b.blocked_until))}</td>
            <td data-label="Thao tác" class="actions-cell"><button type="button" class="btn-xs btn-success" data-unblock-ip="${esc(b.ip)}">Gỡ chặn</button></td>
          </tr>`).join('') : '<tr><td colspan="5" style="text-align:center;color:var(--fg-muted);">Không có IP nào đang bị chặn.</td></tr>';
          bBody.querySelectorAll('[data-unblock-ip]').forEach((btn) => {
            btn.addEventListener('click', async () => {
              const ip = btn.getAttribute('data-unblock-ip');
              const { data } = await api('admin_unblock_ip', { method: 'POST', body: { ip } });
              if (!data.ok) toast(data.error || 'Lỗi gỡ chặn IP.', true);
              else { toast('Đã gỡ chặn IP ' + ip); loadDashboard(); }
            });
          });
        }

        const events = state.security_events || [];
        const eBody = $('securityEventsBody');
        if (eBody) {
          eBody.innerHTML = events.length ? events.map((ev) => `<tr>
            <td data-label="Thời gian" class="mono">${esc(fmtTime(ev.created_at))}</td>
            <td data-label="IP" class="mono">${esc(ev.ip)}</td>
            <td data-label="Hành động"><span class="pill ${ev.action === 'ip_blocked' ? 'pill-bad' : 'pill-warn'}">${esc(ev.action)}</span></td>
            <td data-label="Chi tiết">${esc(ev.reason)}</td>
          </tr>`).join('') : '<tr><td colspan="4" style="text-align:center;color:var(--fg-muted);">Chưa có sự kiện bảo mật nào.</td></tr>';
        }

        const logs = state.verify_logs || [];
        $('logsTableBody').innerHTML = logs.length ? logs.map((l) => `<tr>
          <td data-label="Thời gian" class="mono">${esc(fmtTime(l.created_at))}</td>
          <td data-label="Mã Key" class="mono"><strong>${esc(l.key_code)}</strong></td>
          <td data-label="Thiết bị" class="mono">${esc(l.hwid || '—')}</td>
          <td data-label="IP" class="mono">${esc(l.ip)}</td>
          <td data-label="Kết quả"><span class="pill ${l.result === 'valid' ? 'pill-ok' : 'pill-bad'}">${esc(l.result)}</span></td>
          <td data-label="Chi tiết">${esc(l.message)}</td>
        </tr>`).join('') : '<tr><td colspan="6" style="text-align:center;color:var(--fg-muted);">Chưa có nhật ký nào.</td></tr>';
      }
      $('clearSecLogsBtn')?.addEventListener('click', async () => {
        if (!confirm('Xoá toàn bộ nhật ký sự kiện bảo mật?')) return;
        await api('admin_clear_security_logs', { method: 'POST', body: {} }); toast('Đã xoá nhật ký bảo mật!'); loadDashboard();
      });
      $('clearLogsBtn').addEventListener('click', async () => {
        if (!confirm('Xoá toàn bộ nhật ký xác thực?')) return;
        await api('admin_clear_logs', { method: 'POST', body: {} }); toast('Đã xoá nhật ký!'); loadDashboard();
      });

      // Boot check
      (async () => {
        const { data } = await api('admin_status');
        if (data.ok && data.authenticated) { showApp(); loadDashboard(); }
        else showLogin();
      })();
    })();
  </script>
</body>
</html>
