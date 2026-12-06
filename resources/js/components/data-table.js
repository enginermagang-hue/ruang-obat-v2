import Alpine from 'alpinejs';

import { trans } from './i18n';
import { setSelectValue } from './preline-value';

const enumLabels = (() => {
    try {
        const node = document.getElementById('enum-labels');

        return node ? JSON.parse(node.textContent) : {};
    } catch {
        return {};
    }
})();

const escapeHtml = (value) =>
    String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char]);

const TOOLBAR_GAP = 8;
const TOOLBAR_OVERFLOW_WIDTH = 112;
const toolbarItemWidths = new WeakMap();
const toolbarStates = new WeakMap();

const toolbarStateFor = (toolbar) => {
    if (!toolbarStates.has(toolbar)) {
        toolbarStates.set(toolbar, { items: [], observer: null, frame: null });
    }

    return toolbarStates.get(toolbar);
};

const readPath = (row, path) =>
    String(path ?? '')
        .split('.')
        .reduce((value, key) => (value === null || value === undefined ? undefined : value[key]), row);

const numberFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 4 });
const currencyFormatter = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});
const dateFormatter = new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
const dateTimeFormatter = new Intl.DateTimeFormat('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
});

const toneClasses = {
    red: 'bg-red-50 text-red-700 ring-red-600/15',
    amber: 'bg-amber-50 text-amber-800 ring-amber-600/15',
    emerald: 'bg-emerald-50 text-emerald-700 ring-emerald-600/15',
    sky: 'bg-sky-50 text-sky-700 ring-sky-600/15',
    slate: 'bg-slate-100 text-slate-600 ring-slate-500/15',
};

const dotClasses = {
    red: 'bg-red-500',
    amber: 'bg-amber-500',
    emerald: 'bg-emerald-500',
    sky: 'bg-sky-500',
    slate: 'bg-slate-400',
};

const positiveValues = ['approved', 'received', 'verified', 'sent', 'closed', 'completed', 'posted', 'active', 'AVAILABLE'];
const warningValues = ['draft', 'submitted', 'pending', 'partial', 'partially_received', 'in_transit', 'issued', 'training', 'MONTHLY', 'QUARTERLY'];
const negativeValues = ['rejected', 'cancelled', 'failed', 'suspended', 'inactive', 'QUARANTINE', 'DESTROYED', 'RETURNED'];

const badge = (tone, label, title = null) =>
    `<span title="${escapeHtml(title ?? label)}" class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset ${toneClasses[tone] ?? toneClasses.slate}"><span class="size-1.5 rounded-full ${dotClasses[tone] ?? dotClasses.slate}" aria-hidden="true"></span>${escapeHtml(label)}</span>`;

function parseDate(value) {
    if (!value) {
        return null;
    }

    if (/^\d{4}-\d{2}$/.test(String(value))) {
        const [year, month] = String(value).split('-').map(Number);
        const date = new Date(year, month, 0);

        return Number.isNaN(date.getTime()) ? null : date;
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime()) ? null : date;
}

function monthsUntil(date) {
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    date.setHours(0, 0, 0, 0);

    return (date.getFullYear() - today.getFullYear()) * 12 + (date.getMonth() - today.getMonth()) + (date < today ? -1 : 0);
}

function isPast(date) {
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    date.setHours(0, 0, 0, 0);

    return date < today;
}

const builtInRenderers = {
    text: (value) => escapeHtml(value ?? '—'),
    mono: (value) => `<span class="font-mono text-xs text-slate-600">${escapeHtml(value ?? '—')}</span>`,
    stacked: (value, column, row) => {
        const primary = String(value ?? '').trim() || String(readPath(row, column.fallbackKey) ?? '').trim();

        if (primary === '') {
            return '—';
        }

        const secondary = String(readPath(row, column.secondaryKey) ?? '').trim();
        const secondaryHtml =
            secondary !== '' && secondary !== primary ? `<span class="mt-0.5 block text-xs text-slate-500">${escapeHtml(secondary)}</span>` : '';

        return `<span class="block font-medium text-slate-900">${escapeHtml(primary)}</span>${secondaryHtml}`;
    },
    date: (value) => (value ? dateFormatter.format(new Date(value)) : '—'),
    datetime: (value) => (value ? dateTimeFormatter.format(new Date(value)) : '—'),
    qty: (value) => numberFormatter.format(Number(value ?? 0)),
    qty_unit: (value, column, row) => {
        const unit = readPath(row, column.unitKey);
        const unitLabel = unit && unit !== 'N/A' ? ` ${escapeHtml(unit)}` : '';

        return `${numberFormatter.format(Number(value ?? 0))}${unitLabel}`;
    },
    percent: (value) => (value === null || value === undefined ? '—' : `${numberFormatter.format(Number(value))}%`),
    currency: (value) => currencyFormatter.format(Number(value ?? 0)),
    boolean: (value, column) =>
        badge(
            value ? 'emerald' : 'slate',
            value ? column.trueLabel ?? trans('js.table.active') : column.falseLabel ?? trans('js.table.inactive'),
        ),
    enum: (value, column) => {
        if (value === null || value === undefined || value === '') {
            return '—';
        }

        const label = enumLabels[column.enum]?.[value] ?? value;
        let tone = 'slate';
        if (positiveValues.includes(value)) {
            tone = 'emerald';
        } else if (warningValues.includes(value)) {
            tone = 'amber';
        } else if (negativeValues.includes(value)) {
            tone = 'red';
        }

        if (column.tone && column.tone[value]) {
            tone = column.tone[value];
        }

        return badge(tone, label);
    },
    badge_ed: (value) => {
        const date = parseDate(value);

        if (!date) {
            return badge('slate', trans('js.table.ed_unknown'));
        }

        const months = monthsUntil(date);

        if (isPast(date)) {
            return badge('red', trans('js.table.expired'), trans('js.table.valid_until', { date: dateFormatter.format(date) }));
        }

        if (months < 6) {
            return badge(
                'red',
                months < 1 ? trans('js.table.less_than_month') : trans('js.table.months', { count: months }),
                trans('js.table.valid_until', { date: dateFormatter.format(date) }),
            );
        }

        if (months <= 12) {
            return badge('amber', trans('js.table.months', { count: months }), trans('js.table.valid_until', { date: dateFormatter.format(date) }));
        }

        return badge('emerald', trans('js.table.months', { count: months }), trans('js.table.valid_until', { date: dateFormatter.format(date) }));
    },
    badge_stock: (value, column, row) => {
        const qty = Number(value ?? 0);
        const minimum = Number(row[column.minKey] ?? 0);
        const unit = column.unit ? ` ${column.unit}` : '';
        const lastUsed = column.lastUsedKey ? parseDate(row[column.lastUsedKey]) : null;
        const isDead = qty > 0 && lastUsed !== null && (Date.now() - lastUsed.getTime()) / 86400000 > 180;

        let tone = 'emerald';
        let label = trans('js.table.stock_safe');

        if (qty <= 0) {
            tone = 'red';
            label = trans('js.table.stock_empty');
        } else if (isDead) {
            tone = 'slate';
            label = trans('js.table.stock_dead');
        } else if (minimum > 0 && qty < minimum) {
            tone = 'amber';
            label = trans('js.table.stock_low');
        } else if (minimum > 0 && qty > minimum * 3) {
            tone = 'sky';
            label = trans('js.table.stock_overstock');
        }

        return badge(tone, label, trans('js.table.stock', { qty: `${numberFormatter.format(qty)}${unit}` }));
    },
};

const customRenderers = window.RuangObatTableRenderers ?? {};
const renderers = { ...builtInRenderers, ...customRenderers };

const actionClasses = {
    primary: 'text-emerald-700 hover:bg-emerald-50',
    danger: 'text-red-600 hover:bg-red-50',
    secondary: 'text-slate-600 hover:bg-slate-100',
};

// Path Heroicon outline — disinkronkan dengan `x-icon` di
// `resources/views/components/icon.blade.php`. Aksi dirender lewat `x-html`,
// jadi komponen Blade tidak tersedia di sini.
const actionIconPaths = {
    eye: 'M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178ZM15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
    pencil: 'm16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10',
    trash: 'm14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0',
    check: 'm4.5 12.75 6 6 9-13.5',
    'x-mark': 'M6 18 18 6M6 6l12 12',
    'paper-airplane': 'M6 12 3.269 3.126A59.768 59.768 0 0 1 21.485 12 59.77 59.77 0 0 1 3.27 20.876L5.999 12Zm0 0h7.5',
    document: 'M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z',
};

const actionIconFallback = {
    detail: 'eye',
    view: 'eye',
    open: 'eye',
    edit: 'pencil',
    'edit-fund-source': 'pencil',
    'edit-budget': 'pencil',
    update: 'pencil',
    delete: 'trash',
    mark_read: 'check',
    approve: 'check',
    verify: 'check',
    reject: 'x-mark',
    cancel: 'x-mark',
    submit: 'paper-airplane',
    send: 'paper-airplane',
    download: 'document',
    export: 'document',
};

const resolveActionIcon = (action) => actionIconPaths[action?.icon] ? action.icon : (actionIconFallback[action?.action] ?? 'document');

const actionIconSvg = (name, className = 'size-4') => {
    if (name === 'dots-vertical') {
        return `<svg class="${className}" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="12" cy="19" r="1.5"/></svg>`;
    }

    const path = actionIconPaths[name] ?? actionIconPaths.document;

    return `<svg class="${className}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" aria-hidden="true" stroke="currentColor"><path d="${path}" stroke-linecap="round" stroke-linejoin="round"/></svg>`;
};

// Dropdown aksi dirender lewat `x-html` sehingga Preline tidak
// menginisialisasi instance-nya sendiri. Simpan instance agar bisa
// dimusnahkan saat baris diganti, dan amati DOM untuk baris baru.
const actionDropdownInstances = new WeakMap();

const destroyActionDropdowns = (root) => {
    if (!(root instanceof Element)) {
        return;
    }

    root.querySelectorAll('[data-action-dropdown]').forEach((element) => {
        const instance = actionDropdownInstances.get(element);

        if (instance) {
            try {
                instance.destroy?.();
            } catch {
                // Elemen sudah dilepas Alpine; instance dibiarkan terkumpul.
            }

            actionDropdownInstances.delete(element);
        }
    });
};

const initActionDropdowns = (root) => {
    if (!(root instanceof Element) || !window.HSDropdown) {
        return;
    }

    root.querySelectorAll('[data-action-dropdown]').forEach((element) => {
        if (actionDropdownInstances.has(element)) {
            return;
        }

        try {
            const instance = window.HSDropdown.getInstance?.(element) ?? new window.HSDropdown(element);

            actionDropdownInstances.set(element, instance);
        } catch {
            // Preline belum siap; observer akan mencoba lagi pada mutasi berikut.
        }
    });
};

Alpine.data('dataTable', (config = {}) => ({
    mode: config.mode ?? 'server',
    endpoint: config.endpoint ?? '',
    mobileCard: config.mobileCard ?? null,
    columns: config.columns ?? [],
    rowKey: config.rowKey ?? 'id',
    rowLabel: config.rowLabel ?? 'name',
    rowClickAction: config.rowClickAction ?? '',
    confirmId: config.confirmId ?? 'confirm-dialog',
    searchable: config.searchable ?? true,
    searchPlaceholder: config.searchPlaceholder ?? trans('js.common.search_placeholder'),
    emptyTitle: config.emptyTitle ?? trans('js.common.empty_title'),
    emptyMessage: config.emptyMessage ?? null,
    perPageOptions: config.perPageOptions ?? [10, 20, 50, 100],
    perPage: config.perPage ?? 20,
    q: '',
    sort: config.sort ?? null,
    direction: config.direction ?? 'asc',
    page: 1,
    rows: [],
    meta: { current_page: 1, per_page: config.perPage ?? 20, total: 0, last_page: 1 },
    filterValues: Object.fromEntries((config.filters ?? []).map((filter) => [filter.key, filter.default ?? ''])),
    filterDefinitions: config.filters ?? [],
    filterMode: config.filterMode ?? 'dropdown',
    filterPanelOpen: false,
    loading: true,
    error: '',
    overflowCount: 0,
    inlineFilters: config.inlineFilters ?? 2,
    actionObserver: null,

    init() {
        this.$nextTick(() => {
            if (this.filterMode === 'dropdown') {
                this.setupToolbar();
            }

            this.setupDateFilters();
            this.observeActionDropdowns();
        });
        this.load();
    },

    destroy() {
        this.actionObserver?.disconnect?.();
        destroyActionDropdowns(this.$el);

        // Jangan tinggalkan halaman terkunci bila drawer masih terbuka saat
        // komponen dilepas.
        if (this.filterMode === 'overlay' && this.filterPanelOpen) {
            document.body.style.overflow = '';
        }
    },

    async load() {
        destroyActionDropdowns(this.$el);
        this.loading = true;
        this.error = '';

        try {
            const params = {};

            if (this.mode === 'server') {
                params.page = this.page;
                params.per_page = this.perPage;

                if (this.q.trim() !== '') {
                    params.q = this.q.trim();
                }

                if (this.sort !== null) {
                    params.sort = this.sort;
                    params.direction = this.direction;
                }

                Object.entries(this.filterValues).forEach(([key, value]) => {
                    if (value !== '' && value !== null && value !== undefined) {
                        params[key] = value;
                    }
                });
            } else {
                params.per_page = 100;
            }

            const { data } = await window.axios.get(this.endpoint, { params });

            this.rows = data?.data ?? [];

            if (data?.meta) {
                this.meta = data.meta;
                this.page = data.meta.current_page ?? this.page;
            } else {
                this.meta = { current_page: 1, per_page: this.rows.length, total: this.rows.length, last_page: 1 };
            }
        } catch (error) {
            this.rows = [];
            const status = error.response?.status;

            this.error =
                status === 401
                    ? trans('js.common.session_expired')
                    : error.response?.data?.message ?? trans('js.common.load_failed');
        } finally {
            this.loading = false;
        }
    },

    refresh() {
        this.load();
    },

    get visibleRows() {
        if (this.mode !== 'simple') {
            return this.rows;
        }

        let rows = [...this.rows];
        const term = this.q.trim().toLowerCase();
        const filterEntries = Object.entries(this.filterValues).filter(([, value]) => value !== '' && value !== null);

        if (term !== '') {
            rows = rows.filter((row) =>
                this.columns.some((column) => {
                    if (column.format === 'actions') {
                        return false;
                    }

                    return String(this.valueFor(row, column) ?? '')
                        .toLowerCase()
                        .includes(term);
                }),
            );
        }

        filterEntries.forEach(([key, value]) => {
            rows = rows.filter((row) => String(this.valueFor(row, { key }) ?? '') === String(value));
        });

        if (this.sort !== null) {
            rows.sort((left, right) => {
                const a = this.valueFor(left, { key: this.sort });
                const b = this.valueFor(right, { key: this.sort });

                if (a === b) {
                    return 0;
                }

                const result = a === null || a === undefined ? 1 : b === null || b === undefined ? -1 : a > b ? 1 : -1;

                return this.direction === 'desc' ? -result : result;
            });
        }

        return rows;
    },

    get total() {
        return this.mode === 'server' ? Number(this.meta.total ?? 0) : this.visibleRows.length;
    },

    get from() {
        if (this.total === 0) {
            return 0;
        }

        return this.mode === 'server' ? (this.page - 1) * this.perPage + 1 : 1;
    },

    get to() {
        return this.mode === 'server' ? Math.min(this.page * this.perPage, this.total) : this.total;
    },

    get pages() {
        const last = Number(this.meta.last_page ?? 1);
        const start = Math.max(1, this.page - 2);
        const end = Math.min(last, this.page + 2);

        return Array.from({ length: Math.max(0, end - start + 1) }, (_, index) => start + index);
    },

    get activeFilterCount() {
        return Object.values(this.filterValues).filter((value) => value !== '' && value !== null).length;
    },

    onSearch() {
        if (this.mode === 'server') {
            this.page = 1;
            this.load();
        }
    },

    setPage(page) {
        if (this.mode !== 'server' || page < 1 || page > Number(this.meta.last_page ?? 1) || page === this.page) {
            return;
        }

        this.page = page;
        this.load();
    },

    setPerPage(size) {
        const value = Number(size);

        if (!Number.isFinite(value) || value <= 0 || this.perPage === value) {
            return;
        }

        this.perPage = value;
        this.page = 1;

        if (this.mode === 'server') {
            this.load();
        }
    },

    onFilterChange(event) {
        const key = event?.target?.dataset?.filterSelect;

        if (key) {
            this.filterValues[key] = event.target.value ?? '';
        }

        this.page = 1;

        if (this.mode === 'server') {
            this.load();
        }
    },

    setFilter(key, value) {
        if (!key) {
            return;
        }

        this.filterValues[key] = value ?? '';
        this.page = 1;

        if (this.mode === 'server') {
            this.load();
        }
    },

    /**
     * Filter tanggal memakai Preline datepicker, yang memancarkan CustomEvent
     * `change.hs.datepicker` (bukan native `change`) saat user memilih tanggal.
     * Listener dipasang sekali di sini; nilai dibaca dari `input.value`.
     *
     * Query memakai `$el` agar input di panel/modal/strip ikut terikat, bukan
     * hanya yang berada di toolbar.
     */
    setupDateFilters() {
        const inputs = this.$el?.querySelectorAll?.('[data-filter-date]') ?? [];

        inputs.forEach((input) => {
            if (input.dataset.filterDateBound === '1') {
                return;
            }

            input.dataset.filterDateBound = '1';

            const sync = () => {
                const key = input.dataset.filterDate;

                if (!key) {
                    return;
                }

                const value = input.value ?? '';

                // Datepicker bisa memancarkan lebih dari satu event untuk satu
                // pemilihan; abaikan bila nilai tidak berubah agar tidak dobel request.
                if ((this.filterValues[key] ?? '') === value) {
                    return;
                }

                this.setFilter(key, value);
            };

            input.addEventListener('change.hs.datepicker', sync);
            input.addEventListener('change', sync);
            input.addEventListener('input', sync);
        });
    },

    observeActionDropdowns() {
        if (!(this.$el instanceof Element)) {
            return;
        }

        this.actionObserver?.disconnect?.();
        this.actionObserver = new MutationObserver(() => initActionDropdowns(this.$el));
        this.actionObserver.observe(this.$el, { childList: true, subtree: true });
        initActionDropdowns(this.$el);
    },

    setupToolbar() {
        const toolbar = this.$refs.filterControls;

        if (!(toolbar instanceof Element)) {
            return;
        }

        const state = toolbarStateFor(toolbar);

        if (state.observer !== null) {
            return;
        }

        state.items = Array.from(toolbar.children).filter((element) => element.hasAttribute('data-toolbar-item'));
        state.observer = new ResizeObserver(() => this.scheduleToolbarLayout());
        state.observer.observe(toolbar);

        this.layoutToolbar();
    },

    scheduleToolbarLayout() {
        const toolbar = this.$refs.filterControls;

        if (!(toolbar instanceof Element)) {
            return;
        }

        const state = toolbarStateFor(toolbar);

        if (state.frame !== null) {
            return;
        }

        state.frame = requestAnimationFrame(() => {
            state.frame = null;
            this.layoutToolbar();
        });
    },

    layoutToolbar() {
        const toolbar = this.$refs.filterControls;
        const dropdown = this.$refs.filterDropdown;
        const menu = this.$refs.overflowList;
        const end = this.$refs.toolbarEnd;

        if (![toolbar, dropdown, menu, end].every((element) => element instanceof Element)) {
            return;
        }

        const items = toolbarStateFor(toolbar).items;

        items.forEach((item) => {
            const width = item.getBoundingClientRect().width;

            if (item.parentElement === toolbar && width > 0) {
                toolbarItemWidths.set(item, width);
            }
        });

        const style = getComputedStyle(toolbar);
        const available = toolbar.clientWidth - parseFloat(style.paddingLeft) - parseFloat(style.paddingRight);

        let fixedWidth = 0;

        Array.from(toolbar.children).forEach((child) => {
            if (child !== dropdown && !child.hasAttribute('data-toolbar-item') && child !== end && !child.hasAttribute('data-toolbar-spacer')) {
                fixedWidth += child.getBoundingClientRect().width + TOOLBAR_GAP;
            }
        });

        const widths = items.map((item) => (toolbarItemWidths.get(item) ?? 0) + TOOLBAR_GAP);
        const inlineLimit = Math.min(items.length, this.inlineFilters);
        const candidateWidths = widths.slice(0, inlineLimit);
        const totalWidth = candidateWidths.reduce((sum, width) => sum + width, 0);

        let visibleCount = inlineLimit;

        if (inlineLimit < items.length || fixedWidth + totalWidth > available) {
            const budget = available - fixedWidth - TOOLBAR_OVERFLOW_WIDTH - TOOLBAR_GAP;
            let used = 0;

            visibleCount = 0;

            for (const width of candidateWidths) {
                if (used + width > budget) {
                    break;
                }

                used += width;
                visibleCount += 1;
            }
        }

        items.forEach((item, index) => {
            if (index < visibleCount) {
                item.style.width = '';

                if (item.parentElement !== toolbar) {
                    toolbar.insertBefore(item, end);
                }
            }
        });

        for (let index = items.length - 1; index >= visibleCount; index -= 1) {
            const item = items[index];

            item.style.width = '100%';

            if (item.parentElement !== menu) {
                menu.insertBefore(item, menu.firstChild);
            }
        }

        this.overflowCount = items.length - visibleCount;
    },

    clearFilters() {
        this.filterValues = Object.fromEntries(this.filterDefinitions.map((filter) => [filter.key, filter.default ?? '']));
        this.page = 1;

        this.$el
            ?.querySelectorAll('[data-filter-select]')
            .forEach((select) => setSelectValue(select, ''));

        this.$el
            ?.querySelectorAll('[data-filter-date]')
            .forEach((input) => this.clearDateInput(input));

        this.$el
            ?.querySelectorAll('[data-filter-combobox]')
            .forEach((wrapper) => {
                const combobox = wrapper.querySelector('[x-data]') ?? wrapper;
                combobox.dispatchEvent(new CustomEvent('combobox-reset', { bubbles: true }));
            });

        if (this.mode === 'server') {
            this.load();
        }
    },

    /**
     * Kosongkan input filter tanggal: `input.value` saja tidak cukup karena
     * datepicker menyimpan tanggal terpilih di `context.selectedDates` dan
     * akan menampilkan highlight lama saat dibuka kembali.
     */
    clearDateInput(input) {
        input.value = '';

        try {
            const instance = window.$hsDatepickerCollection?.find((entry) => entry?.element?.el === input)?.element;
            const context = instance?.vanillaCalendar?.context;

            if (context && Array.isArray(context.selectedDates)) {
                context.selectedDates = [];
            }
        } catch {
            // Best-effort: highlight kalender yang tersisa tidak memengaruhi query.
        }
    },

    toggleFilterPanel() {
        if (this.filterPanelOpen) {
            this.closeFilterPanel();

            return;
        }

        this.filterPanelOpen = true;

        // Kunci scroll halaman selama drawer terbuka, seperti modal.
        if (this.filterMode === 'overlay') {
            document.body.style.overflow = 'hidden';

            this.$nextTick(() => this.$refs.filterPanel?.focus?.());
        }
    },

    closeFiltersOnOutside(event) {
        if (this.filterMode === 'overlay') {
            const panel = this.$refs.filterPanel;

            if (!this.filterPanelOpen || !(panel instanceof Element)) {
                return;
            }

            // Klik pada tombol toggle ditangani oleh `toggleFilterPanel()`;
            // jangan tutup panel di sini agar tidak langsung terbuka-tutup.
            if (event.target?.closest?.('[data-filter-toggle]')) {
                return;
            }

            // Klik di dalam panel bukan "di luar". Backdrop menutup lewat
            // handler `x-on:click` miliknya sendiri.
            if (panel.contains(event.target) || event.target?.closest?.('[data-hs-select-dropdown], [data-hs-datepicker]')) {
                return;
            }

            this.closeFilterPanel();

            return;
        }

        if (this.filterMode !== 'dropdown') {
            return;
        }

        const dropdown = this.$refs.filterDropdown;
        const target = event.target;

        if (!(dropdown instanceof Element) || !dropdown.classList.contains('open')) {
            return;
        }

        if (dropdown.contains(target) || target?.closest?.('[data-hs-select-dropdown]')) {
            return;
        }

        this.closeFilterPanel();
    },

    closeFilterPanel() {
        if (this.filterMode === 'overlay') {
            this.filterPanelOpen = false;
            document.body.style.overflow = '';

            return;
        }

        if (this.filterMode === 'modal') {
            // Tombol tutup di markup memakai `data-hs-overlay` (deklaratif),
            // jadi jalur ini hanya cadangan untuk Escape.
            window.HSOverlay?.close(`#${this.$el.id}-filter-modal`);

            return;
        }

        if (this.filterMode !== 'dropdown') {
            return;
        }

        const dropdown = this.$refs.filterDropdown;

        if (dropdown instanceof Element) {
            window.HSDropdown?.close(dropdown);
        }
    },

    sortBy(column) {
        if (!column.sortable) {
            return;
        }

        if (this.sort === column.key) {
            this.direction = this.direction === 'asc' ? 'desc' : 'asc';
        } else {
            this.sort = column.key;
            this.direction = 'asc';
        }

        if (this.mode === 'server') {
            this.page = 1;
            this.load();
        }
    },

    get(row, path) {
        return String(path ?? '')
            .split('.')
            .reduce((value, key) => (value === null || value === undefined ? undefined : value[key]), row);
    },

    valueFor(row, column) {
        return this.get(row, column.key);
    },

    numberValue(value) {
        return numberFormatter.format(Number(value ?? 0));
    },

    moneyValue(value) {
        return currencyFormatter.format(Number(value ?? 0));
    },

    mobileTitle(row, card) {
        return readPath(row, card.titleKey) || readPath(row, card.fallbackKey) || '—';
    },

    mobileSubtitle(row, card) {
        const title = String(this.mobileTitle(row, card)).trim();

        return (card.subtitleKeys ?? [])
            .map((key) => String(readPath(row, key) ?? '').trim())
            .filter((value, index, values) => value !== '' && value !== title && values.indexOf(value) === index)
            .join(' · ') || '—';
    },

    mobileQuantity(row, card) {
        const quantity = this.numberValue(readPath(row, card.quantityKey));
        const unit = readPath(row, card.unitKey);

        return unit && unit !== 'N/A' ? `${quantity} ${unit}` : quantity;
    },

    renderCell(row, column) {
        if (column.format === 'actions') {
            return this.renderActions(column);
        }

        const value = this.valueFor(row, column);
        const renderer = renderers[column.format ?? 'text'] ?? renderers.text;

        return renderer(value, column, row);
    },

    renderActions(column) {
        const actions = column.actions ?? [];
        const wrapper = (inner) => `<div class="flex items-center justify-end gap-1">${inner}</div>`;

        if (actions.length === 0) {
            return wrapper('');
        }

        if (actions.length <= 2) {
            return wrapper(
                actions
                    .map((action) => {
                        const classes = actionClasses[action.variant ?? 'secondary'] ?? actionClasses.secondary;
                        const label = escapeHtml(action.label);

                        return `<button type="button" data-table-action="${escapeHtml(action.action)}" title="${label}" aria-label="${label}" class="inline-flex size-8 items-center justify-center rounded-lg transition hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 motion-reduce:transition-none ${classes}">${actionIconSvg(resolveActionIcon(action))}</button>`;
                    })
                    .join(''),
            );
        }

        const moreLabel = escapeHtml(trans('js.table.more_actions'));
        const items = actions
            .map((action) => {
                const classes = actionClasses[action.variant ?? 'secondary'] ?? actionClasses.secondary;
                const label = escapeHtml(action.label);

                return `<button type="button" role="menuitem" data-table-action="${escapeHtml(action.action)}" class="flex w-full items-center gap-2 rounded-md px-2.5 py-1.5 text-left text-xs font-medium transition hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 motion-reduce:transition-none ${classes}">${actionIconSvg(resolveActionIcon(action), 'size-4 shrink-0')}<span>${label}</span></button>`;
            })
            .join('');

        return wrapper(
            `<div class="hs-dropdown relative inline-flex" data-action-dropdown>` +
                `<button type="button" class="hs-dropdown-toggle inline-flex size-8 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 motion-reduce:transition-none" aria-haspopup="menu" aria-expanded="false" aria-label="${moreLabel}" title="${moreLabel}">${actionIconSvg('dots-vertical')}</button>` +
                `<div class="hs-dropdown-menu hs-dropdown-open:opacity-100 z-50 hidden w-44 rounded-xl border border-slate-200 bg-white p-1 opacity-0 shadow-lg transition-[opacity,margin] duration motion-safe:duration-150" role="menu" aria-label="${moreLabel}">${items}</div>` +
                `</div>`,
        );
    },

    handleRowAction(event, row) {
        const button = event.target.closest('[data-table-action]');

        if (button) {
            const action = button.dataset.tableAction;

            if (action === 'delete') {
                this.askDelete(row);

                return;
            }

            this.$dispatch('table-action', { action, row });

            return;
        }

        if (!this.rowClickAction) {
            return;
        }

        if (event.target.closest('a, button, input, label, select, textarea, [role="menuitem"]')) {
            return;
        }

        this.$dispatch('table-action', { action: this.rowClickAction, row });
    },

    handleRowKeydown(event, row) {
        if (!this.rowClickAction || event.target !== event.currentTarget) {
            return;
        }

        event.preventDefault();
        this.$dispatch('table-action', { action: this.rowClickAction, row });
    },

    labelFor(row) {
        const value = this.get(row, this.rowLabel);

        return value === null || value === undefined || value === '' ? `#${row[this.rowKey]}` : String(value);
    },

    askDelete(row) {
        const dialog = this.confirmId ? window.Alpine?.$data(document.getElementById(this.confirmId)) : null;

        if (!dialog?.ask) {
            this.destroy(row).catch((failure) => {
                this.$dispatch('toast', {
                    type: 'error',
                    message: failure?.response?.data?.message ?? trans('js.confirm.delete_failed'),
                });
            });

            return;
        }

        dialog.ask({
            title: trans('js.confirm.delete_title'),
            message: trans('js.confirm.delete_message', { name: this.labelFor(row) }),
            confirmLabel: trans('js.confirm.delete_confirm'),
            task: () => this.destroy(row),
        });
    },

    async destroy(row) {
        const base = String(this.endpoint).replace(/\/+$/, '');
        const { data } = await window.axios.delete(`${base}/${encodeURIComponent(row[this.rowKey])}`);
        const message = data?.data?.message ?? trans('js.confirm.delete_success');

        this.$dispatch('toast', { type: 'success', message });

        if (this.mode === 'server') {
            this.load();

            return;
        }

        this.rows = this.rows.filter((item) => item[this.rowKey] !== row[this.rowKey]);
        this.meta.total = this.rows.length;
    },

    onFormSuccess(detail) {
        if (!detail?.endpoint || !this.sameCollection(detail.endpoint)) {
            return;
        }

        if (this.mode === 'server') {
            this.load();

            return;
        }

        const saved = detail.data ?? {};
        const savedId = saved[this.rowKey];
        const index = this.rows.findIndex((row) => row[this.rowKey] === savedId);

        if (index >= 0) {
            this.rows.splice(index, 1, saved);
        } else if (savedId !== undefined) {
            this.rows.unshift(saved);
        }

        this.meta.total = this.rows.length;
    },

    sameCollection(url) {
        const normalize = (value) => String(value ?? '').split('?')[0].replace(/\/+$/, '');
        const table = normalize(this.endpoint);
        const form = normalize(url);

        return form === table || form.startsWith(`${table}/`);
    },
}));
