<?php
// Antalya Airport VIP – "VIP" iş takip uygulaması (yalnız sahip). Adres: /isler.php (sitede bağlantı verilmez; telefona ana ekran uygulaması olarak eklenir).
// Bugünün ve yaklaşan günlerin işlerini gösterir, bildirim gönderir. Kayda yalnız üç işlem yazar (sahibin isteği 2026-12-29 ve 31): sürücü atama, "Tamamlandı" ve "Onay/Tur mesajı gönderildi" işareti; diğer her değişiklik yonetim.php'den yapılır.
// Giriş: yönetim panelinin kullanıcı adı/şifresi (av_girisDene, aynı deneme sınırı). Oturum çerezi 30 gün; telefonlar Ayarlar'dan tek tek kapatılabilir.
require __DIR__ . '/aav-ortak.php';
require __DIR__ . '/aav-isler.php';
if (is_file(__DIR__ . '/aav-onay-posta.php')) require_once __DIR__ . '/aav-onay-posta.php'; // Onay e-postası (2027-01-02)
@ini_set('display_errors', '0');
$nonce = base64_encode(random_bytes(12));
header('X-Robots-Tag: noindex, nofollow, noarchive'); header('Referrer-Policy: no-referrer'); header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY'); header('Cache-Control: no-store, max-age=0');
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
$ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0');
function is_cerez($v, $bitis) { global $https; setcookie(AIS_CEREZ, $v, array('expires' => $bitis, 'path' => '/isler.php', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax')); }

function is_suruculer() { // sürücü rehberi (yönetim › Sürücüler): yalnız ad ve plaka gider
  $o = array(); foreach (av_suruculer() as $id => $s) if (trim((string)($s['ad'] ?? '')) !== '') $o[] = array('id' => (string)$id, 'ad' => (string)$s['ad'], 'plaka' => (string)($s['plaka'] ?? ''));
  usort($o, function ($a, $b) { return strcmp(av_lower($a['ad']), av_lower($b['ad'])); }); return $o;
}

$t = $_COOKIE[AIS_CEREZ] ?? ''; $kod = ''; $cihaz = null;
if (is_string($t) && preg_match('/^[a-f0-9]{64}$/', $t)) { $kod = ais_kod($t); $cihaz = ais_cihaz($kod); }

// ------------------------------------------------------------ API (JSON; özel başlık zorunlu: başka site bu isteği yapamaz)
if (isset($_GET['islem'])) {
  header('Content-Type: application/json; charset=utf-8');
  $yaz = function ($a, $k = 200) { http_response_code($k); echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE); exit; };
  if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($_SERVER['HTTP_X_ISLER'] ?? '') !== '1') $yaz(array('ok' => false, 'hata' => 'istek'), 400);
  $islem = $_GET['islem']; $v = json_decode((string)file_get_contents('php://input', false, null, 0, 20000), true); if (!is_array($v)) $v = array();
  if ($islem === 'giris') {
    $kalan = av_kilitli($ip); if ($kalan > 0) $yaz(array('ok' => false, 'mesaj' => 'Çok fazla hatalı deneme. ' . ceil($kalan / 60) . ' dakika sonra tekrar deneyin.'), 429);
    $u = $v['u'] ?? ''; $p = $v['p'] ?? '';
    if (is_string($u) && is_string($p) && av_girisDene(av_kes1($u, 60), substr($p, 0, 200))) {
      av_basarili($ip); if ($kod !== '') ais_sil($kod);
      $y = ais_ekle($_SERVER['HTTP_USER_AGENT'] ?? ''); if ($y === '') $yaz(array('ok' => false, 'mesaj' => 'Kaydedilemedi, tekrar deneyin.'), 500);
      is_cerez($y, time() + AIS_OMUR); av_iz('ISLER giris'); $yaz(array('ok' => true));
    }
    av_basarisiz($ip); usleep(800000); $yaz(array('ok' => false, 'mesaj' => 'Kullanıcı adı veya şifre hatalı.'), 401);
  }
  if (!$cihaz) $yaz(array('ok' => false, 'hata' => 'giris', 'kod' => $kod === '' ? 'G1' : 'G2'), 401); // G1: telefon giriş kaydını göndermedi, G2: kayıt sunucuda yok/süresi doldu
  if ($islem === 'liste') {
    if ((int)$cihaz['son'] < time() - 3600) { ais_degistir($kod, function ($c) { $c['son'] = time(); return $c; }); is_cerez($t, time() + AIS_OMUR); }
    $s = ais_simdi(); $b = date('Y-m-d', $s); $T = av_tumu(); $G = ais_gecmis($T);
    $yaz(array('ok' => true, 'bugun' => $b, 'yarin' => date('Y-m-d', strtotime($b . ' +1 day')), 'saat' => date('H:i', $s), 'bildirim' => !empty($cihaz['push']), 'cron_ok' => ais_zamanSon() > time() - 900, 'isler' => array_map('ais_ozet', ais_yaklasan($T)),
      'eski' => array_map('ais_ozet', ais_kapanmamis($G)), 'gecmis_n' => count($G), 'suruculer' => is_suruculer()));
  }
  if ($islem === 'gecmis') $yaz(array('ok' => true, 'isler' => array_map('ais_ozet', ais_gecmis()))); // son 10 gün
  if ($islem === 'mesaj') { // Onay ve Tur düğmelerinin WhatsApp bağlantıları: yönetim panelindeki metnin aynısı (aav-mesaj.php'yi kurulum yonetim.php'den çıkarır). Telefon yoksa boş gelir.
    $k = $v['k'] ?? ''; $r = av_tokenOk($k) ? av_transfer($k) : null; if (!$r) $yaz(array('ok' => false, 'mesaj' => 'Kayıt bulunamadı. Listeyi yenileyin.'), 404);
    foreach (array('aav-harita.php', 'aav-mesaj.php') as $f) if (is_file(__DIR__ . '/' . $f)) require_once __DIR__ . '/' . $f;
    if (!function_exists('ym_waMetin')) $yaz(array('ok' => false, 'mesaj' => 'Mesaj hazırlanamadı. Bu mesajı panelden gönderebilirsiniz.'), 409);
    $yaz(array('ok' => true, 'onay' => (string)ym_waMetin($r, 'onay'), 'tur' => (string)ym_waMetin($r, 'tur')));
  }
  if ($islem === 'gonderildi') {
    $k = is_string($v['k'] ?? null) ? $v['k'] : ''; $m = $v['t'] ?? ''; if (!in_array($m, array('onay', 'tur'), true)) $yaz(array('ok' => false, 'hata' => 'istek'), 400);
    $h = ais_mesajGitti($k, $m); $r = av_tokenOk($k) ? av_transfer($k) : null; av_iz('ISLER ' . $m . ' mesaji ' . ($r['ref'] ?? '') . ' ' . ($h === '' ? 'ok' : 'RED: ' . $h));
    $p = null; if ($h === '' && $m === 'onay' && function_exists('aop_gonder')) { $g = aop_gonder($k, false); $p = array('d' => $g[0], 'm' => $g[1], 'g' => ais_posta(av_transfer($k))); } // Onay'la birlikte misafirin e-postasına da gider
    $yaz(array('ok' => $h === '', 'mesaj' => $h, 'posta' => $p), $h === '' ? 200 : 409);
  }
  if ($islem === 'posta') { // "E-posta" düğmesi (telefonda sorulup onaylandı)
    $k = is_string($v['k'] ?? null) ? $v['k'] : ''; if (!function_exists('aop_gonder')) $yaz(array('ok' => false, 'mesaj' => 'E-posta şu an gönderilemiyor.'), 409);
    $g = aop_gonder($k, true); $yaz(array('ok' => true, 'posta' => array('d' => $g[0], 'm' => $g[1], 'g' => ais_posta(av_tokenOk($k) ? av_transfer($k) : null))));
  }
  if ($islem === 'surucu' || $islem === 'tamamla') { // sahibin işlemleri
    $m = function ($a, $n) use ($v) { return is_string($v[$a] ?? null) ? av_kes1($v[$a], $n) : ''; }; $k = $m('k', 40);
    $h = $islem === 'surucu' ? ais_surucuAta($k, $m('sid', 16), $m('ad', 60), $m('plaka', 16)) : ais_tamamla($k);
    $r = av_tokenOk($k) ? av_transfer($k) : null; av_iz('ISLER ' . $islem . ' ' . ($r['ref'] ?? '') . ' ' . ($h === '' ? 'ok' : 'RED: ' . $h));
    $yaz(array('ok' => $h === '', 'mesaj' => $h), $h === '' ? 200 : 409);
  }
  if ($islem === 'bildirim') { $n = 0; foreach (ais_yaklasan() as $r) if (array_key_exists('okundu', $r) && $r['okundu'] === false) $n++; $yaz(array('ok' => true, 'yeni' => $n, 'olay' => ais_olaylar($cihaz))); }
  if ($islem === 'goruldu') { $id = array_filter((array)($v['id'] ?? array()), 'is_string'); ais_gosterildi(array_slice($id, 0, 20)); $yaz(array('ok' => ais_degistir($kod, function ($c) use ($id) { $c['olay'] = array_values(array_filter(ais_olaylar($c), function ($o) use ($id) { return !in_array($o['id'], $id, true); })); return $c; }))); }
  if ($islem === 'ayar') {
    $L = array(); foreach (ais_cihazlar() as $k => $c) $L[] = array('k' => substr($k, 0, 16), 'ad' => $c['ad'], 'giris' => date('d.m.Y H:i', $c['giris']), 'son' => date('d.m.Y H:i', $c['son']), 'bu' => $k === $kod, 'bildirim' => !empty($c['push']));
    $z = ais_zamanSon(); $yaz(array('ok' => true, 'cihazlar' => $L, 'anahtar' => apu_acik(), 'cron' => ais_cronSatiri(), 'cron_son' => $z ? date('d.m.Y H:i', $z) : '', 'cron_ok' => $z > time() - 900, 'kayit' => ais_kayitlar(), 'gonderim' => ais_durum()['gonderim'] ?? null));
  }
  if ($islem === 'abone') { $e = $v['endpoint'] ?? ''; $h = is_string($e) ? av_kes1((string)parse_url($e, PHP_URL_HOST), 60) : ''; $o = ais_abone($kod, $e); av_iz('ISLER bildirim ' . ($o ? 'acildi ' : 'ACILAMADI ') . $h); $yaz(array('ok' => $o, 'mesaj' => $o ? '' : 'Bildirim servisi kabul edilmedi (' . $h . ').')); }
  if ($islem === 'abone_sil') $yaz(array('ok' => ais_degistir($kod, function ($c) { $c['push'] = null; $c['olay'] = array(); $c['gonder'] = 0; return $c; })));
  if ($islem === 'dene') {
    if (empty($cihaz['push'])) $yaz(array('ok' => false, 'mesaj' => 'Önce bildirimleri açın.'));
    ais_kuyruk(array(ais_olay('dene' . microtime(true), 'Deneme bildirimi', 'Bildirimler bu telefonda çalışıyor.', ais_simdi() + 600)), $kod); $g = ais_gonder($kod);
    $yaz(array('ok' => $g[0] > 0, 'mesaj' => $g[0] ? 'Gönderildi, birazdan gelir.' : 'Gönderilemedi. Bildirimleri kapatıp yeniden açın.'));
  }
  if ($islem === 'kapat') { $h = $v['k'] ?? ''; $n = 0; if (is_string($h) && strlen($h) === 16) foreach (array_keys(ais_cihazlar()) as $k) if (substr($k, 0, 16) === $h && $k !== $kod) { ais_sil($k); $n++; } av_iz('ISLER telefon kapatildi'); $yaz(array('ok' => $n > 0)); }
  if ($islem === 'cikis') { ais_sil($kod); is_cerez('', 1); $yaz(array('ok' => true)); }
  $yaz(array('ok' => false, 'hata' => 'islem'), 404);
}

header('Content-Type: text/html; charset=utf-8');
header("Content-Security-Policy: default-src 'none'; style-src 'nonce-$nonce'; img-src 'self'; script-src 'nonce-$nonce'; connect-src 'self'; manifest-src 'self'; worker-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
?><!DOCTYPE html>
<html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="robots" content="noindex,nofollow,noarchive"><title>VIP</title>
<meta name="theme-color" content="#3b2a73"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="VIP">
<link rel="manifest" href="/isler.webmanifest"><link rel="icon" href="/img/logo/vip-isler-192.png"><link rel="apple-touch-icon" href="/img/logo/vip-isler-180.png">
<style nonce="<?= $nonce ?>">
*{box-sizing:border-box}[hidden]{display:none!important}
body{margin:0;background:#f1eef8;color:#1f1536;font:16px/1.4 system-ui,-apple-system,Roboto,Arial,sans-serif;-webkit-text-size-adjust:100%}
.w{max-width:680px;margin:0 auto;padding:0 12px calc(40px + env(safe-area-inset-bottom))}
header{position:sticky;top:0;z-index:2;background:#3b2a73;color:#fff;padding-top:env(safe-area-inset-top)}
.ust{max-width:680px;margin:0 auto;padding:10px 12px;display:flex;align-items:center;gap:10px}
.ust img{width:40px;height:40px;border-radius:9px}.ust h1{font-size:18px;margin:0;line-height:1.2}.ust p{margin:0;font-size:13px;color:#ded3f5}.ust>div{flex:1;min-width:0}
.ust button{width:44px;height:44px;border:0;border-radius:10px;background:#54409a;color:#fff;font-size:20px}
.sek{display:flex;gap:6px;overflow-x:auto;padding:10px 0 4px;scrollbar-width:none}.sek::-webkit-scrollbar{display:none}
.sek button{flex:none;min-height:40px;padding:0 13px;border-radius:20px;border:1px solid #cdbfe8;background:#fff;color:#3b2a73;font-family:inherit;font-size:14px;font-weight:600}
.sek button[aria-pressed=true]{background:#3b2a73;color:#fff;border-color:#3b2a73}
h2.gun{margin:18px 2px 6px;font-size:16px;display:flex;justify-content:space-between}h2.gun span{font-weight:400;color:#5a4c79}h2.gun.b{color:#8a1c1c}
.is{background:#fff;border:1px solid #d9cff0;border-radius:12px;margin-bottom:8px;overflow:hidden}.is.yeni{border:2px solid #d4af37}.is.bitti{background:#eeebf4}
summary{list-style:none;display:grid;grid-template-columns:58px 1fr 14px;gap:8px;padding:11px 10px;cursor:pointer;align-items:center}summary::-webkit-details-marker{display:none}
summary:after{content:"›";font-size:22px;color:#5a4c79;transform:rotate(90deg);line-height:1}details[open]>summary:after{transform:rotate(-90deg)}
.st{font-weight:700;font-size:20px;line-height:1.1}.st small{display:block;font-size:11px;font-weight:600;color:#5a4c79}
.rt{font-weight:600;overflow-wrap:anywhere}.al{font-size:14px;color:#5a4c79}.uy{color:#a61b1b;font-weight:700}.ok{color:#14663a;font-weight:600}.mi{color:#3b2a73;font-weight:600;overflow-wrap:anywhere}
.et{display:inline-block;font-size:12px;font-weight:700;border-radius:6px;padding:1px 7px;margin-right:4px;background:#ece6f7;color:#3b2a73}.et.y{background:#d4af37;color:#1a1100}.et.g{background:#d9f2e0;color:#14532d}.et.n{background:#fde8e6;color:#8a1c1c}.et.h{background:#cfe3fa;color:#0b4a8f}
.dt{border-top:1px solid #ece6f7;padding:8px 12px 12px}dl{margin:0;display:grid;grid-template-columns:auto 1fr;gap:5px 12px;font-size:15px}dt{color:#5a4c79}dd{margin:0;overflow-wrap:anywhere}
.uc{display:inline-flex;align-items:center;min-height:40px;padding:0 14px;border-radius:10px;background:#3b2a73;color:#fff;font-weight:700;text-decoration:none;white-space:nowrap}.ud{align-self:center}
.bt{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:0 14px;border-radius:10px;border:0;background:#ece6f7;color:#3b2a73;font-family:inherit;font-size:15px;font-weight:600;white-space:nowrap;text-decoration:none;cursor:pointer}
.bt.a{background:#d4af37;color:#1a1100}.bt.w{background:#14663a;color:#fff;max-width:none;margin:0}.bt.s{background:#fde8e6;color:#8a1c1c}.bs{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}.bs .bt{flex:1}.b3{display:flex;gap:8px;margin-top:8px}dl+.b3{margin-top:12px}.b3 .bt{flex:1 1 0;min-width:0;min-height:48px;padding:4px 6px;line-height:1.15;white-space:normal;text-align:center}.bt.g{background:#d9f2e0;color:#14532d}.bt[aria-disabled=true]{opacity:.45}.sf{background:#f7f4fd;border:1px solid #d9cff0;border-radius:10px;padding:4px 12px 12px;margin-top:12px}.is .bt.w{color:#fff}
.kt{background:#fff;border:1px solid #d9cff0;border-radius:12px;padding:14px;margin:12px 0}.kt h2{font-size:17px;margin:0 0 6px}.kt p{margin:0 0 10px;font-size:15px}
.dv{border-color:#d4af37;background:#fffaf0}.ht{background:#fde8e6;color:#8a1c1c;border-radius:10px;padding:10px 12px;margin:10px 0;font-weight:600}
label{display:block;font-size:14px;margin:10px 0 4px}input,select{width:100%;background:#fff;color:#1f1536;font-family:inherit;font-size:16px;padding:12px;border:1px solid #9a86c8;border-radius:10px}
.gr{max-width:360px;margin:9vh auto 0;text-align:center}.gr img{width:130px;border-radius:26px}.gr form{text-align:left}.gr .bt{width:100%;margin-top:16px}
.th{border-top:1px solid #ece6f7;padding:10px 0;display:flex;gap:10px;align-items:center;justify-content:space-between;font-size:15px}.th small{color:#5a4c79;display:block}
code{display:block;background:#f1eef8;padding:10px;border-radius:8px;font-size:13px;overflow-wrap:anywhere;user-select:all;-webkit-user-select:all}.bos{text-align:center;color:#5a4c79;padding:40px 10px}
button:focus-visible,a:focus-visible,summary:focus-visible,input:focus-visible,select:focus-visible{outline:3px solid #d4af37;outline-offset:2px}
</style></head><body>
<?php // Sayfa herkese AYNI boş kabuktur (veri yok). Giriş durumu API'den öğrenilir: ana ekran simgesinden açılışta çerez ilk sayfa isteğinde gelmeyebilir. ?>
<main class="w" id="G" hidden><div class="gr"><img src="/img/logo/vip-isler-512.png" alt="VIP" width="130" height="130"><h1>İş takibi</h1><p>Yönetim panelinin kullanıcı adı ve şifresiyle girin. Bu telefonda 30 gün açık kalır.</p>
<form id="gf"><div id="gh" class="ht" role="alert" hidden></div><label for="u">Kullanıcı adı</label><input id="u" autocomplete="username" autocapitalize="none" required><label for="p">Şifre</label><input id="p" type="password" autocomplete="current-password" required><button class="bt a">Giriş yap</button></form><p class="al" id="gk"></p></div></main>
<div id="U" hidden><header><div class="ust"><img src="/img/logo/vip-isler-192.png" alt="" width="40" height="40"><div><h1 id="oz">İşler</h1><p id="oz2" aria-live="polite">Yükleniyor…</p></div><button id="yn" aria-label="Yenile">↻</button><button id="ay" aria-label="Ayarlar" aria-expanded="false">⚙</button></div></header>
<main class="w"><div id="ht" class="ht" role="alert" hidden></div>
<div id="L"><section id="dv" class="kt dv" hidden><h2 id="dvh">Bildirimleri açın</h2><p id="dvm">Yeni rezervasyon gelince telefonunuz haber versin.</p><button class="bt a" id="dvb">Bildirimleri aç</button></section><div class="sek" id="sek"></div><div id="li"></div></div>
<div id="A" hidden></div></main></div>
<p id="B" class="bos" role="status">Açılıyor…</p>
<script nonce="<?= $nonce ?>">
(function(){"use strict";
var $=function(i){return document.getElementById(i)};
function api(i,v,kal){return fetch("/isler.php?islem="+i,{method:"POST",credentials:"same-origin",cache:"no-store",keepalive:!!kal,headers:{"X-Isler":"1","Content-Type":"application/json"},body:JSON.stringify(v||{})}).then(function(r){return r.json().then(function(j){if(r.status===401&&j.hata==="giris")girisGoster(j.kod);return j})})}
var sw="serviceWorker"in navigator?navigator.serviceWorker.register("/isler-sw.js",{scope:"/isler.php"}).catch(function(){return null}):Promise.resolve(null);
function girisGoster(k){$("U").hidden=true;$("B").hidden=true;$("G").hidden=false;$("gk").textContent=k==="G2"?"Oturum kapanmış ("+k+").":""}
$("gf").addEventListener("submit",function(e){e.preventDefault();var b=e.target.querySelector("button");b.disabled=true;$("gh").hidden=true;
  api("giris",{u:$("u").value,p:$("p").value}).then(function(j){if(j.ok)location.reload();else{$("gh").textContent=j.mesaj||"Giriş yapılamadı.";$("gh").hidden=false;b.disabled=false}}).catch(function(){$("gh").textContent="Bağlantı kurulamadı.";$("gh").hidden=false;b.disabled=false})});
function el(t,c,x){var e=document.createElement(t);if(c)e.className=c;if(x!=null)e.textContent=x;return e}
function bt(x,c,h){var e=el(h?"a":"button","bt "+(c||""),x);if(h)e.href=h;return e}
var D=null,F="hepsi",acik={},duzen=false,GN=["Pazar","Pazartesi","Salı","Çarşamba","Perşembe","Cuma","Cumartesi"],AY=["Ocak","Şubat","Mart","Nisan","Mayıs","Haziran","Temmuz","Ağustos","Eylül","Ekim","Kasım","Aralık"];
function gun(s){var p=s.split("-"),d=new Date(+p[0],p[1]-1,+p[2]);return +p[2]+" "+AY[p[1]-1]+" "+GN[d.getDay()]}
var SZ=[["hepsi","Yaklaşan",function(r){return !r.eski}],["gecmis","Geçmiş",function(){return false}],["eski","Kapanmamış",function(r){return r.eski}],["bugun","Bugün",function(r){return r.tarih===D.bugun}],["yarin","Yarın",function(r){return r.tarih===D.yarin}],["yeni","Yeni",function(r){return r.yeni&&!r.eski}],["bos","Sürücüsüz",function(r){return r.surucusuz&&!r.eski}]];
function yolla(i,v,b){b.disabled=true;return api(i,v).then(function(j){if(j.hata==="giris")return;if(!j.ok){alert(j.mesaj||"Kaydedilemedi, tekrar deneyin.");b.disabled=false;return}duzen=false;son="";(function y(){if(mesgul)setTimeout(y,250);else yukle(true)})()}).catch(function(){alert("Bağlantı kurulamadı, kaydedilemedi. Tekrar deneyin.");b.disabled=false})}
function surucuForm(r,kap,dg){ // sürücü atama: rehberden seç ya da elle yaz
  var f=el("form","sf"),i="s"+r.k.slice(0,8),l1=el("label","","Sürücü"),s=el("select"),l2=el("label","","Sürücü adı soyadı"),a=el("input"),l3=el("label","","Plaka"),p=el("input"),sec="";
  function op(v,x){var o=el("option","",x);o.value=v;s.appendChild(o)}
  op("",r.surucu?"— sürücüyü kaldır —":"— sürücü seç —");(D.suruculer||[]).forEach(function(z){op(z.id,z.ad+(z.plaka?" · "+z.plaka:""));if(r.surucu&&(r.sid?r.sid===z.id:z.ad.toLocaleLowerCase("tr")===r.surucu.toLocaleLowerCase("tr")))sec=z.id});op("__elle","✎ Listede yok, elle yaz");
  if(r.surucu&&!sec)sec="__elle";s.value=sec;s.id=i;l1.htmlFor=i;a.id=i+"a";l2.htmlFor=i+"a";p.id=i+"p";l3.htmlFor=i+"p";a.maxLength=60;a.autocomplete="off";p.maxLength=16;p.autocomplete="off";p.setAttribute("autocapitalize","characters");p.placeholder="07 ABC 123";
  a.value=sec==="__elle"?r.surucu:"";p.value=r.plaka;function gor(){a.hidden=l2.hidden=s.value!=="__elle";p.hidden=l3.hidden=!s.value}gor();
  s.onchange=function(){gor();var z=(D.suruculer||[]).filter(function(x){return x.id===s.value})[0];p.value=z?z.plaka:"";if(s.value==="__elle")a.focus()};
  var b=el("div","bs"),k=bt("Kaydet","a"),v=bt("Vazgeç");k.type="submit";v.type="button";v.onclick=function(){f.remove();dg.hidden=false;duzen=false};b.appendChild(k);b.appendChild(v);[l1,s,l2,a,l3,p,b].forEach(function(x){f.appendChild(x)});
  f.onsubmit=function(e){e.preventDefault();var elle=s.value==="__elle",ad=a.value.trim();if(elle&&!ad){a.focus();return}if(!s.value&&!r.surucu){s.focus();return}
    yolla("surucu",{k:r.k,sid:elle?"":s.value,ad:elle?ad:"",plaka:s.value?p.value.trim():""},k)};
  kap.appendChild(f);dg.hidden=true;duzen=true;s.focus()}
function ucusYaz(u,saat){ // uçuş kodu (PC7289, XQ 123, TK2410) Flightradar24'te o uçuşun sayfasını açan düğme olur; tanınmayan yazı düz kalır
  var x=el("dd"),re=/(^|[^A-Za-z0-9ÇĞİÖŞÜçğıöşü])([A-Za-z]{3}|[A-Za-z][A-Za-z0-9]|\d[A-Za-z])([ .\-]?)0*([1-9]\d{0,3})(?![A-Za-z0-9])/g,m,i=0;u=u||"";
  while((m=re.exec(u))){var b=m.index+m[1].length,h=m[2].toUpperCase();if(/^(AYT|GZP|NO|TC)$/.test(h)&&m[3])continue;
    if(b>i)x.appendChild(document.createTextNode(u.slice(i,b)));i=re.lastIndex;
    // iki harfli kod: uçuş numarası sayfası; üç harfli (PGT7289): çağrı kodu, canlı harita
    var a=el("a","uc",u.slice(b,i)+" ✈");a.href="https://www.flightradar24.com/"+(h.length===2?"data/flights/"+(h+m[4]).toLowerCase():h+m[4]);a.target="_blank";a.rel="noopener noreferrer";a.setAttribute("aria-label",u.slice(b,i)+" uçuşunu Flightradar24'te aç");x.appendChild(a)}
  if(i<u.length)x.appendChild(document.createTextNode(u.slice(i)));if(saat)x.appendChild(document.createTextNode((u?" · ":"")+saat));return x}
// Onay ve Tur düğmeleri: metin yönetim panelindekiyle aynıdır, kart açılınca sunucudan gelir; dokununca WhatsApp açılır ve kayda "gönderildi" işareti konur
function mesajlar(r,kap){var L={},yuk=false,ht="";["onay","tur"].forEach(function(t){var ad=t==="onay"?"Onay":"Tur",a=el("a","bt");L[t]=a;
    a.isaret=function(){a.textContent=(r[t]?"✔ ":"")+ad;a.classList.toggle("g",r[t])};a.isaret();a.setAttribute("role","button");a.setAttribute("aria-disabled","true");
    a.onclick=function(){if(!a.href){if(ht)alert(ht);yukle();return}
      var ep=t==="onay"&&r.posta;if(ep)P.bekle();
      if(!r[t]||ep)api("gonderildi",{k:r.k,t:t},true).then(function(j){if(j.ok){r[t]=true;a.isaret()}if(ep)P.sonuc(j.posta,false)}).catch(function(){if(ep)P.sonuc(null,false)})};kap.appendChild(a)});
  // Onay e-postası: Onay'a basınca kendiliğinden gider; bu düğme durumu gösterir, sorup yeniden gönderir. E-postası olmayan misafirde çıkmaz.
  var P={};if(r.posta){var e=el("button","bt");e.type="button";P.yaz=function(){var g=r.posta;e.disabled=false;e.textContent=g.y.replace("-","\u2011");e.title=g.b;e.classList.toggle("g",g.s==="onaylandi");e.classList.toggle("s",g.s==="gitmedi")};P.yaz();
    P.bekle=function(){e.disabled=true;e.textContent="Gönderiliyor…"};
    P.sonuc=function(p,elle){if(p&&p.g)r.posta=p.g;P.yaz();if(!p||p.d==="hata"){e.textContent="✉ Gitmedi";e.classList.remove("g");e.classList.add("s")}if(elle&&(!p||p.d!=="gitti"))alert(p&&p.m?p.m:"E-posta gönderilemedi. Tekrar deneyin.")};
    e.onclick=function(){if(!confirm(r.posta.o))return;P.bekle();api("posta",{k:r.k},true).then(function(j){P.sonuc(j.posta,true)}).catch(function(){P.sonuc(null,true)})};kap.appendChild(e)}
  function yukle(){if(yuk)return;yuk=true;ht="";api("mesaj",{k:r.k}).then(function(j){if(j.hata==="giris")return;yuk=false;if(!j.ok){ht=j.mesaj||"Mesaj hazırlanamadı.";return}
    ["onay","tur"].forEach(function(t){var a=L[t];if(!j[t]){ht="Misafirin telefonu kayıtlı değil, mesaj gönderilemez.";return}a.href=j[t];a.target="_blank";a.rel="noopener noreferrer";a.removeAttribute("role");a.removeAttribute("aria-disabled")})
  }).catch(function(){yuk=false;ht="Bağlantı kurulamadı. Tekrar deneyin."})}
  return yukle}
function kart(r){
  var bit=r.durum==="tamam",d=el("details","is"+(r.yeni?" yeni":"")+(bit?" bitti":"")),s=el("summary"),a=el("div","st",r.saat||"—"),o=el("div");
  if(r.ucusla)a.appendChild(el("small","","uçuş ✈"));if(!r.saat)a.appendChild(el("small","","saat yok"));
  o.appendChild(el("div","rt",r.nereden+" → "+r.nereye));if(r.misafir)o.appendChild(el("div","al mi",r.misafir));var al=el("div","al"); // misafir adı sürücünün üstünde (sahibin isteği 2027-01-02)
  if(r.yeni)al.appendChild(el("span","et y","YENİ"));if(r.noshow)al.appendChild(el("span","et n","No-show"));else if(bit)al.appendChild(el("span","et g","Tamamlandı"));else if(r.durum==="alindi")al.appendChild(el("span","et g","Misafir alındı"));else if(r.hazir)al.appendChild(el("span","et h","🚐 Araç hazır "+r.hazir));
  if(r.acenta)al.appendChild(el("span","et","Acenta: "+r.acenta));
  al.appendChild(r.surucusuz?el("span","uy","⚠ Sürücü yok"):el("span","ok",r.surucu||"Sürücü yazılmamış"));o.appendChild(al);s.appendChild(a);s.appendChild(o);d.appendChild(s);
  var t=el("div","dt"),l=el("dl");function sa(k,v){if(!v)return;l.appendChild(el("dt","",k));l.appendChild(el("dd","",v))}
  sa("Misafir",r.misafir+(r.kisi?" · "+r.kisi+" kişi":""));sa("Telefon",r.tel);sa("2. numara",r.tel2);sa("Araç",[r.arac,r.plaka].filter(Boolean).join(" · "));if(r.ucus||r.ucus_saat){l.appendChild(el("dt","ud","Uçuş"));l.appendChild(ucusYaz(r.ucus,r.ucus_saat))}
  sa("Sürücü",[r.surucu,r.surucu_tel].filter(Boolean).join(" · "));sa("Araçta alınacak",r.tahsil||(r.ilk?"Ödeme ilk transferde alındı":""));sa("Konum",r.konum);if(r.ek&&r.ek.length){var ek=el("dd","ek");r.ek.forEach(function(x){ek.appendChild(el("div","",x))});l.appendChild(el("dt","","Ekstralar"));l.appendChild(ek)}sa("Not",r.not);sa("Rezervasyon",r.ref+(r.ayak?" ("+r.ayak+")":""));t.appendChild(l);
  var b=el("div","b3");if(r.tel)b.appendChild(bt("Ara","","tel:"+r.tel));if(r.wa){var w=bt("WhatsApp","w","https://wa.me/"+r.wa);w.target="_blank";w.rel="noopener";b.appendChild(w)}
  if(r.surucu_tel)b.appendChild(bt("Sürücüyü ara","","tel:"+r.surucu_tel));if(b.firstChild)t.appendChild(b);
  if(r.tel2){b=el("div","b3");b.appendChild(bt("2. numarayı ara","","tel:"+r.tel2));if(r.wa2){var w2=bt("2. numara WhatsApp","w","https://wa.me/"+r.wa2);w2.target="_blank";w2.rel="noopener";b.appendChild(w2)}t.appendChild(b)}
  b=el("div","b3");var p=bt("Panel","a","/yonetim.php?a=duzenle&k="+encodeURIComponent(r.k));p.target="_blank";p.rel="noopener";b.appendChild(p);var my=mesajlar(r,b);t.appendChild(b);
  if(!bit){var c=el("div","b3");if(r.havuz)t.appendChild(el("p","al","Bu işi havuzdan bir sürücü partner aldı; sürücü Partner Yönetim › Havuz bölümünden değişir."));
    else{var sd=bt(r.surucu?"Sürücüyü değiştir":"Sürücü ata",r.surucu?"":"a");sd.type="button";sd.onclick=function(){surucuForm(r,t,sd)};c.appendChild(sd)}
    if(r.bitir){var tm=bt("✓ Tamamlandı","w");tm.type="button";tm.onclick=function(){if(confirm("İş tamamlandı olarak kapatılsın mı?"+(r.surucu?"":"\n\n⚠ Bu işte sürücü yazılı değil.")+"\n\nMisafir alındı"+(r.tahsil&&!r.sodeme?", ödeme alındı ("+r.tahsil+")":"")+" ve misafir bırakıldı sayılır. Sürücünün düğmelere basmasına gerek kalmaz."))yolla("tamamla",{k:r.k},tm)};c.appendChild(tm)}
    if(c.firstChild)t.insertBefore(c,b.nextSibling)}
  d.appendChild(t);
  if(acik[r.k]){d.open=true;my();my=null}d.addEventListener("toggle",function(){acik[r.k]=d.open;if(d.open&&my){my();my=null}});return d}
function ciz(){
  duzen=false;var I=D.isler.concat((D.eski||[]).map(function(r){r.eski=true;return r})),n={};SZ.forEach(function(z){n[z[0]]=I.filter(z[2]).length});n.gecmis=D.gecmis_n||0;
  $("oz").textContent="Bugün "+n.bugun+" iş · Yarın "+n.yarin+" iş";$("oz2").textContent=(n.bos?"⚠ "+n.bos+" işte sürücü yok · ":"")+"Saat "+D.saat;
  if(!n[F]&&F==="eski")F="hepsi";var S=$("sek");S.textContent="";SZ.forEach(function(z){if(z[0]==="eski"&&!n.eski)return;var b=el("button","",z[1]+" "+n[z[0]]);b.setAttribute("aria-pressed",z[0]===F);b.onclick=function(){F=z[0];if(F==="gecmis"){GC={l:[],h:""};gecmis()}ciz()};S.appendChild(b)});
  var L=$("li"),f=SZ.filter(function(z){return z[0]===F})[0][2],G=F==="gecmis"?GC.l:I.filter(f),y=window.scrollY,gs=[];L.textContent="";
  if(F==="hepsi")gs=[D.bugun,D.yarin];if(F==="bugun")gs=[D.bugun];if(F==="yarin")gs=[D.yarin];G.forEach(function(r){if(gs.indexOf(r.tarih)<0)gs.push(r.tarih)});
  gs.forEach(function(t){var R=G.filter(function(r){return r.tarih===t}),h=el("h2","gun"),ad=t===D.bugun?"BUGÜN":t===D.yarin?"YARIN":"";h.appendChild(document.createTextNode((ad?ad+" · ":"")+gun(t)));h.appendChild(el("span","",R.length?R.length+" iş":"iş yok"));L.appendChild(h);R.forEach(function(r){L.appendChild(kart(r))})});
  if(F==="gecmis"){if(GC.h)L.appendChild(el("p","ht",GC.h));if(GC.y&&!GC.l.length)L.appendChild(el("p","bos","Yükleniyor…"));else if(GC.h){var dh=bt("Tekrar dene","a");dh.type="button";dh.onclick=function(){dh.disabled=true;gecmis()};L.appendChild(dh)}else if(!GC.l.length)L.appendChild(el("p","bos","Son 10 günde iş yok."))}
  else if(!gs.length)L.appendChild(el("p","bos",F==="yeni"?"Yeni rezervasyon yok.":"Sürücüsüz iş yok."));
  window.scrollTo(0,y);if(navigator.clearAppBadge)navigator.clearAppBadge().catch(function(){})}
var son="",mesgul=false,GC={l:[],h:""};
function gecmis(){ // son 10 günün işleri yalnız "Geçmiş" düğmesine dokununca gelir
  if(GC.y)return;var g=GC;g.y=true;function bit(h){g.y=false;g.h=h;if(g===GC&&F==="gecmis"&&!duzen)ciz()}
  api("gecmis").then(function(j){if(j.hata==="giris"){g.y=false;return}if(!j.ok)throw 0;g.l=j.isler;bit("")}).catch(function(){bit("Geçmiş işler alınamadı. İnternet bağlantınızı kontrol edin.")})}
function yukle(zorla){if(mesgul||(duzen&&!zorla))return Promise.resolve();mesgul=true;return api("liste").then(function(j){mesgul=false;if(j.hata==="giris")return;if(!j.ok)throw 0;$("G").hidden=true;$("B").hidden=true;$("U").hidden=false;$("ht").hidden=true;var k=JSON.stringify([j.bugun,j.isler,j.eski,j.suruculer,j.gecmis_n]);if(duzen){return}D=j;if(k!==son){son=k;if(F==="gecmis")gecmis();ciz()}else $("oz2").textContent=$("oz2").textContent.replace(/\d\d:\d\d$/,j.saat);dav()}).catch(function(){mesgul=false;$("B").textContent="Bağlantı kurulamadı. İnternetinizi kontrol edin, birazdan yeniden denenecek.";$("ht").textContent="Liste yenilenemedi. İnternet bağlantınızı kontrol edin."+(D?" Görünen liste "+D.saat+" saatine ait.":"");$("ht").hidden=false})}
var P="PushManager"in window&&"Notification"in window&&"serviceWorker"in navigator,EV=matchMedia("(display-mode: standalone)").matches||navigator.standalone===true,IOS=/iPhone|iPad/.test(navigator.userAgent)||(navigator.platform==="MacIntel"&&navigator.maxTouchPoints>1);
function dav(){var g=!D.bildirim,z=!g&&!D.cron_ok;$("dv").hidden=!g&&!z;if(z){$("dvm").textContent="Zamanlayıcı şu an çalışmıyor, bu yüzden bildirim gelmez. cPanel’e eklenecek satır ⚙ Ayarlar’da yazıyor. Eklenince bu kutu kaybolur.";$("dvb").hidden=true;$("dvh").textContent="Bildirim izni tamam ✓ – son adım kaldı";return}if(!g)return;$("dvh").textContent="Bildirimleri açın";
  if(IOS&&!EV){$("dvm").textContent="Önce uygulamayı ana ekrana ekleyin: Safari'de Paylaş düğmesi › Ana Ekrana Ekle. Sonra VIP simgesinden açıp bildirimleri açın.";$("dvb").hidden=true}
  else if(!P){$("dvm").textContent="Bu tarayıcı bildirimleri desteklemiyor. Telefonunuzu ve tarayıcınızı güncelleyin.";$("dvb").hidden=true}
  else if(Notification.permission==="denied"){$("dvm").textContent="Bildirimler telefonda engellenmiş. Telefon Ayarları › Bildirimler › VIP bölümünden izin verin.";$("dvb").hidden=true}else $("dvb").hidden=false}
function b64(s){s=s.replace(/-/g,"+").replace(/_/g,"/");var r=atob(s+"===".slice((s.length+3)%4)),a=new Uint8Array(r.length);for(var i=0;i<r.length;i++)a[i]=r.charCodeAt(i);return a}
var ANAHTAR="";function hata(k,e){var x=new Error("Bildirimler açılamadı. "+(e&&e.mesaj||(e&&e.name?e.name+": "+e.message:"")||"")+" (Kod "+k+")");throw x}
function abone(yeni){return Promise.all([navigator.serviceWorker.ready,ANAHTAR||api("ayar").then(function(j){return ANAHTAR=j.anahtar})]).catch(function(e){hata("B1",e)}).then(function(x){if(!x[1])hata("B2");
  return x[0].pushManager.getSubscription().then(function(s){if(s&&!yeni)return s;return(s?s.unsubscribe():Promise.resolve()).then(function(){return x[0].pushManager.subscribe({userVisibleOnly:true,applicationServerKey:b64(x[1])})})}).catch(function(e){hata("B3",e)})
}).then(function(s){return api("abone",{endpoint:s.endpoint}).catch(function(e){hata("B4",e)})}).then(function(j){if(!j.ok)hata("B5",j);D.bildirim=true;dav()})}
function bildirimAc(){return Notification.requestPermission().then(function(i){if(i!=="granted")throw new Error("Telefon bildirim izni vermedi. Telefon Ayarları › Uygulamalar › VIP (ya da Chrome) › Bildirimler bölümünden açın. (Kod B0)");return abone(true)})}
function kapali(){return navigator.serviceWorker.ready.then(function(r){return r.pushManager.getSubscription()}).then(function(s){return s&&s.unsubscribe()}).catch(function(){}).then(function(){return api("abone_sil")})}
$("dvb").onclick=function(){var b=this;b.disabled=true;bildirimAc().catch(function(e){$("dvm").textContent=e.message||"Bildirimler açılamadı."}).then(function(){b.disabled=false})};
function ayar(){return api("ayar").then(function(j){ANAHTAR=j.anahtar;var A=$("A");A.textContent="";
  var k=el("section","kt");k.appendChild(el("h2","","Bildirimler"));var bu=j.cihazlar.filter(function(c){return c.bu})[0]||{},m=el("p","",bu.bildirim?"Bu telefonda açık. Yeni rezervasyon, sabah 08:00 özeti, işe 2 saat kala ve sürücüsüz iş uyarısı gelir.":"Bu telefonda kapalı.");k.appendChild(m);var b=el("div","bs");
  if(bu.bildirim){var d=bt("Deneme gönder","a"),x=bt("Kapat","s");d.onclick=function(){d.disabled=true;api("dene").then(function(r){m.textContent=r.mesaj}).catch(function(){m.textContent="Gönderilemedi."}).then(function(){d.disabled=false})};x.onclick=function(){kapali().then(ayar).then(yukle)};b.appendChild(d);b.appendChild(x)}
  else m.textContent+=" Listenin üstündeki “Bildirimleri aç” kutusundan açabilirsiniz.";k.appendChild(b);A.appendChild(k);
  k=el("section","kt"+(j.cron_ok?"":" dv"));k.appendChild(el("h2","","Zamanlayıcı"));k.appendChild(el("p",j.cron_ok?"ok":"uy",j.cron_ok?"✓ Çalışıyor. Son kontrol: "+j.cron_son:"⚠ Çalışmıyor"+(j.cron_son?" (son: "+j.cron_son+")":"")+". Bildirim gelmesi için aşağıdaki satır cPanel › Cron Jobs bölümüne eklenmeli."));if(!j.cron_ok)k.appendChild(el("code","",j.cron));if(j.gonderim&&j.gonderim.hata)k.appendChild(el("p","uy","Son gönderimde "+j.gonderim.hata+" hata oldu, yeniden denenecek."));A.appendChild(k);
  k=el("section","kt");k.appendChild(el("h2","","Son rezervasyon bildirimleri"));if(!j.kayit.length)k.appendChild(el("p","","Son 3 günde zamanlayıcının algıladığı yeni rezervasyon yok."));j.kayit.forEach(function(x){var p=el("p","",x.saat+" · "+x.metin);p.appendChild(el("br"));p.appendChild(el("span",x.ok?"ok":"uy",(x.ok?"✓ ":"⚠ ")+x.durum));k.appendChild(p)});A.appendChild(k);
  k=el("section","kt");k.appendChild(el("h2","","Açık telefonlar"));k.appendChild(el("p","","Kaybolan telefonu buradan kapatın."));j.cihazlar.forEach(function(c){var t=el("div","th"),i=el("div","",c.ad+(c.bu?" (bu cihaz)":""));i.appendChild(el("small","","Giriş "+c.giris+" · Son "+c.son+(c.bildirim?" · bildirim açık":"")));t.appendChild(i);if(!c.bu){var z=bt("Kapat","s");z.onclick=function(){if(confirm(c.ad+" kapatılsın mı?"))api("kapat",{k:c.k}).then(ayar)};t.appendChild(z)}k.appendChild(t)});A.appendChild(k);
  var q=bt("Bu telefondan çık","s");q.onclick=function(){if(confirm("Çıkış yapılsın mı? Bildirimler de kapanır."))kapali().then(function(){return api("cikis")}).then(function(){location.reload()})};A.appendChild(q)})}
$("ay").onclick=function(){var a=$("A").hidden;$("A").hidden=!a;$("L").hidden=a;this.setAttribute("aria-expanded",a);this.textContent=a?"✕":"⚙";this.setAttribute("aria-label",a?"Ayarları kapat":"Ayarlar");window.scrollTo(0,0);if(a)ayar().catch(function(){$("A").textContent="Ayarlar açılamadı."})};
$("yn").onclick=function(){$("oz2").textContent="Yenileniyor…";duzen=false;son="";yukle()};
if("serviceWorker"in navigator)navigator.serviceWorker.addEventListener("message",function(e){if(e.data==="yenile")yukle()});
document.addEventListener("visibilitychange",function(){if(!document.hidden)yukle()});setInterval(function(){if(!document.hidden)yukle()},60000);
// izin zaten varsa (ör. yeniden girişten sonra) kaydı sessizce yenile; "Kapat" aboneliği sildiği için kapatılan bildirim kendiliğinden açılmaz
yukle().then(function(){if(D&&P&&Notification.permission==="granted")return navigator.serviceWorker.ready.then(function(r){return r.pushManager.getSubscription()}).then(function(s){if(s)return abone(false)})}).catch(function(){});
})();
</script></body></html>
