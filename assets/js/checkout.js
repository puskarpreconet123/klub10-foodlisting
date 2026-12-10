// ============================================================
// KLUBB 10 — Checkout JS (Cash on Delivery / Pickup, INR)
// ============================================================

const SITE_URL = document.documentElement.dataset.siteUrl || '';
const CURRENCY = document.documentElement.dataset.currency || '₹';

let paymentMethod = 'cod';
let cart = [];
let appliedCoupon = null;

document.addEventListener('DOMContentLoaded', () => {
    loadCartFromStorage();
    renderOrderSummary();
    setupForm();
    setupDeliveryToggle();
    setupCoupon();
});

// ─── Load Cart ────────────────────────────────────────────────
function loadCartFromStorage() {
    cart = JSON.parse(sessionStorage.getItem('fh_cart') || '[]');
    if (!cart.length) {
        // Redirect to menu if cart empty
        window.location.href = SITE_URL + '/index.php';
    }
}

// ─── Order Summary ─────────────────────────────────────────────
function renderOrderSummary() {
    const list = document.getElementById('summary-items');
    if (!list) return;

    list.innerHTML = cart.map(item => `
        <div class="summary-item">
            <div class="summary-item-info">
                <span class="summary-item-qty">${item.qty}×</span>
                <span class="summary-item-name">${escHtml(item.name)}${item.size ? ` <small>(${escHtml(item.size)})</small>` : ''}</span>
            </div>
            <span class="summary-item-price">${CURRENCY}${(item.price * item.qty).toFixed(2)}</span>
        </div>`
    ).join('');

    updateTotals();
}

let deliveryType = sessionStorage.getItem('fh_delivery_type') || 'delivery';

function syncCheckoutDeliveryUI() {
    document.querySelectorAll('.checkout-delivery-btn').forEach(b => {
        b.classList.toggle('active', b.dataset.type === deliveryType);
    });
    const addrGroup = document.getElementById('address-group');
    const addrInput = document.getElementById('address');
    if (addrGroup) {
        addrGroup.style.display = deliveryType === 'pickup' ? 'none' : '';
    }
    if (addrInput) {
        addrInput.required = deliveryType !== 'pickup';
    }
}

function setupDeliveryToggle() {
    syncCheckoutDeliveryUI();
    updateTotals();
    document.querySelectorAll('.checkout-delivery-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            deliveryType = btn.dataset.type;
            sessionStorage.setItem('fh_delivery_type', deliveryType);
            syncCheckoutDeliveryUI();
            updateTotals();
        });
    });
}

function updateTotals() {
    const subtotal = cart.reduce((s, i) => s + i.price * i.qty, 0);
    const DELIVERY_FEE  = parseFloat(document.documentElement.dataset.deliveryFee || 50);
    const FREE_ABOVE    = parseFloat(document.documentElement.dataset.freeDeliveryAbove || 500);
    const deliveryFee   = (deliveryType === 'pickup' || subtotal >= FREE_ABOVE) ? 0 : DELIVERY_FEE;

    let discount = 0;
    const discountRow = document.getElementById('discount-row');
    if (appliedCoupon) {
        if (appliedCoupon.type === 'percent') {
            discount = subtotal * (parseFloat(appliedCoupon.value) / 100);
        } else {
            discount = parseFloat(appliedCoupon.value);
        }
        if (discount > subtotal) discount = subtotal;

        if (discountRow) {
            document.getElementById('discount-label').textContent = `Discount (${appliedCoupon.code})`;
            document.getElementById('sum-discount').textContent = `-${CURRENCY}${discount.toFixed(2)}`;
            discountRow.style.display = 'flex';
        }
    } else {
        if (discountRow) discountRow.style.display = 'none';
    }

    const total = subtotal - discount + deliveryFee;

    document.getElementById('sum-subtotal').textContent = `${CURRENCY}${subtotal.toFixed(2)}`;
    document.getElementById('sum-delivery').textContent = deliveryFee > 0 ? `${CURRENCY}${deliveryFee.toFixed(2)}` : 'Free';
    document.getElementById('sum-total').textContent    = `${CURRENCY}${total.toFixed(2)}`;
}

// ─── Form Submit ───────────────────────────────────────────────
function setupForm() {
    const form = document.getElementById('checkout-form');
    if (!form) return;
    form.addEventListener('submit', async e => {
        e.preventDefault();
        await submitOrder();
    });
}

async function submitOrder() {
    const btn = document.getElementById('btn-place-order');
    btn.disabled = true;
    btn.classList.add('loading');

    const form = document.getElementById('checkout-form');
    const address = form.querySelector('#address').value.trim();
    const phone   = form.querySelector('#phone').value.trim();
    const notes   = form.querySelector('#notes').value.trim();

    if (!phone || (deliveryType === 'delivery' && !address)) {
        showError(deliveryType === 'pickup'
            ? 'Please fill in your phone number.'
            : 'Please fill in your delivery address and phone number.');
        btn.disabled = false;
        btn.classList.remove('loading');
        return;
    }

    await processCODOrder(address, phone, notes);
}

async function processCODOrder(address, phone, notes) {
    const btn = document.getElementById('btn-place-order');
    try {
        await placeOrder(address, phone, notes, 'cod', '');
    } catch (e) {
        showError(e.message);
        btn.disabled = false;
        btn.classList.remove('loading');
    }
}

async function placeOrder(address, phone, notes, pmMethod, piId) {
    const res = await fetch(`${SITE_URL}/api/orders.php`, {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: new URLSearchParams({
            action:             'place_order',
            cart:               JSON.stringify(cart),
            delivery_type:      deliveryType,
            payment_method:     pmMethod,
            address,
            phone,
            notes,
            payment_intent_id:  piId,
            coupon_code:        appliedCoupon ? appliedCoupon.code : ''
        })
    });
    const data = await res.json();
    if (!data.success) throw new Error(data.message);

    // Clear cart
    sessionStorage.removeItem('fh_cart');
    // Redirect to success
    window.location.href = `${SITE_URL}/order-success.php?id=${data.order_id}`;
}

function showError(msg) {
    const errEl = document.getElementById('checkout-error');
    if (errEl) {
        errEl.textContent = msg;
        errEl.style.display = 'block';
        errEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
}

function escHtml(str) {
    return String(str || '').replace(/[&<>"']/g, m =>
        ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}

function setupCoupon() {
    const btn = document.getElementById('btn-apply-coupon');
    const input = document.getElementById('coupon-code');
    if (!btn || !input) return;

    btn.addEventListener('click', async () => {
        const code = input.value.trim().toUpperCase();
        if (!code) {
            showCouponMessage('Please enter a coupon code.', 'error');
            return;
        }

        const subtotal = cart.reduce((s, i) => s + i.price * i.qty, 0);

        try {
            btn.disabled = true;
            btn.textContent = 'Applying...';
            const res = await fetch(`${SITE_URL}/api/coupons.php`, {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: new URLSearchParams({
                    action: 'validate',
                    code: code,
                    subtotal: subtotal
                })
            });
            const data = await res.json();
            btn.disabled = false;
            btn.textContent = 'Apply';

            if (data.success) {
                appliedCoupon = data.coupon;
                showCouponMessage(`Coupon "${appliedCoupon.code}" applied successfully!`, 'success');
                updateTotals();
            } else {
                appliedCoupon = null;
                showCouponMessage(data.message, 'error');
                updateTotals();
            }
        } catch (e) {
            btn.disabled = false;
            btn.textContent = 'Apply';
            appliedCoupon = null;
            showCouponMessage('Failed to validate coupon.', 'error');
            updateTotals();
        }
    });
}

function showCouponMessage(text, type) {
    const msg = document.getElementById('coupon-message');
    if (!msg) return;
    msg.textContent = text;
    msg.className = `coupon-message ${type}`;
    msg.style.display = 'block';
}
