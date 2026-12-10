/**
 * Public browse pages: grid/table layout preference + mobile filter drawer.
 */
function browseState(key = 'browse') {
    return {
        view: 'grid',
        filtersOpen: false,
        storageKey: `napps.browse.${key}`,

        initBrowse() {
            try {
                const saved = localStorage.getItem(this.storageKey);
                if (saved === 'table' || saved === 'grid') {
                    this.view = saved;
                }
            } catch {
                /* private mode */
            }

            this.$watch('view', (value) => {
                try {
                    localStorage.setItem(this.storageKey, value);
                } catch {
                    /* ignore */
                }
            });
        },

        setView(value) {
            if (value === 'grid' || value === 'table') {
                this.view = value;
            }
        },
    };
}

export function registerBrowse(Alpine) {
    Alpine.data('browseLayout', (key = 'browse') => ({
        ...browseState(key),
        init() {
            this.initBrowse();
        },
    }));

    // Chapters directory: same shell, plus client-side search / zone / pagination.
    Alpine.data('chaptersBrowse', ({ states = [], zones = {} } = {}) => ({
        ...browseState('chapters'),
        q: '',
        zone: 'all',
        page: 1,
        perPage: 15,
        zones,
        states,
        init() {
            this.initBrowse();
            this.$watch('q', () => {
                this.page = 1;
            });
        },
        match(state) {
            const needle = this.q.trim().toLowerCase();
            const nameOk = ! needle || state.name.toLowerCase().includes(needle);
            if (! nameOk) {
                return false;
            }
            if (this.zone === 'all') {
                return true;
            }

            return (this.zones[this.zone] || []).includes(state.code);
        },
        get filtered() {
            return this.states.filter((state) => this.match(state));
        },
        get pages() {
            return Math.max(1, Math.ceil(this.filtered.length / this.perPage));
        },
        get pageItems() {
            const start = (this.page - 1) * this.perPage;

            return this.filtered.slice(start, start + this.perPage);
        },
        setZone(value) {
            this.zone = value;
            this.page = 1;
        },
        clear() {
            this.q = '';
            this.zone = 'all';
            this.page = 1;
        },
    }));
}
