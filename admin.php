<?php
declare(strict_types=1);
require_once __DIR__ . '/core.php';
$siteName = ks_get_setting($ksPdo, 'site_name', 'NEXUS KEY SERVER');
$e = fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Console — <?= $e($siteName) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg: #f3f6fc;
      --surface: rgba(255, 255, 255, 0.82);
      --surface-subtle: rgba(255, 255, 255, 0.58);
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
      --shadow-card: 0 2px 6px rgba(15, 23, 42, 0.04), 0 12px 30px rgba(15, 23, 42, 0.055), inset 0 1px 0 rgba(255,255,255,0.96);
      --font-sans: 'Segoe UI Variable', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
      --font-mono: 'JetBrains Mono', ui-monospace, monospace;
      --radius: 15px;
      --ease-win: cubic-bezier(0.16, 1, 0.3, 1);
    }
    *, *::before, *::after { box-sizing: border-box; }
    html, body {
      margin: 0; padding: 0; min-height: 100vh;
      font-family: var(--font-sans); font-size: 14.5px; line-height: 1.5; color: var(--fg);
      background:
        radial-gradient(640px 420px at 8% 6%, rgba(191, 219, 254, 0.65), transparent 70%),
        radial-gradient(580px 400px at 94% 10%, rgba(221, 214, 254, 0.52), transparent 68%),
        var(--bg);
      background-attachment: fixed;
    }
    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after { transition: none !important; animation: none !important; }
    }
    @keyframes winEnter {
      from { opacity: 0; transform: translateY(12px) scale(0.99); }
      to   { opacity: 1; transform: translateY(0) scale(1); }
    }
    :focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
    a { color: var(--accent); text-decoration: none; }
    a:hover { text-decoration: underline; }
    .hidden { display: none !important; }

    .topbar {
      position: sticky; top: 0; z-index: 25;
      background: rgba(248, 250, 255, 0.80);
      backdrop-filter: blur(26px) saturate(190%);
      -webkit-backdrop-filter: blur(26px) saturate(190%);
      border-bottom: 1px solid var(--border);
    }
    .topbar-inner {
      max-width: 1240px; margin: 0 auto; padding: 11px 18px;
      display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
    }
    .brand { display: flex; align-items: center; gap: 10px; font-weight: 800; }
    .brand-icon {
      width: 38px; height: 38px; border-radius: 10px;
      background: linear-gradient(145deg, #0078d4, #005a9e);
      color: #ffffff; display: grid; place-items: center;
      box-shadow: 0 4px 12px rgba(0, 103, 192, 0.25), inset 0 1px 0 rgba(255,255,255,0.3);
    }

    button, .btn {
      font: inherit; font-weight: 600; font-size: 0.85rem;
      min-height: 40px; padding: 0 14px; border-radius: 9px;
      border: 1px solid var(--border-strong); border-bottom-color: rgba(15, 23, 42, 0.22);
      background: rgba(255, 255, 255, 0.85); color: var(--fg);
      cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 6px;
      box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04), inset 0 1px 0 rgba(255,255,255,0.9);
      transition: background 170ms var(--ease-win), box-shadow 170ms var(--ease-win), transform 130ms var(--ease-win);
      text-decoration: none;
    }
    button:hover, .btn:hover { background: #ffffff; border-color: rgba(0, 103, 192, 0.3); box-shadow: 0 4px 12px rgba(15, 23, 42, 0.07); text-decoration: none; }
    button:active, .btn:active { transform: scale(0.985); }
    button:disabled { opacity: 0.55; cursor: not-allowed; }
    .btn-primary {
      background: linear-gradient(180deg, #0b73d1 0%, var(--accent) 100%);
      color: #ffffff; border-color: #005a9e;
      box-shadow: 0 2px 8px rgba(0, 103, 192, 0.24), inset 0 1px 0 rgba(255,255,255,0.28);
    }
    .btn-primary:hover { background: linear-gradient(180deg, #0067c0 0%, var(--accent-hover) 100%); }
    .btn-subtle { background: var(--accent-soft); border-color: rgba(0, 103, 192, 0.22); color: var(--accent); box-shadow: none; }
    .btn-danger { background: var(--danger-bg); border-color: rgba(196, 43, 28, 0.24); color: var(--danger); box-shadow: none; }
    .btn-amber { background: var(--warn-bg); border-color: rgba(138, 80, 0, 0.24); color: var(--warn); box-shadow: none; }
    .btn-success { background: var(--success-bg); border-color: rgba(15, 123, 15, 0.24); color: var(--success); box-shadow: none; }
    .btn-xs { min-height: 31px; padding: 0 10px; font-size: 0.76rem; border-radius: 7px; }

    .login-wrap { max-width: 430px; margin: 78px auto; padding: 0 18px; }
    .container { max-width: 1240px; margin: 0 auto; padding: 22px 18px 60px; }

    .card {
      position: relative; overflow: hidden;
      background: var(--surface);
      backdrop-filter: blur(24px) saturate(180%);
      -webkit-backdrop-filter: blur(24px) saturate(180%);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 20px; margin-bottom: 16px;
      box-shadow: var(--shadow-card);
      animation: winEnter 440ms var(--ease-win) both;
    }
    .card::before {
      content: ''; position: absolute; inset: 0; pointer-events: none;
      background: radial-gradient(360px circle at var(--mx, 50%) var(--my, -20%), rgba(0, 103, 192, 0.055), transparent 65%);
      opacity: 0; transition: opacity 220ms ease;
    }
    .card:hover::before { opacity: 1; }
    .card > * { position: relative; z-index: 1; }

    .kpi-grid { display: grid; grid-template-columns: repeat(6, 1fr); gap: 10px; margin-bottom: 16px; }
    @media (max-width: 980px) { .kpi-grid { grid-template-columns: repeat(3, 1fr); } }
    @media (max-width: 560px) { .kpi-grid { grid-template-columns: repeat(2, 1fr); } }
    .kpi {
      background: var(--surface); backdrop-filter: blur(18px);
      border: 1px solid var(--border); border-radius: 13px; padding: 14px;
      box-shadow: var(--shadow-card);
      transition: transform 180ms var(--ease-win);
    }
    .kpi:hover { transform: translateY(-2px); }
    .kpi-l { font-size: 0.72rem; font-weight: 700; color: var(--fg-muted); text-transform: uppercase; letter-spacing: 0.04em; }
    .kpi-v { font-size: 1.4rem; font-weight: 800; font-family: var(--font-mono); margin-top: 3px; }

    .nav-tabs { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 16px; background: rgba(255,255,255,0.58); padding: 5px; border-radius: 12px; border: 1px solid var(--border); width: fit-content; }
    .nav-tab { min-height: 38px; padding: 0 15px; border: none; background: transparent; box-shadow: none; color: var(--fg-muted); border-radius: 8px; }
    .nav-tab:hover { background: rgba(255,255,255,0.7); color: var(--fg); box-shadow: none; }
    .nav-tab.active { background: #ffffff; color: var(--accent); font-weight: 700; box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08); }

    .form-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; }
    @media (max-width: 900px) { .form-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 540px) { .form-grid { grid-template-columns: 1fr; } }
    .col-2 { grid-column: span 2; }
    @media (max-width: 540px) { .col-2 { grid-column: span 1; } }

    label { display: block; font-size: 0.78rem; font-weight: 600; color: #334155; margin-bottom: 5px; }
    input, select, textarea {
      width: 100%; min-height: 42px; padding: 9px 12px; border-radius: 8px;
      border: 1px solid var(--border-strong); border-bottom: 1.5px solid rgba(15, 23, 42, 0.3);
      background: rgba(255,255,255,0.9); color: var(--fg);
      font-family: inherit; font-size: 0.88rem;
      transition: border-color 160ms ease, box-shadow 160ms ease, background 160ms ease;
    }
    input:focus, select:focus, textarea:focus {
      outline: none; background: #ffffff;
      border-color: rgba(0, 103, 192, 0.32); border-bottom: 2px solid var(--accent);
      box-shadow: 0 3px 10px rgba(0, 103, 192, 0.11);
    }
    input.mono, textarea.mono { font-family: var(--font-mono); font-size: 0.82rem; }
    textarea { min-height: 92px; resize: vertical; }

    .infobar {
      display: flex; align-items: center; gap: 9px;
      padding: 10px 13px; border-radius: 10px;
      background: var(--info-bg); border: 1px solid rgba(0, 103, 192, 0.18);
      color: #003e7c; font-size: 0.82rem; margin-bottom: 14px;
    }

    .toolbar { display: flex; gap: 8px; align-items: center; justify-content: space-between; flex-wrap: wrap; margin-bottom: 12px; }
    .filter-pills { display: flex; gap: 6px; flex-wrap: wrap; }
    .fpill { min-height: 32px; padding: 0 12px; font-size: 0.78rem; border-radius: 999px; }
    .fpill.active { background: var(--accent); color: #ffffff; border-color: var(--accent); font-weight: 700; }

    .table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 0.83rem; }
    th, td { text-align: left; padding: 10px; border-bottom: 1px solid var(--border); vertical-align: middle; }
    th { font-size: 0.72rem; color: var(--fg-muted); text-transform: uppercase; letter-spacing: 0.04em; white-space: nowrap; background: rgba(243, 246, 252, 0.65); }
    tbody tr:hover { background: rgba(0, 103, 192, 0.03); }
    .mono { font-family: var(--font-mono); }

    .tag {
      display: inline-flex; align-items: center; padding: 2px 9px; border-radius: 999px;
      font-size: 0.72rem; font-weight: 700; font-family: var(--font-mono); white-space: nowrap;
    }
    .tag-active, .tag-valid { background: var(--success-bg); color: var(--success); }
    .tag-pending { background: var(--info-bg); color: var(--info); }
    .tag-locked { background: var(--danger-bg); color: var(--danger); }
    .tag-expired, .tag-invalid, .tag-device_mismatch, .tag-hwid_mismatch { background: var(--warn-bg); color: var(--warn); }
    .tag-vip { background: var(--warn-bg); color: #8a5000; }
    .tag-free { background: var(--info-bg); color: var(--info); }

    .act-group { display: flex; gap: 5px; flex-wrap: wrap; }
    .created-box {
      margin-top: 12px; padding: 13px; border-radius: 11px;
      background: var(--success-bg); border: 1px solid rgba(15, 123, 15, 0.24);
    }

    #snowCanvas { position: fixed; inset: 0; width: 100%; height: 100%; pointer-events: none; z-index: 15; }
    .container, .login-wrap { position: relative; z-index: 20; }
    @keyframes twinkle {
      0%, 100% { opacity: 1; transform: scale(1); }
      50%      { opacity: 0.42; transform: scale(0.84); }
    }
    .noel-garland {
      position: relative; height: 10px; width: 100%; overflow: hidden;
      display: flex; align-items: flex-start; justify-content: space-around;
      background: linear-gradient(180deg, rgba(15,23,42,0.03), transparent);
      border-top: 1px solid rgba(15,23,42,0.05); pointer-events: none;
    }
    .bulb { width: 6px; height: 8px; border-radius: 50% 50% 55% 55%; margin-top: 1px; animation: twinkle 2.6s ease-in-out infinite; }
    .bulb.r { background: #ef4444; box-shadow: 0 0 7px rgba(239,68,68,0.65); }
    .bulb.g { background: #22c55e; box-shadow: 0 0 7px rgba(34,197,94,0.65); animation-delay: 0.55s; }
    .bulb.y { background: #f59e0b; box-shadow: 0 0 7px rgba(245,158,11,0.65); animation-delay: 1.1s; }
    .bulb.b { background: #38bdf8; box-shadow: 0 0 7px rgba(56,189,248,0.65); animation-delay: 1.65s; }
    .app-admin-thumb {
      width: 96px; height: 60px; border-radius: 9px; object-fit: cover;
      border: 1px solid var(--border); background: #e0f2fe; display: block; flex-shrink: 0;
    }
    .app-admin-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; }
    @media (max-width: 820px) { .app-admin-grid { grid-template-columns: 1fr; } }
    .app-admin-card {
      display: flex; gap: 12px; align-items: flex-start;
      padding: 12px; border-radius: 12px;
      background: rgba(255,255,255,0.75); border: 1px solid var(--border);
    }

    #toast {
      position: fixed; bottom: 22px; right: 22px; z-index: 90;
      padding: 12px 18px; border-radius: 12px;
      background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(20px);
      border: 1px solid rgba(15, 123, 15, 0.28); color: var(--success);
      font-size: 0.85rem; font-weight: 700;
      box-shadow: 0 12px 32px rgba(15, 23, 42, 0.14);
    }
    #toast.err { border-color: rgba(196, 43, 28, 0.35); color: var(--danger); }
  </style>
</head>
<body>
  <canvas id="snowCanvas" aria-hidden="true"></canvas>
  <header class="topbar">
    <div class="topbar-inner">
      <div class="brand">
        <div class="brand-icon" aria-hidden="true">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
          </svg>
        </div>
        <div>
          <div style="font-size:0.96rem;">ADMIN CONSOLE · <?= $e($siteName) ?></div>
          <div style="font-size:0.74rem; color:var(--fg-muted); font-weight:500;">Quản trị License Key, Kho App &amp; Dylib iOS (Admin Only)</div>
        </div>
      </div>

      <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
        <button type="button" id="toggleSnowBtn" class="btn btn-xs" aria-pressed="true">Tuyết rơi</button>
        <a href="index.php" class="btn btn-xs">Trang GetKey</a>
        <a href="api-server.php" class="btn btn-subtle btn-xs">API Key Server</a>
        <button type="button" id="logoutBtn" class="btn-danger btn-xs hidden">Đăng xuất</button>
      </div>
    </div>
    <div class="noel-garland" aria-hidden="true">
      <span class="bulb r"></span><span class="bulb g"></span><span class="bulb y"></span><span class="bulb b"></span>
      <span class="bulb r"></span><span class="bulb g"></span><span class="bulb y"></span><span class="bulb b"></span>
      <span class="bulb r"></span><span class="bulb g"></span><span class="bulb y"></span><span class="bulb b"></span>
      <span class="bulb r"></span><span class="bulb g"></span><span class="bulb y"></span><span class="bulb b"></span>
    </div>
  </header>

  <!-- Separate Admin Login Panel -->
  <section id="loginPanel" class="login-wrap">
    <form class="card" id="loginForm">
      <h1 style="margin:0 0 6px; font-size:1.35rem; font-weight:800;">Đăng Nhập Quản Trị</h1>
      <p style="margin:0 0 18px; color:var(--fg-muted); font-size:0.87rem;">Khu vực riêng dành cho Admin tạo, khoá, gia hạn Key (1 Key = 1 thiết bị) và cấu hình API Token Link4m.</p>
      <div style="margin-bottom:14px;">
        <label for="adminPwInput">Mật khẩu Admin</label>
        <input type="password" id="adminPwInput" placeholder="Nhập mật khẩu quản trị..." autocomplete="current-password" required>
      </div>
      <button type="submit" class="btn-primary" id="loginBtn" style="width:100%; min-height:44px;">Mở Bảng Quản Trị</button>
    </form>
  </section>

  <!-- Admin Application -->
  <main id="adminApp" class="container hidden">
    <div class="kpi-grid">
      <div class="kpi"><div class="kpi-l">Tổng Key</div><div class="kpi-v" id="kpiTotal">0</div></div>
      <div class="kpi"><div class="kpi-l">Hoạt động</div><div class="kpi-v" style="color:var(--success);" id="kpiActive">0</div></div>
      <div class="kpi"><div class="kpi-l">Key Free</div><div class="kpi-v" style="color:var(--info);" id="kpiFree">0</div></div>
      <div class="kpi"><div class="kpi-l">Key VIP</div><div class="kpi-v" style="color:var(--warn);" id="kpiVip">0</div></div>
      <div class="kpi"><div class="kpi-l">Đang khoá</div><div class="kpi-v" style="color:var(--danger);" id="kpiLocked">0</div></div>
      <div class="kpi"><div class="kpi-l">Lượt Verify</div><div class="kpi-v" id="kpiVerifies">0</div></div>
    </div>

    <div class="nav-tabs" role="tablist">
      <button type="button" class="nav-tab active" data-tab="keys">Quản Lý Key</button>
      <button type="button" class="nav-tab" data-tab="apps">Quản Lý App</button>
      <button type="button" class="nav-tab" data-tab="dylib">Dylib Key iOS (Chỉ Admin)</button>
      <button type="button" class="nav-tab" data-tab="settings">Cấu Hình Link4m &amp; Hệ Thống</button>
      <button type="button" class="nav-tab" data-tab="logs">Nhật Ký Verify API</button>
    </div>

    <!-- Tab 1: Keys Management -->
    <section id="tabKeys">
      <form class="card" id="createKeyForm">
        <div style="font-weight:700; font-size:1.02rem; margin-bottom:10px;">Tạo Key Mới (Đơn hoặc Hàng Loạt)</div>
        <div class="infobar">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
          </svg>
          <span>Mặc định <strong>1 Key = 1 Thiết bị</strong> — hệ thống tự động lưu cố định thiết bị khi kích hoạt lần đầu.</span>
        </div>

        <div class="form-grid">
          <div>
            <label for="newKeyType">Loại Key</label>
            <select id="newKeyType">
              <option value="vip">VIP</option>
              <option value="free">Free</option>
            </select>
          </div>
          <div>
            <label for="newKeyPrefix">Tiền tố (Prefix)</label>
            <input type="text" id="newKeyPrefix" class="mono" value="VIP" placeholder="VIP / FREE">
          </div>
          <div>
            <label for="newKeyQty">Số lượng (1–100)</label>
            <input type="number" id="newKeyQty" min="1" max="100" value="1">
          </div>
          <div>
            <label for="newKeyDuration">Thời hạn</label>
            <select id="newKeyDuration">
              <option value="1">1 giờ</option>
              <option value="24" selected>1 ngày (24h)</option>
              <option value="72">3 ngày</option>
              <option value="168">7 ngày</option>
              <option value="720">30 ngày</option>
              <option value="2160">90 ngày</option>
              <option value="0">Vĩnh viễn</option>
              <option value="-1">Tuỳ chỉnh (giờ)</option>
            </select>
          </div>
          <div id="customHoursWrap" class="hidden">
            <label for="newKeyCustomHours">Số giờ tuỳ chỉnh</label>
            <input type="number" id="newKeyCustomHours" min="1" value="48">
          </div>
          <div>
            <label for="newKeyCustom">Mã Key tuỳ chỉnh (1 key)</label>
            <input type="text" id="newKeyCustom" class="mono" placeholder="VD: VIP-QUANGDAT">
          </div>
          <div>
            <label for="newKeyNote">Ghi chú</label>
            <input type="text" id="newKeyNote" placeholder="VD: Khách A mua 30 ngày">
          </div>
          <div class="col-2" style="display:flex; align-items:end; gap:12px; flex-wrap:wrap;">
            <label style="display:flex; align-items:center; gap:8px; margin:0; min-height:42px; cursor:pointer;">
              <input type="checkbox" id="newKeyFirstUse" style="width:18px; min-height:18px;">
              <span>Kích hoạt đếm giờ khi đăng nhập lần đầu</span>
            </label>
          </div>
          <div style="display:flex; align-items:end;">
            <button type="submit" class="btn-primary" id="createKeyBtn" style="width:100%;">+ Tạo Key Ngay</button>
          </div>
        </div>

        <div id="createdOutputBox" class="created-box hidden">
          <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:8px;">
            <strong style="color:var(--success);" id="createdOutputTitle">Đã tạo Key mới</strong>
            <button type="button" class="btn-xs btn-primary" id="copyCreatedBtn">Copy Tất Cả</button>
          </div>
          <textarea id="createdOutputText" class="mono" readonly></textarea>
        </div>
      </form>

      <div class="card">
        <div class="toolbar">
          <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center; flex:1;">
            <input type="text" id="searchKeyInput" class="mono" placeholder="Tìm mã Key, ghi chú..." style="max-width:280px; min-height:36px;">
            <div class="filter-pills">
              <button type="button" class="fpill active" data-filter="all">Tất cả</button>
              <button type="button" class="fpill" data-filter="active">Hoạt động</button>
              <button type="button" class="fpill" data-filter="free">Free</button>
              <button type="button" class="fpill" data-filter="vip">VIP</button>
              <button type="button" class="fpill" data-filter="locked">Đã khoá</button>
              <button type="button" class="fpill" data-filter="expired">Hết hạn</button>
            </div>
          </div>
          <div style="display:flex; gap:6px;">
            <button type="button" class="btn-xs" id="refreshBtn">Tải lại</button>
            <button type="button" class="btn-xs btn-danger" id="purgeExpiredBtn">Xoá Key hết hạn</button>
          </div>
        </div>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Mã Key</th>
                <th>Loại</th>
                <th>Trạng thái</th>
                <th>Thời hạn / Còn lại</th>
                <th>Thiết bị (1/1)</th>
                <th>Ghi chú / Verify</th>
                <th>Thao tác</th>
              </tr>
            </thead>
            <tbody id="keysTableBody">
              <tr><td colspan="7" style="color:var(--fg-muted);">Đang tải danh sách Key...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </section>

    <!-- Tab: App Showcase Manager -->
    <section id="tabApps" class="hidden">
      <form class="card" id="appForm">
        <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:10px;">
          <div style="font-weight:700; font-size:1.02rem;" id="appFormTitle">Thêm Ứng Dụng Mới (Dùng Chung Key)</div>
          <button type="button" class="btn-xs hidden" id="cancelEditAppBtn">Huỷ sửa</button>
        </div>
        <div class="infobar">
          <span>Tất cả ứng dụng thêm tại đây sẽ hiển thị dạng khung ảnh trên trang chủ. Khách bấm vào ảnh sẽ thấy ảnh minh hoạ, nút <strong>Tải xuống</strong> và nút <strong>Get Key</strong> (dùng chung Key toàn hệ thống).</span>
        </div>
        <input type="hidden" id="appEditId" value="0">

        <div class="form-grid">
          <div>
            <label for="appName">Tên ứng dụng *</label>
            <input type="text" id="appName" placeholder="VD: Nexus Patch iOS" required>
          </div>
          <div>
            <label for="appSubtitle">Dòng mô tả ngắn</label>
            <input type="text" id="appSubtitle" placeholder="VD: Bản Noel siêu mượt">
          </div>
          <div>
            <label for="appPlatform">Nền tảng</label>
            <input type="text" id="appPlatform" value="iOS · IPA" placeholder="iOS · IPA / Android · APK">
          </div>
          <div>
            <label for="appVersion">Phiên bản</label>
            <input type="text" id="appVersion" class="mono" value="1.0" placeholder="VD: 2.0">
          </div>
          <div>
            <label for="appBadge">Nhãn góc ảnh</label>
            <input type="text" id="appBadge" value="Dùng chung Key" placeholder="VD: Dùng chung Key">
          </div>
          <div>
            <label for="appSortOrder">Thứ tự hiển thị</label>
            <input type="number" id="appSortOrder" value="0">
          </div>
          <div>
            <label for="appActive">Trạng thái hiển thị</label>
            <select id="appActive">
              <option value="1">Hiển thị công khai</option>
              <option value="0">Đang ẩn</option>
            </select>
          </div>
          <div>
            <label for="appImageFile">Tải ảnh minh hoạ từ máy (tối đa 5MB)</label>
            <input type="file" id="appImageFile" accept="image/png,image/jpeg,image/webp,image/gif" style="padding:6px 9px;">
          </div>
          <div class="col-2">
            <label for="appImageUrl">Link ảnh minh hoạ (tự điền khi tải ảnh lên)</label>
            <input type="text" id="appImageUrl" class="mono" placeholder="https://... hoặc media.php?f=...">
          </div>
          <div class="col-2" style="display:flex; align-items:center; gap:12px;">
            <img id="appImagePreview" src="" alt="Xem trước ảnh app" class="app-admin-thumb hidden">
            <span id="appUploadStatus" style="font-size:0.8rem; color:var(--fg-muted);">Chọn file ảnh PNG/JPG/WEBP hoặc dán link ảnh trực tiếp.</span>
          </div>
          <div class="col-2">
            <label for="appDownloadUrl">Link Tải Xuống (IPA / APK / Drive / Mediafire...)</label>
            <input type="text" id="appDownloadUrl" class="mono" placeholder="https://...">
          </div>
          <div class="col-2">
            <label for="appGetKeyUrl">Link Get Key riêng (bỏ trống = dùng trang GetKey Free 24h của web)</label>
            <input type="text" id="appGetKeyUrl" class="mono" placeholder="Để trống nếu dùng chung trang GetKey chính">
          </div>
          <div class="col-2" style="grid-column: 1 / -1;">
            <label for="appDesc">Mô tả chi tiết hiển thị khi bấm vào khung ảnh</label>
            <textarea id="appDesc" placeholder="Nhập thông tin hướng dẫn cài đặt, tính năng nổi bật..."></textarea>
          </div>
        </div>

        <div style="display:flex; gap:10px; justify-content:flex-end; margin-top:14px;">
          <button type="submit" class="btn-primary" id="saveAppBtn">+ Lưu Ứng Dụng</button>
        </div>
      </form>

      <div class="card">
        <div class="toolbar">
          <strong>Danh Sách Ứng Dụng Hiện Có</strong>
          <button type="button" class="btn-xs" id="refreshAppsBtn">Tải lại</button>
        </div>
        <div id="appsAdminList" class="app-admin-grid">
          <div style="color:var(--fg-muted); font-size:0.85rem;">Đang tải danh sách ứng dụng...</div>
        </div>
      </div>
    </section>

    <!-- Tab: Admin-Only iOS Key Dylib Download -->
    <section id="tabDylib" class="hidden">
      <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:12px;">
          <strong style="font-size:1.05rem;">Tải NexusKeyAuth.dylib (Chỉ Admin nhìn thấy)</strong>
          <span class="tag tag-locked">Đã ẩn khỏi khách thường</span>
        </div>
        <div class="infobar">
          <span>Nút tải Dylib đã được <strong>ẩn hoàn toàn</strong> khỏi trang chủ và trang API công khai. Endpoint <code>download.php</code> cũng yêu cầu phiên đăng nhập Admin hợp lệ (khách gọi vào sẽ bị chặn HTTP 401).</span>
        </div>

        <div class="kpi-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom:16px;">
          <div class="kpi"><div class="kpi-l">Dung lượng</div><div class="kpi-v" style="font-size:1.1rem;" id="dylibSizeVal">--</div></div>
          <div class="kpi"><div class="kpi-l">Kiến trúc</div><div class="kpi-v" style="font-size:1.1rem;">arm64 · iOS 13+</div></div>
          <div class="kpi"><div class="kpi-l">Build lúc (VN)</div><div class="kpi-v" style="font-size:0.95rem;" id="dylibBuiltVal">--</div></div>
        </div>

        <div style="font-size:0.78rem; color:var(--fg-muted); font-family:var(--font-mono); margin-bottom:14px; word-break:break-all;">
          SHA-256: <span id="dylibShaVal">--</span>
        </div>

        <div style="display:flex; gap:10px; flex-wrap:wrap;">
          <button type="button" class="btn-primary" id="adminDownloadDylibBtn">Tải NexusKeyAuth.dylib (.dylib)</button>
          <button type="button" class="btn-subtle" id="adminDownloadSourceBtn">Tải Mã Nguồn Dylib (.zip)</button>
          <a href="api-server.php#download-dylib" class="btn">Xem mục Dylib trên trang API →</a>
        </div>
      </div>
    </section>

    <!-- Tab 2: Link4m & System Settings -->
    <section id="tabSettings" class="hidden">
      <form class="card" id="settingsForm">
        <div style="font-weight:700; font-size:1.02rem; margin-bottom:4px;">Cấu Hình Link4m &amp; Hệ Thống</div>
        <p style="color:var(--fg-muted); font-size:0.84rem; margin:0 0 14px;">Dán API Token từ tài khoản <strong>Link4m</strong> của bạn vào bên dưới, bấm <strong>Lưu Cấu Hình</strong> và <strong>Test Link4m Ngay</strong> để kiểm tra.</p>

        <div class="form-grid">
          <div class="col-2">
            <label for="link4mTokenInput">API Token Link4m (để trống nếu giữ nguyên)</label>
            <input type="text" id="link4mTokenInput" class="mono" placeholder="Dán API Token Link4m...">
          </div>
          <div class="col-2">
            <label for="link4mUrlInput">Link4m API URL Template</label>
            <input type="text" id="link4mUrlInput" class="mono" value="https://link4m.co/api-shorten/v2?api={token}&url={url}">
          </div>
          <div>
            <label for="freeEnabledSelect">Cấp Key Free qua Link4m</label>
            <select id="freeEnabledSelect">
              <option value="1">Đang bật</option>
              <option value="0">Tạm tắt bảo trì</option>
            </select>
          </div>
          <div>
            <label for="freeHoursInput">Thời hạn Key Free (giờ)</label>
            <input type="number" id="freeHoursInput" min="1" max="720" value="24">
          </div>
          <div>
            <label for="minBypassInput">Chống bypass tối thiểu (giây)</label>
            <input type="number" id="minBypassInput" min="0" max="180" value="15">
          </div>
          <div>
            <label for="freePrefixInput">Tiền tố Key Free</label>
            <input type="text" id="freePrefixInput" class="mono" value="FREE">
          </div>
          <div>
            <label for="vipPrefixInput">Tiền tố Key VIP</label>
            <input type="text" id="vipPrefixInput" class="mono" value="VIP">
          </div>
          <div>
            <label for="siteNameInput">Tên hệ thống</label>
            <input type="text" id="siteNameInput" value="NEXUS KEY SERVER">
          </div>
          <div class="col-2">
            <label for="decryptKeyInput">Khóa giải mã trả về khi Verify (decrypt_key)</label>
            <div style="display:flex; gap:8px;">
              <input type="text" id="decryptKeyInput" class="mono">
              <button type="button" id="randDecryptBtn" class="btn-subtle">Đổi ngẫu nhiên</button>
            </div>
          </div>
          <div class="col-2">
            <label for="publicApiNoteInput">Ghi chú hiển thị trên trang API Key Server</label>
            <input type="text" id="publicApiNoteInput">
          </div>
          <div class="col-2">
            <label for="newAdminPwInput">Đổi mật khẩu Admin mới (tuỳ chọn, ≥ 6 ký tự)</label>
            <input type="password" id="newAdminPwInput" placeholder="Bỏ trống nếu không đổi">
          </div>
        </div>

        <div style="display:flex; gap:10px; justify-content:flex-end; margin-top:16px; flex-wrap:wrap;">
          <button type="button" class="btn-subtle" id="testLink4mBtn">Test Link4m Ngay</button>
          <button type="submit" class="btn-primary" id="saveSettingsBtn">Lưu Cấu Hình</button>
        </div>
        <div id="link4mTestOut" class="hidden created-box mono" style="font-size:0.8rem; word-break:break-all;"></div>
      </form>
    </section>

    <!-- Tab 3: Verify Logs -->
    <section id="tabLogs" class="hidden">
      <div class="card">
        <div class="toolbar">
          <strong>Nhật Ký Xác Thực API Gần Đây</strong>
          <div style="display:flex; gap:6px;">
            <button type="button" class="btn-xs" id="refreshLogsBtn">Tải lại</button>
            <button type="button" class="btn-xs btn-danger" id="clearLogsBtn">Xoá log</button>
          </div>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Thời gian</th>
                <th>Key</th>
                <th>Thiết bị</th>
                <th>IP</th>
                <th>Kết quả</th>
                <th>Chi tiết</th>
              </tr>
            </thead>
            <tbody id="logsTableBody">
              <tr><td colspan="6" style="color:var(--fg-muted);">Chưa có lượt xác thực nào.</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </section>
  </main>

  <div id="toast" class="hidden" role="status" aria-live="polite"></div>

  <script>
    (() => {
      const TOKEN_KEY = 'ks_admin_bearer';
      let token = localStorage.getItem(TOKEN_KEY) || '';
      let allKeys = [];
      let activeFilter = 'all';
      let toastTimer = null;
      const $ = (id) => document.getElementById(id);

      if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.querySelectorAll('.card').forEach((card) => {
          card.addEventListener('pointermove', (e) => {
            const r = card.getBoundingClientRect();
            card.style.setProperty('--mx', (e.clientX - r.left) + 'px');
            card.style.setProperty('--my', (e.clientY - r.top) + 'px');
          });
        });
      }

      function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, (c) => ({
          '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[c]));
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
        toast('Đã copy!');
      }

      async function api(action, body = null) {
        const headers = {};
        if (token) headers['Authorization'] = 'Bearer ' + token;
        const opts = { method: body !== null ? 'POST' : 'GET', headers, credentials: 'same-origin' };
        if (body !== null) {
          headers['Content-Type'] = 'application/json';
          opts.body = JSON.stringify(body);
        }
        const res = await fetch('api.php?action=' + encodeURIComponent(action), opts);
        const data = await res.json().catch(() => ({ ok: false, error: 'HTTP ' + res.status }));
        if (res.status === 401 && action !== 'admin_login') {
          token = '';
          localStorage.removeItem(TOKEN_KEY);
          showLogin();
        }
        if (!res.ok || data.ok === false) {
          throw new Error(data.error || 'Yêu cầu thất bại');
        }
        return data;
      }

      function showLogin() {
        $('adminApp').classList.add('hidden');
        $('logoutBtn').classList.add('hidden');
        $('loginPanel').classList.remove('hidden');
      }

      function fmtLeft(k) {
        if (k.is_lifetime) return 'Vĩnh viễn';
        if (k.state === 'pending') return `Chưa kích hoạt (${k.duration_label})`;
        if (k.state === 'expired') return 'Hết hạn';
        if (k.remaining_human) return k.remaining_human;
        const sec = Number(k.remaining_seconds || 0);
        if (sec >= 86400) return `${Math.floor(sec / 86400)}n ${Math.floor((sec % 86400) / 3600)}g`;
        if (sec >= 3600) return `${Math.floor(sec / 3600)}g ${Math.floor((sec % 3600) / 60)}p`;
        return Math.max(1, Math.floor(sec / 60)) + 'p';
      }

      function shortDev(d) {
        const s = String(d || '');
        if (!s) return '';
        return s.length > 14 ? s.slice(0, 6) + '…' + s.slice(-4) : s;
      }

      function renderKeys() {
        const q = $('searchKeyInput').value.trim().toLowerCase();
        const filtered = allKeys.filter((k) => {
          if (activeFilter === 'active' && k.state !== 'active' && k.state !== 'pending') return false;
          if (activeFilter === 'free' && k.key_type !== 'free') return false;
          if (activeFilter === 'vip' && k.key_type !== 'vip') return false;
          if (activeFilter === 'locked' && !k.is_locked) return false;
          if (activeFilter === 'expired' && k.state !== 'expired') return false;
          if (q) {
            const hay = `${k.key_code} ${k.device_id || ''} ${k.note}`.toLowerCase();
            if (!hay.includes(q)) return false;
          }
          return true;
        });

        const tbody = $('keysTableBody');
        if (!filtered.length) {
          tbody.innerHTML = '<tr><td colspan="7" style="color:var(--fg-muted);">Không có Key nào phù hợp.</td></tr>';
          return;
        }
        tbody.innerHTML = filtered.map((k) => {
          const stLabel = { active: 'Hoạt động', pending: 'Chờ kích hoạt', locked: 'Đã khoá', expired: 'Hết hạn' }[k.state] || k.state;
          const lockText = k.is_locked ? 'Mở khoá' : 'Khoá';
          const lockCls = k.is_locked ? 'btn-success' : 'btn-amber';
          const bound = Boolean(k.device_bound || Number(k.bound_devices) > 0);
          return `<tr>
            <td class="mono" style="font-weight:700; white-space:nowrap;">${esc(k.key_code)}</td>
            <td><span class="tag tag-${k.key_type === 'vip' ? 'vip' : 'free'}">${esc(k.key_type.toUpperCase())}</span></td>
            <td><span class="tag tag-${esc(k.state)}">${esc(stLabel)}</span>${k.lock_reason ? `<div style="font-size:0.72rem; color:var(--danger);">${esc(k.lock_reason)}</div>` : ''}</td>
            <td class="mono" style="white-space:nowrap; font-size:0.79rem;">${esc(fmtLeft(k))}${k.expires_vn && !k.is_lifetime ? `<div style="color:var(--fg-muted); font-size:0.72rem;">${esc(k.expires_vn)}</div>` : ''}</td>
            <td style="font-size:0.77rem;">${bound ? `<span class="tag tag-active" title="${esc(k.device_id || k.hwid || '')}">Đã gắn 1/1</span><div class="mono" style="color:var(--fg-muted); font-size:0.7rem;">${esc(shortDev(k.device_id || k.hwid))}</div>` : `<span class="tag tag-pending">Chưa gắn máy</span>`}</td>
            <td style="font-size:0.78rem; color:var(--fg-muted);">${esc(k.note || '-')}<div class="mono" style="font-size:0.72rem;">Verify: ${Number(k.verify_count)}</div></td>
            <td>
              <div class="act-group">
                <button type="button" class="btn-xs" data-act="copy" data-key="${esc(k.key_code)}">Copy</button>
                <button type="button" class="btn-xs ${lockCls}" data-act="lock" data-id="${k.id}" data-locked="${k.is_locked ? 1 : 0}">${lockText}</button>
                <button type="button" class="btn-xs btn-subtle" data-act="reset" data-id="${k.id}">Gỡ máy</button>
                <button type="button" class="btn-xs" data-act="ext24" data-id="${k.id}">+24h</button>
                <button type="button" class="btn-xs" data-act="ext7d" data-id="${k.id}">+7d</button>
                <button type="button" class="btn-xs" data-act="life" data-id="${k.id}">Vĩnh viễn</button>
                <button type="button" class="btn-xs btn-danger" data-act="del" data-id="${k.id}">Xoá</button>
              </div>
            </td>
          </tr>`;
        }).join('');
      }

      function renderLogs(logs) {
        const tbody = $('logsTableBody');
        if (!logs || !logs.length) {
          tbody.innerHTML = '<tr><td colspan="6" style="color:var(--fg-muted);">Chưa có lượt xác thực API nào.</td></tr>';
          return;
        }
        tbody.innerHTML = logs.map((l) => `<tr>
          <td class="mono" style="white-space:nowrap; font-size:0.75rem;">${new Date(Number(l.created_at) * 1000).toLocaleString('vi-VN')}</td>
          <td class="mono" style="font-weight:700;">${esc(l.key_code)}</td>
          <td class="mono" style="font-size:0.74rem;" title="${esc(l.hwid || '')}">${esc(shortDev(l.hwid) || '-')}</td>
          <td class="mono" style="font-size:0.75rem;">${esc(l.ip)}</td>
          <td><span class="tag tag-${esc(l.result)}">${esc(l.result)}</span></td>
          <td style="font-size:0.78rem; color:var(--fg-muted);">${esc(l.message)}</td>
        </tr>`).join('');
      }

      async function loadDashboard() {
        const d = await api('admin_dashboard');
        $('loginPanel').classList.add('hidden');
        $('adminApp').classList.remove('hidden');
        $('logoutBtn').classList.remove('hidden');

        const s = d.stats || {};
        $('kpiTotal').textContent = s.total_keys ?? 0;
        $('kpiActive').textContent = s.active_keys ?? 0;
        $('kpiFree').textContent = s.free_keys ?? 0;
        $('kpiVip').textContent = s.vip_keys ?? 0;
        $('kpiLocked').textContent = s.locked_keys ?? 0;
        $('kpiVerifies').textContent = s.total_verifies ?? 0;

        allKeys = d.keys || [];
        allApps = d.apps || [];
        renderKeys();
        renderAppsAdmin();
        renderLogs(d.verify_logs || []);

        const dm = d.dylib_meta || null;
        $('dylibSizeVal').textContent = dm && dm.size_bytes ? (dm.size_bytes / 1024).toFixed(1) + ' KB' : 'Chưa build';
        $('dylibBuiltVal').textContent = dm && dm.built_at_vn ? dm.built_at_vn : '—';
        $('dylibShaVal').textContent = dm && dm.sha256 ? dm.sha256 : '—';

        const cfg = d.settings || {};
        $('link4mTokenInput').value = '';
        $('link4mTokenInput').placeholder = cfg.link4m_api_token_set ? `Đang dùng: ${cfg.link4m_api_token_mask}` : 'Dán API Token Link4m...';
        $('link4mUrlInput').value = cfg.link4m_api_url || 'https://link4m.co/api-shorten/v2?api={token}&url={url}';
        $('freeEnabledSelect').value = cfg.free_key_enabled ? '1' : '0';
        $('freeHoursInput').value = cfg.free_key_hours ?? 24;
        $('minBypassInput').value = cfg.min_bypass_seconds ?? 15;
        $('freePrefixInput').value = cfg.free_key_prefix || 'FREE';
        $('vipPrefixInput').value = cfg.vip_key_prefix || 'VIP';
        $('siteNameInput').value = cfg.site_name || 'NEXUS KEY SERVER';
        $('decryptKeyInput').value = cfg.decrypt_key || '';
        $('publicApiNoteInput').value = cfg.public_api_note || '';
      }

      document.querySelectorAll('.nav-tab').forEach((tab) => {
        tab.addEventListener('click', () => {
          document.querySelectorAll('.nav-tab').forEach((t) => t.classList.remove('active'));
          tab.classList.add('active');
          const id = tab.dataset.tab;
          $('tabKeys').classList.toggle('hidden', id !== 'keys');
          $('tabApps').classList.toggle('hidden', id !== 'apps');
          $('tabDylib').classList.toggle('hidden', id !== 'dylib');
          $('tabSettings').classList.toggle('hidden', id !== 'settings');
          $('tabLogs').classList.toggle('hidden', id !== 'logs');
        });
      });

      $('loginForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        $('loginBtn').disabled = true;
        try {
          const res = await api('admin_login', { password: $('adminPwInput').value });
          token = res.token;
          localStorage.setItem(TOKEN_KEY, token);
          $('adminPwInput').value = '';
          await loadDashboard();
          toast('Đăng nhập Admin thành công!');
        } catch (err) {
          toast(err.message, true);
        } finally {
          $('loginBtn').disabled = false;
        }
      });

      $('logoutBtn').addEventListener('click', async () => {
        try { await api('admin_logout', {}); } catch (_) {}
        token = '';
        localStorage.removeItem(TOKEN_KEY);
        showLogin();
      });

      $('newKeyType').addEventListener('change', () => {
        $('newKeyPrefix').value = $('newKeyType').value === 'free' ? ($('freePrefixInput').value || 'FREE') : ($('vipPrefixInput').value || 'VIP');
      });
      $('newKeyDuration').addEventListener('change', () => {
        $('customHoursWrap').classList.toggle('hidden', $('newKeyDuration').value !== '-1');
      });

      $('createKeyForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        $('createKeyBtn').disabled = true;
        try {
          const durVal = Number($('newKeyDuration').value);
          const hours = durVal === -1 ? Math.max(1, Number($('newKeyCustomHours').value || 24)) : durVal;
          const res = await api('admin_create_keys', {
            key_type: $('newKeyType').value,
            prefix: $('newKeyPrefix').value.trim(),
            quantity: Number($('newKeyQty').value || 1),
            duration_hours: hours,
            custom_key: $('newKeyCustom').value.trim(),
            note: $('newKeyNote').value.trim(),
            activate_on_first_use: $('newKeyFirstUse').checked
          });
          const lines = (res.keys || []).map((k) => k.key_code).join('\n');
          $('createdOutputTitle').textContent = `Đã tạo thành công ${res.created} Key (1 Key / 1 Thiết bị)!`;
          $('createdOutputText').value = lines;
          $('createdOutputBox').classList.remove('hidden');
          $('newKeyCustom').value = '';
          await loadDashboard();
          toast(`Đã tạo ${res.created} Key mới!`);
        } catch (err) {
          toast(err.message, true);
        } finally {
          $('createKeyBtn').disabled = false;
        }
      });

      $('copyCreatedBtn').addEventListener('click', () => copyText($('createdOutputText').value));
      $('searchKeyInput').addEventListener('input', renderKeys);
      document.querySelectorAll('.fpill').forEach((p) => {
        p.addEventListener('click', () => {
          document.querySelectorAll('.fpill').forEach((x) => x.classList.remove('active'));
          p.classList.add('active');
          activeFilter = p.dataset.filter;
          renderKeys();
        });
      });

      $('keysTableBody').addEventListener('click', async (e) => {
        const btn = e.target.closest('button[data-act]');
        if (!btn) return;
        const act = btn.dataset.act;
        const id = Number(btn.dataset.id || 0);
        try {
          if (act === 'copy') return copyText(btn.dataset.key);
          if (act === 'lock') {
            const isLocked = btn.dataset.locked === '1';
            let reason = '';
            if (!isLocked) {
              const r = prompt('Nhập lý do khoá Key (có thể bỏ trống):', 'Vi phạm điều khoản');
              if (r === null) return;
              reason = r;
            }
            await api('admin_lock_key', { id, locked: !isLocked, reason });
            toast(!isLocked ? 'Đã khoá Key!' : 'Đã mở khoá Key!');
          } else if (act === 'reset') {
            await api('admin_reset_device', { id });
            toast('Đã gỡ thiết bị đã lưu! Key có thể kích hoạt trên máy mới.');
          } else if (act === 'ext24') {
            await api('admin_extend_key', { id, add_hours: 24 });
            toast('Đã cộng thêm +24 giờ!');
          } else if (act === 'ext7d') {
            await api('admin_extend_key', { id, add_hours: 168 });
            toast('Đã cộng thêm +7 ngày!');
          } else if (act === 'life') {
            await api('admin_extend_key', { id, set_lifetime: true });
            toast('Đã chuyển thành Key Vĩnh viễn!');
          } else if (act === 'del') {
            if (!confirm('Bạn chắc chắn muốn xoá vĩnh viễn Key này?')) return;
            await api('admin_delete_key', { id });
            toast('Đã xoá Key!');
          }
          await loadDashboard();
        } catch (err) {
          toast(err.message, true);
        }
      });

      $('refreshBtn').addEventListener('click', () => loadDashboard().then(() => toast('Đã tải lại!')));
      $('refreshLogsBtn').addEventListener('click', () => loadDashboard());
      $('purgeExpiredBtn').addEventListener('click', async () => {
        if (!confirm('Xoá toàn bộ Key đã hết hạn?')) return;
        const r = await api('admin_purge_expired', {});
        await loadDashboard();
        toast(`Đã xoá ${r.deleted} Key hết hạn!`);
      });
      $('clearLogsBtn').addEventListener('click', async () => {
        await api('admin_clear_logs', {});
        await loadDashboard();
        toast('Đã xoá nhật ký Verify!');
      });

      $('randDecryptBtn').addEventListener('click', () => {
        const arr = new Uint8Array(16);
        crypto.getRandomValues(arr);
        $('decryptKeyInput').value = Array.from(arr, (b) => b.toString(16).padStart(2, '0')).join('');
      });

      $('settingsForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        $('saveSettingsBtn').disabled = true;
        try {
          await api('admin_save_settings', {
            link4m_api_token: $('link4mTokenInput').value.trim(),
            link4m_api_url: $('link4mUrlInput').value.trim(),
            free_key_enabled: $('freeEnabledSelect').value === '1',
            free_key_hours: Number($('freeHoursInput').value),
            min_bypass_seconds: Number($('minBypassInput').value),
            free_key_prefix: $('freePrefixInput').value.trim(),
            vip_key_prefix: $('vipPrefixInput').value.trim(),
            site_name: $('siteNameInput').value.trim(),
            decrypt_key: $('decryptKeyInput').value.trim(),
            public_api_note: $('publicApiNoteInput').value.trim(),
            new_admin_password: $('newAdminPwInput').value
          });
          $('newAdminPwInput').value = '';
          await loadDashboard();
          toast('Đã lưu cấu hình Link4m & hệ thống!');
        } catch (err) {
          toast(err.message, true);
        } finally {
          $('saveSettingsBtn').disabled = false;
        }
      });

      $('testLink4mBtn').addEventListener('click', async () => {
        const out = $('link4mTestOut');
        out.classList.remove('hidden');
        out.textContent = 'Đang gọi API Link4m kiểm tra...';
        try {
          const r = await api('admin_test_link4m', {
            link4m_api_token: $('link4mTokenInput').value.trim(),
            link4m_api_url: $('link4mUrlInput').value.trim()
          });
          out.innerHTML = `<strong style="color:var(--success);">OK!</strong> Link rút gọn test: <a href="${esc(r.short_url)}" target="_blank" rel="noopener">${esc(r.short_url)}</a>`;
        } catch (err) {
          out.innerHTML = `<strong style="color:var(--danger);">Lỗi Link4m:</strong> ${esc(err.message)}`;
        }
      });

      // =====================================================================
      // App Showcase Manager (CRUD + Image Upload)
      // =====================================================================
      function updateAppPreview(url) {
        const img = $('appImagePreview');
        if (url) {
          img.src = url;
          img.classList.remove('hidden');
        } else {
          img.classList.add('hidden');
        }
      }

      function resetAppForm() {
        $('appEditId').value = '0';
        $('appFormTitle').textContent = 'Thêm Ứng Dụng Mới (Dùng Chung Key)';
        $('saveAppBtn').textContent = '+ Lưu Ứng Dụng';
        $('cancelEditAppBtn').classList.add('hidden');
        $('appName').value = '';
        $('appSubtitle').value = '';
        $('appPlatform').value = 'iOS · IPA';
        $('appVersion').value = '1.0';
        $('appBadge').value = 'Dùng chung Key';
        $('appSortOrder').value = '0';
        $('appActive').value = '1';
        $('appImageUrl').value = '';
        $('appDownloadUrl').value = '';
        $('appGetKeyUrl').value = '';
        $('appDesc').value = '';
        $('appImageFile').value = '';
        $('appUploadStatus').textContent = 'Chọn file ảnh PNG/JPG/WEBP hoặc dán link ảnh trực tiếp.';
        updateAppPreview('');
      }

      function renderAppsAdmin() {
        const wrap = $('appsAdminList');
        if (!allApps.length) {
          wrap.innerHTML = '<div style="color:var(--fg-muted); font-size:0.85rem;">Chưa có ứng dụng nào. Thêm ở form phía trên!</div>';
          return;
        }
        wrap.innerHTML = allApps.map((a) => {
          const thumbHtml = a.image_url
            ? `<img src="${esc(a.image_url)}" alt="${esc(a.name)}" class="app-admin-thumb">`
            : `<div class="app-admin-thumb" style="display:grid; place-items:center; font-size:0.7rem; font-weight:700; color:var(--accent); text-align:center; padding:4px;">${esc(a.platform)}</div>`;
          const stTag = a.is_active ? '<span class="tag tag-active">Đang hiện</span>' : '<span class="tag tag-locked">Đang ẩn</span>';
          const dlTag = a.download_url ? '<span class="tag tag-pending">Có link tải</span>' : '<span class="tag tag-expired">Chưa có link tải</span>';
          return `<div class="app-admin-card">
            ${thumbHtml}
            <div style="flex:1; min-width:0;">
              <div style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
                <strong style="font-size:0.94rem;">${esc(a.name)}</strong>
                ${stTag} ${dlTag}
              </div>
              <div style="font-size:0.77rem; color:var(--fg-muted); margin:3px 0 7px;">${esc(a.platform)} · v${esc(a.version)} · Thứ tự: ${Number(a.sort_order)}</div>
              <div class="act-group">
                <button type="button" class="btn-xs btn-subtle" data-app-act="edit" data-id="${a.id}">Sửa</button>
                <button type="button" class="btn-xs ${a.is_active ? 'btn-amber' : 'btn-success'}" data-app-act="toggle" data-id="${a.id}">${a.is_active ? 'Ẩn' : 'Hiện'}</button>
                <button type="button" class="btn-xs btn-danger" data-app-act="del" data-id="${a.id}">Xoá</button>
              </div>
            </div>
          </div>`;
        }).join('');
      }

      $('appImageUrl').addEventListener('input', () => updateAppPreview($('appImageUrl').value.trim()));
      $('cancelEditAppBtn').addEventListener('click', resetAppForm);
      $('refreshAppsBtn').addEventListener('click', () => loadDashboard().then(() => toast('Đã tải lại danh sách App!')));

      $('appImageFile').addEventListener('change', async (e) => {
        const file = e.target.files && e.target.files[0];
        if (!file) return;
        const st = $('appUploadStatus');
        st.textContent = 'Đang tải ảnh lên...';
        try {
          const fd = new FormData();
          fd.append('image', file);
          const headers = {};
          if (token) headers['Authorization'] = 'Bearer ' + token;
          const res = await fetch('api.php?action=admin_upload_app_image', {
            method: 'POST', headers, body: fd, credentials: 'same-origin'
          });
          const data = await res.json();
          if (!res.ok || !data.ok) throw new Error(data.error || 'Tải ảnh thất bại');
          $('appImageUrl').value = data.image_url;
          updateAppPreview(data.image_url);
          st.textContent = 'Đã tải ảnh lên thành công!';
          toast('Đã tải ảnh minh hoạ!');
        } catch (err) {
          st.textContent = 'Lỗi: ' + err.message;
          toast(err.message, true);
        }
      });

      $('appForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        $('saveAppBtn').disabled = true;
        try {
          const id = Number($('appEditId').value || 0);
          await api('admin_save_app', {
            id,
            name: $('appName').value.trim(),
            subtitle: $('appSubtitle').value.trim(),
            platform: $('appPlatform').value.trim(),
            version: $('appVersion').value.trim(),
            badge: $('appBadge').value.trim(),
            sort_order: Number($('appSortOrder').value || 0),
            is_active: $('appActive').value === '1',
            image_url: $('appImageUrl').value.trim(),
            download_url: $('appDownloadUrl').value.trim(),
            getkey_url: $('appGetKeyUrl').value.trim(),
            description: $('appDesc').value.trim(),
          });
          toast(id > 0 ? 'Đã cập nhật ứng dụng!' : 'Đã thêm ứng dụng mới!');
          resetAppForm();
          await loadDashboard();
        } catch (err) {
          toast(err.message, true);
        } finally {
          $('saveAppBtn').disabled = false;
        }
      });

      $('appsAdminList').addEventListener('click', async (e) => {
        const btn = e.target.closest('button[data-app-act]');
        if (!btn) return;
        const act = btn.dataset.appAct;
        const id = Number(btn.dataset.id || 0);
        const app = allApps.find((a) => Number(a.id) === id);
        if (!app) return;
        try {
          if (act === 'edit') {
            $('appEditId').value = String(app.id);
            $('appFormTitle').textContent = 'Đang sửa: ' + app.name;
            $('saveAppBtn').textContent = 'Lưu Thay Đổi';
            $('cancelEditAppBtn').classList.remove('hidden');
            $('appName').value = app.name;
            $('appSubtitle').value = app.subtitle || '';
            $('appPlatform').value = app.platform || 'iOS · IPA';
            $('appVersion').value = app.version || '1.0';
            $('appBadge').value = app.badge || 'Dùng chung Key';
            $('appSortOrder').value = String(app.sort_order ?? 0);
            $('appActive').value = app.is_active ? '1' : '0';
            $('appImageUrl').value = app.image_url || '';
            $('appDownloadUrl').value = app.download_url || '';
            $('appGetKeyUrl').value = app.getkey_url || '';
            $('appDesc').value = app.description || '';
            updateAppPreview(app.image_url || '');
            $('appForm').scrollIntoView({ behavior: 'smooth' });
          } else if (act === 'toggle') {
            await api('admin_save_app', { ...app, is_active: !app.is_active });
            toast(app.is_active ? 'Đã ẩn ứng dụng!' : 'Đã hiện ứng dụng!');
            await loadDashboard();
          } else if (act === 'del') {
            if (!confirm(`Xoá ứng dụng "${app.name}"?`)) return;
            await api('admin_delete_app', { id });
            toast('Đã xoá ứng dụng!');
            await loadDashboard();
          }
        } catch (err) {
          toast(err.message, true);
        }
      });

      // Authenticated Admin-Only Dylib Blob Download
      async function downloadAdminFile(key, fallbackName) {
        try {
          const headers = {};
          if (token) headers['Authorization'] = 'Bearer ' + token;
          const res = await fetch('download.php?file=' + encodeURIComponent(key), {
            headers, credentials: 'same-origin'
          });
          if (!res.ok) {
            const err = await res.json().catch(() => ({ error: 'HTTP ' + res.status }));
            throw new Error(err.error || 'Không tải được file');
          }
          const blob = await res.blob();
          const url = URL.createObjectURL(blob);
          const a = document.createElement('a');
          a.href = url; a.download = fallbackName;
          document.body.appendChild(a); a.click(); a.remove();
          setTimeout(() => URL.revokeObjectURL(url), 1500);
          toast('Đang tải xuống ' + fallbackName);
        } catch (err) {
          toast(err.message, true);
        }
      }
      $('adminDownloadDylibBtn').addEventListener('click', () => downloadAdminFile('dylib', 'NexusKeyAuth.dylib'));
      $('adminDownloadSourceBtn').addEventListener('click', () => downloadAdminFile('source', 'NexusKeyAuth_Source.zip'));

      // Subtle Noel snowfall canvas
      const snowCanvas = $('snowCanvas');
      const sctx = snowCanvas.getContext('2d');
      let snowOn = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      let flakes = [], rafId = null;
      function resizeSnow() {
        snowCanvas.width = window.innerWidth; snowCanvas.height = window.innerHeight;
        const count = Math.min(50, Math.max(20, Math.floor(window.innerWidth / 28)));
        flakes = Array.from({ length: count }, () => ({
          x: Math.random() * snowCanvas.width, y: Math.random() * snowCanvas.height,
          r: 1.2 + Math.random() * 2.2, vy: 0.35 + Math.random() * 0.9,
          vx: (Math.random() - 0.5) * 0.35, w: Math.random() * Math.PI * 2, a: 0.38 + Math.random() * 0.42
        }));
      }
      function drawSnow() {
        sctx.clearRect(0, 0, snowCanvas.width, snowCanvas.height);
        if (!snowOn) { rafId = null; return; }
        for (const f of flakes) {
          f.w += 0.013; f.x += f.vx + Math.sin(f.w) * 0.25; f.y += f.vy;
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

      (async () => {
        try {
          const st = await api('admin_status');
          if (st.authenticated) await loadDashboard();
          else showLogin();
        } catch (_) {
          showLogin();
        }
      })();
    })();
  </script>
</body>
</html>
