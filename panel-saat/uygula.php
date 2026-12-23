<?php
// Rezervasyon formu "havalimanina giderken Alinis saati + Ucus saati" (form-saat, sahibin istegi 2026-12-23): ON YUZ (site + /app/).
// Kullanim: php panel-saat/uygula.php yama|anahtar PUBLIC_HTML_DIZINI YEDEK_DIZINI
// panel-saat-calistir.sh bunu YALNIZ saat grubu PHP dosyalari (rezervasyon, aav-ortak, yonetim, surucu) yamali dogrulandiktan sonra "yama" ile cagirir:
// yeni istemci bos saat gonderebilir; yamasiz sunucu bunu reddederdi. Eski istemci + yeni sunucu zaten calisir (geriye uyumlu).
//  yama (bir kez; isareti panel-saat-calistir.sh koyar). panel-saat/md5.txt satirlari: "<canli yol> <canli md5> <yeni md5> <depo dosyasi>"
//    canli md5 = tema/form-js'in yeni md5'i (form-js yamasindan sonraki hal). Depodaki dosyalar md5.txt'teki yeni md5'te olmali; degilse HICBIR dosyaya dokunulmaz.
//    YA HEPSI YA HICBIRI: assets/app.js ve app/app.js ikisi de canli md5'te ise ikisi birden degisir + app/sw.js SHELL +1 (aav-shell-vN tam 1 kez).
//    Ikisi de zaten yeni md5'teyse "zaten". Baska her durumda HICBIRINE dokunulmaz, HATA. Yazma sirasinda bir dosya basarisiz olursa once yazilanlar yedekten geri.
//  anahtar (HER deploy'da, idempotent; .cpanel.yml'de form-js ve tum app.js?v= halkalarindan SONRA): site sayfalarinda (*.html; app/ ve yedek klasorleri HARIC)
//    assets/app.js diskte yeni md5'teyse her "assets/app.js?v=X\"" -> ?v=K (K = yeni md5'in ilk 10 hanesi).
//    Degilse geri: ?v=K -> form-js anahtari (diskteki app.js form-js halindeyse, canli md5'in ilk 10 hanesi) ya da 20261221a. Baska anahtara dokunulmaz.
//    /app/ sayfasi app.js'i ?v= olmadan yukler; uygulamada onbellek SHELL +1 ile yenilenir.
// Form alanlarinin id/name degerleri DEGISMEZ; POST verisine yalniz "ftime" eklenir; "time"/"rtime" yalniz havalimanina giderken bos olabilir.
// Gecici dosya hedefin yaninda (<dosya>.saat-yeni.PID), izinler korunur, rename ile yerine konur, diskte md5 ile dogrulanir.
// Yedek: YEDEK_DIZINI/<goreli yol>. Cikis: 0 sorunsuz, 2 hata var, 3 kullanim.
if ($argc < 4 || !in_array($argv[1], ['yama', 'anahtar'], true)) { fwrite(STDERR, "kullanim: php uygula.php yama|anahtar PUB BAK\n"); exit(3); }
$IS = $argv[1]; $PUB = rtrim($argv[2], '/'); $BAK = rtrim($argv[3], '/'); $SRC = __DIR__;
$hata = []; $ESKI_K = '20261221a'; $FY = null; $REPO = dirname(__DIR__);

function oku($f) { return (is_file($f) && !is_link($f) && is_readable($f) && is_writable($f)) ? file_get_contents($f) : false; }
function yaz($f, $yeni, $rel) {
  global $BAK, $FY, $REPO;
  $eski = file_get_contents($f); $t = $f . '.saat-yeni.' . getmypid();
  if (file_put_contents($t, $yeni) !== strlen($yeni) || md5_file($t) !== md5($yeni)) { @unlink($t); return 'gecici dosya yazilamadi'; }
  // anahtar adiminda yedek ATLANIR: sayfa bu deploy'da form-js anahtar adiminin yazdigi halde (~/.form-js-yazilan; once hali form-js
  // yedeginde ya da depoda) ya da bu deploy'un depo kopyasiyla bayt bayt ayni. Baska her durumda yedeklenir.
  $me = md5($eski); $hb = "$BAK/$rel";
  $atla = $FY !== null && !is_file($hb) && (isset($FY["$me $rel"]) || (is_file("$REPO/$rel") && !is_link("$REPO/$rel") && filesize("$REPO/$rel") === strlen($eski) && md5_file("$REPO/$rel") === $me));
  if (!$atla) {
    if (!is_dir(dirname($hb))) @mkdir(dirname($hb), 0700, true);
    if (!is_file($hb) && (!copy($f, $hb) || md5_file($hb) !== $me)) { @unlink($hb); @unlink($t); return 'yedek alinamadi'; }
  }
  @chmod($t, fileperms($f) & 0777);
  if (!rename($t, $f)) { @unlink($t); return 'yerine konamadi'; }
  clearstatcache(); if (md5_file($f) !== md5($yeni)) { if ($atla) @file_put_contents($f, $eski); else @copy($hb, $f); return 'diskte dogrulanamadi, yedek geri kondu'; }
  return '';
}

// ---- veri
$MD = [];
foreach (explode("\n", trim((string)@file_get_contents("$SRC/md5.txt"))) as $sat) {
  $p = preg_split('/\s+/', trim($sat));
  if (count($p) === 4 && preg_match('/^[0-9a-f]{32}$/', $p[1]) && preg_match('/^[0-9a-f]{32}$/', $p[2])) $MD[$p[0]] = ['canli' => $p[1], 'yeni' => $p[2], 'dosya' => $p[3]];
}
if (!isset($MD['assets/app.js'], $MD['app/app.js']) || count($MD) !== 2) { echo "HATA: panel-saat/md5.txt okunamadi ya da 2 satir degil; hicbir dosyaya dokunulmadi\n"; exit(2); }
$K = substr($MD['assets/app.js']['yeni'], 0, 10); $K0 = substr($MD['assets/app.js']['canli'], 0, 10);

if ($IS === 'yama') {
  $Y = []; $S = [];
  foreach ($MD as $rel => $m) {
    $y = @file_get_contents("$SRC/" . basename($m['dosya']));
    if ($y === false || md5($y) !== $m['yeni']) { echo "HATA: panel-saat/" . basename($m['dosya']) . " okunamadi ya da md5.txt ile tutmadi; hicbir dosyaya dokunulmadi\n"; exit(2); }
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
  $aj = oku("$PUB/assets/app.js"); $hm = $aj === false ? '' : md5($aj); $ok = $hm === $MD['assets/app.js']['yeni'];
  $geri = $hm === $MD['assets/app.js']['canli'] ? $K0 : $ESKI_K;
  $FY = []; $fyf = getenv('HOME') . '/.form-js-yazilan';
  if (is_file($fyf) && time() - filemtime($fyf) < 3600) foreach (explode("\n", (string)@file_get_contents($fyf)) as $x) if ($x !== '') $FY[$x] = 1;
  $sayfa = 0;
  $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($PUB, FilesystemIterator::SKIP_DOTS));
  foreach ($it as $fi) {
    $f = $fi->getPathname(); $rel = substr($f, strlen($PUB) + 1);
    if (substr($f, -5) !== '.html' || strpos($rel, 'app/') === 0 || preg_match('#(^|/)yedek#', $rel) || is_link($f) || !$fi->isFile()) continue;
    $s = file_get_contents($f); if ($s === false) { $hata[] = "$rel okunamadi"; continue; }
    if (strpos($s, 'assets/app.js?v=') === false) continue;
    $once = preg_match_all('#assets/app\.js\?v=[0-9a-z]+"#', $s);
    if ($ok) $y = preg_replace('#assets/app\.js\?v=[0-9a-z]+"#', 'assets/app.js?v=' . $K . '"', $s);
    else $y = str_replace('assets/app.js?v=' . $K . '"', 'assets/app.js?v=' . $geri . '"', $s);
    if ($y === null || $y === $s) continue;
    $iz = function ($t) { return preg_replace('#assets/app\.js\?v=[0-9a-z]+"#', '', $t); };
    if (preg_match_all('#assets/app\.js\?v=[0-9a-z]+"#', $y) !== $once || $iz($y) !== $iz($s)) { $hata[] = "$rel: anahtar degisimi dogrulanamadi"; continue; }
    $e = yaz($f, $y, $rel); if ($e) $hata[] = "$rel: $e"; else $sayfa++;
  }
  $ozet = "anahtar: degisen sayfa $sayfa, app.js " . ($ok ? $K : "form-saat hali YOK -> $geri");
}
if ($hata) $ozet .= ', HATA ' . count($hata) . ': ' . implode(' | ', array_slice($hata, 0, 8));
echo "$ozet\n";
exit($hata ? 2 : 0);
