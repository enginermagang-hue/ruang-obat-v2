import Alpine from 'alpinejs';

/**
 * Menggabungkan seluruh field PIN Preline menjadi satu hidden input
 * agar nilainya ikut terkirim saat form disubmit.
 */
Alpine.data('pinInput', (config = {}) => ({
    pin: String(config.value ?? ''),
    initial: String(config.value ?? ''),
    completedHandler: null,

    init() {
        this.completedHandler = (event) => this.onCompleted(event);
        this.$el.addEventListener('completed.hs.pinInput', this.completedHandler);
    },

    destroy() {
        if (this.completedHandler !== null) {
            this.$el.removeEventListener('completed.hs.pinInput', this.completedHandler);
        }
    },

    sync() {
        const group = this.$refs.group;

        if (!group) {
            return;
        }

        this.pin = Array.from(group.querySelectorAll('[data-hs-pin-input-item]'))
            .map((input) => input.value ?? '')
            .join('');
    },

    reset() {
        this.pin = this.initial;
    },

    onCompleted(event) {
        const detail = event.detail?.payload ?? event.detail ?? {};

        this.pin = String(detail.currentValue ?? this.pin);
    },
}));
