const CACHE_NAME = 'presence-pwa-v3';
const PARTICIPANT_OFFLINE_PAGE = new URL('./participant-offline.html', self.registration.scope).href;
const ORGANIZER_OFFLINE_PAGE = new URL('./organizer-offline.html', self.registration.scope).href;
const SUCCESS_ROUTE = /^\/e\/[^/]+\/succes\/[^/]+\/?$/;
const ORGANIZER_ROUTE = /^\/(?:dashboard|events(?:\/.*)?|profile(?:\/.*)?)\/?$/;

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll([PARTICIPANT_OFFLINE_PAGE, ORGANIZER_OFFLINE_PAGE]))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => Promise.all(
            cacheNames
                .filter((cacheName) => (
                    cacheName.startsWith('presence-participant-') ||
                    cacheName.startsWith('presence-pwa-')
                ) && cacheName !== CACHE_NAME)
                .map((cacheName) => caches.delete(cacheName))
        )).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const requestUrl = new URL(event.request.url);

    if (
        event.request.method !== 'GET' ||
        event.request.mode !== 'navigate' ||
        requestUrl.origin !== self.location.origin
    ) {
        return;
    }

    if (SUCCESS_ROUTE.test(requestUrl.pathname)) {
        event.respondWith(
            fetch(event.request).catch(async () => {
                const cache = await caches.open(CACHE_NAME);
                const offlinePage = await cache.match(PARTICIPANT_OFFLINE_PAGE);

                if (offlinePage) {
                    return offlinePage;
                }

                return new Response('La page hors ligne n’est pas disponible sur cet appareil.', {
                    status: 503,
                    headers: { 'Content-Type': 'text/plain; charset=utf-8' },
                });
            })
        );
        return;
    }

    if (ORGANIZER_ROUTE.test(requestUrl.pathname)) {
        event.respondWith(
            fetch(event.request).catch(async () => {
                const cache = await caches.open(CACHE_NAME);
                const offlinePage = await cache.match(ORGANIZER_OFFLINE_PAGE);

                if (offlinePage) {
                    return offlinePage;
                }

                return new Response('Une connexion Internet est requise pour l’espace organisateur.', {
                    status: 503,
                    headers: { 'Content-Type': 'text/plain; charset=utf-8' },
                });
            })
        );
    }
});
