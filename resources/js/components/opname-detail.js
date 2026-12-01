import Alpine from 'alpinejs';

import { trans } from './i18n';

/**
 * Aksi status opname di halaman detail: ajukan, setujui, tolak, hapus draft.
 * Semua memakai konfirmasi inline dan toast global.
 */
Alpine.data('opnameDetail', (config = {}) => ({
    endpoints: config.endpoints ?? {},
    deleteEndpoint: config.deleteEndpoint ?? null,
    listUrl: config.listUrl ?? '/opname',
    loading: false,
    confirming: '',
    message: '',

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
            await window.axios.post(this.endpoints[action]);

            this.$dispatch('toast', {
                type: 'success',
                message: config.messages?.[action] ?? trans('js.opname_detail.submitted'),
            });

            window.location.reload();
        } catch (error) {
            this.message = error.response?.data?.message ?? trans('js.opname_detail.action_failed');
            this.confirming = '';
            this.$dispatch('toast', { type: 'error', message: this.message });
        } finally {
            this.loading = false;
        }
    },

    async destroy() {
        if (this.loading || this.deleteEndpoint === null) {
            return;
        }

        this.loading = true;
        this.message = '';

        try {
            await window.axios.delete(this.deleteEndpoint);

            this.$dispatch('toast', { type: 'success', message: trans('js.opname_detail.deleted') });

            window.location.assign(this.listUrl);
        } catch (error) {
            this.message = error.response?.data?.message ?? trans('js.opname_detail.delete_failed');
            this.confirming = '';
            this.$dispatch('toast', { type: 'error', message: this.message });
            this.loading = false;
        }
    },
}));
