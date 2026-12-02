const cachePrefix = 'suchana-fresh-offline-';
const cacheName = cachePrefix + release;
const offlinePage = '/offline';
const shellPaths = new Set([
    offlinePage,
    '/css/pwa.css',
    '/js/pwa.js',
    '/images/pwa/icon-192.png',
    '/fonts/hind-siliguri/HindSiliguri-Regular.ttf',
]);

self.addEventListener('install', (event) => {
    event.waitUntil((async () => {
        const cache = await caches.open(cacheName);
        await cache.addAll([...shellPaths].map((path) => new Request(path, {
            cache: 'reload', credentials: 'omit', redirect: 'error',
        })));
        await self.skipWaiting();
    })());
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const oldVersions = (await caches.keys()).filter((name) => name.startsWith(cachePrefix) && name !== cacheName);
        await Promise.all(oldVersions.map((name) => caches.delete(name)));
        await self.clients.claim();
    })());
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);
    if (request.method !== 'GET' || url.origin !== self.location.origin) return;

    if (request.mode === 'navigate') {
        event.respondWith(fetch(request, { cache: 'no-store' }).catch(async () => {
            const cache = await caches.open(cacheName);
            const offline = await cache.match(offlinePage);
            if (!offline) return Response.error();
            return new Response(offline.body, {
                status: 503,
                headers: {
                    'Content-Type': 'text/html; charset=UTF-8',
                    'Cache-Control': 'no-store',
                    'Content-Security-Policy': "default-src 'self'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'none'",
                    'X-Content-Type-Options': 'nosniff',
                    'X-Robots-Tag': 'noindex, nofollow',
                },
            });
        }));
        return;
    }

    if (!url.search && shellPaths.has(url.pathname) && url.pathname !== offlinePage) {
        event.respondWith(caches.open(cacheName).then(async (cache) => (await cache.match(url.pathname)) ?? fetch(request)));
    }
});
