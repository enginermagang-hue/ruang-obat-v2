import Alpine from 'alpinejs';

import { trans } from './i18n';

const enumLabels = (() => {
    try {
        const node = document.getElementById('enum-labels');

        return node ? JSON.parse(node.textContent) : {};
    } catch {
        return {};
    }
})();

const qtyFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 4 });
const moneyFormatter = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});
const dateTimeFormatter = new Intl.DateTimeFormat('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
});

const daysUntil = (value) => {
    if (!value) {
        return 0;
    }

    const target = new Date(value);
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    target.setHours(0, 0, 0, 0);

    return Math.round((target.getTime() - today.getTime()) / 86400000);
};

/**
 * Halaman detail stok per obat: ringkasan saldo + daftar batch penyusunnya.
 */
Alpine.data('stockDrugDetail', (id) => ({
    id,
    drug: null,
    totals: null,
    lots: [],
    query: '',
    facilityId: '',
    page: 1,
    perPage: '10',
    loading: true,
    error: '',

    init() {
        this.$watch('query', () => {
            this.page = 1;
        });
        this.$watch('facilityId', () => {
            this.page = 1;
        });
        this.$watch('perPage', () => {
            this.page = 1;
        });

        this.load();
    },

    async load() {
        this.loading = true;
        this.error = '';

        try {
            const { data } = await window.axios.get(`/api/v1/stock-summary/${this.id}`);

            this.drug = data?.data?.drug ?? null;
            this.totals = data?.data?.totals ?? null;
            this.lots = data?.data?.lots ?? [];
        } catch (error) {
            const status = error.response?.status;

            this.error =
                status === 403
                    ? trans('js.stock_drug.no_access')
                    : status === 404
                      ? trans('js.stock_drug.not_found')
                      : (error.response?.data?.message ?? trans('js.stock_drug.load_failed'));
        } finally {
            this.loading = false;
        }
    },

    get subtitle() {
        return [this.drug?.strength, this.drug?.dosage_form, this.drug?.ucum_unit].filter(Boolean).join(' · ') || '—';
    },

    get filteredLots() {
        const term = this.query.trim().toLowerCase();
        const facility = String(this.facilityId ?? '');

        return this.lots.filter((lot) => {
            if (facility !== '' && String(lot.facility?.id ?? '') !== facility) {
                return false;
            }

            if (term === '') {
                return true;
            }

            return [lot.batch_no, lot.facility?.name, lot.fund_source?.name, lot.state]
                .some((value) => String(value ?? '').toLowerCase().includes(term));
        });
    },

    get perPageSize() {
        return Math.max(1, Number(this.perPage) || 10);
    },

    get total() {
        return this.filteredLots.length;
    },

    get lastPage() {
        return Math.max(1, Math.ceil(this.total / this.perPageSize));
    },

    get pagedLots() {
        const start = (this.page - 1) * this.perPageSize;

        return this.filteredLots.slice(start, start + this.perPageSize);
    },

    get from() {
        return this.total === 0 ? 0 : (this.page - 1) * this.perPageSize + 1;
    },

    get to() {
        return Math.min(this.page * this.perPageSize, this.total);
    },

    get pages() {
        const start = Math.max(1, this.page - 2);
        const end = Math.min(this.lastPage, this.page + 2);

        return Array.from({ length: Math.max(0, end - start + 1) }, (_, index) => start + index);
    },

    setPage(page) {
        const target = Math.max(1, Math.min(Number(page), this.lastPage));

        if (target !== this.page) {
            this.page = target;
        }
    },

    setPerPage(size) {
        this.perPage = String(size);
    },

    qty(value) {
        return qtyFormatter.format(Number(value ?? 0));
    },

    money(value) {
        return value === null || value === undefined ? '—' : moneyFormatter.format(Number(value));
    },

    dateTime(value) {
        return value ? dateTimeFormatter.format(new Date(value)) : '—';
    },

    stateLabel(value) {
        return enumLabels.lot_state?.[value] ?? value ?? '—';
    },

    edLabel(value) {
        if (!value) {
            return trans('js.table.ed_unknown');
        }

        const days = daysUntil(value);

        if (days < 0) {
            return trans('js.table.expired');
        }

        return trans('js.table.months', { count: Math.floor(days / 30) });
    },

    edTone(value) {
        const days = daysUntil(value);

        if (days < 0 || days < 183) {
            return 'bg-red-50 text-red-700 ring-red-600/15';
        }

        if (days <= 366) {
            return 'bg-amber-50 text-amber-800 ring-amber-600/15';
        }

        return 'bg-emerald-50 text-emerald-700 ring-emerald-600/15';
    },

    stateTone(value) {
        if (value === 'AVAILABLE') {
            return 'bg-emerald-50 text-emerald-700 ring-emerald-600/15';
        }

        if (value === 'QUARANTINE') {
            return 'bg-red-50 text-red-700 ring-red-600/15';
        }

        return 'bg-amber-50 text-amber-800 ring-amber-600/15';
    },
}));
