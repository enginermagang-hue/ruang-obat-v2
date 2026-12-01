import Alpine from 'alpinejs';

import { trans } from './i18n';
import { setSelectValue } from './preline-value';

const number = (value) => {
    const parsed = Number(value);

    return Number.isFinite(parsed) ? parsed : 0;
};

/**
 * Form penerbitan SBBK.
 *
 * Baris item dikelola `x-line-items`; kolom `lot` mengambil batch tersedia
 * dari `/api/v1/stock-lots` memakai konteks fasilitas asal + sumber dana.
 * Batch kosong berarti FEFO otomatis (service memilih lot).
 */
Alpine.data('distributionForm', (config = {}) => ({
    endpoint: config.endpoint ?? '/api/v1/distributions',
    baseUrl: config.baseUrl ?? '/distribusi',

    fromFacilities: config.fromFacilities ?? [],
    destinations: config.destinations ?? {},
    fundSources: config.fundSources ?? [],
    requests: config.requests ?? [],

    fromFacilityId: config.fromFacilityId ?? '',
    toFacilityId: '',
    requestId: '',
    fundSourceId: '',
    items: [],

    loading: false,
    errors: {},
    message: '',

    init() {
        if (this.fromFacilityId === '' && this.fromFacilities.length === 1) {
            this.fromFacilityId = this.fromFacilities[0].id;
        }

        this.$nextTick(() => {
            this.syncPrelineSelects();
            this.pushContext();
        });

        this.$watch('fromFacilityId', () => {
            const stillValid = this.destinationOptions.some(
                (option) => String(option.value) === String(this.toFacilityId),
            );

            if (!stillValid) {
                this.toFacilityId = '';
            }

            this.$nextTick(() => this.syncPrelineSelects());
            this.pushContext();
        });

        this.$watch('fundSourceId', (value, previous) => {
            if (previous !== undefined && value !== previous) {
                this.resetLots();
            }

            this.pushContext();
        });
    },

    syncPrelineSelects() {
        [
            ['fromFacilitySelect', this.fromFacilityId],
            ['toFacilitySelect', this.toFacilityId],
            ['fundSourceSelect', this.fundSourceId],
            ['requestSelect', this.requestId],
        ].forEach(([ref, value]) => {
            const element = this.$refs[ref];

            if (element) {
                setSelectValue(element, value);
            }
        });
    },

    get selectedRequest() {
        return this.requests.find((request) => Number(request.id) === Number(this.requestId)) ?? null;
    },

    get destinationOptions() {
        const key = String(this.fromFacilityId);

        return this.destinations[key] ?? [];
    },

    get canSubmit() {
        return (
            !this.loading &&
            this.fromFacilityId !== '' &&
            this.toFacilityId !== '' &&
            this.fundSourceId !== '' &&
            this.items.length > 0 &&
            this.items.every((item) => {
                if (item.drug_id === undefined || item.drug_id === '' || number(item.qty_issued_base) <= 0) {
                    return false;
                }

                const batch = String(item.batch_no ?? '').trim();

                if (batch === '') {
                    return true;
                }

                return String(item.expired_date ?? '').trim() !== '' && String(item.reason ?? '').trim() !== '';
            })
        );
    },

    get totalQty() {
        return this.items.reduce((total, item) => total + number(item.qty_issued_base), 0);
    },

    lineItemsComponent() {
        const element = this.$refs.lineItems;

        return element ? Alpine.$data(element) : null;
    },

    applyRequest() {
        const selected = this.selectedRequest;

        if (selected === null) {
            return;
        }

        this.fromFacilityId = selected.from_facility_id;
        this.toFacilityId = selected.to_facility_id;
        this.fundSourceId = selected.fund_source_id;
        this.$nextTick(() => this.syncPrelineSelects());

        const component = this.lineItemsComponent();

        if (component === null) {
            return;
        }

        this.pushContext();

        component.setRows(
            selected.items.map((item) => ({
                drug_id: item.drug_id,
                batch_no: '',
                expired_date: '',
                qty_issued_base: Math.max(1, Math.round(number(item.qty_approved_base || item.qty_requested_base))),
                reason: '',
            })),
        );
    },

    pushContext() {
        const component = this.lineItemsComponent();

        if (component !== null) {
            component.setContext({
                facility_id: this.fromFacilityId,
                fund_source_id: this.fundSourceId,
            });
        }
    },

    resetLots() {
        const component = this.lineItemsComponent();

        if (component === null) {
            return;
        }

        component.rows.forEach((row) => {
            row.batch_no = '';
            row.expired_date = '';
            row.reason = '';
        });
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
            from_facility_id: this.fromFacilityId,
            to_facility_id: this.toFacilityId,
            request_id: this.requestId === '' ? null : this.requestId,
            fund_source_id: this.fundSourceId,
            items: this.items.map((item) => {
                const batch = String(item.batch_no ?? '').trim();
                const line = {
                    drug_id: item.drug_id,
                    fund_source_id: this.fundSourceId,
                    qty_issued_base: number(item.qty_issued_base),
                };

                if (batch !== '') {
                    line.batch_no = batch;
                    line.expired_date = item.expired_date;
                    line.reason = String(item.reason ?? '').trim();
                }

                return line;
            }),
        };

        try {
            const { data } = await window.axios.post(this.endpoint, payload);
            const saved = data?.data ?? {};

            this.$dispatch('toast', { type: 'success', message: trans('js.sbbk.created') });

            window.location.assign(`${this.baseUrl}/${saved.id}`);
        } catch (error) {
            const status = error.response?.status;
            const body = error.response?.data ?? {};

            if (status === 422) {
                this.errors = body.errors ?? {};
                this.message = body.message ?? trans('js.sbbk.invalid');
            } else if (status === 403) {
                this.message = body.message ?? trans('js.sbbk.forbidden');
            } else {
                this.message = body.message ?? trans('js.sbbk.failed');
            }

            this.$dispatch('toast', { type: 'error', message: this.message });
        } finally {
            this.loading = false;
        }
    },
}));
