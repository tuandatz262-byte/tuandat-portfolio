# NexusBlx — Next-Gen Roblox Storefront & iOS Real-Time Order Alert App (Design Spec)

## 1. Intent & Why
Replace all legacy SuperApp code on `https://nexusaivn.site/` with **NexusBlx**, a modern, high-conversion Roblox & Blox Fruits digital storefront modeled after `lunarblx.com` — upgraded with a clean Gaming OLED UI (`ui-ux-pro-max`), AES-256-GCM encrypted customer credentials, VietQR instant bank QR generation, atomic auto-delivery vault for accounts/keys, and a companion **iOS Native App (`.ipa`)** that rings and pushes instant notifications 24/7 whenever a new order or deposit arrives.

## 2. Goals & Non-Goals
- **Goals**:
  1. **Customer Storefront (Web + iOS)**:
     - **Robux 120h / Group / Gamepass**: Live Roblox username lookup (`users.roblox.com` + `thumbnails.roblox.com` with cache & graceful fallback), live `VNĐ ↔ R$` calculator with 30% Roblox tax (`gross = ceil(net / 0.7)`), rate tiers, pre-order discount toggle, instant wallet checkout.
     - **Boosting / Cày Thuê Blox Fruits**: 4-step configurator (Category -> Package & requirements -> Roblox Username/Password/2FA Backup Code encrypted at rest with AES-256-GCM -> Notes & Checkout), live status tracking, and completion proof image viewer.
     - **Auto-Delivery Account & Script Key Vault**: Atomic stock reservation (`BEGIN IMMEDIATE`) delivering account/key credentials immediately on purchase.
     - **Wallet, VietQR & Top-Up**: VietQR dynamic QR code with unique memo `NEXUS <USERNAME>`, scratch-card top-up submission, immutable wallet transaction ledger, VIP tier progression, monthly top depositors, verified buyer 5-star reviews, and 2-way Support Chat.
  2. **Admin Operations & Real-Time iOS Order Alerts**:
     - Web Admin Drawer/Panel + Native iOS Admin Tab for full store control: decrypt & 1-tap copy customer boosting credentials, update order status (`pending` -> `processing` -> `completed` with proof image upload, or `cancelled` with automatic atomic wallet refund), 1-tap approve/reject deposits, manage catalog/Robux rates/account vault stock, configure VietQR bank info, and reply to support tickets.
     - **24/7 iOS Real-Time Order & Deposit Notification Engine**: Lightweight monotonic event stream (`GET /admin/alerts/poll?since_id=...`) + background audio keep-alive + `BGAppRefreshTask` + `UNUserNotificationCenter` banner & synthesized cash-register chime so the owner's iPhone alerts within seconds of every new order or deposit even while locked/backgrounded.
- **Non-Goals / Anti-Goals**:
  - Do not keep any legacy SuperApp chat/call/TikTok UI or tables.
  - Never expose encrypted boosting passwords/2FA or unsold vault credentials in public or non-owner API responses.
  - Zero template clutter (no floating Vuexy theme customizer, no emoji structural icons).

## 3. Architecture & Tech Stack (Builder Calls)
- **Backend**: PHP 8.x + SQLite WAL (`api/index.php`, `api/storage/nexusblx.sqlite`) deployed via FTPS to `https://nexusaivn.site/api/index.php`. Zero external Composer dependencies; stateless HMAC-SHA256 bearer tokens; AES-256-GCM credential vault keyed from `APP_SECRET`.
- **Web Storefront & Admin**: Self-contained high-speed SPA (`index.html`) using `ui-ux-pro-max` Gaming OLED tokens (`#0F0F23` background, `#1E1C35` card, `#7C3AED` electric violet, `#F43F5E` rose CTA, `#10B981` emerald Robux, `Chakra Petch` + `Be Vietnam Pro` + `JetBrains Mono`, inline Lucide SVGs).
- **iOS Companion App (`NexusBlx-iOS-v1.0.0.ipa`)**: Pure Native SwiftUI (iOS 16+, `NavigationStack` + `TabView`, zero Rust FFI overhead) archived unsigned via XcodeGen + `xcodebuild` on macOS M1 GitHub Actions and hosted directly at `https://nexusaivn.site/downloads/NexusBlx-iOS-v1.0.0.ipa`.
