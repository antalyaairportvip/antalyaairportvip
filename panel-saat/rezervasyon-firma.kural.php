<?php
// rezervasyon.php firma metni (sahibin MUTLAK kurali 2026-12-23: eski ticari unvan voucher/PDF/e-postada hicbir yerde gorunmez, yerine "Antalya Airport VIP";
// voucher'da "TÜRSAB No: 13848" kalir). Saat yamasindan BAGIMSIZ grup (panel-saat-calistir.sh 'firma': rezervasyon + sofor, hepsi ya da hicbiri).
return array(
// görünen firma metni: eski ticari unvan voucher/PDF/e-postada hiçbir yerde görünmez, yerine "Antalya Airport VIP"; TÜRSAB No kalır (sahibin kuralı 2026-12-23)
array('eski' => <<<'KURAL'
  'firma'            => 'Adinden Turizm',
KURAL,
'yeni' => <<<'KURAL'
  'firma'            => 'Antalya Airport VIP', // görünen firma metni (sahibin kuralı 2026-12-23: eski ticari unvan hiçbir yerde görünmez)
KURAL),
array('eski' => <<<'KURAL'
'<div style="font-size:13px;color:#555;margin-top:5px">' . h($AYAR['firma']) . ' &bull; TÜRSAB No: ' . h($AYAR['tursab']) . '</div></td>'
KURAL,
'yeni' => <<<'KURAL'
'<div style="font-size:13px;color:#555;margin-top:5px">TÜRSAB No: ' . h($AYAR['tursab']) . '</div></td>'
KURAL),
array('eski' => <<<'KURAL'
'<div style="font-weight:bold;color:#222">Antalya Airport VIP – ' . h($AYAR['firma']) . '</div>'
KURAL,
'yeni' => <<<'KURAL'
'<div style="font-weight:bold;color:#222">' . h($AYAR['firma']) . '</div>'
KURAL),
array('eski' => <<<'KURAL'
'ANTALYA AIRPORT VIP – ' . $AYAR['firma'] . ' (TÜRSAB ' . $AYAR['tursab'] . ")\n" . $t['title']
KURAL,
'yeni' => <<<'KURAL'
'ANTALYA AIRPORT VIP (TÜRSAB ' . $AYAR['tursab'] . ")\n" . $t['title']
KURAL),
array('eski' => <<<'KURAL'
$p->text($L, $y + 40, 'r', 9.5, $AYAR['firma'] . ' • TÜRSAB No: ' . $AYAR['tursab'], $GREY);
KURAL,
'yeni' => <<<'KURAL'
$p->text($L, $y + 40, 'r', 9.5, 'TÜRSAB No: ' . $AYAR['tursab'], $GREY);
KURAL),
array('eski' => <<<'KURAL'
$p->text($L + 14, $y + 38, 'b', 9.3, 'Antalya Airport VIP – ' . $AYAR['firma'] . ' • TÜRSAB No: ' . $AYAR['tursab'], $DARK);
KURAL,
'yeni' => <<<'KURAL'
$p->text($L + 14, $y + 38, 'b', 9.3, $AYAR['firma'] . ' • TÜRSAB No: ' . $AYAR['tursab'], $DARK);
KURAL),
array('eski' => <<<'KURAL'
return $pdf->output($t['title'] . ' ' . $B['ref'], 'Antalya Airport VIP – ' . $AYAR['firma']);
KURAL,
'yeni' => <<<'KURAL'
return $pdf->output($t['title'] . ' ' . $B['ref'], $AYAR['firma']);
KURAL)
);
