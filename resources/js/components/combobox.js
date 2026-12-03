import Alpine from 'alpinejs';

/**
 * Sinkronisasi nilai asli ComboBox Preline ke hidden input.
 * Preline mengisi input teks dengan label, sedangkan form biasanya butuh ID.
 */
Alpine.data('combobox', (config = {}) => ({
    value: String(config.selected ?? ''),
    query: String(config.selectedLabel ?? ''),
    selectHandler: null,
    resetHandler: null,

    init() {
        this.selectHandler = (event) => this.onSelect(event);
        this.$el.addEventListener('select.hs.combobox', this.selectHandler);

        this.resetHandler = () => this.reset();
        this.$el.addEventListener('combobox-reset', this.resetHandler);
    },

    destroy() {
        if (this.selectHandler !== null) {
            this.$el.removeEventListener('select.hs.combobox', this.selectHandler);
        }

        if (this.resetHandler !== null) {
            this.$el.removeEventListener('combobox-reset', this.resetHandler);
        }
    },

    onSelect(event) {
        const detail = event.detail?.payload ?? event.detail ?? {};

        this.value = String(detail.value ?? detail.id ?? '');
        this.query = detail.title ?? this.query;
        this.emitChange();
    },

    onInput(event) {
        this.query = event.target.value;

        if (this.query.trim() === '') {
            this.value = '';
            this.emitChange();
        }
    },

    reset() {
        this.value = '';
        this.query = '';

        const input = this.$el.querySelector('[data-hs-combo-box-input]');

        if (input !== null) {
            input.value = '';
        }

        this.emitChange();
    },

    emitChange() {
        this.$el.dispatchEvent(
            new CustomEvent('combobox-change', {
                detail: { value: this.value },
                bubbles: true,
            }),
        );
    },
}));
