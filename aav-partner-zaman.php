<?php
// Antalya Airport VIP – Partner zamanlanmış görevleri (havuz). Çalıştıran: partner-zamanli.php (cPanel Cron, CLI ya da gizli anahtarlı HTTP)
// ve "sözde cron": Partner Yönetim / sürücü uygulaması isteklerinde en çok 5 dakikada bir, yanıttan sonra (apz_sozde).
// Görevler (her iş ve uyarı türü için bir kez; işaret: aav-veri/partner/zamanli/gonderildi.json):
//   acik3   – havuzdaki iş, alışa 3 saatten az kala hâlâ alınmadıysa: sahibe WhatsApp (apa_wa) + e-posta (ref, tarih/saat, panel bağlantısı; misafir verisi yok)
//   yak2    – alışa 2 saat kala işi alan havuz sürücüsüne bildirim: "Yaklaşan işiniz: <saat> <bölge→bölge>" (misafir verisi yok)
//   belge   – sürücünün belge geçerliliği AHV_BELGE_UYARI gün içinde bitiyorsa bir bildirim (belge + tarih başına bir kez)
// Aynı anda tek çalışma (flock, beklemez). Test modunda (AAV_PUSH_TEST=1) AAV_ZAMAN ile "şimdi" verilebilir; canlıda yok sayılır.
if (defined('AAV_PARTNER_ZAMAN')) return;
define('AAV_PARTNER_ZAMAN', 1);
require_once __DIR__ . '/aav-partner-havuz.php';

const APZ_SOZDE = 300;      // sözde cron en sık 5 dakikada bir
const APZ_ACIK = 3 * 3600;  // alınmamış iş uyarısı: alışa 3 saatten az kala
const APZ_ACIK_UYARI = false; // sahip 2026-12-24: tek bildirim yeter; 3 saat kala surucusuz is uyarisini VIP uygulamasi (aav-isler) verir. Acmak icin true.
const APZ_YAKIN = 2 * 3600; // sürücü hatırlatması: alışa 2 saat kala

function apz_simdi() { $e = getenv('AAV_ZAMAN'); return (getenv('AAV_PUSH_TEST') === '1' && is_string($e) && ctype_digit($e)) ? (int)$e : time(); }
function apz_dir() { return apa_dir('zamanli'); }
function apz_durum() { $d = apz_dir(); $a = $d !== '' ? av_oku($d . '/durum.json') : null; return is_array($a) ? $a + array('son' => '', 'kaynak' => '', 'ozet' => '', 'sozde' => 0) : array('son' => '', 'kaynak' => '', 'ozet' => '', 'sozde' => 0); }
// HTTP ile çalıştırma anahtarı (gizli dizinde; ilk kullanımda üretilir)
function apz_anahtar() {
  $d = apa_gizliDir(); if ($d === '') return '';
  $f = $d . '/zamanli.json'; $j = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null;
  if (is_array($j) && !empty($j['anahtar']) && preg_match('/^[a-f0-9]{40}$/', $j['anahtar'])) return $j['anahtar'];
  $K = apa_kilit($f); $j = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null;
  if (!is_array($j) || empty($j['anahtar'])) { $j = array('anahtar' => bin2hex(random_bytes(20))); $e = umask(0077); @file_put_contents($f, json_encode($j)); umask($e); @chmod($f, 0600); }
  apa_kilitBirak($K);
  return (string)$j['anahtar'];
}
// cPanel Cron Jobs'a eklenecek satır (her 10 dakika). php yolu: panel-pb-calistir.sh ile aynı sıra (CLI php).
function apz_phpYol() {
  $L = array('/usr/local/bin/php', '/usr/bin/php');
  $v = PHP_MAJOR_VERSION . PHP_MINOR_VERSION; $ea = '/opt/cpanel/ea-php' . $v . '/root/usr/bin/php';
  array_unshift($L, $ea);
  foreach ($L as $p) if (@is_file($p) && @is_executable($p)) return $p;
  return '/usr/local/bin/php';
}
function apz_cronSatiri() { return '*/10 * * * * ' . apz_phpYol() . ' ' . __DIR__ . '/partner-zamanli.php >/dev/null 2>&1'; }
function apz_cronUrl() { return APA_SITE . '/partner-zamanli.php?t=' . apz_anahtar(); }

// Tek çalışma. Doner: array('ok' => bool, 'mesgul' => bool, 'acik3' => n, 'yak2' => n, 'belge' => n)
function apz_calistir($kaynak = 'cron') {
  $d = apz_dir(); $o = array('ok' => false, 'mesgul' => false, 'acik3' => 0, 'yak2' => 0, 'belge' => 0);
  if ($d === '') return $o;
  $kh = @fopen($d . '/calis.kilit', 'c'); if (!$kh) return $o;
  if (!@flock($kh, LOCK_EX | LOCK_NB)) { fclose($kh); $o['mesgul'] = true; return $o; }
  @set_time_limit(120);
  $simdi = apz_simdi(); $gf = $d . '/gonderildi.json'; $G = av_oku($gf); if (!is_array($G)) $G = array();
  foreach ($G as $k => $t) if ((int)$t < $simdi - 14 * 86400) unset($G[$k]); // eski işaretler
  $isaret = function ($k) use (&$G, $gf, $simdi) { $G[$k] = $simdi; av_yaz($gf, $G); }; // her gönderimden hemen sonra yazılır (yarıda kesilse de tekrar gitmez)
  foreach (ahv_tumu(true) as $r) {
    $dr = ahv_durum($r); if ($dr === '' || in_array($r['durum'] ?? '', array('iptal', 'tamam', 'alindi'), true)) continue;
    $z = ahv_zaman($r); $kalan = $z - $simdi; if ($kalan <= 0) continue;
    $an = ahv_kimlik($r['token']) . ':' . (string)$r['tarih'] . ' ' . ahv_ozet($r)['saat'];
    if (APZ_ACIK_UYARI && $dr === 'acik' && $kalan <= APZ_ACIK && trim((string)($r['surucu_ad'] ?? '')) === '' && !isset($G['acik3:' . $an])) {
      $isaret('acik3:' . $an); apz_acikUyar($r, $kalan); $o['acik3']++;
    }
    $hid = (string)(ahv_p($r)['surucu'] ?? '');
    if ($dr === 'alindi' && $hid !== '' && $kalan <= APZ_YAKIN && !isset($G['yak2:' . $hid . ':' . $an])) {
      $isaret('yak2:' . $hid . ':' . $an); $oz = ahv_ozet($r);
      apu_olay($hid, array('tur' => 'yaklasan', 'tarih' => $oz['tarih'], 'saat' => $oz['saat'], 'rota' => $oz['nereden'] . ' → ' . $oz['nereye']), true); $o['yak2']++;
    }
  }
  foreach (aph_liste('surucu') as $h) {
    $hid = (string)($h['hid'] ?? ''); if (!ahv_hidOk($hid) || !aph_gecerli($h)) continue;
    $s = ahv_surucu($hid); if (!$s) continue; $L = array();
    foreach ($s['belge']['yakin'] as $x) { $k = 'belge:' . $hid . ':' . $x[0] . ':' . $x[1]; if (!isset($G[$k])) { $isaret($k); $L[] = $x; } }
    if ($L) { apu_olay($hid, array('tur' => 'belge', 'belgeler' => ahv_belgeJson($L)), true); $o['belge']++; }
  }
  $o['ok'] = true;
  $D = apz_durum(); $D['son'] = date('c', $simdi); $D['kaynak'] = $kaynak; $D['ozet'] = 'acik3 ' . $o['acik3'] . ', yak2 ' . $o['yak2'] . ', belge ' . $o['belge'];
  av_yaz($d . '/durum.json', $D);
  if ($o['acik3'] || $o['yak2'] || $o['belge']) apa_log('zamanli (' . $kaynak . '): ' . $D['ozet']);
  @flock($kh, LOCK_UN); fclose($kh);
  return $o;
}
// Alınmamış iş uyarısı (sahibe). Misafir verisi YOK.
function apz_acikUyar($r, $kalan) {
  $ref = (string)($r['ref'] ?? '') . ((int)($r['ayak_toplam'] ?? 1) > 1 ? ' (' . (int)$r['ayak'] . '/' . (int)$r['ayak_toplam'] . ')' : '');
  $oz = ahv_ozet($r); $zt = av_tarih((string)$r['tarih']) . ($oz['saat'] !== '' ? ' ' . $oz['saat'] : '');
  $link = APA_SITE . '/partner-yonetim.php?s=havuz'; $sa = max(0, (int)floor($kalan / 60));
  $w = apa_wa('⚠️ Havuz işi henüz alınmadı: ' . $ref . ' – ' . $zt . ' (' . intdiv($sa, 60) . ' sa ' . ($sa % 60) . ' dk kaldı) – ' . $oz['nereden'] . ' → ' . $oz['nereye'] . ' – Panel: ' . $link);
  $e = array(false);
  if (!function_exists('apm_gonder') && is_file(__DIR__ . '/aav-partner-mail.php')) require_once __DIR__ . '/aav-partner-mail.php';
  if (function_exists('apm_gonder')) {
    $MA = apm_ayar(); $p = ahv_p($r);
    $sat = array('Rezervasyon' => $ref, 'Tarih / saat' => $zt, 'Güzergâh' => $oz['nereden'] . ' → ' . $oz['nereye'], 'Havuz ücreti' => ahv_paraYaz($p['ucret'] ?? '', (string)($p['ucret_pb'] ?? 'TRY')));
    $tb = ''; $dz = '';
    foreach ($sat as $k => $v) { $tb .= '<tr><td style="padding:3px 10px 3px 0;color:#555">' . av_h($k) . '</td><td style="padding:3px 0"><b>' . av_h($v) . '</b></td></tr>'; $dz .= $k . ': ' . $v . "\n"; }
    $html = '<div style="font-family:Arial,sans-serif;font-size:15px;color:#222"><h2 style="margin:0 0 8px">Havuz işi henüz alınmadı</h2><p>Alışa 3 saatten az kaldı; başka sürücü ayarlayın ya da ücreti güncelleyin.</p><table cellspacing="0">' . $tb . '</table>'
      . '<p style="margin:16px 0"><a href="' . av_h($link) . '" style="background:#5b2a86;color:#fff;padding:10px 16px;border-radius:8px;text-decoration:none">Partner Yönetim – Havuz</a></p></div>';
    $e = apm_gonder($MA['bildirim_eposta'], 'Havuz işi alınmadı: ' . $ref . ' – ' . $zt, $html, "Havuz işi henüz alınmadı (alışa 3 saatten az kaldı)\n\n" . $dz . "\nPanel: $link\n");
  }
  apa_log('zamanli acik3 ' . ($r['ref'] ?? '') . ' whatsapp ' . $w[1] . ' eposta ' . (!empty($e[0]) ? 'ok' : 'hata'));
}
// Sözde cron: en çok APZ_SOZDE saniyede bir, yanıttan sonra çalışır (cron kurulmamışsa da uyarılar gider).
function apz_sozde() {
  $d = apz_dir(); if ($d === '') return;
  $f = $d . '/sozde.zaman'; $m = @filemtime($f);
  if ($m && time() - $m < APZ_SOZDE) return;
  $K = apa_kilit($f); clearstatcache(true, $f); $m = @filemtime($f);
  $git = !$m || time() - $m >= APZ_SOZDE; if ($git) @touch($f);
  apa_kilitBirak($K);
  if ($git) apu_sonra(function () { apz_calistir('sozde'); });
}
