import Alpine from 'alpinejs';

import { trans } from './i18n';

const POLL_INTERVAL = 45000;

/**
 * Bell notifikasi di header: badge unread, 5 terbaru, toast real-time.
 *
 * Jalur utama adalah WebSocket Reverb (Echo dimuat lazy); bila gagal atau
 * broadcasting dimatikan, otomatis fallback ke polling ringan `unread-count`.
 */
Alpine.data('notificationBell', (config = {}) => ({
    listUrl: config.listUrl ?? '/api/v1/notifications',
    unreadUrl: config.unreadUrl ?? '/api/v1/notifications/unread-count',
    userId: config.userId ?? null,
    broadcasting: Boolean(config.broadcasting),

    unread: 0,
    items: [],
    loading: false,
    polling: null,
    channelSubscribed: false,

    init() {
        this.loadUnread();
        this.loadLatest();

        if (this.broadcasting && this.userId !== null) {
            this.connectEcho();
        }
    },

    destroy() {
        if (this.polling !== null) {
            window.clearInterval(this.polling);
            this.polling = null;
        }

        if (window.Echo && this.userId !== null) {
            window.Echo.leave(`App.Models.User.${this.userId}`);
        }
    },

    async connectEcho() {
        try {
            const { initEcho } = await import('../echo');

            if (!initEcho(config.reverb)) {
                this.startPolling();

                return;
            }

            window.Echo.private(`App.Models.User.${this.userId}`)
                .notification((payload) => this.receive(payload));
        } catch {
            this.startPolling();
        }
    },

    receive(payload = {}) {
        this.unread += 1;
        this.items = [this.normalize(payload), ...this.items].slice(0, 5);

        if (payload.title) {
            this.$dispatch('toast', { type: payload.level ?? 'info', message: payload.title });
        }
    },

    startPolling() {
        if (this.polling !== null) {
            return;
        }

        this.polling = window.setInterval(() => {
            if (document.hidden) {
                return;
            }

            this.loadUnread();
        }, POLL_INTERVAL);
    },

    async loadUnread() {
        try {
            const { data } = await window.axios.get(this.unreadUrl);
            this.unread = Number(data?.data?.count ?? 0);
        } catch {
            this.startPolling();
        }
    },

    async loadLatest() {
        if (this.loading) {
            return;
        }

        this.loading = true;

        try {
            const { data } = await window.axios.get(this.listUrl, { params: { per_page: 5 } });
            this.items = (data?.data ?? []).map((row) => this.normalize(row));
        } catch {
            // Diamkan; polling/notifikasi berikutnya mencoba lagi.
        } finally {
            this.loading = false;
        }
    },

    async open(item) {
        if (!item.id) {
            return;
        }

        const wasUnread = !item.read;

        try {
            await window.axios.post(`${this.listUrl}/${item.id}/read`);
            item.read = true;

            if (wasUnread) {
                this.unread = Math.max(0, this.unread - 1);
            }
        } catch {
            // Tetap buka dokumen walau penandaan gagal.
        }

        if (item.url) {
            window.location.assign(item.url);
        }
    },

    async markAllRead() {
        try {
            await window.axios.post(`${this.listUrl}/read-all`);
            this.unread = 0;
            this.items = this.items.map((item) => ({ ...item, read: true }));
            this.$dispatch('toast', { type: 'success', message: trans('js.notifications.read_all_success') });
        } catch {
            this.$dispatch('toast', { type: 'error', message: trans('js.notifications.mark_read_failed') });
        }
    },

    normalize(row = {}) {
        return {
            id: row.id ?? null,
            title: row.title ?? '',
            body: row.body ?? '',
            url: row.url ?? null,
            level: row.level ?? 'info',
            category: row.category ?? 'approval',
            read: Boolean(row.read),
            created_at: row.created_at ?? null,
        };
    },

    unreadLabel() {
        return trans('js.notifications.unread', { count: this.unread });
    },
}));
