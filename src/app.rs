//! 100% Pure Rust WebAssembly UI & interactive controller (zero hand-written JS app logic).

use std::cell::RefCell;
use std::rc::Rc;
use wasm_bindgen::prelude::*;
use wasm_bindgen::JsCast;
use web_sys::{
    Document, Event, HtmlElement, HtmlInputElement, HtmlTextAreaElement, KeyboardEvent, SubmitEvent,
};

use crate::bench::run_full_suite;
use crate::canvas::mount_canvas;
use crate::data::{
    Project, ProjectCategory, MILESTONES, PROFILE, PROJECTS, SKILL_GROUPS, STATS,
};
use crate::styles::APP_CSS;
use crate::terminal::{eval_command, TerminalAction};

struct AppState {
    active_category: ProjectCategory,
    is_light: bool,
    mobile_open: bool,
    terminal_lines: Vec<(String, String)>,
    sent_messages: Vec<(String, String, String)>,
}

impl AppState {
    fn new(is_light: bool) -> Self {
        Self {
            active_category: ProjectCategory::All,
            is_light,
            mobile_open: false,
            terminal_lines: vec![(
                "neofetch".to_string(),
                match eval_command("neofetch") {
                    TerminalAction::Print(s) => s,
                    _ => String::new(),
                },
            )],
            sent_messages: Vec::new(),
        }
    }
}

fn escape_html(raw: &str) -> String {
    let mut out = String::with_capacity(raw.len());
    for ch in raw.chars() {
        match ch {
            '&' => out.push_str("&amp;"),
            '<' => out.push_str("&lt;"),
            '>' => out.push_str("&gt;"),
            '"' => out.push_str("&quot;"),
            '\'' => out.push_str("&#39;"),
            _ => out.push(ch),
        }
    }
    out
}

fn document() -> Document {
    web_sys::window()
        .expect("window")
        .document()
        .expect("document")
}

fn perf_now() -> f64 {
    web_sys::window()
        .and_then(|w| w.performance())
        .map(|p| p.now())
        .unwrap_or(0.0)
}

fn get_storage(key: &str) -> Option<String> {
    web_sys::window()?
        .local_storage()
        .ok()??
        .get_item(key)
        .ok()?
}

fn set_storage(key: &str, val: &str) {
    if let Some(Ok(Some(st))) = web_sys::window().map(|w| w.local_storage()) {
        let _ = st.set_item(key, val);
    }
}

fn show_toast(msg: &str) {
    let doc = document();
    if let Some(el) = doc.get_element_by_id("rust-toast") {
        el.set_text_content(Some(msg));
        let _ = el.class_list().add_1("is-show");
        let el_clone = el.clone();
        let cb = Closure::<dyn FnMut()>::once(move || {
            let _ = el_clone.class_list().remove_1("is-show");
        });
        if let Some(w) = web_sys::window() {
            let _ = w.set_timeout_with_callback_and_timeout_and_arguments_0(
                cb.as_ref().unchecked_ref(),
                2600,
            );
        }
        cb.forget();
    }
}

fn apply_theme(is_light: bool) {
    let doc = document();
    let theme = if is_light { "light" } else { "dark" };
    if let Some(root) = doc.document_element() {
        let _ = root.set_attribute("data-theme", theme);
    }
    set_storage("rust_gtbt_theme", theme);
    if let Some(btn) = doc.get_element_by_id("btn-theme") {
        btn.set_text_content(Some(if is_light { "🌙" } else { "☀" }));
        let _ = btn.set_attribute(
            "title",
            if is_light {
                "Chuyển sang chế độ Tối (Foundry)"
            } else {
                "Chuyển sang chế độ Sáng (Blueprint)"
            },
        );
    }
}

fn render_project_cards(cat: ProjectCategory) -> String {
    let mut html = String::new();
    for p in PROJECTS {
        if cat != ProjectCategory::All && p.category != cat {
            continue;
        }
        let tags: String = p
            .stack
            .iter()
            .map(|t| format!(r#"<span class="tag">{}</span>"#, escape_html(t)))
            .collect();

        html.push_str(&format!(
            r#"<button type="button" class="project-card" data-project-id="{id}">
              <div class="project-top">
                <span>{code} · {year}</span>
                <span class="project-metric">{metric}</span>
              </div>
              <h3>{title}</h3>
              <p>{tagline}</p>
              <div class="tag-row">{tags}</div>
              <div class="project-foot">
                <span>Xem kiến trúc &amp; Case Study</span>
                <span>&rarr;</span>
              </div>
            </button>"#,
            id = p.id,
            code = p.code,
            year = p.year,
            metric = escape_html(p.metric),
            title = escape_html(p.title),
            tagline = escape_html(p.tagline),
            tags = tags,
        ));
    }
    html
}

fn render_terminal_html(lines: &[(String, String)]) -> String {
    let mut out = String::new();
    for (cmd, res) in lines {
        out.push_str(&format!(
            r#"<div class="term-line-cmd">tuandat@rust-wasm:~$ {}</div>"#,
            escape_html(cmd)
        ));
        if !res.is_empty() {
            out.push_str(&format!(
                r#"<div class="term-line-out">{}</div>"#,
                escape_html(res)
            ));
        }
    }
    out
}

fn render_messages_html(msgs: &[(String, String, String)]) -> String {
    if msgs.is_empty() {
        return String::new();
    }
    let mut html = String::from(
        r#"<div class="sent-messages"><div class="mono" style="font-size:11px; color:var(--moss);">TIN NHẮN ĐÃ LƯU TRONG PHIÊN RUST WASM</div>"#,
    );
    for (name, email, body) in msgs {
        html.push_str(&format!(
            r#"<div class="msg-pill"><strong>{}</strong> <span class="mono" style="color:var(--ink-muted);">({})</span><div style="color:var(--ink-secondary); margin-top:4px;">{}</div></div>"#,
            escape_html(name),
            escape_html(email),
            escape_html(body)
        ));
    }
    html.push_str("</div>");
    html
}

fn render_modal_project(p: &Project) -> String {
    let tags: String = p
        .stack
        .iter()
        .map(|t| format!(r#"<span class="tag">{}</span>"#, escape_html(t)))
        .collect();
    let bullets: String = p
        .highlights
        .iter()
        .map(|h| format!(r#"<li style="margin-bottom:6px;">{}</li>"#, escape_html(h)))
        .collect();

    format!(
        r#"<button type="button" class="modal-close" id="btn-close-modal" aria-label="Đóng cửa sổ">&times;</button>
        <p class="kicker" style="margin-bottom:8px;">{code} · {cat} · {year}</p>
        <h2 class="section-title" style="font-size:30px; margin-bottom:10px;">{title}</h2>
        <div class="tag-row" style="margin-bottom:18px;">
          <span class="project-metric">{metric}</span>
          {tags}
        </div>
        <p style="color:var(--ink-secondary); margin:0 0 18px;">{summary}</p>
        <div style="background:var(--bg-subtle); border:1px solid var(--line); border-radius:6px; padding:16px; margin-bottom:18px;">
          <div class="mono" style="font-size:11px; color:var(--oxide); margin-bottom:6px;">KIẾN TRÚC KỸ THUẬT</div>
          <p style="margin:0; font-size:13.5px; color:var(--ink);">{arch}</p>
        </div>
        <div class="mono" style="font-size:11px; color:var(--ink-muted); margin-bottom:8px;">ĐIỂM NỔI BẬT</div>
        <ul style="margin:0 0 22px; padding-left:18px; color:var(--ink-secondary); font-size:13.5px;">{bullets}</ul>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
          <a href="{gh}/{repo}" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">Xem trên GitHub &rarr;</a>
          <button type="button" class="btn btn-secondary btn-sm" id="btn-close-modal-foot">Đóng</button>
        </div>"#,
        code = p.code,
        cat = p.category.label(),
        year = p.year,
        title = escape_html(p.title),
        metric = escape_html(p.metric),
        tags = tags,
        summary = escape_html(p.summary),
        arch = escape_html(p.architecture),
        bullets = bullets,
        gh = PROFILE.github_url,
        repo = p.repo_label,
    )
}

fn open_project_modal(project_id: &str) {
    let doc = document();
    let Some(p) = PROJECTS.iter().find(|item| item.id == project_id) else {
        return;
    };
    if let Some(box_el) = doc.get_element_by_id("modal-box") {
        box_el.set_inner_html(&render_modal_project(p));
    }
    if let Some(bd) = doc.get_element_by_id("modal-backdrop") {
        let _ = bd.class_list().add_1("is-open");
    }
    if let Some(body) = doc.body() {
        let _ = body.class_list().add_1("modal-open");
    }

    for close_id in ["btn-close-modal", "btn-close-modal-foot"] {
        if let Some(btn) = doc.get_element_by_id(close_id) {
            let cb = Closure::<dyn FnMut()>::once(close_modal);
            let _ = btn.add_event_listener_with_callback("click", cb.as_ref().unchecked_ref());
            cb.forget();
        }
    }
}

fn close_modal() {
    let doc = document();
    if let Some(bd) = doc.get_element_by_id("modal-backdrop") {
        let _ = bd.class_list().remove_1("is-open");
    }
    if let Some(body) = doc.body() {
        let _ = body.class_list().remove_1("modal-open");
    }
}

fn run_and_render_benchmark() -> String {
    let report = run_full_suite(perf_now);
    let doc = document();
    if let Some(host) = doc.get_element_by_id("bench-metrics") {
        host.set_inner_html(&format!(
            r#"<div class="bench-box">
                <small>Sieve Số Nguyên Tố (0..{pl})</small>
                <strong>{pf} primes</strong>
                <span>{pms:.2} ms (Rust WASM)</span>
              </div>
              <div class="bench-box">
                <small>Pure Rust SHA-256 ({sr} vòng)</small>
                <strong>0x{sh}…</strong>
                <span>{sms:.2} ms</span>
              </div>
              <div class="bench-box">
                <small>Nhân Ma Trận f64 ({md}&times;{md})</small>
                <strong>{mc:.0}</strong>
                <span>{mms:.2} ms</span>
              </div>
              <div class="bench-box">
                <small>Tổng Thời Gian Thực Thi</small>
                <strong style="color:var(--oxide);">{tot:.2} ms</strong>
                <span>Zero-GC Linear Memory</span>
              </div>"#,
            pl = report.primes_limit,
            pf = report.primes_found,
            pms = report.primes_ms,
            sr = report.sha_rounds,
            sh = report.sha_hex_prefix,
            sms = report.sha_ms,
            md = report.matrix_dim,
            mc = report.matrix_checksum,
            mms = report.matrix_ms,
            tot = report.total_ms,
        ));
    }
    format!(
        "Rust WASM Benchmark hoan tat trong {:.2} ms!\n  - Sieve(250,000): {} so nguyen to ({:.2} ms)\n  - SHA-256 x 18,000: 0x{}... ({:.2} ms)\n  - Matrix 80x80 f64: checksum {:.0} ({:.2} ms)",
        report.total_ms,
        report.primes_found,
        report.primes_ms,
        report.sha_hex_prefix,
        report.sha_ms,
        report.matrix_checksum,
        report.matrix_ms
    )
}

fn build_shell_html(state: &AppState) -> String {
    let stats_html: String = STATS
        .iter()
        .map(|s| {
            format!(
                r#"<div class="stat-card">
                  <div class="stat-value">{}</div>
                  <div class="stat-label">{}</div>
                  <div class="stat-note">{}</div>
                </div>"#,
                s.value, s.label, s.note
            )
        })
        .collect();

    let skills_html: String = SKILL_GROUPS
        .iter()
        .map(|g| {
            let meters: String = g
                .items
                .iter()
                .map(|(label, pct)| {
                    format!(
                        r#"<div class="meter-row">
                          <div class="meter-top"><span>{}</span><span>{}%</span></div>
                          <div class="meter-track"><div class="meter-fill" style="width:{}%;"></div></div>
                        </div>"#,
                        escape_html(label),
                        pct,
                        pct
                    )
                })
                .collect();
            format!(
                r#"<article class="skill-card">
                  <span class="skill-code">MODULE {}</span>
                  <h3>{}</h3>
                  <p>{}</p>
                  <div class="skill-meters">{}</div>
                </article>"#,
                g.code,
                escape_html(g.title),
                escape_html(g.summary),
                meters
            )
        })
        .collect();

    let filters_html: String = [
        ProjectCategory::All,
        ProjectCategory::Rust,
        ProjectCategory::Systems,
        ProjectCategory::Ui,
    ]
    .iter()
    .map(|c| {
        let active = if *c == state.active_category {
            " is-active"
        } else {
            ""
        };
        format!(
            r#"<button type="button" class="filter-btn{}" data-filter="{}">{}</button>"#,
            active,
            c.as_key(),
            c.label()
        )
    })
    .collect();

    let milestones_html: String = MILESTONES
        .iter()
        .map(|m| {
            let tags: String = m
                .tags
                .iter()
                .map(|t| format!(r#"<span class="tag">{}</span>"#, escape_html(t)))
                .collect();
            format!(
                r#"<article class="milestone-card">
                  <div class="milestone-period">{}</div>
                  <div>
                    <h3>{}</h3>
                    <div class="milestone-org">{}</div>
                    <p>{}</p>
                    <div class="tag-row">{}</div>
                  </div>
                </article>"#,
                escape_html(m.period),
                escape_html(m.role),
                escape_html(m.org),
                escape_html(m.summary),
                tags
            )
        })
        .collect();

    format!(
        r##"<header class="site-header">
          <div class="container header-inner">
            <a href="#top" class="brand-lockup">
              <span class="brand-glyph">rs</span>
              <span class="brand-meta">
                <span class="brand-name">{name}</span>
                <span class="brand-sub">{handle} · wasm32</span>
              </span>
            </a>

            <nav class="nav-links" aria-label="Điều hướng chính">
              <a href="#skills" class="nav-link">Năng lực &amp; WASM</a>
              <a href="#projects" class="nav-link">Dự án</a>
              <a href="#terminal" class="nav-link">Rust CLI</a>
              <a href="#journey" class="nav-link">Hành trình</a>
              <a href="#contact" class="nav-link">Liên hệ</a>
            </nav>

            <div class="header-actions">
              <span class="runtime-chip">wasm32 · active</span>
              <button type="button" class="icon-btn" id="btn-theme" aria-label="Chuyển Sáng / Tối">{theme_icon}</button>
              <button type="button" class="icon-btn mobile-menu-btn" id="btn-mobile-menu" aria-label="Mở menu">☰</button>
            </div>
          </div>
        </header>

        <nav class="mobile-drawer" id="mobile-drawer" aria-label="Menu di động">
          <a href="#skills" data-mobile-link>Năng lực &amp; Benchmark WASM</a>
          <a href="#projects" data-mobile-link>Dự án tiêu biểu</a>
          <a href="#terminal" data-mobile-link>Rust CLI Terminal</a>
          <a href="#journey" data-mobile-link>Hành trình phát triển</a>
          <a href="#contact" data-mobile-link>Liên hệ hợp tác</a>
        </nav>

        <main id="top">
          <!-- HERO -->
          <section class="hero">
            <div class="container hero-grid">
              <div>
                <p class="kicker">{location} · {role}</p>
                <h1 class="hero-title">{headline}</h1>
                <p class="hero-lead">{subheadline}</p>
                <div class="hero-cta">
                  <a href="#projects" class="btn btn-primary">Khám phá dự án &rarr;</a>
                  <a href="#terminal" class="btn btn-secondary">Thử Rust CLI trực tiếp</a>
                </div>
                <div class="stats-row">{stats}</div>
              </div>

              <div class="canvas-panel">
                <div class="canvas-head">
                  <strong>RUST WASM · HARMONIC ORBIT</strong>
                  <span id="wasm-telemetry">60 fps · 0.14 ms/frame</span>
                </div>
                <div class="canvas-stage">
                  <canvas id="rust-canvas" aria-label="Mô phỏng quỹ đạo 60fps biên dịch bằng Rust WebAssembly"></canvas>
                </div>
                <div class="canvas-foot">
                  <span>Di chuột hút quỹ đạo · Nhấn để phát xung lực</span>
                  <span class="mono" style="color:var(--oxide);">src/canvas.rs</span>
                </div>
              </div>
            </div>
          </section>

          <!-- SKILLS & LIVE RUST BENCHMARK -->
          <section class="section" id="skills">
            <div class="container">
              <div class="section-head">
                <div>
                  <p class="kicker">01 · Năng lực kỹ thuật</p>
                  <h2 class="section-title">Kỹ thuật hệ thống &amp; Hiệu năng thực tế</h2>
                  <p class="section-desc">{bio}</p>
                </div>
              </div>

              <div class="skills-grid">{skills}</div>

              <div class="bench-panel">
                <div>
                  <div class="mono" style="font-size:11px; color:var(--oxide); margin-bottom:4px;">LIVE WEBASSEMBLY COMPUTE · src/bench.rs</div>
                  <h3 style="margin:0 0 4px; font-size:18px;">Kiểm chứng tốc độ Rust biên dịch ngay trên trình duyệt của bạn</h3>
                  <p style="margin:0; font-size:13px; color:var(--ink-secondary);">Chạy đồng thời Sàng nguyên tố Eratosthenes (250.000), 18.000 vòng băm SHA-256 thuần Rust và phép nhân ma trận f64 80&times;80.</p>
                </div>
                <button type="button" class="btn btn-primary" id="btn-run-bench">Chạy Benchmark Rust</button>

                <div class="bench-metrics" id="bench-metrics">
                  <div class="bench-box"><small>Sieve Số Nguyên Tố</small><strong>250.000</strong><span>Sẵn sàng chạy</span></div>
                  <div class="bench-box"><small>Pure Rust SHA-256</small><strong>18.000 vòng</strong><span>Sẵn sàng chạy</span></div>
                  <div class="bench-box"><small>Ma Trận f64</small><strong>80 &times; 80</strong><span>Sẵn sàng chạy</span></div>
                  <div class="bench-box"><small>Môi trường</small><strong>wasm32</strong><span>Zero-GC Memory</span></div>
                </div>
              </div>
            </div>
          </section>

          <!-- PROJECTS -->
          <section class="section" id="projects">
            <div class="container">
              <div class="section-head">
                <div>
                  <p class="kicker">02 · Dự án chọn lọc</p>
                  <h2 class="section-title">Các hệ thống &amp; sản phẩm đã xây dựng</h2>
                  <p class="section-desc">Nhấn vào từng thẻ để mở phân tích kiến trúc chi tiết — toàn bộ lọc và modal đều điều khiển trực tiếp bởi Rust WASM.</p>
                </div>
                <div class="filter-bar" id="project-filters">{filters}</div>
              </div>

              <div class="projects-grid" id="projects-grid">{projects}</div>
            </div>
          </section>

          <!-- INTERACTIVE RUST CLI TERMINAL -->
          <section class="section" id="terminal">
            <div class="container">
              <div class="section-head">
                <div>
                  <p class="kicker">03 · Trình thông dịch lệnh Rust</p>
                  <h2 class="section-title">Tương tác trực tiếp qua Rust Shell</h2>
                  <p class="section-desc">Gõ lệnh hoặc bấm nhanh các nút gợi ý bên dưới. Bộ phân tích lệnh nằm hoàn toàn trong <span class="mono">src/terminal.rs</span>.</p>
                </div>
              </div>

              <div class="terminal-shell">
                <div class="terminal-bar">
                  <span class="terminal-dots"><span></span><span></span><span></span></span>
                  <span>rust_gtbt :: wasm32-unknown-unknown :: edition 2021</span>
                </div>
                <div class="terminal-output" id="terminal-output">{term_out}</div>
                <div class="terminal-input-row">
                  <span class="terminal-prompt">tuandat@rust-wasm:~$</span>
                  <input type="text" id="terminal-input" class="terminal-input" placeholder="Gõ 'help', 'neofetch', 'skills', 'bench' rồi nhấn Enter..." autocomplete="off" />
                </div>
                <div class="terminal-chips" id="terminal-chips">
                  <button type="button" class="term-chip" data-cmd="help">help</button>
                  <button type="button" class="term-chip" data-cmd="whoami">whoami</button>
                  <button type="button" class="term-chip" data-cmd="neofetch">neofetch</button>
                  <button type="button" class="term-chip" data-cmd="skills">skills</button>
                  <button type="button" class="term-chip" data-cmd="projects">projects</button>
                  <button type="button" class="term-chip" data-cmd="bench">bench</button>
                  <button type="button" class="term-chip" data-cmd="theme">theme</button>
                  <button type="button" class="term-chip" data-cmd="clear">clear</button>
                </div>
              </div>
            </div>
          </section>

          <!-- JOURNEY -->
          <section class="section" id="journey">
            <div class="container">
              <div class="section-head">
                <div>
                  <p class="kicker">04 · Hành trình</p>
                  <h2 class="section-title">Quá trình phát triển nghề nghiệp</h2>
                </div>
              </div>
              <div class="timeline">{milestones}</div>
            </div>
          </section>

          <!-- CONTACT -->
          <section class="section" id="contact">
            <div class="container">
              <div class="section-head">
                <div>
                  <p class="kicker">05 · Kết nối</p>
                  <h2 class="section-title">Bắt đầu một dự án chất lượng cùng nhau</h2>
                  <p class="section-desc">Trao đổi về lập trình hệ thống Rust, ứng dụng WebAssembly, xây dựng website tốc độ cao hoặc công cụ tự động hoá.</p>
                </div>
              </div>

              <div class="contact-grid">
                <div class="contact-info-card">
                  <span class="runtime-chip">{avail}</span>
                  <h3 style="margin:14px 0 6px; font-size:20px;">Thông tin liên hệ trực tiếp</h3>
                  <p style="margin:0; color:var(--ink-secondary); font-size:13.5px;">Phản hồi trong vòng 24 giờ cho mọi đề xuất hợp tác kỹ thuật, freelance hoặc tư vấn kiến trúc sản phẩm.</p>

                  <div class="info-list">
                    <div class="info-row">
                      <span>Email</span>
                      <button type="button" id="btn-copy-email" class="mono" style="color:var(--oxide); font-weight:600;">{email} (Chép)</button>
                    </div>
                    <div class="info-row">
                      <span>GitHub</span>
                      <a href="{gh}" target="_blank" rel="noopener noreferrer" class="mono">github.com/tuandatzdemo-cyber</a>
                    </div>
                    <div class="info-row">
                      <span>Website</span>
                      <span class="mono">{website}</span>
                    </div>
                    <div class="info-row">
                      <span>Khu vực</span>
                      <span>{location}</span>
                    </div>
                  </div>
                </div>

                <div class="contact-form-card">
                  <form id="contact-form" class="form-stack">
                    <div class="field">
                      <label for="cf-name">Họ và tên *</label>
                      <input type="text" id="cf-name" class="input-box" placeholder="Nguyễn Văn A" required />
                    </div>
                    <div class="field">
                      <label for="cf-email">Email liên hệ *</label>
                      <input type="email" id="cf-email" class="input-box" placeholder="ban@domain.com" required />
                    </div>
                    <div class="field">
                      <label for="cf-message">Nội dung trao đổi *</label>
                      <textarea id="cf-message" rows="4" class="input-box" placeholder="Mô tả ngắn gọn ý tưởng dự án, yêu cầu kỹ thuật hoặc thời gian dự kiến..." required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Gửi lời nhắn</button>
                  </form>
                  <div id="sent-messages-host"></div>
                </div>
              </div>
            </div>
          </section>
        </main>

        <footer class="site-footer">
          <div class="container footer-inner">
            <span>&copy; 2026 {name} · Biên dịch 100% từ mã nguồn Rust (<span class="mono">wasm32-unknown-unknown</span>)</span>
            <span class="mono">Cargo + wasm-bindgen + web-sys</span>
          </div>
        </footer>

        <div class="modal-backdrop" id="modal-backdrop" role="dialog" aria-modal="true" aria-label="Chi tiết dự án">
          <div class="modal-box" id="modal-box"></div>
        </div>

        <div class="toast" id="rust-toast" role="status" aria-live="polite"></div>"##,
        name = PROFILE.full_name,
        handle = PROFILE.handle,
        theme_icon = if state.is_light { "🌙" } else { "☀" },
        location = PROFILE.location,
        role = PROFILE.role,
        headline = PROFILE.headline,
        subheadline = PROFILE.subheadline,
        stats = stats_html,
        bio = PROFILE.bio,
        skills = skills_html,
        filters = filters_html,
        projects = render_project_cards(state.active_category),
        term_out = render_terminal_html(&state.terminal_lines),
        milestones = milestones_html,
        avail = PROFILE.availability,
        email = PROFILE.email,
        gh = PROFILE.github_url,
        website = PROFILE.website,
    )
}

fn bind_project_card_clicks() {
    let doc = document();
    let Ok(nodes) = doc.query_selector_all("#projects-grid [data-project-id]") else {
        return;
    };
    for i in 0..nodes.length() {
        if let Some(el) = nodes.item(i).and_then(|n| n.dyn_into::<HtmlElement>().ok()) {
            let pid = el.get_attribute("data-project-id").unwrap_or_default();
            let cb = Closure::<dyn FnMut()>::new(move || open_project_modal(&pid));
            let _ = el.add_event_listener_with_callback("click", cb.as_ref().unchecked_ref());
            cb.forget();
        }
    }
}

fn execute_terminal_cmd(state: &Rc<RefCell<AppState>>, raw: &str) {
    let trimmed = raw.trim();
    if trimmed.is_empty() {
        return;
    }
    let doc = document();
    match eval_command(trimmed) {
        TerminalAction::Clear => {
            state.borrow_mut().terminal_lines.clear();
        }
        TerminalAction::ToggleTheme => {
            let next_light = {
                let mut s = state.borrow_mut();
                s.is_light = !s.is_light;
                let next = s.is_light;
                s.terminal_lines.push((
                    trimmed.to_string(),
                    format!(
                        "Da chuyen giao dien sang che do {}.",
                        if next { "Sang (Blueprint)" } else { "Toi (Foundry)" }
                    ),
                ));
                next
            };
            apply_theme(next_light);
        }
        TerminalAction::RunBenchmark => {
            let summary = run_and_render_benchmark();
            state
                .borrow_mut()
                .terminal_lines
                .push((trimmed.to_string(), summary));
        }
        TerminalAction::ScrollTo(id) => {
            state.borrow_mut().terminal_lines.push((
                trimmed.to_string(),
                format!("Email: {} — Dang cuon den muc lien he...", PROFILE.email),
            ));
            if let Some(target) = doc.get_element_by_id(id) {
                target.scroll_into_view();
            }
        }
        TerminalAction::Print(output) => {
            state
                .borrow_mut()
                .terminal_lines
                .push((trimmed.to_string(), output));
        }
    }

    if let Some(out_el) = doc.get_element_by_id("terminal-output") {
        let html = render_terminal_html(&state.borrow().terminal_lines);
        out_el.set_inner_html(&html);
        out_el.set_scroll_top(out_el.scroll_height());
    }
}

pub fn mount_app() -> Result<(), JsValue> {
    let doc = document();

    // 1. Inject pure Rust CSS stylesheet into <head>
    if doc.get_element_by_id("rust-styles").is_none() {
        if let Some(head) = doc.head() {
            let style = doc.create_element("style")?;
            style.set_id("rust-styles");
            style.set_text_content(Some(APP_CSS));
            head.append_child(&style)?;
        }
    }

    let saved_light = get_storage("rust_gtbt_theme")
        .map(|t| t == "light")
        .unwrap_or(false);
    let state = Rc::new(RefCell::new(AppState::new(saved_light)));
    apply_theme(saved_light);

    // 2. Mount full portfolio DOM from Rust
    let root = doc
        .get_element_by_id("app")
        .ok_or_else(|| JsValue::from_str("missing #app root"))?;
    root.set_inner_html(&build_shell_html(&state.borrow()));

    // 3. Start 60fps Rust WASM Canvas Engine
    mount_canvas()?;

    // 4. Auto-run real Rust WASM benchmark once on boot so live numbers show immediately!
    let _ = run_and_render_benchmark();

    // 5. Bind Theme Toggle
    if let Some(btn) = doc.get_element_by_id("btn-theme") {
        let st = Rc::clone(&state);
        let cb = Closure::<dyn FnMut()>::new(move || {
            let next_light = {
                let mut s = st.borrow_mut();
                s.is_light = !s.is_light;
                s.is_light
            };
            apply_theme(next_light);
            show_toast(if next_light {
                "Đã chuyển sang giao diện Sáng (Archival Blueprint)"
            } else {
                "Đã chuyển sang giao diện Tối (Forged Oxide)"
            });
        });
        btn.add_event_listener_with_callback("click", cb.as_ref().unchecked_ref())?;
        cb.forget();
    }

    // 6. Bind Mobile Menu Drawer
    if let Some(btn) = doc.get_element_by_id("btn-mobile-menu") {
        let st = Rc::clone(&state);
        let cb = Closure::<dyn FnMut()>::new(move || {
            let open = {
                let mut s = st.borrow_mut();
                s.mobile_open = !s.mobile_open;
                s.mobile_open
            };
            if let Some(drawer) = document().get_element_by_id("mobile-drawer") {
                if open {
                    let _ = drawer.class_list().add_1("is-open");
                } else {
                    let _ = drawer.class_list().remove_1("is-open");
                }
            }
        });
        btn.add_event_listener_with_callback("click", cb.as_ref().unchecked_ref())?;
        cb.forget();
    }

    if let Ok(ml) = doc.query_selector_all("[data-mobile-link]") {
        for i in 0..ml.length() {
            if let Some(el) = ml.item(i) {
                let st = Rc::clone(&state);
                let cb = Closure::<dyn FnMut()>::new(move || {
                    st.borrow_mut().mobile_open = false;
                    if let Some(drawer) = document().get_element_by_id("mobile-drawer") {
                        let _ = drawer.class_list().remove_1("is-open");
                    }
                });
                let _ = el.add_event_listener_with_callback("click", cb.as_ref().unchecked_ref());
                cb.forget();
            }
        }
    }

    // 7. Bind Live Benchmark Button
    if let Some(btn) = doc.get_element_by_id("btn-run-bench") {
        let cb = Closure::<dyn FnMut()>::new(move || {
            let _ = run_and_render_benchmark();
            show_toast("Đã chạy lại bộ Benchmark Rust WASM!");
        });
        btn.add_event_listener_with_callback("click", cb.as_ref().unchecked_ref())?;
        cb.forget();
    }

    // 8. Bind Project Category Filters & Card Modals
    if let Ok(fbtns) = doc.query_selector_all("#project-filters [data-filter]") {
        for i in 0..fbtns.length() {
            if let Some(el) = fbtns.item(i).and_then(|n| n.dyn_into::<HtmlElement>().ok()) {
                let key = el.get_attribute("data-filter").unwrap_or_default();
                let st = Rc::clone(&state);
                let cb = Closure::<dyn FnMut()>::new(move || {
                    let cat = match key.as_str() {
                        "rust" => ProjectCategory::Rust,
                        "systems" => ProjectCategory::Systems,
                        "ui" => ProjectCategory::Ui,
                        _ => ProjectCategory::All,
                    };
                    st.borrow_mut().active_category = cat;
                    let d = document();
                    if let Ok(all) = d.query_selector_all("#project-filters [data-filter]") {
                        for j in 0..all.length() {
                            if let Some(b) = all.item(j).and_then(|n| n.dyn_into::<HtmlElement>().ok())
                            {
                                let active = b.get_attribute("data-filter").as_deref() == Some(cat.as_key());
                                if active {
                                    let _ = b.class_list().add_1("is-active");
                                } else {
                                    let _ = b.class_list().remove_1("is-active");
                                }
                            }
                        }
                    }
                    if let Some(grid) = d.get_element_by_id("projects-grid") {
                        grid.set_inner_html(&render_project_cards(cat));
                    }
                    bind_project_card_clicks();
                });
                let _ = el.add_event_listener_with_callback("click", cb.as_ref().unchecked_ref());
                cb.forget();
            }
        }
    }
    bind_project_card_clicks();

    // Modal backdrop click & Esc close
    if let Some(bd) = doc.get_element_by_id("modal-backdrop") {
        let cb = Closure::<dyn FnMut(Event)>::new(move |ev: Event| {
            if ev.target().as_ref() == ev.current_target().as_ref() {
                close_modal();
            }
        });
        bd.add_event_listener_with_callback("click", cb.as_ref().unchecked_ref())?;
        cb.forget();
    }

    {
        let on_esc = Closure::<dyn FnMut(KeyboardEvent)>::new(move |ev: KeyboardEvent| {
            if ev.key() == "Escape" {
                close_modal();
            }
        });
        doc.add_event_listener_with_callback("keydown", on_esc.as_ref().unchecked_ref())?;
        on_esc.forget();
    }

    // 9. Bind Interactive Rust CLI Terminal
    if let Some(input_el) = doc
        .get_element_by_id("terminal-input")
        .and_then(|el| el.dyn_into::<HtmlInputElement>().ok())
    {
        let st = Rc::clone(&state);
        let inp_ref = input_el.clone();
        let on_key = Closure::<dyn FnMut(KeyboardEvent)>::new(move |ev: KeyboardEvent| {
            if ev.key() == "Enter" {
                let cmd = inp_ref.value();
                inp_ref.set_value("");
                execute_terminal_cmd(&st, &cmd);
            }
        });
        input_el.add_event_listener_with_callback("keydown", on_key.as_ref().unchecked_ref())?;
        on_key.forget();
    }

    if let Ok(chips) = doc.query_selector_all("#terminal-chips [data-cmd]") {
        for i in 0..chips.length() {
            if let Some(el) = chips.item(i).and_then(|n| n.dyn_into::<HtmlElement>().ok()) {
                let cmd = el.get_attribute("data-cmd").unwrap_or_default();
                let st = Rc::clone(&state);
                let cb = Closure::<dyn FnMut()>::new(move || {
                    execute_terminal_cmd(&st, &cmd);
                });
                let _ = el.add_event_listener_with_callback("click", cb.as_ref().unchecked_ref());
                cb.forget();
            }
        }
    }

    // 10. Copy Email Button
    if let Some(btn) = doc.get_element_by_id("btn-copy-email") {
        let cb = Closure::<dyn FnMut()>::new(move || {
            if let Some(w) = web_sys::window() {
                let clip = w.navigator().clipboard();
                let _ = clip.write_text(PROFILE.email);
            }
            show_toast(&format!("Đã sao chép email: {}", PROFILE.email));
        });
        btn.add_event_listener_with_callback("click", cb.as_ref().unchecked_ref())?;
        cb.forget();
    }

    // 11. Contact Form Submit Handler (100% Rust)
    if let Some(form) = doc.get_element_by_id("contact-form") {
        let st = Rc::clone(&state);
        let on_sub = Closure::<dyn FnMut(SubmitEvent)>::new(move |ev: SubmitEvent| {
            ev.prevent_default();
            let d = document();
            let name = d
                .get_element_by_id("cf-name")
                .and_then(|e| e.dyn_into::<HtmlInputElement>().ok())
                .map(|i| {
                    let v = i.value().trim().to_string();
                    i.set_value("");
                    v
                })
                .unwrap_or_default();
            let email = d
                .get_element_by_id("cf-email")
                .and_then(|e| e.dyn_into::<HtmlInputElement>().ok())
                .map(|i| {
                    let v = i.value().trim().to_string();
                    i.set_value("");
                    v
                })
                .unwrap_or_default();
            let message = d
                .get_element_by_id("cf-message")
                .and_then(|e| e.dyn_into::<HtmlTextAreaElement>().ok())
                .map(|i| {
                    let v = i.value().trim().to_string();
                    i.set_value("");
                    v
                })
                .unwrap_or_default();

            if name.is_empty() || email.is_empty() || message.is_empty() {
                show_toast("Vui lòng điền đầy đủ họ tên, email và nội dung.");
                return;
            }

            {
                let mut s = st.borrow_mut();
                s.sent_messages.insert(0, (name.clone(), email.clone(), message.clone()));
                if let Some(host) = d.get_element_by_id("sent-messages-host") {
                    host.set_inner_html(&render_messages_html(&s.sent_messages));
                }
            }

            // Also fire optional POST /api/contact when running on the native Rust HTTP server
            if let Some(w) = web_sys::window() {
                let init = web_sys::RequestInit::new();
                init.set_method("POST");
                let body = format!(
                    r#"{{"name":"{}","email":"{}","message":"{}"}}"#,
                    name.replace('"', "'"),
                    email.replace('"', "'"),
                    message.replace('"', "'")
                );
                init.set_body(&JsValue::from_str(&body));
                let _ = w.fetch_with_str_and_init("/api/contact", &init);
            }

            show_toast(&format!("Cảm ơn {}! Tin nhắn đã được ghi nhận bằng Rust WASM.", name));
        });
        form.add_event_listener_with_callback("submit", on_sub.as_ref().unchecked_ref())?;
        on_sub.forget();
    }

    Ok(())
}
