<?php
// aav-ortak.php av_transferKaydet (form-saat 2026-12-23): 1. transfer havalimanına gidiyorsa ucus_saat = misafirin yazdığı uçuş kalkış saati (yoksa ''). Başka hiçbir şey DEĞİŞMEZ.
return array(
array('eski' => <<<'KURAL'
'ucus_saat' => '', 'ucus_no' => $B['flight'],
KURAL,
'yeni' => <<<'KURAL'
'ucus_saat' => (!$B['aH'] && $B['bH']) ? (string)($B['ftime'] ?? '') : '' /* form-saat: havalimanına giderken uçuş kalkış saati */, 'ucus_no' => $B['flight'],
KURAL),
);
