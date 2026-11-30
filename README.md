# Tuấn Đạt — Website Giới Thiệu Bản Thân viết 100% bằng Rust

Website giới thiệu bản thân (GTBT) biên dịch trực tiếp từ mã nguồn **Rust (Edition 2021)** sang **WebAssembly (`wasm32-unknown-unknown`)**, đi kèm **HTTP/1.1 Server viết thuần bằng Rust `std::net::TcpListener`** (0 dependency ngoài cho server).

- **Website trực tiếp**: https://nexusaivn.site
- **Công nghệ**: Rust, `wasm-bindgen`, `web-sys`, Canvas 2D 60fps, Zero-Dep Rust HTTP Server.

## Cấu trúc mã nguồn Rust
- `src/lib.rs`: Điểm vào `#[wasm_bindgen(start)]` cho trình duyệt WebAssembly.
- `src/app.rs`: Toàn bộ DOM giao diện, bộ lọc dự án, modal Case Study, form liên hệ và đổi chế độ Sáng/Tối.
- `src/styles.rs`: Hệ thống thiết kế CSS **Forged Oxide & Archival Blueprint** nhúng trực tiếp từ Rust.
- `src/canvas.rs`: Vòng lặp vật lý quỹ đạo 60fps trên Canvas 2D điều khiển hoàn toàn bởi Rust WASM.
- `src/bench.rs`: Bộ kiểm thử hiệu năng Rust thật chạy trực tiếp trong trình duyệt (Sieve 250.000 số nguyên tố, 18.000 vòng SHA-256 thuần Rust, nhân ma trận `f64` 80×80).
- `src/terminal.rs`: Trình thông dịch CLI tương tác (`help`, `whoami`, `neofetch`, `skills`, `projects`, `bench`, `theme`, `contact`, `clear`).
- `src/data.rs`: Dữ liệu hồ sơ & dự án định kiểu chặt chẽ dùng chung giữa WASM và Server.
- `src/main.rs`: Server HTTP Rust đa luồng phục vụ WASM + REST API (`/api/health`, `/api/profile`, `/api/projects`, `/api/bench`, `POST /api/contact`).

## Biên dịch & Chạy cục bộ
```bash
# 1. Biên dịch Rust -> WebAssembly (tạo pkg/rust_gtbt_bg.wasm)
./build.sh

# 2. Khởi chạy server HTTP viết thuần bằng Rust tại http://127.0.0.1:8080
cargo run --release
```
