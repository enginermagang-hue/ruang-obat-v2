import Alpine from 'alpinejs';

import { trans } from './i18n';
import { setSelectValue } from './preline-value';

const moneyFormatter = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

const number = (value) => {
    const parsed = Number(value);

    return Number.isFinite(parsed) ? parsed : 0;
};

const qtyBase = (item) => number(item.qty_pack) * Math.max(1, number(item.qty_in_base || 1));

/**
 * Form penerimaan: header dokumen, prefill dari PO, dan ringkasan.
 * Baris item tetap dikelola `x-line-items`; form ini hanya memanggil
 * `setRows()` lewat data Alpine komponen anak saat PO dipilih.
 */
Alpine.data('receiptForm', (config = {}) => ({
    endpoint: config.endpoint ?? '/api/v1/receipts',
    baseUrl: config.baseUrl ?? '/penerimaan',
    facilities: config.facilities ?? [],
    suppliers: config.suppliers ?? [],
    fundSources: config.fundSources ?? [],
    orders: config.orders ?? [],

    orderId: '',
    facilityId: '',
    supplierId: '',
    invoiceNo: '',
    receivedAtValue: config.today ?? '',
    items: [],
    total: 0,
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
            ['supplierSelect', this.supplierId],
            ['orderSelect', this.orderId],
        ].forEach(([ref, value]) => {
            const element = this.$refs[ref];

            if (element) {
                setSelectValue(element, value);
            }
        });
    },

    get selectedOrder() {
        return this.orders.find((order) => Number(order.id) === Number(this.orderId)) ?? null;
    },

    get receivedAt() {
        return this.$refs.receivedAt?.value || this.receivedAtValue;
    },

    get overRemaining() {
        return this.overRemainingItems.length > 0;
    },

    get overRemainingItems() {
        const order = this.selectedOrder;

        if (order === null) {
            return [];
        }

        const used = {};

        this.items.forEach((item) => {
            if (!item.po_item_id) {
                return;
            }

            const key = Number(item.po_item_id);
            used[key] = (used[key] ?? 0) + qtyBase(item);
        });

        return order.items.filter(
            (item) => (used[Number(item.po_item_id)] ?? 0) > number(item.remaining_base) + 0.0001,
        );
    },

    get canSubmit() {
        return (
            !this.loading &&
            this.facilityId !== '' &&
            this.supplierId !== '' &&
            this.receivedAt !== '' &&
            !this.overRemaining &&
            this.items.length > 0 &&
            this.items.every(
                (item) =>
                    item.drug_id !== undefined &&
                    item.drug_id !== '' &&
                    String(item.batch_no ?? '').trim() !== '' &&
                    /^\d{4}-\d{2}$/.test(String(item.expired_date ?? '')) &&
                    number(item.qty_pack) > 0 &&
                    item.fund_source_id !== undefined &&
                    item.fund_source_id !== '' &&
                    number(item.unit_price) >= 0,
            )
        );
    },

    lineItemsComponent() {
        const element = this.$refs.lineItems;

        return element ? Alpine.$data(element) : null;
    },

    applyOrder() {
        const order = this.selectedOrder;

        if (order === null) {
            return;
        }

        this.facilityId = order.facility_id;
        this.supplierId = order.supplier_id;
        this.$nextTick(() => this.syncPrelineSelects());

        const component = this.lineItemsComponent();

        if (component === null) {
            return;
        }

        component.setRows(
            order.items.map((item) => ({
                po_item_id: item.po_item_id,
                drug_id: item.drug_id,
                packaging_id: item.packaging_id,
                batch_no: '',
                expired_date: '',
                qty_pack: Math.max(1, Math.floor(number(item.qty_pack))),
                qty_in_base: Math.max(1, number(item.qty_in_base || 1)),
                fund_source_id: order.fund_source_id,
                unit_price: number(item.unit_price),
                condition: 'good',
            })),
        );
    },

    onItemsChanged(event) {
        this.items = event.detail?.rows ?? [];
        this.total = number(event.detail?.total);
    },

    formatMoney(value) {
        return moneyFormatter.format(number(value));
    },

    async submit() {
        if (this.loading) {
            return;
        }

        this.loading = true;
        this.errors = {};
        this.message = '';

        const payload = {
            purchase_order_id: this.orderId === '' ? null : this.orderId,
            facility_id: this.facilityId,
            supplier_id: this.supplierId,
            invoice_no: this.invoiceNo || null,
            received_at: this.receivedAt,
            items: this.items.map((item) => ({
                po_item_id: item.po_item_id || null,
                drug_id: item.drug_id,
                batch_no: String(item.batch_no ?? '').trim(),
                expired_date: item.expired_date,
                qty_pack: number(item.qty_pack),
                qty_base: qtyBase(item),
                fund_source_id: item.fund_source_id,
                unit_price: number(item.unit_price),
                condition: item.condition || 'good',
            })),
        };

        try {
            const { data } = await window.axios.post(this.endpoint, payload);
            const saved = data?.data ?? {};

            this.$dispatch('toast', { type: 'success', message: trans('js.receipt.created') });

            window.location.assign(`${this.baseUrl}/${saved.id}`);
        } catch (error) {
            const status = error.response?.status;
            const body = error.response?.data ?? {};

            if (status === 422) {
                this.errors = body.errors ?? {};
                this.message = body.message ?? trans('js.receipt.invalid');
            } else if (status === 403) {
                this.message = body.message ?? trans('js.receipt.forbidden');
            } else {
                this.message = body.message ?? trans('js.receipt.failed');
            }

            this.$dispatch('toast', { type: 'error', message: this.message });
        } finally {
            this.loading = false;
        }
    },
}));
