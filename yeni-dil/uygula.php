<?php
/* Yeni site dilleri (sahibin istegi 2026-12-28; ilk dil Lehce /pl/). php yeni-dil/uygula.php <public_html> <yedek klasoru>   (yeni-dil-calistir.sh, HER deploy'da, idempotent)
   Veri: yeni-dil/tablo.json -> her dil icin [yeni adres, tr, en, de, ru]. Sayfalar: depodaki <dil>/ klasoru (uretici kaynak/yeni-dil/).
   Dil basina sira: 1) assets/dil/<dil>.js + ortak.js  2) <dil>/*.html (app.js, data.js, tema.css anahtarlari canlidaki Ingilizce karsiligindan alinir)
   3) TR/EN/DE/RU karsiliklarina yalniz iki ek: <link rel="alternate" hreflang="<dil>"> (x-default'tan once) + dil dugmesi (RU'dan / son dilden sonra)
   4) sitemap.xml: yeni adresler + ayni gruptaki 4 adrese hreflang satiri.
   1-2 eksiksiz bitmezse 3-4'e GECILMEZ (olmayan sayfaya baglanti verilmez). Capa tam 1 kez degilse o dosyaya dokunulmaz, HATA.
   Form, fiyat, metin, app.js/data.js, PHP, paneller, .htaccess, yonlendirmeler DEGISMEZ. Cikis: 0 sorunsuz, 2 hata. */
error_reporting(E_ALL); ini_set('display_errors', '1');
if ($argc < 3) { echo "kullanim: php uygula.php PUBLIC_HTML YEDEK\n"; exit(3); }
$PUB = rtrim($argv[1], '/'); $BAK = rtrim($argv[2], '/'); $DEPO = dirname(__DIR__); $U = 'https://antalyaairportvip.com';
$T = json_decode((string)@file_get_contents(__DIR__ . '/tablo.json'), true);
if (!is_array($T) || empty($T['diller'])) { echo "HATA: yeni-dil/tablo.json okunamadi; dokunulmadi\n"; exit(2); }
$hata = []; $ozet = [];

function dosya($u) { return substr($u, -1) === '/' ? $u . 'index.html' : $u; }
function yaz($rel, $yeni) { // '' = tamam, null = zaten ayni, metin = hata
  global $PUB, $BAK; $f = $PUB . $rel; $var = is_file($f);
  if (is_link($f)) return 'sembolik baglanti';
  $eski = $var ? file_get_contents($f) : null; if ($eski === $yeni) return null;
  $d = dirname($f); if (!is_dir($d) && !@mkdir($d, 0755, true)) return 'klasor acilamadi';
  $t = "$f.yenidil-yeni." . getmypid(); $m = $var ? (fileperms($f) & 0777) : 0644;
  if (@file_put_contents($t, $yeni) !== strlen($yeni) || md5_file($t) !== md5($yeni)) { @unlink($t); return 'gecici dosya yazilamadi'; }
  if ($var) { $y = $BAK . $rel; if (!is_dir(dirname($y))) @mkdir(dirname($y), 0700, true);
    if (!is_file($y) && (!@copy($f, $y) || md5_file($y) !== md5($eski))) { @unlink($t); return 'yedek alinamadi'; } }
  @chmod($t, $m); if (!@rename($t, $f)) { @unlink($t); return 'yerine konamadi'; }
  clearstatcache(); if (md5_file($f) !== md5($yeni)) { if ($var) file_put_contents($f, $eski); return 'diskte dogrulanamadi, eskisi geri kondu'; }
  return '';
}
function anahtar($s) { // sayfadaki ortak dosya anahtarlari (her biri tam 1 kez olmali)
  $o = []; foreach (['app' => '#/assets/app\.js\?v=([0-9a-z]+)"#', 'data' => '#/assets/data\.js\?v=([0-9a-z]+)"#'] as $k => $r) { if (preg_match_all($r, $s, $m) !== 1) return null; $o[$k] = $m[1][0]; }
  $o['tema'] = preg_match_all('#/yd/tema\.css\?v=([0-9a-z]+)"#', $s, $m) === 1 ? $m[1][0] : ''; return $o;
}

$onceki = 'ru'; // dugme, bir onceki dilin dugmesinden sonra gelir
foreach ($T['diller'] as $l => $D) {
  $h0 = count($hata); $n = ['js' => 0, 'sayfa' => 0, 'ek' => 0];
  if (!preg_match('/^[a-z]{2}$/', $l) || count($D['sayfa']) < 2) { $hata[] = "$l: tablo bozuk"; continue; }
  // 1) dil dosyalari
  $JS = [];
  foreach ([$l, 'ortak'] as $j) { $s = (string)@file_get_contents(__DIR__ . "/js/$j.js"); if (strlen($s) < 500) { $hata[] = "$l: yeni-dil/js/$j.js eksik"; continue; }
    $JS[$j] = substr(md5($s), 0, 8); $e = yaz("/assets/dil/$j.js", $s); if ($e) $hata[] = "assets/dil/$j.js: $e"; elseif ($e === '') $n['js']++; }
  if (count($hata) > $h0) continue;
  // 2) sayfalar: once hepsi hazirlanir, sonra yazilir
  $Y = [];
  foreach ($D['sayfa'] as $r) {
    list($yeni, $tr, $en, $de, $ru) = $r; $s = (string)@file_get_contents($DEPO . dosya($yeni)); $k = anahtar((string)@file_get_contents($PUB . dosya($en)));
    if (strlen($s) < 5000 || strpos($s, '<html lang="' . $l . '">') === false || substr_count($s, '<link rel="canonical" href="' . $U . $yeni . '">') !== 1 || substr(rtrim($s), -7) !== '</html>') { $hata[] = "depoda $yeni eksik/bozuk"; continue; }
    if (!$k) { $hata[] = "$en: app.js/data.js anahtari okunamadi"; continue; }
    foreach ([$l, 'ortak'] as $j) if (substr_count($s, "/assets/dil/$j.js?v={$JS[$j]}\"") !== 1) { $hata[] = "$yeni: dil/$j.js anahtari tutmuyor"; continue 2; }
    foreach (['tr' => $tr, 'en' => $en, 'de' => $de, 'ru' => $ru, $l => $yeni, 'x-default' => $tr] as $a => $b) if (substr_count($s, '<link rel="alternate" hreflang="' . $a . '" href="' . $U . $b . '">') !== 1) { $hata[] = "$yeni: hreflang $a tablo ile ayni degil"; continue 2; }
    $s = preg_replace(['#/assets/app\.js\?v=[0-9a-z]+"#', '#/assets/data\.js\?v=[0-9a-z]+"#'], ["/assets/app.js?v={$k['app']}\"", "/assets/data.js?v={$k['data']}\""], $s);
    if ($k['tema'] !== '') $s = preg_replace('#/yd/tema\.css\?v=[0-9a-z]+"#', "/yd/tema.css?v={$k['tema']}\"", $s);
    $Y[$yeni] = $s;
  }
  if (count($hata) > $h0) { $ozet[] = "$l: sayfalar hazirlanamadi, hicbiri konmadi"; continue; }
  foreach ($Y as $u => $s) { $e = yaz(dosya($u), $s); if ($e) $hata[] = "$u: $e"; elseif ($e === '') $n['sayfa']++; }
  if (count($hata) > $h0) { $ozet[] = "$l: bazi sayfalar yazilamadi; diger dillere baglanti konmadi"; continue; }
  // 3) dort dildeki karsiliklar
  foreach ($D['sayfa'] as $r) {
    list($yeni, $tr, $en, $de, $ru) = $r;
    foreach (['tr' => $tr, 'en' => $en, 'de' => $de, 'ru' => $ru] as $a => $u) {
      $f = $PUB . dosya($u); $s = (is_file($f) && !is_link($f) && is_writable($f)) ? file_get_contents($f) : false;
      if ($s === false) { $hata[] = "$u okunamiyor/yazilamiyor"; continue; }
      $x = '<link rel="alternate" hreflang="x-default" href="' . $U . $tr . '">'; $hl = '<link rel="alternate" hreflang="' . $l . '" href="' . $U . $yeni . '">';
      $dg = '<a class="lg" data-l="' . $l . '" href="' . $yeni . '" hreflang="' . $l . '" lang="' . $l . '">' . $D['dugme'] . '</a>'; $z = $s;
      $c1 = substr_count($s, $hl); $c2 = substr_count($s, $dg);
      if ($c1 === 1 && $c2 === 1) continue;
      if ($c1 > 1 || $c2 > 1 || ($c1 === 0 && strpos($s, 'rel="alternate" hreflang="' . $l . '"') !== false) || ($c2 === 0 && strpos($s, 'data-l="' . $l . '"') !== false)) { $hata[] = "$u: baska bir $l baglantisi var; dokunulmadi"; continue; }
      if (substr_count($s, '<link rel="canonical" href="' . $U . $u . '">') !== 1 || substr_count($s, $x) !== 1) { $hata[] = "$u: canonical/x-default tam 1 degil; dokunulmadi"; continue; }
      if ($c1 === 0) $z = str_replace($x, $hl . "\n" . $x, $z);
      if ($c2 === 0) { $q = '#(<a class="lg(?: on)?" data-l="' . $onceki . '"[^>]*>[A-Z]{2}</a>)#'; if (preg_match_all($q, $z) !== 1) { $hata[] = "$u: $onceki dugmesi tam 1 degil; dokunulmadi"; continue; } $z = preg_replace($q, '$1' . str_replace('$', '\$', $dg), $z); }
      if (str_replace([$hl . "\n", $dg], '', $z) !== str_replace([$hl . "\n", $dg], '', $s) || strlen($z) !== strlen($s) + ($c1 ? 0 : strlen($hl) + 1) + ($c2 ? 0 : strlen($dg))) { $hata[] = "$u: yeni hali dogrulanamadi; dokunulmadi"; continue; }
      $e = yaz(dosya($u), $z); if ($e) $hata[] = "$u: $e"; elseif ($e === '') $n['ek']++;
    }
  }
  $onceki = $l;
  // 4) sitemap.xml
  $s = (string)@file_get_contents("$PUB/sitemap.xml"); $z = $s; $sh = ''; $yeniAdres = 0;
  if (substr_count($s, '</urlset>') !== 1) $sh = '</urlset> tam 1 degil';
  else foreach ($D['sayfa'] as $r) {
    list($yeni, $tr, $en, $de, $ru) = $r; $hl = '<xhtml:link rel="alternate" hreflang="' . $l . '" href="' . $U . $yeni . '"/>'; $x = '<xhtml:link rel="alternate" hreflang="x-default" href="' . $U . $tr . '"/>'; $son = '';
    foreach ([$tr, $en, $de, $ru] as $u) {
      if (preg_match_all('#<url>\s*<loc>' . preg_quote($U . $u, '#') . '</loc>.*?</url>#s', $z, $m) !== 1) { $sh = "$u tam 1 kez degil"; break 2; }
      $b = $m[0][0]; $v = $b;
      if (strpos($b, $hl) === false) { if (substr_count($b, $x) !== 1 || strpos($b, 'hreflang="' . $l . '"') !== false) { $sh = "$u satirinda x-default capasi yok"; break 2; } $v = str_replace($x, $hl . $x, $b); $z = str_replace($b, $v, $z); }
      $son = $v;
    }
    if (substr_count($z, "<loc>$U$yeni</loc>") === 0) {
      $w = preg_replace(['#<loc>[^<]*</loc>#', '#<lastmod>[^<]*</lastmod>#'], ["<loc>$U$yeni</loc>", '<lastmod>' . $T['tarih'] . '</lastmod>'], $son);
      $z = str_replace($son, $son . "\n" . $w, $z); $yeniAdres++;
    }
  }
  if (!$sh) { libxml_use_internal_errors(true); if (!function_exists('simplexml_load_string') || simplexml_load_string($z) !== false) {
      if (substr_count($z, '<url>') !== substr_count($s, '<url>') + $yeniAdres) $sh = 'adres sayisi tutmadi'; else { $e = yaz('/sitemap.xml', $z); if ($e) $sh = $e; } }
    else $sh = 'yeni hali gecerli XML degil'; }
  if ($sh) $hata[] = "sitemap.xml: $sh; dokunulmadi";
  $ozet[] = "$l: dil dosyasi {$n['js']}, sayfa {$n['sayfa']}/" . count($Y) . ", dort dilde ek {$n['ek']}/" . (4 * count($Y)) . ", sitemap +$yeniAdres";
}
echo implode('; ', $ozet) . ($hata ? '; HATA ' . count($hata) . ': ' . implode(' | ', array_slice($hata, 0, 8)) : '') . "\n"; exit($hata ? 2 : 0);
