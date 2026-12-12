#!/usr/bin/env python3
"""TDD verification suite for NexusBlx Clean Slate/Sky/Emerald Web Storefront & Admin-Only IPA."""

from pathlib import Path
import re
import sys

HTML_PATH = Path(__file__).resolve().parent.parent / "index.html"


def fail(msg: str) -> None:
    print(f"FAIL: {msg}", file=sys.stderr)
    sys.exit(1)


def main() -> None:
    if not HTML_PATH.is_file():
        fail("index.html missing")
    html = HTML_PATH.read_text(encoding="utf-8")

    # 1. Zero legacy SuperApp leftovers & zero ugly purple/pink neon hexes
    for forbidden in ("SuperApp", "superapp-api", "#7C3AED", "#F43F5E", "#4C1D95", "#0F0F23"):
        if forbidden.lower() in html.lower():
            fail(f"Forbidden legacy or purple/pink token still present: {forbidden}")

    # 2. Clean Executive Carbon Slate + Ocean Sky Blue + Robux Emerald + Light/Dark theme
    required_tokens = [
        "#0B1120",
        "#131C2E",
        "#0EA5E9",
        "#10B981",
        'data-theme="light"',
        "Plus+Jakarta+Sans",
        "prefers-reduced-motion",
    ]
    for tok in required_tokens:
        if tok.lower() not in html.lower():
            fail(f"Missing clean Slate/Sky/Emerald design token or rule: {tok}")

    # 3. Single Unified Notice/Activity Board on Shop + Floating Popup Notice & Floating Live Toast
    for unwanted_clutter in ("announce-bar", "firstOwnerBanner", "homeRecentOrders", "homeTopDepositors", "homeReviews"):
        if unwanted_clutter in html:
            fail(f"Scattered multi-box clutter still in Shop view: {unwanted_clutter}")

    for required_ui in ("shopUnifiedBoard", "welcomePopupModal", "floatingLiveActivity"):
        if required_ui not in html:
            fail(f"Missing unified board or floating notification element: {required_ui}")

    # 4. Strict Admin-Only iOS App Download Button (never visible to guests or regular users)
    if 'id="adminAppDownloadBtn"' not in html:
        fail("Missing id='adminAppDownloadBtn'")
    btn_match = re.search(r'<button[^>]*id="adminAppDownloadBtn"[^>]*>', html)
    if not btn_match or "hidden" not in btn_match.group(0):
        fail("adminAppDownloadBtn must carry class 'hidden' by default so non-admins never see it")
    if "currentUser?.role !== 'admin'" not in html and "currentUser.role !== 'admin'" not in html:
        fail("openAppModal must strictly enforce admin role check")
    # Ensure hero CTAs have NO public IPA download button
    hero_block = re.search(r'<div class="hero-ctas">(.*?)</div>', html, re.S)
    if not hero_block or "openAppModal" in hero_block.group(1) or ".ipa" in hero_block.group(1).lower():
        fail("Public hero-ctas MUST NOT contain any iOS App / IPA download button")

    # 5. Vector SVG icons & all 24 API routes + exact 30% tax math + XSS escaping
    svg_count = len(re.findall(r"<svg\b", html))
    if svg_count < 18:
        fail(f"Expected >= 18 vector <svg> icons, found {svg_count}")

    required_routes = [
        "/store/bootstrap",
        "/roblox/lookup",
        "/auth/login",
        "/auth/register",
        "/auth/me",
        "/orders/robux",
        "/orders/boost",
        "/orders/vault",
        "/orders/my",
        "/orders/review",
        "/wallet/deposit",
        "/wallet/history",
        "/support/messages",
        "/support/send",
        "/admin/dashboard",
        "/admin/alerts/poll",
        "/admin/alerts/test",
        "/admin/orders/update",
        "/admin/deposits/decide",
        "/admin/products/save",
        "/admin/vault/import",
        "/admin/robux-tiers/save",
        "/admin/settings/save",
        "/admin/support/reply",
    ]
    for r in required_routes:
        if r not in html:
            fail(f"Missing required API route wiring: {r}")

    if "Math.ceil((net * 10) / 7)" not in html:
        fail("Missing exact integer-safe 30% Roblox tax calculation Math.ceil((net * 10) / 7)")
    if "function esc(" not in html:
        fail("Missing XSS HTML-escaping helper esc()")

    print(f"ALL NEXUSBLX v1.1 CLEAN PALETTE, UNIFIED BOARD, FLOATING NOTICE & ADMIN-ONLY IPA CHECKS PASSED ({svg_count} SVGs)!")


if __name__ == "__main__":
    main()
