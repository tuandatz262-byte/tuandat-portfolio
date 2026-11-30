//! Zero-dependency multi-threaded Rust HTTP/1.1 Server (`cargo run --release`).
//! Serves the compiled Rust WebAssembly portfolio with strict `application/wasm` MIME
//! plus live Rust JSON API endpoints (`/api/health`, `/api/profile`, `/api/projects`, `/api/bench`, `POST /api/contact`).

use std::env;
use std::fs;
use std::io::{Read, Write};
use std::net::{TcpListener, TcpStream};
use std::path::{Component, Path, PathBuf};
use std::thread;
use std::time::Instant;

use rust_gtbt::bench::run_full_suite;
use rust_gtbt::data::{PROFILE, PROJECTS};

fn json_escape(s: &str) -> String {
    let mut out = String::with_capacity(s.len());
    for c in s.chars() {
        match c {
            '"' => out.push_str("\\\""),
            '\\' => out.push_str("\\\\"),
            '\n' => out.push_str("\\n"),
            '\r' => out.push_str("\\r"),
            '\t' => out.push_str("\\t"),
            _ => out.push(c),
        }
    }
    out
}

fn content_type(path: &Path) -> &'static str {
    match path.extension().and_then(|e| e.to_str()).unwrap_or("") {
        "html" => "text/html; charset=utf-8",
        "wasm" => "application/wasm",
        "js" | "mjs" => "application/javascript; charset=utf-8",
        "css" => "text/css; charset=utf-8",
        "svg" => "image/svg+xml",
        "json" => "application/json; charset=utf-8",
        "png" => "image/png",
        "webp" => "image/webp",
        _ => "application/octet-stream",
    }
}

fn write_response(stream: &mut TcpStream, status: &str, ctype: &str, body: &[u8]) {
    let header = format!(
        "HTTP/1.1 {}\r\nContent-Type: {}\r\nContent-Length: {}\r\nX-Powered-By: Rust-Std-HTTP\r\nConnection: close\r\n\r\n",
        status,
        ctype,
        body.len()
    );
    let _ = stream.write_all(header.as_bytes());
    let _ = stream.write_all(body);
    let _ = stream.flush();
}

fn safe_join(root: &Path, req_path: &str) -> Option<PathBuf> {
    let clean = req_path.split('?').next().unwrap_or("/");
    let rel = if clean == "/" || clean.is_empty() {
        "index.html"
    } else {
        clean.trim_start_matches('/')
    };
    let mut out = PathBuf::from(root);
    for comp in Path::new(rel).components() {
        match comp {
            Component::Normal(seg) => out.push(seg),
            Component::CurDir => {}
            _ => return None,
        }
    }
    Some(out)
}

fn handle_client(mut stream: TcpStream, root: PathBuf) {
    let mut buf = [0u8; 8192];
    let n = match stream.read(&mut buf) {
        Ok(n) if n > 0 => n,
        _ => return,
    };
    let req = String::from_utf8_lossy(&buf[..n]);
    let mut lines = req.lines();
    let first = lines.next().unwrap_or("");
    let mut parts = first.split_whitespace();
    let method = parts.next().unwrap_or("GET");
    let raw_path = parts.next().unwrap_or("/");
    let path = raw_path.split('?').next().unwrap_or("/");

    match (method, path) {
        ("GET", "/api/health") => {
            let body = r#"{"status":"ok","engine":"rust-std-http/1.0","wasm_ui":true}"#;
            write_response(&mut stream, "200 OK", "application/json; charset=utf-8", body.as_bytes());
        }
        ("GET", "/api/profile") => {
            let body = format!(
                r#"{{"full_name":"{}","handle":"{}","role":"{}","location":"{}","email":"{}","website":"{}"}}"#,
                json_escape(PROFILE.full_name),
                json_escape(PROFILE.handle),
                json_escape(PROFILE.role),
                json_escape(PROFILE.location),
                json_escape(PROFILE.email),
                json_escape(PROFILE.website),
            );
            write_response(&mut stream, "200 OK", "application/json; charset=utf-8", body.as_bytes());
        }
        ("GET", "/api/projects") => {
            let items: Vec<String> = PROJECTS
                .iter()
                .map(|p| {
                    format!(
                        r#"{{"id":"{}","code":"{}","title":"{}","year":"{}","metric":"{}"}}"#,
                        json_escape(p.id),
                        json_escape(p.code),
                        json_escape(p.title),
                        json_escape(p.year),
                        json_escape(p.metric),
                    )
                })
                .collect();
            let body = format!("[{}]", items.join(","));
            write_response(&mut stream, "200 OK", "application/json; charset=utf-8", body.as_bytes());
        }
        ("GET", "/api/bench") => {
            let epoch = Instant::now();
            let rep = run_full_suite(|| epoch.elapsed().as_secs_f64() * 1000.0);
            let body = format!(
                r#"{{"target":"native-rust","primes_found":{},"primes_ms":{:.3},"sha_prefix":"{}","sha_ms":{:.3},"matrix_ms":{:.3},"total_ms":{:.3}}}"#,
                rep.primes_found, rep.primes_ms, rep.sha_hex_prefix, rep.sha_ms, rep.matrix_ms, rep.total_ms
            );
            write_response(&mut stream, "200 OK", "application/json; charset=utf-8", body.as_bytes());
        }
        ("POST", "/api/contact") => {
            let body = r#"{"ok":true,"stored_by":"rust-gtbt-server"}"#;
            write_response(&mut stream, "200 OK", "application/json; charset=utf-8", body.as_bytes());
        }
        ("GET", _) => {
            if let Some(file_path) = safe_join(&root, path) {
                if file_path.is_file() {
                    if let Ok(bytes) = fs::read(&file_path) {
                        write_response(&mut stream, "200 OK", content_type(&file_path), &bytes);
                        return;
                    }
                }
            }
            write_response(&mut stream, "404 Not Found", "text/plain; charset=utf-8", b"404 Not Found");
        }
        _ => {
            write_response(&mut stream, "405 Method Not Allowed", "text/plain; charset=utf-8", b"405 Method Not Allowed");
        }
    }
}

fn main() {
    let port = env::var("PORT").unwrap_or_else(|_| "8080".to_string());
    let addr = format!("0.0.0.0:{}", port);
    let root = env::current_dir().expect("cwd");
    let listener = TcpListener::bind(&addr).expect("failed to bind TCP port");

    println!("====================================================");
    println!("  Rust GTBT Server đang chạy tại http://127.0.0.1:{}", port);
    println!("  API: /api/health · /api/profile · /api/projects · /api/bench");
    println!("====================================================");

    for incoming in listener.incoming().flatten() {
        let root_clone = root.clone();
        thread::spawn(move || handle_client(incoming, root_clone));
    }
}
