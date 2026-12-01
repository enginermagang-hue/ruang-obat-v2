import Alpine from 'alpinejs';

import { trans } from './i18n';

/**
 * Dialog konfirmasi reusable (Preline overlay).
 *
 * Komponen ini tidak melakukan request sendiri. Pemanggil mengirim `task`
 * berupa async function lewat `ask()`; dialog mengelola status buka/tutup,
 * spinner, fokus, dan pesan error.
 */
Alpine.data('confirmDialog', (config = {}) => ({
    id: config.id ?? 'confirm-dialog',
    opened: false,
    busy: false,
    error: '',
    title: config.title ?? '',
    message: '',
    confirmLabel: config.confirmLabel ?? '',
    defaultTitle: config.title ?? '',
    defaultConfirmLabel: config.confirmLabel ?? '',
    task: null,
    lastFocused: null,
    overlay: null,

    init() {
        this.overlay = document.getElementById(`${this.id}-overlay`);

        // Preline menutup overlay lewat backdrop/Escape tanpa memberi tahu Alpine.
        this.overlay?.addEventListener('close.hs.overlay', () => {
            if (this.opened) {
                this.reset();
            }
        });
    },

    ask({ title = null, message = '', confirmLabel = null, task = null } = {}) {
        if (this.opened) {
            return;
        }

        this.title = title ?? this.defaultTitle;
        this.message = message;
        this.confirmLabel = confirmLabel ?? this.defaultConfirmLabel;
        this.task = task;
        this.error = '';
        this.busy = false;
        this.lastFocused = document.activeElement;
        this.opened = true;

        // Buka dulu agar Preline mencatat tombol pemicu untuk restore fokus,
        // baru pindahkan fokus ke tombol Batal (pilihan aman).
        window.HSOverlay?.open(`#${this.id}-overlay`);
        this.$nextTick(() => this.$refs.cancel?.focus());
    },

    close() {
        if (this.busy) {
            return;
        }

        this.hide();
    },

    hide() {
        const target = this.lastFocused;

        window.HSOverlay?.close(`#${this.id}-overlay`);
        this.reset();

        if (target instanceof HTMLElement && document.contains(target)) {
            target.focus();
        }
    },

    reset() {
        this.opened = false;
        this.task = null;
        this.lastFocused = null;
    },

    async accept() {
        if (this.busy || !this.task) {
            return;
        }

        this.busy = true;
        this.error = '';

        try {
            await this.task();
            this.busy = false;
            this.hide();
        } catch (failure) {
            this.busy = false;
            this.error = this.messageFor(failure);
            this.$dispatch('toast', { type: 'error', message: this.error });
        }
    },

    messageFor(failure) {
        if (failure?.response?.status === 401) {
            return trans('js.confirm.session_expired');
        }

        return failure?.response?.data?.message ?? trans('js.confirm.failed');
    },
}));
