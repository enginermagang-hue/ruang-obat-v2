import Alpine from 'alpinejs';

import { trans } from './i18n';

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
 * Kolom `select`/`async-select` memakai Preline Advanced Select lewat
 * `x-preline:select` (opsi dikelola `addOption()`/`removeOption()`), karena
 * opsinya berubah per baris dan tidak bisa dirender lewat `x-for` di dalam
 * `<select>`. Kolom `number` memakai `x-inputs.number` (Preline Input Number,
 * integer), kolom `currency` memakai `x-inputs.rupiah`, sedangkan
 * `text`/`date`/`month`/`computed` tetap kontrol native.
 *
 * Properti `sync` pada kolom pilihan menyalin atribut opsi terpilih ke kolom
 * baris lain (mis. `qty_in_base` kemasan) agar kolom `computed` bisa memakai
 * faktor kemasan tanpa kolom input tambahan.
 */
Alpine.data('lineItems', (config = {}) => ({
    instanceId: ++uid,
    columns: config.columns ?? [],
    rows: (config.initial ?? []).map((row) => ({ ...row, __key: ++uid })),
    errorPrefix: config.errorPrefix ?? 'items',
    minRows: config.minRows ?? 1,
    asyncCache: {},
    prelineSelect: config.prelineSelect ?? {},
    formErrors: {},

    init() {
        while (this.rows.length < this.minRows) {
            this.rows.push(this.blankRow());
        }

        this.rows.forEach((row) => {
            this.columns
                .filter((column) => column.type === 'async-select' && this.dependencyValue(column, row) !== '')
                .forEach((column) => {
                    this.loadAsync(column, row).then(() => this.syncFromOption(column, row));
                });
        });
    },

    blankRow() {
        const row = { __key: ++uid };

        this.columns.forEach((column) => {
            if (column.type === 'computed') {
                return;
            }

            const numeric = column.type === 'number' || column.type === 'currency';

            row[column.key] = column.default ?? (numeric ? 0 : '');

            // Nilai turunan (mis. `qty_in_base` kemasan) butuh default agar
            // kolom computed tetap masuk akal saat opsi belum dipilih.
            Object.entries(column.syncDefaults ?? {}).forEach(([key, value]) => {
                if (row[key] === undefined) {
                    row[key] = value;
                }
            });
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

    /**
     * Mengganti seluruh baris (mis. prefill dari dokumen referensi).
     */
    setRows(rows) {
        this.rows = (rows ?? []).map((row) => ({ ...row, __key: ++uid }));

        while (this.rows.length < this.minRows) {
            this.rows.push(this.blankRow());
        }

        this.rows.forEach((row) => {
            this.columns
                .filter((column) => column.type === 'async-select' && this.dependencyValue(column, row) !== '')
                .forEach((column) => {
                    this.loadAsync(column, row).then(() => this.syncFromOption(column, row));
                });
        });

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

    selectConfig(column) {
        const staticOptions = column.type === 'select' ? (column.options ?? []) : [];

        return {
            ...this.prelineSelect,
            placeholder: column.placeholder ?? trans('js.choose_placeholder'),
            hasSearch: column.search ?? staticOptions.length >= 10,
        };
    },

    numberConfig(column) {
        const step = Math.max(1, Math.trunc(Number(column.step ?? 1)));

        return {
            min: Math.trunc(Number(column.min ?? 0)),
            max: column.max === null || column.max === undefined ? null : Math.trunc(Number(column.max)),
            step,
        };
    },

    setNumber(row, column, value) {
        const parsed = Number(value);

        row[column.key] = Number.isFinite(parsed) ? Math.trunc(parsed) : 0;
        this.changed();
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
                    raw: item,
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

                Object.entries(dependent.syncDefaults ?? {}).forEach(([key, value]) => {
                    row[key] = value;
                });

                if (dependent.type === 'async-select') {
                    this.loadAsync(dependent, row);
                }
            });

        this.syncFromOption(column, row);
        this.changed();
    },

    /**
     * Menyalin atribut opsi terpilih ke kolom baris lain.
     * Dipakai ketika nilai turunan tidak bisa dihitung dari dua kolom saja,
     * mis. `qty_in_base` mengikuti kemasan yang dipilih.
     */
    syncFromOption(column, row) {
        const mapping = column.sync ?? null;

        if (mapping === null || typeof mapping !== 'object') {
            return;
        }

        const selected = String(row[column.key] ?? '');
        const option = this.optionsFor(column, row).find(
            (candidate) => String(candidate.value) === selected,
        );
        const record = option?.raw ?? null;

        Object.entries(mapping).forEach(([rowKey, optionKey]) => {
            row[rowKey] = record === null
                ? (column.syncDefaults?.[rowKey] ?? '')
                : (record[optionKey] ?? column.syncDefaults?.[rowKey] ?? '');
        });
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

    // `formErrors` diisi dari scope induk lewat `x-effect` di root komponen:
    // error validasi tiba lewat Axios dan diganti objeknya oleh form induk.
    syncErrors(value) {
        this.formErrors = value && typeof value === 'object' ? value : {};
    },

    fieldId(column, row) {
        return `${this.errorPrefix}-${this.instanceId}-row-${row.__key}-${column.key}`;
    },

    errorId(column, row) {
        return `${this.fieldId(column, row)}-error`;
    },

    hasError(column, index) {
        return Boolean(this.formErrors[this.errorKey(column, index)]);
    },

    errorFor(column, index) {
        return this.formErrors[this.errorKey(column, index)]?.[0] ?? '';
    },

    formatMoney(value) {
        return moneyFormatter.format(number(value));
    },
}));
