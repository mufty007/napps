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

    // Chapters directory. The states are rendered by Blade (so #state-kn links
    // and no-JS visitors work); this only hides the ones a filter rules out.
    // `states` is [{ zone, search }] in the same order as the rendered list.
    Alpine.data('chaptersBrowse', ({ states = [] } = {}) => ({
        ...browseState('chapters'),
        q: '',
        zone: 'all',
        states,
        init() {
            this.initBrowse();
            // A link to one state (#state-kn) lands in the list view, which carries the ids.
            if (window.location.hash.startsWith('#state-') && this.view !== 'grid') {
                this.view = 'grid';
                this.$nextTick(() => document.getElementById(window.location.hash.slice(1))?.scrollIntoView());
            }
        },
        match(index) {
            const state = this.states[index];
            if (! state) {
                return true;
            }
            const needle = this.q.trim().toLowerCase();

            return (this.zone === 'all' || state.zone === this.zone) && (! needle || state.search.includes(needle));
        },
        get shown() {
            return this.states.filter((_, index) => this.match(index)).length;
        },
        get filtering() {
            return this.q.trim() !== '' || this.zone !== 'all';
        },
        setZone(value) {
            this.zone = value;
        },
        clear() {
            this.q = '';
            this.zone = 'all';
        },
    }));
}
