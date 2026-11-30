import Alpine from 'alpinejs';

const moneyFormatter = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

const number = (value) => {
    const parsed = Number(value);

    return Number.isFinite(parsed) ? parsed : 0;
};

/**
 * Form PO: header dokumen, ringkasan total, sisa pagu, dan submit.
 * Baris item dikelola komponen `x-line-items` dan disinkronkan lewat event
 * `line-items-change`, sehingga halaman ini tidak lagi menduplikasi editor.
 */
Alpine.data('poForm', (config = {}) => ({
    facilities: config.facilities ?? [],
    fundSources: config.fundSources ?? [],
    suppliers: config.suppliers ?? [],
    year: config.year ?? new Date().getFullYear(),
    mode: config.mode ?? 'create',
    endpoint: config.endpoint ?? '/api/v1/purchase-orders',
    method: String(config.method ?? 'post').toLowerCase(),
    baseUrl: config.baseUrl ?? '/purchase-order',

    facilityId: config.initial?.facility_id ?? '',
    fundSourceId: config.initial?.fund_source_id ?? '',
    supplierId: config.initial?.supplier_id ?? '',
    externalSpNo: config.initial?.external_sp_no ?? '',
    dpaRef: config.initial?.dpa_ref ?? '',
    notes: config.initial?.notes ?? '',
    items: config.initial?.items ?? [],

    budget: null,
    budgetLoading: false,
    loading: false,
    errors: {},
    message: '',

    init() {
        if (this.facilityId === '' && this.facilities.length === 1) {
            this.facilityId = this.facilities[0].id;
        }

        this.$nextTick(() => this.syncPrelineSelects());
        this.syncBudget();
    },

    syncPrelineSelects() {
        [
            ['facilitySelect', this.facilityId],
            ['fundSourceSelect', this.fundSourceId],
            ['supplierSelect', this.supplierId],
        ].forEach(([ref, value]) => {
            const element = this.$refs[ref];

            if (element) {
                window.HSSelect?.getInstance(element, true)?.setValue(String(value ?? ''));
            }
        });
    },

    get selectedFacility() {
        return this.facilities.find((facility) => Number(facility.id) === Number(this.facilityId)) ?? null;
    },

    get selectedFundSource() {
        return this.fundSources.find((source) => Number(source.id) === Number(this.fundSourceId)) ?? null;
    },

    get channelError() {
        const facility = this.selectedFacility;
        const source = this.selectedFundSource;

        if (facility === null || source === null) {
            return '';
        }

        if (source.tipe_penyaluran === 'VIA_IFK' && facility.type !== 'DINKES') {
            return 'Sumber dana VIA_IFK hanya untuk PO di IFK Dinas.';
        }

        if (source.tipe_penyaluran === 'SELF_MANAGED') {
            if (facility.type === 'DINKES') {
                return 'Sumber dana mandiri tidak dipakai di IFK Dinas.';
            }

            if (!facility.is_blud) {
                return 'Sumber dana mandiri hanya untuk fasilitas BLUD.';
            }
        }

        return '';
    },

    get total() {
        return this.items.reduce(
            (sum, item) => sum + number(item.qty_pack) * number(item.unit_price),
            0,
        );
    },

    get budgetRemaining() {
        return this.budget === null ? null : number(this.budget.pagu) - number(this.budget.committed);
    },

    get overBudget() {
        return this.budgetRemaining !== null && this.total > this.budgetRemaining;
    },

    get canSubmit() {
        return (
            !this.loading &&
            this.channelError === '' &&
            this.items.length > 0 &&
            this.items.every(
                (item) =>
                    item.drug_id !== undefined &&
                    item.drug_id !== '' &&
                    number(item.qty_pack) > 0 &&
                    number(item.unit_price) >= 0,
            )
        );
    },

    onItemsChanged(event) {
        this.items = event.detail?.rows ?? [];
    },

    async syncBudget() {
        if (this.facilityId === '' || this.fundSourceId === '') {
            this.budget = null;

            return;
        }

        this.budgetLoading = true;

        try {
            const { data } = await window.axios.get('/api/v1/budgets', {
                params: { year: this.year, facility_id: this.facilityId, per_page: 100 },
            });

            const rows = data?.data ?? [];
            const match = rows.find((row) => Number(row.fund_source_id) === Number(this.fundSourceId));

            this.budget = match
                ? { pagu: match.pagu, committed: match.committed, actual: match.actual }
                : null;
        } catch {
            this.budget = null;
        } finally {
            this.budgetLoading = false;
        }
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
            facility_id: this.facilityId,
            fund_source_id: this.fundSourceId,
            supplier_id: this.supplierId,
            external_sp_no: this.externalSpNo || null,
            dpa_ref: this.dpaRef || null,
            notes: this.notes || null,
            items: this.items.map((item) => ({
                drug_id: item.drug_id,
                packaging_id: item.packaging_id || null,
                qty_pack: number(item.qty_pack),
                unit_price: number(item.unit_price),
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
                message: this.mode === 'edit' ? 'PO berhasil diperbarui.' : 'PO berhasil dibuat.',
            });

            window.location.assign(`${this.baseUrl}/${saved.id}`);
        } catch (error) {
            const status = error.response?.status;
            const body = error.response?.data ?? {};

            if (status === 422) {
                this.errors = body.errors ?? {};
                this.message = body.message ?? 'Periksa kembali isian formulir.';
            } else if (status === 403) {
                this.message = body.message ?? 'Anda tidak berwenang pada fasilitas ini.';
            } else {
                this.message = body.message ?? 'PO gagal disimpan. Coba lagi.';
            }

            this.$dispatch('toast', { type: 'error', message: this.message });
        } finally {
            this.loading = false;
        }
    },
}));
