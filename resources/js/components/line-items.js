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
 *
 * Kolom `lot` (SBBK/distribusi) mengambil batch tersedia dari `/api/v1/stock-lots`
 * memakai konteks form (`setContext`), menyediakan opsi kosong = FEFO otomatis,
 * dan menyinkronkan `expired_date`/`unit_cost` dari batch terpilih. Kolom
 * `showWhen` menyembunyikan input turunan (mis. alasan override) sampai batch
 * eksplisit dipilih.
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
    // Konteks form induk untuk kolom `lot` (mis. fasilitas asal & sumber dana).
    context: {},

    init() {
        while (this.rows.length < this.minRows) {
            this.rows.push(this.blankRow());
        }

        this.reloadDependentColumns();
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

        this.reloadDependentColumns();
        this.changed();
    },

    /**
     * Mengubah konteks kolom `lot` (fasilitas asal, sumber dana).
     * Cache opsi dibuang agar batch yang ditampilkan sesuai konteks baru.
     */
    setContext(context = {}) {
        this.context = { ...this.context, ...context };

        Object.keys(this.asyncCache).forEach((key) => {
            if (this.columns.some((column) => column.type === 'lot' && key.startsWith(`${column.key}:`))) {
                delete this.asyncCache[key];
            }
        });

        this.reloadDependentColumns();
    },

    reloadDependentColumns() {
        this.rows.forEach((row) => {
            this.columns
                .filter((column) => this.isAsyncColumn(column) && this.dependencyValue(column, row) !== '')
                .forEach((column) => {
                    this.loadAsync(column, row).then(() => this.syncFromOption(column, row));
                });
        });
    },

    isAsyncColumn(column) {
        return column.type === 'async-select' || column.type === 'lot';
    },

    dependencyValue(column, row) {
        if (!column.dependsOn) {
            return '';
        }

        return String(row[column.dependsOn] ?? '');
    },

    contextSignature() {
        return JSON.stringify(this.context ?? {});
    },

    cacheKey(column, row) {
        return `${column.key}:${this.dependencyValue(column, row)}:${this.contextSignature()}`;
    },

    optionsFor(column, row) {
        if (column.type === 'select') {
            return column.options ?? [];
        }

        const options = this.asyncCache[this.cacheKey(column, row)] ?? [];

        if (column.type !== 'lot') {
            return options;
        }

        // Form yang mewajibkan lot (mis. pemakaian/opname) langsung memilih
        // batch FEFO pertama; distribusi tetap menyediakan opsi "otomatis".
        if (column.autoSelect) {
            return options;
        }

        return [{ value: '', label: trans('js.sbbk.fefo_auto'), raw: null }, ...options];
    },

    selectConfig(column) {
        const staticOptions = column.type === 'select' ? (column.options ?? []) : [];
        const searchDefault = column.type === 'lot' ? true : staticOptions.length >= 10;

        return {
            ...this.prelineSelect,
            placeholder: column.placeholder ?? trans('js.choose_placeholder'),
            hasSearch: column.search ?? searchDefault,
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

    setFile(row, column, event) {
        const file = event?.target?.files?.[0] ?? '';

        row[column.key] = file;
        this.changed();
    },

    async loadAsync(column, row) {
        const dependency = this.dependencyValue(column, row);
        const cacheKey = this.cacheKey(column, row);

        if (dependency === '' || this.asyncCache[cacheKey] !== undefined) {
            return;
        }

        // Batch hanya bermakna setelah fasilitas asal dipilih.
        if (column.type === 'lot' && !this.context.facility_id) {
            return;
        }

        this.asyncCache[cacheKey] = [];

        if (column.type === 'lot') {
            const params = {
                per_page: 100,
                drug_id: dependency,
                state: column.state ?? 'AVAILABLE',
                has_stock: 1,
                sort: 'expired_date',
                direction: 'asc',
            };

            if (this.context.facility_id) {
                params.facility_id = this.context.facility_id;
            }

            if (this.context.fund_source_id) {
                params.fund_source_id = this.context.fund_source_id;
            }

            try {
                const { data } = await window.axios.get(column.endpoint ?? '/api/v1/stock-lots', { params });
                const rows = data?.data ?? [];

                this.asyncCache[cacheKey] = rows.map((lot) => ({
                    value: String(lot.batch_no ?? ''),
                    label: `${lot.batch_no ?? '—'} · ${lot.expired_date ?? '—'} · ${qtyFormatter.format(number(lot.qty_on_hand_base))}`,
                    raw: lot,
                }));

                if (column.autoSelect && this.asyncCache[cacheKey].length > 0 && String(row[column.key] ?? '') === '') {
                    row[column.key] = this.asyncCache[cacheKey][0].value;
                }
            } catch {
                this.asyncCache[cacheKey] = [];
            }

            return;
        }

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

                if (this.isAsyncColumn(dependent)) {
                    this.loadAsync(dependent, row).then(() => this.syncFromOption(dependent, row));
                }
            });

        this.syncFromOption(column, row);

        // Kembali ke FEFO otomatis: alasan override tidak relevan lagi.
        if (column.type === 'lot' && String(row[column.key] ?? '') === '') {
            (column.clearOnEmpty ?? []).forEach((key) => {
                row[key] = '';
            });
        }

        this.changed();
    },

    /**
     * Kolom opsional (mis. alasan override batch) hanya tampil saat syaratnya terpenuhi.
     */
    isVisible(column, row) {
        const rule = column.showWhen;

        if (!rule) {
            return true;
        }

        if (rule.notEmpty) {
            return String(row[rule.notEmpty] ?? '') !== '';
        }

        return true;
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
        if (column.type !== 'computed') {
            return 0;
        }

        if (Array.isArray(column.difference) && column.difference.length === 2) {
            return number(row[column.difference[0]]) - number(row[column.difference[1]]);
        }

        if (!Array.isArray(column.product)) {
            return 0;
        }

        return column.product.reduce((total, key) => total * number(row[key]), 1);
    },

    display(column, row) {
        const value = column.type === 'computed' ? this.computedValue(column, row) : row[column.key];

        if (column.format === 'money') {
            return moneyFormatter.format(number(value));
        }

        if (column.format === 'signed_qty') {
            const numeric = number(value);

            return `${numeric > 0 ? '+' : ''}${qtyFormatter.format(numeric)}`;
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
