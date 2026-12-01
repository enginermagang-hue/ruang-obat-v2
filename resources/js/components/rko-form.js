import Alpine from 'alpinejs';

import { trans } from './i18n';
import { setSelectValue } from './preline-value';

const number = (value) => {
    const parsed = Number(value);

    return Number.isFinite(parsed) ? parsed : 0;
};

/**
 * Form RKO: mode otomatis (server) atau manual (baris dihitung dari faktor).
 */
Alpine.data('rkoForm', (config = {}) => ({
    endpoint: config.endpoint ?? '/api/v1/rkos',
    baseUrl: config.baseUrl ?? '/rko',
    facilities: config.facilities ?? [],
    year: config.year ?? new Date().getFullYear(),

    facilityId: config.facilityId ?? '',
    mode: 'auto',
    bufferPct: 20,
    leadTime: 1,
    interval: 1,
    items: [],

    loading: false,
    errors: {},
    message: '',

    init() {
        if (this.facilityId === '' && this.facilities.length === 1) {
            this.facilityId = this.facilities[0].id;
        }

        this.$nextTick(() => this.syncFacility());

        ['bufferPct', 'leadTime', 'interval'].forEach((key) => {
            this.$watch(key, () => this.computeNeeds());
        });
    },

    syncFacility() {
        const element = this.$refs.facilitySelect;

        if (element) {
            setSelectValue(element, this.facilityId);
        }
    },

    get manual() {
        return this.mode === 'manual';
    },

    get totalNeed() {
        return this.items.reduce((total, item) => total + number(item.need_base), 0);
    },

    get canSubmit() {
        if (
            this.loading ||
            this.facilityId === '' ||
            Number(this.year) < 2000 ||
            number(this.bufferPct) < 0 ||
            number(this.leadTime) < 0 ||
            number(this.interval) < 1
        ) {
            return false;
        }

        if (!this.manual) {
            return true;
        }

        const rows = this.items.filter((item) => item.drug_id !== undefined && item.drug_id !== '');

        return rows.length > 0 && rows.every((item) => number(item.stock_end_base) >= 0);
    },

    computeNeeds() {
        const interval = Math.max(1, number(this.interval));
        const lead = Math.max(0, number(this.leadTime));
        const buffer = Math.max(0, number(this.bufferPct));

        this.items.forEach((item) => {
            const avg = Math.max(0, number(item.avg_usage_12m));
            const stock = Math.max(0, number(item.stock_end_base));
            const b = avg * interval;
            const c = b * (buffer / 100);
            const d = avg * lead;

            item.need_base = Math.max(0, Math.round((b + c + d - stock) * 10000) / 10000);
        });
    },

    onItemsChanged(event) {
        this.items = event.detail?.rows ?? [];
        this.computeNeeds();
    },

    async submit() {
        if (!this.canSubmit) {
            this.message = trans('js.rko.invalid');

            return;
        }

        this.loading = true;
        this.errors = {};
        this.message = '';

        const payload = {
            facility_id: this.facilityId,
            year: Number(this.year),
            buffer_pct: number(this.bufferPct),
            lead_time_months: number(this.leadTime),
            distribution_interval_months: number(this.interval),
        };

        if (this.manual) {
            this.computeNeeds();

            payload.lines = this.items
                .filter((item) => item.drug_id !== undefined && item.drug_id !== '')
                .map((item) => ({
                    drug_id: item.drug_id,
                    avg_usage_12m: number(item.avg_usage_12m),
                    stock_end_base: number(item.stock_end_base),
                    need_base: number(item.need_base),
                    justification: String(item.justification ?? '').trim() || null,
                }));
        }

        try {
            const { data } = await window.axios.post(this.endpoint, payload);
            const saved = data?.data ?? {};

            this.$dispatch('toast', { type: 'success', message: trans('js.rko.created') });

            window.location.assign(`${this.baseUrl}/${saved.id}`);
        } catch (error) {
            const status = error.response?.status;
            const body = error.response?.data ?? {};

            if (status === 422) {
                this.errors = body.errors ?? {};
                this.message = body.message ?? trans('js.rko.invalid');
            } else if (status === 403) {
                this.message = body.message ?? trans('js.rko.forbidden');
            } else {
                this.message = body.message ?? trans('js.rko.failed');
            }

            this.$dispatch('toast', { type: 'error', message: this.message });
        } finally {
            this.loading = false;
        }
    },
}));
