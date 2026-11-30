/**
 * Soft navigation for the signed-in shell (every role).
 *
 * Links and GET forms load the next page with fetch and swap the shell's
 * regions ([data-nav-region] elements with an id: sidebar nav, top bar, main,
 * bottom bar, flash messages) in place. CSS and JS are never re-downloaded or
 * re-parsed, the sidebar keeps its scroll, and Alpine initialises the new
 * markup on its own. Pages that only change their query string (tabs, filters,
 * sorting) keep the scroll position, so switching a tab halfway down a page
 * does not jump to the top.
 *
 * Form posts go through fetch too: a redirect comes back as X-Napps-Location
 * (App\Http\Middleware\SoftNavigation) and the next page is swapped in, so
 * saving, approving or commenting never reloads the whole app.
 *
 * Anything unusual (another layout, a download, an error, new assets after a
 * deploy) falls back to a normal page load, so the app keeps working without
 * this file. Opt a link or form out with data-no-nav.
 */

const SKIP_PATH = /\/(documents|photo|export|certificates|receipts|qr-code|download)(\/|$)|\.(pdf|csv|xlsx?|zip|png|jpe?g|webp)$/i;
// GET links that change something when opened (mark read, check in) are never warmed early.
const NO_PREFETCH = /\/(open|check-in|callback|logout)(\/|$)|\/community\/chat\/\d+/i;
const PREFETCH_TTL = 15000;

const prefetched = new Map(); // url -> { at, promise }
let controller = null;
let shellSignature = '';
let displayed = '';

const withoutHash = (href) => href.split('#')[0];

const regions = (root) => [...root.querySelectorAll('[data-nav-region][id]')];

function signature(doc) {
    // The shell marker plus the asset URLs: a deploy or a different layout means a full load.
    const shell = doc.querySelector('meta[name="napps-shell"]')?.content ?? '';
    const assets = [...doc.querySelectorAll('head script[src], head link[rel="stylesheet"]')]
        .map((el) => el.getAttribute('src') ?? el.getAttribute('href'))
        .join('|');

    return shell ? `${shell}::${assets}` : '';
}

function eligibleUrl(url) {
    if (url.origin !== window.location.origin) return false;
    if (SKIP_PATH.test(url.pathname)) return false;
    // Same page with only a #hash change: let the browser scroll.
    if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return false;

    return true;
}

function eligibleLink(link, event) {
    if (!link || !link.href || link.hasAttribute('download') || link.closest('[data-no-nav]')) return false;
    if (link.target && link.target !== '_self') return false;
    if (event && (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey)) return false;
    if ((link.getAttribute('href') ?? '').startsWith('#')) return false;

    return eligibleUrl(new URL(link.href, window.location.href));
}

/** A thin gold bar along the top, shown only when a page takes a moment. */
function progress() {
    let bar = document.getElementById('nav-progress');
    if (!bar) {
        bar = document.createElement('div');
        bar.id = 'nav-progress';
        bar.setAttribute('aria-hidden', 'true');
        Object.assign(bar.style, {
            position: 'fixed', top: '0', left: '0', right: '0', height: '3px', zIndex: '70',
            pointerEvents: 'none', transformOrigin: 'left', transform: 'scaleX(0)', opacity: '0',
            background: 'var(--color-accent-400)', transition: 'transform 300ms ease-out, opacity 200ms ease-out',
        });
        document.body.appendChild(bar);
    }

    let timer = setTimeout(() => {
        bar.style.opacity = '1';
        bar.style.transform = 'scaleX(0.6)';
        timer = setTimeout(() => (bar.style.transform = 'scaleX(0.85)'), 700);
    }, 150); // fast pages never show the bar

    return () => {
        clearTimeout(timer);
        if (bar.style.opacity !== '1') return;
        bar.style.transform = 'scaleX(1)';
        setTimeout(() => {
            bar.style.opacity = '0';
            setTimeout(() => (bar.style.transform = 'scaleX(0)'), 250);
        }, 150);
    };
}

function request(url, signal, warm = false) {
    return fetch(url, {
        credentials: 'same-origin',
        // "Purpose: prefetch" keeps a warmed page out of Laravel's "previous URL".
        headers: { Accept: 'text/html', 'X-Napps-Nav': '1', ...(warm ? { Purpose: 'prefetch' } : {}) },
        signal,
    }).then(async (response) => {
        const type = response.headers.get('content-type') ?? '';
        if (!response.ok || !type.includes('text/html')) throw new Error('not a page');

        return { url: response.url || url, html: await response.text() };
    });
}

function fetchPage(url) {
    const hit = prefetched.get(url);
    if (hit && Date.now() - hit.at < PREFETCH_TTL) {
        prefetched.delete(url);
        return hit.promise;
    }

    controller?.abort();
    controller = new AbortController();

    return request(url, controller.signal);
}

function prefetch(url) {
    const hit = prefetched.get(url);
    if (hit && Date.now() - hit.at < PREFETCH_TTL) return;

    const promise = request(url, undefined, true);
    promise.catch(() => prefetched.delete(url));
    prefetched.set(url, { at: Date.now(), promise });
}

function announce(text) {
    let live = document.getElementById('nav-announcer');
    if (!live) {
        live = document.createElement('div');
        live.id = 'nav-announcer';
        live.className = 'sr-only';
        live.setAttribute('aria-live', 'polite');
        live.setAttribute('aria-atomic', 'true');
        document.body.appendChild(live);
    }
    live.textContent = text;
}

function rememberScroll() {
    window.history.replaceState({ ...(window.history.state ?? {}), napps: true, scroll: window.scrollY }, '');
}

/**
 * Put a fetched page into the shell. Returns false when it cannot be swapped
 * in (another layout, or new assets after a deploy) so the caller can load it
 * the ordinary way.
 *
 * @param {{ url: string, html: string }} page
 * @param {{ requested?: string, history?: 'push'|'replace'|false, keepScroll?: boolean, scrollTo?: number|null, focusHref?: string|null, focusName?: string|null }} options
 */
function render(page, options = {}) {
    const { requested = page.url, history: mode = 'push', keepScroll = false, scrollTo = null, focusHref = null, focusName = null } = options;
    const doc = new DOMParser().parseFromString(page.html, 'text/html');

    if (signature(doc) !== shellSignature) return false;

    const incoming = new Map(regions(doc).map((el) => [el.id, el]));
    const current = regions(document);

    if (current.length === 0 || current.some((el) => !incoming.has(el.id))) return false;

    const nav = document.querySelector('[data-nav-scroll]');
    const navScroll = nav?.scrollTop ?? 0;

    current.forEach((el) => el.replaceWith(document.importNode(incoming.get(el.id), true)));
    document.title = doc.title;

    const finalUrl = new URL(page.url, window.location.href);
    const asked = new URL(requested, window.location.href);
    if (!finalUrl.hash && asked.hash) finalUrl.hash = asked.hash;

    if (mode === 'push') window.history.pushState({ napps: true, scroll: 0 }, '', finalUrl);
    else if (mode === 'replace') window.history.replaceState({ napps: true, scroll: 0 }, '', finalUrl);

    displayed = withoutHash(window.location.href);

    const newNav = document.querySelector('[data-nav-scroll]');
    if (newNav) newNav.scrollTop = navScroll;

    // Close the phone "More" sheet if it was open.
    const shell = window.Alpine?.$data(document.body);
    if (shell && 'menu' in shell) shell.menu = false;

    const hashTarget = finalUrl.hash ? document.getElementById(decodeURIComponent(finalUrl.hash.slice(1))) : null;

    if (scrollTo !== null) {
        window.scrollTo({ top: scrollTo, behavior: 'instant' });
    } else if (hashTarget) {
        hashTarget.scrollIntoView();
    } else if (!keepScroll) {
        window.scrollTo({ top: 0, behavior: 'instant' });
    }

    // Keep keyboard focus where the person was (the tab or search box they used),
    // or take it to the first field with an error after a form post.
    const main = document.getElementById('main');
    const invalid = main?.querySelector('[aria-invalid="true"], .field-error');
    const target = invalid
        || (focusHref && main?.querySelector(`a[href="${CSS.escape(focusHref)}"]`))
        || (focusName && main?.querySelector(`[name="${CSS.escape(focusName)}"]`));

    if (target) {
        target.focus({ preventScroll: !invalid });
        if (!invalid && focusName && typeof target.setSelectionRange === 'function' && /^(text|search)$/.test(target.type)) {
            const end = target.value.length;
            target.setSelectionRange(end, end);
        }
    } else if (!keepScroll && main) {
        main.focus({ preventScroll: true });
        announce(doc.title);
    }

    document.dispatchEvent(new CustomEvent('napps:navigated', { detail: { url: finalUrl.toString() } }));

    return true;
}

/**
 * Load a URL into the shell.
 *
 * @param {string} url
 * @param {{ history?: 'push'|'replace'|false, keepScroll?: boolean, scrollTo?: number|null, focusHref?: string|null, focusName?: string|null }} options
 */
export async function visit(url, options = {}) {
    const done = progress();
    rememberScroll(); // for the Back button

    let page;
    try {
        page = await fetchPage(url);
    } catch (error) {
        done();
        if (error?.name !== 'AbortError') window.location.href = url;
        return;
    }

    const swapped = render(page, { ...options, requested: url });
    done();

    if (!swapped) window.location.href = page.url;
}

function samePage(url) {
    return url.pathname === window.location.pathname;
}

function inPagination(link) {
    return Boolean(link.closest('nav[role="navigation"], [data-pagination]'));
}

function filenameFrom(disposition) {
    const match = /filename\*=UTF-8''([^;]+)|filename="?([^";]+)"?/i.exec(disposition ?? '');
    return match ? decodeURIComponent(match[1] ?? match[2]) : 'download';
}

function setBusy(form, submitter, busy) {
    form.toggleAttribute('data-busy', busy);
    form.setAttribute('aria-busy', busy ? 'true' : 'false');
    form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]').forEach((button) => {
        if (busy) {
            button.dataset.wasDisabled = button.disabled ? '1' : '';
            button.disabled = true;
        } else if (button.dataset.wasDisabled !== '1') {
            button.disabled = false;
        }
    });
    submitter?.toggleAttribute('data-loading', busy);
}

/**
 * Post a form with fetch. Redirects come back as X-Napps-Location and load
 * like a link; a page that comes back directly is swapped in; a file is saved.
 * The form is never sent twice.
 */
async function submitForm(form, submitter) {
    if (form.hasAttribute('data-busy')) return;

    const action = new URL(form.getAttribute('action') || window.location.href, window.location.href);
    const body = new FormData(form, submitter ?? undefined);
    const before = window.location.href;
    const done = progress();

    rememberScroll();
    setBusy(form, submitter, true);

    let response;
    try {
        response = await fetch(action, {
            method: 'POST',
            body,
            credentials: 'same-origin',
            headers: { Accept: 'text/html, application/xhtml+xml', 'X-Napps-Nav': '1' },
        });
    } catch {
        done();
        setBusy(form, submitter, false);
        window.toast?.('Could not reach the server. Check your connection and try again.', 'danger');
        return;
    }

    prefetched.clear();
    const location = response.headers.get('X-Napps-Location');

    if (location) {
        done();
        const next = new URL(location, window.location.href);
        const stay = withoutHash(next.href) === withoutHash(before);
        if (next.origin !== window.location.origin || (!stay && !eligibleUrl(next))) {
            window.location.href = next.href;
            return;
        }
        await visit(next.href, { history: stay ? 'replace' : 'push', keepScroll: samePage(next) });
        return;
    }

    if (response.status === 419) {
        done();
        window.toast?.('Your session expired. Reloading the page…', 'warning');
        setTimeout(() => window.location.reload(), 1200);
        return;
    }

    const type = response.headers.get('content-type') ?? '';
    const disposition = response.headers.get('content-disposition') ?? '';

    if (response.ok && (disposition.includes('attachment') || !type.includes('text/html'))) {
        const blob = await response.blob();
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = filenameFrom(disposition);
        document.body.appendChild(link);
        link.click();
        setTimeout(() => {
            URL.revokeObjectURL(link.href);
            link.remove();
        }, 1000);
        done();
        setBusy(form, submitter, false);
        return;
    }

    const html = await response.text();
    const swapped = response.ok && render({ url: before, html }, { history: false, keepScroll: true });
    done();

    if (swapped) return;

    setBusy(form, submitter, false);

    if (response.ok) {
        // A page from another layout: show it as the browser would have.
        document.open();
        document.write(html);
        document.close();
        return;
    }

    window.toast?.(
        {
            403: 'You do not have permission to do that.',
            404: 'That item no longer exists.',
            413: 'That file is too large.',
            429: 'Too many attempts. Wait a moment and try again.',
        }[response.status] ?? 'Something went wrong. Please try again.',
        'danger',
    );
}

export function registerNavigate() {
    shellSignature = signature(document);
    if (!shellSignature || !window.history?.pushState || !window.fetch || !window.DOMParser) return;

    window.history.scrollRestoration = 'manual';
    displayed = withoutHash(window.location.href);
    rememberScroll();

    document.addEventListener('click', (event) => {
        const link = event.target.closest?.('a[href]');
        if (!eligibleLink(link, event)) return;

        event.preventDefault();
        const url = new URL(link.href, window.location.href);
        const same = samePage(url);
        const paged = same && inPagination(link);

        visit(url.toString(), {
            keepScroll: same && !paged,
            focusHref: same ? link.getAttribute('href') : null,
        }).then(() => {
            if (paged) document.getElementById('main')?.scrollIntoView({ block: 'start' });
        });
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || event.defaultPrevented) return;
        if (form.closest('[data-no-nav]') || (form.target && form.target !== '_self')) return;

        const method = (form.getAttribute('method') ?? 'get').toLowerCase();
        const action = new URL(form.getAttribute('action') || window.location.href, window.location.href);
        if (action.origin !== window.location.origin) return;

        // Posts (save, approve, comment…) stay on the page.
        if (method === 'post') {
            event.preventDefault();
            submitForm(form, event.submitter);
            return;
        }

        // GET forms (search boxes, filter bars) load like a link.
        if (!eligibleUrl(action)) return;

        const data = new FormData(form, event.submitter ?? undefined);
        action.search = new URLSearchParams([...data].filter(([, value]) => typeof value === 'string')).toString();
        action.hash = '';

        event.preventDefault();
        const active = document.activeElement;
        visit(action.toString(), {
            keepScroll: samePage(action),
            focusName: form.contains(active) && active?.name ? active.name : null,
        });
    });

    // Selects and checkboxes in [data-auto-submit] forms apply straight away.
    document.addEventListener('change', (event) => {
        const form = event.target.closest?.('form[data-auto-submit]');
        if (form && event.target.matches('select, input[type="checkbox"], input[type="radio"], input[type="date"]')) {
            form.requestSubmit();
        }
    });

    // Warm the next page while the pointer rests on a link (or a finger lands on it).
    let hoverTimer = null;
    const warm = (event) => {
        const link = event.target.closest?.('a[href]');
        if (!eligibleLink(link) || link.dataset.prefetch === 'false') return;
        const url = new URL(link.href, window.location.href);
        if (url.href === window.location.href || NO_PREFETCH.test(url.pathname)) return;
        clearTimeout(hoverTimer);
        hoverTimer = setTimeout(() => prefetch(url.toString()), event.type === 'touchstart' ? 0 : 90);
    };
    document.addEventListener('mouseover', warm, { passive: true });
    document.addEventListener('touchstart', warm, { passive: true });
    document.addEventListener('mouseout', () => clearTimeout(hoverTimer), { passive: true });

    window.addEventListener('popstate', (event) => {
        if (!event.state?.napps) return;
        // Back from a #hash on the same page: the content is already here.
        if (withoutHash(window.location.href) === displayed) {
            window.scrollTo({ top: event.state.scroll ?? 0, behavior: 'instant' });
            return;
        }
        visit(window.location.href, { history: false, scrollTo: event.state.scroll ?? 0 });
    });

    // In-place updates elsewhere (likes, comments, ajax forms) make warmed pages stale.
    document.addEventListener('napps:changed', () => prefetched.clear());
    // A component swapped part of the page and changed the URL itself (ajaxFilter).
    document.addEventListener('napps:displayed', () => (displayed = withoutHash(window.location.href)));
}
