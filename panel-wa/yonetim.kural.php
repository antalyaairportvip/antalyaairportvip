<?php
// Yonetim paneli, transfer ekleme / duzenleme ekrani (sahibin istekleri 2026-12-29) – yonetim.php icin dogrulamali degisiklik (panel-partner/degistir.php ile uygulanir):
//  1) "Musteri telefonu" kutusuna telefon yerine WhatsApp kullanici adi da yazilabilir ("@ad", "ad" ya da "wa.me/ad"). Kayitta AYRI alanda durur (wa_ad), "tel" bos kalir:
//     telefonu okuyan diger dosyalar (surucu, VIP, partner, muhasebe, Excel) kullanici adini numara sanmaz. Onay / Tur / Teyit / Donus sor dugmeleri wa.me/<ad> adresini acar.
//     Telefon yazildiginda her sey ESKISI GIBI (kayit ve mesaj ayni). Kullanici adi kurali Meta belgesinden: 3-35 karakter, a-z 0-9 nokta alt cizgi, en az bir harf,
//     basta/sonda nokta yok, iki nokta yan yana yok, www. ile baslamaz, .com gibi bitmez.
//  2) Nereden / Nereye kutulari ana sayfadaki form gibi arar (harita.php?islem=ara + /assets/komsu-otel.js, ayni yazilis: "Otel (Mahalle, Ilce)").
//     Listeden secilmezse YAZILAN AYNEN kaydedilir. Form, app.js, harita.php, fiyat, muhasebe DEGISMEZ.
return array(
  array('eski' => <<<'SON'
function ym_waMetin($r, $tur) { // misafirin rezervasyonda seçtiği dilde WhatsApp metni: teyit | donus
  $tel = av_telWa($r['tel'] ?? ''); if ($tel === '') return '';
SON
  , 'yeni' => <<<'SON'
function ym_waAd($s) { // panel-wa 2026-12-29: WhatsApp kullanıcı adı ("@ad", "ad", "wa.me/ad") → "ad"; kullanıcı adı değilse ''
  $s = trim((string)preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2060}-\x{2069}\x{FEFF}]+/u', '', (string)$s)); // WhatsApp'tan kopyalarken gelen görünmez işaretler
  $s = preg_replace('~^(?:https?://)?wa\.me/([^/?#]+).*$~i', '$1', $s);
  $s = strtolower($s !== '' && $s[0] === '@' ? substr($s, 1) : $s);
  return preg_match('/^(?=[^a-z]*[a-z])[a-z0-9_][a-z0-9_.]{1,33}[a-z0-9_]$/D', $s) && strpos($s, '..') === false && strpos($s, 'www.') !== 0 && !preg_match('/\.(?:com|net|org)$/', $s) ? $s : '';
}
function ym_iletisim($r) { // "Müşteri telefonu" kutusunda görünen: telefon ya da @kullanıcı adı (_tel: kaydedilemeyen yazı, yalnız hata sonrası formda)
  if (isset($r['_tel'])) return (string)$r['_tel'];
  return ($r['tel'] ?? '') !== '' ? (string)$r['tel'] : (($r['wa_ad'] ?? '') !== '' ? '@' . $r['wa_ad'] : '');
}
function ym_waMetin($r, $tur) { // misafirin rezervasyonda seçtiği dilde WhatsApp metni: teyit | donus
  $tel = av_telWa($r['tel'] ?? ''); if ($tel === '') $tel = ym_waAd($r['wa_ad'] ?? ''); if ($tel === '') return '';
SON
  ),
  array('eski' => <<<'SON'
    $tel = ym_in('tel', 24); $r['tel'] = ($tel === '' || av_telOk($tel)) ? $tel : '';
SON
  , 'yeni' => <<<'SON'
    $wh = ym_in('tel', 120); $wa = ym_waAd($wh); unset($r['wa_ad']); // panel-wa 2026-12-29: telefon yerine WhatsApp kullanıcı adı da olur
    $tel = $wa !== '' ? '' : ym_in('tel', 24); $r['tel'] = ($tel === '' || av_telOk($tel)) ? $tel : '';
    if ($wa !== '') $r['wa_ad'] = $wa;
    elseif ($r['tel'] === '' && preg_match('/[@\p{L}]/u', $wh)) { $r['_tel'] = $wh; $hata[] = 'WhatsApp kullanıcı adı geçersiz. Sohbette görünen isim değil, @ ile başlayan kullanıcı adı yazılmalı: boşluksuz, yalnız İngilizce harf, rakam, nokta ve alt çizgi (ör. @anna.schmidt).'; }
SON
  ),
  array('eski' => <<<'SON'
<?= ym_fld('nereden', 'Nereden', $r['nereden'] ?? '', 'text', 'required maxlength="160"') ?><?= ym_fld('nereye', 'Nereye', $r['nereye'] ?? '', 'text', 'required maxlength="160"') ?></div>
SON
  , 'yeni' => <<<'SON'
<?= ym_fld('nereden', 'Nereden', $r['nereden'] ?? '', 'text', 'required maxlength="160" autocomplete="off" autocorrect="off" spellcheck="false" data-yer="1"') ?><?= ym_fld('nereye', 'Nereye', $r['nereye'] ?? '', 'text', 'required maxlength="160" autocomplete="off" autocorrect="off" spellcheck="false" data-yer="1"') ?></div>
SON
  ),
  array('eski' => <<<'SON'
<?= ym_fld('tel', 'Müşteri telefonu', $r['tel'] ?? '', 'tel', 'maxlength="24"') ?><?= ym_fld('eposta', 'Müşteri e-postası', $r['eposta'] ?? '', 'email', 'maxlength="120"') ?></div>
SON
  , 'yeni' => <<<'SON'
<?= ym_fld('tel', 'Müşteri telefonu ya da WhatsApp kullanıcı adı', ym_iletisim($r), 'text', 'maxlength="120" autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false" placeholder="+49 170 1234567 ya da @anna.schmidt"') ?><?= ym_fld('eposta', 'Müşteri e-postası', $r['eposta'] ?? '', 'email', 'maxlength="120"') ?></div>
    <p class="ipucu">Numarası görünmeyen misafir için WhatsApp kullanıcı adını yazın (@ ile başlar; sohbette görünen isim değildir). Onay, Tur ve Teyit düğmeleri o misafirin sohbetini açar. Mesaj kutusu boş gelirse basılı tutup “Yapıştır” deyin; mesaj kopyalanmış olur.</p>
SON
  ),
  array('eski' => <<<'SON'
.iki{display:grid;grid-template-columns:1fr 1fr;gap:0 10px}.uc{
SON
  , 'yeni' => <<<'SON'
.yrk{position:relative;min-width:0}.yrl{position:absolute;z-index:20;left:0;right:0;top:calc(100% - 8px);margin:0;padding:4px;list-style:none;background:#fff;border:1px solid #b7a3de;border-radius:9px;box-shadow:0 8px 22px rgba(31,21,54,.18);max-height:320px;overflow:auto}
.yrl li{padding:9px 10px;border-radius:7px;cursor:pointer}.yrl li small{display:block;color:#5a4c79;font-size:13px}.yrl li[aria-selected=true],.yrl li[role=option]:hover{background:#ece6f7}.yrl li.yok{color:#5a4c79;font-size:14px;cursor:default}
.iki{display:grid;grid-template-columns:1fr 1fr;gap:0 10px}.uc{
SON
  ),
  array('eski' => <<<'SON'
  document.querySelectorAll('[data-kopya]').forEach(function(b){b.addEventListener('click',function(){
SON
  , 'yeni' => <<<'SON'
  /* panel-wa 2026-12-29: kullanıcı adıyla açılan WhatsApp sohbetinde mesaj hazır gelmezse yapıştırılabilsin diye metin panoya da kopyalanır (telefon numarasında kopyalanmaz) */
  document.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('a[href^="https://wa.me/"]');if(!a)return;
    try{var u=new URL(a.href),t=u.searchParams.get('text');if(t&&/[a-z]/i.test(u.pathname)&&navigator.clipboard)navigator.clipboard.writeText(t).catch(function(){})}catch(x){}});
  /* panel-wa 2026-12-29: Nereden / Nereye ana sayfadaki form gibi arar; listeden seçilmezse yazılan aynen kalır */
  (function(){
    var kutu=document.querySelectorAll('input[data-yer]');if(!kutu.length)return;
    var AYT={ad:'Antalya Havalimanı (AYT)',lab:'Antalya Havalimanı (AYT)',alt:'AYT'},no=(document.currentScript||{}).nonce||'',KO=null,koY=0;
    var YER={'Köy':1,'Semt':1,'Mahalle':1,'Mahalle / semt':1,'İlçe merkezi / kasaba':1,'Şehir':1,'Mevki':1,'Eklenen yer':1};
    function sade(s){return String(s).replace(/[İIı]/g,'i').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-z0-9]+/g,' ').trim()}
    function kel(q){return sade(q).split(' ').filter(function(x){return x&&!/^(otel|oteli|hotel|hotels|resort|the|ve|and|de|da)$/.test(x)})}
    function var_(d,x){return d.some(function(y){return y.indexOf(x)===0})}
    function hepsi(lab,w){var d=sade(lab).split(' ');return w.every(function(x){return var_(d,x)})}
    function koYukle(cb){if(KO||koY)return;koY=1;var s=document.createElement('script');s.nonce=no;s.src='/assets/komsu-otel.js?h='+Math.floor(Date.now()/6048e5);
      s.onload=function(){KO=(window.TR_KO||[]).map(function(x){var b=x[1],y=(b===2?'Göcek':(x[2]?x[2]+', ':'')+(b===1?'Ölüdeniz':'Fethiye'))+' / Muğla';
        return{ad:x[0],lab:x[0]+' ('+y+')',alt:'Otel · '+y,w:sade(x[0]+' '+(x[5]||'')).split(' '),p:sade(y).split(' ')}});cb()};s.onerror=function(){koY=0};document.head.appendChild(s)}
    function koAra(q){var w=kel(q);if(!KO||w.join('').length<3)return[];
      var tam=KO.filter(function(o){return w.every(function(x){return var_(o.w,x)||var_(o.p,x)})}),ad=tam.filter(function(o){return w.some(function(x){return var_(o.w,x)})});
      return(ad.length?ad:tam).slice(0,6)}
    function cevir(a,q){var o=[],ayt=/^(ayt|hava|airp)|havaliman|hava liman|airport/.test(sade(q))&&hepsi('Antalya Havalimanı AYT hava limanı airport',kel(q));
      a.forEach(function(x){if(x.tur==='Havalimanı'&&/antalya/i.test(x.ad)){ayt=true;return}
        var y=[];if(x.mahalle&&x.mahalle!==x.ad)y.push(x.mahalle);if(x.ilce&&x.ilce!==x.ad&&x.ilce!==x.mahalle)y.push(x.ilce);y=y.join(', ');
        o[x.tur==='Havalimanı'?'unshift':'push']({ad:x.ad,lab:x.ad+(y?' ('+y+')':''),alt:(YER[x.tur]||!x.tur?'':x.tur+' · ')+(y?y+' / ':'')+'Antalya'})});
      var k=koAra(q),w=kel(q),on=k.length&&!o.some(function(h){return hepsi(h.lab,w)}),g={};
      return(ayt?[AYT]:[]).concat(on?k.concat(o):o.concat(k)).filter(function(h){var i=h.lab+'|'+h.alt;if(g[i])return false;return g[i]=1}).slice(0,10)}
    kutu.forEach(function(inp,no_){
      var lb=inp.closest('label'),kap=document.createElement('div'),ul=document.createElement('ul'),son=[],act=-1,sira=0,tm=null,ctl=null,ham=null,hamQ=null;
      kap.className='yrk';lb.parentNode.insertBefore(kap,lb);kap.appendChild(lb);kap.appendChild(ul);ul.className='yrl';ul.id='yrl'+no_;ul.hidden=true;ul.setAttribute('role','listbox');
      inp.setAttribute('role','combobox');inp.setAttribute('aria-autocomplete','list');inp.setAttribute('aria-expanded','false');inp.setAttribute('aria-controls',ul.id);
      function gizle(){ul.hidden=true;act=-1;inp.setAttribute('aria-expanded','false');inp.removeAttribute('aria-activedescendant')}
      function goster(l,yok){son=l;act=-1;ul.textContent='';if(document.activeElement!==inp||(!l.length&&!yok)){gizle();return}
        l.forEach(function(h,i){var li=document.createElement('li'),sm=document.createElement('small');li.id=ul.id+'_'+i;li.setAttribute('role','option');li.setAttribute('aria-selected','false');li.textContent=h.ad;sm.textContent=h.alt;li.appendChild(sm);
          li.addEventListener('click',function(){sec(h)});ul.appendChild(li)});
        if(yok){var y=document.createElement('li');y.className='yok';y.textContent=l.length?'Tam eşleşme yok. Aşağıdan seçmezseniz yazdığınız gibi kaydedilir.':'Listede yok; yazdığınız gibi kaydedilir.';ul.insertBefore(y,ul.firstChild)}
        ul.hidden=false;ul.scrollTop=0;inp.setAttribute('aria-expanded','true')}
      function sec(h){sira++;clearTimeout(tm);inp.value=h.lab.slice(0,160);gizle();inp.blur()}
      function ciz(){if(ham!==null&&hamQ===inp.value.trim()){var l=cevir(ham,hamQ),w=kel(hamQ);goster(l,!l.some(function(h){return h===AYT||hepsi(h.lab,w)}))}}
      function ara(q){if(ctl)try{ctl.abort()}catch(x){}ctl=window.AbortController?new AbortController():null;var ben=++sira;
        fetch('harita.php?islem=ara&q='+encodeURIComponent(q),{credentials:'omit',signal:ctl?ctl.signal:undefined}).then(function(r){if(!r.ok)throw 0;return r.json()})
          .then(function(j){if(!j||!j.ok||!Array.isArray(j.s))throw 0;if(ben!==sira)return;ham=j.s;hamQ=q;ciz()}).catch(function(){if(ben===sira)gizle()})}
      inp.addEventListener('input',function(){clearTimeout(tm);sira++;var q=inp.value.trim();
        if(q.length<2){ham=null;goster(q?[]:[AYT]);return}tm=setTimeout(function(){ara(q)},220)});
      inp.addEventListener('focus',function(){koYukle(ciz);if(inp.value===AYT.ad)setTimeout(function(){if(document.activeElement===inp&&inp.value===AYT.ad)inp.select()},0);else if(!inp.value.trim())goster([AYT])});
      inp.addEventListener('keydown',function(e){
        if((e.key==='ArrowDown'||e.key==='ArrowUp')&&!ul.hidden&&son.length){e.preventDefault();act=e.key==='ArrowDown'?(act+1)%son.length:(act<=0?son.length:act)-1;
          var li=ul.querySelectorAll('[role=option]');[].forEach.call(li,function(x,i){x.setAttribute('aria-selected',i===act?'true':'false')});inp.setAttribute('aria-activedescendant',li[act].id);li[act].scrollIntoView({block:'nearest'})}
        else if(e.key==='Enter'&&!ul.hidden){e.preventDefault();if(act>=0)sec(son[act]);else gizle()}
        else if(e.key==='Escape')gizle()});
      inp.addEventListener('blur',function(){sira++;clearTimeout(tm);setTimeout(function(){if(document.activeElement!==inp)gizle()},180)});
      ul.addEventListener('mousedown',function(e){e.preventDefault()})})})();
  document.querySelectorAll('[data-kopya]').forEach(function(b){b.addEventListener('click',function(){
SON
  ),
);
