<?php
// Analiz: IP -> sehir tablosunu (depoda analiz/sehir.bin.gz) ~/aav-analiz/sehir.bin olarak acar. Kullanim: php analiz/kur.php PUBLIC_HTML
// Idempotent: tablo md5'i analiz/sehir.md5 ile ayniysa dokunmaz. Once yaninda gecici dosyaya acar, md5 tutarsa yerine koyar. Cikis: 0 tamam/zaten, 2 hata.
if (PHP_SAPI !== 'cli' || $argc < 2) { fwrite(STDERR, "kullanim: php kur.php PUB\n"); exit(2); }
$d = dirname(rtrim($argv[1], '/')) . '/aav-analiz'; $m = trim((string)@file_get_contents(__DIR__ . '/sehir.md5')); $f = "$d/sehir.bin"; $t = "$f.yeni." . getmypid();
if (!is_dir($d) && !@mkdir($d, 0700, true)) { echo "HATA: $d acilamadi\n"; exit(2); }
foreach (glob("$f.yeni.*") ?: array() as $e) @unlink($e);
if (is_file($f) && md5_file($f) === $m) { echo "sehir tablosu zaten guncel\n"; exit(0); }
$g = @gzopen(__DIR__ . '/sehir.bin.gz', 'rb'); $h = @fopen($t, 'wb'); if (!$g || !$h) { echo "HATA: tablo acilamadi\n"; exit(2); }
while (!gzeof($g)) { $b = gzread($g, 1048576); if ($b === false || $b === '') break; if (fwrite($h, $b) !== strlen($b)) break; }
gzclose($g); fclose($h);
if (md5_file($t) !== $m) { @unlink($t); echo "HATA: tablo dogrulanamadi (disk dolu olabilir); sehirler gorunmez, sayac calisir\n"; exit(2); }
@chmod($t, 0600); if (!@rename($t, $f)) { @unlink($t); echo "HATA: tablo yerine konamadi\n"; exit(2); }
echo "sehir tablosu kondu (" . round(filesize($f) / 1048576) . " MB)\n"; exit(0);
