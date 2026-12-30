<?php
// surucu.php (2026-12-30): surucu odemeyi isaretleyince kayittaki odeme durumu da degisir; EFT / kartla odenen is "Aracta tahsil edilen" toplamina girmez.
return array(
array('eski' => <<<'KURAL'
      $r['surucu_odeme'] = $islem === 'odeme_alindi' ? 'alindi' : 'yok'; $r['surucu_odeme_zaman'] = date('c'); $r['guncelleme'] = date('c');
KURAL,
'yeni' => <<<'KURAL'
      if (($r['odeme_durum'] ?? '') !== 'noshow' && empty($r['ofis_odeme'])) { if ($islem === 'odeme_alindi') $r['odeme_durum'] = 'tamam'; elseif (($r['surucu_odeme'] ?? '') === 'alindi') $r['odeme_durum'] = 'bekliyor'; } // yönetimdeki "Ödeme durumu" da değişsin
      $r['surucu_odeme'] = $islem === 'odeme_alindi' ? 'alindi' : 'yok'; $r['surucu_odeme_zaman'] = date('c'); $r['guncelleme'] = date('c');
KURAL),
array('eski' => <<<'KURAL'
        $r['durum'] = 'tamam'; $r['tamam_zaman'] = date('c');
KURAL,
'yeni' => <<<'KURAL'
        $r['durum'] = 'tamam'; $r['tamam_zaman'] = date('c'); $r = av_kurSabit($r); // dövizli işte günün kuru kayda yazılır
KURAL),
array('eski' => <<<'KURAL'
function ($x) { return ($x['odeme_durum'] ?? '') !== 'noshow'; })); }; // no-show: tahsil edilen yok
KURAL,
'yeni' => <<<'KURAL'
function ($x) { return ($x['odeme_durum'] ?? '') !== 'noshow' && empty($x['ofis_odeme']); })); }; // no-show, EFT / kart: araçta tahsil edilen yok
KURAL),
);
