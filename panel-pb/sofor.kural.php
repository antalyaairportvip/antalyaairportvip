<?php
// sofor.php: "Misafir bırakıldı" sonrasında "Ödeme alındı" / "Ödeme yok" kapanır, değiştirilemez (sahibin istegi 2026-12-17)
return array(
array('eski' => <<<'A'
  if (($is === 'odeme_alindi' || $is === 'odeme_yok') && ($r['durum'] ?? '') !== 'iptal') {
A,
'yeni' => <<<'A'
  if (($is === 'odeme_alindi' || $is === 'odeme_yok') && !in_array($r['durum'] ?? '', array('tamam', 'iptal'), true)) { // misafir bırakıldıktan sonra ödeme durumu değiştirilemez
A),
array('eski' => <<<'A'
    <div class="odm">
      <form method="post" action="sofor.php?k=<?= av_h($k) ?>"><input type="hidden" name="islem" value="odeme_alindi"><button type="submit" class="<?= $so === 'alindi' ? 'on1' : '' ?>"><?= $so === 'alindi' ? '✔ ' : '' ?>Ödeme alındı</button></form>
      <form method="post" action="sofor.php?k=<?= av_h($k) ?>"><input type="hidden" name="islem" value="odeme_yok"><button type="submit" class="<?= $so === 'yok' ? 'on2' : '' ?>"><?= $so === 'yok' ? '✖ ' : '' ?>Ödeme yok</button></form>
    </div>
A,
'yeni' => <<<'A'
    <?php if ($dr === 'tamam'): ?><div class="odm"><span class="alindi"><?= $so === 'alindi' ? '✔ Ödeme alındı' : ($so === 'yok' ? '✖ Ödeme yok' : 'Ödeme durumu seçilmedi') ?> <small>(misafir bırakıldı; değiştirilemez)</small></span></div>
    <?php else: ?><div class="odm">
      <form method="post" action="sofor.php?k=<?= av_h($k) ?>"><input type="hidden" name="islem" value="odeme_alindi"><button type="submit" class="<?= $so === 'alindi' ? 'on1' : '' ?>"><?= $so === 'alindi' ? '✔ ' : '' ?>Ödeme alındı</button></form>
      <form method="post" action="sofor.php?k=<?= av_h($k) ?>"><input type="hidden" name="islem" value="odeme_yok"><button type="submit" class="<?= $so === 'yok' ? 'on2' : '' ?>"><?= $so === 'yok' ? '✖ ' : '' ?>Ödeme yok</button></form>
    </div><?php endif; ?>
A),
);
