/**
 * VitaHome — Service Worker (PWA v1)
 * ============================================================
 * Estrategias:
 *   · Estáticos del shell (CSS/JS/íconos/manifest): precache +
 *     stale-while-revalidate — la app abre al instante y se
 *     actualiza en segundo plano.
 *   · Navegaciones (páginas PHP): SIEMPRE red primero y SIN
 *     guardar en caché (son páginas autenticadas con datos de
 *     salud — jamás se persisten). Sin red → offline.html.
 *   · Todo lo demás (POST, APIs, storage autenticado): red
 *     directa, el SW no interviene.
 *
 * Subir VERSION invalida los cachés viejos en activate.
 */

const VERSION = 'v2.32.0';
const CACHE_ESTATICO = 'vitahome-shell-' + VERSION;

const SHELL = [
    'offline.html',
    'manifest.json',
    'assets/css/variables.css',
    'assets/css/reset.css',
    'assets/css/layout.css',
    'assets/css/components.css',
    'assets/css/forms.css',
    'assets/css/utilities.css',
    'assets/css/responsive.css',
    'assets/css/modern.css',
    'assets/css/appskin.css',
    'assets/js/app.js',
    'assets/img/favicon.svg',
    'assets/icons/icon-192.png',
    'assets/icons/icon-512.png',
    'assets/icons/icon-512-maskable.png',
];

self.addEventListener('install', function (event) {
    event.waitUntil(
        caches.open(CACHE_ESTATICO)
            .then(function (cache) { return cache.addAll(SHELL); })
            .then(function () { return self.skipWaiting(); })
    );
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys().then(function (claves) {
            return Promise.all(
                claves
                    .filter(function (k) { return k.indexOf('vitahome-') === 0 && k !== CACHE_ESTATICO; })
                    .map(function (k) { return caches.delete(k); })
            );
        }).then(function () { return self.clients.claim(); })
    );
});

self.addEventListener('fetch', function (event) {
    const req = event.request;
    if (req.method !== 'GET') {
        return; // POST/PUT van directo a la red, sin excepción
    }

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) {
        return; // terceros (fuentes de Google) — que decida el navegador
    }

    // Navegaciones: red primero, NUNCA cachear, fallback offline
    if (req.mode === 'navigate') {
        event.respondWith(
            fetch(req).catch(function () {
                return caches.match('offline.html');
            })
        );
        return;
    }

    // Estáticos del shell: stale-while-revalidate
    const esEstatico = /\.(css|js|svg|png|jpg|jpeg|webp|woff2?)$/.test(url.pathname)
        || url.pathname.endsWith('manifest.json');
    if (esEstatico) {
        event.respondWith(
            caches.match(req).then(function (enCache) {
                const red = fetch(req).then(function (resp) {
                    if (resp && resp.ok) {
                        const copia = resp.clone();
                        caches.open(CACHE_ESTATICO).then(function (c) { c.put(req, copia); });
                    }
                    return resp;
                }).catch(function () { return enCache; });
                return enCache || red;
            })
        );
    }
    // Resto (storage autenticado, APIs): red directa sin intervención
});
