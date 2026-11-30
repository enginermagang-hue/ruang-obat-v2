import Alpine from 'alpinejs';

let uid = 0;

const number = (value) => {
    const parsed = Number(value);

    return Number.isFinite(parsed) ? parsed : 0;
};

const moneyFormatter = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});
const qtyFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 4 });

/**
 * Editor baris dinamis untuk form dokumen (PO, penerimaan, RKO).
 *
 * Sengaja memakai kontrol native: plugin Preline hanya menginisialisasi DOM
 * sekali saat load dan tidak menjangkau node hasil `x-for`. Token Tailwind
 * disamakan dengan `x-inputs.*` agar tampilan tetap konsisten.
 */
Alpine.data('lineItems', (config = {}) => ({
    columns: config.columns ?? [],
    rows: (config.initial ?? []).map((row) => ({ ...row, __key: ++uid })),
    errorPrefix: config.errorPrefix ?? 'items',
    minRows: config.minRows ?? 1,
    asyncCache: {},

    init() {
        while (this.rows.length < this.minRows) {
            this.rows.push(this.blankRow());
        }

        this.rows.forEach((row) => {
            this.columns
                .filter((column) => column.type === 'async-select' && this.dependencyValue(column, row) !== '')
                .forEach((column) => this.loadAsync(column, row));
        });
    },

    blankRow() {
        const row = { __key: ++uid };

        this.columns.forEach((column) => {
            if (column.type === 'computed') {
                return;
            }

            row[column.key] = column.default ?? (column.type === 'number' ? 0 : '');
        });

        return row;
    },

    addRow() {
        this.rows.push(this.blankRow());
        this.changed();
    },

    removeRow(index) {
        this.rows.splice(index, 1);

        while (this.rows.length < this.minRows) {
            this.rows.push(this.blankRow());
        }

        this.changed();
    },

    dependencyValue(column, row) {
        if (!column.dependsOn) {
            return '';
        }

        return String(row[column.dependsOn] ?? '');
    },

    optionsFor(column, row) {
        if (column.type === 'select') {
            return column.options ?? [];
        }

        const dependency = this.dependencyValue(column, row);

        return this.asyncCache[`${column.key}:${dependency}`] ?? [];
    },

    async loadAsync(column, row) {
        const dependency = this.dependencyValue(column, row);
        const cacheKey = `${column.key}:${dependency}`;

        if (dependency === '' || this.asyncCache[cacheKey] !== undefined) {
            return;
        }

        this.asyncCache[cacheKey] = [];

        const url = String(column.endpoint ?? '').replace(':value', encodeURIComponent(dependency));

        try {
            const { data } = await window.axios.get(url, { params: { per_page: 100 } });
            const rows = data?.data ?? [];

            this.asyncCache[cacheKey] = rows.map((item) => {
                const label = String(item[column.optionLabel ?? 'name'] ?? '');
                const suffix = column.optionSuffix ? ` (×${item[column.optionSuffix]})` : '';

                return {
                    value: item[column.valueKey ?? 'id'],
                    label: `${label}${suffix}`,
                };
            });
        } catch {
            this.asyncCache[cacheKey] = [];
        }
    },

    onChange(column, row) {
        this.columns
            .filter((candidate) => candidate.dependsOn === column.key)
            .forEach((dependent) => {
                row[dependent.key] = '';

                if (dependent.type === 'async-select') {
                    this.loadAsync(dependent, row);
                }
            });

        this.changed();
    },

    computedValue(column, row) {
        if (column.type !== 'computed' || !Array.isArray(column.product)) {
            return 0;
        }

        return column.product.reduce((total, key) => total * number(row[key]), 1);
    },

    display(column, row) {
        const value = column.type === 'computed' ? this.computedValue(column, row) : row[column.key];

        if (column.format === 'money') {
            return moneyFormatter.format(number(value));
        }

        if (column.format === 'qty') {
            return qtyFormatter.format(number(value));
        }

        return String(value ?? '');
    },

    get total() {
        return this.columns
            .filter((column) => column.type === 'computed' && column.total)
            .reduce(
                (sum, column) =>
                    sum + this.rows.reduce((rowSum, row) => rowSum + this.computedValue(column, row), 0),
                0,
            );
    },

    changed() {
        this.$dispatch('line-items-change', { rows: this.rows, total: this.total });
    },

    errorKey(column, index) {
        return `${this.errorPrefix}.${index}.${column.key}`;
    },

    hasError(column, index) {
        return Boolean(this.$root?.errors?.[this.errorKey(column, index)]);
    },

    errorFor(column, index) {
        return this.$root?.errors?.[this.errorKey(column, index)]?.[0] ?? '';
    },

    formatMoney(value) {
        return moneyFormatter.format(number(value));
    },
}));
