<?php
// yonetim.php ym_waMetin 'onay' (form-saat, sahibin istegi 2026-12-23): WhatsApp onay mesajında bilgi satırlarının önünde ikon (tek emoji; ✉️ ✈️ ℹ️ ve
// ilgili birkaçı U+FE0F seçicisi içerir, ZWJ yok); eski biçim kayıtlarda güzergâh havalimanı adı ve ekstralar da misafirin dilinde. Kalın (*) işaretleri, dil mantığı, tutarlar DEĞİŞMEZ.
return array(
array('eski' => <<<'KURAL'
      $iki = count($bac) > 1;
      if ($ad !== '') $v[] = $l[8] . ': ' . $ad;
      if (($r['ref'] ?? '') !== '') $v[] = $l[1] . ': ' . $r['ref'];
      if ((int)($r['kisi'] ?? 0) > 0) $v[] = $l[5] . ': ' . (int)$r['kisi'];
      $yl = array_filter(array_map('strval', (array)($r['yolcular'] ?? array())), 'strlen'); if ($yl) $v[] = $l[9] . ': ' . implode(', ', $yl);
      if (($r['tel'] ?? '') !== '') $v[] = $l[10] . ': ' . $r['tel'];
      if (($r['eposta'] ?? '') !== '') $v[] = $l[11] . ': ' . $r['eposta'];
      if ($arac !== '' && is_string($arac)) $v[] = $l[6] . ': ' . $arac;
      if (trim((string)($r['adres'] ?? '')) !== '') $v[] = $o['adr'] . ': ' . trim($r['adres']);
      $tutarlar = array(); $fiyatVar = true;
      foreach ($bac as $i => $x) {
        $pb = $x['tahsil_pb'] ?? 'TRY';
        $v[] = '';
        $v[] = '*' . ($iki ? ((int)($x['ayak'] ?? ($i + 1)) === 2 ? $o['leg2'] : $o['leg1']) : $o['leg0']) . '*';
        $v[] = $o['from'] . ': ' . $apCevir($x['nereden'] ?? '');
        $v[] = $o['to'] . ': ' . $apCevir($x['nereye'] ?? '');
        // tarih ve alınış saati alt alta, kalın (misafirin dikkatini çeksin)
        if (($x['tarih'] ?? '') !== '') $v[] = $o['tr1'] . ': *' . av_tarih($x['tarih']) . '*';
        if (($x['saat'] ?? '') !== '') $v[] = $o['sa1'] . ': *' . $x['saat'] . '*';
        if (($x['ucus_saat'] ?? '') !== '') $v[] = $o['uc'] . ': ' . $x['ucus_saat'];
        if (($x['ucus_no'] ?? '') !== '') $v[] = $l[4] . ': ' . $x['ucus_no'];
        if (($x['tahsil'] ?? '') === '') { $fiyatVar = false; foreach ((array)($x['ek'] ?? array()) as $e) $v[] = $ekCevir($e); continue; }
        // yol ücreti ve ekstra fiyatları sitede TL hesaplanır: misafir döviz seçtiyse TL kalemler yazılmaz, yalnız seçtiği para birimindeki tutar görünür
        if (($x['yol_tutar'] ?? null) !== null && $pb === 'TRY') $v[] = $o['tp'] . ': ' . av_paraYaz(av_para((string)$x['yol_tutar']), $pb);
        foreach ((array)($x['ek_detay'] ?? array()) as $e) $v[] = ($o['ek'][$e['k'] ?? ''] ?? ($e['ad'] ?? '')) . ' × ' . (int)$e['adet'] . ((float)$e['tutar'] > 0 ? ($pb === 'TRY' ? ': ' . av_paraYaz(av_para((string)$e['tutar']), $pb) : '') : ': ' . $o['free']);
        if (!isset($x['ek_detay'])) foreach ((array)($x['ek'] ?? array()) as $e) $v[] = $ekCevir($e);
        $v[] = '*' . $o['lt'] . ': ' . av_paraYaz($x['tahsil'], $pb) . '*';
        $v[] = $o['pay'];
        $tutarlar[] = array((float)$x['tahsil'], $pb);
      }
      $v[] = '';
      if ($fiyatVar && $tutarlar) {
        $tp = array(); foreach ($tutarlar as $z) $tp[$z[1]] = ($tp[$z[1]] ?? 0) + $z[0]; // para birimi başına toplam
        $pb = $tutarlar[0][1];
        $v[] = '*' . $o['tot'] . ': ' . implode(' + ', array_map(function ($b, $t) { return av_paraYaz(av_para((string)round($t, 2)), $b); }, array_keys($tp), $tp)) . '*';
        if (count($tutarlar) > 1) $v[] = str_replace(array('{a}', '{b}'), array(av_paraYaz(av_para((string)$tutarlar[0][0]), $pb), av_paraYaz(av_para((string)$tutarlar[1][0]), $pb)), $o['two']);
        $v[] = $o['incl'];
      } else $v[] = '*' . $o['tot'] . ': ' . $o['q'] . '*';
      $v[] = '';
      $v[] = $o['rules'];
      if (trim((string)($r['not'] ?? '')) !== '' && ($r['kaynak'] ?? '') === 'site') $v[] = "\n" . $l[14] . ': ' . trim($r['not']);
KURAL,
'yeni' => <<<'KURAL'
      $iki = count($bac) > 1; // form-saat 2026-12-23: bilgi satırlarının önünde ikon (telefon/tablet WhatsApp)
      if ($ad !== '') $v[] = '👤 ' . $l[8] . ': ' . $ad;
      if (($r['ref'] ?? '') !== '') $v[] = '🔖 ' . $l[1] . ': ' . $r['ref'];
      if ((int)($r['kisi'] ?? 0) > 0) $v[] = '👥 ' . $l[5] . ': ' . (int)$r['kisi'];
      $yl = array_filter(array_map('strval', (array)($r['yolcular'] ?? array())), 'strlen'); if ($yl) $v[] = '📋 ' . $l[9] . ': ' . implode(', ', $yl);
      if (($r['tel'] ?? '') !== '') $v[] = '📞 ' . $l[10] . ': ' . $r['tel'];
      if (($r['eposta'] ?? '') !== '') $v[] = '✉️ ' . $l[11] . ': ' . $r['eposta'];
      if ($arac !== '' && is_string($arac)) $v[] = '🚘 ' . $l[6] . ': ' . $arac;
      if (trim((string)($r['adres'] ?? '')) !== '') $v[] = '🏠 ' . $o['adr'] . ': ' . trim($r['adres']);
      $tutarlar = array(); $fiyatVar = true;
      foreach ($bac as $i => $x) {
        $pb = $x['tahsil_pb'] ?? 'TRY';
        $v[] = '';
        $v[] = '🚐 *' . ($iki ? ((int)($x['ayak'] ?? ($i + 1)) === 2 ? $o['leg2'] : $o['leg1']) : $o['leg0']) . '*';
        $v[] = '📍 ' . $o['from'] . ': ' . $apCevir($x['nereden'] ?? '');
        $v[] = '🏁 ' . $o['to'] . ': ' . $apCevir($x['nereye'] ?? '');
        // tarih ve alınış saati alt alta, kalın (misafirin dikkatini çeksin)
        if (($x['tarih'] ?? '') !== '') $v[] = '📅 ' . $o['tr1'] . ': *' . av_tarih($x['tarih']) . '*';
        if (($x['saat'] ?? '') !== '') $v[] = '🕒 ' . $o['sa1'] . ': *' . $x['saat'] . '*';
        if (($x['ucus_saat'] ?? '') !== '') $v[] = '🛫 ' . $o['uc'] . ': ' . $x['ucus_saat'];
        if (($x['ucus_no'] ?? '') !== '') $v[] = '✈️ ' . $l[4] . ': ' . $x['ucus_no'];
        if (($x['tahsil'] ?? '') === '') { $fiyatVar = false; foreach ((array)($x['ek'] ?? array()) as $e) $v[] = '🎁 ' . $ekCevir($e); continue; }
        // yol ücreti ve ekstra fiyatları sitede TL hesaplanır: misafir döviz seçtiyse TL kalemler yazılmaz, yalnız seçtiği para birimindeki tutar görünür
        if (($x['yol_tutar'] ?? null) !== null && $pb === 'TRY') $v[] = '💶 ' . $o['tp'] . ': ' . av_paraYaz(av_para((string)$x['yol_tutar']), $pb);
        foreach ((array)($x['ek_detay'] ?? array()) as $e) $v[] = '🎁 ' . ($o['ek'][$e['k'] ?? ''] ?? ($e['ad'] ?? '')) . ' × ' . (int)$e['adet'] . ((float)$e['tutar'] > 0 ? ($pb === 'TRY' ? ': ' . av_paraYaz(av_para((string)$e['tutar']), $pb) : '') : ': ' . $o['free']);
        if (!isset($x['ek_detay'])) foreach ((array)($x['ek'] ?? array()) as $e) $v[] = '🎁 ' . $ekCevir($e);
        $v[] = '💶 *' . $o['lt'] . ': ' . av_paraYaz($x['tahsil'], $pb) . '*';
        $v[] = 'ℹ️ ' . $o['pay'];
        $tutarlar[] = array((float)$x['tahsil'], $pb);
      }
      $v[] = '';
      if ($fiyatVar && $tutarlar) {
        $tp = array(); foreach ($tutarlar as $z) $tp[$z[1]] = ($tp[$z[1]] ?? 0) + $z[0]; // para birimi başına toplam
        $pb = $tutarlar[0][1];
        $v[] = '💶 *' . $o['tot'] . ': ' . implode(' + ', array_map(function ($b, $t) { return av_paraYaz(av_para((string)round($t, 2)), $b); }, array_keys($tp), $tp)) . '*';
        if (count($tutarlar) > 1) $v[] = 'ℹ️ ' . str_replace(array('{a}', '{b}'), array(av_paraYaz(av_para((string)$tutarlar[0][0]), $pb), av_paraYaz(av_para((string)$tutarlar[1][0]), $pb)), $o['two']);
        $v[] = 'ℹ️ ' . $o['incl'];
      } else $v[] = '💶 *' . $o['tot'] . ': ' . $o['q'] . '*';
      $v[] = '';
      $v[] = 'ℹ️ ' . str_replace("\n", "\nℹ️ ", $o['rules']);
      if (trim((string)($r['not'] ?? '')) !== '' && ($r['kaynak'] ?? '') === 'site') $v[] = "\n📝 " . $l[14] . ': ' . trim($r['not']);
KURAL),
array('eski' => <<<'KURAL'
      $g = $LG[$dil];
      if ($ad !== '') $v[] = $l[8] . ': ' . $ad;
      if (($r['ref'] ?? '') !== '') $v[] = $l[1] . ': ' . $r['ref'];
      if ((int)($r['kisi'] ?? 0) > 0) $v[] = $l[5] . ': ' . (int)$r['kisi'];
      $yl = array_filter(array_map('strval', (array)($r['yolcular'] ?? array())), 'strlen'); if ($yl) $v[] = $l[9] . ': ' . implode(', ', $yl);
      if (($r['tel'] ?? '') !== '') $v[] = $l[10] . ': ' . $r['tel'];
      if (($r['eposta'] ?? '') !== '') $v[] = $l[11] . ': ' . $r['eposta'];
      $bo = trim(($r['bolge'] ?? '') . (($r['otel'] ?? '') !== '' ? ' / ' . $r['otel'] : ''), ' /'); if ($bo !== '') $v[] = $l[12] . ': ' . $bo;
      if ($arac !== '' && is_string($arac)) $v[] = $l[6] . ': ' . $arac;
      foreach ($bac as $x) {
        $yk = isset($g[$x['yon'] ?? '']) ? $x['yon'] : 'gelis';
        $v[] = '';
        $v[] = '*' . $g[$yk] . '*';
        $v[] = $l[2] . ': ' . av_tarih($x['tarih'] ?? '') . (($x['saat'] ?? '') !== '' ? ' ' . $x['saat'] : '');
        if (($x['ucus_saat'] ?? '') !== '') $v[] = $g['uc'] . ': ' . $x['ucus_saat'];
        $v[] = $l[3] . ': ' . ($x['nereden'] ?? '') . ' → ' . ($x['nereye'] ?? '');
        if (($x['ucus_no'] ?? '') !== '') $v[] = $l[4] . ': ' . $x['ucus_no'];
        $ek = array_filter(array_map('strval', (array)($x['ek'] ?? array())), 'strlen'); if ($ek) $v[] = $l[7] . ': ' . implode(', ', $ek);
        if (!empty($x['bolunmus']) && ($x['tahsil'] ?? '') !== '') $v[] = array('tr' => 'Ücret', 'en' => 'Fare', 'de' => 'Preis', 'ru' => 'Стоимость')[$dil] . ': ' . av_paraYaz($x['tahsil'], $x['tahsil_pb'] ?? AV_PB_VARSAYILAN);
      }
      $v[] = '';
      if ((float)($r['rez_toplam'] ?? 0) > 0) $v[] = $l[13] . ': ' . av_paraYaz(av_para((string)round((float)$r['rez_toplam'], 2)), $r['tahsil_pb'] ?? 'EUR');
      if (trim((string)($r['not'] ?? '')) !== '' && ($r['kaynak'] ?? '') === 'site') $v[] = $l[14] . ': ' . trim($r['not']);
KURAL,
'yeni' => <<<'KURAL'
      $g = $LG[$dil];
      if ($ad !== '') $v[] = '👤 ' . $l[8] . ': ' . $ad;
      if (($r['ref'] ?? '') !== '') $v[] = '🔖 ' . $l[1] . ': ' . $r['ref'];
      if ((int)($r['kisi'] ?? 0) > 0) $v[] = '👥 ' . $l[5] . ': ' . (int)$r['kisi'];
      $yl = array_filter(array_map('strval', (array)($r['yolcular'] ?? array())), 'strlen'); if ($yl) $v[] = '📋 ' . $l[9] . ': ' . implode(', ', $yl);
      if (($r['tel'] ?? '') !== '') $v[] = '📞 ' . $l[10] . ': ' . $r['tel'];
      if (($r['eposta'] ?? '') !== '') $v[] = '✉️ ' . $l[11] . ': ' . $r['eposta'];
      $bo = trim(($r['bolge'] ?? '') . (($r['otel'] ?? '') !== '' ? ' / ' . $r['otel'] : ''), ' /'); if ($bo !== '') $v[] = '🏠 ' . $l[12] . ': ' . $bo;
      if ($arac !== '' && is_string($arac)) $v[] = '🚘 ' . $l[6] . ': ' . $arac;
      foreach ($bac as $x) {
        $yk = isset($g[$x['yon'] ?? '']) ? $x['yon'] : 'gelis';
        $v[] = '';
        $v[] = '🚐 *' . $g[$yk] . '*';
        $v[] = '📅 ' . $l[2] . ': ' . av_tarih($x['tarih'] ?? '') . (($x['saat'] ?? '') !== '' ? ' ' . $x['saat'] : '');
        if (($x['ucus_saat'] ?? '') !== '') $v[] = '🛫 ' . $g['uc'] . ': ' . $x['ucus_saat'];
        $v[] = '📍 ' . $l[3] . ': ' . $apCevir($x['nereden'] ?? '') . ' → ' . $apCevir($x['nereye'] ?? '');
        if (($x['ucus_no'] ?? '') !== '') $v[] = '✈️ ' . $l[4] . ': ' . $x['ucus_no'];
        $ek = array_filter(array_map('strval', (array)($x['ek'] ?? array())), 'strlen'); if ($ek) $v[] = '🎁 ' . $l[7] . ': ' . $ekCevir(implode(', ', $ek));
        if (!empty($x['bolunmus']) && ($x['tahsil'] ?? '') !== '') $v[] = '💶 ' . array('tr' => 'Ücret', 'en' => 'Fare', 'de' => 'Preis', 'ru' => 'Стоимость')[$dil] . ': ' . av_paraYaz($x['tahsil'], $x['tahsil_pb'] ?? AV_PB_VARSAYILAN);
      }
      $v[] = '';
      if ((float)($r['rez_toplam'] ?? 0) > 0) $v[] = '💶 ' . $l[13] . ': ' . av_paraYaz(av_para((string)round((float)$r['rez_toplam'], 2)), $r['tahsil_pb'] ?? 'EUR');
      if (trim((string)($r['not'] ?? '')) !== '' && ($r['kaynak'] ?? '') === 'site') $v[] = '📝 ' . $l[14] . ': ' . trim($r['not']);
KURAL),
// uçuş saati terimi form, voucher ve WhatsApp mesajında aynı: DE Abflugzeit, RU Время вылета
array('eski' => <<<'KURAL'
'uc' => 'Flugzeit', 'tp' =>
KURAL,
'yeni' => <<<'KURAL'
'uc' => 'Abflugzeit', 'tp' =>
KURAL),
array('eski' => <<<'KURAL'
'uc' => 'Flugzeit'),
KURAL,
'yeni' => <<<'KURAL'
'uc' => 'Abflugzeit'),
KURAL),
array('eski' => <<<'KURAL'
'uc' => 'Время рейса', 'tp' =>
KURAL,
'yeni' => <<<'KURAL'
'uc' => 'Время вылета', 'tp' =>
KURAL),
array('eski' => <<<'KURAL'
'uc' => 'Время рейса'),
KURAL,
'yeni' => <<<'KURAL'
'uc' => 'Время вылета'),
KURAL),
);
