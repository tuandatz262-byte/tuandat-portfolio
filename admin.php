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
      margin: 0; padding: 0;
      background: var(--bg); color: var(--fg);
      font-family: var(--font-sans); font-size: 14.5px; line-height: 1.5; min-height: 100vh;
    }
    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after { transition: none !important; animation: none !important; }
    }
    :focus-visible { outline: 2px solid var(--sky); outline-offset: 2px; }
    a { color: var(--sky); text-decoration: none; }
    .hidden { display: none !important; }

    .topbar {
      position: sticky; top: 0; z-index: 20;
      background: rgba(2, 6, 23, 0.92); backdrop-filter: blur(12px);
      border-bottom: 1px solid var(--border);
    }
    .topbar-inner {
      max-width: 1220px; margin: 0 auto; padding: 11px 18px;
      display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
    }
    .brand { display: flex; align-items: center; gap: 10px; font-weight: 700; }
    .brand-icon {
      width: 36px; height: 36px; border-radius: 9px;
      background: rgba(245, 158, 11, 0.14); border: 1px solid rgba(245, 158, 11, 0.45);
      color: var(--amber); display: grid; place-items: center;
    }

    button, .btn {
      font: inherit; font-weight: 600; font-size: 0.85rem;
      min-height: 40px; padding: 0 14px; border-radius: 9px;
      border: 1px solid var(--border); background: var(--surface-2); color: var(--fg);
      cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 6px;
      transition: background 180ms ease, border-color 180ms ease;
      text-decoration: none;
    }
    button:hover, .btn:hover { background: #262d47; border-color: #475569; text-decoration: none; }
    button:disabled { opacity: 0.55; cursor: not-allowed; }
    .btn-primary { background: var(--accent); color: var(--accent-fg); border-color: var(--accent); font-weight: 700; }
    .btn-primary:hover { background: var(--accent-hover); }
    .btn-sky { background: rgba(56, 189, 248, 0.14); border-color: rgba(56, 189, 248, 0.45); color: #7dd3fc; }
    .btn-danger { background: rgba(239, 68, 68, 0.14); border-color: rgba(239, 68, 68, 0.45); color: #fca5a5; }
    .btn-amber { background: rgba(245, 158, 11, 0.14); border-color: rgba(245, 158, 11, 0.45); color: #fde68a; }
    .btn-xs { min-height: 30px; padding: 0 9px; font-size: 0.76rem; border-radius: 7px; }

    .login-wrap { max-width: 420px; margin: 72px auto; padding: 0 18px; }
    .card {
      background: var(--surface); border: 1px solid var(--border);
      border-radius: var(--radius); padding: 20px; margin-bottom: 16px;
    }
    .container { max-width: 1220px; margin: 0 auto; padding: 20px 18px 60px; }

    .kpi-grid { display: grid; grid-template-columns: repeat(6, 1fr); gap: 10px; margin-bottom: 16px; }
    @media (max-width: 980px) { .kpi-grid { grid-template-columns: repeat(3, 1fr); } }
    @media (max-width: 560px) { .kpi-grid { grid-template-columns: repeat(2, 1fr); } }
    .kpi { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 13px 14px; }
    .kpi-l { font-size: 0.73rem; color: var(--fg-muted); text-transform: uppercase; letter-spacing: 0.04em; }
    .kpi-v { font-size: 1.35rem; font-weight: 700; font-family: var(--font-mono); margin-top: 3px; }

    .nav-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
    .nav-tab { min-height: 40px; padding: 0 16px; }
    .nav-tab.active { background: var(--accent); color: var(--accent-fg); border-color: var(--accent); font-weight: 700; }

    .form-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 11px; }
    @media (max-width: 900px) { .form-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 540px) { .form-grid { grid-template-columns: 1fr; } }
    .col-2 { grid-column: span 2; }
    @media (max-width: 540px) { .col-2 { grid-column: span 1; } }

    label { display: block; font-size: 0.78rem; font-weight: 600; color: #cbd5e1; margin-bottom: 5px; }
    input, select, textarea {
      width: 100%; min-height: 42px; padding: 9px 12px; border-radius: 9px;
      border: 1px solid var(--border); background: var(--bg); color: var(--fg);
      font-family: inherit; font-size: 0.88rem;
    }
    input.mono, textarea.mono { font-family: var(--font-mono); font-size: 0.82rem; }
    textarea { min-height: 92px; resize: vertical; }

    .toolbar { display: flex; gap: 8px; align-items: center; justify-content: space-between; flex-wrap: wrap; margin-bottom: 12px; }
    .filter-pills { display: flex; gap: 6px; flex-wrap: wrap; }
    .fpill { min-height: 32px; padding: 0 11px; font-size: 0.78rem; border-radius: 999px; }
    .fpill.active { background: var(--sky); color: #0f172a; border-color: var(--sky); font-weight: 700; }

    .table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 0.83rem; }
    th, td { text-align: left; padding: 10px; border-bottom: 1px solid rgba(51, 65, 85, 0.7); vertical-align: middle; }
    th { font-size: 0.72rem; color: var(--fg-muted); text-transform: uppercase; letter-spacing: 0.04em; white-space: nowrap; }
    .mono { font-family: var(--font-mono); }

    .tag {
      display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px;
      font-size: 0.72rem; font-weight: 700; font-family: var(--font-mono); white-space: nowrap;
    }
    .tag-active, .tag-valid { background: rgba(34, 197, 94, 0.16); color: #86efac; }
    .tag-pending { background: rgba(56, 189, 248, 0.16); color: #7dd3fc; }
    .tag-locked { background: rgba(239, 68, 68, 0.18); color: #fca5a5; }
    .tag-expired, .tag-invalid, .tag-hwid_mismatch { background: rgba(245, 158, 11, 0.18); color: #fde68a; }
    .tag-vip { background: rgba(245, 158, 11, 0.15); color: #fcd34d; }
    .tag-free { background: rgba(56, 189, 248, 0.15); color: #7dd3fc; }

    .act-group { display: flex; gap: 5px; flex-wrap: wrap; }
    .created-box {
      margin-top: 12px; padding: 12px; border-radius: 10px;
      background: rgba(34, 197, 94, 0.08); border: 1px solid rgba(34, 197, 94, 0.4);
    }

    #toast {
      position: fixed; bottom: 20px; right: 20px; z-index: 90;
      padding: 11px 16px; border-radius: 10px; background: #0f172a;
      border: 1px solid var(--accent); color: #bbf7d0; font-size: 0.85rem; font-weight: 600;
      box-shadow: 0 12px 30px rgba(0, 0, 0, 0.5);
    }
    #toast.err { border-color: var(--danger); color: #fca5a5; }
  </style>
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <div class="brand">
        <div class="brand-icon" aria-hidden="true">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
          </svg>
        </div>
        <div>
          <div style="font-size:0.98rem;">ADMIN CONSOLE · <?= $e($siteName) ?></div>
          <div style="font-size:0.74rem; color:var(--fg-muted);">Quản trị License Key &amp; Link4m</div>
        </div>
      </div>

      <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
        <a href="index.php" class="btn btn-xs">Trang GetKey</a>
        <a href="api-server.php" class="btn btn-sky btn-xs">API Key Server</a>
        <button type="button" id="logoutBtn" class="btn-danger btn-xs hidden">Đăng xuất</button>
      </div>
    </div>
  </header>

  <!-- Separate Admin Login Panel -->
  <section id="loginPanel" class="login-wrap">
    <form class="card" id="loginForm">
      <h1 style="margin:0 0 6px; font-size:1.3rem;">Đăng Nhập Quản Trị</h1>
      <p style="margin:0 0 16px; color:var(--fg-muted); font-size:0.86rem;">Khu vực riêng dành cho Admin tạo, khoá, gia hạn Key và cấu hình API Token Link4m.</p>
      <div style="margin-bottom:14px;">
        <label for="adminPwInput">Mật khẩu Admin</label>
        <input type="password" id="adminPwInput" placeholder="Nhập mật khẩu quản trị..." autocomplete="current-password" required>
      </div>
      <button type="submit" class="btn-primary" id="loginBtn" style="width:100%;">Mở Bảng Quản Trị</button>
    </form>
  </section>

  <!-- Admin Application -->
  <main id="adminApp" class="container hidden">
    <div class="kpi-grid">
      <div class="kpi"><div class="kpi-l">Tổng Key</div><div class="kpi-v" id="kpiTotal">0</div></div>
      <div class="kpi"><div class="kpi-l">Hoạt động</div><div class="kpi-v" style="color:#4ade80;" id="kpiActive">0</div></div>
      <div class="kpi"><div class="kpi-l">Key Free</div><div class="kpi-v" style="color:#38bdf8;" id="kpiFree">0</div></div>
      <div class="kpi"><div class="kpi-l">Key VIP</div><div class="kpi-v" style="color:#fbbf24;" id="kpiVip">0</div></div>
      <div class="kpi"><div class="kpi-l">Đang khoá</div><div class="kpi-v" style="color:#f87171;" id="kpiLocked">0</div></div>
      <div class="kpi"><div class="kpi-l">Lượt Verify</div><div class="kpi-v" id="kpiVerifies">0</div></div>
    </div>

    <div class="nav-tabs" role="tablist">
      <button type="button" class="nav-tab active" data-tab="keys">Quản Lý Key</button>
      <button type="button" class="nav-tab" data-tab="settings">Cấu Hình Link4m &amp; Hệ Thống</button>
      <button type="button" class="nav-tab" data-tab="logs">Nhật Ký Verify API</button>
    </div>

    <!-- Tab 1: Keys Management -->
    <section id="tabKeys">
      <form class="card" id="createKeyForm">
        <div style="font-weight:700; font-size:1rem; margin-bottom:12px;">Tạo Key Mới (Đơn hoặc Hàng Loạt)</div>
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
            <label for="newKeyMaxDev">Số thiết bị tối đa</label>
            <input type="number" id="newKeyMaxDev" min="1" max="50" value="1">
          </div>
          <div>
            <label for="newKeyHwid">Gắn sẵn HWID (tuỳ chọn)</label>
            <input type="text" id="newKeyHwid" class="mono" placeholder="Để trống nếu tự gắn">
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
            <strong style="color:#86efac;" id="createdOutputTitle">Đã tạo Key mới</strong>
            <button type="button" class="btn-xs btn-primary" id="copyCreatedBtn">Copy Tất Cả</button>
          </div>
          <textarea id="createdOutputText" class="mono" readonly></textarea>
        </div>
      </form>

      <div class="card">
        <div class="toolbar">
          <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center; flex:1;">
            <input type="text" id="searchKeyInput" class="mono" placeholder="Tìm mã Key, HWID, ghi chú..." style="max-width:280px; min-height:36px;">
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
                <th>Thiết bị (HWID)</th>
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

    <!-- Tab 2: Link4m & System Settings -->
    <section id="tabSettings" class="hidden">
      <form class="card" id="settingsForm">
        <div style="font-weight:700; font-size:1rem; margin-bottom:4px;">Cấu Hình Link4m &amp; Hệ Thống</div>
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
              <button type="button" id="randDecryptBtn" class="btn-sky">Đổi ngẫu nhiên</button>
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
          <button type="button" class="btn-sky" id="testLink4mBtn">Test Link4m Ngay</button>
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
                <th>HWID</th>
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
        const sec = Number(k.remaining_seconds || 0);
        if (sec >= 86400) return `${Math.floor(sec / 86400)}n ${Math.floor((sec % 86400) / 3600)}g`;
        if (sec >= 3600) return `${Math.floor(sec / 3600)}g ${Math.floor((sec % 3600) / 60)}p`;
        return Math.max(1, Math.floor(sec / 60)) + 'p';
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
            const hay = `${k.key_code} ${k.hwid} ${(k.bound_hwids || []).join(' ')} ${k.note}`.toLowerCase();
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
          const lockCls = k.is_locked ? 'btn-primary' : 'btn-amber';
          return `<tr>
            <td class="mono" style="font-weight:700; white-space:nowrap;">${esc(k.key_code)}</td>
            <td><span class="tag tag-${k.key_type === 'vip' ? 'vip' : 'free'}">${esc(k.key_type.toUpperCase())}</span></td>
            <td><span class="tag tag-${esc(k.state)}">${esc(stLabel)}</span>${k.lock_reason ? `<div style="font-size:0.72rem; color:#fca5a5;">${esc(k.lock_reason)}</div>` : ''}</td>
            <td class="mono" style="white-space:nowrap;">${esc(fmtLeft(k))}</td>
            <td class="mono" style="font-size:0.75rem;">${Number(k.bound_devices)}/${Number(k.max_devices)}${k.hwid ? `<div style="color:var(--fg-muted); max-width:150px; overflow:hidden; text-overflow:ellipsis;">${esc(k.hwid)}</div>` : ''}</td>
            <td style="font-size:0.78rem; color:var(--fg-muted);">${esc(k.note || '-')}<div class="mono" style="font-size:0.72rem;">Verify: ${Number(k.verify_count)}</div></td>
            <td>
              <div class="act-group">
                <button type="button" class="btn-xs" data-act="copy" data-key="${esc(k.key_code)}">Copy</button>
                <button type="button" class="btn-xs ${lockCls}" data-act="lock" data-id="${k.id}" data-locked="${k.is_locked ? 1 : 0}">${lockText}</button>
                <button type="button" class="btn-xs btn-sky" data-act="reset" data-id="${k.id}">Reset HWID</button>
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
          <td class="mono" style="font-weight:600;">${esc(l.key_code)}</td>
          <td class="mono" style="font-size:0.75rem;">${esc(l.hwid || '-')}</td>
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
        renderKeys();
        renderLogs(d.verify_logs || []);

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

      // Tabs
      document.querySelectorAll('.nav-tab').forEach((tab) => {
        tab.addEventListener('click', () => {
          document.querySelectorAll('.nav-tab').forEach((t) => t.classList.remove('active'));
          tab.classList.add('active');
          const id = tab.dataset.tab;
          $('tabKeys').classList.toggle('hidden', id !== 'keys');
          $('tabSettings').classList.toggle('hidden', id !== 'settings');
          $('tabLogs').classList.toggle('hidden', id !== 'logs');
        });
      });

      // Login & Logout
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

      // Create key form helpers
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
            max_devices: Number($('newKeyMaxDev').value || 1),
            hwid: $('newKeyHwid').value.trim(),
            custom_key: $('newKeyCustom').value.trim(),
            note: $('newKeyNote').value.trim(),
            activate_on_first_use: $('newKeyFirstUse').checked
          });
          const lines = (res.keys || []).map((k) => k.key_code).join('\n');
          $('createdOutputTitle').textContent = `Đã tạo thành công ${res.created} Key!`;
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

      // Filters & search
      $('searchKeyInput').addEventListener('input', renderKeys);
      document.querySelectorAll('.fpill').forEach((p) => {
        p.addEventListener('click', () => {
          document.querySelectorAll('.fpill').forEach((x) => x.classList.remove('active'));
          p.classList.add('active');
          activeFilter = p.dataset.filter;
          renderKeys();
        });
      });

      // Row actions delegation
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
            await api('admin_reset_hwid', { id });
            toast('Đã reset HWID thiết bị!');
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

      // Settings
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
          out.innerHTML = `<strong style="color:#4ade80;">OK!</strong> Link rút gọn test: <a href="${esc(r.short_url)}" target="_blank" rel="noopener">${esc(r.short_url)}</a>`;
        } catch (err) {
          out.innerHTML = `<strong style="color:#fca5a5;">Lỗi Link4m:</strong> ${esc(err.message)}`;
        }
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
