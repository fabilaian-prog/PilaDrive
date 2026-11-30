const CACHE_NAME = 'piladrive-driver-v1';
const ASSETS_TO_CACHE = [
    './',
    'alarm.mp3' // Caching the alarm ensures it plays instantly even on bad networks
];

// Install the service worker and cache the assets
self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then(cache => {
                console.log('Opened cache');
                return cache.addAll(ASSETS_TO_CACHE);
            })
    );
});

// Serve cached files when offline or loading
self.addEventListener('fetch', event => {
    event.respondWith(
        caches.match(event.request)
            .then(response => {
                // Return cached version or fetch from the network
                return response || fetch(event.request);
            })
    );
});