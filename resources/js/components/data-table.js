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

Alpine.data('dataTable', (config = {}) => ({
    mode: config.mode ?? 'server',
    endpoint: config.endpoint ?? '',
    mobileCard: config.mobileCard ?? null,
    columns: config.columns ?? [],
    rowKey: config.rowKey ?? 'id',
    rowLabel: config.rowLabel ?? 'name',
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
    loading: true,
    error: '',
    overflowCount: 0,
    inlineFilters: config.inlineFilters ?? 2,

    init() {
        this.$nextTick(() => this.setupToolbar());
        this.load();
    },

    async load() {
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

        this.$refs.filterControls
            ?.querySelectorAll('[data-filter-select]')
            .forEach((select) => setSelectValue(select, ''));

        this.$refs.filterControls
            ?.querySelectorAll('[data-filter-combobox]')
            .forEach((wrapper) => {
                const combobox = wrapper.querySelector('[x-data]') ?? wrapper;
                combobox.dispatchEvent(new CustomEvent('combobox-reset', { bubbles: true }));
            });

        if (this.mode === 'server') {
            this.load();
        }
    },

    closeFiltersOnOutside(event) {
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
        return `<div class="flex items-center justify-end gap-1">${(column.actions ?? [])
            .map((action) => {
                const classes = actionClasses[action.variant ?? 'secondary'] ?? actionClasses.secondary;

                return `<button type="button" data-table-action="${escapeHtml(action.action)}" class="rounded-md px-2 py-1 text-xs font-medium transition ${classes}">${escapeHtml(action.label)}</button>`;
            })
            .join('')}</div>`;
    },

    handleRowAction(event, row) {
        const button = event.target.closest('[data-table-action]');

        if (!button) {
            return;
        }

        const action = button.dataset.tableAction;

        if (action === 'delete') {
            this.askDelete(row);

            return;
        }

        this.$dispatch('table-action', { action, row });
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
