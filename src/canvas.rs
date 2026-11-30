//! 100% Pure Rust 60fps Interactive Harmonic Orbit Canvas powered by web-sys & wasm-bindgen.

use std::cell::RefCell;
use std::f64::consts::TAU;
use std::rc::Rc;
use wasm_bindgen::prelude::*;
use wasm_bindgen::JsCast;
use web_sys::{CanvasRenderingContext2d, HtmlCanvasElement, MouseEvent};

struct OrbitNode {
    label: &'static str,
    radius_ratio: f64,
    angle: f64,
    speed: f64,
    accent_idx: u8,
}

struct Shockwave {
    x: f64,
    y: f64,
    r: f64,
    max_r: f64,
    alpha: f64,
}

struct CanvasState {
    nodes: Vec<OrbitNode>,
    waves: Vec<Shockwave>,
    mouse_x: f64,
    mouse_y: f64,
    mouse_active: bool,
    last_ts: f64,
    frame_count: u32,
    fps_accum: f64,
    display_fps: u32,
    last_compute_ms: f64,
}

impl CanvasState {
    fn new() -> Self {
        let specs = [
            ("RS", 0.34, 0.0, 0.42, 0),
            ("WASM", 0.34, TAU * 0.33, 0.42, 1),
            ("SYS", 0.34, TAU * 0.66, 0.42, 2),
            ("API", 0.22, 0.8, -0.62, 1),
            ("UI", 0.22, 0.8 + TAU * 0.5, -0.62, 0),
        ];
        let nodes = specs
            .into_iter()
            .map(|(label, radius_ratio, angle, speed, accent_idx)| OrbitNode {
                label,
                radius_ratio,
                angle,
                speed,
                accent_idx,
            })
            .collect();

        Self {
            nodes,
            waves: vec![Shockwave {
                x: 0.5,
                y: 0.5,
                r: 18.0,
                max_r: 180.0,
                alpha: 0.55,
            }],
            mouse_x: 0.0,
            mouse_y: 0.0,
            mouse_active: false,
            last_ts: 0.0,
            frame_count: 0,
            fps_accum: 0.0,
            display_fps: 60,
            last_compute_ms: 0.14,
        }
    }
}

pub fn mount_canvas() -> Result<(), JsValue> {
    let window = web_sys::window().ok_or_else(|| JsValue::from_str("no window"))?;
    let document = window.document().ok_or_else(|| JsValue::from_str("no document"))?;

    let canvas_el = match document.get_element_by_id("rust-canvas") {
        Some(el) => el,
        None => return Ok(()),
    };
    let canvas: HtmlCanvasElement = canvas_el.dyn_into()?;
    let ctx: CanvasRenderingContext2d = canvas
        .get_context("2d")?
        .ok_or_else(|| JsValue::from_str("no 2d context"))?
        .dyn_into()?;

    let state = Rc::new(RefCell::new(CanvasState::new()));

    // Pointer move attraction
    {
        let st = Rc::clone(&state);
        let c_ref = canvas.clone();
        let on_move = Closure::<dyn FnMut(MouseEvent)>::new(move |ev: MouseEvent| {
            let rect = c_ref.get_bounding_client_rect();
            let mut s = st.borrow_mut();
            s.mouse_x = (ev.client_x() as f64) - rect.left();
            s.mouse_y = (ev.client_y() as f64) - rect.top();
            s.mouse_active = true;
        });
        canvas.add_event_listener_with_callback("mousemove", on_move.as_ref().unchecked_ref())?;
        on_move.forget();
    }

    {
        let st = Rc::clone(&state);
        let on_leave = Closure::<dyn FnMut()>::new(move || {
            st.borrow_mut().mouse_active = false;
        });
        canvas.add_event_listener_with_callback("mouseleave", on_leave.as_ref().unchecked_ref())?;
        on_leave.forget();
    }

    // Click shockwave pulse
    {
        let st = Rc::clone(&state);
        let c_ref = canvas.clone();
        let on_click = Closure::<dyn FnMut(MouseEvent)>::new(move |ev: MouseEvent| {
            let rect = c_ref.get_bounding_client_rect();
            let x = (ev.client_x() as f64) - rect.left();
            let y = (ev.client_y() as f64) - rect.top();
            let mut s = st.borrow_mut();
            s.waves.push(Shockwave {
                x,
                y,
                r: 12.0,
                max_r: rect.width().min(rect.height()) * 0.56,
                alpha: 0.78,
            });
            if s.waves.len() > 8 {
                s.waves.remove(0);
            }
        });
        canvas.add_event_listener_with_callback("click", on_click.as_ref().unchecked_ref())?;
        on_click.forget();
    }

    // 60fps Rust requestAnimationFrame loop
    let raf_cell: Rc<RefCell<Option<Closure<dyn FnMut(f64)>>>> = Rc::new(RefCell::new(None));
    let raf_clone = Rc::clone(&raf_cell);
    let win_loop = window.clone();
    let doc_loop = document.clone();

    *raf_clone.borrow_mut() = Some(Closure::new(move |ts: f64| {
        if let Some(cb) = raf_cell.borrow().as_ref() {
            let _ = win_loop.request_animation_frame(cb.as_ref().unchecked_ref());
        }

        let perf = win_loop.performance();
        let t_start = perf.as_ref().map(|p| p.now()).unwrap_or(ts);

        let rect = canvas.get_bounding_client_rect();
        let w = rect.width().max(260.0);
        let h = rect.height().max(220.0);
        let dpr = win_loop.device_pixel_ratio().clamp(1.0, 2.0);
        let target_w = (w * dpr).round() as u32;
        let target_h = (h * dpr).round() as u32;
        if canvas.width() != target_w || canvas.height() != target_h {
            canvas.set_width(target_w);
            canvas.set_height(target_h);
        }
        let _ = ctx.set_transform(dpr, 0.0, 0.0, dpr, 0.0, 0.0);

        let is_light = doc_loop
            .document_element()
            .and_then(|el| el.get_attribute("data-theme"))
            .map(|t| t == "light")
            .unwrap_or(false);

        let bg = if is_light { "#EDE8DF" } else { "#181614" };
        let ring_stroke = if is_light {
            "rgba(23, 21, 19, 0.14)"
        } else {
            "rgba(242, 238, 232, 0.14)"
        };
        let filament = if is_light {
            "rgba(185, 68, 29, 0.26)"
        } else {
            "rgba(216, 94, 50, 0.30)"
        };
        let oxide = if is_light { "#B9441D" } else { "#D85E32" };
        let moss = if is_light { "#237A53" } else { "#3FA375" };
        let amber = if is_light { "#B27615" } else { "#D99B38" };
        let ink = if is_light { "#171513" } else { "#F2EEE8" };
        let node_fill = if is_light { "#FFFFFF" } else { "#11100F" };

        ctx.set_fill_style_str(bg);
        ctx.fill_rect(0.0, 0.0, w, h);

        let mut s = state.borrow_mut();
        let dt = if s.last_ts == 0.0 {
            0.016
        } else {
            ((ts - s.last_ts) / 1000.0).clamp(0.001, 0.05)
        };
        s.last_ts = ts;
        s.frame_count += 1;
        s.fps_accum += dt;
        if s.fps_accum >= 0.65 {
            s.display_fps = ((s.frame_count as f64) / s.fps_accum).round().clamp(1.0, 144.0) as u32;
            s.frame_count = 0;
            s.fps_accum = 0.0;
            if let Some(el) = doc_loop.get_element_by_id("wasm-telemetry") {
                el.set_text_content(Some(&format!(
                    "{} fps · {:.2} ms/frame",
                    s.display_fps, s.last_compute_ms
                )));
            }
        }

        let cx = w * 0.5;
        let cy = h * 0.5;
        let base_r = w.min(h);

        // Draw orbital reference tracks
        ctx.set_line_width(1.0);
        ctx.set_stroke_style_str(ring_stroke);
        for ratio in [0.22_f64, 0.34, 0.44] {
            ctx.begin_path();
            let _ = ctx.arc(cx, cy, base_r * ratio, 0.0, TAU);
            ctx.stroke();
        }

        // Crosshair axes
        ctx.begin_path();
        ctx.move_to(cx - base_r * 0.44, cy);
        ctx.line_to(cx + base_r * 0.44, cy);
        ctx.move_to(cx, cy - base_r * 0.44);
        ctx.line_to(cx, cy + base_r * 0.44);
        ctx.stroke();

        // Update nodes & compute positions
        let mut coords: Vec<(f64, f64, &'static str, &str)> = Vec::with_capacity(s.nodes.len());
        let mouse_x = s.mouse_x;
        let mouse_y = s.mouse_y;
        let mouse_active = s.mouse_active;

        for node in s.nodes.iter_mut() {
            node.angle = (node.angle + node.speed * dt) % TAU;
            let r = base_r * node.radius_ratio;
            let mut nx = cx + node.angle.cos() * r;
            let mut ny = cy + node.angle.sin() * r * 0.88;

            if mouse_active {
                let dx = mouse_x - nx;
                let dy = mouse_y - ny;
                let dist = (dx * dx + dy * dy).sqrt().max(1.0);
                if dist < 150.0 {
                    let pull = (1.0 - dist / 150.0) * 16.0;
                    nx += (dx / dist) * pull;
                    ny += (dy / dist) * pull;
                }
            }
            let col = match node.accent_idx {
                0 => oxide,
                1 => moss,
                _ => amber,
            };
            coords.push((nx, ny, node.label, col));
        }

        // Draw harmonic filaments between orbiting nodes
        ctx.set_stroke_style_str(filament);
        ctx.set_line_width(1.1);
        for i in 0..coords.len() {
            let (ax, ay, _, _) = coords[i];
            let (bx, by, _, _) = coords[(i + 1) % coords.len()];
            ctx.begin_path();
            ctx.move_to(ax, ay);
            ctx.line_to(bx, by);
            ctx.stroke();

            ctx.begin_path();
            ctx.move_to(cx, cy);
            ctx.line_to(ax, ay);
            ctx.stroke();
        }

        // Render shockwaves
        s.waves.retain_mut(|wave| {
            let wx = if wave.x <= 1.0 && wave.y <= 1.0 { cx } else { wave.x };
            let wy = if wave.x <= 1.0 && wave.y <= 1.0 { cy } else { wave.y };
            wave.r += 115.0 * dt;
            wave.alpha -= 0.72 * dt;
            if wave.alpha <= 0.01 || wave.r >= wave.max_r {
                return false;
            }
            ctx.save();
            ctx.set_global_alpha(wave.alpha.clamp(0.0, 1.0));
            ctx.set_stroke_style_str(oxide);
            ctx.set_line_width(1.6);
            ctx.begin_path();
            let _ = ctx.arc(wx, wy, wave.r, 0.0, TAU);
            ctx.stroke();
            ctx.restore();
            true
        });

        // Core Rust Oxide Hub
        ctx.begin_path();
        let _ = ctx.arc(cx, cy, 24.0, 0.0, TAU);
        ctx.set_fill_style_str(oxide);
        ctx.fill();

        ctx.set_fill_style_str("#FFFFFF");
        ctx.set_font("700 12px 'JetBrains Mono', monospace");
        ctx.set_text_align("center");
        ctx.set_text_baseline("middle");
        let _ = ctx.fill_text("RUST", cx, cy);

        // Orbiting Skill Nodes
        for (nx, ny, label, col) in coords {
            ctx.begin_path();
            let _ = ctx.arc(nx, ny, 18.0, 0.0, TAU);
            ctx.set_fill_style_str(node_fill);
            ctx.fill();
            ctx.set_line_width(1.8);
            ctx.set_stroke_style_str(col);
            ctx.stroke();

            ctx.set_fill_style_str(ink);
            ctx.set_font("600 10.5px 'JetBrains Mono', monospace");
            let _ = ctx.fill_text(label, nx, ny);
        }

        if let Some(p) = perf {
            s.last_compute_ms = (p.now() - t_start).max(0.02);
        }
    }));

    if let Some(cb) = raf_clone.borrow().as_ref() {
        let _ = window.request_animation_frame(cb.as_ref().unchecked_ref());
    }

    Ok(())
}
