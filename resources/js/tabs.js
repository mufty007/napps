/**
 * In-page tabs for <x-ui.tabs> (WAI-ARIA tabs pattern, automatic activation):
 * Left/Right move to the previous/next tab, Home/End to the first/last.
 * With { hash: true } the selected tab is kept in the address as #tab-{key}.
 */
export function registerTabs(Alpine) {
    Alpine.data('tabs', (initial, { hash = false } = {}) => ({
        current: initial,

        init() {
            const fromHash = window.location.hash.startsWith('#tab-') ? decodeURIComponent(window.location.hash.slice(5)) : null;
            if (hash && fromHash && this.tab(fromHash)) this.current = fromHash;
        },

        tabs() {
            return [...this.$root.querySelectorAll('[role="tab"]')].filter((tab) => tab.closest('[x-data]') === this.$root);
        },

        tab(key) {
            return this.tabs().find((tab) => tab.dataset.tab === key) ?? null;
        },

        select(key, focus = false) {
            this.current = key;

            if (hash) {
                window.history.replaceState(window.history.state, '', `#tab-${encodeURIComponent(key)}`);
            }

            this.$nextTick(() => {
                const tab = this.tab(key);
                if (!tab) return;
                if (focus) tab.focus();
                // Keep the tab in view inside its scrolling strip without moving the page.
                const strip = tab.closest('.overflow-x-auto');
                if (strip && strip.scrollWidth > strip.clientWidth) {
                    const left = tab.offsetLeft - strip.offsetLeft;
                    if (left < strip.scrollLeft || left + tab.offsetWidth > strip.scrollLeft + strip.clientWidth) {
                        strip.scrollTo({ left: left - 16, behavior: 'smooth' });
                    }
                }
            });
        },

        keydown(event) {
            const tabs = this.tabs();
            const index = tabs.findIndex((tab) => tab.dataset.tab === this.current);
            const moves = {
                ArrowRight: (index + 1) % tabs.length,
                ArrowLeft: (index - 1 + tabs.length) % tabs.length,
                Home: 0,
                End: tabs.length - 1,
            };

            if (!(event.key in moves) || tabs.length === 0) return;

            event.preventDefault();
            this.select(tabs[moves[event.key]].dataset.tab, true);
        },
    }));
}
