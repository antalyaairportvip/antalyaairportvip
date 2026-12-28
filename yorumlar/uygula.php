<?php
/* Misafir yorumlari bolumu (sahibin istegi 2026-12-28): 14 ana sayfada alt bilginin hemen ustune. Yalniz gercek, sahibin sectigi 5 yildizli yorumlar.
   php yorumlar/uygula.php <public_html> <yedek klasoru> [depo]   (yorumlar-calistir.sh, HER deploy'da, idempotent; "depo": yalniz depoda duran sayfalar, olmayan atlanir)
   Metinler: kaynak/yorumlar/yorumlar.json -> kaynak/yorumlar/olustur.js -> yorumlar/dosya/<dil>.html. Bolum yoksa eklenir, metni degistiyse yalniz bolum yenilenir; sayfanin kalani bayt bayt AYNI.
   Form, fiyatlar, app.js/data.js, stil dosyalari, ?v= anahtarlari, PHP, paneller DEGISMEZ. Uygulama (/app/) app-gorunum/ ile gelir. Capa tam 1 kez degilse sayfaya dokunulmaz, HATA. Cikis: 0 sorunsuz, 2 hata, 3 kullanim. */
error_reporting(E_ALL); ini_set('display_errors', '1');
if ($argc < 3) { echo "kullanim: php uygula.php PUBLIC_HTML YEDEK [depo]\n"; exit(3); }
$PUB = rtrim($argv[1], '/'); $BAK = rtrim($argv[2], '/'); $DEPO = ($argv[3] ?? '') === 'depo';
$BAS = '<section class="y-full" id="yorumlar"'; $SON = "</section>\n"; $ALT = '<footer class="y-ft">';
function yaz($rel, $eski, $yeni) {
  global $PUB, $BAK; $f = "$PUB/$rel"; $y = "$BAK/$rel"; $t = "$f.yorum-yeni." . getmypid();
  if (@file_put_contents($t, $yeni) !== strlen($yeni) || md5_file($t) !== md5($yeni)) { @unlink($t); return 'gecici dosya yazilamadi'; }
  if (!is_dir(dirname($y))) @mkdir(dirname($y), 0700, true);
  if (!is_file($y) && (!@copy($f, $y) || md5_file($y) !== md5($eski))) { @unlink($t); return 'yedek alinamadi'; }
  @chmod($t, fileperms($f) & 0777); if (!@rename($t, $f)) { @unlink($t); return 'yerine konamadi'; }
  clearstatcache(); if (md5_file($f) !== md5($yeni)) { @copy($y, $f); return 'diskte dogrulanamadi, eskisi geri kondu'; }
  return '';
}
$hata = []; $n = ['eklendi' => 0, 'yenilendi' => 0, 'zaten' => 0];
foreach (['tr', 'en', 'de', 'ru', 'pl', 'nl', 'uk', 'ro', 'cs', 'fr', 'lt', 'sv', 'hu', 'it'] as $l) {
  $rel = ($l === 'tr' ? '' : "$l/") . 'index.html'; $b = (string)@file_get_contents(__DIR__ . "/dosya/$l.html");
  if (strpos($b, $BAS) !== 0 || substr($b, -strlen($SON)) !== $SON || substr_count($b, '</section>') !== 1 || strpos($b, '<footer') !== false) { $hata[] = "dosya/$l.html okunamadi; $rel dokunulmadi"; continue; }
  if (!is_file("$PUB/$rel")) { if (!$DEPO) $hata[] = "$rel yok"; continue; }
  $s = (string)@file_get_contents("$PUB/$rel"); $c = substr_count($s, $BAS);
  if (substr_count($s, $ALT) !== 1 || $c > 1) { $hata[] = "$rel: capa tam 1 degil; dokunulmadi"; continue; }
  $f = strpos($s, $ALT); $i = $f;
  if ($c) { $i = strpos($s, $BAS); $e = strpos($s, $SON, $i);
    if ($i > $f || $e === false || $e + strlen($SON) !== $f) { $hata[] = "$rel: yorum bolumu alt bilginin hemen ustunde degil; dokunulmadi"; continue; } }
  $y = substr($s, 0, $i) . $b . substr($s, $f);
  if ($y === $s) { $n['zaten']++; continue; }
  $h = yaz($rel, $s, $y); if ($h) $hata[] = "$rel: $h"; else $n[$c ? 'yenilendi' : 'eklendi']++;
}
echo "ana sayfa: eklendi {$n['eklendi']}, yenilendi {$n['yenilendi']}, zaten {$n['zaten']}, hata " . count($hata) . "\n";
foreach ($hata as $h) echo "HATA $h\n";
exit($hata ? 2 : 0);
