<?php
// surucu.php (sahibin onayi 2026-12-26): misafir birakildiktan sonra odeme durumu surucu panelinden DEGISTIRILEMEZ (sofor.php ile ayni kural).
// Yanlis secildiyse yonetici Muhasebe'deki odeme etiketinden duzeltir. Baska satira dokunmaz.
return array(
  array('eski' => <<<'A'
    if ($r && sp_benim($r) && ($r['durum'] ?? '') !== 'iptal') {
A
  , 'yeni' => <<<'A'
    if ($r && sp_benim($r) && ($r['durum'] ?? '') === 'tamam') $_SESSION['flash'] = 'Misafir bırakıldıktan sonra ödeme durumu değiştirilemez. Yanlış seçildiyse yönetime haber verin.';
    elseif ($r && sp_benim($r) && ($r['durum'] ?? '') !== 'iptal') {
A
  ),
  array('eski' => <<<'A'
  if ($bitti) {
    $h .= '<div class="bitti">
A
  , 'yeni' => <<<'A'
  if ($bitti) $odmH = '<div class="bitti"' . ($so === 'alindi' ? '' : ' style="color:#c0392b"') . '>' . ($so === 'alindi' ? '✔ Ödeme alındı' : ($so === 'yok' ? '✖ Ödeme yok' : 'Ödeme durumu seçilmedi')) . ' <small>(misafir bırakıldı; değiştirilemez)</small></div>';
  if ($bitti) {
    $h .= '<div class="bitti">
A
  ),
);
