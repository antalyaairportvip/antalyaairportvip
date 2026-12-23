<?php
// surucu.php (form-saat 2026-12-23): sürücü kartında uçuş saati (ucus_saat) varsa ayrı satır. Başka hiçbir şey DEĞİŞMEZ.
return array(
array('eski' => <<<'KURAL'
     . sp_satir('Uçuş no', av_ucusHtml($r['ucus_no'] ?? ''))

KURAL,
'yeni' => <<<'KURAL'
     . sp_satir('Uçuş no', av_ucusHtml($r['ucus_no'] ?? ''))
     . sp_satir('Uçuş saati', av_h($r['ucus_saat'] ?? '')) // form-saat: varsa uçuş kalkış saati ayrı satır

KURAL),
);
