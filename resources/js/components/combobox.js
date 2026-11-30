import Alpine from 'alpinejs';

/**
 * Sinkronisasi nilai asli ComboBox Preline ke hidden input.
 * Preline mengisi input teks dengan label, sedangkan form biasanya butuh ID.
 */
Alpine.data('combobox', (config = {}) => ({
    value: String(config.selected ?? ''),
    query: String(config.selectedLabel ?? ''),
    selectHandler: null,

    init() {
        this.selectHandler = (event) => this.onSelect(event);
        this.$el.addEventListener('select.hs.combobox', this.selectHandler);
    },

    destroy() {
        if (this.selectHandler !== null) {
            this.$el.removeEventListener('select.hs.combobox', this.selectHandler);
        }
    },

    onSelect(event) {
        const detail = event.detail?.payload ?? event.detail ?? {};

        this.value = String(detail.value ?? detail.id ?? '');
        this.query = detail.title ?? this.query;
    },

    onInput(event) {
        this.query = event.target.value;

        if (this.query.trim() === '') {
            this.value = '';
        }
    },
}));
