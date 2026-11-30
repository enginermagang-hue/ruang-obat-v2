/**
 * Shell aplikasi: command palette global (Ctrl/Cmd+K) dan state UI kecil.
 */
import Alpine from 'alpinejs';

Alpine.data('appShell', () => ({
    search: {
        query: '',
        submitted: false,
    },

    keydownHandler: null,

    init() {
        this.keydownHandler = (event) => {
            if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                this.openSearch();
            }
        };

        window.addEventListener('keydown', this.keydownHandler);
    },

    destroy() {
        if (this.keydownHandler !== null) {
            window.removeEventListener('keydown', this.keydownHandler);
        }
    },

    openSearch() {
        this.search.submitted = false;
        this.$nextTick(() => this.$refs.searchInput?.focus());

        window.HSOverlay?.open('#global-search');
    },

    submitSearch() {
        this.search.submitted = true;
    },
}));
