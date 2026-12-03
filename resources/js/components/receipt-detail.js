import Alpine from 'alpinejs';

import { trans } from './i18n';

/**
 * Aksi posting penerimaan di halaman detail.
 * Verifikasi memakai konfirmasi inline karena mengubah stok permanen.
 */
Alpine.data('receiptDetail', (config = {}) => ({
    endpoint: config.endpoint ?? '',
    deleteEndpoint: config.deleteEndpoint ?? null,
    voidEndpoint: config.voidEndpoint ?? null,
    listUrl: config.listUrl ?? '/penerimaan',
    damagedCount: Number(config.damagedCount ?? 0),
    loading: false,
    confirming: '',
    message: '',
    voidReason: '',

    ask() {
        this.message = '';
        this.confirming = this.confirming === 'verify' ? '' : 'verify';
    },

    askDelete() {
        this.message = '';
        this.confirming = this.confirming === 'delete' ? '' : 'delete';
    },

    askVoid() {
        this.message = '';
        this.confirming = this.confirming === 'void' ? '' : 'void';
    },

    async runVoid() {
        if (this.loading || !this.voidEndpoint) {
            return;
        }

        if (!this.voidReason.trim()) {
            this.message = trans('js.receipt.void_reason_required');
            this.$dispatch('toast', { type: 'error', message: this.message });

            return;
        }

        this.loading = true;
        this.message = '';

        try {
            await window.axios.post(this.voidEndpoint, { reason: this.voidReason });

            this.$dispatch('toast', { type: 'success', message: trans('js.receipt.void_success') });

            window.location.reload();
        } catch (error) {
            this.message =
                error.response?.data?.message ?? trans('js.receipt.void_failed');
            this.confirming = '';
            this.$dispatch('toast', { type: 'error', message: this.message });
        } finally {
            this.loading = false;
        }
    },

    async run() {
        if (this.loading || this.endpoint === '') {
            return;
        }

        this.loading = true;
        this.message = '';

        try {
            const { data } = await window.axios.post(this.endpoint);
            const items = data?.data?.items ?? [];
            const damaged = items.length > 0
                ? items.filter((item) => item.condition === 'damaged').length
                : this.damagedCount;

            this.$dispatch('toast', {
                type: 'success',
                message:
                    damaged > 0
                        ? trans('js.receipt.verify_damaged', { count: damaged })
                        : trans('js.receipt.verify_success'),
            });

            window.location.reload();
        } catch (error) {
            this.message =
                error.response?.data?.message ?? trans('js.receipt.verify_failed');
            this.confirming = '';
            this.$dispatch('toast', { type: 'error', message: this.message });
        } finally {
            this.loading = false;
        }
    },

    /**
     * Hapus draft milik pembuat; server menolak bila sudah diposting.
     */
    async destroy() {
        if (this.loading || !this.deleteEndpoint) {
            return;
        }

        this.loading = true;
        this.message = '';

        try {
            await window.axios.delete(this.deleteEndpoint);

            this.$dispatch('toast', { type: 'success', message: trans('js.receipt.deleted') });

            window.location.assign(this.listUrl);
        } catch (error) {
            this.message =
                error.response?.data?.message ?? trans('js.receipt.delete_failed');
            this.confirming = '';
            this.$dispatch('toast', { type: 'error', message: this.message });
            this.loading = false;
        }
    },
}));
