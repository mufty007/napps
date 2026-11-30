/**
 * Community Alpine components. Everything degrades to plain forms without JS.
 *
 *   likeButton(liked, count)  - like a post without reloading the page
 *   chatRoom(options)         - live chat: Reverb when configured, polling
 *                               otherwise; offline outbox; typing; "Seen";
 *                               photo attachments (sent as multipart).
 */
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

async function request(url, options = {}) {
    const response = await fetch(url, {
        credentials: 'same-origin',
        ...options,
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest', ...(options.headers ?? {}) },
    });
    if (!response.ok) throw new Error(`HTTP ${response.status}`);
    return response.json();
}

const store = {
    get(key, fallback) { try { return JSON.parse(localStorage.getItem(key)) ?? fallback; } catch { return fallback; } },
    set(key, value) { try { localStorage.setItem(key, JSON.stringify(value)); } catch { /* private mode */ } },
};

export function registerCommunity(Alpine) {
    Alpine.data('likeButton', (liked = false, count = 0) => ({
        liked,
        count,
        async toggle(form) {
            this.liked = !this.liked;
            this.count += this.liked ? 1 : -1;
            try {
                const data = await request(form.action, { method: 'POST' });
                this.liked = data.liked;
                this.count = data.count;
            } catch {
                form.submit(); // fall back to a normal post
            }
        },
    }));

    // Post a comment or reply in place and insert the rendered result.
    Alpine.data('commentForm', () => ({
        busy: false,
        async submit(form) {
            if (this.busy) return;
            this.busy = true;
            try {
                const data = await request(form.action, { method: 'POST', body: new FormData(form) });
                document.getElementById(form.dataset.target)?.insertAdjacentHTML('beforeend', data.html);
                form.reset();
                this.$dispatch('comment-added');
            } catch {
                form.submit();
            } finally {
                this.busy = false;
            }
        },
    }));

    // Vote / close a poll in place; the server returns the re-rendered card.
    Alpine.data('pollCard', ({ editing = false } = {}) => ({
        editing,
        busy: false,
        error: '',
        async submit(form) {
            if (this.busy) return;
            this.busy = true;
            this.error = '';
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(form),
                });
                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    this.error = Object.values(data.errors ?? {})[0]?.[0] ?? data.message ?? 'Something went wrong.';
                    return;
                }
                (form.closest('[data-poll]') ?? this.$root).outerHTML = data.html;
            } catch {
                form.submit();
            } finally {
                this.busy = false;
            }
        },
    }));

    Alpine.data('chatRoom', (options) => ({
        lastId: options.lastId,
        seenUpTo: options.seenUpTo,
        draft: store.get(`napps.chat.draft.${options.id}`, ''),
        outbox: store.get(`napps.chat.outbox.${options.id}`, []),
        sending: false,
        photo: null,
        photoUrl: '',
        photoName: '',
        error: '',
        whoIsTyping: '',
        typingTimer: null,
        lastTypedAt: 0,
        channel: null,
        destroyed: false,

        get queued() { return this.outbox.length; },

        get seenLabel() {
            const mine = [...this.$refs.list.querySelectorAll('li[data-mine][data-id]')];
            const last = mine.length ? Number(mine[mine.length - 1].dataset.id) : null;
            if (last === null || this.seenUpTo === null || this.seenUpTo === undefined) return '';
            return this.seenUpTo >= last ? 'Seen' : '';
        },

        init() {
            this.regroup();
            this.scrollDown(true);
            this.$watch('draft', (value) => store.set(`napps.chat.draft.${options.id}`, value));
            // Page-level listeners are removed in destroy(): with soft navigation
            // (navigate.js) the chat can leave the page without a reload.
            this.onOnline = () => this.flush();
            window.addEventListener('online', this.onOnline);
            if (this.outbox.length) this.flush();

            // Poll while the tab is visible (slower when hidden). Reverb, when
            // configured, makes updates instant; polling stays as a safety net.
            // Quiet chats back off from 4s to 20s so an idle tab costs little;
            // new messages, sending or typing bring it back to 4s.
            this.quietPolls = 0;
            const delay = () => {
                if (document.hidden) return 30000;
                if (this.channel) return 20000;
                return Math.min(20000, 4000 * (1 + Math.floor(this.quietPolls / 3)));
            };
            const tick = async () => {
                if (this.destroyed) return;
                const found = await this.fetchNew();
                this.quietPolls = found ? 0 : this.quietPolls + 1;
                if (!this.destroyed) this.timer = setTimeout(tick, delay());
            };
            this.timer = setTimeout(tick, 4000);
            this.wake = () => {
                if (this.destroyed) return;
                this.quietPolls = 0;
                clearTimeout(this.timer);
                this.timer = setTimeout(tick, 4000);
            };
            this.onVisible = () => { if (!document.hidden) this.wake(); };
            document.addEventListener('visibilitychange', this.onVisible);

            if (options.realtime && window.connectEcho) {
                window.connectEcho().then((echo) => {
                    this.channel = echo.private(`community.conversation.${options.id}`)
                        .listen('.message.posted', () => this.fetchNew())
                        .listenForWhisper('typing', (e) => this.showTyping(e.name));
                }).catch(() => {});
            }
        },

        destroy() {
            this.destroyed = true;
            clearTimeout(this.timer);
            clearTimeout(this.typingTimer);
            window.removeEventListener('online', this.onOnline);
            document.removeEventListener('visibilitychange', this.onVisible);
            if (this.channel && window.Echo) window.Echo.leave(`community.conversation.${options.id}`);
        },

        nearBottom() {
            const s = this.$refs.scroller;
            return s.scrollHeight - s.scrollTop - s.clientHeight < 120;
        },

        scrollDown(force = false) {
            if (force || this.nearBottom()) this.$nextTick(() => { this.$refs.scroller.scrollTop = this.$refs.scroller.scrollHeight; });
        },

        append(html) {
            this.$refs.list.querySelector('[data-empty]')?.remove();
            const stick = this.nearBottom();
            const template = document.createElement('template');
            template.innerHTML = html.trim();
            template.content.querySelectorAll('li[data-id]').forEach((li) => {
                if (this.$refs.list.querySelector(`li[data-id="${li.dataset.id}"]`)) return;
                const days = this.$refs.list.querySelectorAll('li[data-day]:not([data-id])');
                if (li.dataset.day && days[days.length - 1]?.dataset.day !== li.dataset.day) {
                    this.$refs.list.appendChild(this.dayDivider(li.dataset.day));
                }
                this.$refs.list.appendChild(li);
            });
            this.regroup();
            if (stick) this.scrollDown(true);
        },

        // Slack-style runs: the same person within five minutes shares one header.
        regroup() {
            let previous = null;
            this.$refs.list.querySelectorAll(':scope > li').forEach((li) => {
                if (!li.dataset.id) { previous = null; return; }
                const compact = previous !== null
                    && previous.dataset.sender === li.dataset.sender
                    && Number(li.dataset.at) - Number(previous.dataset.at) < 300;
                li.toggleAttribute('data-compact', compact);
                previous = li;
            });
        },

        dayDivider(day) {
            const li = document.createElement('li');
            li.dataset.day = day;
            li.setAttribute('role', 'separator');
            li.className = 'relative my-4 flex justify-center';
            li.innerHTML = '<span class="absolute inset-x-0 top-1/2 h-px bg-line" aria-hidden="true"></span><span class="relative rounded-full border border-line bg-white px-3 py-1 text-xs font-semibold text-ink"></span>';
            li.lastElementChild.textContent = options.labels?.today ?? 'Today';
            li.setAttribute('aria-label', li.lastElementChild.textContent);
            return li;
        },

        // Returns true when new messages arrived (the poller uses it to back off).
        async fetchNew() {
            try {
                const data = await request(`${options.pollUrl}?after=${this.lastId}`);
                if (data.html) this.append(data.html);
                this.lastId = Math.max(this.lastId, data.last_id ?? 0);
                this.seenUpTo = data.seen_up_to;
                return Boolean(data.html);
            } catch {
                return false; // offline: try again on the next tick
            }
        },

        pickPhoto(event) {
            const file = event.target.files?.[0];
            this.error = '';
            if (!file) return;
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                this.error = options.messages.notImage;
            } else if (file.size > options.photoMaxKb * 1024) {
                this.error = options.messages.tooBig;
            } else {
                this.clearPhoto(false);
                this.photo = file;
                this.photoName = file.name;
                this.photoUrl = URL.createObjectURL(file);
                this.$refs.input.focus();
                return;
            }
            event.target.value = '';
        },

        clearPhoto(resetInput = true) {
            if (this.photoUrl) URL.revokeObjectURL(this.photoUrl);
            this.photo = null;
            this.photoUrl = '';
            this.photoName = '';
            if (resetInput && this.$refs.photo) this.$refs.photo.value = '';
        },

        async send() {
            const body = this.draft.trim();
            if ((!body && !this.photo) || this.sending) return;
            this.sending = true;
            this.error = '';
            this.wake?.(); // replies usually follow quickly

            // Photos go straight up (too big for the offline outbox).
            if (this.photo) {
                const form = new FormData();
                form.append('body', body);
                form.append('photo', this.photo);
                try {
                    await this.post(form);
                    this.draft = '';
                    this.clearPhoto();
                } catch {
                    this.error = options.messages.failed;
                } finally {
                    this.sending = false;
                }
                return;
            }

            this.draft = '';
            try {
                await this.post(body);
            } catch {
                this.outbox.push(body);
                store.set(`napps.chat.outbox.${options.id}`, this.outbox);
            } finally {
                this.sending = false;
                this.$refs.input.focus();
            }
        },

        async post(payload) {
            const multipart = payload instanceof FormData;
            const data = await request(options.sendUrl, {
                method: 'POST',
                headers: { ...(multipart ? {} : { 'Content-Type': 'application/json' }), 'X-Socket-ID': window.Echo?.socketId?.() ?? '' },
                body: multipart ? payload : JSON.stringify({ body: payload }),
            });
            this.append(data.html);
            this.lastId = Math.max(this.lastId, data.id);
            this.scrollDown(true);
        },

        async flush() {
            while (this.outbox.length && navigator.onLine !== false) {
                try {
                    await this.post(this.outbox[0]);
                    this.outbox.shift();
                    store.set(`napps.chat.outbox.${options.id}`, this.outbox);
                } catch { break; }
            }
        },

        typed() {
            if (this.quietPolls > 2) this.wake?.(); // someone is active here: poll briskly again
            if (!options.typing || !this.channel || Date.now() - this.lastTypedAt < 2500) return;
            this.lastTypedAt = Date.now();
            this.channel.whisper('typing', { name: document.querySelector('[data-user-name]')?.dataset.userName ?? 'Someone' });
        },

        showTyping(name) {
            this.whoIsTyping = name;
            clearTimeout(this.typingTimer);
            this.typingTimer = setTimeout(() => { this.whoIsTyping = ''; }, 3500);
        },
    }));
}
