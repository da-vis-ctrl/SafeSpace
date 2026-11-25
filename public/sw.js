/*
 * SafeSpace service worker.
 *
 * Privacy rule: pages are NEVER cached. Posts, chats, journals and counselling
 * messages must not be left on a shared or borrowed phone. Only these public,
 * unchanging files are stored: the fonts, the icons and the offline notice.
 */
const CACHE = 'safespace-static-v2';
const STATIC_FILES = [
    '/offline.html',
    '/safety-kit.html',
    '/icons/safespace.svg',
    '/icons/icon-192.png',
    '/fonts/AtkinsonHyperlegible-Regular.woff2',
    '/fonts/AtkinsonHyperlegible-Bold.woff2',
    '/fonts/AtkinsonHyperlegible-Italic.woff2',
];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(STATIC_FILES)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    // Pages: always from the network. If there's no connection, show the offline notice.
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match('/offline.html')));
        return;
    }

    // Fonts and icons: from the cache first (they never change).
    if (STATIC_FILES.includes(url.pathname)) {
        event.respondWith(caches.match(request).then((hit) => hit || fetch(request)));
    }
    // Everything else goes straight to the network and is not stored.
});
