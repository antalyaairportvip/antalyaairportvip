<?php
// "Ucretsiz iptal" yazisi kalkar, yerine iptal sayfasindaki 24 / 4 saat kurallari (sahibin istegi 2026-12-28).
// Kullanim: php uygula.php PUBLIC_HTML YEDEK     Metinler: tablo.json (uretici kaynak/iptal-yazi/uret.py) [eski, yeni, sayfada baglantili yeni].
// Yalniz *.html; <script> icinde (JSON-LD) baglantisiz metin. app/ kendi adiminda (app-gorunum), acenta-app/ ve surucu-app/ ayri kurallar: atlanir.
// Yalniz tablodaki metinler degisir; idempotent. Her sayfa yedeklenir, diskte dogrulanir. Cikis: 0 sorunsuz, 2 hata, 3 kullanim.
if ($argc < 3) { fwrite(STDERR, "kullanim: php uygula.php PUB BAK\n"); exit(3); }
$PUB = rtrim($argv[1], '/'); $BAK = rtrim($argv[2], '/');
$T = json_decode((string)@file_get_contents(__DIR__ . '/tablo.json'), true);
if (!is_array($T) || count($T) < 20) { echo "HATA: tablo.json okunamadi; dokunulmadi\n"; exit(2); }
$A = $B = $C = []; foreach ($T as $x) { if (count($x) !== 3 || $x[0] === '' || $x[1] === '') { echo "HATA: tablo.json bozuk; dokunulmadi\n"; exit(2); } $A[] = $x[0]; $B[] = $x[1]; $C[] = $x[2]; }
$ATLA = ['app', 'acenta-app', 'surucu-app', 'app-gorunum', 'tema', 'aav-veri', 'cgi-bin', '.git'];
$say = $deg = 0; $hata = [];
function gez($d, $r) { global $ATLA, $PUB; $l = @scandir($d); if ($l === false) return;
  foreach ($l as $n) { if ($n[0] === '.') continue; $p = "$d/$n"; $q = $r === '' ? $n : "$r/$n"; if (is_link($p)) continue;
    if (is_dir($p)) { if (($r === '' && in_array($n, $ATLA, true)) || stripos($n, 'yedek') === 0) continue; gez($p, $q); }
    elseif (substr($n, -5) === '.html') sayfa($p, $q); } }
function sayfa($f, $rel) { global $A, $B, $C, $BAK, $say, $deg, $hata; $say++;
  $s = @file_get_contents($f); if ($s === false) { $hata[] = "$rel okunamadi"; return; }
  $var = false; foreach ($A as $a) if (strpos($s, $a) !== false) { $var = true; break; } if (!$var) return;
  $p = preg_split('~(<script\b[^>]*>.*?</script>)~s', $s, -1, PREG_SPLIT_DELIM_CAPTURE);
  if ($p === false || implode('', $p) !== $s) { $hata[] = "$rel bolunemedi; dokunulmadi"; return; }
  foreach ($p as $i => $x) $p[$i] = $i % 2 ? str_replace($A, $B, $x) : str_replace($A, $C, $x);
  $y = implode('', $p); if ($y === $s) return;
  $h = "$BAK/$rel"; if (!is_dir(dirname($h))) @mkdir(dirname($h), 0700, true);
  if (!@copy($f, $h) || md5_file($h) !== md5($s)) { $hata[] = "$rel yedek alinamadi"; return; }
  $t = "$f.iptal-yeni." . getmypid();
  if (!is_writable($f) || @file_put_contents($t, $y) !== strlen($y) || md5_file($t) !== md5($y)) { @unlink($t); $hata[] = "$rel yazilamadi"; return; }
  @chmod($t, fileperms($f) & 0777); if (!@rename($t, $f)) { @unlink($t); $hata[] = "$rel yerine konamadi"; return; }
  clearstatcache(); if (md5_file($f) !== md5($y)) { @copy($h, $f); $hata[] = "$rel dogrulanamadi, yedek geri kondu"; return; } $deg++; }
gez($PUB, '');
echo "degisen sayfa $deg, bakilan $say" . ($hata ? ' | HATA: ' . implode('; ', array_slice($hata, 0, 5)) . (count($hata) > 5 ? ' ... +' . (count($hata) - 5) : '') : '') . "\n"; exit($hata ? 2 : 0);
