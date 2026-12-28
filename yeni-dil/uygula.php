<?php
/* Yeni site dilleri (sahibin istegi 2026-12-28; ilk dil Lehce /pl/). php yeni-dil/uygula.php <public_html> <yedek klasoru>   (yeni-dil-calistir.sh, HER deploy'da, idempotent)
   Veri: yeni-dil/tablo.json -> her dil icin [yeni adres, tr, en, de, ru]. Sayfalar: depodaki <dil>/ klasoru (uretici kaynak/yeni-dil/).
   Dil basina sira: 1) assets/dil/<dil>.js + ortak.js  2) <dil>/*.html (app.js, data.js, tema.css anahtarlari canlidaki Ingilizce karsiligindan alinir)
   Tum diller icin 1-2 bittikten sonra, yalniz sayfalari eksiksiz konan dillerle:
   3) TR/EN/DE/RU karsiliklarina uc ek: her dil icin <link rel="alternate" hreflang="<dil>"> (x-default'tan once, tablo sirasiyla) + RU dugmesinden sonra
      5. dugme (acilir liste, <details class="y-dl">; bicim secici.json) + listenin stili (</head>'ten once). Eski tek "PL" dugmesi listeye tasinir.
   4) sitemap.xml: yeni adresler + ayni gruptaki tum adreslere hreflang satiri.
   1-2 bir dilde eksik kalirsa o dile baglanti verilmez. Capa tam 1 kez degilse o dosyaya dokunulmaz, HATA.
   Form, fiyat, metin, app.js/data.js, PHP, paneller, .htaccess, yonlendirmeler DEGISMEZ. Cikis: 0 sorunsuz, 2 hata. */
error_reporting(E_ALL); ini_set('display_errors', '1');
if ($argc < 3) { echo "kullanim: php uygula.php PUBLIC_HTML YEDEK\n"; exit(3); }
$PUB = rtrim($argv[1], '/'); $BAK = rtrim($argv[2], '/'); $DEPO = dirname(__DIR__); $U = 'https://antalyaairportvip.com';
$T = json_decode((string)@file_get_contents(__DIR__ . '/tablo.json'), true);
$SC = json_decode((string)@file_get_contents(__DIR__ . '/secici.json'), true);
if (!is_array($T) || empty($T['diller']) || !is_array($SC) || empty($SC['stil'])) { echo "HATA: yeni-dil/tablo.json veya secici.json okunamadi; dokunulmadi\n"; exit(2); }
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

$G = []; $hazir = []; // tr adresi -> [tr,en,de,ru] + diller; hazir = sayfalari eksiksiz konan diller
foreach ($T['diller'] as $l => $D) foreach ($D['sayfa'] as $r) { if (count($r) !== 5 || (isset($G[$r[1]]) && $G[$r[1]]['d'] !== array_slice($r, 1))) { echo "HATA: tablo.json $l {$r[0]} satiri tutarsiz; dokunulmadi\n"; exit(2); } $G[$r[1]]['d'] = array_slice($r, 1); $G[$r[1]]['y'][$l] = $r[0]; }
foreach ($T['diller'] as $l => $D) {
  $h0 = count($hata); $n = ['js' => 0, 'sayfa' => 0];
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
    foreach (['tr' => $tr, 'en' => $en, 'de' => $de, 'ru' => $ru, 'x-default' => $tr] + $G[$tr]['y'] as $a => $b) if (substr_count($s, '<link rel="alternate" hreflang="' . $a . '" href="' . $U . $b . '">') !== 1) { $hata[] = "$yeni: hreflang $a tablo ile ayni degil"; continue 2; }
    $s = preg_replace(['#/assets/app\.js\?v=[0-9a-z]+"#', '#/assets/data\.js\?v=[0-9a-z]+"#'], ["/assets/app.js?v={$k['app']}\"", "/assets/data.js?v={$k['data']}\""], $s);
    if ($k['tema'] !== '') $s = preg_replace('#/yd/tema\.css\?v=[0-9a-z]+"#', "/yd/tema.css?v={$k['tema']}\"", $s);
    $Y[$yeni] = $s;
  }
  if (count($hata) > $h0) { $ozet[] = "$l: sayfalar hazirlanamadi, hicbiri konmadi"; continue; }
  foreach ($Y as $u => $s) { $e = yaz(dosya($u), $s); if ($e) $hata[] = "$u: $e"; elseif ($e === '') $n['sayfa']++; }
  if (count($hata) > $h0) { $ozet[] = "$l: bazi sayfalar yazilamadi; diger dillere baglanti konmadi"; continue; }
  $hazir[] = $l; $ozet[] = "$l: dil dosyasi {$n['js']}, sayfa {$n['sayfa']}/" . count($Y);
}
if (!$hazir) { echo implode('; ', $ozet) . '; HATA ' . count($hata) . ': ' . implode(' | ', array_slice($hata, 0, 8)) . "\n"; exit(2); }

// 3) dort dildeki karsiliklar: once eski ekler (tum yeni diller) cikarilir, sonra guncel hali konur; geri kalan her bayt ayni olmali
$kod = implode('|', array_keys($T['diller'])); $ek = 0; $toplam = 0;
$soy = function ($s) use ($kod, $SC) { // yalniz bizim eklerimiz
  $s = preg_replace('#<link rel="alternate" hreflang="(?:' . $kod . ')" href="[^"]*">\n#', '', $s);
  $s = preg_replace('#<details class="y-dl".*?</details>#s', '', $s); $s = preg_replace('#<style id="y-dl">.*?</style>\n#s', '', $s);
  return preg_replace('#<a class="lg" data-l="(?:' . $kod . ')"[^>]*>[A-Z]{2}</a>#', '', $s);
};
foreach ($G as $tr => $g) {
  $hl = ''; $ln = ''; foreach ($g['y'] as $l => $u) if (in_array($l, $hazir, true)) { $hl .= '<link rel="alternate" hreflang="' . $l . '" href="' . $U . $u . "\">\n"; $ln .= '<a class="lg" data-l="' . $l . '" href="' . $u . '" hreflang="' . $l . '" lang="' . $l . '">' . $T['diller'][$l]['ad'] . '</a>'; }
  if ($hl === '') continue;
  foreach (array_combine(['tr', 'en', 'de', 'ru'], $g['d']) as $a => $u) {
    $toplam++; $f = $PUB . dosya($u); $s = (is_file($f) && !is_link($f) && is_writable($f)) ? file_get_contents($f) : false;
    if ($s === false) { $hata[] = "$u okunamiyor/yazilamiyor"; continue; }
    $x = '<link rel="alternate" hreflang="x-default" href="' . $U . $tr . '">'; $q = '#<a class="lg(?: on)?" data-l="ru"[^>]*>RU</a>#'; $c = $soy($s);
    if (substr_count($c, '<link rel="canonical" href="' . $U . $u . '">') !== 1 || substr_count($c, $x) !== 1 || substr_count($c, '</head>') !== 1 || preg_match_all($q, $c, $m) !== 1 || strpos($c, '</a></div>', strpos($c, $m[0][0])) !== strpos($c, $m[0][0]) + strlen($m[0][0]) - 4) { $hata[] = "$u: canonical/x-default/RU dugmesi/head tam 1 degil; dokunulmadi"; continue; }
    if (preg_match('#hreflang="(?:' . $kod . ')"|data-l="(?:' . $kod . ')"|y-dl#', $c)) { $hata[] = "$u: tanimadigim bir yeni dil baglantisi var; dokunulmadi"; continue; }
    $z = str_replace([$x, $m[0][0], '</head>'], [$hl . $x, $m[0][0] . str_replace('{etiket}', $SC['etiket'][$a], $SC['bas']) . $ln . $SC['son'], $SC['stil'] . "\n</head>"], $c);
    if ($soy($z) !== $c) { $hata[] = "$u: yeni hali dogrulanamadi; dokunulmadi"; continue; }
    $e = yaz(dosya($u), $z); if ($e) $hata[] = "$u: $e"; elseif ($e === '') $ek++;
  }
}
// 4) sitemap.xml
$s = (string)@file_get_contents("$PUB/sitemap.xml"); $z = $s; $sh = ''; $yeniAdres = 0;
if (substr_count($s, '</urlset>') !== 1) $sh = '</urlset> tam 1 degil';
else foreach ($G as $tr => $g) {
  $y = array_intersect_key($g['y'], array_flip($hazir)); if (!$y) continue;
  $hl = ''; foreach ($y as $l => $u) $hl .= '<xhtml:link rel="alternate" hreflang="' . $l . '" href="' . $U . $u . '"/>';
  $x = '<xhtml:link rel="alternate" hreflang="x-default" href="' . $U . $tr . '"/>'; $son = '';
  foreach (array_merge($g['d'], array_values($y)) as $i => $u) {
    $c = preg_match_all('#<url>\s*<loc>' . preg_quote($U . $u, '#') . '</loc>.*?</url>#s', $z, $m);
    if ($c === 0 && $i > 3) { // yeni adres: gruptaki bir onceki kaydin kopyasi
      $w = preg_replace(['#<loc>[^<]*</loc>#', '#<lastmod>[^<]*</lastmod>#'], ["<loc>$U$u</loc>", '<lastmod>' . $T['tarih'] . '</lastmod>'], $son);
      $z = str_replace($son, $son . "\n" . $w, $z); $yeniAdres++; $son = $w; continue; }
    if ($c !== 1) { $sh = "$u tam 1 kez degil"; break 2; }
    $b = $m[0][0]; $v = preg_replace('#<xhtml:link rel="alternate" hreflang="(?:' . $kod . ')" href="[^"]*"/>#', '', $b);
    if (substr_count($v, $x) !== 1) { $sh = "$u satirinda x-default capasi yok"; break 2; }
    $v = str_replace($x, $hl . $x, $v); if ($v !== $b) $z = str_replace($b, $v, $z); $son = $v;
  }
}
if (!$sh) { libxml_use_internal_errors(true); if (!function_exists('simplexml_load_string') || simplexml_load_string($z) !== false) {
    if (substr_count($z, '<url>') !== substr_count($s, '<url>') + $yeniAdres) $sh = 'adres sayisi tutmadi'; else { $e = yaz('/sitemap.xml', $z); if ($e) $sh = $e; } }
  else $sh = 'yeni hali gecerli XML degil'; }
if ($sh) $hata[] = "sitemap.xml: $sh; dokunulmadi";
$ozet[] = "dort dilde ek $ek/$toplam, sitemap +$yeniAdres";
echo implode('; ', $ozet) . ($hata ? '; HATA ' . count($hata) . ': ' . implode(' | ', array_slice($hata, 0, 8)) : '') . "\n"; exit($hata ? 2 : 0);
