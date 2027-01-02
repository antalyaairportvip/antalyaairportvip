<?php
// yonetim.php (sahibin istegi 2027-01-02): "Onay"a basinca onay e-postasi da gider; yaninda "E-posta" dugmesi (aav-onay-posta.php).
// Tutarlar, muhasebe, Hesaplar, Excel ve kayit bicimi DEGISMEZ. panel-cari'den SONRA, vip-mesaj'dan ONCE.
return array(
array('eski' => <<<'KURAL'
require_once __DIR__ . '/aav-cari.php'; // dış acentalar, EFT / kart ödemesi (panel-cari 2026-12-30)
KURAL,
'yeni' => <<<'KURAL'
require_once __DIR__ . '/aav-cari.php'; // dış acentalar, EFT / kart ödemesi (panel-cari 2026-12-30)
require_once __DIR__ . '/aav-onay-posta.php'; // "Onay" e-postası (onay-posta 2027-01-02)
KURAL),
array('eski' => <<<'KURAL'
    $ep = ym_in('eposta', 120); $r['eposta'] = ($ep === '' || filter_var($ep, FILTER_VALIDATE_EMAIL)) ? $ep : '';
KURAL,
'yeni' => <<<'KURAL'
    $ep = ym_in('eposta', 120); $r['eposta'] = ($ep === '' || filter_var($ep, FILTER_VALIDATE_EMAIL)) ? $ep : '';
    if ($ep !== '' && $r['eposta'] === '') $hata[] = 'Müşteri e-postası geçersiz: “' . $ep . '”. Düzeltin ya da boş bırakın.'; // eskiden sessizce siliniyordu
KURAL),
array('eski' => <<<'KURAL'
  if ($islem === 'onaylandi') { // misafire onay mesajı gönderildi: kayıt yeşile döner
KURAL,
'yeni' => <<<'KURAL'
  if ($islem === 'onay_posta') aop_yanit(isset($_POST['k']) && is_string($_POST['k']) ? $_POST['k'] : '', true); // "E-posta" düğmesi
  if ($islem === 'onaylandi') { // misafire onay mesajı gönderildi: kayıt yeşile döner
KURAL),
array('eski' => <<<'KURAL'
av_iz('ONAY ' . $r['ref']); }
    http_response_code(204); exit;
KURAL,
'yeni' => <<<'KURAL'
av_iz('ONAY ' . $r['ref']); }
    aop_yanit($k, false); // kayıtlı e-postaya da gider
KURAL),
array('eski' => <<<'KURAL'
title="Misafir telefonu kayıtlı değil">Onay</span> ';
KURAL,
'yeni' => <<<'KURAL'
title="Misafir telefonu kayıtlı değil">Onay</span> ';
  if ($kisa) $o .= aop_btn($r); // tabloda Onay'ın yanında; kartta alt satırda
KURAL),
array('eski' => <<<'KURAL'
        <?= $hizliH($r) ?><div class="odk"><?= $odemeH($r) ?></div>
KURAL,
'yeni' => <<<'KURAL'
        <?= $hizliH($r) ?><div class="odk"><?= $odemeH($r) ?></div><?= aop_satir($r) ?>
KURAL),
array('eski' => <<<'KURAL'
ym_fld('eposta', 'Müşteri e-postası',
KURAL,
'yeni' => <<<'KURAL'
ym_fld('eposta', 'Müşteri e-postası (Onay’a basınca belge buraya da gider)',
KURAL),
array('eski' => <<<'KURAL'
'Misafir dili (WhatsApp mesajları bu dilde gider)'
KURAL,
'yeni' => <<<'KURAL'
'Misafir dili (WhatsApp mesajları ve e-posta bu dilde gider)'
KURAL),
array('eski' => <<<'KURAL'
.btn.onayb{background:#e8f0fe;color:#222;border:1px solid #9bb}
KURAL,
'yeni' => <<<'KURAL'
.btn.onayb{background:#e8f0fe;color:#222;border:1px solid #9bb}.btn.onayb.gitmedi{background:#c0392b;border-color:#c0392b;color:#fff}
KURAL),
array('eski' => <<<'KURAL'
  document.querySelectorAll('[data-onayk]').forEach(function(a){a.addEventListener('click',function(){
KURAL,
'yeni' => <<<'KURAL'
  /* Onay e-postası: cevap gelince "E-posta" düğmesi yeşil (gitti) ya da kırmızı (gitmedi) olur */
  function postaYaz(k,j,elle){var hata=!j||!j.d||j.d==='hata';document.querySelectorAll('[data-postak="'+k+'"]').forEach(function(b){b.disabled=false;
      if(j&&j.y){b.textContent=j.y;b.title=j.b;b.setAttribute('data-soru',j.o);b.classList.remove('onaylandi','gitmedi');if(j.s)b.classList.add(j.s)}
      else if(hata){b.textContent='✉ Gitmedi';b.classList.remove('onaylandi');b.classList.add('gitmedi')}
      else b.textContent=b.getAttribute('data-eski')||b.textContent});
    if(elle&&(!j||j.d!=='gitti'))alert(j&&j.m?j.m:'E-posta gönderilemedi. Sayfayı yenileyip tekrar deneyin.')}
  function postaBekle(k){document.querySelectorAll('[data-postak="'+k+'"]').forEach(function(b){b.setAttribute('data-eski',b.textContent);b.disabled=true;b.textContent='✉ Gönderiliyor…'})}
  function postaIste(islem,k,elle){var f=new FormData();f.append('c',m);f.append('islem',islem);f.append('k',k);postaBekle(k);
    fetch('yonetim.php',{method:'POST',body:f,credentials:'same-origin',keepalive:true}).then(function(r){return r.json()}).then(function(j){postaYaz(k,j,elle)},function(){postaYaz(k,null,elle)})}
  document.querySelectorAll('[data-postak]').forEach(function(b){b.addEventListener('click',function(){if(confirm(b.getAttribute('data-soru')))postaIste('onay_posta',b.getAttribute('data-postak'),true)})});
  document.querySelectorAll('[data-onayk]').forEach(function(a){a.addEventListener('click',function(){
KURAL),
array('eski' => <<<'KURAL'
    var f=new FormData();f.append('c',m);f.append('islem','onaylandi');f.append('k',a.getAttribute('data-onayk'));
    fetch('yonetim.php',{method:'POST',body:f,credentials:'same-origin',keepalive:true}).catch(function(){});
KURAL,
'yeni' => <<<'KURAL'
    postaIste('onaylandi',a.getAttribute('data-onayk'),false);
KURAL),
);
