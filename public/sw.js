/*
 * Royal Touch admin — service worker (makes the panel installable and quick to open).
 *
 * What it keeps on the device:   the app's look only (CSS, JS, fonts, icons, logo, product pictures).
 * What it never keeps:            pages or data (orders, sales, customers, reports). Those always come
 *                                 live from the server, so nothing private stays on a lost phone.
 * No signal:                      shows a friendly "You're offline" screen instead of the browser error.
 *
 * Bump VERSION when this file changes; old caches are removed automatically.
 */
const VERSION = 'rt-v1';
const STATIC_CACHE = `${VERSION}-static`;
const IMAGE_CACHE = `${VERSION}-images`;
const OFFLINE_URL = new URL('offline.html', self.registration.scope).href;

const PRECACHE = [
    OFFLINE_URL,
    new URL('images/brand/logo-full.png', self.registration.scope).href,
    new URL('images/app/icon-192.png', self.registration.scope).href,
];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(STATIC_CACHE).then((c) => c.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const keys = await caches.keys();
        await Promise.all(keys.filter((k) => !k.startsWith(VERSION)).map((k) => caches.delete(k)));
        if (self.registration.navigationPreload) await self.registration.navigationPreload.enable();
        await self.clients.claim();
    })());
});

const sameOrigin = (url) => url.origin === self.location.origin;

/** Files whose name changes when their content changes (Vite build), safe to keep forever. */
const isBuildAsset = (url) => sameOrigin(url) && url.pathname.includes('/build/assets/');
const isStaticFile = (url) => sameOrigin(url) && /\/(images|fonts|js|css)\//.test(url.pathname) && !url.pathname.includes('/uploads/');
const isUpload = (url) => sameOrigin(url) && url.pathname.includes('/uploads/') && /\.(webp|jpe?g|png|gif)$/i.test(url.pathname);
const isFontOrIcon = (url) => ['fonts.googleapis.com', 'fonts.gstatic.com', 'api.iconify.design', 'api.simplesvg.com', 'api.unisvg.com', 'cdn.jsdelivr.net'].includes(url.hostname);

async function cacheFirst(request, cacheName) {
    const cache = await caches.open(cacheName);
    const hit = await cache.match(request);
    if (hit) return hit;
    const res = await fetch(request);
    if (res.ok || res.type === 'opaque') cache.put(request, res.clone());
    return res;
}

async function staleWhileRevalidate(request, cacheName, maxEntries) {
    const cache = await caches.open(cacheName);
    const hit = await cache.match(request);
    const network = fetch(request).then(async (res) => {
        if (res.ok || res.type === 'opaque') {
            await cache.put(request, res.clone());
            if (maxEntries) trim(cacheName, maxEntries);
        }
        return res;
    }).catch(() => hit);
    return hit || network;
}

async function trim(cacheName, max) {
    const cache = await caches.open(cacheName);
    const keys = await cache.keys();
    for (let i = 0; i < keys.length - max; i++) await cache.delete(keys[i]);
}

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'GET') return; // forms, saves, logins: straight to the server
    const url = new URL(request.url);

    // Pages: always live from the server. Only when there is no connection, show the offline screen.
    if (request.mode === 'navigate') {
        event.respondWith((async () => {
            try {
                return (await event.preloadResponse) || (await fetch(request));
            } catch (e) {
                return (await caches.match(OFFLINE_URL)) || Response.error();
            }
        })());
        return;
    }

    // Never touch data requests (API, search, filtered lists fetched in the background, exports).
    if (sameOrigin(url) && (url.pathname.includes('/api/') || url.pathname.includes('/admin/') || url.search.includes('export'))) return;

    if (isBuildAsset(url)) { event.respondWith(cacheFirst(request, STATIC_CACHE)); return; }
    if (isFontOrIcon(url) || isStaticFile(url)) { event.respondWith(staleWhileRevalidate(request, STATIC_CACHE, 300)); return; }
    if (isUpload(url)) { event.respondWith(staleWhileRevalidate(request, IMAGE_CACHE, 400)); return; }
});

// Lets the page tell a waiting new version to take over straight away.
self.addEventListener('message', (event) => {
    if (event.data === 'skip-waiting') self.skipWaiting();
});
