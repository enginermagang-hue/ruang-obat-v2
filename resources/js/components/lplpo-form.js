import Alpine from 'alpinejs';

import { trans } from './i18n';
import { setSelectValue } from './preline-value';

const number = (value) => {
    const parsed = Number(value);

    return Number.isFinite(parsed) ? parsed : 0;
};

/**
 * Form pembuatan LPLPO: fasilitas + periode + faktor stok optimum.
 */
Alpine.data('lplpoForm', (config = {}) => ({
    endpoint: config.endpoint ?? '/api/v1/lplpo-reports',
    baseUrl: config.baseUrl ?? '/lplpo',
    facilities: config.facilities ?? [],

    facilityId: config.facilityId ?? '',
    period: config.period ?? '',
    periodType: 'MONTHLY',
    bufferPct: 20,
    leadTime: 1,
    interval: 1,

    loading: false,
    errors: {},
    message: '',

    init() {
        if (this.facilityId === '' && this.facilities.length === 1) {
            this.facilityId = this.facilities[0].id;
        }

        this.$nextTick(() => this.syncFacility());
    },

    syncFacility() {
        const element = this.$refs.facilitySelect;

        if (element) {
            setSelectValue(element, this.facilityId);
        }
    },

    get periodMonth() {
        return String(this.period).slice(0, 7);
    },

    get canSubmit() {
        return (
            !this.loading &&
            this.facilityId !== '' &&
            /^\d{4}-\d{2}$/.test(this.periodMonth) &&
            number(this.bufferPct) >= 0 &&
            number(this.leadTime) >= 0 &&
            number(this.interval) >= 1
        );
    },

    async submit() {
        if (this.loading) {
            return;
        }

        this.loading = true;
        this.errors = {};
        this.message = '';

        try {
            const { data } = await window.axios.post(this.endpoint, {
                facility_id: this.facilityId,
                period_month: this.periodMonth,
                period_type: this.periodType,
                buffer_pct: number(this.bufferPct),
                lead_time_months: number(this.leadTime),
                distribution_interval_months: number(this.interval),
            });

            const saved = data?.data ?? {};

            this.$dispatch('toast', { type: 'success', message: trans('js.lplpo.created') });

            window.location.assign(`${this.baseUrl}/${saved.id}`);
        } catch (error) {
            const status = error.response?.status;
            const body = error.response?.data ?? {};

            if (status === 422) {
                this.errors = body.errors ?? {};
                this.message = body.message ?? trans('js.lplpo.invalid');
            } else if (status === 403) {
                this.message = body.message ?? trans('js.lplpo.forbidden');
            } else {
                this.message = body.message ?? trans('js.lplpo.failed');
            }

            this.$dispatch('toast', { type: 'error', message: this.message });
        } finally {
            this.loading = false;
        }
    },
}));
