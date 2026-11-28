/**
 * Service Worker — Tienda EcommerceBoys PWA
 * Estrategia de caché: Stale-While-Revalidate para navegación y Cache-First para recursos estáticos.
 */

const CACHE_NAME = 'ecommerceboys-cache-v1.5';
const STATIC_ASSETS = [
  '/',
  '/public/assets/css/catalog.css',
  '/public/assets/js/catalog.js',
  '/public/manifest.json'
];

self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME).then(cache => {
      return cache.addAll(STATIC_ASSETS).catch(err => console.warn('PWA Precache warning:', err));
    }).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(keys => {
      return Promise.all(
        keys.filter(key => key !== CACHE_NAME).map(key => caches.delete(key))
      );
    }).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', event => {
  // Solo interceptar peticiones GET
  if (event.request.method !== 'GET') return;

  const url = new URL(event.request.url);

  // Nunca interceptar rutas administrativas, de repartidor, APIs ni orígenes externos
  if (
    url.origin !== self.location.origin ||
    url.pathname.startsWith('/admin') ||
    url.pathname.startsWith('/courier') ||
    url.pathname.startsWith('/api')
  ) {
    return;
  }

  // Para peticiones estáticas (css, js, imágenes) usar Cache First con Network Fallback
  if (url.pathname.match(/\.(css|js|png|jpg|jpeg|svg|webp|woff2)$/)) {
    event.respondWith(
      caches.match(event.request).then(cachedResponse => {
        if (cachedResponse) {
          // Actualizar caché en segundo plano
          fetch(event.request).then(networkResponse => {
            if (networkResponse && networkResponse.status === 200) {
              caches.open(CACHE_NAME).then(cache => cache.put(event.request, networkResponse));
            }
          }).catch(() => {});
          return cachedResponse;
        }
        return fetch(event.request).then(networkResponse => {
          if (networkResponse && networkResponse.status === 200) {
            const clone = networkResponse.clone();
            caches.open(CACHE_NAME).then(cache => cache.put(event.request, clone));
          }
          return networkResponse;
        });
      })
    );
    return;
  }

  // Para navegación HTML usar Network First con Fallback a Caché
  event.respondWith(
    fetch(event.request).then(response => {
      if (response && response.status === 200) {
        const clone = response.clone();
        caches.open(CACHE_NAME).then(cache => cache.put(event.request, clone));
      }
      return response;
    }).catch(() => caches.match(event.request).then(cached => cached || caches.match('/')))
  );
});
