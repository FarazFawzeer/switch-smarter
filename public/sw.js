/*
 * SWITCH app worker — kept deliberately small and safe.
 *  - Pages and data are NEVER cached (they are private and must always be live);
 *    if a page can't load because there is no connection, a clean "You're offline" screen is shown.
 *  - The app's own CSS / JS / images are kept on the phone (refreshed in the background),
 *    so screens open faster on a weak signal. Their URLs carry ?v=… so a new upload is picked up.
 * Bump VERSION to drop everything cached by an older worker.
 */
const VERSION = 'v1';
const STATIC = 'ss-static-' + VERSION;
const SCOPE = self.registration.scope;
const OFFLINE = SCOPE + 'offline.html';
const PRECACHE = [OFFLINE, SCOPE + 'images/app/icon-192.png'];

self.addEventListener('install', event => {
    event.waitUntil(caches.open(STATIC).then(c => c.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys()
            .then(keys => Promise.all(keys.filter(k => k.startsWith('ss-static-') && k !== STATIC).map(k => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

const isStatic = url =>
    url.origin === location.origin &&
    url.href.startsWith(SCOPE) &&
    /\/(css|js|images|build|fonts)\//.test(url.pathname) &&
    /\.(css|js|png|jpe?g|svg|webp|gif|ico|woff2?)$/i.test(url.pathname);

self.addEventListener('fetch', event => {
    const req = event.request;
    if (req.method !== 'GET') return;

    // pages: always from the network; offline screen only when there is no connection
    if (req.mode === 'navigate') {
        event.respondWith(fetch(req).catch(() => caches.match(OFFLINE)));
        return;
    }

    // the app's own static files: answer from the phone, refresh in the background
    const url = new URL(req.url);
    if (!isStatic(url)) return;
    event.respondWith(
        caches.open(STATIC).then(cache =>
            cache.match(req).then(hit => {
                const fresh = fetch(req).then(res => {
                    if (res && res.ok && res.type === 'basic') {
                        const copy = res.clone();
                        // keep one copy per file: drop older ?v=… versions of the same file
                        cache.keys().then(keys => Promise.all(keys
                            .filter(k => { const u = new URL(k.url); return u.pathname === url.pathname && u.search !== url.search; })
                            .map(k => cache.delete(k)))).then(() => cache.put(req, copy));
                    }
                    return res;
                }).catch(() => hit);
                return hit || fresh;
            })
        )
    );
});
