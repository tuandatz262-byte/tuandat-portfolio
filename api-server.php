<?php
declare(strict_types=1);
require_once __DIR__ . '/core.php';

$siteName = ks_get_setting($ksPdo, 'site_name', 'NEXUS KEY SERVER');
$baseUrl = ks_base_url();
$apiNote = ks_get_setting($ksPdo, 'public_api_note', 'API Key Server công khai — tích hợp xác thực License Key cho mọi ứng dụng, tool, script.');
$serverTime = time();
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
      background: radial-gradient(circle at 80% 0%, rgba(56, 189, 248, 0.08), transparent 40%), var(--bg);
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
    .hidden { display: none !important; }

    .topbar {
      position: sticky; top: 0; z-index: 20;
      background: rgba(2, 6, 23, 0.88);
      backdrop-filter: blur(12px);
      border-bottom: 1px solid rgba(51, 65, 85, 0.7);
    }
    .topbar-inner {
      max-width: 1120px; margin: 0 auto; padding: 12px 18px;
      display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
    }
    .brand { display: flex; align-items: center; gap: 11px; }
    .brand-icon {
      width: 38px; height: 38px; border-radius: 10px;
      background: rgba(56, 189, 248, 0.14); border: 1px solid rgba(56, 189, 248, 0.4);
      color: var(--sky); display: grid; place-items: center;
    }
    .brand-title { font-weight: 700; font-size: 1rem; }
    .brand-sub { font-size: 0.76rem; color: var(--fg-muted); display: flex; align-items: center; gap: 7px; flex-wrap: wrap; }
    .dot { width: 8px; height: 8px; border-radius: 50%; background: var(--accent); display: inline-block; box-shadow: 0 0 8px var(--accent); }

    button, .btn {
      font: inherit; font-weight: 600; font-size: 0.88rem;
      min-height: 44px; padding: 0 16px; border-radius: 10px;
      border: 1px solid var(--border); background: var(--surface-2); color: var(--fg);
      cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 7px;
      transition: background 180ms ease, border-color 180ms ease;
      text-decoration: none;
    }
    button:hover, .btn:hover { background: #262d47; border-color: #475569; text-decoration: none; }
    .btn-primary { background: var(--accent); color: var(--accent-fg); border-color: var(--accent); font-weight: 700; }
    .btn-primary:hover { background: var(--accent-hover); }
    .btn-sky { background: rgba(56, 189, 248, 0.14); border-color: rgba(56, 189, 248, 0.45); color: #7dd3fc; }
    .btn-sm { min-height: 36px; padding: 0 12px; font-size: 0.8rem; }

    .container { max-width: 1120px; margin: 0 auto; padding: 24px 18px 56px; }
    .hero { margin-bottom: 22px; }
    .hero h1 { font-size: clamp(1.55rem, 3vw, 2.1rem); margin: 0 0 6px; letter-spacing: -0.02em; }
    .hero p { color: var(--fg-muted); margin: 0; }
    .pill {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 4px 10px; border-radius: 999px; font-size: 0.74rem; font-weight: 600;
      font-family: var(--font-mono); border: 1px solid var(--border); background: var(--surface-2);
    }
    .pill-live { color: #86efac; border-color: rgba(34, 197, 94, 0.4); background: rgba(34, 197, 94, 0.1); }
    .pill-method { color: #7dd3fc; border-color: rgba(56, 189, 248, 0.45); background: rgba(56, 189, 248, 0.12); }
    .pill-get { color: #86efac; border-color: rgba(34, 197, 94, 0.45); background: rgba(34, 197, 94, 0.12); }

    .card {
      background: var(--surface); border: 1px solid var(--border);
      border-radius: var(--radius); padding: 20px; margin-bottom: 18px;
    }
    .card-title { font-size: 1.05rem; font-weight: 700; display: flex; align-items: center; gap: 9px; margin: 0 0 12px; }

    .ep-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; }
    @media (max-width: 780px) { .ep-grid { grid-template-columns: 1fr; } }
    .ep-card {
      background: var(--surface-2); border: 1px solid var(--border);
      border-radius: 12px; padding: 14px; display: flex; flex-direction: column; gap: 8px;
    }
    .ep-url {
      background: var(--bg); border: 1px solid var(--border); border-radius: 8px;
      padding: 8px 10px; font-family: var(--font-mono); font-size: 0.78rem; color: #e2e8f0;
      word-break: break-all;
    }

    .form-row { display: grid; grid-template-columns: 180px 1fr 1fr auto; gap: 10px; align-items: end; }
    @media (max-width: 820px) { .form-row { grid-template-columns: 1fr; } }
    label { display: block; font-size: 0.8rem; font-weight: 600; color: #cbd5e1; margin-bottom: 5px; }
    input, select {
      width: 100%; min-height: 44px; padding: 9px 12px; border-radius: 10px;
      border: 1px solid var(--border); background: var(--bg); color: var(--fg);
      font-family: var(--font-mono); font-size: 0.85rem;
    }

    pre.code-out {
      margin: 12px 0 0; padding: 14px; border-radius: 10px;
      background: var(--bg); border: 1px solid var(--border);
      font-family: var(--font-mono); font-size: 0.8rem; line-height: 1.55;
      color: #e2e8f0; overflow-x: auto; white-space: pre;
    }

    .table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
    th, td { text-align: left; padding: 10px 12px; border-bottom: 1px solid rgba(51, 65, 85, 0.7); vertical-align: top; }
    th { color: var(--fg-muted); font-size: 0.76rem; text-transform: uppercase; letter-spacing: 0.04em; }
    code { font-family: var(--font-mono); font-size: 0.82rem; color: #7dd3fc; }

    .tabs { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 10px; }
    .tab-btn { min-height: 36px; padding: 0 13px; font-size: 0.8rem; font-family: var(--font-mono); }
    .tab-btn.active { background: var(--sky); color: #0f172a; border-color: var(--sky); font-weight: 700; }

    #toast {
      position: fixed; bottom: 20px; right: 20px; z-index: 90;
      padding: 11px 16px; border-radius: 10px; background: #0f172a;
      border: 1px solid var(--accent); color: #bbf7d0; font-size: 0.85rem; font-weight: 600;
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
            <span>Công khai — Ai cũng truy cập được</span>
            <span class="pill pill-live">Unix: <?= $serverTime ?></span>
          </div>
        </div>
      </div>

      <nav style="display:flex; gap:8px; flex-wrap:wrap;">
        <a href="index.php" class="btn btn-primary btn-sm">← Lấy Key Free 24h</a>
      </nav>
    </div>
  </header>

  <main class="container">
    <section class="hero">
      <h1>API Key Server &amp; Test Trực Tiếp</h1>
      <p><?= $e($apiNote) ?> Base URL hiện tại: <code><?= $e($baseUrl) ?></code></p>
    </section>

    <!-- Endpoints List -->
    <section class="card">
      <div class="card-title">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#38bdf8" stroke-width="2" aria-hidden="true">
          <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/>
          <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>
        </svg>
        Danh Sách Endpoint Chính
      </div>

      <div class="ep-grid">
        <div class="ep-card">
          <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
            <span class="pill pill-method">POST / GET</span>
            <button type="button" class="btn-sm" data-copy="<?= $e($baseUrl . '/api.php?action=verify') ?>">Copy URL</button>
          </div>
          <strong>Xác thực Key &amp; Khóa HWID (Chính)</strong>
          <div class="ep-url"><?= $e($baseUrl) ?>/api.php?action=verify</div>
          <div style="font-size:0.8rem; color:var(--fg-muted);">Gửi <code>key</code> và <code>hwid</code> (JSON, form-data hoặc query). Trả <code>decrypt_key</code> khi hợp lệ.</div>
        </div>

        <div class="ep-card">
          <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
            <span class="pill pill-method">POST / GET</span>
            <button type="button" class="btn-sm" data-copy="<?= $e($baseUrl . '/verify.php') ?>">Copy URL</button>
          </div>
          <strong>Đường dẫn rút gọn xác thực Key</strong>
          <div class="ep-url"><?= $e($baseUrl) ?>/verify.php</div>
          <div style="font-size:0.8rem; color:var(--fg-muted);">Alias ngắn gọn tương đương <code>api.php?action=verify</code> cho app iOS/Android/PC.</div>
        </div>

        <div class="ep-card">
          <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
            <span class="pill pill-get">GET</span>
            <button type="button" class="btn-sm" data-copy="<?= $e($baseUrl . '/api.php?action=check&key=YOUR_KEY') ?>">Copy URL</button>
          </div>
          <strong>Tra cứu trạng thái Key (Chỉ đọc)</strong>
          <div class="ep-url"><?= $e($baseUrl) ?>/api.php?action=check&amp;key=YOUR_KEY</div>
          <div style="font-size:0.8rem; color:var(--fg-muted);">Không gắn HWID, không kích hoạt key dùng lần đầu, không lộ <code>decrypt_key</code>.</div>
        </div>

        <div class="ep-card">
          <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
            <span class="pill pill-get">GET</span>
            <button type="button" class="btn-sm" data-copy="<?= $e($baseUrl . '/api.php?action=health') ?>">Copy URL</button>
          </div>
          <strong>Kiểm tra trạng thái Server (Health)</strong>
          <div class="ep-url"><?= $e($baseUrl) ?>/api.php?action=health</div>
          <div style="font-size:0.8rem; color:var(--fg-muted);">Trả trạng thái server online, thời gian Unix &amp; cấu hình Link4m.</div>
        </div>
      </div>
    </section>

    <!-- Live Interactive Tester -->
    <section class="card">
      <div class="card-title">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="2" aria-hidden="true">
          <polygon points="5 3 19 12 5 21 5 3"/>
        </svg>
        Live API Tester (Chạy thử trực tiếp)
      </div>

      <form id="apiTestForm">
        <div class="form-row">
          <div>
            <label for="testAction">Endpoint</label>
            <select id="testAction">
              <option value="verify">verify (Xác thực + Bind HWID)</option>
              <option value="check">check (Chỉ đọc trạng thái)</option>
              <option value="health">health (Trạng thái Server)</option>
            </select>
          </div>
          <div>
            <label for="testKey">Mã Key</label>
            <input type="text" id="testKey" placeholder="VD: FREE-XXXX-XXXX">
          </div>
          <div>
            <label for="testHwid">HWID Thiết Bị</label>
            <input type="text" id="testHwid" placeholder="VD: IPHONE-TEST-01">
          </div>
          <button type="submit" class="btn-primary" id="apiTestSubmitBtn">Gửi Request Test</button>
        </div>
      </form>

      <div id="apiTestMeta" class="hidden" style="margin-top:12px; display:flex; gap:8px; align-items:center; flex-wrap:wrap;"></div>
      <pre id="apiTestOutput" class="code-out">// Bấm "Gửi Request Test" để xem phản hồi JSON trực tiếp từ Server...</pre>
    </section>

    <!-- Code Integration Snippets -->
    <section class="card">
      <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:10px;">
        <div class="card-title" style="margin:0;">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2" aria-hidden="true">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>
          </svg>
          Code Mẫu Tích Hợp Nhanh
        </div>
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

    <!-- Response Status Reference -->
    <section class="card">
      <div class="card-title">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2" aria-hidden="true">
          <rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/>
        </svg>
        Bảng Mã Trạng Thái Trả Về
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th><code>status</code></th>
              <th><code>ok</code></th>
              <th>Ý nghĩa</th>
            </tr>
          </thead>
          <tbody>
            <tr><td><code>valid</code></td><td><code>true</code></td><td>Key hợp lệ, chưa hết hạn, đúng HWID (trả kèm <code>decrypt_key</code>, <code>remaining_seconds</code>, <code>expires_at</code>).</td></tr>
            <tr><td><code>invalid</code></td><td><code>false</code></td><td>Key không tồn tại, để trống hoặc đã bị Admin xoá.</td></tr>
            <tr><td><code>locked</code></td><td><code>false</code></td><td>Key đã bị Admin khoá (trả kèm <code>lock_reason</code> nếu có).</td></tr>
            <tr><td><code>expired</code></td><td><code>false</code></td><td>Key đã hết hạn sử dụng.</td></tr>
            <tr><td><code>hwid_mismatch</code></td><td><code>false</code></td><td>Key đã đạt giới hạn thiết bị (<code>bound_devices / max_devices</code>), cần Admin reset HWID.</td></tr>
          </tbody>
        </table>
      </div>
    </section>
  </main>

  <div id="toast" class="hidden" role="status" aria-live="polite"></div>

  <script>
    (() => {
      const BASE = <?= json_encode($baseUrl, JSON_UNESCAPED_SLASHES) ?>;
      const $ = (id) => document.getElementById(id);
      let toastTimer = null;

      function toast(msg) {
        const el = $('toast');
        el.textContent = msg;
        el.classList.remove('hidden');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => el.classList.add('hidden'), 2600);
      }

      async function copyText(txt) {
        try { await navigator.clipboard.writeText(txt); }
        catch (_) {
          const ta = document.createElement('textarea');
          ta.value = txt; document.body.appendChild(ta); ta.select();
          document.execCommand('copy'); ta.remove();
        }
        toast('Đã copy vào Clipboard!');
      }

      document.querySelectorAll('[data-copy]').forEach((btn) => {
        btn.addEventListener('click', () => copyText(btn.dataset.copy));
      });

      const SNIPPETS = {
        curl: `curl -X POST "${BASE}/api.php?action=verify" \\\n  -H "Content-Type: application/json" \\\n  -d '{"key":"FREE-XXXX-XXXX","hwid":"DEVICE_ID_01"}'`,
        python: `import requests\n\nres = requests.post(\n    "${BASE}/api.php?action=verify",\n    json={"key": "FREE-XXXX-XXXX", "hwid": "DEVICE_ID_01"},\n    timeout=10,\n).json()\n\nif res.get("status") == "valid":\n    print("OK! Con lai:", res.get("remaining_seconds"), "giay")\nelse:\n    print("LOI:", res.get("status"), res.get("msg"))`,
        javascript: `const res = await fetch("${BASE}/api.php?action=verify", {\n  method: "POST",\n  headers: { "Content-Type": "application/json" },\n  body: JSON.stringify({ key: "FREE-XXXX-XXXX", hwid: "DEVICE_ID_01" }),\n}).then((r) => r.json());\n\nconsole.log(res.status === "valid" ? "HOP LE" : res.msg, res);`,
        php: `<?php\n$ch = curl_init("${BASE}/verify.php");\ncurl_setopt_array($ch, [\n    CURLOPT_POST => true,\n    CURLOPT_RETURNTRANSFER => true,\n    CURLOPT_HTTPHEADER => ["Content-Type: application/json"],\n    CURLOPT_POSTFIELDS => json_encode(["key" => "FREE-XXXX-XXXX", "hwid" => "DEVICE_ID_01"]),\n]);\n$data = json_decode(curl_exec($ch), true);\ncurl_close($ch);\necho ($data["status"] ?? "") === "valid" ? "OK" : ($data["msg"] ?? "ERROR");`,
        csharp: `using var client = new HttpClient();\nvar body = new StringContent(\n    "{\\"key\\":\\"FREE-XXXX-XXXX\\",\\"hwid\\":\\"DEVICE_ID_01\\"}",\n    System.Text.Encoding.UTF8, "application/json"\n);\nvar resp = await client.PostAsync("${BASE}/verify.php", body);\nConsole.WriteLine(await resp.Content.ReadAsStringAsync());`,
        cpp: `// Objective-C++ (iOS)\nNSURL *url = [NSURL URLWithString:@"${BASE}/verify.php"];\nNSMutableURLRequest *req = [NSMutableURLRequest requestWithURL:url];\nreq.HTTPMethod = @"POST";\n[req setValue:@"application/json" forHTTPHeaderField:@"Content-Type"];\nreq.HTTPBody = [@"{\\"key\\":\\"FREE-XXXX-XXXX\\",\\"hwid\\":\\"UUID\\"}" dataUsingEncoding:NSUTF8StringEncoding];\n[[[NSURLSession sharedSession] dataTaskWithRequest:req completionHandler:^(NSData *d, NSURLResponse *r, NSError *e) {\n    // Parse JSON: status == "valid"\n}] resume];`,
        lua: `local http = require("socket.http")\nlocal ltn12 = require("ltn12")\nlocal payload = '{"key":"FREE-XXXX-XXXX","hwid":"DEVICE_ID_01"}'\nlocal out = {}\nhttp.request{\n  url = "${BASE}/verify.php",\n  method = "POST",\n  headers = { ["Content-Type"] = "application/json", ["Content-Length"] = #payload },\n  source = ltn12.source.string(payload),\n  sink = ltn12.sink.table(out)\n}\nprint(table.concat(out))`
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
      $('copySnippetBtn').addEventListener('click', () => copyText(SNIPPETS[curLang]));
      renderSnippet('curl');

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
            res = await fetch('api.php?action=verify', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ key, hwid })
            });
          } else if (act === 'check') {
            res = await fetch('api.php?action=check&key=' + encodeURIComponent(key));
          } else {
            res = await fetch('api.php?action=health');
          }
          const ms = Math.round(performance.now() - t0);
          const data = await res.json();
          const meta = $('apiTestMeta');
          meta.classList.remove('hidden');
          meta.innerHTML = `<span class="pill pill-live">HTTP ${res.status}</span><span class="pill">${ms} ms</span><span class="pill">action=${act}</span>`;
          $('apiTestOutput').textContent = JSON.stringify(data, null, 2);
        } catch (err) {
          $('apiTestOutput').textContent = 'Lỗi kết nối: ' + err.message;
        } finally {
          btn.disabled = false;
        }
      });
    })();
  </script>
</body>
</html>
