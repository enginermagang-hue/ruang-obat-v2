import Alpine from 'alpinejs';

import { trans } from './i18n';
import { setSelectValue } from './preline-value';

const number = (value) => {
    const parsed = Number(value);

    return Number.isFinite(parsed) ? parsed : 0;
};

/**
 * Form pemakaian batch: satu tanggal + aktivitas, banyak baris obat.
 * Baris memakai `x-line-items` dengan kolom `lot` (FEFO otomatis) dan
 * sumber dana ikut batch terpilih.
 */
Alpine.data('usageForm', (config = {}) => ({
    endpoint: config.endpoint ?? '/api/v1/usages/batch',
    listUrl: config.listUrl ?? '/pemakaian',
    facilities: config.facilities ?? [],
    activities: config.activities ?? [],

    facilityId: config.facilityId ?? '',
    usedAt: config.today ?? '',
    activity: config.activity ?? 'prescription',
    items: [],

    loading: false,
    errors: {},
    message: '',

    init() {
        if (this.facilityId === '' && this.facilities.length === 1) {
            this.facilityId = this.facilities[0].id;
        }

        this.$nextTick(() => {
            this.syncFacility();
            this.ensureActivity();
            this.pushContext();
        });

        this.$watch('facilityId', () => {
            this.resetLots();
            this.ensureActivity();
            this.$nextTick(() => this.syncFacility());
            this.pushContext();
        });
    },

    syncFacility() {
        const element = this.$refs.facilitySelect;

        if (element) {
            setSelectValue(element, this.facilityId);
        }
    },

    selectedFacility() {
        return this.facilities.find((facility) => Number(facility.id) === Number(this.facilityId)) ?? null;
    },

    get activityOptions() {
        const facility = this.selectedFacility();
        const isIfk = facility?.type === 'DINKES';

        return this.activities.filter((activity) => !isIfk || !activity.patient);
    },

    ensureActivity() {
        const options = this.activityOptions;

        if (options.length > 0 && !options.some((option) => option.value === this.activity)) {
            this.activity = options[0].value;
        }
    },

    lineItemsComponent() {
        const element = this.$refs.lineItems;

        return element ? Alpine.$data(element) : null;
    },

    pushContext() {
        const component = this.lineItemsComponent();

        if (component !== null) {
            component.setContext({ facility_id: this.facilityId });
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
            row.stock_lot_id = '';
            row.fund_source_id = '';
        });
    },

    get totalQty() {
        return this.items.reduce((total, item) => total + number(item.qty_base), 0);
    },

    get canSubmit() {
        return (
            !this.loading &&
            this.facilityId !== '' &&
            /^\d{4}-\d{2}-\d{2}$/.test(String(this.usedAt)) &&
            this.activityOptions.some((option) => option.value === this.activity) &&
            this.items.length > 0 &&
            this.items.every(
                (item) =>
                    item.drug_id !== undefined &&
                    item.drug_id !== '' &&
                    item.stock_lot_id !== undefined &&
                    item.stock_lot_id !== '' &&
                    item.fund_source_id !== undefined &&
                    item.fund_source_id !== '' &&
                    number(item.qty_base) > 0,
            )
        );
    },

    onItemsChanged(event) {
        this.items = event.detail?.rows ?? [];
    },

    async submit() {
        if (this.loading) {
            return;
        }

        if (!this.canSubmit) {
            this.message = this.items.length === 0
                ? trans('js.usage.qty_required')
                : trans('js.usage.batch_required');

            return;
        }

        if (!this.usedAt) {
            this.usedAt = config.today ?? '';
        }

        this.loading = true;
        this.errors = {};
        this.message = '';

        const payload = {
            facility_id: this.facilityId,
            used_at: this.usedAt,
            activity_type: this.activity,
            items: this.items.map((item) => ({
                stock_lot_id: item.stock_lot_id,
                drug_id: item.drug_id,
                qty_base: number(item.qty_base),
                fund_source_id: item.fund_source_id,
            })),
        };

        try {
            const { data } = await window.axios.post(this.endpoint, payload);
            const saved = data?.data ?? [];

            this.$dispatch('toast', {
                type: 'success',
                message: trans('js.usage.batch_created', { count: Array.isArray(saved) ? saved.length : this.items.length }),
            });

            window.location.assign(this.listUrl);
        } catch (error) {
            const status = error.response?.status;
            const body = error.response?.data ?? {};

            if (status === 422) {
                this.errors = body.errors ?? {};
                this.message = body.message ?? trans('js.usage.invalid');
            } else if (status === 403) {
                this.message = body.message ?? trans('js.usage.forbidden');
            } else {
                this.message = body.message ?? trans('js.usage.failed');
            }

            this.$dispatch('toast', { type: 'error', message: this.message });
        } finally {
            this.loading = false;
        }
    },
}));
