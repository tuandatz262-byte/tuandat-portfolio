//! Pure Rust Interactive Portfolio CLI interpreter.

use crate::data::{MILESTONES, PROFILE, PROJECTS, SKILL_GROUPS};

pub enum TerminalAction {
    Print(String),
    Clear,
    ToggleTheme,
    RunBenchmark,
    ScrollTo(&'static str),
}

pub fn eval_command(raw: &str) -> TerminalAction {
    let cmd = raw.trim().to_lowercase();
    let mut parts = cmd.split_whitespace();
    let head = parts.next().unwrap_or("");

    match head {
        "" => TerminalAction::Print(String::new()),
        "help" | "?" => TerminalAction::Print(
            [
                "Cac lenh kha dung (chay truc tiep bang Rust WASM):",
                "  whoami     — Thong tin co ban ve Tuan Dat",
                "  neofetch   — Thong so bien dich & runtime Rust WebAssembly",
                "  skills     — Danh sach nang luc ky thuat",
                "  projects   — Liet ke cac du an tieu bieu",
                "  journey    — Tom tat hanh trinh phat trien",
                "  bench      — Chay ngay bo Benchmark Rust WASM (Sieve + SHA-256 + Matrix)",
                "  theme      — Chuyen doi giao dien Toi (Foundry) / Sang (Blueprint)",
                "  contact    — Hien thi thong tin lien he & cuon xuong form",
                "  clear      — Xoa man hinh terminal",
            ]
            .join("\n"),
        ),
        "whoami" => TerminalAction::Print(format!(
            "{} (@{})\nVai tro : {}\nVi tri  : {}\nTrang thai: {}\nEmail   : {}",
            PROFILE.full_name,
            PROFILE.handle,
            PROFILE.role,
            PROFILE.location,
            PROFILE.availability,
            PROFILE.email
        )),
        "neofetch" => TerminalAction::Print(format!(
            "    _~^~^~_        tuandat@nexusaivn.site\n\
             \\) /  o o  \\ (/    -------------------------\n\
               '_   -   _'     Lang     : 100% Rust (Edition 2021)\n\
               / '-----' \\     Target   : wasm32-unknown-unknown\n\
                               UI Layer : Native web-sys DOM (0 JS frameworks)\n\
                               Canvas   : Rust 60fps Harmonic Field\n\
                               Memory   : Zero-GC WASM Linear Memory\n\
                               Website  : {}",
            PROFILE.website
        )),
        "skills" => {
            let mut out = String::from("Nang luc ky thuat cot loi:\n");
            for g in SKILL_GROUPS {
                out.push_str(&format!("\n[{}] {}\n", g.code, g.title));
                for (name, pct) in g.items {
                    let bars = (*pct as usize) / 10;
                    let filled = "#".repeat(bars);
                    let empty = ".".repeat(10 - bars);
                    out.push_str(&format!("  [{}{}] {:>3}%  {}\n", filled, empty, pct, name));
                }
            }
            TerminalAction::Print(out.trim_end().to_string())
        }
        "projects" | "ls" => {
            let mut out = String::from("Danh sach du an tieu bieu:\n");
            for p in PROJECTS {
                out.push_str(&format!(
                    "  {}  {:<30} ({}) — {}\n",
                    p.code, p.title, p.year, p.metric
                ));
            }
            out.push_str("\nGo 'contact' hoac bam vao tung the du an o phia tren de xem Case Study.");
            TerminalAction::Print(out)
        }
        "journey" | "history" => {
            let mut out = String::from("Hanh trinh phat trien:\n");
            for m in MILESTONES {
                out.push_str(&format!("  * {} | {} @ {}\n", m.period, m.role, m.org));
            }
            TerminalAction::Print(out.trim_end().to_string())
        }
        "bench" | "benchmark" => TerminalAction::RunBenchmark,
        "theme" => TerminalAction::ToggleTheme,
        "contact" => TerminalAction::ScrollTo("contact"),
        "clear" | "cls" => TerminalAction::Clear,
        other => TerminalAction::Print(format!(
            "rust-sh: khong tim thay lenh '{}'. Go 'help' de xem danh sach lenh.",
            other
        )),
    }
}
