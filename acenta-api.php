<?php
// Antalya Airport VIP – Acenta Partner uygulamasi (/acenta-app/) sunucu ucu. Yalniz JSON (ve ekstre PDF). Arama motorlarina kapali, hicbir yanit onbellege alinmaz.
// Oturum: aav-partner-hesap.php (cerez AAVPA, httponly). Her POST'ta CSRF (c) + ayni kaynak (Origin / Sec-Fetch-Site) denetimi.
// Acenta YALNIZ kendi kayitlarini gorur: her erisimde $r['partner']['acenta'] === oturumdaki hid. Transfer belirteci (sofor.php anahtari) acentaya HIC verilmez.
// Rezervasyon: normal transfer kaydi (av_transferKaydet; yonetim.php listesinde gorunur, kaynak 'acenta', ref av_yeniRef) + $r['partner'] isareti
//   (partner isi: mevcut muhasebeye GIRMEZ). Fiyat: sitenin TL fiyati (aav-harita.php islevleri; yoksa harita.php API'si) sunucuda yeniden hesaplanir,
//   uygulamanin gosterdigi fiyatla ayni degilse kayit yapilmaz. Odeme: 'cari' (acenta indirimli fiyati borclanir; aracta tahsilat yok) ya da
//   'arac' (misafir aracta oder; ind=acenta: site fiyatini oder, indirim payi acentaya alacak yazilir; ind=misafir: indirimli fiyati oder, pay yazilmaz). Misafire otomatik e-posta GITMEZ (onayi sahip yonetimden gonderir).
// Bildirim: yeni rezervasyon ve iptal talebi sahibe WhatsApp (yalniz REZ no + panel baglantisi; misafir bilgisi yok) ve e-posta (info@).
// Cari siniri YOK (sahip 2026-12-29): acenta bakiyesi olmasa da cari rezervasyon yapar; borc hesap defterine yazilir (bakiye eksiye duser).
// Sozlesme: yayinlanmis surum kabul edilmeden durum/giris/cikis/sozlesme disindaki islemler 403 'sozlesme' doner (aav-partner-hesap.php aph_sozlesme*).
// Gec iptal: alinistan ACA_GEC_IPTAL (APD_GEC_IPTAL_SAAT) saatten az once gelen iptal talebi partner.gec_iptal isaretlenir; cari ucret iade edilmez.
// islem: durum (GET) | giris | cikis | giris_degis | rez | iptal | degisiklik | sozlesme_kabul (POST) | liste | hesap | pdf | voucher | sozlesme (GET)
require __DIR__ . '/aav-ortak.php';
require_once __DIR__ . '/aav-partner-defter.php';
require_once __DIR__ . '/aav-partner-mail.php';
if (is_file(__DIR__ . '/aav-harita.php')) require_once __DIR__ . '/aav-harita.php';

@ini_set('display_errors', '0');
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store, max-age=0');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
const ACA_TIP = 'acenta';
const ACA_EN_AZ_DK = 120; // bugune rezervasyon: alinis saati en az bu kadar dakika sonra olmali (sahip degistirebilir)

function aca_json($a) { return json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
function aca_cik($a, $kod = 200) { http_response_code($kod); header('Content-Type: application/json; charset=utf-8'); echo aca_json($a); exit; }
function aca_hata($kod, $http = 400, $ek = array()) { aca_cik(array('ok' => false, 'hata' => $kod) + $ek, $http); }
function aca_in($k, $n) { $v = $_POST[$k] ?? ''; return is_string($v) ? av_kes1($v, $n) : ''; }
function aca_get($k, $n) { $v = $_GET[$k] ?? ''; return is_string($v) ? av_kes1($v, $n) : ''; }
function aca_tarihOk($s) { return apd_tarihOk($s); }
function aca_saatOk($s) { return is_string($s) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $s) === 1; }
function aca_dilOk($d) { return in_array($d, APA_DIL, true) || in_array($d, APA_DIL_EK, true); }
function aca_dil($d) { return aca_dilOk($d) ? $d : 'tr'; }
// Kaydin acentaya gosterilen kimligi (transfer belirteci DEGIL; ondan turetilen, geri cevrilemeyen kisa ozet)
function aca_kid($tok) { return substr(hash_hmac('sha256', (string)$tok, apa_gizli() . 'acenta-kayit'), 0, 20); }
function aca_cari($hid, $dil) { $o = array(); foreach (apd_cariBakiye($hid) as $pb => $v) $o[] = array('pb' => $pb, 'tutar' => $v, 'metin' => apd_para($v, $pb, $dil)); return $o; }
function aca_alis($x) { $t = strtotime((string)($x['tarih'] ?? '') . ' ' . (aca_saatOk((string)($x['saat'] ?? '')) ? $x['saat'] : '00:00') . ':00'); return $t ? $t : 0; }
function aca_benim($x, $hid) { return is_array($x['partner'] ?? null) && ($x['partner']['acenta'] ?? '') === $hid && $hid !== ''; }
// Yanit gonderildikten sonra (baglanti kapatilip) bildirim gonder: uygulama WhatsApp/e-posta suresini beklemesin
function aca_cikSonra($a, $sonra) {
  $j = aca_json($a); http_response_code(200);
  header('Content-Type: application/json; charset=utf-8'); header('Content-Length: ' . strlen($j)); header('Connection: close');
  echo $j; while (ob_get_level()) @ob_end_flush(); @flush();
  if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
  @ignore_user_abort(true); @set_time_limit(60);
  try { $sonra(); } catch (Throwable $e) { apa_log('acenta bildirim hatasi ' . substr($e->getMessage(), 0, 120)); }
  exit;
}
function aca_bildir($konu, $wa, $satirlar) {
  $w = apa_wa($wa);
  $html = '<div style="font:14px/1.5 Arial,sans-serif;color:#222"><h2 style="color:#5b2a86;font-size:17px">' . av_h($konu) . '</h2><table style="border-collapse:collapse">';
  $metin = $konu . "\n\n";
  foreach ($satirlar as $k => $v) { $html .= '<tr><th align="left" style="padding:3px 12px 3px 0;color:#555;vertical-align:top">' . av_h($k) . '</th><td style="padding:3px 0">' . nl2br(av_h($v)) . '</td></tr>'; $metin .= $k . ': ' . $v . "\n"; }
  $html .= '</table><p><a href="' . APA_SITE . '/yonetim.php">Yönetim paneli</a> · <a href="' . APA_SITE . '/partner-yonetim.php?s=acenta_muhasebe">Partner Yönetim – Acenta Muhasebe</a></p></div>';
  $MA = apm_ayar(); $e = apm_gonder($MA['bildirim_eposta'], $konu, $html, $metin . "\n" . APA_SITE . "/yonetim.php\n");
  apa_log('acenta bildirim: whatsapp ' . ($w[0] ? 'ok' : $w[1]) . ', e-posta ' . ($e[0] ? 'ok' : 'hata'));
}

// ------------------------------------------------------------ fiyat (sitenin TL fiyati; istemciye guvenilmez)
function aca_haritaGet($q) { // harita.php herkese acik API'si (aav-harita.php islevleri yoksa)
  $base = APA_SITE . '/harita.php'; $t = getenv('AAV_HARITA_URL'); if (is_string($t) && preg_match('#^http://(127\.0\.0\.1|localhost)(:\d+)?/#', $t)) $base = $t; // yalniz yerel deneme
  $url = $base . '?' . $q; $g = '';
  if (function_exists('curl_init')) {
    $c = curl_init($url);
    curl_setopt_array($c, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 8, CURLOPT_FOLLOWLOCATION => false, CURLOPT_USERAGENT => 'AntalyaAirportVIP-Acenta'));
    $g = (string)curl_exec($c); if ((int)curl_getinfo($c, CURLINFO_HTTP_CODE) !== 200) $g = ''; curl_close($c);
  } else $g = (string)@file_get_contents($url, false, stream_context_create(array('http' => array('timeout' => 8, 'follow_location' => 0))));
  $j = json_decode($g, true); return is_array($j) && !empty($j['ok']) ? $j : null;
}
function aca_ayar() { static $a = false; if ($a === false) $a = aca_haritaGet('islem=ayar'); return $a; }
function aca_islevVar() { foreach (array('av_nokta', 'av_noktaEtiket', 'av_havalimaniId', 'av_guzergah', 'av_ekstraHesap') as $f) if (!function_exists($f)) return false; return true; }
// Doner: array(alab, blab, all, bll, asev, bsev, aH, bH, km, dk, yol) ya da null (fiyat yok / nokta yok)
function aca_rota($a, $b, $veh, $pax) {
  if (aca_islevVar()) {
    $NA = av_nokta($a); $NB = av_nokta($b); if (!$NA || !$NB || !empty($NA['disi']) || !empty($NB['disi'])) return null;
    $ap = (string)av_havalimaniId(); $aH = (string)$NA['id'] === $ap; $bH = (string)$NB['id'] === $ap;
    $g = av_guzergah((string)$NA['id'], (string)$NB['id'], $veh, $pax); if (!$g || ($veh !== 'midi' && (!isset($g['tutar']) || $g['tutar'] === null))) return null; // midibus: sitedeki gibi fiyat yok (fiyat sorunuz)
    $ll = function ($N) { return ($N['lat'] ?? null) !== null ? round((float)$N['lat'], 6) . ',' . round((float)$N['lon'], 6) : ''; };
    return array('a' => (string)$NA['id'], 'b' => (string)$NB['id'], 'alab' => $aH ? 'Antalya Havalimanı (AYT)' : av_noktaEtiket($NA), 'blab' => $bH ? 'Antalya Havalimanı (AYT)' : av_noktaEtiket($NB),
      'all' => $ll($NA), 'bll' => $ll($NB), 'asev' => $NA['seviye'] ?? 'tam', 'bsev' => $NB['seviye'] ?? 'tam', 'aH' => $aH ? 1 : 0, 'bH' => $bH ? 1 : 0,
      'km' => $g['km'] ?? null, 'dk' => $g['dk'] ?? null, 'yol' => $veh === 'midi' || !isset($g['tutar']) || $g['tutar'] === null ? null : (float)$g['tutar']);
  }
  $f = aca_haritaGet('islem=fiyat&a=' . rawurlencode($a) . '&b=' . rawurlencode($b)); $ay = aca_ayar();
  if (!$f || !$ay || !isset($f['p13'], $f['p46'], $f['psp'])) return null;
  $yol = $veh === 'midi' ? null : ($veh === 'sprinter' ? $f['psp'] : ($pax > 3 ? $f['p46'] : $f['p13'])); if ($veh !== 'midi' && ($yol === null || !is_numeric($yol))) return null;
  $ap = (string)($ay['havalimani'] ?? ''); $aH = $ap !== '' && (string)($f['aid'] ?? '') === $ap; $bH = $ap !== '' && (string)($f['bid'] ?? '') === $ap;
  $ll = function ($la, $lo) { return is_numeric($la) && is_numeric($lo) ? round((float)$la, 6) . ',' . round((float)$lo, 6) : ''; };
  return array('a' => (string)($f['aid'] ?? $a), 'b' => (string)($f['bid'] ?? $b), 'alab' => $aH ? 'Antalya Havalimanı (AYT)' : av_kes1((string)($f['a'] ?? ''), 160), 'blab' => $bH ? 'Antalya Havalimanı (AYT)' : av_kes1((string)($f['b'] ?? ''), 160),
    'all' => $ll($f['alat'] ?? null, $f['alon'] ?? null), 'bll' => $ll($f['blat'] ?? null, $f['blon'] ?? null), 'asev' => 'tam', 'bsev' => 'tam', 'aH' => $aH ? 1 : 0, 'bH' => $bH ? 1 : 0,
    'km' => $f['km'] ?? null, 'dk' => $f['dk'] ?? null, 'yol' => $yol === null ? null : (float)$yol);
}
// Para birimi: sitedeki gibi (rezervasyon.php): TL tutar sunucu kuruyla (av_kurlar, TCMB) her transfer icin ayri, 5'in katina YUKARI yuvarlanir.
const ACA_PB = array('TRY', 'EUR', 'USD', 'GBP');
function aca_pbYuvarla($tl, $kur) { return ceil($tl / $kur / 5 - 1e-9) * 5; }
function aca_ekstra($bebek) { // bebek koltugu (ilk koltuk ucretsiz kurali sitedeki fiyat ayarindan)
  $B = array('baby' => $bebek, 'beer' => 0, 'redbull' => 0, 'flower' => 0, 'champ' => 0);
  if (aca_islevVar()) { $e = av_ekstraHesap($B); return is_array($e) ? array('kalem' => (array)($e['kalem'] ?? array()), 'toplam' => (float)($e['toplam'] ?? 0)) : null; }
  $ay = aca_ayar(); if (!$ay || !isset($ay['ekstra']['baby'])) return $bebek > 0 ? null : array('kalem' => array(), 'toplam' => 0);
  $x = $ay['ekstra']['baby']; $t = $bebek > 0 ? max(0, $bebek - (int)$x[1]) * (float)$x[0] : 0;
  return array('kalem' => $bebek > 0 ? array('baby' => array($bebek, $t)) : array(), 'toplam' => (float)$t);
}

// ------------------------------------------------------------ istek
aph_oturumBaslat(ACA_TIP);
$POST = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
$islem = $POST ? (is_string($_POST['islem'] ?? null) ? $_POST['islem'] : '') : (is_string($_GET['islem'] ?? null) ? $_GET['islem'] : '');
if ($POST) {
  $org = (string)($_SERVER['HTTP_ORIGIN'] ?? ''); $host = strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
  if (($org !== '' && strtolower((string)parse_url($org, PHP_URL_HOST)) !== $host) || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site') aca_hata('kaynak', 403);
  if (!aph_csrfOk(ACA_TIP, is_string($_POST['c'] ?? null) ? $_POST['c'] : '')) aca_hata('csrf', 403, array('csrf' => aph_csrf(ACA_TIP)));
}
$H = aph_oturum(ACA_TIP);
$hid = $H ? $H['hid'] : '';

if ($islem === 'durum' && !$POST) {
  aca_cik(array('ok' => true, 'giris' => (bool)$H, 'csrf' => aph_csrf(ACA_TIP), 'oran' => $H ? apd_acentaOran() : null, 'en_az_dk' => ACA_EN_AZ_DK, 'gec_iptal_saat' => APD_GEC_IPTAL_SAAT,
    'sozlesme' => $H ? aph_sozlesmeGerekli($H['hid']) : false, 'cari' => $H ? aca_cari($H['hid'], aca_dil(aca_get('dil', 2))) : array(),
    'hesap' => $H ? array('ad' => $H['ad'], 'kullanici' => $H['kullanici'], 'dil' => aca_dil($H['dil'] ?? 'tr')) : null));
}
if ($islem === 'giris' && $POST) {
  $u = aca_in('u', 60); $p = is_string($_POST['p'] ?? null) ? substr($_POST['p'], 0, 200) : '';
  $k = aph_kilitKalan(ACA_TIP, $u); if ($k > 0) aca_hata('kilit', 429, array('dk' => (int)ceil($k / 60)));
  $h = $u !== '' && $p !== '' ? aph_giris(ACA_TIP, $u, $p) : '';
  if ($h === '') { $k = aph_kilitKalan(ACA_TIP, $u); if ($k > 0) aca_hata('kilit', 429, array('dk' => (int)ceil($k / 60))); aca_hata('giris', 401); }
  $H = aph_hesap($h);
  aca_cik(array('ok' => true, 'csrf' => aph_csrf(ACA_TIP), 'oran' => apd_acentaOran(), 'en_az_dk' => ACA_EN_AZ_DK, 'gec_iptal_saat' => APD_GEC_IPTAL_SAAT, 'sozlesme' => aph_sozlesmeGerekli($h),
    'cari' => aca_cari($h, aca_dil($H['dil'] ?? 'tr')), 'hesap' => array('ad' => $H['ad'], 'kullanici' => $H['kullanici'], 'dil' => aca_dil($H['dil'] ?? 'tr'))));
}
if ($islem === 'cikis' && $POST) { aph_cikis(ACA_TIP); aca_cik(array('ok' => true)); }
if (!$H) aca_hata('oturum', 401);
// ---- sozlesme: metin (GET) / kabul (POST); kabul edilmeden diger islemler kapali
$SZ = aph_sozlesmeIslem(ACA_TIP, $H, $islem, $POST); if ($SZ !== null) aca_cik($SZ[1], $SZ[0]);
if (aph_sozlesmeGerekli($hid)) aca_hata('sozlesme', 403);

// ---- acenta kendi kullanici adini / sifresini degistirir (su anki sifre sorulur)
if ($islem === 'giris_degis' && $POST) {
  $s = function ($k) { return is_string($_POST[$k] ?? null) ? substr($_POST[$k], 0, 200) : ''; };
  $g = aph_girisDegistir($hid, $s('eski'), aca_in('kul', 60), trim($s('yeni')));
  if ($g[0] === 'ok') aca_cik(array('ok' => true, 'kullanici' => $g[1], 'csrf' => aph_csrf(ACA_TIP)));
  if ($g[0] === 'kilit' || ($k = aph_kilitKalan(ACA_TIP, $g[1])) > 0) aca_hata('kilit', 429, array('dk' => (int)ceil(max(60, aph_kilitKalan(ACA_TIP, $g[1])) / 60)));
  aca_hata($g[0], $g[0] === 'yazma' ? 500 : 422);
}

// ---- liste (yalniz bu acentanin kayitlari)
function aca_gdil($x) { return aca_dil((string)($x['partner']['gdil'] ?? $x['dil'] ?? 'en')); } // misafirin dili (ek diller yalniz partner.gdil'de)
function aca_satir($x) {
  $p = $x['partner']; $s = trim((string)($x['surucu_ad'] ?? '')) !== '' && ($x['durum'] ?? '') !== 'iptal';
  $d = (string)($x['durum'] ?? 'bekliyor');
  return array('id' => aca_kid($x['token']), 'ref' => (string)($x['ref'] ?? ''), 'ayak' => (int)($x['ayak'] ?? 1), 'ayak_toplam' => (int)($x['ayak_toplam'] ?? 1),
    'tarih' => (string)($x['tarih'] ?? ''), 'saat' => (string)($x['saat'] ?? ''), 'ucus_saat' => (string)($x['ucus_saat'] ?? ''), 'ucus_no' => (string)($x['ucus_no'] ?? ''),
    'nereden' => (string)($x['nereden'] ?? ''), 'nereye' => (string)($x['nereye'] ?? ''), 'misafir' => (string)($x['misafir'] ?? ''), 'kisi' => (int)($x['kisi'] ?? 0),
    'arac' => AV_ARAC[$x['arac_turu'] ?? ''] ?? '', 'durum' => isset(AV_DURUM[$d]) ? $d : 'bekliyor', 'odeme' => (string)($p['odeme'] ?? ''),
    'site_fiyat' => (float)($p['site_fiyat'] ?? 0), 'acenta_fiyat' => (float)($p['acenta_fiyat'] ?? 0), 'misafir_fiyat' => apd_misafirFiyat($p), 'indirim_kime' => ($p['odeme'] ?? '') === 'arac' && (float)($p['indirim_oran'] ?? 0) > 0 ? (string)($p['indirim_kime'] ?? '') : '', 'pb' => (string)($p['pb'] ?? 'TRY'), 'fiyat_bekliyor' => !empty($p['fiyat_bekliyor']), 'aref' => (string)($p['acenta_ref'] ?? ''),
    'surucu' => $s ? (string)$x['surucu_ad'] : '', 'plaka' => $s ? (string)($x['plaka'] ?? '') : '',
    'iptal_talep' => (string)($p['iptal_talep'] ?? ''), 'iptal_ok' => in_array($d, array('bekliyor', 'atandi', 'gonderildi'), true) && empty($p['iptal_talep']),
    'gec_iptal' => !empty($p['gec_iptal']), 'noshow' => !empty($p['noshow']), 'gec_yakin' => aca_alis($x) > 0 && aca_alis($x) - time() < APD_GEC_IPTAL_SAAT * 3600,
    'degisiklik' => array_map(function ($t) { return array('id' => (string)($t['id'] ?? ''), 'tarih' => (string)($t['tarih'] ?? ''), 'istek' => (array)($t['istek'] ?? array()), 'durum' => ($t['durum'] ?? '') === 'islendi' ? 'islendi' : 'bekliyor', 'islendi' => (string)($t['islendi'] ?? '')); },
      array_values(array_filter((array)($p['degisiklik_talebi'] ?? array()), 'is_array'))),
    'degisiklik_ok' => in_array($d, array('bekliyor', 'atandi', 'gonderildi'), true) && empty($p['iptal_talep']) && !aca_degBekliyor($p),
    'voucher_ok' => $d !== 'iptal', 'gdil' => aca_gdil($x));
}
function aca_degBekliyor($p) { foreach ((array)($p['degisiklik_talebi'] ?? array()) as $t) if (is_array($t) && ($t['durum'] ?? '') !== 'islendi') return true; return false; }
function aca_bul($hid, $id) { // acentanin kendi kaydi (aca_kid ile) ya da null
  if (!is_string($id) || !preg_match('/^[a-f0-9]{20}$/', $id)) return null;
  foreach (av_tumu() as $x) if (aca_benim($x, $hid) && hash_equals(aca_kid($x['token']), $id)) return $x;
  return null;
}
if ($islem === 'liste' && !$POST) {
  $o = array(); foreach (av_tumu() as $x) if (aca_benim($x, $hid)) $o[] = $x;
  usort($o, function ($a, $b) { return av_zaman($b) <=> av_zaman($a); });
  aca_cik(array('ok' => true, 'liste' => array_map('aca_satir', array_slice($o, 0, 300))));
}

// ---- hesap: bakiye + hareketler
if ($islem === 'hesap' && !$POST) {
  $dil = aca_dil(aca_get('dil', 2)); $bas = aca_get('bas', 10); $bit = aca_get('bit', 10);
  $bas = aca_tarihOk($bas) ? $bas : ''; $bit = aca_tarihOk($bit) ? $bit : '';
  $B = array(); foreach (apd_bakiye($hid) as $pb => $v) $B[] = array('pb' => $pb, 'tutar' => $v, 'metin' => apd_para($v, $pb, $dil));
  $L = array(); foreach (array_reverse(apd_hareketler($hid, $bas, $bit)) as $x) $L[] = array('tarih' => $x['tarih'], 'aciklama' => apd_aciklama($x, $dil), 'ref' => $x['ref'], 'tur' => $x['tur'], 'metin' => apd_para($x['tutar'], $x['pb'], $dil), 'pb' => $x['pb']);
  aca_cik(array('ok' => true, 'bakiye' => $B, 'cari' => aca_cari($hid, $dil), 'hareketler' => array_slice($L, 0, 500)));
}
if ($islem === 'pdf' && !$POST) {
  $bas = aca_get('bas', 10); $bit = aca_get('bit', 10);
  if (!apd_pdf($hid, aca_tarihOk($bas) ? $bas : '', aca_tarihOk($bit) ? $bit : '', aca_dil(aca_get('dil', 2)))) { header('Content-Type: text/plain; charset=utf-8'); http_response_code(503); echo 'PDF'; }
  exit;
}

// ---- voucher PDF (misafir icin rezervasyon onayi; acenta fiyati yok). dil: APA_DIL + APA_DIL_EK (yoksa misafirin dili)
if ($islem === 'voucher' && !$POST) {
  $x = aca_bul($hid, aca_get('id', 20)); if (!$x) aca_hata('kayit', 404);
  if (($x['durum'] ?? '') === 'iptal') aca_hata('durum', 409);
  $d = aca_get('dil', 2); $d = aca_dilOk($d) ? $d : aca_gdil($x);
  $v = apd_voucherVeri($x, $d); if ($v === '') { header('Content-Type: text/plain; charset=utf-8'); http_response_code(503); echo 'PDF'; exit; }
  while (ob_get_level()) @ob_end_clean();
  header('Content-Type: application/pdf'); header('Content-Disposition: inline; filename="voucher-' . preg_replace('/[^A-Za-z0-9-]/', '', (string)$x['ref']) . '-' . (int)($x['ayak'] ?? 1) . '-' . $d . '.pdf"');
  header('Content-Length: ' . strlen($v)); header('Cache-Control: private, no-store, max-age=0');
  echo $v; exit;
}

// ---- iptal talebi (kaydi iptal ETMEZ; sahip yonetimden iptal eder. Iptal edilen transfer hesaba yansimaz)
if ($islem === 'iptal' && $POST) {
  $neden = aca_in('neden', 200); $bul = aca_bul($hid, aca_in('id', 20));
  if (!$bul) aca_hata('kayit', 404);
  $y = av_trYol($bul['token']); $fh = @fopen($y . '.lock', 'c'); if ($fh) @flock($fh, LOCK_EX);
  $x = av_transfer($bul['token']);
  if (!$x || !aca_benim($x, $hid)) aca_hata('kayit', 404);
  if (!empty($x['partner']['iptal_talep'])) aca_hata('zaten', 409);
  if (!in_array($x['durum'] ?? '', array('bekliyor', 'atandi', 'gonderildi'), true)) aca_hata('durum', 409);
  $x['partner']['iptal_talep'] = date('Y-m-d H:i:s'); $x['partner']['iptal_neden'] = $neden; $x['guncelleme'] = date('c');
  $gec = aca_alis($x) - time() < APD_GEC_IPTAL_SAAT * 3600; // alinistan 12 saatten az once: gec iptal (cari ucret iade edilmez; sahip iptal etse de borc kalir)
  if ($gec) $x['partner']['gec_iptal'] = true;
  apa_iz($x['partner'], 'İptal talebi', '', ($gec ? 'geç iptal (< ' . APD_GEC_IPTAL_SAAT . ' saat)' : 'ücretsiz iptal süresinde') . ($neden !== '' ? ' – ' . $neden : ''));
  if (!av_kaydet($x)) aca_hata('yazma', 500);
  if ($fh) { @flock($fh, LOCK_UN); @fclose($fh); }
  $ref = $x['ref'] . ((int)$x['ayak_toplam'] > 1 ? ' (' . (int)$x['ayak'] . '/' . (int)$x['ayak_toplam'] . ')' : '');
  apa_log('acenta iptal talebi ' . $hid . ' ' . $ref);
  $satir = aca_satir($x);
  aca_cikSonra(array('ok' => true, 'kayit' => $satir), function () use ($H, $x, $ref, $neden) {
    aca_bildir('Acenta iptal talebi – ' . $ref . ' – ' . $H['ad'], '⚠️ Acenta iptal talebi: ' . $ref . ' – Panel: ' . APA_SITE . '/yonetim.php',
      array('Acenta' => $H['ad'], 'Rezervasyon' => $ref, 'Tarih' => av_tarih($x['tarih']) . ' ' . ($x['saat'] ?? ''), 'Güzergâh' => $x['nereden'] . ' → ' . $x['nereye'], 'Neden' => $neden !== '' ? $neden : '—',
        'Süre' => !empty($x['partner']['gec_iptal']) ? 'GEÇ İPTAL (alınışa ' . APD_GEC_IPTAL_SAAT . ' saatten az kala): ' . (($x['partner']['odeme'] ?? '') === 'cari' ? 'cari ücret iade edilmez; iptal etseniz de acenta borcu kalır.' : 'araçta ödemeli iş; acentaya pay yazılmaz.') : 'Ücretsiz iptal süresinde (' . APD_GEC_IPTAL_SAAT . ' saatten önce).',
        'Not' => 'Transfer kendiliğinden iptal edilmedi. Yönetim panelinde kaydı açıp durumu “İptal” yapın; iptal edilen transfer acenta hesabına yansımaz.'));
  });
}

// ---- degisiklik talebi (tarih / saat / ucus / kisi / not). Kaydi DEGISTIRMEZ: sahip yonetimde uygular, Partner Yonetim'de 'islendi' isaretler.
if ($islem === 'degisiklik' && $POST) {
  $bul = aca_bul($hid, aca_in('id', 20)); if (!$bul) aca_hata('kayit', 404);
  $I = array(); $E = array();
  $v = aca_in('date', 10); if ($v !== '') { if (!aca_tarihOk($v) || $v < date('Y-m-d')) $E['date'] = 1; else $I['date'] = $v; }
  $v = aca_in('time', 5); if ($v !== '') { if (!aca_saatOk($v)) $E['time'] = 1; else $I['time'] = $v; }
  $v = aca_in('flight', 20); if ($v !== '') { if (av_len($v) < 3) $E['flight'] = 1; else $I['flight'] = $v; }
  $v = aca_in('pax', 2); if ($v !== '') { if (!preg_match('/^\d{1,2}$/', $v) || (int)$v < 1 || (int)$v > 20) $E['pax'] = 1; else $I['pax'] = (int)$v; }
  $v = av_kes(is_string($_POST['not'] ?? null) ? $_POST['not'] : '', 300); if (trim($v) !== '') $I['not'] = trim($v);
  if ($E) aca_hata('alan', 422, array('alanlar' => $E));
  if (!$I) aca_hata('bos', 422);
  $y = av_trYol($bul['token']); $fh = @fopen($y . '.lock', 'c'); if ($fh) @flock($fh, LOCK_EX);
  $x = av_transfer($bul['token']);
  if (!$x || !aca_benim($x, $hid)) aca_hata('kayit', 404);
  if (!in_array($x['durum'] ?? '', array('bekliyor', 'atandi', 'gonderildi'), true) || !empty($x['partner']['iptal_talep'])) aca_hata('durum', 409);
  if (aca_degBekliyor($x['partner'])) aca_hata('zaten', 409);
  $eski = array('date' => (string)($x['tarih'] ?? ''), 'time' => (string)($x['saat'] ?? ''), 'flight' => (string)($x['ucus_no'] ?? ''), 'pax' => (int)($x['kisi'] ?? 0));
  if (!isset($x['partner']['degisiklik_talebi']) || !is_array($x['partner']['degisiklik_talebi'])) $x['partner']['degisiklik_talebi'] = array();
  if (count($x['partner']['degisiklik_talebi']) >= 30) aca_hata('limit', 429);
  $tid = 'd' . date('ymdHis') . bin2hex(random_bytes(2));
  $x['partner']['degisiklik_talebi'][] = array('id' => $tid, 'tarih' => date('Y-m-d H:i:s'), 'istek' => $I, 'eski' => $eski, 'durum' => 'bekliyor');
  $oz = function ($a) { $o = array(); foreach ($a as $k => $v) $o[] = $k . '=' . $v; return implode(', ', $o); };
  apa_iz($x['partner'], 'Değişiklik talebi', $oz(array_intersect_key($eski, $I)), $oz($I));
  $x['guncelleme'] = date('c');
  if (!av_kaydet($x)) aca_hata('yazma', 500);
  if ($fh) { @flock($fh, LOCK_UN); @fclose($fh); }
  $ref = $x['ref'] . ((int)$x['ayak_toplam'] > 1 ? ' (' . (int)$x['ayak'] . '/' . (int)$x['ayak_toplam'] . ')' : '');
  apa_log('acenta degisiklik talebi ' . $hid . ' ' . $ref);
  $AD = array('date' => 'Tarih', 'time' => 'Saat', 'flight' => 'Uçuş', 'pax' => 'Kişi sayısı', 'not' => 'Not');
  aca_cikSonra(array('ok' => true, 'kayit' => aca_satir($x)), function () use ($H, $x, $ref, $I, $eski, $AD) {
    $s = array('Acenta' => $H['ad'], 'Rezervasyon' => $ref);
    foreach ($I as $k => $v) $s['İstenen ' . av_lower($AD[$k])] = (string)$v . (isset($eski[$k]) ? ' (şu an: ' . ($eski[$k] !== '' ? (string)$eski[$k] : '—') . ')' : '');
    $s['Not'] = 'Kayıt kendiliğinden değişmedi. Değişikliği yönetim panelinde yapın, sonra Partner Yönetim > Acenta talepleri bölümünde “İşlendi” deyin.';
    aca_bildir('Acenta değişiklik talebi – ' . $ref . ' – ' . $H['ad'], '✏️ Acenta değişiklik talebi: ' . $ref . ' – Panel: ' . APA_SITE . '/partner-yonetim.php?s=acenta_talep', $s);
  });
}

// ---- yeni rezervasyon
if ($islem === 'rez' && $POST) {
  // hiz siniri: hesap basina saatte 40 rezervasyon
  $LD = av_alt('aav_rl/partner'); $LY = $LD !== '' ? $LD . '/rez-' . $hid . '.json' : ''; $now = time();
  if ($LY !== '') { $LK = apa_kilit($LY); $L = av_oku($LY); $L = array_values(array_filter((array)($L['s'] ?? array()), function ($t) use ($now) { return is_int($t) && $t > $now - 3600; }));
    if (count($L) >= 40) { apa_kilitBirak($LK); aca_hata('limit', 429); } $L[] = $now; av_yaz($LY, array('s' => $L)); apa_kilitBirak($LK); }
  $a = aca_in('a', 100); $b = aca_in('b', 100); $veh = aca_in('veh', 10); $pax = (int)aca_in('pax', 3); $gd = aca_in('gd', 1) === '1';
  $odeme = aca_in('odeme', 5); $kime = $odeme === 'arac' && aca_in('ind', 8) === 'misafir' ? 'misafir' : 'acenta'; // aracta odemede indirim: misafire mi, acentaya komisyon mu
  $R = array('date' => aca_in('date', 10), 'time' => aca_in('time', 5), 'ftime' => aca_in('ftime', 5), 'flight' => aca_in('flight', 20),
    'rdate' => aca_in('rdate', 10), 'rtime' => aca_in('rtime', 5), 'rpick' => aca_in('rpick', 5), 'name' => aca_in('name', 80), 'tel' => preg_replace('/[\s()\-]/', '', aca_in('tel', 24)),
    'tel2' => preg_replace('/[\s()\-]/', '', aca_in('tel2', 24)), // istege bagli ikinci irtibat numarasi (2026-12-29)
    'email' => aca_in('email', 120), 'adr' => aca_in('adr', 160));
  $bebek = max(0, min(4, (int)aca_in('baby', 1))); $bebek2 = $gd ? max(0, min(4, (int)aca_in('baby2', 1))) : 0;
  $not = av_kes(is_string($_POST['not'] ?? null) ? $_POST['not'] : '', 300); $aref = aca_in('aref', 40); $gdil = aca_dil(aca_in('gdil', 2));
  $pbk = aca_in('pb', 3); if (!in_array($pbk, ACA_PB, true)) $pbk = 'TRY';
  $E = array(); $VR = array('vito' => array(1, 6), 'sprinter' => array(7, 11), 'midi' => array(12, 20)); // sitedeki arac listesi (assets/app.js VEH)
  if (!preg_match('/^[\p{L}\p{N}:|._ -]{1,100}$/u', $a) || !preg_match('/^[\p{L}\p{N}:|._ -]{1,100}$/u', $b)) $E['nokta'] = 1; elseif ($a === $b) $E['ayni'] = 1; // nokta kimligi harita.php'nin verdigi gibi (sayi ya da b:/o: bicimi)
  if (!isset($VR[$veh]) || $pax < $VR[$veh][0] || $pax > $VR[$veh][1]) $E['pax'] = 1;
  if (!in_array($odeme, array('cari', 'arac'), true)) $E['odeme'] = 1;
  if (av_len($R['name']) < 2) $E['name'] = 1;
  if (!preg_match('/^\+\d{8,15}$/', $R['tel'])) $E['tel'] = 1;
  if ($R['tel2'] !== '' && !preg_match('/^\+\d{8,15}$/D', $R['tel2'])) $E['tel2'] = 1; if ($R['tel2'] === $R['tel']) $R['tel2'] = '';
  if ($R['email'] !== '' && (!filter_var($R['email'], FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n,;<>]/', $R['email']))) $E['email'] = 1;
  if (!aca_tarihOk($R['date']) || $R['date'] < date('Y-m-d') || !aca_saatOk($R['time']) || strtotime($R['date'] . ' ' . $R['time'] . ':00') < time() + ACA_EN_AZ_DK * 60) $E['date'] = 1; // gecmis ya da cok yakin saat
  if ($R['ftime'] !== '' && !aca_saatOk($R['ftime'])) $E['ftime'] = 1;
  if ($gd && (!aca_tarihOk($R['rdate']) || $R['rdate'] < $R['date'] || !aca_saatOk($R['rtime']))) $E['rdate'] = 1;
  if ($gd && $R['rpick'] !== '' && !aca_saatOk($R['rpick'])) $E['rpick'] = 1;
  if ($E) aca_hata('alan', 422, array('alanlar' => $E));
  $G = aca_rota($a, $b, $veh, $pax);
  if (!$G) aca_hata('fiyat_yok', 422);
  if (!$G['aH'] && !$G['bH']) $R['flight'] = ''; elseif (av_len($R['flight']) < 3) aca_hata('alan', 422, array('alanlar' => array('flight' => 1)));
  if ($G['aH'] || !$G['bH']) $R['ftime'] = ''; // ucus kalkis saati yalniz havalimanina giden 1. transferde
  if (!$gd || !$G['aH']) $R['rpick'] = '';
  $e1 = aca_ekstra($bebek); $e2 = $gd ? aca_ekstra($bebek2) : array('kalem' => array(), 'toplam' => 0);
  if (!$e1 || !$e2) aca_hata('fiyat_yok', 422);
  $bekle = $G['yol'] === null; // midibus: fiyat sorunuz -> sahip Partner Yonetim'de fiyat girer; o zamana kadar hesaba hareket yazilmaz
  $l1 = $bekle ? null : round($G['yol'] + $e1['toplam'], 2); $l2 = ($bekle || !$gd) ? null : round($G['yol'] + $e2['toplam'], 2);
  $PB = null; // sitedeki $F['pb'] yapisi (av_transferKaydet tahsil/tahsil_pb'yi bundan yazar)
  if ($pbk !== 'TRY' && !$bekle) {
    $kr = function_exists('av_kurlar') ? av_kurlar() : null;
    if (!$kr || !isset($kr[$pbk]) || !($kr[$pbk] > 0)) aca_hata('kur_yok', 503);
    $p1 = aca_pbYuvarla($l1, $kr[$pbk]); $p2 = $l2 === null ? null : aca_pbYuvarla($l2, $kr[$pbk]);
    $PB = array('kod' => $pbk, 'kur' => (float)$kr[$pbk], 'l1' => $p1, 'l2' => $p2, 'toplam' => $p1 + ($p2 === null ? 0 : $p2), 'tarih' => (string)($kr['tarih'] ?? ''), 'kaynak' => '');
  }
  $s1 = $bekle ? null : ($PB ? (float)$PB['l1'] : $l1); $s2 = ($bekle || !$gd) ? null : ($PB ? (float)$PB['l2'] : $l2); // secilen para biriminde site fiyati
  if (!$bekle) {
    $c1 = is_string($_POST['l1'] ?? null) ? round((float)$_POST['l1'], 2) : -1; $c2 = $gd ? (is_string($_POST['l2'] ?? null) ? round((float)$_POST['l2'], 2) : -1) : null;
    if ($c1 !== round($s1, 2) || $c2 !== ($s2 === null ? null : round($s2, 2))) aca_hata('fiyat_degisti', 409, array('l1' => $s1, 'l2' => $s2, 'pb' => $pbk, 'kur' => $PB ? $PB['kur'] : 1));
  }
  $oran = apd_acentaOran(); if (!($oran > 0)) $kime = 'acenta';
  $ref = av_yeniRef();
  $B = array('ref' => $ref, 'a' => $G['a'], 'b' => $G['b'], 'alab' => $G['alab'], 'blab' => $G['blab'], 'disi' => 0, 'uz' => null, 'uzk' => '', 'aH' => $G['aH'], 'bH' => $G['bH'],
    'asev' => $G['asev'], 'bsev' => $G['bsev'], 'all' => $G['all'], 'bll' => $G['bll'], 'adr' => $R['adr'], 'gd' => $gd ? 1 : 0, 'name' => $R['name'], 'pax' => $pax, 'veh' => $veh,
    'tel' => $R['tel'], 'email' => $R['email'], 'flight' => $R['flight'], 'date' => $R['date'], 'time' => $R['time'], 'ftime' => $R['ftime'],
    'rdate' => $gd ? $R['rdate'] : '', 'rtime' => $gd ? $R['rtime'] : '', 'rpick' => $R['rpick'],
    'baby' => $bebek, 'beer' => 0, 'redbull' => 0, 'flower' => 0, 'champ' => 0, 'baby2' => $bebek2, 'others' => array(), 'dil' => in_array($gdil, APA_DIL, true) ? $gdil : 'en', 'pb' => $PB); // panel mesajlari yalniz tr/en/de/ru; ek dil partner.gdil'de
  $F = array('km' => $G['km'], 'dk' => $G['dk'], 'yol' => $G['yol'], 'e1' => $e1, 'e2' => $e2, 'l1' => $l1, 'l2' => $l2, 'toplam' => $bekle ? null : $l1 + ($gd ? $l2 : 0), 'pb' => $PB);
  $n = av_transferKaydet($B, $F);
  $ayakN = $gd ? 2 : 1; $idx = av_alt('idx'); $kayitlar = array();
  for ($i = 1; $i <= $ayakN; $i++) {
    $tok = $idx !== '' ? trim((string)@file_get_contents($idx . '/' . $ref . '-' . $i)) : '';
    if (!av_tokenOk($tok)) continue;
    $y = av_trYol($tok); $fh = @fopen($y . '.lock', 'c'); if ($fh) @flock($fh, LOCK_EX);
    $x = av_transfer($tok);
    if ($x) {
      $site = $bekle ? 0 : ($i === 1 ? $s1 : $s2); $af = $bekle ? 0 : apd_acentaFiyat($site, $oran, $pbk);
      $x['kaynak'] = 'acenta'; $x['not'] = $not; $x['guncelleme'] = date('c');
      if ($R['tel2'] !== '') $x['tel2'] = $R['tel2'];
      if ($i === 1 && $R['ftime'] !== '' && trim((string)($x['ucus_saat'] ?? '')) === '') $x['ucus_saat'] = $R['ftime']; // havalimanina giden 1. yon: ucus kalkis saati (aav-ortak saat yamasi oncesi de kaybolmasin)
      if ($odeme === 'cari') { $x['odeme'] = 'odendi'; $x['tahsil'] = ''; } else { $x['odeme'] = 'arac'; $x['tahsil'] = $bekle ? '' : av_para((string)($kime === 'misafir' ? $af : $site)); }
      if ($kime === 'misafir' && !$bekle && $pbk === 'TRY') { // misafir onay mesajindaki kalem ve toplam, odeyecegi indirimli tutarla ayni olsun
        $yt = round((float)($x['yol_tutar'] ?? 0) - ($site - $af), 2); if ($yt > 0) $x['yol_tutar'] = $yt;
        if (isset($x['rez_toplam'])) $x['rez_toplam'] = round(apd_acentaFiyat($s1, $oran, $pbk) + ($gd ? apd_acentaFiyat($s2, $oran, $pbk) : 0), 2);
      }
      $x['tahsil_pb'] = $pbk;
      $x['partner'] = array('acenta' => $hid, 'acenta_ad' => $H['ad'], 'odeme' => $odeme, 'site_fiyat' => $site, 'indirim_oran' => $oran, 'acenta_fiyat' => $af, 'pb' => $pbk,
        'acenta_ref' => $aref, 'olusturma' => date('Y-m-d H:i:s'));
      if ($odeme === 'arac') $x['partner']['indirim_kime'] = $kime;
      if ($PB) $x['partner']['kur'] = $PB['kur'];
      if (!in_array($gdil, APA_DIL, true)) $x['partner']['gdil'] = $gdil;
      if ($bekle) $x['partner']['fiyat_bekliyor'] = 1;
      if (av_kaydet($x)) $kayitlar[] = $x;
    }
    if ($fh) { @flock($fh, LOCK_UN); @fclose($fh); }
  }
  apd_tumu(true);
  if (count($kayitlar) !== $ayakN) { apa_log('acenta rezervasyon HATA ' . $hid . ' ' . $ref . ' (' . $n . '/' . count($kayitlar) . ')'); aca_hata('kayit', 500, array('ref' => count($kayitlar) ? $ref : '')); }
  apa_log('acenta rezervasyon ' . $hid . ' ' . $ref . ' ' . $odeme . ($kime === 'misafir' ? ' indirim-misafire' : '') . ' ' . $ayakN . ' yon');
  $out = array('ok' => true, 'ref' => $ref, 'kayitlar' => array_map('aca_satir', $kayitlar), 'cari' => aca_cari($hid, $gdil));
  aca_cikSonra($out, function () use ($H, $kayitlar, $ref, $odeme, $oran, $kime) {
    $s = array('Acenta' => $H['ad'] . ' (' . $H['kullanici'] . ')', 'Rezervasyon' => $ref, 'Ödeme' => $odeme === 'cari' ? 'Cari (acenta hesabına; araçta tahsilat yok)' : ($kime === 'misafir' ? 'Araçta ödeme – indirim misafire (misafir indirimli fiyatı sürücüye öder; acentaya pay yazılmaz)' : 'Araçta ödeme – komisyon acentaya (misafir site fiyatını sürücüye öder; indirim payı acenta hesabına yazılır)'),
      'İndirim oranı' => '%' . rtrim(rtrim(number_format($oran, 2, ',', ''), '0'), ','));
    foreach ($kayitlar as $x) {
      $k = (int)$x['ayak_toplam'] > 1 ? ' ' . (int)$x['ayak'] . '/' . (int)$x['ayak_toplam'] : '';
      $s['Transfer' . $k] = av_tarih($x['tarih']) . ' ' . $x['saat'] . ' · ' . $x['nereden'] . ' → ' . $x['nereye'] . ' · ' . (int)$x['kisi'] . ' kişi · ' . (AV_ARAC[$x['arac_turu']] ?? '')
        . (!empty($x['partner']['fiyat_bekliyor']) ? "\nFiyat sorunuz (midibüs): fiyatı Partner Yönetim > Acenta Muhasebe > " . $H['ad'] . ' sayfasından girin; girilene kadar hesaba yazılmaz.'
          : "\nSite fiyatı " . apd_para($x['partner']['site_fiyat'], $x['partner']['pb']) . ' · acenta fiyatı ' . apd_para($x['partner']['acenta_fiyat'], $x['partner']['pb']) . ($odeme === 'arac' ? ' · misafirden alınacak ' . apd_para(apd_misafirFiyat($x['partner']), $x['partner']['pb']) : ''));
    }
    $s['Misafir'] = $kayitlar[0]['misafir'];
    if ($kayitlar[0]['partner']['acenta_ref'] !== '') $s['Acenta referansı'] = $kayitlar[0]['partner']['acenta_ref'];
    if ($kayitlar[0]['not'] !== '') $s['Acenta notu'] = $kayitlar[0]['not'];
    $s['Not'] = 'Misafire otomatik e-posta gitmedi. Onayı yönetim panelinden gönderebilirsiniz.';
    aca_bildir('Yeni acenta rezervasyonu – ' . $ref . ' – ' . $H['ad'], '🆕 Yeni acenta rezervasyonu: ' . $ref . (!empty($kayitlar[0]['partner']['fiyat_bekliyor']) ? ' (fiyat bekliyor)' : '') . ' – Panel: ' . APA_SITE . '/yonetim.php', $s);
  });
}
aca_hata('islem', 400);
