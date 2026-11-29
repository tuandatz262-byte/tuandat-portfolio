(() => {
  'use strict';

  /* =========================================================================
     1. PRODUCT CATALOG (10 CURATED UNISEX CONTEMPORARY PIECES)
     ========================================================================= */
  const FREE_SHIP_MIN = 799000;
  const STANDARD_SHIP = 30000;

  const PROMOS = {
    NEXUS10: { type: 'percent', value: 10, label: 'Giảm 10% (NEXUS10)' },
    CHAOBAN: { type: 'flat', value: 50000, label: 'Giảm 50.000đ (CHAOBAN)' },
    FREESHIP: { type: 'freeship', value: 0, label: 'Miễn phí vận chuyển (FREESHIP)' }
  };

  const PRODUCTS = [
    {
      id: 'nx-tee-01',
      sku: 'NX-AW26-001',
      name: 'Áo Thun Heavyweight Boxy 280GSM',
      category: 'tees',
      categoryLabel: 'Áo thun & Polo',
      fit: 'Unisex',
      price: 390000,
      oldPrice: null,
      badge: 'Bán chạy',
      badgeType: '',
      isNew: false,
      featuredRank: 1,
      image: 'assets/prod_tee_boxy.webp',
      colors: [
        { name: 'Trắng Ngà', hex: '#EDE8DF' },
        { name: 'Than Đen', hex: '#232220' },
        { name: 'Xám Đá', hex: '#9A968F' }
      ],
      sizes: ['S', 'M', 'L', 'XL'],
      desc: 'Áo thun phom boxy vai rủ hiện đại với cổ bo dệt dày dặn chống dão. Bề mặt cotton chải kỹ mịn mát, đứng dáng gọn gàng cả khi mặc đơn lẻ lẫn phối layering.',
      material: '100% Cotton Supima hữu cơ định lượng 280GSM',
      care: 'Giặt máy chế độ nhẹ 30°C, phơi ngang tránh nắng gắt',
      modelNote: 'Mẫu cao 1m68 mặc size M (phom rộng vừa)'
    },
    {
      id: 'nx-shirt-02',
      sku: 'NX-AW26-002',
      name: 'Sơ Mi Linen Châu Âu Dáng Rộng',
      category: 'shirts',
      categoryLabel: 'Sơ mi',
      fit: 'Unisex',
      price: 790000,
      oldPrice: null,
      badge: 'Mới',
      badgeType: 'is-olive',
      isNew: true,
      featuredRank: 2,
      image: 'assets/prod_shirt_linen.webp',
      colors: [
        { name: 'Cát Yến Mạch', hex: '#D8CBB8' },
        { name: 'Trắng Kem', hex: '#F3EFE8' },
        { name: 'Xanh Rêu Nhạt', hex: '#7E8775' }
      ],
      sizes: ['S', 'M', 'L', 'XL'],
      desc: 'Thiết kế nẹp giấu cúc tối giản với thớ vải lanh tự nhiên thoáng khí vượt trội. Đã qua công đoạn wash mềm enzyme giúp giảm nhăn cứng và mềm rủ ngay từ lần mặc đầu.',
      material: '100% European Flax Linen 175GSM đã wash mềm',
      care: 'Giặt nhẹ bằng nước lạnh, ủi hơi nước khi còn ẩm',
      modelNote: 'Mẫu cao 1m70 mặc size M'
    },
    {
      id: 'nx-jacket-03',
      sku: 'NX-AW26-003',
      name: 'Áo Khoác Len Cropped Overshirt',
      category: 'outerwear',
      categoryLabel: 'Áo khoác',
      fit: 'Nam',
      price: 1590000,
      oldPrice: 1850000,
      badge: '-14%',
      badgeType: 'is-sale',
      isNew: true,
      featuredRank: 3,
      image: 'assets/prod_jacket_wool.webp',
      colors: [
        { name: 'Than Obsidian', hex: '#28292B' },
        { name: 'Nâu Espresso', hex: '#43352D' }
      ],
      sizes: ['S', 'M', 'L', 'XL'],
      desc: 'Áo khoác dáng ngắn ngang hông tạo tỷ lệ chân dài sắc nét. Kết cấu dạ len pha ép mịn giữ ấm vừa phải, trang bị cúc sừng tự nhiên và túi sườn giấu tinh tế.',
      material: '65% Wool tuyển chọn, 35% Recycled Poly dày dặn',
      care: 'Giặt khô chuyên nghiệp để giữ phom vai tối ưu',
      modelNote: 'Mẫu cao 1m80 nặng 72kg mặc size L'
    },
    {
      id: 'nx-trousers-04',
      sku: 'NX-AW26-004',
      name: 'Quần Tây Xếp Ly Đôi Ống Rộng',
      category: 'trousers',
      categoryLabel: 'Quần dài',
      fit: 'Unisex',
      price: 890000,
      oldPrice: null,
      badge: 'Bán chạy',
      badgeType: '',
      isNew: false,
      featuredRank: 4,
      image: 'assets/prod_trousers_pleated.webp',
      colors: [
        { name: 'Xám Chì', hex: '#414448' },
        { name: 'Đen Tuyền', hex: '#191817' },
        { name: 'Kem Đá', hex: '#DFD8CC' }
      ],
      sizes: ['S', 'M', 'L', 'XL'],
      desc: 'Quần tây ống rộng suông rủ thanh thoát với hai nếp ly sâu phía trước giúp tôn dáng và thoải mái khi di chuyển. Cạp quần có nấc tinh chỉnh ẩn bên hông.',
      material: '72% Tropical Wool Blend, 25% Viscose, 3% Elastane',
      care: 'Giặt nhẹ chế độ đồ len, ủi ở nhiệt độ trung bình',
      modelNote: 'Mẫu cao 1m72 mặc size M'
    },
    {
      id: 'nx-cardigan-05',
      sku: 'NX-AW26-005',
      name: 'Áo Cardigan Len Merino Dệt Mịn',
      category: 'knitwear',
      categoryLabel: 'Len & Knitwear',
      fit: 'Nữ',
      price: 1190000,
      oldPrice: null,
      badge: 'Mới',
      badgeType: 'is-olive',
      isNew: true,
      featuredRank: 5,
      image: 'assets/prod_cardigan_merino.webp',
      colors: [
        { name: 'Nâu Espresso', hex: '#3F2F28' },
        { name: 'Be Yến Mạch', hex: '#CBBBA6' },
        { name: 'Đen Mực', hex: '#1F1E1D' }
      ],
      sizes: ['S', 'M', 'L', 'XL'],
      desc: 'Áo khoác len cổ chữ V dệt kim mịn 12-gauge siêu mềm nhẹ, không gây châm chích da. Thiết kế cúc đồng màu tối giản dễ khoác ngoài áo thun hoặc sơ mi công sở.',
      material: '100% Extra-Fine Australian Merino Wool',
      care: 'Giặt tay nước lạnh với dầu gội len, phơi phẳng',
      modelNote: 'Mẫu cao 1m66 mặc size S'
    },
    {
      id: 'nx-trench-06',
      sku: 'NX-AW26-006',
      name: 'Áo Khoác Trench Coat Hai Hàng Cúc',
      category: 'outerwear',
      categoryLabel: 'Áo khoác',
      fit: 'Nữ',
      price: 2290000,
      oldPrice: null,
      badge: 'Signature',
      badgeType: '',
      isNew: true,
      featuredRank: 6,
      image: 'assets/prod_trench_coat.webp',
      colors: [
        { name: 'Khaki Cát', hex: '#B8A68A' },
        { name: 'Đen Cổ Điển', hex: '#22211F' }
      ],
      sizes: ['S', 'M', 'L', 'XL'],
      desc: 'Biểu tượng mùa Thu/Đông từ NEXUS ATELIER. Dáng dài kiến trúc với vải cotton gabardine dệt khít trượt nước nhẹ, đai thắt eo tháo rời và ve cổ cắt sắc sảo.',
      material: '100% High-Density Cotton Gabardine trượt nước',
      care: 'Giặt khô hoặc lau sạch vết bẩn cục bộ',
      modelNote: 'Mẫu cao 1m71 mặc size M'
    },
    {
      id: 'nx-polo-07',
      sku: 'NX-AW26-007',
      name: 'Áo Polo Dệt Waffle Cổ Mở',
      category: 'tees',
      categoryLabel: 'Áo thun & Polo',
      fit: 'Nam',
      price: 650000,
      oldPrice: null,
      badge: '',
      badgeType: '',
      isNew: false,
      featuredRank: 7,
      image: 'assets/prod_polo_knit.webp',
      colors: [
        { name: 'Xanh Ô-liu Nhạt', hex: '#7D846D' },
        { name: 'Trắng Ngà', hex: '#ECE7DD' },
        { name: 'Xanh Than', hex: '#29323D' }
      ],
      sizes: ['S', 'M', 'L', 'XL'],
      desc: 'Áo polo dệt tổ ong thoáng khí với phần cổ mở không cúc mang hơi thở Địa Trung Hải. Bo gấu gọn gàng giúp mặc đẹp tự nhiên mà không cần sơ vin.',
      material: '85% Combed Cotton, 15% Linen Knit',
      care: 'Giặt máy túi lưới chế độ nhẹ, phơi phẳng',
      modelNote: 'Mẫu cao 1m78 mặc size L'
    },
    {
      id: 'nx-tote-08',
      sku: 'NX-AW26-008',
      name: 'Túi Tote Da Hạt Kiến Trúc',
      category: 'accessories',
      categoryLabel: 'Phụ kiện',
      fit: 'Unisex',
      price: 1690000,
      oldPrice: null,
      badge: 'Giới hạn',
      badgeType: '',
      isNew: true,
      featuredRank: 8,
      image: 'assets/prod_tote_leather.webp',
      colors: [
        { name: 'Đen Da Hạt', hex: '#1B1A19' },
        { name: 'Nâu Cà Phê', hex: '#4B362A' }
      ],
      sizes: ['One Size'],
      desc: 'Túi tote đứng phom từ da bò hạt lì chọn lọc, sức chứa thoải mái cho laptop 14 inch, sổ tay và vật dụng hàng ngày. Bên trong lót vải cotton dày kèm ngăn khóa kéo.',
      material: '100% Da bò thật vân hạt tự nhiên (Full-grain)',
      care: 'Lau bằng khăn mềm khô, bảo quản túi vải dustbag',
      modelNote: 'Kích thước: Ngang 36cm × Cao 34cm × Rộng đáy 13cm'
    },
    {
      id: 'nx-denim-09',
      sku: 'NX-AW26-009',
      name: 'Quần Jean Selvedge Nhật Ống Đứng',
      category: 'trousers',
      categoryLabel: 'Quần dài',
      fit: 'Unisex',
      price: 1150000,
      oldPrice: null,
      badge: '',
      badgeType: '',
      isNew: false,
      featuredRank: 9,
      image: 'assets/prod_denim_selvedge.webp',
      colors: [
        { name: 'Indigo Thô', hex: '#232B3B' },
        { name: 'Đen Wash Nhẹ', hex: '#2D2D2D' }
      ],
      sizes: ['S', 'M', 'L', 'XL'],
      desc: 'Quần denim biên vải đỏ dệt trên khung cửi truyền thống 13.5oz. Phom ống đứng thoải mái dễ xắn gấu khoe đường biên selvedge sắc nét, phai màu tự nhiên theo thời gian mặc.',
      material: '100% Japanese Raw Selvedge Cotton 13.5oz',
      care: 'Hạn chế giặt thường xuyên, lộn trái giặt nước lạnh riêng',
      modelNote: 'Mẫu cao 1m75 mặc size M'
    },
    {
      id: 'nx-knit-10',
      sku: 'NX-AW26-010',
      name: 'Áo Len Cổ Cao Cotton Cashmere',
      category: 'knitwear',
      categoryLabel: 'Len & Knitwear',
      fit: 'Unisex',
      price: 980000,
      oldPrice: 1120000,
      badge: '-13%',
      badgeType: 'is-sale',
      isNew: true,
      featuredRank: 10,
      image: 'assets/prod_sweater_mockneck.webp',
      colors: [
        { name: 'Xám Đá Melange', hex: '#ABA79F' },
        { name: 'Than Chì', hex: '#313234' },
        { name: 'Kem Ấm', hex: '#E6DFD3' }
      ],
      sizes: ['S', 'M', 'L', 'XL'],
      desc: 'Áo len cổ lọ thấp (mock-neck) pha cashmere tạo độ mềm mịn êm ái trên cổ. Phom relaxed vai xuôi vừa phải dễ kết hợp cùng quần tây xếp ly hoặc áo khoác ngoài.',
      material: '90% Organic Cotton, 10% Cashmere dệt bông mềm',
      care: 'Giặt tay nước lạnh, phơi phẳng trên khăn khô',
      modelNote: 'Mẫu cao 1m79 mặc size L'
    }
  ];

  const LOOKBOOK_IDS = ['nx-shirt-02', 'nx-trousers-04', 'nx-tote-08'];

  /* =========================================================================
     2. STATE & PERSISTENCE
     ========================================================================= */
  const state = {
    category: 'all',
    fit: 'all',
    priceRange: 'all',
    sort: 'featured',
    cardColors: {},
    activeLookIdx: 0,
    cart: loadJSON('nexus_atelier_cart_v1', []),
    wishlist: loadJSON('nexus_atelier_wish_v1', []),
    orders: loadJSON('nexus_atelier_orders_v1', []),
    promoCode: loadJSON('nexus_atelier_promo_v1', '') || '',
    checkoutPayment: 'cod',
    pendingOrderCode: ''
  };

  function loadJSON(key, fallback) {
    try {
      const raw = localStorage.getItem(key);
      return raw ? JSON.parse(raw) : fallback;
    } catch (_) {
      return fallback;
    }
  }

  function saveJSON(key, val) {
    try {
      localStorage.setItem(key, JSON.stringify(val));
    } catch (_) {}
  }

  function formatVND(num) {
    return Number(num || 0).toLocaleString('vi-VN') + 'đ';
  }

  function stripVN(str) {
    return String(str || '')
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/đ/g, 'd')
      .replace(/Đ/g, 'D')
      .toLowerCase();
  }

  function getProduct(id) {
    return PRODUCTS.find(p => p.id === id) || null;
  }

  function getSelectedColor(prod) {
    const idx = state.cardColors[prod.id] || 0;
    return prod.colors[idx] || prod.colors[0];
  }

  /* =========================================================================
     3. TOAST & MODAL / DRAWER MANAGER
     ========================================================================= */
  const backdrop = document.getElementById('overlay-backdrop');
  const toastEl = document.getElementById('site-toast');
  let toastTimer = null;

  function showToast(msg) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.classList.add('is-show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toastEl.classList.remove('is-show'), 2800);
  }

  const OVERLAYS = [
    'search-panel',
    'mobile-nav-drawer',
    'cart-drawer',
    'wishlist-drawer',
    'product-modal',
    'size-modal',
    'checkout-modal',
    'orders-modal'
  ];

  function closeAllOverlays() {
    OVERLAYS.forEach(id => {
      const el = document.getElementById(id);
      if (el) el.classList.remove('is-open');
    });
    if (backdrop) backdrop.classList.remove('is-open');
    document.body.classList.remove('scroll-locked');
    const mobileBtn = document.getElementById('btn-mobile-menu');
    if (mobileBtn) mobileBtn.setAttribute('aria-expanded', 'false');
  }

  function openOverlay(id) {
    closeAllOverlays();
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.add('is-open');
    if (backdrop) backdrop.classList.add('is-open');
    document.body.classList.add('scroll-locked');
    if (id === 'mobile-nav-drawer') {
      const mobileBtn = document.getElementById('btn-mobile-menu');
      if (mobileBtn) mobileBtn.setAttribute('aria-expanded', 'true');
    }
  }

  if (backdrop) backdrop.addEventListener('click', closeAllOverlays);

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeAllOverlays();
    } else if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement?.tagName || '')) {
      e.preventDefault();
      openSearch();
    }
  });

  /* =========================================================================
     4. THEME TOGGLE (EDITORIAL LIGHT DEFAULT + NOIR DARK MODE)
     ========================================================================= */
  const btnTheme = document.getElementById('btn-theme-toggle');
  const iconMoon = document.getElementById('icon-moon');
  const iconSun = document.getElementById('icon-sun');

  function syncThemeIcons() {
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    if (iconMoon) iconMoon.style.display = isDark ? 'none' : 'block';
    if (iconSun) iconSun.style.display = isDark ? 'block' : 'none';
  }

  syncThemeIcons();
  if (btnTheme) {
    btnTheme.addEventListener('click', () => {
      const curr = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
      const next = curr === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-theme', next);
      try { localStorage.setItem('nexus_atelier_theme', next); } catch (_) {}
      syncThemeIcons();
      showToast(next === 'dark' ? 'Đã chuyển sang chế độ Tối (Noir)' : 'Đã chuyển sang chế độ Sáng (Editorial)');
    });
  }

  /* =========================================================================
     5. CATALOG RENDERING, FILTERS, SORTING & QUICK-ADD
     ========================================================================= */
  const productGrid = document.getElementById('product-grid');
  const catalogCount = document.getElementById('catalog-count');

  function getFilteredProducts() {
    let list = PRODUCTS.slice();
    if (state.category !== 'all') {
      list = list.filter(p => p.category === state.category);
    }
    if (state.fit !== 'all') {
      list = list.filter(p => p.fit === state.fit || (state.fit !== 'Unisex' && p.fit === 'Unisex'));
    }
    if (state.priceRange === 'under-600') {
      list = list.filter(p => p.price < 600000);
    } else if (state.priceRange === '600-1200') {
      list = list.filter(p => p.price >= 600000 && p.price <= 1200000);
    } else if (state.priceRange === 'over-1200') {
      list = list.filter(p => p.price > 1200000);
    }

    if (state.sort === 'newest') {
      list.sort((a, b) => Number(b.isNew) - Number(a.isNew) || a.featuredRank - b.featuredRank);
    } else if (state.sort === 'price-asc') {
      list.sort((a, b) => a.price - b.price);
    } else if (state.sort === 'price-desc') {
      list.sort((a, b) => b.price - a.price);
    } else {
      list.sort((a, b) => a.featuredRank - b.featuredRank);
    }
    return list;
  }

  function renderCatalog() {
    if (!productGrid) return;
    const list = getFilteredProducts();
    if (catalogCount) catalogCount.textContent = `${list.length} sản phẩm`;

    if (!list.length) {
      productGrid.innerHTML = `
        <div class="empty-catalog">
          <p style="margin:0 0 12px; font-size:15px; font-weight:500;">Không tìm thấy sản phẩm phù hợp với bộ lọc hiện tại.</p>
          <button type="button" class="btn btn-outline btn-sm" id="btn-reset-filters">Xoá bộ lọc</button>
        </div>
      `;
      const resetBtn = document.getElementById('btn-reset-filters');
      if (resetBtn) resetBtn.addEventListener('click', resetAllFilters);
      return;
    }

    productGrid.innerHTML = list.map(prod => {
      const selColor = getSelectedColor(prod);
      const selColorIdx = state.cardColors[prod.id] || 0;
      const wished = state.wishlist.includes(prod.id);
      const singleSize = prod.sizes.length === 1;

      return `
        <article class="product-card" data-prod-id="${prod.id}">
          <div class="product-media" data-open-qv="${prod.id}">
            <img src="${prod.image}" alt="${prod.name}" width="896" height="1200" loading="lazy" />
            ${prod.badge ? `<div class="product-badges"><span class="badge-tag ${prod.badgeType}">${prod.badge}</span></div>` : ''}
            <button type="button" class="btn-wish ${wished ? 'is-wished' : ''}" data-toggle-wish="${prod.id}" aria-label="${wished ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích'}">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>
            </button>

            <div class="quick-size-tray" aria-label="Thêm nhanh theo size">
              <div class="quick-size-label">
                <span>Thêm nhanh</span>
                <span>${selColor.name}</span>
              </div>
              <div class="quick-size-row ${singleSize ? 'is-single' : ''}">
                ${prod.sizes.map(sz => `<button type="button" class="quick-size-btn" data-quick-add="${prod.id}" data-size="${sz}">${sz}</button>`).join('')}
              </div>
            </div>
          </div>

          <div class="product-info">
            <div class="product-meta-row">
              <span>${prod.categoryLabel}</span>
              <span>${prod.fit}</span>
            </div>
            <h3 class="product-name" data-open-qv="${prod.id}">${prod.name}</h3>
            <div class="product-price-row">
              <span class="price-current">${formatVND(prod.price)}</span>
              ${prod.oldPrice ? `<span class="price-old">${formatVND(prod.oldPrice)}</span>` : ''}
            </div>
            <div class="swatch-row">
              ${prod.colors.map((c, idx) => `
                <button
                  type="button"
                  class="swatch-dot ${idx === selColorIdx ? 'is-active' : ''}"
                  style="background-color:${c.hex};"
                  data-pick-color="${prod.id}"
                  data-color-idx="${idx}"
                  aria-label="Chọn màu ${c.name}"
                  title="${c.name}"
                ></button>
              `).join('')}
              <span class="swatch-name">${selColor.name}</span>
            </div>
          </div>
        </article>
      `;
    }).join('');
  }

  function resetAllFilters() {
    state.category = 'all';
    state.fit = 'all';
    state.priceRange = 'all';
    state.sort = 'featured';
    syncFilterControls();
    renderCatalog();
  }

  function syncFilterControls() {
    document.querySelectorAll('#category-tabs .cat-tab').forEach(btn => {
      const active = btn.dataset.cat === state.category;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    document.querySelectorAll('#fit-pills .fit-pill').forEach(btn => {
      btn.classList.toggle('is-active', btn.dataset.fit === state.fit);
    });
    const priceSel = document.getElementById('price-filter');
    if (priceSel) priceSel.value = state.priceRange;
    const sortSel = document.getElementById('sort-select');
    if (sortSel) sortSel.value = state.sort;
  }

  if (productGrid) {
    productGrid.addEventListener('click', (e) => {
      const wishBtn = e.target.closest('[data-toggle-wish]');
      if (wishBtn) {
        e.stopPropagation();
        toggleWishlist(wishBtn.dataset.toggleWish);
        return;
      }

      const quickBtn = e.target.closest('[data-quick-add]');
      if (quickBtn) {
        e.stopPropagation();
        const prod = getProduct(quickBtn.dataset.quickAdd);
        if (prod) {
          const color = getSelectedColor(prod).name;
          addToCart(prod.id, quickBtn.dataset.size, color, 1);
          openCartDrawer();
        }
        return;
      }

      const colorBtn = e.target.closest('[data-pick-color]');
      if (colorBtn) {
        e.stopPropagation();
        state.cardColors[colorBtn.dataset.pickColor] = Number(colorBtn.dataset.colorIdx) || 0;
        renderCatalog();
        return;
      }

      const qvTrigger = e.target.closest('[data-open-qv]');
      if (qvTrigger) {
        openProductModal(qvTrigger.dataset.openQv);
      }
    });
  }

  document.querySelectorAll('#category-tabs .cat-tab').forEach(btn => {
    btn.addEventListener('click', () => {
      state.category = btn.dataset.cat;
      syncFilterControls();
      renderCatalog();
    });
  });

  document.querySelectorAll('#fit-pills .fit-pill').forEach(btn => {
    btn.addEventListener('click', () => {
      state.fit = btn.dataset.fit;
      syncFilterControls();
      renderCatalog();
    });
  });

  const priceFilterEl = document.getElementById('price-filter');
  if (priceFilterEl) {
    priceFilterEl.addEventListener('change', () => {
      state.priceRange = priceFilterEl.value;
      renderCatalog();
    });
  }

  const sortSelectEl = document.getElementById('sort-select');
  if (sortSelectEl) {
    sortSelectEl.addEventListener('change', () => {
      state.sort = sortSelectEl.value;
      renderCatalog();
    });
  }

  document.querySelectorAll('[data-jump-cat]').forEach(btn => {
    btn.addEventListener('click', () => {
      state.category = btn.dataset.jumpCat;
      state.fit = 'all';
      state.priceRange = 'all';
      syncFilterControls();
      renderCatalog();
      if (btn.hasAttribute('data-mobile-close')) closeAllOverlays();
      const target = document.getElementById('bo-suu-tap');
      if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  });

  /* =========================================================================
     6. PRODUCT DETAIL / QUICK-VIEW MODAL
     ========================================================================= */
  const productModalContent = document.getElementById('product-modal-content');

  function openProductModal(prodId) {
    const prod = getProduct(prodId);
    if (!prod || !productModalContent) return;

    let selectedColorIdx = state.cardColors[prod.id] || 0;
    let selectedSize = prod.sizes.includes('M') ? 'M' : prod.sizes[0];

    function paintModal() {
      const col = prod.colors[selectedColorIdx] || prod.colors[0];
      const wished = state.wishlist.includes(prod.id);
      const singleSize = prod.sizes.length === 1;

      productModalContent.innerHTML = `
        <div class="qv-media">
          <img src="${prod.image}" alt="${prod.name}" width="896" height="1200" />
        </div>
        <div class="qv-body">
          <div>
            <div class="qv-sku">${prod.sku} · ${prod.categoryLabel} · ${prod.fit}</div>
            <h2 class="qv-title" id="qv-title">${prod.name}</h2>
          </div>

          <div class="qv-price-line">
            <span class="price-current">${formatVND(prod.price)}</span>
            ${prod.oldPrice ? `<span class="price-old">${formatVND(prod.oldPrice)}</span>` : ''}
            ${prod.badge ? `<span class="badge-tag ${prod.badgeType}">${prod.badge}</span>` : ''}
          </div>

          <p class="qv-desc">${prod.desc}</p>

          <div>
            <div class="option-label">
              <span>Màu sắc: <strong style="color:var(--ink);">${col.name}</strong></span>
            </div>
            <div class="swatch-row">
              ${prod.colors.map((c, idx) => `
                <button type="button" class="swatch-dot ${idx === selectedColorIdx ? 'is-active' : ''}" style="width:22px; height:22px; background-color:${c.hex};" data-qv-color="${idx}" aria-label="Chọn màu ${c.name}" title="${c.name}"></button>
              `).join('')}
            </div>
          </div>

          <div>
            <div class="option-label">
              <span>Kích cỡ: <strong style="color:var(--ink);">${selectedSize}</strong></span>
              ${!singleSize ? `<button type="button" id="btn-qv-size-guide">Bảng quy đổi &amp; Gợi ý size</button>` : ''}
            </div>
            <div class="size-picker ${singleSize ? 'is-single' : ''}">
              ${prod.sizes.map(sz => `<button type="button" class="size-btn ${sz === selectedSize ? 'is-active' : ''}" data-qv-size="${sz}">${sz}</button>`).join('')}
            </div>
          </div>

          <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-top:4px;">
            <button type="button" class="btn btn-primary" id="btn-qv-add">Thêm vào giỏ</button>
            <button type="button" class="btn btn-accent" id="btn-qv-buy">Mua ngay</button>
          </div>

          <button type="button" class="btn btn-outline btn-sm btn-block" id="btn-qv-wish">
            ${wished ? 'Đã lưu trong Yêu thích ✓' : 'Lưu vào danh sách Yêu thích'}
          </button>

          <div class="qv-specs">
            <div><strong>Chất liệu</strong><span>${prod.material}</span></div>
            <div><strong>Bảo quản</strong><span>${prod.care}</span></div>
            <div><strong>Tham khảo</strong><span>${prod.modelNote}</span></div>
          </div>
        </div>
      `;

      productModalContent.querySelectorAll('[data-qv-color]').forEach(b => {
        b.addEventListener('click', () => {
          selectedColorIdx = Number(b.dataset.qvColor) || 0;
          state.cardColors[prod.id] = selectedColorIdx;
          paintModal();
          renderCatalog();
        });
      });

      productModalContent.querySelectorAll('[data-qv-size]').forEach(b => {
        b.addEventListener('click', () => {
          selectedSize = b.dataset.qvSize;
          paintModal();
        });
      });

      const sgBtn = document.getElementById('btn-qv-size-guide');
      if (sgBtn) sgBtn.addEventListener('click', () => openOverlay('size-modal'));

      document.getElementById('btn-qv-add').addEventListener('click', () => {
        addToCart(prod.id, selectedSize, col.name, 1);
        openCartDrawer();
      });

      document.getElementById('btn-qv-buy').addEventListener('click', () => {
        addToCart(prod.id, selectedSize, col.name, 1);
        openCheckoutModal();
      });

      document.getElementById('btn-qv-wish').addEventListener('click', () => {
        toggleWishlist(prod.id);
        paintModal();
      });
    }

    paintModal();
    openOverlay('product-modal');
  }

  document.getElementById('btn-close-product')?.addEventListener('click', closeAllOverlays);

  /* =========================================================================
     7. EDITORIAL LOOKBOOK — SHOP THE LOOK
     ========================================================================= */
  const lookbookItemsEl = document.getElementById('lookbook-items');
  const lookbookComboPriceEl = document.getElementById('lookbook-combo-price');

  function renderLookbook() {
    if (!lookbookItemsEl) return;
    const lookProds = LOOKBOOK_IDS.map(getProduct).filter(Boolean);
    const rawSum = lookProds.reduce((s, p) => s + p.price, 0);
    const comboPrice = Math.round(rawSum * 0.9);
    if (lookbookComboPriceEl) lookbookComboPriceEl.textContent = formatVND(comboPrice);

    lookbookItemsEl.innerHTML = lookProds.map((p, idx) => `
      <div class="look-item ${idx === state.activeLookIdx ? 'is-active' : ''}" data-look-row="${idx}">
        <img src="${p.image}" alt="${p.name}" width="68" height="88" loading="lazy" />
        <div>
          <div class="look-item-num">0${idx + 1} · ${p.categoryLabel}</div>
          <h4>${p.name}</h4>
          <div class="look-item-price">${formatVND(p.price)}</div>
        </div>
        <button type="button" class="btn btn-outline btn-sm" data-look-view="${p.id}">Chọn size</button>
      </div>
    `).join('');

    document.querySelectorAll('.hotspot-pin').forEach(pin => {
      pin.classList.toggle('is-active', Number(pin.dataset.lookIdx) === state.activeLookIdx);
    });

    lookbookItemsEl.querySelectorAll('[data-look-row]').forEach(row => {
      row.addEventListener('click', (e) => {
        if (e.target.closest('[data-look-view]')) return;
        state.activeLookIdx = Number(row.dataset.lookRow);
        renderLookbook();
      });
    });

    lookbookItemsEl.querySelectorAll('[data-look-view]').forEach(btn => {
      btn.addEventListener('click', () => openProductModal(btn.dataset.lookView));
    });
  }

  document.querySelectorAll('.hotspot-pin').forEach(pin => {
    pin.addEventListener('click', () => {
      state.activeLookIdx = Number(pin.dataset.lookIdx) || 0;
      renderLookbook();
    });
  });

  document.getElementById('btn-add-look-combo')?.addEventListener('click', () => {
    LOOKBOOK_IDS.forEach(id => {
      const p = getProduct(id);
      if (!p) return;
      const defaultSz = p.sizes.includes('M') ? 'M' : p.sizes[0];
      addToCart(p.id, defaultSz, p.colors[0].name, 1, true);
    });
    state.promoCode = 'NEXUS10';
    saveJSON('nexus_atelier_promo_v1', state.promoCode);
    renderCart();
    openCartDrawer();
    showToast('Đã thêm trọn bộ 3 món Lookbook & áp mã giảm 10% NEXUS10!');
  });

  /* =========================================================================
     8. SHOPPING BAG, PROMO CODES & FREE SHIPPING PROGRESS
     ========================================================================= */
  function addToCart(prodId, size, color, qty = 1, silent = false) {
    const prod = getProduct(prodId);
    if (!prod) return;
    const key = `${prodId}__${size}__${color}`;
    const existing = state.cart.find(item => item.key === key);
    if (existing) {
      existing.qty = Math.min(20, existing.qty + qty);
    } else {
      state.cart.push({
        key,
        id: prod.id,
        name: prod.name,
        price: prod.price,
        image: prod.image,
        size,
        color,
        qty
      });
    }
    saveJSON('nexus_atelier_cart_v1', state.cart);
    renderCart();
    if (!silent) showToast(`Đã thêm "${prod.name}" (Size ${size}) vào giỏ hàng`);
  }

  function updateCartQty(key, delta) {
    const idx = state.cart.findIndex(i => i.key === key);
    if (idx < 0) return;
    state.cart[idx].qty += delta;
    if (state.cart[idx].qty <= 0) state.cart.splice(idx, 1);
    saveJSON('nexus_atelier_cart_v1', state.cart);
    renderCart();
  }

  function removeCartItem(key) {
    state.cart = state.cart.filter(i => i.key !== key);
    saveJSON('nexus_atelier_cart_v1', state.cart);
    renderCart();
  }

  function calcCartTotals() {
    const itemCount = state.cart.reduce((s, i) => s + i.qty, 0);
    const subtotal = state.cart.reduce((s, i) => s + i.price * i.qty, 0);
    const promo = PROMOS[state.promoCode] || null;
    let discount = 0;
    if (promo && subtotal > 0) {
      if (promo.type === 'percent') discount = Math.round(subtotal * (promo.value / 100));
      else if (promo.type === 'flat') discount = Math.min(subtotal, promo.value);
    }
    const freeBySubtotal = subtotal >= FREE_SHIP_MIN;
    const freeByPromo = !!(promo && promo.type === 'freeship');
    const shipping = subtotal === 0 || freeBySubtotal || freeByPromo ? 0 : STANDARD_SHIP;
    const total = Math.max(0, subtotal - discount + shipping);
    return { itemCount, subtotal, discount, shipping, total, promo, freeBySubtotal, freeByPromo };
  }

  function renderCart() {
    const totals = calcCartTotals();
    const badge = document.getElementById('cart-count-badge');
    const drawerCount = document.getElementById('cart-drawer-count');
    if (badge) {
      badge.dataset.count = String(totals.itemCount);
      badge.textContent = totals.itemCount > 0 ? String(totals.itemCount) : '';
    }
    if (drawerCount) drawerCount.textContent = String(totals.itemCount);

    // Free Shipping Meter
    const meterLabel = document.getElementById('shipping-meter-label');
    const meterPct = document.getElementById('shipping-meter-pct');
    const meterFill = document.getElementById('shipping-bar-fill');
    const pct = Math.min(100, Math.round((totals.subtotal / FREE_SHIP_MIN) * 100));
    if (meterFill) meterFill.style.width = `${pct}%`;
    if (meterPct) meterPct.textContent = `${pct}%`;
    if (meterLabel) {
      if (totals.subtotal >= FREE_SHIP_MIN || totals.freeByPromo) {
        meterLabel.innerHTML = 'Đơn hàng của bạn đã được <strong>Miễn phí vận chuyển ✓</strong>';
      } else {
        meterLabel.innerHTML = `Mua thêm <strong>${formatVND(FREE_SHIP_MIN - totals.subtotal)}</strong> để miễn phí vận chuyển`;
      }
    }

    const listHost = document.getElementById('cart-items-list');
    const footEl = document.getElementById('cart-drawer-foot');
    if (!listHost) return;

    if (!state.cart.length) {
      listHost.innerHTML = `
        <div style="text-align:center; padding:56px 12px;">
          <p style="font-family:var(--font-display); font-size:26px; margin:0 0 8px;">Giỏ hàng đang trống</p>
          <p style="font-size:13px; color:var(--ink-secondary); margin:0 0 22px;">Khám phá các thiết kế tối giản chuẩn phom Nam &amp; Nữ mới nhất.</p>
          <button type="button" class="btn btn-primary btn-sm" id="btn-empty-shop">Xem sản phẩm ngay</button>
        </div>
      `;
      if (footEl) footEl.style.display = 'none';
      document.getElementById('btn-empty-shop')?.addEventListener('click', () => {
        closeAllOverlays();
        document.getElementById('bo-suu-tap')?.scrollIntoView({ behavior: 'smooth' });
      });
      return;
    }

    if (footEl) footEl.style.display = 'block';
    listHost.innerHTML = state.cart.map(item => `
      <div class="cart-item">
        <img src="${item.image}" alt="${item.name}" width="74" height="98" />
        <div>
          <div class="cart-item-top">
            <h4 class="cart-item-title">${item.name}</h4>
            <span class="font-mono" style="font-size:13px; font-weight:600; white-space:nowrap;">${formatVND(item.price * item.qty)}</span>
          </div>
          <div class="cart-item-variant">Màu: ${item.color} · Size: <strong>${item.size}</strong></div>
          <div class="cart-item-bottom">
            <div class="qty-stepper">
              <button type="button" data-qty-minus="${item.key}" aria-label="Giảm số lượng">&minus;</button>
              <span>${item.qty}</span>
              <button type="button" data-qty-plus="${item.key}" aria-label="Tăng số lượng">&plus;</button>
            </div>
            <button type="button" class="btn-remove-line" data-remove-key="${item.key}">Xoá</button>
          </div>
        </div>
      </div>
    `).join('');

    listHost.querySelectorAll('[data-qty-minus]').forEach(b => b.addEventListener('click', () => updateCartQty(b.dataset.qtyMinus, -1)));
    listHost.querySelectorAll('[data-qty-plus]').forEach(b => b.addEventListener('click', () => updateCartQty(b.dataset.qtyPlus, 1)));
    listHost.querySelectorAll('[data-remove-key]').forEach(b => b.addEventListener('click', () => removeCartItem(b.dataset.removeKey)));

    document.getElementById('cart-subtotal').textContent = formatVND(totals.subtotal);
    const discRow = document.getElementById('cart-discount-row');
    if (discRow) {
      discRow.style.display = totals.discount > 0 ? 'flex' : 'none';
      document.getElementById('cart-discount-label').textContent = totals.promo ? totals.promo.label : 'Giảm giá';
      document.getElementById('cart-discount-val').textContent = `-${formatVND(totals.discount)}`;
    }
    document.getElementById('cart-shipping').textContent = totals.shipping === 0 ? 'Miễn phí' : formatVND(totals.shipping);
    document.getElementById('cart-total').textContent = formatVND(totals.total);

    const promoInput = document.getElementById('promo-input');
    if (promoInput && document.activeElement !== promoInput) promoInput.value = state.promoCode;
    document.querySelectorAll('[data-apply-promo]').forEach(ch => {
      ch.classList.toggle('is-applied', ch.dataset.applyPromo === state.promoCode);
    });
  }

  function applyPromoCode(rawCode) {
    const code = String(rawCode || '').trim().toUpperCase();
    if (!code) {
      state.promoCode = '';
      saveJSON('nexus_atelier_promo_v1', '');
      renderCart();
      showToast('Đã gỡ mã giảm giá');
      return;
    }
    if (!PROMOS[code]) {
      showToast(`Mã "${code}" không hợp lệ. Thử NEXUS10, CHAOBAN hoặc FREESHIP!`);
      return;
    }
    state.promoCode = code;
    saveJSON('nexus_atelier_promo_v1', code);
    renderCart();
    showToast(`Đã áp dụng ${PROMOS[code].label}`);
  }

  function openCartDrawer() {
    renderCart();
    openOverlay('cart-drawer');
  }

  document.getElementById('btn-open-cart')?.addEventListener('click', openCartDrawer);
  document.getElementById('btn-close-cart')?.addEventListener('click', closeAllOverlays);

  document.getElementById('promo-form')?.addEventListener('submit', (e) => {
    e.preventDefault();
    applyPromoCode(document.getElementById('promo-input')?.value);
  });

  document.querySelectorAll('[data-apply-promo]').forEach(btn => {
    btn.addEventListener('click', () => applyPromoCode(btn.dataset.applyPromo));
  });

  /* =========================================================================
     9. WISHLIST DRAWER
     ========================================================================= */
  function toggleWishlist(prodId) {
    const prod = getProduct(prodId);
    if (!prod) return;
    const idx = state.wishlist.indexOf(prodId);
    if (idx >= 0) {
      state.wishlist.splice(idx, 1);
      showToast(`Đã bỏ "${prod.name}" khỏi Yêu thích`);
    } else {
      state.wishlist.push(prodId);
      showToast(`Đã lưu "${prod.name}" vào Yêu thích`);
    }
    saveJSON('nexus_atelier_wish_v1', state.wishlist);
    renderWishlist();
    renderCatalog();
  }

  function renderWishlist() {
    const count = state.wishlist.length;
    const badge = document.getElementById('wishlist-count-badge');
    const drawerCount = document.getElementById('wishlist-drawer-count');
    if (badge) {
      badge.dataset.count = String(count);
      badge.textContent = count > 0 ? String(count) : '';
    }
    if (drawerCount) drawerCount.textContent = String(count);

    const listEl = document.getElementById('wishlist-items-list');
    if (!listEl) return;
    if (!count) {
      listEl.innerHTML = `
        <div style="text-align:center; padding:52px 12px;">
          <p style="font-family:var(--font-display); font-size:25px; margin:0 0 8px;">Chưa có sản phẩm yêu thích</p>
          <p style="font-size:13px; color:var(--ink-secondary); margin:0;">Nhấn biểu tượng trái tim trên sản phẩm để lưu lại xem sau.</p>
        </div>
      `;
      return;
    }

    listEl.innerHTML = state.wishlist.map(id => {
      const p = getProduct(id);
      if (!p) return '';
      return `
        <div class="cart-item">
          <img src="${p.image}" alt="${p.name}" width="74" height="98" />
          <div>
            <h4 class="cart-item-title">${p.name}</h4>
            <div class="cart-item-variant font-mono" style="color:var(--ink); font-weight:600;">${formatVND(p.price)}</div>
            <div style="display:flex; gap:8px; margin-top:8px;">
              <button type="button" class="btn btn-primary btn-sm" data-wish-qv="${p.id}">Chọn size</button>
              <button type="button" class="btn btn-ghost btn-sm" data-wish-rm="${p.id}">Bỏ lưu</button>
            </div>
          </div>
        </div>
      `;
    }).join('');

    listEl.querySelectorAll('[data-wish-qv]').forEach(b => b.addEventListener('click', () => openProductModal(b.dataset.wishQv)));
    listEl.querySelectorAll('[data-wish-rm]').forEach(b => b.addEventListener('click', () => toggleWishlist(b.dataset.wishRm)));
  }

  document.getElementById('btn-open-wishlist')?.addEventListener('click', () => {
    renderWishlist();
    openOverlay('wishlist-drawer');
  });
  document.getElementById('btn-close-wishlist')?.addEventListener('click', closeAllOverlays);

  /* =========================================================================
     10. SMART SIZE GUIDE CALCULATOR
     ========================================================================= */
  const sizeHeight = document.getElementById('size-height');
  const sizeWeight = document.getElementById('size-weight');
  let sizeFitPref = 0;

  const SIZE_SPECS = {
    S: 'Rộng vai 46cm · Ngực 104cm · Eo quần 70–74cm',
    M: 'Rộng vai 49cm · Ngực 110cm · Eo quần 75–79cm',
    L: 'Rộng vai 52cm · Ngực 116cm · Eo quần 80–85cm',
    XL: 'Rộng vai 55cm · Ngực 122cm · Eo quần 86–92cm'
  };

  function updateSizeRecommendation() {
    if (!sizeHeight || !sizeWeight) return;
    const h = Number(sizeHeight.value);
    const w = Number(sizeWeight.value);
    document.getElementById('size-height-val').textContent = `${h} cm`;
    document.getElementById('size-weight-val').textContent = `${w} kg`;

    let idx = 1; // M default
    const score = (h - 150) * 0.45 + (w - 45) * 0.85;
    if (score < 16) idx = 0;
    else if (score < 31) idx = 1;
    else if (score < 47) idx = 2;
    else idx = 3;

    idx = Math.max(0, Math.min(3, idx + sizeFitPref));
    const rec = ['S', 'M', 'L', 'XL'][idx];
    document.getElementById('size-rec-badge').textContent = rec;
    document.getElementById('size-rec-note').textContent = SIZE_SPECS[rec];
  }

  if (sizeHeight) sizeHeight.addEventListener('input', updateSizeRecommendation);
  if (sizeWeight) sizeWeight.addEventListener('input', updateSizeRecommendation);
  document.querySelectorAll('#size-pref-pills .fit-pill').forEach(btn => {
    btn.addEventListener('click', () => {
      sizeFitPref = Number(btn.dataset.pref) || 0;
      document.querySelectorAll('#size-pref-pills .fit-pill').forEach(b => b.classList.toggle('is-active', b === btn));
      updateSizeRecommendation();
    });
  });

  ['btn-nav-size', 'btn-catalog-size', 'btn-footer-size', 'btn-mobile-size'].forEach(id => {
    document.getElementById(id)?.addEventListener('click', () => {
      updateSizeRecommendation();
      openOverlay('size-modal');
    });
  });
  document.getElementById('btn-close-size')?.addEventListener('click', closeAllOverlays);

  /* =========================================================================
     11. LIVE ACCENT-INSENSITIVE SEARCH OVERLAY
     ========================================================================= */
  const searchInput = document.getElementById('search-input');
  const searchResults = document.getElementById('search-results');

  function renderSearchResults(q) {
    if (!searchResults) return;
    const norm = stripVN(q).trim();
    const hits = norm
      ? PRODUCTS.filter(p =>
          stripVN(p.name).includes(norm) ||
          stripVN(p.categoryLabel).includes(norm) ||
          stripVN(p.material).includes(norm) ||
          stripVN(p.fit).includes(norm) ||
          p.colors.some(c => stripVN(c.name).includes(norm))
        )
      : PRODUCTS.slice(0, 4);

    if (!hits.length) {
      searchResults.innerHTML = `<p style="grid-column:1/-1; color:var(--ink-secondary); margin:8px 0;">Không tìm thấy mẫu nào khớp với "${q}".</p>`;
      return;
    }

    searchResults.innerHTML = hits.slice(0, 8).map(p => `
      <button type="button" class="search-hit" data-search-qv="${p.id}">
        <img src="${p.image}" alt="${p.name}" width="54" height="72" />
        <span style="min-width:0;">
          <span style="display:block; font-size:13px; font-weight:600; line-height:1.35;">${p.name}</span>
          <span class="font-mono" style="display:block; font-size:12px; color:var(--ink-secondary); margin-top:4px;">${formatVND(p.price)}</span>
        </span>
      </button>
    `).join('');

    searchResults.querySelectorAll('[data-search-qv]').forEach(btn => {
      btn.addEventListener('click', () => openProductModal(btn.dataset.searchQv));
    });
  }

  function openSearch() {
    openOverlay('search-panel');
    renderSearchResults(searchInput ? searchInput.value : '');
    setTimeout(() => searchInput?.focus(), 80);
  }

  document.getElementById('btn-open-search')?.addEventListener('click', openSearch);
  document.getElementById('btn-close-search')?.addEventListener('click', closeAllOverlays);
  searchInput?.addEventListener('input', () => renderSearchResults(searchInput.value));
  document.querySelectorAll('[data-search-term]').forEach(chip => {
    chip.addEventListener('click', () => {
      if (searchInput) searchInput.value = chip.dataset.searchTerm;
      renderSearchResults(chip.dataset.searchTerm);
      searchInput?.focus();
    });
  });

  /* =========================================================================
     12. ISO/IEC 18004 REAL SCANNABLE QR CODE + EMVCO VIETQR PAYLOAD
     ========================================================================= */
  const MiniQR = (() => {
    const EXP = new Uint8Array(512);
    const LOG = new Uint8Array(256);
    for (let i = 0, x = 1; i < 255; i++) {
      EXP[i] = x;
      LOG[x] = i;
      x = (x << 1) ^ (x >= 128 ? 0x11d : 0);
    }
    for (let i = 255; i < 512; i++) EXP[i] = EXP[i - 255];

    const VER_CAP_L = [0, 17, 32, 53, 78, 106, 134, 154, 192, 230, 271];
    const VER_EC_L = [0, 7, 10, 15, 20, 26, 18, 20, 24, 30, 18];
    const VER_BLK_L = [0, 1, 1, 1, 1, 1, 2, 2, 2, 2, 4];
    const ALIGN_POS = [
      [], [], [6, 18], [6, 22], [6, 26], [6, 30],
      [6, 34], [6, 22, 38], [6, 24, 42], [6, 26, 46], [6, 28, 50]
    ];

    function gfMul(a, b) {
      return a === 0 || b === 0 ? 0 : EXP[LOG[a] + LOG[b]];
    }

    function rsGenPoly(deg) {
      let poly = [1];
      for (let i = 0; i < deg; i++) {
        const next = new Array(poly.length + 1).fill(0);
        for (let j = 0; j < poly.length; j++) {
          next[j] ^= poly[j];
          next[j + 1] ^= gfMul(poly[j], EXP[i]);
        }
        poly = next;
      }
      return poly;
    }

    function rsRemainder(data, ecLen) {
      const gen = rsGenPoly(ecLen);
      const rem = new Uint8Array(ecLen);
      for (let i = 0; i < data.length; i++) {
        const factor = data[i] ^ rem[0];
        for (let j = 0; j < ecLen - 1; j++) rem[j] = rem[j + 1];
        rem[ecLen - 1] = 0;
        for (let j = 0; j < ecLen; j++) rem[j] ^= gfMul(gen[j + 1], factor);
      }
      return rem;
    }

    function encode(text) {
      const bytes = Array.from(new TextEncoder().encode(text));
      let ver = 1;
      while (ver <= 10 && bytes.length > VER_CAP_L[ver]) ver++;
      if (ver > 10) ver = 10;

      const size = ver * 4 + 17;
      const numBlocks = VER_BLK_L[ver];
      const ecPerBlock = VER_EC_L[ver];
      const totalCodewords = Math.floor(((size * size) - (ver === 1 ? 202 : (ver < 7 ? 202 + (ALIGN_POS[ver].length * ALIGN_POS[ver].length - 3) * 25 : 238 + (ALIGN_POS[ver].length * ALIGN_POS[ver].length - 3) * 25)) - (ver >= 7 ? 0 : 0)) / 8);
      // Exact total data codewords per version (ECC Level L, V1..V10)
      const DATA_CW = [0, 19, 34, 55, 80, 108, 136, 156, 194, 232, 274];
      const dataCap = DATA_CW[ver];
      void totalCodewords;

      const bits = [];
      const pushBits = (val, len) => {
        for (let i = len - 1; i >= 0; i--) bits.push((val >>> i) & 1);
      };
      pushBits(0b0100, 4); // Byte mode
      pushBits(bytes.length, ver >= 10 ? 16 : 8);
      bytes.forEach(b => pushBits(b, 8));
      const maxBits = dataCap * 8;
      pushBits(0, Math.min(4, maxBits - bits.length));
      while (bits.length % 8 !== 0) bits.push(0);
      const pads = [0xec, 0x11];
      let pIdx = 0;
      while (bits.length < maxBits) {
        pushBits(pads[pIdx & 1], 8);
        pIdx++;
      }

      const dataCW = [];
      for (let i = 0; i < bits.length; i += 8) {
        let b = 0;
        for (let j = 0; j < 8; j++) b = (b << 1) | bits[i + j];
        dataCW.push(b);
      }

      const shortLen = Math.floor(dataCap / numBlocks);
      const longBlocks = dataCap % numBlocks;
      const dataBlocks = [];
      const ecBlocks = [];
      let offset = 0;
      for (let b = 0; b < numBlocks; b++) {
        const len = shortLen + (b >= numBlocks - longBlocks ? 1 : 0);
        const slice = dataCW.slice(offset, offset + len);
        offset += len;
        dataBlocks.push(slice);
        ecBlocks.push(Array.from(rsRemainder(slice, ecPerBlock)));
      }

      const finalCW = [];
      const maxDataLen = shortLen + (longBlocks > 0 ? 1 : 0);
      for (let i = 0; i < maxDataLen; i++) {
        for (let b = 0; b < numBlocks; b++) {
          if (i < dataBlocks[b].length) finalCW.push(dataBlocks[b][i]);
        }
      }
      for (let i = 0; i < ecPerBlock; i++) {
        for (let b = 0; b < numBlocks; b++) finalCW.push(ecBlocks[b][i]);
      }

      const mat = Array.from({ length: size }, () => new Int8Array(size));
      const func = Array.from({ length: size }, () => new Uint8Array(size));

      const setMod = (r, c, v, isFunc = true) => {
        if (r < 0 || r >= size || c < 0 || c >= size) return;
        mat[r][c] = v ? 1 : 0;
        if (isFunc) func[r][c] = 1;
      };

      const drawFinder = (r0, c0) => {
        for (let dr = -1; dr <= 7; dr++) {
          for (let dc = -1; dc <= 7; dc++) {
            const inside = dr >= 0 && dr <= 6 && dc >= 0 && dc <= 6;
            const dark = inside && (dr === 0 || dr === 6 || dc === 0 || dc === 6 || (dr >= 2 && dr <= 4 && dc >= 2 && dc <= 4));
            setMod(r0 + dr, c0 + dc, dark, true);
          }
        }
      };

      drawFinder(0, 0);
      drawFinder(0, size - 7);
      drawFinder(size - 7, 0);

      for (let i = 8; i < size - 8; i++) {
        setMod(6, i, i % 2 === 0, true);
        setMod(i, 6, i % 2 === 0, true);
      }

      const ap = ALIGN_POS[ver];
      for (let i = 0; i < ap.length; i++) {
        for (let j = 0; j < ap.length; j++) {
          const r = ap[i], c = ap[j];
          if ((i === 0 && j === 0) || (i === 0 && j === ap.length - 1) || (i === ap.length - 1 && j === 0)) continue;
          for (let dr = -2; dr <= 2; dr++) {
            for (let dc = -2; dc <= 2; dc++) {
              setMod(r + dr, c + dc, Math.max(Math.abs(dr), Math.abs(dc)) !== 1, true);
            }
          }
        }
      }

      // Reserve format & dark module
      for (let i = 0; i < 9; i++) {
        if (i !== 6) { setMod(8, i, 0, true); setMod(i, 8, 0, true); }
      }
      for (let i = 0; i < 8; i++) {
        setMod(8, size - 1 - i, 0, true);
        setMod(size - 1 - i, 8, 0, true);
      }
      setMod(size - 8, 8, 1, true);

      // Reserve version info for V7+
      if (ver >= 7) {
        let vBits = ver << 12;
        let rem = vBits;
        for (let i = 0; i < 6; i++) rem = (rem << 1) ^ ((rem >>> 11) * 0x1f25);
        const verCode = vBits | (rem & 0xfff);
        for (let i = 0; i < 18; i++) {
          const bit = (verCode >>> i) & 1;
          const r = Math.floor(i / 3), c = size - 11 + (i % 3);
          setMod(r, c, bit, true);
          setMod(c, r, bit, true);
        }
      }

      // Zig-zag place data bits with Mask 0 ((r + c) % 2 === 0)
      let bitIdx = 0;
      for (let right = size - 1; right >= 1; right -= 2) {
        if (right === 6) right = 5;
        for (let vert = 0; vert < size; vert++) {
          const upward = ((right + 1) & 2) === 0;
          const r = upward ? size - 1 - vert : vert;
          for (let j = 0; j < 2; j++) {
            const c = right - j;
            if (!func[r][c]) {
              const cwIdx = bitIdx >>> 3;
              const rawBit = cwIdx < finalCW.length ? ((finalCW[cwIdx] >>> (7 - (bitIdx & 7))) & 1) : 0;
              bitIdx++;
              mat[r][c] = rawBit ^ (((r + c) % 2 === 0) ? 1 : 0);
            }
          }
        }
      }

      // Format bits for ECC Level L (01) + Mask 0 (000) => precomputed 15-bit BCH string 0x77c4
      const fmt = 0x77c4;
      for (let i = 0; i <= 5; i++) setMod(8, i, (fmt >>> (14 - i)) & 1, true);
      setMod(8, 7, (fmt >>> 8) & 1, true);
      setMod(8, 8, (fmt >>> 7) & 1, true);
      setMod(7, 8, (fmt >>> 6) & 1, true);
      for (let i = 9; i < 15; i++) setMod(14 - i, 8, (fmt >>> (14 - i)) & 1, true);
      for (let i = 0; i < 8; i++) setMod(8, size - 1 - i, (fmt >>> i) & 1, true);
      for (let i = 0; i < 7; i++) setMod(size - 1 - i, 8, (fmt >>> (14 - i)) & 1, true);

      return mat;
    }

    function drawToCanvas(canvas, text) {
      if (!canvas) return;
      const mat = encode(text);
      const n = mat.length;
      const quiet = 3;
      const px = canvas.width;
      const cell = Math.floor(px / (n + quiet * 2));
      const drawSize = cell * (n + quiet * 2);
      const off = Math.floor((px - drawSize) / 2);
      const ctx = canvas.getContext('2d');
      ctx.fillStyle = '#FFFFFF';
      ctx.fillRect(0, 0, px, px);
      ctx.fillStyle = '#171513';
      for (let r = 0; r < n; r++) {
        for (let c = 0; c < n; c++) {
          if (mat[r][c]) ctx.fillRect(off + (c + quiet) * cell, off + (r + quiet) * cell, cell, cell);
        }
      }
    }

    function buildVietQR(bin, accountNo, amount, addInfo) {
      const tlv = (id, val) => id + String(val.length).padStart(2, '0') + val;
      const accInfo = tlv('00', 'A000000727') + tlv('01', tlv('00', bin) + tlv('01', accountNo)) + tlv('02', 'QRIBFTTA');
      const payloadNoCrc =
        tlv('00', '01') +
        tlv('01', '12') +
        tlv('38', accInfo) +
        tlv('53', '704') +
        tlv('54', String(Math.round(amount))) +
        tlv('58', 'VN') +
        tlv('62', tlv('08', addInfo)) +
        '6304';
      let crc = 0xffff;
      for (let i = 0; i < payloadNoCrc.length; i++) {
        crc ^= payloadNoCrc.charCodeAt(i) << 8;
        for (let b = 0; b < 8; b++) {
          crc = (crc & 0x8000) ? ((crc << 1) ^ 0x1021) : (crc << 1);
        }
      }
      return payloadNoCrc + (crc & 0xffff).toString(16).toUpperCase().padStart(4, '0');
    }

    return { drawToCanvas, buildVietQR };
  })();

  /* =========================================================================
     13. CHECKOUT FLOW (COD & VIETQR) + ORDER HISTORY
     ========================================================================= */
  const checkoutBody = document.getElementById('checkout-body');

  function makeOrderCode() {
    return 'NX' + String(Date.now()).slice(-6);
  }

  function copyText(text, label) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).catch(() => {});
    }
    showToast(label || `Đã sao chép: ${text}`);
  }

  function openCheckoutModal() {
    if (!state.cart.length) {
      showToast('Giỏ hàng đang trống — hãy chọn sản phẩm trước nhé!');
      return;
    }
    state.pendingOrderCode = makeOrderCode();
    renderCheckoutForm();
    openOverlay('checkout-modal');
  }

  function renderCheckoutForm() {
    if (!checkoutBody) return;
    const totals = calcCartTotals();
    const orderCode = state.pendingOrderCode;
    const bankAcc = '0988688686';
    const bankBin = '970422'; // MB Bank

    checkoutBody.innerHTML = `
      <p class="section-kicker">Hoàn tất đơn hàng · Mã dự kiến #${orderCode}</p>
      <h2 class="section-title" id="checkout-title" style="font-size:32px; margin-bottom:22px;">Thông tin giao hàng &amp; Thanh toán</h2>

      <form id="checkout-form" class="checkout-grid">
        <div>
          <h3 style="margin:0 0 12px; font-size:12px; letter-spacing:0.12em; text-transform:uppercase;">1. Địa chỉ nhận hàng</h3>
          <div class="form-grid" style="margin-bottom:22px;">
            <div class="form-field">
              <label for="co-name">Họ và tên người nhận *</label>
              <input type="text" id="co-name" class="text-input" placeholder="Nguyễn Tuấn Đạt" required />
            </div>
            <div class="form-field">
              <label for="co-phone">Số điện thoại *</label>
              <input type="tel" id="co-phone" class="text-input" placeholder="09xx xxx xxx" required />
            </div>
            <div class="form-field">
              <label for="co-city">Tỉnh / Thành phố *</label>
              <select id="co-city" class="text-input">
                <option value="TP. Hồ Chí Minh">TP. Hồ Chí Minh (Giao nhanh 2H)</option>
                <option value="Hà Nội">Hà Nội (Giao nhanh 2H)</option>
                <option value="Đà Nẵng">Đà Nẵng (1–2 ngày)</option>
                <option value="Tỉnh thành khác">Tỉnh / Thành phố khác (2–3 ngày)</option>
              </select>
            </div>
            <div class="form-field">
              <label for="co-email">Email nhận hóa đơn</label>
              <input type="email" id="co-email" class="text-input" placeholder="email@domain.com" />
            </div>
            <div class="form-field is-full">
              <label for="co-address">Địa chỉ chi tiết (Số nhà, Đường, Phường/Xã) *</label>
              <input type="text" id="co-address" class="text-input" placeholder="Số 42 Lý Tự Trọng, P. Bến Nghé, Quận 1" required />
            </div>
            <div class="form-field is-full">
              <label for="co-note">Ghi chú giao hàng (tuỳ chọn)</label>
              <input type="text" id="co-note" class="text-input" placeholder="Gọi trước 15 phút, giao giờ hành chính..." />
            </div>
          </div>

          <h3 style="margin:0 0 12px; font-size:12px; letter-spacing:0.12em; text-transform:uppercase;">2. Phương thức thanh toán</h3>
          <label class="pay-option ${state.checkoutPayment === 'cod' ? 'is-selected' : ''}" id="opt-pay-cod">
            <input type="radio" name="payMethod" value="cod" ${state.checkoutPayment === 'cod' ? 'checked' : ''} />
            <div>
              <strong style="display:block; font-size:13.5px;">Thanh toán khi nhận hàng (COD)</strong>
              <span style="font-size:12px; color:var(--ink-secondary);">Được mở kiểm tra sản phẩm đúng mẫu, đúng size trước khi thanh toán.</span>
            </div>
          </label>

          <label class="pay-option ${state.checkoutPayment === 'vietqr' ? 'is-selected' : ''}" id="opt-pay-qr">
            <input type="radio" name="payMethod" value="vietqr" ${state.checkoutPayment === 'vietqr' ? 'checked' : ''} />
            <div>
              <strong style="display:block; font-size:13.5px;">Chuyển khoản nhanh VietQR 24/7</strong>
              <span style="font-size:12px; color:var(--ink-secondary);">Quét mã QR bằng mọi ứng dụng ngân hàng — tự động điền đúng số tiền &amp; mã đơn.</span>
            </div>
          </label>

          <div class="qr-panel" id="checkout-qr-panel" style="display:${state.checkoutPayment === 'vietqr' ? 'grid' : 'none'};">
            <div class="qr-canvas-box">
              <canvas id="checkout-qr-canvas" width="146" height="146" aria-label="Mã VietQR thanh toán đơn hàng"></canvas>
            </div>
            <div class="qr-bank-lines">
              <div class="qr-bank-row"><span>Ngân hàng</span><strong>MB Bank (Quân Đội)</strong></div>
              <div class="qr-bank-row"><span>Chủ TK</span><strong>NEXUS ATELIER VN</strong></div>
              <div class="qr-bank-row">
                <span>Số tài khoản</span>
                <span><strong class="font-mono">${bankAcc}</strong> <button type="button" class="btn-copy-mini" data-copy="${bankAcc}">Chép</button></span>
              </div>
              <div class="qr-bank-row">
                <span>Số tiền</span>
                <strong class="font-mono" style="color:var(--accent);">${formatVND(totals.total)}</strong>
              </div>
              <div class="qr-bank-row">
                <span>Nội dung CK</span>
                <span><strong class="font-mono">${orderCode}</strong> <button type="button" class="btn-copy-mini" data-copy="${orderCode}">Chép</button></span>
              </div>
            </div>
          </div>
        </div>

        <aside class="checkout-summary-box">
          <h3 style="margin:0 0 14px; font-size:12px; letter-spacing:0.12em; text-transform:uppercase;">Tóm tắt đơn hàng (${totals.itemCount})</h3>
          <div style="display:flex; flex-direction:column; gap:10px; max-height:240px; overflow-y:auto; margin-bottom:16px; padding-bottom:14px; border-bottom:1px solid var(--line);">
            ${state.cart.map(i => `
              <div style="display:flex; justify-content:space-between; gap:10px; font-size:12.5px;">
                <span style="color:var(--ink-secondary);">${i.name} <strong style="color:var(--ink);">(${i.size}, ${i.color}) &times;${i.qty}</strong></span>
                <span class="font-mono" style="white-space:nowrap;">${formatVND(i.price * i.qty)}</span>
              </div>
            `).join('')}
          </div>

          <div class="summary-rows">
            <div class="summary-row"><span>Tạm tính</span><span class="font-mono">${formatVND(totals.subtotal)}</span></div>
            ${totals.discount > 0 ? `<div class="summary-row is-discount"><span>${totals.promo.label}</span><span class="font-mono">-${formatVND(totals.discount)}</span></div>` : ''}
            <div class="summary-row"><span>Vận chuyển</span><span class="font-mono">${totals.shipping === 0 ? 'Miễn phí' : formatVND(totals.shipping)}</span></div>
            <div class="summary-row is-total"><span>Tổng cộng</span><span class="font-mono">${formatVND(totals.total)}</span></div>
          </div>

          <button type="submit" class="btn btn-primary btn-block" style="margin-top:8px;">Xác nhận đặt hàng</button>
          <p style="margin:10px 0 0; font-size:11.5px; color:var(--ink-muted); text-align:center;">Miễn phí đổi size trong 30 ngày · Bảo mật thông tin tuyệt đối.</p>
        </aside>
      </form>
    `;

    // Render crisp scannable VietQR payload onto canvas
    const qrCanvas = document.getElementById('checkout-qr-canvas');
    if (qrCanvas) {
      const payload = MiniQR.buildVietQR(bankBin, bankAcc, totals.total, orderCode);
      MiniQR.drawToCanvas(qrCanvas, payload);
    }

    checkoutBody.querySelectorAll('input[name="payMethod"]').forEach(radio => {
      radio.addEventListener('change', () => {
        state.checkoutPayment = radio.value;
        document.getElementById('opt-pay-cod')?.classList.toggle('is-selected', radio.value === 'cod');
        document.getElementById('opt-pay-qr')?.classList.toggle('is-selected', radio.value === 'vietqr');
        const qrPanel = document.getElementById('checkout-qr-panel');
        if (qrPanel) {
          qrPanel.style.display = radio.value === 'vietqr' ? 'grid' : 'none';
          if (radio.value === 'vietqr') {
            qrPanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
          }
        }
      });
    });

    checkoutBody.querySelectorAll('[data-copy]').forEach(btn => {
      btn.addEventListener('click', () => copyText(btn.dataset.copy));
    });

    document.getElementById('checkout-form')?.addEventListener('submit', (e) => {
      e.preventDefault();
      const name = document.getElementById('co-name').value.trim();
      const phone = document.getElementById('co-phone').value.replace(/\s+/g, '');
      const city = document.getElementById('co-city').value;
      const address = document.getElementById('co-address').value.trim();
      const note = document.getElementById('co-note').value.trim();

      if (!/^0\d{8,10}$/.test(phone)) {
        showToast('Vui lòng nhập số điện thoại Việt Nam hợp lệ (bắt đầu bằng 0, 9–11 số).');
        document.getElementById('co-phone').focus();
        return;
      }

      const orderRecord = {
        code: orderCode,
        createdAt: new Date().toLocaleString('vi-VN'),
        customer: { name, phone, city, address, note },
        payment: state.checkoutPayment === 'vietqr' ? 'Chuyển khoản VietQR 24/7' : 'Thanh toán khi nhận hàng (COD)',
        items: state.cart.slice(),
        subtotal: totals.subtotal,
        discount: totals.discount,
        shipping: totals.shipping,
        total: totals.total,
        status: state.checkoutPayment === 'vietqr' ? 'Chờ xác nhận chuyển khoản' : 'Đã tiếp nhận · Đang đóng gói'
      };

      state.orders.unshift(orderRecord);
      saveJSON('nexus_atelier_orders_v1', state.orders);
      state.cart = [];
      state.promoCode = '';
      saveJSON('nexus_atelier_cart_v1', []);
      saveJSON('nexus_atelier_promo_v1', '');
      renderCart();
      renderOrdersBadge();

      checkoutBody.innerHTML = `
        <div style="text-align:center; padding:26px 12px 16px; max-width:520px; margin:0 auto;">
          <p class="section-kicker" style="color:var(--olive);">Đặt hàng thành công ✓</p>
          <h2 class="section-title" style="font-size:36px; margin-bottom:10px;">Cảm ơn ${name}!</h2>
          <p style="font-size:14px; color:var(--ink-secondary); margin:0 0 22px;">
            Đơn hàng <strong class="font-mono" style="color:var(--ink);">#${orderRecord.code}</strong> trị giá
            <strong class="font-mono" style="color:var(--ink);">${formatVND(orderRecord.total)}</strong> đã được ghi nhận qua phương thức <strong>${orderRecord.payment}</strong>.
          </p>
          <div class="order-card" style="text-align:left;">
            <div style="font-size:12.5px; color:var(--ink-secondary); display:grid; gap:6px;">
              <div><strong>Người nhận:</strong> ${name} · ${phone}</div>
              <div><strong>Giao tới:</strong> ${address}, ${city}</div>
              <div><strong>Trạng thái:</strong> <span style="color:var(--olive); font-weight:600;">${orderRecord.status}</span></div>
            </div>
          </div>
          <div style="display:flex; gap:10px; justify-content:center; flex-wrap:wrap; margin-top:20px;">
            <button type="button" class="btn btn-primary" id="btn-after-orders">Xem lịch sử đơn hàng</button>
            <button type="button" class="btn btn-outline" id="btn-after-continue">Tiếp tục mua sắm</button>
          </div>
        </div>
      `;

      document.getElementById('btn-after-orders')?.addEventListener('click', openOrdersModal);
      document.getElementById('btn-after-continue')?.addEventListener('click', closeAllOverlays);
      showToast(`Đặt hàng thành công! Mã đơn #${orderRecord.code}`);
    });
  }

  document.getElementById('btn-proceed-checkout')?.addEventListener('click', openCheckoutModal);
  document.getElementById('btn-close-checkout')?.addEventListener('click', closeAllOverlays);

  function renderOrdersBadge() {
    const badge = document.getElementById('orders-count-badge');
    const n = state.orders.length;
    if (badge) {
      badge.dataset.count = String(n);
      badge.textContent = n > 0 ? String(n) : '';
    }
  }

  function openOrdersModal() {
    const host = document.getElementById('orders-list-body');
    if (host) {
      if (!state.orders.length) {
        host.innerHTML = `<p style="color:var(--ink-secondary); text-align:center; padding:32px 0;">Bạn chưa có đơn hàng nào trên thiết bị này.</p>`;
      } else {
        host.innerHTML = state.orders.map(o => `
          <div class="order-card">
            <div style="display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap; margin-bottom:8px;">
              <strong class="font-mono">#${o.code}</strong>
              <span style="font-size:12px; color:var(--olive); font-weight:600;">${o.status}</span>
            </div>
            <div style="font-size:12px; color:var(--ink-muted); margin-bottom:8px;">${o.createdAt} · ${o.payment}</div>
            <div style="font-size:12.5px; color:var(--ink-secondary); display:grid; gap:4px; margin-bottom:10px;">
              ${o.items.map(i => `<div>&bull; ${i.name} (${i.size}, ${i.color}) &times;${i.qty}</div>`).join('')}
            </div>
            <div style="display:flex; justify-content:space-between; padding-top:8px; border-top:1px solid var(--line); font-size:13px;">
              <span>${o.customer.address}, ${o.customer.city}</span>
              <strong class="font-mono">${formatVND(o.total)}</strong>
            </div>
          </div>
        `).join('');
      }
    }
    openOverlay('orders-modal');
  }

  ['btn-open-orders', 'btn-footer-orders', 'btn-mobile-orders'].forEach(id => {
    document.getElementById(id)?.addEventListener('click', openOrdersModal);
  });
  document.getElementById('btn-close-orders')?.addEventListener('click', closeAllOverlays);

  /* =========================================================================
     14. MOBILE MENU, NEWSLETTER & SCROLL REVEAL
     ========================================================================= */
  document.getElementById('btn-mobile-menu')?.addEventListener('click', () => openOverlay('mobile-nav-drawer'));
  document.getElementById('btn-close-mobile-nav')?.addEventListener('click', closeAllOverlays);
  document.querySelectorAll('#mobile-nav-drawer [data-mobile-close]').forEach(el => {
    if (!el.hasAttribute('data-jump-cat')) el.addEventListener('click', closeAllOverlays);
  });

  document.getElementById('newsletter-form')?.addEventListener('submit', (e) => {
    e.preventDefault();
    const emailEl = document.getElementById('newsletter-email');
    if (emailEl) emailEl.value = '';
    copyText('CHAOBAN', 'Đăng ký thành công! Đã sao chép mã giảm 50K: CHAOBAN');
  });

  // Scroll Reveal Observer (reveals crisply inside viewport)
  const revealEls = Array.from(document.querySelectorAll('.reveal'));
  const io = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('is-visible');
        io.unobserve(entry.target);
      }
    });
  }, { threshold: 0.08, rootMargin: '0px 0px -28px 0px' });

  revealEls.forEach(el => io.observe(el));

  // Initial Hero subtle zoom settle & Boot
  requestAnimationFrame(() => {
    document.getElementById('hero-section')?.classList.add('is-ready');
  });

  const fy = document.getElementById('footer-year');
  if (fy) fy.textContent = String(new Date().getFullYear());

  renderCatalog();
  renderLookbook();
  renderCart();
  renderWishlist();
  renderOrdersBadge();
  updateSizeRecommendation();
})();
