/* Sürücü Partner uygulaması (/surucu-app/) çalışanı. Kapsam YALNIZ /surucu-app/; sitenin /app/ uygulamasını ve sw'sini etkilemez.
   Önbelleğe yalnız uygulama kabuğu (bu klasördeki index.html, app.js, app.css) alınır, önce ağ denenir.
   surucu-api.php (giriş, iş listesi, misafir bilgisi, hesap, PDF, bildirim özeti, sözleşme) ve klasör dışındaki hiçbir istek ÖNBELLEĞE ALINMAZ, çalışan onlara dokunmaz.
   Bildirim (Web Push) içeriksiz gelir: özet surucu-api.php?islem=bildirim'den oturumla alınır (açık iş sayısı / bu cihaza özel olay: geri alınan iş, yaklaşan iş, biten belge; misafir verisi yok). */
var SURUM = 'aav-surucu-v4';
var KABUK = ['/surucu-app/', '/surucu-app/app.js?v=4', '/surucu-app/app.css?v=4'];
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
var BT = {
  tr: { yeni: 'Yeni havuz işi', yeniG: 'Havuza yeni iş kondu. Açmak için dokunun.', acik: function (n) { return 'Açık iş: ' + n + '. Açmak için dokunun.'; }, geri: 'İş geri alındı',
    yak: 'Yaklaşan işiniz', belge: 'Belgeniz bitiyor', belgeG: 'Yenileyip Antalya Airport VIP’e gönderin: ' },
  en: { yeni: 'New pool job', yeniG: 'A new job is in the pool. Tap to open.', acik: function (n) { return 'Open jobs: ' + n + '. Tap to open.'; }, geri: 'Job taken back',
    yak: 'Upcoming job', belge: 'Document expiring', belgeG: 'Renew it and send it to Antalya Airport VIP: ' }
};
function swDil(d) { if (d === 'en' || d === 'tr') return d; try { return (self.navigator.language || 'tr').toLowerCase().indexOf('tr') === 0 ? 'tr' : 'en'; } catch (e) { return 'tr'; } }
function swTarih(s) { var p = String(s || '').split('-'); return p.length === 3 ? p[2] + '.' + p[1] + '.' + p[0] : String(s || ''); }
// bu cihazın kısa kodu: uç nokta adresinin SHA-256'sının ilk 16 hanesi (adresin kendisi gönderilmez)
function swKod() {
  try {
    return self.registration.pushManager.getSubscription().then(function (s) {
      if (!s || !self.crypto || !self.crypto.subtle) return '';
      return self.crypto.subtle.digest('SHA-256', new TextEncoder().encode(s.endpoint)).then(function (h) { return Array.prototype.map.call(new Uint8Array(h), function (b) { return ('0' + b.toString(16)).slice(-2); }).join('').slice(0, 16); });
    }).catch(function () { return ''; });
  } catch (x) { return Promise.resolve(''); }
}
// özet → bildirim metni (ayrı işlev: birim testinde de kullanılır). Sürücüye özel olay varsa (son olan) o gösterilir.
function swMetin(j) {
  var d = swDil(j && j.dil), t = BT[d], L = (j && j.ok && j.olay) || [];
  if (L.length) {
    var g = L[L.length - 1];
    if (g.tur === 'yaklasan') return { baslik: t.yak, govde: t.yak + ': ' + (g.saat || swTarih(g.tarih)) + ' ' + (g.rota || ''), etiket: 'aav-yak', url: '/surucu-app/#isler' };
    if (g.tur === 'belge') return { baslik: t.belge, govde: t.belgeG + (g.belgeler || []).map(function (b) { return (d === 'en' ? b.en : b.tr) + ' ' + swTarih(b.tarih); }).join(', '), etiket: 'aav-belge', url: '/surucu-app/#havuz' };
    return { baslik: t.geri, govde: t.geri + ' – ' + swTarih(g.tarih) + (g.saat ? ' ' + g.saat : ''), etiket: 'aav-geri', url: '/surucu-app/#isler' };
  }
  if (j && j.ok && typeof j.sayi === 'number') return { baslik: t.yeni, govde: t.acik(j.sayi), etiket: 'aav-havuz', url: '/surucu-app/#havuz' };
  return { baslik: t.yeni, govde: t.yeniG, etiket: 'aav-havuz', url: '/surucu-app/#havuz' };
}
self.addEventListener('push', function (e) {
  e.waitUntil(swKod().then(function (k) { return fetch('/surucu-api.php?islem=bildirim&cihaz=' + k, { credentials: 'include', cache: 'no-store', headers: { 'Accept': 'application/json' } }); })
    .then(function (r) { return r.ok ? r.json() : null; }).catch(function () { return null; })
    .then(function (j) {
      var m = swMetin(j);
      return self.registration.showNotification(m.baslik, { body: m.govde, tag: m.etiket, renotify: true, icon: '/img/logo/favicon-192.png', badge: '/img/logo/favicon-48.png', data: { url: m.url } });
    }));
});
self.addEventListener('notificationclick', function (e) {
  e.notification.close();
  var hedef = (e.notification.data && /^\/surucu-app\/#(havuz|isler|hesap)$/.test(e.notification.data.url || '')) ? e.notification.data.url : '/surucu-app/#havuz';
  e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (L) {
    for (var i = 0; i < L.length; i++) { var c = L[i]; if (new URL(c.url).pathname.indexOf('/surucu-app/') === 0) { try { c.postMessage({ t: hedef.split('#')[1] }); } catch (x) {} return c.focus(); } }
    return self.clients.openWindow(hedef);
  }));
});
