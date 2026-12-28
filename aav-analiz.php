<?php
// Yonetim paneli > Analiz ekrani (sahibin istegi 2026-12-26). yonetim.php girisli yoneticiye yukler; tek basina acilinca bos sayfa verir.
// aan_json(): canli liste + secilen donemin sayilari. aan_ekran(): sayfa. SALT OKUNUR; rezervasyon/muhasebe verisine dokunmaz. Kayit: sayac.php.
require_once __DIR__ . '/aav-sayac.php';
const AAN_RAKIP = 3; // son 30 gunde ayni hattan bu kadar AYRI reklam tiklamasi olursa (rezervasyon yoksa) isaretlenir

function aan_sayfa($s) { // adres -> okunur ad
  $s = rawurldecode($s); $dil = '';
  if (preg_match('#^/(en|de|ru|pl|nl|uk|ro|cs|fr|lt|sv|hu|it)(/|$)#', $s, $m)) { $dil = ' (' . strtoupper($m[1]) . ')'; $s = substr($s, 3); if ($s === '' || $s === false) $s = '/'; }
  $s = preg_replace('#(/index)?\.html$#', '', $s); $p = trim($s, '/');
  if ($p === '' || $p === 'index') return 'Ana sayfa' . $dil;
  $sabit = array('app' => 'Mobil uygulama', 'blog' => 'Blog', 'turlar' => 'Turlar', 'tours' => 'Turlar', 'touren' => 'Turlar', 'tury' => 'Turlar', 'surucu-partner' => 'Sürücü Partner', 'acenta-partner' => 'Acenta Partner', 'hakkimizda' => 'Hakkımızda', 'about-us' => 'Hakkımızda', 'ueber-uns' => 'Hakkımızda', 'o-nas' => 'Hakkımızda',
    'blog/oteller' => 'Oteller listesi', 'blog/hotels' => 'Oteller listesi', 'blog/oteli' => 'Oteller listesi');
  if (isset($sabit[$p])) return $sabit[$p] . $dil;
  $on = '';
  foreach (array('blog/oteller/' => 'Otel: ', 'blog/hotels/' => 'Otel: ', 'blog/oteli/' => 'Otel: ', 'blog/' => 'Blog: ', 'turlar/' => 'Tur: ', 'tours/' => 'Tur: ', 'touren/' => 'Tur: ', 'tury/' => 'Tur: ') as $k => $v) if (strpos($p, $k) === 0) { $on = $v; $p = substr($p, strlen($k)); break; }
  $q = preg_replace('/^(antalya-havalimani|antalya-airport|flughafen-antalya|aeroport-antalya|aeroport-antalii|transfer-aeroport-antalya|transfer-lotnisko-antalya|transfer-luchthaven-antalya|transfer-letiste-antalya|transfert-aeroport-antalya|transfer-aeroport-antaliya|pervezimas-antalijos-oro-uostas|transfer-antalya-flygplats|transzfer-antalya-repuloter|transfer-aeroporto-antalya)-(?=.)/', '', basename($p));
  $q = trim(str_replace(array('-', '_'), ' ', $q));
  return $on . (function_exists('mb_substr') ? mb_strtoupper(mb_substr($q, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($q, 1, 70, 'UTF-8') : ucfirst(substr($q, 0, 70))) . $dil;
}
function aan_oto($c, $rk, $o) { // Linux masaustu: gercek misafirde cok nadir, veri merkezi robotlari ve bizim denemelerimiz boyle gorunur. Reklamdan geldiyse ya da bir sey yaptiysa SAYILIR
  return $c === 'Bilgisayar' && !$rk && !$o;
}
function aan_yer($x) { // "Antalya (Kepez)" / "Berlin"
  $s = (string)($x['se'] ?? ''); $i = (string)($x['il'] ?? '');
  return $s !== '' && $i !== '' ? "$i ($s)" : ($s !== '' ? $s : $i);
}
function aan_oku($gun) { // o gunun kayitlari
  $o = array(); $d = asy_dir('gun'); $h = $d === '' ? false : @fopen("$d/$gun.jsonl", 'rb'); if (!$h) return $o;
  while (($l = fgets($h)) !== false) { $j = json_decode($l, true); if (is_array($j) && isset($j['t'], $j['o'], $j['k'], $j['s'])) $o[] = $j; }
  fclose($h); return $o;
}
function aan_sirala($a, $n) { arsort($a); $o = array(); foreach (array_slice($a, 0, $n, true) as $k => $v) $o[] = array((string)$k, $v); return $o; }
function aan_canliListe() {
  $t = time(); $o = array();
  foreach (asy_canli(null)['z'] as $x) { if (!is_array($x) || (int)($x['t'] ?? 0) < $t - ASY_CANLI) continue;
    $o[] = array('b' => (int)$x['b'], 'yer' => aan_yer($x), 'ul' => (string)$x['ul'], 'c' => (string)$x['c'], 's' => aan_sayfa($x['s']), 'u' => (string)$x['s'], 'ka' => $x['ka'] !== '' ? $x['ka'] : 'Doğrudan', 'n' => (int)$x['n'], 'sn' => max(0, $t - (int)$x['b']), 'o' => array_values((array)$x['o']), 'sa' => !empty($x['sa']), 'oto' => aan_oto((string)$x['c'], ($x['ka'] ?? '') === 'Google reklamı', (array)$x['o'])); }
  usort($o, function ($a, $b) { return $b['b'] <=> $a['b']; }); return array_slice($o, 0, 100);
}
function aan_donem($bas, $bit) { // $bas gun once .. $bit gun once (0 = bugun)
  $Z = array(); $sayfa = array(); $gor = 0; $tekGun = $bas === $bit; $cubuk = array(); $t0 = time();
  if ($tekGun) for ($i = 0; $i < 24; $i++) $cubuk[sprintf('%02d', $i)] = 0;
  for ($g = $bas; $g >= $bit; $g--) {
    $gun = asy_gun($t0 - $g * 86400); if (!$tekGun) $cubuk[$gun] = 0;
    foreach (aan_oku($gun) as $x) {
      if (!empty($x['sa'])) continue; // panel kullanicisinin kendisi
      $id = $gun . $x['k'];
      if (!isset($Z[$id])) { $Z[$id] = array('t' => $x['t'], 'son' => $x['t'], 'ul' => $x['ul'] ?? '', 'yer' => aan_yer($x), 'sh' => ($x['il'] ?? '') !== '' ? $x['il'] : ($x['se'] ?? ''), 'c' => $x['c'] ?? '', 'ka' => '', 'r' => 0, 'n' => 0, 'sy' => array(), 'y' => array(), 'o' => array()); $cubuk[$tekGun ? asy_saat($x['t'], 'H') : $gun]++; }
      $z = &$Z[$id]; $z['son'] = $x['t']; if (($x['ka'] ?? '') !== '' && ($z['ka'] === '' || $x['ka'] === 'Google reklamı')) $z['ka'] = $x['ka']; if (!empty($x['rk'])) $z['r'] = 1;
      if ($x['o'] === 'ac') { $gor++; $z['n']++; $z['sy'][$x['s']] = 1; $sayfa[$x['s']][$id] = 1; if (count($z['y']) < 30 && end($z['y']) !== $x['s']) $z['y'][] = $x['s']; } elseif (!in_array($x['o'], $z['o'], true)) $z['o'][] = $x['o'];
      unset($z);
    }
  }
  $oto = 0; foreach ($Z as $id => $z) if (aan_oto($z['c'], $z['r'], $z['o'])) { $oto++; $gor -= $z['n']; $cubuk[$tekGun ? asy_saat($z['t'], 'H') : substr($id, 0, 10)]--; foreach ($z['sy'] as $s => $v) { unset($sayfa[$s][$id]); if (!$sayfa[$s]) unset($sayfa[$s]); } unset($Z[$id]); }
  $seh = array(); $ulk = array(); $kay = array(); $cih = array(); $ey = array('wa' => 0, 'tg' => 0, 'tel' => 0, 'mail' => 0, 'rez' => 0); $rek = 0;
  foreach ($Z as $z) {
    $s = ($z['sh'] !== '' ? $z['sh'] : 'Bilinmiyor') . '|' . $z['ul']; $seh[$s] = ($seh[$s] ?? 0) + 1; $ulk[$z['ul']] = ($ulk[$z['ul']] ?? 0) + 1;
    $k = $z['ka'] !== '' ? $z['ka'] : 'Doğrudan'; $kay[$k] = ($kay[$k] ?? 0) + 1; $cih[$z['c']] = ($cih[$z['c']] ?? 0) + 1; $rek += $z['r'];
    foreach ($z['o'] as $o) if (isset($ey[$o])) $ey[$o]++;
  }
  $sy = array(); foreach ($sayfa as $s => $k) $sy[$s] = count($k); $syo = array(); foreach (aan_sirala($sy, 15) as $x) $syo[] = array(aan_sayfa($x[0]), $x[1], $x[0]);
  uasort($Z, function ($a, $b) { return $b['son'] <=> $a['son']; }); $son = array();
  foreach (array_slice($Z, 0, 40) as $z) $son[] = array('t' => asy_saat($z['son'], $tekGun ? 'H:i' : 'd.m H:i'), 'yer' => $z['yer'], 'ul' => $z['ul'], 'c' => $z['c'], 'ka' => $z['ka'] !== '' ? $z['ka'] : 'Doğrudan', 'y' => array_map('aan_sayfa', array_slice($z['y'], 0, 8)), 'f' => max(0, count($z['y']) - 8), 'o' => $z['o']);
  $cb = array(); foreach ($cubuk as $k => $v) $cb[] = array($tekGun ? "$k:00" : substr($k, 8, 2) . '.' . substr($k, 5, 2), $v);
  return array('oto' => $oto, 'z' => count($Z), 'g' => $gor, 'ey' => $ey, 'rek' => $rek, 'sayfa' => $syo, 'sehir' => aan_sirala($seh, 15), 'ulke' => aan_sirala($ulk, 10), 'kaynak' => aan_sirala($kay, 10), 'cihaz' => aan_sirala($cih, 8), 'cubuk' => $cb, 'son' => $son);
}
function aan_rakip() { // son 30 gun: ayni internet hattindan tekrar eden reklam tiklamalari
  $R = array(); $t0 = time();
  for ($g = ASY_SAKLA; $g >= 0; $g--) { $gun = asy_gun($t0 - $g * 86400);
    foreach (aan_oku($gun) as $x) { if (empty($x['rk']) || !empty($x['sa'])) continue;
      $r = &$R[$x['rk']]; if (!$r) $r = array('yer' => '', 'ul' => '', 'ti' => array(), 'gu' => array(), 'ck' => array(), 'o' => array(), 'son' => 0, 'c' => '');
      $r['yer'] = aan_yer($x); $r['ul'] = $x['ul'] ?? ''; $r['c'] = $x['c'] ?? ''; $r['son'] = $x['t'];
      if (!empty($x['gi'])) { $r['ti'][$x['gi']] = 1; $r['gu'][$gun] = 1; $r['ck'][$x['ck'] ?? ''] = 1; } if ($x['o'] !== 'ac') $r['o'][$x['o']] = 1; unset($r); } }
  $o = array();
  foreach ($R as $r) { $n = count($r['ti']); if ($n < AAN_RAKIP || isset($r['o']['rez'])) continue;
    $o[] = array('yer' => $r['yer'], 'ul' => $r['ul'], 'n' => $n, 'gun' => count($r['gu']), 'ci' => count($r['ck']), 'c' => $r['c'], 'son' => asy_saat($r['son'], 'd.m.Y H:i'), 'o' => array_keys($r['o'])); }
  usort($o, function ($a, $b) { return $b['n'] <=> $a['n']; }); return array_slice($o, 0, 30);
}
function aan_json() {
  header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
  $d = isset($_GET['d']) && is_string($_GET['d']) ? $_GET['d'] : 'bugun'; $ar = array('bugun' => array(0, 0), 'dun' => array(1, 1), '7' => array(6, 0), '30' => array(29, 0)); if (!isset($ar[$d])) $d = 'bugun';
  $o = array('ok' => true, 'saat' => asy_saat(time(), 'H:i:s'), 'canli' => aan_canliListe());
  if (!empty($_GET['tam'])) { $o['d'] = $d; $o['donem'] = aan_donem($ar[$d][0], $ar[$d][1]); $o['rakip'] = aan_rakip(); $o['tablo'] = is_file(asy_dir() . '/sehir.bin'); }
  echo json_encode($o, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE); exit;
}
function aan_ekran($nonce) { ?>
<style>
.an-ust{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:10px}.an-ust h1{margin:0}
.an-sek{display:flex;gap:6px;flex-wrap:wrap}.an-sek button{font:600 14px Arial,sans-serif;padding:9px 14px;border-radius:999px;border:1px solid #cdbfe8;background:#fff;color:#3b2a73;cursor:pointer}.an-sek button[aria-pressed=true]{background:#3b2a73;border-color:#3b2a73;color:#fff}
.an-canli{border:2px solid #1e9e4a}.an-canli h2,.an-k h2{margin:0 0 8px;font-size:16px;letter-spacing:0;text-transform:none;color:#1f1536}.an-canli h2 b{font-size:24px}
.an-nk{display:inline-block;width:11px;height:11px;border-radius:50%;background:#1e9e4a;margin-right:7px;animation:annk 1.6s infinite}@keyframes annk{50%{opacity:.3}}@media(prefers-reduced-motion:reduce){.an-nk{animation:none}}
.an-r{display:grid;grid-template-columns:minmax(150px,1.1fr) minmax(170px,1.6fr) minmax(110px,1fr) auto;gap:2px 14px;align-items:baseline;border-top:1px solid #ece6f7;padding:8px 0;font-size:15px}.an-r>*{min-width:0;overflow-wrap:anywhere}.an-r .sg{text-align:right;white-space:nowrap}
.an-r small{color:#5a4c79}.an-kut{display:grid;grid-template-columns:repeat(6,1fr);gap:8px;margin-bottom:10px}.an-kut div{background:#fff;border:1px solid #cdbfe8;border-radius:14px;padding:11px 13px}.an-kut span{display:block;font-size:13px;color:#5a4c79}.an-kut b{font-size:26px;line-height:1.2}
.an-iki{display:grid;grid-template-columns:1fr 1fr;gap:10px}.an-iki .kart{margin:0}.an-iki{margin-bottom:10px}
.an-cb{display:flex;align-items:flex-end;gap:2px;height:130px;border-bottom:1px solid #cdbfe8}.an-cb i{flex:1;height:100%;display:flex;align-items:flex-end;position:relative;outline-offset:-2px}.an-cb i u{display:block;width:100%;max-width:28px;margin:0 auto;background:#6a4fc0;border-radius:4px 4px 0 0;min-height:0}.an-cb i:hover u,.an-cb i:focus u{background:#3b2a73}
.an-cb i:hover::after,.an-cb i:focus::after{content:attr(data-b);position:absolute;bottom:100%;left:50%;transform:translateX(-50%);margin-bottom:-22px;background:#1f1536;color:#fff;font:600 12px Arial,sans-serif;padding:4px 8px;border-radius:7px;white-space:nowrap;z-index:3;pointer-events:none}.an-cb i:nth-child(-n+3)::after{left:0!important;transform:none!important}.an-cb i:nth-last-child(-n+3)::after{left:auto!important;right:0;transform:none!important}
.an-ek{display:flex;justify-content:space-between;font-size:12px;color:#5a4c79;margin-top:4px}
.an-l{display:grid;grid-template-columns:1fr auto;gap:0 10px;padding:5px 0;font-size:14.5px}.an-l a,.an-l span{overflow-wrap:anywhere}.an-l b{font-variant-numeric:tabular-nums}.an-l s{grid-column:1/-1;height:5px;border-radius:0 4px 4px 0;background:#6a4fc0;text-decoration:none;margin-top:2px}
.an-e{display:inline-block;background:#e3f6e8;color:#14532d;border-radius:999px;padding:1px 8px;font-size:12px;font-weight:700;margin:1px 3px 1px 0;white-space:nowrap}.an-e.siz{background:#ece6f7;color:#3b2a73}.an-e.uy{background:#fde8e6;color:#8a1c1c}.an-e.rk{background:#fdeccf;color:#7a4b00}
.an-uy{border:2px solid #c0392b}.an-hata{background:#fde8e6;color:#8a1c1c;border:1px solid #f1a9a2;border-radius:10px;padding:10px 12px;margin-bottom:10px;font-weight:600}
@media(max-width:760px){.an-kut{grid-template-columns:repeat(3,1fr)}.an-iki{grid-template-columns:1fr}.an-r{grid-template-columns:1fr auto}.an-r .sg{grid-column:2;grid-row:1}.an-r .tam{grid-column:1/-1}}
@media(max-width:420px){.an-kut{grid-template-columns:1fr 1fr}}
</style>
<div class="an-ust"><h1>Analiz <small id="anSaat"></small></h1><div class="an-sek" role="group" aria-label="Dönem"><button type="button" data-d="bugun" aria-pressed="true">Bugün</button><button type="button" data-d="dun" aria-pressed="false">Dün</button><button type="button" data-d="7" aria-pressed="false">Son 7 gün</button><button type="button" data-d="30" aria-pressed="false">Son 30 gün</button></div></div>
<div class="an-hata" id="anHata" hidden role="status"></div>
<section class="kart an-canli"><h2><span class="an-nk"></span>Şu an sitede: <b id="anN">…</b> kişi</h2><div id="anCanli"></div></section>
<div class="an-kut" id="anKut"></div>
<p class="ipucu" id="anOto" hidden></p>
<section class="kart an-k"><h2 id="anCbB">Saatlere göre ziyaretçi</h2><div class="an-cb" id="anCb"></div><div class="an-ek" id="anEk"></div></section>
<section class="kart an-k" id="anRk"><h2>Rakip kontrolü <small class="gri">– son 30 gün, Google reklamı</small></h2><div id="anRakip"></div></section>
<div class="an-iki"><section class="kart an-k"><h2>En çok bakılan sayfalar</h2><div id="anSayfa"></div></section><section class="kart an-k"><h2>Şehirler</h2><div id="anSehir"></div></section></div>
<div class="an-iki"><section class="kart an-k"><h2>Nereden geldiler</h2><div id="anKaynak"></div></section><section class="kart an-k"><h2>Ülkeler</h2><div id="anUlke"></div><h2 style="margin-top:14px">Cihazlar</h2><div id="anCihaz"></div></section></div>
<section class="kart an-k"><h2>Son ziyaretler</h2><div id="anSon"></div></section>
<p class="ipucu">Şehir bilgisi internet hattından tahmin edilir; cep telefonu internetinde başka il görünebilir, ülke genelde doğrudur. İsim, telefon ve IP adresi kaydedilmez; kayıtlar 30 gün sonra silinir. Bir kişi aynı gün bir kez, başka gün gelirse yeniden sayılır. Bu panelin açık olduğu tarayıcıdaki ziyaretler “siz” diye görünür, sayılara girmez. Şehir verisi: <a href="https://db-ip.com" target="_blank" rel="noopener noreferrer">IP Geolocation by DB-IP</a>.</p>
<script nonce="<?= av_h($nonce) ?>">
(function(){
  var $=function(i){return document.getElementById(i)},D='bugun',son=0,mesgul=false,sira=0,AD={wa:'WhatsApp',tg:'Telegram',tel:'Telefon',mail:'E-posta',rez:'Rezervasyon'},UL=null;
  try{UL=new Intl.DisplayNames(['tr'],{type:'region'})}catch(e){}
  function ulke(k){if(!k)return'';try{return UL?UL.of(k):k}catch(e){return k}}
  function yer(x){var u=ulke(x.ul);return x.yer?(u&&x.ul!=='TR'?x.yer+', '+u:x.yer):(u||'Yer bilinmiyor')}
  function el(t,c,m){var e=document.createElement(t);if(c)e.className=c;if(m!==undefined)e.textContent=m;return e}
  function say(n){return String(n).replace(/\B(?=(\d{3})+(?!\d))/g,'.')}
  function sure(s){return s<60?s+' sn':s<3600?Math.floor(s/60)+' dk':Math.floor(s/3600)+' sa '+Math.floor(s%3600/60)+' dk'}
  function rozet(p,o){o.forEach(function(k){if(AD[k])p.appendChild(el('span','an-e',AD[k]+(k==='rez'?' yaptı':' tıkladı')))})}
  function bos(k,m){k.textContent='';k.appendChild(el('p','gri',m)).style.margin='4px 0'}
  function kaynak(k){return el('span',k==='Google reklamı'?'an-e rk':'',k)}
  function canli(L){var k=$('anCanli'),n=L.filter(function(x){return!x.sa&&!x.oto}).length;$('anN').textContent=n;if(!L.length){bos(k,'Şu anda sitede kimse yok.');return}k.textContent='';
    L.forEach(function(x){var r=el('div','an-r'),a=el('div'),b=el('div','tam'),c=el('div','tam'),d=el('div','sg');
      a.appendChild(el('b','',yer(x)));if(x.sa){a.appendChild(document.createTextNode(' '));a.appendChild(el('span','an-e siz','siz'))}else if(x.oto){a.appendChild(document.createTextNode(' '));a.appendChild(el('span','an-e siz','otomatik'))}
      var l=el('a','',x.s);l.href=x.u;l.target='_blank';l.rel='noopener noreferrer';b.appendChild(l);if(x.n>1)b.appendChild(el('small','',' · '+x.n+'. sayfası'));if(x.o.length){b.appendChild(el('br'));rozet(b,x.o)}
      c.appendChild(kaynak(x.ka));c.appendChild(el('small','',' · '+x.c));d.textContent=sure(x.sn);[a,b,c,d].forEach(function(e){r.appendChild(e)});k.appendChild(r)})}
  function liste(id,L,ad,link){var k=$(id),m=L.length?L[0][1]:0;if(!L.length){bos(k,'Henüz kayıt yok.');return}k.textContent='';
    L.forEach(function(x){var r=el('div','an-l'),a=el(link?'a':'span','',ad(x));if(link){a.href=x[2];a.target='_blank';a.rel='noopener noreferrer'}r.appendChild(a);r.appendChild(el('b','',say(x[1])));var s=el('s');s.style.width=Math.max(1,x[1]/m*100)+'%';r.appendChild(s);k.appendChild(r)})}
  function donem(d,g){var k=$('anKut'),t=$('anOto');t.hidden=!d.oto;t.textContent=d.oto?d.oto+' otomatik ziyaret sayılmadı (robot ya da site denemesi).':'';k.textContent='';[['Ziyaretçi',d.z],['Sayfa açılışı',d.g],['Reklamdan gelen',d.rek],['WhatsApp tıklayan',d.ey.wa],['Telefon tıklayan',d.ey.tel],['Rezervasyon yapan',d.ey.rez]].forEach(function(x){var e=el('div');e.appendChild(el('span','',x[0]));e.appendChild(el('b','',say(x[1])));k.appendChild(e)});
    var gunluk=g==='7'||g==='30',c=$('anCb'),e=$('anEk'),m=1,n=d.cubuk.length;$('anCbB').textContent=gunluk?'Günlere göre ziyaretçi':'Saatlere göre ziyaretçi';c.textContent='';e.textContent='';d.cubuk.forEach(function(x){m=Math.max(m,x[1])});
    d.cubuk.forEach(function(x){var i=el('i'),u=el('u');u.style.height=x[1]?Math.max(3,x[1]/m*100)+'%':'0';i.tabIndex=0;i.setAttribute('role','img');i.setAttribute('data-b',x[0]+' · '+x[1]+' ziyaretçi');i.setAttribute('aria-label',x[0]+' '+x[1]+' ziyaretçi');i.appendChild(u);c.appendChild(i)});
    [0,Math.floor(n/4),Math.floor(n/2),Math.floor(n*3/4),n-1].forEach(function(i,j,A){if(A.indexOf(i)===j)e.appendChild(el('span','',d.cubuk[i][0]))});
    liste('anSayfa',d.sayfa,function(x){return x[0]},1);liste('anSehir',d.sehir,function(x){var p=x[0].split('|');return yer({yer:p[0]==='Bilinmiyor'?'':p[0],ul:p[1]})});liste('anKaynak',d.kaynak,function(x){return x[0]});liste('anUlke',d.ulke,function(x){return ulke(x[0])||'Bilinmiyor'});liste('anCihaz',d.cihaz,function(x){return x[0]});
    k=$('anSon');if(!d.son.length){bos(k,'Henüz kayıt yok.');return}k.textContent='';d.son.forEach(function(x){var r=el('div','an-r'),a=el('div'),b=el('div','tam'),q=el('div','tam');a.appendChild(el('b','',yer(x)));b.textContent=x.y.join(' → ')+(x.f?' → +'+x.f+' sayfa':'');if(x.o.length){b.appendChild(el('br'));rozet(b,x.o)}q.appendChild(kaynak(x.ka));q.appendChild(el('small','',' · '+x.c));[a,b,q,el('div','sg',x.t)].forEach(function(e){r.appendChild(e)});k.appendChild(r)})}
  function rakip(L){var k=$('anRakip');$('anRk').classList.toggle('an-uy',L.length>0);if(!L.length){bos(k,'Şüpheli tekrar yok. Aynı internet hattından en az <?= AAN_RAKIP ?> ayrı reklam tıklaması gelir ve rezervasyon olmazsa burada görünür.');return}k.textContent='';
    L.forEach(function(x){var r=el('div','an-r'),a=el('div'),b=el('div','tam'),c=el('div','tam');a.appendChild(el('b','',yer(x)));b.appendChild(el('span','an-e uy','⚠ '+x.n+' reklam tıklaması'));b.appendChild(document.createTextNode(' '+x.gun+' ayrı günde, '+x.ci+' cihazdan'));if(x.o.length){b.appendChild(el('br'));rozet(b,x.o)}c.appendChild(el('small','',x.c));[a,b,c,el('div','sg',x.son)].forEach(function(e){r.appendChild(e)});k.appendChild(r)});
    k.appendChild(el('p','ipucu','Bu bir şüphe işaretidir, kesin kanıt değildir: otel Wi-Fi’ı veya cep telefonu şebekesinde birçok kişi aynı hattı kullanabilir.'))}
  function hata(m){var h=$('anHata');h.hidden=!m;h.textContent=m||''}
  function al(tam){if(mesgul&&!tam)return;mesgul=true;var no=++sira,g=D;fetch('yonetim.php?a=analiz_veri&d='+g+(tam?'&tam=1':''),{credentials:'same-origin',cache:'no-store'}).then(function(r){if((r.headers.get('content-type')||'').indexOf('json')<0)throw'giris';return r.json()}).then(function(j){
      if(no!==sira)return;mesgul=false;hata(j.tablo===false?'Şehir tablosu sunucuda yok; şehirler görünmez.':(tam?'':$('anHata').textContent));$('anSaat').textContent='– '+j.saat;canli(j.canli);if(j.donem){son=Date.now();donem(j.donem,g);rakip(j.rakip)}
    }).catch(function(e){if(no!==sira)return;mesgul=false;hata(e==='giris'?'Oturum kapandı. Sayfayı yenileyip tekrar giriş yapın.':'Bağlantı yok, tekrar deneniyor…');son=0})}
  document.querySelectorAll('.an-sek button').forEach(function(b){b.addEventListener('click',function(){D=b.getAttribute('data-d');document.querySelectorAll('.an-sek button').forEach(function(x){x.setAttribute('aria-pressed',x===b?'true':'false')});al(true)})});
  al(true);setInterval(function(){if(!document.hidden)al(Date.now()-son>60000)},8000);
  document.addEventListener('visibilitychange',function(){if(!document.hidden)al(true)});
})();
</script>
<?php }
