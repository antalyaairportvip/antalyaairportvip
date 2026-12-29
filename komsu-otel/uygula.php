<?php
// Fethiye / Oludeniz / Gocek / Faralya otelleri rezervasyon formu aramasinda (sahibin istegi 2026-12-25): ON YUZ (site + /app/).
// Kullanim: php komsu-otel/uygula.php PUBLIC_HTML_DIZINI YEDEK_DIZINI     (komsu-otel-calistir.sh cagirir)
//  1) assets/komsu-otel.js: YENI dosya, HER deploy'da depodakiyle ayni yapilir (app.js bunu arama kutusuna ilk dokunusta ister; dosya yoksa arama eskisi gibi calisir).
//  2) assets/app.js + app/app.js + app/sw.js (SHELL +1): YA HEPSI YA HICBIRI. md5.txt satirlari "<canli yol> <canli md5> <yeni md5> <depo dosyasi>".
//     Iki JS de canli md5'teyse birlikte degisir; ikisi de yeni md5'teyse "zaten"; baska her durumda hicbirine dokunulmaz, HATA.
//     Yazma sirasinda biri basarisiz olursa once yazilanlar yedekten geri konur.
//  Sayfalardaki assets/app.js?v= anahtarini form-js / panel-saat "anahtar" adimlari panel-saat/md5.txt'ten yazar (yalniz diskteki app.js yeni md5'teyse).
// Form alanlari, POST verisinin alan adlari, fiyat tablosu, PHP ve paneller DEGISMEZ. Cikis: 0 sorunsuz, 2 hata, 3 kullanim.
if ($argc < 3) { fwrite(STDERR, "kullanim: php uygula.php PUB BAK\n"); exit(3); }
$PUB = rtrim($argv[1], '/'); $BAK = rtrim($argv[2], '/'); $SRC = __DIR__;
function oku($f) { return (is_file($f) && !is_link($f) && is_readable($f) && is_writable($f)) ? file_get_contents($f) : false; }
function dur($m) { echo "HATA: $m\n"; exit(2); }
function yaz($f, $yeni, $rel) {
  global $BAK; $var = is_file($f); $hb = "$BAK/$rel"; $t = "$f.komsu-yeni." . getmypid();
  if (@file_put_contents($t, $yeni) !== strlen($yeni) || md5_file($t) !== md5($yeni)) { @unlink($t); return 'gecici dosya yazilamadi'; }
  if ($var) {
    if (!is_dir(dirname($hb))) @mkdir(dirname($hb), 0700, true);
    if (!@copy($f, $hb) || md5_file($hb) !== md5_file($f)) { @unlink($t); return 'yedek alinamadi'; }
  }
  @chmod($t, $var ? fileperms($f) & 0777 : 0644);
  if (!@rename($t, $f)) { @unlink($t); return 'yerine konamadi'; }
  clearstatcache();
  if (md5_file($f) !== md5($yeni)) { if ($var) @copy($hb, $f); return 'diskte dogrulanamadi, yedek geri kondu'; }
  return '';
}
$MD = [];
foreach (explode("\n", trim((string)@file_get_contents("$SRC/md5.txt"))) as $s) { $p = preg_split('/\s+/', trim($s)); if (count($p) === 4) $MD[$p[0]] = $p; }
if (count($MD) !== 2 || !isset($MD['assets/app.js'], $MD['app/app.js'])) dur('md5.txt okunamadi; dokunulmadi');
$is = [];
// 1) otel listesi
$l = @file_get_contents("$SRC/komsu-otel.js");
if ($l === false || strpos($l, 'window.TR_KO=[[') === false || substr(rtrim($l), -3) !== ']];') dur('komsu-otel.js okunamadi; dokunulmadi');
if (!is_dir("$PUB/assets")) dur('assets klasoru yok; dokunulmadi');
$h = "$PUB/assets/komsu-otel.js";
if (is_link($h)) dur('assets/komsu-otel.js symlink; dokunulmadi');
if (!is_file($h) || md5_file($h) !== md5($l)) { $e = yaz($h, $l, 'assets/komsu-otel.js'); if ($e) dur("assets/komsu-otel.js: $e; form dosyalarina dokunulmadi"); $is[] = 'otel listesi kondu'; }
// 2) form dosyalari
$Y = []; $d = [];
foreach ($MD as $rel => $m) {
  $y = @file_get_contents("$SRC/" . basename($m[3])); if ($y === false || md5($y) !== $m[2]) dur("komsu-otel/{$m[3]} md5.txt ile tutmadi; form dosyalarina dokunulmadi");
  $s = oku("$PUB/$rel"); if ($s === false) dur("$rel yok/okunamiyor/yazilamiyor; form dosyalarina dokunulmadi");
  $c = md5($s); $Y[$rel] = $y; $d[$rel] = $c === $m[2] ? 'zaten' : ($c === $m[1] ? 'eski' : "farkli ($c)");
}
// Formdaki istege bagli ikinci numara (tel2, sahibin istegi 2026-12-29): form ancak sunucu bu alani kaydediyorsa sorar (panel-tel2-calistir.sh); yoksa misafirin yazdigi kaybolurdu
if ($d['assets/app.js'] !== 'zaten' && strpos($Y['assets/app.js'], 'tel2:') !== false)
  foreach (array('rezervasyon.php', 'yonetim.php') as $f) if (strpos((string)@file_get_contents("$PUB/$f"), "['tel2']") === false) dur("$f ikinci numarayi (tel2) henuz tanimiyor; form dosyalarina dokunulmadi");
if ($d['assets/app.js'] === 'zaten' && $d['app/app.js'] === 'zaten') { echo ($is ? implode(', ', $is) . '; ' : '') . "form dosyalari zaten yeni\n"; exit(0); }
// app/app.js'e app-gorunum da dokunur (2026-12-26'dan beri md5'i farkli); otel listesi ozelligi icindeyse uygulama tarafi tamamdir (2026-12-28)
if (strncmp($d['app/app.js'], 'farkli', 6) === 0 && strpos((string)oku("$PUB/app/app.js"), '"/assets/komsu-otel.js?h="') !== false) {
  if ($d['assets/app.js'] === 'zaten') { echo ($is ? implode(', ', $is) . '; ' : '') . "form dosyalari zaten yeni\n"; exit(0); }
  if ($d['assets/app.js'] === 'eski') { $e = yaz("$PUB/assets/app.js", $Y['assets/app.js'], 'assets/app.js'); if ($e) dur("assets/app.js: $e"); $is[] = 'assets/app.js degisti (uygulama tarafi zaten tamam)'; echo implode(', ', $is) . "\n"; exit(0); }
}
if ($d['assets/app.js'] !== 'eski' || $d['app/app.js'] !== 'eski') dur("beklenen hal yok: assets/app.js {$d['assets/app.js']}, app/app.js {$d['app/app.js']}; form dosyalarina dokunulmadi");
$sw = oku("$PUB/app/sw.js");
if ($sw === false || preg_match_all('/var SHELL = "aav-shell-v(\d+)";/', $sw, $m) !== 1) dur('app/sw.js SHELL surumu tam 1 kez degil; form dosyalarina dokunulmadi');
$n = (int)$m[1][0]; $Y['app/sw.js'] = str_replace($m[0][0], 'var SHELL = "aav-shell-v' . ($n + 1) . '";', $sw);
$yapilan = [];
foreach ($Y as $rel => $y) {
  $e = yaz("$PUB/$rel", $y, $rel);
  if ($e) { foreach ($yapilan as $g) @copy("$BAK/$g", "$PUB/$g"); dur("$rel: $e; once yazilanlar yedekten geri kondu"); }
  $yapilan[] = $rel;
}
$is[] = "assets/app.js + app/app.js degisti, sw.js aav-shell-v$n -> v" . ($n + 1);
echo implode(', ', $is) . "\n";
