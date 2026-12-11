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

    // Chapters directory: a link to one state (#state-kn) lands in the list
    // view, which carries the ids, even when the visitor last chose the table.
    Alpine.data('chaptersBrowse', () => ({
        ...browseState('chapters'),
        init() {
            this.initBrowse();
            if (window.location.hash.startsWith('#state-') && this.view !== 'grid') {
                this.view = 'grid';
                this.$nextTick(() => document.getElementById(window.location.hash.slice(1))?.scrollIntoView());
            }
        },
    }));
}
