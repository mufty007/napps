/**
 * Event check-in desk (modules/Announcements/resources/views/events/desk.blade.php).
 *
 *   x-data="eventDesk({ people, checkUrl, undoUrl, walkInUrl, open })"
 *
 * The list is filtered in the browser (works offline once loaded); checking
 * in, undoing and walk-ins post to the server and update the row in place.
 * "Scan pass" uses the phone camera through the browser's BarcodeDetector
 * (Chrome on Android and desktop). Where that is missing, helpers scan the
 * attendee's pass with the phone's own camera app instead: it opens the same
 * signed link, which checks them in.
 */

import { ajax } from './ajax';

const digits = (value) => String(value ?? '').replace(/\D+/g, '');

export function registerEvents(Alpine) {
    Alpine.data('eventDesk', (options = {}) => ({
        people: options.people ?? [],
        query: '',
        show: 'all', // all | waiting | arrived
        busy: {},
        open: Boolean(options.open),
        walkIn: false,
        walkInPhone: '',
        walkInBusy: false,
        walkInError: '',
        scanning: false,
        scanSupported: 'BarcodeDetector' in window && Boolean(navigator.mediaDevices?.getUserMedia),
        scanError: '',
        last: null, // { state, name, time, message }
        stream: null,
        lastCode: '',

        get arrived() {
            return this.people.filter((p) => p.checkedIn).length;
        },

        get expected() {
            return this.people.filter((p) => p.status === 'going' || p.checkedIn).length;
        },

        get percent() {
            return this.expected ? Math.min(100, Math.round((this.arrived / this.expected) * 100)) : 0;
        },

        get filtered() {
            const q = this.query.trim().toLowerCase();
            const qDigits = digits(q);

            return this.people.filter((p) => {
                if (this.show === 'arrived' && !p.checkedIn) return false;
                if (this.show === 'waiting' && p.checkedIn) return false;
                if (!q) return true;

                return p.name.toLowerCase().includes(q) || (qDigits.length >= 3 && digits(p.phone).includes(qDigits.slice(-4)));
            });
        },

        url(template, id) {
            return template.replace('__USER__', id);
        },

        mark(result) {
            const person = this.people.find((p) => p.id === result.id);
            if (person) {
                person.checkedIn = result.time;
            } else if (result.person) {
                this.people.unshift(result.person);
            }
            this.last = result;
            window.toast?.(result.message, result.state === 'ok' ? 'success' : 'info');
        },

        async check(person) {
            if (!this.open || this.busy[person.id]) return;
            this.busy[person.id] = true;
            try {
                this.mark(await ajax(this.url(options.checkUrl, person.id), { method: 'POST' }));
            } catch (error) {
                window.toast?.(error.message, 'danger');
            } finally {
                delete this.busy[person.id];
            }
        },

        async undo(person) {
            if (this.busy[person.id]) return;
            this.busy[person.id] = true;
            try {
                await ajax(this.url(options.undoUrl, person.id), { method: 'DELETE' });
                person.checkedIn = null;
                person.method = null;
                window.toast?.(`${person.name}: check-in undone.`, 'info');
            } catch (error) {
                window.toast?.(error.message, 'danger');
            } finally {
                delete this.busy[person.id];
            }
        },

        async addWalkIn() {
            if (this.walkInBusy || !this.walkInPhone.trim()) return;
            this.walkInBusy = true;
            this.walkInError = '';
            try {
                const body = new FormData();
                body.append('phone', this.walkInPhone);
                this.mark(await ajax(options.walkInUrl, { method: 'POST', body }));
                this.walkInPhone = '';
                this.walkIn = false;
            } catch (error) {
                this.walkInError = error.message;
            } finally {
                this.walkInBusy = false;
            }
        },

        async startScan() {
            this.scanError = '';
            this.last = null;
            if (!this.scanSupported) return;

            try {
                this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
            } catch {
                this.scanError = 'Camera permission was refused. Allow the camera for this site, or scan with your phone’s camera app.';
                return;
            }

            this.scanning = true;
            await this.$nextTick();
            const video = this.$refs.video;
            video.srcObject = this.stream;
            await video.play().catch(() => {});

            const detector = new window.BarcodeDetector({ formats: ['qr_code'] });
            const loop = async () => {
                if (!this.scanning) return;
                try {
                    const codes = await detector.detect(video);
                    const code = codes[0]?.rawValue;
                    if (code && code !== this.lastCode) {
                        this.lastCode = code;
                        await this.handleCode(code);
                        setTimeout(() => (this.lastCode = ''), 2500);
                    }
                } catch {
                    /* frame not ready */
                }
                if (this.scanning) setTimeout(loop, 250);
            };
            loop();
        },

        stopScan() {
            this.scanning = false;
            this.stream?.getTracks().forEach((track) => track.stop());
            this.stream = null;
        },

        async handleCode(code) {
            let url;
            try {
                url = new URL(code);
            } catch {
                this.scanError = 'That is not an event pass.';
                return;
            }

            if (url.origin !== window.location.origin || !/\/events\/[^/]+\/check-in\/\d+/.test(url.pathname)) {
                this.scanError = 'That QR code is not a pass for this site.';
                return;
            }

            this.scanError = '';
            try {
                const result = await ajax(url.toString(), { method: 'GET' });
                this.mark(result);
                window.navigator.vibrate?.(80);
            } catch (error) {
                this.scanError = error.status === 403 ? 'That pass is not valid for this event, or it has expired.' : error.message;
            }
        },

        destroy() {
            this.stopScan();
        },
    }));

    // Share a page: device share sheet where available, else copy the link.
    // `panel` drives the floating share menu on article pages.
    Alpine.data('shareLink', ({ url, title }) => ({
        copied: false,
        panel: false,
        async share() {
            if (navigator.share) {
                try {
                    await navigator.share({ url, title });
                    return;
                } catch {
                    /* closed */
                }
            }
            await this.copy();
        },
        async copy() {
            try {
                await navigator.clipboard.writeText(url);
                this.copied = true;
                window.toast?.('Link copied.', 'success');
                setTimeout(() => (this.copied = false), 2000);
            } catch {
                window.toast?.('Copy the link from the address bar to share it.', 'info');
            }
        },
    }));
}
