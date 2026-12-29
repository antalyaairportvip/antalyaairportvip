/* Acenta Partner (/acenta-app/) uygulama calisani. Kapsam YALNIZ /acenta-app/; sitenin /app/ uygulamasini ve sw'sini etkilemez.
   Yalniz uygulama kabugu (giris gerektirmeyen statik dosyalar) onbellege alinir. /acenta-api.php ve /harita.php istekleri (girisli veri, fiyat)
   HIC yakalanmaz ve HIC onbellege alinmaz: tarayicinin kendi yoluyla agdan gelir. Kabuk once agdan, ag yoksa onbellekten verilir. */
var SURUM = 'aav-acenta-v11';
var KABUK = ['/acenta-app/', '/acenta-app/app.css?v=11', '/acenta-app/diller.js?v=11', '/acenta-app/yer.js?v=11', '/acenta-app/app.js?v=11', '/acenta-app/manifest.webmanifest', '/acenta-app/icons/icon-108.png', '/acenta-app/icons/icon-192.png'];
self.addEventListener('install', function (e) { e.waitUntil(caches.open(SURUM).then(function (c) { return c.addAll(KABUK); }).then(function () { return self.skipWaiting(); })); });
self.addEventListener('activate', function (e) {
  e.waitUntil(caches.keys().then(function (k) { return Promise.all(k.filter(function (n) { return n.indexOf('aav-acenta-') === 0 && n !== SURUM; }).map(function (n) { return caches.delete(n); })); }).then(function () { return self.clients.claim(); }));
});
self.addEventListener('fetch', function (e) {
  var u = new URL(e.request.url);
  if (e.request.method !== 'GET' || u.origin !== self.location.origin || u.pathname.indexOf('/acenta-app/') !== 0) return; // API ve diger her sey: dokunma
  var anahtar = e.request.mode === 'navigate' ? '/acenta-app/' : u.pathname + u.search;
  if (KABUK.indexOf(anahtar) < 0) return;
  e.respondWith(fetch(e.request).then(function (r) {
    if (r && r.ok && r.type === 'basic') { var k = r.clone(); caches.open(SURUM).then(function (c) { c.put(anahtar, k); }); }
    return r;
  }).catch(function () { return caches.match(anahtar).then(function (m) { return m || new Response('', { status: 503 }); }); }));
});
