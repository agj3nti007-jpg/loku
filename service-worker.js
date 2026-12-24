
const CACHE_NAME = "loku-v1";
const OFFLINE_PAGE = "/offline.html";

// Instalimi
self.addEventListener("install", (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.add(OFFLINE_PAGE);
        })
    );

    self.skipWaiting();
});

// Aktivizimi
self.addEventListener("activate", (event) => {
    event.waitUntil(
        caches.keys().then((keys) => {
            return Promise.all(
                keys
                    .filter((key) => key !== CACHE_NAME)
                    .map((key) => caches.delete(key))
            );
        })
    );

    self.clients.claim();
});

// Kontrolli i kërkesave
self.addEventListener("fetch", (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (
        request.method !== "GET" ||
        url.origin !== self.location.origin
    ) {
        return;
    }

    // Faqet: provo internetin, në mungesë shfaq offline.html
    if (request.mode === "navigate") {
        event.respondWith(
            fetch(request).catch(async () => {
                return await caches.match(OFFLINE_PAGE);
            })
        );
        return;
    }

    // Ruaj vetëm skedarët statikë, jo faqet PHP
    const staticFile = /\.(css|js|png|jpg|jpeg|webp|svg|ico|woff2?)$/i.test(url.pathname);

    if (staticFile) {
        event.respondWith(
            caches.match(request).then((cached) => {
                const networkFetch = fetch(request).then((response) => {
                    if (response.ok) {
                        const copy = response.clone();
                        caches.open(CACHE_NAME).then((cache) => {
                            cache.put(request, copy);
                        });
                    }
                    return response;
                });

                return cached || networkFetch;
            })
        );
    }
});
