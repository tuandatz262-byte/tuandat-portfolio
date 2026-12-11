# NexusBlx Storefront & iOS Order-Alert App Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task using TDD (`RED` -> `GREEN`) and `verification-before-completion`.

**Goal:** Build and deploy **NexusBlx** (next-gen Roblox/Blox Fruits web storefront + admin center + 24/7 iOS order-alert `.ipa`) live onto `https://nexusaivn.site/`.

**Architecture:** PHP 8 + SQLite WAL JSON API (`api/index.php`) with AES-256-GCM credential encryption, atomic wallet/vault transactions, and monotonic admin alert events; single-page Gaming OLED Web App (`index.html`); pure SwiftUI iOS 16+ 2-in-1 Customer + Admin Order Alert App (`NexusBlx-iOS-v1.0.0.ipa`).

**Tech Stack:** PHP 8.3 (PDO SQLite WAL, OpenSSL AES-256-GCM), HTML5/CSS3/ES2022 (`ui-ux-pro-max` tokens), Swift 5.10 / SwiftUI / `AVFoundation` / `UserNotifications` (XcodeGen on macOS M1), GitHub Actions FTPS deploy.

**Spec:** `docs/superpowers/specs/2026-12-11-nexusblx-design.md`

## Global Constraints
- Zero legacy SuperApp UI/endpoints exposed on `nexusaivn.site`.
- All money/wallet mutations (`topup approve`, `order create`, `order cancel+refund`, `admin adjust`) MUST execute inside `BEGIN IMMEDIATE` transactions and append an immutable `wallet_ledger` row; negative wallet balances must be impossible.
- Boosting credentials (`roblox_password`, `backup_code_2fa`) and unsold vault items MUST be encrypted at rest with `AES-256-GCM` and redacted from non-owner/non-admin responses.
- Structural UI icons must use inline SVG (Web) and SF Symbols (iOS), never emojis (`ui-ux-pro-max`).

## Review Focus
1. **Double-spend / insufficient balance race on checkout**: Concurrent or over-balance purchase attempts must fail cleanly with HTTP 400 without deducting balance or leaking a vault item.
2. **Double-approval / double-refund idempotency**: Approving an already-approved deposit or cancelling an already-cancelled/completed order must reject with HTTP 400 and never double-credit the user's wallet.
3. **Vault stock exhaustion**: Purchasing an auto-delivery account/key when stock is 0 must reject before deducting balance; purchasing when stock is 1 must deliver that exact decrypted secret solely to the buyer & admin.
4. **Credential confidentiality**: Customer `GET /orders/my` must mask boosting password/2FA (`******`) while revealing delivered vault secrets (`delivered_secret`) and completion proof photos; only Admin `GET /admin/orders` decrypts boosting credentials for fulfillment.
5. **Monotonic iOS Admin Alerts**: Every new order and every new deposit request must emit an `admin_events` row (`id > since_id`) returned by `GET /admin/alerts/poll?since_id=N` in <5ms so the iPhone app never misses or duplicates notifications.

---

### Task 1: NexusBlx PHP 8 + SQLite WAL Backend API (`api/index.php`) via TDD

**Files:**
- Create: `api/.htaccess`, `api/config.sample.php`, `api/index.php`
- Test: `tests/test_nexusblx_api.php`

**Interfaces:**
- Produces HTTP JSON routes (`?route=...`):
  - Public: `GET /health`, `GET /store/bootstrap` (categories, products, robux_tiers, vault_counts, recent_orders, recent_deposits, top_depositors, reviews, bank_config, announcement, app_download), `GET /roblox/lookup?username=...`
  - Auth: `POST /auth/register`, `POST /auth/login`, `GET /auth/me` (note: first registered account or default seeded `admin` account has `role = 'admin'`; admin password configurable via `/admin/settings`)
  - Customer Orders & Wallet: `POST /orders/robux`, `POST /orders/boost`, `POST /orders/vault`, `GET /orders/my`, `POST /orders/review`, `POST /wallet/deposit`, `GET /wallet/history`, `GET /support/messages`, `POST /support/send`
  - Admin & iOS 24/7 Alerts: `GET /admin/alerts/poll?since_id=0`, `GET /admin/dashboard`, `POST /admin/orders/update` (`status`: `processing`|`completed`|`cancelled`, optional `admin_note`, `proof_image_b64`), `POST /admin/deposits/decide` (`action`: `approve`|`reject`), `POST /admin/users/adjust-balance`, `POST /admin/products/save`, `POST /admin/products/delete`, `POST /admin/vault/import`, `POST /admin/settings/save`, `POST /admin/support/reply`

- [ ] **Step 1: Write comprehensive failing TDD suite `tests/test_nexusblx_api.php`** covering all routes + all 5 Review Focus edge cases (insufficient balance, atomic vault delivery & stock=0 rejection, AES-256-GCM encryption at rest in SQLite, idempotent deposit approve & order cancel auto-refund, monotonic `/admin/alerts/poll` events, verified-order review check, and Roblox tax calculation `ceil(robux / 0.7)`).
- [ ] **Step 2: Run test to verify RED (`php tests/test_nexusblx_api.php` fails because `api/index.php` does not exist yet).**
- [ ] **Step 3: Implement `api/.htaccess`, `api/config.sample.php`, and `api/index.php` with seeded realistic Blox Fruits / Robux / Account Vault catalog.**
- [ ] **Step 4: Run `php -l api/index.php` and `php tests/test_nexusblx_api.php` -> verify 100% GREEN.**

---

### Task 2: NexusBlx Gaming OLED Web Storefront & Admin Command Center (`index.html`)

**Files:**
- Modify: `index.html` (complete replacement with NexusBlx Gaming OLED SPA)
- Test: `tests/test_nexusblx_web.py` (DOM, CSS tokens, SVG-only icons, API endpoint wiring, VietQR builder, 30% tax math, XSS escaping checks)

**Interfaces:**
- Consumes all `api/index.php?route=...` routes from Task 1.
- Exposes direct iOS `.ipa` download CTA (`https://nexusaivn.site/downloads/NexusBlx-iOS-v1.0.0.ipa`) + QR code modal.

- [ ] **Step 1: Write failing verification test `tests/test_nexusblx_web.py`** asserting Gaming OLED CSS tokens (`#0F0F23`, `#7C3AED`, `#F43F5E`, `Chakra Petch`), all 6 customer views (Home/Catalog, Robux 120h & Group Configurator, Blox Fruits Boosting 4-step Wizard, Auto-Account/Script Vault, VietQR/Card Top-Up & Ledger, My Orders/Proof Viewer & Support Chat), full Admin Command Center modal/drawer, and zero leftover `SuperApp` strings.
- [ ] **Step 2: Run `python3 tests/test_nexusblx_web.py` to verify RED.**
- [ ] **Step 3: Implement `index.html` cleanly with responsive mobile/desktop layout and real-time polling.**
- [ ] **Step 4: Run `python3 tests/test_nexusblx_web.py` + live curl against local PHP server -> verify 100% GREEN.**

---

### Task 3: Native SwiftUI iOS App (`NexusBlx` 2-in-1 Store + 24/7 Order Alert `.ipa`)

**Files (in `/home/antigravity/super-app-ios`):**
- Modify: `ios-app/project.yml`, `ios-app/Info.plist`, `.github/workflows/build-ipa.yml`
- Replace `ios-app/Sources/*.swift` with clean modular NexusBlx SwiftUI sources:
  - `NexusBlxApp.swift` (root `TabView` + foreground/background lifecycle hooks)
  - `Models.swift` (`Codable` store, order, deposit, alert, user, chat models)
  - `NexusAPI.swift` (persistent HTTP/2 `URLSession` client talking to `https://nexusaivn.site/api/index.php`)
  - `OrderAlertEngine.swift` (24/7 background silent-audio keep-alive + `BGAppRefreshTask` + synthesized stereo "Ting-Ting!" cash-register WAV chime + `UNUserNotificationCenter` instant local banner/sound notifications whenever `/admin/alerts/poll` returns new orders or deposits + interactive "Test Order Alert" button)
  - `StorefrontViews.swift` (Home Ticker & Featured Grid, Robux 120h Configurator with real Roblox Avatar lookup & 30% tax calculator, 4-step Boosting Wizard, Instant Account/Key Vault)
  - `WalletAndOrdersViews.swift` (VietQR dynamic QR image + 1-tap copy bank details + Card Top-Up, My Orders with Proof Image viewer & 1-tap copy delivered Account/Key, 2-way Live Support Chat)
  - `AdminCenterView.swift` (Real-time Order Queue with 1-tap copy Roblox User/Pass/2FA, `PhotosPicker` completion proof upload, 1-tap Complete / Cancel+Refund, 1-tap Deposit Approve/Reject, Robux Rate & Stock quick editor, Vault bulk importer, 24/7 Background Alert toggle & sound test)

- [ ] **Step 1: Update `project.yml`, `Info.plist` (`NexusBlx`, `1.0.0`, `UIBackgroundModes: [audio, fetch, processing]`), SwiftUI sources, and `.github/workflows/build-ipa.yml` (pure SwiftUI Xcode archive -> `NexusBlx-iOS-v1.0.0.ipa`).**
- [ ] **Step 2: Commit & trigger `build-ipa.yml` on macOS M1 (`macos-15`), watch until `success`, pull & verify `.ipa` (`Info.plist`, Mach-O arm64 symbols).**

---

### Task 4: Direct Deployment & Live End-to-End Verification on `https://nexusaivn.site/`

**Files (in `/home/antigravity/tuandat-portfolio-vercel`):**
- Modify: `.github/workflows/deploy-x10hosting.yml` (upload `index.html`, `api/*`, `downloads/NexusBlx-iOS-v1.0.0.ipa`, clean up old `superapp-api` / old `SuperApp-*` downloads on FTPS, and run live E2E verification against `https://nexusaivn.site/`)
- Update URL artifacts (`Live_nexusaivn_site.url.json`, `NexusBlx_iOS_IPA_Download.url.json`, clean up obsolete `SuperApp_*` URL artifacts).

- [ ] **Step 1: Copy verified `NexusBlx-iOS-v1.0.0.ipa` into `downloads/`, update `deploy-x10hosting.yml`, re-run full local TDD suites (`test_nexusblx_api.php` + `test_nexusblx_web.py`).**
- [ ] **Step 2: Push to `feat/web-v24`, watch FTPS deploy workflow to `success`, and confirm `LIVE 100% OK` HTTP 200 on Web, API `/store/bootstrap`, and `NexusBlx-iOS-v1.0.0.ipa`.**
