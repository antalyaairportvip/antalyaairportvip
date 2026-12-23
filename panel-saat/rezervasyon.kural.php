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
);
