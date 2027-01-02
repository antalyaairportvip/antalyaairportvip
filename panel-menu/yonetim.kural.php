<?php
// yonetim.php (sahibin istegi 2027-01-02): Muhasebe'den yonetim paneline donulemiyordu (menude yalniz Muhasebe + Cikis vardi). Artik her bolumde ayni tam menu;
// asagi inince sol altta "‹ Transferler" dugmesi (liste ve transfer formu disinda). Yalniz baglantilar; kayitlar, hesaplar, muhasebe.php adresi ve giris DEGISMEZ.
return array(
array('eski' => <<<'KURAL'
  <?php if ($MUH): ?>
  <div class="bar"><span class="m">Antalya Airport VIP · Muhasebe</span>
    <nav><a href="yonetim.php?a=muhasebe" class="on">Muhasebe</a>
      <form method="post" action="yonetim.php"><input type="hidden" name="c" value="<?= av_h($csrf) ?>"><input type="hidden" name="islem" value="cikis"><button type="submit">Çıkış</button></form></nav></div>
  <?php else: ?>
  <div class="bar"><span class="m">Antalya Airport VIP · Yönetim</span>
KURAL,
'yeni' => <<<'KURAL'
  <div class="bar"><span class="m">Antalya Airport VIP · <?= $MUH ? 'Muhasebe' : 'Yönetim' ?></span>
KURAL),
array('eski' => <<<'KURAL'
    </nav></div>
  <?php endif; ?>
  <?php endif; ?>
KURAL,
'yeni' => <<<'KURAL'
    </nav></div>
  <?php if (!in_array($sayfa, array('liste', 'duzenle', 'yeni', 'donus'), true)): ?><a href="yonetim.php" id="eve" class="eve" hidden>‹ Transferler</a><?php endif; ?>
  <?php endif; ?>
KURAL),
array('eski' => <<<'KURAL'
.bar nav a.on{background:#d4af37;border-color:#d4af37;color:#1a1100}
KURAL,
'yeni' => <<<'KURAL'
.bar nav a.on{background:#d4af37;border-color:#d4af37;color:#1a1100}
.eve{position:fixed;left:10px;bottom:calc(12px + env(safe-area-inset-bottom));z-index:30;background:#3b2a73;color:#fff;font:700 15px Arial,sans-serif;padding:12px 16px;border-radius:999px;text-decoration:none;box-shadow:0 2px 10px rgba(0,0,0,.35)}.eve[hidden]{display:none}@media print{.eve{display:none}}
KURAL),
array('eski' => <<<'KURAL'
  document.querySelectorAll('[data-kopya]').forEach(function(b){b.addEventListener('click',function(){
KURAL,
'yeni' => <<<'KURAL'
  (function(){var e=document.getElementById('eve'),n=document.querySelector('.bar');if(e&&n&&window.IntersectionObserver)new IntersectionObserver(function(x){e.hidden=x[x.length-1].isIntersecting}).observe(n)})(); // menü görünmez olunca "‹ Transferler"
  document.querySelectorAll('[data-kopya]').forEach(function(b){b.addEventListener('click',function(){
KURAL),
);
