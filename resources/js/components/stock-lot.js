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
const dateFormatter = new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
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
 * Halaman detail lot: ambil data dari API lalu tampilkan riwayat ledger.
 */
Alpine.data('stockLotDetail', (id) => ({
    id,
    lot: null,
    ledger: [],
    loading: true,
    error: '',

    init() {
        this.load();
    },

    async load() {
        this.loading = true;
        this.error = '';

        try {
            const { data } = await window.axios.get(`/api/v1/stock-lots/${this.id}`);

            this.lot = data?.data?.lot ?? null;
            this.ledger = data?.data?.ledger ?? [];
        } catch (error) {
            const status = error.response?.status;

            this.error =
                status === 403
                    ? trans('js.stock_lot.no_access')
                    : status === 404
                      ? trans('js.stock_lot.not_found')
                      : (error.response?.data?.message ?? trans('js.stock_lot.load_failed'));
        } finally {
            this.loading = false;
        }
    },

    qty(value) {
        return qtyFormatter.format(Number(value ?? 0));
    },

    money(value) {
        return value === null || value === undefined ? '—' : moneyFormatter.format(Number(value));
    },

    date(value) {
        return value ? dateFormatter.format(new Date(value)) : '—';
    },

    dateTime(value) {
        return value ? dateTimeFormatter.format(new Date(value)) : '—';
    },

    stateLabel(value) {
        return enumLabels.lot_state?.[value] ?? value ?? '—';
    },

    docLabel(value) {
        return enumLabels.ledger_doc_type?.[value] ?? value ?? '—';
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
