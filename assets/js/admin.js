// ============================================================
// KLUBB 10 — Admin JS
// ============================================================

const SITE_URL = document.documentElement.dataset.siteUrl || '';
let refreshMenuTable = null;

document.addEventListener('DOMContentLoaded', () => {
    initAdminThemeToggle();
    initUserDropdown();
    initStatusUpdates();
    initToggleSwitches();
    initDeleteConfirms();
    initImagePreview();
    initSizeRows();
    initHasSizes();
    initMenuTableController();
    initFilters();
    initCategoryManager();
    initSidebarCollapse();
    initMobileSidebar();
});

// ─── Admin Light/Dark Theme Toggle ─────────────────────────────
function initAdminThemeToggle() {
    const STORAGE_KEY = 'k10_admin_theme';
    const buttons = document.querySelectorAll('[data-admin-theme]');
    if (!buttons.length) return;

    const syncButtons = (theme) => {
        buttons.forEach(btn => {
            const isMatch = btn.dataset.adminTheme === theme;
            btn.classList.toggle('active', isMatch);
            btn.setAttribute('aria-pressed', isMatch ? 'true' : 'false');
        });
    };

    const current = document.documentElement.getAttribute('data-theme') || 'light';
    syncButtons(current);

    buttons.forEach(btn => {
        btn.addEventListener('click', () => {
            const nextTheme = btn.dataset.adminTheme === 'dark' ? 'dark' : 'light';
            document.documentElement.setAttribute('data-theme', nextTheme);
            try {
                localStorage.setItem(STORAGE_KEY, nextTheme);
            } catch (e) {}
            syncButtons(nextTheme);
        });
    });
}

// ─── Topbar User Dropdown ──────────────────────────────────────
function initUserDropdown() {
    const btn = document.getElementById('admin-user-menu-btn');
    const menu = document.getElementById('admin-user-menu');
    if (!btn || !menu) return;

    const close = () => {
        menu.classList.remove('open');
        btn.setAttribute('aria-expanded', 'false');
    };

    btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const isOpen = menu.classList.toggle('open');
        btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });

    document.addEventListener('click', (e) => {
        if (!menu.contains(e.target) && !btn.contains(e.target)) close();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') close();
    });
}

// ─── Order Status Update ───────────────────────────────────────
function initStatusUpdates() {
    document.querySelectorAll('.btn-update-status').forEach(btn => {
        btn.addEventListener('click', async () => {
            const row       = btn.closest('tr');
            const orderId   = btn.dataset.orderId;
            const select    = row.querySelector('.status-select');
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

// ─── KPI Live Sync Helper ──────────────────────────────────────
function syncMenuKpis() {
    const table = document.getElementById('menu-items-table');
    if (!table) return;
    const rows = Array.from(table.querySelectorAll('tbody tr.searchable-row'));
    const total = rows.length;
    const active = rows.filter(r => r.dataset.active === '1').length;
    const inactive = total - active;

    const elTotal = document.getElementById('kpi-total');
    const elActive = document.getElementById('kpi-active');
    const elInactive = document.getElementById('kpi-inactive');
    if (elTotal) elTotal.textContent = total;
    if (elActive) elActive.textContent = active;
    if (elInactive) elInactive.textContent = inactive;
}

// ─── Toggle Active/Inactive ────────────────────────────────────
function initToggleSwitches() {
    document.querySelectorAll('.item-toggle').forEach(toggle => {
        toggle.addEventListener('change', async () => {
            const itemId   = toggle.dataset.itemId;
            const isActive = toggle.checked ? 1 : 0;
            const row      = toggle.closest('tr');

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
                if (row) row.dataset.active = isActive ? '1' : '0';
                syncMenuKpis();
                if (typeof refreshMenuTable === 'function') refreshMenuTable();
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
                if (row) {
                    row.style.opacity = '0';
                    setTimeout(() => {
                        row.remove();
                        syncMenuKpis();
                        if (typeof refreshMenuTable === 'function') refreshMenuTable();
                    }, 220);
                }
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

// ─── Menu Table Filtering + Sorting + Pagination Controller ────
function initMenuTableController() {
    const table = document.getElementById('menu-items-table');
    if (!table) return;

    const tbody = table.querySelector('tbody');
    const state = {
        search: '',
        categoryId: 'all',
        status: 'all',
        sort: 'default',
        page: 1,
        pageSize: 10
    };

    const topSearch = document.getElementById('table-search');
    const cardSearch = document.getElementById('card-search');
    const catTabs = document.querySelectorAll('#menu-category-tabs .cat-tab');
    const catSelect = document.getElementById('menu-category-select');
    const sortSelect = document.getElementById('menu-sort-select');
    const sortableHeaders = document.querySelectorAll('#menu-items-table .sortable-th');
    const pageSizeSelect = document.getElementById('menu-page-size');
    const filterBtn = document.getElementById('status-filter-btn');
    const filterMenu = document.getElementById('status-filter-menu');
    const filterOpts = document.querySelectorAll('.status-filter-option');
    const summaryEl = document.getElementById('pagination-summary');
    const controlsEl = document.getElementById('pagination-controls');

    const sortRows = (rows) => {
        const sorted = [...rows];
        sorted.sort((a, b) => {
            switch (state.sort) {
                case 'name-asc':
                    return (a.dataset.name || '').localeCompare(b.dataset.name || '');
                case 'name-desc':
                    return (b.dataset.name || '').localeCompare(a.dataset.name || '');
                case 'category-asc':
                    return (a.dataset.categoryName || '').localeCompare(b.dataset.categoryName || '')
                        || (a.dataset.name || '').localeCompare(b.dataset.name || '');
                case 'category-desc':
                    return (b.dataset.categoryName || '').localeCompare(a.dataset.categoryName || '')
                        || (a.dataset.name || '').localeCompare(b.dataset.name || '');
                case 'price-asc':
                    return (parseFloat(a.dataset.price || '0') - parseFloat(b.dataset.price || '0'));
                case 'price-desc':
                    return (parseFloat(b.dataset.price || '0') - parseFloat(a.dataset.price || '0'));
                case 'status-desc':
                    return (parseInt(b.dataset.active || '0', 10) - parseInt(a.dataset.active || '0', 10)) * -1
                        || (a.dataset.name || '').localeCompare(b.dataset.name || '');
                case 'status-asc':
                    return (parseInt(a.dataset.active || '0', 10) - parseInt(b.dataset.active || '0', 10))
                        || (a.dataset.name || '').localeCompare(b.dataset.name || '');
                default:
                    return parseInt(a.dataset.order || '0', 10) - parseInt(b.dataset.order || '0', 10);
            }
        });
        sorted.forEach(r => tbody.appendChild(r));
        return sorted;
    };

    const syncSortUi = () => {
        if (sortSelect && sortSelect.value !== state.sort) {
            const hasOption = Array.from(sortSelect.options).some(o => o.value === state.sort);
            sortSelect.value = hasOption ? state.sort : 'default';
        }
        sortableHeaders.forEach(th => {
            th.classList.remove('sort-asc', 'sort-desc');
            const key = th.dataset.sortKey;
            if (state.sort === `${key}-asc`) th.classList.add('sort-asc');
            if (state.sort === `${key}-desc`) th.classList.add('sort-desc');
        });
    };

    const apply = () => {
        const allRows = sortRows(Array.from(table.querySelectorAll('tbody tr.searchable-row')));
        const q = state.search.trim().toLowerCase();

        const filtered = allRows.filter(row => {
            const catMatch = state.categoryId === 'all' || row.dataset.categoryId === state.categoryId;
            const statusMatch = state.status === 'all'
                || (state.status === 'active' && row.dataset.active === '1')
                || (state.status === 'inactive' && row.dataset.active === '0');
            const textMatch = !q || row.textContent.toLowerCase().includes(q);
            return catMatch && statusMatch && textMatch;
        });

        const total = filtered.length;
        const effectiveSize = state.pageSize === 'all' ? Math.max(1, total) : state.pageSize;
        const totalPages = Math.max(1, Math.ceil(total / effectiveSize));
        if (state.page > totalPages) state.page = totalPages;

        const startIdx = (state.page - 1) * effectiveSize;
        const endIdx = Math.min(startIdx + effectiveSize, total);

        allRows.forEach(row => { row.style.display = 'none'; });
        filtered.slice(startIdx, endIdx).forEach((row, idx) => {
            row.style.display = '';
            const numCell = row.querySelector('.row-index');
            if (numCell) numCell.textContent = startIdx + idx + 1;
        });

        if (summaryEl) {
            summaryEl.textContent = total === 0
                ? 'Showing 0 of 0 items'
                : `Showing ${startIdx + 1} to ${endIdx} of ${total} items`;
        }

        renderPagination(controlsEl, state.page, totalPages, (nextPage) => {
            state.page = nextPage;
            apply();
        });
    };

    refreshMenuTable = apply;

    const handleSearch = (val) => {
        state.search = val;
        if (topSearch && topSearch.value !== val) topSearch.value = val;
        if (cardSearch && cardSearch.value !== val) cardSearch.value = val;
        state.page = 1;
        apply();
    };

    const setCategory = (catId) => {
        state.categoryId = catId || 'all';
        catTabs.forEach(t => {
            const isMatch = (t.dataset.categoryId || 'all') === state.categoryId;
            t.classList.toggle('active', isMatch);
            t.setAttribute('aria-selected', isMatch ? 'true' : 'false');
        });
        if (catSelect && catSelect.value !== state.categoryId) {
            catSelect.value = state.categoryId;
        }
        state.page = 1;
        apply();
    };

    if (topSearch) topSearch.addEventListener('input', () => handleSearch(topSearch.value));
    if (cardSearch) cardSearch.addEventListener('input', () => handleSearch(cardSearch.value));

    catTabs.forEach(tab => {
        tab.addEventListener('click', () => setCategory(tab.dataset.categoryId || 'all'));
    });

    if (catSelect) {
        catSelect.addEventListener('change', () => setCategory(catSelect.value));
    }

    if (sortSelect) {
        sortSelect.addEventListener('change', () => {
            state.sort = sortSelect.value || 'default';
            state.page = 1;
            syncSortUi();
            apply();
        });
    }

    sortableHeaders.forEach(th => {
        th.addEventListener('click', () => {
            const key = th.dataset.sortKey;
            if (!key) return;
            state.sort = state.sort === `${key}-asc` ? `${key}-desc` : `${key}-asc`;
            state.page = 1;
            syncSortUi();
            apply();
        });
    });

    if (pageSizeSelect) {
        pageSizeSelect.addEventListener('change', () => {
            state.pageSize = pageSizeSelect.value === 'all' ? 'all' : (parseInt(pageSizeSelect.value, 10) || 10);
            state.page = 1;
            apply();
        });
    }

    if (filterBtn && filterMenu) {
        filterBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const open = filterMenu.classList.toggle('open');
            filterBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', (e) => {
            if (!filterMenu.contains(e.target) && !filterBtn.contains(e.target)) {
                filterMenu.classList.remove('open');
                filterBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    filterOpts.forEach(opt => {
        opt.addEventListener('click', () => {
            filterOpts.forEach(o => o.classList.remove('active'));
            opt.classList.add('active');
            state.status = opt.dataset.statusFilter || 'all';
            if (filterBtn) filterBtn.classList.toggle('active', state.status !== 'all');
            if (filterMenu) filterMenu.classList.remove('open');
            state.page = 1;
            apply();
        });
    });

    apply();
}

function renderPagination(container, currentPage, totalPages, onPage) {
    if (!container) return;
    container.innerHTML = '';

    const makeBtn = (label, page, disabled, isActive = false, ariaLabel = '') => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'page-btn' + (isActive ? ' active' : '');
        btn.textContent = label;
        btn.disabled = disabled;
        if (ariaLabel) btn.setAttribute('aria-label', ariaLabel);
        if (!disabled && !isActive) {
            btn.addEventListener('click', () => onPage(page));
        }
        return btn;
    };

    container.appendChild(makeBtn('«', 1, currentPage === 1, false, 'First page'));
    container.appendChild(makeBtn('‹', Math.max(1, currentPage - 1), currentPage === 1, false, 'Previous page'));

    const maxButtons = 5;
    let start = Math.max(1, currentPage - 2);
    let end = Math.min(totalPages, start + maxButtons - 1);
    if (end - start + 1 < maxButtons) {
        start = Math.max(1, end - maxButtons + 1);
    }

    for (let p = start; p <= end; p++) {
        container.appendChild(makeBtn(String(p), p, false, p === currentPage, `Page ${p}`));
    }

    container.appendChild(makeBtn('›', Math.min(totalPages, currentPage + 1), currentPage === totalPages, false, 'Next page'));
    container.appendChild(makeBtn('»', totalPages, currentPage === totalPages, false, 'Last page'));
}

// ─── Generic Paginated & Filtered Tables (Orders / Coupons) ───
function initPaginatedTable({ tableId, rowSelector, summaryId, controlsId, pageSizeId, statusFilterId, entityLabel }) {
    const table = document.getElementById(tableId);
    if (!table) return;

    const searchInput = document.getElementById('table-search');
    const statusFilter = statusFilterId ? document.getElementById(statusFilterId) : null;
    const summaryEl = document.getElementById(summaryId);
    const controlsEl = document.getElementById(controlsId);
    const pageSizeSelect = document.getElementById(pageSizeId);

    const state = { search: '', status: '', page: 1, pageSize: 10 };

    const apply = () => {
        const allRows = Array.from(table.querySelectorAll(`tbody ${rowSelector}`));
        const q = state.search.trim().toLowerCase();

        const filtered = allRows.filter(row => {
            const statusMatch = !state.status || row.dataset.status === state.status;
            const textMatch = !q || row.textContent.toLowerCase().includes(q);
            return statusMatch && textMatch;
        });

        const total = filtered.length;
        const effectiveSize = state.pageSize === 'all' ? Math.max(1, total) : state.pageSize;
        const totalPages = Math.max(1, Math.ceil(total / effectiveSize));
        if (state.page > totalPages) state.page = totalPages;

        const startIdx = (state.page - 1) * effectiveSize;
        const endIdx = Math.min(startIdx + effectiveSize, total);

        allRows.forEach(row => { row.style.display = 'none'; });
        filtered.slice(startIdx, endIdx).forEach(row => { row.style.display = ''; });

        if (summaryEl) {
            summaryEl.textContent = total === 0
                ? `Showing 0 of 0 ${entityLabel}`
                : `Showing ${startIdx + 1} to ${endIdx} of ${total} ${entityLabel}`;
        }

        renderPagination(controlsEl, state.page, totalPages, (nextPage) => {
            state.page = nextPage;
            apply();
        });
    };

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            state.search = searchInput.value;
            state.page = 1;
            apply();
        });
    }

    if (statusFilter) {
        statusFilter.addEventListener('change', () => {
            state.status = statusFilter.value;
            state.page = 1;
            apply();
        });
    }

    if (pageSizeSelect) {
        pageSizeSelect.addEventListener('change', () => {
            state.pageSize = pageSizeSelect.value === 'all' ? 'all' : (parseInt(pageSizeSelect.value, 10) || 10);
            state.page = 1;
            apply();
        });
    }

    apply();
}

function initFilters() {
    if (document.getElementById('menu-items-table') || document.getElementById('categories-table')) return;

    initPaginatedTable({
        tableId: 'orders-table',
        rowSelector: 'tr.order-row',
        summaryId: 'orders-pagination-summary',
        controlsId: 'orders-pagination-controls',
        pageSizeId: 'orders-page-size',
        statusFilterId: 'status-filter',
        entityLabel: 'orders'
    });

    initPaginatedTable({
        tableId: 'coupons-table',
        rowSelector: 'tr.coupon-row',
        summaryId: 'coupons-pagination-summary',
        controlsId: 'coupons-pagination-controls',
        pageSizeId: 'coupons-page-size',
        statusFilterId: null,
        entityLabel: 'coupons'
    });
}

// ─── Admin Toast ───────────────────────────────────────────────
function showAdminToast(msg, type = 'info') {
    let container = document.getElementById('admin-toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'admin-toast-container';
        container.style.cssText = 'position:fixed;top:84px;right:24px;z-index:9999;display:flex;flex-direction:column;gap:10px;';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    const colors = { success: '#2E8B57', error: '#DC2626', info: '#D4941A' };
    toast.style.cssText = `
        background: #2B030B; color: #FFF5E6;
        padding: 12px 20px; border-radius: 12px;
        font-size: .875rem; font-weight: 500;
        border-left: 4px solid ${colors[type] || colors.info};
        box-shadow: 0 10px 28px rgba(0,0,0,.28);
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

// ─── Category Icon Mapping & Visual Picker ────────────────────
function getCategoryIcon(categoryName) {
    const normalized = String(categoryName || '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, ' ')
        .trim();
    if (!normalized) return 'utensils';

    const rules = [
        ['biryani', 'cooking-pot'],
        ['pizza', 'pizza'],
        ['pasta', 'utensils-crossed'],
        ['noodle', 'utensils-crossed'],
        ['dim sum', 'chef-hat'],
        ['dimsum', 'chef-hat'],
        ['sushi', 'fish'],
        ['salad', 'salad'],
        ['soup', 'soup'],
        ['dal', 'soup'],
        ['thai', 'soup'],
        ['bread', 'wheat'],
        ['naan', 'wheat'],
        ['roti', 'wheat'],
        ['rice', 'wheat'],
        ['sauce', 'flame'],
        ['dessert', 'cake-slice'],
        ['cake', 'cake-slice'],
        ['sweet', 'cake-slice'],
        ['ice cream', 'ice-cream-bowl'],
        ['mocktail', 'martini'],
        ['cocktail', 'martini'],
        ['bar', 'martini'],
        ['wine', 'wine'],
        ['coffee', 'coffee'],
        ['tea', 'coffee'],
        ['beverage', 'cup-soda'],
        ['drink', 'cup-soda'],
        ['juice', 'cup-soda'],
        ['fish', 'fish'],
        ['prawn', 'fish'],
        ['seafood', 'fish'],
        ['chicken', 'drumstick'],
        ['mutton', 'beef'],
        ['lamb', 'beef'],
        ['beef', 'beef'],
        ['paneer', 'chef-hat'],
        ['pan asian', 'flame'],
        ['continental', 'utensils'],
        ['veg', 'leaf'],
        ['starter', 'flame']
    ];

    for (const [keyword, icon] of rules) {
        if (normalized.includes(keyword)) return icon;
    }
    return 'utensils';
}

function initCategoryManager() {
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
        window.lucide.createIcons();
    }

    const catTable = document.getElementById('categories-table');
    const cardSearch = document.getElementById('category-search');
    const topSearch = document.getElementById('table-search');
    const catSummary = document.getElementById('cat-pagination-summary');
    const catControls = document.getElementById('cat-pagination-controls');
    const catPageSize = document.getElementById('cat-page-size');

    if (catTable) {
        const catState = { search: '', page: 1, pageSize: 10 };

        const applyCatTable = () => {
            const allRows = Array.from(catTable.querySelectorAll('tbody tr.cat-row'));
            const q = catState.search.trim().toLowerCase();
            const filtered = allRows.filter(row => !q || row.textContent.toLowerCase().includes(q));

            const total = filtered.length;
            const effectiveSize = catState.pageSize === 'all' ? Math.max(1, total) : catState.pageSize;
            const totalPages = Math.max(1, Math.ceil(total / effectiveSize));
            if (catState.page > totalPages) catState.page = totalPages;

            const startIdx = (catState.page - 1) * effectiveSize;
            const endIdx = Math.min(startIdx + effectiveSize, total);

            allRows.forEach(row => { row.style.display = 'none'; });
            filtered.slice(startIdx, endIdx).forEach(row => { row.style.display = ''; });

            if (catSummary) {
                catSummary.textContent = total === 0
                    ? 'Showing 0 of 0 categories'
                    : `Showing ${startIdx + 1} to ${endIdx} of ${total} categories`;
            }

            renderPagination(catControls, catState.page, totalPages, (nextPage) => {
                catState.page = nextPage;
                applyCatTable();
            });
        };

        const filterCategories = (val) => {
            catState.search = String(val || '');
            catState.page = 1;
            if (cardSearch && cardSearch.value !== val) cardSearch.value = val;
            if (topSearch && topSearch.value !== val) topSearch.value = val;
            applyCatTable();
        };

        if (cardSearch) cardSearch.addEventListener('input', () => filterCategories(cardSearch.value));
        if (topSearch) topSearch.addEventListener('input', () => filterCategories(topSearch.value));
        if (catPageSize) {
            catPageSize.addEventListener('change', () => {
                catState.pageSize = catPageSize.value === 'all' ? 'all' : (parseInt(catPageSize.value, 10) || 10);
                catState.page = 1;
                applyCatTable();
            });
        }

        applyCatTable();
    }

    const addBtn = document.getElementById('add-category-btn');
    const nameInput = document.getElementById('category-name-input');
    if (addBtn && nameInput && addBtn.getAttribute('href') === '#category-form-card') {
        addBtn.addEventListener('click', () => {
            setTimeout(() => nameInput.focus(), 120);
        });
    }

    const picker = document.getElementById('category-icon-picker');
    const iconInput = document.getElementById('category-icon-input');
    const previewBadge = document.getElementById('icon-preview-badge');
    const previewName = document.getElementById('icon-preview-name');
    const previewHint = document.getElementById('icon-preview-hint');
    const iconSearch = document.getElementById('icon-picker-search');
    const form = document.getElementById('category-form');
    if (!picker || !iconInput) return;

    let manualSelection = form && form.dataset.isEdit === '1';
    const items = Array.from(picker.querySelectorAll('.icon-picker-item'));

    const selectIcon = (iconName, hintText) => {
        iconInput.value = iconName;
        items.forEach(btn => {
            const match = btn.dataset.icon === iconName;
            btn.classList.toggle('active', match);
            btn.setAttribute('aria-selected', match ? 'true' : 'false');
        });
        if (previewName) previewName.textContent = iconName;
        if (previewHint && hintText) previewHint.textContent = hintText;
        if (previewBadge) {
            previewBadge.innerHTML = `<i data-lucide="${escHtml(iconName)}" class="k10-lucide-icon" aria-hidden="true"></i>`;
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons({ attrs: { class: 'k10-lucide-icon' }, nameAttr: 'data-lucide' });
            }
        }
    };

    items.forEach(btn => {
        btn.addEventListener('click', () => {
            manualSelection = true;
            selectIcon(btn.dataset.icon, 'Selected category icon');
        });
    });

    if (iconSearch) {
        iconSearch.addEventListener('input', () => {
            const q = iconSearch.value.trim().toLowerCase();
            items.forEach(btn => {
                const tags = (btn.dataset.tags || '').toLowerCase();
                btn.style.display = !q || tags.includes(q) ? '' : 'none';
            });
        });
    }

    if (nameInput) {
        nameInput.addEventListener('input', () => {
            if (manualSelection) return;
            const suggested = getCategoryIcon(nameInput.value);
            selectIcon(suggested, 'Auto-matched as you type');
        });
    }
}

// ─── Desktop Collapsible Sidebar ───────────────────────────────
function initSidebarCollapse() {
    const STORAGE_KEY = 'k10_admin_sidebar_collapsed';
    const btn = document.getElementById('sidebar-collapse-toggle');
    if (!btn) return;

    const syncLabel = (collapsed) => {
        btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        btn.setAttribute('title', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
        btn.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
    };

    const isCollapsed = document.documentElement.classList.contains('sidebar-collapsed');
    syncLabel(isCollapsed);

    btn.addEventListener('click', () => {
        const next = document.documentElement.classList.toggle('sidebar-collapsed');
        try {
            localStorage.setItem(STORAGE_KEY, next ? '1' : '0');
        } catch (e) {}
        syncLabel(next);
    });
}

// ─── Mobile Sidebar ────────────────────────────────────────────
function initMobileSidebar() {
    const toggleBtn = document.getElementById('admin-mobile-toggle');
    const sidebar = document.getElementById('admin-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    if (!toggleBtn || !sidebar) return;

    const setOpen = (open) => {
        sidebar.classList.toggle('open', open);
        if (backdrop) backdrop.classList.toggle('open', open);
    };

    toggleBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        setOpen(!sidebar.classList.contains('open'));
    });

    if (backdrop) {
        backdrop.addEventListener('click', () => setOpen(false));
    }

    document.addEventListener('click', (e) => {
        if (window.innerWidth <= 1024 && sidebar.classList.contains('open') && !sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
            setOpen(false);
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && sidebar.classList.contains('open')) {
            setOpen(false);
        }
    });
}
