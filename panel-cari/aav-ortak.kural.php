<?php
// aav-ortak.php (2026-12-30): gidis-donuste 1. yonun parasi EFT / kartla geldiyse 2. yonun surucusune "ikisini birden al" denmez, 1. yon kirmizi "odeme yok" gorunmez.
// Asil islev (av_tahsilGoster_asil) DEGISMEZ; isaretli is yoksa sonuc aynen gecer.
// av_kurSabit / av_kurIs: tutar ile hakedis farkli para birimindeyse is tamamlandigi gunun kuru kayda yazilir (kur_sabit), hesap sonradan oynamaz.
return array(
array('eski' => <<<'KURAL'
function av_tahsilGoster(
KURAL,
'yeni' => <<<'KURAL'
function av_tahsilGoster($r, ...$ac) { // panel-cari 2026-12-30: parası EFT / kartla gelen (ofis_odeme) yön sürücüye yeniden toplatılmaz
  $g = av_tahsilGoster_asil($r, ...$ac); if (!is_array($g) || (empty($g['kirmizi']) && empty($g['toplam']))) return $g;
  if (!empty($g['kirmizi']) && !empty($r['ofis_odeme'])) $g['kirmizi'] = false;
  if (!empty($g['toplam'])) foreach (av_tumu() as $x) if (is_array($x) && !empty($x['ofis_odeme']) && ($x['ref'] ?? '') === ($r['ref'] ?? '-') && ($x['token'] ?? '') !== ($r['token'] ?? '') && (int)($x['ayak'] ?? 1) < (int)($r['ayak'] ?? 1)) return array_merge($g, array('tutar' => (string)($r['tahsil'] ?? ''), 'pb' => (string)($r['tahsil_pb'] ?? ($g['pb'] ?? 'TRY')), 'toplam' => false, 'onceki' => ''));
  return $g;
}
function av_kurSabit($r) { // iş tamamlanınca, tutar ile hakediş farklı para birimindeyse o günün kuru kayda yazılır; iş yeniden açılırsa silinir
  if (($r['durum'] ?? '') !== 'tamam') { unset($r['kur_sabit']); return $r; }
  if (!empty($r['kur_sabit']) || !empty($r['partner'])) return $r;
  $p = array(); foreach (array('tahsil', 'hakedis', 'veren_hak') as $a) if (trim((string)($r[$a] ?? '')) !== '') $p[(string)($r[$a . '_pb'] ?? AV_PB_VARSAYILAN)] = 1;
  if (count($p) < 2) return $r;
  $K = av_kurlar(); if (!is_array($K)) return $r;
  $s = array('tarih' => (string)($K['tarih'] ?? '')); foreach (array('EUR', 'USD', 'GBP') as $pb) if (!empty($K[$pb])) $s[$pb] = (float)$K[$pb];
  foreach ($p as $pb => $_) if ($pb !== 'TRY' && empty($s[$pb])) return $r;
  $r['kur_sabit'] = $s; return $r;
}
function av_kurIs($r) { return !empty($r['kur_sabit']) && is_array($r['kur_sabit']) ? $r['kur_sabit'] + array('TRY' => 1.0, 'tarih' => '') : av_kurlar(); } // işin kuru: sabitlendiyse o, yoksa bugünkü
function av_tahsilGoster_asil(
KURAL),
);
