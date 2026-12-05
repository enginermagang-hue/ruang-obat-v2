/**
 * Shell aplikasi: command palette global (Ctrl/Cmd+K), global search
 * lintas modul via `/api/v1/search`, dan state UI kecil.
 *
 * Hasil dikelompokkan per tipe entitas; grup hanya berisi entitas yang
 * boleh dilihat pengguna (permission + isolasi fasilitas di backend).
 * Navigasi keyboard: panah atas/bawah memilih, Enter membuka hasil aktif.
 */
import Alpine from 'alpinejs';

import { trans } from './i18n';

const SEARCH_URL = '/api/v1/search';
const DEBOUNCE_MS = 250;
const MIN_QUERY_LENGTH = 2;

Alpine.data('appShell', () => ({
    search: {
        query: '',
        groups: [],
        loading: false,
        error: false,
        searched: false,
        activeIndex: -1,
    },

    keydownHandler: null,
    debounceTimer: null,
    requestSequence: 0,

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

        this.clearDebounce();
    },

    openSearch() {
        this.search.query = '';
        this.search.groups = [];
        this.search.error = false;
        this.search.searched = false;
        this.search.activeIndex = -1;
        this.clearDebounce();

        this.$nextTick(() => this.$refs.searchInput?.focus());

        window.HSOverlay?.open('#global-search');
    },

    /** Dipanggil saat input berubah: debounce lalu cari. */
    onSearchInput() {
        this.clearDebounce();

        const query = this.search.query.trim();

        if (query.length < MIN_QUERY_LENGTH) {
            this.search.groups = [];
            this.search.error = false;
            this.search.searched = false;
            this.search.loading = false;
            this.search.activeIndex = -1;

            return;
        }

        this.debounceTimer = window.setTimeout(() => this.runSearch(query), DEBOUNCE_MS);
    },

    clearDebounce() {
        if (this.debounceTimer !== null) {
            window.clearTimeout(this.debounceTimer);
            this.debounceTimer = null;
        }
    },

    async runSearch(query) {
        const sequence = ++this.requestSequence;

        this.search.loading = true;
        this.search.error = false;

        try {
            const { data } = await window.axios.get(SEARCH_URL, { params: { q: query } });

            // Abaikan respons basi: hanya request terakhir yang menang.
            if (sequence !== this.requestSequence) {
                return;
            }

            this.search.groups = data?.data?.groups ?? [];
            this.search.searched = true;
            this.search.activeIndex = this.flatItems().length > 0 ? 0 : -1;
        } catch {
            if (sequence !== this.requestSequence) {
                return;
            }

            this.search.groups = [];
            this.search.error = true;
            this.search.searched = true;
            this.search.activeIndex = -1;
        } finally {
            if (sequence === this.requestSequence) {
                this.search.loading = false;
            }
        }
    },

    retrySearch() {
        const query = this.search.query.trim();

        if (query.length >= MIN_QUERY_LENGTH) {
            this.runSearch(query);
        }
    },

    /** Daftar item datar lintas grup untuk navigasi keyboard. */
    flatItems() {
        return this.search.groups.flatMap((group) => (group.items ?? []).map((item) => ({ ...item, type: group.type })));
    },

    moveActive(delta) {
        const total = this.flatItems().length;

        if (total === 0) {
            return;
        }

        const next = this.search.activeIndex + delta;

        this.search.activeIndex = next < 0 ? total - 1 : next >= total ? 0 : next;
        this.scrollActiveIntoView();
    },

    scrollActiveIntoView() {
        this.$nextTick(() => {
            document
                .querySelector(`[data-search-index="${this.search.activeIndex}"]`)
                ?.scrollIntoView({ block: 'nearest', behavior: 'auto' });
        });
    },

    openActive() {
        const item = this.flatItems()[this.search.activeIndex];

        if (item?.url) {
            window.location.href = item.url;
        }
    },

    groupLabel(type) {
        return trans(`js.search_groups.${type}`);
    },

    onSearchKeydown(event) {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            this.moveActive(1);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            this.moveActive(-1);
        } else if (event.key === 'Enter') {
            event.preventDefault();
            this.openActive();
        }
    },

    /** Index global sebuah item di dalam daftar datar (untuk highlight). */
    itemIndex(groupIndex, itemIndexInGroup) {
        let offset = 0;

        for (let i = 0; i < groupIndex; i += 1) {
            offset += this.search.groups[i]?.items?.length ?? 0;
        }

        return offset + itemIndexInGroup;
    },

    loadingLabel() {
        return trans('js.search.loading');
    },

    emptyLabel() {
        return trans('js.search.empty');
    },

    errorLabel() {
        return trans('js.search.error');
    },

    retryLabel() {
        return trans('js.search.retry');
    },
}));
