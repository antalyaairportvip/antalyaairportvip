<?php
// yonetim.php (2026-12-29, no-show dugmesiyle birlikte): Hesaplar ve Suruculer raporundaki "Araçta tahsil edilen" toplamlarina No show isler girmez (muhasebede zaten girmiyordu). Baska hicbir sey DEGISMEZ.
return array(
array('eski' => <<<'KURAL'
  $grup = array(); $hepsi = array();
KURAL,
'yeni' => <<<'KURAL'
  $grup = array(); $hepsi = array(); $nsz = function ($l) { return array_values(array_filter($l, function ($x) { return ($x['odeme_durum'] ?? '') !== 'noshow'; })); }; // no-show: tahsil edilen yok
KURAL),
array('eski' => <<<'KURAL'
av_toplamlar($hepsi, 'tahsil', 'tahsil_pb', true)
KURAL,
'yeni' => <<<'KURAL'
av_toplamlar($nsz($hepsi), 'tahsil', 'tahsil_pb', true)
KURAL),
array('eski' => <<<'KURAL'
av_toplamlar($liste, 'tahsil', 'tahsil_pb', true)
KURAL,
'yeni' => <<<'KURAL'
av_toplamlar($nsz($liste), 'tahsil', 'tahsil_pb', true)
KURAL),
array('eski' => <<<'KURAL'
av_toplamlar($s['liste'], 'tahsil', 'tahsil_pb', true)
KURAL,
'yeni' => <<<'KURAL'
av_toplamlar(array_values(array_filter($s['liste'], function ($x) { return ($x['odeme_durum'] ?? '') !== 'noshow'; })), 'tahsil', 'tahsil_pb', true)
KURAL),
);
