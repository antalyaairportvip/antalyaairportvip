<?php
// sofor.php (sahibin istegi 2027-01-01): surucu linkinde "Misafir alindi"nin ustunde "Arac hazir" dugmesi (aav-hazir.php). Yalniz hazir_zaman + hazir_kim yazilir.
// "Misafir alindi", "No-show", "Misafir birakildi", odeme dugmeleri, IBAN notu ve tutarlar DEGISMEZ. panel-takas'tan SONRA.
return array(
array('eski' => <<<'KURAL'
require __DIR__ . '/aav-ortak.php';
KURAL,
'yeni' => <<<'KURAL'
require __DIR__ . '/aav-ortak.php';
require_once __DIR__ . '/aav-hazir.php'; // "Araç hazır" düğmesi (panel-donus 2027-01-01)
KURAL),
array('eski' => <<<'KURAL'
  if ($is === 'noshow' && !in_array($r['durum'] ?? '', array('alindi', 'tamam', 'iptal'), true)) { // misafir gelmedi: iş kapanır, tutar muhasebede sayılmaz
KURAL,
'yeni' => <<<'KURAL'
  if ($is === 'hazir' && ahz_olur($r)) av_kaydet(ahz_isle($r, 'link')); // araç misafirin alınacağı yerde; durum ve ödeme değişmez
  if ($is === 'noshow' && !in_array($r['durum'] ?? '', array('alindi', 'tamam', 'iptal'), true)) { // misafir gelmedi: iş kapanır, tutar muhasebede sayılmaz
KURAL),
array('eski' => <<<'KURAL'
    <?php else: ?>
    <div class="btns2">
KURAL,
'yeni' => <<<'KURAL'
    <?php else: ?>
    <?= ahz_kutu($r, '<form method="post" action="sofor.php?k=' . av_h($k) . '" id="fhz" style="margin:0 0 12px"><input type="hidden" name="islem" value="hazir">') ?>
    <div class="btns2">
KURAL),
array('eski' => <<<'KURAL'
document.getElementById("yz").addEventListener("click",
KURAL,
'yeni' => <<<'KURAL'
var fh=document.getElementById("fhz");if(fh)fh.addEventListener("submit",function(e){if(!confirm("<?= AHZ_SORU ?>"))e.preventDefault()});document.getElementById("yz").addEventListener("click",
KURAL),
);
