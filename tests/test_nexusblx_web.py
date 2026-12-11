#!/usr/bin/env python3
"""TDD verification suite for NexusBlx Gaming OLED Web Storefront & Admin Center (index.html)."""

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

    # 1. Zero legacy SuperApp leftovers
    if "SuperApp" in html or "superapp-api" in html:
        fail("Legacy SuperApp strings still present in index.html")

    # 2. ui-ux-pro-max Gaming OLED Design System tokens & typography
    required_tokens = [
        "#0F0F23",
        "#1E1C35",
        "#7C3AED",
        "#F43F5E",
        "#10B981",
        "Chakra+Petch",
        "prefers-reduced-motion",
    ]
    for tok in required_tokens:
        if tok.lower() not in html.lower():
            fail(f"Missing ui-ux-pro-max design token or rule: {tok}")

    # 3. Vector SVG icons (must have rich inline SVGs, zero emoji structural nav icons)
    svg_count = len(re.findall(r"<svg\b", html))
    if svg_count < 18:
        fail(f"Expected >= 18 vector <svg> icons, found {svg_count}")

    # 4. Complete API route wiring for Customer Storefront + Admin Command Center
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

    # 5. Exact integer-safe 30% Roblox tax formula & iOS IPA download integration
    if "Math.ceil((net * 10) / 7)" not in html:
        fail("Missing exact integer-safe 30% Roblox tax calculation Math.ceil((net * 10) / 7)")
    if "NexusBlx-iOS-v1.0.0.ipa" not in html:
        fail("Missing direct iOS IPA download link NexusBlx-iOS-v1.0.0.ipa")
    if "function esc(" not in html:
        fail("Missing XSS HTML-escaping helper esc()")

    print(f"ALL NEXUSBLX WEB UI & CONTRACT CHECKS PASSED ({svg_count} SVG icons, 24 API routes)!")


if __name__ == "__main__":
    main()
