<?php
// rezervasyon.php: belge (PDF + e-posta) 6 ek dilde (aav-voucher-dil.php). TR/EN/DE/RU cikti, fiyat, kayit alanlari DEGISMEZ. (sahibin istegi 2026-12-26)
return array(
array('eski' => <<<'A'
 as $k => $v) $TX[$k]['fdt'] = $v;
A
, 'yeni' => <<<'A'
 as $k => $v) $TX[$k]['fdt'] = $v;
// belge için 6 ek dil (pl, nl, uk, ar, fr, cs): aav-voucher-dil.php; dosya yoksa İngilizce belge gider (voucher-dil 2026-12-26)
$TXEK = is_file(__DIR__ . '/aav-voucher-dil.php') ? @include __DIR__ . '/aav-voucher-dil.php' : null;
if (is_array($TXEK)) $TX += $TXEK;
A
),
array('eski' => <<<'A'
    $dl = in_array($_GET['dil'] ?? 'tr', array('tr', 'en', 'de', 'ru'), true) ? $_GET['dil'] : 'tr';
A
, 'yeni' => <<<'A'
    $dl = (is_string($_GET['dil'] ?? 'tr') && isset($TX[$_GET['dil'] ?? 'tr'])) ? ($_GET['dil'] ?? 'tr') : 'tr';
A
),
array('eski' => <<<'A'
$dil = in_array($d['lang'] ?? '', array('tr', 'en', 'de', 'ru'), true) ? $d['lang'] : 'tr';
A
, 'yeni' => <<<'A'
$dil = in_array($d['lang'] ?? '', array('tr', 'en', 'de', 'ru'), true) ? $d['lang'] : 'tr';
$pdil = $dil; // panel (WhatsApp mesajı) dili: yalnız tr/en/de/ru; uygulama ek dillerde "en" gönderir
if (is_string($d['bdil'] ?? null) && in_array($d['bdil'], array('pl', 'nl', 'uk', 'ar', 'fr', 'cs'), true) && isset($TX[$d['bdil']])) $dil = $d['bdil']; // belge dili (uygulama)
$dilAd = array('pl' => 'Lehçe', 'nl' => 'Felemenkçe', 'uk' => 'Ukraynaca', 'ar' => 'Arapça', 'fr' => 'Fransızca', 'cs' => 'Çekçe'); $dilAd = $dilAd[$dil] ?? strtoupper($dil);
A
),
array('eski' => <<<'A'
function yerAd($B, $t, $ab) { return $B[$ab . 'H'] ? $t['ap'] : $B[$ab . 'lab']; }
A
, 'yeni' => <<<'A'
function yerAd($B, $t, $ab) { $y = $B[$ab . 'H'] ? $t['ap'] : $B[$ab . 'lab']; return empty($t['rtl']) ? $y : "\u{2068}" . $y . "\u{2069}"; }
A
),
array('eski' => <<<'A'
  $out[] = array($t['cli'], $cli);
  return $out;
A
, 'yeni' => <<<'A'
  $out[] = array($t['cli'], $cli);
  return empty($t['rtl']) ? $out : vd_bolumler($out);
A
),
array('eski' => <<<'A'
  $o[] = array($t['cond'], $t['rules']);
  return $o;
A
, 'yeni' => <<<'A'
  $o[] = array($t['cond'], $t['rules']);
  return empty($t['rtl']) ? $o : vd_satirlar($o);
A
),
array('eski' => <<<'A'
  return $o . '</table></td></tr></table></body></html>';
A
, 'yeni' => <<<'A'
  $o .= '</table></td></tr></table></body></html>';
  return empty($t['rtl']) ? $o : vd_html($o);
A
),
array('eski' => <<<'A'
  $mj = @file_get_contents($dizin . '/dejavu-map.json');
A
, 'yeni' => <<<'A'
  // Arapça belge ya da Arapça yazılmış ad/adres: Arapça harfli yazı tipi; öteki belgeler eskisi gibi
  $arap = !empty($t['rtl']) || (function_exists('vd_arapca') && vd_arapca($B['name'] . ' ' . implode(' ', $B['others']) . ' ' . $B['adr'] . ' ' . $B['alab'] . ' ' . $B['blab']));
  if ($arap && empty($t['rtl']) && !is_file($dizin . '/dejavu-ar-map.json')) $arap = false;
  $mj = @file_get_contents($dizin . ($arap ? '/dejavu-ar-map.json' : '/dejavu-map.json'));
A
),
array('eski' => <<<'A'
  $pdf = new AavPdf($fonts);
A
, 'yeni' => <<<'A'
  $pdf = $arap ? new AavPdfAr($fonts) : new AavPdf($fonts);
  if ($arap) $pdf->rtl = !empty($t['rtl']);
A
),
array('eski' => <<<'A'
    av_transferKaydet(array_merge($B, array('dil' => $dil)), $F);
A
, 'yeni' => <<<'A'
    av_transferKaydet(array_merge($B, array('dil' => $pdil)), $F);
A
),
array('eski' => <<<'A'
Müşteri dili: <b>' . strtoupper($dil) . '</b>
A
, 'yeni' => <<<'A'
Müşteri dili: <b>' . $dilAd . '</b>
A
),
array('eski' => <<<'A'
müşteri kopyasıyla aynı belgedir. Müşteri dili: ' . strtoupper($dil) . '
A
, 'yeni' => <<<'A'
müşteri kopyasıyla aynı belgedir. Müşteri dili: ' . $dilAd . '
A
),
);
