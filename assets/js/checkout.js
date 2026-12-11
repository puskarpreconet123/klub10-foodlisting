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
    setupPaymentToggle();
    setupLocationPicker();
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

function setupPaymentToggle() {
    const options = document.querySelectorAll('.payment-option[data-method]');
    if (!options.length) return;
    options.forEach(btn => {
        btn.addEventListener('click', () => {
            paymentMethod = btn.dataset.method || 'cod';
            options.forEach(opt => {
                const isActive = opt === btn;
                opt.classList.toggle('payment-option--active', isActive);
                opt.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            });
            const errEl = document.getElementById('checkout-error');
            if (errEl) errEl.style.display = 'none';
        });
    });
}

async function submitOrder() {
    const btn = document.getElementById('btn-place-order');
    btn.disabled = true;
    btn.classList.add('loading');

    if (paymentMethod === 'online') {
        showError('Online payment is coming in a future update. Please select Cash on Delivery / Pay on Pickup to place your order.');
        btn.disabled = false;
        btn.classList.remove('loading');
        return;
    }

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

// ─── Current Location Picker (Geolocation + Reverse Geocode) ───
function setupLocationPicker() {
    const btn = document.getElementById('btn-use-location');
    const addrInput = document.getElementById('address');
    if (!btn || !addrInput) return;

    btn.addEventListener('click', () => {
        requestCurrentLocation(false);
    });

    // If user already granted location permission and address is empty, auto-fill it
    if (deliveryType === 'delivery' && !addrInput.value.trim() && navigator.permissions && navigator.permissions.query) {
        navigator.permissions.query({ name: 'geolocation' }).then((status) => {
            if (status.state === 'granted' && !addrInput.value.trim()) {
                requestCurrentLocation(true);
            }
        }).catch(() => {});
    }
}

function setLocationStatus(message, type) {
    const statusEl = document.getElementById('location-status');
    if (!statusEl) return;
    statusEl.textContent = message || '';
    statusEl.className = 'location-status' + (type ? ` is-${type}` : '');
}

function requestCurrentLocation(isAuto) {
    const btn = document.getElementById('btn-use-location');
    const addrInput = document.getElementById('address');
    if (!btn || !addrInput) return;

    if (!('geolocation' in navigator)) {
        if (!isAuto) {
            setLocationStatus('Geolocation is not supported by your browser. Please enter your address manually.', 'error');
        }
        return;
    }

    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-arrow-repeat" aria-hidden="true"></i> <span>Locating...</span>';
    setLocationStatus('Requesting your current location...', '');

    navigator.geolocation.getCurrentPosition(
        async (position) => {
            const { latitude, longitude } = position.coords;
            try {
                const formatted = await reverseGeocode(latitude, longitude);
                addrInput.value = formatted;
                setLocationStatus('Current location detected. You can add flat/landmark details if needed.', 'success');
            } catch (_) {
                addrInput.value = `Lat: ${latitude.toFixed(5)}, Lng: ${longitude.toFixed(5)}`;
                setLocationStatus('Coordinates detected. Please add your street/flat details.', 'success');
            } finally {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            }
        },
        (err) => {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
            if (isAuto) {
                setLocationStatus('', '');
                return;
            }
            if (err.code === err.PERMISSION_DENIED) {
                setLocationStatus('Location permission denied. Please allow location access or enter your address manually.', 'error');
            } else if (err.code === err.POSITION_UNAVAILABLE) {
                setLocationStatus('Location unavailable. Please enter your address manually.', 'error');
            } else {
                setLocationStatus('Location request timed out. Please try again or enter your address manually.', 'error');
            }
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
    );
}

async function reverseGeocode(lat, lon) {
    const url = `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lon)}`;
    const res = await fetch(url, {
        headers: { 'Accept': 'application/json' }
    });
    if (!res.ok) throw new Error('Reverse geocoding failed');
    const data = await res.json();
    const a = data.address || {};
    const parts = [
        [a.house_number, a.road].filter(Boolean).join(' '),
        a.neighbourhood || a.suburb || a.residential,
        a.city || a.town || a.village || a.county,
        a.state,
        a.postcode
    ].filter(Boolean);
    return parts.length ? parts.join(', ') : (data.display_name || `${lat.toFixed(5)}, ${lon.toFixed(5)}`);
}
