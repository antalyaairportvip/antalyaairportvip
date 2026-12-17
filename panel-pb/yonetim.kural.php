<?php
// yonetim.php: misafir doviz (EUR/USD/GBP) sectiyse WhatsApp onay mesajinda ve kayit duzenleme ozetinde TL tutar gorunmez (sahibin istegi 2026-12-17)
return array(
array('eski' => <<<'A'
        if (($x['yol_tutar'] ?? null) !== null) $v[] = $o['tp'] . ': ' . av_paraYaz(av_para((string)$x['yol_tutar']), $pb);
        foreach ((array)($x['ek_detay'] ?? array()) as $e) $v[] = ($o['ek'][$e['k'] ?? ''] ?? ($e['ad'] ?? '')) . ' × ' . (int)$e['adet'] . ': ' . ((float)$e['tutar'] > 0 ? av_paraYaz(av_para((string)$e['tutar']), $pb) : $o['free']);
A,
'yeni' => <<<'A'
        // yol ücreti ve ekstra fiyatları sitede TL hesaplanır: misafir döviz seçtiyse TL kalemler yazılmaz, yalnız seçtiği para birimindeki tutar görünür
        if (($x['yol_tutar'] ?? null) !== null && $pb === 'TRY') $v[] = $o['tp'] . ': ' . av_paraYaz(av_para((string)$x['yol_tutar']), $pb);
        foreach ((array)($x['ek_detay'] ?? array()) as $e) $v[] = ($o['ek'][$e['k'] ?? ''] ?? ($e['ad'] ?? '')) . ' × ' . (int)$e['adet'] . ((float)$e['tutar'] > 0 ? ($pb === 'TRY' ? ': ' . av_paraYaz(av_para((string)$e['tutar']), $pb) : '') : ': ' . $o['free']);
A),
array('eski' => <<<'A'
      if ((int)($r['ayak_toplam'] ?? 1) > 1) foreach (av_tumu() as $x) { if ($x['ref'] === $r['ref'] && $x['token'] !== $r['token']) $kar[] = $x; }
A,
'yeni' => <<<'A'
      if ((int)($r['ayak_toplam'] ?? 1) > 1) foreach (av_tumu() as $x) { if ($x['ref'] === $r['ref'] && $x['token'] !== $r['token']) $kar[] = $x; }
      if ($pbr !== 'TRY') { $rt = (float)(($r['tahsil'] ?? '') !== '' ? $r['tahsil'] : 0); foreach ($kar as $x) $rt += (float)(($x['tahsil'] ?? '') !== '' ? $x['tahsil'] : 0); $re = 0.0; } // döviz: sitedeki TL toplam yerine misafirin para birimindeki tutarlar
A),
);
