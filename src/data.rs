//! Strongly-typed portfolio domain data shared between WebAssembly UI and Native Rust HTTP server.

pub struct Profile {
    pub full_name: &'static str,
    pub handle: &'static str,
    pub role: &'static str,
    pub location: &'static str,
    pub headline: &'static str,
    pub subheadline: &'static str,
    pub bio: &'static str,
    pub email: &'static str,
    pub github_url: &'static str,
    pub website: &'static str,
    pub availability: &'static str,
}

pub struct StatItem {
    pub value: &'static str,
    pub label: &'static str,
    pub note: &'static str,
}

pub struct SkillGroup {
    pub code: &'static str,
    pub title: &'static str,
    pub summary: &'static str,
    pub items: &'static [(&'static str, u8)],
}

#[derive(Clone, Copy, PartialEq, Eq)]
pub enum ProjectCategory {
    All,
    Rust,
    Systems,
    Ui,
}

impl ProjectCategory {
    pub fn as_key(self) -> &'static str {
        match self {
            Self::All => "all",
            Self::Rust => "rust",
            Self::Systems => "systems",
            Self::Ui => "ui",
        }
    }

    pub fn label(self) -> &'static str {
        match self {
            Self::All => "Tất cả",
            Self::Rust => "Rust & WASM",
            Self::Systems => "Systems & Backend",
            Self::Ui => "Creative UI",
        }
    }
}

pub struct Project {
    pub id: &'static str,
    pub code: &'static str,
    pub title: &'static str,
    pub category: ProjectCategory,
    pub year: &'static str,
    pub metric: &'static str,
    pub tagline: &'static str,
    pub summary: &'static str,
    pub architecture: &'static str,
    pub stack: &'static [&'static str],
    pub highlights: &'static [&'static str],
    pub repo_label: &'static str,
}

pub struct Milestone {
    pub period: &'static str,
    pub role: &'static str,
    pub org: &'static str,
    pub summary: &'static str,
    pub tags: &'static [&'static str],
}

pub const PROFILE: Profile = Profile {
    full_name: "Tuấn Đạt",
    handle: "tuandat.rs",
    role: "Systems & Creative WebAssembly Engineer",
    location: "TP. Hồ Chí Minh, Việt Nam",
    headline: "Xây dựng phần mềm sắc bén, an toàn bộ nhớ và mượt mà ở 60fps.",
    subheadline: "Toàn bộ trang web này — từ giao diện, hiệu ứng đồ hoạ Canvas, terminal tương tác cho tới thuật toán benchmark — được viết 100% bằng Rust biên dịch sang WebAssembly.",
    bio: "Xin chào, mình là Tuấn Đạt. Mình tập trung vào lập trình hệ thống với Rust, ứng dụng WebAssembly tốc độ gần như native trên trình duyệt, kiến trúc backend độ trễ thấp và giao diện tương tác tinh gọn.",
    email: "contact@nexusaivn.site",
    github_url: "https://github.com/tuandatzdemo-cyber",
    website: "https://nexusaivn.site",
    availability: "Sẵn sàng hợp tác dự án mới",
};

pub const STATS: &[StatItem] = &[
    StatItem {
        value: "100%",
        label: "Rust → WASM",
        note: "Không dùng framework JS",
    },
    StatItem {
        value: "4+ năm",
        label: "Kinh nghiệm thực chiến",
        note: "Systems, Web & Automation",
    },
    StatItem {
        value: "28+",
        label: "Sản phẩm ra mắt",
        note: "CLI, Backend & WebApp",
    },
    StatItem {
        value: "< 1ms",
        label: "Độ trễ phản hồi",
        note: "Zero-GC linear memory",
    },
];

pub const SKILL_GROUPS: &[SkillGroup] = &[
    SkillGroup {
        code: "01",
        title: "Rust & WebAssembly Core",
        summary: "An toàn bộ nhớ ở thời điểm biên dịch, không GC pause, tối ưu kích thước binary WASM.",
        items: &[
            ("Rust (Ownership, Traits, Async)", 95),
            ("WebAssembly & wasm-bindgen", 92),
            ("Tokio / Hyper / Axum", 90),
            ("Unsafe FFI & SIMD Basics", 80),
        ],
    },
    SkillGroup {
        code: "02",
        title: "Backend & Distributed Systems",
        summary: "Xây dựng API chịu tải cao, worker tự động hoá thời gian thực và đối soát giao dịch ổn định.",
        items: &[
            ("HTTP/1.1 & WebSocket Engine", 91),
            ("PostgreSQL / SQLite / Redis", 88),
            ("Docker & CI/CD GitHub Actions", 90),
            ("Webhook & Cron Realtime Jobs", 93),
        ],
    },
    SkillGroup {
        code: "03",
        title: "Interactive Web & Rendering",
        summary: "Kết hợp sức mạnh tính toán của Rust với bố cục biên tập rõ ràng và đồ hoạ 60fps.",
        items: &[
            ("Canvas 2D / WebGL via web-sys", 89),
            ("Design System & Vanilla CSS", 94),
            ("TypeScript & Modern Web APIs", 91),
            ("Accessibility & Performance", 92),
        ],
    },
];

pub const PROJECTS: &[Project] = &[
    Project {
        id: "oxide-portfolio",
        code: "CRATE-01",
        title: "Oxide WASM Portfolio Engine",
        category: ProjectCategory::Rust,
        year: "2026",
        metric: "100% Rust · <95KB WASM",
        tagline: "Trang giới thiệu bản thân biên dịch hoàn toàn từ Rust sang WebAssembly, kèm server HTTP Rust đa luồng.",
        summary: "Thay vì dựa vào các framework JavaScript nặng nề, toàn bộ DOM, bộ lọc, terminal CLI, mô phỏng vật lý 60fps trên Canvas và thuật toán SHA-256/Sieve đều được biên dịch trực tiếp từ mã nguồn Rust (.rs).",
        architecture: "Biên dịch kép từ một Cargo workspace duy nhất: lib target xuất cdylib wasm32-unknown-unknown chạy trên mọi static hosting; bin target chạy server HTTP/1.1 viết bằng std::net::TcpListener với 0 dependency ngoài.",
        stack: &["Rust 2021", "wasm-bindgen", "web-sys", "Canvas 2D", "HTTP/1.1"],
        highlights: &[
            "Không dùng React/Vue/Next.js — toàn bộ state quản lý qua Rc<RefCell<AppState>> an toàn.",
            "Tích hợp benchmark chạy thuật toán Rust thật trực tiếp trong bộ nhớ tuyến tính WASM.",
            "Chạy được cả trên shared hosting tĩnh lẫn cargo run --release với REST API sống.",
        ],
        repo_label: "tuandat-portfolio",
    },
    Project {
        id: "toolvideo-pipeline",
        code: "CRATE-02",
        title: "ToolVideo Native Media Pipeline",
        category: ProjectCategory::Systems,
        year: "2026",
        metric: "4.2x tốc độ render",
        tagline: "Hệ thống xử lý cắt dựng video tự động đa luồng với hàng đợi tác vụ an toàn và giám sát tiến độ realtime.",
        summary: "Thiết kế luồng xử lý media hiệu năng cao hỗ trợ cắt khung hình thông minh, ghép phụ đề hàng loạt và phân bổ tiến trình FFmpeg tối ưu theo số nhân CPU/GPU.",
        architecture: "Kiến trúc worker pool tách biệt hàng đợi tác vụ, retry tự động khi lỗi I/O và xuất log chuẩn hoá JSON để giao diện web theo dõi từng phần trăm hoàn thành.",
        stack: &["Rust", "Tokio", "FFmpeg", "Worker Pool", "CLI"],
        highlights: &[
            "Giảm 62% thời gian chờ xử lý lô 50 video ngắn nhờ lập lịch song song thông minh.",
            "Kiểm soát chặt bộ nhớ đệm và dọn tệp tạm tự động theo vòng đời RAII của Rust.",
            "Hỗ trợ cấu hình preset xuất video linh hoạt cho TikTok, Reels và YouTube Shorts.",
        ],
        repo_label: "toolvideo",
    },
    Project {
        id: "sepay-ledger-cron",
        code: "CRATE-03",
        title: "Auto-Banking & Ledger Reconciler",
        category: ProjectCategory::Systems,
        year: "2025",
        metric: "99.98% uptime · 1s sync",
        tagline: "Dịch vụ đối soát giao dịch VietQR tự động mỗi giây với khóa chống trùng giao dịch idempotent.",
        summary: "Xây dựng bộ xử lý webhook & polling ngân hàng theo chu kỳ 1 giây giúp cộng số dư, sinh mã bản quyền và gửi thông báo tức thì mà không xảy ra race-condition.",
        architecture: "Sử dụng hàng đợi idempotency key theo mã giao dịch ngân hàng, xác thực chữ ký HMAC-SHA256 và ghi sổ cái kế toán kép (double-entry ledger) đảm bảo không sai lệch số dư.",
        stack: &["Rust", "PostgreSQL", "HMAC-SHA256", "VietQR EMVCo", "Docker"],
        highlights: &[
            "Xử lý ổn định hàng nghìn yêu cầu kiểm tra trạng thái đơn đồng thời với mức RAM dưới 45MB.",
            "Cơ chế đối chiếu chéo tự động phát hiện giao dịch thiếu nội dung hoặc chuyển sai mệnh giá.",
            "Tích hợp mã VietQR chuẩn EMVCo tính CRC-16/CCITT-FALSE trực tiếp không cần gọi API ngoài.",
        ],
        repo_label: "sepay-reconciler",
    },
    Project {
        id: "ferris-qr-codec",
        code: "CRATE-04",
        title: "Zero-Dep ISO QR & Reed-Solomon",
        category: ProjectCategory::Rust,
        year: "2025",
        metric: "0 dependencies · 18KB",
        tagline: "Thư viện mã hoá QR ISO/IEC 18004 viết hoàn toàn bằng Rust thuần hỗ trợ UTF-8 và sửa lỗi ECC.",
        summary: "Cài đặt đầy đủ trường hữu hạn GF(256), đa thức sinh Reed-Solomon, ma trận định vị, 8 mặt nạ tối ưu độ tương phản và xuất thẳng ra SVG hoặc Canvas WASM.",
        architecture: "Thiết kế no_std-friendly giúp tái sử dụng cùng một lõi Rust trên cả vi điều khiển nhúng, ứng dụng desktop và trình duyệt WebAssembly.",
        stack: &["Rust no_std", "GF(256)", "Reed-Solomon", "WASM", "SVG"],
        highlights: &[
            "Mã hoá tiếng Việt UTF-8 chuẩn Byte Mode, quét chính xác trên mọi camera iOS & Android.",
            "Thời gian sinh mã QR phiên bản V1–V14 trung bình chỉ 0.08ms trong trình duyệt.",
            "Kiểm thử đơn vị tự động với hơn 120 bộ vector kiểm chứng chuẩn ISO.",
        ],
        repo_label: "ferris-qr",
    },
    Project {
        id: "pulse-canvas-viz",
        code: "CRATE-05",
        title: "Harmonic Field 60fps WASM Studio",
        category: ProjectCategory::Ui,
        year: "2025",
        metric: "60fps ổn định",
        tagline: "Bộ mô phỏng trường hấp dẫn và sóng giao thoa điều khiển bởi vật lý Rust chạy mượt trên di động.",
        summary: "Tận dụng tốc độ tính toán số thực của WebAssembly để cập nhật toạ độ hạt, trường lực con trỏ và sóng lan truyền mà không tạo rác bộ nhớ JavaScript.",
        architecture: "Cấp phát cố định mảng hạt trên stack/Vec một lần duy nhất lúc khởi chạy, truyền trực tiếp kết quả vẽ vào Canvas 2D thông qua web-sys.",
        stack: &["Rust", "web-sys", "Canvas 2D", "Physics", "DPI Scaling"],
        highlights: &[
            "Tự động nhân tỉ lệ devicePixelRatio cho màn hình Retina sắc nét.",
            "Tạm dừng tính toán khi tab ẩn để tiết kiệm pin tối đa cho laptop & điện thoại.",
            "Đồng bộ bảng màu tức thì khi người dùng chuyển đổi chế độ Sáng / Tối.",
        ],
        repo_label: "harmonic-wasm",
    },
    Project {
        id: "atelier-design-kit",
        code: "CRATE-06",
        title: "Editorial UI & Motion System",
        category: ProjectCategory::Ui,
        year: "2024",
        metric: "98/100 Lighthouse",
        tagline: "Hệ thống thiết kế giao diện biên tập tối giản ưu tiên nhịp điệu chữ, khoảng trắng và độ phản hồi xúc giác.",
        summary: "Bộ quy chuẩn token màu sắc, hệ lưới linh hoạt và thành phần giao diện không phụ thuộc thư viện CSS nặng, tập trung vào tốc độ tải đầu trang cực nhanh.",
        architecture: "Chuẩn hoá biến CSS ngữ nghĩa hỗ trợ đồng thời giao diện tối sâu và nền giấy sáng, tách biệt hoàn toàn lớp cấu trúc HTML khỏi hiệu ứng tương tác.",
        stack: &["Vanilla CSS", "Design Tokens", "Typography", "A11y", "Responsive"],
        highlights: &[
            "Hỗ trợ điều hướng bàn phím đầy đủ (Esc, Tab, phím tắt CLI) đạt chuẩn tương phản cao.",
            "Không tràn ngang trên mọi kích thước từ 360px mobile tới màn hình ultrawide.",
            "Thời gian First Contentful Paint dưới 0.4 giây trên mạng 4G phổ thông.",
        ],
        repo_label: "editorial-kit",
    },
];

pub const MILESTONES: &[Milestone] = &[
    Milestone {
        period: "2025 — Hiện tại",
        role: "Independent Systems & Creative Engineer",
        org: "Nexus Studio · TP.HCM",
        summary: "Phát triển hệ sinh thái sản phẩm web hiệu năng cao bằng Rust/WASM, công cụ tự động hoá media và giải pháp thương mại điện tử tối ưu tốc độ.",
        tags: &["Rust", "WebAssembly", "Automation", "Product Design"],
    },
    Milestone {
        period: "2024 — 2025",
        role: "Senior Frontend & Runtime Engineer",
        org: "Product Engineering Team",
        summary: "Tái cấu trúc kiến trúc giao diện thời gian thực, rút ngắn 55% thời gian tải trang và xây dựng hệ thống biểu đồ/canvas mượt 60fps.",
        tags: &["TypeScript", "Canvas 2D", "Performance", "Design System"],
    },
    Milestone {
        period: "2023 — 2024",
        role: "Backend & Automation Developer",
        org: "FinTech & E-Commerce Solutions",
        summary: "Thiết kế luồng webhook thanh toán tự động, dịch vụ đối soát giao dịch độ tin cậy cao và hạ tầng triển khai CI/CD tự động.",
        tags: &["Backend API", "PostgreSQL", "Webhook", "CI/CD"],
    },
    Milestone {
        period: "2022 — 2023",
        role: "Full-Stack Software Engineer",
        org: "Khởi đầu hành trình",
        summary: "Xây dựng các ứng dụng web đầu tiên, nghiên cứu sâu về hệ thống, thuật toán, cấu trúc dữ liệu và thẩm mỹ tối giản trong thiết kế sản phẩm.",
        tags: &["Algorithms", "Linux", "Web Standards", "Clean Code"],
    },
];
