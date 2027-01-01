<?php
// Is takasi (sahibin istegi 2027-01-01): ?a=takas sayfasi, menu, takas islerinde muhasebeye ve Excel'e yalniz BIZE gelen para girer; verilen isler Hesaplar'a girmez. Islevler aav-takas.php'de.
// Takas ayari yapilmamissa muhasebe, Hesaplar ve Excel ciktisi DEGISMEZ. panel-cari ve panel-google'dan SONRA.
return array(
array('eski' => <<<'KURAL'
require_once __DIR__ . '/aav-cari.php'; // dış acentalar, EFT / kart ödemesi (panel-cari 2026-12-30)
KURAL,
'yeni' => <<<'KURAL'
require_once __DIR__ . '/aav-takas.php'; // iş takası (panel-takas 2027-01-01)
require_once __DIR__ . '/aav-cari.php'; // dış acentalar, EFT / kart ödemesi (panel-cari 2026-12-30)
KURAL),
array('eski' => <<<'KURAL'
      av_temizlik();
KURAL,
'yeni' => <<<'KURAL'
      try { atk_esitle(); } catch (Throwable $e) {} // iş takası sayımı, eski kayıtlar silinmeden ÖNCE
      av_temizlik();
KURAL),
array('eski' => <<<'KURAL'
  if ($islem === 'acentakaydet' || $islem === 'acentasil') acr_post($islem); // kayıtlı dış acentalar
KURAL,
'yeni' => <<<'KURAL'
  if ($islem === 'acentakaydet' || $islem === 'acentasil') acr_post($islem); // kayıtlı dış acentalar
  if ($islem === 'takas_ayar' || $islem === 'takas_is') atk_post($islem); // iş takası
KURAL),
array('eski' => <<<'KURAL'
      if (ym_havuzIs($x)) continue; // havuz isi: Hesaplar'da yok, damgalanmaz
KURAL,
'yeni' => <<<'KURAL'
      if (ym_havuzIs($x)) continue; // havuz isi: Hesaplar'da yok, damgalanmaz
      if (atk_yapanOrtak($x)) continue; // takasla verilen iş: parası bizim değil
KURAL),
array('eski' => <<<'KURAL'
    if (!empty($x['partner'])) continue; // partner isi: muhasebe Excel'ine girmez (Partner Yonetim'de ayri)
KURAL,
'yeni' => <<<'KURAL'
    if (!empty($x['partner'])) continue; // partner isi: muhasebe Excel'ine girmez (Partner Yonetim'de ayri)
    if (atk_gizli($x)) continue; // takasla verilen iş, parası bize gelmedi (Excel)
KURAL),
array('eski' => <<<'KURAL'
    if (ym_havuzIs($x)) continue; // havuz isi (surucu partner): hesabi Partner Yonetim > Surucu Muhasebe'de
KURAL,
'yeni' => <<<'KURAL'
    if (ym_havuzIs($x)) continue; // havuz isi (surucu partner): hesabi Partner Yonetim > Surucu Muhasebe'de
    if (atk_yapanOrtak($x)) continue; // takasla verilen iş: Hesaplar'da yok
KURAL),
array('eski' => <<<'KURAL'
    if (!empty($x['partner'])) continue; // partner isi: hesabi Partner Yonetim'de ayri (bu muhasebeye girmez)
KURAL,
'yeni' => <<<'KURAL'
    if (!empty($x['partner'])) continue; // partner isi: hesabi Partner Yonetim'de ayri (bu muhasebeye girmez)
    if (atk_gizli($x)) continue; // takasla verilen iş, parası bize gelmedi: bu muhasebeye girmez
KURAL),
array('eski' => <<<'KURAL'
  <form class="kart" method="get" action="yonetim.php" style="display:flex;gap:10px;flex-wrap:wrap;align-items:end">
    <label class="f"><span>Başlangıç</span><input type="date" name="d1"
KURAL,
'yeni' => <<<'KURAL'
  <?= atk_muhNot() ?>
  <form class="kart" method="get" action="yonetim.php" style="display:flex;gap:10px;flex-wrap:wrap;align-items:end">
    <label class="f"><span>Başlangıç</span><input type="date" name="d1"
KURAL),
array('eski' => <<<'KURAL'
array_filter($s['liste'], function ($x) { return ($x['odeme_durum'] ?? '') !== 'noshow' && acr_ofis($x) === ''; })
KURAL,
'yeni' => <<<'KURAL'
array_filter($s['liste'], function ($x) { return ($x['odeme_durum'] ?? '') !== 'noshow' && acr_ofis($x) === '' && !atk_yapanOrtak($x); })
KURAL),
array('eski' => <<<'KURAL'
} elseif ($sayfa === 'acentalar') { // kayıtlı dış acentalar (aav-cari.php)
  acr_sayfa($csrf);
KURAL,
'yeni' => <<<'KURAL'
} elseif ($sayfa === 'acentalar') { // kayıtlı dış acentalar (aav-cari.php)
  acr_sayfa($csrf);
} elseif ($sayfa === 'takas') { // iş takası (aav-takas.php)
  atk_sayfa($csrf);
KURAL),
array('eski' => <<<'KURAL'
      <a href="yonetim.php?a=acentalar"<?= $sayfa === 'acentalar' ? ' class="on"' : '' ?>>Acentalar</a>
KURAL,
'yeni' => <<<'KURAL'
      <a href="yonetim.php?a=acentalar"<?= $sayfa === 'acentalar' ? ' class="on"' : '' ?>>Acentalar</a>
      <a href="yonetim.php?a=takas"<?= $sayfa === 'takas' ? ' class="on"' : '' ?>>İş Takası</a>
KURAL),
array('eski' => <<<'KURAL'
bekle=/[?&]a=(duzenle|yeni|ayar|suruculer|analiz)/
KURAL,
'yeni' => <<<'KURAL'
bekle=/[?&]a=(duzenle|yeni|ayar|suruculer|analiz|takas)/
KURAL),
array('eski' => <<<'KURAL'
  if ($d === 'yok' || $d === 'noshow') return array(0.0, $pb, '');
KURAL,
'yeni' => <<<'KURAL'
  $tk = $d === 'noshow' ? null : atk_tutar($r); if ($tk === false || ($tk && ($d !== 'alindi' || !atk_topluAldi($r))) || ($d === 'alindi' && atk_ayriOrtak($r))) return array($tk === false ? 0.0 : $t, $pb, ''); // iş takası: para ortakta kaldıysa 0; dönüşte toplu alıp bize verdiyse aşağıda ikisi birden
  if ($d === 'yok' || $d === 'noshow') return array(0.0, $pb, '');
KURAL),
array('eski' => <<<'KURAL'
    <h2>İşi bir dış acentaya mı verdik? <small>
KURAL,
'yeni' => <<<'KURAL'
    <?= function_exists('acr_formVerenUst') ? acr_formVerenUst($r) : '' ?>
    <h2>İşi bir dış acentaya mı verdik? <small>
KURAL),
array('eski' => <<<'KURAL'
bizim alacağımızı yazın ve aşağıdan acentayı seçin.
KURAL,
'yeni' => <<<'KURAL'
bizim alacağımızı yazın ve yukarıdan acentayı seçin.
KURAL),
array('eski' => <<<'KURAL'
  [].forEach.call(document.querySelectorAll('.acrsec'),function(q){q.addEventListener('change',function(){var o=q.options[q.selectedIndex],a=document.getElementById(q.getAttribute('data-ad')),t=document.getElementById(q.getAttribute('data-tel'));if(a)a.value=o.getAttribute('data-ad')||'';if(t)t.value=o.getAttribute('data-tel')||'';if(a)a.dispatchEvent(new Event('input',{bubbles:true}))})});
KURAL,
'yeni' => <<<'KURAL'
  // kayıtlı acenta listeden seçilir; ad / telefon kutuları yalnız "Listede yok" seçilince görünür (panel-takas 2027-01-01)
  [].forEach.call(document.querySelectorAll('.acrsec'),function(q){var a=document.getElementById(q.getAttribute('data-ad')),t=document.getElementById(q.getAttribute('data-tel')),k=a&&a.closest('.iki');
    // liste ne diyorsa kutular da o: geri tusundan sonra da gizli kutuda eski / bos ad kalmaz
    function gor(){if(!q.querySelector('option[value="elle"]'))return;var e=q.value==='elle',o=q.options[q.selectedIndex],d=o&&o.getAttribute('data-ad')||'',x=a?a.value:'';
      if(!e){if(a)a.value=d;if(t&&!d)t.value='';if(t&&d&&!x&&!t.value)t.value=o.getAttribute('data-tel')||''}
      if(a){a.required=e&&!bos;if(a.value!==x)a.dispatchEvent(new Event('input',{bubbles:true}))}if(k)k.style.display=e?'':'none'}
    var bos=q.value===''&&a&&!a.value&&t&&t.value;if(bos)q.value='elle'; // eski kayitta ad bos, yalniz telefon varsa o da durur
    q.addEventListener('change',function(){var o=q.options[q.selectedIndex];if(a)a.value=o.getAttribute('data-ad')||'';if(t)t.value=o.getAttribute('data-tel')||'';gor();if(a){a.dispatchEvent(new Event('input',{bubbles:true}));if(q.value==='elle')a.focus()}});
    gor();window.addEventListener('pageshow',gor)});
KURAL),
array('eski' => <<<'KURAL'
 1/2 ve 2/2).'); ym_git(
KURAL,
'yeni' => <<<'KURAL'
 1/2 ve 2/2).' . (function_exists('acr_adNot') ? acr_adNot() : '')); ym_git(
KURAL),
array('eski' => <<<'KURAL'
$_SESSION['taslak'] = $r; ym_flash(implode(' ', $hata), 'hata');
KURAL,
'yeni' => <<<'KURAL'
$_SESSION['taslak'] = $r; ym_flash(implode(' ', $hata) . (function_exists('acr_adNot') ? acr_adNot() : ''), 'hata');
KURAL),
array('eski' => <<<'KURAL'
      ym_flash($yeni ? 'Transfer eklendi.' : 'Kaydedildi.'); ym_git(
KURAL,
'yeni' => <<<'KURAL'
      ym_flash(($yeni ? 'Transfer eklendi.' : 'Kaydedildi.') . (function_exists('acr_adNot') ? acr_adNot() : '')); ym_git(
KURAL),
);
