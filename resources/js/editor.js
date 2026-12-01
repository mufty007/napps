/**
 * mdEditor: a plain <textarea> with a small Markdown toolbar (bold, italic,
 * heading, lists, quote, link) and a Preview tab rendered by the server
 * (route markdown.preview), so what authors see is exactly what readers get.
 * Without JS it is still a working textarea.
 */

import { ajax } from './ajax';

export function registerEditor(Alpine) {
    Alpine.data('mdEditor', ({ previewUrl, empty = 'Nothing to preview yet.' } = {}) => ({
        tab: 'write',
        html: '',
        busy: false,
        failed: false,

        get field() {
            return this.$refs.input;
        },

        /** Wrap the selection: **bold**, _italic_. */
        wrap(before, after = before, placeholder = 'text') {
            const el = this.field;
            const { selectionStart: start, selectionEnd: end, value } = el;
            const picked = value.slice(start, end) || placeholder;
            this.replace(start, end, before + picked + after, start + before.length, start + before.length + picked.length);
        },

        /** Prefix every selected line: "## ", "- ", "1. ", "> ". */
        lines(marker) {
            const el = this.field;
            const { value } = el;
            const start = value.lastIndexOf('\n', el.selectionStart - 1) + 1;
            let end = value.indexOf('\n', el.selectionEnd);
            if (end === -1) end = value.length;

            const block = value
                .slice(start, end)
                .split('\n')
                .map((line, i) => {
                    const clean = line.replace(/^(#{1,6}\s|[-*]\s|\d+\.\s|>\s)/, '');
                    return (marker === '1. ' ? `${i + 1}. ` : marker) + clean;
                })
                .join('\n');

            this.replace(start, end, block, start, start + block.length);
        },

        link() {
            const el = this.field;
            const { selectionStart: start, selectionEnd: end, value } = el;
            const label = value.slice(start, end) || 'link text';
            const text = `[${label}](https://)`;
            // Select the URL part so it can be typed over.
            const urlStart = start + label.length + 3;
            this.replace(start, end, text, urlStart, urlStart + 8);
        },

        replace(start, end, text, selStart, selEnd) {
            const el = this.field;
            el.focus();
            // execCommand keeps the browser's undo history; fall back to setRangeText.
            el.setSelectionRange(start, end);
            if (!document.execCommand?.('insertText', false, text)) {
                el.setRangeText(text, start, end, 'end');
                el.dispatchEvent(new Event('input', { bubbles: true }));
            }
            el.setSelectionRange(selStart, selEnd);
        },

        keydown(event) {
            if (!(event.ctrlKey || event.metaKey)) return;
            const key = event.key.toLowerCase();
            if (key === 'b') {
                event.preventDefault();
                this.wrap('**');
            } else if (key === 'i') {
                event.preventDefault();
                this.wrap('_');
            } else if (key === 'k') {
                event.preventDefault();
                this.link();
            }
        },

        async preview() {
            this.tab = 'preview';
            const body = this.field.value.trim();
            if (!body) {
                this.html = `<p class="text-muted">${empty}</p>`;
                return;
            }
            this.busy = true;
            this.failed = false;
            try {
                const form = new FormData();
                form.append('body', body);
                const data = await ajax(previewUrl, { method: 'POST', body: form });
                this.html = data.html;
            } catch {
                this.failed = true;
            } finally {
                this.busy = false;
            }
        },

        write() {
            this.tab = 'write';
            this.$nextTick(() => this.field.focus());
        },
    }));
}
