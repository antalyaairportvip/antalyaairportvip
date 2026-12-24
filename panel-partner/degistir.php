<?php
// Genel, dogrulamali metin degistirici (panel PHP dosyalari icin). Kullanim: php degistir.php <kurallar.php> <girdi> <cikti>
// kurallar.php: array(array('eski' => '...', 'yeni' => '...'), ...) dondurur. Her 'eski' girdide TAM 1 kez bulunmali.
// Cikis: 0 = yazildi; 1 = zaten yamali (tum 'yeni' metinler tam 1 kez var; cikti yazilmaz); 3 = beklenen yapi yok / yarim (cikti yazilmaz)
if ($argc !== 4) { fwrite(STDERR, "kullanim: php degistir.php <kurallar.php> <girdi> <cikti>\n"); exit(3); }
$K = include $argv[1];
if (!is_array($K) || !$K) { fwrite(STDERR, "HATA: kurallar okunamadi\n"); exit(3); }
$s = @file_get_contents($argv[2]);
if ($s === false || $s === '') { fwrite(STDERR, "HATA: girdi okunamadi\n"); exit(3); }
$crlf = strpos($s, "\r\n") !== false;
$yeniSay = 0;
foreach ($K as $i => $k) {
  $e = $crlf ? str_replace("\n", "\r\n", $k['eski']) : $k['eski']; $y = $crlf ? str_replace("\n", "\r\n", $k['yeni']) : $k['yeni'];
  $K[$i] = array($e, $y);
  if (substr_count($s, $y) === 1) $yeniSay++;
}
if ($yeniSay === count($K)) { echo "zaten yamali\n"; exit(1); }
foreach ($K as $i => $k) {
  $n = substr_count($s, $k[0]);
  if ($n !== 1) { fwrite(STDERR, "HATA: kural " . ($i + 1) . " eski metin $n kez bulundu (1 olmali)\n"); exit(3); }
  $s = str_replace($k[0], $k[1], $s);
}
foreach ($K as $i => $k) if (substr_count($s, $k[1]) !== 1 || (strpos($k[1], $k[0]) === false && strpos($s, $k[0]) !== false)) { fwrite(STDERR, "HATA: son dogrulama kural " . ($i + 1) . "\n"); exit(3); }
if (file_put_contents($argv[3], $s) !== strlen($s)) { fwrite(STDERR, "HATA: cikti yazilamadi\n"); exit(3); }
echo "yamalandi\n"; exit(0);
