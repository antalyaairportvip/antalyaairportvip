<?php
// Analiz dugmesi (sahibin istegi 2026-12-26) – yonetim.php icin dogrulamali degisiklikler (panel-partner/degistir.php ile uygulanir).
//  1) ust menude "Ayarlar"dan once "Analiz"   2) canli veri adresi (?a=analiz_veri, yalniz girisli yonetici)   3) ekran (?a=analiz)   4) 60 sn'lik liste yenileme bu ekranda kapali
// Baska satira dokunmaz: transfer, muhasebe, hesap, fiyat DEGISMEZ. Ekranin kendisi aav-analiz.php'de.
return array(
  array('eski' => <<<'A'
      <a href="yonetim.php?a=ayar"<?= $sayfa === 'ayar' ? ' class="on"' : '' ?>>Ayarlar</a>
A
  , 'yeni' => <<<'A'
      <a href="yonetim.php?a=analiz"<?= $sayfa === 'analiz' ? ' class="on"' : '' ?>>Analiz</a>
      <a href="yonetim.php?a=ayar"<?= $sayfa === 'ayar' ? ' class="on"' : '' ?>>Ayarlar</a>
A
  ),
  array('eski' => <<<'A'
$genis = false;
ob_start();
A
  , 'yeni' => <<<'A'
if ($giris && !$MUH && $sayfa === 'analiz_veri') { require_once __DIR__ . '/aav-analiz.php'; session_write_close(); aan_json(); } // Analiz ekraninin canli verisi
$genis = false;
ob_start();
A
  ),
  array('eski' => <<<'A'
} elseif ($sayfa === 'muhasebe') {
A
  , 'yeni' => <<<'A'
} elseif ($sayfa === 'analiz') { // ziyaretci analizi (aav-analiz.php)
  $genis = true; require_once __DIR__ . '/aav-analiz.php'; aan_ekran($nonce);
} elseif ($sayfa === 'muhasebe') {
A
  ),
  array('eski' => <<<'A'
bekle=/[?&]a=(duzenle|yeni|ayar|suruculer)/
A
  , 'yeni' => <<<'A'
bekle=/[?&]a=(duzenle|yeni|ayar|suruculer|analiz)/
A
  ),
);
