import Alpine from 'alpinejs';

import { trans } from './i18n';

/**
 * Aksi status PO di halaman detail (ajukan / setujui / batalkan).
 * Setujui dan batalkan memakai konfirmasi inline, bukan dialog native.
 */
Alpine.data('poDetail', (config = {}) => ({
    endpoints: config.endpoints ?? {},
    deleteEndpoint: config.deleteEndpoint ?? null,
    listUrl: config.listUrl ?? '/purchase-order',
    loading: false,
    confirming: '',
    message: '',
    rejectionReason: '',

    ask(action) {
        this.message = '';
        this.confirming = this.confirming === action ? '' : action;
    },

    async run(action) {
        if (this.loading || !this.endpoints[action]) {
            return;
        }

        this.loading = true;
        this.message = '';

        try {
            const payload = action === 'reject' ? { reason: this.rejectionReason } : {};

            await window.axios.post(this.endpoints[action], payload);

            this.$dispatch('toast', {
                type: 'success',
                message: config.messages?.[action] ?? trans('js.po.status_updated'),
            });

            window.location.reload();
        } catch (error) {
            this.message =
                error.response?.data?.message ?? trans('js.po.action_failed');
            this.confirming = '';
            this.$dispatch('toast', { type: 'error', message: this.message });
        } finally {
            this.loading = false;
        }
    },

    /**
     * Hapus PO draft milik pembuat; dokumen non-draft selalu ditolak server.
     */
    async destroy() {
        if (this.loading || !this.deleteEndpoint) {
            return;
        }

        this.loading = true;
        this.message = '';

        try {
            await window.axios.delete(this.deleteEndpoint);

            this.$dispatch('toast', { type: 'success', message: trans('js.po.deleted') });

            window.location.assign(this.listUrl);
        } catch (error) {
            this.message =
                error.response?.data?.message ?? trans('js.po.delete_failed');
            this.confirming = '';
            this.$dispatch('toast', { type: 'error', message: this.message });
            this.loading = false;
        }
    },
}));
