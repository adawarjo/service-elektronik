/**
 * SERVICE WORKER - ServiceKu PWA
 *
 * Strategi:
 * - Halaman (navigasi): network-first. Kalau internet mati, tampilkan offline.html.
 *   (Data transaksi/laporan tetap butuh koneksi ke server, jadi tidak bisa
 *   ditampilkan offline - tapi setidaknya tidak muncul error dinosaurus browser).
 * - Aset statis (css/js/icon): cache-first supaya loading lebih cepat, dengan
 *   update cache di background setiap kali file berubah (mengikuti cache-busting
 *   ?v=... yang sudah dipakai di asset_url() pada aplikasi utama).
 *
 * BASE_PATH dihitung otomatis dari lokasi file ini sendiri, jadi tetap benar
 * baik aplikasi diinstal di root domain maupun di dalam subfolder.
 */

const CACHE_VERSION = 'serviceku-v1';
const BASE_PATH = self.location.pathname.replace(/sw\.js$/, '');

const STATIC_ASSETS = [
    BASE_PATH + 'assets/css/custom.css',
    BASE_PATH + 'assets/js/app.js',
    BASE_PATH + 'assets/js/scanner.js',
    BASE_PATH + 'assets/js/qrcode.min.js',
    BASE_PATH + 'assets/icons/icon-192.png',
    BASE_PATH + 'assets/icons/icon-512.png',
    BASE_PATH + 'offline.html',
];

self.addEventListener('install', function (event) {
    self.skipWaiting();
    event.waitUntil(
        caches.open(CACHE_VERSION).then(function (cache) {
            // addAll akan gagal total kalau 1 saja gagal; pakai per-item supaya toleran
            return Promise.all(
                STATIC_ASSETS.map(function (url) {
                    return cache.add(url).catch(function () {
                        // lewati saja kalau 1 file gagal di-cache (mis. belum ada di server ini)
                    });
                })
            );
        })
    );
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys().then(function (keys) {
            return Promise.all(
                keys.filter(function (k) { return k !== CACHE_VERSION; })
                    .map(function (k) { return caches.delete(k); })
            );
        })
    );
    self.clients.claim();
});

self.addEventListener('fetch', function (event) {
    const req = event.request;
    if (req.method !== 'GET') return; // jangan cache POST (form simpan/hapus dsb)

    const url = new URL(req.url);

    // Navigasi ke halaman baru -> coba internet dulu, fallback ke offline.html
    if (req.mode === 'navigate') {
        event.respondWith(
            fetch(req).catch(function () {
                return caches.match(BASE_PATH + 'offline.html');
            })
        );
        return;
    }

    // Aset statis milik aplikasi ini -> cache-first, update cache di background
    if (url.pathname.startsWith(BASE_PATH + 'assets/')) {
        event.respondWith(
            caches.match(req).then(function (cached) {
                const fetchPromise = fetch(req).then(function (res) {
                    if (res && res.ok) {
                        caches.open(CACHE_VERSION).then(function (cache) { cache.put(req, res.clone()); });
                    }
                    return res;
                }).catch(function () { return cached; });
                return cached || fetchPromise;
            })
        );
    }
});
