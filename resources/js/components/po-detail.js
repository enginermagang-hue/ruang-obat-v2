import Alpine from 'alpinejs';

/**
 * Aksi status PO di halaman detail (ajukan / setujui / batalkan).
 * Setujui dan batalkan memakai konfirmasi inline, bukan dialog native.
 */
Alpine.data('poDetail', (config = {}) => ({
    endpoints: config.endpoints ?? {},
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
                message: config.messages?.[action] ?? 'Status PO diperbarui.',
            });

            window.location.reload();
        } catch (error) {
            this.message =
                error.response?.data?.message ?? 'Aksi gagal dijalankan. Periksa koneksi lalu coba lagi.';
            this.confirming = '';
            this.$dispatch('toast', { type: 'error', message: this.message });
        } finally {
            this.loading = false;
        }
    },
}));
