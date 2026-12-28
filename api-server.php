<?php
declare(strict_types=1);
require_once __DIR__ . '/core.php';

$siteName = ks_get_setting($ksPdo, 'site_name', 'NEXUS KEY SERVER');
$baseUrl = ks_base_url();
$apiNote = ks_get_setting($ksPdo, 'public_api_note', 'API Key Server công khai — hướng dẫn tích hợp xác thực License Key, kiểm tra thời gian thực & đếm ngược chống chỉnh giờ máy.');
$serverTime = time();
$serverTimeVn = ks_format_vn_time($serverTime);
$e = fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tài Liệu API Key Server — <?= $e($siteName) ?></title>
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
      --purple: #c084fc;
      --font-sans: 'IBM Plex Sans', system-ui, -apple-system, sans-serif;
      --font-mono: 'JetBrains Mono', ui-monospace, monospace;
      --radius: 14px;
    }
    *, *::before, *::after { box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    html, body {
      margin: 0; padding: 0;
      background:
        radial-gradient(circle at 82% 0%, rgba(56, 189, 248, 0.09), transparent 42%),
        radial-gradient(circle at 12% 18%, rgba(34, 197, 94, 0.06), transparent 36%),
        var(--bg);
      color: var(--fg);
      font-family: var(--font-sans);
      font-size: 15px;
      line-height: 1.58;
      min-height: 100vh;
    }
    @media (prefers-reduced-motion: reduce) {
      html { scroll-behavior: auto; }
      *, *::before, *::after { transition: none !important; animation: none !important; }
    }
    :focus-visible { outline: 2px solid var(--sky); outline-offset: 2px; }
    a { color: var(--sky); text-decoration: none; }
    a:hover { text-decoration: underline; }
    .hidden { display: none !important; }

    .topbar {
      position: sticky; top: 0; z-index: 30;
      background: rgba(2, 6, 23, 0.9);
      backdrop-filter: blur(12px);
      border-bottom: 1px solid rgba(51, 65, 85, 0.75);
    }
    .topbar-inner {
      max-width: 1180px; margin: 0 auto; padding: 12px 18px;
      display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
    }
    .brand { display: flex; align-items: center; gap: 11px; }
    .brand-icon {
      width: 38px; height: 38px; border-radius: 10px;
      background: rgba(56, 189, 248, 0.14); border: 1px solid rgba(56, 189, 248, 0.4);
      color: var(--sky); display: grid; place-items: center; flex-shrink: 0;
    }
    .brand-title { font-weight: 700; font-size: 1rem; letter-spacing: -0.01em; }
    .brand-sub { font-size: 0.76rem; color: var(--fg-muted); display: flex; align-items: center; gap: 7px; flex-wrap: wrap; }
    .dot { width: 8px; height: 8px; border-radius: 50%; background: var(--accent); display: inline-block; box-shadow: 0 0 8px var(--accent); }

    button, .btn {
      font: inherit; font-weight: 600; font-size: 0.87rem;
      min-height: 44px; padding: 0 15px; border-radius: 10px;
      border: 1px solid var(--border); background: var(--surface-2); color: var(--fg);
      cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 7px;
      transition: background 180ms ease, border-color 180ms ease, transform 120ms ease;
      text-decoration: none;
    }
    button:hover, .btn:hover { background: #252c45; border-color: #475569; text-decoration: none; }
    button:active, .btn:active { transform: translateY(1px); }
    .btn-primary { background: var(--accent); color: var(--accent-fg); border-color: var(--accent); font-weight: 700; }
    .btn-primary:hover { background: var(--accent-hover); border-color: var(--accent-hover); }
    .btn-sky { background: rgba(56, 189, 248, 0.14); border-color: rgba(56, 189, 248, 0.45); color: #7dd3fc; }
    .btn-sky:hover { background: rgba(56, 189, 248, 0.24); border-color: rgba(56, 189, 248, 0.7); }
    .btn-sm { min-height: 36px; padding: 0 12px; font-size: 0.8rem; }

    .container { max-width: 1180px; margin: 0 auto; padding: 24px 18px 64px; }
    .hero { margin-bottom: 20px; display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
    .hero h1 { font-size: clamp(1.55rem, 3.2vw, 2.2rem); margin: 0 0 8px; letter-spacing: -0.02em; line-height: 1.2; }
    .hero p { color: var(--fg-muted); margin: 0; max-width: 720px; }
    .quick-nav { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 20px; }
    .nav-pill {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 6px 12px; border-radius: 999px; font-size: 0.8rem; font-weight: 600;
      border: 1px solid var(--border); background: var(--surface); color: #cbd5e1;
      transition: border-color 160ms ease, color 160ms ease;
    }
    .nav-pill:hover { border-color: var(--sky); color: var(--fg); text-decoration: none; }

    .pill {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 4px 10px; border-radius: 999px; font-size: 0.74rem; font-weight: 600;
      font-family: var(--font-mono); border: 1px solid var(--border); background: var(--surface-2);
    }
    .pill-live { color: #86efac; border-color: rgba(34, 197, 94, 0.42); background: rgba(34, 197, 94, 0.11); }
    .pill-method { color: #7dd3fc; border-color: rgba(56, 189, 248, 0.45); background: rgba(56, 189, 248, 0.12); }
    .pill-get { color: #86efac; border-color: rgba(34, 197, 94, 0.45); background: rgba(34, 197, 94, 0.12); }
    .pill-browser { color: #d8b4fe; border-color: rgba(192, 132, 252, 0.45); background: rgba(192, 132, 252, 0.12); }
    .pill-warn { color: #fde68a; border-color: rgba(245, 158, 11, 0.45); background: rgba(245, 158, 11, 0.12); }
    .pill-danger { color: #fca5a5; border-color: rgba(239, 68, 68, 0.45); background: rgba(239, 68, 68, 0.12); }

    .card {
      background: var(--surface); border: 1px solid var(--border);
      border-radius: var(--radius); padding: 20px; margin-bottom: 20px;
      scroll-margin-top: 84px;
    }
    .card-head {
      display: flex; align-items: center; justify-content: space-between;
      gap: 12px; flex-wrap: wrap; margin-bottom: 14px;
    }
    .card-title { font-size: 1.08rem; font-weight: 700; display: flex; align-items: center; gap: 9px; margin: 0; }
    .card-desc { color: var(--fg-muted); font-size: 0.88rem; margin: -6px 0 14px; }

    /* Step-by-step grid */
    .step-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px; }
    @media (max-width: 820px) { .step-grid { grid-template-columns: 1fr; } }
    .step-card {
      background: var(--surface-2); border: 1px solid var(--border);
      border-radius: 12px; padding: 16px; display: flex; flex-direction: column; gap: 8px;
    }
    .step-num {
      display: inline-flex; align-items: center; gap: 8px;
      font-family: var(--font-mono); font-size: 0.78rem; font-weight: 700; color: var(--sky);
    }
    .step-badge {
      width: 24px; height: 24px; border-radius: 7px; display: grid; place-items: center;
      background: rgba(56, 189, 248, 0.18); border: 1px solid rgba(56, 189, 248, 0.5); color: #bae6fd;
    }
    .step-card h3 { margin: 0; font-size: 0.98rem; }
    .step-card p { margin: 0; font-size: 0.85rem; color: #cbd5e1; }
    .formula-box {
      background: var(--bg); border: 1px solid rgba(34, 197, 94, 0.35);
      border-radius: 9px; padding: 9px 11px;
      font-family: var(--font-mono); font-size: 0.78rem; color: #86efac;
      overflow-x: auto; white-space: pre-wrap;
    }

    /* Callout */
    .callout {
      margin-top: 14px; padding: 13px 15px; border-radius: 11px;
      border: 1px solid rgba(56, 189, 248, 0.38); background: rgba(56, 189, 248, 0.08);
      font-size: 0.85rem; color: #e2e8f0;
    }
    .callout strong { color: #7dd3fc; }

    /* Endpoints */
    .ep-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; }
    @media (max-width: 820px) { .ep-grid { grid-template-columns: 1fr; } }
    .ep-card {
      background: var(--surface-2); border: 1px solid var(--border);
      border-radius: 12px; padding: 14px; display: flex; flex-direction: column; gap: 8px;
    }
    .ep-card.span-2 { grid-column: 1 / -1; }
    .ep-url {
      background: var(--bg); border: 1px solid var(--border); border-radius: 8px;
      padding: 8px 10px; font-family: var(--font-mono); font-size: 0.78rem; color: #e2e8f0;
      word-break: break-all;
    }

    /* Live API Tester */
    .form-row { display: grid; grid-template-columns: 200px 1fr 1fr auto; gap: 10px; align-items: end; }
    @media (max-width: 860px) { .form-row { grid-template-columns: 1fr; } }
    label { display: block; font-size: 0.8rem; font-weight: 600; color: #cbd5e1; margin-bottom: 5px; }
    input, select {
      width: 100%; min-height: 44px; padding: 9px 12px; border-radius: 10px;
      border: 1px solid var(--border); background: var(--bg); color: var(--fg);
      font-family: var(--font-mono); font-size: 0.85rem;
    }
    .curl-bar {
      margin-top: 12px; display: flex; gap: 10px; align-items: center; flex-wrap: wrap;
      background: var(--bg); border: 1px solid var(--border); border-radius: 10px; padding: 9px 12px;
    }
    .curl-bar code { flex: 1; min-width: 220px; font-size: 0.76rem; color: #cbd5e1; word-break: break-all; }

    .summary-grid {
      margin-top: 12px; display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px;
      background: var(--surface-2); border: 1px solid var(--border); border-radius: 12px; padding: 14px;
    }
    @media (max-width: 820px) { .summary-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 480px) { .summary-grid { grid-template-columns: 1fr; } }
    .sum-item { background: var(--bg); border: 1px solid rgba(51, 65, 85, 0.7); border-radius: 10px; padding: 10px 12px; }
    .sum-label { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.04em; color: var(--fg-muted); margin-bottom: 4px; }
    .sum-val { font-family: var(--font-mono); font-size: 0.9rem; font-weight: 700; color: var(--fg); word-break: break-word; }

    pre.code-out {
      margin: 12px 0 0; padding: 14px; border-radius: 10px;
      background: var(--bg); border: 1px solid var(--border);
      font-family: var(--font-mono); font-size: 0.79rem; line-height: 1.56;
      color: #e2e8f0; overflow-x: auto; white-space: pre;
    }

    .table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 0.84rem; }
    th, td { text-align: left; padding: 10px 11px; border-bottom: 1px solid rgba(51, 65, 85, 0.65); vertical-align: top; }
    th { color: var(--fg-muted); font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.04em; background: rgba(2, 6, 23, 0.35); }
    tr.group-row td {
      background: rgba(56, 189, 248, 0.08); color: #7dd3fc;
      font-weight: 700; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.04em;
    }
    code { font-family: var(--font-mono); font-size: 0.81rem; color: #7dd3fc; }

    .tabs { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 8px; }
    .tab-btn, .sample-tab { min-height: 36px; padding: 0 13px; font-size: 0.79rem; font-family: var(--font-mono); }
    .tab-btn.active, .sample-tab.active { background: var(--sky); color: #0f172a; border-color: var(--sky); font-weight: 700; }

    #toast {
      position: fixed; bottom: 20px; right: 20px; z-index: 90;
      padding: 11px 16px; border-radius: 10px; background: #0f172a;
      border: 1px solid var(--accent); color: #bbf7d0; font-size: 0.85rem; font-weight: 600;
      box-shadow: 0 10px 28px rgba(0, 0, 0, 0.45);
    }
  </style>
</head>
<body>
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
            <span>Công khai — Ai cũng đọc &amp; tích hợp được</span>
            <span class="pill pill-live" id="liveServerClock"><?= $e($serverTimeVn) ?> · Unix <?= $serverTime ?></span>
          </div>
        </div>
      </div>

      <nav style="display:flex; gap:8px; flex-wrap:wrap;">
        <button type="button" class="btn-sky btn-sm" id="copyFullDocsBtn">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
          </svg>
          Copy Toàn Bộ Hướng Dẫn (.md)
        </button>
        <a href="index.php" class="btn btn-primary btn-sm">← Lấy Key Free 24h</a>
      </nav>
    </div>
  </header>

  <main class="container">
    <section class="hero">
      <div>
        <h1>Tài Liệu Tích Hợp API Key Server</h1>
        <p><?= $e($apiNote) ?> Base URL chính thức: <code><?= $e($baseUrl) ?></code></p>
      </div>
      <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <span class="pill pill-live">CORS: *</span>
        <span class="pill pill-method">JSON · Form · GET</span>
        <span class="pill">UTF-8 · UTC+7 (VN)</span>
      </div>
    </section>

    <nav class="quick-nav" aria-label="Điều hướng nhanh">
      <a class="nav-pill" href="#steps">1. Quy trình 4 bước</a>
      <a class="nav-pill" href="#endpoints">2. Endpoints</a>
      <a class="nav-pill" href="#tester">3. Live API Tester</a>
      <a class="nav-pill" href="#schema">4. JSON &amp; Bảng trường thời gian</a>
      <a class="nav-pill" href="#snippets">5. Code mẫu đầy đủ (7 ngôn ngữ)</a>
      <a class="nav-pill" href="#statuses">6. Mã trạng thái</a>
    </nav>

    <!-- 1. Step-by-Step Developer Guide -->
    <section class="card" id="steps">
      <div class="card-head">
        <h2 class="card-title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#38bdf8" stroke-width="2" aria-hidden="true">
            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
            <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
          </svg>
          1. Quy Trình Tích Hợp 4 Bước (Đọc Là Làm Theo Được Ngay)
        </h2>
      </div>
      <p class="card-desc">Bấm <strong>"Copy Toàn Bộ Hướng Dẫn (.md)"</strong> ở góc trên nếu bạn muốn gửi nguyên tài liệu cho lập trình viên hoặc công cụ AI tự code client.</p>

      <div class="step-grid">
        <div class="step-card">
          <div class="step-num"><span class="step-badge">1</span> BƯỚC 1 · ĐỊNH DANH HWID &amp; GETKEY</div>
          <h3>Tạo HWID cố định &amp; dẫn link lấy Key Free 24h</h3>
          <p>Mỗi thiết bị lưu 1 chuỗi <code>hwid</code> duy nhất (iOS Keychain / Android ID / Windows MachineGuid / UUID file). Nếu khách chưa có Key, mở trình duyệt tới URL dưới đây để vượt Link4m và nhận Key 24h tự gắn đúng thiết bị:</p>
          <div class="formula-box"><?= $e($baseUrl) ?>/?hwid={HWID_CUA_THIET_BI}</div>
        </div>

        <div class="step-card">
          <div class="step-num"><span class="step-badge">2</span> BƯỚC 2 · XÁC THỰC KEY &amp; KHÓA MÁY</div>
          <h3>Gọi <code>POST /verify.php</code> (hoặc <code>api.php?action=verify</code>)</h3>
          <p>Gửi <code>key</code> và <code>hwid</code> qua JSON, form-data hoặc query string. Key hợp lệ khi <code>ok === true &amp;&amp; status === "valid"</code>. Server tự gắn <code>hwid</code> nếu còn slot và kích hoạt bộ đếm giờ với Key dạng kích hoạt lần đầu.</p>
          <div class="formula-box">POST <?= $e($baseUrl) ?>/verify.php
{"key": "FREE-XXXX-XXXX", "hwid": "DEVICE_ID_01"}</div>
        </div>

        <div class="step-card">
          <div class="step-num"><span class="step-badge">3</span> BƯỚC 3 · CHECK THỜI GIAN CHỐNG CHỈNH GIỜ MÁY</div>
          <h3>Dùng <code>remaining_seconds</code> &amp; <code>server_time</code></h3>
          <p><strong>Tuyệt đối không</strong> so sánh trực tiếp <code>expires_at</code> với đồng hồ máy khách (vì khách có thể tua ngược ngày giờ). Hãy dùng 1 trong 2 công thức sau và xử lý <code>is_lifetime === true</code>:</p>
          <div class="formula-box">Nếu is_lifetime == true  → hiển thị "Vĩnh viễn"
Cách A (khuyên dùng): deadline = monotonic_now + remaining_seconds
Cách B (bù lệch giờ):  offset = server_time - local_now
                        left   = expires_at - (local_now + offset)</div>
        </div>

        <div class="step-card">
          <div class="step-num"><span class="step-badge">4</span> BƯỚC 4 · KIỂM TRA LẠI ĐỊNH KỲ (REAL-TIME)</div>
          <h3>Re-check mỗi 5–10 phút hoặc khi mở lại app</h3>
          <p>Khi Admin khoá Key (<code>locked</code>), gia hạn, hoặc reset HWID (<code>hwid_mismatch</code>), client sẽ phát hiện ngay ở lần kiểm tra tiếp theo. Dùng <code>action=check&amp;key=...&amp;hwid=...</code> nếu chỉ muốn xem trạng thái/thời gian mà không tăng <code>verify_count</code>.</p>
          <div class="formula-box">if status in ("locked", "expired", "hwid_mismatch", "invalid"):
    xoá phiên / khoá tính năng / hiện msg từ server</div>
        </div>
      </div>

      <div class="callout">
        <strong>Mẹo quan trọng về Key <code>decrypt_key</code> &amp; <code>check</code>:</strong>
        Endpoint <code>verify.php</code> trả kèm <code>decrypt_key</code> (để giải mã dữ liệu/module XOR nếu bạn dùng) và có ghi log trên Admin. Endpoint <code>api.php?action=check</code> là <strong>chỉ đọc</strong> — không gắn HWID, không kích hoạt Key dùng lần đầu, và <strong>không bao giờ lộ <code>decrypt_key</code></strong>.
      </div>
    </section>

    <!-- 2. Endpoints & Parameters -->
    <section class="card" id="endpoints">
      <div class="card-head">
        <h2 class="card-title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#38bdf8" stroke-width="2" aria-hidden="true">
            <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/>
            <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>
          </svg>
          2. Danh Sách Endpoint &amp; Quy Ước Tham Số
        </h2>
      </div>

      <div class="ep-grid">
        <div class="ep-card">
          <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
            <span class="pill pill-method">POST / GET</span>
            <button type="button" class="btn-sm" data-copy="<?= $e($baseUrl . '/verify.php') ?>">Copy URL</button>
          </div>
          <strong>Xác thực Key &amp; Khóa HWID (Alias ngắn gọn)</strong>
          <div class="ep-url"><?= $e($baseUrl) ?>/verify.php</div>
          <div style="font-size:0.82rem; color:var(--fg-muted);">Khuyên dùng cho iOS / Android / C# / C++ / Lua. Gửi <code>key</code> + <code>hwid</code>, trả đầy đủ thời gian, <code>remaining_human</code>, <code>server_time</code> &amp; <code>decrypt_key</code>.</div>
        </div>

        <div class="ep-card">
          <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
            <span class="pill pill-method">POST / GET</span>
            <button type="button" class="btn-sm" data-copy="<?= $e($baseUrl . '/api.php?action=verify') ?>">Copy URL</button>
          </div>
          <strong>Xác thực Key &amp; Khóa HWID (Chuẩn đầy đủ)</strong>
          <div class="ep-url"><?= $e($baseUrl) ?>/api.php?action=verify</div>
          <div style="font-size:0.82rem; color:var(--fg-muted);">Chức năng y hệt <code>/verify.php</code>. Hỗ trợ JSON body, form-data và query string.</div>
        </div>

        <div class="ep-card">
          <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
            <span class="pill pill-get">GET</span>
            <button type="button" class="btn-sm" data-copy="<?= $e($baseUrl . '/api.php?action=check&key=YOUR_KEY&hwid=DEVICE_ID') ?>">Copy URL</button>
          </div>
          <strong>Check trạng thái &amp; thời gian còn lại (Chỉ đọc)</strong>
          <div class="ep-url"><?= $e($baseUrl) ?>/api.php?action=check&amp;key=YOUR_KEY&amp;hwid=DEVICE_ID</div>
          <div style="font-size:0.82rem; color:var(--fg-muted);">Không gắn HWID, không kích hoạt Key dùng lần đầu, không lộ <code>decrypt_key</code>. Nếu truyền <code>hwid</code> sẽ trả thêm <code>hwid_allowed</code> (<code>true/false</code>).</div>
        </div>

        <div class="ep-card">
          <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
            <span class="pill pill-get">GET</span>
            <button type="button" class="btn-sm" data-copy="<?= $e($baseUrl . '/api.php?action=health') ?>">Copy URL</button>
          </div>
          <strong>Kiểm tra Server Online &amp; Đồng bộ giờ</strong>
          <div class="ep-url"><?= $e($baseUrl) ?>/api.php?action=health</div>
          <div style="font-size:0.82rem; color:var(--fg-muted);">Trả <code>status: "online"</code>, <code>server_time</code>, <code>server_time_vn</code>, <code>free_key_hours</code>, <code>link4m_ready</code>.</div>
        </div>

        <div class="ep-card span-2">
          <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
            <span class="pill pill-browser">BROWSER · GET</span>
            <button type="button" class="btn-sm" data-copy="<?= $e($baseUrl . '/?hwid=DEVICE_ID_01') ?>">Copy URL</button>
          </div>
          <strong>Trang GetKey Free 24h (Vượt Link4m tự gắn HWID)</strong>
          <div class="ep-url"><?= $e($baseUrl) ?>/?hwid=DEVICE_ID_01</div>
          <div style="font-size:0.82rem; color:var(--fg-muted);">Mở URL này bằng trình duyệt của khách. Tham số <code>hwid</code> được điền sẵn vào ô nhập để khách vượt Link4m xong nhận ngay Key Free 24h khóa cứng cho thiết bị đó.</div>
        </div>
      </div>

      <div class="callout">
        <strong>Tên tham số thay thế (Aliases) được server chấp nhận tự động:</strong>
        Mã Key: <code>key</code>, <code>key_code</code>, hoặc <code>license</code> · Mã thiết bị: <code>hwid</code>, <code>device_id</code>, hoặc <code>uuid</code>.
        Không phân biệt chữ hoa/thường khi tra mã Key. Có thể gửi bằng <code>application/json</code>, <code>application/x-www-form-urlencoded</code>, hoặc <code>GET ?key=...&amp;hwid=...</code>. CORS <code>*</code> bật sẵn.
      </div>
    </section>

    <!-- 3. Upgraded Live API Tester -->
    <section class="card" id="tester">
      <div class="card-head">
        <h2 class="card-title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="2" aria-hidden="true">
            <polygon points="5 3 19 12 5 21 5 3"/>
          </svg>
          3. Live API Tester (Test Check Key &amp; Đếm Ngược Thực Tế)
        </h2>
        <button type="button" class="btn-sm" id="copyTestJsonBtn">Copy JSON Kết Quả</button>
      </div>

      <form id="apiTestForm">
        <div class="form-row">
          <div>
            <label for="testAction">Endpoint</label>
            <select id="testAction">
              <option value="verify">verify (Xác thực + Bind HWID)</option>
              <option value="check">check (Chỉ đọc trạng thái + giờ)</option>
              <option value="health">health (Trạng thái Server)</option>
            </select>
          </div>
          <div>
            <label for="testKey">Mã Key</label>
            <input type="text" id="testKey" placeholder="VD: FREE-XXXX-XXXX">
          </div>
          <div>
            <label for="testHwid">HWID Thiết Bị (tuỳ chọn với check)</label>
            <input type="text" id="testHwid" placeholder="VD: IPHONE-TEST-01">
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
      <pre id="apiTestOutput" class="code-out">// Chọn endpoint, nhập Key/HWID rồi bấm "Gửi Request Test" để xem JSON thực tế &amp; đồng hồ đếm ngược...</pre>
    </section>

    <!-- 4. Sample JSON Responses + Complete Field Reference -->
    <section class="card" id="schema">
      <div class="card-head">
        <h2 class="card-title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#c084fc" stroke-width="2" aria-hidden="true">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>
            <line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/>
          </svg>
          4. Phản Hồi JSON Mẫu &amp; Bảng Giải Thích Từng Trường
        </h2>
        <button type="button" class="btn-sm btn-sky" id="copySampleJsonBtn">Copy JSON Mẫu</button>
      </div>

      <div class="tabs" role="tablist" aria-label="Chọn mẫu phản hồi JSON">
        <button type="button" class="sample-tab active" data-sample="valid_24h">Valid (24h)</button>
        <button type="button" class="sample-tab" data-sample="valid_lifetime">Valid (Vĩnh viễn)</button>
        <button type="button" class="sample-tab" data-sample="locked">Locked (Bị khoá)</button>
        <button type="button" class="sample-tab" data-sample="expired">Expired (Hết hạn)</button>
        <button type="button" class="sample-tab" data-sample="hwid_mismatch">HWID Mismatch</button>
        <button type="button" class="sample-tab" data-sample="invalid">Invalid</button>
      </div>
      <pre id="sampleJsonBox" class="code-out"></pre>

      <h3 style="margin:20px 0 10px; font-size:0.96rem;">Bảng Giải Thích Chi Tiết Các Trường Trả Về</h3>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th style="width:220px;">Trường JSON</th>
              <th style="width:110px;">Kiểu</th>
              <th>Ý nghĩa &amp; cách sử dụng ở phía Client</th>
            </tr>
          </thead>
          <tbody>
            <tr class="group-row"><td colspan="3">Nhóm 1 — Trạng thái &amp; định danh Key</td></tr>
            <tr><td><code>ok</code></td><td><code>bool</code></td><td><code>true</code> khi Key dùng được, <code>false</code> khi lỗi / khoá / hết hạn / sai máy.</td></tr>
            <tr><td><code>status</code></td><td><code>string</code></td><td>Mã chuẩn: <code>valid</code>, <code>invalid</code>, <code>locked</code>, <code>expired</code>, <code>hwid_mismatch</code>.</td></tr>
            <tr><td><code>is_valid</code></td><td><code>bool</code></td><td>Có mặt ở <strong>mọi phản hồi</strong> (kể cả lỗi). Đồng nhất với <code>ok</code>.</td></tr>
            <tr><td><code>is_expired</code></td><td><code>bool</code></td><td><code>true</code> khi Key đã quá thời hạn <code>expires_at</code>.</td></tr>
            <tr><td><code>is_lifetime</code></td><td><code>bool</code></td><td><code>true</code> nếu Key là gói <strong>Vĩnh viễn</strong> (không đếm ngược, luôn còn hạn).</td></tr>
            <tr><td><code>key_code</code></td><td><code>string</code></td><td>Mã Key chuẩn (vd: <code>FREE-AB12-CD34</code>).</td></tr>
            <tr><td><code>key_type</code></td><td><code>string</code></td><td>Loại Key: <code>free</code> hoặc <code>vip</code>.</td></tr>
            <tr><td><code>state</code></td><td><code>string</code></td><td>Trạng thái gốc trong DB: <code>active</code>, <code>pending</code> (chưa kích hoạt lần đầu), <code>locked</code>, <code>expired</code>.</td></tr>
            <tr><td><code>msg</code></td><td><code>string</code></td><td>Thông báo tiếng Việt để hiển thị trực tiếp cho người dùng.</td></tr>
            <tr><td><code>lock_reason</code></td><td><code>string</code></td><td>Lý do Admin khoá Key (chỉ có giá trị khi <code>status === "locked"</code>).</td></tr>

            <tr class="group-row"><td colspan="3">Nhóm 2 — Thời gian thực, hạn dùng &amp; đếm ngược (Chống chỉnh giờ máy)</td></tr>
            <tr><td><code>server_time</code></td><td><code>int</code></td><td>Unix timestamp (giây) hiện tại của Server — <strong>luôn có ở mọi phản hồi</strong> để tính độ lệch giờ máy.</td></tr>
            <tr><td><code>server_time_iso</code></td><td><code>string</code></td><td>Thời gian Server chuẩn ISO-8601 UTC (vd: <code>2026-12-28T13:20:00Z</code>).</td></tr>
            <tr><td><code>server_time_vn</code></td><td><code>string</code></td><td>Thời gian Server giờ Việt Nam UTC+7 (<code>dd/mm/yyyy HH:MM:SS</code>).</td></tr>
            <tr><td><code>expires_at</code></td><td><code>int</code></td><td>Unix timestamp lúc hết hạn (<code>0</code> nếu Vĩnh viễn hoặc chưa kích hoạt lần đầu).</td></tr>
            <tr><td><code>expires_iso</code></td><td><code>string</code></td><td>Hạn dùng chuẩn ISO-8601 UTC (rỗng nếu Vĩnh viễn / pending).</td></tr>
            <tr><td><code>expires_vn</code></td><td><code>string</code></td><td>Hạn dùng giờ VN (vd: <code>29/12/2026 20:20:00</code>, <code>Vĩnh viễn</code>, hoặc <code>Chưa kích hoạt</code>).</td></tr>
            <tr><td><code>expire</code></td><td><code>string</code></td><td>Tương thích client cũ trên <code>verify</code>: <code>"YYYY-MM-DD HH:MM:SS"</code> (UTC) hoặc <code>"lifetime"</code>.</td></tr>
            <tr><td><code>remaining_seconds</code></td><td><code>int</code></td><td>Số giây còn lại chính xác theo đồng hồ Server (<code>-1</code> = Vĩnh viễn, <code>0</code> = Đã hết hạn).</td></tr>
            <tr><td><code>remaining_human</code></td><td><code>string</code></td><td>Chuỗi thời gian tiếng Việt dựng sẵn (vd: <code>"23 giờ 59 phút 45 giây"</code>, <code>"6 ngày 23 giờ 59 phút"</code>, <code>"Vĩnh viễn"</code>).</td></tr>
            <tr><td><code>remaining.days/hours/minutes/seconds</code></td><td><code>object</code></td><td>Tách sẵn 4 số nguyên <code>days</code>, <code>hours</code>, <code>minutes</code>, <code>seconds</code> để vẽ đồng hồ UI (<code>days = -1</code> khi Vĩnh viễn).</td></tr>
            <tr><td><code>duration_seconds</code> / <code>duration_label</code></td><td><code>int / string</code></td><td>Tổng thời lượng gói Key gốc (vd: <code>86400</code> / <code>"24 giờ"</code> hoặc <code>"Vĩnh viễn"</code>).</td></tr>
            <tr><td><code>activate_on_first_use</code></td><td><code>bool</code></td><td><code>true</code> nếu Key chỉ bắt đầu đếm giờ từ lần <code>verify</code> hợp lệ đầu tiên.</td></tr>

            <tr class="group-row"><td colspan="3">Nhóm 3 — Quản lý thiết bị (HWID) &amp; Bảo mật</td></tr>
            <tr><td><code>bound_devices</code> / <code>max_devices</code></td><td><code>int</code></td><td>Số thiết bị đã gắn / tối đa cho phép (vd: <code>1 / 1</code>).</td></tr>
            <tr><td><code>bound_hwids</code> / <code>hwid</code></td><td><code>array / string</code></td><td>Danh sách HWID đã gắn và HWID đầu tiên.</td></tr>
            <tr><td><code>hwid_allowed</code></td><td><code>bool</code></td><td>Chỉ có ở <code>action=check&amp;hwid=...</code>: cho biết thiết bị đó có được phép đăng nhập mà không cần gắn thử hay không.</td></tr>
            <tr><td><code>verify_count</code></td><td><code>int</code></td><td>Tổng số lần Key đã xác thực thành công qua <code>verify</code>.</td></tr>
            <tr><td><code>decrypt_key</code></td><td><code>string</code></td><td>Khoá giải mã XOR (chỉ trả ở <code>verify</code> khi <code>status === "valid"</code>, không bao giờ trả ở <code>check</code>).</td></tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- 5. Complete Code Snippets -->
    <section class="card" id="snippets">
      <div class="card-head">
        <h2 class="card-title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2" aria-hidden="true">
            <polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>
          </svg>
          5. Code Mẫu Hoàn Chỉnh (Check Key + Đếm Ngược Chống Chỉnh Giờ + Xử Lý Lỗi)
        </h2>
        <button type="button" class="btn-sm btn-sky" id="copySnippetBtn">Copy Code Mẫu</button>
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

    <!-- 6. Status Codes & Client Actions -->
    <section class="card" id="statuses">
      <div class="card-head">
        <h2 class="card-title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2" aria-hidden="true">
            <rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/>
          </svg>
          6. Bảng Mã Trạng Thái (<code>status</code>) &amp; Cách Client Nên Xử Lý
        </h2>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th><code>status</code></th>
              <th><code>ok</code></th>
              <th>Ý nghĩa</th>
              <th>Hành động khuyến nghị cho Client</th>
            </tr>
          </thead>
          <tbody>
            <tr><td><code>valid</code></td><td><code>true</code></td><td>Key hợp lệ, chưa hết hạn, đúng HWID (trả đủ <code>server_time</code>, <code>remaining_seconds</code>, <code>remaining_human</code>, <code>expires_vn</code>, <code>decrypt_key</code>).</td><td>Cho phép vào app; lưu <code>deadline</code> theo <code>remaining_seconds</code>; hiển thị thời gian còn lại.</td></tr>
            <tr><td><code>invalid</code></td><td><code>false</code></td><td>Key không tồn tại, để trống hoặc đã bị Admin xoá.</td><td>Báo sai Key, mở nút GetKey Free: <code><?= $e($baseUrl) ?>/?hwid={HWID}</code>.</td></tr>
            <tr><td><code>locked</code></td><td><code>false</code></td><td>Key đã bị Admin khoá (kèm <code>lock_reason</code> nếu có).</td><td>Chặn ngay lập tức, xoá Key đã lưu và hiển thị <code>msg</code> + <code>lock_reason</code>.</td></tr>
            <tr><td><code>expired</code></td><td><code>false</code></td><td>Key đã hết hạn (<code>remaining_seconds: 0</code>, <code>is_expired: true</code>).</td><td>Đóng phiên sử dụng, mời khách lấy Key mới tại trang GetKey Free.</td></tr>
            <tr><td><code>hwid_mismatch</code></td><td><code>false</code></td><td>Key đã đạt giới hạn thiết bị (<code>bound_devices / max_devices</code>).</td><td>Không cho đăng nhập máy lạ; hướng dẫn khách liên hệ Admin để Reset HWID.</td></tr>
          </tbody>
        </table>
      </div>
    </section>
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

      // Live synced VN server clock in topbar
      function updateServerClock() {
        const nowServer = INIT_SERVER_TS + Math.floor((Date.now() - INIT_CLIENT_MS) / 1000);
        $('liveServerClock').textContent = `${formatVnClock(nowServer)} · Unix ${nowServer}`;
      }
      updateServerClock();
      setInterval(updateServerClock, 1000);

      document.querySelectorAll('[data-copy]').forEach((btn) => {
        btn.addEventListener('click', () => copyText(btn.dataset.copy));
      });

      // Sample JSON Responses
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
          activate_on_first_use: false,
          duration_seconds: 86400,
          duration_label: '24 giờ',
          server_time: INIT_SERVER_TS,
          server_time_iso: new Date(INIT_SERVER_TS * 1000).toISOString().replace('.000Z', 'Z'),
          server_time_vn: formatVnClock(INIT_SERVER_TS),
          expires_at: INIT_SERVER_TS + 86385,
          expires_iso: new Date((INIT_SERVER_TS + 86385) * 1000).toISOString().replace('.000Z', 'Z'),
          expires_vn: formatVnClock(INIT_SERVER_TS + 86385),
          expire: new Date((INIT_SERVER_TS + 86385) * 1000).toISOString().slice(0, 19).replace('T', ' '),
          remaining_seconds: 86385,
          remaining_human: '23 giờ 59 phút 45 giây',
          remaining: { days: 0, hours: 23, minutes: 59, seconds: 45 },
          max_devices: 1,
          bound_devices: 1,
          bound_hwids: ['IPHONE-UUID-01'],
          hwid: 'IPHONE-UUID-01',
          verify_count: 1,
          decrypt_key: 'SAMPLE_DECRYPT_KEY_FROM_ADMIN',
          msg: 'Xác thực Key thành công!'
        },
        valid_lifetime: {
          ok: true,
          status: 'valid',
          is_valid: true,
          is_expired: false,
          is_locked: false,
          key_code: 'VIP-LIFE-2026',
          key_type: 'vip',
          state: 'active',
          is_lifetime: true,
          duration_seconds: 0,
          duration_label: 'Vĩnh viễn',
          server_time: INIT_SERVER_TS,
          server_time_vn: formatVnClock(INIT_SERVER_TS),
          expires_at: 0,
          expires_iso: '',
          expires_vn: 'Vĩnh viễn',
          expire: 'lifetime',
          remaining_seconds: -1,
          remaining_human: 'Vĩnh viễn',
          remaining: { days: -1, hours: 0, minutes: 0, seconds: 0 },
          max_devices: 2,
          bound_devices: 1,
          bound_hwids: ['PC-WIN-01'],
          hwid: 'PC-WIN-01',
          verify_count: 12,
          decrypt_key: 'SAMPLE_DECRYPT_KEY_FROM_ADMIN',
          msg: 'Xác thực Key thành công!'
        },
        locked: {
          ok: false,
          status: 'locked',
          is_valid: false,
          is_expired: false,
          server_time: INIT_SERVER_TS,
          server_time_iso: new Date(INIT_SERVER_TS * 1000).toISOString().replace('.000Z', 'Z'),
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
        hwid_mismatch: {
          ok: false,
          status: 'hwid_mismatch',
          is_valid: false,
          is_expired: false,
          server_time: INIT_SERVER_TS,
          server_time_vn: formatVnClock(INIT_SERVER_TS),
          max_devices: 1,
          bound_devices: 1,
          msg: 'Key đã đạt giới hạn thiết bị (1/1). Liên hệ Admin để reset HWID.'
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

      let curSample = 'valid_24h';
      function renderSample(name) {
        curSample = name;
        $('sampleJsonBox').textContent = JSON.stringify(SAMPLES[name] || SAMPLES.valid_24h, null, 2);
        document.querySelectorAll('.sample-tab').forEach((b) => b.classList.toggle('active', b.dataset.sample === name));
      }
      document.querySelectorAll('.sample-tab').forEach((b) => {
        b.addEventListener('click', () => renderSample(b.dataset.sample));
      });
      $('copySampleJsonBtn').addEventListener('click', () => copyText($('sampleJsonBox').textContent, 'Đã copy JSON mẫu!'));
      renderSample('valid_24h');

      // Production-ready snippets across 7 languages
      const PHP_OPEN = '<' + '?php';
      const SNIPPETS = {
        curl: `# 1. Xác thực Key + gắn HWID (trả thời gian & decrypt_key)
curl -X POST "${BASE}/verify.php" \\
  -H "Content-Type: application/json" \\
  -d '{"key":"FREE-XXXX-XXXX","hwid":"DEVICE_ID_01"}'

# 2. Chỉ đọc trạng thái + thời gian còn lại + kiểm tra HWID có hợp lệ không
curl "${BASE}/api.php?action=check&key=FREE-XXXX-XXXX&hwid=DEVICE_ID_01"

# 3. Đồng bộ giờ Server & kiểm tra trạng thái online
curl "${BASE}/api.php?action=health"`,

        python: `import time
import requests

BASE_URL = "${BASE}"

def verify_key(key: str, hwid: str) -> dict:
    r = requests.post(
        f"{BASE_URL}/verify.php",
        json={"key": key.strip(), "hwid": hwid.strip()},
        timeout=10,
    )
    return r.json()

def format_left(sec: int) -> str:
    if sec < 0:
        return "Vĩnh viễn"
    if sec <= 0:
        return "Đã hết hạn"
    d, rem = divmod(sec, 86400)
    h, rem = divmod(rem, 3600)
    m, s = divmod(rem, 60)
    return f"{d}n {h:02d}:{m:02d}:{s:02d}" if d else f"{h:02d}:{m:02d}:{s:02d}"

hwid = "DEVICE_ID_01"
data = verify_key("FREE-XXXX-XXXX", hwid)

if data.get("ok") and data.get("status") == "valid":
    is_life = bool(data.get("is_lifetime"))
    # Chống chỉnh giờ máy: dùng monotonic clock + remaining_seconds từ Server
    deadline = None if is_life else time.monotonic() + int(data.get("remaining_seconds", 0))
    print("OK! Loai:", data.get("key_type"), "| Han VN:", data.get("expires_vn"))
    print("Con lai (server):", data.get("remaining_human"))
    if deadline is not None:
        left = max(0, int(deadline - time.monotonic()))
        print("Dong ho anti-spoof:", format_left(left))
else:
    st = data.get("status")
    print(f"KHONG HOP LE [{st}]:", data.get("msg"))
    if st in ("invalid", "expired"):
        print(f"Lay Key Free 24h tai: {BASE_URL}/?hwid={hwid}")`,

        javascript: `const BASE_URL = "${BASE}";

async function verifyKey(key, hwid) {
  const res = await fetch(BASE_URL + "/verify.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ key: key.trim(), hwid: hwid.trim() }),
  });
  return res.json();
}

function formatLeft(sec) {
  if (sec < 0) return "Vĩnh viễn";
  if (sec <= 0) return "Đã hết hạn";
  const d = Math.floor(sec / 86400);
  const h = Math.floor((sec % 86400) / 3600);
  const m = Math.floor((sec % 3600) / 60);
  const s = Math.floor(sec % 60);
  const p = (n) => String(n).padStart(2, "0");
  return d > 0 ? \`\${d} ngày \${p(h)}:\${p(m)}:\${p(s)}\` : \`\${p(h)}:\${p(m)}:\${p(s)}\`;
}

// Dùng performance.now() để chống chỉnh đồng hồ hệ thống
const hwid = "DEVICE_ID_01";
const data = await verifyKey("FREE-XXXX-XXXX", hwid);

if (data.ok && data.status === "valid") {
  console.log("Hợp lệ!", data.key_type, "Hết hạn VN:", data.expires_vn);
  const startPerf = performance.now();
  const baseLeft = Number(data.remaining_seconds);
  if (data.is_lifetime || baseLeft < 0) {
    console.log("Thời gian: Vĩnh viễn");
  } else {
    const timer = setInterval(() => {
      const elapsed = Math.floor((performance.now() - startPerf) / 1000);
      const left = Math.max(0, baseLeft - elapsed);
      console.log("Còn lại:", formatLeft(left));
      if (left === 0) clearInterval(timer);
    }, 1000);
  }
  // Nên gọi lại check/verify mỗi 5-10 phút để bắt locked / expired / hwid_mismatch
} else {
  console.warn("Lỗi:", data.status, data.msg);
  if (data.status === "invalid" || data.status === "expired") {
    console.log(\`Lấy Key Free 24h: \${BASE_URL}/?hwid=\${encodeURIComponent(hwid)}\`);
  }
}`,

        php: `${PHP_OPEN}
$baseUrl = '${BASE}';
$key = 'FREE-XXXX-XXXX';
$hwid = 'DEVICE_ID_01';

$ch = curl_init($baseUrl . '/verify.php');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 10,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS     => json_encode(['key' => $key, 'hwid' => $hwid]),
]);
$raw = curl_exec($ch);
curl_close($ch);

$data = json_decode((string)$raw, true) ?: [];
if (!empty($data['ok']) && ($data['status'] ?? '') === 'valid') {
    $offset = (int)($data['server_time'] ?? time()) - time();
    $serverNow = time() + $offset;
    $isLife = !empty($data['is_lifetime']);
    $left = $isLife ? -1 : max(0, (int)($data['expires_at'] ?? 0) - $serverNow);
    echo "HOP LE | Con lai: " . ($data['remaining_human'] ?? '') . " ({$left}s)\\n";
    echo "Het han VN: " . ($data['expires_vn'] ?? '') . "\\n";
} else {
    $st = $data['status'] ?? 'invalid';
    echo "LOI [{$st}]: " . ($data['msg'] ?? 'Khong xac dinh') . "\\n";
    if (in_array($st, ['invalid', 'expired'], true)) {
        echo "Lay Key Free 24h: {$baseUrl}/?hwid=" . rawurlencode($hwid) . "\\n";
    }
}`,

        csharp: `using System;
using System.Diagnostics;
using System.Net.Http;
using System.Text;
using System.Text.Json;
using System.Threading.Tasks;

var baseUrl = "${BASE}";
var hwid = "DEVICE_ID_01";
var key = "FREE-XXXX-XXXX";

using var client = new HttpClient { Timeout = TimeSpan.FromSeconds(10) };
var payload = JsonSerializer.Serialize(new { key, hwid });
var resp = await client.PostAsync($"{baseUrl}/verify.php",
    new StringContent(payload, Encoding.UTF8, "application/json"));
var json = JsonDocument.Parse(await resp.Content.ReadAsStringAsync()).RootElement;

var ok = json.GetProperty("ok").GetBoolean();
var status = json.GetProperty("status").GetString();
if (ok && status == "valid") {
    var isLifetime = json.GetProperty("is_lifetime").GetBoolean();
    var remainingSec = json.GetProperty("remaining_seconds").GetInt64();
    var sw = Stopwatch.StartNew(); // Chống chỉnh đồng hồ máy Windows
    Console.WriteLine($"OK | Hết hạn VN: {json.GetProperty("expires_vn").GetString()}");
    Console.WriteLine($"Còn lại: {(isLifetime ? "Vĩnh viễn" : json.GetProperty("remaining_human").GetString())}");
    // Bất kỳ lúc nào: long left = Math.Max(0, remainingSec - (long)sw.Elapsed.TotalSeconds);
} else {
    Console.WriteLine($"LỖI [{status}]: {json.GetProperty("msg").GetString()}");
    if (status is "invalid" or "expired")
        Console.WriteLine($"Lấy Key Free 24h: {baseUrl}/?hwid={Uri.EscapeDataString(hwid)}");
}`,

        cpp: `// Objective-C++ (iOS / macOS) — chống chỉnh giờ máy bằng CACurrentMediaTime()
NSString *baseUrl = @"${BASE}";
NSString *key = @"FREE-XXXX-XXXX";
NSString *hwid = @"DEVICE_UUID_KEYCHAIN";

NSURL *url = [NSURL URLWithString:[NSString stringWithFormat:@"%@/verify.php", baseUrl]];
NSMutableURLRequest *req = [NSMutableURLRequest requestWithURL:url];
req.HTTPMethod = @"POST";
req.timeoutInterval = 10;
[req setValue:@"application/json" forHTTPHeaderField:@"Content-Type"];
NSDictionary *body = @{@"key": key, @"hwid": hwid};
req.HTTPBody = [NSJSONSerialization dataWithJSONObject:body options:0 error:nil];

[[[NSURLSession sharedSession] dataTaskWithRequest:req completionHandler:^(NSData *d, NSURLResponse *r, NSError *e) {
    if (e || !d) return;
    NSDictionary *json = [NSJSONSerialization JSONObjectWithData:d options:0 error:nil];
    BOOL ok = [json[@"ok"] boolValue];
    NSString *status = json[@"status"] ?: @"invalid";
    if (ok && [status isEqualToString:@"valid"]) {
        BOOL isLife = [json[@"is_lifetime"] boolValue];
        NSInteger remSec = [json[@"remaining_seconds"] integerValue];
        NSString *remHuman = json[@"remaining_human"] ?: @"";
        NSString *expiresVn = json[@"expires_vn"] ?: @"";
        NSString *decryptKey = json[@"decrypt_key"] ?: @"";
        // Chống tua giờ: lưu deadline = CACurrentMediaTime() + remSec (nếu !isLife)
        NSLog(@"OK! %@ | Han VN: %@ | decrypt len=%lu", isLife ? @"Vĩnh viễn" : remHuman, expiresVn, (unsigned long)decryptKey.length);
    } else {
        NSLog(@"LOI [%@]: %@", status, json[@"msg"]);
        // Nếu invalid/expired -> mở Safari: baseUrl + "/?hwid=" + hwid
    }
}] resume];`,

        lua: `-- Lua (cần socket.http + ltn12 + cjson/dkjson; với GameGuardian dùng gg.makeRequest)
local http = require("socket.http")
local ltn12 = require("ltn12")
local json = require("cjson") -- hoặc dkjson

local BASE_URL = "${BASE}"
local key, hwid = "FREE-XXXX-XXXX", "DEVICE_ID_01"
local payload = json.encode({ key = key, hwid = hwid })
local out = {}

http.request{
  url = BASE_URL .. "/verify.php",
  method = "POST",
  headers = {
    ["Content-Type"] = "application/json",
    ["Content-Length"] = #payload
  },
  source = ltn12.source.string(payload),
  sink = ltn12.sink.table(out)
}

local res = json.decode(table.concat(out))
if res and res.ok and res.status == "valid" then
  local rem = res.is_lifetime and "Vĩnh viễn" or tostring(res.remaining_human)
  print("HOP LE | Con lai: " .. rem .. " | Han VN: " .. tostring(res.expires_vn))
  -- Bù lệch giờ server: local offset = (res.server_time or os.time()) - os.time()
  -- Re-check mỗi 5-10 phút để phát hiện locked / expired / hwid_mismatch
else
  local st = res and res.status or "invalid"
  print("LOI [" .. st .. "]: " .. (res and res.msg or "Loi mang"))
  print("Lay Key Free 24h: " .. BASE_URL .. "/?hwid=" .. hwid)
end`
      };

      let curLang = 'curl';
      function renderSnippet(lang) {
        curLang = lang;
        $('snippetBox').textContent = SNIPPETS[lang] || SNIPPETS.curl;
        document.querySelectorAll('.tab-btn').forEach((b) => b.classList.toggle('active', b.dataset.lang === lang));
      }
      document.querySelectorAll('.tab-btn').forEach((b) => {
        b.addEventListener('click', () => renderSnippet(b.dataset.lang));
      });
      $('copySnippetBtn').addEventListener('click', () => copyText(SNIPPETS[curLang], `Đã copy code mẫu ${curLang}!`));
      renderSnippet('curl');

      // Auto-updating live cURL command preview
      function updateCurlPreview() {
        const act = $('testAction').value;
        const key = $('testKey').value.trim() || 'FREE-XXXX-XXXX';
        const hwid = $('testHwid').value.trim();
        let cmd = '';
        if (act === 'verify') {
          cmd = `curl -X POST "${BASE}/verify.php" -H "Content-Type: application/json" -d '${JSON.stringify({ key, hwid: hwid || 'DEVICE_ID_01' })}'`;
        } else if (act === 'check') {
          cmd = `curl "${BASE}/api.php?action=check&key=${encodeURIComponent(key)}${hwid ? '&hwid=' + encodeURIComponent(hwid) : ''}"`;
        } else {
          cmd = `curl "${BASE}/api.php?action=health"`;
        }
        $('liveCurlPreview').textContent = cmd;
      }
      ['testAction', 'testKey', 'testHwid'].forEach((id) => {
        $(id).addEventListener('input', updateCurlPreview);
        $(id).addEventListener('change', updateCurlPreview);
      });
      $('copyCurlPreviewBtn').addEventListener('click', () => copyText($('liveCurlPreview').textContent, 'Đã copy lệnh cURL!'));
      $('copyTestJsonBtn').addEventListener('click', () => {
        copyText(lastTestRaw || $('apiTestOutput').textContent, 'Đã copy JSON kết quả!');
      });
      updateCurlPreview();

      // Render human-readable summary & live ticking countdown inside Tester
      function renderTestSummary(act, data) {
        const box = $('apiTestSummary');
        clearInterval(countdownTimer);
        countdownTimer = null;

        if (!data || typeof data !== 'object') {
          box.classList.add('hidden');
          return;
        }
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
        const devText = (data.max_devices !== undefined)
          ? `${data.bound_devices ?? 0} / ${data.max_devices}` + (typeof data.hwid_allowed === 'boolean' ? (data.hwid_allowed ? ' (HWID OK)' : ' (HWID đầy)') : '')
          : '—';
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
            const elapsed = Math.floor((performance.now() - startPerf) / 1000);
            const left = Math.max(0, baseRem - elapsed);
            el.textContent = formatRemaining(left);
            if (left === 0) clearInterval(countdownTimer);
          }, 1000);
        }
      }

      // Live API Tester submit
      $('apiTestForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const act = $('testAction').value;
        const key = $('testKey').value.trim();
        const hwid = $('testHwid').value.trim();
        const btn = $('apiTestSubmitBtn');
        btn.disabled = true;
        const t0 = performance.now();
        try {
          let res;
          if (act === 'verify') {
            res = await fetch('verify.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ key, hwid })
            });
          } else if (act === 'check') {
            let url = 'api.php?action=check&key=' + encodeURIComponent(key);
            if (hwid) url += '&hwid=' + encodeURIComponent(hwid);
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

      // Full Markdown documentation export (1-click Copy)
      function buildFullMarkdownDocs() {
        return [
          `# Nexus Key Server — Tài Liệu Tích Hợp API Đầy Đủ`,
          ``,
          `- **Base URL:** \`${BASE}\``,
          `- **CORS:** \`*\` (mọi domain / app đều gọi được)`,
          `- **Định dạng gửi:** JSON body, \`application/x-www-form-urlencoded\`, hoặc \`GET\` query`,
          `- **Tham số thay thế:** \`key\` / \`key_code\` / \`license\` · \`hwid\` / \`device_id\` / \`uuid\``,
          `- **Múi giờ hiển thị:** UTC+7 (Việt Nam, \`dd/mm/yyyy HH:MM:SS\`)`,
          ``,
          `## 1. Quy Trình Tích Hợp 4 Bước`,
          `1. **Tạo & lưu HWID cố định** trên thiết bị (iOS Keychain / Android ID / Windows MachineGuid / UUID). Nếu chưa có Key, mở trình duyệt: \`${BASE}/?hwid={HWID}\` để khách vượt Link4m nhận Key Free 24h.`,
          `2. **Xác thực Key:** gọi \`POST ${BASE}/verify.php\` với JSON \`{"key":"FREE-XXXX-XXXX","hwid":"DEVICE_ID_01"}\`. Chỉ mở app khi \`ok === true && status === "valid"\`.`,
          `3. **Kiểm tra thời gian & đếm ngược chống chỉnh giờ máy:**`,
          `   - Nếu \`is_lifetime === true\`: hiển thị \`"Vĩnh viễn"\`.`,
          `   - Cách A (khuyên dùng): \`deadline = monotonic_now + remaining_seconds\`.`,
          `   - Cách B (bù lệch giờ): \`offset = server_time - local_now\`; \`left = expires_at - (local_now + offset)\`.`,
          `4. **Kiểm tra lại định kỳ (mỗi 5–10 phút hoặc khi mở lại app):** dùng \`GET ${BASE}/api.php?action=check&key={KEY}&hwid={HWID}\` hoặc \`POST /verify.php\` để bắt ngay \`locked\`, \`expired\`, \`hwid_mismatch\`, \`invalid\`.`,
          ``,
          `## 2. Danh Sách Endpoints`,
          `- \`POST / GET ${BASE}/verify.php\` — Xác thực Key, gắn HWID, trả \`decrypt_key\` & toàn bộ trường thời gian.`,
          `- \`POST / GET ${BASE}/api.php?action=verify\` — Endpoint đầy đủ tương đương \`/verify.php\`.`,
          `- \`GET ${BASE}/api.php?action=check&key={KEY}&hwid={HWID}\` — Chỉ đọc trạng thái & thời gian (không gắn HWID, không kích hoạt Key dùng lần đầu, không lộ \`decrypt_key\`, trả \`hwid_allowed\` nếu có \`hwid\`).`,
          `- \`GET ${BASE}/api.php?action=health\` — Kiểm tra server online & lấy \`server_time\` / \`server_time_vn\`.`,
          `- \`GET ${BASE}/?hwid={HWID}\` — Trang GetKey Free 24h qua Link4m.`,
          ``,
          `## 3. Các Trường Thời Gian & Trạng Thái Quan Trọng`,
          `- \`ok\` (bool), \`status\` (\`valid\` | \`invalid\` | \`locked\` | \`expired\` | \`hwid_mismatch\`), \`is_valid\` (bool), \`is_expired\` (bool), \`is_lifetime\` (bool)`,
          `- \`server_time\` (int Unix), \`server_time_iso\` (UTC), \`server_time_vn\` (UTC+7) — **luôn có ở mọi phản hồi**`,
          `- \`expires_at\` (int Unix, \`0\` nếu Vĩnh viễn/chưa kích hoạt), \`expires_iso\`, \`expires_vn\`, \`expire\``,
          `- \`remaining_seconds\` (int, \`-1\`=Vĩnh viễn, \`0\`=Hết hạn), \`remaining_human\` (vd: \`"23 giờ 59 phút 45 giây"\`), \`remaining.{days,hours,minutes,seconds}\``,
          `- \`bound_devices\`, \`max_devices\`, \`bound_hwids\`, \`hwid_allowed\` (chỉ ở \`check\`), \`lock_reason\`, \`decrypt_key\` (chỉ ở \`verify\` khi \`valid\`), \`msg\``,
          ``,
          `## 4. Phản Hồi JSON Mẫu`,
          `### Valid (24h)`,
          '```json',
          JSON.stringify(SAMPLES.valid_24h, null, 2),
          '```',
          `### Valid (Vĩnh viễn)`,
          '```json',
          JSON.stringify(SAMPLES.valid_lifetime, null, 2),
          '```',
          `### Locked`,
          '```json',
          JSON.stringify(SAMPLES.locked, null, 2),
          '```',
          `### Expired`,
          '```json',
          JSON.stringify(SAMPLES.expired, null, 2),
          '```',
          `### HWID Mismatch`,
          '```json',
          JSON.stringify(SAMPLES.hwid_mismatch, null, 2),
          '```',
          `### Invalid`,
          '```json',
          JSON.stringify(SAMPLES.invalid, null, 2),
          '```',
        ].join('\n');
      }

      $('copyFullDocsBtn').addEventListener('click', () => {
        copyText(buildFullMarkdownDocs(), 'Đã copy toàn bộ tài liệu API (.md)!');
      });
    })();
  </script>
</body>
</html>
