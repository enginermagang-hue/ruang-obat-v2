import Alpine from 'alpinejs';

import { trans } from './i18n';

/**
 * Modal impor supplier: unggah XLSX/XLS/CSV, tampilkan ringkasan dan error
 * per baris. Baris valid tetap disimpan meskipun sebagian baris gagal.
 */
Alpine.data('supplierImport', (config = {}) => ({
    loading: false,
    file: null,
    summary: null,
    errors: [],
    message: '',

    get summaryText() {
        if (!this.summary) {
            return '';
        }

        return trans('js.supplier_import.success', {
            created: this.summary.created,
            updated: this.summary.updated,
            skipped: this.summary.skipped,
            failed: this.summary.failed,
        });
    },

    openDialog() {
        this.reset();
        window.HSOverlay?.open('#supplier-import');
    },

    closeDialog() {
        window.HSOverlay?.close('#supplier-import');
    },

    choose(event) {
        this.file = event.target.files?.[0] ?? null;
        this.summary = null;
        this.errors = [];
        this.message = '';
    },

    formatError(error) {
        if (!error?.row) {
            return String(error?.message ?? '');
        }

        return trans('js.supplier_import.row', { row: error.row }) + ' ' + String(error.message ?? '');
    },

    submit() {
        if (this.loading) {
            return;
        }

        if (!this.file) {
            this.message = trans('js.supplier_import.file_required');

            return;
        }

        const data = new FormData();
        data.append('file', this.file);

        this.loading = true;
        this.message = '';

        window.axios({
            method: 'post',
            url: config.endpoint,
            data,
            headers: { 'Content-Type': 'multipart/form-data' },
        })
            .then(({ data: payload }) => {
                const result = payload?.data ?? payload;

                this.summary = {
                    created: Number(result.created ?? 0),
                    updated: Number(result.updated ?? 0),
                    skipped: Number(result.skipped ?? 0),
                    failed: Number(result.failed ?? 0),
                };
                this.errors = Array.isArray(result.errors) ? result.errors : [];

                this.$dispatch('toast', {
                    type: this.errors.length === 0 ? 'success' : 'warning',
                    message: this.summaryText,
                });
                this.$dispatch('form-success', { endpoint: config.endpoint, data: result });

                if (this.errors.length === 0) {
                    this.reset();
                    this.closeDialog();
                }
            })
            .catch((error) => {
                const status = error.response?.status;
                const payload = error.response?.data ?? {};

                if (status === 422) {
                    this.message = trans('js.supplier_import.invalid');

                    const rows = payload.errors?.rows;

                    if (Array.isArray(rows)) {
                        this.errors = rows;
                    }
                } else if (status === 419) {
                    this.message = trans('js.supplier_import.session_expired');
                    this.$dispatch('toast', { type: 'error', message: this.message });
                } else {
                    this.message = payload.message ?? trans('js.supplier_import.failed');
                    this.$dispatch('toast', { type: 'error', message: this.message });
                }
            })
            .finally(() => {
                this.loading = false;
            });
    },

    reset() {
        this.file = null;
        this.summary = null;
        this.errors = [];
        this.message = '';

        if (this.$refs.file) {
            this.$refs.file.value = '';
        }
    },
}));
