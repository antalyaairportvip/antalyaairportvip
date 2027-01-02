<?php
// Paneldeki "Onay" e-postasi icin (sahibin istegi 2027-01-02): sitenin PDF belgesini ve SMTP gonderimini yapan kodu canli rezervasyon.php'den AYNEN alir, aav-posta.php yapar (yalniz OKUNUR).
// Boylece belge gorunusu ve posta ayari tek yerde durur. Islev adlarinin basina aopr_ konur (panelle karismasin); u8cp ve AavPdf adlari kalir (aav-voucher-dil.php onlari bu adla kullanir).
// php cikar.php <rezervasyon.php> <cikti>        -> 0 yazildi, 3 hata (cikti yazilmaz)
// php cikar.php dene <public_html> <aav-posta>   -> sunucudaki dosyalarla uydurma bir belge uretir, POSTA GONDERMEZ: 0 calisiyor, 3 hata
error_reporting(E_ALL); ini_set('display_errors', 'stderr');
function son($m) { fwrite(STDERR, "HATA: $m\n"); exit(3); }
if ($argc === 4 && $argv[1] === 'dene') {
  $P = rtrim($argv[2], '/'); $bitti = false; register_shutdown_function(function () use (&$bitti) { if (!$bitti) { fwrite(STDERR, "HATA: deneme yarida kesildi\n"); exit(3); } });
  define('AOP_DIZIN', $P); define('AOP_POSTA', $argv[3]); require $P . '/aav-ortak.php'; require __DIR__ . '/../aav-onay-posta.php';
  foreach (array('tr', 'en', 'de', 'ru') as $d) {
    $b = aop_hazirla(array('ref' => 'AAV-0', 'misafir' => 'Deneme', 'tel' => '', 'eposta' => 'deneme@example.com', 'dil' => $d),
      "Deneme, metin.\n\n*BASLIK*\n👤 Ad: Deneme\n\n🚐 *TRANSFER*\n📍 Yer: A\n💶 *Tutar: 1.500 TL*\nℹ️ Not satiri\n\n💶 *TOPLAM: 1.500 TL*\nAntalya Airport VIP");
    if (strncmp($b['pdf'], '%PDF', 4) !== 0 || strlen($b['pdf']) < 5000 || strpos($b['html'], 'Deneme') === false || strpos($b['html'], '1.500 TL') === false) { $bitti = true; son("$d belgesi olusmadi " . $b['pdf_hata']); }
  }
  $a = aopr_ayar(); $bitti = true; if (!aopr_smtpVar($a)) son('SMTP sifresi okunamadi (mail-ayar.php)');
  echo "calisiyor\n"; exit(0);
}
if ($argc !== 3) son('kullanim');
$s = @file_get_contents($argv[1]); if (!$s) son('rezervasyon.php okunamadi');
$T = token_get_all($s); $n = count($T); $F = array(); $S = array(); $D = array(); $der = 0;
$acar = function ($t) { return $t === '{' || (is_array($t) && in_array($t[0], array(T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES), true)); };
$yaz = function ($t) { return is_array($t) ? $t[1] : $t; };
for ($i = 0; $i < $n; $i++) { // en ust duzeydeki islevler ve siniflar; $AYAR ile $TX dizileri
  if ($acar($T[$i])) { $der++; continue; } if ($T[$i] === '}') { $der--; continue; }
  if ($der !== 0 || !is_array($T[$i])) continue;
  if ($T[$i][0] === T_VARIABLE && in_array($T[$i][1], array('$AYAR', '$TX'), true) && !isset($D[$T[$i][1]])) {
    $j = $i + 1; $m = $T[$i][1]; $p = 0; for (; $j < $n; $j++) { $m .= $yaz($T[$j]); if ($T[$j] === '(') $p++; elseif ($T[$j] === ')') $p--; elseif ($T[$j] === ';' && $p === 0) break; }
    if (preg_match('/^\$(AYAR|TX)\s*=\s*array\(/', $m)) $D[$T[$i][1]] = $m; $i = $j; continue;
  }
  if ($T[$i][0] !== T_FUNCTION && $T[$i][0] !== T_CLASS) continue;
  $j = $i + 1; while ($j < $n && is_array($T[$j]) && $T[$j][0] === T_WHITESPACE) $j++;
  $ad = is_array($T[$j] ?? null) && $T[$j][0] === T_STRING ? $T[$j][1] : ''; $d = 0; $P = array();
  for ($j = $i; $j < $n; $j++) { $P[] = $T[$j]; if ($acar($T[$j])) $d++; elseif ($T[$j] === '}' && --$d === 0) break; }
  if ($ad !== '') { if ($T[$i][0] === T_CLASS) $S[$ad] = $P; else $F[$ad] = $P; } $i = $j;
}
if (!isset($D['$AYAR'], $D['$TX'], $S['AavPdf'])) son('ayar, metin ya da PDF sinifi bulunamadi');
if (stripos($D['$AYAR'], 'smtp_sifre') === false) son('ayar dizisi beklenen bicimde degil');
// gereken islevler; belgenin satirlarini biz veririz (bolumler, ozetSatirlari alinmaz)
$BIZ = array('bolumler', 'ozetSatirlari'); $KALIR = array('u8cp');
$al = array(); $sira = array('voucherPdf', 'voucherHtml', 'voucherMetin', 'postaGonder', 'smtpVar');
$cagri = function ($P) use ($yaz) { $o = array(); $c = count($P); for ($i = 0; $i < $c; $i++) { if (!is_array($P[$i]) || $P[$i][0] !== T_STRING) continue;
  $a = $i - 1; while ($a >= 0 && is_array($P[$a]) && $P[$a][0] === T_WHITESPACE) $a--; $b = $i + 1; while ($b < $c && is_array($P[$b]) && $P[$b][0] === T_WHITESPACE) $b++;
  if (($P[$b] ?? '') === '(' && !($a >= 0 && in_array(trim($yaz($P[$a])), array('->', '::', 'new'), true))) $o[$i] = $a >= 0 && is_array($P[$a]) && $P[$a][0] === T_FUNCTION ? 'tanim' : 'cagri'; } return $o; };
foreach ($cagri($S['AavPdf']) as $i => $x) if ($x === 'cagri' && isset($F[$S['AavPdf'][$i][1]])) $sira[] = $S['AavPdf'][$i][1];
while ($sira) { $ad = array_shift($sira); if (isset($al[$ad]) || in_array($ad, $BIZ, true)) continue; if (!isset($F[$ad])) son("$ad bulunamadi"); $al[$ad] = 1;
  foreach ($cagri($F[$ad]) as $i => $x) if ($x === 'cagri' && isset($F[$F[$ad][$i][1]])) $sira[] = $F[$ad][$i][1]; }
$degis = function ($P, $sinif) use ($al, $BIZ, $KALIR, $cagri, $yaz) { $c = $cagri($P); $o = ''; $ilk = true;
  foreach ($P as $i => $t) { $m = $yaz($t); if (isset($c[$i]) && !in_array($m, $KALIR, true) && (isset($al[$m]) || in_array($m, $BIZ, true)) && ($c[$i] === 'cagri' || (!$sinif && $ilk))) $m = 'aopr_' . $m; if (isset($c[$i]) && $c[$i] === 'tanim') $ilk = false; $o .= $m; } return $o; };
$g = array(); foreach (array_keys($al) as $ad) $g[] = $degis($F[$ad], false); $sin = $degis($S['AavPdf'], true);
if (preg_match('/\b(exit|die|echo|header)\b\s*[\(\'"\$;]|\$_(SESSION|POST|GET)\b/', implode("\n", $g) . $sin)) son('posta islevi artik sayfaya bagli; alinamaz');
$c = "<?php\n// OTOMATIK dosya, elle DEGISTIRMEYIN: her kurulumda rezervasyon.php'den cikarilir (onay-posta/cikar.php). Paneldeki Onay e-postasi: PDF belge + SMTP.\n"
  . "if (!defined('AOP_DIZIN')) { http_response_code(404); exit; }\nif (!function_exists('aopr_postaGonder')) {\n"
  . "function aopr_ayar() {\n" . $D['$AYAR'] . "\n  \$ek = @include AOP_DIZIN . '/mail-ayar.php'; if (is_array(\$ek)) \$AYAR = array_merge(\$AYAR, \$ek);\n  return \$AYAR;\n}\n"
  . "function aopr_metinler() {\n" . $D['$TX'] . "\n  return \$TX;\n}\n" . $sin . "\n" . implode("\n", $g) . "\n}\n";
if (@file_put_contents($argv[2], $c) !== strlen($c)) son('cikti yazilamadi');
echo implode(', ', array_keys($al)) . "\n"; exit(0);
