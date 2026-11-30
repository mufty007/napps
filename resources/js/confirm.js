/**
 * App-wide confirm dialog (from the Ta'aleem kit). Never use the browser's
 * confirm(): forms opt in with data-confirm="…" and optional
 * data-confirm-title / data-confirm-action / data-confirm-tone="danger|brand".
 * Scripts can also dispatch: $dispatch('ask-confirm', { form, title, message, action, tone }).
 */
export function registerConfirm(Alpine) {
    Alpine.data('confirmDialog', (defaults = {}) => ({
        open: false,
        title: '',
        message: '',
        action: '',
        tone: 'danger',
        form: null,

        init() {
            this.listener = (event) => this.ask(event.detail ?? {});
            window.addEventListener('ask-confirm', this.listener);
        },

        destroy() {
            window.removeEventListener('ask-confirm', this.listener);
        },

        ask({ form = null, title = null, message = null, action = null, tone = null } = {}) {
            this.form = form instanceof HTMLFormElement ? form : null;
            this.title = title || this.form?.dataset.confirmTitle || defaults.title || 'Are you sure?';
            this.message = message || this.form?.dataset.confirm || defaults.message || '';
            this.action = action || this.form?.dataset.confirmAction || defaults.action || 'Continue';
            this.tone = tone || this.form?.dataset.confirmTone || 'danger';
            this.open = true;
        },

        cancel() {
            this.open = false;
            this.form = null;
        },

        proceed() {
            const form = this.form;
            this.open = false;
            this.form = null;
            if (!form) return;
            form.dataset.confirmed = '1';
            form.requestSubmit();
        },
    }));

    // Intercept submits on forms with data-confirm until the person confirms.
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) return;
        if (form.dataset.confirmed === '1') {
            delete form.dataset.confirmed; // ask again next time
            return;
        }
        event.preventDefault();
        event.stopImmediatePropagation();
        window.dispatchEvent(new CustomEvent('ask-confirm', { detail: { form } }));
    }, true);
}
