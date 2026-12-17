<?php
// yonetim.php "Onay" WhatsApp mesaji yamasi (sahibin istegi 2026-12-17). YALNIZCA iki degisiklik yapar:
//  1) $O dizisinde her dilin 'dt' => '...' anahtarinin hemen arkasina 'tr1' ve 'sa1' anahtarlari
//  2) foreach ($bac ...) dongusundeki iki satir ($zm = ... ve $v[] = $o['dt'] ...) -> tarih ve alinis saati ayri satir, kalin
// Kullanim: php yama.php <girdi> <cikti>   Cikis: 0 = yazildi; 1 = zaten yamali (cikti yazilmaz); 3 = beklenen yapi yok (cikti yazilmaz)
if ($argc !== 3) { fwrite(STDERR, "kullanim: php yama.php <girdi> <cikti>\n"); exit(3); }
$s = @file_get_contents($argv[1]);
if ($s === false || $s === '') { fwrite(STDERR, "HATA: girdi okunamadi\n"); exit(3); }
$EK = [
  'tr' => "'tr1' => 'Tarih', 'sa1' => 'Alınış saati',",
  'en' => "'tr1' => 'Date', 'sa1' => 'Pick-up time',",
  'de' => "'tr1' => 'Datum', 'sa1' => 'Abholzeit',",
  'ru' => "'tr1' => 'Дата', 'sa1' => 'Время подачи',",
];
$L1 = "\$zm = av_tarih(\$x['tarih'] ?? '') . ((\$x['saat'] ?? '') !== '' ? ' ' . \$x['saat'] : '');";
$L2 = "\$v[] = \$o['dt'] . ': ' . ((int)(\$x['ayak'] ?? 1) === 2 ? '*' . \$zm . '*' : \$zm); // dönüş saati kalın";
$Y0 = "// tarih ve alınış saati alt alta, kalın (misafirin dikkatini çeksin)";
$Y1 = "if ((\$x['tarih'] ?? '') !== '') \$v[] = \$o['tr1'] . ': *' . av_tarih(\$x['tarih']) . '*';";
$Y2 = "if ((\$x['saat'] ?? '') !== '') \$v[] = \$o['sa1'] . ': *' . \$x['saat'] . '*';";
$yamali1 = substr_count($s, "'tr1' => 'Tarih', 'sa1' => 'Alınış saati',") === 1;
$yamali2 = substr_count($s, $Y1) === 1 && substr_count($s, $Y2) === 1;
if ($yamali1 && $yamali2 && strpos($s, $L1) === false) { echo "zaten yamali\n"; exit(1); }
if (strpos($s, "'tr1'") !== false || strpos($s, "'sa1'") !== false) { fwrite(STDERR, "HATA: yarim/farkli yama ('tr1'/'sa1' zaten var)\n"); exit(3); }

// ---- 1) $O dizisi: 'dt' anahtarlari
$p0 = strpos($s, '$O');
if ($p0 === false || !preg_match('/\$O\s*=\s*(\[|array\s*\()/', $s, $m, PREG_OFFSET_CAPTURE)) { fwrite(STDERR, "HATA: \$O dizisi bulunamadi\n"); exit(3); }
$oBas = $m[0][1];
$rDt = '/([\'"])dt\1\s*=>\s*(?:\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*")(\s*,)?/s';
preg_match_all($rDt, $s, $dts, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);
if (count($dts) !== 4) { fwrite(STDERR, "HATA: 'dt' => anahtari tam 4 kez degil (" . count($dts) . ")\n"); exit(3); }
$rDil = '/([\'"])(tr|en|de|ru)\1\s*=>\s*(?:\[|array\s*\()/';
$ekler = []; $gorulen = [];
foreach ($dts as $d) {
  $poz = $d[0][1]; $uz = strlen($d[0][0]);
  if ($poz < $oBas) { fwrite(STDERR, "HATA: 'dt' \$O dizisinden once\n"); exit(3); }
  preg_match_all($rDil, substr($s, $oBas, $poz - $oBas), $dl, PREG_SET_ORDER);
  if (!$dl) { fwrite(STDERR, "HATA: 'dt' icin dil anahtari bulunamadi\n"); exit(3); }
  $dil = end($dl)[2];
  if (isset($gorulen[$dil])) { fwrite(STDERR, "HATA: '$dil' dili iki kez\n"); exit(3); }
  $gorulen[$dil] = 1;
  $virgul = isset($d[2]) && $d[2][1] >= 0 && $d[2][0] !== '';
  $ekler[] = [$poz + $uz, ($virgul ? ' ' : ', ') . ($virgul ? $EK[$dil] : rtrim($EK[$dil], ','))];
}
if (count($gorulen) !== 4) { fwrite(STDERR, "HATA: 4 dilin hepsi yok\n"); exit(3); }
for ($i = count($ekler) - 1; $i >= 0; $i--) $s = substr($s, 0, $ekler[$i][0]) . $ekler[$i][1] . substr($s, $ekler[$i][0]);

// ---- 2) dongudeki iki satir
$nl = strpos($s, "\r\n") !== false ? "\r\n" : "\n";
$sat = explode("\n", $s); $bul = [];
for ($i = 0; $i < count($sat) - 1; $i++)
  if (trim($sat[$i]) === $L1 && trim($sat[$i + 1]) === $L2) $bul[] = $i;
if (count($bul) !== 1) { fwrite(STDERR, "HATA: iki satirlik blok tam 1 kez degil (" . count($bul) . ")\n"); exit(3); }
$i = $bul[0]; preg_match('/^[ \t]*/', $sat[$i], $g); $ic = $g[0]; $cr = substr($sat[$i], -1) === "\r" ? "\r" : '';
array_splice($sat, $i, 2, [$ic . $Y0 . $cr, $ic . $Y1 . $cr, $ic . $Y2 . $cr]);
$s = implode("\n", $sat);
if (preg_match('/\$zm\b/', $s)) { fwrite(STDERR, "HATA: \$zm baska yerde de kullaniliyor; silinemez\n"); exit(3); }
if (substr_count($s, $Y1) !== 1 || substr_count($s, $Y2) !== 1 || substr_count($s, "'tr1' =>") !== 4 || substr_count($s, "'sa1' =>") !== 4) { fwrite(STDERR, "HATA: son dogrulama\n"); exit(3); }
if (file_put_contents($argv[2], $s) !== strlen($s)) { fwrite(STDERR, "HATA: cikti yazilamadi\n"); exit(3); }
echo "yamalandi\n"; exit(0);
