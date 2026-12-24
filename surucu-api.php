<?php
// Antalya Airport VIP – Sürücü Partner uygulamasının (/surucu-app/) sunucu tarafı. Yalnız JSON (ekstre: PDF).
// Giriş: Partner Yönetim'de onaylanan sürücüye verilen kullanıcı adı + şifre (aav-partner-hesap.php: aph_giris, kilit, oturum AAVPS).
// Her POST'ta CSRF (aph_csrf) + aynı site kaynağı. Sürücü yalnız havuzdaki AÇIK işleri (misafir verisi olmadan) ve KENDİ aldığı işleri görür.
// Hiçbir yanıt önbelleğe alınmaz; arama motorlarına kapalı. yonetim.php / sofor.php / aav-ortak.php DEĞİŞMEZ.
require __DIR__ . '/aav-ortak.php';
require __DIR__ . '/aav-partner-havuz.php';
require __DIR__ . '/aav-partner-zaman.php'; // uyarı/hatırlatmalar: sözde cron (en çok 5 dakikada bir, yanıttan sonra)

@ini_set('display_errors', '0');
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store, max-age=0');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");

function sa_cik($a, $kod = 200) {
  http_response_code($kod);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}
function sa_in($k, $n) { return isset($_POST[$k]) && is_string($_POST[$k]) ? av_sub(trim($_POST[$k]), $n) : ''; }
function sa_tarih($k) { $v = isset($_GET[$k]) && is_string($_GET[$k]) ? $_GET[$k] : ''; if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) return ''; return $v; }
// Sözleşme (aav-partner-hesap.php: aph_sozlesme, aph_sozlesmeGerekli, aph_sozlesmeKabul). Kütüphanede yoksa engel yok.
function sa_szGerekli($hid) { return function_exists('aph_sozlesmeGerekli') && (bool)aph_sozlesmeGerekli($hid); }
function sa_szMetin($dil) {
  if (!function_exists('aph_sozlesme')) return null;
  $z = aph_sozlesme('surucu', $dil); if (!is_array($z)) return null;
  $m = $z['metin'] ?? ''; if (is_array($m)) $m = (string)($m[$dil] ?? ($m['tr'] ?? reset($m)));
  return array('surum' => (string)($z['surum'] ?? ''), 'metin' => (string)$m);
}
function sa_puan($hid) { if (!AHV_PUAN_GOSTER) return null; $o = ahv_puanOzet($hid); return array('ort' => $o['ort'], 'sayi' => $o['sayi']); } // notlar hiçbir zaman verilmez
function sa_ayniKaynak() { // tarayıcı Origin/Referer gönderirse bu site olmalı
  $h = strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
  foreach (array('HTTP_ORIGIN', 'HTTP_REFERER') as $k) if (!empty($_SERVER[$k])) {
    $o = strtolower((string)parse_url((string)$_SERVER[$k], PHP_URL_HOST)); if ($o === '' || $o !== $h) return false; return true;
  }
  return true;
}

$islem = isset($_GET['islem']) && is_string($_GET['islem']) ? $_GET['islem'] : (isset($_POST['islem']) && is_string($_POST['islem']) ? $_POST['islem'] : '');
$post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
if ($post) {
  if (!sa_ayniKaynak()) sa_cik(array('ok' => false, 'hata' => 'kaynak'), 403);
  if (!aph_csrfOk('surucu', isset($_POST['c']) && is_string($_POST['c']) ? $_POST['c'] : '')) sa_cik(array('ok' => false, 'hata' => 'csrf', 'csrf' => aph_csrf('surucu')), 403);
}
apz_sozde();
$H = aph_oturum('surucu');
$S = $H ? ahv_surucu((string)$H['hid']) : null;
if ($H && !$S) $H = null;

if ($islem === 'durum') {
  if (!$H) sa_cik(array('ok' => true, 'giris' => false, 'csrf' => aph_csrf('surucu')));
  sa_cik(array('ok' => true, 'giris' => true, 'csrf' => aph_csrf('surucu'), 'ad' => $S['ad'], 'onayli' => $S['onayli'],
    'araclar' => array_map(function ($x) { return array('plaka' => $x['plaka'], 'ad' => $x['ad'], 'koltuk' => $x['koltuk']); }, $S['araclar']),
    'vapid' => $S['onayli'] ? apu_acik() : '', 'push' => apu_cihazSayi((string)$H['hid']), 'sozlesme' => sa_szGerekli((string)$H['hid']),
    'belge' => array('gecmis' => ahv_belgeJson($S['belge']['gecmis']), 'yakin' => ahv_belgeJson($S['belge']['yakin'])), 'puan' => sa_puan((string)$H['hid'])));
}
if ($islem === 'giris' && $post) {
  $u = sa_in('kullanici', 80); $p = isset($_POST['sifre']) && is_string($_POST['sifre']) ? substr($_POST['sifre'], 0, 200) : '';
  $hid = ($u !== '' && $p !== '') ? aph_giris('surucu', $u, $p) : '';
  if ($hid === '') { usleep(600000); sa_cik(array('ok' => false, 'hata' => 'giris', 'csrf' => aph_csrf('surucu'))); }
  sa_cik(array('ok' => true, 'csrf' => aph_csrf('surucu')));
}
if ($islem === 'cikis' && $post) { aph_cikis('surucu'); sa_cik(array('ok' => true)); }

if (!$H) sa_cik(array('ok' => false, 'hata' => 'oturum'), 401);
$hid = (string)$H['hid'];
$SDIL = isset($_GET['dil']) && $_GET['dil'] === 'en' ? 'en' : (isset($_POST['dil']) && $_POST['dil'] === 'en' ? 'en' : 'tr');
// ---- sözleşme: kabul edilmeden diğer işlemler kapalı (çıkış ve bildirim aboneliğini kapatma hariç)
if (function_exists('aph_sozlesmeIslem')) { $x = aph_sozlesmeIslem('surucu', $H, $islem, $post); if ($x !== null) sa_cik($x[1], $x[0]); } // ortak uç (aav-partner-hesap.php)
elseif ($islem === 'sozlesme') {
  $z = sa_szGerekli($hid) ? sa_szMetin($SDIL) : null;
  sa_cik(array('ok' => true, 'gerekli' => sa_szGerekli($hid), 'surum' => $z ? $z['surum'] : '', 'metin' => $z ? $z['metin'] : ''));
}
if ($islem !== 'push_sil' && sa_szGerekli($hid)) sa_cik(array('ok' => false, 'hata' => 'sozlesme'), 403);

// ---- bildirimler (Web Push): abone ol / kapat; sw'nin kısa özeti (misafir verisi yok)
if ($islem === 'push_abone' && $post) {
  if (!$S['onayli']) sa_cik(array('ok' => false, 'hata' => 'onay'), 400);
  $e = apu_abone($hid, array('endpoint' => sa_in('endpoint', 900), 'p256dh' => sa_in('p256dh', 200), 'auth' => sa_in('auth', 100)), sa_in('dil', 2));
  sa_cik($e === '' ? array('ok' => true, 'push' => apu_cihazSayi($hid)) : array('ok' => false, 'hata' => $e), $e === '' ? 200 : 400);
}
if ($islem === 'push_sil' && $post) { apu_sil($hid, sa_in('endpoint', 900)); sa_cik(array('ok' => true, 'push' => apu_cihazSayi($hid))); }
if ($islem === 'bildirim') {
  list($bd, $G) = apu_ozet($hid, isset($_GET['cihaz']) && is_string($_GET['cihaz']) ? substr($_GET['cihaz'], 0, 16) : '');
  sa_cik(array('ok' => true, 'dil' => $bd, 'sayi' => ($S['onayli'] && !$S['engel']) ? count(ahv_acikIsler()) : 0, 'olay' => $G));
}
if ($islem === 'havuz') {
  apu_bekleyen();
  $L = ($S['onayli'] && !$S['engel']) ? array_map('ahv_ozet', ahv_acikIsler()) : array(); // belgesi dolmuş sürücü havuzu göremez
  sa_cik(array('ok' => true, 'onayli' => $S['onayli'], 'engel' => $S['engel'], 'belge' => array('gecmis' => ahv_belgeJson($S['belge']['gecmis']), 'yakin' => ahv_belgeJson($S['belge']['yakin'])),
    'isler' => $L, 'sayi' => count($L), 'zaman' => date('c')));
}
if ($islem === 'al' && $post) {
  $k = ahv_kabul($hid, sa_in('id', 24), sa_in('plaka', 20));
  if (!$k[0]) sa_cik(array('ok' => false, 'hata' => $k[1], 'mesaj' => $k[2]), $k[1] === 'alinmis' ? 409 : 400);
  $r = $k[3];
  // önce sürücüye yanıt, sonra sahibe bildirim (WhatsApp/e-posta beklemesi sürücüyü bekletmesin)
  ignore_user_abort(true);
  $js = json_encode(array('ok' => true, 'mesaj' => $k[2], 'is' => ahv_detay($r)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  header('Content-Type: application/json; charset=utf-8'); header('Content-Length: ' . strlen($js)); header('Connection: close');
  echo $js; while (ob_get_level()) ob_end_flush(); flush();
  if (function_exists('fastcgi_finish_request')) fastcgi_finish_request(); elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
  ahv_bildir($r, $hid);
  exit;
}
if ($islem === 'islerim') {
  sa_cik(array('ok' => true, 'isler' => array_map('ahv_detay', ahv_islerim($hid))));
}
$GLOBALS['AHV_DIL'] = isset($_GET['dil']) && $_GET['dil'] === 'en' ? 'en' : 'tr'; // hareket açıklamaları ve ekstre dili
if ($islem === 'hesap') {
  if (isset($_GET['dil'])) apu_dilYaz($hid, $GLOBALS['AHV_DIL']); // bildirim dili uygulama diliyle aynı kalsın
  $bas = sa_tarih('bas'); $bit = sa_tarih('bit');
  $L = array();
  foreach (apd_hareketler($hid, $bas, $bit) as $e) $L[] = array('tarih' => (string)$e['tarih'], 'tur' => (string)$e['tur'], 'tutar' => (float)$e['tutar'], 'pb' => (string)$e['pb'],
    'aciklama' => function_exists('apd_aciklama') ? apd_aciklama($e, $GLOBALS['AHV_DIL']) : (string)$e['aciklama'], 'ref' => (string)($e['ref'] ?? ''), 'kaynak' => (string)($e['kaynak'] ?? ''), 'iptal' => !empty($e['iptal']));
  $B = array(); foreach ((array)apd_bakiye($hid) as $pb => $v) $B[] = array('pb' => (string)$pb, 'tutar' => round((float)$v, 2));
  $KT = array(); foreach (ahv_kontroller($hid) as $k) $KT[] = array('tarih' => $k['tarih'], 'ref' => $k['ref'], 'aciklama' => $k['aciklama']); // hesaba yazılmadı (0)
  $HO = ahv_haftaOzet($hid); $hf = array('bas' => $HO['bas'], 'bit' => $HO['bit']); // bu hafta (Pazartesi–Pazar); ödemeler haftalık
  foreach (array('kazanc', 'tahsil', 'odenen', 'alinan') as $k) { $hf[$k] = array(); foreach ($HO[$k] as $pb => $v) $hf[$k][] = array('pb' => (string)$pb, 'tutar' => round((float)$v, 2)); }
  sa_cik(array('ok' => true, 'bakiye' => $B, 'hareketler' => $L, 'kontrol' => $KT, 'bas' => $bas, 'bit' => $bit, 'hafta' => $hf, 'puan' => sa_puan($hid)));
}
if ($islem === 'pdf') {
  $bas = sa_tarih('bas'); $bit = sa_tarih('bit');
  if ($bas === '') $bas = date('Y-m-01'); if ($bit === '') $bit = date('Y-m-d');
  if ($bas > $bit) { $x = $bas; $bas = $bit; $bit = $x; }
  header_remove('Content-Security-Policy'); // tarayıcının PDF görüntüleyicisi engellenmesin (nosniff + no-store kalır)
  if (!apd_pdf($hid, $bas, $bit, $GLOBALS['AHV_DIL'])) { header('Content-Type: text/plain; charset=utf-8'); http_response_code(503); echo 'PDF'; }
  exit;
}
sa_cik(array('ok' => false, 'hata' => 'islem'), 400);
