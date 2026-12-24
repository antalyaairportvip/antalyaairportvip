<?php
// Antalya Airport VIP – Sürücü Partner uygulaması için Web Push (dış kütüphane yok; PHP 7.4 + openssl + curl).
// Bildirim İÇERİKSİZ gönderilir (TTL 3600, Urgency high): şifreleme gerekmez; uygulamanın sw'si bildirimi gösterirken
// surucu-api.php?islem=bildirim'den oturumla kısa özet alır (açık iş sayısı / geri alınan işin tarih-saati; misafir verisi YOK).
// VAPID anahtarı (EC P-256) ilk kullanımda üretilir: aav-partner-gizli/vapid.json (0600; depoda yok, özel anahtar hiçbir yere yazılmaz).
// Abonelikler: aav-veri/partner/push/<hid>.json (+ durum.durum: son toplu gönderim zamanı) {hid, dil, cihazlar[{endpoint, p256dh, auth, eklendi, geri[] = cihazın bekleyen olayları}]} (cihaz en çok 5).
// Yalnız izinli push servisleri (SSRF koruması): fcm.googleapis.com, *.push.services.mozilla.com, web.push.apple.com, *.notify.windows.com.
// Yalnız aktif ve onaylı sürücü hesapları bildirim alır; geçersiz hesabın abonelikleri silinir. 404/410 dönen abonelik silinir.
// Gönderim isteği yavaşlatmaz: yanıt tarayıcıya gittikten sonra (shutdown) yapılır; cihaz başına ≤5 sn, istek başına en çok 50 cihaz. Hata havuz işlemini bozmaz.
if (defined('AAV_PARTNER_PUSH')) return;
define('AAV_PARTNER_PUSH', 1);
require_once __DIR__ . '/aav-partner.php';
require_once __DIR__ . '/aav-partner-hesap.php';

const APU_CIHAZ = 5;     // sürücü başına en çok cihaz
const APU_ISTEK = 50;    // bir istekte en çok gönderim
const APU_ARALIK = 20;   // saniye: art arda havuza konan işler için cihaz başına tek bildirim (sonrakiler bekletilir, sonra tek bildirim)
const APU_SUB = 'mailto:info@antalyaairportvip.com';

function apu_test() { return getenv('AAV_PUSH_TEST') === '1'; } // YALNIZ yerel deneme: localhost uç noktasına izin (varsayılan KAPALI)
function apu_b64u($s) { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function apu_b64uCoz($s) { $s = strtr((string)$s, '-_', '+/'); $p = strlen($s) % 4; if ($p) $s .= str_repeat('=', 4 - $p); $r = base64_decode($s, true); return $r === false ? '' : $r; }
function apu_hostOk($url) {
  $u = @parse_url((string)$url); if (!is_array($u) || empty($u['host']) || isset($u['user']) || isset($u['pass'])) return false;
  $h = strtolower($u['host']); $sc = strtolower($u['scheme'] ?? '');
  if (apu_test() && in_array($h, array('127.0.0.1', 'localhost'), true) && in_array($sc, array('http', 'https'), true)) return true;
  if ($sc !== 'https' || isset($u['port'])) return false;
  $son = function ($s) use ($h) { return strlen($h) > strlen($s) && substr($h, -strlen($s)) === $s; };
  return $h === 'fcm.googleapis.com' || $h === 'web.push.apple.com' || $son('.push.services.mozilla.com') || $son('.notify.windows.com');
}

// ------------------------------------------------------------ VAPID
function apu_anahtar() { // doner: array('pem' => özel anahtar PEM, 'pub' => 65 bayt ham açık anahtar) ya da null
  static $A = null; if ($A !== null) return $A ?: null;
  $d = apa_gizliDir(); if ($d === '' || !function_exists('openssl_pkey_new')) { $A = false; return null; }
  $f = $d . '/vapid.json';
  $oku = function () use ($f) { $j = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null; return (is_array($j) && !empty($j['pem']) && !empty($j['pub'])) ? $j : null; };
  $j = $oku();
  if (!$j) {
    $K = apa_kilit($f); $j = $oku();
    if (!$j) {
      $k = @openssl_pkey_new(array('private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1'));
      $pem = ''; $dt = $k ? openssl_pkey_get_details($k) : null;
      if ($k && is_array($dt) && isset($dt['ec']['x'], $dt['ec']['y']) && @openssl_pkey_export($k, $pem) && $pem !== '') {
        $pub = "\x04" . str_pad($dt['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($dt['ec']['y'], 32, "\0", STR_PAD_LEFT);
        $j = array('pem' => $pem, 'pub' => apu_b64u($pub), 'olusturma' => date('c'));
        $tmp = $f . '.' . bin2hex(random_bytes(4)) . '.tmp'; $eski = umask(0077);
        $ok = @file_put_contents($tmp, json_encode($j)) !== false; umask($eski);
        if ($ok) { @chmod($tmp, 0600); $ok = @rename($tmp, $f); } else @unlink($tmp);
        if ($ok) apa_log('push vapid anahtari olusturuldu'); else $j = null;
      }
    }
    apa_kilitBirak($K);
  }
  if (!$j) { $A = false; return null; }
  @chmod($f, 0600);
  $A = array('pem' => (string)$j['pem'], 'pub' => apu_b64uCoz($j['pub']));
  if (strlen($A['pub']) !== 65) { $A = false; return null; }
  return $A;
}
function apu_acik() { $a = apu_anahtar(); return $a ? apu_b64u($a['pub']) : ''; } // uygulamaya verilen açık anahtar (applicationServerKey)
// DER (SEQUENCE{INTEGER r, INTEGER s}) → 64 bayt r|s
function apu_derHam($der) {
  $o = 0; $L = strlen($der);
  if ($L < 8 || ord($der[$o++]) !== 0x30) return '';
  $n = ord($der[$o++]); if ($n & 0x80) $o += $n & 0x7f;
  $p = array();
  for ($i = 0; $i < 2; $i++) {
    if ($o >= $L || ord($der[$o++]) !== 0x02) return '';
    $n = ord($der[$o++]); $v = substr($der, $o, $n); $o += $n;
    $v = ltrim($v, "\0"); if (strlen($v) > 32) return '';
    $p[] = str_pad($v, 32, "\0", STR_PAD_LEFT);
  }
  return $p[0] . $p[1];
}
function apu_jwt($aud, $exp = 0) {
  $a = apu_anahtar(); if (!$a) return '';
  $g = apu_b64u(json_encode(array('typ' => 'JWT', 'alg' => 'ES256'))) . '.' . apu_b64u(json_encode(array('aud' => $aud, 'exp' => $exp ?: time() + 3600, 'sub' => APU_SUB), JSON_UNESCAPED_SLASHES));
  $k = openssl_pkey_get_private($a['pem']); $sig = '';
  if (!$k || !openssl_sign($g, $sig, $k, OPENSSL_ALGO_SHA256)) return '';
  $ham = apu_derHam($sig); return $ham === '' ? '' : $g . '.' . apu_b64u($ham);
}
function apu_yetki($endpoint) { // "vapid t=<jwt>, k=<açık anahtar>" (istek başına kaynak başına bir JWT)
  static $C = array(); $u = parse_url($endpoint); $aud = strtolower($u['scheme']) . '://' . strtolower($u['host']) . (isset($u['port']) ? ':' . $u['port'] : '');
  if (!isset($C[$aud])) { $t = apu_jwt($aud); $C[$aud] = $t === '' ? '' : 'vapid t=' . $t . ', k=' . apu_acik(); }
  return $C[$aud];
}

// ------------------------------------------------------------ abonelikler
function apu_yol($hid) { $d = apa_dir('push'); return ($d !== '' && preg_match('/^[A-Za-z0-9_-]{4,64}$/', (string)$hid)) ? $d . '/' . $hid . '.json' : ''; }
function apu_dosya($hid) { $y = apu_yol($hid); $a = $y !== '' ? av_oku($y) : null; return is_array($a) ? $a + array('hid' => $hid, 'dil' => 'tr', 'cihazlar' => array()) : array('hid' => $hid, 'dil' => 'tr', 'cihazlar' => array()); }
function apu_gecerli($hid) { // aktif + başvurusu onaylı sürücü hesabı
  $h = aph_hesap($hid); if (!$h || ($h['tip'] ?? '') !== 'surucu') return false;
  return function_exists('aph_gecerli') ? aph_gecerli($h) : !empty($h['aktif']);
}
// $s: array(endpoint, p256dh, auth). Doner: '' (tamam) ya da hata kodu
function apu_abone($hid, $s, $dil = 'tr') {
  $e = (string)($s['endpoint'] ?? ''); $p = (string)($s['p256dh'] ?? ''); $a = (string)($s['auth'] ?? '');
  if (strlen($e) > 800 || !apu_hostOk($e)) return 'servis';
  if (strlen(apu_b64uCoz($p)) !== 65 || strlen(apu_b64uCoz($a)) < 16 || strlen($p) > 120 || strlen($a) > 40) return 'anahtar';
  if (!apu_gecerli($hid)) return 'hesap';
  $y = apu_yol($hid); if ($y === '') return 'hata';
  $K = apa_kilit($y); $D = apu_dosya($hid); $L = array();
  foreach ((array)$D['cihazlar'] as $c) if (is_array($c) && ($c['endpoint'] ?? '') !== $e) $L[] = $c;
  $L[] = array('endpoint' => $e, 'p256dh' => $p, 'auth' => $a, 'eklendi' => date('c'), 'geri' => array());
  $D['cihazlar'] = array_slice($L, -APU_CIHAZ); $D['dil'] = $dil === 'en' ? 'en' : 'tr';
  $ok = av_yaz($y, $D); apa_kilitBirak($K);
  if ($ok) apa_log('push abone ' . $hid . ' (cihaz ' . count($D['cihazlar']) . ')');
  return $ok ? '' : 'hata';
}
function apu_sil($hid, $endpoint) {
  $y = apu_yol($hid); if ($y === '' || !is_file($y)) return false;
  $K = apa_kilit($y); $D = apu_dosya($hid); $n = count($D['cihazlar']);
  $D['cihazlar'] = array_values(array_filter((array)$D['cihazlar'], function ($c) use ($endpoint) { return is_array($c) && ($c['endpoint'] ?? '') !== (string)$endpoint; }));
  $ok = count($D['cihazlar']) === $n || av_yaz($y, $D); apa_kilitBirak($K);
  return $ok && count($D['cihazlar']) < $n;
}
function apu_cihazSayi($hid) { return count(apu_dosya($hid)['cihazlar']); }
function apu_dilYaz($hid, $dil) { $y = apu_yol($hid); if ($y === '' || !is_file($y)) return; $K = apa_kilit($y); $D = apu_dosya($hid); $d = $dil === 'en' ? 'en' : 'tr'; if ($D['dil'] !== $d) { $D['dil'] = $d; av_yaz($y, $D); } apa_kilitBirak($K); }
// Bildirimi alacak tüm cihazlar: [[hid, cihaz], ...]. Geçersiz hesapların abonelik dosyası silinir.
function apu_hedefler($hidler = null, $havuz = false) {
  $d = apa_dir('push'); $o = array(); if ($d === '') return $o;
  foreach ((array)glob($d . '/*.json') as $f) {
    $hid = basename($f, '.json'); if ($hidler !== null && !in_array($hid, $hidler, true)) continue;
    if (!apu_gecerli($hid)) { @unlink($f); @unlink($f . '.bak'); apa_log('push abonelik silindi (hesap gecersiz) ' . $hid); continue; }
    if ($havuz && function_exists('ahv_surucu')) { $sr = ahv_surucu($hid); if (!$sr || !empty($sr['engel'])) continue; }
    if ($havuz && function_exists('aph_sozlesmeGerekli') && aph_sozlesmeGerekli($hid)) continue;
    foreach ((array)(apu_dosya($hid)['cihazlar']) as $c) if (is_array($c) && apu_hostOk($c['endpoint'] ?? '')) $o[] = array($hid, $c);
  }
  return $o;
}
function apu_cihazToplam() { return count(apu_hedefler(null, true)); } // havuz bildirimi alacak cihaz

// ------------------------------------------------------------ gönderim
// $H: [[hid, cihaz], ...]. Doner: array(ok, hata, silinen). Paralel (curl_multi), cihaz başına ≤5 sn.
function apu_gonder($H, $neden) {
  $t0 = microtime(true); $ok = 0; $ht = 0; $sil = 0; $H = array_slice(array_values($H), 0, APU_ISTEK);
  if (!$H || !function_exists('curl_multi_init') || !apu_anahtar()) { if ($H) apa_log('push ' . $neden . ': gonderilemedi (curl/openssl yok)'); return array(0, count($H), 0); }
  $m = curl_multi_init(); $C = array();
  foreach ($H as $i => $x) {
    $e = (string)$x[1]['endpoint']; $y = apu_yetki($e); if ($y === '') { $ht++; continue; }
    $c = curl_init($e);
    curl_setopt_array($c, array(CURLOPT_POST => true, CURLOPT_POSTFIELDS => '', CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => false, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 5,
      CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => apu_test() ? (CURLPROTO_HTTPS | CURLPROTO_HTTP) : CURLPROTO_HTTPS, CURLOPT_USERAGENT => 'AntalyaAirportVIP-Push',
      CURLOPT_HTTPHEADER => array('Authorization: ' . $y, 'TTL: 3600', 'Urgency: high', 'Content-Length: 0', 'Content-Type: application/octet-stream')));
    curl_multi_add_handle($m, $c); $C[$i] = $c;
  }
  do { $s = curl_multi_exec($m, $calisan); if ($calisan) curl_multi_select($m, 0.5); } while ($calisan && $s === CURLM_OK && microtime(true) - $t0 < 8);
  $silinecek = array();
  foreach ($C as $i => $c) {
    $kod = (int)curl_getinfo($c, CURLINFO_HTTP_CODE);
    if ($kod >= 200 && $kod < 300) $ok++; else { $ht++; if ($kod === 404 || $kod === 410) $silinecek[] = $H[$i]; }
    curl_multi_remove_handle($m, $c); curl_close($c);
  }
  curl_multi_close($m);
  foreach ($silinecek as $x) if (apu_sil($x[0], $x[1]['endpoint'])) $sil++;
  apa_log('push ' . $neden . ': cihaz ' . count($H) . ', ok ' . $ok . ', hata ' . $ht . ', silinen ' . $sil . ', ' . (int)round((microtime(true) - $t0) * 1000) . ' ms');
  return array($ok, $ht, $sil);
}
// Yanıt tarayıcıya gittikten sonra çalıştır (panel/uygulama beklemez)
function apu_sonra($fn) {
  static $L = null;
  if ($L === null) { $L = array(); register_shutdown_function(function () use (&$L) {
    if (!$L) return;
    if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request(); elseif (function_exists('litespeed_finish_request')) @litespeed_finish_request();
    @ignore_user_abort(true); @set_time_limit(60);
    foreach ($L as $f) { try { $f(); } catch (\Throwable $e) { apa_log('push hata ' . substr($e->getMessage(), 0, 80)); } }
  }); }
  $L[] = $fn;
}
function apu_aralik() { $e = getenv('AAV_PUSH_ARALIK'); return (apu_test() && is_string($e) && ctype_digit($e)) ? (int)$e : APU_ARALIK; }
function apu_erken() { return function_exists('fastcgi_finish_request') || function_exists('litespeed_finish_request'); } // yanıt önce kapatılabiliyor mu
// Havuza yeni iş kondu: tüm sürücü cihazlarına tek bildirim. Son gönderimden APU_ARALIK sn geçmediyse bekletilir:
// yanıtı erken kapatabilen sunucuda bir istek kalan süre kadar bekleyip toplu gönderir (aynı anda yalnız bir bekleyen); yoksa sonraki panel/uygulama isteği (apu_bekleyen) gönderir.
function apu_havuzBildir() {
  $d = apa_dir('push'); if ($d === '') return;
  $f = $d . '/durum.durum'; $K = apa_kilit($f); $S = av_oku($f); if (!is_array($S)) $S = array();
  $S += array('son' => 0, 'bekleyen' => 0, 'planli' => 0);
  $kalan = apu_aralik() - (time() - (int)$S['son']); $planla = false;
  if ($kalan <= 0) { $S['son'] = time(); $S['bekleyen'] = 0; }
  else { $S['bekleyen'] = 1; if (apu_erken() && time() - (int)$S['planli'] > apu_aralik() + 30) { $S['planli'] = time(); $planla = true; } }
  av_yaz($f, $S); apa_kilitBirak($K);
  if ($kalan <= 0) apu_sonra(function () { apu_gonder(apu_hedefler(null, true), 'havuz'); });
  elseif ($planla) apu_sonra(function () use ($kalan) { sleep(min($kalan, APU_ARALIK) + 1); apu_bekleyen(true); });
}
function apu_bekleyen($simdi = false) { // bekletilen havuz bildirimi varsa ve aralık geçtiyse gönder (panel ve uygulama isteklerinde de çağrılır)
  $d = apa_dir('push'); if ($d === '' || !is_file($d . '/durum.durum')) return;
  $f = $d . '/durum.durum'; $S = av_oku($f); if (!is_array($S) || empty($S['bekleyen']) || time() - (int)$S['son'] < apu_aralik()) return;
  $K = apa_kilit($f); $S = av_oku($f);
  $gonder = is_array($S) && !empty($S['bekleyen']) && time() - (int)$S['son'] >= apu_aralik();
  if ($gonder) { $S['son'] = time(); $S['bekleyen'] = 0; $S['planli'] = 0; av_yaz($f, $S); }
  apa_kilitBirak($K);
  if (!$gonder) return;
  if ($simdi) apu_gonder(apu_hedefler(null, true), 'havuz (toplu)'); else apu_sonra(function () { apu_gonder(apu_hedefler(null, true), 'havuz (toplu)'); });
}
function apu_cihazKod($endpoint) { return substr(hash('sha256', (string)$endpoint), 0, 16); } // sw'nin özette kendini tanıtması için (uç nokta adresi gönderilmez)
// Sürücüye özel olay (geri alındı / yaklaşan iş / belge bitiyor): o sürücünün her cihazına kuyruğa yazılır, sonra yalnız o cihazlara bildirim.
// $o: array('tur' => 'geri'|'yaklasan'|'belge', + kısa alanlar; misafir verisi YOK). $hemen: aynı istekte gönder (zamanlayıcı); yoksa yanıttan sonra.
function apu_olay($hid, $o, $hemen = false) {
  $y = apu_yol($hid); if ($y === '' || !is_file($y)) return false;
  $K = apa_kilit($y); $D = apu_dosya($hid); $o = array('t' => time()) + (array)$o;
  foreach ((array)$D['cihazlar'] as $i => $c) if (is_array($c)) $D['cihazlar'][$i]['geri'] = array_slice(array_merge((array)($c['geri'] ?? array()), array($o)), -5);
  $ok = $D['cihazlar'] && av_yaz($y, $D); apa_kilitBirak($K);
  if (!$ok) return false;
  $neden = 'olay ' . preg_replace('/[^a-z]/', '', (string)($o['tur'] ?? ''));
  if ($hemen) apu_gonder(apu_hedefler(array($hid)), $neden); else apu_sonra(function () use ($hid, $neden) { apu_gonder(apu_hedefler(array($hid)), $neden); });
  return true;
}
// Sahip, sürücünün aldığı işi geri aldı: yalnız o sürücünün cihazlarına (tarih + saat)
function apu_geriBildir($hid, $tarih, $saat) { return apu_olay($hid, array('tur' => 'geri', 'tarih' => (string)$tarih, 'saat' => (string)$saat)); }
// sw'nin bildirim özeti: bu cihazın son 2 saatteki olayları (cihaz başına bir kez verilir). Doner: array(dil, olaylar[])
function apu_ozet($hid, $kod = '') {
  $y = apu_yol($hid); if ($y === '' || !is_file($y)) return array('tr', array());
  $K = apa_kilit($y); $D = apu_dosya($hid); $G = array(); $yaz = false;
  foreach ((array)$D['cihazlar'] as $i => $c) {
    if (!is_array($c) || empty($c['geri']) || !is_string($kod) || $kod === '' || !hash_equals(apu_cihazKod($c['endpoint'] ?? ''), $kod)) continue;
    foreach ((array)$c['geri'] as $g) if (is_array($g) && (int)($g['t'] ?? 0) > time() - 7200) { unset($g['t']); if (!isset($g['tur'])) $g['tur'] = 'geri'; $G[] = $g; }
    $D['cihazlar'][$i]['geri'] = array(); $yaz = true;
  }
  if ($yaz) av_yaz($y, $D);
  apa_kilitBirak($K);
  return array($D['dil'], $G);
}
