#!/usr/bin/env bash
set -euo pipefail

echo "[1/2] Compiling Rust crate to wasm32-unknown-unknown (release)..."
cargo build --target wasm32-unknown-unknown --release --lib

echo "[2/2] Generating ES module glue with wasm-bindgen..."
WASM_BINDGEN="${WASM_BINDGEN:-$(command -v wasm-bindgen || echo "$HOME/.local/bin/wasm-bindgen")}"
"$WASM_BINDGEN" \
  --target web \
  --no-typescript \
  --out-dir pkg \
  target/wasm32-unknown-unknown/release/rust_gtbt.wasm

ls -lh pkg/
echo "Build complete! Run 'cargo run --release' to launch the pure Rust HTTP server."
