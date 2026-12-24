/* Partner Yönetim (/partner-yonetim.php) uygulama çalışanı. Kapsam YALNIZ /partner-yonetim.php; sitenin /app/ uygulamasını etkilemez.
   Hiçbir yanıt önbelleğe alınmaz (giriş gerektiren sayfalar dahil): her istek ağa gider; yalnız sayfa açılırken ağ yoksa küçük bir "çevrimdışı" sayfası gösterilir. */
var CEVRIMDISI = '<!DOCTYPE html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Bağlantı yok</title></head>' +
  '<body style="margin:0;font:17px/1.5 system-ui,sans-serif;background:#f3eef8;color:#22152f;display:flex;min-height:100vh;align-items:center;justify-content:center;text-align:center;padding:24px">' +
  '<div><h1 style="color:#5b2a86;font-size:22px">İnternet bağlantısı yok</h1><p>Partner Yönetim paneli için bağlantı gerekiyor. Bağlantı gelince sayfayı yenileyin.</p>' +
  '<p><a href="/partner-yonetim.php" style="display:inline-block;background:#5b2a86;color:#fff;padding:12px 18px;border-radius:10px;text-decoration:none">Yeniden dene</a></p></div></body></html>';
self.addEventListener('install', function () { self.skipWaiting(); });
self.addEventListener('activate', function (e) { e.waitUntil(self.clients.claim()); });
self.addEventListener('fetch', function (e) {
  if (e.request.mode !== 'navigate') return; // diğer istekler tarayıcının kendi yoluyla (önbelleksiz) gider
  e.respondWith(fetch(e.request).catch(function () {
    return new Response(CEVRIMDISI, { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store' } });
  }));
});
