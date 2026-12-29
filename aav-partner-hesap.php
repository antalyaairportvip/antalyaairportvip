<?php
// Antalya Airport VIP – onaylanan partnerlerin uygulama hesaplari (Acenta Partner + Surucu Partner ortak). aav-ortak.php ve aav-partner.php'den SONRA yuklenir.
// Kayit: aav-veri/partner/hesap/<hid>.json {hid, tip, basvuru_id, ad, tel, eposta, dil, kullanici, hash (password_hash), aktif, surum, olusturma, son_giris, islemler[]}
//   (aylik e-posta yedegine girer: sifre yalniz bcrypt ozeti olarak durur). Duz sifre HICBIR yere yazilmaz; olusturma/yenilemede bir kez dondurulur.
// Giris: aph_giris(tip, kullanici, sifre). Hatali deneme kilidi IP+kullanici (5 deneme / 15 dk -> 15 dk) ve yalniz IP (20 / 15 dk), sayaclar aav-veri/aav_rl/partner/.
// Oturum: acenta AAVPA, surucu AAVPS; klasor aav-veri/oturum/partner-<tip>; cerez httponly + secure + SameSite=Lax, yolu '/'
//   '/' (APH_CEREZ_YOL tanimliysa o; uygulama /acenta-app/ + /acenta-api.php, /surucu-app/ + /surucu-api.php). Sifre yenilenince ya da hesap pasif yapilinca 'surum' artar, acik oturumlar kapanir. Basvuru onayli degilse oturum gecmez.
if (defined('AAV_PARTNER_HESAP')) return;
define('AAV_PARTNER_HESAP', 1);
require_once __DIR__ . '/aav-partner.php';

const APH_OTURUM = array('acenta' => 'AAVPA', 'surucu' => 'AAVPS');
const APH_APP = array('acenta' => '/acenta-app/', 'surucu' => '/surucu-app/');
const APH_OMUR = 2592000;  // oturum en cok 30 gun
const APH_BOSTA = 604800;  // 7 gun hic kullanilmazsa oturum kapanir
const APH_SIFRE_EN_AZ = 8; // elle yazilan sifre en az bu kadar karakter (sahibin verdigi ya da partnerin degistirdigi)

function aph_tipOk($t) { return is_string($t) && isset(APH_OTURUM[$t]); }
function aph_hidOk($h) { return is_string($h) && preg_match('/^[A-Za-z0-9_-]{4,64}$/', $h) === 1; } // yeni hesaplar: a|s + yymmdd-8hex
function aph_yol($hid) { $d = apa_dir('hesap'); return ($d !== '' && aph_hidOk($hid)) ? $d . '/' . $hid . '.json' : ''; }
function aph_hesap($hid) { $y = aph_yol($hid); $h = $y !== '' ? av_oku($y) : null; return (is_array($h) && ($h['hid'] ?? '') === $hid) ? $h : null; }
function aph_kaydet($h) { $y = aph_yol($h['hid'] ?? ''); return $y !== '' && av_yaz($y, $h); }
function aph_liste($tip = null) {
  $d = apa_dir('hesap'); $o = array();
  if ($d === '') return $o;
  foreach ((array)glob($d . '/*.json') as $f) {
    $hid = basename($f, '.json'); if (!aph_hidOk($hid)) continue;
    $h = av_oku($f); if (!is_array($h) || ($h['hid'] ?? '') !== $hid) continue;
    if ($tip !== null && ($h['tip'] ?? '') !== $tip) continue;
    $o[] = $h;
  }
  usort($o, function ($a, $b) { return strcmp(av_lower($a['ad'] ?? ''), av_lower($b['ad'] ?? '')) ?: strcmp($a['hid'], $b['hid']); });
  return $o;
}
function aph_sifreUret() { $a = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'; $s = ''; for ($i = 0; $i < 10; $i++) $s .= $a[random_int(0, strlen($a) - 1)]; return $s; }
function aph_ascii($s) {
  $s = strtr((string)$s, array('ç' => 'c', 'Ç' => 'c', 'ğ' => 'g', 'Ğ' => 'g', 'ı' => 'i', 'I' => 'i', 'İ' => 'i', 'ö' => 'o', 'Ö' => 'o', 'ş' => 's', 'Ş' => 's', 'ü' => 'u', 'Ü' => 'u',
    'ä' => 'a', 'Ä' => 'a', 'ß' => 'ss', 'â' => 'a', 'î' => 'i', 'û' => 'u'));
  return preg_replace('/[^a-z0-9]+/', '', strtolower($s));
}
function aph_kullaniciVar($k) { foreach (aph_liste() as $h) if (av_lower($h['kullanici'] ?? '') === av_lower($k)) return true; return false; }
function aph_iz(&$h, $islem, $eski = '', $yeni = '') { apa_iz($h, $islem, $eski, $yeni); }
// Elle verilen kullanici adi: 3-30 karakter, a-z 0-9 . _ - (basi ve sonu harf/rakam). aph_kulDuzelt: sahibin yazdigini bu bicime cevirir ("Güneş Tur" -> gunestur)
function aph_kulOk($k) { return is_string($k) && preg_match('/^[a-z0-9][a-z0-9._-]{1,28}[a-z0-9]$/D', $k) === 1; }
function aph_kulDuzelt($k) {
  $o = ''; foreach (preg_split('/([._-])/', trim((string)$k), -1, PREG_SPLIT_DELIM_CAPTURE) as $x) $o .= in_array($x, array('.', '_', '-'), true) ? $x : aph_ascii($x);
  return trim(substr(trim($o, '._-'), 0, 30), '._-');
}
function aph_sifreOk($s) { return is_string($s) && strlen($s) <= 72 && preg_match('/^[^\x00-\x1F\x7F]{' . APH_SIFRE_EN_AZ . ',72}$/Du', $s) === 1; } // bcrypt 72 bayttan sonrasini okumaz
// Hesapta gorunen ad: acenta marka adi, yoksa unvan, yoksa yetkili; surucu ad soyad, yoksa firma
function aph_adBul($r) {
  $a = (array)($r['alanlar'] ?? array());
  $ad = ($r['tip'] ?? '') === 'acenta' ? trim((string)(($a['marka'] ?? '') !== '' ? $a['marka'] : ($a['firma'] ?? ''))) : trim((string)($a['ad'] ?? ''));
  return av_kes1($ad !== '' ? $ad : apa_basvuranAd($r), 120);
}
// Onaylanmis basvurudan hesap. $kulIste / $sifreIste: sahibin verdigi giris bilgisi (bossa otomatik uretilir).
// Doner: array('hid','kullanici','sifre' (duz, YALNIZ bir kez)) ya da hata durumunda array('hata' => metin)
function aph_olustur($basvuruId, $kulIste = '', $sifreIste = '') {
  if (!apa_idOk($basvuruId)) return array('hata' => 'Başvuru bulunamadı.');
  $KH = apa_kilit(apa_kayitYol($basvuruId));
  $r = apa_kayit($basvuruId);
  if (!$r) { apa_kilitBirak($KH); return array('hata' => 'Başvuru bulunamadı.'); }
  if (($r['durum'] ?? '') !== 'onaylandi') { apa_kilitBirak($KH); return array('hata' => 'Hesap yalnız “Onaylandı” durumundaki başvuruya açılır.'); }
  if (!empty($r['hesap'])) { apa_kilitBirak($KH); return array('hata' => 'Bu başvurunun hesabı zaten var.'); }
  $tip = $r['tip'] ?? ''; if (!aph_tipOk($tip)) { apa_kilitBirak($KH); return array('hata' => 'Başvuru türü geçersiz.'); }
  $a = (array)($r['alanlar'] ?? array());
  $ad = aph_adBul($r);
  if ($kulIste !== '' && !aph_kulOk($kulIste)) { apa_kilitBirak($KH); return array('hata' => 'Kullanıcı adı geçersiz.'); }
  if ($sifreIste !== '' && !aph_sifreOk($sifreIste)) { apa_kilitBirak($KH); return array('hata' => 'Şifre en az ' . APH_SIFRE_EN_AZ . ' karakter olmalı.'); }
  $GK = apa_kilit(apa_dir('hesap') . '/kullanici'); // kullanici adi tekligi icin
  $kok = substr(aph_ascii($ad), 0, 10); if (strlen($kok) < 3) $kok = $tip;
  $kul = '';
  if ($kulIste !== '') { if (aph_kullaniciVar($kulIste)) { apa_kilitBirak($GK); apa_kilitBirak($KH); return array('hata' => 'Bu kullanıcı adı başka bir partnerde var.'); } $kul = $kulIste; }
  for ($i = 0; $i < 50 && $kul === ''; $i++) { $k = $kok . random_int(100, 999); if (!aph_kullaniciVar($k)) $kul = $k; }
  if ($kul === '') { apa_kilitBirak($GK); apa_kilitBirak($KH); return array('hata' => 'Kullanıcı adı üretilemedi.'); }
  $sifre = $sifreIste !== '' ? $sifreIste : aph_sifreUret();
  $hid = ($tip === 'acenta' ? 'a' : 's') . date('ymd') . '-' . bin2hex(random_bytes(4));
  $h = array('hid' => $hid, 'tip' => $tip, 'basvuru_id' => $basvuruId, 'ad' => $ad, 'yetkili' => av_kes1((string)($a['yetkili'] ?? ''), 80),
    'tel' => (string)($a['tel'] ?? ''), 'eposta' => (string)($a['eposta'] ?? ''), 'dil' => in_array($r['dil'] ?? '', APA_DIL, true) ? $r['dil'] : 'tr',
    'kullanici' => $kul, 'hash' => password_hash($sifre, PASSWORD_DEFAULT), 'aktif' => true, 'surum' => 1,
    'olusturma' => date('Y-m-d H:i:s'), 'son_giris' => '', 'islemler' => array());
  aph_iz($h, 'Hesap oluşturuldu', '', $kul);
  if (!aph_kaydet($h)) { apa_kilitBirak($GK); apa_kilitBirak($KH); return array('hata' => 'Hesap kaydedilemedi.'); }
  apa_kilitBirak($GK);
  $r['hesap'] = $hid; apa_iz($r, 'Partner hesabı oluşturuldu', '', $kul);
  if (!apa_kaydet($r)) { @unlink(aph_yol($hid)); apa_kilitBirak($KH); return array('hata' => 'Başvuru kaydı güncellenemedi; hesap açılmadı.'); }
  apa_kilitBirak($KH);
  apa_log('hesap olusturuldu ' . $hid . ' (' . $basvuruId . ')');
  return array('hid' => $hid, 'kullanici' => $kul, 'sifre' => $sifre);
}
function aph_sifreYenile($hid) { // yeni duz sifre (bir kez) ya da ''
  $y = aph_yol($hid); if ($y === '') return '';
  $K = apa_kilit($y); $h = aph_hesap($hid);
  if (!$h) { apa_kilitBirak($K); return ''; }
  $s = aph_sifreUret(); $h['hash'] = password_hash($s, PASSWORD_DEFAULT); $h['surum'] = (int)($h['surum'] ?? 1) + 1;
  aph_iz($h, 'Şifre yenilendi (açık oturumlar kapandı)');
  $ok = aph_kaydet($h); apa_kilitBirak($K);
  return $ok ? $s : '';
}
function aph_aktif($hid, $bool) {
  $y = aph_yol($hid); if ($y === '') return false;
  $K = apa_kilit($y); $h = aph_hesap($hid);
  if (!$h) { apa_kilitBirak($K); return false; }
  $eski = !empty($h['aktif']); $h['aktif'] = (bool)$bool;
  if ($eski === (bool)$bool) { apa_kilitBirak($K); return true; }
  if (!$bool) $h['surum'] = (int)($h['surum'] ?? 1) + 1;
  aph_iz($h, 'Hesap durumu', $eski ? 'Aktif' : 'Pasif', $bool ? 'Aktif' : 'Pasif');
  $ok = aph_kaydet($h); apa_kilitBirak($K);
  return $ok;
}
// Panelde partnerin bilgisi duzeltilince hesaptaki kopyasi da yenilenir (yalniz bu alanlar). Doner: true/false
function aph_bilgiEsitle($hid, $yeni) {
  $y = aph_yol($hid); if ($y === '') return false;
  $K = apa_kilit($y); $h = aph_hesap($hid); $n = 0;
  if (!$h) { apa_kilitBirak($K); return false; }
  foreach (array('ad' => 'Ad', 'yetkili' => 'Yetkili', 'tel' => 'Telefon', 'eposta' => 'E-posta', 'dil' => 'Dil') as $k => $et) {
    if (!isset($yeni[$k]) || (string)($h[$k] ?? '') === (string)$yeni[$k]) continue;
    aph_iz($h, $et . ' değişti (panel)', (string)($h[$k] ?? ''), (string)$yeni[$k]); $h[$k] = (string)$yeni[$k]; $n++;
  }
  $ok = !$n || aph_kaydet($h); apa_kilitBirak($K);
  return $ok;
}
// Acenta kendi giris bilgisini uygulamadan degistirir (yalniz acenta-api.php cagirir; oturum acik; su anki sifre sorulur, yanlis deneme giris kilidine sayilir).
// Sifre degisince 'surum' artar: diger cihazlardaki oturumlar kapanir, bu cihaz acik kalir. Unutulursa sahip panelden "Şifre yenile" yapar.
// Doner: array(kod, kullanici adi); kod: ok | kilit | eski | bos | kul | kulvar | sifre | yazma
function aph_girisDegistir($hid, $eskiSifre, $yeniKul, $yeniSifre) {
  $h = aph_hesap($hid); if (!$h || $h['tip'] !== 'acenta') return array('yazma', '');
  $tip = $h['tip']; $kul = (string)$h['kullanici'];
  if (aph_kilitKalan($tip, $kul) > 0) return array('kilit', $kul);
  $yeniKul = strtolower(trim((string)$yeniKul)); if ($yeniKul === strtolower($kul)) $yeniKul = '';
  if ($yeniKul === '' && (string)$yeniSifre === '') return array('bos', $kul);
  if ($yeniKul !== '' && !aph_kulOk($yeniKul)) return array('kul', $kul);
  if ((string)$yeniSifre !== '' && !aph_sifreOk($yeniSifre)) return array('sifre', $kul);
  if (!is_string($eskiSifre) || !password_verify(substr($eskiSifre, 0, 200), (string)$h['hash'])) {
    aph_basarisiz1(aph_kilitYol(aph_kulAd($tip, $kul)), 5); aph_basarisiz1(aph_kilitYol('ip-' . aph_ipAd()), 20); usleep(400000);
    return array('eski', $kul);
  }
  $GK = apa_kilit(apa_dir('hesap') . '/kullanici'); // aph_olustur ile ayni kilit: ad tekligi
  if ($yeniKul !== '' && aph_kullaniciVar($yeniKul)) { apa_kilitBirak($GK); return array('kulvar', $kul); }
  $K = apa_kilit(aph_yol($hid)); $h = aph_hesap($hid); $ok = false;
  if ($h) {
    if ($yeniKul !== '') { aph_iz($h, 'Kullanıcı adı değişti (partner, uygulamadan)', $h['kullanici'], $yeniKul); $h['kullanici'] = $yeniKul; }
    if ((string)$yeniSifre !== '') { $h['hash'] = password_hash($yeniSifre, PASSWORD_DEFAULT); $h['surum'] = (int)($h['surum'] ?? 1) + 1; aph_iz($h, 'Şifre değişti (partner, uygulamadan; diğer cihazlardaki oturumlar kapandı)'); }
    $ok = aph_kaydet($h);
  }
  apa_kilitBirak($K); apa_kilitBirak($GK);
  if (!$ok) return array('yazma', $kul);
  if (session_status() === PHP_SESSION_ACTIVE && ($_SESSION['hid'] ?? '') === $hid) { session_regenerate_id(true); $_SESSION['surum'] = (int)($h['surum'] ?? 1); }
  apa_log('giris bilgisi partner tarafindan degisti ' . $hid . ($yeniKul !== '' ? ' ad' : '') . ((string)$yeniSifre !== '' ? ' sifre' : ''));
  return array('ok', (string)$h['kullanici']);
}
// Hesap kullanilabilir mi: aktif VE basvurusu hala 'onaylandi' (pasif/arsive alinan partner giremez)
function aph_gecerli($h) {
  if (!is_array($h) || empty($h['aktif'])) return false;
  $r = apa_kayit($h['basvuru_id'] ?? '');
  return is_array($r) && ($r['durum'] ?? '') === 'onaylandi' && ($r['hesap'] ?? '') === $h['hid'];
}
// ---- hatali deneme kilidi
function aph_kilitYol($ad) { $d = av_alt('aav_rl/partner'); return $d !== '' ? $d . '/giris-' . $ad . '.json' : ''; }
function aph_ipAd() { return apa_ipOzet(isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '0'); }
function aph_kulAd($tip, $kul) { return substr(sha1($tip . '|' . av_lower(trim((string)$kul)) . '|' . aph_ipAd()), 0, 24); }
function aph_kalan1($f) { $a = $f !== '' ? av_oku($f) : null; return ($a && !empty($a['kilit']) && $a['kilit'] > time()) ? (int)$a['kilit'] - time() : 0; }
function aph_kilitKalan($tip, $kul) { return max(aph_kalan1(aph_kilitYol(aph_kulAd($tip, $kul))), aph_kalan1(aph_kilitYol('ip-' . aph_ipAd()))); }
function aph_basarisiz1($f, $sinir) {
  if ($f === '') return;
  $K = apa_kilit($f); $a = av_oku($f); if (!is_array($a)) $a = array('s' => array());
  $now = time(); $a['s'] = array_values(array_filter((array)($a['s'] ?? array()), function ($t) use ($now) { return is_int($t) && $t > $now - 900; }));
  $a['s'][] = $now;
  if (count($a['s']) >= $sinir) { $a['kilit'] = $now + 900; $a['s'] = array(); }
  av_yaz($f, $a); apa_kilitBirak($K);
}
// Doner: hid ya da ''. Basariliysa oturum acilir (session_regenerate_id). Kilitliyse '' (sebep: aph_kilitKalan)
function aph_giris($tip, $kullanici, $sifre) {
  if (!aph_tipOk($tip) || !is_string($kullanici) || !is_string($sifre)) return '';
  $kullanici = av_kes1($kullanici, 60); $sifre = substr($sifre, 0, 200);
  if (aph_kilitKalan($tip, $kullanici) > 0) return '';
  $bul = null;
  foreach (aph_liste($tip) as $h) if (hash_equals(av_lower((string)($h['kullanici'] ?? '')), av_lower(trim($kullanici)))) { $bul = $h; break; }
  $ok = password_verify($sifre, $bul ? (string)$bul['hash'] : '$2y$10$iS52Wv9uli1hbo6rV1FgsOLfH2NGqaJfp9GFhsV9OifGm5dSWzfZO'); // hesap yoksa da ayni sure
  if (!$bul || !$ok || !aph_gecerli($bul)) {
    aph_basarisiz1(aph_kilitYol(aph_kulAd($tip, $kullanici)), 5); aph_basarisiz1(aph_kilitYol('ip-' . aph_ipAd()), 20);
    usleep(400000); return '';
  }
  $f = aph_kilitYol(aph_kulAd($tip, $kullanici)); if ($f !== '') { @unlink($f); @unlink($f . '.bak'); }
  if (!aph_oturumBaslat($tip)) return '';
  session_regenerate_id(true);
  $_SESSION = array('csrf' => bin2hex(random_bytes(16)), 'hid' => $bul['hid'], 'tip' => $tip, 'surum' => (int)($bul['surum'] ?? 1), 't' => time(), 'son' => time());
  $y = aph_yol($bul['hid']); $K = apa_kilit($y); $h = aph_hesap($bul['hid']);
  if ($h) { $h['son_giris'] = date('Y-m-d H:i:s'); aph_kaydet($h); }
  apa_kilitBirak($K);
  return $bul['hid'];
}
// ---- oturum
function aph_oturumBaslat($tip) {
  if (!aph_tipOk($tip)) return false;
  if (session_status() === PHP_SESSION_ACTIVE) return session_name() === APH_OTURUM[$tip];
  if (headers_sent()) return false;
  $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
  $sd = av_alt('oturum/partner-' . $tip); if ($sd !== '') @session_save_path($sd);
  @ini_set('session.use_strict_mode', '1'); @ini_set('session.use_only_cookies', '1'); @ini_set('session.use_trans_sid', '0');
  @ini_set('session.gc_maxlifetime', (string)APH_OMUR); @ini_set('session.gc_probability', '1'); @ini_set('session.gc_divisor', '100');
  @ini_set('session.cache_limiter', 'nocache');
  $yol = defined('APH_CEREZ_YOL') ? (string)APH_CEREZ_YOL : '/'; // tip basina ayri cerez adi; '/' = uygulama klasoru + API dosyasi birlikte
  if (!preg_match('#^/[A-Za-z0-9._/-]{0,120}$#', $yol)) $yol = '/';
  session_name(APH_OTURUM[$tip]);
  if (PHP_VERSION_ID >= 70300) session_set_cookie_params(array('lifetime' => APH_OMUR, 'path' => $yol, 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax'));
  else session_set_cookie_params(APH_OMUR, $yol . '; samesite=Lax', '', $https, true);
  return @session_start();
}
// Girisli hesap (hash olmadan) ya da null
function aph_oturum($tip) {
  if (!aph_oturumBaslat($tip)) return null;
  $s = $_SESSION; $now = time();
  if (empty($s['hid']) || ($s['tip'] ?? '') !== $tip || empty($s['t']) || $s['t'] < $now - APH_OMUR || empty($s['son']) || $s['son'] < $now - APH_BOSTA) { if (!empty($s['hid'])) aph_temizle(); return null; }
  $h = aph_hesap((string)$s['hid']);
  if (!$h || ($h['tip'] ?? '') !== $tip || (int)($h['surum'] ?? 1) !== (int)($s['surum'] ?? 0) || !aph_gecerli($h)) { aph_temizle(); return null; }
  if ($s['son'] < $now - 300) $_SESSION['son'] = $now;
  unset($h['hash']);
  return $h;
}
function aph_temizle() { $c = isset($_SESSION['csrf']) ? $_SESSION['csrf'] : bin2hex(random_bytes(16)); $_SESSION = array('csrf' => $c); }
function aph_cikis($tip) {
  if (!aph_oturumBaslat($tip)) return;
  $_SESSION = array();
  if (ini_get('session.use_cookies')) { $c = session_get_cookie_params(); setcookie(session_name(), '', time() - 3600, $c['path'], $c['domain'], $c['secure'], $c['httponly']); }
  @session_destroy();
}
function aph_csrf($tip) { if (!aph_oturumBaslat($tip)) return ''; if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return $_SESSION['csrf']; }
function aph_csrfOk($tip, $t) { return aph_oturumBaslat($tip) && is_string($t) && !empty($_SESSION['csrf']) && hash_equals((string)$_SESSION['csrf'], $t); }
// WhatsApp davet metni (uygulama baglantisi + kullanici adi + sifre). Acenta 4 dil, surucu TR/EN.
function aph_davetMetni($hid, $sifre, $dil) {
  $h = aph_hesap($hid); if (!$h) return '';
  $tip = $h['tip']; $link = APA_SITE . APH_APP[$tip];
  $dil = in_array($dil, APA_DIL, true) ? $dil : 'tr'; if ($tip === 'surucu' && !in_array($dil, array('tr', 'en'), true)) $dil = 'en';
  $T = array(
    'tr' => array('acenta' => 'Acenta Partner uygulamanız hazır', 'surucu' => 'Sürücü Partner uygulamanız hazır', 'ac' => 'Uygulamayı açın (telefonunuzda “Ana ekrana ekle” ile uygulama olarak kurabilirsiniz)', 'k' => 'Kullanıcı adı', 's' => 'Şifre', 'd' => 'Kullanıcı adınızı ve şifrenizi isterseniz uygulamada “Hesabım” bölümünden değiştirebilirsiniz. ', 'n' => 'Şifrenizi kimseyle paylaşmayın.'),
    'en' => array('acenta' => 'Your Agency Partner app is ready', 'surucu' => 'Your Driver Partner app is ready', 'ac' => 'Open the app (on your phone use “Add to Home screen” to install it)', 'k' => 'Username', 's' => 'Password', 'd' => 'You can change your username and password in the app under “Account”. ', 'n' => 'Do not share your password with anyone.'),
    'de' => array('acenta' => 'Ihre Agentur-Partner-App ist bereit', 'surucu' => 'Ihre Fahrer-Partner-App ist bereit', 'ac' => 'App öffnen (auf dem Handy mit „Zum Startbildschirm hinzufügen“ installieren)', 'k' => 'Benutzername', 's' => 'Passwort', 'd' => 'Benutzernamen und Passwort können Sie in der App unter „Konto“ ändern. ', 'n' => 'Geben Sie Ihr Passwort an niemanden weiter.'),
    'ru' => array('acenta' => 'Ваше приложение «Агентство-партнёр» готово', 'surucu' => 'Ваше приложение «Водитель-партнёр» готово', 'ac' => 'Откройте приложение (на телефоне: «Добавить на главный экран»)', 'k' => 'Логин', 's' => 'Пароль', 'd' => 'Логин и пароль можно изменить в приложении в разделе «Счёт». ', 'n' => 'Никому не сообщайте свой пароль.'));
  $t = $T[$dil];
  return 'Antalya Airport VIP – ' . $t[$tip] . "\n\n" . $t['ac'] . ":\n" . $link . "\n\n" . $t['k'] . ': ' . $h['kullanici'] . "\n" . $t['s'] . ': ' . $sifre . "\n\n" . ($tip === 'acenta' ? $t['d'] : '') . $t['n']; // giris bilgisini uygulamadan degistirme yalniz Acenta Partner'de var
}

// ============================================================ Partner sozlesmesi (Acenta + Surucu ortak)
// Kayit: aav-veri/partner/sozlesme/<tip>.json {surum (yayindaki surum, 0 = yayinlanmadi), yayin{dil: metin}, yayin_tarih, taslak{dil: metin}, taslak_tarih, gecmis[{surum, tarih, yayin}], islemler[]}
// Kabul: hesap dosyasinda 'sozlesme' [{surum, tarih, ip_ozet}] (yalniz eklenir, silinmez) + islemler kaydi. Yeni surum yayinlaninca her partner yeniden kabul eder.
// Hic yayinlanmadiysa partnerden kabul istenmez. Ilk taslak (aph_sozlesmeVarsayilan) yalniz sahibin karar verdigi kurallari icerir ve 'TASLAK' basligi
// metinden silinmeden yayinlanamaz. Uygulama API'leri: aph_sozlesmeIslem() (GET islem=sozlesme -> {surum, metin}; POST islem=sozlesme_kabul, surum) ve
// aph_sozlesmeGerekli() (true ise diger islemler 'sozlesme' hatasi doner).
const APH_SOZ_DIL = array('acenta' => array('tr', 'en', 'de', 'ru'), 'surucu' => array('tr', 'en'));
const APH_SOZ_TASLAK = 'TASLAK – lütfen kontrol edin / avukatınıza okutun';
const APH_SOZ_UZUN = 30000;
function aph_sozYol($tip) { $d = apa_dir('sozlesme'); return ($d !== '' && aph_tipOk($tip)) ? $d . '/' . $tip . '.json' : ''; }
function aph_sozDosya($tip) {
  $y = aph_sozYol($tip); $a = $y !== '' ? av_oku($y) : null; if (!is_array($a)) $a = array();
  return $a + array('surum' => 0, 'yayin' => array(), 'yayin_tarih' => '', 'taslak' => null, 'taslak_tarih' => '', 'gecmis' => array(), 'islemler' => array());
}
// Kaydedilmis taslak (yoksa ilk taslak). Doner: array(dil => metin)
function aph_sozlesmeTaslak($tip) {
  $D = aph_sozDosya($tip); $o = array();
  foreach (APH_SOZ_DIL[$tip] ?? array() as $d) $o[$d] = is_array($D['taslak']) ? (string)($D['taslak'][$d] ?? '') : aph_sozlesmeVarsayilan($tip, $d);
  return $o;
}
function aph_sozTemiz($s) { $s = str_replace(array("\r\n", "\r"), "\n", (string)$s); $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s); return trim((string)av_sub((string)$s, APH_SOZ_UZUN)); }
// $metinler: array(dil => metin). Doner: true/false
function aph_sozlesmeTaslakKaydet($tip, $metinler) {
  $y = aph_sozYol($tip); if ($y === '' || !is_array($metinler)) return false;
  $K = apa_kilit($y); $D = aph_sozDosya($tip); $t = array();
  foreach (APH_SOZ_DIL[$tip] as $d) $t[$d] = aph_sozTemiz($metinler[$d] ?? '');
  $D['taslak'] = $t; $D['taslak_tarih'] = date('Y-m-d H:i:s'); apa_iz($D, 'Taslak kaydedildi', '', implode(', ', array_keys(array_filter($t, 'strlen'))));
  $ok = av_yaz($y, $D); apa_kilitBirak($K); return $ok;
}
// Kaydedilmis taslagi yayinlar (surum + 1; tum partnerler yeniden kabul eder). Doner: array(yeni surum ya da 0, hata metni)
function aph_sozlesmeYayinla($tip) {
  $y = aph_sozYol($tip); if ($y === '') return array(0, 'Kayıt klasörü yok.');
  $K = apa_kilit($y); $D = aph_sozDosya($tip);
  if (!is_array($D['taslak'])) { apa_kilitBirak($K); return array(0, 'Önce metni kontrol edip “Taslak kaydet” ile kaydedin.'); }
  $t = array();
  foreach (APH_SOZ_DIL[$tip] as $d) {
    $m = aph_sozTemiz($D['taslak'][$d] ?? '');
    if ($m === '') { apa_kilitBirak($K); return array(0, 'Metin boş: ' . strtoupper($d) . '. Her dilde metin gerekli.'); }
    if (strpos($m, 'TASLAK') !== false) { apa_kilitBirak($K); return array(0, 'Metinde hâlâ “TASLAK” yazıyor (' . strtoupper($d) . '). Metni kontrol edip/avukatınıza okutup TASLAK başlığını silin, sonra kaydedip yayınlayın.'); }
    $t[$d] = $m;
  }
  $s = (int)$D['surum'] + 1; $now = date('Y-m-d H:i:s');
  $D['surum'] = $s; $D['yayin'] = $t; $D['yayin_tarih'] = $now; $D['gecmis'][] = array('surum' => $s, 'tarih' => $now, 'yayin' => $t);
  apa_iz($D, 'Yayınlandı', $s > 1 ? 'sürüm ' . ($s - 1) : '', 'sürüm ' . $s);
  $ok = av_yaz($y, $D); apa_kilitBirak($K);
  return $ok ? array($s, '') : array(0, 'Kaydedilemedi.');
}
// Yayindaki metin: array('surum' => int, 'metin' => string) ya da null (yayinlanmadi)
function aph_sozlesme($tip, $dil) {
  if (!aph_tipOk($tip)) return null;
  $D = aph_sozDosya($tip); $s = (int)$D['surum']; if ($s < 1 || !is_array($D['yayin'])) return null;
  foreach (array($dil, 'en', 'tr') as $d) if (is_string($d) && isset($D['yayin'][$d]) && is_string($D['yayin'][$d]) && $D['yayin'][$d] !== '') return array('surum' => $s, 'metin' => $D['yayin'][$d], 'dil' => $d, 'tarih' => (string)$D['yayin_tarih']);
  return null;
}
function aph_sozlesmeSon($h) { $o = null; foreach ((array)($h['sozlesme'] ?? array()) as $k) if (is_array($k) && (!$o || (int)($k['surum'] ?? 0) >= (int)$o['surum'])) $o = $k; return $o; }
function aph_sozlesmeGerekli($hid) {
  $h = is_array($hid) ? $hid : aph_hesap((string)$hid); if (!$h) return false;
  $D = aph_sozDosya($h['tip'] ?? ''); $s = (int)$D['surum']; if ($s < 1) return false;
  foreach ((array)($h['sozlesme'] ?? array()) as $k) if (is_array($k) && (int)($k['surum'] ?? 0) === $s) return false;
  return true;
}
function aph_sozlesmeKabul($hid, $surum) {
  $y = aph_yol((string)$hid); if ($y === '') return false;
  $K = apa_kilit($y); $h = aph_hesap((string)$hid); $ok = false;
  if ($h) {
    $D = aph_sozDosya($h['tip']); $s = (int)$D['surum'];
    if ($s > 0 && (int)$surum === $s) {
      if (!aph_sozlesmeGerekli($h)) $ok = true;
      else {
        if (!isset($h['sozlesme']) || !is_array($h['sozlesme'])) $h['sozlesme'] = array();
        $h['sozlesme'][] = array('surum' => $s, 'tarih' => date('Y-m-d H:i:s'), 'ip_ozet' => aph_ipAd());
        aph_iz($h, 'Sözleşme kabul edildi', '', 'sürüm ' . $s);
        $ok = aph_kaydet($h);
      }
    }
  }
  apa_kilitBirak($K); return $ok;
}
// 2026-12-29'da degisen odeme maddeleri (cari icin bakiye sarti kalkti; aracta odemede indirim misafire ya da komisyon acentaya). Eski cumleler yayindaki ya da
// kayitli taslak metinde duruyorsa panel uyarir; duzeltme yalniz taslaga yazilir, yayinlamak sahibin kararidir. dil => [[eski, yeni], ...]
const APH_SOZ_ESKI = array(
  'tr' => array(
    array('– Cari hesap: Cari rezervasyon yalnız hesabınızda biriken alacak kadar yapılabilir; hesabınız borca düşmez.',
      '– Cari hesap: Rezervasyonun acenta fiyatı hesabınıza borç yazılır; araçta ödeme alınmaz. Hesabınızda alacak olmasa da cari rezervasyon yapabilirsiniz; borcunuzu Antalya Airport VIP’e ödersiniz.'),
    array('– Araçta ödeme: Misafir ödemeyi araçta yapar. İndirim payınız yalnız transfer tamamlanıp ödemesi alındığında hesabınıza yazılır. Misafir gelmezse (no-show) pay yazılmaz.',
      '– Araçta ödeme: Misafir ödemeyi araçta yapar. İndirimi nasıl kullanacağınızı her rezervasyonda siz seçersiniz. İndirimi misafire verirseniz misafir indirimli fiyatı öder ve hesabınıza pay yazılmaz. İndirim payını komisyon olarak alırsanız misafir site fiyatını öder; payınız yalnız transfer tamamlanıp ödemesi alındığında hesabınıza yazılır. Misafir gelmezse (no-show) pay yazılmaz.')),
  'en' => array(
    array('– On account: On-account bookings are possible only up to the credit accumulated in your account; your account cannot go into debt.',
      '– On account: The agency price of the booking is debited to your account; nothing is paid in the vehicle. You can book on account even if your account has no credit; you pay the outstanding balance to Antalya Airport VIP.'),
    array('– Pay in vehicle: The guest pays in the vehicle. Your discount share is credited to your account only when the transfer is completed and paid. No share is credited for no-shows.',
      '– Pay in vehicle: The guest pays in the vehicle. For each booking you choose how to use the discount. If you give it to the guest, the guest pays the discounted price and nothing is credited to your account. If you take it as commission, the guest pays the website price and your share is credited to your account only when the transfer is completed and paid. No share is credited for no-shows.')),
  'de' => array(
    array('– Auf Rechnung: Buchungen auf Rechnung sind nur bis zur Höhe Ihres angesammelten Guthabens möglich; Ihr Konto kann nicht ins Minus gehen.',
      '– Auf Rechnung: Der Agenturpreis der Buchung wird Ihrem Konto belastet; im Fahrzeug wird nichts gezahlt. Buchungen auf Rechnung sind auch ohne Guthaben möglich; den offenen Betrag zahlen Sie an Antalya Airport VIP.'),
    array('– Zahlung im Fahrzeug: Der Gast zahlt im Fahrzeug. Ihr Rabattanteil wird Ihrem Konto nur gutgeschrieben, wenn der Transfer durchgeführt und bezahlt wurde. Bei Nichterscheinen (No-Show) gibt es keinen Anteil.',
      '– Zahlung im Fahrzeug: Der Gast zahlt im Fahrzeug. Bei jeder Buchung wählen Sie, wie der Rabatt verwendet wird. Geben Sie ihn an den Gast weiter, zahlt der Gast den rabattierten Preis und Ihrem Konto wird nichts gutgeschrieben. Nehmen Sie ihn als Provision, zahlt der Gast den Webpreis und Ihr Anteil wird Ihrem Konto nur gutgeschrieben, wenn der Transfer durchgeführt und bezahlt wurde. Bei Nichterscheinen (No-Show) gibt es keinen Anteil.')),
  'ru' => array(
    array('– По счёту: Брони по счёту возможны только в пределах накопленного на вашем счёте остатка; счёт не может уйти в минус.',
      '– По счёту: Цена брони для агентства записывается в долг на ваш счёт; оплаты в машине нет. Бронировать по счёту можно и без остатка на счёте; задолженность вы оплачиваете Antalya Airport VIP.'),
    array('– Оплата в машине: Гость платит в машине. Ваша доля скидки зачисляется на ваш счёт только после выполненного и оплаченного трансфера. При неявке гостя (no-show) доля не начисляется.',
      '– Оплата в машине: Гость платит в машине. Для каждой брони вы выбираете, как использовать скидку. Если вы отдаёте её гостю, гость платит цену со скидкой и на ваш счёт ничего не зачисляется. Если вы берёте её как комиссию, гость платит цену сайта, а ваша доля зачисляется на ваш счёт только после выполненного и оплаченного трансфера. При неявке гостя (no-show) доля не начисляется.')),
);
function aph_sozEskiVar($M) { if (is_array($M)) foreach (APH_SOZ_ESKI as $d => $L) foreach ($L as $c) if (strpos((string)($M[$d] ?? ''), $c[0]) !== false) return true; return false; }
// Doner: '' (eski madde yok) | 'yayin' | 'taslak' | 'taslakhazir' (taslak duzeltildi, yayindaki metin eski)
function aph_sozlesmeEski() {
  $D = aph_sozDosya('acenta'); $y = (int)$D['surum'] > 0 && aph_sozEskiVar($D['yayin']); $t = aph_sozEskiVar($D['taslak']);
  return $y ? (is_array($D['taslak']) && !$t ? 'taslakhazir' : 'yayin') : ($t ? 'taslak' : '');
}
function aph_sozlesmeEskiDuzelt() {
  $D = aph_sozDosya('acenta'); $M = is_array($D['taslak']) ? $D['taslak'] : ((int)$D['surum'] > 0 ? (array)$D['yayin'] : aph_sozlesmeTaslak('acenta'));
  foreach (APH_SOZ_ESKI as $d => $L) foreach ($L as $c) if (isset($M[$d])) $M[$d] = str_replace($c[0], $c[1], (string)$M[$d]);
  return aph_sozlesmeTaslakKaydet('acenta', $M);
}
// Uygulama API'leri icin ortak uc. $H: aph_oturum() hesabi. Doner: null (sozlesme islemi degil) ya da array(http, yanit)
// GET islem=sozlesme&dil= -> {ok, gerekli, surum, metin, kabul_surum, kabul_tarih} ; POST islem=sozlesme_kabul (surum) -> {ok} | 409 {hata:'surum', surum}
// Cagiran POST icin CSRF + kaynak denetimini once yapar. Kabul gerekirken diger islemler: 403 {hata:'sozlesme'} (aph_sozlesmeGerekli).
function aph_sozlesmeIslem($tip, $H, $islem, $post) {
  if ($islem !== 'sozlesme' && $islem !== 'sozlesme_kabul') return null;
  if (!is_array($H) || ($H['tip'] ?? '') !== $tip) return array(401, array('ok' => false, 'hata' => 'oturum'));
  if ($islem === 'sozlesme' && !$post) {
    $dil = isset($_GET['dil']) && is_string($_GET['dil']) && in_array($_GET['dil'], APH_SOZ_DIL[$tip], true) ? $_GET['dil'] : ($tip === 'acenta' && in_array($_GET['dil'] ?? '', APA_DIL_EK, true) ? 'en' : (string)($H['dil'] ?? 'tr')); // ek dillerde sozlesme Ingilizce gosterilir
    $S = aph_sozlesme($tip, $dil); $h = aph_hesap($H['hid']); $son = $h ? aph_sozlesmeSon($h) : null;
    return array(200, array('ok' => true, 'gerekli' => $h ? aph_sozlesmeGerekli($h) : false, 'surum' => $S ? $S['surum'] : 0, 'metin' => $S ? $S['metin'] : '', 'dil' => $S ? $S['dil'] : '',
      'kabul_surum' => $son ? (int)$son['surum'] : 0, 'kabul_tarih' => $son ? (string)$son['tarih'] : ''));
  }
  if ($islem === 'sozlesme_kabul' && $post) {
    $s = isset($_POST['surum']) && is_string($_POST['surum']) && preg_match('/^\d{1,6}$/', $_POST['surum']) ? (int)$_POST['surum'] : 0;
    $D = aph_sozDosya($tip);
    if ($s < 1 || $s !== (int)$D['surum']) return array(409, array('ok' => false, 'hata' => 'surum', 'surum' => (int)$D['surum']));
    if (!aph_sozlesmeKabul($H['hid'], $s)) return array(500, array('ok' => false, 'hata' => 'yazma'));
    apa_log('sozlesme kabul ' . $H['hid'] . ' v' . $s);
    return array(200, array('ok' => true, 'surum' => $s));
  }
  return array(400, array('ok' => false, 'hata' => 'islem'));
}
// Panel: kim hangi surumu ne zaman kabul etti
function aph_sozlesmeKabuller($tip) {
  $o = array();
  foreach (aph_liste($tip) as $h) $o[] = array('hid' => $h['hid'], 'ad' => (string)($h['ad'] ?? ''), 'aktif' => !empty($h['aktif']), 'kabuller' => array_values(array_filter((array)($h['sozlesme'] ?? array()), 'is_array')));
  return $o;
}
// Ilk TASLAK: yalniz sahibin verdigi kararlar (2026-12). Sahip kontrol edip / avukatina okutup duzenler; TASLAK basligi silinmeden yayinlanamaz.
function aph_sozlesmeVarsayilan($tip, $dil) {
  $T = array(
    'acenta' => array(
      'tr' => 'Antalya Airport VIP – Acenta Partner çalışma koşulları

1. Onay: Acenta Partner hesabı yalnız başvurunuz Antalya Airport VIP tarafından onaylandıktan sonra açılır.

2. Bilgi ve belgeler: Başvuruda verdiğiniz bilgi ve belgelerin doğru ve güncel olduğunu kabul edersiniz.

3. İndirim: Rezervasyonlarınızda site fiyatı üzerinden, Antalya Airport VIP’in belirlediği tek bir indirim oranı uygulanır.

4. Ödeme: Her rezervasyonda ödeme türünü siz seçersiniz: cari hesap ya da araçta ödeme.
– Araçta ödeme: Misafir ödemeyi araçta yapar. İndirimi nasıl kullanacağınızı her rezervasyonda siz seçersiniz. İndirimi misafire verirseniz misafir indirimli fiyatı öder ve hesabınıza pay yazılmaz. İndirim payını komisyon olarak alırsanız misafir site fiyatını öder; payınız yalnız transfer tamamlanıp ödemesi alındığında hesabınıza yazılır. Misafir gelmezse (no-show) pay yazılmaz.
– Cari hesap: Rezervasyonun acenta fiyatı hesabınıza borç yazılır; araçta ödeme alınmaz. Hesabınızda alacak olmasa da cari rezervasyon yapabilirsiniz; borcunuzu Antalya Airport VIP’e ödersiniz.

5. Ücretsiz bekleme: Havalimanında uçağın gerçek iniş saatinden sonra 60 dakika, otel ve adres alışlarında 15 dakika.

6. İptal: Alınış saatinden 12 saat öncesine kadar iptal ücretsizdir. Daha geç yapılan iptalde cari rezervasyonun ücreti iade edilmez.

7. Misafir gelmezse (no-show): Cari rezervasyonda ücret iade edilmez. Araçta ödemeli rezervasyonda indirim payı yazılmaz.

8. Değişiklik ve iptal talepleri: Taleplerinizi uygulama üzerinden iletirsiniz.

9. Güvenlik ve kalite: Transferin güvenliği ve kalitesi, transferi yapan firma ve sürücünün sorumluluğundadır.

10. Doğrudan iletişim yasağı: Antalya Airport VIP’i devre dışı bırakmak için sürücülerimizle doğrudan iletişime geçmezsiniz.

11. Gizlilik: Misafir bilgileri gizli tutulur ve yalnız transfer için kullanılır.

12. Sona erme: Kurallara uyulmazsa ortaklık her an sona erdirilebilir. Bunun dışında taraflardan her biri bildirimde bulunarak ortaklığı sona erdirebilir.

13. Koşullarda değişiklik: Bu koşullar değişirse yeni metni uygulamada yeniden onaylamanız gerekir.

14. Uygulanacak hukuk: Türkiye Cumhuriyeti hukuku uygulanır; Antalya mahkemeleri yetkilidir.

15. Veriler: Bilgileriniz ve belgeleriniz yasaların gerektirdiği şekilde saklanır.

İletişim: info@antalyaairportvip.com',
      'en' => 'Antalya Airport VIP – Agency Partner terms

1. Approval: An Agency Partner account is opened only after Antalya Airport VIP has approved your application.

2. Information and documents: You confirm that the information and documents you provided are true and up to date.

3. Discount: A single discount rate set by Antalya Airport VIP is applied to the website price of your bookings.

4. Payment: For each booking you choose the payment type: on account or pay in vehicle.
– Pay in vehicle: The guest pays in the vehicle. For each booking you choose how to use the discount. If you give it to the guest, the guest pays the discounted price and nothing is credited to your account. If you take it as commission, the guest pays the website price and your share is credited to your account only when the transfer is completed and paid. No share is credited for no-shows.
– On account: The agency price of the booking is debited to your account; nothing is paid in the vehicle. You can book on account even if your account has no credit; you pay the outstanding balance to Antalya Airport VIP.

5. Free waiting time: 60 minutes after the actual landing time at the airport; 15 minutes for hotel and address pick-ups.

6. Cancellation: Cancellation is free of charge until 12 hours before the pick-up time. For later cancellations the price of an on-account booking is not refunded.

7. Guest no-show: For on-account bookings the price is not refunded. For pay-in-vehicle bookings no discount share is credited.

8. Change and cancellation requests: You send your requests through the app.

9. Safety and quality: The safety and quality of the transfer are the responsibility of the company and driver performing it.

10. No direct contact: You do not contact our drivers directly in order to bypass Antalya Airport VIP.

11. Confidentiality: Guest data is kept confidential and used only for the transfer.

12. Termination: If the rules are broken, the partnership may be ended at any time. Otherwise either party may end the partnership by giving notice.

13. Changes to these terms: If these terms change, you must accept the new text again in the app.

14. Governing law: The law of the Republic of Türkiye applies; the courts of Antalya have jurisdiction.

15. Data: Your information and documents are kept as required by law.

Contact: info@antalyaairportvip.com',
      'de' => 'Antalya Airport VIP – Bedingungen für Agentur-Partner

1. Freigabe: Ein Agentur-Partner-Konto wird erst eröffnet, nachdem Antalya Airport VIP Ihre Bewerbung freigegeben hat.

2. Angaben und Unterlagen: Sie bestätigen, dass Ihre Angaben und Unterlagen wahr und aktuell sind.

3. Rabatt: Auf den Webpreis Ihrer Buchungen wird ein einheitlicher, von Antalya Airport VIP festgelegter Rabattsatz angewendet.

4. Zahlung: Bei jeder Buchung wählen Sie die Zahlungsart: auf Rechnung oder Zahlung im Fahrzeug.
– Zahlung im Fahrzeug: Der Gast zahlt im Fahrzeug. Bei jeder Buchung wählen Sie, wie der Rabatt verwendet wird. Geben Sie ihn an den Gast weiter, zahlt der Gast den rabattierten Preis und Ihrem Konto wird nichts gutgeschrieben. Nehmen Sie ihn als Provision, zahlt der Gast den Webpreis und Ihr Anteil wird Ihrem Konto nur gutgeschrieben, wenn der Transfer durchgeführt und bezahlt wurde. Bei Nichterscheinen (No-Show) gibt es keinen Anteil.
– Auf Rechnung: Der Agenturpreis der Buchung wird Ihrem Konto belastet; im Fahrzeug wird nichts gezahlt. Buchungen auf Rechnung sind auch ohne Guthaben möglich; den offenen Betrag zahlen Sie an Antalya Airport VIP.

5. Kostenlose Wartezeit: Am Flughafen 60 Minuten nach der tatsächlichen Landung; bei Abholung am Hotel oder an einer Adresse 15 Minuten.

6. Stornierung: Bis 12 Stunden vor der Abholzeit ist die Stornierung kostenlos. Bei späterer Stornierung wird der Preis einer Buchung auf Rechnung nicht erstattet.

7. Nichterscheinen des Gastes (No-Show): Bei Buchungen auf Rechnung wird der Preis nicht erstattet. Bei Zahlung im Fahrzeug wird kein Rabattanteil gutgeschrieben.

8. Änderungs- und Stornierungswünsche: Sie senden Ihre Wünsche über die App.

9. Sicherheit und Qualität: Für Sicherheit und Qualität des Transfers sind das durchführende Unternehmen und der Fahrer verantwortlich.

10. Kein direkter Kontakt: Sie kontaktieren unsere Fahrer nicht direkt, um Antalya Airport VIP zu umgehen.

11. Vertraulichkeit: Gästedaten werden vertraulich behandelt und nur für den Transfer verwendet.

12. Beendigung: Bei Regelverstößen kann die Partnerschaft jederzeit beendet werden. Ansonsten kann jede Seite die Partnerschaft durch Mitteilung beenden.

13. Änderungen dieser Bedingungen: Ändern sich diese Bedingungen, müssen Sie den neuen Text in der App erneut annehmen.

14. Anwendbares Recht: Es gilt das Recht der Republik Türkei; zuständig sind die Gerichte in Antalya.

15. Daten: Ihre Angaben und Unterlagen werden gemäß den gesetzlichen Vorgaben aufbewahrt.

Kontakt: info@antalyaairportvip.com',
      'ru' => 'Antalya Airport VIP – условия для агентств-партнёров

1. Одобрение: Аккаунт агентства-партнёра открывается только после одобрения вашей заявки компанией Antalya Airport VIP.

2. Сведения и документы: Вы подтверждаете, что предоставленные сведения и документы достоверны и актуальны.

3. Скидка: К цене сайта по вашим броням применяется единая ставка скидки, установленная Antalya Airport VIP.

4. Оплата: Для каждой брони вы выбираете способ оплаты: по счёту или оплата в машине.
– Оплата в машине: Гость платит в машине. Для каждой брони вы выбираете, как использовать скидку. Если вы отдаёте её гостю, гость платит цену со скидкой и на ваш счёт ничего не зачисляется. Если вы берёте её как комиссию, гость платит цену сайта, а ваша доля зачисляется на ваш счёт только после выполненного и оплаченного трансфера. При неявке гостя (no-show) доля не начисляется.
– По счёту: Цена брони для агентства записывается в долг на ваш счёт; оплаты в машине нет. Бронировать по счёту можно и без остатка на счёте; задолженность вы оплачиваете Antalya Airport VIP.

5. Бесплатное ожидание: в аэропорту 60 минут после фактической посадки; при подаче к отелю или по адресу 15 минут.

6. Отмена: Отмена бесплатна до 12 часов до времени подачи. При более поздней отмене стоимость брони по счёту не возвращается.

7. Неявка гостя (no-show): По брони по счёту стоимость не возвращается. По брони с оплатой в машине доля скидки не начисляется.

8. Запросы на изменение и отмену: Вы отправляете запросы через приложение.

9. Безопасность и качество: За безопасность и качество трансфера отвечают выполняющая его компания и водитель.

10. Запрет прямых контактов: Вы не связываетесь с нашими водителями напрямую, чтобы обойти Antalya Airport VIP.

11. Конфиденциальность: Данные гостей хранятся конфиденциально и используются только для трансфера.

12. Прекращение: При нарушении правил партнёрство может быть прекращено в любой момент. В остальных случаях каждая сторона может прекратить партнёрство, уведомив другую.

13. Изменение условий: Если условия изменятся, вам нужно снова принять новый текст в приложении.

14. Применимое право: Применяется право Турецкой Республики; споры рассматривают суды Антальи.

15. Данные: Ваши сведения и документы хранятся в соответствии с требованиями закона.

Контакт: info@antalyaairportvip.com'),
    'surucu' => array(
      'tr' => 'Antalya Airport VIP – Sürücü Partner çalışma koşulları

1. Onay: Sürücü Partner hesabı yalnız başvurunuz Antalya Airport VIP tarafından onaylandıktan sonra açılır.

2. Bilgi ve belgeler: Başvuruda verdiğiniz bilgi ve belgelerin doğru ve güncel olduğunu kabul edersiniz.

3. Ücret ve ödeme: Havuzdaki her iş için sabit bir ücret ödenir. Hak edişler, Sürücü Muhasebe bakiyesine göre haftalık ödenir.

4. İş alma: Havuzdaki bir işi ilk kabul eden sürücü alır.

5. Misafir bilgileri ve gizlilik: Misafirin iletişim bilgileri sürücü partnerlerle paylaşılmaz. Öğrendiğiniz misafir bilgilerini gizli tutarsınız.

6. U-ETDS: İşin U-ETDS bildirimini işi alan sürücünün kendi firması yapar.

7. Belgeler: Belgeleriniz geçerli olmalıdır. Süresi dolan belge, havuzdan iş almayı durdurur.

8. Güvenlik ve kalite: Transferin güvenliği ve kalitesi, transferi yapan firma ve sürücünün sorumluluğundadır. Geçerli ehliyet, sigorta (zorunlu trafik sigortası ve koltuk ferdi kaza sigortası) ve gerekli olduğu durumda D2 / SRC belgesi bulunmalıdır.

9. Ücretsiz bekleme: Havalimanında uçağın gerçek iniş saatinden sonra 60 dakika, otel ve adres alışlarında 15 dakika.

10. Davranış: Araç temiz olmalıdır. Alışta misafirin adının yazılı olduğu tabela kullanılır. Kıyafet düzgün olmalıdır. Araçta sigara ve alkol kullanılmaz.

11. Doğrudan iş yasağı: Misafirlere kendi kartınızı veya numaranızı vermezsiniz ve misafirlerimizden doğrudan iş almazsınız.

12. Sürücü gelmezse: Misafir 14 gün içinde şikâyette bulunabilir ve Antalya Airport VIP misafire ücret iadesi yapabilir. Bu tutar sorumlu sürücünün hesabına yazılabilir; her durumda Antalya Airport VIP karar verir.

13. Sona erme: Kurallara uyulmazsa ortaklık her an sona erdirilebilir. Bunun dışında taraflardan her biri bildirimde bulunarak ortaklığı sona erdirebilir.

14. Koşullarda değişiklik: Bu koşullar değişirse yeni metni uygulamada yeniden onaylamanız gerekir.

15. Uygulanacak hukuk: Türkiye Cumhuriyeti hukuku uygulanır; Antalya mahkemeleri yetkilidir.

16. Veriler: Bilgileriniz ve belgeleriniz yasaların gerektirdiği şekilde saklanır.

İletişim: info@antalyaairportvip.com',
      'en' => 'Antalya Airport VIP – Driver Partner terms

1. Approval: A Driver Partner account is opened only after Antalya Airport VIP has approved your application.

2. Information and documents: You confirm that the information and documents you provided are true and up to date.

3. Payout and payment: A fixed payout is paid for each job in the pool. Earnings are paid weekly based on the Driver Accounting balance.

4. Taking jobs: The first driver to accept a job in the pool gets it.

5. Guest data and confidentiality: Guests’ contact details are not shared with driver partners. You keep any guest information you learn confidential.

6. U-ETDS: The U-ETDS notification for a job is made by the company of the driver who takes the job.

7. Documents: Your documents must be valid. An expired document blocks taking jobs from the pool.

8. Safety and quality: The safety and quality of the transfer are the responsibility of the company and driver performing it. A valid driving licence, insurance (compulsory traffic insurance and seat personal accident insurance) and, where required, a D2 / SRC certificate are needed.

9. Free waiting time: 60 minutes after the actual landing time at the airport; 15 minutes for hotel and address pick-ups.

10. Conduct: The vehicle must be clean. A sign with the guest’s name is used at pick-up. Dress must be neat. No smoking and no alcohol in the vehicle.

11. No direct business: You do not give guests your own card or number and you do not take our guests directly.

12. Driver no-show: The guest may complain within 14 days and Antalya Airport VIP may refund the guest. The amount may be charged to the responsible driver’s account; Antalya Airport VIP decides in each case.

13. Termination: If the rules are broken, the partnership may be ended at any time. Otherwise either party may end the partnership by giving notice.

14. Changes to these terms: If these terms change, you must accept the new text again in the app.

15. Governing law: The law of the Republic of Türkiye applies; the courts of Antalya have jurisdiction.

16. Data: Your information and documents are kept as required by law.

Contact: info@antalyaairportvip.com'));
  $m = $T[$tip][$dil] ?? ''; return $m === '' ? '' : APH_SOZ_TASLAK . "\n\n" . $m;
}
