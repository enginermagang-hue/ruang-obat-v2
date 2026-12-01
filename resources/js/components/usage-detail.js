import Alpine from 'alpinejs';

import { trans } from './i18n';

/**
 * Aksi void pemakaian di halaman detail. Dokumen asli tidak dihapus; saldo
 * dikembalikan lewat ledger pembatalan.
 */
Alpine.data('usageDetail', (config = {}) => ({
    endpoint: config.endpoint ?? null,
    reason: '',
    loading: false,
    confirming: false,
    message: '',

    ask() {
        this.message = '';
        this.confirming = !this.confirming;
    },

    get canSubmit() {
        return !this.loading && this.reason.trim().length >= 5;
    },

    async runVoid() {
        if (this.loading || this.endpoint === null) {
            return;
        }

        if (this.reason.trim().length < 5) {
            this.message = trans('js.usage.void_reason_required');

            return;
        }

        this.loading = true;
        this.message = '';

        try {
            await window.axios.post(this.endpoint, { reason: this.reason.trim() });

            this.$dispatch('toast', { type: 'success', message: trans('js.usage.voided') });

            window.location.reload();
        } catch (error) {
            this.message = error.response?.data?.message ?? trans('js.usage.void_failed');
            this.$dispatch('toast', { type: 'error', message: this.message });
        } finally {
            this.loading = false;
        }
    },
}));
