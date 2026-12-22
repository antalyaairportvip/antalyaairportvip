<?php
// Yeni duzen temasi (sahibin onayi 2026-12-22: "Tum site birden", "/app/ da yeni renklere ve yeni logoya gecsin").
// Kullanim: php tema/uygula.php PUBLIC_HTML_DIZINI YEDEK_DIZINI      (bir kez; isaret dosyasini tema-calistir.sh koyar)
// YALNIZ GORUNUM: rezervasyon formunun alanlari, id/name/option degerleri, assets/app.js + data.js, fiyat hesabi, harita, rezervasyon.php'ye gonderim,
// PHP dosyalari ve paneller (yonetim, muhasebe ...) DEGISMEZ. Adresler, title/description/canonical/hreflang/robots/JSON-LD, H1 ve metinler ayni kalir.
//  1) Ic sayfalar (assets/style.css?v=20261221b kullanan ve eski ust bandi olan her *.html; app/ ve yedek klasorleri HARIC):
//     eski ust bant + baslik (dil adresleri disinda tema/veri/ust-eski-DIL-N.txt ile BIREBIR) -> yeni baslik (ust-yeni-DIL.txt, dil adresleri sayfadan),
//     alt bilgi (alt-eski-DIL.txt TAM 1 kez) -> alt-yeni-DIL.txt, yuzen dugmeler (fab-eski-DIL.txt TAM 1 kez) -> fab-yeni-DIL.txt,
//     style.css baglantisi (TAM 1 kez) -> /yd/tema.css, theme-color (TAM 1 kez) -> #542A7D, </body> (TAM 1 kez) onune menu betigi (js.txt),
//     formdaki 3 arac resmi -> yeni resimler (arac-eski-N.txt -> arac-yeni-N.txt), data.js betiginin onune gtag gec yukleme katmani (gs-yeni.txt),
//     otel.json'daki 12 bolge sayfasinda otel listesi (Elmali'da yanlis duran 8 Muratpasa/Elmali Mahallesi oteli -> Sehir Ici; TAM 1 kez),
//     adinden.json'daki 16 sayfada gorunur "Adinden Turizm" metni (her cift TAM 1 kez; JSON-LD'ye dokunulmaz). Bir capa tutmazsa O SAYFAYA DOKUNULMAZ, HATA yazilir.
//     Zaten yeni haldeki sayfa (tema.css baglantisi var, eski bant yok) "zaten" sayilir.
//  2) 4 ana sayfa: dosyanin md5'i tema/veri/ana-md5.txt'teki CANLI md5 ile ayniysa tema/ana/DIL.html ile degisir (yeni dosyanin md5'i de denetlenir);
//     zaten yeni md5'teyse "zaten"; ikisi de degilse DOKUNULMAZ, HATA.
//  3) /app/: app/style.css sonuna tema/app/app.css (capa: mobil/app.css blogu dosyanin SONUNDA, tam 1 kez), app/index.html'de 2 logo blogu
//     (tam 1'er kez) -> yeni altin logo + theme-color, app/sw.js SHELL +1 ve yeni 2 logo dosyasi cevrimdisi listeye; app/manifest.webmanifest theme_color #5b2a86 -> #542A7D (meta ile ayni); logolar app/img/ altina (YENI ad).
//     Uygulamada ya hepsi ya hicbiri. Favicon/ikonlar DEGISMEZ.
//  4) 404.html: canli md5 (tema/veri/404-md5.txt 1. sutun) tutarsa depodaki 404.html (yeni duzen) ile degisir; yeni md5'teyse "zaten". .htaccess DEGISMEZ.
//  5) sitemap.xml + sitemap-yeni-duzen.xml: her <url>'deki xhtml:link x-default -> ayni <url>'deki tr adresi (her <url>'de TAM 1'er kez; degilse dosyaya dokunulmaz).
//  Ayrica 1) ve 2)'de: <link rel="alternate" hreflang="x-default"> -> sayfanin hreflang="tr" adresi (sahibin karari 2026-12-22; TAM 1'er kez, degilse sayfaya dokunulmaz).
// Gecici dosya hedefin yaninda (<dosya>.tema-yeni.PID), izinler korunur, rename ile yerine konur, diskte md5 ile dogrulanir.
// Yedek: YEDEK_DIZINI/<goreli yol>. Cikis: 0 sorunsuz, 2 hata var, 3 kullanim.
if ($argc < 3) { fwrite(STDERR, "kullanim: php uygula.php PUB BAK\n"); exit(3); }
$PUB = rtrim($argv[1], '/'); $BAK = rtrim($argv[2], '/'); $SRC = __DIR__; $V = "$SRC/veri";
$deg = 0; $zaten = 0; $hata = []; $LANGS = ['tr', 'en', 'de', 'ru'];

function oku($f) { return (is_file($f) && !is_link($f) && is_readable($f) && is_writable($f)) ? file_get_contents($f) : false; }
function veri($n) { global $V; $s = @file_get_contents("$V/$n"); if ($s === false || $s === '') { echo "HATA: tema/veri/$n okunamadi; hicbir dosyaya dokunulmadi\n"; exit(2); } return $s; }
function yaz($f, $yeni, $rel) {
  global $BAK;
  $eski = file_get_contents($f); $t = $f . '.tema-yeni.' . getmypid();
  if (file_put_contents($t, $yeni) !== strlen($yeni) || md5_file($t) !== md5($yeni)) { @unlink($t); return 'gecici dosya yazilamadi'; }
  $hb = "$BAK/$rel"; if (!is_dir(dirname($hb))) @mkdir(dirname($hb), 0700, true);
  if (!is_file($hb) && (!copy($f, $hb) || md5_file($hb) !== md5($eski))) { @unlink($hb); @unlink($t); return 'yedek alinamadi'; }
  @chmod($t, fileperms($f) & 0777);
  if (!rename($t, $f)) { @unlink($t); return 'yerine konamadi'; }
  clearstatcache(); if (md5_file($f) !== md5($yeni)) { @copy($hb, $f); return 'diskte dogrulanamadi, yedek geri kondu'; }
  return '';
}

// ---- veri
$D = ['ust_eski' => [], 'ust_yeni' => [], 'alt_eski' => [], 'alt_yeni' => [], 'fab_eski' => [], 'fab_yeni' => []];
foreach ($LANGS as $l) {
  for ($i = 1; is_file("$V/ust-eski-$l-$i.txt"); $i++) $D['ust_eski'][$l][] = veri("ust-eski-$l-$i.txt");
  if (empty($D['ust_eski'][$l])) { echo "HATA: tema/veri/ust-eski-$l-1.txt yok; hicbir dosyaya dokunulmadi\n"; exit(2); }
  foreach (['ust_yeni' => 'ust-yeni', 'alt_eski' => 'alt-eski', 'alt_yeni' => 'alt-yeni', 'fab_eski' => 'fab-eski', 'fab_yeni' => 'fab-yeni'] as $k => $n) $D[$k][$l] = veri("$n-$l.txt");
  if (strpos($D['ust_yeni'][$l], '{L3}') === false || substr($D['alt_eski'][$l], -9) !== '</footer>' || strpos($D['alt_yeni'][$l], 'referrerpolicy="origin"') === false)
    { echo "HATA: tema/veri ($l) beklenen bicimde degil; hicbir dosyaya dokunulmadi\n"; exit(2); }
}
$ARAC = []; for ($i = 1; is_file("$V/arac-eski-$i.txt"); $i++) $ARAC[] = [veri("arac-eski-$i.txt"), veri("arac-yeni-$i.txt")];
$GS = [veri('gs-eski.txt'), veri('gs-yeni.txt')];
$OT = json_decode(veri('otel.json'), true); if (!is_array($OT) || count($OT) < 1) { echo "HATA: tema/veri/otel.json okunamadi; hicbir dosyaya dokunulmadi\n"; exit(2); }
$AD = json_decode(veri('adinden.json'), true); if (!is_array($AD) || count($AD) < 1) { echo "HATA: tema/veri/adinden.json okunamadi; hicbir dosyaya dokunulmadi\n"; exit(2); }
$CSS = [veri('css-eski.txt'), veri('css-yeni.txt')]; $TC = [veri('tc-eski.txt'), veri('tc-yeni.txt')]; $JS = veri('js.txt');
if (strpos($CSS[1], '/yd/tema.css?v=') === false || !is_file("$PUB/yd/tema.css")) { echo "HATA: yd/tema.css yok (yd kopyasi yapilmamis); hicbir dosyaya dokunulmadi\n"; exit(2); }

// "Adinden Turizm" gorunur metinden kalkar (sahibin istegi 2026-12-22); JSON-LD (script) DEGISMEZ. Python karsiligi tema/tools/adinden_kural.py
function gorunur_adinden($s) { $t = preg_replace('#<script\b.*?</script>#s', '', $s); return $t === null ? -1 : preg_match_all('/ad[i\x{131}\x{130}I]nden/iu', $t); }
function ciftler($s, $cs) {
  foreach ($cs as $c) { if (!is_array($c) || count($c) !== 2 || substr_count($s, $c[0]) !== 1) return null; $s = str_replace($c[0], $c[1], $s); }
  return $s;
}
function adinden($s, $cs) {
  foreach ($cs as $c) { if (!is_array($c) || count($c) !== 2 || substr_count($s, $c[0]) !== 1) return null; $s = str_replace($c[0], $c[1], $s); }
  return gorunur_adinden($s) === 0 ? $s : null;
}

// hreflang x-default -> sayfanin TR karsiligi (sahibin karari 2026-12-22: "Turkce olsun"). Python karsiligi tema/tools/lib.py xdef().
// x-default ve hreflang="tr" <link> etiketleri TAM 1'er kez olmali; degilse null (sayfaya dokunulmaz). Baska hreflang satirina dokunulmaz.
function xdef($s) {
  if (preg_match_all('/<link rel="alternate" hreflang="x-default" href="([^"]*)">/', $s, $x) !== 1 || preg_match_all('/<link rel="alternate" hreflang="tr" href="([^"]*)">/', $s, $t) !== 1) return null;
  $eski = '<link rel="alternate" hreflang="x-default" href="' . $x[1][0] . '">';
  if (substr_count($s, $eski) !== 1) return null;
  return str_replace($eski, '<link rel="alternate" hreflang="x-default" href="' . $t[1][0] . '">', $s);
}
// ---- 1) ic sayfalar: python karsiligi tema/tools/chrome.py apply()
function donustur($s, &$neden) {
  global $D, $CSS, $TC, $JS, $ARAC, $LANGS, $GS;
  if (!preg_match('/<html lang="(tr|en|de|ru)"/', $s, $m)) { $neden = 'dil yok'; return null; }
  $l = $m[1];
  if (substr_count($s, '<div class="top">') !== 1) { $neden = 'ust bant tam 1 kez degil'; return null; }
  $a = strpos($s, '<div class="top">'); $b = strpos($s, '</header>', $a);
  if ($b === false) { $neden = 'baslik sonu yok'; return null; }
  $b += 9; $r = substr($s, $a, $b - $a);
  if (preg_match_all('/(<a class="lg" data-l="(tr|en|de|ru)" href=")([^"]*)"/', $r, $mm, PREG_SET_ORDER) !== 4) { $neden = 'dil baglantilari 4 degil'; return null; }
  $alts = []; foreach ($mm as $x) $alts[$x[2]] = $x[3];
  if (count($alts) !== 4) { $neden = 'dil baglantilari tekrarli'; return null; }
  $n = str_replace(' aria-current="page"', '', $r); $n = str_replace('class="ddb cur"', 'class="ddb"', $n);
  $PH = ['tr' => '{L0}', 'en' => '{L1}', 'de' => '{L2}', 'ru' => '{L3}'];
  $n = preg_replace_callback('/(<a class="lg" data-l="(tr|en|de|ru)" href=")[^"]*"/', function ($x) use ($PH) { return $x[1] . $PH[$x[2]] . '"'; }, $n);
  if (!in_array($n, $D['ust_eski'][$l], true)) { $neden = 'baslik beklenen eski halde degil'; return null; }
  $yeni = $D['ust_yeni'][$l]; foreach ($LANGS as $i => $x) $yeni = str_replace('{L' . $i . '}', $alts[$x], $yeni);
  foreach (['alt', 'fab'] as $k) if (substr_count($s, $D[$k . '_eski'][$l]) !== 1) { $neden = "$k tam 1 kez degil"; return null; }
  foreach ([$CSS[0], $TC[0], $GS[0], '</body>'] as $c) if (substr_count($s, $c) !== 1) { $neden = "capa tam 1 kez degil: " . substr($c, 0, 40); return null; }
  $t = substr($s, 0, $a) . $yeni . substr($s, $b);
  $t = str_replace($D['alt_eski'][$l], $D['alt_yeni'][$l], $t); $t = str_replace($D['fab_eski'][$l], $D['fab_yeni'][$l], $t);
  $t = str_replace($CSS[0], $CSS[1], $t); $t = str_replace($TC[0], $TC[1], $t); $t = str_replace($GS[0], $GS[1], $t); $t = str_replace('</body>', $JS . '</body>', $t);
  foreach ($ARAC as $p) $t = str_replace($p[0], $p[1], $t);
  if (substr_count($t, '<div class="top">') !== 0 || substr_count($t, $CSS[1]) !== 1 || substr_count($t, $GS[1]) !== 1 || substr_count($t, '</body>') !== 1) { $neden = 'yeni hal dogrulanamadi'; return null; }
  return $t;
}
$ANA = ['tr' => 'index.html', 'en' => 'en/index.html', 'de' => 'de/index.html', 'ru' => 'ru/index.html'];
$ic = 0; $icz = 0;
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($PUB, FilesystemIterator::SKIP_DOTS));
$liste = []; foreach ($it as $fi) { $f = $fi->getPathname(); $rel = substr($f, strlen($PUB) + 1);
  if (substr($f, -5) !== '.html' || strpos($rel, 'app/') === 0 || preg_match('#(^|/)yedek#', $rel) || is_link($f) || !$fi->isFile() || in_array($rel, $ANA, true)) continue; $liste[] = $rel; }
sort($liste);
foreach ($liste as $rel) {
  $f = "$PUB/$rel"; $s = file_get_contents($f); if ($s === false) { $hata[] = "$rel okunamadi"; continue; }
  if (strpos($s, $CSS[1]) !== false && strpos($s, '<div class="top">') === false) { $icz++; continue; }
  if (strpos($s, $CSS[0]) === false || strpos($s, '<div class="top">') === false) continue;   // yeni duzen (yd) sayfasi, panel vb. — dokunulmaz
  if (oku($f) === false) { $hata[] = "$rel yazilamiyor"; continue; }
  $neden = ''; $y = donustur($s, $neden);
  if ($y === null) { $hata[] = "$rel: $neden; dokunulmadi"; continue; }
  $y = xdef($y); if ($y === null) { $hata[] = "$rel: x-default/tr hreflang baglantisi tam 1 kez degil; dokunulmadi"; continue; }
  if (isset($OT[$rel])) { $y = ciftler($y, $OT[$rel]); if ($y === null) { $hata[] = "$rel: otel listesi capasi tam 1 kez degil; dokunulmadi"; continue; } }
  if (isset($AD[$rel])) { $y = adinden($y, $AD[$rel]); if ($y === null) { $hata[] = "$rel: Adinden capasi tam 1 kez degil ya da gorunur metin kaldi; dokunulmadi"; continue; } }
  elseif (gorunur_adinden($y) !== 0) { $hata[] = "$rel: listede olmayan gorunur Adinden metni; dokunulmadi"; continue; }
  $e = yaz($f, $y, $rel); if ($e) $hata[] = "$rel: $e"; else { $deg++; $ic++; }
}

// ---- 2) ana sayfalar
$MD = []; foreach (explode("\n", trim(veri('ana-md5.txt'))) as $sat) { $p = explode(' ', trim($sat)); if (count($p) === 3) $MD[$p[0]] = [$p[1], $p[2]]; }
$ana = 0; $anaz = 0;
foreach ($ANA as $l => $rel) {
  $f = "$PUB/$rel"; $s = oku($f); $y = @file_get_contents("$SRC/ana/$l.html");
  if (!isset($MD[$l]) || $y === false || md5($y) !== $MD[$l][1]) { $hata[] = "tema/ana/$l.html okunamadi ya da md5 tutmadi; $rel dokunulmadi"; continue; }
  if ($s === false) { $hata[] = "$rel yok/okunamiyor/yazilamiyor"; continue; }
  if (md5($s) === $MD[$l][1]) { $anaz++; continue; }
  if (md5($s) !== $MD[$l][0]) { $hata[] = "$rel beklenen canli halde degil (md5 farkli); dokunulmadi"; continue; }
  $e = yaz($f, $y, $rel); if ($e) $hata[] = "$rel: $e"; else { $deg++; $ana++; }
}

// ---- 3) mobil uygulama (ya hepsi ya hicbiri)
$M_APP = '/* --- tema-2026-12-22 (sahibin onayi)';
$ACSS = @file_get_contents("$SRC/app/app.css"); $MCSS = @file_get_contents("$SRC/../mobil/app.css");
$LOGO = ['logo-altin-120.webp', 'logo-altin-220.webp'];
$HL = ['<picture><source srcset="img/logo-s-90.webp" type="image/webp"><img class="blogo" src="img/logo-s.png" alt="" width="44" height="28"></picture>',
       '<img class="blogo" src="img/logo-altin-120.webp" alt="" width="44" height="28">'];
$FL = ['<picture><source srcset="img/logo-300.avif" type="image/avif"><source srcset="img/logo-300.webp" type="image/webp"><img src="img/logo.png" alt="Antalyaairportvip.com" width="150" height="93"></picture>',
       '<picture><img src="img/logo-altin-220.webp" alt="Antalyaairportvip.com" width="150" height="95" loading="lazy"></picture>'];
$ATC = ['<meta name="theme-color" content="#5b2a86">', '<meta name="theme-color" content="#542A7D">'];
$MTC = ['"theme_color": "#5b2a86"', '"theme_color": "#542A7D"'];
$SWA = ['"img/logo-s-90.webp", ', '"img/logo-s-90.webp", "img/logo-altin-120.webp", "img/logo-altin-220.webp", '];
$appz = ''; $app = '';
$fa = "$PUB/app/style.css"; $fi = "$PUB/app/index.html"; $fw = "$PUB/app/sw.js"; $fm = "$PUB/app/manifest.webmanifest";
$sa = oku($fa); $si = oku($fi); $sw = oku($fw); $sm = oku($fm);
if ($ACSS === false || strpos($ACSS, $M_APP) !== 0 || substr_count($ACSS, $M_APP) !== 1 || $MCSS === false) $hata[] = 'tema/app/app.css ya da mobil/app.css okunamadi; uygulamaya dokunulmadi';
elseif ($sa === false || $si === false || $sw === false || $sm === false) $hata[] = 'app/style.css, app/index.html, app/sw.js ya da app/manifest.webmanifest yok/okunamiyor; uygulamaya dokunulmadi';
elseif (substr_count($sa, $M_APP) > 0) {
  if (substr_count($sa, $ACSS) === 1 && substr($sa, -strlen($ACSS)) === $ACSS && substr_count($si, $HL[1]) === 1 && substr_count($si, $FL[1]) === 1 && substr_count($sw, $SWA[1]) === 1 && substr_count($sm, $MTC[1]) === 1) $appz = 'zaten';
  else $hata[] = 'app: tema blogu farkli/yarim halde var; dokunulmadi';
} elseif (substr_count($sa, $MCSS) !== 1 || substr($sa, -strlen($MCSS)) !== $MCSS) $hata[] = 'app/style.css: capa (mobil blogu dosya sonunda) tam 1 kez degil; uygulamaya dokunulmadi';
elseif (substr_count($si, $HL[0]) !== 1 || substr_count($si, $FL[0]) !== 1 || substr_count($si, $ATC[0]) !== 1) $hata[] = 'app/index.html: logo/theme-color capasi tam 1 kez degil; uygulamaya dokunulmadi';
elseif (preg_match_all('/var SHELL = "aav-shell-v(\d+)";/', $sw, $m) !== 1 || substr_count($sw, $SWA[0]) !== 1) $hata[] = 'app/sw.js: SHELL surumu ya da dosya listesi capasi tam 1 kez degil; uygulamaya dokunulmadi';
elseif (substr_count($sm, $MTC[0]) !== 1) $hata[] = 'app/manifest.webmanifest: theme_color capasi tam 1 kez degil; uygulamaya dokunulmadi';
else {
  $lok = true;
  foreach ($LOGO as $n) { $k = "$SRC/app/$n"; $h = "$PUB/app/img/$n";
    if (!is_file($k) || filesize($k) < 1000) { $lok = false; $hata[] = "tema/app/$n yok"; break; }
    if (file_exists($h) || is_link($h)) { if (is_link($h) || md5_file($h) !== md5_file($k)) { $lok = false; $hata[] = "app/img/$n: ayni adla FARKLI dosya var; uygulamaya dokunulmadi"; break; } continue; }
    $t = "$h.tema-yeni." . getmypid();
    if (!copy($k, $t) || md5_file($t) !== md5_file($k)) { @unlink($t); $lok = false; $hata[] = "app/img/$n kopyalanamadi"; break; }
    @chmod($t, fileperms("$PUB/app/img/logo.png") & 0777);
    if (!rename($t, $h)) { @unlink($t); $lok = false; $hata[] = "app/img/$n yerine konamadi"; break; }
  }
  if ($lok) {
    $n = (int)$m[1][0]; $v1 = "var SHELL = \"aav-shell-v$n\";"; $v2 = 'var SHELL = "aav-shell-v' . ($n + 1) . '";';
    $ya = $sa . $ACSS;
    $yi = str_replace([$HL[0], $FL[0], $ATC[0]], [$HL[1], $FL[1], $ATC[1]], $si);
    $yw = str_replace([$v1, $SWA[0]], [$v2, $SWA[1]], $sw);
    $ym = str_replace($MTC[0], $MTC[1], $sm);
    if (substr_count($ya, $ACSS) !== 1 || strncmp($ya, $sa, strlen($sa)) !== 0 || substr_count($yi, $HL[1]) !== 1 || substr_count($yi, $FL[1]) !== 1 || substr_count($yi, $HL[0]) !== 0
        || substr_count($yw, $v2) !== 1 || substr_count($yw, $v1) !== 0 || substr_count($yw, $SWA[1]) !== 1 || substr_count($ym, $MTC[1]) !== 1 || substr_count($ym, $MTC[0]) !== 0 || strlen($ym) !== strlen($sm)
        || strpos($yi, 'tursab.org.tr/tr/ddsv') === false || strpos($yi, 'class="fmap"') === false || strpos($ya, 'tursab-dds 2026-12-18') === false || strpos($yw, 'img/tursab-dds-tr-290.webp') === false)
      $hata[] = 'uygulama yeni hali dogrulanamadi; dokunulmadi';
    else {
      $yapilan = [];
      foreach ([['app/style.css', $fa, $ya], ['app/index.html', $fi, $yi], ['app/sw.js', $fw, $yw], ['app/manifest.webmanifest', $fm, $ym]] as $x) {
        $e = yaz($x[1], $x[2], $x[0]);
        if ($e) { foreach ($yapilan as $g) @copy("$BAK/$g[0]", $g[1]); $hata[] = "$x[0]: $e; uygulama dosyalari yedekten geri kondu"; $yapilan = null; break; }
        $yapilan[] = $x;
      }
      if ($yapilan !== null) { $deg += 4; $app = "sw.js aav-shell-v$n -> v" . ($n + 1); }
    }
  }
}
// ---- 4) 404.html (sahibin istegi 2026-12-22: yeni duzen): canli md5 tutarsa depodaki 404.html ile degisir; ErrorDocument/.htaccess DEGISMEZ
$M4 = explode(' ', trim(veri('404-md5.txt'))); $y4 = @file_get_contents("$SRC/../404.html"); $f4 = "$PUB/404.html"; $s4 = oku($f4); $e404 = 'degismedi';
if (count($M4) !== 2 || $y4 === false || md5($y4) !== $M4[1]) $hata[] = '404.html (depo) okunamadi ya da md5 tutmadi; dokunulmadi';
elseif ($s4 === false) $hata[] = '404.html yok/okunamiyor/yazilamiyor';
elseif (md5($s4) === $M4[1]) $e404 = 'zaten';
elseif (md5($s4) !== $M4[0]) $hata[] = '404.html beklenen canli halde degil (md5 farkli); dokunulmadi';
else { $e = yaz($f4, $y4, '404.html'); if ($e) $hata[] = "404.html: $e"; else { $deg++; $e404 = 'degisti'; } }
// ---- 5) site haritalari (sahibin karari 2026-12-22, x-default "Turkce olsun"): her <url> icindeki xhtml:link x-default -> ayni <url>'deki hreflang="tr" adresi.
// x-default iceren her <url>'de x-default ve tr TAM 1'er kez olmali; bir <url> bile uymazsa O DOSYAYA DOKUNULMAZ, HATA. Baska satira dokunulmaz. Python karsiligi tema/tools/smxdef.py
function xdef_sm($s, &$n) {
  $n = 0; $bad = false; $say = 0;
  $r = preg_replace_callback('#<url>.*?</url>#s', function ($m) use (&$n, &$bad, &$say) {
    $u = $m[0]; if (strpos($u, 'x-default') === false) return $u;
    $say++;
    $cx = preg_match_all('#<xhtml:link rel="alternate" hreflang="x-default" href="([^"]*)"/>#', $u, $x);
    $ct = preg_match_all('#<xhtml:link rel="alternate" hreflang="tr" href="([^"]*)"/>#', $u, $t);
    if ($cx !== 1 || $ct !== 1 || substr_count($u, 'x-default') !== 1) { $bad = true; return $u; }
    if ($x[1][0] === $t[1][0]) return $u;
    $n++; return str_replace($x[0][0], '<xhtml:link rel="alternate" hreflang="x-default" href="' . $t[1][0] . '"/>', $u);
  }, $s);
  if ($r === null || $bad || substr_count($s, 'x-default') !== $say) return null;
  return $r;
}
$esm = [];
foreach (['sitemap.xml', 'sitemap-yeni-duzen.xml'] as $sm) {
  $f = "$PUB/$sm"; if (!is_file($f)) { $esm[] = "$sm yok"; continue; }
  $s = oku($f); if ($s === false) { $hata[] = "$sm okunamiyor/yazilamiyor"; continue; }
  $n = 0; $y = xdef_sm($s, $n);
  if ($y === null) { $hata[] = "$sm: x-default/tr satiri bir <url> icinde tam 1 kez degil; dokunulmadi"; continue; }
  if ($n === 0) { $esm[] = "$sm zaten"; continue; }
  $e = yaz($f, $y, $sm); if ($e) $hata[] = "$sm: $e"; else { $deg++; $esm[] = "$sm $n adres"; }
}
$ozet = "yama: ic sayfa degisen $ic, zaten $icz; ana sayfa degisen $ana, zaten $anaz; uygulama " . ($app ?: ($appz ?: 'degismedi')) . "; 404 $e404; site haritasi x-default " . implode(", ", $esm);
if ($hata) $ozet .= ', HATA ' . count($hata) . ': ' . implode(' | ', array_slice($hata, 0, 8));
echo "$ozet\n";
exit($hata ? 2 : 0);
