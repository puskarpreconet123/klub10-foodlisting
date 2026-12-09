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
let deliveryType = 'delivery';

// ─── DOM Ready ───────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    loadMenu();
    renderCart();
    setupCategoryNav();
    setupSearch();
    setupDeliveryToggle();
    setupMobileCart();
});

// ─── Load Menu ───────────────────────────────────────────────
async function loadMenu() {
    const menuArea = document.getElementById('menu-sections');
    if (!menuArea) return;

    // Show skeletons
    menuArea.innerHTML = Array(3).fill(
        `<div class="category-section"><div class="skeleton skel-card"></div><div class="skeleton skel-card"></div><div class="skeleton skel-card"></div></div>`
    ).join('');

    try {
        const res  = await fetch(`${SITE_URL}/api/menu.php?action=get_menu`);
        const data = await res.json();

        if (!data.success) throw new Error(data.message);
        menuData = data.categories;

        renderMenu(menuData);
        buildCategoryNav(menuData);
        updateCategoryNavActive();

    } catch (e) {
        menuArea.innerHTML = `<div class="no-results"><div class="no-results-icon">⚠️</div><p>Failed to load menu. Please refresh.</p></div>`;
    }
}

function renderMenu(categories) {
    const menuArea = document.getElementById('menu-sections');
    if (!categories.length) {
        menuArea.innerHTML = `<div class="no-results"><div class="no-results-icon">🍽️</div><p>No items available right now.</p></div>`;
        return;
    }

    menuArea.innerHTML = categories.map(cat => {
        if (!cat.items || !cat.items.length) return '';
        return `
        <section class="category-section" id="cat-${cat.slug}" data-slug="${cat.slug}">
            <h2 class="section-title">${cat.icon || ''} ${escHtml(cat.name)}</h2>
            <p class="section-count">${cat.items.length} dish${cat.items.length !== 1 ? 'es' : ''}</p>
            <div class="item-list">
                ${cat.items.map(item => renderItemCard(item, cat)).join('')}
            </div>
        </section>`;
    }).join('');

    // Attach click handlers
    document.querySelectorAll('.item-card').forEach(card => {
        card.addEventListener('click', () => {
            const itemId = parseInt(card.dataset.itemId);
            const catSlug = card.dataset.catSlug;
            const cat = menuData.find(c => c.slug === catSlug);
            const item = cat?.items.find(i => i.id == itemId);
            if (item) openModal(item);
        });
    });
}

function renderItemCard(item, cat) {
    const defaultImg = `${SITE_URL}/assets/images/default-food.jpg`;
    const imgSrc = item.image
        ? `${SITE_URL}/assets/images/menu/${escHtml(item.image)}`
        : defaultImg;
    const imgHtml = `<img class="item-img" src="${imgSrc}" onerror="this.onerror=null;this.src='${defaultImg}';" alt="${escHtml(item.name)}" loading="lazy">`;

    const priceHtml = (parseInt(item.has_sizes) === 1 && item.sizes?.length)
        ? `<div class="item-price"><span class="from">from </span>${CURRENCY}${parseFloat(item.sizes[0].price).toFixed(2)}</div>`
        : `<div class="item-price">${CURRENCY}${parseFloat(item.base_price).toFixed(2)}</div>`;

    const sizeTagsHtml = (parseInt(item.has_sizes) === 1 && item.sizes?.length)
        ? `<div class="item-tags">${item.sizes.map(s => `<span class="tag">${escHtml(s.label)}</span>`).join('')}</div>`
        : '';

    return `
    <div class="item-card" data-item-id="${item.id}" data-cat-slug="${cat.slug}">
        ${imgHtml}
        <div class="item-info">
            <div class="item-name">${escHtml(item.name)}</div>
            ${item.description ? `<div class="item-desc">${escHtml(item.description)}</div>` : ''}
            ${sizeTagsHtml}
        </div>
        <div class="item-right">
            ${priceHtml}
            <button class="btn-add" aria-label="Add ${escHtml(item.name)} to cart"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg></button>
        </div>
    </div>`;
}

// ─── Category Nav ─────────────────────────────────────────────
function buildCategoryNav(categories) {
    const nav = document.getElementById('cat-nav');
    if (!nav) return;
    nav.innerHTML = categories
        .filter(c => c.items?.length)
        .map(cat => `
        <button class="cat-btn" data-slug="${cat.slug}" onclick="scrollToCategory('${cat.slug}')">
            ${cat.icon || ''} ${escHtml(cat.name)}
        </button>`
    ).join('');
}

function setupCategoryNav() {
    window.addEventListener('scroll', updateCategoryNavActive);
}

function scrollToCategory(slug) {
    const section = document.getElementById(`cat-${slug}`);
    if (section) {
        const header = document.querySelector('.site-header');
        const navWrapper = document.querySelector('.cat-nav-wrapper');
        const headerHeight = header ? header.offsetHeight : 64;
        const navHeight = navWrapper ? navWrapper.offsetHeight : 60;
        const offset = headerHeight + navHeight + 8;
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
    let current = '';
    sections.forEach(sec => {
        if (sec.offsetTop <= scrollY) current = sec.dataset.slug;
    });
    document.querySelectorAll('.cat-btn').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.slug === current);
    });
}

// ─── Search ───────────────────────────────────────────────────
function setupSearch() {
    const input = document.getElementById('search-input');
    if (!input) return;
    input.addEventListener('input', debounce(() => {
        const q = input.value.trim().toLowerCase();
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
                `<div class="no-results"><div class="no-results-icon">🔍</div><p>No results for "<strong>${escHtml(q)}</strong>"</p></div>`;
        }
    }, 300));
}

// ─── Item Modal ───────────────────────────────────────────────
function openModal(item) {
    currentModal = item;
    currentQty   = 1;
    selectedSize = null;

    const modal  = document.getElementById('item-modal');
    const overlay = document.getElementById('modal-overlay');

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

    if (!cart.length) {
        itemsEl.innerHTML = '';
        if (emptyEl)  emptyEl.style.display = '';
        if (footerEl) footerEl.style.display = 'none';
        return;
    }

    if (emptyEl)  emptyEl.style.display = 'none';
    if (footerEl) footerEl.style.display = '';

    itemsEl.innerHTML = cart.map(item => `
        <div class="cart-item">
            <div class="cart-item-top">
                <div>
                    <div class="cart-item-name">${escHtml(item.name)}</div>
                    ${item.size ? `<div class="cart-item-meta">${escHtml(item.size)}</div>` : ''}
                </div>
                <div class="cart-item-price">${CURRENCY}${(item.price * item.qty).toFixed(2)}</div>
            </div>
            <div class="cart-item-controls">
                <button class="cart-ctrl-btn delete" onclick="removeFromCart('${item.cartKey}')" title="Remove">🗑</button>
                <button class="cart-ctrl-btn" onclick="changeCartQty('${item.cartKey}', -1)">−</button>
                <span class="cart-ctrl-qty">${item.qty}</span>
                <button class="cart-ctrl-btn" onclick="changeCartQty('${item.cartKey}', 1)">+</button>
            </div>
        </div>`
    ).join('');

    const subtotal     = getCartTotal();
    const deliveryFee  = getDeliveryFee();
    const total        = subtotal + deliveryFee;

    document.getElementById('cart-subtotal').textContent = `${CURRENCY}${subtotal.toFixed(2)}`;
    document.getElementById('cart-delivery').textContent = deliveryFee > 0 ? `${CURRENCY}${deliveryFee.toFixed(2)}` : 'Free';
    document.getElementById('cart-total').textContent    = `${CURRENCY}${total.toFixed(2)}`;

    updateFloatingBadge();
}

function animateCartAdd() {
    const sidebar = document.querySelector('.cart-sidebar');
    if (sidebar) {
        sidebar.classList.add('cart-bump');
        setTimeout(() => sidebar.classList.remove('cart-bump'), 400);
    }
}

function updateFloatingBadge() {
    const badge = document.getElementById('floating-badge');
    if (badge) badge.textContent = getCartCount();
}

// ─── Delivery Toggle ──────────────────────────────────────────
function setupDeliveryToggle() {
    document.querySelectorAll('.delivery-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            deliveryType = btn.dataset.type;
            document.querySelectorAll('.delivery-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            renderCart();
        });
    });
}

// ─── Checkout Guard ────────────────────────────────────────────
function proceedToCheckout() {
    if (!cart.length) { showToast('Your cart is empty!', 'error'); return; }
    const isLoggedIn = document.documentElement.dataset.loggedIn === '1';
    if (!isLoggedIn) {
        // Store redirect intent
        fetch(`${SITE_URL}/api/auth.php`, {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=set_checkout_redirect'
        });
        window.location.href = `${SITE_URL}/login.php?redirect=checkout`;
        return;
    }
    // Save cart to sessionStorage before redirect
    saveCart();
    window.location.href = `${SITE_URL}/checkout.php`;
}

// ─── Mobile Cart ──────────────────────────────────────────────
function setupMobileCart() {
    const floatingBtn = document.getElementById('floating-cart');
    const sidebar     = document.querySelector('.cart-sidebar');
    const closeBtn    = document.getElementById('cart-close-mobile'); // Fixed ID

    if (floatingBtn && sidebar) {
        floatingBtn.addEventListener('click', () => sidebar.classList.add('mobile-open'));
    }
    if (closeBtn && sidebar) {
        closeBtn.addEventListener('click', () => sidebar.classList.remove('mobile-open'));
    }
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
    const icons = { success: '✓', error: '✕', info: 'ℹ' };
    toast.innerHTML = `<span>${icons[type] || 'ℹ'}</span><span>${msg}</span>`;
    container.appendChild(toast);

    requestAnimationFrame(() => { toast.classList.add('show'); });
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 400);
    }, 3000);
}

// ─── Helpers ──────────────────────────────────────────────────
function escHtml(str) {
    return String(str || '').replace(/[&<>"']/g, m =>
        ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}
function debounce(fn, delay) {
    let t;
    return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), delay); };
}
