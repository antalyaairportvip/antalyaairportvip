<?php
// sofor.php (2026-12-30): surucu odemeyi isaretleyince kayittaki odeme durumu da degisir (yonetim listesindeki kutu). Is tamamlaninca gunun kuru kayda yazilir (tutar ile hakedis farkli para birimindeyse) ve sayfa o kuru gosterir. Baska hicbir sey DEGISMEZ.
return array(
array('eski' => <<<'KURAL'
    $r['surucu_odeme'] = $is === 'odeme_alindi' ? 'alindi' : 'yok'; $r['surucu_odeme_zaman'] = date('c');
KURAL,
'yeni' => <<<'KURAL'
    if (($r['odeme_durum'] ?? '') !== 'noshow' && empty($r['ofis_odeme'])) { if ($is === 'odeme_alindi') $r['odeme_durum'] = 'tamam'; elseif (($r['surucu_odeme'] ?? '') === 'alindi') $r['odeme_durum'] = 'bekliyor'; } // yönetimdeki "Ödeme durumu" da değişsin
    $r['surucu_odeme'] = $is === 'odeme_alindi' ? 'alindi' : 'yok'; $r['surucu_odeme_zaman'] = date('c');
KURAL),
array('eski' => <<<'KURAL'
$r['alindi_zaman'] = date('c'); $r['durum'] = 'tamam'; $r['tamam_zaman'] = date('c'); }
KURAL,
'yeni' => <<<'KURAL'
$r['alindi_zaman'] = date('c'); $r['durum'] = 'tamam'; $r['tamam_zaman'] = date('c'); $r = av_kurSabit($r); } // dövizli işte günün kuru kayda yazılır
KURAL),
array('eski' => <<<'KURAL'
  $KUR = $pbler ? av_kurlar() : array(
KURAL,
'yeni' => <<<'KURAL'
  $KUR = $pbler ? av_kurIs($r) : array(
KURAL),
);
