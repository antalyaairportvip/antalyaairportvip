<?php
// VIP uygulamasindaki "Onay" ve "Tur" dugmeleri icin (sahibin istegi 2026-12-31): misafire giden WhatsApp metnini hazirlayan islevleri canli yonetim.php'den AYNEN alir, aav-mesaj.php yapar.
// Boylece metin tek yerde (panelde) durur; panelde degisince sonraki kurulumda burada da degisir. yonetim.php yalniz OKUNUR.
// php cikar.php <yonetim.php> <cikti>          -> 0 yazildi, 3 hata (cikti yazilmaz)
// php cikar.php dene <public_html> <aav-mesaj> -> sunucudaki kutuphanelerle uydurma bir kayitta dener: 0 calisiyor, 3 hata
error_reporting(E_ALL); ini_set('display_errors', 'stderr');
function son($m) { fwrite(STDERR, "HATA: $m\n"); exit(3); }
if ($argc === 4 && $argv[1] === 'dene') {
  $P = rtrim($argv[2], '/'); $bitti = false; register_shutdown_function(function () use (&$bitti) { if (!$bitti) { fwrite(STDERR, "HATA: deneme yarida kesildi\n"); exit(3); } });
  require $P . '/aav-ortak.php'; if (is_file($P . '/aav-harita.php')) require_once $P . '/aav-harita.php'; require $argv[3];
  foreach (array('tr', 'en', 'de', 'ru') as $d) foreach (array('onay', 'tur') as $t) {
    $u = ym_waMetin(array('token' => str_repeat('0', 32), 'ref' => 'AAV-0', 'tel' => '+90 555 000 00 00', 'dil' => $d, 'misafir' => 'Deneme', 'tarih' => '2030-01-01', 'saat' => '10:00', 'nereden' => 'A', 'nereye' => 'B', 'yon' => 'gelis',
      'kisi' => 2, 'arac_turu' => 'vito', 'ayak' => 1, 'ayak_toplam' => 1, 'odeme' => 'arac', 'tahsil' => '1500', 'tahsil_pb' => 'TRY', 'fiyat_kilit' => 1, 'ek' => array('Bira × 1'), 'kaynak' => 'site'), $t);
    if (!is_string($u) || strpos($u, 'https://wa.me/90') !== 0 || strlen($u) < 200) { $bitti = true; son("$t/$d metni olusmadi"); }
  }
  $bitti = true; echo "calisiyor\n"; exit(0);
}
if ($argc !== 3) son('kullanim');
$s = @file_get_contents($argv[1]); if (!$s) son('yonetim.php okunamadi');
$T = token_get_all($s); $n = count($T); $F = array(); $der = 0;
$acar = function ($t) { return $t === '{' || (is_array($t) && in_array($t[0], array(T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES), true)); };
for ($i = 0; $i < $n; $i++) { // en ust duzeydeki ym_* islevleri: ad => tam metin
  if ($acar($T[$i])) { $der++; continue; } if ($T[$i] === '}') { $der--; continue; }
  if ($der !== 0 || !is_array($T[$i]) || $T[$i][0] !== T_FUNCTION) continue;
  $j = $i + 1; while ($j < $n && is_array($T[$j]) && $T[$j][0] === T_WHITESPACE) $j++;
  $ad = is_array($T[$j] ?? null) && $T[$j][0] === T_STRING ? $T[$j][1] : ''; $m = ''; $d = 0; $L = array();
  for ($j = $i; $j < $n; $j++) { $t = $T[$j]; $m .= is_array($t) ? $t[1] : $t; if (is_array($t) && $t[0] === T_STRING) $L[$t[1]] = 1; if ($acar($t)) $d++; elseif ($t === '}' && --$d === 0) break; }
  if ($ad !== '') $F[$ad] = array($m, array_keys($L)); $i = $j;
}
$al = array(); $sira = array('ym_waMetin');
while ($sira) { $ad = array_shift($sira); if (isset($al[$ad])) continue; if (!isset($F[$ad])) son("$ad bulunamadi"); $al[$ad] = $F[$ad][0];
  foreach ($F[$ad][1] as $x) if ($x !== $ad && strpos($x, 'ym_') === 0) $sira[] = $x; elseif (strpos($x, 'YM_') === 0) son("$ad, $x sabitini kullaniyor"); }
if (preg_match('/\b(global|echo|exit|die)\b\s*[\$(\'"]|\$_(SESSION|POST|GET|SERVER)\b/', implode("\n", $al))) son('mesaj islevi artik sayfaya bagli; alinamaz');
$c = "<?php\n// OTOMATIK dosya, elle DEGISTIRMEYIN: her kurulumda yonetim.php'den cikarilir (vip-mesaj/cikar.php). VIP uygulamasindaki Onay ve Tur dugmelerinin metni.\nif (!function_exists('ym_waMetin')) {\n" . implode("\n", $al) . "\n}\n";
if (@file_put_contents($argv[2], $c) !== strlen($c)) son('cikti yazilamadi');
echo implode(', ', array_keys($al)) . "\n"; exit(0);
