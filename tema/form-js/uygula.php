<?php
// Rezervasyon formu JS duzeltmesi (2026-12-22): canli assets/app.js ve app/app.js dosyalari depodaki tema/form-js/app.js ve tema/form-js/app-app.js ile DEGISIR.
// Kullanim: php tema/form-js/uygula.php yama|anahtar PUBLIC_HTML_DIZINI YEDEK_DIZINI
// Form alanlarinin id/name degerleri ve rezervasyon.php'ye giden POST verisi DEGISMEZ (yeni JS yalniz onayli duzeltmeleri tasir). PHP, paneller, .htaccess DEGISMEZ.
//  yama (bir kez; isaret dosyasini form-js-calistir.sh koyar). tema/form-js/md5.txt satirlari: "<canli yol> <canli md5> <yeni md5> <depo dosyasi>"
//    - depodaki yeni dosyalarin md5'i md5.txt'teki yeni md5 ile ayni olmali; degilse HICBIR dosyaya dokunulmaz, HATA.
//    - YA HEPSI YA HICBIRI: iki canli dosyanin md5'i de md5.txt'teki CANLI md5 ise ikisi birden degisir + app/sw.js SHELL +1 (aav-shell-vN tam 1 kez).
//      Ikisi de zaten yeni md5'teyse "zaten". Baska her durumda (biri farkli, biri eksik, sw.js capasi yok) HICBIRINE dokunulmaz, HATA.
//    - Yazma sirasinda bir dosya basarisiz olursa once yazilanlar yedekten geri konur.
//  anahtar (HER deploy'da, idempotent; .cpanel.yml'de tema-calistir.sh'tan ve tum app.js?v= halkalarindan SONRA): site sayfalarinda (*.html; app/ ve yedek klasorleri HARIC)
//    assets/app.js diskte yeni md5'teyse her "assets/app.js?v=X" (X ne olursa) -> ?v=K; K = yeni app.js md5'inin ilk 10 hanesi (dosyaya bagli anahtar).
//    Degilse geri: ?v=K -> ?v=20261221a (mobil-calistir.sh halkasi). panel-saat on yuzu yapilmis + diskte dogrulanmissa K = panel-saat anahtari (asagida). Depodaki sayfalar ESKI anahtarla gelir: eski icerik hicbir an yeni anahtarla sunulmaz.
//    /app/ sayfasi app.js'i ?v= olmadan yukler; uygulamada onbellek SHELL +1 ile yenilenir (sw.js install cache:"reload").
// Gecici dosya hedefin yaninda (<dosya>.formjs-yeni.PID), izinler korunur, rename ile yerine konur, diskte md5 ile dogrulanir.
// Yedek: YEDEK_DIZINI/<goreli yol>; anahtar adiminda ayni icerik (md5 + yol, ~/.form-js-yedekler) bir kez yedeklenir. Cikis: 0 sorunsuz, 2 hata var, 3 kullanim.
if ($argc < 4 || !in_array($argv[1], ['yama', 'anahtar'], true)) { fwrite(STDERR, "kullanim: php uygula.php yama|anahtar PUB BAK\n"); exit(3); }
$IS = $argv[1]; $PUB = rtrim($argv[2], '/'); $BAK = rtrim($argv[3], '/'); $SRC = __DIR__;
$hata = []; $ESKI_K = '20261221a'; $YM = null; $YMF = ''; $YL = null; $REPO = dirname(dirname(__DIR__)); // $YM: anahtar adiminin yedek listesi (yama'da kullanilmaz)

function oku($f) { return (is_file($f) && !is_link($f) && is_readable($f) && is_writable($f)) ? file_get_contents($f) : false; }
function yaz($f, $yeni, $rel) {
  global $BAK, $YM, $YMF, $REPO, $YL;
  $eski = file_get_contents($f); $t = $f . '.formjs-yeni.' . getmypid();
  if (file_put_contents($t, $yeni) !== strlen($yeni) || md5_file($t) !== md5($yeni)) { @unlink($t); return 'gecici dosya yazilamadi'; }
  // anahtar adiminda yedek ATLANIR yalniz su iki durumda (ilk yedek her zaman alinir):
  //  - sayfa bu deploy'un depo kopyasiyla (cPanel depo klonu, deploy'un calisma dizini) bayt bayt ayni: o hal depoda (git gecmisinde) duruyor;
  //  - ayni icerik (md5 + yol) daha once yedeklendi ve o yedek dosyasi HALA yerinde (~/.form-js-yedekler satiri: "md5 yol<TAB>yedek klasoru").
  $me = md5($eski); $sat = "$me $rel"; $hb = "$BAK/$rel"; $atla = false;
  if ($YM !== null && !is_file($hb)) {
    if (is_file("$REPO/$rel") && !is_link("$REPO/$rel") && filesize("$REPO/$rel") === strlen($eski) && md5_file("$REPO/$rel") === $me) $atla = true;
    elseif (isset($YM[$sat]) && is_file($YM[$sat] . "/$rel")) $atla = true;
  }
  if (!$atla) {
    if (!is_dir(dirname($hb))) @mkdir(dirname($hb), 0700, true);
    if (!is_file($hb) && (!copy($f, $hb) || md5_file($hb) !== $me)) { @unlink($hb); @unlink($t); return 'yedek alinamadi'; }
    if ($YM !== null && ($YM[$sat] ?? '') !== $BAK) { if (@file_put_contents($YMF, "$sat\t$BAK\n", FILE_APPEND) === false) { @unlink($t); return 'yedek listesi yazilamadi'; } $YM[$sat] = $BAK; }
  }
  @chmod($t, fileperms($f) & 0777);
  if (!rename($t, $f)) { @unlink($t); return 'yerine konamadi'; }
  clearstatcache(); if (md5_file($f) !== md5($yeni)) { if ($atla) @file_put_contents($f, $eski); else @copy($hb, $f); return 'diskte dogrulanamadi, yedek geri kondu'; }
  if ($YL !== null) @file_put_contents($YL, md5($yeni) . " $rel\n", FILE_APPEND);
  return '';
}

// ---- veri
$MD = [];
foreach (explode("\n", trim((string)@file_get_contents("$SRC/md5.txt"))) as $sat) {
  $p = preg_split('/\s+/', trim($sat));
  if (count($p) === 4 && preg_match('/^[0-9a-f]{32}$/', $p[1]) && preg_match('/^[0-9a-f]{32}$/', $p[2])) $MD[$p[0]] = ['canli' => $p[1], 'yeni' => $p[2], 'dosya' => $p[3]];
}
if (!isset($MD['assets/app.js'], $MD['app/app.js']) || count($MD) !== 2) { echo "HATA: tema/form-js/md5.txt okunamadi ya da 2 satir degil; hicbir dosyaya dokunulmadi\n"; exit(2); }
$K = substr($MD['assets/app.js']['yeni'], 0, 10);

if ($IS === 'yama') {
  $Y = []; $S = [];
  foreach ($MD as $rel => $m) {
    $y = @file_get_contents("$SRC/" . basename($m['dosya']));
    if ($y === false || md5($y) !== $m['yeni']) { echo "HATA: tema/form-js/" . basename($m['dosya']) . " okunamadi ya da md5.txt ile tutmadi; hicbir dosyaya dokunulmadi\n"; exit(2); }
    $Y[$rel] = $y; $S[$rel] = oku("$PUB/$rel");
  }
  $durum = [];
  foreach ($MD as $rel => $m) {
    if ($S[$rel] === false) { $hata[] = "$rel yok/okunamiyor/yazilamiyor"; $durum[$rel] = 'yok'; continue; }
    $h = md5($S[$rel]);
    $durum[$rel] = $h === $m['yeni'] ? 'zaten' : ($h === $m['canli'] ? 'eski' : 'farkli');
    if ($durum[$rel] === 'farkli') $hata[] = "$rel beklenen canli halde degil (md5 $h, beklenen {$m['canli']})";
  }
  $fw = "$PUB/app/sw.js"; $sw = oku($fw); $sv = '';
  if ($hata) $hata[] = 'iki dosyaya da dokunulmadi';
  elseif ($durum['assets/app.js'] === 'zaten' && $durum['app/app.js'] === 'zaten') { echo "yama: zaten (iki dosya da yeni md5'te)\n"; exit(0); }
  elseif ($durum['assets/app.js'] !== 'eski' || $durum['app/app.js'] !== 'eski') $hata[] = 'dosyalardan biri yeni biri eski (yarim hal); iki dosyaya da dokunulmadi';
  elseif ($sw === false) $hata[] = 'app/sw.js yok/okunamiyor/yazilamiyor; iki dosyaya da dokunulmadi';
  elseif (preg_match_all('/var SHELL = "aav-shell-v(\d+)";/', $sw, $m) !== 1) $hata[] = 'app/sw.js: SHELL surumu tam 1 kez degil; iki dosyaya da dokunulmadi';
  else {
    $n = (int)$m[1][0]; $v1 = "var SHELL = \"aav-shell-v$n\";"; $v2 = 'var SHELL = "aav-shell-v' . ($n + 1) . '";';
    $yw = str_replace($v1, $v2, $sw);
    if (substr_count($yw, $v2) !== 1 || substr_count($yw, $v1) !== 0 || strlen($yw) !== strlen($sw) + strlen($v2) - strlen($v1) || strpos($yw, '"app.js"') === false)
      $hata[] = 'app/sw.js yeni hali dogrulanamadi; iki dosyaya da dokunulmadi';
    else {
      $yapilan = [];
      foreach ([['assets/app.js', $Y['assets/app.js']], ['app/app.js', $Y['app/app.js']], ['app/sw.js', $yw]] as $x) {
        $e = yaz("$PUB/$x[0]", $x[1], $x[0]);
        if ($e) { foreach ($yapilan as $g) @copy("$BAK/$g", "$PUB/$g"); $hata[] = "$x[0]: $e; once yazilanlar yedekten geri kondu"; $yapilan = null; break; }
        $yapilan[] = $x[0];
      }
      if ($yapilan !== null) $sv = "assets/app.js + app/app.js degisti, sw.js aav-shell-v$n -> v" . ($n + 1);
    }
  }
  $ozet = 'yama: ' . ($sv ?: 'degismedi');
} else {
  $aj = oku("$PUB/assets/app.js"); $ok = $aj !== false && md5($aj) === $MD['assets/app.js']['yeni'];
  // panel-saat devri (2026-12-23): panel-saat on yuzu yapildiysa (isaret ~/.panel-saat-on-eklendi; yalniz bes PHP yamasi dogrulaninca konur)
  // VE diskteki app.js panel-saat/md5.txt'teki yeni md5'teyse hedef panel-saat'in anahtaridir (ilk 10 hane). Boylece bu adim sayfalari
  // eski anahtara geri cevirip panel-saat'in yeniden ileri almasina (her deploy'da cift yazma + cift yedek) yol acmaz. Baska her durumda eski davranis.
  $PS = ''; $hm = $aj === false ? '' : md5($aj);
  if (!$ok && $hm !== '' && is_file(getenv('HOME') . '/.panel-saat-on-eklendi')) {
    foreach (explode("\n", trim((string)@file_get_contents(dirname(dirname($SRC)) . '/panel-saat/md5.txt'))) as $sat) {
      $p = preg_split('/\s+/', trim($sat));
      if (count($p) === 4 && $p[0] === 'assets/app.js' && preg_match('/^[0-9a-f]{32}$/', $p[2]) && $p[2] === $hm) { $ok = true; $K = substr($p[2], 0, 10); $PS = ' (panel-saat hali)'; }
    }
  }
  $YMF = getenv('HOME') . '/.form-js-yedekler'; $YM = [];
  foreach (explode("\n", (string)@file_get_contents($YMF)) as $x) { $p = explode("\t", $x, 2); if (count($p) === 2 && $p[0] !== '' && $p[1] !== '') $YM[$p[0]] = $p[1]; }
  // bu deploy'da yazilan sayfalar (md5 + yol): panel-saat anahtar adimi bunlari yeniden yedeklemez (once hali burada ya da depoda)
  $YL = getenv('HOME') . '/.form-js-yazilan'; @file_put_contents($YL, '');
  $sayfa = 0;
  $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($PUB, FilesystemIterator::SKIP_DOTS));
  foreach ($it as $fi) {
    $f = $fi->getPathname(); $rel = substr($f, strlen($PUB) + 1);
    if (substr($f, -5) !== '.html' || strpos($rel, 'app/') === 0 || preg_match('#(^|/)yedek#', $rel) || is_link($f) || !$fi->isFile()) continue;
    $s = file_get_contents($f); if ($s === false) { $hata[] = "$rel okunamadi"; continue; }
    if (strpos($s, 'assets/app.js?v=') === false) continue;
    $once = preg_match_all('#assets/app\.js\?v=[0-9a-z]+"#', $s);
    if ($ok) $y = preg_replace('#assets/app\.js\?v=[0-9a-z]+"#', 'assets/app.js?v=' . $K . '"', $s);
    else $y = str_replace('assets/app.js?v=' . $K . '"', 'assets/app.js?v=' . $ESKI_K . '"', $s);
    if ($y === null || $y === $s) continue;
    $iz = function ($t) { return preg_replace('#assets/app\.js\?v=[0-9a-z]+"#', '', $t); };
    if (preg_match_all('#assets/app\.js\?v=[0-9a-z]+"#', $y) !== $once || $iz($y) !== $iz($s)) { $hata[] = "$rel: anahtar degisimi dogrulanamadi"; continue; }
    $e = yaz($f, $y, $rel); if ($e) $hata[] = "$rel: $e"; else $sayfa++;
  }
  $ozet = "anahtar: degisen sayfa $sayfa, app.js " . ($ok ? $K . $PS : "yeni dosya YOK -> $ESKI_K");
}
if ($hata) $ozet .= ', HATA ' . count($hata) . ': ' . implode(' | ', array_slice($hata, 0, 8));
echo "$ozet\n";
exit($hata ? 2 : 0);
