import Alpine from 'alpinejs';

import { trans } from './i18n';
import { setSelectValue } from './preline-value';

const number = (value) => {
    const parsed = Number(value);

    return Number.isFinite(parsed) ? parsed : 0;
};

/**
 * Form draft opname: baris dinamis (obat → batch → fisik) dengan snapshot
 * sistem dari lot terpilih. Dikirim sebagai multipart agar foto bukti ikut.
 */
Alpine.data('opnameDraftForm', (config = {}) => ({
    mode: config.mode ?? 'create',
    endpoint: config.endpoint ?? '/api/v1/stock-opnames',
    method: String(config.method ?? 'post').toLowerCase(),
    baseUrl: config.baseUrl ?? '/opname',
    facilities: config.facilities ?? [],

    facilityId: config.initial?.facility_id ?? '',
    period: config.initial?.period ?? config.today ?? '',
    items: config.initial?.items ?? [],

    loading: false,
    errors: {},
    message: '',

    init() {
        if (this.facilityId === '' && this.facilities.length === 1) {
            this.facilityId = this.facilities[0].id;
        }

        this.$nextTick(() => {
            this.syncFacility();
            this.pushContext();
        });

        this.$watch('facilityId', () => {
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

    get countedRows() {
        return this.items.filter((item) => item.stock_lot_id !== undefined && item.stock_lot_id !== '');
    },

    get surplusCount() {
        return this.countedRows.filter((item) => item.physical_qty_base - item.system_qty_base > 0).length;
    },

    get shortageCount() {
        return this.countedRows.filter((item) => item.physical_qty_base - item.system_qty_base < 0).length;
    },

    get netDiff() {
        return this.countedRows.reduce(
            (total, item) => total + (number(item.physical_qty_base) - number(item.system_qty_base)),
            0,
        );
    },

    get canSubmit() {
        return (
            !this.loading &&
            this.facilityId !== '' &&
            /^\d{4}-\d{2}-\d{2}$/.test(String(this.period)) &&
            this.countedRows.length > 0 &&
            this.countedRows.every((item) => {
                const physical = number(item.physical_qty_base);
                const system = number(item.system_qty_base);
                const hasDifference = Math.abs(physical - system) > 0.0001;

                return physical >= 0 && (!hasDifference || String(item.reason ?? '').trim() !== '');
            })
        );
    },

    onItemsChanged(event) {
        this.items = event.detail?.rows ?? [];
    },

    async submit() {
        if (this.loading) {
            return;
        }

        if (this.countedRows.length === 0) {
            this.message = trans('js.opname_draft.line_required');

            return;
        }

        if (!this.canSubmit) {
            this.message = trans('js.opname_draft.reason_required');

            return;
        }

        this.loading = true;
        this.errors = {};
        this.message = '';

        const data = new FormData();
        data.append('facility_id', String(this.facilityId));
        data.append('period', String(this.period));

        if (!['post', 'get'].includes(this.method)) {
            data.append('_method', this.method.toUpperCase());
        }

        this.countedRows.forEach((item, index) => {
            data.append(`lines[${index}][stock_lot_id]`, String(item.stock_lot_id));
            data.append(`lines[${index}][physical_qty_base]`, String(number(item.physical_qty_base)));
            data.append(`lines[${index}][reason]`, String(item.reason ?? ''));

            if (item.photo instanceof File) {
                data.append(`lines[${index}][photo]`, item.photo);
            }
        });

        try {
            const { data: payload } = await window.axios({
                method: 'post',
                url: this.endpoint,
                data,
            });

            const saved = payload?.data ?? {};

            this.$dispatch('toast', {
                type: 'success',
                message: this.mode === 'edit' ? trans('js.opname_draft.updated') : trans('js.opname_draft.created'),
            });

            window.location.assign(`${this.baseUrl}/${saved.id}`);
        } catch (error) {
            const status = error.response?.status;
            const body = error.response?.data ?? {};

            if (status === 422) {
                this.errors = body.errors ?? {};
                this.message = body.message ?? trans('js.opname_draft.invalid');
            } else if (status === 403) {
                this.message = body.message ?? trans('js.opname_draft.forbidden');
            } else {
                this.message = body.message ?? trans('js.opname_draft.failed');
            }

            this.$dispatch('toast', { type: 'error', message: this.message });
        } finally {
            this.loading = false;
        }
    },
}));
