<?php
// Antalya Airport VIP – Acenta Partner / Surucu Partner basvuru alici (sayfalar: /acenta-partner.html, /surucu-partner.html ve EN/DE/RU karsiliklari).
// Yalniz POST (multipart) + iki zararsiz GET: ?islem=belirtec (form doldurma suresi belirteci), ?islem=limit (sunucunun yukleme sinirlari).
// Cevap her zaman JSON: {ok:true,id} ya da {ok:false,kod,hatalar:{alan:kod}}. Sayfa yonlendirmesi YOK. Arama motorlarina kapali (X-Robots-Tag).
// Kayit public_html DISINDA (aav-veri/partner/, bkz. aav-partner.php). Once kayit + belgeler yazilir, cevap gonderilir; e-posta ve WhatsApp bildirimi
// SONRA denenir: bildirim hatasi basvuruyu kaybettirmez, sonucu kayda (bildirim) ve bildirim.log'a yazilir.
// Rezervasyon formu, rezervasyon.php, yonetim/muhasebe/sofor/surucu ve aav-ortak.php DEGISMEZ (yalniz aav-ortak.php'deki yardimcilar kullanilir).
@ini_set('display_errors', '0');
@ini_set('zlib.output_compression', '0');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Cache-Control: no-store');
header('Referrer-Policy: same-origin');
require __DIR__ . '/aav-ortak.php';
require __DIR__ . '/aav-partner.php';
require __DIR__ . '/aav-partner-mail.php';

function apb_cik($a, $http = 200) { http_response_code($http); echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
function apb_hata($kod, $hatalar = array(), $http = 422) { apb_cik(array('ok' => false, 'kod' => $kod, 'hatalar' => (object)$hatalar), $http); }
function apb_bayt($v) { $v = trim((string)$v); if ($v === '') return 0; $n = (float)$v; $u = strtolower(substr($v, -1));
  return (int)($u === 'g' ? $n * 1073741824 : ($u === 'm' ? $n * 1048576 : ($u === 'k' ? $n * 1024 : $n))); }
function apb_metin($v, $cok) { // kontrol karakterleri temizlenir; tek satirda bosluklar birlesir
  if (!is_string($v)) return '';
  if (function_exists('mb_check_encoding') && !mb_check_encoding($v, 'UTF-8')) return '';
  $v = str_replace("\r\n", "\n", $v);
  $v = preg_replace($cok ? '/[\x00-\x09\x0B-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u', ' ', $v);
  if (!$cok) $v = preg_replace('/\s+/u', ' ', $v);
  return trim((string)$v);
}
$IP = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '0';
$islem = isset($_GET['islem']) && is_string($_GET['islem']) ? $_GET['islem'] : '';
$MET = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '';

if ($MET === 'GET' && $islem === 'limit') {
  apb_cik(array('upload_max_filesize' => (string)ini_get('upload_max_filesize'), 'post_max_size' => (string)ini_get('post_max_size'),
    'max_file_uploads' => (string)ini_get('max_file_uploads')));
}
if ($MET === 'GET' && $islem === 'belirtec') {
  $k = apa_gizli(); if ($k === '') apb_hata('sunucu', array(), 503);
  $t = time();
  apb_cik(array('ok' => true, 't' => $t, 's' => hash_hmac('sha256', 'form' . $t, $k),
    'post' => apb_bayt(ini_get('post_max_size')), 'dosya' => apb_bayt(ini_get('upload_max_filesize')), 'adet' => (int)ini_get('max_file_uploads')));
}
if ($MET !== 'POST') { header('Allow: POST'); apb_hata('yontem', array(), 405); }

// post_max_size asildiysa PHP $_POST ve $_FILES'i bos birakir
$CL = isset($_SERVER['CONTENT_LENGTH']) ? (int)$_SERVER['CONTENT_LENGTH'] : 0;
if (empty($_POST) && empty($_FILES) && $CL > 0) apb_hata('toplam', array(), 413);
if (empty($_POST)) apb_hata('eksik', array(), 400);

$tip = isset($_POST['tip']) && is_string($_POST['tip']) && isset(APA_TIP[$_POST['tip']]) ? $_POST['tip'] : '';
$dil = isset($_POST['dil']) && is_string($_POST['dil']) && in_array($_POST['dil'], APA_DIL, true) ? $_POST['dil'] : 'tr';
if ($tip === '') apb_hata('eksik', array('tip' => 'eksik'), 400);
// tuzak alan (gercek kullanici gormez): doluysa bot; basarili gibi cevap ver, hicbir sey kaydetme
if (isset($_POST['hp_web']) && $_POST['hp_web'] !== '') { apa_log('tuzak alan dolu (bot), kaydedilmedi: ' . $tip); apb_cik(array('ok' => true, 'id' => '')); }

// gonderim sikligi (IP ozeti, IPv6 /64; ham IP saklanmaz; sayaclar aav-veri/aav_rl/partner/ -> aylik yedege girmez):
// IP basina saatte en fazla 2, gunde 3 basvuru ve saatte 40 deneme; site geneli gunde en fazla 150 basvuru ve 300 MB belge; diskte 500 MB'tan az yer varsa kabul edilmez
// (rezervasyon kayitlarinin yazilacagi yer hicbir zaman partner belgeleriyle dolmasin).
const APB_SAAT = 2; const APB_GUN = 3; const APB_DENEME = 40; const APB_GUN_TOPLAM = 150; const APB_GUN_BAYT = 314572800; const APB_DISK_EN_AZ = 524288000;
function apb_sinir($ad, $v) { $e = getenv('AAV_PARTNER_' . $ad); return is_string($e) && ctype_digit($e) ? (int)$e : $v; } // yalniz sunucu ortam degiskeniyle (yerel deneme)
$now = time();
$IPO = apa_ipOzet($IP);
$LD = av_alt('aav_rl/partner'); $LY = $LD !== '' ? $LD . '/' . $IPO . '.json' : '';
if ($LD !== '' && mt_rand(1, 20) === 1) foreach ((array)glob($LD . '/*') as $f) if (is_file($f) && basename($f) !== 'index.html' && basename($f) !== '.htaccess' && @filemtime($f) < $now - 172800) @unlink($f); // 2 gunden eski sayaclar (.bak/.kilit dahil)
function apb_sayac($LY, $now) { $L = $LY !== '' ? av_oku($LY) : null; if (!is_array($L)) $L = array('s' => array(), 'd' => array());
  $L['s'] = array_values(array_filter((array)($L['s'] ?? array()), function ($t) use ($now) { return is_int($t) && $t > $now - 86400; }));
  $L['d'] = array_values(array_filter((array)($L['d'] ?? array()), function ($t) use ($now) { return is_int($t) && $t > $now - 3600; }));
  return $L; }
$LH = apa_kilit($LY); $L = apb_sayac($LY, $now);
$saat = count(array_filter($L['s'], function ($t) use ($now) { return $t > $now - 3600; }));
if ($saat >= APB_SAAT || count($L['s']) >= APB_GUN || count($L['d']) >= APB_DENEME) { apa_kilitBirak($LH); apb_hata('limit', array(), 429); }
$L['d'][] = $now; if ($LY !== '') av_yaz($LY, $L); apa_kilitBirak($LH);
$GD = apa_gizliDir();
$bos = $GD !== '' ? @disk_free_space($GD) : false;
if ($GD === '' || ($bos !== false && $bos - $CL < apb_sinir('DISK_EN_AZ', APB_DISK_EN_AZ))) { apa_log('disk az: basvuru kabul edilmedi'); apb_hata('mesgul', array(), 503); }
$BD = apa_dir('basvuru');
if ($BD === '') apb_hata('sunucu', array(), 503);
if (count((array)glob($BD . '/' . date('ymd') . '-*.json')) >= APB_GUN_TOPLAM) apb_hata('limit', array(), 429);

// form doldurma suresi belirteci (sayfa acildiktan sonra sunucudan alinir; en az 3 sn, en cok 2 gun)
$bt = isset($_POST['bt']) && is_string($_POST['bt']) && ctype_digit($_POST['bt']) ? (int)$_POST['bt'] : 0;
$bs = isset($_POST['bs']) && is_string($_POST['bs']) ? $_POST['bs'] : '';
$K = apa_gizli();
if ($K === '' || !$bt || !hash_equals(hash_hmac('sha256', 'form' . $bt, $K), $bs) || $bt > $now + 5 || $bt < $now - 172800) apb_hata('belirtec', array(), 400);
if ($now - $bt < 3) apb_hata('hizli', array(), 400);

// ---- alanlar
$H = array(); $A = array();
foreach (apa_sema($tip) as $ad => $s) {
  list($etiket, $zorunlu, $tur, $max) = $s;
  $v = apb_metin($_POST[$ad] ?? '', $tur === 'm');
  if ($v === '') { if ($zorunlu) $H[$ad] = 'eksik'; $A[$ad] = ''; continue; }
  if (av_len($v) > $max) { $H[$ad] = 'uzun'; continue; }
  if ($tur === 'e' && !apm_adresOk($v)) $H[$ad] = 'eposta';
  elseif ($tur === 'tel' && (!av_telOk($v) || strlen(preg_replace('/\D+/', '', $v)) < 7)) $H[$ad] = 'tel';
  elseif ($tur === 'u' && !preg_match('#^(https?://)?[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+(:\d+)?(/\S*)?$#i', $v)) $H[$ad] = 'gecersiz';
  elseif ($tur === 'n' && (!ctype_digit($v) || (int)$v < ($ad === 'deneyim' ? 0 : 1) || (int)$v > ($ad === 'deneyim' ? 70 : 999))) $H[$ad] = 'gecersiz';
  elseif ($ad === 'aylik' && !isset(APA_AYLIK[$v])) $H[$ad] = 'gecersiz';
  elseif ($ad === 'basvuru_tipi' && !in_array($v, array('sahis', 'sirket'), true)) $H[$ad] = 'gecersiz';
  $A[$ad] = $v;
}
$ARAC = array(); $BOL = array();
if ($tip === 'surucu') {
  if (($A['basvuru_tipi'] ?? '') === 'sirket' && ($A['firma'] ?? '') === '' && !isset($H['firma'])) $H['firma'] = 'eksik';
  if (($A['basvuru_tipi'] ?? '') === 'sahis') $A['firma'] = '';
  $b = isset($_POST['bolge']) && is_array($_POST['bolge']) ? $_POST['bolge'] : array();
  foreach ($b as $x) if (is_string($x) && isset(APA_BOLGE[$x]) && !in_array($x, $BOL, true)) $BOL[] = $x;
  $sat = 0; foreach (array_keys(APA_ARAC) as $k) { $x = $_POST['a_' . $k] ?? array(); if (is_array($x)) $sat = max($sat, count($x)); }
  if ($sat < 1) $H['a_marka.0'] = 'eksik';
  if ($sat > 5) { $H['a_marka.5'] = 'gecersiz'; $sat = 5; }
  $yilMax = (int)date('Y') + 1;
  for ($i = 0; $i < $sat; $i++) {
    $r = array();
    foreach (array_keys(APA_ARAC) as $k) {
      $x = $_POST['a_' . $k] ?? array(); $v = is_array($x) && isset($x[$i]) ? apb_metin($x[$i], false) : '';
      if ($v === '') { $H["a_$k.$i"] = 'eksik'; $r[$k] = ''; continue; }
      if ($k === 'marka' && av_len($v) > 80) $H["a_$k.$i"] = 'uzun';
      if ($k === 'yil' && (!ctype_digit($v) || (int)$v < 1980 || (int)$v > $yilMax)) $H["a_$k.$i"] = 'gecersiz';
      if ($k === 'koltuk' && (!ctype_digit($v) || (int)$v < 1 || (int)$v > 60)) $H["a_$k.$i"] = 'gecersiz';
      if ($k === 'plaka') { $v = av_upper($v); if (!preg_match('/^[0-9A-Z][0-9A-Z ]{2,10}[0-9A-Z]$/', $v)) $H["a_$k.$i"] = 'gecersiz'; }
      $r[$k] = $v;
    }
    $ARAC[] = $r;
  }
}

// ---- belgeler (finfo + dosya imzasi; yalniz jpg/png/webp/pdf)
function apb_dosyalar($ad) { // $_FILES[$ad] -> [[tmp, ad, boy, hata], ...]
  if (empty($_FILES[$ad]) || !is_array($_FILES[$ad])) return array();
  $f = $_FILES[$ad]; $o = array();
  if (is_array($f['name'])) { foreach ($f['name'] as $i => $n) { if (!is_string($n) || !is_string($f['tmp_name'][$i] ?? null)) continue; $o[] = array($f['tmp_name'][$i], $n, (int)($f['size'][$i] ?? 0), (int)($f['error'][$i] ?? UPLOAD_ERR_NO_FILE)); } }
  elseif (is_string($f['name']) && is_string($f['tmp_name'] ?? null)) $o[] = array($f['tmp_name'], $f['name'], (int)$f['size'], (int)$f['error']);
  return array_values(array_filter($o, function ($x) { return $x[3] !== UPLOAD_ERR_NO_FILE; }));
}
$MIME = APA_MIME;
$DOS = array(); $toplam = 0;
foreach (apa_belgeSema($tip) as $ad => $s) {
  list($etiket, $zorunlu, $enaz, $encok) = $s;
  $lst = apb_dosyalar($ad);
  if (count($lst) < $enaz) { $H[$ad] = $lst ? 'az' : 'eksik'; continue; }
  if (count($lst) > $encok) { $H[$ad] = 'cok'; continue; }
  foreach ($lst as $x) {
    list($tmp, $n, $boy, $err) = $x;
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) { $H[$ad] = 'buyuk'; break; }
    if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) { $H[$ad] = 'yukleme'; break; }
    $tur = apa_dosyaTuru($tmp);
    if ($tur === '') { $H[$ad] = 'tur'; break; }
    $boy = (int)@filesize($tmp);
    if ($boy < 100 || $boy > apa_sinir($tur)) { $H[$ad] = $boy < 100 ? 'tur' : 'buyuk'; break; }
    $toplam += $boy;
    $DOS[] = array($ad, $tmp, $tur, $boy, apa_orijinalAd($n));
  }
}
if (!isset($H['f_foto']) && $toplam > 60 * 1048576) $H['f_foto'] = 'buyuk';
if ($H) {
  $kod = 'eksik'; foreach (array('eksik', 'eposta', 'tel', 'gecersiz', 'uzun', 'az', 'cok', 'tur', 'buyuk', 'yukleme') as $k) if (in_array($k, $H, true)) { $kod = $k; break; }
  apb_hata($kod, $H);
}

// ---- gunluk belge butcesi (site geneli) + disk payi
$GY = $LD !== '' ? $LD . '/_gun-' . date('ymd') . '.json' : '';
$GH = apa_kilit($GY); $G = $GY !== '' ? av_oku($GY) : null; if (!is_array($G)) $G = array('bayt' => 0, 'yanit' => array());
$bos = @disk_free_space($GD);
if ((int)$G['bayt'] + $toplam > apb_sinir('GUN_BAYT', APB_GUN_BAYT) || ($bos !== false && $bos - $toplam < apb_sinir('DISK_EN_AZ', APB_DISK_EN_AZ))) { apa_kilitBirak($GH); apa_log('gunluk belge butcesi/disk siniri: basvuru kabul edilmedi'); apb_hata('mesgul', array(), 503); }
$G['bayt'] = (int)$G['bayt'] + $toplam; if ($GY !== '') av_yaz($GY, $G); apa_kilitBirak($GH);

// ---- kayit
$R = apa_yeniKayit($tip, $dil, $IPO);
for ($i = 0; $i < 3 && is_file(apa_kayitYol($R['id'])); $i++) $R['id'] = apa_yeniId();
$R['alanlar'] = $A; $R['araclar'] = $ARAC; $R['bolgeler'] = $BOL;
$bd = apa_belgeDir($R['id'], true);
if ($bd === '') apb_hata('sunucu', array(), 503);
foreach ($DOS as $x) {
  list($ad, $tmp, $tur, $boy, $orj) = $x;
  $dn = bin2hex(random_bytes(8)) . '.' . $tur;
  if (!@move_uploaded_file($tmp, $bd . '/' . $dn)) { apa_sil($R['id']); apb_hata('sunucu', array(), 500); }
  @chmod($bd . '/' . $dn, 0640);
  $R['dosyalar'][] = array('alan' => $ad, 'ad' => $dn, 'tur' => $MIME[$tur], 'boyut' => $boy, 'orijinal' => $orj, 'eklenme' => $R['tarih'], 'ekleyen' => 'başvuru formu');
}
if (!apa_kaydet($R)) { apa_sil($R['id']); apb_hata('sunucu', array(), 500); }
$LH = apa_kilit($LY); $L = apb_sayac($LY, $now); $L['s'][] = $now; if ($LY !== '') av_yaz($LY, $L); apa_kilitBirak($LH);
apa_log('basvuru ' . $R['id'] . ' ' . $tip . ' kaydedildi, belge ' . count($R['dosyalar']));

// ---- cevap simdi; bildirimler sonra (ziyaretci beklemez)
$cevap = json_encode(array('ok' => true, 'id' => $R['id']), JSON_UNESCAPED_SLASHES);
ignore_user_abort(true); @set_time_limit(90);
http_response_code(200); header('Content-Length: ' . strlen($cevap)); header('Connection: close');
echo $cevap;
if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
else { while (ob_get_level() > 0) @ob_end_flush(); flush(); }

$MA = apm_ayar();
$sat = function ($k, $v) { return '<tr><th align="left" style="padding:4px 10px 4px 0;vertical-align:top;color:#555">' . av_h($k) . '</th><td style="padding:4px 0">' . nl2br(av_h($v)) . '</td></tr>'; };
$tablo = ''; $duz = '';
foreach (apa_sema($tip) as $ad => $s) {
  $v = $A[$ad] ?? ''; if ($v === '') continue;
  if ($ad === 'basvuru_tipi') $v = $v === 'sirket' ? 'Şirket' : 'Şahıs';
  if ($ad === 'aylik') $v = APA_AYLIK[$v] ?? $v;
  $tablo .= $sat($s[0], $v); $duz .= $s[0] . ': ' . $v . "\n";
}
if ($BOL) { $v = implode(', ', array_map(function ($b) { return APA_BOLGE[$b]; }, $BOL)); $tablo .= $sat('Hizmet bölgeleri', $v); $duz .= "Hizmet bölgeleri: $v\n"; }
foreach ($ARAC as $i => $r) { $v = $r['marka'] . ' · ' . $r['yil'] . ' · ' . $r['koltuk'] . ' koltuk · ' . $r['plaka']; $tablo .= $sat('Araç ' . ($i + 1), $v); $duz .= 'Araç ' . ($i + 1) . ": $v\n"; }
$BS = apa_belgeSema($tip); $say = array();
foreach ($R['dosyalar'] as $d) $say[$d['alan']] = ($say[$d['alan']] ?? 0) + 1;
foreach ($say as $ad => $n) { $v = $n . ' dosya'; $tablo .= $sat($BS[$ad][0], $v); $duz .= $BS[$ad][0] . ": $v\n"; }
$link = apa_panelLink($R['id']); $tipAd = APA_TIP[$tip];
$html = '<div style="font-family:Arial,sans-serif;font-size:15px;color:#222"><h2 style="margin:0 0 6px">Yeni ' . av_h($tipAd) . ' başvurusu</h2>'
  . '<p style="margin:0 0 12px">No: <b>' . av_h($R['id']) . '</b> · ' . av_h($R['tarih']) . ' · Dil: ' . strtoupper($dil) . '</p><table cellspacing="0">' . $tablo . '</table>'
  . '<p style="margin:16px 0"><a href="' . av_h($link) . '" style="background:#5b2a86;color:#fff;padding:10px 16px;border-radius:8px;text-decoration:none">Başvuruyu panelde aç</a></p>'
  . '<p style="color:#777;font-size:12px">Belgeler bu e-postaya eklenmez; panelden görüntülenir.</p></div>';
$metin = "Yeni $tipAd başvurusu\nNo: {$R['id']} · {$R['tarih']} · Dil: " . strtoupper($dil) . "\n\n" . $duz . "\nPanel: $link\n";
$e1 = apm_gonder($MA['bildirim_eposta'], 'Yeni ' . $tipAd . ' başvurusu #' . $R['id'] . ' – ' . av_kes1(apa_basvuranAd($R), 60), $html, $metin, $A['eposta'] ?? '');
// basvurana kisa otomatik cevap (kendi dilinde)
$OY = array(
  'tr' => array('Başvurunuz alındı – Antalya Airport VIP', 'Merhaba,', '%s başvurunuz bize ulaştı (No: %s). Bilgilerinizi ve belgelerinizi inceledikten sonra sizinle telefon veya e-posta ile iletişime geçeceğiz.', 'Sorularınız için WhatsApp: +90 543 344 20 72', array('acenta' => 'Acenta Partner', 'surucu' => 'Sürücü Partner')),
  'en' => array('We have received your application – Antalya Airport VIP', 'Hello,', 'Your %s application has reached us (No: %s). We will review your details and documents and then contact you by phone or e-mail.', 'Questions? WhatsApp: +90 543 344 20 72', array('acenta' => 'Agency Partner', 'surucu' => 'Driver Partner')),
  'de' => array('Ihre Bewerbung ist eingegangen – Antalya Airport VIP', 'Guten Tag,', 'Ihre Bewerbung als %s ist bei uns eingegangen (Nr.: %s). Wir prüfen Ihre Angaben und Unterlagen und melden uns anschließend telefonisch oder per E-Mail.', 'Fragen? WhatsApp: +90 543 344 20 72', array('acenta' => 'Agentur-Partner', 'surucu' => 'Fahrer-Partner')),
  'ru' => array('Ваша заявка получена – Antalya Airport VIP', 'Здравствуйте!', 'Ваша заявка «%s» получена (№ %s). Мы проверим данные и документы и свяжемся с вами по телефону или электронной почте.', 'Вопросы? WhatsApp: +90 543 344 20 72', array('acenta' => 'Партнёрам-агентствам', 'surucu' => 'Партнёрам-водителям')),
);
// sabit metin (basvuranin adi ya da yazdigi hicbir sey yok); ayni adrese gunde en fazla 1, site geneli gunde en fazla APB_GUN_TOPLAM yanit
$o = $OY[$dil];
if (!$R['dosyalar']) $o[2] = str_replace(array('Bilgilerinizi ve belgelerinizi', 'your details and documents', 'Ihre Angaben und Unterlagen', 'данные и документы'), array('Bilgilerinizi', 'your details', 'Ihre Angaben', 'данные'), $o[2]); // acenta belgeyi sonra da verebilir
$p1 = $o[1]; $p2 = sprintf($o[2], $o[4][$tip], $R['id']);
$e2 = array(false, '', 'e-posta yok'); $yan = false;
if (($A['eposta'] ?? '') !== '') {
  $ah = substr(hash_hmac('sha256', strtolower($A['eposta']), apa_gizli() . 'eposta'), 0, 20);
  $GH = apa_kilit($GY); $G = $GY !== '' ? av_oku($GY) : null; if (!is_array($G)) $G = array('bayt' => 0, 'yanit' => array());
  $G['yanit'] = (array)($G['yanit'] ?? array());
  if (!in_array($ah, $G['yanit'], true) && count($G['yanit']) < APB_GUN_TOPLAM) { $G['yanit'][] = $ah; if ($GY !== '') av_yaz($GY, $G); $yan = true; } else $e2 = array(false, '', 'bugun bu adrese yanit gitti (atlandi)');
  apa_kilitBirak($GH);
}
if ($yan) $e2 = apm_gonder($A['eposta'], $o[0],
  '<div style="font-family:Arial,sans-serif;font-size:15px;color:#222"><p>' . av_h($p1) . '</p><p>' . av_h($p2) . '</p><p>' . av_h($o[3]) . '</p><p>Antalya Airport VIP<br>antalyaairportvip.com</p></div>',
  "$p1\n\n$p2\n\n{$o[3]}\n\nAntalya Airport VIP\nantalyaairportvip.com\n", $MA['gonderen']);
$w = apa_wa(apa_waMetin($R));
$KH = apa_kilit(apa_kayitYol($R['id'])); // panel ile ayni anda yazilmasin
$R2 = apa_kayit($R['id']); // bu arada panelden degistiyse onu koru; silindiyse yeniden yazma
if (is_array($R2)) { $R2['bildirim'] = array('eposta' => $e1[0] ? 'ok ' . $e1[1] : 'hata ' . substr($e1[2], 0, 200), 'yanit' => $e2[0] ? 'ok ' . $e2[1] : 'hata ' . substr($e2[2], 0, 200),
  'whatsapp' => $w[1], 't' => date('Y-m-d H:i:s')); apa_kaydet($R2); }
apa_kilitBirak($KH);
apa_log('bildirim ' . $R['id'] . ' eposta=' . ($e1[0] ? 'ok' : 'hata') . ' yanit=' . ($e2[0] ? 'ok' : 'hata') . ' whatsapp=' . ($w[0] ? 'ok' : $w[1]));
exit;
