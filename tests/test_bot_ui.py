#!/usr/bin/env python3
"""TDD UI & Security Contract Suite for APEX AI Telegram Bot Studio (index.html)."""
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

# 2. Required Fome management UI controls (paste box, .txt/.md file upload, download, save)
required_ids = [
    "loginPanel",
    "adminApp",
    "fomeEditor",
    "fomeFileInput",
    "saveFomeBtn",
    "syncWebhookBtn",
    "testChatInput",
    "modelSelect",
]
for el_id in required_ids:
    if f'id="{el_id}"' not in html:
        fail(f"Missing required UI element #{el_id}")

if ".txt" not in html or ".md" not in html:
    fail("File uploader must explicitly accept .txt and .md Fome files")

# 3. Required API actions wired in frontend JS
for action in ("status", "login", "dashboard", "save_fome", "upload_fome", "download_fome", "sync_webhook", "test_chat", "save_settings", "ai_info"):
    if action not in html:
        fail(f"Missing frontend wiring for api.php?action={action}")

# 4. UI/UX Pro Max accessibility & quality checks
if "prefers-reduced-motion" not in html:
    fail("Missing @media (prefers-reduced-motion: reduce)")
if ":focus-visible" not in html:
    fail("Missing :focus-visible keyboard focus styling")
svg_count = len(re.findall(r"<svg\b", html))
if svg_count < 8:
    fail(f"Expected crisp inline SVG icons (>=8), found {svg_count}")

print(f"ALL TELEGRAM BOT STUDIO UI & SECURITY CHECKS PASSED ({svg_count} SVGs)!")
