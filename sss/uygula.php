<?php
/* Ana sayfa "Sikca sorulan sorular" (sahibin istegi 2026-12-29): 14 ana sayfada kutular KAPALI gelir (dokununca acilir) ve 7 soru 9'a tamamlanir (3 sutunda son sira bos kalmaz).
   php sss/uygula.php <public_html> <yedek klasoru>   (sss-calistir.sh, HER deploy'da, idempotent)
   Yeni iki soru sss/metin.json'dan gelir: "para" 2. sorudan, "gece" 3. sorudan sonra; ayni iki soru FAQPage JSON-LD'ye de ayni yere yazilir (gorunen metin = JSON-LD). Metni degisen soru yenilenir.
   Yalniz #sss basligi altindaki kutu ve FAQPage blogu degisir; sayfanin kalani bayt bayt AYNI. Capalar tutmazsa sayfaya dokunulmaz, HATA. Cikis: 0 sorunsuz, 2 hata, 3 kullanim. */
error_reporting(E_ALL); ini_set('display_errors', '1');
if ($argc < 3) { echo "kullanim: php uygula.php PUBLIC_HTML YEDEK\n"; exit(3); }
$PUB = rtrim($argv[1], '/'); $BAK = rtrim($argv[2], '/');
$M = json_decode((string)@file_get_contents(__DIR__ . '/metin.json'), true);
if (!is_array($M) || count($M) < 14) { echo "HATA metin.json okunamadi; dokunulmadi\n"; exit(2); }
function yaz($rel, $eski, $yeni) {
  global $PUB, $BAK; $f = "$PUB/$rel"; $y = "$BAK/$rel"; $t = "$f.sss-yeni." . getmypid();
  if (!is_dir(dirname($y))) @mkdir(dirname($y), 0700, true);
  if (!@copy($f, $y) || md5_file($y) !== md5($eski)) return 'yedek alinamadi';
  if (@file_put_contents($t, $yeni) !== strlen($yeni) || md5_file($t) !== md5($yeni)) { @unlink($t); return 'gecici dosya yazilamadi'; }
  @chmod($t, fileperms($f) & 0777); if (!@rename($t, $f)) { @unlink($t); return 'yerine konamadi'; }
  clearstatcache(); if (md5_file($f) !== md5($yeni)) { @copy($y, $f); return 'diskte dogrulanamadi, eskisi geri kondu'; }
  return '';
}
const STIL = '<style id="sss-st">@media(min-width:701px) and (max-width:1300px){#sss~.y-faq summary{display:flex;align-items:center;box-sizing:border-box;min-height:72px}#sss~.y-faq summary::after{top:24px}}</style>'; // 3 sutunda tek ve iki satirlik sorularin kutulari ayni boyda
function h($s) { return htmlspecialchars($s, ENT_NOQUOTES, 'UTF-8'); }
function sayfa($s, $m) { // [yeni sayfa, hata]
  $BAS = '<div class="y-faq" style="margin-top:16px">'; $SON = '</details></div>';
  if (substr_count($s, ' id="sss">') !== 1 || substr_count($s, $BAS) !== 1) return array('', 'SSS kutusu tam 1 kez degil');
  $i = strpos($s, $BAS) + strlen($BAS); $j = strpos($s, $SON, $i);
  if ($i < strpos($s, ' id="sss">') || $j === false) return array('', 'SSS kutusu taninmadi');
  $b = substr($s, $i, $j + 10 - $i);
  if (!preg_match_all('~\G<details class="fq"(?: data-sss="(\w+)")?(?: open)?><summary>([^<]+)</summary>(<p>.*?</p>)</details>~s', $b, $q, PREG_SET_ORDER) || implode('', array_column($q, 0)) !== $b) return array('', 'soru kutulari taninmadi');
  $L = array(); foreach ($q as $x) if ($x[1] === '') $L[] = '<details class="fq"><summary>' . $x[2] . '</summary>' . $x[3] . '</details>';
  if (count($L) !== 7) return array('', 'eski soru sayisi 7 degil (' . count($L) . ')');
  $yk = function ($k) use ($m) { return '<details class="fq" data-sss="' . $k . '"><summary>' . h($m[$k][0]) . '</summary><p>' . h($m[$k][1]) . '</p></details>'; };
  array_splice($L, 3, 0, array($yk('gece'))); array_splice($L, 2, 0, array($yk('para')));
  $on = preg_replace('~<style id="sss-st">[^<]*</style>$~', '', substr($s, 0, $i - strlen($BAS)));
  $s = $on . STIL . $BAS . implode('', $L) . substr($s, $j + 10);
  // FAQPage JSON-LD: gorunen 9 soruyla ayni
  if (!preg_match_all('~<script type="application/ld\+json">(\{"@context":"https://schema.org","@type":"FAQPage".*?)</script>~s', $s, $z, PREG_OFFSET_CAPTURE) || count($z[0]) !== 1) return array('', 'FAQPage blogu tam 1 kez degil');
  $ham = $z[1][0][0]; $o = json_decode($ham, true); $J = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
  if (!isset($o['mainEntity']) || json_encode($o, $J) !== $ham) return array('', 'FAQPage blogu taninmadi');
  $E = array_values(array_filter($o['mainEntity'], function ($e) use ($q) { foreach ($q as $x) if ($x[1] === '' && html_entity_decode($x[2], ENT_QUOTES | ENT_HTML5, 'UTF-8') === $e['name']) return true; return false; }));
  if (count($E) !== 7) return array('', 'FAQPage sorulari sayfadakiyle ayni degil');
  $yj = function ($k) use ($m) { return array('@type' => 'Question', 'name' => $m[$k][0], 'acceptedAnswer' => array('@type' => 'Answer', 'text' => $m[$k][1])); };
  array_splice($E, 3, 0, array($yj('gece'))); array_splice($E, 2, 0, array($yj('para')));
  $o['mainEntity'] = $E;
  return array(substr($s, 0, $z[1][0][1]) . json_encode($o, $J) . substr($s, $z[1][0][1] + strlen($ham)), '');
}
$hata = array(); $n = array('degisti' => 0, 'zaten' => 0);
foreach (array('tr', 'en', 'de', 'ru', 'pl', 'nl', 'uk', 'ro', 'cs', 'fr', 'lt', 'sv', 'hu', 'it') as $l) {
  $rel = ($l === 'tr' ? '' : "$l/") . 'index.html'; $f = "$PUB/$rel";
  if (!isset($M[$l]['para'][1], $M[$l]['gece'][1])) { $hata[] = "$rel: metin eksik; dokunulmadi"; continue; }
  if (!is_file($f) || is_link($f)) { $hata[] = "$rel yok"; continue; }
  $s = (string)@file_get_contents($f); list($y, $h) = sayfa($s, $M[$l]);
  if ($h !== '') { $hata[] = "$rel: $h; dokunulmadi"; continue; }
  if ($y === $s) { $n['zaten']++; continue; }
  $h = yaz($rel, $s, $y); if ($h) $hata[] = "$rel: $h"; else $n['degisti']++;
}
echo "ana sayfa sorulari: degisti {$n['degisti']}, zaten {$n['zaten']}, hata " . count($hata) . "\n";
foreach ($hata as $h) echo "HATA $h\n";
exit($hata ? 2 : 0);
