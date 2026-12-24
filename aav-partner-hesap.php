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
// Onaylanmis basvurudan hesap. Doner: array('hid','kullanici','sifre' (duz, YALNIZ bir kez)) ya da hata durumunda array('hata' => metin)
function aph_olustur($basvuruId) {
  if (!apa_idOk($basvuruId)) return array('hata' => 'Başvuru bulunamadı.');
  $KH = apa_kilit(apa_kayitYol($basvuruId));
  $r = apa_kayit($basvuruId);
  if (!$r) { apa_kilitBirak($KH); return array('hata' => 'Başvuru bulunamadı.'); }
  if (($r['durum'] ?? '') !== 'onaylandi') { apa_kilitBirak($KH); return array('hata' => 'Hesap yalnız “Onaylandı” durumundaki başvuruya açılır.'); }
  if (!empty($r['hesap'])) { apa_kilitBirak($KH); return array('hata' => 'Bu başvurunun hesabı zaten var.'); }
  $tip = $r['tip'] ?? ''; if (!aph_tipOk($tip)) { apa_kilitBirak($KH); return array('hata' => 'Başvuru türü geçersiz.'); }
  $a = (array)($r['alanlar'] ?? array());
  $ad = $tip === 'acenta' ? trim((string)(($a['marka'] ?? '') !== '' ? $a['marka'] : ($a['firma'] ?? ''))) : trim((string)($a['ad'] ?? ''));
  if ($ad === '') $ad = apa_basvuranAd($r);
  $GK = apa_kilit(apa_dir('hesap') . '/kullanici'); // kullanici adi tekligi icin
  $kok = substr(aph_ascii($ad), 0, 10); if (strlen($kok) < 3) $kok = $tip;
  $kul = '';
  for ($i = 0; $i < 50 && $kul === ''; $i++) { $k = $kok . random_int(100, 999); if (!aph_kullaniciVar($k)) $kul = $k; }
  if ($kul === '') { apa_kilitBirak($GK); apa_kilitBirak($KH); return array('hata' => 'Kullanıcı adı üretilemedi.'); }
  $sifre = aph_sifreUret();
  $hid = ($tip === 'acenta' ? 'a' : 's') . date('ymd') . '-' . bin2hex(random_bytes(4));
  $h = array('hid' => $hid, 'tip' => $tip, 'basvuru_id' => $basvuruId, 'ad' => av_kes1($ad, 120), 'yetkili' => av_kes1((string)($a['yetkili'] ?? ''), 80),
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
    'tr' => array('acenta' => 'Acenta Partner uygulamanız hazır', 'surucu' => 'Sürücü Partner uygulamanız hazır', 'ac' => 'Uygulamayı açın (telefonunuzda “Ana ekrana ekle” ile uygulama olarak kurabilirsiniz)', 'k' => 'Kullanıcı adı', 's' => 'Şifre', 'n' => 'Şifrenizi kimseyle paylaşmayın.'),
    'en' => array('acenta' => 'Your Agency Partner app is ready', 'surucu' => 'Your Driver Partner app is ready', 'ac' => 'Open the app (on your phone use “Add to Home screen” to install it)', 'k' => 'Username', 's' => 'Password', 'n' => 'Do not share your password with anyone.'),
    'de' => array('acenta' => 'Ihre Agentur-Partner-App ist bereit', 'surucu' => 'Ihre Fahrer-Partner-App ist bereit', 'ac' => 'App öffnen (auf dem Handy mit „Zum Startbildschirm hinzufügen“ installieren)', 'k' => 'Benutzername', 's' => 'Passwort', 'n' => 'Geben Sie Ihr Passwort an niemanden weiter.'),
    'ru' => array('acenta' => 'Ваше приложение «Агентство-партнёр» готово', 'surucu' => 'Ваше приложение «Водитель-партнёр» готово', 'ac' => 'Откройте приложение (на телефоне: «Добавить на главный экран»)', 'k' => 'Логин', 's' => 'Пароль', 'n' => 'Никому не сообщайте свой пароль.'));
  $t = $T[$dil];
  return 'Antalya Airport VIP – ' . $t[$tip] . "\n\n" . $t['ac'] . ":\n" . $link . "\n\n" . $t['k'] . ': ' . $h['kullanici'] . "\n" . $t['s'] . ': ' . $sifre . "\n\n" . $t['n'];
}
