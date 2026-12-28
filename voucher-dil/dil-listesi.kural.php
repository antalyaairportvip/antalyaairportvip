<?php
// rezervasyon.php: hangi ek dillerde belge verilecegini aav-voucher-dil.php belirler (Romence 2026-12-28; sonraki dillerde bu dosyaya bir daha dokunulmaz).
// rezervasyon.kural.php uygulanmis dosyada calisir. Fiyat, kayit, panel dili, TR/EN/DE/RU belgeler DEGISMEZ. Metni olmayan dilde misafir eskisi gibi Ingilizce belge alir.
return array(
array('eski' => <<<'A'
if (is_string($d['bdil'] ?? null) && in_array($d['bdil'], array('pl', 'nl', 'uk', 'ar', 'fr', 'cs'), true) && isset($TX[$d['bdil']])) $dil = $d['bdil']; // belge dili (uygulama)
A
, 'yeni' => <<<'A'
if (is_string($d['bdil'] ?? null) && is_array($TXEK) && isset($TXEK[$d['bdil']], $TX[$d['bdil']])) $dil = $d['bdil']; // belge dili (site ve uygulama): metni aav-voucher-dil.php'de olan diller
A
),
array('eski' => <<<'A'
$dilAd = array('pl' => 'Lehçe', 'nl' => 'Felemenkçe', 'uk' => 'Ukraynaca', 'ar' => 'Arapça', 'fr' => 'Fransızca', 'cs' => 'Çekçe'); $dilAd
A
, 'yeni' => <<<'A'
$dilAd = array('pl' => 'Lehçe', 'nl' => 'Felemenkçe', 'uk' => 'Ukraynaca', 'ar' => 'Arapça', 'fr' => 'Fransızca', 'cs' => 'Çekçe', 'ro' => 'Romence', 'lt' => 'Litvanca', 'sv' => 'İsveççe', 'hu' => 'Macarca', 'it' => 'İtalyanca', 'el' => 'Yunanca'); $dilAd
A
),
);
