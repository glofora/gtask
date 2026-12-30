// Only cache the generic offline screen. Never store sessions, board data or reports.
const cacheName = 'gtask-offline-v1';
const fallback = '/offline.html';

self.addEventListener('install', event => {
    event.waitUntil(caches.open(cacheName).then(cache => cache.add(fallback)));
});

self.addEventListener('activate', event => {
    event.waitUntil((async () => {
        const names = await caches.keys();
        await Promise.all(names.filter(name => name.startsWith('gtask-offline-') && name !== cacheName)
            .map(name => caches.delete(name)));
        await self.clients.claim();
    })());
});

self.addEventListener('fetch', event => {
    const request = event.request;
    if (request.method !== 'GET' || request.mode !== 'navigate' || new URL(request.url).origin !== self.location.origin) return;
    event.respondWith(fetch(request).catch(() => caches.match(fallback, { cacheName })));
});
