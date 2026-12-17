<?php
// rezervasyon.php: misafir EUR/USD/GBP sectiyse onay e-postasi ve PDF voucher'da TL tutar yazilmaz; yalniz secilen para birimi (sahibin istegi 2026-12-17)
// Tutarlar sunucunun zaten hesapladigi $F['pb'] (l1, l2, toplam) degerleridir; hesap degismez, yalniz gosterim.
return array(
array('eski' => <<<'A'
  $tl = function ($x) { return av_tl($x); };
A,
'yeni' => <<<'A'
  $tl = function ($x) { return av_tl($x); };
  $P = !empty($F['pb']) ? $F['pb'] : null; // misafir döviz seçtiyse yalnız o para birimi görünür (TL kalemler yazılmaz)
  $pf = function ($x) use ($P) { return pbYaz($x, $P['kod']); };
A),
array('eski' => "  if (!\$fiyatYok) \$s1[] = array(\$t['tprice'], \$tl(\$F['yol']));\n", 'yeni' => "  if (!\$fiyatYok && !\$P) \$s1[] = array(\$t['tprice'], \$tl(\$F['yol']));\n"),
array('eski' => "\$s1[] = array(\$t[\$k] . ' × ' . \$it[0], \$it[1] > 0 ? \$tl(\$it[1]) : \$t['free']);", 'yeni' => "\$s1[] = array(\$t[\$k] . ' × ' . \$it[0], \$it[1] > 0 ? (\$P ? '✓' : \$tl(\$it[1])) : \$t['free']);"),
array('eski' => "\$s1[] = array(\$t['ltot'], \$tl(\$F['l1']), 1);", 'yeni' => "\$s1[] = array(\$t['ltot'], \$P ? \$pf(\$P['l1']) : \$tl(\$F['l1']), 1);"),
array('eski' => "    if (!\$fiyatYok) \$s2[] = array(\$t['tprice'], \$tl(\$F['yol']));\n", 'yeni' => "    if (!\$fiyatYok && !\$P) \$s2[] = array(\$t['tprice'], \$tl(\$F['yol']));\n"),
array('eski' => "\$s2[] = array(\$t[\$k] . ' × ' . \$it[0], \$it[1] > 0 ? \$tl(\$it[1]) : \$t['free']);", 'yeni' => "\$s2[] = array(\$t[\$k] . ' × ' . \$it[0], \$it[1] > 0 ? (\$P ? '✓' : \$tl(\$it[1])) : \$t['free']);"),
array('eski' => "\$s2[] = array(\$t['ltot'], \$tl(\$F['l2']), 1);", 'yeni' => "\$s2[] = array(\$t['ltot'], \$P ? \$pf(\$P['l2']) : \$tl(\$F['l2']), 1);"),
array('eski' => "\$od = array(array(\$t['total'], \$fiyatYok ? \$t['quote'] : \$tl(\$F['toplam']), 1));", 'yeni' => "\$od = array(array(\$t['total'], \$fiyatYok ? \$t['quote'] : (\$P ? \$pf(\$P['toplam']) : \$tl(\$F['toplam'])), 1));"),
array('eski' => "  if (!\$fiyatYok && !empty(\$F['pb'])) \$od[] = array(\$t['pbl'], pbMetin(\$F['pb'], \$t), 1);\n", 'yeni' => "  // (döviz: tutarlar zaten seçilen para biriminde; TL kur satırı misafire gösterilmez)\n"),
array('eski' => "array(\$tl(\$F['l1']), \$tl(\$F['l2'])), \$t['two']));", 'yeni' => "(\$P ? array(\$pf(\$P['l1']), \$pf(\$P['l2'])) : array(\$tl(\$F['l1']), \$tl(\$F['l2']))), \$t['two']));"),
// PDF ekli kisa e-postadaki ozet
array('eski' => <<<'A'
  $fy = ($F['yol'] !== null);
  $o[] = array($B['gd'] ? $t['leg1'] : $t['leg0'],
A,
'yeni' => <<<'A'
  $fy = ($F['yol'] !== null);
  $P = !empty($F['pb']) ? $F['pb'] : null; $tl = function ($x, $k) use ($P) { return $P ? pbYaz($P[$k], $P['kod']) : av_tl($x); }; // döviz: yalnız seçilen para birimi
  $o[] = array($B['gd'] ? $t['leg1'] : $t['leg0'],
A),
array('eski' => "\$t['ltot'] . ': ' . av_tl(\$F['l1']) : ''));", 'yeni' => "\$t['ltot'] . ': ' . \$tl(\$F['l1'], 'l1') : ''));"),
array('eski' => "\$t['ltot'] . ': ' . av_tl(\$F['l2']) : ''));", 'yeni' => "\$t['ltot'] . ': ' . \$tl(\$F['l2'], 'l2') : ''));"),
array('eski' => "\$o[] = array(\$t['total'], \$fy ? av_tl(\$F['toplam']) : \$t['quote'], 1);", 'yeni' => "\$o[] = array(\$t['total'], \$fy ? \$tl(\$F['toplam'], 'toplam') : \$t['quote'], 1);"),
array('eski' => "  if (\$fy && !empty(\$F['pb'])) \$o[] = array(\$t['pbl'], pbMetin(\$F['pb'], \$t), 1);\n", 'yeni' => "  // (döviz: TL kur satırı misafire gösterilmez)\n"),
array('eski' => "array(av_tl(\$F['l1']), av_tl(\$F['l2'])), \$t['two']));", 'yeni' => "array(\$tl(\$F['l1'], 'l1'), \$tl(\$F['l2'], 'l2')), \$t['two']));"),
// yardimci: "45 €" / "50 $" / "40 £"
array('eski' => "function pbMetin(\$p, \$t) {", 'yeni' => "function pbYaz(\$x, \$kod) { \$s = array('EUR' => '€', 'USD' => '\$', 'GBP' => '£'); return number_format((float)\$x, floor((float)\$x) == (float)\$x ? 0 : 2, ',', '.') . ' ' . (\$s[\$kod] ?? \$kod); }\nfunction pbMetin(\$p, \$t) {"),
);
