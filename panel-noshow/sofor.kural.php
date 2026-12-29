<?php
// sofor.php (sahibin istegi 2026-12-29): surucu linkinde once "Misafir alındı" + "No-show". "Misafir alındı"ya basilinca eski duzen: No-show'un yerine "Misafir bırakıldı", altinda "Ödeme alındı / Ödeme yok".
// No-show: is kapanir (durum tamam), odeme durumu panelde zaten var olan "No show" olur -> tutar muhasebede sayilmaz. surucu_odeme "yok" YAZILMAZ (yoksa 1. yonun tutari 2. yonun surucusune eklenir).
// Acenta isinde ayni "Misafir gelmedi" isareti konur (partner.noshow). Baska hicbir sey DEGISMEZ.
return array(
array('eski' => <<<'KURAL'
    if ($is === 'alindi') { $r['durum'] = 'alindi'; $r['alindi_zaman'] = date('c'); }
KURAL,
'yeni' => <<<'KURAL'
    if ($is === 'alindi') { $r['durum'] = 'alindi'; $r['alindi_zaman'] = date('c'); if (($r['odeme_durum'] ?? '') === 'noshow') { $r['odeme_durum'] = 'bekliyor'; unset($r['noshow_zaman'], $r['partner']['noshow']); } } // yönetim işi yeniden açtıysa eski no-show silinir
KURAL),
array('eski' => <<<'KURAL'
  if (($is === 'odeme_alindi' || $is === 'odeme_yok') && !in_array($r['durum'] ?? '', array('tamam', 'iptal'), true)) {
KURAL,
'yeni' => <<<'KURAL'
  if ($is === 'noshow' && !in_array($r['durum'] ?? '', array('alindi', 'tamam', 'iptal'), true)) { // misafir gelmedi: iş kapanır, tutar muhasebede sayılmaz
    $r['durum'] = 'tamam'; $r['odeme_durum'] = 'noshow'; $r['noshow_zaman'] = date('c'); $r['surucu_odeme'] = '';
    if (!empty($r['partner']['acenta'])) $r['partner']['noshow'] = true;
    $r['guncelleme'] = date('c'); $r['islem_kaynak'] = 'link';
    av_kaydet($r);
  }
  if (($is === 'odeme_alindi' || $is === 'odeme_yok') && !in_array($r['durum'] ?? '', array('tamam', 'iptal'), true)) {
KURAL),
array('eski' => <<<'KURAL'
  $odemeYok = ($r['surucu_odeme'] ?? '') === 'yok';
KURAL,
'yeni' => <<<'KURAL'
  $odemeYok = ($r['surucu_odeme'] ?? '') === 'yok' || ($r['odeme_durum'] ?? '') === 'noshow'; // no-show: gönderilecek tutar yok
KURAL),
array('eski' => <<<'KURAL'
.b1{background:#1f7a3a!important}
KURAL,
'yeni' => <<<'KURAL'
.b1{background:#1f7a3a!important}.b3{background:#c0141c!important}
KURAL),
array('eski' => <<<'KURAL'
  <?php if (!$iptal && !$yon): $dr = $r['durum'] ?? ''; ?>
KURAL,
'yeni' => <<<'KURAL'
  <?php if (!$iptal && !$yon): $dr = $r['durum'] ?? ''; $ns = $dr === 'tamam' && ($r['odeme_durum'] ?? '') === 'noshow'; ?>
KURAL),
array('eski' => <<<'KURAL'
    <?php if ($dr === 'tamam'): ?><div class="birak">Misafir bırakıldı
KURAL,
'yeni' => <<<'KURAL'
    <?php if ($ns): ?><div class="birak">✖ No-show (misafir gelmedi)<?= !empty($r['noshow_zaman']) ? ' – ' . av_h(date('H:i', strtotime($r['noshow_zaman']))) : '' ?></div><div class="gri">Yanlışlıkla işaretlediyseniz operasyonu arayın.</div>
    <?php elseif ($dr === 'tamam'): ?><div class="birak">Misafir bırakıldı
KURAL),
array('eski' => <<<'KURAL'
      <form method="post" action="sofor.php?k=<?= av_h($k) ?>" id="fbir">
KURAL,
'yeni' => <<<'KURAL'
      <?php if ($dr !== 'alindi'): ?><form method="post" action="sofor.php?k=<?= av_h($k) ?>" id="fns"><input type="hidden" name="islem" value="noshow"><button class="b3" type="submit">No-show</button></form>
      <?php else: ?><form method="post" action="sofor.php?k=<?= av_h($k) ?>" id="fbir">
KURAL),
array('eski' => <<<'KURAL'
“Ödeme alındı” ya da “Ödeme yok” seçin.</div><?php endif; ?>
KURAL,
'yeni' => <<<'KURAL'
“Ödeme alındı” ya da “Ödeme yok” seçin.</div><?php endif; endif; ?>
KURAL),
array('eski' => <<<'KURAL'
    <?php if ($dr === 'tamam'): ?><div class="odm"><span class="alindi">
KURAL,
'yeni' => <<<'KURAL'
    <?php if ($ns || ($dr !== 'alindi' && $dr !== 'tamam')): // no-show'da ve misafir alınmadan önce ödeme düğmesi yok ?>
    <?php elseif ($dr === 'tamam'): ?><div class="odm"><span class="alindi">
KURAL),
array('eski' => <<<'KURAL'
if(!confirm("Misafir bırakıldı ve transfer tamamlandı olarak işaretlensin mi?"))e.preventDefault()});
KURAL,
'yeni' => <<<'KURAL'
if(!confirm("Misafir bırakıldı ve transfer tamamlandı olarak işaretlensin mi?"))e.preventDefault()});var fn=document.getElementById("fns");if(fn)fn.addEventListener("submit",function(e){if(!confirm("Misafir gelmedi (no-show) olarak işaretlensin mi? Transfer kapanır, geri alınamaz."))e.preventDefault()});
KURAL),
);
