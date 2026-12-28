<?php
// Acenta Partner + Surucu Partner baglantilari (sahibin istegi 2026-12-24). Veri: partner/tablo.json (adresler, etiketler).
// Kullanim: php partner/uygula.php yama PUBLIC_HTML_DIZINI YEDEK_DIZINI   (partner-alt-calistir.sh, HER deploy'da, idempotent)
//           php partner/uygula.php depo DEPO_KOKU                         (gelistirici: depodaki sayfa ve sablonlara ayni alt bilgi eki, yedeksiz)
// yama:
//  1) Tum site sayfalari (*.html; app/, yedek klasorleri, google*.html ve antalya-airport-vip-tek-dosya-*.html HARIC): alt bilgideki
//     "ANTALYA AIRPORT VIP" sutununun son baglantisi <a href="/app/">Uygulamayi Yukle</a></div> (EN/DE/RU etiketiyle) -> ardina o dilin
//     iki baglantisi (Acenta Partner, Surucu Partner). Dil, sayfadaki uygulama baglantisinin etiketinden anlasilir. Capa TAM 1 kez olmali.
//     Zaten ekliyse "zaten" (dokunulmaz). <footer yoksa atlanir. Baska durumda dosyaya DOKUNULMAZ, HATA.
//  2) Site haritasi sayfalari (4 dil): "Sayfalar" listesinin sonuna (gizlilik politikasi satirindan sonra) ayni iki baglanti (capa TAM 1 kez).
//  3) sitemap.xml: 8 yeni adres (hreflang'li) </urlset> oncesine; 8'i de varsa "zaten", bir kismi varsa HATA (dokunulmaz).
//  4) Uygulama (/app/), ya ucu birden ya hicbiri: app/app.js PG listelerinin (tr/en/de/ru) sonuna iki adres, app/i18n2.js 10 dilde mn8 + mn9
//     (mn7'nin ardina), app/sw.js SHELL +1. Zaten ekliyse dokunulmaz.
//  5) 4 ana sayfa (/, /en/, /de/, /ru/): alt bilginin ustune "Is ortagimiz olun" bolumu (partner/ana.json; capa '</section>\n<footer class="y-ft">' tam 1 kez; eski metinli bolum varsa yalniz bolum yenilenir).
//  6) /app/ ana ekrani: fiyatlarin altina kucuk is ortagi karti (index.html + app.js baglanti + i18n2 pt0/pt1 + sw +1; ya hepsi ya hicbiri; kart eski metinliyse yalniz kart ve pt0/pt1 yenilenir).
// Form, assets/app.js + data.js ve ?v= anahtarlari, JSON-LD, hreflang, canonical, PHP, paneller, yonlendirmeler DEGISMEZ (her sayfada once/sonra denetlenir).
// Gecici dosya hedefin yaninda (<dosya>.partner-yeni.PID), izinler korunur, rename, diskte md5 ile dogrulanir. Yedek: YEDEK_DIZINI/<goreli yol>
// (yalniz gercekten degisen dosyalar). Cikti: ozet + her hata icin "HATA ..." satiri. Cikis: 0 sorunsuz, 2 hata var, 3 kullanim.
if ($argc < 3 || !in_array($argv[1], ['yama', 'depo'], true) || ($argv[1] === 'yama' && $argc < 4)) { fwrite(STDERR, "kullanim: php uygula.php yama PUB BAK | depo KOK\n"); exit(3); }
$IS = $argv[1]; $PUB = rtrim($argv[2], '/'); $BAK = $IS === 'yama' ? rtrim($argv[3], '/') : '';
$T = json_decode((string)@file_get_contents(__DIR__ . '/tablo.json'), true);
if (!is_array($T) || empty($T['alt'])) { echo "HATA partner/tablo.json okunamadi; dokunulmadi\n"; exit(2); }
$hata = []; $deg = []; $zaten = 0;

function oku($f) { return (is_file($f) && !is_link($f) && is_readable($f) && is_writable($f)) ? file_get_contents($f) : false; }
function yaz($f, $yeni, $rel) {
  global $BAK;
  $eski = file_get_contents($f); $t = $f . '.partner-yeni.' . getmypid();
  if (file_put_contents($t, $yeni) !== strlen($yeni) || md5_file($t) !== md5($yeni)) { @unlink($t); return 'gecici dosya yazilamadi'; }
  $hb = '';
  if ($BAK !== '') {
    $hb = "$BAK/$rel"; if (!is_dir(dirname($hb))) @mkdir(dirname($hb), 0700, true);
    if (!is_file($hb) && (!copy($f, $hb) || md5_file($hb) !== md5($eski))) { @unlink($hb); @unlink($t); return 'yedek alinamadi'; }
  }
  @chmod($t, fileperms($f) & 0777);
  if (!rename($t, $f)) { @unlink($t); return 'yerine konamadi'; }
  clearstatcache(); if (md5_file($f) !== md5($yeni)) { if ($hb !== '') @copy($hb, $f); return 'diskte dogrulanamadi, yedek geri kondu'; }
  return '';
}
function iz($s) { // dokunulmamasi gerekenler: JSON-LD [blok/gecersiz], app.js/data.js anahtarlari, canonical + hreflang satirlari
  preg_match_all('#<script[^>]*type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', $s, $m);
  $bad = 0; foreach ($m[1] as $j) { json_decode($j); if (json_last_error() !== JSON_ERROR_NONE) $bad++; }
  preg_match_all('#assets/(?:app|data)\.js\?v=[0-9a-z]+#', $s, $k);
  preg_match_all('#<link rel="(?:canonical|alternate)"[^>]*>#', $s, $h);
  return count($m[1]) . '/' . $bad . '|' . implode(',', $k[0]) . '|' . md5(implode('', $h[0]));
}
// ciftler: [eski, yeni] (eski TAM 1 kez -> yeni). Donus ['eski', yeni_metin] | ['zaten', null] | ['hata', sebep]
function hazirla($s, $ciftler) {
  $hepsi = true; $hic = true;
  foreach ($ciftler as $c) { $n = substr_count($s, $c[0]); if ($n !== 1) $hepsi = false; if ($n !== 0) $hic = false; }
  if ($hic) {
    foreach ($ciftler as $c) if (substr_count($s, $c[1]) !== 1) return ['hata', 'capa yok (ne eski ne yeni halde tam 1 kez)'];
    return ['zaten', null];
  }
  if (!$hepsi) {
    $d = []; foreach ($ciftler as $c) { $n = substr_count($s, $c[0]); if ($n !== 1) $d[] = substr(strip_tags($c[0]), 0, 50) . " $n kez"; }
    return ['hata', 'capa sayisi tutmadi: ' . implode('; ', $d)];
  }
  $y = $s; $uz = strlen($s);
  foreach ($ciftler as $c) {
    if (substr_count($s, $c[1]) !== 0) return ['hata', 'yeni metin zaten var ama eski de var (yarim hal)'];
    $y = str_replace($c[0], $c[1], $y); $uz += strlen($c[1]) - strlen($c[0]);
  }
  if (strlen($y) !== $uz) return ['hata', 'yeni boy dogrulanamadi'];
  foreach ($ciftler as $c) if (substr_count($y, $c[0]) !== 0 || substr_count($y, $c[1]) !== 1) return ['hata', 'yeni metin sayisi tutmadi'];
  if (iz($y) !== iz($s)) return ['hata', 'JSON-LD, hreflang/canonical ya da app.js/data.js anahtari degisti'];
  return ['eski', $y];
}
// sayfanin alt bilgi cifti: dil, uygulama baglantisi etiketinden
function alt_cift($s) {
  global $T;
  $bul = [];
  foreach ($T['alt'] as $d => $a) {
    $o = '<a href="/app/">' . $a['app'] . '</a></div>';
    $n = '<a href="/app/">' . $a['app'] . '</a><a href="' . $a['acenta'][0] . '">' . $a['acenta'][1] . '</a><a href="' . $a['surucu'][0] . '">' . $a['surucu'][1] . '</a></div>';
    if (substr_count($s, $o) || substr_count($s, $n)) $bul[] = [$o, $n];
  }
  return $bul;
}
function sayfalar($kok, $depo) {
  $L = []; $j = json_decode((string)@file_get_contents(dirname(__DIR__) . '/yeni-dil/tablo.json'), true); $YD = empty($j['diller']) ? null : array_keys($j['diller']);
  $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($kok, FilesystemIterator::SKIP_DOTS));
  foreach ($it as $fi) {
    $f = $fi->getPathname(); $rel = substr($f, strlen($kok) + 1);
    if (substr($rel, -5) !== '.html' || !$fi->isFile() || is_link($f)) continue;
    if (is_array($YD) && preg_match('#^(' . implode('|', $YD) . ')/#', $rel)) continue; // yeni diller (yeni-dil/): is ortagi sayfalarinin o dilde karsiligi yok, baglanti eklenmez
    if (strpos($rel, 'app/') === 0 || preg_match('#(^|/)yedek#', $rel) || preg_match('#(^|/)(google[0-9a-z]*|antalya-airport-vip-tek-dosya-[^/]*)\.html$#', $rel)) continue;
    if ($depo && (preg_match('#^(\.git|tema|hak-baglanti|node_modules)/#', $rel) || (strpos($rel, 'kaynak/') === 0 && strpos($rel, 'kaynak/sablon/') !== 0))) continue;
    $L[] = $rel;
  }
  sort($L); return $L;
}

// ---------------- 1 + 2) sayfalar
$HAR = $IS === 'yama' ? $T['harita'] : [];
$sd = 0; $sz = 0; $sa = 0; $hd = 0;
foreach (sayfalar($PUB, $IS === 'depo') as $rel) {
  $s = oku("$PUB/$rel"); if ($s === false) { $hata[] = "$rel okunamiyor/yazilamiyor; dokunulmadi"; continue; }
  $c = alt_cift($s);
  if (!$c) { if (stripos($s, '<footer') === false) { $sa++; continue; } $hata[] = "$rel: alt bilgide uygulama baglantisi capasi yok; dokunulmadi"; continue; }
  if (count($c) > 1) { $hata[] = "$rel: birden fazla dilde uygulama baglantisi; dokunulmadi"; continue; }
  if (isset($HAR[$rel])) {
    $a = $T['alt'][$HAR[$rel][0]];
    $c[] = [$HAR[$rel][1], substr($HAR[$rel][1], 0, -5) . '<li><a href="' . $a['acenta'][0] . '">' . $a['acenta'][1] . '</a></li><li><a href="' . $a['surucu'][0] . '">' . $a['surucu'][1] . '</a></li></ul>'];
  }
  $h = hazirla($s, $c);
  if ($h[0] === 'zaten') { $sz++; continue; }
  if ($h[0] === 'hata') { $hata[] = "$rel: {$h[1]}; dokunulmadi"; continue; }
  $e = yaz("$PUB/$rel", $h[1], $rel); if ($e) $hata[] = "$rel: $e"; else { $sd++; if (isset($HAR[$rel])) $hd++; }
}
foreach (array_keys($HAR) as $rel) if (!is_file("$PUB/$rel")) $hata[] = "$rel yok (site haritasi); atlandi";
$deg[] = "sayfa $sd (site haritasi $hd)"; $zaten += $sz;
if ($IS === 'yama') {
  // ---------------- 3) sitemap.xml
  $SITE = 'https://antalyaairportvip.com';
  $sm = oku("$PUB/sitemap.xml");
  if ($sm === false) $hata[] = 'sitemap.xml yok/okunamiyor/yazilamiyor; dokunulmadi';
  else {
    $satir = ''; $var = 0;
    foreach (['acenta', 'surucu'] as $tip) {
      $alts = ''; foreach ($T['alt'] as $d => $a) $alts .= '<xhtml:link rel="alternate" hreflang="' . $d . '" href="' . $SITE . $a[$tip][0] . '"/>';
      $alts .= '<xhtml:link rel="alternate" hreflang="x-default" href="' . $SITE . $T['alt']['tr'][$tip][0] . '"/>';
      foreach ($T['alt'] as $d => $a) {
        $loc = '<loc>' . $SITE . $a[$tip][0] . '</loc>'; $var += substr_count($sm, $loc) > 0 ? 1 : 0;
        $satir .= '<url>' . $loc . '<lastmod>' . $T['lastmod'] . '</lastmod>' . $alts . "</url>\n";
      }
    }
    if ($var === 8) $zaten++;
    elseif ($var !== 0) $hata[] = "sitemap.xml: 8 partner adresinden $var tanesi var (yarim hal); dokunulmadi";
    elseif (substr_count($sm, '</urlset>') !== 1 || strpos($sm, "\n</urlset>") === false) $hata[] = 'sitemap.xml: </urlset> tam 1 kez (satir basinda) degil; dokunulmadi';
    elseif (strpos($sm, 'xmlns:xhtml=') === false) $hata[] = 'sitemap.xml: xhtml ad alani yok; dokunulmadi';
    else {
      $y = str_replace("\n</urlset>", "\n" . $satir . '</urlset>', $sm);
      if (strlen($y) !== strlen($sm) + strlen($satir) || substr_count($y, '<url>') !== substr_count($sm, '<url>') + 8) $hata[] = 'sitemap.xml yeni hali dogrulanamadi; dokunulmadi';
      else { $e = yaz("$PUB/sitemap.xml", $y, 'sitemap.xml'); if ($e) $hata[] = "sitemap.xml: $e"; else $deg[] = 'sitemap.xml +8 adres'; }
    }
  }
  // ---------------- 4) uygulama: ya ucu birden ya hicbiri
  $SON = ['tr' => '"/blog/oteller/"]', 'en' => '"/en/blog/hotels/"]', 'de' => '"/de/blog/hotels/"]', 'ru' => '"/ru/blog/oteli/"]'];
  $J = []; foreach ($SON as $d => $o) $J[] = [$o, substr($o, 0, -1) . ',"' . $T['alt'][$d]['acenta'][0] . '","' . $T['alt'][$d]['surucu'][0] . '"]'];
  $aj = oku("$PUB/app/app.js"); $ai = oku("$PUB/app/i18n2.js"); $sw = oku("$PUB/app/sw.js");
  if ($aj === false || $ai === false || $sw === false) $hata[] = 'app/app.js, app/i18n2.js ya da app/sw.js yok/okunamiyor/yazilamiyor; uygulamaya dokunulmadi';
  else {
    $hj = hazirla($aj, $J);
    // i18n2.js: her dil satirinda mn7:"..." TAM 1 kez -> ardina mn8/mn9
    $yi = $ai; $ie = ''; $izaten = 0; $idegis = 0;
    foreach ($T['app_etiket'] as $d => $e2) {
      $ek = 'mn8:' . json_encode($e2[0], JSON_UNESCAPED_UNICODE) . ',mn9:' . json_encode($e2[1], JSON_UNESCAPED_UNICODE) . ',';
      if (preg_match_all('/^' . $d . ':\{.*$/m', $yi, $m) !== 1) { $ie = "i18n2.js: $d satiri tam 1 kez degil"; break; }
      $sat = $m[0][0];
      if (substr_count($sat, $ek) === 1 && substr_count($sat, 'mn8:') === 1 && substr_count($sat, 'mn9:') === 1) { $izaten++; continue; }
      if (strpos($sat, 'mn8:') !== false || strpos($sat, 'mn9:') !== false) { $ie = "i18n2.js: $d satirinda mn8/mn9 yarim var"; break; }
      if (preg_match_all('/mn7:"[^"\\\\]*",/', $sat, $m7) !== 1) { $ie = "i18n2.js: $d satirinda mn7 tam 1 kez degil"; break; }
      if (substr_count($yi, $sat) !== 1) { $ie = "i18n2.js: $d satiri benzersiz degil"; break; }
      $yi = str_replace($sat, str_replace($m7[0][0], $m7[0][0] . $ek, $sat), $yi); $idegis++;
    }
    $nd = count($T['app_etiket']);
    if ($ie === '' && $izaten !== $nd && $izaten !== 0) $ie = "i18n2.js: $izaten/$nd dil zaten ekli (yarim hal)";
    if ($hj[0] === 'zaten' && $ie === '' && $izaten === $nd) $zaten++;
    elseif ($hj[0] !== 'eski' || $ie !== '' || $idegis !== $nd) {
      $hata[] = 'uygulamaya dokunulmadi: app.js ' . ($hj[0] === 'hata' ? $hj[1] : $hj[0]) . ', i18n2.js ' . ($ie !== '' ? $ie : ($idegis === $nd ? 'eski' : 'zaten'));
    } elseif (preg_match_all('#var SHELL = "aav-shell-v(\d+)";#', $sw, $m) !== 1) $hata[] = 'app/sw.js: var SHELL = "aav-shell-vN"; tam 1 kez degil; uygulamaya dokunulmadi';
    else {
      $n = (int)$m[1][0]; $swy = str_replace($m[0][0], 'var SHELL = "aav-shell-v' . ($n + 1) . '";', $sw);
      $yapilan = [];
      foreach ([['app/app.js', $hj[1]], ['app/i18n2.js', $yi], ['app/sw.js', $swy]] as $x) {
        $e = yaz("$PUB/$x[0]", $x[1], $x[0]);
        if ($e) { foreach ($yapilan as $g) @copy("$BAK/$g", "$PUB/$g"); $hata[] = "$x[0]: $e; once yazilanlar yedekten geri kondu"; $yapilan = null; break; }
        $yapilan[] = $x[0];
      }
      if ($yapilan !== null) $deg[] = "app/app.js PG + app/i18n2.js mn8/mn9 ($nd dil) + app/sw.js (aav-shell-v$n -> v" . ($n + 1) . ')';
    }
  }
}
if ($IS === 'yama') {
  // ---------------- 5) ana sayfalar (4 dil): alt bilginin hemen USTUNE "Is ortagimiz olun" bolumu (partner/ana.json). Sayfanin geri kalani DEGISMEZ.
  $AN = json_decode((string)@file_get_contents(__DIR__ . '/ana.json'), true);
  if (!is_array($AN)) $hata[] = 'partner/ana.json okunamadi; ana sayfalara ve uygulama kartina dokunulmadi';
  else {
    $ad = 0;
    foreach ($AN['sayfalar'] as $rel => $d) {
      $s = oku("$PUB/$rel"); if ($s === false) { $hata[] = "$rel (ana sayfa) yok/okunamiyor; dokunulmadi"; continue; }
      $ni = substr_count($s, $AN['isaret']);
      if ($ni === 1 && substr_count($s, $AN['bolum'][$d]) === 1) { $zaten++; continue; }
      if ($ni > 1) { $hata[] = "$rel: is ortagi bolumu birden fazla; dokunulmadi"; continue; }
      if ($ni === 1) { // eski metin: yalniz bolumun kendisi (bas etiketi .. alt bilgiden onceki </section>) yeni metinle degisir
        $bas = '<section class="y-full" id="is-ortagi"'; $son = "</section>\n" . '<footer class="y-ft">';
        $i = strpos($s, $bas); $j = $i === false ? false : strpos($s, $son, $i);
        if (substr_count($s, $bas) !== 1 || $j === false || substr_count($s, $son) !== 1) { $hata[] = "$rel: eski is ortagi bolumunun sinirlari bulunamadi; dokunulmadi"; continue; }
        $eski = substr($s, $i, $j + strlen("</section>\n") - $i);
        $y = substr($s, 0, $i) . $AN['bolum'][$d] . substr($s, $j + strlen("</section>\n"));
        $bek = strlen($s) - strlen($eski) + strlen($AN['bolum'][$d]);
      } else {
        if (substr_count($s, $AN['capa']) !== 1) { $hata[] = "$rel: alt bilgi oncesi capa tam 1 kez degil (" . substr_count($s, $AN['capa']) . "); dokunulmadi"; continue; }
        $y = str_replace($AN['capa'], "</section>\n" . $AN['bolum'][$d] . '<footer class="y-ft">', $s);
        $bek = strlen($s) + strlen($AN['bolum'][$d]);
      }
      if (strlen($y) !== $bek || substr_count($y, $AN['isaret']) !== 1 || iz($y) !== iz($s) || substr_count($y, '<footer') !== substr_count($s, '<footer')) { $hata[] = "$rel: yeni hal dogrulanamadi; dokunulmadi"; continue; }
      $e = yaz("$PUB/$rel", $y, $rel); if ($e) $hata[] = "$rel: $e"; else $ad++;
    }
    if ($ad) $deg[] = "ana sayfa is ortagi bolumu $ad";
    // ---------------- 6) uygulama ana ekrani: fiyatlarin altina kucuk "Is Ortagimiz Olun" karti (app/index.html + app/app.js baglanti + app/i18n2.js pt0/pt1 + sw +1); ya hepsi ya hicbiri
    $P = $AN['app'];
    $xi = oku("$PUB/app/index.html"); $xj = oku("$PUB/app/app.js"); $xn = oku("$PUB/app/i18n2.js"); $xs = oku("$PUB/app/sw.js");
    if ($xi === false || $xj === false || $xn === false || $xs === false) $hata[] = 'app/index.html, app.js, i18n2.js ya da sw.js okunamiyor; uygulama kartina dokunulmadi';
    else {
      $ki = substr_count($xi, $P['isaret']); $kj = substr_count($xj, $P['js_yeni']); $kn = 0; $ne = '';
      $yn = $xn;
      foreach ($P['i18n']['pt0'] as $d => $v0) {
        $ek = 'pt0:' . json_encode($v0, JSON_UNESCAPED_UNICODE) . ',pt1:' . json_encode($P['i18n']['pt1'][$d], JSON_UNESCAPED_UNICODE) . ',';
        if (preg_match_all('/^' . $d . ':\{.*$/m', $yn, $m) !== 1) { $ne = "$d satiri tam 1 kez degil"; break; }
        $sat = $m[0][0];
        if (substr_count($sat, $ek) === 1) { $kn++; continue; }
        if (strpos($sat, 'pt0:') !== false || strpos($sat, 'pt1:') !== false) { $ne = "$d satirinda pt0/pt1 yarim"; break; }
        if (preg_match_all('/mn9:"[^"\\\\]*",/', $sat, $m9) !== 1) { $ne = "$d satirinda mn9 tam 1 kez degil (once menu adimi)"; break; }
        if (substr_count($yn, $sat) !== 1) { $ne = "$d satiri benzersiz degil"; break; }
        $yn = str_replace($sat, str_replace($m9[0][0], $m9[0][0] . $ek, $sat), $yn);
      }
      $nd = count($P['i18n']['pt0']);
      // kart var ama metni eski: yalniz kart blogu ve pt0/pt1 degerleri yenilenir (app.js zaten bagli)
      $gu = ''; $gn = $xn; $gi = '';
      if ($ki === 1 && $kj === 1 && $kn !== $nd) {
        foreach ($P['i18n']['pt0'] as $d => $v0) {
          $ek = 'pt0:' . json_encode($v0, JSON_UNESCAPED_UNICODE) . ',pt1:' . json_encode($P['i18n']['pt1'][$d], JSON_UNESCAPED_UNICODE) . ',';
          if (preg_match_all('/^' . $d . ':\{.*$/m', $gn, $m) !== 1) { $gu = "$d satiri tam 1 kez degil"; break; }
          $sat = $m[0][0];
          if (preg_match_all('/pt0:"(?:[^"\\\\]|\\\\.)*",pt1:"(?:[^"\\\\]|\\\\.)*",/', $sat, $mp) !== 1) { $gu = "$d satirinda eski pt0/pt1 tam 1 kez degil"; break; }
          if (substr_count($gn, $sat) !== 1) { $gu = "$d satiri benzersiz degil"; break; }
          $gn = str_replace($sat, str_replace($mp[0][0], $ek, $sat), $gn);
        }
        $kb = '  <section id="ptn" class="card">'; $ks = "  </section>\n";
        $i = strpos($xi, $kb); $j = $i === false ? false : strpos($xi, $ks, $i);
        if ($gu === '' && (substr_count($xi, $kb) !== 1 || $j === false)) $gu = 'eski kart blogunun sinirlari bulunamadi';
        if ($gu === '') $gi = substr($xi, 0, $i) . $P['kart'] . substr($xi, $j + strlen($ks));
        if ($gu === '' && (substr_count($gi, $P['isaret']) !== 1 || substr_count($gi, $P['kart']) !== 1)) $gu = 'yeni kart dogrulanamadi';
      }
      if ($ki === 1 && $kj === 1 && $kn === $nd) $zaten++;
      elseif ($ki === 1 && $kj === 1 && $gu === '' && preg_match_all('#var SHELL = "aav-shell-v(\d+)";#', $xs, $m) === 1) {
        $n = (int)$m[1][0]; $ys = str_replace($m[0][0], 'var SHELL = "aav-shell-v' . ($n + 1) . '";', $xs);
        $yapilan = [];
        foreach ([['app/index.html', $gi], ['app/i18n2.js', $gn], ['app/sw.js', $ys]] as $x) {
          $e = yaz("$PUB/$x[0]", $x[1], $x[0]);
          if ($e) { foreach ($yapilan as $g) @copy("$BAK/$g", "$PUB/$g"); $hata[] = "$x[0]: $e; once yazilanlar yedekten geri kondu"; $yapilan = null; break; }
          $yapilan[] = $x[0];
        }
        if ($yapilan !== null) $deg[] = "uygulama karti metni yenilendi (app/index.html + i18n2 pt0/pt1 $nd dil + sw aav-shell-v$n -> v" . ($n + 1) . ')';
      }
      elseif ($ki !== 0 || $kj !== 0 || $kn !== 0 || $ne !== '') $hata[] = "uygulama kartina dokunulmadi: yarim hal ya da capa sorunu (index $ki, app.js $kj, i18n2 $kn/$nd" . ($ne !== '' ? ", $ne" : '') . ($gu !== '' ? ", $gu" : '') . ')';
      elseif (substr_count($xi, $P['capa']) !== 1 || substr_count($xj, $P['js_eski']) !== 1) $hata[] = 'uygulama kartina dokunulmadi: app/index.html ya da app.js capasi tam 1 kez degil';
      elseif (preg_match_all('#var SHELL = "aav-shell-v(\d+)";#', $xs, $m) !== 1) $hata[] = 'app/sw.js: SHELL tam 1 kez degil; uygulama kartina dokunulmadi';
      else {
        $yi = str_replace($P['capa'], substr($P['capa'], 0, -strlen("</main>")) . $P['kart'] . '</main>', $xi);
        $yj = str_replace($P['js_eski'], $P['js_yeni'], $xj);
        $n = (int)$m[1][0]; $ys = str_replace($m[0][0], 'var SHELL = "aav-shell-v' . ($n + 1) . '";', $xs);
        $yapilan = [];
        foreach ([['app/index.html', $yi], ['app/app.js', $yj], ['app/i18n2.js', $yn], ['app/sw.js', $ys]] as $x) {
          $e = yaz("$PUB/$x[0]", $x[1], $x[0]);
          if ($e) { foreach ($yapilan as $g) @copy("$BAK/$g", "$PUB/$g"); $hata[] = "$x[0]: $e; once yazilanlar yedekten geri kondu"; $yapilan = null; break; }
          $yapilan[] = $x[0];
        }
        if ($yapilan !== null) $deg[] = "uygulama karti (app/index.html + app.js + i18n2 pt0/pt1 $nd dil + sw aav-shell-v$n -> v" . ($n + 1) . ')';
      }
    }
  }
}
$ozet = "$IS: degisen " . implode(', ', $deg) . ", zaten $zaten" . ($sa ? ", alt bilgisiz atlanan $sa" : '');
echo $ozet . ($hata ? ', HATA ' . count($hata) : '') . "\n";
foreach (array_slice($hata, 0, 20) as $h) echo "HATA $h\n";
exit($hata ? 2 : 0);
