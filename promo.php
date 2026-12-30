<?php
declare(strict_types=1);
require_once __DIR__ . '/core.php';
ks_send_security_headers(true);

$siteName = ks_get_setting($ksPdo, 'site_name', 'NEXUS KEY SERVER');
$telegramGroupUrl = ks_get_setting($ksPdo, 'telegram_group_url', 'https://t.me/apexchat3');
$supportTelegram = ks_get_setting($ksPdo, 'support_telegram', 'https://t.me/tuandatz168');
$e = fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

$v16 = __DIR__ . '/assets/promo/nexus_apple_16x9.mp4';
$v9  = __DIR__ . '/assets/promo/nexus_apple_9x16.mp4';
$sz16 = is_file($v16) ? number_format(filesize($v16) / (1024 * 1024), 1) . ' MB' : 'Full HD';
$sz9  = is_file($v9) ? number_format(filesize($v9) / (1024 * 1024), 1) . ' MB' : 'Full HD';
$verTag = is_file($v16) ? (string)filemtime($v16) : '1';
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
  <title>Video Giới Thiệu — <?= $e($siteName) ?> (Apple Keynote Edition)</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --accent: #0067c0;
      --accent-bright: #2997ff;
      --font-sans: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, system-ui, sans-serif;
      --font-mono: 'JetBrains Mono', ui-monospace, monospace;
      --ease-apple: cubic-bezier(0.16, 1, 0.3, 1);
    }
    *, *::before, *::after { box-sizing: border-box; }
    html, body {
      margin: 0; padding: 0; min-height: 100vh; max-width: 100%; overflow-x: clip;
      background:
        radial-gradient(760px 480px at 12% 4%, rgba(41, 151, 255, 0.20), transparent 70%),
        radial-gradient(640px 460px at 88% 12%, rgba(225, 29, 72, 0.15), transparent 68%),
        #05070d;
      color: #f5f5f7;
      font-family: var(--font-sans);
      line-height: 1.55;
      -webkit-font-smoothing: antialiased;
    }
    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after { transition: none !important; animation: none !important; }
    }
    :focus-visible { outline: 2px solid var(--accent-bright); outline-offset: 2px; }
    a { color: var(--accent-bright); text-decoration: none; }

    .topbar {
      position: sticky; top: 0; z-index: 40;
      background: rgba(8, 12, 22, 0.78);
      backdrop-filter: blur(24px) saturate(180%);
      -webkit-backdrop-filter: blur(24px) saturate(180%);
      border-bottom: 1px solid rgba(255, 255, 255, 0.10);
    }
    .topbar-inner {
      max-width: 1180px; margin: 0 auto; padding: 12px 18px;
      display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
    }
    .brand {
      display: inline-flex; align-items: center; gap: 10px; color: #fff; font-weight: 800; font-size: 0.96rem;
    }
    .brand-icon {
      width: 36px; height: 36px; border-radius: 10px;
      background: linear-gradient(145deg, #2997ff, #0067c0);
      display: grid; place-items: center;
      box-shadow: 0 6px 18px rgba(41, 151, 255, 0.38), inset 0 1px 0 rgba(255,255,255,0.4);
    }

    .btn {
      display: inline-flex; align-items: center; justify-content: center; gap: 8px;
      min-height: 42px; padding: 0 18px; border-radius: 999px;
      font: inherit; font-size: 0.88rem; font-weight: 700;
      border: 1px solid rgba(255, 255, 255, 0.16);
      background: rgba(255, 255, 255, 0.08); color: #fff;
      cursor: pointer; white-space: nowrap;
      transition: transform 180ms var(--ease-apple), background 180ms var(--ease-apple), box-shadow 180ms var(--ease-apple);
    }
    .btn:hover { background: rgba(255, 255, 255, 0.15); transform: translateY(-1px); text-decoration: none; }
    .btn:active { transform: scale(0.98); }
    .btn-primary {
      background: linear-gradient(180deg, #2997ff 0%, #0067c0 100%);
      border-color: rgba(255, 255, 255, 0.25);
      box-shadow: 0 8px 24px rgba(0, 103, 192, 0.42);
    }
    .btn-primary:hover { background: linear-gradient(180deg, #38bdf8 0%, #0077ed 100%); }

    .wrap { max-width: 1180px; margin: 0 auto; padding: 34px 18px 72px; }
    .hero-head { text-align: center; margin-bottom: 28px; }
    .eyebrow {
      display: inline-flex; align-items: center; gap: 7px;
      padding: 5px 14px; border-radius: 999px;
      background: rgba(41, 151, 255, 0.14); border: 1px solid rgba(41, 151, 255, 0.35);
      color: #7dd3fc; font-size: 0.75rem; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase;
      margin-bottom: 12px;
    }
    h1 {
      margin: 0 auto 10px; max-width: 820px;
      font-size: clamp(1.75rem, 4.2vw, 2.85rem); font-weight: 800; letter-spacing: -0.03em; line-height: 1.14;
      background: linear-gradient(180deg, #ffffff 25%, #94a3b8 100%);
      -webkit-background-clip: text; background-clip: text; color: transparent;
    }
    .sub { margin: 0 auto; max-width: 680px; color: #94a3b8; font-size: 0.96rem; }

    .mode-switch {
      display: flex; justify-content: center; gap: 8px; margin: 24px auto 26px; flex-wrap: wrap;
    }
    .tab-btn {
      min-height: 42px; padding: 0 20px; border-radius: 999px;
      border: 1px solid rgba(255,255,255,0.14);
      background: rgba(255,255,255,0.05); color: #cbd5e1;
      font: inherit; font-size: 0.86rem; font-weight: 700; cursor: pointer;
      transition: all 200ms var(--ease-apple);
    }
    .tab-btn.active {
      background: #fff; color: #05070d; border-color: #fff;
      box-shadow: 0 8px 26px rgba(255,255,255,0.18);
    }

    .player-card {
      border-radius: 24px; padding: 20px;
      background: linear-gradient(155deg, rgba(24, 31, 48, 0.88), rgba(10, 14, 24, 0.94));
      border: 1px solid rgba(255, 255, 255, 0.14);
      box-shadow: 0 32px 80px rgba(0, 0, 0, 0.65), inset 0 1px 0 rgba(255, 255, 255, 0.18);
    }
    .player-card.hidden { display: none; }
    .video-frame {
      width: 100%; border-radius: 16px; overflow: hidden;
      background: #020409; border: 1px solid rgba(255, 255, 255, 0.12);
      box-shadow: 0 18px 50px rgba(0, 0, 0, 0.6);
    }
    .video-frame.vertical-frame {
      max-width: 400px; margin: 0 auto;
    }
    video { width: 100%; height: auto; display: block; background: #000; }

    .card-foot {
      margin-top: 18px; display: flex; align-items: center; justify-content: space-between;
      gap: 14px; flex-wrap: wrap;
    }
    .meta-title { font-weight: 800; font-size: 1.04rem; color: #fff; }
    .meta-sub { font-size: 0.83rem; color: #94a3b8; font-family: var(--font-mono); }
    .actions { display: flex; gap: 10px; flex-wrap: wrap; }

    @media (max-width: 640px) {
      .player-card { padding: 14px; border-radius: 18px; }
      .card-foot { flex-direction: column; align-items: stretch; }
      .actions .btn { flex: 1; }
    }
  </style>
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <a class="brand" href="index.php">
        <span class="brand-icon" aria-hidden="true">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.3">
            <circle cx="7.5" cy="15.5" r="5.5"/><path d="M21 2l-9.6 9.6"/><path d="M15.5 7.5l3 3"/>
          </svg>
        </span>
        <span><?= $e($siteName) ?></span>
      </a>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a class="btn" href="index.php">← Về Trang Chủ</a>
        <a class="btn btn-primary" href="<?= $e($telegramGroupUrl) ?>" target="_blank" rel="noopener noreferrer">Nhóm Share Free</a>
      </div>
    </div>
  </header>

  <main class="wrap">
    <div class="hero-head">
      <div class="eyebrow">Apple Keynote Commercial · Full HD</div>
      <h1>Video Giới Thiệu nexusaivn.site</h1>
      <p class="sub">Quay trực tiếp từ giao diện thực tế của hệ thống: Key Free 24h, Mua Key VIP SePay 1s &amp; Kho App Game đa nền tảng (Liên Quân Mobile, Free Fire, IPA iOS).</p>
    </div>

    <div class="mode-switch" role="tablist" aria-label="Chọn định dạng video">
      <button type="button" class="tab-btn active" id="btnMode16" data-target="pane16">Bản Ngang 16:9 (YouTube / Web / PC)</button>
      <button type="button" class="tab-btn" id="btnMode9" data-target="pane9">Bản Dọc 9:16 (TikTok / Reels / Telegram)</button>
    </div>

    <!-- 16:9 Landscape Edition -->
    <section class="player-card" id="pane16">
      <div class="video-frame">
        <video id="vid16" controls playsinline preload="metadata" poster="assets/promo/poster_16x9.jpg?v=<?= $e($verTag) ?>">
          <source src="assets/promo/nexus_apple_16x9.mp4?v=<?= $e($verTag) ?>" type="video/mp4">
        </video>
      </div>
      <div class="card-foot">
        <div>
          <div class="meta-title">Apple Keynote Landscape Edition (16:9)</div>
          <div class="meta-sub">1920×1080 · 30fps · H.264 + AAC Stereo · <?= $e($sz16) ?></div>
        </div>
        <div class="actions">
          <a class="btn btn-primary" href="assets/promo/nexus_apple_16x9.mp4?v=<?= $e($verTag) ?>" download="NexusAIVN_Apple_Commercial_16x9.mp4">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Tải Video 16:9 (.MP4)
          </a>
        </div>
      </div>
    </section>

    <!-- 9:16 Vertical Edition -->
    <section class="player-card hidden" id="pane9">
      <div class="video-frame vertical-frame">
        <video id="vid9" controls playsinline preload="metadata" poster="assets/promo/poster_9x16.jpg?v=<?= $e($verTag) ?>">
          <source src="assets/promo/nexus_apple_9x16.mp4?v=<?= $e($verTag) ?>" type="video/mp4">
        </video>
      </div>
      <div class="card-foot">
        <div>
          <div class="meta-title">Apple Vertical Reel Edition (9:16)</div>
          <div class="meta-sub">1080×1920 · 30fps · TikTok / Reels / Telegram · <?= $e($sz9) ?></div>
        </div>
        <div class="actions">
          <a class="btn btn-primary" href="assets/promo/nexus_apple_9x16.mp4?v=<?= $e($verTag) ?>" download="NexusAIVN_Apple_Commercial_9x16.mp4">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Tải Video 9:16 (.MP4)
          </a>
        </div>
      </div>
    </section>
  </main>

  <script>
    (() => {
      const tabs = document.querySelectorAll('.tab-btn[data-target]');
      const v16 = document.getElementById('vid16');
      const v9 = document.getElementById('vid9');
      tabs.forEach((btn) => {
        btn.addEventListener('click', () => {
          const target = btn.getAttribute('data-target');
          tabs.forEach((b) => b.classList.toggle('active', b === btn));
          document.getElementById('pane16').classList.toggle('hidden', target !== 'pane16');
          document.getElementById('pane9').classList.toggle('hidden', target !== 'pane9');
          if (target === 'pane16' && v9) v9.pause();
          if (target === 'pane9' && v16) v16.pause();
        });
      });
    })();
  </script>
</body>
</html>
