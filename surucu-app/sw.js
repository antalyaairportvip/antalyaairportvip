/* Sürücü Partner uygulaması (/surucu-app/) çalışanı. Kapsam YALNIZ /surucu-app/; sitenin /app/ uygulamasını ve sw'sini etkilemez.
   Önbelleğe yalnız uygulama kabuğu (bu klasördeki index.html, app.js, app.css) alınır, önce ağ denenir.
   surucu-api.php (giriş, iş listesi, misafir bilgisi, hesap, PDF) ve klasör dışındaki hiçbir istek ÖNBELLEĞE ALINMAZ, çalışan onlara dokunmaz. */
var SURUM = 'aav-surucu-v2';
var KABUK = ['/surucu-app/', '/surucu-app/app.js?v=2', '/surucu-app/app.css?v=2'];
self.addEventListener('install', function (e) {
  e.waitUntil(caches.open(SURUM).then(function (c) { return c.addAll(KABUK); }).catch(function () {}).then(function () { return self.skipWaiting(); }));
});
self.addEventListener('activate', function (e) {
  e.waitUntil(caches.keys().then(function (k) { return Promise.all(k.filter(function (a) { return a.indexOf('aav-surucu-') === 0 && a !== SURUM; }).map(function (a) { return caches.delete(a); })); }).then(function () { return self.clients.claim(); }));
});
self.addEventListener('fetch', function (e) {
  var q = e.request; if (q.method !== 'GET') return;
  var u = new URL(q.url);
  if (u.origin !== self.location.origin || u.pathname.indexOf('/surucu-app/') !== 0) return; // API ve diğer her şey: tarayıcının kendi yolu (önbelleksiz)
  var anahtar = q.mode === 'navigate' ? '/surucu-app/' : u.pathname + u.search;
  if (KABUK.indexOf(anahtar) < 0) return;
  e.respondWith(fetch(q).then(function (r) {
    if (r && r.ok && r.type === 'basic') { var k = r.clone(); caches.open(SURUM).then(function (c) { c.put(anahtar, k); }); }
    return r;
  }).catch(function () { return caches.match(anahtar).then(function (m) { return m || Response.error(); }); }));
});
