<?php
// rezervasyon.php (form-saat, sahibin istegi 2026-12-23): havalimanina giderken alinis saati ve ucus saati (ftime) isteğe bağlı; dönüş havalimanına
// giderken dönüş uçuş saati isteğe bağlı; voucher/PDF/e-postada uçuş kalkış saati ayrı satır, boş saat zarif (yalnız tarih). Fiyat, kayıt, posta akışı DEĞİŞMEZ.
return array(
array('eski' => <<<'KURAL'
foreach (array('tr' => array('Ödeme para birimi', 'kur'), 'en' => array('Payment currency', 'rate'), 'de' => array('Zahlungswährung', 'Kurs'), 'ru' => array('Валюта оплаты', 'курс')) as $k => $v) { $TX[$k]['pbl'] = $v[0]; $TX[$k]['pbk'] = $v[1]; }
KURAL,
'yeni' => <<<'KURAL'
foreach (array('tr' => array('Ödeme para birimi', 'kur'), 'en' => array('Payment currency', 'rate'), 'de' => array('Zahlungswährung', 'Kurs'), 'ru' => array('Валюта оплаты', 'курс')) as $k => $v) { $TX[$k]['pbl'] = $v[0]; $TX[$k]['pbk'] = $v[1]; }
// uçuş kalkış saati satırı (havalimanına giderken misafir yazdıysa; form-saat 2026-12-23)
foreach (array('tr' => 'Uçuş kalkış saati', 'en' => 'Flight departure time', 'de' => 'Abflugzeit', 'ru' => 'Время вылета рейса') as $k => $v) $TX[$k]['fdt'] = $v;
KURAL),
array('eski' => <<<'KURAL'
elseif (!tarihOk($B['date']) || !saatOk($B['time'])) $err = 'date';
elseif ($B['gd'] && (!tarihOk($B['rdate']) || !saatOk($B['rtime']))) $err = 'rdate';
KURAL,
'yeni' => <<<'KURAL'
elseif (!tarihOk($B['date']) || !(saatOk($B['time']) || ($B['time'] === '' && $bH && !$aH))) $err = 'date'; // havalimanına giderken alınış saati isteğe bağlı (form-saat)
elseif ($B['gd'] && (!tarihOk($B['rdate']) || !(saatOk($B['rtime']) || ($B['rtime'] === '' && $aH)))) $err = 'rdate'; // dönüş havalimanına giderken uçuş saati isteğe bağlı
KURAL),
array('eski' => <<<'KURAL'
if (!$B['gd'] || !$aH || !saatOk($B['rpick'])) $B['rpick'] = ''; // dönüşte (havalimanına giderken) alınış saati: isteğe bağlı
KURAL,
'yeni' => <<<'KURAL'
if (!$B['gd'] || !$aH || !saatOk($B['rpick'])) $B['rpick'] = ''; // dönüşte (havalimanına giderken) alınış saati: isteğe bağlı
$B['ftime'] = ($bH && !$aH && saatOk(temiz($d['ftime'] ?? '', 5))) ? temiz($d['ftime'] ?? '', 5) : ''; // havalimanına giderken (1. transfer) uçuş kalkış saati: isteğe bağlı (form-saat)
KURAL),
array('eski' => <<<'KURAL'
array($B['aH'] ? $t['dt_a'] : $t['dt_p'], tg($B['date']) . ' ' . $B['time'], 1));
  if ($B['aH'] || $B['bH']) $s1[] = array($t['flight'], $B['flight']);
KURAL,
'yeni' => <<<'KURAL'
array($B['aH'] ? $t['dt_a'] : $t['dt_p'], rtrim(tg($B['date']) . ' ' . $B['time']), 1));
  if (($B['ftime'] ?? '') !== '') $s1[] = array($t['fdt'], $B['ftime'], 1);
  if ($B['aH'] || $B['bH']) $s1[] = array($t['flight'], $B['flight']);
KURAL),
array('eski' => <<<'KURAL'
tg($B['rdate']) . ' ' . $B['rtime'], 1));
    if ($B['rpick'] !== '')
KURAL,
'yeni' => <<<'KURAL'
rtrim(tg($B['rdate']) . ' ' . $B['rtime']), 1));
    if ($B['rpick'] !== '')
KURAL),
array('eski' => <<<'KURAL'
($B['aH'] ? $t['dt_a'] : $t['dt_p']) . ': ' . tg($B['date']) . ' ' . $B['time'] . ($fy ?
KURAL,
'yeni' => <<<'KURAL'
($B['aH'] ? $t['dt_a'] : $t['dt_p']) . ': ' . rtrim(tg($B['date']) . ' ' . $B['time']) . (($B['ftime'] ?? '') !== '' ? "\n" . $t['fdt'] . ': ' . $B['ftime'] : '') . ($fy ?
KURAL),
array('eski' => <<<'KURAL'
': ' . tg($B['rdate']) . ' ' . $B['rtime']
    . ($B['rpick']
KURAL,
'yeni' => <<<'KURAL'
': ' . rtrim(tg($B['rdate']) . ' ' . $B['rtime'])
    . ($B['rpick']
KURAL),
array('eski' => <<<'KURAL'
' – ' . tg($B['date']) . ' ' . $B['time'];
KURAL,
'yeni' => <<<'KURAL'
' – ' . rtrim(tg($B['date']) . ' ' . $B['time']);
KURAL),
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
KURAL),
);
