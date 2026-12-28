<?php
// Antalya Airport VIP – sayfalarda yazılı fiyatları rezervasyon formunun güncel fiyatlarıyla aynı yapar (sahibin isteği 2026-12-28).
// Yönetim paneli > Fiyat ayarları değişince isler-zamanli.php (cPanel Cron, dakikada bir) bunu fark eder ve 14 dildeki tüm sayfaları günceller:
//   bölge/otel kartları ve tablolar (data-fb), SSS cevapları, "X ile Y arasında fiyat farkı var mı?" cümlesi (aynı / neredeyse / farklı), Google açıklaması (meta),
//   JSON-LD (offers + metin), ek hizmet fiyatları (bebek koltuğu, bira…; data-ex). Fiyat hesabına, forma, panellere, kayıtlara DOKUNMAZ; yalnız okur.
// Yer tanıma eski fiyata değil sayfa türüne ve sıraya bakar; sayı beklenenden farklıysa o sayfanın düz yazısına dokunulmaz, günlüğe yazılır.
// Tarayıcıdan açılınca boş sayfadır. Veri: aav-fiyat-veri.php (üretici kaynak/fiyat-sayfa/veri.py). Günlük: aav-veri/fiyat-sayfa/gunluk.txt
if (defined('AAV_FIYAT_SAYFA')) return;
define('AAV_FIYAT_SAYFA', 1);
const AFS_SURUM = 1;            // sayfa kuralı değişince artırılır: bir sonraki dakikada tüm sayfalar yeniden işlenir
const AFS_TAM = 3600;           // harita verisi değişmiş olabilir: fiyatlar en az saatte bir yeniden hesaplanıp karşılaştırılır
const AFS_TEKRAR = 1800;        // hata olursa bir sonraki deneme
const AFS_FY = '(?<![\d.,])(\d{1,3}(?:\.\d{3})+|\d{1,6}) TL';
const AFS_EX = array('baby', 'beer', 'redbull', 'flower', 'champ');

function afs_veri() { static $V = null; if ($V === null) $V = require __DIR__ . '/aav-fiyat-veri.php'; return $V; }
function afs_tl($n) { return number_format($n, 0, ',', '.') . ' TL'; }

// ------------------------------------------------------------ güncel fiyatlar: array('b' => ad => (p13, p46, psp), 'ex' => ad => (fiyat, ücretsiz adet)) ya da null
// Önce formun da kullandığı herkese açık servis (harita.php); yanıt vermezse aynı hesabı yapan sunucu işlevleri (aav-harita.php yüklüyse).
function afs_fiyatlar(&$kaynak = '') {
  $V = afs_veri(); $B = array(); $kaynak = 'http';
  foreach (array_chunk($V['bolge'], 20, true) as $P) {
    $ids = array(); foreach ($P as $id) $ids[] = 'b:' . $id;
    $j = afs_get('islem=liste&ids=' . rawurlencode(implode(',', $ids))); if (!$j) break;
    foreach ($P as $ad => $id) { $g = $j['f']['b:' . $id] ?? null; $B[$ad] = is_array($g) ? array($g['p13'] ?? 0, $g['p46'] ?? 0, $g['psp'] ?? 0) : null; }
  }
  if (count($B) === count($V['bolge'])) { $j = afs_get('islem=ayar'); $F = afs_dogru($B, $j['ekstra'] ?? null); if ($F) return $F; }
  if (!function_exists('av_guzergah') || !function_exists('av_fiyatAyar')) return null;
  $B = array(); $kaynak = 'islev';
  foreach ($V['bolge'] as $ad => $id) { $g = av_guzergah('ayt', 'b:' . $id, 'vito', 1); $B[$ad] = is_array($g) ? array($g['p13'] ?? 0, $g['p46'] ?? 0, $g['psp'] ?? 0) : null; }
  $A = av_fiyatAyar(); return afs_dogru($B, $A['ekstra'] ?? null);
}
function afs_get($q) {
  $u = getenv('AFS_HARITA'); if (!is_string($u) || !preg_match('#^http://127\.0\.0\.1:\d+/#', $u)) $u = 'https://antalyaairportvip.com/harita.php'; // ortam değişkeni yalnız yerel deneme için
  $u .= '?' . $q . '&_=' . time() . mt_rand(); $k = 0; $g = ''; // & _: ara bellekteki eski yanıt gelmesin
  if (function_exists('curl_init')) {
    $c = curl_init($u); curl_setopt_array($c, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 20, CURLOPT_USERAGENT => 'AntalyaAirportVIP-Fiyat'));
    $g = (string)curl_exec($c); $k = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c);
  }
  if ($k !== 200) $g = (string)@file_get_contents($u, false, stream_context_create(array('http' => array('timeout' => 20, 'header' => "User-Agent: AntalyaAirportVIP-Fiyat\r\n"))));
  $j = json_decode($g, true); return is_array($j) ? $j : null;
}
function afs_dogru($B, $E) { // tek bir değer bile eksik ya da akıl dışıysa null: hiçbir sayfaya dokunulmaz
  foreach (afs_veri()['bolge'] as $ad => $id) {
    if (!isset($B[$ad]) || !is_array($B[$ad]) || count($B[$ad]) !== 3) return null;
    foreach ($B[$ad] as $i => $v) { if (!is_numeric($v) || $v < 100 || $v > 200000) return null; $B[$ad][$i] = (int)round($v); }
  }
  if (!is_array($E)) return null; $X = array();
  foreach (AFS_EX as $k) { $e = $E[$k] ?? null; if (!is_array($e) || !isset($e[0]) || !is_numeric($e[0]) || $e[0] < 0 || $e[0] > 200000) return null; $X[$k] = array((int)round($e[0]), (int)($e[1] ?? 0)); }
  ksort($B); return array('b' => $B, 'ex' => $X);
}
// t: "Belek:p13", "Belek:p13x2", "x:baby", "x:baby:3" (3 adedin tutarı; ücretsiz adet düşülür)
function afs_deger($F, $t) {
  $p = explode(':', $t);
  if ($p[0] === 'x') { $e = $F['ex'][$p[1]]; return isset($p[2]) ? max(0, (int)$p[2] - $e[1]) * $e[0] : $e[0]; }
  $k = array('p13' => 0, 'p46' => 1, 'psp' => 2)[str_replace('x2', '', $p[1])]; return $F['b'][$p[0]][$k] * (substr($p[1], -2) === 'x2' ? 2 : 1);
}
function afs_span($F, $t) {
  $p = explode(':', $t); $y = afs_tl(afs_deger($F, $t));
  return $p[0] === 'x' ? '<span data-ex="' . $p[1] . (isset($p[2]) ? ':' . $p[2] : '') . '">' . $y . '</span>' : '<span data-fb="' . $p[0] . '" data-fk="' . $p[1] . '">' . $y . '</span>';
}
function afs_kars($F, $K, $M, $span) { // karşılaştırma sorusunun cevabı
  $c = $K[1]; $a = $F['b'][$M][0]; $b = $F['b'][$c][0]; $f = abs($a - $b); $m = $K[$f === 0 ? 2 : ($f <= 150 ? 3 : 4)];
  return strtr($m, $span ? array('{a}' => afs_span($F, "$M:p13"), '{c}' => afs_span($F, "$c:p13")) : array('{a}' => afs_tl($a), '{c}' => afs_tl($b)));
}

// ------------------------------------------------------------ sayfa planı: düz yazı fiyatlarının sırası
// govde: sırayla beklenen fiyatlar (işaretlenmişse 0 tane), meta: her açıklamada, ld: metin fiyatı olan her JSON-LD bloğunda, offers: "price" alanları
function afs_plan($rel, $s, $F) {
  $d = explode('/', $rel); $n = count($d); $dil = isset(afs_veri()['kars'][$d[0]]) && $n > 1 ? $d[0] : 'tr'; $ad = $d[$n - 1];
  $ilk = preg_match('~data-fb="([^"]*)"~', $s, $m) ? $m[1] : '';
  if (preg_match('~data-fb="([^"]*)" data-fk="p13x2"~', $s, $m) && isset(afs_veri()['kars'][$dil][$m[1]])) { $M = $m[1]; $D = array("$M:p13", "$M:p46", "$M:psp", "$M:p13x2");
    return array('tur' => 'bolge', 'M' => $M, 'dil' => $dil, 'govde' => $D, 'meta' => array("$M:p13", "$M:p46"), 'ld' => $D, 'offers' => $M); }
  $q = implode('/', array_slice($d, 0, -1));
  if ($ad === 'index.html' && ($n === 1 || ($n === 2 && $dil !== 'tr'))) return array('tur' => 'ana', 'govde' => array('x:baby'), 'meta' => array(), 'ld' => array('x:baby'), 'offers' => '');
  if (in_array($rel, array('hakkimizda/cocukla-yolculuk.html', 'en/about-us/travelling-with-children.html', 'de/ueber-uns/reisen-mit-kindern.html', 'ru/o-nas/poezdka-s-detmi.html'), true))
    return array('tur' => 'cocuk', 'govde' => array('x:baby', 'x:baby', 'x:baby:2', 'x:baby:2', 'x:baby:3', 'x:baby'), 'meta' => array('x:baby'), 'ld' => array('x:baby'), 'offers' => '');
  if (in_array($rel, array('hakkimizda/arac-ici-ikram.html', 'en/about-us/onboard-refreshments.html', 'de/ueber-uns/getraenke-an-bord.html', 'ru/o-nas/napitki-v-salone.html'), true))
    return array('tur' => 'ikram', 'govde' => array('x:beer', 'x:redbull', 'x:flower', 'x:champ', 'x:redbull:2', 'x:beer:2'), 'meta' => array(), 'ld' => array(), 'offers' => '');
  if (in_array($q, array('blog/oteller', 'en/blog/hotels', 'de/blog/hotels', 'ru/blog/oteli'), true) && isset($F['b'][$ilk])) {
    if ($ad === 'index.html') { // "fiyatlar … TL'den başlar": sayfadaki bölgelerin en ucuzu
      preg_match_all('~data-fb="([^"]*)"~', $s, $m); $uc = ''; foreach (array_unique($m[1]) as $x) if (isset($F['b'][$x]) && ($uc === '' || $F['b'][$x][0] < $F['b'][$uc][0])) $uc = $x;
      return array('tur' => 'otel-ana', 'govde' => array("$uc:p13"), 'meta' => array(), 'ld' => array(), 'offers' => ''); }
    return array('tur' => 'otel', 'govde' => array("$ilk:p13", "$ilk:p13"), 'meta' => array("$ilk:p13"), 'ld' => array("$ilk:p13"), 'offers' => $ilk); }
  return array('tur' => 'diger', 'govde' => array(), 'meta' => array(), 'ld' => array(), 'offers' => '');
}

// ------------------------------------------------------------ tek sayfa: yeni metin; $not = tanınmayan yer (düz yazı kısmına dokunulmaz)
function afs_sayfa($rel, $s, $F, &$not) {
  $not = ''; $eski = $s;
  // 1) işaretli yerler: data-fb (bölge fiyatı), data-ex (ek hizmet)
  $s = preg_replace_callback('~(<(\w+)\b[^>]*\bdata-fb="([^"]*)" data-fk="((?:p13|p46|psp)(?:x2)?)"[^>]*>)([^<]*)(?=</\2>)~', function ($m) use ($F, &$not) {
    if (!isset($F['b'][$m[3]]) || !preg_match('~^\s*[\d.]+ TL\s*$~', $m[5])) { $not = 'data-fb ' . $m[3]; return $m[0]; } return $m[1] . afs_tl(afs_deger($F, "$m[3]:$m[4]")); }, $s);
  $s = preg_replace_callback('~(<span data-ex="([a-z]+)((?::\d+)?)">)([^<]*)(?=</span>)~', function ($m) use ($F, &$not) {
    if (!isset($F['ex'][$m[2]])) { $not = 'data-ex ' . $m[2]; return $m[0]; } return $m[1] . afs_tl(afs_deger($F, "x:$m[2]$m[3]")); }, $s);
  $isaretli = $s; $P = afs_plan($rel, $isaretli, $F); $hata = function ($n) use (&$not, $isaretli) { $not = $n; return $isaretli; };
  // 2) sayfayı script/style ve metin parçalarına ayır; karşılaştırma cevabı önce yeniden yazılır
  $kb = $kl = null;
  if ($P['tur'] === 'bolge') { $K = afs_veri()['kars'][$P['dil']][$P['M']]; $j = function ($x) { return substr(json_encode(html_entity_decode($x, ENT_QUOTES | ENT_HTML5, 'UTF-8'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 1, -1); };
    $kb = '~(<summary>' . preg_quote($K[0], '~') . '</summary>\s*<p>)(.*?)(?=</p>)~s'; $kl = '~("name":\s*"' . preg_quote($j($K[0]), '~') . '",\s*"acceptedAnswer":\s*\{\s*"@type":\s*"Answer",\s*"text":\s*")((?:[^"\\\\]|\\\\.)*)(?=")~s';
    $s = preg_replace_callback($kb, function ($m) use ($F, $K, $P) { return $m[1] . afs_kars($F, $K, $P['M'], true); }, $s, -1, $n1);
    $s = preg_replace_callback($kl, function ($m) use ($F, $K, $P, $j) { return $m[1] . $j(afs_kars($F, $K, $P['M'], false)); }, $s, -1, $n2);
    if ($n1 !== 1 || $n2 !== 1) return $hata("karsilastirma sorusu govde $n1, json-ld $n2"); }
  $L = preg_split('~(<script\b.*?</script>|<style\b.*?</style>)~s', $s, -1, PREG_SPLIT_DELIM_CAPTURE); $bg = false; $sn = 0; $of = 0; $ldn = 0; $hm = '';
  $sira = function ($plan, $metin, $span) use ($F, &$hm) { $i = 0; // $metin'deki fiyatları plana göre sırayla yaz; sayı tutmazsa $hm
    $y = preg_replace_callback('~' . AFS_FY . '~', function ($m) use ($plan, $F, $span, &$i) { $t = $plan[$i] ?? null; $i++; return $t === null ? $m[0] : ($span ? afs_span($F, $t) : afs_tl(afs_deger($F, $t))); }, $metin);
    if ($i !== count($plan)) $hm = "$i fiyat, beklenen " . count($plan); return $y; };
  $duz = array(); // gövdede işaretsiz fiyatların yeri: (parça, konum, uzunluk)
  foreach ($L as $i => $x) {
    if ($i % 2) { if (strncmp($x, '<script', 7) || strpos($x, 'application/ld+json') === false) continue;
      if (preg_match_all('~"price":\s*"?\d~', $x)) { $o = 0; $k = array('p13', 'p46', 'psp');
        if ($P['offers'] === '') return $hata('beklenmeyen offers');
        $x = preg_replace_callback('~("price":\s*"?)(\d+)~', function ($m) use ($F, $P, $k, &$o) { $n = $o++; return $m[1] . ($n < 3 ? afs_deger($F, $P['offers'] . ':' . $k[$n]) : $m[2]); }, $x);
        if ($o !== 3) return $hata("offers $o"); $of++; }
      $m = null; $g = $kl && preg_match($kl, $x, $m, PREG_OFFSET_CAPTURE) ? array($m[2][1], strlen($m[2][0])) : array(strlen($x), 0); // karşılaştırma cevabı sayılmaz
      $a = substr($x, 0, $g[0]); $b = substr($x, $g[0], $g[1]); $c = substr($x, $g[0] + $g[1]);
      if (preg_match('~' . AFS_FY . '~', $a . '|' . $c)) { $y = $sira($P['ld'], $a . "\x01" . $c, false); if ($hm) return $hata("json-ld $hm"); list($a, $c) = explode("\x01", $y); $x = $a . $b . $c; $ldn++; }
      $L[$i] = $x; continue; }
    $bas = 0; if (!$bg) { $p = strpos($x, '<body'); $kafa = $p === false ? $x : substr($x, 0, $p); $bas = strlen($kafa); if ($p !== false) $bg = true;
      $kafa = preg_replace_callback('~<meta\b[^>]*>~', function ($m) use ($sira, $P) { return preg_match('~' . AFS_FY . '~', $m[0]) ? $sira($P['meta'], $m[0], false) : $m[0]; }, $kafa);
      if ($hm) return $hata("meta $hm"); $x = $L[$i] = $kafa . substr($x, $bas); $bas = strlen($kafa); if (!$bg) continue; }
    if (preg_match_all('~<(\w+)[^>]*\bdata-(?:fb|ex|tp)="[^"]*"[^>]*>[^<]*</\1>|<[^>]*>|' . AFS_FY . '~', $x, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE, $bas))
      foreach ($m as $t) if (isset($t[2]) && $t[2][1] >= 0) $duz[] = array($i, $t[0][1], strlen($t[0][0]));
  }
  if ($duz && count($duz) !== count($P['govde'])) return $hata('govde ' . count($duz) . ' fiyat, beklenen 0 ya da ' . count($P['govde']));
  for ($n = count($duz) - 1; $n >= 0; $n--) { list($i, $p, $u) = $duz[$n]; $L[$i] = substr_replace($L[$i], afs_span($F, $P['govde'][$n]), $p, $u); }
  $s = implode('', $L);
  // 3) son denetim: fiyat rakamları, işaretler ve karşılaştırma cevabı dışında tek bayt bile değişmemeli
  $N = function ($x) use ($kb, $kl) { if ($kb) { $x = preg_replace($kb, '$1', $x); $x = preg_replace($kl, '$1', $x); }
    $x = preg_replace('~<span data-(?:fb="[^"]*" data-fk="[^"]*"|ex="[^"]*")>([^<]*)</span>~', '$1', $x); return preg_replace(array('~[\d.]+ TL~', '~("price":\s*"?)\d+~'), array('# TL', '$1#'), $x); };
  if ($s === '' || $N($eski) !== $N($s)) return $hata('son denetim tutmadi');
  return $s;
}

// ------------------------------------------------------------ tüm sayfalar
function afs_dosyalar($pub) { // app/, yedek klasörleri, partner uygulamaları hariç: yalnız herkese açık site sayfaları
  $L = glob("$pub/*.html") ?: array(); $K = array('blog', 'hakkimizda', 'turlar'); foreach (array_keys(afs_veri()['kars']) as $d) if ($d !== 'tr') $K[] = $d;
  foreach ($K as $k) { if (!is_dir("$pub/$k") || is_link("$pub/$k")) continue;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$pub/$k", FilesystemIterator::SKIP_DOTS)) as $f) { $n = $f->getFilename(); if (substr($n, -5) === '.html') $L[] = $f->getPathname(); elseif (strpos($n, '.html.afs-yeni.') && $f->getMTime() < time() - 3600) @unlink($f->getPathname()); } } // yarım kalan geçici dosya silinir
  sort($L); return $L;
}
function afs_uygula($pub, $F) {
  $o = array('sayfa' => 0, 'degisen' => 0, 'hata' => 0, 'tanimadi' => 0, 'not' => array());
  foreach (afs_dosyalar($pub) as $f) {
    if (is_link($f) || !is_readable($f)) continue; $s = @file_get_contents($f); if (!is_string($s) || strpos($s, ' TL') === false) continue;
    $rel = substr($f, strlen($pub) + 1); $o['sayfa']++; $not = ''; $y = afs_sayfa($rel, $s, $F, $not);
    if ($not !== '') { $o['tanimadi']++; if (count($o['not']) < 5) $o['not'][] = "$rel: $not"; }
    if (!is_string($y) || $y === $s) continue;
    $t = $f . '.afs-yeni.' . getmypid();
    if (@file_put_contents($t, $y) !== strlen($y) || md5_file($t) !== md5($y)) { @unlink($t); $o['hata']++; if (count($o['not']) < 5) $o['not'][] = "$rel: yazilamadi"; continue; }
    @chmod($t, fileperms($f) & 0777); clearstatcache(true, $f);
    if (md5_file($f) !== md5($s) || !@rename($t, $f)) { @unlink($t); $o['hata']++; if (count($o['not']) < 5) $o['not'][] = "$rel: bu arada degisti ya da yerine konamadi"; continue; } // güncelleme (deploy) araya girdiyse onun hali kalır
    $o['degisen']++;
  }
  return $o;
}
function afs_dir() { // aav-veri/fiyat-sayfa (public_html'in dışında)
  if (function_exists('av_alt')) return (string)av_alt('fiyat-sayfa');
  $v = dirname(__DIR__) . '/aav-veri'; if (!is_dir($v)) return ''; $d = $v . '/fiyat-sayfa'; return is_dir($d) || @mkdir($d, 0700) ? $d : '';
}
function afs_yaz($m) { $d = afs_dir(); if ($d === '') return; $f = $d . '/gunluk.txt'; $e = (string)@file_get_contents($f); @file_put_contents($f, substr($e, -30000) . date('Y-m-d H:i:s') . ' ' . $m . "\n", LOCK_EX); }

// Dönüş '' = iş yok, 'harita' = fiyat servisi yanıt vermedi, aav-harita.php yüklenip yeniden çağrılmalı.
// Her dakika (cron): ayar dosyası değişmediyse ve son tam karşılaştırma bir saatten yeniyse hemen biter. $zorla = güncelleme (deploy) sonrası.
function afs_zaman($pub, $zorla = false) {
  $d = afs_dir(); if ($d === '') return 'HATA: veri klasoru yok'; $z = time();
  $kh = @fopen($d . '/kilit', 'c'); if (!$kh) return 'HATA: kilit acilamadi';
  for ($i = 0; !@flock($kh, LOCK_EX | LOCK_NB); $i++) { if (!$zorla || $i >= 240) { fclose($kh); return 'mesgul'; } sleep(1); }
  $sf = $d . '/durum.json'; $D = json_decode((string)@file_get_contents($sf), true); if (!is_array($D)) $D = array();
  $a = dirname($d) . '/fiyat-ayar.json'; clearstatcache(); $dz = $a !== '' && is_file($a) ? filemtime($a) . ':' . filesize($a) : 'yok';
  $hatali = !empty($D['hata']); $bos = !$zorla && ($D['dosya'] ?? '') === $dz && ($D['surum'] ?? 0) === AFS_SURUM && $z - (int)($D['tam'] ?? 0) < ($hatali ? AFS_TEKRAR : AFS_TAM);
  if ($bos) { fclose($kh); return ''; }
  $K = ''; $F = afs_fiyatlar($K); if (!$F && !function_exists('av_guzergah') && is_file(__DIR__ . '/aav-harita.php')) { fclose($kh); return 'harita'; } // çağıran aav-harita.php'yi yükleyip yeniden dener
  $yaz = function ($x) use ($sf) { $t = $sf . '.yeni'; if (@file_put_contents($t, json_encode($x)) !== false) @rename($t, $sf); };
  if (!$F) { $yaz(array('hata' => 1, 'tam' => $z, 'dosya' => $dz, 'surum' => AFS_SURUM, 'imza' => '')); afs_yaz($m = 'HATA: guncel fiyatlar alinamadi; sayfalara dokunulmadi'); fclose($kh); return $m; }
  $im = md5(json_encode($F) . AFS_SURUM . md5_file(__DIR__ . '/aav-fiyat-veri.php'));
  if (!$zorla && !$hatali && ($D['imza'] ?? '') === $im) { $yaz(array('tam' => $z, 'dosya' => $dz, 'surum' => AFS_SURUM, 'imza' => $im)); fclose($kh); return ''; }
  @set_time_limit(900); $o = afs_uygula($pub, $F); $y = array('tam' => $z, 'dosya' => $dz, 'surum' => AFS_SURUM, 'imza' => $im); if ($o['hata']) $y['hata'] = 1; $yaz($y);
  $m = ($o['hata'] ? 'HATA' : 'tamam') . ": fiyatli sayfa {$o['sayfa']}, guncellenen {$o['degisen']}, yazilamayan {$o['hata']}, taninmayan {$o['tanimadi']}, sure " . (time() - $z) . " sn, kaynak $K" . ($o['not'] ? ' | ' . implode(' | ', $o['not']) : '');
  afs_yaz($m); fclose($kh); return $m;
}
