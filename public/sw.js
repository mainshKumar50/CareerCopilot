const CACHE_NAME = "careerpilot-static-v2";
const OFFLINE_URL = "/offline.html";
const PRECACHE_URLS = [
    OFFLINE_URL,
    "/favicon-192.png",
    "/favicon-512.png",
    "/favicon.svg",
];

self.addEventListener("install", (event) => {
    event.waitUntil(
        caches
            .open(CACHE_NAME)
            .then((cache) => cache.addAll(PRECACHE_URLS))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener("activate", (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((cacheNames) =>
                Promise.all(
                    cacheNames
                        .filter(
                            (cacheName) =>
                                cacheName.startsWith("careerpilot-static-") &&
                                cacheName !== CACHE_NAME,
                        )
                        .map((cacheName) => caches.delete(cacheName)),
                ),
            )
            .then(() => self.clients.claim()),
    );
});

self.addEventListener("fetch", (event) => {
    const request = event.request;
    const requestUrl = new URL(request.url);

    if (
        request.method !== "GET" ||
        requestUrl.origin !== self.location.origin
    ) {
        return;
    }

    if (request.mode === "navigate") {
        event.respondWith(
            fetch(request).catch(async () => {
                const offlinePage = await caches.match(OFFLINE_URL);
                return (
                    offlinePage ||
                    new Response("CareerPilot is offline.", {
                        status: 503,
                        headers: { "Content-Type": "text/plain; charset=utf-8" },
                    })
                );
            }),
        );
        return;
    }

    const isPublicAsset =
        requestUrl.pathname.startsWith("/build/") ||
        requestUrl.pathname.startsWith("/css/") ||
        ["/favicon-192.png", "/favicon-512.png", "/favicon.svg"].includes(
            requestUrl.pathname,
        );

    if (!isPublicAsset) {
        return;
    }

    event.respondWith(
        fetch(request)
            .then(async (response) => {
                if (response.ok && response.type === "basic") {
                    const cache = await caches.open(CACHE_NAME);
                    await cache.put(request, response.clone());
                }
                return response;
            })
            .catch(async () => {
                const cachedResponse = await caches.match(request);
                return cachedResponse || Response.error();
            }),
    );
});
