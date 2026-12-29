<?php
// Antalya Airport VIP – Acenta Partner / Surucu Partner ortak yardimcilari (partner-basvuru.php ve partner-yonetim.php kullanir).
// Tek basina calistirilmaz. aav-ortak.php'den SONRA yuklenir (av_kok, av_alt, av_oku, av_yaz, av_h, av_telWa, av_taban).
// Veri public_html DISINDA, iki yerde:
//   aav-veri/partner/basvuru/<id>.json   basvuru kaydi (kucuk JSON; aylik e-posta yedegine GIRER). <id>.json.kilit = kayit kilidi (flock)
//   aav-partner-gizli/ (aav-veri'nin KARDESI; 0700 + .htaccess deny; aylik e-posta yedegine GIRMEZ -> kimlik belgeleri e-postayla gitmez,
//                      buyuk belgeler rezervasyon yedegini bozmaz; sahip panelden "Tum partner belgelerini indir (ZIP)" ile kendi kopyasini alir):
//     belge/<id>/<rastgele>.<uzanti>   yuklenen belgeler (jpg/png/webp/pdf)
//     ayar.json                bildirim ayarlari (WhatsApp/CallMeBot numara + apikey; apikey hicbir ekranda tam gosterilmez)
//     gizli.json               rastgele anahtar (form belirteci HMAC'i ve IP ozeti icin; ilk kullanimda olusur)
//     bildirim.log             islem/bildirim satirlari (apikey ve kisisel veri yazilmaz)
//   (hiz siniri sayaclari aav-veri/aav_rl/partner/, panel oturumlari aav-veri/oturum/partner/: aylik tam yedek bu iki klasoru almaz)
// Kayit saklama (denetim icin): ONAYLANMIS (ya da bir kez onaylanmis) basvuru panelden SILINEMEZ; yalniz 'Pasif / Arsiv' yapilir, veri ve belgeler kalir.
// Her kayitta 'islemler' = yalniz eklenen islem gunlugu {t, islem, eski, yeni}. Eklenen belge eskisinin USTUNE YAZILMAZ (yeni rastgele ad).
// Bu dosyada sifre, apikey ya da kisisel veri YOKTUR.
if (defined('AAV_PARTNER')) return;
define('AAV_PARTNER', 1);

const APA_TIP = array('acenta' => 'Acenta Partner', 'surucu' => 'Sürücü Partner');
const APA_DURUM = array('yeni' => 'Yeni', 'inceleniyor' => 'İnceleniyor', 'onaylandi' => 'Onaylandı', 'reddedildi' => 'Reddedildi', 'pasif' => 'Pasif / Arşiv');
const APA_DIL = array('tr', 'en', 'de', 'ru');
const APA_DIL_EK = array('pl', 'nl', 'uk', 'ro', 'cs', 'fr', 'lt', 'sv', 'hu', 'it'); // yalniz Acenta Partner uygulamasi (ekran, ekstre, voucher); basvuru, hesap ve transfer kaydinin 'dil' alani APA_DIL'de kalir
const APA_WA_URL = 'https://api.callmebot.com/whatsapp.php';
const APA_SITE = 'https://antalyaairportvip.com'; // e-posta/WhatsApp panel baglantilari sabit adrese gider (HTTP_HOST'a guvenilmez)

function apa_dir($alt = '') { return av_alt($alt === '' ? 'partner' : 'partner/' . $alt); }
// Gizli klasor: aav-veri'nin yaninda (public_html disinda). aav-veri istisnai olarak public_html icindeyse (yedek yol) aav-veri/partner-gizli kullanilir.
function apa_gizliDir($alt = '') {
  static $kok = null;
  if ($kok === null) {
    $kok = ''; $v = av_kok();
    if ($v !== '') {
      $ust = dirname(rtrim($v, '/')); $dr = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string)$_SERVER['DOCUMENT_ROOT']) : false; $ur = realpath($ust);
      $k = ($dr && $ur && ($ur === $dr || strpos($ur . '/', $dr . '/') === 0)) ? rtrim($v, '/') . '/partner-gizli' : $ust . '/aav-partner-gizli';
      if (!is_dir($k)) @mkdir($k, 0700, true);
      if (is_dir($k)) { @chmod($k, 0700); av_koruma($k); $kok = $k; }
    }
  }
  if ($kok === '' || $alt === '') return $kok;
  $d = $kok . '/' . $alt;
  if (!is_dir($d)) @mkdir($d, 0700, true);
  return is_dir($d) ? $d : '';
}
// Kayit kilidi (oku-degistir-yaz icin): doner kilit tutamaci ya da null. apa_kilitBirak() ile birakilir.
function apa_kilit($yol) { if ($yol === '') return null; $h = @fopen($yol . '.kilit', 'c'); if (!$h) return null; if (!@flock($h, LOCK_EX)) { fclose($h); return null; } return $h; }
function apa_kilitBirak($h) { if ($h) { @flock($h, LOCK_UN); @fclose($h); } }
function apa_idOk($id) { return is_string($id) && preg_match('/^\d{6}-[a-f0-9]{8}$/', $id) === 1; }
function apa_dosyaOk($n) { return is_string($n) && preg_match('/^[a-f0-9]{16}\.(jpg|png|webp|pdf)$/', $n) === 1; }
function apa_yeniId() { return date('ymd') . '-' . bin2hex(random_bytes(4)); }
function apa_kayitYol($id) { $d = apa_dir('basvuru'); return ($d !== '' && apa_idOk($id)) ? $d . '/' . $id . '.json' : ''; }
function apa_kayit($id) { $y = apa_kayitYol($id); return $y !== '' ? av_oku($y) : null; }
function apa_kaydet($r) { $y = apa_kayitYol($r['id'] ?? ''); return $y !== '' && av_yaz($y, $r); }
function apa_belgeDir($id, $olustur = false) {
  if (!apa_idOk($id)) return '';
  $k = apa_gizliDir('belge'); if ($k === '') return '';
  $d = $k . '/' . $id;
  if ($olustur && !is_dir($d)) @mkdir($d, 0700, true);
  return is_dir($d) ? $d : '';
}
function apa_liste() { // yeniden eskiye
  $d = apa_dir('basvuru'); $o = array();
  if ($d === '') return $o;
  foreach ((array)glob($d . '/*.json') as $f) {
    $id = basename($f, '.json'); if (!apa_idOk($id)) continue;
    $r = av_oku($f); if (is_array($r) && ($r['id'] ?? '') === $id) $o[] = $r;
  }
  usort($o, function ($a, $b) { return ((int)($b['zaman'] ?? 0) <=> (int)($a['zaman'] ?? 0)) ?: strcmp($b['id'], $a['id']); });
  return $o;
}
// Silinebilir mi: yalniz 'yeni' ya da 'reddedildi' durumunda VE hic onaylanmamissa (spam / gecersiz basvuru). Onaylanmis partner kaydi saklanir.
function apa_silinebilir($r) {
  if (!is_array($r) || !in_array($r['durum'] ?? '', array('yeni', 'reddedildi'), true)) return false;
  foreach ((array)($r['gecmis'] ?? array()) as $g) if (($g['durum'] ?? '') === 'onaylandi' || ($g['durum'] ?? '') === 'pasif') return false;
  foreach ((array)($r['islemler'] ?? array()) as $g) if (($g['yeni'] ?? '') === APA_DURUM['onaylandi']) return false;
  return true;
}
// Islem gunlugu (yalniz ekleme): $islem ornekleri 'Başvuru alındı', 'Durum değişti', 'Not değişti', 'Belge eklendi', 'Geçerlilik tarihi'
function apa_iz(&$r, $islem, $eski = '', $yeni = '') {
  if (!isset($r['islemler']) || !is_array($r['islemler'])) $r['islemler'] = array();
  $k = function ($v) { $v = preg_replace('/[\r\n\t]+/u', ' ', (string)$v); return function_exists('mb_substr') ? mb_substr($v, 0, 2000, 'UTF-8') : substr($v, 0, 6000); };
  $r['islemler'][] = array('t' => date('Y-m-d H:i:s'), 'islem' => (string)$islem, 'eski' => $k($eski), 'yeni' => $k($yeni));
}
function apa_sil($id) { // kayit + belgeler (+ av_yaz'in .bak kopyasi). Cagiran apa_silinebilir() ile denetler (basvuru sirasindaki hata temizligi haric).
  if (!apa_idOk($id)) return false;
  $bd = apa_belgeDir($id);
  if ($bd !== '') { foreach ((array)glob($bd . '/*') as $f) if (is_file($f)) @unlink($f); @rmdir($bd); }
  $y = apa_kayitYol($id); if ($y === '') return false;
  @unlink($y . '.bak'); @unlink($y . '.kilit');
  return !is_file($y) || @unlink($y);
}
function apa_gizli() { // rastgele sunucu anahtari (yoksa olusturulur)
  static $k = null; if ($k !== null) return $k;
  $d = apa_gizliDir(); if ($d === '') return $k = '';
  $a = av_oku($d . '/gizli.json');
  if (!is_array($a) || empty($a['k']) || !preg_match('/^[a-f0-9]{64}$/', $a['k'])) { $a = array('k' => bin2hex(random_bytes(32))); if (!av_yaz($d . '/gizli.json', $a)) return $k = ''; }
  return $k = $a['k'];
}
function apa_ipOzet($ip) { // IPv6: /64 agi tek adres sayilir (hiz siniri icin)
  if (strpos((string)$ip, ':') !== false && ($b = @inet_pton((string)$ip)) !== false && strlen($b) === 16) $ip = bin2hex(substr($b, 0, 8)) . '::/64';
  return substr(hash_hmac('sha256', (string)$ip, apa_gizli() . 'ip'), 0, 24); }
function apa_ayar() {
  $d = apa_gizliDir(); $a = $d !== '' ? av_oku($d . '/ayar.json') : null;
  return array_merge(array('wa_acik' => false, 'wa_tel' => '', 'wa_key' => ''), is_array($a) ? $a : array());
}
function apa_ayarYaz($a) { $d = apa_gizliDir(); return $d !== '' && av_yaz($d . '/ayar.json', $a); }
function apa_maske($k) { $k = (string)$k; $n = strlen($k); return $n === 0 ? '' : ($n <= 4 ? str_repeat('•', $n) : substr($k, 0, 2) . str_repeat('•', max(4, $n - 4)) . substr($k, -2)); }
function apa_log($m) {
  $d = apa_gizliDir(); if ($d === '') return;
  $f = $d . '/bildirim.log';
  if (is_file($f) && @filesize($f) > 100000) @rename($f, $f . '.eski');
  @file_put_contents($f, date('Y-m-d H:i:s') . ' ' . preg_replace('/[\r\n]+/', ' ', (string)$m) . "\n", FILE_APPEND | LOCK_EX);
}
// CallMeBot WhatsApp: yalniz sahibin kendi numarasina; mesajda basvuranin kisisel verisi OLMAZ. Doner: array(basari, kisa_durum)
function apa_wa($metin, $ayar = null) {
  $a = $ayar === null ? apa_ayar() : $ayar;
  if (empty($a['wa_acik'])) return array(false, 'kapali');
  if ($a['wa_tel'] === '' || $a['wa_key'] === '') return array(false, 'ayar eksik');
  $base = APA_WA_URL; $t = getenv('AAV_PARTNER_WA_URL'); if (is_string($t) && preg_match('#^https?://(127\.0\.0\.1|localhost)(:\d+)?/#', $t)) $base = $t; // yalniz yerel deneme icin
  $url = $base . '?phone=' . rawurlencode('+' . $a['wa_tel']) . '&text=' . rawurlencode($metin) . '&apikey=' . rawurlencode($a['wa_key']);
  $kod = 0; $govde = ''; $hata = '';
  if (function_exists('curl_init')) {
    $c = curl_init($url);
    curl_setopt_array($c, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 5, CURLOPT_FOLLOWLOCATION => false,
      CURLOPT_USERAGENT => 'AntalyaAirportVIP-Partner', CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP));
    $govde = (string)curl_exec($c); $kod = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); $hata = curl_error($c); curl_close($c);
  } else {
    $ctx = stream_context_create(array('http' => array('timeout' => 5, 'ignore_errors' => true, 'follow_location' => 0, 'user_agent' => 'AntalyaAirportVIP-Partner')));
    $govde = (string)@file_get_contents($url, false, $ctx);
    if (isset($http_response_header[0]) && preg_match('#\s(\d{3})\s#', $http_response_header[0] . ' ', $m)) $kod = (int)$m[1];
    if ($govde === '' && !$kod) $hata = 'baglanti yok';
  }
  $duz = trim(preg_replace('/\s+/', ' ', strip_tags($govde)));
  $duz = str_replace($a['wa_key'], '***', $duz);
  $ok = $kod === 200 && preg_match('/queued|sent/i', $duz) && !preg_match('/invalid|error/i', $duz);
  $durum = $ok ? 'ok' : ('hata ' . ($kod ?: '-') . ($hata !== '' ? ' ' . substr($hata, 0, 80) : '') . ($duz !== '' ? ' ' . substr($duz, 0, 100) : ''));
  apa_log('whatsapp ' . $durum);
  return array($ok, $durum);
}
// Yuklenen dosyanin gercek turu (imza + finfo + getimagesize). Doner: 'jpg' | 'png' | 'webp' | 'pdf' | '' (kabul edilmez)
const APA_MIME = array('jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf');
function apa_dosyaTuru($tmp) {
  $h = (string)@file_get_contents($tmp, false, null, 0, 16);
  $imza = '';
  if (strncmp($h, "\xFF\xD8\xFF", 3) === 0) $imza = 'jpg';
  elseif (strncmp($h, "\x89PNG\r\n\x1A\n", 8) === 0) $imza = 'png';
  elseif (strncmp($h, 'RIFF', 4) === 0 && substr($h, 8, 4) === 'WEBP') $imza = 'webp';
  elseif (strncmp($h, '%PDF-', 5) === 0) $imza = 'pdf';
  if ($imza === '') return '';
  if (class_exists('finfo')) { $m = (string)(new finfo(FILEINFO_MIME_TYPE))->file($tmp); if ($m !== APA_MIME[$imza]) return ''; }
  if ($imza !== 'pdf' && function_exists('getimagesize') && !@getimagesize($tmp)) return '';
  return $imza;
}
function apa_sinir($tur) { return ($tur === 'pdf' ? 8 : 10) * 1048576; } // dosya basina en cok (bayt)
function apa_orijinalAd($n) { return av_kes1(preg_replace('/[^\pL\pN ._()-]+/u', '_', basename(str_replace('\\', '/', (string)$n))), 80); }
// Belge gecerlilik tarihleri (sahip panelde girer; istege bagli). anahtar => etiket
function apa_gecerlilikSema($tip) {
  if ($tip === 'acenta') return array('tursab' => 'TÜRSAB belgesi geçerlilik', 'vergi' => 'Vergi levhası (yıl/tarih)');
  return array('sigorta' => 'Zorunlu trafik sigortası bitiş', 'koltuk' => 'Koltuk ferdi kaza sigortası bitiş', 'muayene' => 'Araç muayene bitiş (ruhsat)',
    'ehliyet' => 'Ehliyet geçerlilik', 'src' => 'SRC belgesi geçerlilik', 'd2' => 'D2 yetki belgesi geçerlilik', 'psiko' => 'Psikoteknik geçerlilik');
}
// Uyarilar: [[etiket, tarih, 'gecti'|'yakin', gun], ...] (30 gun icinde bitecek ya da bitmis)
function apa_uyarilar($r, $bugun = null) {
  $o = array(); $b = $bugun === null ? strtotime(date('Y-m-d')) : strtotime($bugun);
  foreach (apa_gecerlilikSema($r['tip'] ?? '') as $k => $et) {
    $t = (string)($r['gecerlilik'][$k] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $t)) continue;
    $g = (int)round((strtotime($t) - $b) / 86400);
    if ($g < 0) $o[] = array($et, $t, 'gecti', $g); elseif ($g <= 30) $o[] = array($et, $t, 'yakin', $g);
  }
  return $o;
}
// ZIP (sunucuda PHP zip eklentisi olmayabilir: kendi akis yazicimiz; dosyalar sirayla okunur, dogrudan cikisa yazilir). $girdiler: [['ad'=>zip ici yol, 'dosya'=>yol | 'icerik'=>metin], ...]
function apa_zipAkit($girdiler, $yaz) {
  $merkez = ''; $n = 0; $ofs = 0; $sik = function_exists('gzdeflate');
  $tm = getdate(); $zs = (($tm['hours'] << 11) | ($tm['minutes'] << 5) | intdiv($tm['seconds'], 2)); $zt = ((($tm['year'] - 1980) << 9) | ($tm['mon'] << 5) | $tm['mday']);
  foreach ($girdiler as $g) {
    $v = isset($g['icerik']) ? (string)$g['icerik'] : @file_get_contents($g['dosya']);
    if ($v === false) continue;
    $boy = strlen($v); $crc = crc32($v); $y = 0; $d = $v;
    if ($sik && $boy > 64 && empty($g['sikistirma_yok'])) { $x = @gzdeflate($v, 6); if ($x !== false && strlen($x) < $boy) { $d = $x; $y = 8; } unset($x); }
    unset($v);
    $ad = ltrim(str_replace('\\', '/', (string)$g['ad']), '/');
    $lh = pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, $y, $zs, $zt, $crc, strlen($d), $boy, strlen($ad), 0) . $ad;
    $yaz($lh); $yaz($d);
    $merkez .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0x0800, $y, $zs, $zt, $crc, strlen($d), $boy, strlen($ad), 0, 0, 0, 0, 0, $ofs) . $ad;
    $ofs += strlen($lh) + strlen($d); $n++; unset($d);
  }
  $yaz($merkez . pack('VvvvvVVv', 0x06054b50, 0, 0, $n, $n, strlen($merkez), $ofs, 0));
  return $n;
}
function apa_panelLink($id = '') { return APA_SITE . '/partner-yonetim.php' . ($id !== '' ? '?b=' . rawurlencode($id) : ''); }
function apa_waMetin($r) { return '🆕 Yeni ' . (APA_TIP[$r['tip']] ?? 'Partner') . ' başvurusu (#' . $r['id'] . ') – Panel: ' . apa_panelLink($r['id']); }
// Form semasi (sunucu dogrulamasi + panel/e-posta etiketleri). tur: t=tek satir, m=cok satir, e=e-posta, tel, u=web, s=secim, n=sayi
const APA_BOLGE = array('merkez' => 'Antalya merkez', 'lara-kundu' => 'Lara-Kundu', 'konyaalti' => 'Konyaaltı', 'belek' => 'Belek', 'side-manavgat' => 'Side-Manavgat',
  'alanya' => 'Alanya', 'kemer' => 'Kemer', 'kas-kalkan' => 'Kaş-Kalkan', 'diger' => 'Diğer');
const APA_AYLIK = array('1-10' => '1–10', '11-50' => '11–50', '51-200' => '51–200', '200+' => '200+');
function apa_sema($tip) {
  if ($tip === 'acenta') return array(
    'firma' => array('Firma unvanı', 1, 't', 120), 'marka' => array('Ticari / marka adı', 0, 't', 120), 'ulke' => array('Ülke', 1, 't', 60),
    'sehir' => array('Şehir', 1, 't', 60), 'belge_no' => array('TÜRSAB belge no / lisans no', 0, 't', 40), 'vergi' => array('Vergi dairesi / vergi no', 0, 't', 80),
    'yetkili' => array('Yetkili ad soyad', 1, 't', 80), 'tel' => array('Telefon / WhatsApp', 1, 'tel', 24), 'eposta' => array('E-posta', 1, 'e', 120),
    'web' => array('Web sitesi', 0, 'u', 160), 'aylik' => array('Aylık tahmini transfer', 0, 's', 8), 'mesaj' => array('Mesaj', 0, 'm', 2000));
  return array(
    'basvuru_tipi' => array('Başvuru tipi', 1, 's', 8), 'ad' => array('Ad soyad', 1, 't', 80), 'firma' => array('Firma unvanı', 0, 't', 120),
    'tel' => array('Telefon / WhatsApp', 1, 'tel', 24), 'eposta' => array('E-posta', 1, 'e', 120), 'sehir' => array('Şehir', 1, 't', 60),
    'arac_sayi' => array('Araç sayısı', 1, 'n', 4), 'deneyim' => array('Deneyim (yıl)', 0, 'n', 3), 'diller' => array('Bildiği diller', 0, 't', 120),
    'mesaj' => array('Mesaj', 0, 'm', 2000));
}
// belge alanlari: ad => [etiket, zorunlu, en az, en cok]; hicbiri zorunlu degil, belgeler onaydan sonra istenir (sahibin istegi 2026-12-29)
function apa_belgeSema($tip) {
  if ($tip === 'acenta') return array('f_belge' => array('TÜRSAB belgesi / acenta lisansı', 0, 0, 1), 'f_vergi' => array('Vergi levhası', 0, 0, 1));
  return array('f_ruhsat' => array('Araç ruhsatı', 0, 0, 1), 'f_ehliyet' => array('Sürücü belgesi (ehliyet)', 0, 0, 1), 'f_src' => array('SRC belgesi', 0, 0, 1),
    'f_sigorta' => array('Zorunlu trafik + koltuk ferdi kaza sigortası', 0, 0, 1), 'f_d2' => array('D2 yetki belgesi', 0, 0, 1),
    'f_psiko' => array('Psikoteknik belgesi (varsa, isteğe bağlı)', 0, 0, 1), 'f_foto' => array('Araç fotoğrafları', 0, 0, 6));
}
const APA_ARAC = array('marka' => 'Marka-model', 'yil' => 'Model yılı', 'koltuk' => 'Koltuk sayısı', 'plaka' => 'Plaka');
function apa_basvuranAd($r) { $a = $r['alanlar'] ?? array(); return $r['tip'] === 'acenta' ? implode(' – ', array_filter(array(trim((string)(($a['firma'] ?? '') !== '' ? $a['firma'] : ($a['marka'] ?? ''))), trim((string)($a['yetkili'] ?? ''))), 'strlen')) : implode(' – ', array_filter(array(trim((string)($a['ad'] ?? '')), trim((string)($a['firma'] ?? ''))), 'strlen')); }
// bos kayit yapisi (sonraki asamalar icin yer tutucular dahil)
function apa_yeniKayit($tip, $dil, $ipOzet) {
  return array(
    'id' => apa_yeniId(), 'tip' => $tip, 'dil' => $dil, 'tarih' => date('Y-m-d H:i:s'), 'zaman' => time(), 'ip' => $ipOzet,
    'alanlar' => array(), 'araclar' => array(), 'bolgeler' => array(), 'dosyalar' => array(),
    'durum' => 'yeni', 'not' => '', 'gecmis' => array(array('t' => date('Y-m-d H:i:s'), 'durum' => 'yeni')),
    'islemler' => array(array('t' => date('Y-m-d H:i:s'), 'islem' => 'Başvuru alındı (site formu)', 'eski' => '', 'yeni' => 'Yeni')),
    'gecerlilik' => array(), // belge gecerlilik tarihleri (panelde girilir): bkz. apa_gecerlilikSema
    'bildirim' => array(),
    // 2./3. asama: onaylanan partnerin hesabi (giris bilgisi, uygulama baglantisi, iskonto/muhasebe baglantisi). Simdilik bos.
    'hesap' => null,
  );
}
