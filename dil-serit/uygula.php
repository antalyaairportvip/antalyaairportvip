<?php
/* Dil seridi (sahibin istegi 2026-12-28): telefonu Turkce olmayan ziyaretciye Turkce ana sayfanin (/) en ustunde, kendi dilinde "bu sayfayi X dilinde gor" baglantisi.
   Yonlendirme YOK (otomatik dil yonlendirmesi 2026-12-21'de sahibin onayiyla kaldirildi; Google da onermez): ziyaretci isterse dokunur. Telefonu Turkce olan hic gormez.
   Dil: tarayicinin dil listesi; 13 dilden biri yoksa Ingilizce. Adres sayfanin kendi hreflang satirindan alinir. X ile kapatan (dilserit) ya da TR dugmesini secmis olan (lg2=tr) bir daha gormez.
   Metin Google sonucunda gorunmesin diye data-nosnippet. Blok <body>'nin hemen ardinda, sayfa cizilmeden calisir (kayma olmaz). Uygulama (/app/) zaten telefonun dilinde acilir.
   php dil-serit/uygula.php <public_html> <yedek klasoru>   (dil-serit-calistir.sh, HER deploy'da, idempotent). Sayfanin kalani bayt bayt AYNI. Capa tam 1 kez degilse dokunulmaz. Cikis: 0 sorunsuz, 2 hata, 3 kullanim. */
error_reporting(E_ALL); ini_set('display_errors', '1');
if ($argc < 3) { echo "kullanim: php uygula.php PUBLIC_HTML YEDEK\n"; exit(3); }
$f = rtrim($argv[1], '/') . '/index.html'; $BAK = rtrim($argv[2], '/'); $C = "<body>\n"; $A = '<!--dil-serit-->'; $Z = "<!--/dil-serit-->\n";
function son($m, $k = 0) { echo "$m\n"; exit($k); }
$b = (string)@file_get_contents(__DIR__ . '/blok.html'); $s = (string)@file_get_contents($f);
if (strpos($b, $A) !== 0 || substr($b, -strlen($Z)) !== $Z || substr_count($b, '</script>') !== 1) son('HATA blok.html okunamadi; dokunulmadi', 2);
if (substr_count($s, $C) !== 1 || strpos($s, '<html lang="tr"') === false) son('HATA index.html: capa tam 1 degil; dokunulmadi', 2);
$i = strpos($s, $C) + strlen($C); $e = $i; $n = substr_count($s, $A);
if ($n) { $e = strpos($s, $Z, $i); if ($n > 1 || strpos($s, $A) !== $i || $e === false) son('HATA index.html: serit beklenen yerde degil; dokunulmadi', 2); $e += strlen($Z); }
$y = substr($s, 0, $i) . $b . substr($s, $e);
if ($y === $s) son('index.html zaten');
$t = "$f.serit-yeni." . getmypid();
if (@file_put_contents($t, $y) !== strlen($y) || md5_file($t) !== md5($y)) { @unlink($t); son('HATA gecici dosya yazilamadi; dokunulmadi', 2); }
if (!is_dir($BAK)) @mkdir($BAK, 0700, true);
if (!@copy($f, "$BAK/index.html") || md5_file("$BAK/index.html") !== md5($s)) { @unlink($t); son('HATA yedek alinamadi; dokunulmadi', 2); }
@chmod($t, fileperms($f) & 0777); if (!@rename($t, $f)) { @unlink($t); son('HATA yerine konamadi; dokunulmadi', 2); }
clearstatcache(); if (md5_file($f) !== md5($y)) { @copy("$BAK/index.html", $f); son('HATA diskte dogrulanamadi, eskisi geri kondu', 2); }
son('index.html ' . ($n ? 'yenilendi' : 'eklendi'));
