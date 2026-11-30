//! Crate root for `rust_gtbt`: shared pure-Rust domain/compute modules + wasm32 browser entrypoint.

pub mod bench;
pub mod data;
pub mod styles;
pub mod terminal;

#[cfg(target_arch = "wasm32")]
mod app;
#[cfg(target_arch = "wasm32")]
mod canvas;

#[cfg(target_arch = "wasm32")]
use wasm_bindgen::prelude::*;

#[cfg(target_arch = "wasm32")]
#[wasm_bindgen(start)]
pub fn wasm_main() -> Result<(), JsValue> {
    app::mount_app()
}
