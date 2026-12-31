<?php
declare(strict_types=1);
require_once __DIR__ . '/core.php';
ks_send_security_headers(true);

$siteName = ks_get_setting($ksPdo, 'site_name', 'NEXUS KEY SERVER');
$freeHours = max(1, (int)ks_get_setting($ksPdo, 'free_key_hours', '24'));
$freeEnabled = ks_get_setting($ksPdo, 'free_key_enabled', '1') === '1';
$link4mReady = ks_get_setting($ksPdo, 'link4m_api_token') !== '';
$minWait = max(0, (int)ks_get_setting($ksPdo, 'min_bypass_seconds', '15'));
$supportGmail = ks_get_setting($ksPdo, 'support_gmail', 'support@nexusaivn.site');
$supportTelegram = ks_get_setting($ksPdo, 'support_telegram', 'https://t.me/tuandatz168');
$telegramGroupUrl = ks_get_setting($ksPdo, 'telegram_group_url', 'https://t.me/apexchat3');
$telegramGroupPath = trim((string)(parse_url($telegramGroupUrl, PHP_URL_PATH) ?: 'apexchat3'), '/');
$telegramGroupHandle = $telegramGroupPath !== '' ? ('@' . $telegramGroupPath) : '@apexchat3';
$noelNoticeEnabled = ks_get_setting($ksPdo, 'noel_notice_enabled', '1') === '1';
$noelNoticeTitle = ks_get_setting($ksPdo, 'noel_notice_title', 'Chúc Mừng Năm Mới — Xuân Đinh Mùi 2027');
$noelNoticeBody = ks_get_setting($ksPdo, 'noel_notice_body', "Chúc Mừng Năm Mới Đinh Mùi 2027 — An Khang Thịnh Vượng!\nTham gia ngay Nhóm Telegram Share Đồ Free để nhận Lì Xì IPA, Tool, Config & Key miễn phí cập nhật mỗi ngày.");
$sepayMinAmount = max(1000, (int)ks_get_setting($ksPdo, 'sepay_min_amount', '10000'));
$sepayBankSet = (trim(ks_get_setting($ksPdo, 'sepay_bank_code', '')) !== '' && trim(ks_get_setting($ksPdo, 'sepay_account_number', '')) !== '');
$fp = ks_get_or_set_fingerprint();
$currentUserRow = ks_current_user($ksPdo);
$currentUser = $currentUserRow !== null ? ks_format_user_public($currentUserRow) : null;
$appsList = ks_list_apps($ksPdo, true, $currentUserRow !== null ? (int)$currentUserRow['id'] : null, false);
$packagesList = ks_list_packages($ksPdo, true);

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
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
  <title><?= $e($siteName) ?> — Tết Đinh Mùi 2027 · Key Free <?= (int)$freeHours ?>h, Mua Key VIP &amp; Kho App</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg: #fdf8f3;
      --surface: rgba(255, 255, 255, 0.82);
      --surface-solid: #ffffff;
      --surface-subtle: rgba(255, 252, 245, 0.68);
      --border: rgba(120, 53, 15, 0.09);
      --border-strong: rgba(120, 53, 15, 0.17);
      --fg: #1f1714;
      --fg-muted: #5c4f49;
      --accent: #0067c0;
      --accent-hover: #005a9e;
      --accent-soft: rgba(0, 103, 192, 0.09);
      --noel-red: #c42b1c;
      --noel-red-soft: rgba(196, 43, 28, 0.09);
      --noel-pine: #0f7b0f;
      --noel-gold: #b45309;
      --tet-crimson: #b91c1c;
      --tet-gold: #d97706;
      --tet-gold-bright: #fde047;
      --tet-blush: #ec4899;
      --success: #0f7b0f;
      --success-bg: #dff6dd;
      --info: #005fb8;
      --info-bg: #ebf5ff;
      --warn: #8a5000;
      --warn-bg: #fff4ce;
      --danger: #c42b1c;
      --danger-bg: #fde7e9;
      --shadow-card: 0 2px 6px rgba(120, 53, 15, 0.04), 0 14px 36px rgba(153, 27, 27, 0.065), inset 0 1px 0 rgba(255, 255, 255, 0.96);
      --shadow-hover: 0 10px 26px rgba(180, 83, 9, 0.10), 0 24px 48px rgba(196, 43, 28, 0.12), inset 0 1px 0 #ffffff;
      --font-sans: 'Segoe UI Variable', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
      --font-mono: 'JetBrains Mono', ui-monospace, monospace;
      --radius: 18px;
      --ease-win: cubic-bezier(0.16, 1, 0.3, 1);
    }
    *, *::before, *::after { box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    html, body {
      margin: 0; padding: 0; min-height: 100vh;
      font-family: var(--font-sans);
      font-size: 15px; line-height: 1.56; color: var(--fg);
      background:
        radial-gradient(680px 460px at 10% 4%, rgba(253, 224, 71, 0.36), transparent 70%),
        radial-gradient(560px 400px at 90% 8%, rgba(251, 182, 206, 0.42), transparent 68%),
        radial-gradient(580px 420px at 52% 96%, rgba(248, 113, 113, 0.24), transparent 72%),
        var(--bg);
      background-attachment: fixed;
      max-width: 100%;
      overflow-x: clip;
    }
    button, a, input, select, textarea { touch-action: manipulation; }
    body.modal-open {
      position: fixed; left: 0; right: 0; width: 100%; overflow: hidden;
    }
    @media (prefers-reduced-motion: reduce) {
      html { scroll-behavior: auto; }
      *, *::before, *::after { transition: none !important; animation: none !important; }
    }
    @keyframes winEnter {
      from { opacity: 0; transform: translateY(18px) scale(0.985); }
      to   { opacity: 1; transform: translateY(0) scale(1); }
    }
    @keyframes pulseDot {
      0%, 100% { box-shadow: 0 0 0 0 rgba(15, 123, 15, 0.42); }
      50%      { box-shadow: 0 0 0 7px rgba(15, 123, 15, 0); }
    }
    @keyframes twinkle {
      0%, 100% { opacity: 1; transform: scale(1); }
      50%      { opacity: 0.40; transform: scale(0.82); }
    }
    @keyframes swayOrnament {
      0%, 100% { transform: rotate(-4deg); }
      50%      { transform: rotate(4deg); }
    }
    @keyframes shimmerSweep {
      0%   { transform: translateX(-130%) skewX(-18deg); }
      100% { transform: translateX(230%) skewX(-18deg); }
    }
    @keyframes gentleFloat {
      0%, 100% { transform: translateY(0); }
      50%      { transform: translateY(-5px); }
    }
    :focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
    a { color: var(--accent); text-decoration: none; }
    a:hover { text-decoration: underline; }
    .hidden { display: none !important; }
    .mono { font-family: var(--font-mono); }

    /* Automatic Snowfall & Celebration Confetti Canvases */
    #snowCanvas, #confettiCanvas {
      position: fixed; inset: 0; width: 100%; height: 100%;
      pointer-events: none; z-index: 14;
    }
    #confettiCanvas { z-index: 95; }

    /* Clean Win11 Mica Topbar — PC 3-Column Grid + Mobile Compact */
    .topbar {
      position: sticky; top: 0; z-index: 40;
      background: rgba(248, 250, 255, 0.84);
      backdrop-filter: blur(28px) saturate(190%);
      -webkit-backdrop-filter: blur(28px) saturate(190%);
      border-bottom: 1px solid var(--border);
    }
    .topbar-inner {
      max-width: 1160px; margin: 0 auto; padding: 10px 20px;
      display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: 14px;
    }
    .brand { display: flex; align-items: center; gap: 10px; color: var(--fg); text-decoration: none; min-width: 0; overflow: hidden; }
    .brand:hover { text-decoration: none; }
    .brand-icon {
      position: relative; width: 38px; height: 38px; border-radius: 11px;
      background: linear-gradient(145deg, #0078d4, #005a9e);
      color: #fff; display: grid; place-items: center; flex-shrink: 0;
      box-shadow: 0 4px 14px rgba(0, 103, 192, 0.28), inset 0 1px 0 rgba(255,255,255,0.34);
    }
    .tet-blossom {
      position: absolute; top: -10px; left: -9px; width: 24px; height: 24px;
      filter: drop-shadow(0 2px 4px rgba(180, 83, 9, 0.35)); pointer-events: none;
    }
    .brand-name { font-weight: 800; font-size: 0.94rem; letter-spacing: 0.015em; line-height: 1.15; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .brand-sub { font-size: 0.71rem; color: var(--fg-muted); display: flex; align-items: center; gap: 6px; margin-top: 2px; white-space: nowrap; }
    .live-dot {
      width: 7px; height: 7px; border-radius: 50%; background: var(--success); flex-shrink: 0;
      animation: pulseDot 2.1s infinite;
    }

    .nav-links {
      display: inline-flex; align-items: center; gap: 4px; padding: 4px;
      border-radius: 12px; background: rgba(15, 23, 42, 0.045); border: 1px solid rgba(15, 23, 42, 0.06);
      justify-self: center;
    }
    .nav-link {
      padding: 6px 14px; border-radius: 9px; font-size: 0.84rem; font-weight: 700;
      color: var(--fg-muted); white-space: nowrap;
      transition: background 150ms var(--ease-win), color 150ms var(--ease-win), box-shadow 150ms var(--ease-win);
    }
    .nav-link:hover { background: rgba(255, 255, 255, 0.92); color: var(--accent); text-decoration: none; box-shadow: 0 2px 8px rgba(15,23,42,0.06); }

    .nav-auth { display: flex; align-items: center; gap: 7px; justify-self: end; flex-wrap: nowrap; flex-shrink: 0; }
    .bal-pill {
      display: inline-flex; align-items: center; gap: 5px;
      padding: 0 11px; min-height: 36px; border-radius: 999px;
      background: rgba(15, 123, 15, 0.10); border: 1px solid rgba(15, 123, 15, 0.24);
      color: var(--noel-pine); font-weight: 800; font-size: 0.8rem; font-family: var(--font-mono);
      cursor: pointer; white-space: nowrap;
      transition: transform 140ms var(--ease-win), background 160ms var(--ease-win);
    }
    .bal-pill:hover { background: rgba(15, 123, 15, 0.16); transform: translateY(-1px); }

    /* Festive Tết 2027 Mini Lantern String (keeps .noel-garland hook) */
    .noel-garland {
      position: relative; height: 13px; width: 100%; overflow: hidden;
      display: flex; align-items: flex-start; justify-content: space-around;
      background: linear-gradient(180deg, rgba(185,28,28,0.06), transparent);
      border-top: 1px solid rgba(217,119,6,0.18); pointer-events: none;
    }
    .bulb {
      width: 9px; height: 10px; border-radius: 4px 4px 5px 5px; margin-top: 1px;
      animation: twinkle 2.4s ease-in-out infinite;
    }
    .bulb.r { background: linear-gradient(180deg, #ef4444, #b91c1c); box-shadow: 0 0 9px rgba(220,38,38,0.75); }
    .bulb.g { background: linear-gradient(180deg, #f9a8d4, #ec4899); box-shadow: 0 0 9px rgba(236,72,153,0.70); animation-delay: 0.5s; }
    .bulb.y { background: linear-gradient(180deg, #fde047, #d97706); box-shadow: 0 0 10px rgba(245,158,11,0.82); animation-delay: 1.0s; }
    .bulb.b { background: linear-gradient(180deg, #fcd34d, #ea580c); box-shadow: 0 0 9px rgba(251,191,36,0.75); animation-delay: 1.5s; }

    /* Buttons */
    button, .btn {
      font: inherit; font-weight: 700; font-size: 0.88rem;
      min-height: 40px; padding: 0 16px; border-radius: 11px;
      border: 1px solid var(--border-strong); border-bottom-color: rgba(15, 23, 42, 0.22);
      background: rgba(255, 255, 255, 0.88); color: var(--fg);
      cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 7px;
      box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04), inset 0 1px 0 rgba(255,255,255,0.95);
      transition: background 170ms var(--ease-win), box-shadow 170ms var(--ease-win), transform 140ms var(--ease-win), border-color 170ms var(--ease-win);
      text-decoration: none; white-space: nowrap;
    }
    button:hover, .btn:hover { background: #fff; border-color: rgba(0, 103, 192, 0.34); box-shadow: 0 5px 16px rgba(15,23,42,0.08); text-decoration: none; }
    button:active, .btn:active { transform: scale(0.98); }
    button:disabled { opacity: 0.56; cursor: not-allowed; }
    .btn-sm { min-height: 36px; padding: 0 13px; font-size: 0.82rem; border-radius: 9px; }
    .btn-lg { min-height: 48px; padding: 0 22px; font-size: 0.96rem; border-radius: 13px; }
    .btn-primary {
      background: linear-gradient(180deg, #0b76d6 0%, var(--accent) 100%);
      color: #fff; border-color: #005a9e;
      box-shadow: 0 4px 14px rgba(0, 103, 192, 0.26), inset 0 1px 0 rgba(255,255,255,0.3);
    }
    .btn-primary:hover { background: linear-gradient(180deg, #0067c0 0%, var(--accent-hover) 100%); color: #fff; }
    .btn-noel {
      background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%);
      color: #fff; border-color: #991b1b;
      box-shadow: 0 6px 18px rgba(185, 28, 28, 0.30), inset 0 1px 0 rgba(254, 240, 138, 0.45);
    }
    .btn-noel:hover { background: linear-gradient(135deg, #b91c1c 0%, #7f1d1d 100%); color: #fff; }
    .btn-subtle { background: var(--accent-soft); border-color: rgba(0, 103, 192, 0.22); color: var(--accent); box-shadow: none; }
    .btn-success { background: var(--success-bg); border-color: rgba(15, 123, 15, 0.26); color: var(--success); box-shadow: none; }
    .btn-shimmer { position: relative; overflow: hidden; }
    .btn-shimmer::after {
      content: ''; position: absolute; inset: 0 auto 0 0; width: 42%;
      background: linear-gradient(90deg, transparent, rgba(255,255,255,0.34), transparent);
      animation: shimmerSweep 3.8s ease-in-out infinite; pointer-events: none;
    }

    /* Main Layout */
    .container { position: relative; z-index: 20; max-width: 1120px; margin: 0 auto; padding: 26px 18px 64px; }

    /* Hanging SVG Tết 2027 Lanterns */
    .ornament {
      position: absolute; top: -6px; z-index: 12; pointer-events: none;
      transform-origin: top center; animation: swayOrnament 5.4s ease-in-out infinite;
    }
    .ornament-left { left: 10px; }
    .ornament-right { right: 12px; animation-delay: 1.5s; }
    @media (max-width: 820px) { .ornament { display: none; } }

    .hero {
      position: relative; text-align: center; padding: 28px 18px 24px; margin-bottom: 24px;
      animation: winEnter 480ms var(--ease-win) both;
    }
    .festive-badge {
      display: inline-flex; align-items: center; gap: 7px;
      padding: 6px 15px; border-radius: 999px; margin-bottom: 10px;
      background: linear-gradient(135deg, rgba(255, 251, 235, 0.94), rgba(254, 242, 242, 0.92));
      border: 1px solid rgba(217, 119, 6, 0.36);
      color: #b91c1c; font-size: 0.78rem; font-weight: 800; letter-spacing: 0.02em;
      box-shadow: 0 4px 18px rgba(185, 28, 28, 0.11);
      animation: gentleFloat 4.2s ease-in-out infinite;
    }
    .tet-countdown-wrap { margin: 0 auto 14px; display: flex; justify-content: center; }
    .tet-countdown-pill {
      display: inline-flex; align-items: center; gap: 8px; flex-wrap: wrap; justify-content: center;
      padding: 5px 14px; border-radius: 999px;
      background: rgba(255, 255, 255, 0.80); backdrop-filter: blur(16px);
      border: 1px solid rgba(185, 28, 28, 0.22);
      box-shadow: 0 4px 14px rgba(180, 83, 9, 0.08);
      font-size: 0.78rem; font-weight: 700; color: #7f1d1d;
    }
    .tet-countdown-pill .cd-digits {
      font-family: var(--font-mono); font-weight: 800; color: #b45309; letter-spacing: 0.02em;
    }
    .hero h1 {
      margin: 0 auto 10px; max-width: 760px;
      font-size: clamp(1.85rem, 4.2vw, 2.75rem); font-weight: 800; line-height: 1.15; letter-spacing: -0.025em;
      background: linear-gradient(125deg, #7f1d1d 0%, #c42b1c 35%, #d97706 68%, #9a3412 100%);
      -webkit-background-clip: text; background-clip: text; color: transparent;
    }
    .hero p { margin: 0 auto 18px; max-width: 630px; color: var(--fg-muted); font-size: 0.98rem; }
    .hero-cta-row { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }

    /* Cards & Sections */
    .card {
      background: var(--surface);
      backdrop-filter: blur(26px) saturate(185%);
      -webkit-backdrop-filter: blur(26px) saturate(185%);
      border: 1px solid var(--border); border-radius: var(--radius);
      padding: 24px; margin-bottom: 24px;
      box-shadow: var(--shadow-card);
      animation: winEnter 520ms var(--ease-win) both;
    }
    .section-head {
      display: flex; align-items: flex-end; justify-content: space-between; gap: 14px;
      flex-wrap: wrap; margin-bottom: 18px;
    }
    .section-title { margin: 0; font-size: 1.32rem; font-weight: 800; letter-spacing: -0.015em; display: flex; align-items: center; gap: 9px; }
    .section-sub { margin: 4px 0 0; font-size: 0.88rem; color: var(--fg-muted); }

    /* GetKey Card */
    .getkey-grid { display: grid; grid-template-columns: 1.25fr 0.75fr; gap: 20px; align-items: center; }
    @media (max-width: 820px) { .getkey-grid { grid-template-columns: 1fr; } }
    .getkey-steps { display: grid; gap: 10px; }
    .gk-step {
      display: flex; align-items: flex-start; gap: 11px; padding: 12px 14px;
      border-radius: 13px; background: var(--surface-subtle); border: 1px solid var(--border);
    }
    .gk-num {
      width: 26px; height: 26px; border-radius: 8px; flex-shrink: 0;
      background: var(--accent-soft); color: var(--accent);
      font-weight: 800; font-size: 0.8rem; display: grid; place-items: center;
    }
    .alert {
      padding: 13px 15px; border-radius: 12px; font-size: 0.88rem; margin-bottom: 14px;
      border: 1px solid transparent; display: flex; gap: 10px; align-items: flex-start;
    }
    .alert-danger { background: var(--danger-bg); border-color: rgba(196,43,28,0.24); color: var(--danger); }
    .alert-warn { background: var(--warn-bg); border-color: rgba(138,80,0,0.24); color: var(--warn); }
    .alert-success { background: var(--success-bg); border-color: rgba(15,123,15,0.26); color: var(--success); }

    .key-box {
      padding: 18px; border-radius: 14px;
      background: linear-gradient(145deg, rgba(223,246,221,0.72), rgba(255,255,255,0.92));
      border: 1px solid rgba(15, 123, 15, 0.25);
    }
    .key-code-display {
      font-family: var(--font-mono); font-size: clamp(1.1rem, 3vw, 1.45rem); font-weight: 800;
      letter-spacing: 0.06em; color: #0b5c0b;
      padding: 13px 14px; margin: 10px 0 12px; border-radius: 12px;
      background: #fff; border: 1px dashed rgba(15, 123, 15, 0.42);
      text-align: center; word-break: break-all;
    }
    .key-meta { display: flex; gap: 10px; justify-content: space-between; flex-wrap: wrap; font-size: 0.82rem; color: var(--fg-muted); margin-bottom: 12px; }

    /* Buy Key VIP Packages Grid */
    .packages-grid {
      display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 15px;
    }
    .pkg-card {
      position: relative; display: flex; flex-direction: column;
      padding: 20px 18px; border-radius: 16px;
      background: rgba(255, 255, 255, 0.84);
      border: 1px solid var(--border);
      box-shadow: 0 4px 16px rgba(15, 23, 42, 0.045), inset 0 1px 0 #fff;
      transition: transform 220ms var(--ease-win), box-shadow 220ms var(--ease-win), border-color 220ms var(--ease-win);
    }
    .pkg-card:hover { transform: translateY(-5px); box-shadow: var(--shadow-hover); border-color: rgba(0, 103, 192, 0.28); }
    .pkg-card.highlight {
      border: 1.5px solid rgba(196, 43, 28, 0.45);
      background: linear-gradient(160deg, rgba(255,255,255,0.96), rgba(254,242,242,0.82));
      box-shadow: 0 8px 26px rgba(196, 43, 28, 0.11), inset 0 1px 0 #fff;
    }
    .pkg-badge {
      position: absolute; top: 12px; right: 12px;
      padding: 3px 9px; border-radius: 999px; font-size: 0.7rem; font-weight: 800;
      background: var(--noel-red-soft); color: var(--noel-red); border: 1px solid rgba(196,43,28,0.22);
    }
    .pkg-name { font-size: 1.06rem; font-weight: 800; margin: 0 0 4px; padding-right: 68px; }
    .pkg-sub { font-size: 0.8rem; color: var(--fg-muted); min-height: 36px; margin-bottom: 12px; }
    .pkg-price { font-family: var(--font-mono); font-size: 1.52rem; font-weight: 800; color: var(--accent); margin-bottom: 4px; }
    .pkg-card.highlight .pkg-price { color: var(--noel-red); }
    .pkg-dur { font-size: 0.8rem; font-weight: 600; color: var(--noel-pine); margin-bottom: 14px; }
    .pkg-perks { list-style: none; padding: 0; margin: 0 0 16px; display: grid; gap: 6px; font-size: 0.8rem; color: #364152; }
    .pkg-perks li { display: flex; align-items: center; gap: 6px; }
    .pkg-card .btn { margin-top: auto; width: 100%; }

    /* App Showcase Grid */
    .apps-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 18px; }
    .app-card {
      position: relative; display: flex; flex-direction: column;
      border-radius: 16px; overflow: hidden;
      background: rgba(255, 255, 255, 0.86); border: 1px solid var(--border);
      box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05), inset 0 1px 0 #fff;
      transition: transform 240ms var(--ease-win), box-shadow 240ms var(--ease-win), border-color 240ms var(--ease-win);
    }
    .app-card:hover { transform: translateY(-5px); box-shadow: var(--shadow-hover); border-color: rgba(0, 103, 192, 0.28); }
    .app-frame {
      position: relative; aspect-ratio: 16 / 10; overflow: hidden; cursor: pointer;
      background: linear-gradient(135deg, #dceafe 0%, #fee2e2 55%, #dcfce7 100%);
    }
    .app-frame img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform 420ms var(--ease-win); }
    .app-card:hover .app-frame img { transform: scale(1.06); }
    .app-fallback {
      width: 100%; height: 100%; display: grid; place-items: center; color: #005a9e;
      background: linear-gradient(135deg, rgba(0,103,192,0.12), rgba(196,43,28,0.08), rgba(15,123,15,0.11));
    }
    .app-badge {
      position: absolute; top: 10px; left: 10px;
      padding: 4px 10px; border-radius: 999px; font-size: 0.71rem; font-weight: 800;
      background: rgba(255,255,255,0.92); color: var(--noel-pine);
      border: 1px solid rgba(15,123,15,0.22); backdrop-filter: blur(10px);
    }
    .app-ver {
      position: absolute; bottom: 10px; right: 10px;
      padding: 3px 8px; border-radius: 8px; font-size: 0.7rem; font-weight: 700; font-family: var(--font-mono);
      background: rgba(25,28,34,0.72); color: #fff; backdrop-filter: blur(8px);
    }
    .app-body { padding: 16px; display: flex; flex-direction: column; flex: 1; }
    .app-title { margin: 0 0 3px; font-size: 1.05rem; font-weight: 800; cursor: pointer; }
    .app-title:hover { color: var(--accent); }
    .app-sub { margin: 0 0 10px; font-size: 0.82rem; color: var(--fg-muted); }
    .app-actions { margin-top: auto; display: flex; gap: 8px; flex-wrap: wrap; }
    .app-actions .btn { flex: 1; min-width: 112px; }

    /* Footer */
    .footer {
      position: relative; z-index: 20;
      max-width: 1120px; margin: 0 auto; padding: 18px 18px 42px;
      border-top: 1px solid var(--border);
      display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
      font-size: 0.83rem; color: var(--fg-muted);
    }
    .footer-links { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
    .link-btn {
      background: none; border: none; box-shadow: none; min-height: auto; padding: 0;
      font-weight: 700; font-size: 0.83rem; color: var(--accent); cursor: pointer;
    }
    .link-btn:hover { background: none; border: none; box-shadow: none; text-decoration: underline; }

    /* Win11 Acrylic Modals */
    .modal-backdrop {
      position: fixed; left: 0; right: 0;
      top: var(--vvt, 0px);
      height: var(--vvh, 100dvh);
      bottom: auto;
      z-index: 70; padding: 16px;
      display: flex; align-items: flex-start; justify-content: center;
      background: rgba(15, 23, 42, 0.36);
      backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);
      overflow-y: auto;
      overscroll-behavior: contain;
      -webkit-overflow-scrolling: touch;
    }
    #termsModal.modal-backdrop { z-index: 75; }
    .modal {
      width: 100%; max-width: 480px; border-radius: 20px; padding: 24px;
      margin: auto 0;
      background: rgba(255, 255, 255, 0.94);
      backdrop-filter: blur(28px) saturate(190%);
      border: 1px solid rgba(255, 255, 255, 0.95);
      box-shadow: 0 28px 64px rgba(15, 23, 42, 0.22), inset 0 1px 0 #fff;
      animation: winEnter 240ms var(--ease-win) both;
      max-height: calc(var(--vvh, 100dvh) - 32px); overflow-y: auto;
      -webkit-overflow-scrolling: touch;
      overscroll-behavior: contain;
    }
    .modal-wide { max-width: 640px; }
    .modal-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 14px; }
    .modal-title { margin: 0; font-size: 1.15rem; font-weight: 800; }
    .modal-close { width: 34px; height: 34px; min-height: 34px; padding: 0; border-radius: 10px; }

    .seg-tabs {
      display: grid; grid-template-columns: 1fr 1fr; gap: 4px; padding: 4px;
      border-radius: 12px; background: rgba(15,23,42,0.06); margin-bottom: 16px;
    }
    .seg-btn {
      min-height: 36px; border: none; box-shadow: none; background: transparent;
      color: var(--fg-muted); font-size: 0.85rem; font-weight: 700; border-radius: 9px;
    }
    .seg-btn.active { background: #fff; color: var(--accent); box-shadow: 0 2px 6px rgba(15,23,42,0.08); }

    .field { margin-bottom: 12px; }
    .field label { display: block; font-size: 0.8rem; font-weight: 700; margin-bottom: 5px; color: #364152; }
    .field input, .field select {
      width: 100%; min-height: 42px; padding: 0 12px; border-radius: 10px;
      border: 1px solid var(--border-strong); background: rgba(255,255,255,0.92);
      font: inherit; font-size: 0.9rem; color: var(--fg);
      transition: border-color 150ms, box-shadow 150ms;
    }
    .field input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(0, 103, 192, 0.14); outline: none; }
    .check-row { display: flex; align-items: flex-start; gap: 9px; font-size: 0.82rem; color: #364152; margin: 10px 0 14px; cursor: pointer; }
    .check-row input { width: 17px; height: 17px; margin-top: 2px; accent-color: var(--accent); cursor: pointer; }

    .preset-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-bottom: 12px; }
    .preset-btn { min-height: 38px; font-family: var(--font-mono); font-size: 0.82rem; }
    .preset-btn.active { background: var(--accent-soft); border-color: var(--accent); color: var(--accent); }

    .qr-box {
      text-align: center; padding: 14px; border-radius: 14px;
      background: #fff; border: 1px solid var(--border-strong); margin: 12px 0;
    }
    .qr-box img { width: 220px; max-width: 100%; height: auto; border-radius: 10px; display: block; margin: 0 auto 10px; }
    .bank-row {
      display: flex; align-items: center; justify-content: space-between; gap: 8px;
      padding: 8px 11px; border-radius: 10px; background: #f8fafc; border: 1px solid var(--border);
      margin-top: 7px; font-size: 0.84rem;
    }
    .terms-body {
      font-size: 0.86rem; color: #2d3748; line-height: 1.65;
      padding: 14px; border-radius: 12px; background: #f8fafc; border: 1px solid var(--border);
      max-height: 52vh; overflow-y: auto; margin-bottom: 14px;
    }
    .terms-body h4 { margin: 12px 0 4px; color: var(--fg); font-size: 0.9rem; }
    .terms-body h4:first-child { margin-top: 0; }

    .mini-table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
    .mini-table th, .mini-table td { text-align: left; padding: 8px 9px; border-bottom: 1px solid var(--border); }
    .mini-table th { font-size: 0.74rem; text-transform: uppercase; letter-spacing: 0.04em; color: var(--fg-muted); }
    .pill {
      display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px;
      font-size: 0.71rem; font-weight: 800;
    }
    .pill-ok { background: var(--success-bg); color: var(--success); }
    .pill-warn { background: var(--warn-bg); color: var(--warn); }
    .pill-bad { background: var(--danger-bg); color: var(--danger); }

    #toast {
      position: fixed; bottom: 82px; right: 22px; z-index: 98;
      padding: 12px 18px; border-radius: 12px;
      background: rgba(255,255,255,0.96); backdrop-filter: blur(20px);
      border: 1px solid rgba(15, 123, 15, 0.28); color: var(--success);
      font-size: 0.85rem; font-weight: 700;
      box-shadow: 0 12px 32px rgba(15, 23, 42, 0.16);
      max-width: min(92vw, 380px);
    }
    #toast.err { border-color: rgba(196, 43, 28, 0.30); color: var(--danger); }

    /* Floating Telegram Support Button */
    @keyframes pulseTele {
      0%, 100% { box-shadow: 0 6px 20px rgba(0, 136, 204, 0.36), 0 0 0 0 rgba(34, 158, 217, 0.45); }
      50%      { box-shadow: 0 8px 24px rgba(0, 136, 204, 0.44), 0 0 0 9px rgba(34, 158, 217, 0); }
    }
    .tele-fab {
      position: fixed; bottom: 22px; right: 22px; z-index: 60;
      display: inline-flex; align-items: center; gap: 8px;
      height: 46px; padding: 0 18px 0 14px; border-radius: 999px;
      background: linear-gradient(135deg, #28a8e8 0%, #0088cc 100%);
      color: #fff; font-weight: 800; font-size: 0.86rem; text-decoration: none;
      border: 1px solid rgba(255,255,255,0.35);
      animation: pulseTele 2.6s ease-in-out infinite;
      transition: transform 180ms var(--ease-win), filter 180ms var(--ease-win);
    }
    .tele-fab:hover { transform: translateY(-3px) scale(1.03); filter: brightness(1.05); text-decoration: none; color: #fff; }

    /* Mobile Bottom Navigation Bar (hidden on desktop PC) */
    .mobile-bottom-nav {
      display: none;
      position: fixed; left: 0; right: 0; bottom: 0; z-index: 55;
      background: rgba(250, 252, 255, 0.88);
      backdrop-filter: blur(26px) saturate(190%);
      -webkit-backdrop-filter: blur(26px) saturate(190%);
      border-top: 1px solid var(--border);
      padding: 6px 8px max(8px, env(safe-area-inset-bottom));
      box-shadow: 0 -6px 24px rgba(15, 23, 42, 0.06);
    }
    .mbn-item {
      display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 3px;
      min-height: 48px; padding: 4px 2px; border-radius: 10px;
      background: transparent; border: none; box-shadow: none;
      color: var(--fg-muted); font-size: 0.7rem; font-weight: 700; text-decoration: none;
    }
    .mbn-item:hover, .mbn-item:active { background: var(--accent-soft); color: var(--accent); text-decoration: none; box-shadow: none; border: none; }

    /* Special Tết 2027 Giant Telegram Group Banner */
    @keyframes noelGoldPulse {
      0%, 100% { box-shadow: 0 12px 28px rgba(0, 0, 0, 0.28), 0 0 0 0 rgba(253, 224, 71, 0.55); }
      50%      { box-shadow: 0 16px 34px rgba(0, 0, 0, 0.34), 0 0 0 10px rgba(253, 224, 71, 0); }
    }
    .noel-tele-banner {
      position: relative; overflow: hidden; border-radius: 22px;
      padding: 28px 26px 26px; margin-bottom: 24px; color: #fff;
      background:
        radial-gradient(460px 280px at 88% 15%, rgba(253, 224, 71, 0.32), transparent 65%),
        radial-gradient(400px 280px at 10% 90%, rgba(244, 114, 182, 0.22), transparent 68%),
        linear-gradient(135deg, #7f1d1d 0%, #b91c1c 48%, #9a3412 100%);
      border: 1.5px solid rgba(253, 224, 71, 0.64);
      box-shadow: 0 18px 46px rgba(153, 27, 27, 0.30), inset 0 1px 0 rgba(254, 240, 138, 0.42);
      animation: winEnter 500ms var(--ease-win) both;
    }
    .noel-mini-lights {
      position: absolute; top: 0; left: 0; right: 0; height: 14px;
      display: flex; align-items: flex-start; justify-content: space-around;
      pointer-events: none; z-index: 2;
      background: linear-gradient(180deg, rgba(0, 0, 0, 0.16), transparent);
    }
    .noel-corner-deco {
      position: absolute; pointer-events: none; opacity: 0.19; color: #fde047; z-index: 1;
    }
    .noel-corner-deco.tl { top: 14px; left: 10px; }
    .noel-corner-deco.br { bottom: -14px; right: 14px; }
    .noel-tele-inner {
      position: relative; z-index: 3;
      display: flex; align-items: center; justify-content: space-between; gap: 22px; flex-wrap: wrap;
    }
    .noel-tele-left {
      display: flex; align-items: flex-start; gap: 16px; flex: 1; min-width: 260px;
    }
    .noel-tele-emblem {
      position: relative; width: 64px; height: 64px; border-radius: 18px; flex-shrink: 0;
      display: grid; place-items: center; color: #fff;
      background: linear-gradient(145deg, rgba(56, 189, 248, 0.95), rgba(2, 132, 199, 0.95));
      border: 1.5px solid rgba(254, 240, 138, 0.78);
      box-shadow: 0 10px 26px rgba(2, 132, 199, 0.42), inset 0 1px 0 rgba(255, 255, 255, 0.55);
      animation: gentleFloat 4s ease-in-out infinite;
    }
    .noel-tele-emblem .tet-blossom {
      width: 34px; height: 34px; top: -15px; left: -12px;
    }
    .noel-tele-tag {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 4px 11px; border-radius: 999px; margin-bottom: 8px;
      background: rgba(254, 240, 138, 0.20); border: 1px solid rgba(254, 240, 138, 0.58);
      color: #fef08a; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.04em; text-transform: uppercase;
    }
    .noel-tele-title {
      margin: 0 0 6px; font-size: clamp(1.42rem, 3.2vw, 2.02rem); font-weight: 800;
      line-height: 1.15; letter-spacing: -0.02em; color: #fffdf5;
      text-shadow: 0 2px 10px rgba(0, 0, 0, 0.25);
    }
    .noel-tele-desc {
      margin: 0 0 12px; font-size: 0.93rem; color: rgba(255, 252, 240, 0.92); max-width: 560px;
    }
    .noel-tele-perks {
      display: flex; gap: 8px; flex-wrap: wrap;
    }
    .noel-tele-perk {
      display: inline-flex; align-items: center; gap: 5px;
      padding: 4px 10px; border-radius: 999px;
      background: rgba(255, 255, 255, 0.14); border: 1px solid rgba(255, 255, 255, 0.26);
      font-size: 0.75rem; font-weight: 700; color: #fff;
      backdrop-filter: blur(8px);
    }
    .noel-tele-cta-wrap {
      display: flex; flex-direction: column; align-items: center; gap: 6px; flex-shrink: 0;
    }
    .noel-tele-cta {
      min-height: 62px; padding: 12px 28px; border-radius: 16px;
      font-size: 1.06rem; font-weight: 800; letter-spacing: -0.01em;
      color: #7c1d12;
      background: linear-gradient(180deg, #fffbeb 0%, #fde68a 52%, #f59e0b 100%);
      border: 1.5px solid rgba(255, 255, 255, 0.88);
      box-shadow: 0 12px 28px rgba(0, 0, 0, 0.28);
      animation: noelGoldPulse 2.8s ease-in-out infinite;
    }
    .noel-tele-cta:hover {
      background: linear-gradient(180deg, #ffffff 0%, #fef08a 52%, #fbbf24 100%);
      color: #7c1d12; transform: translateY(-2px) scale(1.02);
    }
    .noel-tele-handle {
      font-family: var(--font-mono); font-size: 0.78rem; font-weight: 700;
      color: #fef08a; letter-spacing: 0.02em;
    }

    /* Tết 2027 Floating Announcement Modal */
    .noel-notice-modal {
      max-width: 530px; padding: 0; overflow: hidden;
      border: 1.5px solid rgba(253, 224, 71, 0.78);
      box-shadow: 0 30px 70px rgba(127, 29, 29, 0.30), inset 0 1px 0 rgba(255, 255, 255, 0.9);
      background: rgba(255, 255, 255, 0.97);
    }
    .noel-notice-head {
      position: relative; padding: 26px 22px 20px; color: #fff; text-align: center;
      background:
        radial-gradient(300px 190px at 85% 20%, rgba(253, 224, 71, 0.30), transparent 65%),
        linear-gradient(135deg, #7f1d1d 0%, #b91c1c 50%, #9a3412 100%);
    }
    .noel-notice-close {
      position: absolute; top: 14px; right: 14px; z-index: 4;
      width: 34px; height: 34px; min-height: 34px; padding: 0; border-radius: 10px;
      background: rgba(255, 255, 255, 0.18); border: 1px solid rgba(255, 255, 255, 0.35);
      color: #fff; box-shadow: none;
    }
    .noel-notice-close:hover { background: rgba(255, 255, 255, 0.30); color: #fff; border-color: rgba(255, 255, 255, 0.55); }
    .noel-notice-badge-icon {
      position: relative; width: 56px; height: 56px; border-radius: 16px;
      margin: 4px auto 10px; display: grid; place-items: center; color: #fef08a;
      background: rgba(255, 255, 255, 0.16); border: 1.5px solid rgba(254, 240, 138, 0.58);
      backdrop-filter: blur(10px);
    }
    .noel-notice-badge-icon .tet-blossom { width: 30px; height: 30px; top: -13px; left: -11px; }
    .noel-notice-kicker {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 3px 10px; border-radius: 999px; margin-bottom: 6px;
      background: rgba(254, 240, 138, 0.22); border: 1px solid rgba(254, 240, 138, 0.55);
      color: #fef08a; font-size: 0.7rem; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase;
    }
    .noel-notice-title {
      margin: 0; font-size: 1.32rem; font-weight: 800; line-height: 1.25; color: #fff;
    }
    .noel-notice-body { padding: 18px 22px 20px; }
    .noel-notice-text {
      margin: 0 0 16px; font-size: 0.92rem; line-height: 1.6; color: #2d3748;
      white-space: pre-line; text-align: center;
    }
    .noel-notice-tele-card {
      position: relative; overflow: hidden; padding: 16px; border-radius: 16px;
      background:
        radial-gradient(240px 140px at 90% 10%, rgba(253, 224, 71, 0.28), transparent 65%),
        linear-gradient(135deg, #7f1d1d 0%, #b91c1c 48%, #9a3412 100%);
      border: 1.5px solid rgba(245, 158, 11, 0.68);
      box-shadow: 0 10px 26px rgba(153, 27, 27, 0.22);
      text-align: center; color: #fff;
    }
    .noel-notice-tele-label {
      font-size: 0.72rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;
      color: #fef08a; margin-bottom: 4px;
    }
    .noel-notice-tele-name {
      font-size: 1.12rem; font-weight: 800; margin-bottom: 12px; color: #fff;
    }
    .noel-notice-tele-btn {
      width: 100%; min-height: 56px; padding: 10px 18px; border-radius: 14px;
      font-size: 1.04rem; font-weight: 800; color: #7c1d12;
      background: linear-gradient(180deg, #fffbeb 0%, #fde68a 52%, #f59e0b 100%);
      border: 1.5px solid rgba(255, 255, 255, 0.9);
      box-shadow: 0 10px 24px rgba(0, 0, 0, 0.24);
      animation: noelGoldPulse 2.8s ease-in-out infinite;
    }
    .noel-notice-tele-btn:hover {
      background: linear-gradient(180deg, #ffffff 0%, #fef08a 52%, #fbbf24 100%);
      color: #7c1d12;
    }
    .noel-notice-foot {
      display: flex; align-items: center; justify-content: space-between; gap: 10px;
      padding: 12px 22px 18px; border-top: 1px solid var(--border); background: #f8fafc;
    }

    /* Paid App Badge & 4-Tab Account Center */
    .app-price-pill {
      display: inline-flex; align-items: center; gap: 4px;
      padding: 3px 10px; border-radius: 999px; margin-bottom: 10px; width: fit-content;
      font-family: var(--font-mono); font-size: 0.78rem; font-weight: 800;
      background: var(--noel-red-soft); color: var(--noel-red);
      border: 1px solid rgba(196, 43, 28, 0.24);
    }
    .app-price-pill.owned {
      background: var(--success-bg); color: var(--success); border-color: rgba(15, 123, 15, 0.26);
    }
    .acc-header-card {
      display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
      padding: 14px; border-radius: 14px; background: #f8fafc;
      border: 1px solid var(--border); margin-bottom: 14px;
    }
    .acc-user-meta { display: flex; align-items: center; gap: 12px; min-width: 0; flex: 1; }
    .acc-avatar {
      width: 48px; height: 48px; border-radius: 14px; flex-shrink: 0;
      display: grid; place-items: center; color: #fff;
      font-size: 1.2rem; font-weight: 800; text-transform: uppercase;
      background: #0067c0; box-shadow: 0 6px 16px rgba(15, 23, 42, 0.14);
    }
    .acc-tabs {
      display: grid; grid-template-columns: repeat(4, 1fr); gap: 5px; padding: 4px;
      border-radius: 12px; background: rgba(15, 23, 42, 0.06); margin-bottom: 14px;
    }
    .acc-tab-btn {
      min-height: 36px; padding: 0 8px; border: none; box-shadow: none; background: transparent;
      color: var(--fg-muted); font-size: 0.78rem; font-weight: 700; border-radius: 9px;
      white-space: nowrap;
    }
    .acc-tab-btn.active {
      background: #fff; color: var(--accent); box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
    }
    .color-swatches { display: flex; gap: 9px; flex-wrap: wrap; align-items: center; }
    .color-swatch {
      width: 28px; height: 28px; min-height: 28px; padding: 0; border-radius: 50%;
      border: 2px solid rgba(255, 255, 255, 0.9); box-shadow: 0 2px 6px rgba(15, 23, 42, 0.18);
      cursor: pointer;
    }
    .color-swatch.active { outline: 2.5px solid var(--fg); outline-offset: 2px; }
    .field textarea {
      width: 100%; min-height: 70px; padding: 9px 12px; border-radius: 10px;
      border: 1px solid var(--border-strong); background: rgba(255, 255, 255, 0.92);
      font: inherit; font-size: 0.88rem; color: var(--fg); resize: vertical;
    }
    .field textarea:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(0, 103, 192, 0.14); outline: none; }
    .profile-divider {
      margin: 14px 0 12px; padding-top: 12px; border-top: 1px dashed var(--border-strong);
      font-size: 0.78rem; font-weight: 800; color: var(--fg-muted); text-transform: uppercase; letter-spacing: 0.04em;
    }

    /* Lightweight Anti-Copy Deterrent (Keep inputs, keys & bank details selectable) */
    body { -webkit-user-select: none; user-select: none; }
    input, textarea, select, .key-code-display, #tpAccNo, #tpMemo, .mono { -webkit-user-select: text; user-select: text; }

    /* === Liquid Glass × Fluent 2 × Tết 2027 Motion Suite === */
    @keyframes auroraDrift1 {
      0%   { transform: translate3d(0, 0, 0) scale(1); }
      100% { transform: translate3d(48px, 32px, 0) scale(1.12); }
    }
    @keyframes auroraDrift2 {
      0%   { transform: translate3d(0, 0, 0) scale(1); }
      100% { transform: translate3d(-44px, 38px, 0) scale(1.08); }
    }
    @keyframes auroraDrift3 {
      0%   { transform: translate3d(0, 0, 0) scale(1); }
      100% { transform: translate3d(34px, -28px, 0) scale(1.14); }
    }
    @keyframes heroGradientShift {
      0%, 100% { background-position: 0% 50%; }
      50%      { background-position: 100% 50%; }
    }
    @keyframes highlightPulse {
      0%, 100% { box-shadow: 0 8px 26px rgba(196, 43, 28, 0.11), inset 0 1px 0 #fff; }
      50%      { box-shadow: 0 10px 34px rgba(196, 43, 28, 0.22), 0 0 0 3px rgba(196, 43, 28, 0.08), inset 0 1px 0 #fff; }
    }
    @keyframes fxRipple {
      to { transform: scale(2.8); opacity: 0; }
    }
    @keyframes copyFlash {
      0%   { box-shadow: 0 0 0 0 rgba(15, 123, 15, 0.45); border-color: #0f7b0f; background: #ecfdf5; }
      55%  { box-shadow: 0 0 0 10px rgba(15, 123, 15, 0); border-color: #0f7b0f; background: #f0fdf4; }
      100% { box-shadow: 0 0 0 0 rgba(15, 123, 15, 0); }
    }
    @keyframes toastIn {
      from { opacity: 0; transform: translateY(14px) scale(0.95); }
      to   { opacity: 1; transform: translateY(0) scale(1); }
    }
    @keyframes toastBar {
      from { transform: scaleX(1); }
      to   { transform: scaleX(0); }
    }

    #scrollProgressBar {
      position: fixed; top: 0; left: 0; width: 100%; height: 3px; z-index: 65;
      pointer-events: none; transform-origin: left center; transform: scaleX(0);
      background: linear-gradient(90deg, #b91c1c 0%, #ef4444 35%, #f59e0b 70%, #fde047 100%);
      box-shadow: 0 0 10px rgba(217, 119, 6, 0.40);
      will-change: transform;
    }

    .aurora-backdrop {
      position: fixed; inset: 0; z-index: 1; pointer-events: none; overflow: hidden;
    }
    .aurora-orb {
      position: absolute; border-radius: 50%; filter: blur(72px); opacity: 0.42;
      will-change: transform;
    }
    .aurora-orb.orb-1 {
      width: 46vw; max-width: 560px; aspect-ratio: 1; top: -120px; left: -100px;
      background: radial-gradient(circle, rgba(253, 224, 71, 0.62), rgba(245, 158, 11, 0.14) 70%);
      animation: auroraDrift1 22s ease-in-out infinite alternate;
    }
    .aurora-orb.orb-2 {
      width: 42vw; max-width: 500px; aspect-ratio: 1; top: 4%; right: -110px;
      background: radial-gradient(circle, rgba(244, 114, 182, 0.56), rgba(236, 72, 153, 0.10) 70%);
      animation: auroraDrift2 26s ease-in-out infinite alternate;
    }
    .aurora-orb.orb-3 {
      width: 48vw; max-width: 580px; aspect-ratio: 1; bottom: -180px; left: 26%;
      background: radial-gradient(circle, rgba(248, 113, 113, 0.44), rgba(185, 28, 28, 0.08) 70%);
      animation: auroraDrift3 28s ease-in-out infinite alternate;
    }
    body.page-hidden .aurora-orb,
    body.page-hidden .bulb,
    body.page-hidden .ornament { animation-play-state: paused !important; }

    .topbar { transition: background 220ms var(--ease-win), box-shadow 220ms var(--ease-win); }
    .topbar.scrolled {
      background: rgba(248, 250, 255, 0.92);
      box-shadow: 0 8px 30px rgba(15, 23, 42, 0.085), inset 0 -1px 0 rgba(255,255,255,0.85);
    }
    .nav-link.active {
      background: rgba(255, 255, 255, 0.96); color: var(--accent);
      box-shadow: 0 2px 10px rgba(0, 103, 192, 0.12);
    }
    .mbn-item.active { color: var(--accent); background: var(--accent-soft); }

    .hero h1 {
      background-size: 200% auto;
      animation: heroGradientShift 7s ease-in-out infinite;
    }

    /* Fluent Reveal Spotlight & Liquid Glass Specular Glare */
    .card, .gk-step { position: relative; overflow: clip; }
    .card::before, .gk-step::before {
      content: ''; position: absolute; inset: 0; border-radius: inherit; pointer-events: none;
      background: radial-gradient(360px circle at var(--mx, -999px) var(--my, -999px), rgba(0, 103, 192, 0.075), transparent 65%);
      opacity: 0; transition: opacity 260ms ease; z-index: 0;
    }
    .card:hover::before, .gk-step:hover::before { opacity: 1; }
    .card > *, .gk-step > * { position: relative; z-index: 1; }

    .gk-step {
      transition: transform 200ms var(--ease-win), border-color 200ms var(--ease-win), box-shadow 200ms var(--ease-win);
    }
    .gk-step:hover {
      transform: translateX(4px);
      border-color: rgba(0, 103, 192, 0.28);
      box-shadow: 0 6px 18px rgba(15, 23, 42, 0.06);
    }

    .pkg-card, .app-card {
      transform-style: preserve-3d;
      will-change: transform;
      overflow: hidden;
    }
    .pkg-card::after, .app-card::after {
      content: ''; position: absolute; inset: 0; border-radius: inherit; pointer-events: none;
      background: radial-gradient(280px circle at var(--mx, -999px) var(--my, -999px), rgba(255, 255, 255, 0.52), transparent 62%);
      opacity: 0; transition: opacity 240ms ease; z-index: 2;
    }
    .pkg-card:hover::after, .app-card:hover::after { opacity: 1; }
    .pkg-card > *, .app-card > * { position: relative; z-index: 3; }
    .pkg-card .pkg-badge { position: absolute; z-index: 4; }
    .pkg-card.highlight { animation: highlightPulse 3.8s ease-in-out infinite; }

    /* Scroll-Triggered Stagger Reveal (No-JS safe) */
    html.fx-ready [data-reveal] {
      opacity: 0; transform: translateY(18px) scale(0.985);
      transition: opacity 520ms var(--ease-win), transform 520ms var(--ease-win);
      transition-delay: var(--rev-delay, 0ms);
    }
    html.fx-ready [data-reveal].is-visible {
      opacity: 1; transform: translateY(0) scale(1);
    }

    /* Tactile Ripple & Key Copy Flash */
    .btn, button:not(.link-btn):not(.mbn-item):not(.modal-close):not(.noel-notice-close):not(.scroll-top-btn) { position: relative; overflow: hidden; }
    .fx-ripple {
      position: absolute; border-radius: 50%; transform: scale(0);
      background: currentColor; opacity: 0.22; pointer-events: none;
      animation: fxRipple 520ms cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }
    .key-code-display.copied-flash { animation: copyFlash 650ms var(--ease-win); }

    /* Upgraded Toast with Progress Bar */
    #toast {
      overflow: hidden; display: flex; align-items: center; gap: 8px;
    }
    #toast.toast-anim { animation: toastIn 260ms var(--ease-win) both; }
    #toast::after {
      content: ''; position: absolute; left: 0; right: 0; bottom: 0; height: 3px;
      background: currentColor; opacity: 0.35; transform-origin: left center;
      transform: scaleX(0);
    }
    #toast.toast-anim::after { animation: toastBar 3.2s linear forwards; }

    /* App Mode Filter Pills */
    .app-filter-bar {
      display: inline-flex; align-items: center; gap: 4px; padding: 3px;
      border-radius: 999px; background: rgba(15, 23, 42, 0.055);
      border: 1px solid var(--border); flex-wrap: nowrap;
    }
    .app-filter-pill {
      min-height: 30px; padding: 0 12px; border-radius: 999px; border: none; box-shadow: none;
      background: transparent; color: var(--fg-muted); font-size: 0.76rem; font-weight: 700;
      transition: background 180ms var(--ease-win), color 180ms var(--ease-win), box-shadow 180ms var(--ease-win);
    }
    .app-filter-pill:hover { background: rgba(255, 255, 255, 0.7); color: var(--fg); border: none; box-shadow: none; }
    .app-filter-pill.active {
      background: #fff; color: var(--accent);
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
    }

    /* Liquid Glass Floating Back-to-Top */
    #scrollTopBtn {
      position: fixed; bottom: 22px; left: 22px; z-index: 54;
      width: 44px; height: 44px; min-height: 44px; padding: 0; border-radius: 999px;
      background: rgba(255, 255, 255, 0.86);
      backdrop-filter: blur(22px) saturate(190%);
      -webkit-backdrop-filter: blur(22px) saturate(190%);
      border: 1px solid rgba(255, 255, 255, 0.95);
      box-shadow: 0 10px 28px rgba(15, 23, 42, 0.14);
      color: var(--accent);
      opacity: 0; transform: translateY(14px) scale(0.9); pointer-events: none;
      transition: opacity 220ms var(--ease-win), transform 220ms var(--ease-win), box-shadow 220ms var(--ease-win);
    }
    #scrollTopBtn.show { opacity: 1; transform: translateY(0) scale(1); pointer-events: auto; }
    #scrollTopBtn:hover { background: #fff; box-shadow: 0 14px 32px rgba(0, 103, 192, 0.22); transform: translateY(-2px) scale(1.04); }

    @media (prefers-reduced-motion: reduce) {
      html.fx-ready [data-reveal] { opacity: 1 !important; transform: none !important; }
      .aurora-orb, .hero h1, .pkg-card.highlight { animation: none !important; }
      #scrollProgressBar { display: none; }
    }

    /* Responsive Mobile & Tablet Layout */
    @media (max-width: 859px) {
      #scrollTopBtn { bottom: calc(74px + env(safe-area-inset-bottom)); left: 14px; }
      .aurora-orb { filter: blur(56px); opacity: 0.30; }
      .app-filter-bar { width: 100%; justify-content: space-between; }
      .app-filter-pill { flex: 1; padding: 0 8px; }
      .noel-tele-banner { padding: 22px 16px 20px; border-radius: 18px; }
      .noel-tele-inner { flex-direction: column; align-items: stretch; text-align: center; gap: 16px; }
      .noel-tele-left { flex-direction: column; align-items: center; min-width: 0; }
      .noel-tele-perks { justify-content: center; }
      .noel-tele-cta-wrap { width: 100%; }
      .noel-tele-cta { width: 100%; min-height: 56px; font-size: 0.98rem; padding: 10px 16px; }
      .topbar-inner {
        display: flex; align-items: center; justify-content: space-between;
        flex-wrap: nowrap; gap: 8px; padding: 9px 12px;
      }
      .nav-links { display: none; }
      .brand-icon { width: 34px; height: 34px; border-radius: 10px; }
      .tet-blossom { width: 20px; height: 20px; top: -8px; left: -7px; }
      .brand-name { font-size: 0.86rem; }
      .nav-auth .btn-sm { min-height: 33px; padding: 0 10px; font-size: 0.78rem; border-radius: 8px; }
      .bal-pill { min-height: 33px; padding: 0 9px; font-size: 0.74rem; }
      #navUserName { max-width: 68px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
      .mobile-bottom-nav { display: grid; grid-template-columns: repeat(4, 1fr); gap: 4px; }
      .container { padding: 16px 12px 30px; }
      .footer { padding: 16px 12px calc(92px + env(safe-area-inset-bottom)); }
      .hero { padding: 18px 6px 14px; margin-bottom: 16px; }
      .hero h1 { font-size: clamp(1.5rem, 6.5vw, 2.05rem); }
      .hero p { font-size: 0.9rem; margin-bottom: 14px; }
      .hero-cta-row { flex-direction: column; }
      .hero-cta-row .btn { width: 100%; }
      .card { padding: 17px 14px; border-radius: 15px; margin-bottom: 16px; }
      .section-title { font-size: 1.12rem; }
      .tele-fab {
        width: 50px; height: 50px; padding: 0; justify-content: center;
        bottom: calc(74px + env(safe-area-inset-bottom)); right: 14px;
      }
      .tele-fab .tele-label { display: none; }
      input, select, textarea, .field input, .field select, .field textarea { font-size: 16px; }
      .field input, .field select { min-height: 44px; }
      #toast {
        top: 68px; bottom: auto; left: 50%; right: auto; transform: translateX(-50%);
        text-align: center; padding: 10px 15px; font-size: 0.82rem;
      }
    }
    @media (max-width: 560px) {
      .packages-grid, .apps-grid { grid-template-columns: 1fr; }
      .acc-tabs { grid-template-columns: repeat(2, 1fr); }
      .modal-backdrop {
        align-items: flex-start;
        padding: max(12px, env(safe-area-inset-top)) 10px 12px;
      }
      .modal {
        border-radius: 18px; max-width: 100%;
        max-height: calc(var(--vvh, 100dvh) - 24px);
        padding: 16px 15px 18px;
        margin: 4px 0 auto;
      }
      body.kb-open .modal-backdrop { padding-top: 8px; padding-bottom: 8px; }
      body.kb-open .modal { margin-top: 0; max-height: calc(var(--vvh, 100dvh) - 16px); }
      #authModal .modal-head { margin-bottom: 10px; }
      #authModal .seg-tabs { margin-bottom: 12px; }
      #authModal .field { margin-bottom: 10px; }
      #noelNoticeModal.modal-backdrop { align-items: center; padding: 14px; }
      #noelNoticeModal .modal {
        border-radius: 20px; max-height: 90dvh; padding: 0; margin: auto 0;
      }
    }
    @media (max-width: 480px) {
      .brand-sub { display: none; }
      #openAccountBtn { padding: 0 8px; }
      #navUserName { display: none; }
      .preset-grid { grid-template-columns: repeat(2, 1fr); }
    }
  </style>
</head>
<body>
  <div id="scrollProgressBar" aria-hidden="true"></div>
  <div class="aurora-backdrop" aria-hidden="true">
    <span class="aurora-orb orb-1"></span>
    <span class="aurora-orb orb-2"></span>
    <span class="aurora-orb orb-3"></span>
  </div>
  <canvas id="snowCanvas" aria-hidden="true"></canvas>
  <canvas id="confettiCanvas" aria-hidden="true"></canvas>

  <header class="topbar">
    <div class="topbar-inner">
      <a class="brand" href="index.php">
        <div class="brand-icon" aria-hidden="true">
          <svg class="tet-blossom" viewBox="0 0 32 32" fill="none">
            <g transform="translate(16 16)">
              <ellipse cx="0" cy="-8" rx="5.2" ry="6.8" fill="#fde047" stroke="#f59e0b" stroke-width="0.9"/>
              <ellipse cx="0" cy="-8" rx="5.2" ry="6.8" fill="#fde047" stroke="#f59e0b" stroke-width="0.9" transform="rotate(72)"/>
              <ellipse cx="0" cy="-8" rx="5.2" ry="6.8" fill="#fde047" stroke="#f59e0b" stroke-width="0.9" transform="rotate(144)"/>
              <ellipse cx="0" cy="-8" rx="5.2" ry="6.8" fill="#fde047" stroke="#f59e0b" stroke-width="0.9" transform="rotate(216)"/>
              <ellipse cx="0" cy="-8" rx="5.2" ry="6.8" fill="#fde047" stroke="#f59e0b" stroke-width="0.9" transform="rotate(288)"/>
              <circle cx="0" cy="0" r="3.6" fill="#dc2626"/>
              <circle cx="0" cy="0" r="1.5" fill="#fef08a"/>
            </g>
          </svg>
          <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <circle cx="7.5" cy="15.5" r="5.5"/><path d="M21 2l-9.6 9.6"/><path d="M15.5 7.5l3 3"/>
          </svg>
        </div>
        <div>
          <div class="brand-name"><?= $e($siteName) ?></div>
          <div class="brand-sub"><span class="live-dot"></span><span>Tết Đinh Mùi 2027 · 1 Key = 1 Thiết bị</span></div>
        </div>
      </a>

      <nav class="nav-links" aria-label="Điều hướng chính">
        <a class="nav-link" href="#getkey">Key Free</a>
        <a class="nav-link" href="#buy-key">Mua Key VIP</a>
        <a class="nav-link" href="#appsShowcaseSection">Ứng Dụng</a>
      </nav>

      <div class="nav-auth" id="navAuthArea">
        <div id="navGuest" class="<?= $currentUser ? 'hidden' : '' ?>" style="display:flex; gap:8px;">
          <button type="button" class="btn-sm" id="openLoginBtn">Đăng nhập</button>
          <button type="button" class="btn-primary btn-sm" id="openRegisterBtn">Đăng ký</button>
        </div>
        <div id="navUser" class="<?= $currentUser ? '' : 'hidden' ?>" style="display:flex; gap:8px; align-items:center;">
          <button type="button" class="bal-pill" id="openTopupTopBtn" title="Nạp tiền SePay tự động">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>
            <span id="navBalanceText"><?= $currentUser ? $e($currentUser['balance_vnd']) : '0đ' ?></span>
            <span>+</span>
          </button>
          <button type="button" class="btn-sm" id="openAccountBtn">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
            <span id="navUserName"><?= $currentUser ? $e($currentUser['display_name']) : '' ?></span>
          </button>
          <button type="button" class="btn-sm" id="navLogoutBtn" title="Đăng xuất">Thoát</button>
        </div>
      </div>
    </div>
    <div class="noel-garland" aria-hidden="true">
      <span class="bulb r"></span><span class="bulb y"></span><span class="bulb g"></span><span class="bulb b"></span>
      <span class="bulb r"></span><span class="bulb y"></span><span class="bulb g"></span><span class="bulb b"></span>
      <span class="bulb r"></span><span class="bulb y"></span><span class="bulb g"></span><span class="bulb b"></span>
      <span class="bulb r"></span><span class="bulb y"></span><span class="bulb g"></span><span class="bulb b"></span>
      <span class="bulb r"></span><span class="bulb y"></span><span class="bulb g"></span><span class="bulb b"></span>
    </div>
  </header>

  <main class="container">
    <!-- Hero -->
    <section class="hero">
      <svg class="ornament ornament-left" width="54" height="122" viewBox="0 0 54 122" fill="none" aria-hidden="true">
        <line x1="27" y1="0" x2="27" y2="28" stroke="#d97706" stroke-width="2"/>
        <rect x="19" y="26" width="16" height="6" rx="2" fill="url(#lanCap)"/>
        <ellipse cx="27" cy="56" rx="22" ry="26" fill="url(#lanRed)"/>
        <ellipse cx="27" cy="56" rx="12" ry="25" stroke="rgba(254,240,138,0.45)" stroke-width="1.2"/>
        <circle cx="27" cy="56" r="10.5" fill="#fef08a" fill-opacity="0.92" stroke="#d97706" stroke-width="1.2"/>
        <text x="27" y="59.5" text-anchor="middle" font-size="8.2" font-weight="800" fill="#991b1b" font-family="sans-serif">TẾT</text>
        <rect x="19" y="80" width="16" height="6" rx="2" fill="url(#lanCap)"/>
        <line x1="23" y1="86" x2="20" y2="112" stroke="#f59e0b" stroke-width="2" stroke-linecap="round"/>
        <line x1="27" y1="86" x2="27" y2="118" stroke="#dc2626" stroke-width="2.4" stroke-linecap="round"/>
        <line x1="31" y1="86" x2="34" y2="112" stroke="#f59e0b" stroke-width="2" stroke-linecap="round"/>
        <defs>
          <radialGradient id="lanRed" cx="0.35" cy="0.3" r="0.8"><stop offset="0" stop-color="#f87171"/><stop offset="0.55" stop-color="#dc2626"/><stop offset="1" stop-color="#7f1d1d"/></radialGradient>
          <linearGradient id="lanCap" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#b45309"/><stop offset="0.5" stop-color="#fde047"/><stop offset="1" stop-color="#b45309"/></linearGradient>
        </defs>
      </svg>
      <svg class="ornament ornament-right" width="54" height="134" viewBox="0 0 54 134" fill="none" aria-hidden="true">
        <line x1="27" y1="0" x2="27" y2="40" stroke="#d97706" stroke-width="2"/>
        <rect x="19" y="38" width="16" height="6" rx="2" fill="url(#lanCap)"/>
        <ellipse cx="27" cy="68" rx="22" ry="26" fill="url(#lanRed)"/>
        <ellipse cx="27" cy="68" rx="12" ry="25" stroke="rgba(254,240,138,0.45)" stroke-width="1.2"/>
        <circle cx="27" cy="68" r="10.5" fill="#fef08a" fill-opacity="0.92" stroke="#d97706" stroke-width="1.2"/>
        <text x="27" y="72" text-anchor="middle" font-size="9.5" font-weight="800" fill="#991b1b" font-family="sans-serif">27</text>
        <rect x="19" y="92" width="16" height="6" rx="2" fill="url(#lanCap)"/>
        <line x1="23" y1="98" x2="20" y2="124" stroke="#f59e0b" stroke-width="2" stroke-linecap="round"/>
        <line x1="27" y1="98" x2="27" y2="130" stroke="#dc2626" stroke-width="2.4" stroke-linecap="round"/>
        <line x1="31" y1="98" x2="34" y2="124" stroke="#f59e0b" stroke-width="2" stroke-linecap="round"/>
      </svg>

      <div class="festive-badge">
        <svg width="15" height="15" viewBox="0 0 32 32" fill="none" aria-hidden="true">
          <g transform="translate(16 16)">
            <ellipse cx="0" cy="-7.5" rx="5" ry="6.4" fill="#f59e0b"/>
            <ellipse cx="0" cy="-7.5" rx="5" ry="6.4" fill="#f59e0b" transform="rotate(72)"/>
            <ellipse cx="0" cy="-7.5" rx="5" ry="6.4" fill="#f59e0b" transform="rotate(144)"/>
            <ellipse cx="0" cy="-7.5" rx="5" ry="6.4" fill="#f59e0b" transform="rotate(216)"/>
            <ellipse cx="0" cy="-7.5" rx="5" ry="6.4" fill="#f59e0b" transform="rotate(288)"/>
            <circle cx="0" cy="0" r="3.4" fill="#b91c1c"/>
          </g>
        </svg>
        Xuân Đinh Mùi 2027 · Tự Động 24/7
      </div>
      <div class="tet-countdown-wrap">
        <div class="tet-countdown-pill" id="tetCountdown" aria-live="polite">
          <span>Đếm ngược Mùng 1 Tết 2027</span>
          <span class="cd-digits">—</span>
        </div>
      </div>
      <h1>Lấy Key Free <?= (int)$freeHours ?>h &amp; Mua Key VIP Tự Động</h1>
      <p>Hệ thống cấp Key bản quyền tự động dùng chung cho tất cả ứng dụng (<strong>1 Key = 1 Thiết bị</strong>). Nạp tiền qua <strong>SePay VietQR</strong> tự động cộng số dư tức thì.</p>
      <div class="hero-cta-row">
        <a href="#getkey" class="btn btn-primary btn-lg btn-shimmer">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="7.5" cy="15.5" r="5.5"/><path d="M21 2l-9.6 9.6"/><path d="M15.5 7.5l3 3"/></svg>
          Lấy Key Free <?= (int)$freeHours ?>h
        </a>
        <a href="#buy-key" class="btn btn-noel btn-lg btn-shimmer">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
          Mua Key VIP
        </a>
        <button type="button" class="btn btn-lg" id="heroTopupBtn">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
          Nạp tiền SePay
        </button>
      </div>
    </section>

    <!-- Special Tết 2027 Giant Telegram Share Free Group Banner -->
    <section id="noelTeleGroupBanner" class="noel-tele-banner" data-reveal aria-label="Nhóm Telegram Share Đồ Free">
      <div class="noel-mini-lights" aria-hidden="true">
        <span class="bulb r"></span><span class="bulb y"></span><span class="bulb g"></span><span class="bulb b"></span>
        <span class="bulb r"></span><span class="bulb y"></span><span class="bulb g"></span><span class="bulb b"></span>
        <span class="bulb r"></span><span class="bulb y"></span><span class="bulb g"></span><span class="bulb b"></span>
        <span class="bulb r"></span><span class="bulb y"></span><span class="bulb g"></span><span class="bulb b"></span>
      </div>
      <svg class="noel-corner-deco tl" width="98" height="98" viewBox="0 0 64 64" fill="currentColor" aria-hidden="true">
        <g transform="translate(32 32)">
          <ellipse cx="0" cy="-15" rx="9" ry="13"/>
          <ellipse cx="0" cy="-15" rx="9" ry="13" transform="rotate(72)"/>
          <ellipse cx="0" cy="-15" rx="9" ry="13" transform="rotate(144)"/>
          <ellipse cx="0" cy="-15" rx="9" ry="13" transform="rotate(216)"/>
          <ellipse cx="0" cy="-15" rx="9" ry="13" transform="rotate(288)"/>
          <circle cx="0" cy="0" r="6" fill="#7f1d1d"/>
        </g>
      </svg>
      <svg class="noel-corner-deco br" width="128" height="128" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <circle cx="32" cy="32" r="5" fill="currentColor"/>
        <line x1="32" y1="6" x2="32" y2="18"/><line x1="32" y1="46" x2="32" y2="58"/>
        <line x1="6" y1="32" x2="18" y2="32"/><line x1="46" y1="32" x2="58" y2="32"/>
        <line x1="13" y1="13" x2="22" y2="22"/><line x1="42" y1="42" x2="51" y2="51"/>
        <line x1="51" y1="13" x2="42" y2="22"/><line x1="22" y1="42" x2="13" y2="51"/>
      </svg>
      <div class="noel-tele-inner">
        <div class="noel-tele-left">
          <div class="noel-tele-emblem" aria-hidden="true">
            <svg class="tet-blossom" viewBox="0 0 32 32" fill="none">
              <g transform="translate(16 16)">
                <ellipse cx="0" cy="-8" rx="5.2" ry="6.8" fill="#fde047" stroke="#f59e0b" stroke-width="0.9"/>
                <ellipse cx="0" cy="-8" rx="5.2" ry="6.8" fill="#fde047" stroke="#f59e0b" stroke-width="0.9" transform="rotate(72)"/>
                <ellipse cx="0" cy="-8" rx="5.2" ry="6.8" fill="#fde047" stroke="#f59e0b" stroke-width="0.9" transform="rotate(144)"/>
                <ellipse cx="0" cy="-8" rx="5.2" ry="6.8" fill="#fde047" stroke="#f59e0b" stroke-width="0.9" transform="rotate(216)"/>
                <ellipse cx="0" cy="-8" rx="5.2" ry="6.8" fill="#fde047" stroke="#f59e0b" stroke-width="0.9" transform="rotate(288)"/>
                <circle cx="0" cy="0" r="3.6" fill="#dc2626"/>
                <circle cx="0" cy="0" r="1.5" fill="#fef08a"/>
              </g>
            </svg>
            <svg width="31" height="31" viewBox="0 0 24 24" fill="currentColor">
              <path d="M21.94 4.32c.24-.95-.36-1.32-1.08-1.05L2.76 10.2c-.94.37-.92.9-.16 1.14l4.63 1.44 10.75-6.77c.51-.31.97-.14.59.2L9.86 14.08l-.33 4.86c.48 0 .7-.22.97-.48l2.33-2.26 4.84 3.57c.89.49 1.53.24 1.75-.82l3.18-14.63z"/>
            </svg>
          </div>
          <div>
            <div class="noel-tele-tag">
              <svg width="13" height="13" viewBox="0 0 32 32" fill="currentColor"><g transform="translate(16 16)"><ellipse cx="0" cy="-7" rx="4.6" ry="6"/><ellipse cx="0" cy="-7" rx="4.6" ry="6" transform="rotate(72)"/><ellipse cx="0" cy="-7" rx="4.6" ry="6" transform="rotate(144)"/><ellipse cx="0" cy="-7" rx="4.6" ry="6" transform="rotate(216)"/><ellipse cx="0" cy="-7" rx="4.6" ry="6" transform="rotate(288)"/></g></svg>
              Lì Xì Khai Xuân 2027 · Miễn phí 100%
            </div>
            <h2 class="noel-tele-title">Nhóm Telegram Share Đồ Free</h2>
            <p class="noel-tele-desc">Vào ngay cộng đồng nhận <strong>Lì Xì IPA, Tool, Config, Key Free</strong> và quà Khai Xuân Đinh Mùi 2027 chia sẻ miễn phí mỗi ngày!</p>
            <div class="noel-tele-perks">
              <span class="noel-tele-perk">Lì Xì Share Free hằng ngày</span>
              <span class="noel-tele-perk">Cập nhật bản mới sớm nhất</span>
              <span class="noel-tele-perk">Giao lưu &amp; hỗ trợ 24/7</span>
            </div>
          </div>
        </div>
        <div class="noel-tele-cta-wrap">
          <a id="noelTeleGroupCta" class="btn noel-tele-cta btn-shimmer" href="<?= $e($telegramGroupUrl) ?>" target="_blank" rel="noopener noreferrer">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
              <path d="M21.94 4.32c.24-.95-.36-1.32-1.08-1.05L2.76 10.2c-.94.37-.92.9-.16 1.14l4.63 1.44 10.75-6.77c.51-.31.97-.14.59.2L9.86 14.08l-.33 4.86c.48 0 .7-.22.97-.48l2.33-2.26 4.84 3.57c.89.49 1.53.24 1.75-.82l3.18-14.63z"/>
            </svg>
            Tham gia Nhóm Share Đồ Free
          </a>
          <span class="noel-tele-handle"><?= $e($telegramGroupHandle) ?> · <?= $e(preg_replace('#^https?://#i', '', $telegramGroupUrl)) ?></span>
        </div>
      </div>
    </section>

    <!-- 1. GetKey Free 24h via Link4m -->
    <section class="card" id="getkey" data-reveal>
      <div class="section-head">
        <div>
          <h2 class="section-title">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0067c0" stroke-width="2.2"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>
            Nhận Key Free <?= (int)$freeHours ?> Giờ (Qua Link4m)
          </h2>
          <p class="section-sub">Không cần nhập mã máy. Key tự động khoá đúng 1 thiết bị khi bạn kích hoạt lần đầu.</p>
        </div>
        <span class="pill <?= $freeEnabled ? 'pill-ok' : 'pill-warn' ?>"><?= $freeEnabled ? 'Đang mở cửa' : 'Đang bảo trì' ?></span>
      </div>

      <?php if ($callbackError !== ''): ?>
        <div class="alert <?= $callbackCode === 'bypass_detected' ? 'alert-warn' : 'alert-danger' ?>" role="alert">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" style="flex-shrink:0;margin-top:2px;"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
          <div><strong>Thông báo:</strong> <?= $e($callbackError) ?></div>
        </div>
      <?php endif; ?>

      <div id="keyResultCard" class="key-box <?= $activeKey ? '' : 'hidden' ?>" style="margin-bottom:18px;">
        <div style="font-size:0.8rem;font-weight:800;color:var(--success);text-transform:uppercase;letter-spacing:0.05em;">Key Free <?= (int)$freeHours ?>h của bạn đã sẵn sàng</div>
        <div class="key-code-display" id="issuedKeyText"><?= $activeKey ? $e($activeKey['key_code']) : '' ?></div>
        <div class="key-meta">
          <span>Hết hạn: <strong id="keyExpireVn"><?= $activeKey ? $e($activeKey['expires_vn']) : '—' ?></strong></span>
          <span>Còn lại: <strong class="mono" style="color:var(--accent);" id="keyCountdownText"><?= $activeKey ? $e($activeKey['remaining_human']) : '—' ?></strong></span>
        </div>
        <button type="button" class="btn btn-success btn-shimmer" id="copyKeyBtn" style="width:100%;">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
          Copy Key Ngay
        </button>
      </div>

      <div class="getkey-grid">
        <div class="getkey-steps">
          <div class="gk-step" data-reveal>
            <div class="gk-num">1</div>
            <div><strong>Bấm nút Lấy Key Free</strong><div style="font-size:0.82rem;color:var(--fg-muted);">Hệ thống tự tạo liên kết rút gọn Link4m bảo mật.</div></div>
          </div>
          <div class="gk-step" data-reveal>
            <div class="gk-num">2</div>
            <div><strong>Hoàn thành xác nhận Link4m</strong><div style="font-size:0.82rem;color:var(--fg-muted);">Chờ tối thiểu <?= (int)$minWait ?> giây rồi quay lại trang tự động.</div></div>
          </div>
          <div class="gk-step" data-reveal>
            <div class="gk-num">3</div>
            <div><strong>Nhận mã Key &amp; sử dụng ngay</strong><div style="font-size:0.82rem;color:var(--fg-muted);">Key dùng chung cho toàn bộ ứng dụng ở mục Kho Ứng Dụng bên dưới.</div></div>
          </div>
        </div>

        <div style="text-align:center; padding:18px; border-radius:15px; background:rgba(255,255,255,0.72); border:1px solid var(--border);">
          <div style="font-size:0.85rem; color:var(--fg-muted); margin-bottom:12px;">
            <?= $link4mReady ? 'Sẵn sàng cấp Key tự động 24/7' : 'Admin chưa cấu hình Link4m Token — vui lòng dùng Mua Key VIP' ?>
          </div>
          <button type="button" class="btn btn-primary btn-lg btn-shimmer" id="getKeyBtn" style="width:100%;" <?= !$freeEnabled ? 'disabled' : '' ?>>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
            Bắt đầu vượt link nhận Key
          </button>
          <div id="getKeyStatus" style="font-size:0.8rem; color:var(--danger); margin-top:8px;"></div>
        </div>
      </div>
    </section>

    <!-- 2. Buy Key VIP Store + SePay Top-up -->
    <section class="card" id="buy-key" data-reveal>
      <div class="section-head">
        <div>
          <h2 class="section-title">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#c42b1c" stroke-width="2.2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
            Mua Key VIP Tự Động (Không Cần Vượt Link)
          </h2>
          <p class="section-sub">Đăng nhập tài khoản, nạp tiền qua <strong>SePay VietQR</strong> tự động và nhận Key ngay lập tức.</p>
        </div>
        <button type="button" class="btn btn-noel btn-sm" id="sectionTopupBtn">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
          Nạp tiền SePay tự động
        </button>
      </div>

      <div id="boughtKeyCard" class="key-box hidden" style="margin-bottom:18px;">
        <div style="font-size:0.8rem;font-weight:800;color:var(--success);text-transform:uppercase;letter-spacing:0.05em;">Mua Key VIP thành công</div>
        <div class="key-code-display" id="boughtKeyText"></div>
        <div class="key-meta">
          <span>Gói: <strong id="boughtPkgName">—</strong></span>
          <span>Hết hạn: <strong id="boughtKeyExpire">—</strong></span>
        </div>
        <button type="button" class="btn btn-success" id="copyBoughtKeyBtn" style="width:100%;">Copy Key VIP</button>
      </div>

      <div class="packages-grid" id="packagesGrid">
        <?php foreach ($packagesList as $p): ?>
          <article class="pkg-card <?= $p['highlight'] ? 'highlight' : '' ?>" data-reveal>
            <?php if ($p['badge'] !== ''): ?>
              <span class="pkg-badge"><?= $e($p['badge']) ?></span>
            <?php endif; ?>
            <h3 class="pkg-name"><?= $e($p['name']) ?></h3>
            <div class="pkg-sub"><?= $e($p['subtitle']) ?></div>
            <div class="pkg-price"><?= $e($p['price_label']) ?></div>
            <div class="pkg-dur">Thời hạn: <?= $e($p['duration_label']) ?></div>
            <ul class="pkg-perks">
              <li><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#0f7b0f" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Dùng chung mọi App trên web</li>
              <li><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#0f7b0f" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>1 Key = 1 Thiết bị tự động</li>
              <li><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#0f7b0f" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Nhận Key ngay sau khi mua</li>
            </ul>
            <button type="button"
              class="btn <?= $p['highlight'] ? 'btn-noel btn-shimmer' : 'btn-primary' ?> buy-pkg-btn"
              data-pkg-id="<?= (int)$p['id'] ?>"
              data-pkg-name="<?= $e($p['name']) ?>"
              data-pkg-price="<?= (int)$p['price_vnd'] ?>">
              Mua ngay
            </button>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- 3. App Showcase Grid (Shared Key) -->
    <section class="card" id="appsShowcaseSection" data-reveal>
      <div class="section-head">
        <div>
          <h2 class="section-title">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0f7b0f" stroke-width="2.2"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>
            Kho Ứng Dụng (Dùng Key &amp; Mua App)
          </h2>
          <p class="section-sub">App dùng chung Key sẽ có nút Tải xuống &amp; Lấy Key. App bán riêng chỉ có 1 nút Mua — mua xong mở khoá tải xuống ngay.</p>
        </div>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;max-width:100%;">
          <div id="appModeFilter" class="app-filter-bar" role="tablist" aria-label="Lọc loại ứng dụng">
            <button type="button" class="app-filter-pill active" data-app-filter="all" role="tab" aria-selected="true">Tất cả</button>
            <button type="button" class="app-filter-pill" data-app-filter="key" role="tab" aria-selected="false">Dùng Key</button>
            <button type="button" class="app-filter-pill" data-app-filter="buy" role="tab" aria-selected="false">Mua mở khoá</button>
          </div>
          <span class="pill pill-ok"><?= count($appsList) ?> ứng dụng</span>
        </div>
      </div>

      <div class="apps-grid" id="appsShowcaseGrid">
        <?php if (empty($appsList)): ?>
          <div style="grid-column:1/-1;text-align:center;padding:30px;color:var(--fg-muted);">Hiện chưa có ứng dụng nào được đăng tải.</div>
        <?php else: foreach ($appsList as $app):
          $isBuyMode = ($app['app_mode'] ?? 'key') === 'buy';
          $isOwned = !empty($app['is_owned']);
        ?>
          <article class="app-card" data-app-id="<?= (int)$app['id'] ?>" data-app-mode="<?= $isBuyMode ? 'buy' : 'key' ?>" data-reveal>
            <div class="app-frame" role="button" tabindex="0" data-open-app="<?= (int)$app['id'] ?>">
              <?php if ($app['image_url'] !== ''): ?>
                <img src="<?= $e($app['image_url']) ?>" alt="<?= $e($app['name']) ?>" loading="lazy">
              <?php else: ?>
                <div class="app-fallback">
                  <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="5" y="2" width="14" height="20" rx="2.5"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
                </div>
              <?php endif; ?>
              <span class="app-badge"><?= $e($isBuyMode ? ($isOwned ? 'Đã mở khoá' : ($app['badge'] ?: 'Mua mở khoá')) : ($app['badge'] ?: 'Dùng chung Key')) ?></span>
              <span class="app-ver">v<?= $e($app['version']) ?></span>
            </div>
            <div class="app-body">
              <h3 class="app-title" data-open-app="<?= (int)$app['id'] ?>"><?= $e($app['name']) ?></h3>
              <p class="app-sub"><?= $e($app['subtitle'] ?: $app['platform']) ?></p>
              <?php if ($isBuyMode): ?>
                <div class="app-price-pill <?= $isOwned ? 'owned' : '' ?>">
                  <?= $isOwned ? 'Đã sở hữu · Tải vĩnh viễn' : $e($app['price_label'] ?? '0đ') ?>
                </div>
              <?php endif; ?>
              <div class="app-actions">
                <?php if ($isBuyMode): ?>
                  <?php if ($isOwned && $app['download_url'] !== ''): ?>
                    <a class="btn btn-success btn-sm" href="<?= $e($app['download_url']) ?>" target="_blank" rel="noopener noreferrer">Tải xuống ngay (Đã mua)</a>
                  <?php elseif ($isOwned): ?>
                    <button type="button" class="btn btn-success btn-sm" data-open-app="<?= (int)$app['id'] ?>">Đã sở hữu</button>
                  <?php else: ?>
                    <button type="button" class="btn btn-noel btn-shimmer btn-sm buy-app-btn" data-buy-app="<?= (int)$app['id'] ?>">Mua ngay · <?= $e($app['price_label'] ?? '0đ') ?></button>
                  <?php endif; ?>
                <?php else: ?>
                  <?php if ($app['download_url'] !== ''): ?>
                    <a class="btn btn-primary btn-sm" href="<?= $e($app['download_url']) ?>" target="_blank" rel="noopener noreferrer">Tải xuống</a>
                  <?php else: ?>
                    <button type="button" class="btn btn-sm" data-open-app="<?= (int)$app['id'] ?>">Xem chi tiết</button>
                  <?php endif; ?>
                  <a class="btn btn-subtle btn-sm" href="<?= $e($app['getkey_url'] !== '' ? $app['getkey_url'] : '#getkey') ?>">Lấy Key</a>
                <?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; endif; ?>
      </div>
    </section>
  </main>

  <footer class="footer">
    <div>© 2027 <strong><?= $e($siteName) ?></strong> · Chúc Mừng Năm Mới An Khang Thịnh Vượng!</div>
    <div class="footer-links">
      <a href="promo.php">Video Giới Thiệu</a>
      <button type="button" class="link-btn" id="reopenNoelNoticeBtn">Thông báo Tết 2027</button>
      <a href="<?= $e($telegramGroupUrl) ?>" target="_blank" rel="noopener noreferrer">Nhóm Share Free (<?= $e($telegramGroupHandle) ?>)</a>
      <button type="button" class="link-btn" id="openTermsFooterBtn">Điều khoản sử dụng hợp pháp</button>
      <span>Telegram: <a href="<?= $e($supportTelegram) ?>" target="_blank" rel="noopener noreferrer">@tuandatz168</a></span>
      <span>Hỗ trợ: <a href="mailto:<?= $e($supportGmail) ?>"><?= $e($supportGmail) ?></a></span>
    </div>
  </footer>

  <!-- Floating Telegram Support Button -->
  <a id="telegramSupportFab" class="tele-fab" href="<?= $e($supportTelegram) ?>" target="_blank" rel="noopener noreferrer" aria-label="Hỗ trợ qua Telegram">
    <svg width="21" height="21" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
      <path d="M21.94 4.32c.24-.95-.36-1.32-1.08-1.05L2.76 10.2c-.94.37-.92.9-.16 1.14l4.63 1.44 10.75-6.77c.51-.31.97-.14.59.2L9.86 14.08l-.33 4.86c.48 0 .7-.22.97-.48l2.33-2.26 4.84 3.57c.89.49 1.53.24 1.75-.82l3.18-14.63z"/>
    </svg>
    <span class="tele-label">Hỗ trợ Telegram</span>
  </a>

  <!-- Liquid Glass Back-to-Top Button -->
  <button type="button" id="scrollTopBtn" aria-label="Lên đầu trang" title="Lên đầu trang">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <polyline points="18 15 12 9 6 15"/>
    </svg>
  </button>

  <!-- Mobile Bottom Navigation Bar -->
  <nav class="mobile-bottom-nav" aria-label="Điều hướng di động">
    <a class="mbn-item" href="#getkey">
      <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><circle cx="7.5" cy="15.5" r="5.5"/><path d="M21 2l-9.6 9.6"/><path d="M15.5 7.5l3 3"/></svg>
      <span>Key Free</span>
    </a>
    <a class="mbn-item" href="#buy-key">
      <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
      <span>Mua VIP</span>
    </a>
    <a class="mbn-item" href="#appsShowcaseSection">
      <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>
      <span>Ứng Dụng</span>
    </a>
    <button type="button" class="mbn-item" id="mobileTopupNavBtn">
      <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
      <span>Nạp tiền</span>
    </button>
  </nav>

  <!-- Auth Modal (Login / Register + Legal Terms) -->
  <div id="authModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="authModalTitle">
    <div class="modal">
      <div class="modal-head">
        <h3 class="modal-title" id="authModalTitle">Tài khoản thành viên</h3>
        <button type="button" class="modal-close" data-close-modal="authModal" aria-label="Đóng">✕</button>
      </div>
      <div class="seg-tabs">
        <button type="button" class="seg-btn active" id="authTabLogin">Đăng nhập</button>
        <button type="button" class="seg-btn" id="authTabRegister">Đăng ký</button>
      </div>

      <div id="authErrorBox" class="alert alert-danger hidden" style="margin-bottom:12px;"></div>

      <form id="loginForm">
        <div class="field">
          <label for="loginEmail">Email (Gmail)</label>
          <input id="loginEmail" type="email" required placeholder="ban@gmail.com" autocomplete="email">
        </div>
        <div class="field">
          <label for="loginPassword">Mật khẩu</label>
          <input id="loginPassword" type="password" required placeholder="Nhập mật khẩu" autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Đăng nhập</button>
      </form>

      <form id="registerForm" class="hidden">
        <div class="field">
          <label for="regName">Tên hiển thị (tuỳ chọn)</label>
          <input id="regName" type="text" placeholder="Ví dụ: Minh Tuấn" maxlength="60">
        </div>
        <div class="field">
          <label for="regEmail">Email (Gmail) *</label>
          <input id="regEmail" type="email" required placeholder="tenban@gmail.com" autocomplete="email">
        </div>
        <div class="field">
          <label for="regPassword">Mật khẩu (tối thiểu 6 ký tự) *</label>
          <input id="regPassword" type="password" required minlength="6" placeholder="Ít nhất 6 ký tự" autocomplete="new-password">
        </div>
        <label class="check-row" for="regAcceptTerms">
          <input id="regAcceptTerms" type="checkbox" required>
          <span>Tôi đã đọc và đồng ý với <button type="button" class="link-btn" id="openTermsBtn">Điều khoản sử dụng hợp pháp</button> của hệ thống.</span>
        </label>
        <button type="submit" class="btn btn-noel" style="width:100%;">Tạo tài khoản</button>
      </form>
    </div>
  </div>

  <!-- Legal Terms of Service Modal -->
  <div id="termsModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="termsModalTitle">
    <div class="modal modal-wide">
      <div class="modal-head">
        <h3 class="modal-title" id="termsModalTitle">Điều khoản sử dụng hợp pháp</h3>
        <button type="button" class="modal-close" data-close-modal="termsModal" aria-label="Đóng">✕</button>
      </div>
      <div class="terms-body">
        <h4>1. Tài khoản &amp; Bảo mật Gmail</h4>
        <p>Người dùng đăng ký bằng địa chỉ Gmail hợp lệ (<code>@gmail.com</code>) và tự chịu trách nhiệm bảo mật mật khẩu cũng như mọi giao dịch phát sinh trên tài khoản của mình. Hệ thống sử dụng Gmail để định danh tài khoản, hỗ trợ đơn hàng và tra cứu lịch sử Key.</p>
        <h4>2. Quy định sử dụng License Key (1 Key = 1 Thiết bị)</h4>
        <p>Mỗi mã Key chỉ được kích hoạt trên đúng <strong>1 thiết bị duy nhất</strong> tại một thời điểm. Nghiêm cấm hành vi chia sẻ, mua bán lại trái phép, bẻ khoá, giả mạo yêu cầu API hoặc sử dụng phần mềm vào mục đích vi phạm pháp luật.</p>
        <h4>3. Nạp tiền tự động qua SePay</h4>
        <p>Vui lòng chuyển khoản đúng <strong>số tài khoản, số tiền và nội dung chuyển khoản</strong> hiển thị trên mã VietQR. Giao dịch hợp lệ được SePay xác nhận và cộng số dư tự động. Nếu nhập sai nội dung hoặc cần đối soát, liên hệ Gmail hỗ trợ: <strong><?= $e($supportGmail) ?></strong>.</p>
        <h4>4. Cam kết sử dụng hợp pháp</h4>
        <p>Người dùng cam kết tuân thủ quy định pháp luật hiện hành tại Việt Nam, không sử dụng dịch vụ để gây hại, xâm phạm quyền riêng tư hoặc tài sản của bên thứ ba. Tài khoản vi phạm có thể bị tạm khoá để đảm bảo an toàn cộng đồng.</p>
        <h4>5. Quyền riêng tư &amp; Dữ liệu</h4>
        <p>Mật khẩu được băm một chiều (<code>password_hash</code>). Hệ thống không chia sẻ địa chỉ Gmail của bạn cho bên thứ ba và chỉ lưu lịch sử nạp tiền/mua Key để phục vụ tra cứu và hỗ trợ khách hàng.</p>
      </div>
      <div style="display:flex;gap:10px;justify-content:flex-end;flex-wrap:wrap;">
        <button type="button" class="btn" data-close-modal="termsModal">Đóng</button>
        <button type="button" class="btn btn-primary" id="agreeTermsBtn">Tôi đồng ý với điều khoản</button>
      </div>
    </div>
  </div>

  <!-- SePay Automatic Top-up Modal -->
  <div id="topupModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="topupModalTitle">
    <div class="modal">
      <div class="modal-head">
        <h3 class="modal-title" id="topupModalTitle">Nạp tiền tự động qua SePay (VietQR)</h3>
        <button type="button" class="modal-close" data-close-modal="topupModal" aria-label="Đóng">✕</button>
      </div>

      <div id="topupStep1">
        <p style="margin:0 0 12px;font-size:0.84rem;color:var(--fg-muted);">Chọn nhanh số tiền nạp (tối thiểu <strong><?= $e(ks_format_vnd($sepayMinAmount)) ?></strong>). Tiền sẽ cộng tự động sau vài giây.</p>
        <div class="preset-grid">
          <button type="button" class="preset-btn" data-amt="10000">10.000đ</button>
          <button type="button" class="preset-btn" data-amt="20000">20.000đ</button>
          <button type="button" class="preset-btn active" data-amt="50000">50.000đ</button>
          <button type="button" class="preset-btn" data-amt="100000">100.000đ</button>
          <button type="button" class="preset-btn" data-amt="200000">200.000đ</button>
          <button type="button" class="preset-btn" data-amt="500000">500.000đ</button>
        </div>
        <div class="field">
          <label for="topupAmountInput">Hoặc nhập số tiền (VNĐ)</label>
          <input id="topupAmountInput" type="number" min="<?= (int)$sepayMinAmount ?>" max="50000000" step="1000" value="50000">
        </div>
        <div id="topupErrorBox" class="alert alert-danger hidden"></div>
        <?php if (!$sepayBankSet): ?>
          <div class="alert alert-warn">Admin chưa cấu hình số tài khoản ngân hàng SePay. Vui lòng liên hệ hỗ trợ Gmail.</div>
        <?php endif; ?>
        <button type="button" class="btn btn-noel btn-shimmer" id="createTopupBtn" style="width:100%;">Tạo mã QR chuyển khoản</button>
      </div>

      <div id="topupStep2" class="hidden">
        <div id="topupStatusBanner" class="alert alert-warn" style="margin-bottom:10px;">
          <div><strong>Đang chờ chuyển khoản...</strong> Hệ thống tự kiểm tra mỗi 4 giây.</div>
        </div>
        <div class="qr-box">
          <img id="topupQrImg" src="" alt="Mã VietQR SePay">
          <div style="font-size:0.78rem;color:var(--fg-muted);">Quét bằng app Ngân hàng bất kỳ để điền sẵn số tiền &amp; nội dung</div>
        </div>
        <div class="bank-row"><span>Ngân hàng</span><strong id="tpBankName">—</strong></div>
        <div class="bank-row"><span>Số tài khoản</span><span class="mono"><strong id="tpAccNo">—</strong> <button type="button" class="btn btn-sm" style="min-height:28px;padding:0 8px;" data-copy-el="tpAccNo">Copy</button></span></div>
        <div class="bank-row"><span>Chủ tài khoản</span><strong id="tpAccName">—</strong></div>
        <div class="bank-row"><span>Số tiền</span><strong class="mono" style="color:var(--noel-red);" id="tpAmount">—</strong></div>
        <div class="bank-row"><span>Nội dung CK</span><span class="mono"><strong id="tpMemo" style="color:var(--accent);">—</strong> <button type="button" class="btn btn-sm" style="min-height:28px;padding:0 8px;" data-copy-el="tpMemo">Copy</button></span></div>
        <div style="display:flex;gap:8px;margin-top:14px;">
          <button type="button" class="btn" id="topupBackBtn" style="flex:1;">Tạo đơn khác</button>
          <button type="button" class="btn btn-primary" id="topupCheckNowBtn" style="flex:1;">Kiểm tra ngay</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Account Modal (4-Tab User Center: App Purchases, Key Purchases, Top-ups, Profile) -->
  <div id="accountModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="accountModalTitle">
    <div class="modal modal-wide">
      <div class="modal-head">
        <h3 class="modal-title" id="accountModalTitle">Tài khoản của bạn</h3>
        <button type="button" class="modal-close" data-close-modal="accountModal" aria-label="Đóng">✕</button>
      </div>
      <div class="acc-header-card">
        <div class="acc-user-meta">
          <div class="acc-avatar" id="accAvatarCircle">N</div>
          <div style="min-width:0;">
            <div style="font-weight:800;font-size:1rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" id="accDisplayName">—</div>
            <div style="font-size:0.8rem;color:var(--fg-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" id="accEmail">—</div>
            <div style="font-size:0.78rem;color:var(--fg-muted);">Số dư: <strong class="mono" style="color:var(--noel-pine);" id="accBalance">0đ</strong> · <span id="accJoinedText">Thành viên mới</span></div>
          </div>
        </div>
        <button type="button" class="btn btn-noel btn-sm" id="accOpenTopupBtn">+ Nạp tiền SePay</button>
      </div>

      <div class="acc-tabs" role="tablist" aria-label="Mục tài khoản">
        <button type="button" class="acc-tab-btn active" id="accTabApps" data-acc-tab="apps">Lịch sử mua hàng</button>
        <button type="button" class="acc-tab-btn" id="accTabKeys" data-acc-tab="keys">Lịch sử mua Key</button>
        <button type="button" class="acc-tab-btn" id="accTabTopups" data-acc-tab="topups">Nạp tiền</button>
        <button type="button" class="acc-tab-btn" id="accTabProfile" data-acc-tab="profile">Chỉnh Profile</button>
      </div>

      <div id="accPaneApps" class="acc-pane">
        <div style="overflow-x:auto;">
          <table class="mini-table">
            <thead><tr><th>Ứng dụng</th><th>Giá mua</th><th>Thời gian</th><th>Tải xuống</th></tr></thead>
            <tbody id="accAppPurchasesBody"><tr><td colspan="4" style="text-align:center;color:var(--fg-muted);">Chưa mua ứng dụng nào.</td></tr></tbody>
          </table>
        </div>
      </div>

      <div id="accPaneKeys" class="acc-pane hidden">
        <div style="overflow-x:auto;">
          <table class="mini-table">
            <thead><tr><th>Gói</th><th>Mã Key</th><th>Hết hạn</th><th></th></tr></thead>
            <tbody id="accPurchasesBody"><tr><td colspan="4" style="text-align:center;color:var(--fg-muted);">Chưa có giao dịch mua Key nào.</td></tr></tbody>
          </table>
        </div>
      </div>

      <div id="accPaneTopups" class="acc-pane hidden">
        <div style="overflow-x:auto;">
          <table class="mini-table">
            <thead><tr><th>Mã đơn</th><th>Số tiền</th><th>Trạng thái</th><th>Thời gian</th></tr></thead>
            <tbody id="accTopupsBody"><tr><td colspan="4" style="text-align:center;color:var(--fg-muted);">Chưa có đơn nạp tiền nào.</td></tr></tbody>
          </table>
        </div>
      </div>

      <div id="accPaneProfile" class="acc-pane hidden">
        <form id="profileForm">
          <div class="field">
            <label>Màu ảnh đại diện</label>
            <input type="hidden" id="profAvatarColor" value="#0067c0">
            <div class="color-swatches" id="avatarColorSwatches">
              <button type="button" class="color-swatch active" data-avatar-color="#0067c0" style="background:#0067c0;" aria-label="Xanh dương"></button>
              <button type="button" class="color-swatch" data-avatar-color="#c42b1c" style="background:#c42b1c;" aria-label="Đỏ Tết"></button>
              <button type="button" class="color-swatch" data-avatar-color="#0f7b0f" style="background:#0f7b0f;" aria-label="Xanh thông"></button>
              <button type="button" class="color-swatch" data-avatar-color="#7c3aed" style="background:#7c3aed;" aria-label="Tím"></button>
              <button type="button" class="color-swatch" data-avatar-color="#b45309" style="background:#b45309;" aria-label="Vàng cam"></button>
              <button type="button" class="color-swatch" data-avatar-color="#0f766e" style="background:#0f766e;" aria-label="Xanh ngọc"></button>
            </div>
          </div>
          <div class="field">
            <label for="profDisplayName">Tên hiển thị *</label>
            <input id="profDisplayName" type="text" required maxlength="60" placeholder="Nhập tên hiển thị">
          </div>
          <div class="field">
            <label for="profTelegram">Telegram liên hệ (tuỳ chọn)</label>
            <input id="profTelegram" type="text" maxlength="60" placeholder="@username">
          </div>
          <div class="field">
            <label for="profBio">Giới thiệu ngắn (tuỳ chọn)</label>
            <textarea id="profBio" maxlength="200" placeholder="Ví dụ: Thành viên VIP Xuân Đinh Mùi 2027"></textarea>
          </div>
          <div class="profile-divider">Đổi mật khẩu (bỏ trống nếu không đổi)</div>
          <div class="field">
            <label for="profCurPw">Mật khẩu hiện tại</label>
            <input id="profCurPw" type="password" placeholder="Nhập mật khẩu cũ" autocomplete="current-password">
          </div>
          <div class="field">
            <label for="profNewPw">Mật khẩu mới (tối thiểu 6 ký tự)</label>
            <input id="profNewPw" type="password" minlength="6" placeholder="Nhập mật khẩu mới" autocomplete="new-password">
          </div>
          <div id="profileErrorBox" class="alert alert-danger hidden" style="margin-bottom:12px;"></div>
          <button type="submit" class="btn btn-primary" id="saveProfileBtn" style="width:100%;">Lưu thay đổi Profile</button>
        </form>
      </div>
    </div>
  </div>

  <!-- App Detail Modal -->
  <div id="appDetailModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="appModalTitle">
    <div class="modal modal-wide">
      <div class="modal-head">
        <h3 class="modal-title" id="appModalTitle">Chi tiết ứng dụng</h3>
        <button type="button" class="modal-close" data-close-modal="appDetailModal" aria-label="Đóng">✕</button>
      </div>
      <div id="appModalImageWrap" style="border-radius:14px;overflow:hidden;aspect-ratio:16/9;background:#e2e8f0;margin-bottom:14px;"></div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px;">
        <span class="pill pill-ok" id="appModalBadge">Dùng chung Key</span>
        <span class="pill" style="background:var(--accent-soft);color:var(--accent);" id="appModalPlatform">iOS</span>
        <span class="pill mono" style="background:#f1f5f9;color:#334155;" id="appModalVersion">v1.0</span>
        <span class="pill mono hidden" style="background:var(--noel-red-soft);color:var(--noel-red);" id="appModalPrice">0đ</span>
      </div>
      <p id="appModalDesc" style="margin:0 0 18px;font-size:0.9rem;color:#364152;white-space:pre-line;"></p>
      <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <button type="button" id="appModalBuyBtn" class="btn btn-noel btn-shimmer hidden" style="flex:1;">Mua ngay</button>
        <a id="appModalDownloadBtn" href="#" target="_blank" rel="noopener noreferrer" class="btn btn-primary" style="flex:1;">Tải xuống ứng dụng</a>
        <a id="appModalGetKeyBtn" href="#getkey" class="btn btn-subtle" style="flex:1;">Lấy Key dùng chung</a>
      </div>
    </div>
  </div>

  <!-- Tết 2027 Floating Announcement Modal -->
  <div id="noelNoticeModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="noelNoticeTitle">
    <div class="modal noel-notice-modal">
      <div class="noel-notice-head">
        <div class="noel-mini-lights" aria-hidden="true">
          <span class="bulb r"></span><span class="bulb y"></span><span class="bulb g"></span><span class="bulb b"></span>
          <span class="bulb r"></span><span class="bulb y"></span><span class="bulb g"></span><span class="bulb b"></span>
        </div>
        <button type="button" class="noel-notice-close" data-close-modal="noelNoticeModal" aria-label="Đóng thông báo">✕</button>
        <div class="noel-notice-badge-icon" aria-hidden="true">
          <svg class="tet-blossom" viewBox="0 0 32 32" fill="none">
            <g transform="translate(16 16)">
              <ellipse cx="0" cy="-8" rx="5.2" ry="6.8" fill="#fde047" stroke="#f59e0b" stroke-width="0.9"/>
              <ellipse cx="0" cy="-8" rx="5.2" ry="6.8" fill="#fde047" stroke="#f59e0b" stroke-width="0.9" transform="rotate(72)"/>
              <ellipse cx="0" cy="-8" rx="5.2" ry="6.8" fill="#fde047" stroke="#f59e0b" stroke-width="0.9" transform="rotate(144)"/>
              <ellipse cx="0" cy="-8" rx="5.2" ry="6.8" fill="#fde047" stroke="#f59e0b" stroke-width="0.9" transform="rotate(216)"/>
              <ellipse cx="0" cy="-8" rx="5.2" ry="6.8" fill="#fde047" stroke="#f59e0b" stroke-width="0.9" transform="rotate(288)"/>
              <circle cx="0" cy="0" r="3.6" fill="#dc2626"/>
              <circle cx="0" cy="0" r="1.5" fill="#fef08a"/>
            </g>
          </svg>
          <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
          </svg>
        </div>
        <div class="noel-notice-kicker">
          <svg width="13" height="13" viewBox="0 0 32 32" fill="none" aria-hidden="true">
            <g transform="translate(16 16)">
              <ellipse cx="0" cy="-7.5" rx="4.6" ry="6" fill="#fde047"/>
              <ellipse cx="0" cy="-7.5" rx="4.6" ry="6" fill="#fde047" transform="rotate(72)"/>
              <ellipse cx="0" cy="-7.5" rx="4.6" ry="6" fill="#fde047" transform="rotate(144)"/>
              <ellipse cx="0" cy="-7.5" rx="4.6" ry="6" fill="#fde047" transform="rotate(216)"/>
              <ellipse cx="0" cy="-7.5" rx="4.6" ry="6" fill="#fde047" transform="rotate(288)"/>
              <circle cx="0" cy="0" r="3.2" fill="#dc2626"/>
            </g>
          </svg>
          Chúc Mừng Năm Mới 2027 · Đinh Mùi
        </div>
        <h3 class="noel-notice-title" id="noelNoticeTitle"><?= $e($noelNoticeTitle) ?></h3>
      </div>
      <div class="noel-notice-body">
        <p class="noel-notice-text"><?= $e($noelNoticeBody) ?></p>
        <div class="noel-notice-tele-card">
          <div class="noel-notice-tele-label">Lì Xì Khai Xuân 2027 · Miễn phí</div>
          <div class="noel-notice-tele-name">Nhóm Telegram Share Đồ Free (<?= $e($telegramGroupHandle) ?>)</div>
          <a id="noelNoticeTeleBtn" class="btn noel-notice-tele-btn btn-shimmer" href="<?= $e($telegramGroupUrl) ?>" target="_blank" rel="noopener noreferrer">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
              <path d="M21.94 4.32c.24-.95-.36-1.32-1.08-1.05L2.76 10.2c-.94.37-.92.9-.16 1.14l4.63 1.44 10.75-6.77c.51-.31.97-.14.59.2L9.86 14.08l-.33 4.86c.48 0 .7-.22.97-.48l2.33-2.26 4.84 3.57c.89.49 1.53.24 1.75-.82l3.18-14.63z"/>
            </svg>
            Vào Nhóm Share Đồ Free Ngay
          </a>
        </div>
      </div>
      <div class="noel-notice-foot">
        <button type="button" class="btn btn-sm" id="muteNoelNoticeBtn">Ẩn trong 2 giờ</button>
        <button type="button" class="btn btn-primary btn-sm" data-close-modal="noelNoticeModal">Đóng thông báo</button>
      </div>
    </div>
  </div>

  <div id="toast" class="hidden" role="status" aria-live="polite"></div>

  <script>
    (() => {
      const $ = (id) => document.getElementById(id);
      let APPS = <?= json_encode($appsList, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
      let activeDetailAppId = null;
      const NOEL_NOTICE_ENABLED = <?= $noelNoticeEnabled ? 'true' : 'false' ?>;
      let CURRENT_USER = <?= json_encode($currentUser, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
      let ACTIVE_KEY = <?= json_encode($activeKey, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
      let userToken = localStorage.getItem('ks_user_token') || '';
      let toastTimer = null;
      let topupPollTimer = null;
      let activeOrderCode = '';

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

      async function copyText(str, okMsg = 'Đã copy!') {
        try {
          await navigator.clipboard.writeText(str);
          toast(okMsg);
        } catch {
          const ta = document.createElement('textarea');
          ta.value = str; document.body.appendChild(ta); ta.select();
          document.execCommand('copy'); document.body.removeChild(ta);
          toast(okMsg);
        }
      }

      async function apiFetch(action, opts = {}) {
        const headers = { 'Content-Type': 'application/json', ...(opts.headers || {}) };
        if (userToken) headers['X-User-Token'] = userToken;
        const r = await fetch(`api.php?action=${encodeURIComponent(action)}${opts.query || ''}`, {
          method: opts.method || 'GET',
          headers,
          body: opts.body ? JSON.stringify(opts.body) : undefined,
        });
        const data = await r.json().catch(() => ({ ok: false, error: 'Phản hồi máy chủ không hợp lệ.' }));
        return { status: r.status, data };
      }

      let modalScrollY = 0;
      let bodyLocked = false;
      function syncVisualViewport() {
        const anyOpen = !!document.querySelector('.modal-backdrop:not(.hidden)');
        if (anyOpen && window.visualViewport) {
          const vvh = Math.round(window.visualViewport.height);
          const vvt = Math.max(0, Math.round(window.visualViewport.offsetTop));
          document.documentElement.style.setProperty('--vvh', vvh + 'px');
          document.documentElement.style.setProperty('--vvt', vvt + 'px');
          document.body.classList.toggle('kb-open', (window.innerHeight - window.visualViewport.height) > 100);
        } else {
          document.documentElement.style.setProperty('--vvh', '100dvh');
          document.documentElement.style.setProperty('--vvt', '0px');
          document.body.classList.remove('kb-open');
        }
      }
      function syncBodyModalLock() {
        const anyOpen = !!document.querySelector('.modal-backdrop:not(.hidden)');
        if (anyOpen && !bodyLocked) {
          modalScrollY = window.scrollY || document.documentElement.scrollTop || 0;
          document.body.style.top = -modalScrollY + 'px';
          document.body.classList.add('modal-open');
          bodyLocked = true;
        } else if (!anyOpen && bodyLocked) {
          document.body.classList.remove('modal-open');
          document.body.style.top = '';
          bodyLocked = false;
          const prevBeh = document.documentElement.style.scrollBehavior;
          document.documentElement.style.scrollBehavior = 'auto';
          window.scrollTo(0, modalScrollY);
          document.documentElement.style.scrollBehavior = prevBeh;
        }
      }
      if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', syncVisualViewport);
        window.visualViewport.addEventListener('scroll', syncVisualViewport);
      }
      function openModal(id) {
        const el = $(id);
        if (!el) return;
        el.classList.remove('hidden');
        const inner = el.querySelector('.modal');
        if (inner) inner.scrollTop = 0;
        syncBodyModalLock();
        syncVisualViewport();
      }
      function closeModal(id) {
        const el = $(id);
        if (!el) return;
        const active = document.activeElement;
        if (active && (el.contains(active) || ['INPUT', 'TEXTAREA', 'SELECT'].includes(active.tagName))) {
          if (typeof active.blur === 'function') active.blur();
        }
        el.classList.add('hidden');
        if (id === 'topupModal') stopTopupPolling();
        syncBodyModalLock();
        syncVisualViewport();
      }
      document.querySelectorAll('[data-close-modal]').forEach((b) => {
        b.addEventListener('click', () => closeModal(b.getAttribute('data-close-modal')));
      });
      document.querySelectorAll('.modal-backdrop').forEach((bd) => {
        bd.addEventListener('click', (e) => { if (e.target === bd) closeModal(bd.id); });
        bd.addEventListener('focusin', (e) => {
          if (window.innerWidth > 859) return;
          const target = e.target;
          if (!target || !['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)) return;
          const modal = bd.querySelector('.modal');
          if (!modal) return;
          setTimeout(() => {
            syncVisualViewport();
            const field = target.closest('.field') || target;
            const mRect = modal.getBoundingClientRect();
            const fRect = field.getBoundingClientRect();
            const pad = 16;
            if (fRect.bottom > mRect.bottom - pad) {
              modal.scrollTop += (fRect.bottom - (mRect.bottom - pad));
            } else if (fRect.top < mRect.top + pad) {
              modal.scrollTop -= ((mRect.top + pad) - fRect.top);
            }
          }, 180);
        });
      });
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') document.querySelectorAll('.modal-backdrop:not(.hidden)').forEach((m) => closeModal(m.id));
      });
      document.querySelectorAll('[data-copy-el]').forEach((b) => {
        b.addEventListener('click', () => copyText($(b.getAttribute('data-copy-el')).textContent.trim(), 'Đã copy!'));
      });

      function formatVnd(n) { return Number(n || 0).toLocaleString('vi-VN') + 'đ'; }
      function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
      }

      // Sync Nav User UI
      function renderNavUser() {
        if (CURRENT_USER) {
          $('navGuest').classList.add('hidden');
          $('navUser').classList.remove('hidden');
          $('navBalanceText').textContent = CURRENT_USER.balance_vnd || formatVnd(CURRENT_USER.balance);
          $('navUserName').textContent = CURRENT_USER.display_name || CURRENT_USER.email.split('@')[0];
        } else {
          $('navGuest').classList.remove('hidden');
          $('navUser').classList.add('hidden');
        }
      }
      renderNavUser();

      // Celebration Confetti
      const cCanvas = $('confettiCanvas');
      const cctx = cCanvas.getContext('2d');
      let confettiParticles = [];
      let confettiRaf = null;
      function fireConfetti() {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        cCanvas.width = window.innerWidth; cCanvas.height = window.innerHeight;
        const colors = ['#dc2626', '#f59e0b', '#fde047', '#f472b6', '#fb923c', '#ffffff'];
        for (let i = 0; i < 85; i++) {
          confettiParticles.push({
            x: cCanvas.width * 0.5 + (Math.random() - 0.5) * 180,
            y: cCanvas.height * 0.35,
            vx: (Math.random() - 0.5) * 11,
            vy: -Math.random() * 10 - 3,
            size: 4 + Math.random() * 5,
            rot: Math.random() * Math.PI * 2,
            vr: (Math.random() - 0.5) * 0.25,
            color: colors[i % colors.length],
            life: 1,
          });
        }
        if (!confettiRaf) tickConfetti();
      }
      function spawnSparkles(originEl) {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !originEl) return;
        cCanvas.width = window.innerWidth; cCanvas.height = window.innerHeight;
        const r = originEl.getBoundingClientRect();
        const ox = r.left + r.width * 0.5;
        const oy = r.top + r.height * 0.5;
        const colors = ['#fde047', '#f59e0b', '#dc2626', '#f472b6', '#fb923c'];
        for (let i = 0; i < 16; i++) {
          const ang = (Math.PI * 2 * i) / 16 + (Math.random() - 0.5) * 0.3;
          const spd = 2.8 + Math.random() * 4.2;
          confettiParticles.push({
            x: ox, y: oy,
            vx: Math.cos(ang) * spd,
            vy: Math.sin(ang) * spd - 2.2,
            size: 3.5 + Math.random() * 3.5,
            rot: Math.random() * Math.PI * 2,
            vr: (Math.random() - 0.5) * 0.3,
            color: colors[i % colors.length],
            life: 0.9,
          });
        }
        if (!confettiRaf) tickConfetti();
      }
      function flashKeyDisplay(elId) {
        const el = $(elId);
        if (!el) return;
        el.classList.remove('copied-flash');
        void el.offsetWidth;
        el.classList.add('copied-flash');
      }
      function tickConfetti() {
        cctx.clearRect(0, 0, cCanvas.width, cCanvas.height);
        confettiParticles = confettiParticles.filter((p) => p.life > 0.02);
        for (const p of confettiParticles) {
          p.x += p.vx; p.y += p.vy; p.vy += 0.26; p.rot += p.vr; p.life -= 0.011;
          cctx.save();
          cctx.translate(p.x, p.y); cctx.rotate(p.rot);
          cctx.globalAlpha = p.life; cctx.fillStyle = p.color;
          cctx.fillRect(-p.size / 2, -p.size / 2, p.size, p.size * 0.6);
          cctx.restore();
        }
        if (confettiParticles.length > 0) confettiRaf = requestAnimationFrame(tickConfetti);
        else { confettiRaf = null; cctx.clearRect(0, 0, cCanvas.width, cCanvas.height); }
      }

      // Live Countdown for Free Key
      if (ACTIVE_KEY && ACTIVE_KEY.remaining_seconds > 0) {
        const startMs = Date.now();
        const initRem = ACTIVE_KEY.remaining_seconds;
        setInterval(() => {
          const left = Math.max(0, initRem - Math.floor((Date.now() - startMs) / 1000));
          const h = Math.floor(left / 3600), m = Math.floor((left % 3600) / 60), s = left % 60;
          $('keyCountdownText').textContent = left > 0 ? `${h} giờ ${m} phút ${s} giây` : 'Đã hết hạn';
        }, 1000);
        if (new URLSearchParams(location.search).get('step') === 'verify') fireConfetti();
      }

      $('copyKeyBtn')?.addEventListener('click', (e) => {
        copyText($('issuedKeyText').textContent.trim(), 'Đã copy Key Free!');
        flashKeyDisplay('issuedKeyText');
        spawnSparkles(e.currentTarget);
      });
      $('copyBoughtKeyBtn')?.addEventListener('click', (e) => {
        copyText($('boughtKeyText').textContent.trim(), 'Đã copy Key VIP!');
        flashKeyDisplay('boughtKeyText');
        spawnSparkles(e.currentTarget);
      });

      // Start GetKey Free via Link4m
      $('getKeyBtn')?.addEventListener('click', async () => {
        const btn = $('getKeyBtn');
        const st = $('getKeyStatus');
        st.textContent = '';
        btn.disabled = true;
        try {
          const { data } = await apiFetch('start_getkey', { method: 'POST', body: {} });
          if (!data.ok) { st.textContent = data.error || 'Không thể tạo link.'; return; }
          if (data.already_has_key && data.key) {
            $('issuedKeyText').textContent = data.key.key_code;
            $('keyExpireVn').textContent = data.key.expires_vn;
            $('keyCountdownText').textContent = data.key.remaining_human;
            $('keyResultCard').classList.remove('hidden');
            toast('Bạn đang có Key Free còn hạn!');
            return;
          }
          if (data.short_url) { location.href = data.short_url; }
        } catch {
          st.textContent = 'Lỗi kết nối máy chủ.';
        } finally {
          btn.disabled = false;
        }
      });

      // Auth Modal Logic
      function switchAuthTab(mode) {
        const isLogin = mode === 'login';
        $('authTabLogin').classList.toggle('active', isLogin);
        $('authTabRegister').classList.toggle('active', !isLogin);
        $('loginForm').classList.toggle('hidden', !isLogin);
        $('registerForm').classList.toggle('hidden', isLogin);
        $('authErrorBox').classList.add('hidden');
      }
      $('authTabLogin').addEventListener('click', () => switchAuthTab('login'));
      $('authTabRegister').addEventListener('click', () => switchAuthTab('register'));
      $('openLoginBtn').addEventListener('click', () => { switchAuthTab('login'); openModal('authModal'); });
      $('openRegisterBtn').addEventListener('click', () => { switchAuthTab('register'); openModal('authModal'); });
      $('openTermsBtn').addEventListener('click', () => openModal('termsModal'));
      $('openTermsFooterBtn').addEventListener('click', () => openModal('termsModal'));
      $('agreeTermsBtn').addEventListener('click', () => {
        $('regAcceptTerms').checked = true;
        closeModal('termsModal');
        toast('Đã xác nhận đồng ý điều khoản.');
      });

      $('loginForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        if (document.activeElement && typeof document.activeElement.blur === 'function') document.activeElement.blur();
        $('authErrorBox').classList.add('hidden');
        const { data } = await apiFetch('user_login', {
          method: 'POST',
          body: { email: $('loginEmail').value.trim(), password: $('loginPassword').value },
        });
        if (!data.ok) {
          $('authErrorBox').textContent = data.error || 'Đăng nhập thất bại.';
          $('authErrorBox').classList.remove('hidden');
          return;
        }
        userToken = data.token || '';
        localStorage.setItem('ks_user_token', userToken);
        CURRENT_USER = data.user;
        renderNavUser();
        closeModal('authModal');
        syncAppsOwnership();
        toast('Đăng nhập thành công!');
      });

      $('registerForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        if (document.activeElement && typeof document.activeElement.blur === 'function') document.activeElement.blur();
        $('authErrorBox').classList.add('hidden');
        if (!$('regAcceptTerms').checked) {
          $('authErrorBox').textContent = 'Vui lòng tick đồng ý Điều khoản sử dụng hợp pháp.';
          $('authErrorBox').classList.remove('hidden');
          return;
        }
        const { data } = await apiFetch('user_register', {
          method: 'POST',
          body: {
            display_name: $('regName').value.trim(),
            email: $('regEmail').value.trim(),
            password: $('regPassword').value,
            accept_terms: true,
          },
        });
        if (!data.ok) {
          $('authErrorBox').textContent = data.error || 'Đăng ký thất bại.';
          $('authErrorBox').classList.remove('hidden');
          return;
        }
        userToken = data.token || '';
        localStorage.setItem('ks_user_token', userToken);
        CURRENT_USER = data.user;
        renderNavUser();
        closeModal('authModal');
        syncAppsOwnership();
        fireConfetti();
        toast('Tạo tài khoản thành công!');
      });

      $('navLogoutBtn').addEventListener('click', async () => {
        await apiFetch('user_logout', { method: 'POST', body: {} });
        userToken = ''; localStorage.removeItem('ks_user_token');
        CURRENT_USER = null;
        renderNavUser();
        syncAppsOwnership();
        toast('Đã đăng xuất.');
      });

      // Hydrate session from token/cookie on load
      (async () => {
        const { data } = await apiFetch('user_me');
        if (data.ok && data.authenticated && data.user) {
          CURRENT_USER = data.user;
          renderNavUser();
          syncAppsOwnership();
        }
      })();

      // Account Center Tabs & Profile Helpers
      function switchAccountTab(tabKey) {
        const map = { apps: 'accPaneApps', keys: 'accPaneKeys', topups: 'accPaneTopups', profile: 'accPaneProfile' };
        document.querySelectorAll('.acc-tab-btn[data-acc-tab]').forEach((b) => {
          b.classList.toggle('active', b.getAttribute('data-acc-tab') === tabKey);
        });
        Object.entries(map).forEach(([k, id]) => {
          $(id)?.classList.toggle('hidden', k !== tabKey);
        });
      }
      document.querySelectorAll('.acc-tab-btn[data-acc-tab]').forEach((b) => {
        b.addEventListener('click', () => switchAccountTab(b.getAttribute('data-acc-tab')));
      });

      function setAvatarColorUI(hex) {
        const color = hex || '#0067c0';
        $('profAvatarColor').value = color;
        $('accAvatarCircle').style.background = color;
        document.querySelectorAll('#avatarColorSwatches .color-swatch').forEach((s) => {
          s.classList.toggle('active', s.getAttribute('data-avatar-color') === color);
        });
      }
      document.querySelectorAll('#avatarColorSwatches .color-swatch').forEach((s) => {
        s.addEventListener('click', () => setAvatarColorUI(s.getAttribute('data-avatar-color')));
      });

      function fillAccountHeader(user) {
        const name = user.display_name || (user.email || '').split('@')[0] || 'U';
        $('accDisplayName').textContent = name;
        $('accEmail').textContent = user.email || '—';
        $('accBalance').textContent = user.balance_vnd || formatVnd(user.balance);
        $('accJoinedText').textContent = user.created_vn ? ('Tham gia: ' + user.created_vn) : 'Thành viên';
        $('accAvatarCircle').textContent = name.trim().charAt(0).toUpperCase() || 'U';
        setAvatarColorUI(user.avatar_color || '#0067c0');
        $('profDisplayName').value = user.display_name || '';
        $('profTelegram').value = user.telegram_handle || '';
        $('profBio').value = user.bio || '';
      }

      // Account Modal
      async function openAccountModal(initialTab = 'apps') {
        if (!CURRENT_USER) { switchAuthTab('login'); openModal('authModal'); return; }
        switchAccountTab(initialTab);
        openModal('accountModal');
        const { data } = await apiFetch('user_me');
        if (!data.ok || !data.authenticated) return;
        CURRENT_USER = data.user; renderNavUser();
        fillAccountHeader(data.user);

        const apBody = $('accAppPurchasesBody');
        const appList = data.app_purchases || [];
        if (!appList.length) {
          apBody.innerHTML = '<tr><td colspan="4" style="text-align:center;color:var(--fg-muted);">Chưa mua ứng dụng nào.</td></tr>';
        } else {
          apBody.innerHTML = appList.map((ap) => `
            <tr>
              <td><strong>${esc(ap.app_name)}</strong>${ap.version ? `<div style="font-size:0.74rem;color:var(--fg-muted);">${esc(ap.platform)} · v${esc(ap.version)}</div>` : ''}</td>
              <td class="mono">${esc(ap.price_label)}</td>
              <td>${esc(ap.created_vn)}</td>
              <td>${ap.download_url ? `<a class="btn btn-success btn-sm" style="min-height:28px;padding:0 10px;" href="${esc(ap.download_url)}" target="_blank" rel="noopener noreferrer">Tải xuống</a>` : '—'}</td>
            </tr>`).join('');
        }

        const pBody = $('accPurchasesBody');
        if (!data.purchases || data.purchases.length === 0) {
          pBody.innerHTML = '<tr><td colspan="4" style="text-align:center;color:var(--fg-muted);">Chưa có giao dịch mua Key nào.</td></tr>';
        } else {
          pBody.innerHTML = data.purchases.map((p) => `
            <tr>
              <td>${esc(p.package_name)}</td>
              <td class="mono"><strong>${esc(p.key_code)}</strong></td>
              <td>${esc(p.expires_vn || p.state)}</td>
              <td><button type="button" class="btn btn-sm" style="min-height:28px;padding:0 9px;" data-copy-key="${esc(p.key_code)}">Copy</button></td>
            </tr>`).join('');
          pBody.querySelectorAll('[data-copy-key]').forEach((b) => {
            b.addEventListener('click', () => copyText(b.getAttribute('data-copy-key'), 'Đã copy Key!'));
          });
        }

        const tBody = $('accTopupsBody');
        if (!data.topups || data.topups.length === 0) {
          tBody.innerHTML = '<tr><td colspan="4" style="text-align:center;color:var(--fg-muted);">Chưa có đơn nạp tiền nào.</td></tr>';
        } else {
          tBody.innerHTML = data.topups.map((t) => {
            const cls = t.status === 'paid' ? 'pill-ok' : 'pill-warn';
            const lbl = t.status === 'paid' ? 'Thành công' : 'Chờ CK';
            return `<tr>
              <td class="mono"><strong>${esc(t.order_code)}</strong></td>
              <td class="mono">${esc(formatVnd(t.status === 'paid' ? t.amount_paid : t.amount_expected))}</td>
              <td><span class="pill ${cls}">${lbl}</span></td>
              <td>${esc(t.paid_vn || t.created_vn)}</td>
            </tr>`;
          }).join('');
        }
      }
      $('openAccountBtn').addEventListener('click', () => openAccountModal('apps'));

      $('profileForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        $('profileErrorBox').classList.add('hidden');
        const btn = $('saveProfileBtn');
        btn.disabled = true;
        try {
          const { data } = await apiFetch('user_update_profile', {
            method: 'POST',
            body: {
              display_name: $('profDisplayName').value.trim(),
              telegram_handle: $('profTelegram').value.trim(),
              bio: $('profBio').value.trim(),
              avatar_color: $('profAvatarColor').value,
              current_password: $('profCurPw').value,
              new_password: $('profNewPw').value,
            },
          });
          if (!data.ok) {
            $('profileErrorBox').textContent = data.error || 'Không thể cập nhật Profile.';
            $('profileErrorBox').classList.remove('hidden');
            return;
          }
          if (data.token) {
            userToken = data.token;
            localStorage.setItem('ks_user_token', userToken);
          }
          CURRENT_USER = data.user;
          renderNavUser();
          fillAccountHeader(data.user);
          $('profCurPw').value = '';
          $('profNewPw').value = '';
          toast('Đã lưu thông tin Profile!');
        } finally {
          btn.disabled = false;
        }
      });

      // SePay Top-up Flow
      function stopTopupPolling() {
        if (topupPollTimer) { clearInterval(topupPollTimer); topupPollTimer = null; }
      }
      function openTopupModal(prefillAmount = 50000) {
        if (!CURRENT_USER) {
          toast('Vui lòng đăng nhập tài khoản trước khi nạp tiền!', true);
          switchAuthTab('login'); openModal('authModal'); return;
        }
        stopTopupPolling();
        $('topupStep1').classList.remove('hidden');
        $('topupStep2').classList.add('hidden');
        $('topupErrorBox').classList.add('hidden');
        $('topupAmountInput').value = prefillAmount;
        openModal('topupModal');
      }
      $('openTopupTopBtn').addEventListener('click', () => openTopupModal());
      $('heroTopupBtn').addEventListener('click', () => openTopupModal());
      $('sectionTopupBtn').addEventListener('click', () => openTopupModal());
      $('mobileTopupNavBtn')?.addEventListener('click', () => openTopupModal());
      $('accOpenTopupBtn').addEventListener('click', () => { closeModal('accountModal'); openTopupModal(); });

      document.querySelectorAll('.preset-btn').forEach((b) => {
        b.addEventListener('click', () => {
          document.querySelectorAll('.preset-btn').forEach((x) => x.classList.remove('active'));
          b.classList.add('active');
          $('topupAmountInput').value = b.getAttribute('data-amt');
        });
      });

      async function checkTopupStatus(manual = false) {
        if (!activeOrderCode) return;
        const { data } = await apiFetch('check_topup', { query: `&order_code=${encodeURIComponent(activeOrderCode)}` });
        if (!data.ok) return;
        if (CURRENT_USER) { CURRENT_USER.balance = data.balance; CURRENT_USER.balance_vnd = data.balance_vnd; renderNavUser(); }
        if (data.order && data.order.status === 'paid') {
          stopTopupPolling();
          const b = $('topupStatusBanner');
          b.className = 'alert alert-success';
          b.innerHTML = `<div><strong>Đã nhận ${esc(formatVnd(data.order.amount_paid))}!</strong> Số dư mới: <strong>${esc(data.balance_vnd)}</strong>.</div>`;
          fireConfetti();
          toast('Nạp tiền SePay thành công! +' + formatVnd(data.order.amount_paid));
        } else if (manual) {
          toast('Chưa nhận được chuyển khoản. Vui lòng thử lại sau vài giây.', true);
        }
      }

      $('createTopupBtn').addEventListener('click', async () => {
        $('topupErrorBox').classList.add('hidden');
        const amt = parseInt($('topupAmountInput').value, 10) || 0;
        const btn = $('createTopupBtn');
        btn.disabled = true;
        try {
          const { data } = await apiFetch('create_topup', { method: 'POST', body: { amount: amt } });
          if (!data.ok) {
            $('topupErrorBox').textContent = data.error || 'Không tạo được đơn nạp tiền.';
            $('topupErrorBox').classList.remove('hidden');
            return;
          }
          activeOrderCode = data.order.order_code;
          $('topupQrImg').src = data.bank.qr_url;
          $('tpBankName').textContent = data.bank.bank_code;
          $('tpAccNo').textContent = data.bank.account_number;
          $('tpAccName').textContent = data.bank.account_name || 'Chưa cập nhật';
          $('tpAmount').textContent = data.bank.amount_label;
          $('tpMemo').textContent = data.bank.order_code;
          $('topupStatusBanner').className = 'alert alert-warn';
          $('topupStatusBanner').innerHTML = '<div><strong>Đang chờ chuyển khoản...</strong> Hệ thống tự kiểm tra mỗi 4 giây.</div>';
          $('topupStep1').classList.add('hidden');
          $('topupStep2').classList.remove('hidden');
          stopTopupPolling();
          topupPollTimer = setInterval(() => checkTopupStatus(false), 4000);
        } finally {
          btn.disabled = false;
        }
      });
      $('topupBackBtn').addEventListener('click', () => {
        stopTopupPolling();
        $('topupStep2').classList.add('hidden');
        $('topupStep1').classList.remove('hidden');
      });
      $('topupCheckNowBtn').addEventListener('click', () => checkTopupStatus(true));

      // Buy VIP Key Packages
      document.querySelectorAll('.buy-pkg-btn').forEach((btn) => {
        btn.addEventListener('click', async () => {
          const pkgId = parseInt(btn.getAttribute('data-pkg-id'), 10);
          const pkgName = btn.getAttribute('data-pkg-name');
          const pkgPrice = parseInt(btn.getAttribute('data-pkg-price'), 10);
          if (!CURRENT_USER) {
            toast('Vui lòng đăng nhập tài khoản để mua Key VIP!', true);
            switchAuthTab('login'); openModal('authModal'); return;
          }
          if (!confirm(`Xác nhận mua "${pkgName}" với giá ${formatVnd(pkgPrice)}?`)) return;
          btn.disabled = true;
          try {
            const { data } = await apiFetch('buy_key', { method: 'POST', body: { package_id: pkgId } });
            if (!data.ok) {
              toast(data.error || 'Mua Key thất bại.', true);
              if (data.code === 'insufficient_balance') {
                openTopupModal(Math.max(10000, Math.ceil((data.shortfall || 10000) / 1000) * 1000));
              }
              return;
            }
            CURRENT_USER.balance = data.balance; CURRENT_USER.balance_vnd = data.balance_vnd; renderNavUser();
            $('boughtKeyText').textContent = data.key.key_code;
            $('boughtPkgName').textContent = data.purchase.package_name;
            $('boughtKeyExpire').textContent = data.key.expires_vn;
            $('boughtKeyCard').classList.remove('hidden');
            $('boughtKeyCard').scrollIntoView({ behavior: 'smooth', block: 'center' });
            fireConfetti();
            toast('Mua Key VIP thành công!');
          } finally {
            btn.disabled = false;
          }
        });
      });

      // Apps Grid Rendering, Buy-to-Unlock Flow & App Detail Modal
      function bindAppCardEvents(root = document) {
        root.querySelectorAll('[data-open-app]').forEach((el) => {
          el.addEventListener('click', () => openAppDetail(el.getAttribute('data-open-app')));
          el.addEventListener('keydown', (e) => { if (e.key === 'Enter') openAppDetail(el.getAttribute('data-open-app')); });
        });
        root.querySelectorAll('[data-buy-app]').forEach((btn) => {
          btn.addEventListener('click', () => handleBuyApp(Number(btn.getAttribute('data-buy-app')), btn));
        });
      }

      let activeAppFilter = 'all';
      document.querySelectorAll('#appModeFilter [data-app-filter]').forEach((pill) => {
        pill.addEventListener('click', () => {
          activeAppFilter = pill.getAttribute('data-app-filter') || 'all';
          document.querySelectorAll('#appModeFilter [data-app-filter]').forEach((p) => {
            const on = p === pill;
            p.classList.toggle('active', on);
            p.setAttribute('aria-selected', on ? 'true' : 'false');
          });
          renderAppsGrid();
        });
      });

      function renderAppsGrid() {
        const grid = $('appsShowcaseGrid');
        if (!grid) return;
        const filtered = APPS.filter((app) => {
          if (activeAppFilter === 'all') return true;
          const mode = app.app_mode === 'buy' ? 'buy' : 'key';
          return mode === activeAppFilter;
        });
        if (!filtered.length) {
          grid.innerHTML = `<div style="grid-column:1/-1;text-align:center;padding:30px;color:var(--fg-muted);">${APPS.length ? 'Không có ứng dụng nào thuộc mục lọc này.' : 'Hiện chưa có ứng dụng nào được đăng tải.'}</div>`;
          return;
        }
        grid.innerHTML = filtered.map((app, idx) => {
          const isBuy = app.app_mode === 'buy';
          const isOwned = !!app.is_owned;
          const badge = isBuy ? (isOwned ? 'Đã mở khoá' : (app.badge || 'Mua mở khoá')) : (app.badge || 'Dùng chung Key');
          const priceLabel = app.price_label || formatVnd(app.price_vnd || 0);
          let actionsHtml = '';
          if (isBuy) {
            if (isOwned && app.download_url) {
              actionsHtml = `<a class="btn btn-success btn-sm" href="${esc(app.download_url)}" target="_blank" rel="noopener noreferrer">Tải xuống ngay (Đã mua)</a>`;
            } else if (isOwned) {
              actionsHtml = `<button type="button" class="btn btn-success btn-sm" data-open-app="${app.id}">Đã sở hữu</button>`;
            } else {
              actionsHtml = `<button type="button" class="btn btn-noel btn-shimmer btn-sm buy-app-btn" data-buy-app="${app.id}">Mua ngay · ${esc(priceLabel)}</button>`;
            }
          } else {
            actionsHtml = (app.download_url
              ? `<a class="btn btn-primary btn-sm" href="${esc(app.download_url)}" target="_blank" rel="noopener noreferrer">Tải xuống</a>`
              : `<button type="button" class="btn btn-sm" data-open-app="${app.id}">Xem chi tiết</button>`)
              + `<a class="btn btn-subtle btn-sm" href="${esc(app.getkey_url || '#getkey')}">Lấy Key</a>`;
          }
          return `<article class="app-card is-visible" data-app-id="${app.id}" data-app-mode="${isBuy ? 'buy' : 'key'}" data-reveal style="--rev-delay:${Math.min(idx * 45, 270)}ms">
            <div class="app-frame" role="button" tabindex="0" data-open-app="${app.id}">
              ${app.image_url
                ? `<img src="${esc(app.image_url)}" alt="${esc(app.name)}" loading="lazy">`
                : `<div class="app-fallback"><svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="5" y="2" width="14" height="20" rx="2.5"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg></div>`}
              <span class="app-badge">${esc(badge)}</span>
              <span class="app-ver">v${esc(app.version || '1.0')}</span>
            </div>
            <div class="app-body">
              <h3 class="app-title" data-open-app="${app.id}">${esc(app.name)}</h3>
              <p class="app-sub">${esc(app.subtitle || app.platform)}</p>
              ${isBuy ? `<div class="app-price-pill ${isOwned ? 'owned' : ''}">${isOwned ? 'Đã sở hữu · Tải vĩnh viễn' : esc(priceLabel)}</div>` : ''}
              <div class="app-actions">${actionsHtml}</div>
            </div>
          </article>`;
        }).join('');
        bindAppCardEvents(grid);
        if (typeof bindCardEffects === 'function') bindCardEffects(grid);
      }

      async function syncAppsOwnership() {
        const { data } = await apiFetch('apps');
        if (data.ok && Array.isArray(data.apps)) {
          APPS = data.apps;
          renderAppsGrid();
          if (activeDetailAppId && !$('appDetailModal').classList.contains('hidden')) {
            openAppDetail(activeDetailAppId);
          }
        }
      }

      async function handleBuyApp(appId, triggerBtn = null) {
        const app = APPS.find((a) => Number(a.id) === Number(appId));
        if (!app) return;
        if (!CURRENT_USER) {
          toast('Vui lòng đăng nhập tài khoản để mua ứng dụng!', true);
          switchAuthTab('login'); openModal('authModal'); return;
        }
        const priceLabel = app.price_label || formatVnd(app.price_vnd || 0);
        if (!confirm(`Xác nhận mua "${app.name}" với giá ${priceLabel}? (Mở khoá tải xuống vĩnh viễn)`)) return;
        if (triggerBtn) triggerBtn.disabled = true;
        try {
          const { data } = await apiFetch('buy_app', { method: 'POST', body: { app_id: appId } });
          if (!data.ok) {
            toast(data.error || 'Mua ứng dụng thất bại.', true);
            if (data.code === 'insufficient_balance') {
              openTopupModal(Math.max(10000, Math.ceil((data.shortfall || 10000) / 1000) * 1000));
            }
            return;
          }
          CURRENT_USER.balance = data.balance;
          CURRENT_USER.balance_vnd = data.balance_vnd;
          renderNavUser();
          app.is_owned = true;
          app.download_unlocked = true;
          app.download_url = data.download_url || app.download_url || '';
          renderAppsGrid();
          if (activeDetailAppId === Number(appId) && !$('appDetailModal').classList.contains('hidden')) {
            openAppDetail(appId);
          }
          fireConfetti();
          toast(data.already_owned ? 'Bạn đã sở hữu ứng dụng này! Đã mở khoá tải xuống.' : 'Mua thành công! Đã mở khoá tải xuống.');
        } finally {
          if (triggerBtn) triggerBtn.disabled = false;
        }
      }

      function openAppDetail(id) {
        const app = APPS.find((a) => Number(a.id) === Number(id));
        if (!app) return;
        activeDetailAppId = Number(app.id);
        const isBuy = app.app_mode === 'buy';
        const isOwned = !!app.is_owned;
        const priceLabel = app.price_label || formatVnd(app.price_vnd || 0);
        $('appModalTitle').textContent = app.name;
        $('appModalBadge').textContent = isBuy ? (isOwned ? 'Đã mở khoá' : (app.badge || 'Mua mở khoá')) : (app.badge || 'Dùng chung Key');
        $('appModalPlatform').textContent = app.platform || 'iOS';
        $('appModalVersion').textContent = 'v' + (app.version || '1.0');
        const priceEl = $('appModalPrice');
        if (isBuy) {
          priceEl.textContent = isOwned ? 'Đã mua' : priceLabel;
          priceEl.classList.remove('hidden');
        } else {
          priceEl.classList.add('hidden');
        }
        $('appModalDesc').textContent = app.description || app.subtitle || 'Ứng dụng trên hệ thống Nexus.';
        $('appModalImageWrap').innerHTML = app.image_url
          ? `<img src="${esc(app.image_url)}" alt="${esc(app.name)}" style="width:100%;height:100%;object-fit:cover;">`
          : `<div class="app-fallback"><svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="5" y="2" width="14" height="20" rx="2.5"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg></div>`;
        const buyBtn = $('appModalBuyBtn');
        const dlBtn = $('appModalDownloadBtn');
        const gkBtn = $('appModalGetKeyBtn');
        if (isBuy) {
          gkBtn.classList.add('hidden');
          if (isOwned && app.download_url) {
            buyBtn.classList.add('hidden');
            dlBtn.href = app.download_url;
            dlBtn.textContent = 'Tải xuống ngay (Đã mua)';
            dlBtn.className = 'btn btn-success';
            dlBtn.classList.remove('hidden');
          } else {
            dlBtn.classList.add('hidden');
            buyBtn.textContent = isOwned ? 'Đã sở hữu (Chưa gắn link tải)' : `Mua ngay · ${priceLabel}`;
            buyBtn.disabled = isOwned;
            buyBtn.classList.remove('hidden');
          }
        } else {
          buyBtn.classList.add('hidden');
          gkBtn.classList.remove('hidden');
          dlBtn.textContent = 'Tải xuống ứng dụng';
          dlBtn.className = 'btn btn-primary';
          if (app.download_url) { dlBtn.href = app.download_url; dlBtn.classList.remove('hidden'); }
          else { dlBtn.classList.add('hidden'); }
          gkBtn.href = app.getkey_url || '#getkey';
        }
        openModal('appDetailModal');
      }
      $('appModalBuyBtn')?.addEventListener('click', () => {
        if (activeDetailAppId) handleBuyApp(activeDetailAppId, $('appModalBuyBtn'));
      });
      bindAppCardEvents(document);

      // === Premium Liquid Glass × Fluent 2 Motion Engine ===
      const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      const isFinePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

      // 1. Scroll Progress Bar, Topbar Elevation & Back-to-Top Button
      const progressBar = $('scrollProgressBar');
      const topbarEl = document.querySelector('.topbar');
      const scrollTopBtn = $('scrollTopBtn');
      let scrollRaf = null;
      function updateScrollUI() {
        scrollRaf = null;
        const y = window.scrollY || document.documentElement.scrollTop || 0;
        const maxScroll = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
        if (progressBar) progressBar.style.transform = `scaleX(${Math.min(1, Math.max(0, y / maxScroll)).toFixed(4)})`;
        if (topbarEl) topbarEl.classList.toggle('scrolled', y > 18);
        if (scrollTopBtn) scrollTopBtn.classList.toggle('show', y > 360);
      }
      window.addEventListener('scroll', () => {
        if (!scrollRaf) scrollRaf = requestAnimationFrame(updateScrollUI);
      }, { passive: true });
      updateScrollUI();
      scrollTopBtn?.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
      });

      // 2. Scroll-Spy Navigation (Desktop Topbar & Mobile Bottom Nav)
      if ('IntersectionObserver' in window) {
        const navTargets = ['getkey', 'buy-key', 'appsShowcaseSection']
          .map((id) => $(id))
          .filter(Boolean);
        const spyObserver = new IntersectionObserver((entries) => {
          const visible = entries
            .filter((en) => en.isIntersecting)
            .sort((a, b) => b.intersectionRatio - a.intersectionRatio);
          if (!visible.length) return;
          const activeHash = '#' + visible[0].target.id;
          document.querySelectorAll('.nav-link[href^="#"], .mbn-item[href^="#"]').forEach((link) => {
            link.classList.toggle('active', link.getAttribute('href') === activeHash);
          });
        }, { rootMargin: '-22% 0px -55% 0px', threshold: [0.1, 0.35, 0.65] });
        navTargets.forEach((sec) => spyObserver.observe(sec));
      }

      // 3. No-JS Safe Scroll-Triggered Stagger Reveal
      if (!reduceMotion && 'IntersectionObserver' in window) {
        document.documentElement.classList.add('fx-ready');
        const revealEls = Array.from(document.querySelectorAll('[data-reveal]'));
        revealEls.forEach((el) => {
          const parent = el.parentElement;
          const siblings = parent ? Array.from(parent.children).filter((c) => c.hasAttribute('data-reveal')) : [];
          const idx = siblings.indexOf(el);
          if (idx >= 0) el.style.setProperty('--rev-delay', Math.min(idx * 55, 330) + 'ms');
        });
        const revObserver = new IntersectionObserver((entries, obs) => {
          entries.forEach((en) => {
            if (!en.isIntersecting) return;
            en.target.classList.add('is-visible');
            obs.unobserve(en.target);
          });
        }, { rootMargin: '0px 0px -4% 0px', threshold: 0.04 });
        revealEls.forEach((el) => revObserver.observe(el));
        // Safety fallback so nothing ever stays hidden
        setTimeout(() => {
          document.querySelectorAll('[data-reveal]:not(.is-visible)').forEach((el) => {
            const r = el.getBoundingClientRect();
            if (r.top < window.innerHeight * 1.15) el.classList.add('is-visible');
          });
        }, 900);
      }

      // 4. Desktop Fine-Pointer Fluent Reveal Spotlight + 3D Liquid Glass Tilt + Magnetic CTA
      function bindCardEffects(scope = document) {
        if (reduceMotion || !isFinePointer) return;
        scope.querySelectorAll('.card, .gk-step, .pkg-card, .app-card, .noel-tele-banner').forEach((el) => {
          if (el.dataset.fxBound === '1') return;
          el.dataset.fxBound = '1';
          const isTilt = el.classList.contains('pkg-card') || el.classList.contains('app-card');
          el.addEventListener('pointermove', (e) => {
            const r = el.getBoundingClientRect();
            const px = e.clientX - r.left;
            const py = e.clientY - r.top;
            el.style.setProperty('--mx', px.toFixed(1) + 'px');
            el.style.setProperty('--my', py.toFixed(1) + 'px');
            if (isTilt) {
              const nx = (px / Math.max(1, r.width)) - 0.5;
              const ny = (py / Math.max(1, r.height)) - 0.5;
              const rx = (-ny * 9).toFixed(2);
              const ry = (nx * 9).toFixed(2);
              el.style.transform = `perspective(900px) rotateX(${rx}deg) rotateY(${ry}deg) translateY(-5px)`;
            }
          }, { passive: true });
          el.addEventListener('pointerleave', () => {
            el.style.setProperty('--mx', '-999px');
            el.style.setProperty('--my', '-999px');
            if (isTilt) el.style.transform = '';
          });
        });
      }
      bindCardEffects(document);

      if (!reduceMotion && isFinePointer) {
        document.querySelectorAll('.hero-cta-row .btn, #noelTeleGroupCta').forEach((btn) => {
          btn.addEventListener('pointermove', (e) => {
            const r = btn.getBoundingClientRect();
            const dx = Math.max(-5, Math.min(5, (e.clientX - (r.left + r.width / 2)) * 0.14));
            const dy = Math.max(-4, Math.min(4, (e.clientY - (r.top + r.height / 2)) * 0.18));
            btn.style.transform = `translate3d(${dx.toFixed(1)}px, ${dy.toFixed(1)}px, 0)`;
          }, { passive: true });
          btn.addEventListener('pointerleave', () => { btn.style.transform = ''; });
        });
      }

      // 5. Tactile Ripple Wave on Buttons
      if (!reduceMotion) {
        document.addEventListener('pointerdown', (e) => {
          const btn = e.target.closest('.btn, button:not(.link-btn):not(.mbn-item):not(.modal-close)');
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

      // 6. Upgraded 3-Depth Parallax Hoa Mai Vàng, Hoa Đào Hồng & Golden Bokeh with Pointer Breeze & Battery Pause
      const snowCanvas = $('snowCanvas');
      const sctx = snowCanvas.getContext('2d');
      let flakes = [];
      let snowRaf = null;
      let windTarget = 0;
      let windCurrent = 0;
      if (isFinePointer && !reduceMotion) {
        window.addEventListener('pointermove', (e) => {
          windTarget = ((e.clientX / Math.max(1, window.innerWidth)) - 0.5) * 0.9;
        }, { passive: true });
      }
      function resizeSnow() {
        snowCanvas.width = window.innerWidth; snowCanvas.height = window.innerHeight;
        const count = Math.min(72, Math.max(26, Math.floor(window.innerWidth / 22)));
        flakes = Array.from({ length: count }, (_, i) => {
          const depth = i % 3; // 0 = far golden bokeh, 1 = mid crisp petal, 2 = near 5-petal blossom
          const kindRoll = Math.random();
          const kind = depth === 0 ? 'bokeh' : (kindRoll < 0.52 ? 'mai' : (kindRoll < 0.88 ? 'dao' : 'bokeh'));
          const r = kind === 'bokeh'
            ? (depth === 0 ? (1.4 + Math.random() * 1.4) : (2.6 + Math.random() * 2.2))
            : (depth === 1 ? (4.4 + Math.random() * 2.4) : (6.6 + Math.random() * 3.2));
          return {
            depth,
            kind,
            x: Math.random() * snowCanvas.width,
            y: Math.random() * snowCanvas.height,
            r,
            vy: depth === 0 ? (0.28 + Math.random() * 0.34) : (depth === 1 ? (0.58 + Math.random() * 0.48) : (0.95 + Math.random() * 0.65)),
            vx: (Math.random() - 0.5) * (0.22 + depth * 0.14),
            w: Math.random() * Math.PI * 2,
            rot: Math.random() * Math.PI * 2,
            vr: (Math.random() - 0.5) * (0.016 + depth * 0.008),
            a: kind === 'bokeh'
              ? (depth === 0 ? (0.22 + Math.random() * 0.22) : (0.34 + Math.random() * 0.24))
              : (depth === 1 ? (0.58 + Math.random() * 0.26) : (0.76 + Math.random() * 0.20)),
          };
        });
      }
      function drawBlossom(ctx, f) {
        ctx.save();
        ctx.translate(f.x, f.y);
        ctx.rotate(f.rot);
        ctx.globalAlpha = f.a;
        const isMai = f.kind === 'mai';
        const petalColor = isMai ? '#fbbf24' : '#f472b6';
        const petalHighlight = isMai ? '#fde047' : '#fbcfe8';
        const centerColor = isMai ? '#dc2626' : '#be123c';
        const pDist = f.r * 0.52;
        const pRx = f.r * 0.36;
        const pRy = f.r * 0.50;
        for (let p = 0; p < 5; p++) {
          ctx.save();
          ctx.rotate((p * Math.PI * 2) / 5);
          ctx.beginPath();
          ctx.fillStyle = p % 2 === 0 ? petalHighlight : petalColor;
          ctx.ellipse(0, -pDist, pRx, pRy, 0, 0, Math.PI * 2);
          ctx.fill();
          ctx.restore();
        }
        ctx.beginPath();
        ctx.fillStyle = centerColor;
        ctx.arc(0, 0, Math.max(1.2, f.r * 0.22), 0, Math.PI * 2);
        ctx.fill();
        ctx.beginPath();
        ctx.fillStyle = '#fef08a';
        ctx.arc(0, 0, Math.max(0.6, f.r * 0.10), 0, Math.PI * 2);
        ctx.fill();
        ctx.restore();
      }
      function drawSnow() {
        if (document.hidden) { snowRaf = null; return; }
        windCurrent += (windTarget - windCurrent) * 0.03;
        sctx.clearRect(0, 0, snowCanvas.width, snowCanvas.height);
        for (const f of flakes) {
          f.w += 0.012 + f.depth * 0.005;
          f.rot += f.vr;
          f.x += f.vx + Math.sin(f.w) * (0.30 + f.depth * 0.18) + windCurrent * (0.38 + f.depth * 0.45);
          f.y += f.vy;
          const pad = f.r * 2 + 8;
          if (f.y > snowCanvas.height + pad) { f.y = -pad; f.x = Math.random() * snowCanvas.width; }
          if (f.x > snowCanvas.width + pad) f.x = -pad;
          if (f.x < -pad) f.x = snowCanvas.width + pad;
          if (f.kind === 'bokeh') {
            sctx.beginPath();
            const grad = sctx.createRadialGradient(f.x, f.y, 0, f.x, f.y, f.r * 1.9);
            grad.addColorStop(0, `rgba(254, 240, 138, ${f.a})`);
            grad.addColorStop(0.55, `rgba(245, 158, 11, ${(f.a * 0.45).toFixed(3)})`);
            grad.addColorStop(1, 'rgba(245, 158, 11, 0)');
            sctx.fillStyle = grad;
            sctx.arc(f.x, f.y, f.r * 1.9, 0, Math.PI * 2);
            sctx.fill();
          } else {
            drawBlossom(sctx, f);
          }
        }
        snowRaf = requestAnimationFrame(drawSnow);
      }
      document.addEventListener('visibilitychange', () => {
        document.body.classList.toggle('page-hidden', document.hidden);
        if (!document.hidden && !reduceMotion && !snowRaf) {
          snowRaf = requestAnimationFrame(drawSnow);
        }
      });
      if (!reduceMotion) {
        resizeSnow();
        window.addEventListener('resize', resizeSnow);
        snowRaf = requestAnimationFrame(drawSnow);
      }

      // 7. Live Tết Đinh Mùi 2027 Countdown Ticker (Mùng 1 Tết: 06/02/2027 00:00:00 GMT+7)
      (function initTetCountdown() {
        const cdEl = $('tetCountdown');
        if (!cdEl) return;
        const digitsEl = cdEl.querySelector('.cd-digits');
        const targetMs = Date.UTC(2027, 1, 5, 17, 0, 0);
        const pad2 = (n) => String(n).padStart(2, '0');
        function tick() {
          const diff = targetMs - Date.now();
          if (diff <= 0) {
            cdEl.textContent = 'Chúc Mừng Năm Mới Đinh Mùi 2027 · Vạn Sự Như Ý!';
            return false;
          }
          const totalSec = Math.floor(diff / 1000);
          const days = Math.floor(totalSec / 86400);
          const hrs = Math.floor((totalSec % 86400) / 3600);
          const mins = Math.floor((totalSec % 3600) / 60);
          const secs = totalSec % 60;
          if (digitsEl) digitsEl.textContent = `${days} ngày · ${pad2(hrs)}:${pad2(mins)}:${pad2(secs)}`;
          return true;
        }
        if (tick()) {
          const iv = setInterval(() => { if (!tick()) clearInterval(iv); }, 1000);
        }
      })();

      // Tết 2027 Floating Announcement Popup (auto-open with 2h mute)
      const NOEL_MUTE_KEY = 'ks_tet2027_notice_mute_until';
      $('reopenNoelNoticeBtn')?.addEventListener('click', () => openModal('noelNoticeModal'));
      $('muteNoelNoticeBtn')?.addEventListener('click', () => {
        try { localStorage.setItem(NOEL_MUTE_KEY, String(Date.now() + 2 * 3600 * 1000)); } catch (_) {}
        closeModal('noelNoticeModal');
        toast('Đã ẩn thông báo Tết 2027 trong 2 giờ.');
      });
      if (NOEL_NOTICE_ENABLED && new URLSearchParams(location.search).get('step') !== 'verify') {
        let mutedUntil = 0;
        try { mutedUntil = Number(localStorage.getItem(NOEL_MUTE_KEY) || 0); } catch (_) {}
        if (mutedUntil <= Date.now()) {
          setTimeout(() => openModal('noelNoticeModal'), 350);
        }
      }

      // Frame-busting & smart anti-inspect/anti-save deterrent (keeps inputs, keys & bank info usable)
      if (window.top !== window.self) {
        try { window.top.location = window.location.href; } catch (_) {}
      }
      function isCopyableTarget(el) {
        if (!el || !el.closest) return false;
        return !!el.closest('input, textarea, select, .key-code-display, #tpAccNo, #tpMemo');
      }
      document.addEventListener('contextmenu', (e) => {
        if (!isCopyableTarget(e.target)) e.preventDefault();
      });
      document.addEventListener('keydown', (e) => {
        const key = (e.key || '').toUpperCase();
        const mod = e.ctrlKey || e.metaKey;
        if (key === 'F12' || (mod && (key === 'U' || key === 'S')) || (mod && e.shiftKey && (key === 'I' || key === 'J' || key === 'C'))) {
          e.preventDefault();
        }
      });
    })();
  </script>
</body>
</html>
