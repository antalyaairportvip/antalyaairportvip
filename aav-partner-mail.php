<?php
// Antalya Airport VIP – partner basvurulari icin e-posta gonderimi (partner-basvuru.php ve partner-yonetim.php kullanir).
// rezervasyon.php'deki SMTP istemcisinin ayni ayar anahtarlariyla kopyasidir (rezervasyon.php'ye DOKUNULMAZ).
// Bu dosyada SIFRE YOKTUR: sifre calisma aninda ayni klasordeki mail-ayar.php'den okunur (varsa):  <?php return array('smtp_sifre' => '...');
// SMTP olmazsa mail(), o da olmazsa sunucunun kendi postacisi (127.0.0.1:25) denenir. Hata olursa false doner; cagiran taraf kaydi kaybetmez.
if (defined('AAV_PARTNER_MAIL')) return;
define('AAV_PARTNER_MAIL', 1);

function apm_ayar() {
  static $A = null;
  if ($A !== null) return $A;
  $A = array(
    'gonderen'         => 'info@antalyaairportvip.com',
    'gonderen_ad'      => 'Antalya Airport VIP',
    'bildirim_eposta'  => 'info@antalyaairportvip.com', // yeni basvuru bildirimi buraya gelir
    'smtp_sunucu'      => 'mail.antalyaairportvip.com',
    'smtp_port'        => 465,
    'smtp_guvenlik'    => 'ssl', // 'ssl' (465) | 'tls' (587) | '' (sifresiz)
    'smtp_kullanici'   => 'info@antalyaairportvip.com',
    'smtp_sifre'       => '',
    'smtp_sertifika_yedek' => true,
    'smtp_dogrula'     => true,
    'smtp_yedek_adresler' => true,
  );
  $ek = @include __DIR__ . '/mail-ayar.php'; // varsa yukaridaki degerlerin uzerine yazar (rezervasyon.php ile ayni dosya)
  if (is_array($ek)) $A = array_merge($A, array_intersect_key($ek, $A));
  return $A;
}
function apm_b64($s) { return chunk_split(base64_encode($s), 76, "\r\n"); }
// RFC 2047: her kodlu sozcuk en fazla 75 karakter (45 bayt -> 60 base64 + 12); UTF-8 karakteri bolunmez; satirlar "\r\n " ile katlanir
function apm_baslik($s) {
  $s = (string)$s; $o = array(); $p = '';
  foreach (preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY) ?: str_split($s) as $c) { if (strlen($p . $c) > 45) { $o[] = $p; $p = ''; } $p .= $c; }
  if ($p !== '' || !$o) $o[] = $p;
  return implode("\r\n ", array_map(function ($x) { return '=?UTF-8?B?' . base64_encode($x) . '?='; }, $o));
}
function apm_adresOk($e) { return is_string($e) && strlen($e) <= 160 && !preg_match('/[\r\n<>,;"\s]/', $e) && filter_var($e, FILTER_VALIDATE_EMAIL) !== false; }
function apm_smtpVar($A) { return $A['smtp_sunucu'] !== '' && $A['smtp_sifre'] !== ''; }
function apm_adaylar($A) {
  $liste = array();
  $ekle = function ($h, $p, $g, $d, $sert) use (&$liste) {
    if ($h === '') return;
    foreach ($liste as $a) if ($a[0] === $h && $a[1] === (int)$p && $a[2] === $g && $a[3] === (bool)$d) return;
    $liste[] = array($h, (int)$p, $g, (bool)$d, (bool)$sert);
  };
  $h0 = $A['smtp_sunucu']; $p0 = (int)$A['smtp_port']; $g0 = $A['smtp_guvenlik']; $d0 = !empty($A['smtp_dogrula']);
  $ekle($h0, $p0, $g0, $d0, false);
  // Sertifika yedegi: rezervasyon.php ile AYNI davranis (mail-ayar.php'deki smtp_sertifika_yedek / smtp_dogrula ayarini izler); bilerek degistirilmedi.
  if ($d0 && !empty($A['smtp_sertifika_yedek'])) $ekle($h0, $p0, $g0, false, true); // yalniz sertifika hatasinda denenir
  if (!empty($A['smtp_yedek_adresler'])) {
    $alan = substr(strrchr($A['smtp_kullanici'] !== '' ? $A['smtp_kullanici'] : $A['gonderen'], '@'), 1);
    $ekle('localhost', 465, 'ssl', false, false);
    $ekle('localhost', 587, 'tls', false, false);
    if ($alan !== '') { $ekle('mail.' . $alan, 587, 'tls', true, false); $ekle('mail.' . $alan, 465, 'ssl', true, false); }
  }
  if (!empty($GLOBALS['apm_iyi'])) { // ayni istekte daha once calisan adres once denenir
    $i = $GLOBALS['apm_iyi']; $i[4] = false; $yeni = array($i);
    foreach ($liste as $a) if (!($a[0] === $i[0] && $a[1] === $i[1] && $a[2] === $i[2] && $a[3] === $i[3])) $yeni[] = $a;
    $liste = $yeni;
  }
  return $liste;
}
function apm_smtp($A, $kime, $tam, &$hata) {
  $guv = $A['smtp_guvenlik']; $dog = !empty($A['smtp_dogrula']);
  $ctx = stream_context_create(array('ssl' => array('verify_peer' => $dog, 'verify_peer_name' => $dog, 'allow_self_signed' => !$dog)));
  $fp = @stream_socket_client(($guv === 'ssl' ? 'ssl://' : 'tcp://') . $A['smtp_sunucu'] . ':' . (int)$A['smtp_port'], $en, $es, isset($A['_ct']) ? (int)$A['_ct'] : 10, STREAM_CLIENT_CONNECT, $ctx);
  if (!$fp) { $hata = 'SMTP baglanti kurulamadi: ' . $es . ' (' . $en . ')'; return false; }
  stream_set_timeout($fp, 15);
  $oku = function () use ($fp) { $r = ''; while (($l = fgets($fp, 2048)) !== false) { $r .= $l; if (strlen($l) < 4 || $l[3] === ' ') break; } return $r; };
  $komut = function ($c, $kod) use ($fp, $oku, &$hata) {
    if ($c !== null) fwrite($fp, $c . "\r\n");
    $r = $oku();
    if (strpos($r, (string)$kod) !== 0) { $hata = 'SMTP: ' . trim(($c !== null && preg_match('/^(EHLO|STARTTLS|MAIL FROM|RCPT TO|DATA)/', $c) ? $c . ' -> ' : '') . $r); return false; }
    return true;
  };
  $ad = !empty($_SERVER['SERVER_NAME']) ? preg_replace('/[^A-Za-z0-9.\-]/', '', $_SERVER['SERVER_NAME']) : 'localhost';
  $ok = $komut(null, 220) && $komut('EHLO ' . $ad, 250);
  if ($ok && $guv === 'tls') {
    $ok = $komut('STARTTLS', 220);
    if ($ok && !@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) { $hata = 'SMTP: STARTTLS baslatilamadi'; $ok = false; }
    if ($ok) $ok = $komut('EHLO ' . $ad, 250);
  }
  if ($ok && $A['smtp_kullanici'] !== '') {
    $ok = $komut('AUTH LOGIN', 334) && $komut(base64_encode($A['smtp_kullanici']), 334) && $komut(base64_encode($A['smtp_sifre']), 235);
    if (!$ok) $hata = 'SMTP kimlik dogrulama basarisiz: ' . $hata;
  }
  $ok = $ok && $komut('MAIL FROM:<' . $A['gonderen'] . '>', 250) && $komut('RCPT TO:<' . $kime . '>', 250);
  if ($ok) { $ok = $komut('DATA', 354); if ($ok) { fwrite($fp, preg_replace('/^\./m', '..', $tam) . "\r\n.\r\n"); $ok = $komut(null, 250); } }
  @fwrite($fp, "QUIT\r\n"); @fclose($fp);
  return $ok;
}
// Doner: array(basari, yontem, hata). Eklenti yok (yalniz metin + HTML).
function apm_gonder($kime, $konu, $html, $metin, $yanitla = '') {
  $A = apm_ayar();
  if (!apm_adresOk($kime)) return array(false, '', 'gecersiz alici');
  if ($yanitla !== '' && !apm_adresOk($yanitla)) $yanitla = '';
  $b = '=_alt_' . bin2hex(random_bytes(8));
  $alan = substr(strrchr($A['gonderen'], '@'), 1);
  $hd = array(
    'From: ' . apm_baslik($A['gonderen_ad']) . ' <' . $A['gonderen'] . '>',
    'Reply-To: ' . ($yanitla !== '' ? $yanitla : $A['gonderen']),
    'MIME-Version: 1.0',
    'Date: ' . date('r'),
    'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $alan . '>',
    'X-Mailer: AntalyaAirportVIP',
    'Content-Type: multipart/alternative; boundary="' . $b . '"',
  );
  $g = "--$b\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . apm_b64($metin)
     . "--$b\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . apm_b64($html) . "--$b--\r\n";
  $tam = implode("\r\n", $hd) . "\r\nTo: " . $kime . "\r\nSubject: " . apm_baslik($konu) . "\r\n\r\n" . $g;
  $smtpHata = '';
  if (apm_smtpVar($A) && empty($GLOBALS['apm_olu'])) {
    $hatalar = array(); $sertOnce = false; $sadeceBaglanti = true;
    foreach (apm_adaylar($A) as $a) {
      if ($a[4] && !$sertOnce) continue;
      $y = $A; $y['smtp_sunucu'] = $a[0]; $y['smtp_port'] = $a[1]; $y['smtp_guvenlik'] = $a[2]; $y['smtp_dogrula'] = $a[3];
      $y['_ct'] = ($a[0] === $A['smtp_sunucu'] && $a[1] === (int)$A['smtp_port']) ? 8 : 4;
      $h = '';
      if (apm_smtp($y, $kime, $tam, $h)) { $GLOBALS['apm_iyi'] = $a; return array(true, 'smtp ' . $a[0] . ':' . $a[1], trim(implode(' ; ', $hatalar))); }
      $hatalar[] = $a[0] . ':' . $a[1] . ' -> ' . $h;
      if (strpos($h, 'SMTP baglanti kurulamadi') !== 0) $sadeceBaglanti = false;
      if (stripos($h, 'kimlik dogrulama') !== false) { $sadeceBaglanti = false; break; }
      $sertOnce = (bool)preg_match('/SMTP baglanti kurulamadi: *\(0\)|certificate/i', $h);
    }
    $smtpHata = implode(' ; ', $hatalar);
    if ($sadeceBaglanti) $GLOBALS['apm_olu'] = true; // hicbir adrese baglanilamadi: ayni istekte bir daha bekletme
  } else $smtpHata = apm_smtpVar($A) ? 'SMTP onceki denemede ulasilamadi' : 'SMTP ayarlanmamis (mail-ayar.php icinde smtp_sifre yok)';
  $mailAcik = function_exists('mail') && !in_array('mail', array_map('trim', explode(',', (string)ini_get('disable_functions'))), true);
  $ek = '';
  if ($mailAcik) {
    $e = @mail($kime, apm_baslik($konu), $g, implode("\r\n", $hd), '-f' . $A['gonderen']);
    if ($e) return array(true, 'mail', $smtpHata);
    $ek = ' | mail() false';
  } else $ek = ' | mail() kapali';
  if (empty($GLOBALS['apm_lh_olu'])) {
    $y = $A; $y['smtp_sunucu'] = '127.0.0.1'; $y['smtp_port'] = 25; $y['smtp_guvenlik'] = ''; $y['smtp_kullanici'] = ''; $y['_ct'] = 3;
    $lh = '';
    if (apm_smtp($y, $kime, $tam, $lh)) return array(true, 'localhost-smtp', trim($smtpHata . $ek));
    if (strpos($lh, 'SMTP baglanti kurulamadi') === 0) $GLOBALS['apm_lh_olu'] = true;
    $ek .= ' | localhost:25 ' . $lh;
  }
  return array(false, '', trim($smtpHata . $ek));
}
