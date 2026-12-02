import Alpine from 'alpinejs';

import { trans } from './i18n';

/**
 * Halaman notifikasi: mark-all-read dan aksi per baris (buka / tandai dibaca).
 * Daftar dimuat lewat `data-table`; komponen ini hanya mengurus aksi POST.
 */
Alpine.data('notificationPage', (config = {}) => ({
    endpoint: config.endpoint ?? '/api/v1/notifications',

    markingAll: false,

    init() {
        this.$el.addEventListener('table-action', (event) => this.handleAction(event.detail));
    },

    handleAction(detail = {}) {
        const row = detail.row ?? {};

        if (detail.action === 'open') {
            if (row.url) {
                window.location.assign(row.url);
            }

            return;
        }

        if (detail.action === 'mark_read') {
            this.markRead(row.id);
        }
    },

    async markRead(id) {
        if (!id) {
            return;
        }

        try {
            await window.axios.post(`${this.endpoint}/${id}/read`);
            this.$dispatch('toast', { type: 'success', message: trans('js.notifications.read_success') });
            this.refreshTable();
        } catch (error) {
            this.reportError(error);
        }
    },

    async markAllRead() {
        if (this.markingAll) {
            return;
        }

        this.markingAll = true;

        try {
            await window.axios.post(`${this.endpoint}/read-all`);
            this.$dispatch('toast', { type: 'success', message: trans('js.notifications.read_all_success') });
            this.refreshTable();
        } catch (error) {
            this.reportError(error);
        } finally {
            this.markingAll = false;
        }
    },

    refreshTable() {
        const table = this.$el.querySelector('[x-data]');
        const component = table ? window.Alpine?.$data(table) : null;

        if (component && typeof component.refresh === 'function') {
            component.refresh();
        }
    },

    reportError(error) {
        const status = error.response?.status;

        if (status === 401 || status === 419) {
            this.$dispatch('toast', { type: 'error', message: trans('js.notifications.session_expired') });
            return;
        }

        this.$dispatch('toast', {
            type: 'error',
            message: error.response?.data?.message ?? trans('js.notifications.mark_read_failed'),
        });
    },
}));
