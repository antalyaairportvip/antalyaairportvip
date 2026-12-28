<?php
/* Alt bilgiye TripAdvisor (sahibin istegi 2026-12-22, profil adresi 2026-12-28) ve Yandex Haritalar (2026-12-28) simgeleri: Instagram ve Facebook simgelerinin yanina, ayni boyda.
   php tripadvisor/uygula.php <public_html> <yedek klasoru>   (tripadvisor-calistir.sh, HER deploy'da, idempotent)
   Alt bilgide (<footer class="y-ft">) Instagram + Facebook + TripAdvisor + Yandex tek bir <div> icinde, TURSAB ve D2 logolarinin altinda ayni sirada durur
   (dorduncu sutuna sigmayan simge tek basina alt satira dusmesin). Instagram ve Facebook baglantilari ve sayfanin kalani bayt bayt AYNI.
   Adres: Turkce sayfalarda www.tripadvisor.com.tr (sahibin verdigi), diger dillerde ayni profilin www.tripadvisor.com adresi.
   Yandex: sahibin dogrulanmis profili 161594202753; Turkce yandex.com.tr, Rusca yandex.ru, diger yandex.com. Yalniz TripAdvisor'lu eski alt bilgi de yenisine cevrilir.
   Simge /yd/img/yandex.svg ve /yd/img/tripadvisor.svg (Tripadvisor yesili daire + baykus). Stil dosyalari, ?v= anahtarlari, form, app.js/data.js, PHP, paneller DEGISMEZ.
   Depodaki sayfalar guncel gelir ("zaten"); yalniz canlida duran sayfalar burada yamalanir. Uygulama (/app/) app-gorunum/ ile gelir, burada atlanir.
   Capa tam 1 kez degilse o dosyaya dokunulmaz, HATA. Cikis: 0 sorunsuz, 2 hata, 3 kullanim. */
error_reporting(E_ALL); ini_set('display_errors', '1');
if ($argc < 3) { echo "kullanim: php uygula.php PUBLIC_HTML YEDEK\n"; exit(3); }
$PUB = rtrim($argv[1], '/'); $BAK = rtrim($argv[2], '/');
$YOL = '/Attraction_Review-g297962-d34870934-Reviews-Antalyaairportvip-Antalya_Turkish_Mediterranean_Coast.html';
$A = '<a class="y-soc" style="display:inline-grid" href="https://www.';
$IG = $A . 'instagram.com/antalyaairportv.i.p/" target="_blank" rel="noopener" aria-label="Instagram"><svg viewBox="0 0 24 24"><path fill-rule="evenodd" d="M12 7a5 5 0 100 10 5 5 0 000-10zm0 8.2a3.2 3.2 0 110-6.4 3.2 3.2 0 010 6.4zM17.3 5.5a1.2 1.2 0 100 2.4 1.2 1.2 0 000-2.4zM12 2.2c-2.7 0-3 0-4 .1-3.6.2-5.6 2.1-5.8 5.8-.1 1-.1 1.3-.1 4s0 3 .1 4c.2 3.6 2.1 5.6 5.8 5.8 1 .1 1.3.1 4 .1s3 0 4-.1c3.6-.2 5.6-2.1 5.8-5.8.1-1 .1-1.3.1-4s0-3-.1-4c-.2-3.6-2.1-5.6-5.8-5.8-1-.1-1.3-.1-4-.1zm0 1.8c2.6 0 2.9 0 4 .1 2.6.1 3.8 1.4 3.9 3.9.1 1 .1 1.3.1 3.9s0 2.9-.1 3.9c-.1 2.6-1.3 3.8-3.9 3.9-1 .1-1.3.1-4 .1s-2.9 0-3.9-.1c-2.6-.1-3.8-1.3-3.9-3.9-.1-1-.1-1.3-.1-3.9s0-2.9.1-3.9C4.3 5.4 5.5 4.1 8.1 4c1-.1 1.3-.1 3.9-.1z"/></svg></a>';
$FB = $A . 'facebook.com/antalyaairportviptranfer/" target="_blank" rel="noopener" aria-label="Facebook"><svg viewBox="0 0 24 24"><path d="M14 8V6.3c0-.8.2-1.3 1.4-1.3H17V2.1A21 21 0 0014.6 2C12.2 2 10.6 3.4 10.6 6v2H8v3.2h2.6V22H14V11.2h2.7l.4-3.2z"/></svg></a>';
$SON = '</div></div><div>'; $CAPA = $IG . $FB . $SON;
function ek($dil, $yandex = true) { global $YOL, $IG, $FB, $SON; $tr = $dil === 'tr'; return '<div style="display:flex;gap:8px;width:100%">' . $IG . $FB . '<a class="y-soc" style="display:inline-grid;border:0;padding:0" href="https://www.tripadvisor.com' . ($tr ? '.tr' : '') . $YOL . '" target="_blank" rel="noopener" aria-label="Tripadvisor"><img src="/yd/img/tripadvisor.svg" width="30" height="30" alt="" loading="lazy" decoding="async" style="width:100%;height:100%"></a>'
    . ($yandex ? '<a class="y-soc" style="display:inline-grid;border:0;padding:0" href="https://yandex.' . ($tr ? 'com.tr' : ($dil === 'ru' ? 'ru' : 'com')) . '/maps/org/antalya_airport_vip/161594202753/" target="_blank" rel="noopener" aria-label="Yandex"><img src="/yd/img/yandex.svg" width="30" height="30" alt="" loading="lazy" decoding="async" style="width:100%;height:100%"></a>' : '') . '</div>' . $SON; }
function yaz($rel, $eski, $yeni) {
  global $PUB, $BAK; $f = "$PUB/$rel"; $y = "$BAK/$rel"; $t = "$f.trip-yeni." . getmypid();
  if (@file_put_contents($t, $yeni) !== strlen($yeni) || md5_file($t) !== md5($yeni)) { @unlink($t); return 'gecici dosya yazilamadi'; }
  if (!is_dir(dirname($y))) @mkdir(dirname($y), 0700, true);
  if (!is_file($y) && (!@copy($f, $y) || md5_file($y) !== md5($eski))) { @unlink($t); return 'yedek alinamadi'; }
  @chmod($t, fileperms($f) & 0777); if (!@rename($t, $f)) { @unlink($t); return 'yerine konamadi'; }
  clearstatcache(); if (md5_file($f) !== md5($yeni)) { @copy($y, $f); return 'diskte dogrulanamadi, eskisi geri kondu'; }
  return '';
}
foreach (['tripadvisor', 'yandex'] as $k) if (!is_file("$PUB/yd/img/$k.svg")) { echo "HATA: yd/img/$k.svg yok; dokunulmadi\n"; exit(2); }
$hata = []; $n = ['degisen' => 0, 'zaten' => 0, 'altbilgisiz' => 0];
$ic = new RecursiveCallbackFilterIterator(new RecursiveDirectoryIterator($PUB, FilesystemIterator::SKIP_DOTS), function ($f) use ($PUB) {
  $r = substr($f->getPathname(), strlen($PUB) + 1); if ($f->isLink()) return false;
  if ($f->isDir()) return $r[0] !== '.' && !in_array($r, ['app', 'acenta-app', 'surucu-app', 'tema'], true) && strpos(basename($r), 'yedek') !== 0;
  return substr($r, -5) === '.html'; });
foreach (new RecursiveIteratorIterator($ic) as $f) {
  $rel = substr($f->getPathname(), strlen($PUB) + 1); $s = @file_get_contents($f->getPathname());
  if ($s === false) { $hata[] = "$rel okunamadi"; continue; }
  $i = strpos($s, '<footer class="y-ft"'); if ($i === false) { $n['altbilgisiz']++; continue; }
  $dil = preg_match('/<html[^>]* lang="([a-z]+)/', substr($s, 0, 2000), $m) ? $m[1] : ''; $e = ek($dil); $o = ek($dil, false);
  $v = substr_count($s, 'aria-label="Tripadvisor"'); $w = substr_count($s, 'aria-label="Yandex"');
  if ($v === 1 && $w === 1 && strpos($s, $e, $i) !== false) { $n['zaten']++; continue; }
  if ($w !== 0 || $v > 1) { $hata[] = "$rel: TripAdvisor/Yandex baglantisi beklenen halde degil; dokunulmadi"; continue; }
  $c = $v === 1 ? $o : $CAPA;
  if (substr_count($s, $c) !== 1 || ($p = strpos($s, $c, $i)) === false) { $hata[] = "$rel: alt bilgide simge capasi tam 1 degil; dokunulmadi"; continue; }
  $y = substr($s, 0, $p) . $e . substr($s, $p + strlen($c));
  $h = yaz($rel, $s, $y); if ($h) $hata[] = "$rel: $h"; else $n['degisen']++;
}
echo "sayfa degisen {$n['degisen']}, zaten {$n['zaten']}, alt bilgisiz {$n['altbilgisiz']}, hata " . count($hata) . "\n";
foreach (array_slice($hata, 0, 20) as $h) echo "HATA $h\n";
exit($hata ? 2 : 0);
