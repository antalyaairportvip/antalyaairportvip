<?php
// Instagram ve Facebook ikonlari orijinal marka gorunumunde + alt bilgi TURSAB logosu D2 boyunda (88x40) + uygulamanin Telegram baglantisi
// sitedekiyle ayni (sahibin istekleri 2026-12-23).
// Kullanim: php tema/sosyal-ikon/uygula.php yama|anahtar PUBLIC_HTML_DIZINI YEDEK_DIZINI
// Form, assets/app.js + data.js (ve ?v= anahtarlari), app/app.js, data, POST, PHP, paneller, favicon, yonlendirmeler DEGISMEZ. Ikon isaretlemesi DEGISMEZ:
// yeni kurallar a.y-soc'u aria-label ile secer (Facebook: #0866FF daire + beyaz "f"; Instagram: resmi gradyan + beyaz simge; cerceve saydam).
// Boy, konum, medya sorgulari (gizleme) ve odak AYNI kalir.
//  yama (bir kez; isaret dosyasini sosyal-ikon-calistir.sh koyar, yalniz hatasiz bitince):
//   1) Tum site sayfalari (*.html; app/ ve yedek klasorleri HARIC; 369): alt bilgi TURSAB logosu yanindaki D2 logosu boyunda (88x40; sahibin istegi):
//      <img ... sizes="130px" width="130" height="59"> -> sizes="88px" width="88" height="40" (TAM 1 kez; srcset ve alt AYNI; ust bilgideki 79x36 TURSAB DEGISMEZ).
//      4 ana sayfa (index.html, en/, de/, ru/ index.html) satir ici stilinde ayrica (her biri TAM 1 kez, ayni dosya islemi):
//      ".y-soc svg{...}.y-langs{" -> araya yeni ikon kurallari; ".fbrand a.y-tursab img{width:130px!important;height:59px!important;" -> 88px/40px (kuralin kalani AYNI).
//      (Ic sayfalar bu kurallari /yd/tema.css ve /yd/yd.css'ten alir; bu iki dosya ve depodaki sayfalar depoda guncellendi, .cpanel.yml her deploy'da kopyalar;
//      depodaki sayfalar cp ile zaten yeni gelir -> "zaten".)
//   2) Uygulama, ya ucu birden ya hicbiri: app/index.html Facebook/Instagram yazili dugmeler -> yalniz yuvarlak marka simgesi 44x44
//      (yazi kalkar, aria-label="Facebook"/"Instagram", svg aria-hidden; class fb/ig, href/target/rel AYNI) +
//      Telegram https://t.me/+905433442072 -> https://t.me/Antalyaairportvip (sitedeki adres; target/rel ayni) (her capa TAM 1 kez);
//      app/style.css ".msoc a{border-color:#D9B866;color:#F2D58C}" (TAM 1 kez) ardina: satir ortali, 12px aralik; .fb #0866FF daire + beyaz f,
//      .ig Instagram gradyanli daire + beyaz simge (odak cercevesi :focus-visible AYNI);
//      app/sw.js var SHELL = "aav-shell-vN"; (duzenli ifade, TAM 1 eslesme) -> vN+1. app/app.js, i18n*.js DEGISMEZ.
//  anahtar (HER deploy'da, idempotent; depodaki sayfalar her deploy'da cp ile eski anahtarla gelir): site sayfalarinda (*.html; app/ ve yedek klasorleri HARIC)
//   her "/yd/tema.css?v=X" ve "/yd/yd.css?v=X" -> ?v= = diskteki o dosyanin md5'inin ilk 8 hanesi (tema-calistir.sh ile ayni kural). Dosyaya bagli: geri alinirsa eski anahtara doner.
// Dosya basina: capa beklenen sayida degilse O DOSYAYA DOKUNULMAZ, HATA. Zaten yeni haldeyse "zaten". JSON-LD bloklari sayisi/gecerliligi ve
// assets/app.js?v= ile assets/data.js?v= anahtarlari once/sonra ayni olmali; degilse dokunulmaz.
// Gecici dosya hedefin yaninda (<dosya>.sosyal-yeni.PID), izinler korunur, rename ile yerine konur, diskte md5 ile dogrulanir.
// Yedek: YEDEK_DIZINI/<goreli yol>. Cikti: ozet satiri + her hata icin "HATA ..." satiri. Cikis: 0 sorunsuz, 2 hata var, 3 kullanim.
if ($argc < 4 || !in_array($argv[1], ['yama', 'anahtar'], true)) { fwrite(STDERR, "kullanim: php uygula.php yama|anahtar PUB BAK\n"); exit(3); }
$IS = $argv[1]; $PUB = rtrim($argv[2], '/'); $BAK = rtrim($argv[3], '/');
$hata = []; $deg = []; $zaten = 0;

function oku($f) { return (is_file($f) && !is_link($f) && is_readable($f) && is_writable($f)) ? file_get_contents($f) : false; }
function yaz($f, $yeni, $rel) {
  global $BAK;
  $eski = file_get_contents($f); $t = $f . '.sosyal-yeni.' . getmypid();
  if (file_put_contents($t, $yeni) !== strlen($yeni) || md5_file($t) !== md5($yeni)) { @unlink($t); return 'gecici dosya yazilamadi'; }
  $hb = "$BAK/$rel"; if (!is_dir(dirname($hb))) @mkdir(dirname($hb), 0700, true);
  if (!is_file($hb) && (!copy($f, $hb) || md5_file($hb) !== md5($eski))) { @unlink($hb); @unlink($t); return 'yedek alinamadi'; }
  @chmod($t, fileperms($f) & 0777);
  if (!rename($t, $f)) { @unlink($t); return 'yerine konamadi'; }
  clearstatcache(); if (md5_file($f) !== md5($yeni)) { @copy($hb, $f); return 'diskte dogrulanamadi, yedek geri kondu'; }
  return '';
}
function iz($s) { // dokunulmamasi gerekenlerin parmak izi: JSON-LD [blok, gecersiz] + app.js/data.js anahtarlari
  preg_match_all('#<script[^>]*type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', $s, $m);
  $bad = 0; foreach ($m[1] as $j) { json_decode($j); if (json_last_error() !== JSON_ERROR_NONE) $bad++; }
  preg_match_all('#assets/(?:app|data)\.js\?v=[0-9a-z]+#', $s, $k);
  return count($m[1]) . '/' . $bad . '|' . implode(',', $k[0]);
}
// ['eski', yeni] | ['zaten', null] | ['hata', sebep]
function hazirla($rel, $s, $ciftler) {
  $hepsi = true; $hic = true;
  foreach ($ciftler as $c) { $n = substr_count($s, $c[0]); if ($n !== $c[2]) $hepsi = false; if ($n !== 0) $hic = false; }
  if ($hic) {
    foreach ($ciftler as $c) if (substr_count($s, $c[1]) < $c[2]) return ['hata', 'capa yok (ne eski ne yeni halde)'];
    return ['zaten', null];
  }
  if (!$hepsi) {
    $d = []; foreach ($ciftler as $c) { $n = substr_count($s, $c[0]); if ($n !== $c[2]) $d[] = substr(strip_tags($c[0]), 0, 60) . " $n kez (beklenen {$c[2]})"; }
    return ['hata', 'capa sayisi tutmadi: ' . implode('; ', $d)];
  }
  $y = $s; $uz = strlen($s); $yn = [];
  foreach ($ciftler as $c) $yn[$c[1]] = substr_count($s, $c[1]);
  foreach ($ciftler as $c) { $y = str_replace($c[0], $c[1], $y); $uz += $c[2] * (strlen($c[1]) - strlen($c[0])); }
  if (strlen($y) !== $uz) return ['hata', 'yeni boy dogrulanamadi'];
  foreach ($ciftler as $c) {
    if (substr_count($y, $c[0]) !== 0) return ['hata', 'eski metin kaldi'];
    if (substr_count($y, $c[1]) !== $yn[$c[1]] + $c[2]) return ['hata', 'yeni metin sayisi tutmadi'];
  }
  if (substr($rel, -5) === '.html' && iz($y) !== iz($s)) return ['hata', 'JSON-LD ya da app.js/data.js anahtari degisti'];
  return ['eski', $y];
}

if ($IS === 'yama') {
  // ---- 1) 4 ana sayfa: satir ici stil
  $A = '.y-soc svg{width:17px;height:17px;fill:var(--t2)}';
  $CSS = '.y-soc[aria-label="Facebook"]{background:#0866FF;border-color:transparent}'
    . '.y-soc[aria-label="Instagram"]{background:radial-gradient(circle at 30% 107%,#fdf497 0,#fdf497 5%,#fd5949 45%,#d6249f 60%,#285aeb 90%);background-origin:border-box;border-color:transparent}'
    . '.y-soc[aria-label="Facebook"] svg,.y-soc[aria-label="Instagram"] svg{fill:#fff}';
  $TA = '.fbrand a.y-tursab img{width:130px!important;height:59px!important;';
  $TY = '.fbrand a.y-tursab img{width:88px!important;height:40px!important;';
  $ANA = ['index.html' => 1, 'en/index.html' => 1, 'de/index.html' => 1, 'ru/index.html' => 1];
  $TM = [['sizes="130px" width="130" height="59"', 'sizes="88px" width="88" height="40"', 1]]; // alt bilgi TURSAB <img> (ust bilgideki 79x36 DEGISMEZ)
  $sd = 0; $sz = 0; $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($PUB, FilesystemIterator::SKIP_DOTS));
  $LIS = []; foreach ($it as $fi) { $rel = substr($fi->getPathname(), strlen($PUB) + 1);
    if (substr($rel, -5) === '.html' && strpos($rel, 'app/') !== 0 && !preg_match('#(^|/)yedek#', $rel) && !preg_match('#^(google[0-9a-f]+|antalya-airport-vip-tek-dosya-[0-9]+)\.html$#', $rel) && !is_link($fi->getPathname()) && $fi->isFile()) $LIS[] = $rel; }
  sort($LIS);
  foreach (array_keys($ANA) as $rel) if (!in_array($rel, $LIS, true)) $hata[] = "$rel yok; dokunulmadi";
  foreach ($LIS as $rel) {
    $s = oku("$PUB/$rel"); if ($s === false) { $hata[] = "$rel okunamiyor/yazilamiyor; dokunulmadi"; continue; }
    $c = $TM;
    if (isset($ANA[$rel])) { $c[] = [$A . '.y-langs{', $A . $CSS . '.y-langs{', 1]; $c[] = [$TA, $TY, 1]; }
    $h = hazirla($rel, $s, $c);
    if ($h[0] === 'zaten') { $sz++; continue; }
    if ($h[0] === 'hata') { $hata[] = "$rel: {$h[1]}; dokunulmadi"; continue; }
    $e = yaz("$PUB/$rel", $h[1], $rel); if ($e) $hata[] = "$rel: $e"; else $sd++;
  }
  $deg[] = "sayfa $sd (alt bilgi TURSAB 88x40" . ' + 4 ana sayfa stil)'; $zaten += $sz;

  // ---- 2) uygulama: ya ucu birden ya hicbiri
  $FB = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M14 8V6.3c0-.8.2-1.3 1.4-1.3H17V2.1A21 21 0 0014.6 2C12.2 2 10.6 3.4 10.6 6v2H8v3.2h2.6V22H14V11.2h2.7l.4-3.2z"/></svg>';
  $IG = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill-rule="evenodd" d="M12 7a5 5 0 100 10 5 5 0 000-10zm0 8.2a3.2 3.2 0 110-6.4 3.2 3.2 0 010 6.4zM17.3 5.5a1.2 1.2 0 100 2.4 1.2 1.2 0 000-2.4zM12 2.2c-2.7 0-3 0-4 .1-3.6.2-5.6 2.1-5.8 5.8-.1 1-.1 1.3-.1 4s0 3 .1 4c.2 3.6 2.1 5.6 5.8 5.8 1 .1 1.3.1 4 .1s3 0 4-.1c3.6-.2 5.6-2.1 5.8-5.8.1-1 .1-1.3.1-4s0-3-.1-4c-.2-3.6-2.1-5.6-5.8-5.8-1-.1-1.3-.1-4-.1zm0 1.8c2.6 0 2.9 0 4 .1 2.6.1 3.8 1.4 3.9 3.9.1 1 .1 1.3.1 3.9s0 2.9-.1 3.9c-.1 2.6-1.3 3.8-3.9 3.9-1 .1-1.3.1-4 .1s-2.9 0-3.9-.1c-2.6-.1-3.8-1.3-3.9-3.9-.1-1-.1-1.3-.1-3.9s0-2.9.1-3.9C4.3 5.4 5.5 4.1 8.1 4c1-.1 1.3-.1 3.9-.1z"/></svg>';
  $fa = '<a class="fb" href="https://www.facebook.com/antalyaairportviptranfer/" target="_blank" rel="noopener">';
  $ia = '<a class="ig" href="https://www.instagram.com/antalyaairportv.i.p/" target="_blank" rel="noopener">';
  // yalniz yuvarlak simge (sahibin istegi): gorunen yazi kalkar, ad aria-label'da
  $AI = [[$fa . 'Facebook</a>', substr($fa, 0, -1) . ' aria-label="Facebook">' . $FB . '</a>', 1], [$ia . 'Instagram</a>', substr($ia, 0, -1) . ' aria-label="Instagram">' . $IG . '</a>', 1],
         ['<a class="tg" id="fabtg" href="https://t.me/+905433442072" target="_blank"', '<a class="tg" id="fabtg" href="https://t.me/Antalyaairportvip" target="_blank"', 1]];
  $SA = '.msoc a{border-color:#D9B866;color:#F2D58C}';
  $SC = $SA . "\n" . '.msoc{justify-content:center;gap:12px}'
    . "\n" . '.msoc a.fb,.msoc a.ig{flex:none;display:inline-grid;place-items:center;width:44px;height:44px;padding:0;border:0;border-radius:50%;color:#fff}'
    . "\n" . '.msoc a.fb{background:#0866FF}'
    . "\n" . '.msoc a.ig{background:radial-gradient(circle at 30% 107%,#fdf497 0,#fdf497 5%,#fd5949 45%,#d6249f 60%,#285aeb 90%)}'
    . "\n" . '.msoc a svg{width:22px;height:22px;fill:#fff}';
  $ai = oku("$PUB/app/index.html"); $st = oku("$PUB/app/style.css"); $sw = oku("$PUB/app/sw.js");
  if ($ai === false || $st === false || $sw === false) $hata[] = 'app/index.html, app/style.css ya da app/sw.js yok/okunamiyor/yazilamiyor; uygulamaya dokunulmadi';
  else {
    $ha = hazirla('app/index.html', $ai, $AI); $hs = hazirla('app/style.css', $st, [[$SA . "\n.toast{", $SC . "\n.toast{", 1]]);
    if ($ha[0] === 'zaten' && $hs[0] === 'zaten') $zaten++;
    elseif ($ha[0] !== 'eski' || $hs[0] !== 'eski') {
      $hata[] = 'uygulamaya dokunulmadi: app/index.html ' . ($ha[0] === 'hata' ? $ha[1] : $ha[0]) . ', app/style.css ' . ($hs[0] === 'hata' ? $hs[1] : $hs[0]);
    } elseif (substr_count($ha[1], 't.me/+905433442072') !== 0) $hata[] = 'app/index.html: t.me/+905433442072 hala var; uygulamaya dokunulmadi';
    elseif (preg_match_all('#var SHELL = "aav-shell-v(\d+)";#', $sw, $m) !== 1) $hata[] = 'app/sw.js: var SHELL = "aav-shell-vN"; tam 1 kez degil; uygulamaya dokunulmadi';
    else {
      $n = (int)$m[1][0]; $swy = str_replace($m[0][0], 'var SHELL = "aav-shell-v' . ($n + 1) . '";', $sw);
      $yapilan = [];
      foreach ([['app/index.html', $ha[1]], ['app/style.css', $hs[1]], ['app/sw.js', $swy]] as $x) {
        $e = yaz("$PUB/$x[0]", $x[1], $x[0]);
        if ($e) { foreach ($yapilan as $g) @copy("$BAK/$g", "$PUB/$g"); $hata[] = "$x[0]: $e; once yazilanlar yedekten geri kondu"; $yapilan = null; break; }
        $yapilan[] = $x[0];
      }
      if ($yapilan !== null) $deg[] = "app/index.html + app/style.css + app/sw.js (aav-shell-v$n -> v" . ($n + 1) . ')';
    }
  }
  $ozet = 'yama: degisen ' . implode(', ', $deg) . ", zaten $zaten";
} else {
  $K = [];
  foreach (['tema', 'yd'] as $c) { $f = "$PUB/yd/$c.css"; if (is_file($f) && ($m = md5_file($f)) !== false) $K[$c] = substr($m, 0, 8); }
  $sayfa = 0; $RX = '#/yd/(tema|yd)\.css\?v=[0-9a-z]+"#';
  if (!$K) $hata[] = 'yd/tema.css ve yd/yd.css yok; anahtarlara dokunulmadi';
  else {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($PUB, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $fi) {
      $f = $fi->getPathname(); $rel = substr($f, strlen($PUB) + 1);
      if (substr($f, -5) !== '.html' || strpos($rel, 'app/') === 0 || preg_match('#(^|/)yedek#', $rel) || is_link($f) || !$fi->isFile()) continue;
      $s = file_get_contents($f); if ($s === false) { $hata[] = "$rel okunamadi"; continue; }
      if (strpos($s, '/yd/') === false) continue;
      $once = preg_match_all($RX, $s);
      $y = preg_replace_callback($RX, function ($m) use ($K) { return isset($K[$m[1]]) ? "/yd/{$m[1]}.css?v={$K[$m[1]]}\"" : $m[0]; }, $s);
      if ($y === null || $y === $s) continue;
      if (!is_writable($f)) { $hata[] = "$rel yazilamiyor; dokunulmadi"; continue; }
      if (preg_match_all($RX, $y) !== $once || preg_replace($RX, '', $y) !== preg_replace($RX, '', $s) || iz($y) !== iz($s)) { $hata[] = "$rel: anahtar degisimi dogrulanamadi; dokunulmadi"; continue; }
      $e = yaz($f, $y, $rel); if ($e) $hata[] = "$rel: $e"; else $sayfa++;
    }
  }
  $ozet = "anahtar: degisen sayfa $sayfa" . (isset($K['tema']) ? ", tema.css?v={$K['tema']}" : '') . (isset($K['yd']) ? ", yd.css?v={$K['yd']}" : '');
}
echo $ozet . ($hata ? ', HATA ' . count($hata) : '') . "\n";
foreach (array_slice($hata, 0, 20) as $h) echo "HATA $h\n";
exit($hata ? 2 : 0);
