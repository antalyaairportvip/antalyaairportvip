<?php
/* Mesafeli Satis Sozlesmesi baglantisi (sahibin istegi 2026-12-29).
   php odeme/uygula.php <public_html> <yedek klasoru> <depo koku>   (odeme-calistir.sh, HER deploy'da, idempotent). Veri: odeme/veri.json (uretici kaynak/odeme/uret.py)
   1) Turkce sayfalar (<html lang="tr">): alt bilgideki iki listede "Iptal ve Iade Politikasi" baglantisinin ardina sozlesme baglantisi.
   2) site-haritasi.html listesi, 3) iletisim.html "Sirket Bilgileri" (unvan, MERSIS, merkez adresi: yalniz yasal zorunluluk), 4) sitemap.xml'e sozlesme sayfasi.
   Sozlesme sayfasi public_html'de yoksa hicbir seye dokunulmaz. Capa sayisi tutmayan dosyaya dokunulmaz, HATA.
   Yedek: depodaki kopyasiyla ayni olan sayfa yedeklenmez (depodan geri gelir); yalniz canlida duran sayfalar yedeklenir.
   Form, fiyat, app.js/data.js, ?v= anahtarlari, PHP, paneller, .htaccess, /app/ DEGISMEZ. Cikis: 0 sorunsuz, 2 hata, 3 kullanim. */
error_reporting(E_ALL); ini_set('display_errors', '1');
if ($argc < 4) { echo "kullanim: php uygula.php PUBLIC_HTML YEDEK DEPO\n"; exit(3); }
$PUB = rtrim($argv[1], '/'); $BAK = rtrim($argv[2], '/'); $DEPO = rtrim($argv[3], '/');
$V = json_decode((string)@file_get_contents(__DIR__ . '/veri.json'), true);
foreach (['capa', 'ek', 'iletisim_eski', 'iletisim_ek', 'harita_capa', 'harita_ek', 'sitemap'] as $k) if (empty($V[$k])) { echo "HATA: odeme/veri.json eksik ($k); dokunulmadi\n"; exit(2); }
foreach (['mesafeli-satis-sozlesmesi.html'] as $f) if (!is_file("$PUB/$f") || filesize("$PUB/$f") < 5000) { echo "HATA: $f public_html'de yok; baglanti eklenmedi\n"; exit(2); }
function yaz($rel, $eski, $yeni) {
  global $PUB, $BAK, $DEPO; $f = "$PUB/$rel"; $y = "$BAK/$rel"; $t = "$f.odeme-yeni." . getmypid();
  if (@file_put_contents($t, $yeni) !== strlen($yeni) || md5_file($t) !== md5($yeni)) { @unlink($t); return 'gecici dosya yazilamadi'; }
  $depoda = is_file("$DEPO/$rel") && md5_file("$DEPO/$rel") === md5($eski);
  if (!$depoda) {
    if (!is_dir(dirname($y))) @mkdir(dirname($y), 0700, true);
    if (!is_file($y) && (!@copy($f, $y) || md5_file($y) !== md5($eski))) { @unlink($t); return 'yedek alinamadi'; }
  }
  @chmod($t, fileperms($f) & 0777); if (!@rename($t, $f)) { @unlink($t); return 'yerine konamadi'; }
  clearstatcache(); if (md5_file($f) !== md5($yeni)) { file_put_contents($f, $eski); return 'diskte dogrulanamadi, eskisi geri kondu'; }
  return '';
}
$hata = []; $n = ['degisen' => 0, 'zaten' => 0, 'baglantisiz' => 0]; $CE = $V['capa'] . $V['ek'];
$ic = new RecursiveCallbackFilterIterator(new RecursiveDirectoryIterator($PUB, FilesystemIterator::SKIP_DOTS), function ($f) use ($PUB) {
  $r = substr($f->getPathname(), strlen($PUB) + 1); if ($f->isLink()) return false;
  if ($f->isDir()) return $r[0] !== '.' && !in_array($r, ['app', 'acenta-app', 'surucu-app', 'tema'], true) && strpos(basename($r), 'yedek') !== 0;
  return substr($r, -5) === '.html'; });
foreach (new RecursiveIteratorIterator($ic) as $f) {
  $rel = substr($f->getPathname(), strlen($PUB) + 1); $s = @file_get_contents($f->getPathname());
  if ($s === false) { $hata[] = "$rel okunamadi"; continue; }
  if (!preg_match('/<html[^>]* lang="tr"/', substr($s, 0, 2000))) continue;
  $i = strpos($s, '<footer class="y-ft"'); if ($i === false) { $n['baglantisiz']++; continue; }
  $a = substr($s, $i); $c = substr_count($a, $V['capa']); $e = substr_count($a, $CE);
  if ($c === 0) { $n['baglantisiz']++; continue; }
  $y = $s;
  if ($c !== $e) {
    if ($e !== 0 || strpos($a, 'href="/mesafeli-satis-sozlesmesi.html"') !== false && strpos($a, $V['ek']) === false) { $hata[] = "$rel: alt bilgi beklenen halde degil; dokunulmadi"; continue; }
    $y = substr($s, 0, $i) . str_replace($V['capa'], $CE, $a);
  }
  $ozel = ['iletisim.html' => ['iletisim_eski', 'iletisim_ek'], 'site-haritasi.html' => ['harita_capa', 'harita_ek']];
  if (isset($ozel[$rel])) {
    $o = $V[$ozel[$rel][0]]; $ek = $V[$ozel[$rel][1]];
    if (substr_count($y, $o . $ek) !== 1) {
      // iletisim: bilgiler sonradan degisirse (or. KEP adresi eklenince) eski "Sirket Bilgileri" bolumunun yerine yenisi konur
      $k = 0; $z = $rel === 'iletisim.html' ? preg_replace('#\n<h3 class="yasal"[^>]*>[^<]*</h3>\n<dl>(?:(?!</dl>).)*</dl>#s', '', $y, -1, $k) : $y;
      if ($z === null || $k > 1 || substr_count($z, $o) !== 1 || strpos($z, $ek) !== false) $hata[] = "$rel: capa tam 1 kez degil; ozel ek konmadi";
      else $y = str_replace($o, $o . $ek, $z);
    }
  }
  if ($y === $s) { $n['zaten']++; continue; }
  $h = yaz($rel, $s, $y); if ($h) $hata[] = "$rel: $h"; else $n['degisen']++;
}
$sm = @file_get_contents("$PUB/sitemap.xml"); $sd = 'zaten';
if ($sm === false) { $sd = 'yok'; $hata[] = 'sitemap.xml okunamadi'; }
elseif (strpos($sm, '/mesafeli-satis-sozlesmesi.html</loc>') === false) {
  if (substr_count($sm, '</urlset>') !== 1) { $sd = 'HATA'; $hata[] = 'sitemap.xml: </urlset> tam 1 kez degil; dokunulmadi'; }
  else { $h = yaz('sitemap.xml', $sm, str_replace('</urlset>', $V['sitemap'] . "\n</urlset>", $sm)); $sd = $h ? 'HATA' : 'eklendi'; if ($h) $hata[] = "sitemap.xml: $h"; }
}
echo "sayfa degisen {$n['degisen']}, zaten {$n['zaten']}, baglantisiz {$n['baglantisiz']}, sitemap $sd, hata " . count($hata) . "\n";
foreach (array_slice($hata, 0, 20) as $h) echo "HATA $h\n";
exit($hata ? 2 : 0);
