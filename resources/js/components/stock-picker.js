import Alpine from 'alpinejs';

Alpine.data('stockPicker', (config = {}) => ({
    selected: String(config.selected ?? config.firstId ?? ''),
    firstId: String(config.firstId ?? ''),

    get isOverride() {
        return this.selected !== this.firstId && this.selected !== '';
    },
}));
