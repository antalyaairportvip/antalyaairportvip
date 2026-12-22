<?php
// Mobil duzen duzeltmeleri (sahibin onayi 2026-12-21). Kullanim: php mobil/uygula.php yama|anahtar PUBLIC_HTML_DIZINI YEDEK_DIZINI
//  yama    (bir kez; isaret dosyasini mobil-calistir.sh koyar): bloklari var olan dosyalara ekler. Her dosyada capa TAM 1 kez ve beklenen yerde
//          olmali; degilse o dosyaya DOKUNULMAZ, HATA yazilir. Blok zaten tam haliyle varsa "zaten" sayilir (tekrar eklenmez).
//    1) assets/style.css              : mobil/site.css dosyanin SONUNA (capa: cls-baslik v2 Rusca satiri dosyanin son satiri)
//    2) index.html, en|de|ru/index.html: ayni blok satir ici <style>'in sonuna (capa: ayni satir + "\n</style>", tam 1 kez)
//    3) assets/app.js                 : mobil/blok.js dosyanin SONUNA (capa: cerez-serit blogu dosyanin sonunda, tam 1 kez)
//    3b) assets/app.js                : tarayici diline gore OTOMATIK dil yonlendirmesi kaldirilir (sahibin onayi): mobil/dil-eski.txt TAM 1 kez
//                                       bulunursa mobil/dil-yeni.txt ile degisir (?lang= satiri ve dil dugmesi kaydi lg2 KALIR); bulunmazsa dokunulmaz, HATA
//    4) app/style.css + app/sw.js     : mobil/app.css sona (capa: tursab-dds .hak satiri dosyanin son satiri) + SHELL surumu +1 (ikisi birlikte ya da hic)
//  anahtar (HER deploy'da, idempotent): site sayfalarinda (*.html; app/ ve yedek klasorleri HARIC)
//    style.css?v=20261216a -> 20261221a yalniz style.css'te cls-baslik + mobil blogu diskte dogrulanmissa (degilse geri 20261221a -> 20261216a);
//    app.js?v=20261220a    -> 20261221a yalniz app.js'te cerez-serit + mobil blogu + dil yonlendirmesinin kaldirilmis hali diskte dogrulanmissa (degilse geri 20261221a -> 20261220a).
//    yenile (sahibin karari 2026-12-21, HER deploy'da; app/ DAHIL, yedek klasorleri haric): satir ici "sayfa yenilenince ana sayfa temiz ..." betiginde
//    capa 'var a=location.pathname.replace(/[^\/]*$/,"");' TAM 1 kez ve "?ana" varsa hemen arkasina $YEN_EK eklenir: yenileyince ziyaretci AYNI
//    sayfada kalir (blog yazisi, ic sayfalar); yalniz klasor ana sayfalari (/, /en/, /blog/ ...) eskisi gibi temiz ve en ustten acilir.
//    Ek zaten varsa atlanir; capasi farkli olan sayfaya dokunulmaz ve adi gunluge yazilir.
// Gecici dosya hedefin yaninda (<dosya>.mobil-yeni.PID), izinler korunur, rename ile yerine konur, diskte md5 ile dogrulanir.
// Yedek: YEDEK_DIZINI/<goreli yol>. Rezervasyon formu, PHP dosyalari ve paneller bu betigin kapsami DISINDA. Cikis: 0 sorunsuz, 2 hata var, 3 kullanim.
if ($argc < 4 || !in_array($argv[1], ['yama', 'anahtar'], true)) { fwrite(STDERR, "kullanim: php uygula.php yama|anahtar PUB BAK\n"); exit(3); }
$IS = $argv[1]; $PUB = rtrim($argv[2], '/'); $BAK = rtrim($argv[3], '/'); $SRC = __DIR__;
$deg = 0; $zaten = 0; $hata = [];
$YEN_CAPA = 'var a=location.pathname.replace(/[^\/]*$/,"");'; $YEN_EK = 'if(location.pathname!==a&&!/\/index\.html$/.test(location.pathname))return;';

$C2 = '@media(min-width:1024px){html[lang=ru] #hdr .bar{gap:6px}html[lang=ru] #hdr .nav{gap:0}html[lang=ru] #hdr .nav>a,html[lang=ru] #hdr .ddb{font-size:14px;padding:8px 4px}}';
$HAK = '.hak{font-size:11.5px;line-height:1.5;margin-top:8px;opacity:.85}';
$CSS = file_get_contents("$SRC/site.css"); $JS = file_get_contents("$SRC/blok.js"); $ACSS = file_get_contents("$SRC/app.css");
$SERIT = file_get_contents("$SRC/../cerez-serit/blok.js");
$DE = file_get_contents("$SRC/dil-eski.txt"); $DY = file_get_contents("$SRC/dil-yeni.txt"); $M_DIL = '  /* mobil-2026-12-21 (sahibin onayi): tarayici/cihaz diline gore OTOMATIK dil yonlendirmesi KALDIRILDI';
$M_CSS = '/* --- mobil-2026-12-21 (sahibin onayi): telefon duzeni.'; $M_JS = '/* mobil-2026-12-21 (sahibin onayi): cerez seridi'; $M_APP = '/* --- mobil-2026-12-21 (sahibin onayi): dar telefon duzeni.';
foreach ([[$CSS, $M_CSS, 'site.css'], [$JS, $M_JS, 'blok.js'], [$ACSS, $M_APP, 'app.css']] as $b)
  if ($b[0] === false || strpos($b[0], $b[1]) !== 0 || substr($b[0], -1) !== "\n" || substr_count($b[0], $b[1]) !== 1) { echo "HATA: mobil/{$b[2]} okunamadi; hicbir dosyaya dokunulmadi\n"; exit(2); }
if ($SERIT === false || strpos($SERIT, '/* cerez-serit (') !== 0) { echo "HATA: cerez-serit/blok.js okunamadi; hicbir dosyaya dokunulmadi\n"; exit(2); }
if ($DE === false || $DY === false || strpos($DE, '  /* Ana adrese (/) gelen') !== 0 || strpos($DE, 'location.replace(aw.getAttribute("href")') === false || strpos($DY, $M_DIL) !== 0 || substr_count($DY, $M_DIL) !== 1 || strpos($DY, 'location.replace') !== false)
  { echo "HATA: mobil/dil-eski.txt ya da dil-yeni.txt okunamadi; hicbir dosyaya dokunulmadi\n"; exit(2); }

function oku($f) { return (is_file($f) && !is_link($f) && is_readable($f) && is_writable($f)) ? file_get_contents($f) : false; }
// yeni icerigi hedefin yanindaki gecici dosyaya yazar, yedekler, izni korur, rename eder, diskte dogrular
function yaz($f, $yeni, $rel) {
  global $BAK;
  $eski = file_get_contents($f); $t = $f . '.mobil-yeni.' . getmypid();
  if (file_put_contents($t, $yeni) !== strlen($yeni) || md5_file($t) !== md5($yeni)) { @unlink($t); return 'gecici dosya yazilamadi'; }
  $hb = "$BAK/$rel"; if (!is_dir(dirname($hb))) @mkdir(dirname($hb), 0700, true);
  // ayni calismada ayni dosyaya ikinci yazimda ilk (asil) yedek korunur
  if (!is_file($hb) && (!copy($f, $hb) || md5_file($hb) !== md5($eski))) { @unlink($hb); @unlink($t); return 'yedek alinamadi'; }
  @chmod($t, fileperms($f) & 0777);
  if (!rename($t, $f)) { @unlink($t); return 'yerine konamadi'; }
  clearstatcache(); if (md5_file($f) !== md5($yeni)) { @copy($hb, $f); return 'diskte dogrulanamadi, yedek geri kondu'; }
  return '';
}
// sona ekleme: $capa dosyanin SONUNDA ve tam 1 kez olmali; $blok zaten tam 1 kez varsa dokunulmaz
function sonaEkle($rel, $capa, $blok, $isaret) {
  global $PUB, $deg, $zaten, $hata;
  $f = "$PUB/$rel"; $s = oku($f);
  if ($s === false) { $hata[] = "$rel yok/okunamiyor/yazilamiyor"; return false; }
  if (substr_count($s, $isaret) > 0) { if (substr_count($s, $blok) === 1 && substr_count($s, $isaret) === 1) { $zaten++; return true; } $hata[] = "$rel: mobil blogu farkli/yarim halde var; dokunulmadi"; return false; }
  if (substr_count($s, $capa) !== 1 || substr($s, -strlen($capa)) !== $capa) { $hata[] = "$rel: capa tam 1 kez ve dosya sonunda degil; dokunulmadi"; return false; }
  $y = $s . $blok;
  if (strlen($y) !== strlen($s) + strlen($blok) || strncmp($y, $s, strlen($s)) !== 0 || substr_count($y, $blok) !== 1) { $hata[] = "$rel: yeni hal dogrulanamadi; dokunulmadi"; return false; }
  $e = yaz($f, $y, $rel); if ($e) { $hata[] = "$rel: $e"; return false; }
  $deg++; return true;
}

if ($IS === 'yama') {
  // 1) style.css
  sonaEkle('assets/style.css', $C2 . "\n", $CSS, $M_CSS);
  // 2) ana sayfalar (satir ici stil)
  foreach (['index.html', 'en/index.html', 'de/index.html', 'ru/index.html'] as $rel) {
    $f = "$PUB/$rel"; $s = oku($f);
    if ($s === false) { $hata[] = "$rel yok/okunamiyor"; continue; }
    if (substr_count($s, $M_CSS) > 0) { if (substr_count($s, $C2 . "\n" . $CSS . '</style>') === 1 && substr_count($s, $M_CSS) === 1) $zaten++; else $hata[] = "$rel: mobil blogu farkli/yarim halde var; dokunulmadi"; continue; }
    $capa = $C2 . "\n</style>";
    if (substr_count($s, $capa) !== 1) { $hata[] = "$rel: capa tam 1 kez degil; dokunulmadi"; continue; }
    $y = str_replace($capa, $C2 . "\n" . $CSS . '</style>', $s);
    $i = strpos($s, $capa) + strlen($C2) + 1;
    if (strlen($y) !== strlen($s) + strlen($CSS) || substr($y, 0, $i) !== substr($s, 0, $i) || substr($y, $i + strlen($CSS)) !== substr($s, $i) || substr_count($y, $M_CSS) !== 1) { $hata[] = "$rel: yeni hal dogrulanamadi; dokunulmadi"; continue; }
    $e = yaz($f, $y, $rel); if ($e) $hata[] = "$rel: $e"; else $deg++;
  }
  // 3) app.js (site)
  sonaEkle('assets/app.js', $SERIT, $JS, $M_JS);
  // 3b) app.js: otomatik dil yonlendirmesi kaldirilir (tam eslesme, tek sefer)
  $f = "$PUB/assets/app.js"; $s = oku($f);
  if ($s === false) $hata[] = 'assets/app.js yok/okunamiyor (dil)';
  elseif (substr_count($s, $DE) === 0 && substr_count($s, $DY) === 1 && substr_count($s, $M_DIL) === 1) $zaten++;
  elseif (substr_count($s, $DE) !== 1 || substr_count($s, $M_DIL) !== 0) $hata[] = 'assets/app.js: otomatik dil blogu tam 1 kez bulunamadi; dil kismina dokunulmadi';
  else {
    $i = strpos($s, $DE); $y = substr($s, 0, $i) . $DY . substr($s, $i + strlen($DE));
    if (strlen($y) !== strlen($s) - strlen($DE) + strlen($DY) || substr_count($y, $DE) !== 0 || substr_count($y, $DY) !== 1 || substr($y, $i + strlen($DY)) !== substr($s, $i + strlen($DE)))
      $hata[] = 'assets/app.js: dil yeni hali dogrulanamadi; dokunulmadi';
    else { $e = yaz($f, $y, 'assets/app.js'); if ($e) $hata[] = "assets/app.js (dil): $e"; else { $deg++; $dil = 'otomatik dil yonlendirmesi kaldirildi'; } }
  }
  // 4) mobil uygulama: style.css + sw.js birlikte
  $fa = "$PUB/app/style.css"; $fw = "$PUB/app/sw.js"; $sa = oku($fa); $sw = oku($fw);
  if ($sa === false || $sw === false) $hata[] = 'app/style.css ya da app/sw.js yok/okunamiyor; uygulamaya dokunulmadi';
  elseif (substr_count($sa, $M_APP) > 0) { if (substr_count($sa, $ACSS) === 1 && substr_count($sa, $M_APP) === 1) $zaten++; else $hata[] = 'app/style.css: mobil blogu farkli/yarim halde var; dokunulmadi'; }
  elseif (substr_count($sa, $HAK . "\n") !== 1 || substr($sa, -strlen($HAK) - 1) !== $HAK . "\n") $hata[] = 'app/style.css: capa tam 1 kez ve dosya sonunda degil; uygulamaya dokunulmadi';
  elseif (preg_match_all('/var SHELL = "aav-shell-v(\d+)";/', $sw, $m) !== 1) $hata[] = 'app/sw.js: SHELL surumu tam 1 kez degil; uygulamaya dokunulmadi';
  else {
    $n = (int)$m[1][0]; $v1 = "var SHELL = \"aav-shell-v$n\";"; $v2 = 'var SHELL = "aav-shell-v' . ($n + 1) . '";';
    $ya = $sa . $ACSS; $yw = str_replace($v1, $v2, $sw);
    if (substr_count($ya, $ACSS) !== 1 || strncmp($ya, $sa, strlen($sa)) !== 0 || strlen($yw) !== strlen($sw) + strlen($v2) - strlen($v1) || substr_count($yw, $v2) !== 1 || substr_count($yw, $v1) !== 0)
      $hata[] = 'uygulama yeni hali dogrulanamadi; dokunulmadi';
    else {
      $e = yaz($fa, $ya, 'app/style.css');
      if ($e) $hata[] = "app/style.css: $e";
      else { $e = yaz($fw, $yw, 'app/sw.js');
        if ($e) { @copy("$BAK/app/style.css", $fa); $hata[] = "app/sw.js: $e; app/style.css yedekten geri kondu"; }
        else { $deg += 2; $sv = "sw.js aav-shell-v$n -> v" . ($n + 1); } }
    }
  }
  $ozet = "yama: degisen $deg, zaten $zaten" . (isset($sv) ? ", $sv" : '') . (isset($dil) ? ", $dil" : '');
} else {
  $sc = oku("$PUB/assets/style.css"); $aj = oku("$PUB/assets/app.js");
  $css_ok = $sc !== false && substr_count($sc, $CSS) === 1 && substr_count($sc, $M_CSS) === 1 && substr_count($sc, $C2) === 1;
  $js_ok = $aj !== false && substr_count($aj, $JS) === 1 && substr_count($aj, $M_JS) === 1 && substr_count($aj, $SERIT) === 1 && substr_count($aj, $DY) === 1 && substr_count($aj, $DE) === 0;
  $K = [['assets/style.css?v=20261216a"', 'assets/style.css?v=20261221a"', $css_ok], ['assets/app.js?v=20261220a"', 'assets/app.js?v=20261221a"', $js_ok]];
  $sayfa = 0; $kalan = 0; $yd = 0; $yz = 0; $yfark = [];
  $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($PUB, FilesystemIterator::SKIP_DOTS));
  foreach ($it as $fi) {
    $f = $fi->getPathname(); $rel = substr($f, strlen($PUB) + 1);
    if (substr($f, -5) !== '.html' || preg_match('#(^|/)yedek#', $rel) || is_link($f) || !$fi->isFile()) continue;
    $s = file_get_contents($f); if ($s === false) { $hata[] = "$rel okunamadi"; continue; }
    $y = $s; if (strpos($rel, 'app/') !== 0) foreach ($K as $k) $y = $k[2] ? str_replace($k[0], $k[1], $y) : str_replace($k[1], $k[0], $y);
    if (strlen($y) !== strlen($s)) { $hata[] = "$rel: anahtar degisimi dogrulanamadi"; continue; }
    $ek = 0;  // yenileme betigi: ayni sayfada kal
    if (strpos($s, '"?ana"') !== false) {
      if (strpos($s, $YEN_EK) !== false) $yz++;
      elseif (substr_count($s, $YEN_CAPA) !== 1) $yfark[] = $rel;
      else { $z = str_replace($YEN_CAPA, $YEN_CAPA . $YEN_EK, $y);
        if (strlen($z) !== strlen($y) + strlen($YEN_EK) || substr_count($z, $YEN_EK) !== 1 || substr_count($z, $YEN_CAPA . $YEN_EK) !== 1) $hata[] = "$rel: yenileme eki dogrulanamadi";
        else { $y = $z; $ek = 1; } }
    }
    if ($y === $s) continue;
    $e = yaz($f, $y, $rel); if ($e) $hata[] = "$rel: $e"; else { $deg++; $sayfa++; $yd += $ek; }
  }
  $ozet = "anahtar: degisen sayfa $sayfa, style.css " . ($css_ok ? '20261221a' : 'blok YOK -> 20261216a') . ', app.js ' . ($js_ok ? '20261221a' : 'blok YOK -> 20261220a')
    . "; yenile: eklenen $yd, zaten $yz, capasi farkli " . count($yfark) . ($yfark ? ' (' . implode(', ', array_slice($yfark, 0, 8)) . ')' : '');
}
if ($hata) $ozet .= ', HATA ' . count($hata) . ': ' . implode(' | ', array_slice($hata, 0, 8));
echo "$ozet\n";
exit($hata ? 2 : 0);
