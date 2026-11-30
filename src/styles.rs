//! Complete editorial CSS design system authored and injected directly from Rust WASM.
//! Palette: Forged Oxide (Dark default) & Archival Blueprint Paper (Light mode).

pub const APP_CSS: &str = r#"
:root,
html[data-theme="dark"] {
  color-scheme: dark;
  --bg: #11100F;
  --bg-elevated: #1A1816;
  --bg-subtle: #221F1C;
  --bg-code: #141311;
  --ink: #F2EEE8;
  --ink-secondary: #B4ADA4;
  --ink-muted: #7F786F;
  --line: rgba(242, 238, 232, 0.10);
  --line-strong: rgba(242, 238, 232, 0.22);
  --oxide: #D85E32;
  --oxide-hover: #E76E42;
  --oxide-soft: rgba(216, 94, 50, 0.13);
  --moss: #3FA375;
  --moss-soft: rgba(63, 163, 117, 0.14);
  --amber: #D99B38;
  --header-glass: rgba(17, 16, 15, 0.86);
  --backdrop: rgba(8, 7, 6, 0.72);
  --shadow-card: 0 18px 42px rgba(0, 0, 0, 0.34);
  --font-display: 'Fraunces', Georgia, serif;
  --font-sans: 'Be Vietnam Pro', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
  --font-mono: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
  --container: 1200px;
  --gutter: clamp(16px, 3vw, 36px);
  --ease: cubic-bezier(0.22, 1, 0.36, 1);
}

html[data-theme="light"] {
  color-scheme: light;
  --bg: #F7F4EE;
  --bg-elevated: #FFFFFF;
  --bg-subtle: #EDE8DF;
  --bg-code: #1B1917;
  --ink: #171513;
  --ink-secondary: #565049;
  --ink-muted: #7D766D;
  --line: rgba(23, 21, 19, 0.11);
  --line-strong: rgba(23, 21, 19, 0.24);
  --oxide: #B9441D;
  --oxide-hover: #9E3714;
  --oxide-soft: rgba(185, 68, 29, 0.09);
  --moss: #237A53;
  --moss-soft: rgba(35, 122, 83, 0.11);
  --amber: #B27615;
  --header-glass: rgba(247, 244, 238, 0.88);
  --backdrop: rgba(17, 16, 15, 0.52);
  --shadow-card: 0 14px 36px rgba(23, 21, 19, 0.08);
}

*, *::before, *::after { box-sizing: border-box; }
html { scroll-behavior: smooth; }
body {
  margin: 0;
  background-color: var(--bg);
  color: var(--ink);
  font-family: var(--font-sans);
  font-size: 14.5px;
  line-height: 1.65;
  -webkit-font-smoothing: antialiased;
  overflow-x: hidden;
}
body.modal-open { overflow: hidden; }
a { color: inherit; text-decoration: none; }
button, input, textarea { font: inherit; color: inherit; }
button { background: none; border: 0; padding: 0; cursor: pointer; }
:focus-visible { outline: 2px solid var(--oxide); outline-offset: 2px; }

.container {
  width: 100%;
  max-width: var(--container);
  margin: 0 auto;
  padding-inline: var(--gutter);
}

.mono {
  font-family: var(--font-mono);
  font-variant-numeric: tabular-nums;
}

/* ---------- Header ---------- */
.site-header {
  position: sticky;
  top: 0;
  z-index: 40;
  height: 66px;
  background: var(--header-glass);
  backdrop-filter: blur(14px);
  -webkit-backdrop-filter: blur(14px);
  border-bottom: 1px solid var(--line);
}

.header-inner {
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.brand-lockup {
  display: inline-flex;
  align-items: center;
  gap: 11px;
  min-width: 0;
}

.brand-glyph {
  width: 34px;
  height: 34px;
  border-radius: 6px;
  background: var(--oxide);
  color: #FFFFFF;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-family: var(--font-mono);
  font-size: 13px;
  font-weight: 700;
  flex-shrink: 0;
}

.brand-meta {
  display: flex;
  flex-direction: column;
  line-height: 1.15;
}

.brand-name {
  font-weight: 700;
  font-size: 14.5px;
  letter-spacing: -0.01em;
}

.brand-sub {
  font-family: var(--font-mono);
  font-size: 10.5px;
  color: var(--ink-muted);
}

.nav-links {
  display: flex;
  align-items: center;
  gap: 24px;
}

.nav-link {
  font-size: 13px;
  font-weight: 500;
  color: var(--ink-secondary);
  padding: 6px 0;
  position: relative;
  transition: color 0.2s ease;
  white-space: nowrap;
}

.nav-link::after {
  content: "";
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
  height: 1.5px;
  background: var(--oxide);
  transform: scaleX(0);
  transform-origin: left;
  transition: transform 0.25s var(--ease);
}

.nav-link:hover { color: var(--ink); }
.nav-link:hover::after { transform: scaleX(1); }

.header-actions {
  display: flex;
  align-items: center;
  gap: 8px;
}

.runtime-chip {
  font-family: var(--font-mono);
  font-size: 11px;
  padding: 5px 10px;
  border-radius: 4px;
  background: var(--moss-soft);
  color: var(--moss);
  border: 1px solid rgba(63, 163, 117, 0.24);
  white-space: nowrap;
}

.icon-btn {
  width: 36px;
  height: 36px;
  border-radius: 6px;
  border: 1px solid var(--line);
  background: var(--bg-elevated);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: border-color 0.2s ease, background-color 0.2s ease;
}

.icon-btn:hover {
  border-color: var(--line-strong);
  background: var(--bg-subtle);
}

.mobile-menu-btn { display: none; }

/* ---------- Buttons ---------- */
.btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 12px 22px;
  border-radius: 6px;
  font-size: 13px;
  font-weight: 600;
  transition: background-color 0.2s ease, border-color 0.2s ease, transform 0.16s var(--ease);
  white-space: nowrap;
}

.btn:active { transform: scale(0.98); }

.btn-primary {
  background: var(--oxide);
  color: #FFFFFF;
  border: 1px solid var(--oxide);
}

.btn-primary:hover {
  background: var(--oxide-hover);
  border-color: var(--oxide-hover);
}

.btn-secondary {
  background: var(--bg-elevated);
  color: var(--ink);
  border: 1px solid var(--line-strong);
}

.btn-secondary:hover {
  background: var(--bg-subtle);
  border-color: var(--ink-secondary);
}

.btn-sm {
  padding: 8px 14px;
  font-size: 12px;
}

/* ---------- Hero ---------- */
.hero {
  padding: clamp(44px, 7vw, 88px) 0 clamp(40px, 6vw, 72px);
  border-bottom: 1px solid var(--line);
}

.hero-grid {
  display: grid;
  grid-template-columns: 1.15fr 0.85fr;
  gap: clamp(28px, 4.5vw, 56px);
  align-items: center;
}

.kicker {
  font-family: var(--font-mono);
  font-size: 11.5px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--oxide);
  margin: 0 0 14px;
}

.hero-title {
  font-family: var(--font-display);
  font-size: clamp(34px, 4.8vw, 58px);
  font-weight: 500;
  line-height: 1.07;
  letter-spacing: -0.02em;
  margin: 0 0 20px;
}

.hero-lead {
  font-size: 15.5px;
  line-height: 1.72;
  color: var(--ink-secondary);
  margin: 0 0 28px;
  max-width: 560px;
}

.hero-cta {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-bottom: 32px;
}

.stats-row {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 12px;
  padding-top: 24px;
  border-top: 1px solid var(--line);
}

.stat-card {
  background: var(--bg-elevated);
  border: 1px solid var(--line);
  border-radius: 6px;
  padding: 14px 14px 12px;
}

.stat-value {
  font-family: var(--font-mono);
  font-size: 20px;
  font-weight: 700;
  color: var(--ink);
  line-height: 1.15;
}

.stat-label {
  font-size: 12px;
  font-weight: 600;
  margin-top: 4px;
}

.stat-note {
  font-size: 11px;
  color: var(--ink-muted);
  margin-top: 2px;
}

/* ---------- Live Rust WASM Canvas Card ---------- */
.canvas-panel {
  background: var(--bg-elevated);
  border: 1px solid var(--line);
  border-radius: 10px;
  overflow: hidden;
  box-shadow: var(--shadow-card);
}

.canvas-head {
  padding: 12px 16px;
  border-bottom: 1px solid var(--line);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  font-family: var(--font-mono);
  font-size: 11.5px;
  color: var(--ink-secondary);
}

.canvas-head strong {
  color: var(--ink);
  font-weight: 600;
}

.canvas-stage {
  position: relative;
  width: 100%;
  aspect-ratio: 4 / 3.4;
  background: var(--bg-subtle);
}

#rust-canvas {
  width: 100%;
  height: 100%;
  display: block;
  cursor: crosshair;
}

.canvas-foot {
  padding: 11px 16px;
  border-top: 1px solid var(--line);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
  font-size: 12px;
  color: var(--ink-muted);
}

/* ---------- Sections ---------- */
.section {
  padding: clamp(54px, 7vw, 88px) 0;
  border-bottom: 1px solid var(--line);
}

.section-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 20px;
  flex-wrap: wrap;
  margin-bottom: 32px;
}

.section-title {
  font-family: var(--font-display);
  font-size: clamp(28px, 3.6vw, 42px);
  font-weight: 500;
  line-height: 1.12;
  letter-spacing: -0.02em;
  margin: 0;
}

.section-desc {
  margin: 8px 0 0;
  color: var(--ink-secondary);
  max-width: 560px;
  font-size: 14.5px;
}

/* ---------- Skills & Live Rust WASM Benchmark ---------- */
.skills-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 20px;
  margin-bottom: 28px;
}

.skill-card {
  background: var(--bg-elevated);
  border: 1px solid var(--line);
  border-radius: 8px;
  padding: 24px;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.skill-code {
  font-family: var(--font-mono);
  font-size: 11px;
  color: var(--oxide);
  letter-spacing: 0.14em;
}

.skill-card h3 {
  margin: 0;
  font-size: 17px;
  font-weight: 700;
}

.skill-card p {
  margin: 0;
  font-size: 13px;
  color: var(--ink-secondary);
}

.skill-meters {
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin-top: 4px;
}

.meter-row {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.meter-top {
  display: flex;
  justify-content: space-between;
  font-size: 12.5px;
}

.meter-top span:last-child {
  font-family: var(--font-mono);
  color: var(--ink-muted);
  font-size: 11.5px;
}

.meter-track {
  height: 4px;
  background: var(--bg-subtle);
  border-radius: 999px;
  overflow: hidden;
}

.meter-fill {
  height: 100%;
  background: var(--oxide);
  border-radius: 999px;
}

/* Benchmark Lab Card */
.bench-panel {
  background: var(--bg-elevated);
  border: 1px solid var(--line);
  border-radius: 8px;
  padding: 24px;
  display: grid;
  grid-template-columns: 1fr auto;
  gap: 20px;
  align-items: center;
}

.bench-metrics {
  grid-column: 1 / -1;
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 12px;
  padding-top: 16px;
  border-top: 1px solid var(--line);
}

.bench-box {
  background: var(--bg-subtle);
  border: 1px solid var(--line);
  border-radius: 6px;
  padding: 13px 14px;
}

.bench-box small {
  display: block;
  font-size: 11px;
  color: var(--ink-muted);
  margin-bottom: 4px;
}

.bench-box strong {
  display: block;
  font-family: var(--font-mono);
  font-size: 16px;
  color: var(--ink);
}

.bench-box span {
  display: block;
  font-family: var(--font-mono);
  font-size: 11px;
  color: var(--moss);
  margin-top: 3px;
}

/* ---------- Projects Grid & Filter ---------- */
.filter-bar {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.filter-btn {
  padding: 8px 14px;
  font-size: 12.5px;
  font-weight: 500;
  border-radius: 6px;
  border: 1px solid var(--line);
  background: var(--bg-elevated);
  color: var(--ink-secondary);
  transition: all 0.2s ease;
}

.filter-btn:hover {
  color: var(--ink);
  border-color: var(--line-strong);
}

.filter-btn.is-active {
  background: var(--oxide);
  color: #FFFFFF;
  border-color: var(--oxide);
}

.projects-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 20px;
}

.project-card {
  background: var(--bg-elevated);
  border: 1px solid var(--line);
  border-radius: 8px;
  padding: 24px;
  display: flex;
  flex-direction: column;
  gap: 13px;
  transition: transform 0.24s var(--ease), border-color 0.24s ease, box-shadow 0.24s ease;
  cursor: pointer;
  text-align: left;
}

.project-card:hover {
  transform: translateY(-4px);
  border-color: var(--line-strong);
  box-shadow: var(--shadow-card);
}

.project-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  font-family: var(--font-mono);
  font-size: 11px;
  color: var(--ink-muted);
}

.project-metric {
  color: var(--moss);
  background: var(--moss-soft);
  padding: 3px 8px;
  border-radius: 4px;
  font-size: 11px;
}

.project-card h3 {
  margin: 0;
  font-size: 18px;
  font-weight: 700;
  line-height: 1.3;
}

.project-card p {
  margin: 0;
  font-size: 13.5px;
  color: var(--ink-secondary);
  line-height: 1.65;
  flex: 1;
}

.tag-row {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.tag {
  font-family: var(--font-mono);
  font-size: 11px;
  padding: 3px 8px;
  border-radius: 4px;
  background: var(--bg-subtle);
  color: var(--ink-secondary);
  border: 1px solid var(--line);
}

.project-foot {
  padding-top: 12px;
  border-top: 1px solid var(--line);
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 12.5px;
  font-weight: 600;
  color: var(--oxide);
}

/* ---------- Interactive Rust CLI Terminal ---------- */
.terminal-shell {
  background: var(--bg-code);
  color: #EAE4DC;
  border: 1px solid var(--line-strong);
  border-radius: 10px;
  overflow: hidden;
  box-shadow: var(--shadow-card);
}

.terminal-bar {
  padding: 11px 16px;
  background: rgba(255, 255, 255, 0.04);
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  font-family: var(--font-mono);
  font-size: 11.5px;
  color: #A29B92;
}

.terminal-dots {
  display: inline-flex;
  gap: 7px;
}

.terminal-dots span {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.18);
}

.terminal-dots span:first-child { background: #D85E32; }
.terminal-dots span:nth-child(2) { background: #D99B38; }
.terminal-dots span:nth-child(3) { background: #3FA375; }

.terminal-output {
  padding: 18px 20px;
  min-height: 230px;
  max-height: 360px;
  overflow-y: auto;
  font-family: var(--font-mono);
  font-size: 12.5px;
  line-height: 1.65;
  white-space: pre-wrap;
  word-break: break-word;
}

.term-line-cmd { color: #E76E42; font-weight: 600; }
.term-line-out { color: #DFD9D0; margin-bottom: 12px; }

.terminal-input-row {
  padding: 12px 20px;
  border-top: 1px solid rgba(255, 255, 255, 0.08);
  display: flex;
  align-items: center;
  gap: 10px;
  font-family: var(--font-mono);
  font-size: 13px;
}

.terminal-prompt {
  color: #3FA375;
  white-space: nowrap;
  font-weight: 600;
}

.terminal-input {
  flex: 1;
  background: transparent;
  border: 0;
  color: #FFFFFF;
  min-width: 0;
}

.terminal-input:focus { outline: none; }

.terminal-chips {
  padding: 10px 20px 14px;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  border-top: 1px solid rgba(255, 255, 255, 0.06);
}

.term-chip {
  font-family: var(--font-mono);
  font-size: 11.5px;
  padding: 5px 10px;
  border-radius: 4px;
  background: rgba(255, 255, 255, 0.06);
  color: #D7D1C8;
  border: 1px solid rgba(255, 255, 255, 0.12);
  transition: background-color 0.18s ease, border-color 0.18s ease;
}

.term-chip:hover {
  background: rgba(216, 94, 50, 0.22);
  border-color: #D85E32;
  color: #FFFFFF;
}

/* ---------- Journey Timeline ---------- */
.timeline {
  display: grid;
  gap: 16px;
}

.milestone-card {
  background: var(--bg-elevated);
  border: 1px solid var(--line);
  border-radius: 8px;
  padding: 22px 24px;
  display: grid;
  grid-template-columns: 180px 1fr;
  gap: 20px;
  align-items: start;
}

.milestone-period {
  font-family: var(--font-mono);
  font-size: 12px;
  color: var(--oxide);
  font-weight: 600;
  padding-top: 3px;
}

.milestone-card h3 {
  margin: 0 0 4px;
  font-size: 17px;
  font-weight: 700;
}

.milestone-org {
  font-size: 13px;
  color: var(--ink-muted);
  margin-bottom: 10px;
}

.milestone-card p {
  margin: 0 0 12px;
  font-size: 13.5px;
  color: var(--ink-secondary);
}

/* ---------- Contact Section ---------- */
.contact-grid {
  display: grid;
  grid-template-columns: 0.95fr 1.05fr;
  gap: 28px;
  align-items: start;
}

.contact-info-card,
.contact-form-card {
  background: var(--bg-elevated);
  border: 1px solid var(--line);
  border-radius: 8px;
  padding: 26px;
}

.info-list {
  display: grid;
  gap: 14px;
  margin-top: 18px;
}

.info-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding-bottom: 12px;
  border-bottom: 1px solid var(--line);
  font-size: 13.5px;
}

.info-row:last-child { border-bottom: 0; padding-bottom: 0; }
.info-row span:first-child { color: var(--ink-muted); }

.form-stack {
  display: grid;
  gap: 14px;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.field label {
  font-size: 12.5px;
  font-weight: 600;
  color: var(--ink-secondary);
}

.input-box {
  width: 100%;
  background: var(--bg);
  border: 1px solid var(--line-strong);
  border-radius: 6px;
  padding: 11px 13px;
  font-size: 13.5px;
  color: var(--ink);
  transition: border-color 0.2s ease;
}

.input-box:focus {
  outline: none;
  border-color: var(--oxide);
}

.sent-messages {
  margin-top: 18px;
  padding-top: 16px;
  border-top: 1px solid var(--line);
  display: grid;
  gap: 10px;
}

.msg-pill {
  background: var(--bg-subtle);
  border: 1px solid var(--line);
  border-radius: 6px;
  padding: 10px 12px;
  font-size: 12.5px;
}

/* ---------- Modal & Mobile Drawer ---------- */
.modal-backdrop {
  position: fixed;
  inset: 0;
  z-index: 60;
  background: var(--backdrop);
  display: none;
  align-items: center;
  justify-content: center;
  padding: 18px;
}

.modal-backdrop.is-open { display: flex; }

.modal-box {
  width: 100%;
  max-width: 680px;
  max-height: 88vh;
  overflow-y: auto;
  background: var(--bg-elevated);
  border: 1px solid var(--line-strong);
  border-radius: 10px;
  padding: 28px;
  box-shadow: var(--shadow-card);
  position: relative;
}

.modal-close {
  position: absolute;
  top: 18px;
  right: 18px;
  width: 34px;
  height: 34px;
  border-radius: 6px;
  border: 1px solid var(--line);
  background: var(--bg-subtle);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 18px;
}

.modal-close:hover {
  border-color: var(--oxide);
  color: var(--oxide);
}

.mobile-drawer {
  position: fixed;
  top: 66px;
  left: 0;
  right: 0;
  z-index: 50;
  background: var(--bg-elevated);
  border-bottom: 1px solid var(--line-strong);
  padding: 16px var(--gutter) 20px;
  display: none;
  flex-direction: column;
  gap: 8px;
}

.mobile-drawer.is-open { display: flex; }

.mobile-drawer a {
  padding: 10px 12px;
  border-radius: 6px;
  background: var(--bg-subtle);
  font-size: 13.5px;
  font-weight: 500;
}

/* ---------- Footer & Toast ---------- */
.site-footer {
  padding: 32px 0;
  font-size: 12.5px;
  color: var(--ink-muted);
}

.footer-inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px;
}

.toast {
  position: fixed;
  bottom: 22px;
  right: 22px;
  z-index: 80;
  background: var(--ink);
  color: var(--bg);
  padding: 11px 16px;
  border-radius: 6px;
  font-size: 13px;
  font-weight: 500;
  box-shadow: var(--shadow-card);
  opacity: 0;
  transform: translateY(14px);
  pointer-events: none;
  transition: opacity 0.22s ease, transform 0.24s var(--ease);
  max-width: calc(100vw - 32px);
}

.toast.is-show {
  opacity: 1;
  transform: translateY(0);
}

/* ---------- Responsive ---------- */
@media (max-width: 1020px) {
  .hero-grid,
  .skills-grid,
  .projects-grid,
  .contact-grid {
    grid-template-columns: 1fr;
  }
  .stats-row,
  .bench-metrics {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 780px) {
  .nav-links,
  .runtime-chip {
    display: none;
  }
  .mobile-menu-btn {
    display: inline-flex;
  }
  .milestone-card {
    grid-template-columns: 1fr;
    gap: 8px;
  }
  .bench-panel {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 520px) {
  .stats-row,
  .bench-metrics {
    grid-template-columns: 1fr;
  }
  .modal-box {
    padding: 20px;
  }
}
"#;
