<?php
// Antalya Airport VIP – "İşler" uygulaması (isler.php) ve zamanlayıcısı (isler-zamanli.php) için ortak işlevler. Tek başına çalıştırılmaz.
// Rezervasyon kayıtlarını okur (av_tumu). Kayda yalnız üç işlem yazar (sahibin isteği 2026-12-29 ve 31): ais_surucuAta (sürücü/plaka), ais_tamamla (iş tamamlandı) ve ais_mesajGitti (Onay/Tur mesajı gönderildi).
// Üçü de yalnız isler.php'den, sahibin girişiyle çalışır; zamanlayıcı kayda hiç yazmaz.
// Veri: aav-veri/isler/cihaz/<kod>.json (giriş yapılan telefon: oturum özeti, bildirim aboneliği, bekleyen bildirimler) ve
//       aav-veri/isler/zaman.durum (görülen rezervasyonlar + gönderilen hatırlatmalar). Çerezin kendisi saklanmaz, yalnız SHA-256 özeti.
// Bildirim: içeriksiz Web Push (VAPID anahtarı ve gönderim yetkisi aav-partner-push.php ile ortak); metni telefon oturumla isler.php'den alır.
// Bildirim metninde misafir adı/telefonu OLMAZ (kilitli ekranda görünebilir). Bu dosyada şifre/kişisel veri YOKTUR.
if (defined('AAV_ISLER')) return;
define('AAV_ISLER', 1);
require_once __DIR__ . '/aav-partner-push.php';
if (is_file(__DIR__ . '/aav-hazir.php')) require_once __DIR__ . '/aav-hazir.php'; // sürücünün "Araç hazır" işareti (2027-01-01)
date_default_timezone_set('Europe/Istanbul');

const AIS_CEREZ = 'aavisler';
const AIS_OMUR = 2592000;       // 30 gün (her kullanımda uzar)
const AIS_CIHAZ_EN_COK = 10;
const AIS_SABAH = 8;            // sabah özeti saati (08:00–10:59 arası bir kez)
const AIS_HATIRLAT = 7200;      // işe 2 saat kala
const AIS_SURUCUSUZ = 10800;    // işe 3 saat kala sürücü yoksa
const AIS_BEKLET = 15;          // sn: yeni kaydın dönüş ayağı da yazılsın diye

function ais_simdi() { $e = getenv('AAV_ZAMAN'); return (apu_test() && is_string($e) && ctype_digit($e)) ? (int)$e : time(); }
function ais_dir($alt = '') { return av_alt($alt === '' ? 'isler' : 'isler/' . $alt); }

// ------------------------------------------------------------ iş kayıtları
function ais_saat($r) { foreach (array('saat', 'ucus_saat') as $k) if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)($r[$k] ?? ''))) return (string)$r[$k]; return ''; }
function ais_zaman($r) { $s = ais_saat($r); $t = strtotime((string)($r['tarih'] ?? '') . ' ' . ($s === '' ? '23:59' : $s) . ':00'); return $t ?: 0; }
function ais_acenta($r) { $p = (isset($r['partner']) && is_array($r['partner'])) ? $r['partner'] : array(); $a = $p['acenta_ad'] ?? ''; return is_string($a) ? $a : ''; }
function ais_surucusuz($r) { return trim((string)($r['surucu_ad'] ?? '')) === '' && !in_array($r['durum'] ?? '', array('iptal', 'tamam', 'alindi'), true); }
function ais_yaklasan($T = null) { // bugün ve sonrası, iptaller hariç, saat sırasıyla ($T: elde varsa av_tumu sonucu, dosyalar yeniden okunmasın)
  $b = date('Y-m-d', ais_simdi()); $o = array();
  foreach ($T ?? av_tumu() as $r) if (is_array($r) && (string)($r['tarih'] ?? '') >= $b && ($r['durum'] ?? '') !== 'iptal') $o[] = $r;
  usort($o, function ($x, $y) { return (ais_zaman($x) <=> ais_zaman($y)) ?: strcmp((string)($x['ref'] ?? ''), (string)($y['ref'] ?? '')); });
  return $o;
}
const AIS_ACIK_GUN = 7; // geçmiş günlerde tamamlanmamış işler bu kadar gün geriye gösterilir
const AIS_GECMIS_GUN = 10; // "Geçmiş" listesi son 10 günü gösterir (sahibin isteği 2026-12-31)
function ais_gecmis($T = null) { // bugünden önceki son günlerin işleri, iptaller hariç, en yenisi üstte
  $b = date('Y-m-d', ais_simdi()); $e = date('Y-m-d', strtotime($b . ' -' . AIS_GECMIS_GUN . ' day')); $o = array();
  foreach ($T ?? av_tumu() as $r) if (is_array($r) && (string)($r['tarih'] ?? '') >= $e && (string)$r['tarih'] < $b && ($r['durum'] ?? '') !== 'iptal') $o[] = $r;
  usort($o, function ($x, $y) { return ais_zaman($y) <=> ais_zaman($x); });
  return $o;
}
function ais_kapanmamis($G = null) { // son günlerden "tamamlandı" yapılmamış işler (sürücü unuttuysa), en yenisi üstte ($G: ais_gecmis sonucu)
  $e = date('Y-m-d', strtotime(date('Y-m-d', ais_simdi()) . ' -' . AIS_ACIK_GUN . ' day'));
  return array_values(array_filter($G ?? ais_gecmis(), function ($r) use ($e) { return (string)$r['tarih'] >= $e && ($r['durum'] ?? '') !== 'tamam'; }));
}
function ais_ekler($r) { // misafirin ekstraları, sürücü linkindekiyle aynı alan ("Bebek koltuğu × 1"); o alan hiç yoksa formun kalemlerinden
  $L = array_key_exists('ek', $r) ? (array)$r['ek'] : array_map(function ($e) { return is_array($e) && ($e['ad'] ?? '') !== '' ? $e['ad'] . ' × ' . (int)($e['adet'] ?? 1) : ''; }, (array)($r['ek_detay'] ?? array()));
  return array_values(array_filter(array_map(function ($e) { return is_scalar($e) ? trim((string)$e) : ''; }, $L), 'strlen'));
}
function ais_havuzda($r) { return isset($r['partner']) && is_array($r['partner']) && ($r['partner']['havuz'] ?? '') === 'alindi'; } // sürücü partnerin havuzdan aldığı iş
function ais_bitebilir($r) { return !in_array($r['durum'] ?? '', array('tamam', 'iptal'), true) && (string)($r['tarih'] ?? '9') <= date('Y-m-d', ais_simdi()); } // ileri tarihli iş yanlışlıkla kapanmasın

// ------------------------------------------------------------ sahibin işlemleri (kilit altında oku-değiştir-yaz). Döner: '' = tamam, yoksa hata metni
function ais_kayitDegistir($k, $fn) {
  $y = av_tokenOk($k) ? av_trYol($k) : ''; if ($y === '' || !is_file($y)) return 'Kayıt bulunamadı. Listeyi yenileyin.';
  $K = @fopen($y . '.lock', 'c'); if ($K) @flock($K, LOCK_EX);
  $r = av_transfer($k); $h = $r ? '' : 'Kayıt bulunamadı. Listeyi yenileyin.';
  if ($r) { $h = $fn($r); if ($h === '') { $r['guncelleme'] = date('c'); if (!av_kaydet($r)) $h = 'Kaydedilemedi, tekrar deneyin.'; } }
  if ($K) { @flock($K, LOCK_UN); @fclose($K); }
  return $h;
}
// Yönetimdeki hızlı atamayla (yonetim.php "hizli") aynı alanlar ve aynı durum kuralı. $sid = rehberdeki sürücü; boşsa $ad elle yazılan ad; ikisi de boşsa sürücü kaldırılır.
function ais_surucuAta($k, $sid, $ad, $plaka) {
  $sur = av_suruculer(); $s = $sid !== '' && isset($sur[$sid]) ? $sur[$sid] : null; $pl = av_upper($plaka);
  if ($sid !== '' && !$s) return 'Bu sürücü artık kayıtlı değil. Listeyi yenileyin.';
  return ais_kayitDegistir($k, function (&$r) use ($sur, $sid, $s, $ad, $pl) {
    if (in_array($r['durum'] ?? '', array('tamam', 'iptal'), true)) return 'Bu iş tamamlanmış ya da iptal edilmiş; sürücü değiştirilemez.';
    if (ais_havuzda($r)) return 'Bu işi havuzdan bir sürücü partner aldı. Değiştirmek için Partner Yönetim › Havuz bölümünden geri alın.';
    $r['surucu_id'] = $s ? $sid : ''; $r['surucu_ad'] = $s ? (string)$s['ad'] : $ad; $r['surucu_tel'] = $s ? (string)($s['tel'] ?? '') : '';
    $eski = (string)($r['plaka'] ?? '');
    if ($pl !== $eski) {
      $tip = $eski === '' ? (string)($r['arac_tipi'] ?? '') : ''; // plaka değişti: önceki aracın tipi kalmasın
      if ($pl !== '') foreach ($sur as $x) if (av_plakaN($x['plaka'] ?? '') === av_plakaN($pl) && ($x['arac'] ?? '') !== '') { $tip = (string)$x['arac']; break; }
      $r['plaka'] = $pl; $r['arac_tipi'] = $tip;
    }
    if (in_array($r['durum'] ?? '', array('bekliyor', 'atandi'), true)) $r['durum'] = $r['surucu_ad'] !== '' ? 'atandi' : 'bekliyor';
    return '';
  });
}
// Sürücü düğmelere basmayı unuttuysa: "Misafir alındı", "Ödeme alındı" ve "Misafir bırakıldı" tek seferde. Sürücü ödeme için bir şey seçtiyse (ör. "Ödeme yok") o korunur.
function ais_tamamla($k) {
  return ais_kayitDegistir($k, function (&$r) {
    if (($r['durum'] ?? '') === 'tamam') return 'Bu iş zaten tamamlanmış.';
    if (!ais_bitebilir($r)) return ($r['durum'] ?? '') === 'iptal' ? 'Bu iş iptal edilmiş.' : 'Bu işin günü henüz gelmedi.';
    $z = date('c'); if (empty($r['alindi_zaman'])) $r['alindi_zaman'] = $z;
    if (in_array($r['odeme'] ?? 'arac', array('arac', ''), true) && empty($r['surucu_odeme'])) { $r['surucu_odeme'] = 'alindi'; $r['surucu_odeme_zaman'] = $z; }
    if (($r['odeme_durum'] ?? '') === 'noshow') { $r['odeme_durum'] = 'bekliyor'; unset($r['noshow_zaman'], $r['partner']['noshow']); } // yönetim yeniden açtıysa eski no-show silinir
    if (($r['surucu_odeme'] ?? '') === 'alindi') $r['odeme_durum'] = 'tamam'; // yönetim listesindeki "Ödeme durumu" kutusu da değişsin
    $r['durum'] = 'tamam'; $r['tamam_zaman'] = $z; $r['islem_kaynak'] = 'vip';
    if (function_exists('av_kurSabit')) $r = av_kurSabit($r); // tutar ile hakediş farklı para birimindeyse günün kuru kayda yazılır
    return '';
  });
}
// Onay ya da Tur mesajı WhatsApp'ta açıldı: yönetim panelindeki düğmeyle aynı işaret (orada da ✔ görünür; Onay, yeni rezervasyonu okundu yapar)
function ais_mesajGitti($k, $tur) {
  $a = $tur . '_zaman'; $r = av_tokenOk($k) ? av_transfer($k) : null; if ($r && !empty($r[$a])) return '';
  return ais_kayitDegistir($k, function (&$r) use ($a, $tur) { if (empty($r[$a])) $r[$a] = date('c'); if ($tur === 'onay') $r['okundu'] = true; return ''; });
}
function ais_posta($r) { return $r && function_exists('aop_var') && aop_var($r) && ($r['durum'] ?? '') !== 'iptal' ? aop_gorunum($r) : null; } // "E-posta" düğmesinin yazısı ve durumu (aav-onay-posta.php)
function ais_ozet($r) { // uygulamaya giden alanlar
  $tel = preg_replace('/[^\d+]/', '', (string)($r['tel'] ?? '')); $st = preg_replace('/[^\d+]/', '', (string)($r['surucu_tel'] ?? ''));
  $tel2 = preg_replace('/[^\d+]/', '', (string)($r['tel2'] ?? '')); // misafirin ikinci irtibat numarasi (panel-tel2)
  $para = '';
  if (($r['odeme'] ?? '') === 'arac' && ($r['tahsil'] ?? '') !== '') { $g = av_tahsilGoster($r); if (($g['tutar'] ?? '') !== '') $para = av_paraYaz($g['tutar'], $g['pb']); }
  return array(
    'k' => (string)$r['token'], 'ref' => (string)($r['ref'] ?? ''), 'ayak' => (int)($r['ayak_toplam'] ?? 1) > 1 ? (int)$r['ayak'] . '/' . (int)$r['ayak_toplam'] : '',
    'tarih' => (string)$r['tarih'], 'saat' => ais_saat($r), 'ucusla' => (string)($r['saat'] ?? '') === '' && ais_saat($r) !== '',
    'nereden' => (string)($r['nereden'] ?? ''), 'nereye' => (string)($r['nereye'] ?? ''), 'misafir' => (string)($r['misafir'] ?? ''), 'kisi' => (int)($r['kisi'] ?? 0),
    'tel' => $tel, 'wa' => $tel !== '' ? (string)av_telWa($tel) : (preg_match('/^[a-z0-9._]{3,35}$/D', (string)($r['wa_ad'] ?? '')) ? (string)$r['wa_ad'] : ''), 'tel2' => $tel2, 'wa2' => $tel2 !== '' ? (string)av_telWa($tel2) : '', 'arac' => (string)(AV_ARAC[$r['arac_turu'] ?? ''] ?? ''),
    'ucus' => (string)($r['ucus_no'] ?? ''), 'ucus_saat' => (string)($r['ucus_saat'] ?? ''), 'surucu' => (string)($r['surucu_ad'] ?? ''), 'surucu_tel' => $st,
    'plaka' => (string)($r['plaka'] ?? ''), 'tahsil' => $para, 'ilk' => ($r['odeme'] ?? '') === 'ilk', 'not' => (string)($r['not'] ?? ''), 'ek' => ais_ekler($r), 'onay' => !empty($r['onay_zaman']), 'tur' => !empty($r['tur_zaman']), 'konum' => (string)($r['konum_notu'] ?? ''), 'acenta' => ais_acenta($r),
    'durum' => (string)($r['durum'] ?? ''), 'yeni' => array_key_exists('okundu', $r) && $r['okundu'] === false, 'surucusuz' => ais_surucusuz($r),
    'sid' => (string)($r['surucu_id'] ?? ''), 'havuz' => ais_havuzda($r), 'sodeme' => (string)($r['surucu_odeme'] ?? ''), 'bitir' => ais_bitebilir($r), 'noshow' => ($r['durum'] ?? '') === 'tamam' && ($r['odeme_durum'] ?? '') === 'noshow',
    'posta' => ais_posta($r), 'hazir' => function_exists('ahz_saat') && ahz_bekler($r) ? ahz_saat($r) : '');
}

// ------------------------------------------------------------ giriş yapılan telefonlar
function ais_kod($t) { return hash('sha256', 'isler|' . $t); }
function ais_sifreIzi() { return defined('AV_HASH') ? substr(hash('sha256', 'isler|' . json_encode(constant('AV_HASH'))), 0, 32) : ''; } // panel şifresi değişince tüm telefonlar çıkar
function ais_yol($kod) { $d = ais_dir('cihaz'); return ($d !== '' && is_string($kod) && preg_match('/^[a-f0-9]{64}$/', $kod)) ? $d . '/' . $kod . '.json' : ''; }
function ais_gecerli($c) { return is_array($c) && (int)($c['son'] ?? 0) > time() - AIS_OMUR && hash_equals(ais_sifreIzi(), (string)($c['sifre'] ?? '')); }
function ais_cihaz($kod) { $y = ais_yol($kod); $c = ($y !== '' && is_file($y)) ? av_oku($y) : null; return ais_gecerli($c) ? $c : null; }
function ais_sil($kod) { $y = ais_yol($kod); if ($y === '') return; $K = apa_kilit($y); @unlink($y); @unlink($y . '.bak'); apa_kilitBirak($K); @unlink($y . '.kilit'); }
function ais_cihazlar() { // kod => cihaz (süresi dolan ve geçersizler silinir)
  $d = ais_dir('cihaz'); $o = array(); if ($d === '') return $o;
  foreach ((array)glob($d . '/*.json') as $f) {
    $kod = basename($f, '.json'); $c = av_oku($f); if (!is_array($c)) continue;
    if (!ais_gecerli($c)) { ais_sil($kod); continue; }
    $o[$kod] = $c;
  }
  uasort($o, function ($a, $b) { return (int)$b['son'] <=> (int)$a['son']; });
  return $o;
}
// Kilit altında oku-değiştir-yaz. Kayıt silinmişse yeniden OLUŞTURMAZ (kapatılan telefon geri gelmesin).
function ais_degistir($kod, $fn) {
  $y = ais_yol($kod); if ($y === '' || !is_file($y)) return false;
  $K = apa_kilit($y); $c = is_file($y) ? av_oku($y) : null; $ok = false;
  if (is_array($c)) { $c = $fn($c); $ok = av_yaz($y, $c); }
  apa_kilitBirak($K); return $ok;
}
function ais_cihazAd($ua) {
  $ua = (string)$ua;
  if (strpos($ua, 'iPhone') !== false) return 'iPhone'; if (strpos($ua, 'iPad') !== false) return 'iPad';
  if (strpos($ua, 'Android') !== false) return strpos($ua, 'Mobile') !== false ? 'Android telefon' : 'Android tablet';
  return strpos($ua, 'Macintosh') !== false ? 'iPad / Mac' : 'Bilgisayar';
}
function ais_ekle($ua) { // yeni giriş; döner: çerez değeri ya da ''
  $t = bin2hex(random_bytes(32)); $y = ais_yol(ais_kod($t)); if ($y === '') return '';
  $L = array_keys(ais_cihazlar()); foreach (array_slice($L, AIS_CIHAZ_EN_COK - 1) as $k) ais_sil($k);
  return av_yaz($y, array('ad' => ais_cihazAd($ua), 'giris' => time(), 'son' => time(), 'sifre' => ais_sifreIzi(), 'push' => null, 'olay' => array(), 'gonder' => 0)) ? $t : '';
}

// ------------------------------------------------------------ bildirim
// apu_hostOk + Chrome'un Google alan adındaki diğer push adresleri (yalnız https, bağlantı noktası/kullanıcı adı yok)
function ais_hostOk($e) {
  if (apu_hostOk($e)) return true;
  $u = @parse_url((string)$e); if (!is_array($u) || strtolower($u['scheme'] ?? '') !== 'https' || isset($u['port']) || isset($u['user']) || isset($u['pass'])) return false;
  return preg_match('/^[a-z0-9-]+\.(google\.com|googleapis\.com|push\.apple\.com)$/', strtolower($u['host'] ?? '')) === 1;
}
function ais_abone($kod, $endpoint) {
  if (!is_string($endpoint) || strlen($endpoint) > 800 || !ais_hostOk($endpoint)) return false;
  foreach (ais_cihazlar() as $k => $c) if ($k !== $kod && ($c['push'] ?? '') === $endpoint) ais_degistir($k, function ($c) { $c['push'] = null; return $c; }); // aynı telefon yeniden giriş yaptıysa çift bildirim olmasın
  $once = ais_cihaz($kod); $ok = ais_degistir($kod, function ($c) use ($endpoint) { $c['push'] = $endpoint; return $c; });
  if ($ok && $once && empty($once['push'])) ais_kuyruk(ais_kacan(), $kod); // bildirim kapalıyken gelen rezervasyonlar kaybolmasın
  return $ok;
}
// Telefonda gösterildiği onaylanan bildirimler (id => zaman). Oturumdan ayrı durur: yeniden girişte aynı bildirim tekrarlanmasın.
function ais_gosterilen() { $d = ais_dir(); $a = $d !== '' && is_file($d . '/gosterilen.durum') ? av_oku($d . '/gosterilen.durum') : null; return is_array($a) ? $a : array(); }
function ais_gosterildi($id) {
  $d = ais_dir(); if ($d === '' || !$id) return; $y = $d . '/gosterilen.durum'; $K = apa_kilit($y); $a = ais_gosterilen(); $s = ais_simdi();
  foreach ($id as $i) if (preg_match('/^[a-f0-9]{16}$/', $i) && !isset($a[$i])) $a[$i] = $s;
  av_yaz($y, array_filter($a, function ($t) use ($s) { return (int)$t > $s - 4 * 86400; })); apa_kilitBirak($K);
}
function ais_durum() { $y = ais_zamanYol(); $a = $y !== '' && is_file($y) ? av_oku($y) : null; return is_array($a) ? $a : array(); }
function ais_kacan() { // son 24 saatte algılanan, hiçbir telefonda gösterilmemiş yeni rezervasyon bildirimleri
  $g = ais_gosterilen(); $s = ais_simdi();
  return array_values(array_filter((array)(ais_durum()['kayit'] ?? array()), function ($o) use ($g, $s) { return is_array($o) && (int)($o['bitis'] ?? 0) > $s && !isset($g[$o['id'] ?? '']); }));
}
function ais_kayitlar() { // Ayarlar'daki "Son rezervasyon bildirimleri"
  $g = ais_gosterilen(); $o = array(); $acik = false; foreach (ais_cihazlar() as $c) if (!empty($c['push'])) $acik = true;
  foreach (array_reverse((array)(ais_durum()['kayit'] ?? array())) as $k) $o[] = array('saat' => date('d.m H:i', (int)$k['z']), 'metin' => (string)$k['govde'], 'ok' => isset($g[$k['id']]),
    'durum' => isset($g[$k['id']]) ? 'Telefonda gösterildi ' . date('H:i', (int)$g[$k['id']]) : ($acik ? 'Telefonda gösterilmedi' : 'Bekliyor: bildirimi açık telefon yok'));
  return $o;
}
function ais_olaylar($c) { $s = ais_simdi(); return array_values(array_filter((array)($c['olay'] ?? array()), function ($o) use ($s) { return is_array($o) && (int)($o['bitis'] ?? 0) > $s; })); }
function ais_olay($id, $baslik, $govde, $bitis) { return array('id' => substr(hash('sha256', $id), 0, 16), 'baslik' => $baslik, 'govde' => $govde, 'bitis' => (int)$bitis); }
// Olayları bildirimi açık telefonların sırasına koyar
function ais_kuyruk($L, $yalniz = null) {
  if (!$L) return;
  foreach (ais_cihazlar() as $kod => $c) {
    if (empty($c['push']) || ($yalniz !== null && $kod !== $yalniz)) continue;
    ais_degistir($kod, function ($c) use ($L) { $c['olay'] = array_slice(array_values(array_column(array_merge(ais_olaylar($c), $L), null, 'id')), -20); $c['gonder'] = 1; return $c; });
  }
}
// Sırada bildirimi olan telefonlara tek içeriksiz push. Ulaşmazsa işaret kalır, sonraki dakikada yeniden denenir. Döner: array(ok, hata)
function ais_gonder($yalniz = null) {
  $H = array(); $ok = 0; $ht = 0;
  foreach (ais_cihazlar() as $kod => $c) {
    if (empty($c['gonder']) || empty($c['push']) || ($yalniz !== null && $kod !== $yalniz)) continue;
    if (!ais_olaylar($c)) { ais_degistir($kod, function ($c) { $c['gonder'] = 0; $c['olay'] = array(); return $c; }); continue; }
    if (ais_hostOk($c['push'])) $H[$kod] = $c['push'];
  }
  if (!$H || !function_exists('curl_multi_init')) return array(0, count($H));
  $m = curl_multi_init(); $C = array(); $t0 = microtime(true);
  foreach ($H as $kod => $e) {
    $yetki = apu_yetki($e); if ($yetki === '') { $ht++; continue; }
    $h = curl_init($e);
    curl_setopt_array($h, array(CURLOPT_POST => true, CURLOPT_POSTFIELDS => '', CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 8, CURLOPT_FOLLOWLOCATION => false,
      CURLOPT_PROTOCOLS => apu_test() ? (CURLPROTO_HTTPS | CURLPROTO_HTTP) : CURLPROTO_HTTPS, CURLOPT_USERAGENT => 'AntalyaAirportVIP-Push',
      CURLOPT_HTTPHEADER => array('Authorization: ' . $yetki, 'TTL: 43200', 'Urgency: high', 'Content-Length: 0', 'Content-Type: application/octet-stream')));
    // işaret gönderimden ÖNCE kalkar: bu arada sıraya giren yeni olay kendi işaretini koyar
    ais_degistir($kod, function ($c) { $c['gonder'] = 0; return $c; });
    curl_multi_add_handle($m, $h); $C[$kod] = $h;
  }
  do { $s = curl_multi_exec($m, $calisan); if ($calisan) curl_multi_select($m, 0.5); } while ($calisan && $s === CURLM_OK && microtime(true) - $t0 < 12);
  foreach ($C as $kod => $h) {
    $k = (int)curl_getinfo($h, CURLINFO_HTTP_CODE); $e = $H[$kod];
    if ($k >= 200 && $k < 300) $ok++;
    else { $ht++; ais_degistir($kod, function ($c) use ($k, $e) { if (($k === 404 || $k === 410) && ($c['push'] ?? '') === $e) { $c['push'] = null; $c['olay'] = array(); } else $c['gonder'] = 1; return $c; }); }
    curl_multi_remove_handle($m, $h); curl_close($h);
  }
  curl_multi_close($m);
  apa_log('isler push: ok ' . $ok . ', hata ' . $ht);
  return array($ok, $ht);
}

// ------------------------------------------------------------ zamanlayıcı (dakikada bir)
const AIS_AY = array('', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık');
function ais_gun($t) { $s = ais_simdi(); if ($t === date('Y-m-d', $s)) return 'Bugün'; if ($t === date('Y-m-d', strtotime(date('Y-m-d', $s) . ' +1 day'))) return 'Yarın'; $z = strtotime($t); return (int)date('j', $z) . ' ' . AIS_AY[(int)date('n', $z)]; }
function ais_rota($r) { $k = function ($s) { return av_kes1((string)$s, 45); }; return $k($r['nereden'] ?? '') . ' → ' . $k($r['nereye'] ?? ''); }
function ais_satir($r) { $s = ais_saat($r); return ais_gun((string)$r['tarih']) . ($s !== '' ? ' ' . $s : ' (saat yok)') . ', ' . ais_rota($r); }
function ais_zamanYol() { $d = ais_dir(); return $d === '' ? '' : $d . '/zaman.durum'; }
function ais_zamanSon() { $y = ais_zamanYol(); $a = $y !== '' && is_file($y) ? av_oku($y) : null; return is_array($a) ? (int)($a['son'] ?? 0) : 0; }
function ais_calistir() {
  $o = array('ok' => false, 'mesgul' => false, 'yeni' => 0, 'hatirlat' => 0, 'surucusuz' => 0, 'sabah' => 0);
  $y = ais_zamanYol(); if ($y === '') return $o;
  $kh = @fopen($y . '.calis', 'c'); if (!$kh) return $o;
  if (!@flock($kh, LOCK_EX | LOCK_NB)) { fclose($kh); $o['mesgul'] = true; return $o; }
  $s = ais_simdi(); $var = is_file($y); $D = $var ? av_oku($y) : null;
  if ($var && !is_array($D)) apa_log('isler: zaman.durum okunamadi, yeniden baslatildi');
  $ilk = !is_array($D) || !isset($D['gorulen']) || !is_array($D['gorulen']);
  if ($ilk) $D = array('gorulen' => array(), 'giden' => array());
  $D['giden'] = array_filter((array)($D['giden'] ?? array()), function ($t) use ($s) { return (int)$t > $s - 3 * 86400; });
  $bugun = date('Y-m-d', $s); $L = array(); $grup = array(); $tazeler = array();
  foreach (av_tumu() as $r) {
    $k = (string)($r['token'] ?? ''); if ($k === '') continue;
    if (!isset($D['gorulen'][$k])) {
      $ol = strtotime((string)($r['olusturma'] ?? '')) ?: 0;
      if (!$ilk && $ol > $s - AIS_BEKLET && $ol <= $s) continue; // dönüş ayağı da yazılsın; sonraki dakikada bakılır
      if (!$ilk && ($r['kaynak'] ?? '') !== 'manuel' && ($r['durum'] ?? '') !== 'iptal' && (string)($r['tarih'] ?? '') >= $bugun) { $grup[(string)($r['ref'] ?? $k)][] = $r; $tazeler[$k] = 1; }
    }
    $D['gorulen'][$k] = $s;
  }
  // görülmeyen kayıt 40 gün sonra unutulur (klasör geçici okunamazsa her şey "yeni" sayılmasın)
  $D['gorulen'] = array_filter($D['gorulen'], function ($t) use ($s) { return (int)$t > $s - 40 * 86400; });
  $o['yeni'] = count($grup);
  if (count($grup) > 5) $L[] = ais_olay('toplu' . $s, count($grup) . ' yeni rezervasyon', 'Listeyi görmek için dokunun.', $s + 86400);
  else foreach ($grup as $ref => $G) {
    usort($G, function ($a, $b) { return ais_zaman($a) <=> ais_zaman($b); }); $ac = ais_acenta($G[0]);
    $L[] = ais_olay('yeni' . $ref . $G[0]['token'], 'Yeni rezervasyon' . ($ac !== '' ? ' (' . av_kes1($ac, 30) . ')' : ''), implode("\n", array_map('ais_satir', array_slice($G, 0, 3))), $s + 86400);
  }
  $D['kayit'] = array_slice(array_filter(array_merge((array)($D['kayit'] ?? array()), array_map(function ($e) use ($s) { return $e + array('z' => $s); }, $L)), function ($k) use ($s) { return is_array($k) && (int)($k['z'] ?? 0) > $s - 3 * 86400; }), -10);
  $Y = ais_yaklasan();
  foreach ($Y as $r) {
    if (function_exists('ahz_zaman') && ahz_bekler($r) && ($hz = ahz_zaman($r)) && $hz > $s - 1800 && !isset($D['giden']['r' . $r['token'] . $hz])) { // sürücü "Araç hazır"a bastı (sahibin isteği 2027-01-01)
      $D['giden']['r' . $r['token'] . $hz] = $s; $L[] = ais_olay('r' . $r['token'] . $hz, '🚐 Araç hazır ' . date('H:i', $hz), ais_satir($r) . (trim((string)($r['surucu_ad'] ?? '')) !== '' ? "\nSürücü: " . av_kes1((string)$r['surucu_ad'], 40) : ''), $hz + 10800);
    }
    if (in_array($r['durum'] ?? '', array('tamam', 'alindi'), true) || ais_saat($r) === '') continue;
    $z = ais_zaman($r); $kalan = $z - $s; if ($kalan <= 0) continue;
    $an = $r['token'] . $z; $bos = ais_surucusuz($r); $taze = isset($tazeler[$r['token']]);
    if ($bos && $kalan <= AIS_SURUCUSUZ && $kalan > AIS_HATIRLAT && !isset($D['giden']['s' . $an])) { $D['giden']['s' . $an] = $s; if (!$taze) { $L[] = ais_olay('s' . $an, '⚠ Sürücü atanmadı', ais_satir($r), $z); $o['surucusuz']++; } }
    if ($kalan <= AIS_HATIRLAT && !isset($D['giden']['h' . $an])) {
      $D['giden']['h' . $an] = $s; if ($taze) continue; // az önce "yeni" bildirimi gidiyor
      $L[] = ais_olay('h' . $an, $bos ? '⚠ Yaklaşan iş, sürücü yok' : 'Yaklaşan iş', ais_satir($r) . ($bos ? '' : "\nSürücü: " . av_kes1((string)$r['surucu_ad'], 40)), $z); $o['hatirlat']++;
    }
  }
  $sa = (int)date('G', $s);
  if ($sa >= AIS_SABAH && $sa < AIS_SABAH + 3 && !isset($D['giden']['sabah' . $bugun])) {
    $D['giden']['sabah' . $bugun] = $s; $yarin = date('Y-m-d', strtotime($bugun . ' +1 day')); $nb = 0; $ny = 0; $ns = 0; $i = '';
    foreach ($Y as $r) { if ($r['tarih'] === $bugun) { $nb++; if ($i === '' && ais_saat($r) !== '') $i = ais_saat($r); if (ais_surucusuz($r)) $ns++; } elseif ($r['tarih'] === $yarin) $ny++; }
    $L[] = ais_olay('sabah' . $bugun, $nb ? 'Bugün ' . $nb . ' iş var' : 'Bugün iş yok', implode("\n", array_filter(array($i !== '' ? 'İlk iş ' . $i : '', $ns ? '⚠ ' . $ns . ' işte sürücü yok' : '', $ny ? 'Yarın ' . $ny . ' iş var' : 'Yarın iş yok'))), $s + 6 * 3600); $o['sabah'] = 1;
  }
  $D['son'] = $s;
  // Önce sıraya koy, sonra durumu yaz: yarıda kesilirse bildirim kaybolmaz, en kötü ikinci kez gelir
  ais_kuyruk($L); $o['ok'] = (bool)av_yaz($y, $D);
  $g = ais_gonder();
  if ($g[0] || $g[1]) { $D['gonderim'] = array('z' => $s, 'ok' => $g[0], 'hata' => $g[1]); av_yaz($y, $D); }
  flock($kh, LOCK_UN); fclose($kh);
  return $o;
}
function ais_cronSatiri() { $php = '/usr/local/bin/php'; foreach (array('/opt/cpanel/ea-php' . PHP_MAJOR_VERSION . PHP_MINOR_VERSION . '/root/usr/bin/php', '/usr/local/bin/php', '/usr/bin/php') as $p) if (@is_executable($p)) { $php = $p; break; } return '* * * * * ' . $php . ' ' . __DIR__ . '/isler-zamanli.php >/dev/null 2>&1'; }
