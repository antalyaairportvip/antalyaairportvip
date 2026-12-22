<?php
// Hiz duzeltmesi (PageSpeed, 2026-12-21): latin + Turkce yazi tipi dosyalari. Kullanim: php hiz/uygula.php yama|anahtar PUBLIC_HTML_DIZINI YEDEK_DIZINI
// GORUNUM DEGISMEZ: glifler canlidaki Barlow dosyalarinin AYNISI (latin dosyasinin tamami + latin-ext'ten yalniz Ğ ğ İ Ş ş ₺, fontTools ile birlestirildi).
// Rezervasyon formu, app.js/data.js, GA4/gtag/cerez kodu, PHP dosyalari, paneller, yonlendirmeler ve /app/ (Barlow kullanmiyor) bu betigin kapsami DISINDA.
//  yama (bir kez; isaret dosyasini hiz-calistir.sh koyar):
//    1) hiz/fonts/*.woff2 (4 YENI dosya) -> assets/fonts/ . Ayni adla FARKLI dosya varsa dokunulmaz, HATA (ve CSS'e de dokunulmaz).
//    2) assets/style.css: dosyanin BASINDAKI 8 @font-face satiri (hiz/yuz-eski.css, TAM 1 kez ve dosyanin en basinda) -> hiz/yuz-yeni.css
//    3) index.html, en|de|ru/index.html: satir ici "<style>" + ayni 8 kural (satir sonlari olmadan, TAM 1 kez) -> yeni kurallar
//    Eski latin-ext dosyalari SILINMEZ: yeni CSS'te yalniz yeni dosyada olmayan harfler icin (bugun sitede hic yok) yedek olarak kalir.
//  anahtar (HER deploy'da, idempotent; app/ ve yedek klasorleri HARIC tum *.html):
//    - 4 ana sayfa (satir ici yuz kurallari olan sayfa): preload baglantilari barlow-latin-400 / barlow-condensed-latin-700 -> barlow-tr-400 / barlow-condensed-tr-700
//      yalniz o sayfanin yeni kurallari ve 4 yeni yazi tipi dosyasi diskte dogrulanmissa (degilse geri).
//    - style.css kullanan sayfalar: style.css?v=20261221a -> 20261221b ve ayni preload degisimi, yalniz style.css'te yeni kurallar + mobil blogu
//      (mobil/uygula.php ile ayni denetim) + 4 yazi tipi dosyasi dogrulanmissa. Degilse geri: 20261221b -> 20261221a (mobil dogruysa) / 20261216a
//      (cls-baslik dogruysa) / 20261215b, preload eski adlara.
//    - yd.css kullanan yeni duzen sayfalari ve diger sayfalar DEGISMEZ.
// Gecici dosya hedefin yaninda (<dosya>.hiz-yeni.PID), izinler korunur, rename ile yerine konur, diskte md5 ile dogrulanir.
// Yedek: YEDEK_DIZINI/<goreli yol>. Cikis: 0 sorunsuz, 2 hata var, 3 kullanim.
if ($argc < 4 || !in_array($argv[1], ['yama', 'anahtar'], true)) { fwrite(STDERR, "kullanim: php uygula.php yama|anahtar PUB BAK\n"); exit(3); }
$IS = $argv[1]; $PUB = rtrim($argv[2], '/'); $BAK = rtrim($argv[3], '/'); $SRC = __DIR__;
$deg = 0; $zaten = 0; $hata = [];
$FONTS = ['barlow-tr-400-normal.woff2', 'barlow-tr-600-normal.woff2', 'barlow-condensed-tr-600-normal.woff2', 'barlow-condensed-tr-700-normal.woff2'];
$PRE = [['href="/assets/fonts/barlow-latin-400-normal.woff2"', 'href="/assets/fonts/barlow-tr-400-normal.woff2"'],
        ['href="/assets/fonts/barlow-condensed-latin-700-normal.woff2"', 'href="/assets/fonts/barlow-condensed-tr-700-normal.woff2"']];
$K21A = 'assets/style.css?v=20261221a"'; $K21B = 'assets/style.css?v=20261221b"'; $K16A = 'assets/style.css?v=20261216a"'; $K15B = 'assets/style.css?v=20261215b"';
$M_HIZ = '/* hiz-2026-12-21: latin + Turkce tek dosya';
$ESKI = file_get_contents("$SRC/yuz-eski.css"); $YENI = file_get_contents("$SRC/yuz-yeni.css");
if ($ESKI === false || $YENI === false || substr_count($ESKI, '@font-face{') !== 8 || substr($ESKI, -2) !== "}\n" || strpos($YENI, $M_HIZ) !== 0 || substr_count($YENI, $M_HIZ) !== 1
    || substr_count($YENI, '@font-face{') !== 8 || substr($YENI, -2) !== "}\n" || strpos($YENI, 'barlow-latin-400-normal') !== false || strpos($YENI, 'barlow-condensed-latin-700-normal') !== false)
  { echo "HATA: hiz/yuz-eski.css ya da hiz/yuz-yeni.css okunamadi; hicbir dosyaya dokunulmadi\n"; exit(2); }
$ESKI_I = str_replace("\n", '', $ESKI); $YENI_I = str_replace("\n", '', $YENI);   // ana sayfalarin satir ici <style>'i satir sonu icermez
$KAYNAK = [];
foreach ($FONTS as $n) { $b = @file_get_contents("$SRC/fonts/$n"); if ($b === false || strlen($b) < 10000 || substr($b, 0, 4) !== 'wOF2') { echo "HATA: hiz/fonts/$n okunamadi; hicbir dosyaya dokunulmadi\n"; exit(2); } $KAYNAK[$n] = md5($b); }

function oku($f) { return (is_file($f) && !is_link($f) && is_readable($f) && is_writable($f)) ? file_get_contents($f) : false; }
// yeni icerigi hedefin yanindaki gecici dosyaya yazar, yedekler, izni korur, rename eder, diskte dogrular
function yaz($f, $yeni, $rel) {
  global $BAK;
  $eski = file_get_contents($f); $t = $f . '.hiz-yeni.' . getmypid();
  if (file_put_contents($t, $yeni) !== strlen($yeni) || md5_file($t) !== md5($yeni)) { @unlink($t); return 'gecici dosya yazilamadi'; }
  $hb = "$BAK/$rel"; if (!is_dir(dirname($hb))) @mkdir(dirname($hb), 0700, true);
  if (!is_file($hb) && (!copy($f, $hb) || md5_file($hb) !== md5($eski))) { @unlink($hb); @unlink($t); return 'yedek alinamadi'; }
  @chmod($t, fileperms($f) & 0777);
  if (!rename($t, $f)) { @unlink($t); return 'yerine konamadi'; }
  clearstatcache(); if (md5_file($f) !== md5($yeni)) { @copy($hb, $f); return 'diskte dogrulanamadi, yedek geri kondu'; }
  return '';
}
function fontlar_ok() { global $PUB, $FONTS, $KAYNAK; foreach ($FONTS as $n) { $f = "$PUB/assets/fonts/$n"; if (!is_file($f) || is_link($f) || md5_file($f) !== $KAYNAK[$n]) return false; } return true; }

if ($IS === 'yama') {
  // 1) yazi tipi dosyalari (yeni dosyalar; var olan dosyanin uzerine YAZILMAZ)
  $fd = "$PUB/assets/fonts"; $ornek = "$fd/barlow-latin-400-normal.woff2";
  if (!is_dir($fd) || !is_file($ornek)) $hata[] = 'assets/fonts ya da barlow-latin-400-normal.woff2 yok; yazi tiplerine dokunulmadi';
  else foreach ($FONTS as $n) {
    $f = "$fd/$n";
    if (file_exists($f) || is_link($f)) { if (!is_link($f) && is_file($f) && md5_file($f) === $KAYNAK[$n]) $zaten++; else $hata[] = "assets/fonts/$n: ayni adla FARKLI dosya var; dokunulmadi"; continue; }
    $t = "$f.hiz-yeni." . getmypid();
    if (!copy("$SRC/fonts/$n", $t) || md5_file($t) !== $KAYNAK[$n]) { @unlink($t); $hata[] = "assets/fonts/$n: gecici dosya yazilamadi"; continue; }
    @chmod($t, fileperms($ornek) & 0777);
    if (!rename($t, $f)) { @unlink($t); $hata[] = "assets/fonts/$n: yerine konamadi"; continue; }
    clearstatcache(); if (md5_file($f) !== $KAYNAK[$n]) { @unlink($f); $hata[] = "assets/fonts/$n: diskte dogrulanamadi, silindi"; continue; }
    $deg++;
  }
  if (!fontlar_ok()) $hata[] = 'yazi tipi dosyalari dogrulanamadi; style.css ve ana sayfalara DOKUNULMADI';
  else {
    // 2) style.css: bastaki 8 @font-face satiri
    $rel = 'assets/style.css'; $f = "$PUB/$rel"; $s = oku($f);
    if ($s === false) $hata[] = "$rel yok/okunamiyor/yazilamiyor";
    elseif (substr_count($s, $M_HIZ) > 0) { if (strpos($s, $YENI) === 0 && substr_count($s, $YENI) === 1 && substr_count($s, $M_HIZ) === 1 && substr_count($s, $ESKI) === 0) $zaten++; else $hata[] = "$rel: hiz blogu farkli/yarim halde var; dokunulmadi"; }
    elseif (strpos($s, $ESKI) !== 0 || substr_count($s, $ESKI) !== 1) $hata[] = "$rel: eski yazi tipi kurallari tam 1 kez ve dosyanin basinda degil; dokunulmadi";
    else {
      $y = $YENI . substr($s, strlen($ESKI));
      if (strlen($y) !== strlen($s) - strlen($ESKI) + strlen($YENI) || substr($y, strlen($YENI)) !== substr($s, strlen($ESKI)) || substr_count($y, $YENI) !== 1 || substr_count($y, $ESKI) !== 0)
        $hata[] = "$rel: yeni hal dogrulanamadi; dokunulmadi";
      else { $e = yaz($f, $y, $rel); if ($e) $hata[] = "$rel: $e"; else $deg++; }
    }
    // 3) ana sayfalar (satir ici stil)
    foreach (['index.html', 'en/index.html', 'de/index.html', 'ru/index.html'] as $rel) {
      $f = "$PUB/$rel"; $s = oku($f);
      if ($s === false) { $hata[] = "$rel yok/okunamiyor"; continue; }
      if (substr_count($s, $M_HIZ) > 0) { if (substr_count($s, '<style>' . $YENI_I) === 1 && substr_count($s, $M_HIZ) === 1 && substr_count($s, $ESKI_I) === 0) $zaten++; else $hata[] = "$rel: hiz blogu farkli/yarim halde var; dokunulmadi"; continue; }
      $capa = '<style>' . $ESKI_I;
      if (substr_count($s, $capa) !== 1 || substr_count($s, $ESKI_I) !== 1) { $hata[] = "$rel: capa tam 1 kez degil; dokunulmadi"; continue; }
      $i = strpos($s, $capa); $y = substr($s, 0, $i) . '<style>' . $YENI_I . substr($s, $i + strlen($capa));
      if (strlen($y) !== strlen($s) - strlen($ESKI_I) + strlen($YENI_I) || substr($y, 0, $i + 7) !== substr($s, 0, $i + 7) || substr($y, $i + 7 + strlen($YENI_I)) !== substr($s, $i + strlen($capa)) || substr_count($y, $M_HIZ) !== 1)
        { $hata[] = "$rel: yeni hal dogrulanamadi; dokunulmadi"; continue; }
      $e = yaz($f, $y, $rel); if ($e) $hata[] = "$rel: $e"; else $deg++;
    }
  }
  $ozet = "yama: degisen $deg, zaten $zaten";
} else {
  $fok = fontlar_ok();
  $sc = oku("$PUB/assets/style.css");
  $css_hiz = $fok && $sc !== false && strpos($sc, $YENI) === 0 && substr_count($sc, $YENI) === 1 && substr_count($sc, $M_HIZ) === 1 && substr_count($sc, $ESKI) === 0;
  // mobil/uygula.php "anahtar" ile ayni style.css denetimi (20261221a'nin sarti) ve stil-surum.sh'in cls-baslik denetimi (20261216a'nin sarti)
  $MCSS = @file_get_contents("$SRC/../mobil/site.css"); $M_CSS = '/* --- mobil-2026-12-21 (sahibin onayi): telefon duzeni.';
  $C1 = '@media(min-width:1024px){#hdr .bar{flex-wrap:nowrap}#hdr .brand,#hdr .tools{flex:none}#hdr .nav{min-width:0}#hdr .nav>a,#hdr .dd,#hdr .ddb{flex:0 1 auto;min-width:0}#hdr .dd{display:flex}#hdr .nav>a,#hdr .ddb{white-space:nowrap;overflow:hidden;text-overflow:ellipsis;padding:8px 6px}}';
  $C2 = '@media(min-width:1024px){html[lang=ru] #hdr .bar{gap:6px}html[lang=ru] #hdr .nav{gap:0}html[lang=ru] #hdr .nav>a,html[lang=ru] #hdr .ddb{font-size:14px;padding:8px 4px}}';
  $P = '/* --- cls-baslik v2: masaustu baslik tek satir (yazi tipi gec gelince satir degismez -> CLS yok) --- */';
  $cls_ok = $sc !== false && substr_count($sc, $P) === 1 && substr_count($sc, $C1) === 1 && substr_count($sc, $C2) === 1;
  $mob_ok = $cls_ok && $MCSS !== false && strpos($MCSS, $M_CSS) === 0 && substr_count($sc, $MCSS) === 1 && substr_count($sc, $M_CSS) === 1;
  $yeni_k = $css_hiz && $mob_ok;
  $geri_k = $mob_ok ? $K21A : ($cls_ok ? $K16A : $K15B);
  $ana_n = 0; $ana_yeni = 0; $sayfa = 0; $stil_n = 0;
  $kanon = function ($x) use ($PRE, $K21A, $K21B, $K16A, $K15B) { foreach ($PRE as $p) $x = str_replace([$p[0], $p[1]], 'PRE' . strlen($p[0]), $x); return str_replace([$K21A, $K21B, $K16A, $K15B], 'KEY', $x); };
  $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($PUB, FilesystemIterator::SKIP_DOTS));
  foreach ($it as $fi) {
    $f = $fi->getPathname(); $rel = substr($f, strlen($PUB) + 1);
    if (substr($f, -5) !== '.html' || strpos($rel, 'app/') === 0 || preg_match('#(^|/)yedek#', $rel) || is_link($f) || !$fi->isFile()) continue;
    $s = file_get_contents($f); if ($s === false) { $hata[] = "$rel okunamadi"; continue; }
    $ana = strpos($s, $ESKI_I) !== false || strpos($s, $YENI_I) !== false;
    if ($ana) { $ana_n++; $yeni = $fok && substr_count($s, '<style>' . $YENI_I) === 1 && substr_count($s, $ESKI_I) === 0; if ($yeni) $ana_yeni++; $y = $s; }
    elseif (strpos($s, 'assets/style.css?v=') !== false) { $stil_n++; $yeni = $yeni_k; $y = $yeni ? str_replace($K21A, $K21B, $s) : str_replace($K21B, $geri_k, $s); }
    else continue;
    foreach ($PRE as $p) $y = $yeni ? str_replace($p[0], $p[1], $y) : str_replace($p[1], $p[0], $y);
    if ($y === $s) continue;
    $kotu = $kanon($y) !== $kanon($s);
    foreach ($PRE as $p) if (strpos($y, $yeni ? $p[0] : $p[1]) !== false) $kotu = true;
    if (!$ana && strpos($y, $yeni ? $K21A : $K21B) !== false) $kotu = true;
    if ($kotu) { $hata[] = "$rel: anahtar/preload degisimi dogrulanamadi; dokunulmadi"; continue; }
    $e = yaz($f, $y, $rel); if ($e) $hata[] = "$rel: $e"; else { $deg++; $sayfa++; }
  }
  $ozet = "anahtar: degisen sayfa $sayfa, yazi tipi dosyalari " . ($fok ? 'tamam' : 'YOK') . ', style.css ' . ($yeni_k ? '20261221b' : 'hiz blogu YOK -> ' . substr($geri_k, 19, 9))
    . " (style.css sayfasi $stil_n), ana sayfa yeni yazi tipi $ana_yeni/$ana_n";
}
if ($hata) $ozet .= ', HATA ' . count($hata) . ': ' . implode(' | ', array_slice($hata, 0, 8));
echo "$ozet\n";
exit($hata ? 2 : 0);
