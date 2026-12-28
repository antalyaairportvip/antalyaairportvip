<?php
/* Ana sayfa metni (sahibin istegi 2026-12-29): 4 ana sayfada (tr en de ru) <article id="hizmet"> metninin hemen altina 4 kutu.
   php ana-metin/uygula.php <public_html> <yedek klasoru>   (ana-metin-calistir.sh, HER deploy'da, idempotent)
   Metinler: kaynak/ana-metin/metin.json -> olustur.py -> ana-metin/dosya/<dil>.html. Blok yoksa eklenir, metni degistiyse yalniz blok yenilenir; sayfanin kalani bayt bayt AYNI.
   Bebek koltugu fiyati (data-ex) sayfada fiyat-sayfa ile guncellenir: karsilastirmada yok sayilir, yenilemede sayfadaki guncel fiyat korunur.
   Baslik, form, fiyat, app.js/data.js, PHP, paneller DEGISMEZ. Capa tam 1 kez degilse sayfaya dokunulmaz, HATA. Cikis: 0 sorunsuz, 2 hata, 3 kullanim. */
error_reporting(E_ALL); ini_set('display_errors', '1');
if ($argc < 3) { echo "kullanim: php uygula.php PUBLIC_HTML YEDEK\n"; exit(3); }
$PUB = rtrim($argv[1], '/'); $BAK = rtrim($argv[2], '/');
$BAS = '<!--ana-metin-->'; $SON = '<!--/ana-metin-->'; $UST = '</div></article>'; $ALT = '<div class="y-kick" style="margin-top:40px" id="sss">'; $EX = '~(<span data-ex="baby">)([^<]*)(</span>)~';
function yaz($rel, $eski, $yeni) {
  global $PUB, $BAK; $f = "$PUB/$rel"; $y = "$BAK/$rel"; $t = "$f.ana-metin-yeni." . getmypid();
  if (!is_dir(dirname($y))) @mkdir(dirname($y), 0700, true);
  if (!@copy($f, $y) || md5_file($y) !== md5($eski)) return 'yedek alinamadi';
  if (@file_put_contents($t, $yeni) !== strlen($yeni) || md5_file($t) !== md5($yeni)) { @unlink($t); return 'gecici dosya yazilamadi'; }
  @chmod($t, fileperms($f) & 0777); if (!@rename($t, $f)) { @unlink($t); return 'yerine konamadi'; }
  clearstatcache(); if (md5_file($f) !== md5($yeni)) { @copy($y, $f); return 'diskte dogrulanamadi, eskisi geri kondu'; }
  return '';
}
$hata = []; $n = ['eklendi' => 0, 'yenilendi' => 0, 'zaten' => 0];
foreach (['tr', 'en', 'de', 'ru'] as $l) {
  $rel = ($l === 'tr' ? '' : "$l/") . 'index.html'; $b = (string)@file_get_contents(__DIR__ . "/dosya/$l.html");
  if (strpos($b, $BAS) !== 0 || substr($b, -strlen($SON)) !== $SON || substr_count($b, '<details ') !== 4 || substr_count($b, '</details>') !== 4) { $hata[] = "dosya/$l.html okunamadi; $rel dokunulmadi"; continue; }
  if (!is_file("$PUB/$rel")) { $hata[] = "$rel yok"; continue; }
  $s = (string)@file_get_contents("$PUB/$rel");
  if (substr_count($s, $ALT) !== 1 || substr_count($s, 'id="hizmet"') !== 1 || substr_count($s, $BAS) > 1 || substr_count($s, $BAS) !== substr_count($s, $SON)) { $hata[] = "$rel: capa tam 1 degil; dokunulmadi"; continue; }
  $j = strpos($s, $ALT); $i = $j; $var = strpos($s, $BAS);
  if ($var !== false) { $i = $var; if (strpos($s, $SON) + strlen($SON) !== $j) { $hata[] = "$rel: blok SSS basliginin hemen ustunde degil; dokunulmadi"; continue; } }
  if (substr($s, $i - strlen($UST), strlen($UST)) !== $UST) { $hata[] = "$rel: ustte metin kutusu yok; dokunulmadi"; continue; }
  if (preg_match($EX, $s, $m) && preg_match('~^[\d.]+ TL$~', $m[2])) $b = preg_replace_callback($EX, function ($x) use ($m) { return $x[1] . $m[2] . $x[3]; }, $b);
  $y = substr($s, 0, $i) . $b . substr($s, $j);
  if ($y === $s) { $n['zaten']++; continue; }
  $h = yaz($rel, $s, $y); if ($h) $hata[] = "$rel: $h"; else $n[$var !== false ? 'yenilendi' : 'eklendi']++;
}
echo "ana sayfa: eklendi {$n['eklendi']}, yenilendi {$n['yenilendi']}, zaten {$n['zaten']}, hata " . count($hata) . "\n";
foreach ($hata as $h) echo "HATA $h\n";
exit($hata ? 2 : 0);
