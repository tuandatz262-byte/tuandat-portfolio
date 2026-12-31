#!/usr/bin/env python3
"""TDD UI, Accessibility, iOS Dylib & Security Contract Suite for Nexus Key Server."""
import pathlib
import re
import sys

ROOT = pathlib.Path(__file__).resolve().parent.parent


def fail(msg: str) -> None:
    print(f"FAIL: {msg}", file=sys.stderr)
    sys.exit(1)


required_files = [
    "core.php",
    "api.php",
    "index.php",
    "admin.php",
    "api-server.php",
    "verify.php",
    "getkey.php",
    "download.php",
    "media.php",
    "sepay_webhook.php",
    "cron_sepay.php",
    "cron1s.php",
    "promo.php",
]
contents = {}
for fn in required_files:
    p = ROOT / fn
    if not p.exists():
        fail(f"Missing required file: {fn}")
    contents[fn] = p.read_text(encoding="utf-8")

# 1. iOS Transparent Key Dylib source files
dylib_files = [
    "ios_dylib/NexusKeyAuth.mm",
    "ios_dylib/Makefile",
    "ios_dylib/control",
    "ios_dylib/README.md",
]
dylib_contents = {}
for df in dylib_files:
    p = ROOT / df
    if not p.exists():
        fail(f"Missing iOS dylib file: {df}")
    dylib_contents[df] = p.read_text(encoding="utf-8")

mm = dylib_contents["ios_dylib/NexusKeyAuth.mm"]
for marker in (
    "UIBlurEffectStyleSystemUltraThinMaterialLight",
    "UIBlurEffectStyleSystemThickMaterialLight",
    "backdropBlurView",
    "SecItemCopyMatching",
    "SecItemAdd",
    "https://nexusaivn.site/verify.php",
    "https://nexusaivn.site/",
    "expires_vn",
    "server_time_vn",
    "remaining_seconds",
    "remaining_human",
    "CACurrentMediaTime",
    "NXKeyPassthroughWindow",
    "device_id",
):
    if marker not in mm:
        fail(f"ios_dylib/NexusKeyAuth.mm missing required marker: {marker}")

# 2. Secret leak scan across all PHP & Obj-C++ files
secret_patterns = (
    (r"\b\d{8,12}:AA[A-Za-z0-9_-]{20,}\b", "Telegram Bot Token"),
    (r"\bsk-[A-Za-z0-9_-]{20,}\b", "AI API Key"),
    (r"L4M_TEST_TOKEN_2026", "Test Link4m Token"),
    (r"SEPAY_TEST_SECRET_2026", "Test SePay API Key"),
    (r"SEPAY_CRON_TOKEN_2026", "Test SePay Cron Token"),
)
for fn, txt in {**contents, "ios_dylib/NexusKeyAuth.mm": mm}.items():
    for pat, label in secret_patterns:
        if re.search(pat, txt):
            fail(f"Leaked {label} in {fn}")

# 3. index.php — Clean taskbar, GetKey Free 24h, VIP Store, Gmail Auth + Terms, SePay, App Showcase, Noel
idx = contents["index.php"]
for forbidden in (
    'id="hwidInput"',
    "api-server.php",
    "toggleSnowBtn",
    "Tuyết rơi",
    "download.php?file=dylib",
    "#download-dylib",
    "downloadDylibBtn",
    "Tạo tài khoản Gmail",
):
    if forbidden in idx:
        fail(f"index.php must NOT contain {forbidden}")
for marker in (
    'id="getKeyBtn"',
    'id="keyResultCard"',
    'id="packagesGrid"',
    'id="buy-key"',
    'id="authModal"',
    'id="loginForm"',
    'id="registerForm"',
    'id="regAcceptTerms"',
    'id="termsModal"',
    'id="topupModal"',
    'id="accountModal"',
    'id="appsShowcaseGrid"',
    'id="appDetailModal"',
    'id="appModalBuyBtn"',
    'id="accTabApps"',
    'id="accTabKeys"',
    'id="accTabTopups"',
    'id="accTabProfile"',
    'id="accAppPurchasesBody"',
    'id="profileForm"',
    "buy_app",
    "user_update_profile",
    'id="snowCanvas"',
    'id="confettiCanvas"',
    'id="telegramSupportFab"',
    "t.me/tuandatz168",
    'id="noelNoticeModal"',
    'id="noelTeleGroupBanner"',
    'id="noelTeleGroupCta"',
    'id="noelNoticeTeleBtn"',
    "t.me/apexchat3",
    "Share Đồ Free",
    "mobile-bottom-nav",
    "Tạo tài khoản",
    "noel-garland",
    "Link4m",
    "SePay",
    "Điều khoản sử dụng hợp pháp",
):
    if marker not in idx:
        fail(f"index.php missing required marker: {marker}")

# 4. admin.php — Win11 Enterprise Sidebar Dashboard (no snow clutter)
adm = contents["admin.php"]
for forbidden in (
    'id="newKeyHwid"',
    'id="newKeyMaxDev"',
    "toggleSnowBtn",
    "snowCanvas",
    "noel-garland",
):
    if forbidden in adm:
        fail(f"admin.php must NOT contain {forbidden}")
for marker in (
    'id="loginPanel"',
    'id="adminApp"',
    'id="adminMenuToggle"',
    'id="adminDrawerClose"',
    "mobile-cards",
    "100dvh",
    "overflow-x: clip",
    'id="bulkExtendCard"',
    'id="bulkExtendVipBtn"',
    'id="bulkExtendAllBtn"',
    "admin_bulk_extend_keys",
    'id="supportTelegramInput"',
    'id="telegramGroupInput"',
    'id="noelNoticeTitleInput"',
    'id="noelNoticeBodyInput"',
    'id="noelNoticeEnabledInput"',
    'id="cronUrlText"',
    'id="copyCronUrlBtn"',
    'id="runSepayCronBtn"',
    'id="sepayApiToken"',
    'id="sepayCronInterval"',
    'id="autoPurgeDaysInput"',
    "admin_run_sepay_cron",
    'id="createKeyForm"',
    'id="createdKeysBox"',
    'id="createdKeysOutput"',
    'id="copyAllCreatedKeysBtn"',
    'id="downloadCreatedKeysBtn"',
    'id="copyFilteredKeysBtn"',
    'max="500"',
    'id="keysTableBody"',
    'id="link4mTokenInput"',
    'id="link4mUrlInput"',
    'id="testLink4mBtn"',
    'id="tabPackages"',
    'id="packageForm"',
    'id="packagesAdminList"',
    'id="tabFinance"',
    'id="usersTableBody"',
    'id="topupsTableBody"',
    'id="sepayLogsTableBody"',
    'id="tabApps"',
    'id="appForm"',
    'id="appMode"',
    'id="appPriceVnd"',
    "app_mode",
    "price_vnd",
    'id="appsAdminList"',
    'id="appImageFile"',
    'id="tabDylib"',
    'id="adminDownloadDylibBtn"',
    'id="sepayApiKey"',
    'id="sepayBankCode"',
    'id="webhookUrlText"',
    "api-server.php",
    "admin_save_app",
    "admin_delete_app",
    "admin_upload_app_image",
    "admin_save_package",
    "admin_adjust_balance",
    "admin_approve_topup",
    "admin_lock_key",
    "admin_reset_device",
    "admin_extend_key",
    "admin_delete_key",
    "verify_logs",
):
    if marker not in adm:
        fail(f"admin.php missing required Admin marker: {marker}")

# 5. api-server.php — Strictly Admin-only (HTTP 403 gate), clean topbar
apip = contents["api-server.php"]
for forbidden in ("toggleSnowBtn", "snowCanvas", "noel-garland"):
    if forbidden in apip:
        fail(f"api-server.php must NOT contain {forbidden}")
for marker in (
    "ks_check_admin($ksPdo)",
    "http_response_code(403)",
    'id="apiTestForm"',
    'id="apiTestOutput"',
    'id="copyFullDocsBtn"',
    'id="apiTestSummary"',
    'id="liveServerClock"',
    'id="sampleJsonBox"',
    "api.php?action=verify",
    "verify.php",
    "api.php?action=check",
    "api.php?action=health",
    "device_mismatch",
    "device_allowed",
    "remaining_seconds",
    "remaining_human",
    "server_time",
    "expires_vn",
    "is_lifetime",
    "step-grid",
    "curl",
    "python",
    "javascript",
    "php",
    "csharp",
    "cpp",
    "lua",
):
    if marker.lower() not in apip.lower():
        fail(f"api-server.php missing required Admin API doc marker: {marker}")

# 6. Windows 11 Light Fluent UI/UX quality checks across all 3 pages
total_svgs = 0
for page in ("index.php", "admin.php", "api-server.php"):
    txt = contents[page]
    for css_marker in (
        "#0067c0",
        "backdrop-filter",
        "prefers-reduced-motion",
        ":focus-visible",
        "JetBrains Mono",
        "Plus Jakarta Sans",
    ):
        if css_marker.lower() not in txt.lower():
            fail(f"{page} missing Win11 Fluent UI/UX marker: {css_marker}")
    total_svgs += len(re.findall(r"<svg\b", txt))

if total_svgs < 20:
    fail(f"Expected >= 20 crisp inline SVG icons across pages, found {total_svgs}")

if "ks_auto_purge_expired_keys" not in contents["core.php"]:
    fail("core.php missing ks_auto_purge_expired_keys")

# 7. Hosting, Anti-Theft, CSP & Anti-DDoS Security Hardening Contracts
htaccess = (ROOT / ".htaccess").read_text(encoding="utf-8")
for marker in ("downloads", "HTTrack", "sqlmap", "X-Frame-Options", "nosniff", "TRACE"):
    if marker not in htaccess:
        fail(f".htaccess missing security marker: {marker}")

user_ini = (ROOT / ".user.ini").read_text(encoding="utf-8")
for marker in ("display_errors = Off", "expose_php = Off"):
    if marker not in user_ini:
        fail(f".user.ini missing security marker: {marker}")

wf = (ROOT / ".github/workflows/deploy-x10hosting.yml").read_text(encoding="utf-8")
if "downloads/.htaccess" not in wf or "data/uploads/.htaccess" not in wf:
    fail("deploy-x10hosting.yml must deploy downloads/.htaccess and data/uploads/.htaccess")

for marker in ("ks_send_security_headers", "ks_rate_limit_hit", "ks_antiddos_guard", "ks_check_same_origin", "ip_blocks"):
    if marker not in contents["core.php"]:
        fail(f"core.php missing security marker: {marker}")

for marker in (
    'id="blockedIpsBody"',
    'id="securityEventsBody"',
    "admin_unblock_ip",
    'id="antiddosRpmInput"',
    'id="tabOverview"',
    'id="overview7dChart"',
    'id="exportUnusedKeysCard"',
    'id="exportUnusedOutput"',
    'id="copyUnusedKeysBtn"',
    'id="downloadUnusedTxtBtn"',
    'id="downloadUnusedCsvBtn"',
    'id="filterKeySource"',
    "admin_export_unused_admin_keys",
):
    if marker not in contents["admin.php"]:
        fail(f"admin.php missing firewall/overview/export marker: {marker}")

for marker in ("contextmenu", "F12", "user-select: none"):
    if marker not in contents["index.php"]:
        fail(f"index.php missing anti-theft marker: {marker}")

for marker in ("maximum-scale=1", "viewport-fit=cover", "visualViewport", "font-size: 16px"):
    if marker not in contents["index.php"]:
        fail(f"index.php missing mobile auth anti-zoom/keyboard marker: {marker}")

if ".modal-backdrop { align-items: flex-end;" in contents["index.php"]:
    fail("index.php must NOT force bottom-sheet .modal-backdrop { align-items: flex-end; } on mobile")

for marker in (
    'id="scrollProgressBar"',
    "aurora-backdrop",
    'id="scrollTopBtn"',
    'id="appModeFilter"',
    "fx-ripple",
    "IntersectionObserver",
    "visibilitychange",
    "spawnSparkles",
):
    if marker not in contents["index.php"]:
        fail(f"index.php missing motion/effect marker: {marker}")

for marker in ("animateNumber", "barGrow", "fx-ripple"):
    if marker not in contents["admin.php"]:
        fail(f"admin.php missing Fluent motion marker: {marker}")

for marker in ("ks_send_security_headers(true)", "nexus_apple_16x9.mp4", "nexus_apple_9x16.mp4", "prefers-reduced-motion", ":focus-visible"):
    if marker not in contents["promo.php"]:
        fail(f"promo.php missing required marker: {marker}")

for mp4_rel in ("assets/promo/nexus_apple_16x9.mp4", "assets/promo/nexus_apple_9x16.mp4"):
    mp4_p = ROOT / mp4_rel
    if not mp4_p.exists() or mp4_p.stat().st_size < 500_000:
        fail(f"Missing or invalid rendered promo video: {mp4_rel}")

# 8. Tết Đinh Mùi 2027 storefront refresh contract
for marker in ("Tết Đinh Mùi 2027", 'id="tetCountdown"', "tet-blossom", "drawBlossom", "ks_tet2027_notice_mute_until", ":not(.noel-notice-close)"):
    if marker not in idx:
        fail(f"index.php missing Tết 2027 marker: {marker}")

for forbidden in ("Giáng Sinh", "Merry Christmas", "Noel 2026", "Noel Special", "santa-hat", "Thông báo Noel"):
    if forbidden.lower() in idx.lower():
        fail(f"index.php must NOT contain leftover Noel string: {forbidden}")

print(f"ALL NEXUS KEY SERVER V3 UI, STORE, SEPAY, ADMIN-ONLY API/DYLIB, SECURITY & TET 2027 CHECKS PASSED ({total_svgs} SVGs)!")
