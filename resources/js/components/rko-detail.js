import Alpine from 'alpinejs';

import { trans } from './i18n';

const MESSAGES = {
    submit: 'js.rko.submitted',
    verify: 'js.rko.verified',
    reject: 'js.rko.rejected',
    send: 'js.rko.sent',
};

/**
 * Aksi RKO: ajukan, verifikasi, tolak (alasan wajib), kirim.
 */
Alpine.data('rkoDetail', (config = {}) => ({
    endpoints: config.endpoints ?? {},
    loading: false,
    confirming: '',
    reason: '',
    message: '',

    ask(action) {
        this.message = '';
        this.confirming = this.confirming === action ? '' : action;
    },

    async run(action) {
        if (this.loading || !this.endpoints[action]) {
            return;
        }

        if (action === 'reject' && this.reason.trim() === '') {
            this.message = trans('js.rko.reason_required');

            return;
        }

        this.loading = true;
        this.message = '';

        try {
            const payload = action === 'reject' ? { rejection_note: this.reason.trim() } : {};

            await window.axios.post(this.endpoints[action], payload);

            this.$dispatch('toast', {
                type: 'success',
                message: trans(MESSAGES[action] ?? 'js.rko.action_failed'),
            });

            window.location.reload();
        } catch (error) {
            this.message = error.response?.data?.message ?? trans('js.rko.action_failed');
            this.$dispatch('toast', { type: 'error', message: this.message });
        } finally {
            this.loading = false;
        }
    },
}));
