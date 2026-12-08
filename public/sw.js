const CACHE_NAME = 'simon-pc-pwa-v4';
const OFFLINE_URL = '/offline.html';
const PRECACHE_ASSETS = [
    OFFLINE_URL,
    '/manifest.json',
    '/img/simon-pc-logo.png',
    '/img/pwa-192.png',
    '/img/pwa-512.png',
    '/assets/css/style.css',
    '/assets/css/dashboard.css',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE_ASSETS))
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(
                keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))
            )
        )
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') {
        return;
    }

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    // Never cache live AJAX, API, or agent downloads
    if (
        url.pathname.startsWith('/ajax/') ||
        url.pathname.startsWith('/api/') ||
        url.pathname.startsWith('/agent/')
    ) {
        return;
    }

    // HTML navigation: Network-First with offline fallback
    if (req.mode === 'navigate') {
        event.respondWith(
            fetch(req).catch(() => caches.match(OFFLINE_URL))
        );
        return;
    }

    // JS & CSS assets: Network-First (bypass stale HTTP cache) so updates apply immediately
    if (url.pathname.startsWith('/assets/')) {
        event.respondWith(
            fetch(req, { cache: 'no-cache' })
                .then((res) => {
                    if (res && res.ok) {
                        const copy = res.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(req, copy));
                    }
                    return res;
                })
                .catch(() => caches.match(req))
        );
        return;
    }

    // Images & manifest: Stale-While-Revalidate
    if (url.pathname.startsWith('/img/') || url.pathname === '/manifest.json') {
        event.respondWith(
            caches.match(req).then((cached) => {
                const networkFetch = fetch(req)
                    .then((res) => {
                        if (res && res.ok) {
                            const copy = res.clone();
                            caches.open(CACHE_NAME).then((cache) => cache.put(req, copy));
                        }
                        return res;
                    })
                    .catch(() => cached);
                return cached || networkFetch;
            })
        );
    }
});
