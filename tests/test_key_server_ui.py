#!/usr/bin/env python3
"""TDD UI, Accessibility & Security Contract Suite for Nexus Key Server."""
import pathlib
import re
import sys

ROOT = pathlib.Path(__file__).resolve().parent.parent

def fail(msg: str) -> None:
    print(f"FAIL: {msg}", file=sys.stderr)
    sys.exit(1)

required_files = ["core.php", "api.php", "index.php", "admin.php", "api-server.php", "verify.php", "getkey.php"]
contents = {}
for fn in required_files:
    p = ROOT / fn
    if not p.exists():
        fail(f"Missing required file: {fn}")
    contents[fn] = p.read_text(encoding="utf-8")

# 1. Secret leak scan across all PHP source files
secret_patterns = (
    (r"\b\d{8,12}:AA[A-Za-z0-9_-]{20,}\b", "Telegram Bot Token"),
    (r"\bsk-[A-Za-z0-9_-]{20,}\b", "AI API Key"),
    (r"L4M_TEST_TOKEN_2026", "Test Link4m Token"),
)
for fn, txt in contents.items():
    for pat, label in secret_patterns:
        if re.search(pat, txt):
            fail(f"Leaked {label} in {fn}")

# 2. index.php — First page GetKey Free 24h via Link4m
idx = contents["index.php"]
for marker in ('id="getKeyBtn"', 'id="hwidInput"', 'id="keyResultCard"', "api-server.php", "Link4m"):
    if marker not in idx:
        fail(f"index.php missing required GetKey marker: {marker}")

# 3. admin.php — Separate Admin Console
adm = contents["admin.php"]
for marker in (
    'id="loginPanel"',
    'id="adminApp"',
    'id="createKeyForm"',
    'id="keysTableBody"',
    'id="link4mTokenInput"',
    'id="link4mUrlInput"',
    'id="testLink4mBtn"',
    "admin_lock_key",
    "admin_reset_hwid",
    "admin_extend_key",
    "admin_delete_key",
    "verify_logs",
):
    if marker not in adm:
        fail(f"admin.php missing required Admin marker: {marker}")

# 4. api-server.php — Public API Key Server (no login gate)
apip = contents["api-server.php"]
if 'id="loginPanel"' in apip or "require_admin" in apip:
    fail("api-server.php must be completely public without any login gate")
for marker in (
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
    "remaining_seconds",
    "remaining_human",
    "server_time",
    "expires_vn",
    "is_lifetime",
    "hwid_mismatch",
    "hwid_allowed",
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
        fail(f"api-server.php missing required API doc/tester marker: {marker}")

# 5. UI/UX Pro Max quality checks across all 3 pages
total_svgs = 0
for page in ("index.php", "admin.php", "api-server.php"):
    txt = contents[page]
    for css_marker in ("prefers-reduced-motion", ":focus-visible", "JetBrains Mono", "IBM Plex Sans"):
        if css_marker not in txt:
            fail(f"{page} missing UI/UX quality marker: {css_marker}")
    total_svgs += len(re.findall(r"<svg\b", txt))

if total_svgs < 10:
    fail(f"Expected >= 10 crisp inline SVG icons across pages, found {total_svgs}")

print(f"ALL NEXUS KEY SERVER UI, PUBLIC API & SECURITY CHECKS PASSED ({total_svgs} SVGs)!")
