"use strict";

// Customised: running "erag:install-pwa" again would overwrite this file.
const PAGE_CACHE = 'pages-v2';
const ASSET_CACHE = 'assets-v2';
const OFFLINE_URL = '/offline.html';

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(ASSET_CACHE)
            .then((cache) => cache.add(OFFLINE_URL))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((names) => Promise.all(
                names.filter((name) => ![PAGE_CACHE, ASSET_CACHE].includes(name)).map((name) => caches.delete(name))
            ))
            .then(() => self.clients.claim())
    );
});

// Pages: network first. Only the authenticated dashboard is kept for offline use.
async function page(request) {
    const path = new URL(request.url).pathname;

    try {
        const response = await fetch(request);

        if (path === '/dashboard' && response.ok && !response.redirected) {
            const cache = await caches.open(PAGE_CACHE);
            await cache.put('/dashboard', response.clone());
        }

        return response;
    } catch {
        const saved = ['/', '/dashboard', '/login'].includes(path)
            && await caches.match('/dashboard');

        return saved || caches.match(OFFLINE_URL);
    }
}

// Build files have hashed names, so a cached copy never goes stale.
async function asset(request) {
    const cached = await caches.match(request);

    if (cached) {
        return cached;
    }

    const response = await fetch(request);

    if (response.ok) {
        const cache = await caches.open(ASSET_CACHE);
        await cache.put(request, response.clone());
    }

    return response;
}

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(page(request));
    } else if (url.pathname.startsWith('/build/') || ['/logo.png', '/manifest.json'].includes(url.pathname)) {
        event.respondWith(asset(request));
    }
});
