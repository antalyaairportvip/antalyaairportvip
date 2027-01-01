<?php
// yonetim.php (sahibin istegi 2027-01-01): "Donus ekle" dugmesi ve sayfasi (aav-donus.php) + surucunun "Arac hazir" isareti listede (aav-hazir.php).
// Tutarlar, muhasebe, Hesaplar, Excel, kaydetme ve "Gidis-donus ekle" DEGISMEZ. panel-takas'tan SONRA.
return array(
array('eski' => <<<'KURAL'
require_once __DIR__ . '/aav-cari.php'; // dış acentalar, EFT / kart ödemesi (panel-cari 2026-12-30)
KURAL,
'yeni' => <<<'KURAL'
require_once __DIR__ . '/aav-cari.php'; // dış acentalar, EFT / kart ödemesi (panel-cari 2026-12-30)
require_once __DIR__ . '/aav-hazir.php'; // sürücünün "Araç hazır" düğmesi (panel-donus 2027-01-01)
require_once __DIR__ . '/aav-donus.php'; // biten işe "Dönüş ekle" (panel-donus 2027-01-01)
KURAL),
array('eski' => <<<'KURAL'
  if ($islem === 'tur_gonderildi') { // misafire tur mesajı gönderildi: buton yeşile döner
KURAL,
'yeni' => <<<'KURAL'
  if ($islem === 'donus_ekle') adn_post(); // aynı misafirin dönüşü, yeni bir rezervasyon olarak (aav-donus.php)
  if ($islem === 'tur_gonderildi') { // misafire tur mesajı gönderildi: buton yeşile döner
KURAL),
array('eski' => <<<'KURAL'
    <div class="satir"><b>Sürücü linki</b> <?= ym_rozet($r['durum']) ?></div>
KURAL,
'yeni' => <<<'KURAL'
    <?php if (($dnE = adn_duzen($r)) !== ''): ?><div class="btns" style="margin:0 0 12px"><?= $dnE ?></div><?php endif; ?>
    <div class="satir"><b>Sürücü linki</b> <?= ym_rozet($r['durum']) ?><?= ahz_rozet($r) ?></div>
KURAL),
array('eski' => <<<'KURAL'
} elseif ($sayfa === 'takas') { // iş takası (aav-takas.php)
KURAL,
'yeni' => <<<'KURAL'
} elseif ($sayfa === 'donus') { // dönüş ekle (aav-donus.php)
  adn_sayfa($csrf);
} elseif ($sayfa === 'takas') { // iş takası (aav-takas.php)
KURAL),
array('eski' => <<<'KURAL'
  $zamanH = function ($r) {
    $o = '';
KURAL,
'yeni' => <<<'KURAL'
  $zamanH = function ($r) {
    $o = ahz_kucuk($r);
KURAL),
array('eski' => <<<'KURAL'
      <td data-v="<?= av_h($r['durum']) ?>"><?= ym_rozet($r['durum']) ?><?= $donusH($r) ?></td>
KURAL,
'yeni' => <<<'KURAL'
      <td data-v="<?= av_h($r['durum']) ?>"><?= ym_rozet($r['durum']) ?><?= ahz_rozet($r) ?><?= adn_liste($r, $donusH($r)) ?></td>
KURAL),
array('eski' => <<<'KURAL'
          <?= ym_rozet($r['durum']) ?><?= $donusH($r) ?></div>
KURAL,
'yeni' => <<<'KURAL'
          <?= ym_rozet($r['durum']) ?><?= ahz_rozet($r) ?><?= adn_liste($r, $donusH($r)) ?></div>
KURAL),
array('eski' => <<<'KURAL'
in_array($sayfa, array('liste', 'duzenle', 'yeni'), true)
KURAL,
'yeni' => <<<'KURAL'
in_array($sayfa, array('liste', 'duzenle', 'yeni', 'donus'), true)
KURAL),
array('eski' => <<<'KURAL'
bekle=/[?&]a=(duzenle|yeni|ayar|suruculer|analiz|takas)/
KURAL,
'yeni' => <<<'KURAL'
bekle=/[?&]a=(duzenle|yeni|ayar|suruculer|analiz|takas|donus)/
KURAL),
);
