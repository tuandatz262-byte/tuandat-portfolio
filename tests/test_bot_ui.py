#!/usr/bin/env python3
"""TDD UI & Security Contract Suite for APEX AI Telegram Bot Studio v2 (index.html)."""
import pathlib
import re
import sys

ROOT = pathlib.Path(__file__).resolve().parent.parent
HTML_PATH = ROOT / "index.html"

def fail(msg: str) -> None:
    print(f"FAIL: {msg}", file=sys.stderr)
    sys.exit(1)

if not HTML_PATH.exists():
    fail("index.html missing")

html = HTML_PATH.read_text(encoding="utf-8")

# 1. Must never hardcode any Telegram bot token or Fosta sk-* API key in static HTML
for pat, label in (
    (r"\b\d{8,12}:AA[A-Za-z0-9_-]{20,}\b", "Telegram Bot Token"),
    (r"\bsk-[A-Za-z0-9_-]{20,}\b", "AI API Key"),
):
    if re.search(pat, html):
        fail(f"Leaked {label} in index.html")

# 2. Required Fome, Universal Chat File Upload, Non-Destructive New Chat Sessions, and +5M Referral UI controls
required_ids = [
    "loginPanel",
    "adminApp",
    "fomeEditor",
    "fomeFileInput",
    "clearFomeBtn",
    "activeFomeBanner",
    "saveFomeBtn",
    "syncWebhookBtn",
    "testChatInput",
    "chatFileInput",
    "newSessionBtn",
    "sessionSelect",
    "referralUsersList",
    "codeDeliverySelect",
    "modelSelect",
]
for el_id in required_ids:
    if f'id="{el_id}"' not in html:
        fail(f"Missing required UI element #{el_id}")

if 'id="fomeFileInput" accept=' in html:
    fail("#fomeFileInput must not set restrictive accept=... attribute that grays out .md files on iOS Safari")

if "fome_b64" not in html or "draft_fome_b64" not in html:
    fail("Frontend must transmit Fome via WAF-safe base64 fields (fome_b64 / draft_fome_b64)")

if ".txt" not in html or ".md" not in html or ".ipa" not in html or ".apk" not in html:
    fail("UI must explicitly support .txt, .md, .ipa, .apk and universal file uploads")

if "data-copy-code" not in html or "data-dl-code" not in html:
    fail("Web chat bubbles must render interactive Copy Code and Download Code File buttons for code blocks")

if "data-stop-web-task" not in html or "data-dl-web-task" not in html:
    fail("Web chat live progress bubble must include [Dừng] (data-stop-web-task) and [Tải xuống] (data-dl-web-task) buttons")

if "progress-log" not in html or "task_status" not in html or "client_task_id" not in html:
    fail("Web chat live progress bubble must poll task_status with client_task_id and display .progress-log step logs")

# 3. Required API actions wired in frontend JS
for action in (
    "status", "login", "dashboard", "save_fome", "upload_fome", "download_fome",
    "sync_webhook", "test_chat", "chat_upload", "new_session", "sessions",
    "session_messages", "adjust_tokens", "save_settings", "ai_info", "task_status",
):
    if action not in html:
        fail(f"Missing frontend wiring for api.php?action={action}")

# 4. UI/UX Pro Max accessibility & quality checks
if "prefers-reduced-motion" not in html:
    fail("Missing @media (prefers-reduced-motion: reduce)")
if ":focus-visible" not in html:
    fail("Missing :focus-visible keyboard focus styling")
svg_count = len(re.findall(r"<svg\b", html))
if svg_count < 10:
    fail(f"Expected crisp inline SVG icons (>=10), found {svg_count}")

print(f"ALL TELEGRAM BOT STUDIO v2 UI, FILE UPLOAD, SESSIONS & 5M REFERRAL CHECKS PASSED ({svg_count} SVGs)!")
