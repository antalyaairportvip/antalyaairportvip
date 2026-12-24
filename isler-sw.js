/* "VIP" (iş takip) uygulaması (/isler.php) çalışanı. Kapsam YALNIZ /isler.php; /app/ ve partner uygulamalarını etkilemez.
   Hiçbir şey ÖNBELLEĞE ALINMAZ (misafir bilgisi telefonda kalmaz). Bildirim içeriksiz gelir, metni oturumla isler.php'den alınır. */
var YOK = '<!DOCTYPE html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Bağlantı yok</title></head><body style="margin:0;font:17px/1.5 system-ui,sans-serif;background:#f1eef8;color:#1f1536;display:flex;min-height:100vh;align-items:center;justify-content:center;text-align:center"><div><h1 style="font-size:22px">İnternet bağlantısı yok</h1><p><a href="/isler.php" style="display:inline-block;background:#3b2a73;color:#fff;padding:12px 18px;border-radius:10px;text-decoration:none">Yeniden dene</a></p></div></body></html>';
self.addEventListener('install', function () { self.skipWaiting(); });
self.addEventListener('activate', function (e) { e.waitUntil(self.clients.claim()); });
self.addEventListener('fetch', function (e) {
  if (e.request.mode !== 'navigate') return;
  e.respondWith(fetch(e.request).catch(function () { return new Response(YOK, { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store' } }); }));
});
function api(islem, veri) {
  return fetch('/isler.php?islem=' + islem, { method: 'POST', credentials: 'include', cache: 'no-store', headers: { 'X-Isler': '1', 'Content-Type': 'application/json' }, body: JSON.stringify(veri || {}) }).then(function (r) { return r.ok ? r.json() : null; });
}
function goster(baslik, govde, etiket) { return self.registration.showNotification(baslik, { body: govde, tag: etiket, renotify: true, icon: '/img/logo/vip-isler-192.png', badge: '/img/logo/favicon-48.png' }); }
self.addEventListener('push', function (e) {
  e.waitUntil(api('bildirim').catch(function () { return null; }).then(function (j) {
    var L = (j && j.ok && j.olay) || [];
    if (!L.length) return goster('VIP', 'Listeyi görmek için dokunun.', 'isler');
    return Promise.all(L.map(function (o) { return goster(o.baslik, o.govde, 'isler-' + o.id); }))
      .then(function () { if (self.navigator.setAppBadge && j.yeni) return self.navigator.setAppBadge(j.yeni).catch(function () {}); })
      .then(function () { return api('goruldu', { id: L.map(function (o) { return o.id; }) }).catch(function () {}); }); // gösterildi: sıradan çıkar
  }));
});
self.addEventListener('notificationclick', function (e) {
  e.notification.close();
  e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (L) {
    for (var i = 0; i < L.length; i++) if (new URL(L[i].url).pathname === '/isler.php') { L[i].postMessage('yenile'); return L[i].focus(); }
    return self.clients.openWindow('/isler.php');
  }));
});
