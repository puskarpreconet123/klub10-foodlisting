// ============================================================
// KLUBB 10 — Admin JS
// ============================================================

const SITE_URL = document.documentElement.dataset.siteUrl || '';

document.addEventListener('DOMContentLoaded', () => {
    initStatusUpdates();
    initToggleSwitches();
    initDeleteConfirms();
    initImagePreview();
    initSizeRows();
    initHasSizes();
    initFilters();
    initMobileSidebar();
});

// ─── Order Status Update ───────────────────────────────────────
function initStatusUpdates() {
    document.querySelectorAll('.btn-update-status').forEach(btn => {
        btn.addEventListener('click', async () => {
            const row      = btn.closest('tr');
            const orderId  = btn.dataset.orderId;
            const select   = row.querySelector('.status-select');
            const newStatus = select.value;

            btn.disabled = true;
            btn.textContent = '...';

            const res = await fetch(`${SITE_URL}/api/orders.php`, {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: new URLSearchParams({ action: 'update_status', order_id: orderId, status: newStatus })
            });
            const data = await res.json();

            if (data.success) {
                const badge = row.querySelector('.status-badge');
                if (badge) {
                    badge.className = 'status-badge ' + getStatusClass(newStatus);
                    badge.textContent = getStatusLabel(newStatus);
                }
                showAdminToast('Status updated!', 'success');
            } else {
                showAdminToast(data.message || 'Update failed', 'error');
            }

            btn.disabled = false;
            btn.textContent = 'Update';
        });
    });
}

function getStatusLabel(s) {
    const map = {
        pending: 'Pending', received: 'Received', preparing: 'Preparing',
        out_for_delivery: 'Out for Delivery', delivered: 'Delivered', cancelled: 'Cancelled'
    };
    return map[s] || s;
}

function getStatusClass(s) {
    const map = {
        pending: 'status-pending', received: 'status-received', preparing: 'status-preparing',
        out_for_delivery: 'status-delivery', delivered: 'status-delivered', cancelled: 'status-cancelled'
    };
    return map[s] || 'status-pending';
}

// ─── Toggle Active/Inactive ────────────────────────────────────
function initToggleSwitches() {
    document.querySelectorAll('.item-toggle').forEach(toggle => {
        toggle.addEventListener('change', async () => {
            const itemId   = toggle.dataset.itemId;
            const isActive = toggle.checked ? 1 : 0;

            const res = await fetch(`${SITE_URL}/api/menu.php`, {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: new URLSearchParams({ action: 'toggle_item', id: itemId, is_active: isActive })
            });
            const data = await res.json();
            if (!data.success) {
                toggle.checked = !toggle.checked; // revert
                showAdminToast('Failed to update', 'error');
            } else {
                showAdminToast(isActive ? 'Item activated' : 'Item deactivated', 'success');
            }
        });
    });
}

// ─── Delete Confirm ────────────────────────────────────────────
function initDeleteConfirms() {
    document.querySelectorAll('.btn-delete-item').forEach(btn => {
        btn.addEventListener('click', async () => {
            if (!confirm('Are you sure you want to delete this item?')) return;
            const itemId = btn.dataset.itemId;

            const res = await fetch(`${SITE_URL}/api/menu.php`, {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: new URLSearchParams({ action: 'delete_item', id: itemId })
            });
            const data = await res.json();
            if (data.success) {
                const row = btn.closest('tr') || btn.closest('.item-row');
                if (row) { row.style.opacity = '0'; setTimeout(() => row.remove(), 300); }
                showAdminToast('Item deleted', 'success');
            } else {
                showAdminToast('Delete failed', 'error');
            }
        });
    });

    document.querySelectorAll('.btn-delete-cat').forEach(btn => {
        btn.addEventListener('click', async () => {
            if (!confirm('Delete this category? All its items will be deleted too!')) return;
            const catId = btn.dataset.catId;

            const res = await fetch(`${SITE_URL}/api/menu.php`, {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: new URLSearchParams({ action: 'delete_category', id: catId })
            });
            const data = await res.json();
            if (data.success) {
                const row = btn.closest('tr') || btn.closest('.cat-row');
                if (row) { row.style.opacity = '0'; setTimeout(() => row.remove(), 300); }
                showAdminToast('Category deleted', 'success');
            } else {
                showAdminToast('Delete failed', 'error');
            }
        });
    });
}

// ─── Image Preview ─────────────────────────────────────────────
function initImagePreview() {
    const input   = document.getElementById('image-input');
    const preview = document.getElementById('image-preview');
    const area    = document.getElementById('image-upload-area');

    if (!input) return;

    input.addEventListener('change', () => {
        const file = input.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = e => {
            if (preview) {
                preview.src = e.target.result;
                preview.style.display = '';
            }
        };
        reader.readAsDataURL(file);
    });

    if (area) {
        area.addEventListener('click', () => input.click());
        area.addEventListener('dragover', e => { e.preventDefault(); area.classList.add('drag-over'); });
        area.addEventListener('dragleave', () => area.classList.remove('drag-over'));
        area.addEventListener('drop', e => {
            e.preventDefault(); area.classList.remove('drag-over');
            if (e.dataTransfer.files[0]) {
                input.files = e.dataTransfer.files;
                input.dispatchEvent(new Event('change'));
            }
        });
    }
}

// ─── Dynamic Size Rows ─────────────────────────────────────────
function initSizeRows() {
    const addBtn  = document.getElementById('add-size-row');
    const tbody   = document.getElementById('sizes-tbody');
    if (!addBtn || !tbody) return;

    addBtn.addEventListener('click', () => addSizeRow(tbody));
}

function addSizeRow(tbody, label = '', price = '') {
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td><input type="text" name="size_label[]" placeholder="e.g. 26cm" value="${escHtml(label)}" class="admin-input"></td>
        <td><input type="number" name="size_price[]" placeholder="0.00" step="0.01" min="0" value="${escHtml(price)}" class="admin-input"></td>
        <td><button type="button" class="btn-remove-row" onclick="this.closest('tr').remove()">✕</button></td>`;
    tbody.appendChild(tr);
}

// ─── Has Sizes Toggle ──────────────────────────────────────────
function initHasSizes() {
    const toggle    = document.getElementById('has-sizes-toggle');
    const sizesWrap = document.getElementById('sizes-wrap');
    if (!toggle || !sizesWrap) return;

    const show = () => { sizesWrap.style.display = toggle.checked ? '' : 'none'; };
    toggle.addEventListener('change', show);
    show();
}

// ─── Filters ───────────────────────────────────────────────────
function initFilters() {
    const statusFilter = document.getElementById('status-filter');
    if (statusFilter) {
        statusFilter.addEventListener('change', () => {
            const val = statusFilter.value;
            document.querySelectorAll('.order-row').forEach(row => {
                const rowStatus = row.dataset.status;
                row.style.display = (!val || rowStatus === val) ? '' : 'none';
            });
        });
    }

    const searchFilter = document.getElementById('table-search');
    if (searchFilter) {
        searchFilter.addEventListener('input', () => {
            const q = searchFilter.value.toLowerCase();
            document.querySelectorAll('.searchable-row').forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
        });
    }
}

// ─── Admin Toast ───────────────────────────────────────────────
function showAdminToast(msg, type = 'info') {
    let container = document.getElementById('admin-toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'admin-toast-container';
        container.style.cssText = 'position:fixed;top:80px;right:24px;z-index:9999;display:flex;flex-direction:column;gap:10px;';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    const colors = { success: '#10B981', error: '#EF4444', info: '#3B82F6' };
    toast.style.cssText = `
        background: #1A1A2E; color: #fff;
        padding: 12px 20px; border-radius: 8px;
        font-size: .875rem; font-weight: 500;
        border-left: 4px solid ${colors[type] || colors.info};
        box-shadow: 0 8px 24px rgba(0,0,0,.2);
        transform: translateX(100%); opacity: 0;
        transition: all .3s cubic-bezier(.34,1.56,.64,1);
        min-width: 220px;
    `;
    toast.textContent = msg;
    container.appendChild(toast);
    requestAnimationFrame(() => { toast.style.transform = 'translateX(0)'; toast.style.opacity = '1'; });
    setTimeout(() => {
        toast.style.transform = 'translateX(100%)';
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 400);
    }, 3000);
}

function escHtml(str) {
    return String(str || '').replace(/[&<>"']/g, m =>
        ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}

// ─── Mobile Sidebar ────────────────────────────────────────────
function initMobileSidebar() {
    const topbar = document.querySelector('.admin-topbar');
    const sidebar = document.querySelector('.admin-sidebar');
    if (!topbar || !sidebar) return;

    // Only inject button if screen is small enough or just let CSS handle visibility
    const hamburger = document.createElement('button');
    hamburger.className = 'admin-hamburger';
    hamburger.innerHTML = '<i class="bi bi-list" aria-hidden="true"></i>';
    hamburger.style.cssText = 'font-size:1.5rem; color:var(--navy); margin-right:12px; display:none;';
    
    // Insert before the title
    const title = topbar.querySelector('.topbar-title');
    if (title) topbar.insertBefore(hamburger, title);

    // CSS rule for displaying the hamburger on mobile
    const style = document.createElement('style');
    style.textContent = `
        @media (max-width: 1024px) {
            .admin-hamburger { display: block !important; }
            .admin-sidebar { box-shadow: 4px 0 24px rgba(0,0,0,0.5); }
        }
    `;
    document.head.appendChild(style);

    hamburger.addEventListener('click', (e) => {
        e.stopPropagation();
        sidebar.classList.toggle('open');
    });

    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', (e) => {
        if (window.innerWidth <= 1024 && sidebar.classList.contains('open') && !sidebar.contains(e.target)) {
            sidebar.classList.remove('open');
        }
    });
}
