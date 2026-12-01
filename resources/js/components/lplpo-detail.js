import Alpine from 'alpinejs';

import { trans } from './i18n';

/**
 * Aksi LPLPO: ajukan dan setujui dengan jumlah pemberian per baris.
 */
Alpine.data('lplpoDetail', (config = {}) => ({
    endpoints: config.endpoints ?? {},
    loading: false,
    confirming: '',
    message: '',

    ask(action) {
        this.message = '';
        this.confirming = this.confirming === action ? '' : action;
    },

    async submitReport() {
        if (this.loading || !this.endpoints.submit) {
            return;
        }

        this.loading = true;
        this.message = '';

        try {
            await window.axios.post(this.endpoints.submit);

            this.$dispatch('toast', { type: 'success', message: trans('js.lplpo.submitted') });
            window.location.reload();
        } catch (error) {
            this.message = error.response?.data?.message ?? trans('js.lplpo.action_failed');
            this.$dispatch('toast', { type: 'error', message: this.message });
        } finally {
            this.loading = false;
        }
    },

    async approve() {
        if (this.loading || !this.endpoints.approve) {
            return;
        }

        const inputs = Array.from(this.$root.querySelectorAll('[data-granted]'));

        const lines = inputs.map((input) => ({
            lplpo_line_id: Number(input.dataset.lineId),
            granted_base: Number(input.value),
        }));

        if (lines.some((line) => !Number.isFinite(line.granted_base) || line.granted_base < 0)) {
            this.message = trans('js.lplpo.granted_invalid');

            return;
        }

        this.loading = true;
        this.message = '';

        try {
            await window.axios.post(this.endpoints.approve, { lines });

            this.$dispatch('toast', { type: 'success', message: trans('js.lplpo.approved') });
            window.location.reload();
        } catch (error) {
            this.message = error.response?.data?.message ?? trans('js.lplpo.action_failed');
            this.$dispatch('toast', { type: 'error', message: this.message });
        } finally {
            this.loading = false;
        }
    },
}));
