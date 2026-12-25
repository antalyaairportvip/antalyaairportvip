<?php
// 6 bolge sayfasi (Belek, Lara, Kundu, Kemer, Side, Manavgat) x 4 dil (sahibin onayi 2026-12-25):
//  otel adlari -> kendi otel sayfasi, tam otel listesine baglanti, bolgeye ozel karsilama bolumu, 1-2 yeni SSS (FAQPage JSON-LD ile ayni metin),
//  listelerden yanlis/tekrar kayitlar cikar. sitemap.xml'de YALNIZ degisen sayfalarin <lastmod> tarihi yenilenir.
// Kullanim: php tema/bolge-guclendir/uygula.php PUBLIC_HTML YEDEK_DIZINI      Veri: tablo.json (uretici kaynak/bolge_guclendir.py, metinler metin.json)
// Dosya basina HEPSI YA DA HICBIRI: her capa tam 1 kez olmali, yoksa dosyaya dokunulmaz (HATA). Form, fiyatlar, app.js/data.js, ?v=, PHP, paneller DEGISMEZ.
// Cikis: 0 sorunsuz, 2 hata var, 3 kullanim.
if ($argc < 3) { fwrite(STDERR, "kullanim: php uygula.php PUB BAK\n"); exit(3); }
$PUB = rtrim($argv[1], '/'); $BAK = rtrim($argv[2], '/'); $hata = []; $deg = []; $zaten = 0; $sm = 0;
$T = json_decode((string)@file_get_contents(__DIR__ . '/tablo.json'), true);
if (!is_array($T) || ($T['surum'] ?? '') !== 'bolge-guclendir-20261225' || count($T['dosyalar'] ?? []) !== 24) { echo "HATA: tablo.json okunamadi; dokunulmadi\n"; exit(2); }
function oku($f) { return (is_file($f) && !is_link($f) && is_readable($f) && is_writable($f)) ? file_get_contents($f) : false; }
function yaz($f, $yeni, $rel) {
  global $BAK; $eski = file_get_contents($f); $t = $f . '.bolge-yeni.' . getmypid();
  if (file_put_contents($t, $yeni) !== strlen($yeni) || md5_file($t) !== md5($yeni)) { @unlink($t); return 'gecici dosya yazilamadi'; }
  $hb = "$BAK/$rel"; if (!is_dir(dirname($hb))) @mkdir(dirname($hb), 0700, true);
  if (!is_file($hb) && (!copy($f, $hb) || md5_file($hb) !== md5($eski))) { @unlink($hb); @unlink($t); return 'yedek alinamadi'; }
  @chmod($t, fileperms($f) & 0777);
  if (!rename($t, $f)) { @unlink($t); return 'yerine konamadi'; }
  clearstatcache(); if (md5_file($f) !== md5($yeni)) { @copy($hb, $f); return 'diskte dogrulanamadi, yedek geri kondu'; }
  return '';
}
function ld($s) { preg_match_all('#<script[^>]*type="application/ld\+json"[^>]*>(.*?)</script>#is', $s, $m); foreach ($m[1] as $j) if (json_decode($j) === null) return -1; return count($m[1]); }
function form($s) { $a = strpos($s, 'id="rezervasyon"'); $i = strpos($s, 'id="hhot-t"'); return ($a === false || $i === false || $a > $i) ? '' : md5(substr($s, $a, $i - $a)); } // rezervasyon formu bayt bayt ayni kalmali
foreach ($T['dosyalar'] as $rel => $cift) {
  $s = oku("$PUB/$rel"); if ($s === false) { $hata[] = "$rel yok/okunamiyor/yazilamiyor"; continue; }
  $n = 0; foreach ($cift as $c) if (substr_count($s, $c[1]) === 1) $n++;
  if ($n === count($cift)) { $zaten++; continue; }
  $y = $s; $neden = '';
  foreach ($cift as $j => $c) { $k = substr_count($y, $c[0]); if ($k !== 1) { $neden = 'capa ' . ($j + 1) . '/' . count($cift) . " $k kez"; break; } $y = str_replace($c[0], $c[1], $y); }
  if ($neden === '' && (ld($s) < 1 || ld($y) !== ld($s))) $neden = 'JSON-LD dogrulanamadi';
  if ($neden === '' && (form($s) === '' || form($s) !== form($y))) $neden = 'form bolumu degisecekti';
  if ($neden !== '') { $hata[] = "$rel: $neden; dokunulmadi"; continue; }
  $e = yaz("$PUB/$rel", $y, $rel); if ($e) $hata[] = "$rel: $e"; else $deg[] = $rel;
}
if ($deg) {
  $r = oku("$PUB/sitemap.xml"); $bugun = date('Y-m-d');
  if ($r === false) $hata[] = 'sitemap.xml yok/okunamiyor';
  else {
    $y = $r;
    foreach ($deg as $rel) {
      $y2 = preg_replace('#(<loc>https://antalyaairportvip\.com/' . preg_quote($rel, '#') . '</loc>\s*<lastmod>)\d{4}-\d\d-\d\d(?=</lastmod>)#', '${1}' . $bugun, $y, -1, $k);
      if ($k === 1) { $y = $y2; $sm++; } else $hata[] = "sitemap.xml: $rel $k kez";
    }
    if (strlen($y) !== strlen($r)) $hata[] = 'sitemap.xml: boy degisti; dokunulmadi';
    elseif ($y !== $r) { $e = yaz("$PUB/sitemap.xml", $y, 'sitemap.xml'); if ($e) $hata[] = "sitemap.xml: $e"; }
  }
}
echo 'degisen ' . count($deg) . " sayfa, zaten $zaten, sitemap tarihi $sm" . ($hata ? '; HATA ' . count($hata) . ': ' . implode(' | ', array_slice($hata, 0, 8)) : '') . "\n";
exit($hata ? 2 : 0);
