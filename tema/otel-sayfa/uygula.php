<?php
// Otel tanitim sayfalari (sahibin istegi 2026-12-23): canli sitemap.xml ve robots.txt'ye BIR KEZ dokunur.
// Kullanim: php tema/otel-sayfa/uygula.php PUBLIC_HTML_DIZINI YEDEK_DIZINI      (isaret dosyasini otel-sayfa-calistir.sh koyar)
// Veri: tema/otel-sayfa/tablo.json (uretici kaynak/otel_olustur.py).
// Otel sayfalari ve bolge listeleri depodaki blog/, en|de|ru/blog/ klasorlerinden .cpanel.yml'deki cp satirlariyla gelir; bu betik onlara DOKUNMAZ.
//  1) sitemap.xml: degisen 48 bolge listesi + 4 oteller ana sayfasinin <lastmod>'u 2026-12-21 -> 2026-12-23 (adres TAM 1 kez ve eski tarihle varsa);
//     32 yeni bolge listesi adresi </urlset>'ten once eklenir (yoksa). Baska satira dokunulmaz. Sonucta her adres tam 1 kez, </urlset> tam 1 kez olmali.
//  2) robots.txt: "Sitemap: .../sitemap-gorseller.xml" satirinin (TAM 1 kez; yoksa ".../sitemap.xml" satirinin) ardina "Sitemap: .../sitemap-oteller.xml".
//     Yalniz sitemap-oteller.xml diskteyse. Diger satirlar AYNI.
// YA HEPSI YA HICBIRI: once tum denetimler (yeni sayfalar diskte, sitemap.xml'de her adres tam 1 kez ve lastmod beklenen degerde, robots.txt capasi)
// yapilir; biri bile tutmazsa HICBIR dosyaya yazilmaz, HATA yazilir, isaret konmaz (bir sonraki deploy'da yeniden denenir).
// Gereken yeni sayfalar diskte yoksa (kopya eksik) hicbir seye dokunulmaz.
// assets/app.js, data.js, .htaccess, PHP, form ve paneller DEGISMEZ. Gecici dosya hedefin yaninda, izinler korunur, rename + md5 dogrulama.
// Cikis: 0 sorunsuz (ya da zaten yapilmis), 2 hata var, 3 kullanim.
if ($argc < 3) { fwrite(STDERR, "kullanim: php uygula.php PUB BAK\n"); exit(3); }
$PUB = rtrim($argv[1], '/'); $BAK = rtrim($argv[2], '/');
$hata = [];
$T = json_decode((string)@file_get_contents(__DIR__ . '/tablo.json'), true);
if (!is_array($T) || ($T['surum'] ?? '') !== 'otel-sayfa-20261223' || empty($T['degisen']) || empty($T['yeni'])) { echo "HATA: tablo.json okunamadi; dokunulmadi\n"; exit(2); }
function oku($f) { return (is_file($f) && !is_link($f) && is_readable($f) && is_writable($f)) ? file_get_contents($f) : false; }
function yaz($f, $yeni, $rel) {
  global $BAK;
  $eski = file_get_contents($f); $t = $f . '.otelsayfa-yeni.' . getmypid();
  if (file_put_contents($t, $yeni) !== strlen($yeni) || md5_file($t) !== md5($yeni)) { @unlink($t); return 'gecici dosya yazilamadi'; }
  $hb = "$BAK/$rel"; if (!is_dir(dirname($hb))) @mkdir(dirname($hb), 0700, true);
  if (!is_file($hb) && (!copy($f, $hb) || md5_file($hb) !== md5($eski))) { @unlink($hb); @unlink($t); return 'yedek alinamadi'; }
  @chmod($t, fileperms($f) & 0777);
  if (!rename($t, $f)) { @unlink($t); return 'yerine konamadi'; }
  clearstatcache(); if (md5_file($f) !== md5($yeni)) { @copy($hb, $f); return 'diskte dogrulanamadi, yedek geri kondu'; }
  return '';
}
// 0) kopyalar diskte mi?
$eksik = 0;
foreach ($T['yeni'] as $l) { if (preg_match('#<loc>https://antalyaairportvip\.com(/[^<]+)</loc>#', $l, $m) && !is_file($PUB . $m[1])) $eksik++; }
if (!is_file("$PUB/sitemap-oteller.xml") || filesize("$PUB/sitemap-oteller.xml") < 100000) $eksik++;
if ($eksik) { echo "HATA: yeni sayfalar/sitemap-oteller.xml diskte eksik ($eksik); hicbir dosyaya dokunulmadi\n"; exit(2); }
// ---- ONCE HEPSINI DENETLE (hicbir dosyaya yazmadan). Tek bir denetim bile tutmazsa HICBIR dosyaya dokunulmaz.
// 1) sitemap.xml
$sm_d = 0; $sm_y = 0; $sm_z = 0; $ys = null;
$s = oku("$PUB/sitemap.xml");
if ($s === false || substr_count($s, '</urlset>') !== 1 || strpos($s, '<urlset') === false) $hata[] = 'sitemap.xml yok/okunamiyor/yazilamiyor ya da beklenen yapi yok';
else {
  $y = $s;
  foreach ($T['degisen'] as $u) {
    $c = substr_count($s, "<loc>$u</loc>");
    $e = "<loc>$u</loc><lastmod>{$T['lastmod_eski']}</lastmod>"; $n = "<loc>$u</loc><lastmod>{$T['lastmod_yeni']}</lastmod>";
    if ($c !== 1) { $hata[] = "sitemap.xml: $u " . ($c ? "$c kez var" : 'yok'); continue; }
    if (substr_count($s, $e) === 1) { $y = str_replace($e, $n, $y); $sm_d++; }
    elseif (substr_count($s, $n) === 1) $sm_z++;
    else $hata[] = "sitemap.xml: $u lastmod beklenen deger degil ({$T['lastmod_eski']} ya da {$T['lastmod_yeni']} olmali)";
  }
  $ek = '';
  foreach ($T['yeni'] as $l) {
    preg_match('#<loc>([^<]+)</loc>#', $l, $m); $c = substr_count($s, "<loc>{$m[1]}</loc>");
    if ($c === 0) { $ek .= $l . "\n"; $sm_y++; } elseif ($c === 1) $sm_z++; else $hata[] = "sitemap.xml: {$m[1]} $c kez var";
  }
  if (!$hata && ($sm_d || $sm_y)) {
    $y = str_replace('</urlset>', $ek . '</urlset>', $y);
    $tam = substr_count($y, '</urlset>') === 1 && strlen($y) === strlen($s) + strlen($ek);
    foreach (array_merge($T['degisen'], array_map(function ($l) { preg_match('#<loc>([^<]+)</loc>#', $l, $m); return $m[1]; }, $T['yeni'])) as $u)
      if (substr_count($y, "<loc>$u</loc>") !== 1) $tam = false;
    if (!$tam) $hata[] = 'sitemap.xml: yeni hali dogrulanamadi'; else $ys = $y;
  }
}
// 2) robots.txt
$b = $T['robots_yeni']; $a1 = $T['robots_sonra']; $a2 = 'Sitemap: https://antalyaairportvip.com/sitemap.xml'; $yr = null; $rz = false;
$r = oku("$PUB/robots.txt");
if ($r === false) $hata[] = 'robots.txt yok/okunamiyor/yazilamiyor';
else {
  $sat = explode("\n", $r); $i1 = []; $i2 = []; $nb = 0;
  foreach ($sat as $i => $x) { $x = rtrim($x, "\r"); if ($x === $a1) $i1[] = $i; if ($x === $a2) $i2[] = $i; if ($x === $b) $nb++; }
  $ia = count($i1) ? $i1 : $i2;
  if ($nb === 1 && substr_count($r, $b) === 1) $rz = true;
  elseif ($nb !== 0 || substr_count($r, $b) !== 0 || count($ia) !== 1) $hata[] = 'robots.txt: capa satiri tam 1 kez degil ya da yeni satir bozuk';
  else {
    $i = $ia[0]; $cr = substr($sat[$i], -1) === "\r" ? "\r" : '';
    array_splice($sat, $i + 1, 0, [$b . $cr]); $y = implode("\n", $sat);
    if (strlen($y) !== strlen($r) + strlen($b . $cr) + 1 || substr_count($y, $b) !== 1) $hata[] = 'robots.txt: yeni boy dogrulanamadi'; else $yr = $y;
  }
}
// ---- YAZ (yalniz hicbir denetim hata vermediyse). Ikinci yazim basarisiz olursa birincisi yedekten geri konur.
$sm_s = $ys === null ? ($hata ? 'dokunulmadi' : 'zaten') : 'degisti'; $rb = $yr === null ? ($rz ? 'zaten' : 'dokunulmadi') : 'eklendi';
if ($hata) { $sm_s = 'dokunulmadi'; $rb = 'dokunulmadi'; $sm_d = $sm_y = 0; }
else {
  if ($ys !== null) { $e = yaz("$PUB/sitemap.xml", $ys, 'sitemap.xml'); if ($e) { $hata[] = "sitemap.xml: $e"; $sm_s = 'dokunulmadi'; $yr = null; $rb = 'dokunulmadi'; } }
  if ($yr !== null) {
    $e = yaz("$PUB/robots.txt", $yr, 'robots.txt');
    if ($e) { $hata[] = "robots.txt: $e"; $rb = 'dokunulmadi';
      if ($ys !== null) { if (@copy("$BAK/sitemap.xml", "$PUB/sitemap.xml") && md5_file("$PUB/sitemap.xml") === md5($s)) $sm_s = 'yedekten geri kondu'; else $hata[] = 'sitemap.xml yedekten geri konamadi'; } }
  }
}
echo "sitemap.xml $sm_s (lastmod $sm_d, yeni $sm_y, zaten $sm_z); robots.txt $rb" . ($hata ? '; HATA: ' . implode(' | ', $hata) : '') . "\n";
exit($hata ? 2 : 0);
