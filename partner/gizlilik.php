<?php
// Gizlilik politikasi sayfalarina (4 dil) "Partner basvurulari" paragrafi. VARSAYILAN OLARAK KAPALI: .cpanel.yml'deki
// "partner-gizlilik-calistir.sh" satiri yorum isaretiyle (#) kapali gelir; sahip metni onaylayinca satirin basindaki # kaldirilir.
// Kullanim: php partner/gizlilik.php PUBLIC_HTML YEDEK_KLASORU   (metinler: partner/gizlilik.json)
// Her sayfada "5. Saklama suresi" bolumunun sonuna (6. basliktan hemen once) eklenir. Zaten varsa dokunulmaz; capa tam 1 kez degilse dokunulmaz (HATA).
// Cikis: 0 tamam/zaten, 2 en az bir HATA.
if (PHP_SAPI !== 'cli' || $argc < 3) { fwrite(STDERR, "kullanim: php gizlilik.php PUB BAK\n"); exit(2); }
$PUB = rtrim($argv[1], '/'); $BAK = $argv[2];
$T = json_decode((string)@file_get_contents(__DIR__ . '/gizlilik.json'), true);
if (!is_array($T)) { echo "gizlilik: HATA gizlilik.json okunamadi\n"; exit(2); }
$deg = 0; $zaten = 0; $hata = array();
foreach ($T['sayfalar'] as $rel => $x) {
  $f = $PUB . '/' . $rel; $s = @file_get_contents($f);
  if (!is_string($s)) { $hata[] = "$rel yok"; continue; }
  if (strpos($s, $T['isaret']) !== false) { $zaten++; continue; }
  $n = substr_count($s, $x['capa']);
  if ($n !== 1) { $hata[] = "$rel: capa $n kez; dokunulmadi"; continue; }
  $y = str_replace($x['capa'], $x['html'] . $x['capa'], $s);
  if ($BAK !== '') { @mkdir(dirname($BAK . '/' . $rel), 0755, true); if (!@copy($f, $BAK . '/' . $rel)) { $hata[] = "$rel yedeklenemedi; dokunulmadi"; continue; } }
  $g = $f . '.partner-yeni.' . getmypid();
  if (@file_put_contents($g, $y) !== strlen($y) || !@rename($g, $f)) { @unlink($g); $hata[] = "$rel yazilamadi"; continue; }
  $deg++;
}
echo "gizlilik: degisen $deg, zaten $zaten" . ($hata ? ', HATA ' . count($hata) : '') . "\n";
foreach ($hata as $h) echo "HATA $h\n";
exit($hata ? 2 : 0);
