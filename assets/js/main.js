// ============================================================
// KLUBB 10 — Main JS (Menu, Cart, Modal)
// ============================================================

const SITE_URL = document.documentElement.dataset.siteUrl || '';
const CURRENCY = document.documentElement.dataset.currency || '₹';

// ─── State ──────────────────────────────────────────────────
let cart = JSON.parse(sessionStorage.getItem('fh_cart') || '[]');
let menuData = [];
let currentModal = null;
let currentQty = 1;
let selectedSize = null;
let deliveryType = sessionStorage.getItem('fh_delivery_type') || 'delivery';

// ─── DOM Ready ───────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    loadMenu();
    renderCart();
    setupCategoryNav();
    setupSearch();
    setupDeliveryToggle();
    setupMobileCart();
    setupHeaderScroll();
});

function setupHeaderScroll() {
    const header = document.querySelector('.site-header');
    if (!header) return;
    window.addEventListener('scroll', () => {
        header.classList.toggle('scrolled', window.scrollY > 12);
    }, { passive: true });
}

// ─── Load Menu ───────────────────────────────────────────────
async function loadMenu() {
    const menuArea = document.getElementById('menu-sections');
    if (!menuArea) return;

    menuArea.innerHTML = `
        <div class="skeleton-grid">
            ${Array(6).fill('<div class="skeleton-card"><div class="skeleton-img"></div><div class="skeleton-body"><div class="skeleton-line w-70"></div><div class="skeleton-line w-40"></div></div></div>').join('')}
        </div>`;

    try {
        const res  = await fetch(`${SITE_URL}/api/menu.php?action=get_menu`);
        const data = await res.json();

        if (!data.success) throw new Error(data.message);
        menuData = data.categories;

        renderMenu(menuData);
        buildCategoryNav(menuData);
        const searchInput = document.getElementById('search-input') || document.getElementById('header-search-input');
        if (searchInput && searchInput.value.trim()) {
            applyMenuSearch(searchInput.value);
        }
        updateCategoryNavActive();

    } catch (e) {
        menuArea.innerHTML = `<div class="no-results"><div class="no-results-icon"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i></div><p>Failed to load menu. Please refresh.</p></div>`;
    }
}

function renderMenu(categories) {
    const menuArea = document.getElementById('menu-sections');
    if (!categories.length) {
        menuArea.innerHTML = `<div class="no-results"><div class="no-results-icon"><i class="bi bi-egg-fried" aria-hidden="true"></i></div><p>No items available right now.</p></div>`;
        return;
    }

    const searchInput = document.getElementById('search-input');
    const isSearching = searchInput && searchInput.value.trim().length > 0;

    // Build Signature / Featured horizontal rail when not searching
    let featuredHtml = '';
    if (!isSearching) {
        const picks = [];
        categories.forEach(cat => {
            if (cat.items && cat.items.length && picks.length < 6) {
                picks.push({ item: cat.items[0], cat });
            }
        });
        if (picks.length >= 2) {
            featuredHtml = `
            <section class="featured-section">
                <div class="section-header-row">
                    <div>
                        <h2 class="section-title"><i class="bi bi-stars" aria-hidden="true"></i> Our Special Menu</h2>
                        <p class="section-subtitle">Handpicked favorites, just for you!</p>
                    </div>
                    <span class="section-count">${picks.length} featured</span>
                </div>
                <div class="featured-rail">
                    ${picks.map(({ item, cat }, idx) => renderFeaturedCard(item, cat, idx)).join('')}
                </div>
            </section>`;
        }
    }

    const categoriesHtml = categories.map(cat => {
        if (!cat.items || !cat.items.length) return '';
        return `
        <section class="category-section" id="cat-${cat.slug}" data-slug="${cat.slug}">
            <div class="section-header-row">
                <h2 class="section-title">${renderCategoryIcon(cat.icon)} ${escHtml(cat.name)}</h2>
                <span class="section-count">${cat.items.length} dish${cat.items.length !== 1 ? 'es' : ''}</span>
            </div>
            <div class="item-list">
                ${cat.items.map((item, idx) => renderItemCard(item, cat, idx)).join('')}
            </div>
        </section>`;
    }).join('');

    menuArea.innerHTML = featuredHtml + categoriesHtml;
    setupScrollReveal();

    // Attach click handlers for both featured and regular cards
    document.querySelectorAll('.item-card, .featured-card').forEach(card => {
        const findItem = () => {
            const itemId = parseInt(card.dataset.itemId);
            const catSlug = card.dataset.catSlug;
            const cat = menuData.find(c => c.slug === catSlug);
            return cat?.items.find(i => i.id == itemId);
        };

        card.addEventListener('click', () => {
            const item = findItem();
            if (item) openModal(item);
        });

        const addBtn = card.querySelector('.btn-add, .featured-add-pill');
        if (addBtn) {
            addBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                const item = findItem();
                if (!item) return;
                const hasSizes = parseInt(item.has_sizes) === 1 && item.sizes?.length;
                if (hasSizes) {
                    openModal(item);
                } else {
                    addToCart({
                        id:    item.id,
                        name:  item.name,
                        size:  null,
                        price: parseFloat(item.base_price),
                        qty:   1,
                        image: item.image || null,
                    });
                    if (addBtn.classList.contains('btn-add')) {
                        const prevHtml = addBtn.innerHTML;
                        addBtn.classList.add('added');
                        addBtn.innerHTML = '<span>Added</span> <i class="bi bi-check-lg" aria-hidden="true"></i>';
                        setTimeout(() => {
                            addBtn.classList.remove('added');
                            addBtn.innerHTML = prevHtml;
                        }, 650);
                    }
                }
            });
        }
    });
}

function renderFeaturedCard(item, cat, idx) {
    const defaultImg = `${SITE_URL}/assets/images/default-food.jpg`;
    const imgSrc = item.image
        ? `${SITE_URL}/assets/images/menu/${escHtml(item.image)}`
        : defaultImg;
    const price = (parseInt(item.has_sizes) === 1 && item.sizes?.length)
        ? `from ${CURRENCY}${parseFloat(item.sizes[0].price).toFixed(0)}`
        : `${CURRENCY}${parseFloat(item.base_price).toFixed(0)}`;

    return `
    <div class="featured-card" data-item-id="${item.id}" data-cat-slug="${cat.slug}" style="animation-delay:${idx * 45}ms">
        <img class="featured-img" src="${imgSrc}" onerror="this.onerror=null;this.src='${defaultImg}';" alt="${escHtml(item.name)}" loading="lazy">
        <div class="featured-overlay"></div>
        <span class="featured-cat-pill">${escHtml(cat.name)}</span>
        <div class="featured-content">
            <div class="featured-name">${escHtml(item.name)}</div>
            <div class="featured-bottom">
                <span class="featured-price">${price}</span>
                <span class="featured-add-pill">+ Add</span>
            </div>
        </div>
    </div>`;
}

function getDietaryIndicator(item, cat) {
    const text = `${cat?.name || ''} ${item?.name || ''}`.toLowerCase();
    const isNonVeg = /\b(chicken|fish|prawn|prawns|mutton|lamb|egg|crab|seafood|non-veg|non veg|pepperoni|keema)\b/.test(text);
    const isVeg = !isNonVeg && /\b(veg|vegetarian|paneer|mushroom|salad|dal|aloo|gobi|palak|margherita|cheese|corn)\b/.test(text);
    if (isNonVeg) return '<span class="k10-diet k10-diet--nonveg" title="Non-Veg" aria-label="Non-Veg"></span>';
    if (isVeg) return '<span class="k10-diet" title="Veg" aria-label="Veg"></span>';
    return '';
}

function renderItemCard(item, cat, idx = 0) {
    const defaultImg = `${SITE_URL}/assets/images/default-food.jpg`;
    const imgSrc = item.image
        ? `${SITE_URL}/assets/images/menu/${escHtml(item.image)}`
        : defaultImg;
    const imgHtml = `<img class="item-img" src="${imgSrc}" onerror="this.onerror=null;this.src='${defaultImg}';" alt="${escHtml(item.name)}" loading="lazy">`;

    const hasSizes = parseInt(item.has_sizes) === 1 && item.sizes?.length;
    const priceHtml = hasSizes
        ? `<div class="item-price"><span class="from">from </span>${CURRENCY}${parseFloat(item.sizes[0].price).toFixed(2)}</div>`
        : `<div class="item-price">${CURRENCY}${parseFloat(item.base_price).toFixed(2)}</div>`;

    const sizeTagsHtml = hasSizes
        ? `<div class="item-tags">${item.sizes.map(s => `<span class="tag">${escHtml(s.label)}</span>`).join('')}</div>`
        : '';

    const popularBadgeHtml = idx === 0
        ? `<span class="k10-badge k10-badge--popular item-popular-badge">Popular</span>`
        : '';

    const sizeBadgeHtml = hasSizes
        ? `<span class="item-badge">${item.sizes.length} sizes</span>`
        : '';

    const dietHtml = getDietaryIndicator(item, cat);

    return `
    <article class="item-card" data-item-id="${item.id}" data-cat-slug="${cat.slug}" style="animation-delay:${Math.min(idx, 8) * 35}ms">
        <div class="item-media">
            ${imgHtml}
            ${popularBadgeHtml}
            ${sizeBadgeHtml}
            ${dietHtml ? `<span class="item-diet-wrap">${dietHtml}</span>` : ''}
        </div>
        <div class="item-info">
            <div class="item-name">${escHtml(item.name)}</div>
            ${item.description ? `<div class="item-desc">${escHtml(item.description)}</div>` : ''}
            ${sizeTagsHtml}
            <div class="item-footer">
                ${priceHtml}
                <button type="button" class="btn-add" aria-label="Add ${escHtml(item.name)} to cart">
                    <span>${hasSizes ? 'Select' : 'Add'}</span>
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </article>`;
}

// ─── Category Nav ─────────────────────────────────────────────
function buildCategoryNav(categories) {
    const activeCats = categories.filter(c => c.items?.length);
    const nav = document.getElementById('cat-nav');
    if (nav) {
        nav.innerHTML = `
            <button class="cat-btn active" data-slug="all" onclick="scrollToCategory('all')">
                <i class="bi bi-grid-fill" aria-hidden="true"></i> All Items
            </button>` + activeCats.map(cat => `
            <button class="cat-btn" data-slug="${cat.slug}" onclick="scrollToCategory('${cat.slug}')">
                ${renderCategoryIcon(cat.icon)} ${escHtml(cat.name)}
            </button>`
        ).join('');
    }

    const dropdown = document.getElementById('header-menu-dropdown');
    if (dropdown) {
        dropdown.innerHTML = `
            <a href="#menu-sections" class="nav-dropdown-item" role="menuitem">
                <i class="bi bi-grid" aria-hidden="true"></i> All Menu Items
            </a>
            ${activeCats.map(cat => `
                <a href="#cat-${cat.slug}" class="nav-dropdown-item" role="menuitem" onclick="event.preventDefault(); scrollToCategory('${cat.slug}');">
                    ${renderCategoryIcon(cat.icon)} ${escHtml(cat.name)}
                </a>`
            ).join('')}
        `;
    }
}

function setupCategoryNav() {
    window.addEventListener('scroll', updateCategoryNavActive);
}

function scrollToCategory(slug) {
    const header = document.querySelector('.site-header');
    const navWrapper = document.querySelector('.cat-nav-wrapper');
    const headerHeight = header ? header.offsetHeight : 64;
    const navHeight = navWrapper ? navWrapper.offsetHeight : 60;
    const offset = headerHeight + navHeight + 8;

    if (slug === 'all') {
        const menuEl = document.getElementById('menu-sections');
        if (menuEl) {
            const top = menuEl.getBoundingClientRect().top + window.scrollY - offset;
            window.scrollTo({ top, behavior: 'smooth' });
        }
        return;
    }

    const section = document.getElementById(`cat-${slug}`);
    if (section) {
        const top = section.getBoundingClientRect().top + window.scrollY - offset;
        window.scrollTo({ top, behavior: 'smooth' });
    }
}

function updateCategoryNavActive() {
    const sections = document.querySelectorAll('.category-section');
    const header = document.querySelector('.site-header');
    const navWrapper = document.querySelector('.cat-nav-wrapper');
    const headerHeight = header ? header.offsetHeight : 64;
    const navHeight = navWrapper ? navWrapper.offsetHeight : 60;
    const scrollY   = window.scrollY + headerHeight + navHeight + 16;
    let current = 'all';
    sections.forEach(sec => {
        if (sec.offsetTop <= scrollY) current = sec.dataset.slug;
    });
    document.querySelectorAll('.cat-btn').forEach(btn => {
        const isActive = btn.dataset.slug === current;
        btn.classList.toggle('active', isActive);
        if (isActive && btn.parentElement) {
            const nav = btn.parentElement;
            const targetLeft = btn.offsetLeft - (nav.clientWidth / 2) + (btn.clientWidth / 2);
            nav.scrollTo({ left: Math.max(0, targetLeft), behavior: 'smooth' });
        }
    });
}

// ─── Search ───────────────────────────────────────────────────
function applyMenuSearch(queryText) {
    const q = String(queryText || '').trim().toLowerCase();
    if (!q) { renderMenu(menuData); return; }

    const filtered = menuData.map(cat => ({
        ...cat,
        items: (cat.items || []).filter(i =>
            i.name.toLowerCase().includes(q) ||
            (i.description || '').toLowerCase().includes(q)
        )
    })).filter(c => c.items.length);

    renderMenu(filtered);
    if (!filtered.length) {
        document.getElementById('menu-sections').innerHTML =
            `<div class="no-results"><div class="no-results-icon"><i class="bi bi-search" aria-hidden="true"></i></div><p>No results for "<strong>${escHtml(q)}</strong>"</p></div>`;
    }
}

function setupSearch() {
    const mainInput = document.getElementById('search-input');
    const headerInput = document.getElementById('header-search-input');
    const inputs = [mainInput, headerInput].filter(Boolean);
    if (!inputs.length) return;

    const handleSearch = debounce((source) => {
        const val = source.value;
        inputs.forEach(el => { if (el !== source) el.value = val; });
        applyMenuSearch(val);
        if (source === headerInput && val.trim().length > 0) {
            const menuEl = document.getElementById('menu-sections');
            if (menuEl && window.scrollY < 260) {
                menuEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }
    }, 300);

    inputs.forEach(el => {
        el.addEventListener('input', () => handleSearch(el));
    });

    const params = new URLSearchParams(window.location.search);
    const initialQ = params.get('q');
    if (initialQ) {
        inputs.forEach(el => { el.value = initialQ; });
    }
}

// ─── Item Modal ───────────────────────────────────────────────
function openModal(item) {
    currentModal = item;
    currentQty   = 1;
    selectedSize = null;

    const modal  = document.getElementById('item-modal');
    const overlay = document.getElementById('modal-overlay');

    const defaultImg = `${SITE_URL}/assets/images/default-food.jpg`;
    const modalImg = document.getElementById('modal-img');
    if (modalImg) {
        modalImg.src = item.image ? `${SITE_URL}/assets/images/menu/${item.image}` : defaultImg;
        modalImg.onerror = () => { modalImg.onerror = null; modalImg.src = defaultImg; };
        modalImg.alt = item.name;
    }

    document.getElementById('modal-title').textContent = item.name;
    document.getElementById('modal-desc').textContent  = item.description || '';

    // Sizes
    const sizeSec = document.getElementById('size-section');
    if (parseInt(item.has_sizes) === 1 && item.sizes?.length) {
        sizeSec.style.display = '';
        sizeSec.querySelector('.size-options').innerHTML = item.sizes.map((s, i) => `
            <div class="size-opt" data-price="${s.price}" data-label="${escHtml(s.label)}" onclick="selectSize(this, ${s.price}, '${escHtml(s.label)}')">
                <label>
                    <input type="radio" name="size" value="${s.id}">
                    <div class="size-radio"></div>
                    <span class="size-name">${escHtml(s.label)}</span>
                </label>
                <span class="size-price-tag">${CURRENCY}${parseFloat(s.price).toFixed(2)}</span>
            </div>`
        ).join('');
        updateModalBtn();
    } else {
        sizeSec.style.display = 'none';
        selectedSize = { price: parseFloat(item.base_price), label: null };
        updateModalBtn();
    }

    document.getElementById('modal-qty').textContent = currentQty;
    overlay.classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeModal() {
    document.getElementById('modal-overlay').classList.remove('open');
    document.body.style.overflow = '';
}

function selectSize(el, price, label) {
    document.querySelectorAll('.size-opt').forEach(o => o.classList.remove('selected'));
    el.classList.add('selected');
    selectedSize = { price: parseFloat(price), label };
    updateModalBtn();
}

function updateModalBtn() {
    const btn = document.getElementById('btn-add-cart');
    if (!selectedSize && parseInt(currentModal?.has_sizes) === 1 && currentModal?.sizes?.length) {
        btn.textContent = 'Select a Size';
        btn.disabled = true;
    } else {
        const total = (selectedSize?.price || parseFloat(currentModal?.base_price || 0)) * currentQty;
        btn.disabled = false;
        btn.innerHTML = `<span>Add to Cart</span><span>${CURRENCY}${total.toFixed(2)}</span>`;
    }
}

function changeQty(delta) {
    currentQty = Math.max(1, Math.min(20, currentQty + delta));
    document.getElementById('modal-qty').textContent = currentQty;
    updateModalBtn();
}

function addToCartFromModal() {
    if (!currentModal) return;
    if (parseInt(currentModal.has_sizes) === 1 && currentModal.sizes?.length && !selectedSize) {
        showToast('Please select a size', 'error');
        return;
    }

    const price = selectedSize?.price || parseFloat(currentModal.base_price);
    addToCart({
        id:    currentModal.id,
        name:  currentModal.name,
        size:  selectedSize?.label || null,
        price: price,
        qty:   currentQty,
        image: currentModal.image || null,
    });

    closeModal();
    showToast(`${currentModal.name} added to cart ✓`, 'success');
}

// Init modal events
document.addEventListener('DOMContentLoaded', () => {
    const overlay = document.getElementById('modal-overlay');
    if (overlay) {
        overlay.addEventListener('click', e => { if (e.target === overlay) closeModal(); });
    }
});

// ─── Cart Logic ────────────────────────────────────────────────
function addToCart(item) {
    const key = `${item.id}_${item.size || ''}`;
    const existing = cart.find(c => `${c.id}_${c.size || ''}` === key);
    if (existing) {
        existing.qty = Math.min(existing.qty + item.qty, 20);
    } else {
        cart.push({ ...item, cartKey: key });
    }
    saveCart();
    renderCart();
    animateCartAdd();
}

function removeFromCart(key) {
    cart = cart.filter(c => c.cartKey !== key);
    saveCart();
    renderCart();
}

function changeCartQty(key, delta) {
    const item = cart.find(c => c.cartKey === key);
    if (!item) return;
    item.qty += delta;
    if (item.qty <= 0) removeFromCart(key);
    else { saveCart(); renderCart(); }
}

function saveCart() {
    sessionStorage.setItem('fh_cart', JSON.stringify(cart));
    updateFloatingBadge();
}

function clearCart() {
    cart = [];
    saveCart();
    renderCart();
}

function getCartTotal() {
    return cart.reduce((sum, i) => sum + i.price * i.qty, 0);
}
function getCartCount() {
    return cart.reduce((sum, i) => sum + i.qty, 0);
}
function getDeliveryFee() {
    if (deliveryType === 'pickup') return 0;
    const DELIVERY_FEE = parseFloat(document.documentElement.dataset.deliveryFee || 2.5);
    const FREE_ABOVE   = parseFloat(document.documentElement.dataset.freeDeliveryAbove || 20);
    return (getCartTotal() >= FREE_ABOVE || cart.length === 0) ? 0 : DELIVERY_FEE;
}

// ─── Render Cart ───────────────────────────────────────────────
function renderCart() {
    const itemsEl  = document.getElementById('cart-items');
    const emptyEl  = document.getElementById('cart-empty');
    const footerEl = document.getElementById('cart-footer');
    const badgeEl  = document.getElementById('cart-count-badge');

    if (!itemsEl) return;

    const count = getCartCount();
    if (badgeEl) badgeEl.textContent = count;

    updateFreeDeliveryProgress(getCartTotal());

    if (!cart.length) {
        itemsEl.innerHTML = '';
        itemsEl.style.display = 'none';
        if (emptyEl)  emptyEl.style.display = '';
        if (footerEl) footerEl.style.display = 'none';
        updateFloatingBadge();
        return;
    }

    itemsEl.style.display = '';
    if (emptyEl)  emptyEl.style.display = 'none';
    if (footerEl) footerEl.style.display = '';

    const defaultImg = `${SITE_URL}/assets/images/default-food.jpg`;
    itemsEl.innerHTML = cart.map(item => {
        const thumbSrc = item.image ? `${SITE_URL}/assets/images/menu/${escHtml(item.image)}` : defaultImg;
        return `
        <div class="cart-item">
            <img class="cart-item-thumb" src="${thumbSrc}" onerror="this.onerror=null;this.src='${defaultImg}';" alt="${escHtml(item.name)}" loading="lazy">
            <div class="cart-item-info">
                <div class="cart-item-name">${escHtml(item.name)}</div>
                ${item.size ? `<div class="cart-item-meta">${escHtml(item.size)}</div>` : ''}
                <div class="cart-item-price">${CURRENCY}${(item.price * item.qty).toFixed(2)}</div>
                <div class="cart-item-controls-row">
                    <div class="cart-item-controls">
                        <button type="button" class="cart-ctrl-btn" onclick="changeCartQty('${item.cartKey}', -1)" title="Decrease" aria-label="Decrease quantity"><i class="bi bi-dash" aria-hidden="true"></i></button>
                        <span class="cart-ctrl-qty">${item.qty}</span>
                        <button type="button" class="cart-ctrl-btn" onclick="changeCartQty('${item.cartKey}', 1)" title="Increase" aria-label="Increase quantity"><i class="bi bi-plus" aria-hidden="true"></i></button>
                    </div>
                    <button type="button" class="cart-remove-btn" onclick="removeFromCart('${item.cartKey}')" title="Remove item" aria-label="Remove ${escHtml(item.name)}">
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>`;
    }).join('');

    const subtotal     = getCartTotal();
    const deliveryFee  = getDeliveryFee();
    const total        = subtotal + deliveryFee;

    document.getElementById('cart-subtotal').textContent = `${CURRENCY}${subtotal.toFixed(2)}`;
    document.getElementById('cart-delivery').textContent = deliveryFee > 0 ? `${CURRENCY}${deliveryFee.toFixed(2)}` : 'Free';
    document.getElementById('cart-total').textContent    = `${CURRENCY}${total.toFixed(2)}`;

    const checkoutBtn = document.getElementById('btn-checkout');
    if (checkoutBtn) {
        checkoutBtn.textContent = `Proceed to Checkout · ${CURRENCY}${total.toFixed(2)} →`;
    }

    updateFloatingBadge();
}

function animateCartAdd() {
    const sidebar = document.querySelector('.cart-sidebar');
    if (sidebar) {
        sidebar.classList.add('cart-bump');
        setTimeout(() => sidebar.classList.remove('cart-bump'), 400);
    }
    ['cart-count-badge', 'header-cart-badge', 'bottom-cart-badge'].forEach(id => {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('badge-bounce');
        void el.offsetWidth;
        el.classList.add('badge-bounce');
    });
}

function setupScrollReveal() {
    const sections = document.querySelectorAll('.featured-section, .category-section');
    if (!sections.length) return;
    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced || !('IntersectionObserver' in window)) {
        sections.forEach(s => s.classList.add('is-visible'));
        return;
    }
    const observer = new IntersectionObserver((entries, obs) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                obs.unobserve(entry.target);
            }
        });
    }, { rootMargin: '0px 0px -40px 0px', threshold: 0.04 });
    sections.forEach(s => {
        s.classList.add('reveal-section');
        observer.observe(s);
    });
}

function updateFloatingBadge() {
    const count = getCartCount();
    const badge = document.getElementById('floating-badge');
    const headerBadge = document.getElementById('header-cart-badge');
    const bottomBadge = document.getElementById('bottom-cart-badge');
    const totalEl = document.getElementById('fc-total');
    const floatingBtn = document.getElementById('floating-cart');
    if (badge) badge.textContent = count;
    if (headerBadge) headerBadge.textContent = count;
    if (bottomBadge) {
        bottomBadge.textContent = count;
        bottomBadge.style.display = count > 0 ? 'inline-flex' : 'none';
    }
    if (totalEl) {
        const total = getCartTotal() + getDeliveryFee();
        totalEl.textContent = count > 0 ? `${CURRENCY}${total.toFixed(0)}` : '';
    }
    if (floatingBtn) {
        floatingBtn.classList.toggle('has-items', count > 0);
    }
}

function updateFreeDeliveryProgress(subtotal) {
    const textEl = document.getElementById('free-delivery-text');
    const fillEl = document.getElementById('free-delivery-fill');
    if (!textEl || !fillEl) return;

    const freeAbove = parseFloat(document.documentElement.dataset.freeDeliveryAbove || 500);
    if (deliveryType === 'pickup') {
        textEl.textContent = 'Pickup selected — no delivery fee';
        fillEl.style.width = '100%';
        return;
    }
    const pct = freeAbove > 0 ? Math.min(100, Math.round((subtotal / freeAbove) * 100)) : 100;
    fillEl.style.width = `${pct}%`;
    if (subtotal >= freeAbove && freeAbove > 0) {
        textEl.textContent = 'Free delivery unlocked!';
    } else {
        const remaining = Math.max(0, freeAbove - subtotal).toFixed(0);
        textEl.textContent = `Add ${CURRENCY}${remaining} for free delivery`;
    }
}

// ─── Delivery Toggle ──────────────────────────────────────────
function syncDeliveryButtons() {
    document.querySelectorAll('.delivery-btn').forEach(b => {
        b.classList.toggle('active', b.dataset.type === deliveryType);
    });
}

function setupDeliveryToggle() {
    syncDeliveryButtons();
    document.querySelectorAll('.delivery-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            deliveryType = btn.dataset.type;
            sessionStorage.setItem('fh_delivery_type', deliveryType);
            syncDeliveryButtons();
            renderCart();
        });
    });
}

// ─── Checkout Guard ────────────────────────────────────────────
function proceedToCheckout() {
    if (!cart.length) { showToast('Your cart is empty!', 'error'); return; }
    const isLoggedIn = document.documentElement.dataset.loggedIn === '1';
    if (!isLoggedIn) {
        window.location.href = `${SITE_URL}/login.php?redirect=checkout`;
        return;
    }
    // Save cart to sessionStorage before redirect
    saveCart();
    window.location.href = `${SITE_URL}/checkout.php`;
}

// ─── Mobile Cart ──────────────────────────────────────────────
function setupMobileCart() {
    const floatingBtn   = document.getElementById('floating-cart');
    const bottomCartBtn = document.getElementById('bottom-cart-btn');
    const sidebar       = document.querySelector('.cart-sidebar');
    const closeBtn      = document.getElementById('cart-close-mobile');
    const backdrop      = document.getElementById('cart-backdrop');

    const openDrawer = () => {
        if (sidebar) sidebar.classList.add('mobile-open');
        if (backdrop) backdrop.classList.add('open');
    };

    const closeDrawer = () => {
        if (sidebar) sidebar.classList.remove('mobile-open');
        if (backdrop) backdrop.classList.remove('open');
    };

    if (floatingBtn && sidebar) floatingBtn.addEventListener('click', openDrawer);
    if (bottomCartBtn && sidebar) bottomCartBtn.addEventListener('click', openDrawer);
    if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
    if (backdrop) backdrop.addEventListener('click', closeDrawer);
}

// ─── Toast ────────────────────────────────────────────────────
function showToast(msg, type = 'info') {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'toast-container';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    const icons = {
        success: '<i class="bi bi-check-circle-fill" aria-hidden="true"></i>',
        error: '<i class="bi bi-x-circle-fill" aria-hidden="true"></i>',
        info: '<i class="bi bi-info-circle-fill" aria-hidden="true"></i>'
    };
    toast.innerHTML = `<span>${icons[type] || icons.info}</span><span>${msg}</span>`;
    container.appendChild(toast);

    requestAnimationFrame(() => { toast.classList.add('show'); });
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 400);
    }, 3000);
}

// ─── Helpers ──────────────────────────────────────────────────
function renderCategoryIcon(icon) {
    const trimmed = String(icon || '').trim();
    if (!trimmed) return '<i class="bi bi-egg-fried" aria-hidden="true"></i>';
    if (/^bi-[a-z0-9-]+$/i.test(trimmed)) {
        return `<i class="bi ${trimmed.toLowerCase()}" aria-hidden="true"></i>`;
    }
    return escHtml(trimmed);
}
function escHtml(str) {
    return String(str || '').replace(/[&<>"']/g, m =>
        ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}
function debounce(fn, delay) {
    let t;
    return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), delay); };
}
