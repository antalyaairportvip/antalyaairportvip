<?php
/* Bolge sayfasi metni (sahibin istegi 2026-12-29; ilk bolge Alanya, 4 dil). php bolge-metin/uygula.php <public_html> <yedek klasoru>   (bolge-metin-calistir.sh, HER deploy'da, idempotent)
   Veri: bolge-metin/dosya/<bolge>.json (uretici kaynak/bolge-metin/olustur.py, metin kaynak/bolge-metin/<bolge>.json).
   cift [eski, yeni, adet]: eski parca tam 'adet' kez varsa (adet 0: kac tane varsa hepsi) yenisi yazilir, yoksa ve yenisi yerindeyse zaten. blok: <!--bolge-metin--> kapali kutular; ilk seferde 'eski' parcanin yerine girer, sonra yalniz metni degistiyse yenilenir.
   Blok icindeki fiyatlar (data-fb) fiyat-sayfa ile guncellenir: karsilastirmada yok sayilir, yenilemede sayfadaki guncel fiyat korunur.
   Sayfa basina HEPSI YA DA HICBIRI. Rezervasyon formu (tek alt yazi satiri disinda), baslik, adres, fiyat hesabi, app.js/data.js, PHP, paneller DEGISMEZ. Degisen sayfanin sitemap.xml tarihi yenilenir. Cikis: 0 sorunsuz, 2 hata, 3 kullanim. */
error_reporting(E_ALL); ini_set('display_errors', '1');
if ($argc < 3) { echo "kullanim: php uygula.php PUBLIC_HTML YEDEK\n"; exit(3); }
$PUB = rtrim($argv[1], '/'); $BAK = rtrim($argv[2], '/');
$BAS = '<!--bolge-metin-->'; $SON = '<!--/bolge-metin-->'; $FB = '~(<span data-fb="([^"]*)" data-fk="([^"]*)">)([^<]*)(?=</span>)~';
function yaz($rel, $eski, $yeni) {
  global $PUB, $BAK; $f = "$PUB/$rel"; $y = "$BAK/$rel"; $t = "$f.bolge-metin-yeni." . getmypid();
  if (!is_dir(dirname($y))) @mkdir(dirname($y), 0700, true);
  if (!@copy($f, $y) || md5_file($y) !== md5($eski)) return 'yedek alinamadi';
  if (@file_put_contents($t, $yeni) !== strlen($yeni) || md5_file($t) !== md5($yeni)) { @unlink($t); return 'gecici dosya yazilamadi'; }
  @chmod($t, fileperms($f) & 0777); if (!@rename($t, $f)) { @unlink($t); return 'yerine konamadi'; }
  clearstatcache(); if (md5_file($f) !== md5($yeni)) { @copy($y, $f); return 'diskte dogrulanamadi, eskisi geri kondu'; }
  return '';
}
function ld($s) { preg_match_all('~<script[^>]*type="application/ld\+json"[^>]*>(.*?)</script>~is', $s, $m); foreach ($m[1] as $j) if (json_decode($j) === null) return -1; return count($m[1]); }
function form($s) { $a = strpos($s, 'id="rezervasyon"'); $i = strpos($s, 'id="hhot-t"'); return $a === false || $i === false || $a > $i ? '' : md5(preg_replace('~<p class="sub"[^>]*>[^<]*</p>~', '', substr($s, $a, $i - $a), 1)); }
function kafa($s) { return md5(preg_replace('~<script type="application/ld\+json">.*?</script>~s', '', substr($s, 0, (int)strpos($s, '<body')))); }
$hata = []; $n = ['degisti' => 0, 'zaten' => 0]; $deg = [];
foreach (glob(__DIR__ . '/dosya/*.json') ?: [] as $jf) {
  $T = json_decode((string)@file_get_contents($jf), true); if (!is_array($T) || empty($T['sayfalar'])) { $hata[] = basename($jf) . ' okunamadi'; continue; }
  foreach ($T['sayfalar'] as $rel => $P) {
    $f = "$PUB/$rel"; $b = $P['blok']; $h = '';
    if (!is_file($f) || is_link($f) || !is_writable($f)) { $hata[] = "$rel yok/yazilamiyor"; continue; }
    if (strncmp($b, $BAS, strlen($BAS)) || substr($b, -strlen($SON)) !== $SON) { $hata[] = "$rel: blok bozuk"; continue; }
    $s = $y = (string)file_get_contents($f);
    $fy = []; if (preg_match_all($FB, $s, $m, PREG_SET_ORDER)) foreach ($m as $x) if (preg_match('~^[\d.]+ TL$~', $x[4])) $fy["$x[2]|$x[3]"] = $x[4];
    $b = preg_replace_callback($FB, function ($x) use ($fy) { return $x[1] . ($fy["$x[2]|$x[3]"] ?? $x[4]); }, $b);
    $v = substr_count($y, $BAS); // once blok: icinde de "faq" kutulari var, SSS sayimini etkilemesin
    foreach ($P['cift'] as $i => $c) { $k = substr_count($y, $c[0]) - substr_count($y, $c[1]) * substr_count($c[1], $c[0]); // yeni parca eskisini iceriyorsa ikinci kez eklenmez
      if ($k === $c[2] || ($c[2] === 0 && $k > 0)) $y = str_replace($c[0], $c[1], $y); elseif ($k !== 0 || substr_count($y, $c[1]) < $c[2]) { $h = 'parca ' . ($i + 1) . " eski $k kez"; break; } }
    if ($h === '') { $k = substr_count($y, $P['eski']);
      if ($v === 0 && $k === 1) $y = str_replace($P['eski'], $b, $y);
      elseif ($v === 1 && $k === 0 && substr_count($y, $SON) === 1 && strpos($y, $SON) > strpos($y, $BAS)) { $i = strpos($y, $BAS); $y = substr($y, 0, $i) . $b . substr($y, strpos($y, $SON) + strlen($SON)); }
      else $h = "blok yeri $v/$k"; }
    if ($h === '' && $y === $s) { $n['zaten']++; continue; }
    if ($h === '' && (ld($s) < 1 || ld($y) !== ld($s))) $h = 'JSON-LD dogrulanamadi';
    if ($h === '' && (form($s) === '' || form($s) !== form($y))) $h = 'form degisecekti';
    if ($h === '' && kafa($s) !== kafa($y)) $h = 'sayfa basligi bolumu degisecekti';
    if ($h === '') $h = yaz($rel, $s, $y);
    if ($h !== '') { $hata[] = "$rel: $h; dokunulmadi"; continue; }
    $n['degisti']++; $deg[] = $rel;
  }
}
$sm = 0;
if ($deg && is_file("$PUB/sitemap.xml") && is_writable("$PUB/sitemap.xml")) { $r = $y = (string)file_get_contents("$PUB/sitemap.xml");
  foreach ($deg as $rel) { $y2 = preg_replace('~(<loc>https://antalyaairportvip\.com/' . preg_quote($rel, '~') . '</loc>\s*<lastmod>)\d{4}-\d\d-\d\d(?=</lastmod>)~', '${1}' . date('Y-m-d'), $y, -1, $k); if ($k === 1) { $y = $y2; $sm++; } else $hata[] = "sitemap.xml: $rel $k kez"; }
  if (strlen($y) === strlen($r) && $y !== $r) { $h = yaz('sitemap.xml', $r, $y); if ($h) $hata[] = "sitemap.xml: $h"; }
}
echo "bolge metni: degisti {$n['degisti']}, zaten {$n['zaten']}, sitemap tarihi $sm, hata " . count($hata) . "\n";
foreach ($hata as $h) echo "HATA $h\n";
exit($hata ? 2 : 0);
