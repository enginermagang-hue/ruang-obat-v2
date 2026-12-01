import Alpine from 'alpinejs';

import { trans } from './i18n';
import { setSelectValue } from './preline-value';

const number = (value) => {
    const parsed = Number(value);

    return Number.isFinite(parsed) ? parsed : 0;
};

/**
 * Form permintaan ke induk: header dokumen + baris item lewat `x-line-items`.
 * Hanya sumber dana VIA_IFK yang ditawarkan; induk mengikuti struktur fasilitas.
 */
Alpine.data('requestForm', (config = {}) => ({
    endpoint: config.endpoint ?? '/api/v1/stock-requests',
    method: String(config.method ?? 'post').toLowerCase(),
    baseUrl: config.baseUrl ?? '/permintaan',
    mode: config.mode ?? 'create',

    facilities: config.facilities ?? [],
    fundSources: config.fundSources ?? [],

    facilityId: config.initial?.facility_id ?? '',
    fundSourceId: config.initial?.fund_source_id ?? '',
    requestType: config.initial?.request_type ?? 'ROUTINE',
    period: config.initial?.period ?? config.today ?? '',
    items: config.initial?.items ?? [],

    loading: false,
    errors: {},
    message: '',

    init() {
        if (this.facilityId === '' && this.facilities.length === 1) {
            this.facilityId = this.facilities[0].id;
        }

        this.$nextTick(() => this.syncPrelineSelects());
    },

    syncPrelineSelects() {
        [
            ['facilitySelect', this.facilityId],
            ['fundSourceSelect', this.fundSourceId],
            ['requestTypeSelect', this.requestType],
        ].forEach(([ref, value]) => {
            const element = this.$refs[ref];

            if (element) {
                setSelectValue(element, value);
            }
        });
    },

    get selectedFacility() {
        return this.facilities.find((facility) => Number(facility.id) === Number(this.facilityId)) ?? null;
    },

    get parentLabel() {
        return this.selectedFacility?.parent_label ?? '';
    },

    get canSubmit() {
        return (
            !this.loading &&
            this.facilityId !== '' &&
            this.fundSourceId !== '' &&
            /^\d{4}-\d{2}-\d{2}$/.test(String(this.period)) &&
            this.items.length > 0 &&
            this.items.every((item) => item.drug_id !== undefined && item.drug_id !== '' && number(item.qty_requested_base) > 0)
        );
    },

    onItemsChanged(event) {
        this.items = event.detail?.rows ?? [];
    },

    async submit() {
        if (this.loading) {
            return;
        }

        this.loading = true;
        this.errors = {};
        this.message = '';

        const payload = {
            facility_id: this.facilityId,
            parent_facility_id: this.selectedFacility?.parent_id ?? null,
            request_type: this.requestType,
            fund_source_id: this.fundSourceId,
            period: this.period,
            items: this.items.map((item) => ({
                drug_id: item.drug_id,
                qty_requested_base: number(item.qty_requested_base),
                notes: String(item.notes ?? '').trim() || null,
            })),
        };

        try {
            const { data } = await window.axios({
                method: this.method,
                url: this.endpoint,
                data: payload,
            });

            const saved = data?.data ?? {};

            this.$dispatch('toast', {
                type: 'success',
                message: this.mode === 'edit' ? trans('js.request.updated') : trans('js.request.created'),
            });

            window.location.assign(`${this.baseUrl}/${saved.id}`);
        } catch (error) {
            const status = error.response?.status;
            const body = error.response?.data ?? {};

            if (status === 422) {
                this.errors = body.errors ?? {};
                this.message = body.message ?? trans('js.request.invalid');
            } else if (status === 403) {
                this.message = body.message ?? trans('js.request.forbidden');
            } else {
                this.message = body.message ?? trans('js.request.failed');
            }

            this.$dispatch('toast', { type: 'error', message: this.message });
        } finally {
            this.loading = false;
        }
    },
}));
