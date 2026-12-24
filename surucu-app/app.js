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
      belgeEngel: 'Belgenizin süresi doldu; havuzu göremez ve iş alamazsınız. Yenilenen belgeyi Antalya Airport VIP’e gönderin. Aldığınız işler İşlerim’de.',
      belgeYakin: 'Belgeniz yakında bitiyor; yenileyip Antalya Airport VIP’e gönderin:', gunKaldi: 'gün kaldı', bugunBiter: 'bugün bitiyor', belgeAl: 'Belge süresi dolduğu için iş alamazsınız.',
      uetds: 'U-ETDS bildirimi işi alan sürücünün/firmanın sorumluluğundadır.',
      szB: 'Partner sözleşmesi', szAc: 'Devam etmek için sözleşmeyi okuyup kabul edin.', szKabul: 'Kabul ediyorum', szHata: 'Sözleşme kabul edilemedi, tekrar deneyin.', szYok: 'Sözleşme metni şu an alınamadı. Antalya Airport VIP ile görüşün.', szBolge: 'Sözleşme metni',
      haftaB: 'Bu hafta', haftaKaz: 'Kazanılan (tamamlanan işler)', haftaTah: 'Araçta aldığınız', haftaOde: 'Size ödenen', haftaAl: 'Sizden alınan', haftaAc: 'Ödemeler haftalık yapılır (Pazartesi–Pazar).',
      puanB: 'Puanınız', puanYok: 'Henüz puan yok.',
      bildB: 'Bildirimler', bildAc: 'Havuza yeni iş konunca ya da aldığınız bir iş geri alınınca bu telefona bildirim gelir (misafir bilgisi yok).', bildAcik: 'Bu telefonda bildirimler açık.', bildKapali: 'Bu telefonda bildirimler kapalı.',
      bildRed: 'Bildirim izni reddedilmiş. Telefonun ayarlarından bu uygulamaya bildirim izni verin.', bildYok: 'Bu tarayıcı bildirimleri desteklemiyor.', bildIos: 'iPhone/iPad: önce Safari’de Paylaş > “Ana Ekrana Ekle” ile uygulamayı ekleyin ve oradan açın (iOS 16.4 ve sonrası).',
      bildAc1: 'Bildirimleri aç', bildKapat: 'Bildirimleri kapat', bildHata: 'Bildirim açılamadı, tekrar deneyin.', bildIpucu: 'Yeni işlerden hemen haberdar olmak için Hesabım’dan bildirimleri açın.',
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
      belgeEngel: 'Your document has expired; you cannot see the pool or accept jobs. Send the renewed document to Antalya Airport VIP. Your accepted jobs stay in My jobs.',
      belgeYakin: 'Your document expires soon; renew it and send it to Antalya Airport VIP:', gunKaldi: 'days left', bugunBiter: 'expires today', belgeAl: 'You cannot accept jobs because a document has expired.',
      uetds: 'The U-ETDS notification is the responsibility of the driver/company that accepted the job.',
      szB: 'Partner agreement', szAc: 'Please read and accept the agreement to continue.', szKabul: 'I accept', szHata: 'The agreement could not be accepted, please try again.', szYok: 'The agreement text is not available right now. Please contact Antalya Airport VIP.', szBolge: 'Agreement text',
      haftaB: 'This week', haftaKaz: 'Earned (completed jobs)', haftaTah: 'Collected in the vehicle', haftaOde: 'Paid to you', haftaAl: 'Received from you', haftaAc: 'Payments are made weekly (Monday–Sunday).',
      puanB: 'Your rating', puanYok: 'No rating yet.',
      bildB: 'Notifications', bildAc: 'This phone gets a notification when a new job enters the pool or a job you accepted is taken back (no guest data).', bildAcik: 'Notifications are on for this phone.', bildKapali: 'Notifications are off for this phone.',
      bildRed: 'Notification permission was denied. Allow notifications for this app in your phone settings.', bildYok: 'This browser does not support notifications.', bildIos: 'iPhone/iPad: first add the app with Safari Share > “Add to Home Screen” and open it from there (iOS 16.4 or later).',
      bildAc1: 'Turn on notifications', bildKapat: 'Turn off notifications', bildHata: 'Could not turn on notifications, please try again.', bildIpucu: 'Turn on notifications in Account to hear about new jobs right away.',
      kontrolB: 'Jobs under review', kontrolAc: 'These jobs are not booked to your account until Antalya Airport VIP has checked them (amount 0).',
      dilBt: 'TR', dilAd: 'TR – Türkçe'
    }
  };
  var DURUM = { tr: { atandi: 'Sürücü atandı', gonderildi: 'Link gönderildi', alindi: 'Misafir alındı', tamam: 'Tamamlandı', iptal: 'İptal', bekliyor: 'Bekliyor' },
    en: { atandi: 'Assigned', gonderildi: 'Link sent', alindi: 'Guest picked up', tamam: 'Completed', iptal: 'Cancelled', bekliyor: 'Waiting' } };
  var dil = 'tr';
  try { dil = localStorage.getItem('aavs-dil') || ((navigator.language || 'tr').toLowerCase().indexOf('tr') === 0 ? 'tr' : 'en'); } catch (e) {}
  if (!T[dil]) dil = 'tr';
  var S = { csrf: '', giris: false, ad: '', araclar: [], onayli: false, bolum: 'havuz', havuz: [], sayac: null, son: null, vapid: '', abone: false, sozlesme: false, belge: { gecmis: [], yakin: [] }, engel: false };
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
        if (r.status === 403 && j && j.hata === 'sozlesme' && !S.sozlesme) { S.sozlesme = true; ciz(); }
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
    if (S.sozlesme) return sozlesmeCiz();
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
      S.onayli = !!j.onayli; S.havuz = j.isler || []; S.son = new Date(); S.engel = !!j.engel; if (j.belge) S.belge = j.belge; rozet(S.havuz.length);
      if (S.bolum === 'havuz' && S.giris) havuzCiz();
    });
  }
  function rota(o) { return (o.nereden || '–') + ' → ' + (o.nereye || '–'); }
  function havuzCiz() {
    var L = [el('h2', { text: t('havuzB') }), el('p', { 'class': 'kc', text: t('havuzAc') })];
    if (S.onayli && !S.abone && pushVar() && S.vapid) L.push(el('p', { 'class': 'kc ipucu2', text: t('bildIpucu') }));
    L.push(belgeKart());
    if (!S.onayli) L.push(el('p', { 'class': 'bos', text: t('onaysiz') }));
    else if (S.engel) { /* belgesi dolmuş: havuz yok */ }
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
        else { bildir(j.hata === 'alinmis' ? t('alinmis') : (j.hata === 'belge' ? t('belgeAl') : (dil === 'tr' && j.mesaj ? j.mesaj : t('hata')))); havuzYukle(); }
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
        if (!o.iptal) k.appendChild(el('p', { 'class': 'kc uetds', text: t('uetds') }));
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

  // ------------------------------------------------------------ bildirimler (Web Push; içeriksiz, sw özeti sunucudan alır)
  function pushVar() { return 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window; }
  function ios() { return /iPhone|iPad|iPod/.test(navigator.userAgent || '') && !(window.navigator.standalone || (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches)); }
  function anahtar(b) { var p = '='.repeat((4 - b.length % 4) % 4), s = atob((b + p).replace(/-/g, '+').replace(/_/g, '/')), o = new Uint8Array(s.length); for (var i = 0; i < s.length; i++) o[i] = s.charCodeAt(i); return o; }
  function b64u(buf) { var s = '', a = new Uint8Array(buf); for (var i = 0; i < a.length; i++) s += String.fromCharCode(a[i]); return btoa(s).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, ''); }
  function pushDurum() {
    if (!pushVar()) return Promise.resolve('yok');
    if (Notification.permission === 'denied') return Promise.resolve('red');
    return navigator.serviceWorker.getRegistration('/surucu-app/').then(function (r) { return r ? r.pushManager.getSubscription() : null; }).then(function (s) { return s ? 'acik' : 'kapali'; }, function () { return 'kapali'; });
  }
  function pushAc() {
    return Notification.requestPermission().then(function (iz) {
      if (iz !== 'granted') throw new Error('izin');
      return navigator.serviceWorker.ready;
    }).then(function (r) { return r.pushManager.getSubscription().then(function (s) { return s || r.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: anahtar(S.vapid) }); }); })
      .then(function (s) { return istek('push_abone', { endpoint: s.endpoint, p256dh: b64u(s.getKey('p256dh')), auth: b64u(s.getKey('auth')), dil: dil }); })
      .then(function (j) { if (!j.ok) throw new Error(j.hata || 'hata'); });
  }
  function pushKapat() {
    return navigator.serviceWorker.getRegistration('/surucu-app/').then(function (r) { return r ? r.pushManager.getSubscription() : null; }).then(function (s) {
      if (!s) return; var e = s.endpoint; return s.unsubscribe().catch(function () {}).then(function () { return istek('push_sil', { endpoint: e }); });
    });
  }
  function bildKart() {
    var k = el('section', { 'class': 'kart', id: 'bild' }, [el('h3', { text: t('bildB') }), el('p', { 'class': 'kc', text: t('bildAc') })]);
    var d = el('p', { role: 'status', text: '…' }); k.appendChild(d);
    if (ios()) k.appendChild(el('p', { 'class': 'kc', text: t('bildIos') }));
    pushDurum().then(function (v) {
      S.abone = v === 'acik';
      d.textContent = t({ acik: 'bildAcik', kapali: 'bildKapali', red: 'bildRed', yok: 'bildYok' }[v]);
      if (v === 'yok' || v === 'red' || !S.vapid) return;
      var b = el('button', { 'class': 'bt' + (v === 'acik' ? ' ik' : '') + ' tam', type: 'button', text: t(v === 'acik' ? 'bildKapat' : 'bildAc1') });
      b.addEventListener('click', function () {
        b.disabled = true;
        (v === 'acik' ? pushKapat() : pushAc()).then(function () { var x = bildKart(); k.parentNode.replaceChild(x, k); }, function () { b.disabled = false; bildir(t('bildHata')); pushDurum().then(function (w) { if (w === 'red') d.textContent = t('bildRed'); }); });
      });
      k.appendChild(b);
    });
    return k;
  }

  // ------------------------------------------------------------ belge uyarısı, sözleşme, hafta özeti
  function belgeSatir(x) { return (dil === 'en' ? x.en : x.tr) + ' – ' + tarih(x.tarih); }
  function belgeKart() {
    var B = S.belge || {}, g = B.gecmis || [], y = B.yakin || [];
    if (!g.length && !y.length) return null;
    var k = el('section', { 'class': 'kart belge', role: g.length ? 'alert' : null });
    if (g.length) { k.appendChild(el('p', { 'class': 'hata', text: t('belgeEngel') })); k.appendChild(el('ul', null, g.map(function (x) { return el('li', { text: belgeSatir(x) }); }))); }
    if (y.length) { k.appendChild(el('p', { 'class': 'uy', text: t('belgeYakin') })); k.appendChild(el('ul', null, y.map(function (x) { return el('li', { text: belgeSatir(x) + ' (' + (x.gun > 0 ? x.gun + ' ' + t('gunKaldi') : t('bugunBiter')) + ')' }); }))); }
    return k;
  }
  function sozlesmeCiz() {
    ana([el('h2', { text: t('szB') }), el('p', { 'class': 'yuk', role: 'status', text: '…' })]);
    istek('sozlesme', null, false, 'dil=' + dil).then(function (j) {
      if (!j.ok) return;
      if (!j.gerekli) { S.sozlesme = false; ciz(); havuzYukle(); return; }
      if (!j.metin || !(j.surum > 0 || j.surum)) { ana([el('h2', { text: t('szB') }), el('p', { 'class': 'bos', text: t('szYok') })]); return; }
      var b = el('button', { 'class': 'bt tam ub', type: 'button', text: t('szKabul') });
      b.addEventListener('click', function () {
        b.disabled = true;
        istek('sozlesme_kabul', { surum: j.surum, dil: dil }).then(function (r) {
          if (r.ok) { S.sozlesme = false; S.bolum = 'havuz'; ciz(); havuzYukle(); }
          else if (r.hata === 'surum') sozlesmeCiz(); // bu arada yeni sürüm yayınlandı: yeni metni göster
          else { b.disabled = false; bildir(t('szHata')); }
        });
      });
      ana([el('h2', { text: t('szB') }), el('p', { 'class': 'kc', text: t('szAc') }),
        el('div', { 'class': 'kart sz', tabindex: '0', role: 'region', 'aria-label': t('szBolge') }, [el('p', { text: j.metin })]), b]);
    });
  }
  function paraListe(L) { L = (L || []).filter(function (x) { return Math.abs(x.tutar) >= 0.005; }); return L.length ? L.map(function (x) { return para(x.tutar, x.pb); }).join(' · ') : '0'; }
  function haftaKart(h) {
    if (!h) return null;
    var dl = el('dl');
    [['haftaKaz', h.kazanc], ['haftaTah', h.tahsil], ['haftaOde', h.odenen], ['haftaAl', h.alinan]].forEach(function (x) { dl.appendChild(el('dt', { text: t(x[0]) })); dl.appendChild(el('dd', { text: paraListe(x[1]) })); });
    return el('section', { 'class': 'kart', id: 'hafta' }, [el('h3', { text: t('haftaB') + ' · ' + tarih(h.bas) + ' – ' + tarih(h.bit) }), dl, el('p', { 'class': 'kc', text: t('haftaAc') })]);
  }
  function puanKart(p) {
    if (!p) return null;
    return el('section', { 'class': 'kart' }, [el('h3', { text: t('puanB') }), el('p', { text: p.ort === null ? t('puanYok') : '★ ' + String(p.ort).replace('.', dil === 'tr' ? ',' : '.') + ' (' + p.sayi + ')' })]);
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
        haftaKart(j.hafta), puanKart(j.puan),
        el('section', { 'class': 'kart' }, [el('h3', { text: t('hareketler') }), f, (j.hareketler || []).length ? ul : el('p', { 'class': 'kc', text: t('hareketYok') })]),
        bildKart(),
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
      S.giris = !!j.giris; S.ad = j.ad || ''; S.araclar = j.araclar || []; S.onayli = !!j.onayli; S.vapid = j.vapid || ''; S.sozlesme = !!j.sozlesme; if (j.belge) S.belge = j.belge;
      if (S.giris && /^#(havuz|isler|hesap)$/.test(location.hash)) S.bolum = location.hash.slice(1);
      if (S.giris) pushDurum().then(function (v) { S.abone = v === 'acik'; if (S.bolum === 'havuz') havuzCiz(); });
      ciz(); if (S.giris) { havuzYukle(); zamanla(); }
    });
  }
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/surucu-app/sw.js', { scope: '/surucu-app/' }).catch(function () {});
    navigator.serviceWorker.addEventListener('message', function (e) { if (e.data && /^(havuz|isler|hesap)$/.test(e.data.t || '') && S.giris) { S.bolum = e.data.t; ciz(); if (S.bolum === 'havuz') havuzYukle(); } });
  }
  window.addEventListener('hashchange', function () { var m = /^#(havuz|isler|hesap)$/.exec(location.hash); if (m && S.giris) { S.bolum = m[1]; ciz(); if (S.bolum === 'havuz') havuzYukle(); } });
  basla();
})();
