/* Sürücü Partner uygulaması (TR + EN). Sunucu: /surucu-api.php (oturum çerezi, CSRF). Sunucudan gelen metinler yalnız textContent ile yazılır. */
(function () {
  'use strict';
  var API = '/surucu-api.php';
  var T = {
    tr: {
      baslik: 'Sürücü Partner', giris: 'Giriş', kullanici: 'Kullanıcı adı', sifre: 'Şifre', girisBt: 'Giriş yap',
      girisAc: 'Kullanıcı adı ve şifreyi Antalya Airport VIP size WhatsApp ile gönderdi.', girisHata: 'Kullanıcı adı veya şifre hatalı (ya da çok fazla deneme; 15 dakika bekleyin).',
      cikis: 'Çıkış', havuz: 'Havuz', isler: 'İşlerim', hesap: 'Hesabım', bolumler: 'Bölümler',
      havuzB: 'Açık işler', havuzAc: 'Ücret sabittir; işi ilk alan sürücü yapar. Misafir bilgileri işi aldıktan sonra görünür.', havuzBos: 'Şu an açık iş yok. Liste her dakika yenilenir.',
      onaysiz: 'Hesabınız şu an iş almaya açık değil. Antalya Airport VIP ile görüşün.', kisi: 'kişi', al: 'İşi al', alB: 'Bu işi alıyor musunuz?',
      aracSec: 'Hangi araçla?', aracYok: 'Başvurunuzda plakalı araç yok; Antalya Airport VIP ile görüşün.', vazgec: 'Vazgeç', onayla: 'Evet, işi al',
      alindi: 'İş sizin. Ayrıntılar İşlerim’de.', alinmis: 'Bu iş başka bir sürücü tarafından alındı.', hata: 'Bir hata oldu, tekrar deneyin.', baglanti: 'İnternet bağlantısı yok.',
      oturum: 'Oturum süresi doldu, tekrar giriş yapın.', yenile: 'Yenile', son: 'Son güncelleme',
      islerB: 'Aldığım işler', islerBos: 'Henüz aldığınız iş yok. Havuzdan iş alabilirsiniz.', ref: 'Rezervasyon', ucus: 'Uçuş', nereden: 'Nereden', nereye: 'Nereye',
      adres: 'Adres', misafir: 'Misafir', yolcular: 'Yolcular', ekstra: 'Ekstralar', karsilama: 'Karşılama', karsilamaVar: 'İsim tabelası ile karşılama',
      tahsil: 'Araçta alınacak', ucret: 'Ücretiniz', plaka: 'Plaka', durum: 'Durum', baslat: 'Transferi yürüt (sürücü sayfası)', ara: 'Misafiri ara', wa: 'WhatsApp',
      iptal: 'İptal edildi', kapali: 'Hesap kapatıldı', odemeAl: 'Ödeme alındı', odemeYok: 'Ödeme yok',
      hesapB: 'Hesabım', bakiye: 'Bakiye', bakiyeAc: 'Artı: Antalya Airport VIP size borçlu. Eksi: siz borçlusunuz (araçta aldığınız ödemeler).',
      bas: 'Başlangıç', bit: 'Bitiş', goster: 'Göster', pdf: 'Ekstre PDF indir', hareketler: 'Hareketler', hareketYok: 'Bu tarih aralığında hareket yok.', iptalE: 'iptal',
      kontrolB: 'Kontrol bekleyen işler', kontrolAc: 'Bu işler Antalya Airport VIP kontrol edene kadar hesabınıza yazılmadı (tutar 0).',
      dilBt: 'EN', dilAd: 'EN – English'
    },
    en: {
      baslik: 'Driver Partner', giris: 'Sign in', kullanici: 'Username', sifre: 'Password', girisBt: 'Sign in',
      girisAc: 'Antalya Airport VIP sent your username and password via WhatsApp.', girisHata: 'Wrong username or password (or too many attempts; wait 15 minutes).',
      cikis: 'Sign out', havuz: 'Pool', isler: 'My jobs', hesap: 'Account', bolumler: 'Sections',
      havuzB: 'Open jobs', havuzAc: 'The payout is fixed; the first driver to accept gets the job. Guest details appear after you accept.', havuzBos: 'No open jobs right now. The list refreshes every minute.',
      onaysiz: 'Your account cannot take jobs at the moment. Please contact Antalya Airport VIP.', kisi: 'pax', al: 'Accept job', alB: 'Do you accept this job?',
      aracSec: 'Which vehicle?', aracYok: 'Your application has no vehicle with a plate; please contact Antalya Airport VIP.', vazgec: 'Cancel', onayla: 'Yes, accept',
      alindi: 'The job is yours. Details are in My jobs.', alinmis: 'Another driver has already taken this job.', hata: 'Something went wrong, please try again.', baglanti: 'No internet connection.',
      oturum: 'Your session has expired, please sign in again.', yenile: 'Refresh', son: 'Last update',
      islerB: 'My accepted jobs', islerBos: 'You have no jobs yet. Accept one from the pool.', ref: 'Booking', ucus: 'Flight', nereden: 'From', nereye: 'To',
      adres: 'Address', misafir: 'Guest', yolcular: 'Passengers', ekstra: 'Extras', karsilama: 'Meet & greet', karsilamaVar: 'Name sign at arrivals',
      tahsil: 'Collect in vehicle', ucret: 'Your payout', plaka: 'Plate', durum: 'Status', baslat: 'Run the transfer (driver page)', ara: 'Call guest', wa: 'WhatsApp',
      iptal: 'Cancelled', kapali: 'Account closed', odemeAl: 'Payment received', odemeYok: 'No payment',
      hesapB: 'My account', bakiye: 'Balance', bakiyeAc: 'Plus: Antalya Airport VIP owes you. Minus: you owe (payments you collected in the vehicle).',
      bas: 'From', bit: 'To', goster: 'Show', pdf: 'Download statement (PDF)', hareketler: 'Transactions', hareketYok: 'No transactions in this date range.', iptalE: 'cancelled',
      kontrolB: 'Jobs under review', kontrolAc: 'These jobs are not booked to your account until Antalya Airport VIP has checked them (amount 0).',
      dilBt: 'TR', dilAd: 'TR – Türkçe'
    }
  };
  var DURUM = { tr: { atandi: 'Sürücü atandı', gonderildi: 'Link gönderildi', alindi: 'Misafir alındı', tamam: 'Tamamlandı', iptal: 'İptal', bekliyor: 'Bekliyor' },
    en: { atandi: 'Assigned', gonderildi: 'Link sent', alindi: 'Guest picked up', tamam: 'Completed', iptal: 'Cancelled', bekliyor: 'Waiting' } };
  var dil = 'tr';
  try { dil = localStorage.getItem('aavs-dil') || ((navigator.language || 'tr').toLowerCase().indexOf('tr') === 0 ? 'tr' : 'en'); } catch (e) {}
  if (!T[dil]) dil = 'tr';
  var S = { csrf: '', giris: false, ad: '', araclar: [], onayli: false, bolum: 'havuz', havuz: [], sayac: null, son: null };
  var $ = function (id) { return document.getElementById(id); };
  function t(k) { return (T[dil] && T[dil][k]) || T.tr[k] || k; }

  function el(tag, at, ic) {
    var e = document.createElement(tag);
    if (at) Object.keys(at).forEach(function (k) {
      var v = at[k]; if (v === null || v === undefined || v === false) return;
      if (k === 'text') e.textContent = v; else if (k === 'on') Object.keys(v).forEach(function (o) { e.addEventListener(o, v[o]); });
      else e.setAttribute(k, v === true ? '' : v);
    });
    (ic || []).forEach(function (c) { if (c === null || c === undefined || c === false) return; e.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return e;
  }
  function tarih(s) { var p = String(s || '').split('-'); return p.length === 3 ? p[2] + '.' + p[1] + '.' + p[0] : String(s || ''); }
  function para(v, pb) {
    var n = Number(v); if (!isFinite(n)) n = 0;
    var tam = Math.round(n) === Math.round(n * 100) / 100;
    var s = n.toLocaleString(dil === 'tr' ? 'tr-TR' : 'en-GB', { minimumFractionDigits: tam ? 0 : 2, maximumFractionDigits: 2 });
    var sim = { TRY: 'TL', EUR: '€', USD: '$', GBP: '£' }[pb] || pb || '';
    return s + ' ' + sim;
  }
  function bildir(m) { var b = $('bildirim'); b.textContent = ''; b.appendChild(el('span', { text: m })); clearTimeout(bildir.z); bildir.z = setTimeout(function () { b.textContent = ''; }, 4000); }

  function istek(islem, veri, tekrar) {
    var o = { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json' } };
    var url = API + '?islem=' + encodeURIComponent(islem);
    if (veri) {
      var f = new URLSearchParams(); f.append('islem', islem); f.append('c', S.csrf);
      Object.keys(veri).forEach(function (k) { f.append(k, veri[k]); });
      o.method = 'POST'; o.body = f; o.headers['Content-Type'] = 'application/x-www-form-urlencoded';
    } else if (arguments.length > 3 && arguments[3]) url += '&' + arguments[3];
    return fetch(url, o).then(function (r) {
      return r.json().catch(function () { return { ok: false, hata: 'json' }; }).then(function (j) {
        if (j && j.csrf) S.csrf = j.csrf;
        if (r.status === 403 && j && j.hata === 'csrf' && veri && !tekrar) return istek(islem, veri, true);
        if (r.status === 401 && j && j.hata === 'oturum') { S.giris = false; ciz(); bildir(t('oturum')); }
        j.status = r.status; return j;
      });
    }, function () { bildir(t('baglanti')); return { ok: false, hata: 'ag' }; });
  }

  // ------------------------------------------------------------ çizim
  function dilUygula() {
    document.documentElement.lang = dil;
    document.title = (S.havuz.length && S.giris ? '(' + S.havuz.length + ') ' : '') + t('baslik') + ' – Antalya Airport VIP';
    $('baslik').textContent = t('baslik');
    $('dil').textContent = t('dilBt'); $('dil').setAttribute('aria-label', t('dilAd'));
    $('cikis').textContent = t('cikis'); $('cikis').hidden = !S.giris;
    $('alt').setAttribute('aria-label', t('bolumler')); $('alt').hidden = !S.giris;
    [].forEach.call(document.querySelectorAll('[data-t]'), function (e) { e.textContent = t(e.getAttribute('data-t')); });
    [].forEach.call(document.querySelectorAll('#alt button'), function (b) { if (b.getAttribute('data-s') === S.bolum) b.setAttribute('aria-current', 'page'); else b.removeAttribute('aria-current'); });
  }
  function rozet(n) {
    var r = $('rozet'); r.hidden = !n; r.textContent = n > 99 ? '99+' : String(n);
    try { if (navigator.setAppBadge) { if (n) navigator.setAppBadge(n); else navigator.clearAppBadge(); } } catch (e) {}
    dilUygula();
  }
  function ana(dugumler) { var m = $('ana'); m.textContent = ''; dugumler.forEach(function (d) { if (d) m.appendChild(d); }); }
  function ciz() {
    dilUygula();
    if (!S.giris) return girisCiz();
    if (S.bolum === 'havuz') havuzCiz(); else if (S.bolum === 'isler') islerYukle(); else hesapYukle();
  }

  function girisCiz() {
    var h = el('p', { 'class': 'hata', role: 'alert', hidden: true });
    var f = el('form', { 'class': 'kart', novalidate: true }, [
      el('h2', { text: t('giris') }), el('p', { 'class': 'kc', text: t('girisAc') }),
      el('label', { 'for': 'k', text: t('kullanici') }), el('input', { id: 'k', name: 'kullanici', type: 'text', autocomplete: 'username', autocapitalize: 'none', spellcheck: 'false', maxlength: '80', required: true }),
      el('label', { 'for': 'p', text: t('sifre') }), el('input', { id: 'p', name: 'sifre', type: 'password', autocomplete: 'current-password', maxlength: '200', required: true }),
      h, el('button', { 'class': 'bt tam ub', type: 'submit', text: t('girisBt') })
    ]);
    f.addEventListener('submit', function (e) {
      e.preventDefault(); var b = f.querySelector('button'); b.disabled = true; h.hidden = true;
      istek('giris', { kullanici: $('k').value.trim(), sifre: $('p').value }).then(function (j) {
        b.disabled = false;
        if (j.ok) { $('p').value = ''; basla(); } else { h.textContent = j.hata === 'ag' ? t('baglanti') : t('girisHata'); h.hidden = false; $('p').focus(); }
      });
    });
    ana([f]);
  }

  function havuzYukle(sessiz) {
    return istek('havuz').then(function (j) {
      if (!j.ok) return;
      S.onayli = !!j.onayli; S.havuz = j.isler || []; S.son = new Date(); rozet(S.havuz.length);
      if (S.bolum === 'havuz' && S.giris) havuzCiz();
    });
  }
  function rota(o) { return (o.nereden || '–') + ' → ' + (o.nereye || '–'); }
  function havuzCiz() {
    var L = [el('h2', { text: t('havuzB') }), el('p', { 'class': 'kc', text: t('havuzAc') })];
    if (!S.onayli) L.push(el('p', { 'class': 'bos', text: t('onaysiz') }));
    else if (!S.havuz.length) L.push(el('p', { 'class': 'bos', text: t('havuzBos') }));
    S.havuz.forEach(function (o) {
      L.push(el('article', { 'class': 'is' }, [
        el('div', { 'class': 'z', text: tarih(o.tarih) + (o.saat ? ' · ' + o.saat : '') }),
        el('div', { 'class': 'r', text: rota(o) }),
        el('div', { 'class': 'm', text: o.kisi + ' ' + t('kisi') + (o.arac ? ' · ' + o.arac : '') }),
        el('div', { 'class': 'ac' }, [el('span', { 'class': 'ucret', text: para(o.ucret, o.pb) }),
          el('button', { 'class': 'bt', type: 'button', text: t('al'), 'aria-label': t('al') + ': ' + tarih(o.tarih) + ' ' + (o.saat || '') + ', ' + rota(o), on: { click: function () { kabulSor(o); } } })])
      ]));
    });
    L.push(el('p', { 'class': 'ipucu' }, [S.son ? t('son') + ': ' + S.son.toLocaleTimeString(dil === 'tr' ? 'tr-TR' : 'en-GB', { hour: '2-digit', minute: '2-digit' }) + ' · ' : '',
      el('button', { 'class': 'bt ik', type: 'button', text: t('yenile'), on: { click: function () { havuzYukle(); } } })]));
    ana(L);
  }
  function kabulSor(o) {
    var d = $('dlg'); var ic = $('dlg-i'); ic.textContent = '';
    $('dlg-b').textContent = t('alB');
    ic.appendChild(el('div', { 'class': 'is' }, [el('div', { 'class': 'z', text: tarih(o.tarih) + (o.saat ? ' · ' + o.saat : '') }), el('div', { 'class': 'r', text: rota(o) }),
      el('div', { 'class': 'm', text: o.kisi + ' ' + t('kisi') + (o.arac ? ' · ' + o.arac : '') }), el('div', { 'class': 'ucret', text: para(o.ucret, o.pb) })]));
    var A = S.araclar || [];
    if (!A.length) ic.appendChild(el('p', { 'class': 'hata', text: t('aracYok') }));
    else {
      var fs = el('fieldset', { 'class': 'fs' }, [el('legend', { text: t('aracSec') })]);
      A.forEach(function (a, i) {
        fs.appendChild(el('label', { 'class': 'sec' }, [el('input', { type: 'radio', name: 'plaka', value: a.plaka, checked: i === 0 }),
          el('span', { text: a.plaka + (a.ad ? ' · ' + a.ad : '') + (a.koltuk ? ' · ' + a.koltuk + (dil === 'tr' ? ' koltuk' : ' seats') : '') })]));
      });
      ic.appendChild(fs);
    }
    $('dlg-h').textContent = t('vazgec'); $('dlg-e').textContent = t('onayla'); $('dlg-e').disabled = !A.length;
    d.returnValue = '';
    d.onclose = function () {
      if (d.returnValue !== 'tamam') return;
      var s = ic.querySelector('input[name=plaka]:checked'); if (!s) return;
      istek('al', { id: o.id, plaka: s.value }).then(function (j) {
        if (j.ok) { bildir(t('alindi')); S.bolum = 'isler'; ciz(); havuzYukle(true); }
        else { bildir(j.hata === 'alinmis' ? t('alinmis') : (j.mesaj || t('hata'))); havuzYukle(); }
      });
    };
    if (d.showModal) d.showModal(); else if (window.confirm(t('alB'))) { d.returnValue = 'tamam'; d.onclose(); }
  }

  function satir(dl, k, v) { if (v === '' || v === null || v === undefined || (Array.isArray(v) && !v.length)) return; dl.appendChild(el('dt', { text: t(k) })); dl.appendChild(el('dd', { text: Array.isArray(v) ? v.join(', ') : String(v) })); }
  function islerYukle() {
    ana([el('h2', { text: t('islerB') }), el('p', { 'class': 'yuk', role: 'status', text: '…' })]);
    istek('islerim').then(function (j) {
      if (!j.ok || S.bolum !== 'isler') return;
      var L = [el('h2', { text: t('islerB') })];
      if (!(j.isler || []).length) L.push(el('p', { 'class': 'bos', text: t('islerBos') }));
      (j.isler || []).forEach(function (o) {
        var dz = (DURUM[dil] || DURUM.tr)[o.durum] || o.durum_ad || o.durum;
        var bas = el('div', { 'class': 'ac a0' }, [el('span', { 'class': 'z', text: tarih(o.tarih) + (o.saat ? ' · ' + o.saat : '') }),
          el('span', { 'class': 'rz' + (o.iptal ? ' ip' : (o.durum === 'tamam' ? ' ok' : '')), text: dz })]);
        var k = el('article', { 'class': 'is' }, [bas, el('div', { 'class': 'r', text: rota(o) })]);
        var dl = el('dl');
        satir(dl, 'ref', o.ref + (o.ayak_toplam > 1 ? ' (' + o.ayak + '/' + o.ayak_toplam + ')' : ''));
        if (!o.iptal) {
          satir(dl, 'nereden', o.nereden_tam); satir(dl, 'nereye', o.nereye_tam); satir(dl, 'adres', o.adres);
          satir(dl, 'ucus', (o.ucus_no || '') + (o.ucus_saat ? ' · ' + o.ucus_saat : ''));
          satir(dl, 'misafir', o.misafir); satir(dl, 'yolcular', o.yolcular); satir(dl, 'ekstra', o.ek);
          if (o.karsilama) satir(dl, 'karsilama', t('karsilamaVar'));
          satir(dl, 'tahsil', o.tahsil ? para(o.tahsil, o.tahsil_pb) + (o.odeme ? ' · ' + t(o.odeme === 'alindi' ? 'odemeAl' : 'odemeYok') : '') : '');
        }
        satir(dl, 'plaka', o.plaka); satir(dl, 'ucret', para(o.ucret, o.pb));
        k.appendChild(dl);
        if (!o.iptal) {
          var bb = el('div', { 'class': 'bb' });
          if (o.link && !o.kapali) bb.appendChild(el('a', { 'class': 'bt', href: o.link, target: '_blank', rel: 'noopener', text: t('baslat') }));
          if (o.kapali) bb.appendChild(el('p', { 'class': 'kc', text: t('kapali') }));
          if (o.tel && o.durum !== 'tamam') {
            var b2 = el('div', { 'class': 'bb2' }, [el('a', { 'class': 'bt ik', href: 'tel:' + o.tel.replace(/[^0-9+]/g, ''), text: t('ara') })]);
            if (o.wa) b2.appendChild(el('a', { 'class': 'bt wa', href: 'https://wa.me/' + o.wa, target: '_blank', rel: 'noopener', text: t('wa') }));
            bb.appendChild(b2);
          }
          k.appendChild(bb);
        }
        L.push(k);
      });
      ana(L);
    });
  }

  function gun(d) { var z = new Date(d.getTime() - d.getTimezoneOffset() * 60000); return z.toISOString().slice(0, 10); }
  function hesapYukle(bas, bit) {
    var n = new Date(); bas = bas || gun(new Date(n.getFullYear(), n.getMonth() - 2, 1)); bit = bit || gun(n);
    ana([el('h2', { text: t('hesapB') }), el('p', { 'class': 'yuk', role: 'status', text: '…' })]);
    istek('hesap', null, false, 'bas=' + encodeURIComponent(bas) + '&bit=' + encodeURIComponent(bit) + '&dil=' + dil).then(function (j) {
      if (!j.ok || S.bolum !== 'hesap') return;
      var bk = el('div', { 'class': 'bak' });
      var B = (j.bakiye || []).filter(function (x) { return Math.abs(x.tutar) >= 0.005; });
      if (!B.length) bk.appendChild(el('b', { text: '0' }));
      B.forEach(function (x) { bk.appendChild(el('b', { 'class': x.tutar < 0 ? 'eksi' : 'arti', text: (x.tutar < 0 ? '−' : '+') + para(Math.abs(x.tutar), x.pb) })); });
      var f = el('form', { 'class': 'tf' }, [
        el('div', null, [el('label', { 'for': 'bas', text: t('bas') }), el('input', { id: 'bas', type: 'date', value: bas, required: true })]),
        el('div', null, [el('label', { 'for': 'bit', text: t('bit') }), el('input', { id: 'bit', type: 'date', value: bit, required: true })]),
        el('button', { 'class': 'bt ik', type: 'submit', text: t('goster') }),
        el('a', { 'class': 'bt', href: API + '?islem=pdf&bas=' + encodeURIComponent(bas) + '&bit=' + encodeURIComponent(bit) + '&dil=' + dil, download: 'ekstre.pdf', id: 'pdf', text: t('pdf') })
      ]);
      f.addEventListener('submit', function (e) { e.preventDefault(); hesapYukle($('bas').value, $('bit').value); });
      var ul = el('ul', { 'class': 'hr' });
      (j.hareketler || []).forEach(function (x) {
        ul.appendChild(el('li', { 'class': x.iptal ? 'iptal' : null }, [el('div', { 'class': 'a' }, [el('div', { text: tarih(x.tarih) + (x.ref ? ' · ' + x.ref : '') }), el('div', { 'class': 'kc', text: x.aciklama + (x.iptal ? ' (' + t('iptalE') + ')' : '') })]),
          el('div', { 'class': 't ' + (x.tur === 'borc' ? 'eksi' : 'arti'), text: (x.tur === 'borc' ? '−' : '+') + para(x.tutar, x.pb) })]));
      });
      ana([el('h2', { text: t('hesapB') }),
        el('section', { 'class': 'kart' }, [el('h3', { text: t('bakiye') }), bk, el('p', { 'class': 'kc', text: t('bakiyeAc') })]),
        el('section', { 'class': 'kart' }, [el('h3', { text: t('hareketler') }), f, (j.hareketler || []).length ? ul : el('p', { 'class': 'kc', text: t('hareketYok') })]),
        (j.kontrol || []).length ? el('section', { 'class': 'kart kontrol' }, [el('h3', { text: t('kontrolB') }), el('p', { 'class': 'kc', text: t('kontrolAc') }),
          el('ul', { 'class': 'hr' }, j.kontrol.map(function (x) { return el('li', null, [el('div', { 'class': 'a' }, [el('div', { text: tarih(x.tarih) + (x.ref ? ' · ' + x.ref : '') }), el('div', { 'class': 'kc', text: x.aciklama })]), el('div', { 'class': 't', text: '0' })]); }))]) : null]);
    });
  }

  // ------------------------------------------------------------ olaylar
  [].forEach.call(document.querySelectorAll('#alt button'), function (b) {
    b.addEventListener('click', function () { S.bolum = b.getAttribute('data-s'); ciz(); if (S.bolum === 'havuz') havuzYukle(); $('ana').focus(); window.scrollTo(0, 0); });
  });
  $('dil').addEventListener('click', function () { dil = dil === 'tr' ? 'en' : 'tr'; try { localStorage.setItem('aavs-dil', dil); } catch (e) {} ciz(); });
  $('cikis').addEventListener('click', function () { istek('cikis', {}).then(function () { S.giris = false; S.havuz = []; rozet(0); ciz(); }); });
  document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible' && S.giris) havuzYukle(true); });
  function zamanla() { clearInterval(S.sayac); S.sayac = setInterval(function () { if (document.visibilityState === 'visible' && S.giris) havuzYukle(true); }, 60000); }

  function basla() {
    istek('durum').then(function (j) {
      if (!j.ok) { ana([el('p', { 'class': 'bos', text: t(j.hata === 'ag' ? 'baglanti' : 'hata') })]); return; }
      S.giris = !!j.giris; S.ad = j.ad || ''; S.araclar = j.araclar || []; S.onayli = !!j.onayli;
      ciz(); if (S.giris) { havuzYukle(); zamanla(); }
    });
  }
  if ('serviceWorker' in navigator) navigator.serviceWorker.register('/surucu-app/sw.js', { scope: '/surucu-app/' }).catch(function () {});
  basla();
})();
