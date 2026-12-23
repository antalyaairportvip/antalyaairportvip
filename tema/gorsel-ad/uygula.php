<?php
// Resimlere anahtar kelimeli dosya adlari + Google'da bulunabilir alt metinleri (sahibin istegi 2026-12-23:
// "Antalya havalimani VIP transfer, Antalya havalimani Lara transfer gibi isimler ve etiketler").
// Kullanim: php tema/gorsel-ad/uygula.php PUBLIC_HTML_DIZINI YEDEK_DIZINI      (bir kez; isaret dosyasini gorsel-ad-calistir.sh koyar)
// Veri: tema/gorsel-ad/tablo.json (uretici: canli kopyadan, dosya basina capa listesi), eslesme: tema/gorsel-ad/eslesme.tsv (eski ad, yeni ad, alt TR/EN/DE/RU).
//  0) Yalniz canlida olan resimler (img/slide-1*.{jpg,webp}) yeni adla KOPYALANIR (cp; eskisi YERINDE KALIR). Ayni adla farkli dosya varsa dokunulmaz (HATA).
//     Depodaki resimlerin yeni adli kopyalari .cpanel.yml'de bu adimdan ONCE yd/, img/blog, img/turlar, img/afis kopyalariyla gelir.
//     Eski dosyalar SILINMEZ, yonlendirme YOK (eski adresler de calismaya devam eder).
//  1) Tum canli html (app/index.html dahil; tabloya gore 368 sayfa, uygulama html'inde degisecek resim yok -> app/sw.js DEGISMEZ):
//     <img> src/srcset (?v= anahtarlari ve genislikler AYNI), preload href/imagesrcset, og:image, twitter:image, JSON-LD resim adresleri yeni ada.
//     alt metni yalniz bos ya da genel ise (ornegin "Mercedes Vito", "Midibus", "Antalya Airport VIP – ozel aracli transfer ...") sayfa dilindeki yeni
//     alt metniyle degisir; "(temsili gorsel)/(illustration)" eki korunur. Sayfaya ozel alt metinleri (bolge sayfalari, bolge kartlari, turlar) AYNI kalir.
//     Dosya basina: her capa (tam <img> etiketi ya da /eski/yol) tablodaki sayida olmali, sirayla uygulanir; biri tutmazsa O DOSYAYA DOKUNULMAZ (HATA).
//     Sonucta dosyada hicbir eski ad kalmamali, JSON-LD bloklari ayni sayida ve gecerli olmali. Gereken yeni resim dosyasi diskte yoksa dosyaya dokunulmaz.
//     Zaten yeni haldeyse (depodan yeni gelen blog/tur/hakkimizda sayfalari) "zaten".
//  2) robots.txt: "Sitemap: .../sitemap.xml" satirinin (TAM 1 kez) ardina "Sitemap: .../sitemap-gorseller.xml" (resim site haritasi, .cpanel.yml kopyalar).
//     Yalniz yeni resimlerin hepsi diskteyse ve sitemap-gorseller.xml varsa. Diger satirlar AYNI. sitemap.xml DEGISMEZ.
// assets/app.js, data.js, .htaccess, PHP, form alanlari ve paneller DEGISMEZ.
// Gecici dosya hedefin yaninda (<dosya>.gorselad-yeni.PID), izinler korunur, rename ile yerine konur, diskte md5 ile dogrulanir.
// Yedek: YEDEK_DIZINI/<goreli yol>. Cikis: 0 sorunsuz, 2 hata var, 3 kullanim.
if ($argc < 3) { fwrite(STDERR, "kullanim: php uygula.php PUB BAK\n"); exit(3); }
$PUB = rtrim($argv[1], '/'); $BAK = rtrim($argv[2], '/');
$hata = []; $deg = []; $zaten = 0; $uyari = [];
$T = json_decode((string)@file_get_contents(__DIR__ . '/tablo.json'), true);
if (!is_array($T) || ($T['surum'] ?? '') !== 'gorsel-ad-20261223' || empty($T['dosyalar']) || empty($T['ciftler']) || empty($T['eski_yeni'])) {
  echo "HATA: tema/gorsel-ad/tablo.json okunamadi; hicbir dosyaya dokunulmadi\n"; exit(2);
}

function oku($f) { return (is_file($f) && !is_link($f) && is_readable($f) && is_writable($f)) ? file_get_contents($f) : false; }
function yaz($f, $yeni, $rel) {
  global $BAK;
  $eski = file_get_contents($f); $t = $f . '.gorselad-yeni.' . getmypid();
  if (file_put_contents($t, $yeni) !== strlen($yeni) || md5_file($t) !== md5($yeni)) { @unlink($t); return 'gecici dosya yazilamadi'; }
  $hb = "$BAK/$rel"; if (!is_dir(dirname($hb))) @mkdir(dirname($hb), 0700, true);
  if (!is_file($hb) && (!copy($f, $hb) || md5_file($hb) !== md5($eski))) { @unlink($hb); @unlink($t); return 'yedek alinamadi'; }
  @chmod($t, fileperms($f) & 0777);
  if (!rename($t, $f)) { @unlink($t); return 'yerine konamadi'; }
  clearstatcache(); if (md5_file($f) !== md5($yeni)) { @copy($hb, $f); return 'diskte dogrulanamadi, yedek geri kondu'; }
  return '';
}
function ld_json($s) { // [blok sayisi, gecersiz blok sayisi]
  preg_match_all('#<script[^>]*type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', $s, $m);
  $bad = 0; foreach ($m[1] as $j) { json_decode($j); if (json_last_error() !== JSON_ERROR_NONE) $bad++; }
  return [count($m[1]), $bad];
}
$ESKI = []; foreach ($T['eski_yeni'] as $e) $ESKI[] = '/' . $e[0];
function eski_say($s) { global $ESKI; $n = 0; foreach ($ESKI as $e) $n += substr_count($s, $e); return $n; }
function kisa($s) { $s = preg_replace('/\s+/', ' ', strip_tags($s) === '' ? (preg_match('/src="([^"?]+)/', $s, $m) ? $m[1] : substr($s, 0, 60)) : $s); return substr($s, 0, 70); }

// ---- 0) yalniz canlida olan resimler: yeni adla kopya (eski yerinde kalir)
$kopya = 0;
foreach ($T['kopya'] as $k) {
  $fa = "$PUB/{$k[0]}"; $fb = "$PUB/{$k[1]}";
  if (!is_file($fa) || is_link($fa) || filesize($fa) < 1000 || ($ma = md5_file($fa)) === false) { $hata[] = "{$k[0]} yok/okunamiyor; {$k[1]} kopyalanmadi"; continue; }
  if (file_exists($fb) || is_link($fb)) {
    if (is_link($fb) || !is_file($fb) || md5_file($fb) !== $ma) $hata[] = "{$k[1]} var ama {$k[0]} ile ayni degil; dokunulmadi";
    continue;
  }
  $t = $fb . '.gorselad-yeni.' . getmypid();
  if (!copy($fa, $t) || md5_file($t) !== $ma) { @unlink($t); $hata[] = "{$k[1]} kopyalanamadi"; continue; }
  @chmod($t, fileperms($fa) & 0777); @touch($t, filemtime($fa));
  if (!rename($t, $fb)) { @unlink($t); $hata[] = "{$k[1]} yerine konamadi"; continue; }
  clearstatcache(); if (md5_file($fb) !== $ma) { $hata[] = "{$k[1]} diskte dogrulanamadi"; continue; }
  $kopya++;
}
$kopyaHata = count($hata);
// gereken yeni resimler diskte mi?
$EKSIK = [];
foreach ($T['eski_yeni'] as $e) { $f = "$PUB/{$e[1]}"; clearstatcache(); if (!is_file($f) || filesize($f) < 500) $EKSIK[] = $e[1]; }
if ($EKSIK) $hata[] = 'yeni resim yok ' . count($EKSIK) . ': ' . implode(', ', array_slice($EKSIK, 0, 6)) . '; bunlari kullanan sayfalara dokunulmadi';

// ---- 1) sayfalar
$C = $T['ciftler'];
foreach ($T['dosyalar'] as $rel => $ent) {
  $s = oku("$PUB/$rel"); if ($s === false) { $hata[] = "$rel yok/okunamiyor/yazilamiyor"; continue; }
  $yok = '';
  if ($EKSIK) foreach ($ent as $e) { foreach ($EKSIK as $m) if (strpos($C[$e[0]][1], "/$m") !== false) { $yok = $m; break 2; } }
  if ($yok !== '') { $hata[] = "$rel: /$yok yok; dokunulmadi"; continue; }
  $hic = true; foreach ($ent as $e) if (substr_count($s, $C[$e[0]][0]) !== 0) { $hic = false; break; }
  if ($hic) {
    $ok = eski_say($s) === 0; if ($ok) foreach ($ent as $e) if (substr_count($s, $C[$e[0]][1]) < $e[1]) { $ok = false; break; }
    if ($ok) $zaten++; else $hata[] = "$rel: capalar ne eski ne yeni halde; dokunulmadi";
    continue;
  }
  $y = $s; $neden = '';
  foreach ($ent as $j => $e) {
    $o = $C[$e[0]][0]; $n = substr_count($y, $o);
    if ($n !== $e[1]) { $neden = 'capa ' . ($j + 1) . '/' . count($ent) . ' (' . kisa($o) . ") $n kez (beklenen {$e[1]})"; break; }
    $y = str_replace($o, $C[$e[0]][1], $y);
  }
  if ($neden === '' && ($k = eski_say($y)) !== 0) $neden = "sonucta $k eski ad kaldi";
  if ($neden === '') { $l0 = ld_json($s); $l1 = ld_json($y); if ($l1[0] !== $l0[0] || $l1[1] !== 0) $neden = "JSON-LD dogrulanamadi (once {$l0[0]}/{$l0[1]} gecersiz, sonra {$l1[0]}/{$l1[1]})"; }
  if ($neden !== '') { $hata[] = "$rel: $neden; dokunulmadi"; continue; }
  $e = yaz("$PUB/$rel", $y, $rel); if ($e) $hata[] = "$rel: $e"; else $deg[] = $rel;
}

// ---- son tarama (yalniz rapor): tablo disi html'de eski ad
$kalan = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($PUB, FilesystemIterator::SKIP_DOTS));
foreach ($it as $fi) {
  $f = $fi->getPathname(); $rel = substr($f, strlen($PUB) + 1);
  if (substr($f, -5) !== '.html' || preg_match('#(^|/)yedek#', $rel) || is_link($f) || !$fi->isFile()) continue;
  $s = @file_get_contents($f); if ($s !== false && eski_say($s) !== 0 && !isset($T['dosyalar'][$rel])) $kalan[] = $rel;
}
if ($kalan) $uyari[] = 'tablo disinda eski resim adi gecen sayfa ' . count($kalan) . ' (dokunulmadi; eski dosyalar yerinde, resim bozulmaz): ' . implode(', ', array_slice($kalan, 0, 6));

// ---- 2) robots.txt: resim site haritasi satiri
$rb = 'degismedi';
if ($EKSIK || $kopyaHata) $hata[] = 'robots.txt: resimler eksik; Sitemap satiri eklenmedi';
elseif (!is_file("$PUB/sitemap-gorseller.xml") || filesize("$PUB/sitemap-gorseller.xml") < 1000) $hata[] = 'sitemap-gorseller.xml yok; robots.txt dokunulmadi';
else {
  $r = oku("$PUB/robots.txt"); list($a, $b) = $T['robots'];
  if ($r === false) $hata[] = 'robots.txt yok/okunamiyor/yazilamiyor';
  else {
    $sat = explode("\n", $r); $ia = []; $nb = 0;
    foreach ($sat as $i => $x) { $x = rtrim($x, "\r"); if ($x === $a) $ia[] = $i; if ($x === $b) $nb++; }
    if ($nb === 1 && substr_count($r, $b) === 1) $rb = 'zaten';
    elseif ($nb !== 0 || substr_count($r, $b) !== 0 || count($ia) !== 1) $hata[] = "robots.txt: \"$a\" satiri tam 1 kez degil (" . count($ia) . ") ya da yeni satir bozuk; dokunulmadi";
    else {
      $i = $ia[0]; $cr = substr($sat[$i], -1) === "\r" ? "\r" : '';
      array_splice($sat, $i + 1, 0, [$b . $cr]); $y = implode("\n", $sat);
      if (strlen($y) !== strlen($r) + strlen($b . $cr) + 1 || substr_count($y, $b) !== 1) $hata[] = 'robots.txt: yeni boy dogrulanamadi; dokunulmadi';
      else { $e = yaz("$PUB/robots.txt", $y, 'robots.txt'); if ($e) $hata[] = "robots.txt: $e"; else $rb = 'eklendi'; }
    }
  }
}

$ozet = 'degisen ' . count($deg) . ' sayfa, zaten ' . $zaten . ", tabloda " . count($T['dosyalar']) . "; yeni adla kopya $kopya; robots.txt $rb";
if ($uyari) $ozet .= '; UYARI: ' . implode(' | ', $uyari);
if ($hata) $ozet .= '; HATA ' . count($hata) . ': ' . implode(' | ', array_slice($hata, 0, 8));
echo "$ozet\n";
exit($hata ? 2 : 0);
