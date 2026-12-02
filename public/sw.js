'use strict';
const cacheName = 'rota-offline-v1';
self.addEventListener('install', event => {
    event.waitUntil(caches.open(cacheName).then(cache => cache.add('/offline.html')));
});
self.addEventListener('activate', event => {
    event.waitUntil(caches.keys().then(keys => Promise.all(
        keys.filter(key => key.startsWith('rota-offline-') && key !== cacheName).map(key => caches.delete(key))
    )));
});
self.addEventListener('fetch', event => {
    if (event.request.method === 'GET' && event.request.mode === 'navigate') {
        event.respondWith(fetch(event.request).catch(() => caches.match('/offline.html')));
    }
});
