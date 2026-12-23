<?php
// Otel tanitim sayfalari (sahibin istegi 2026-12-23): canli sitemap.xml ve robots.txt'ye BIR KEZ dokunur.
// Kullanim: php tema/otel-sayfa/uygula.php PUBLIC_HTML_DIZINI YEDEK_DIZINI      (isaret dosyasini otel-sayfa-calistir.sh koyar)
// Veri: tema/otel-sayfa/tablo.json (uretici kaynak/otel_olustur.py).
// Otel sayfalari ve bolge listeleri depodaki blog/, en|de|ru/blog/ klasorlerinden .cpanel.yml'deki cp satirlariyla gelir; bu betik onlara DOKUNMAZ.
//  1) sitemap.xml: degisen 48 bolge listesi + 4 oteller ana sayfasinin <lastmod>'u 2026-12-21 -> 2026-12-23 (adres TAM 1 kez ve eski tarihle varsa);
//     32 yeni bolge listesi adresi </urlset>'ten once eklenir (yoksa). Baska satira dokunulmaz. Sonucta her adres tam 1 kez, </urlset> tam 1 kez olmali.
//  2) robots.txt: "Sitemap: .../sitemap-gorseller.xml" satirinin (TAM 1 kez; yoksa ".../sitemap.xml" satirinin) ardina "Sitemap: .../sitemap-oteller.xml".
//     Yalniz sitemap-oteller.xml diskteyse. Diger satirlar AYNI.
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
// 1) sitemap.xml
$sm_d = 0; $sm_y = 0; $sm_z = 0; $sm_s = 'degismedi';
$s = oku("$PUB/sitemap.xml");
if ($s === false || substr_count($s, '</urlset>') !== 1 || strpos($s, '<urlset') === false) $hata[] = 'sitemap.xml yok/okunamiyor ya da beklenen yapi yok; dokunulmadi';
else {
  $y = $s; $bozuk = 0;
  foreach ($T['degisen'] as $u) {
    $e = "<loc>$u</loc><lastmod>{$T['lastmod_eski']}</lastmod>"; $n = "<loc>$u</loc><lastmod>{$T['lastmod_yeni']}</lastmod>";
    $c = substr_count($y, "<loc>$u</loc>");
    if ($c === 1 && substr_count($y, $e) === 1) { $y = str_replace($e, $n, $y); $sm_d++; }
    elseif ($c === 1 && substr_count($y, $n) === 1) $sm_z++;
    elseif ($c > 1) $bozuk++;
  }
  $ek = '';
  foreach ($T['yeni'] as $l) {
    preg_match('#<loc>([^<]+)</loc>#', $l, $m); $c = substr_count($y, "<loc>{$m[1]}</loc>");
    if ($c === 0) { $ek .= $l . "\n"; $sm_y++; } elseif ($c === 1) $sm_z++; else $bozuk++;
  }
  if ($bozuk) $hata[] = "sitemap.xml: $bozuk adres birden cok kez var; dokunulmadi";
  elseif ($y !== $s || $ek !== '') {
    $y = str_replace('</urlset>', $ek . '</urlset>', $y);
    $tam = substr_count($y, '</urlset>') === 1 && strlen($y) === strlen($s) + strlen($ek);
    foreach (array_merge($T['degisen'], []) as $u) if (substr_count($s, "<loc>$u</loc>") === 1 && substr_count($y, "<loc>$u</loc>") !== 1) $tam = false;
    if (!$tam) $hata[] = 'sitemap.xml: yeni hali dogrulanamadi; dokunulmadi';
    else { $e = yaz("$PUB/sitemap.xml", $y, 'sitemap.xml'); if ($e) $hata[] = "sitemap.xml: $e"; else $sm_s = 'degisti'; }
  } else $sm_s = 'zaten';
}
// 2) robots.txt
$rb = 'degismedi'; $b = $T['robots_yeni']; $a1 = $T['robots_sonra']; $a2 = 'Sitemap: https://antalyaairportvip.com/sitemap.xml';
$r = oku("$PUB/robots.txt");
if ($r === false) $hata[] = 'robots.txt yok/okunamiyor/yazilamiyor';
else {
  $sat = explode("\n", $r); $i1 = []; $i2 = []; $nb = 0;
  foreach ($sat as $i => $x) { $x = rtrim($x, "\r"); if ($x === $a1) $i1[] = $i; if ($x === $a2) $i2[] = $i; if ($x === $b) $nb++; }
  $ia = count($i1) ? $i1 : $i2;
  if ($nb === 1 && substr_count($r, $b) === 1) $rb = 'zaten';
  elseif ($nb !== 0 || substr_count($r, $b) !== 0 || count($ia) !== 1) $hata[] = 'robots.txt: capa satiri tam 1 kez degil ya da yeni satir bozuk; dokunulmadi';
  else {
    $i = $ia[0]; $cr = substr($sat[$i], -1) === "\r" ? "\r" : '';
    array_splice($sat, $i + 1, 0, [$b . $cr]); $y = implode("\n", $sat);
    if (strlen($y) !== strlen($r) + strlen($b . $cr) + 1 || substr_count($y, $b) !== 1) $hata[] = 'robots.txt: yeni boy dogrulanamadi; dokunulmadi';
    else { $e = yaz("$PUB/robots.txt", $y, 'robots.txt'); if ($e) $hata[] = "robots.txt: $e"; else $rb = 'eklendi'; }
  }
}
echo "sitemap.xml $sm_s (lastmod $sm_d, yeni $sm_y, zaten $sm_z); robots.txt $rb" . ($hata ? '; HATA: ' . implode(' | ', $hata) : '') . "\n";
exit($hata ? 2 : 0);
