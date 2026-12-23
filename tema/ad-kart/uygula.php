<?php
// "Adinden Turizm" gizli etiketten de kalkar + ana sayfa bolge kartlarinda bolge adi ustte, "VIP Transfer" altta,
// Hakkimizda arac fotografi + filo galerisi, 16 bolge sayfasinda bolge afisi (sahibin onayi 2026-12-23).
// Kullanim: php tema/ad-kart/uygula.php PUBLIC_HTML_DIZINI YEDEK_DIZINI      (bir kez; isaret dosyasini ad-kart-calistir.sh koyar)
// YALNIZ asagidaki metinler degisir. Form, assets/app.js + data.js, ?v= anahtarlari, POST, yonlendirmeler, hreflang, favicon, PHP ve paneller DEGISMEZ.
//  1) 12 sayfanin JSON-LD'sinde ,"alternateName":"Adinden Turizm" (TAM 1 kez) silinir; JSON-LD bloklari sonra json_decode ile denetlenir.
//  2) 4 ana sayfada (index.html, en/, de/, ru/) 8 bolge karti (.reg): <b>Lara VIP Transfer</b> -> <b>Lara<br>VIP Transfer</b>
//     (DE VIP-Transfer, RU VIP-трансфер); her kart capasi TAM 1 kez. Menu ve alt metin (alt="...") DEGISMEZ.
//     4 ana sayfanin satir ici stilinde .reg b kuralinin ardina 3 @media kurali: font-size max(13px, min(25px, akiskan calc)); >=1101px dar bantta
//     metin kutusu yan boslugu 8/6px + letter-spacing 0 -> her genislikte TAM 2 satir, en az 13px (TAM 1 kez).
//  3) app/index.html: <meta name="claude:search"> icindeki " (Adinden Turizm)" (TAM 1 kez) silinir; AYNI islemde app/sw.js
//     var SHELL = "aav-shell-v20"; -> v21 (TAM 1 kez). Ya ikisi birden ya hicbiri.
//  4) Hakkimizda (hakkimizda.html, en/about-us.html, de/ueber-uns.html, ru/o-nas.html): <figure> icindeki kare arac fotografi
//     /img/arac-3.jpg (800x797, max-width:420px) -> bolge sayfalarinin yatay arac fotografi /img/slide-1-800.webp (800x436) + srcset 400w/600w/800w
//     (canlida var olan dosyalar; ?v= = her dosyanin md5'inin ilk 8 hanesi), max-width:560px;width:100%;height:auto; alt notr metne ("on gorunum" kalkar),
//     <figcaption> AYNI. Figure'un hemen ardina 3 resimli filo galerisi (<style> .filo + <div class="filo">, 3 sutun, <=600px 1 sutun;
//     img/afis/filo-{havalimani,marina,golf}-{400,700}.webp, 895x1120, lazy + async, alt ve figcaption sayfa dilinde). Dosyalardan biri yoksa sayfaya dokunulmaz.
//     <img>...<figcaption>Mercedes Vito</figcaption></figure> TAM 1 kez; 1)'deki alternateName ile ayni dosya islemi: biri tutmazsa O SAYFAYA hic dokunulmaz.
//  5) 16 bolge sayfasi (side, kemer, belek, sehir ici/kaleici; 4 dil): <figure> icindeki genel arac resmi slide-1-800.webp (1100x600) -> o dilin bolge afisi
//     img/afis/BOLGE-DIL-720.webp + srcset 480w/720w/895w, width=895 height=1120, lazy + async, max-width:460px ortali, anahtar kelimeli yeni alt;
//     <figure style="text-align:center"> (figcaption afisin altinda ortali; yalniz o figure).
//     Afis dosyalari .cpanel.yml'de bu betikten ONCE img/afis/ altina kopyalanir; 3 dosyadan biri yoksa O SAYFAYA dokunulmaz (HATA). <figcaption> metni AYNI kalir.
// Dosya basina: her capa beklenen sayida degilse O DOSYAYA DOKUNULMAZ, HATA. Zaten yeni haldeyse "zaten". Sonucta dosyada
// "adinden" (buyuk/kucuk, Turkce i) 0 olmali ve JSON-LD bloklari gecerli kalmali; degilse dokunulmaz.
// En sonda public_html altindaki tum *.html (yedek klasorleri haric) taranir; "adinden" kalan sayfa HATA olarak yazilir (dokunulmaz).
// Gecici dosya hedefin yaninda (<dosya>.adkart-yeni.PID), izinler korunur, rename ile yerine konur, diskte md5 ile dogrulanir.
// Yedek: YEDEK_DIZINI/<goreli yol>. Cikis: 0 sorunsuz, 2 hata var, 3 kullanim.
if ($argc < 3) { fwrite(STDERR, "kullanim: php uygula.php PUB BAK\n"); exit(3); }
$PUB = rtrim($argv[1], '/'); $BAK = rtrim($argv[2], '/');
$hata = []; $deg = []; $zaten = 0;

function oku($f) { return (is_file($f) && !is_link($f) && is_readable($f) && is_writable($f)) ? file_get_contents($f) : false; }
function yaz($f, $yeni, $rel) {
  global $BAK;
  $eski = file_get_contents($f); $t = $f . '.adkart-yeni.' . getmypid();
  if (file_put_contents($t, $yeni) !== strlen($yeni) || md5_file($t) !== md5($yeni)) { @unlink($t); return 'gecici dosya yazilamadi'; }
  $hb = "$BAK/$rel"; if (!is_dir(dirname($hb))) @mkdir(dirname($hb), 0700, true);
  if (!is_file($hb) && (!copy($f, $hb) || md5_file($hb) !== md5($eski))) { @unlink($hb); @unlink($t); return 'yedek alinamadi'; }
  @chmod($t, fileperms($f) & 0777);
  if (!rename($t, $f)) { @unlink($t); return 'yerine konamadi'; }
  clearstatcache(); if (md5_file($f) !== md5($yeni)) { @copy($hb, $f); return 'diskte dogrulanamadi, yedek geri kondu'; }
  return '';
}
function adinden_say($s) { $n = preg_match_all('/ad[i\x{131}\x{130}I]nden/iu', $s); return $n === false ? preg_match_all('/adinden/i', $s) + 1 : $n; }
function ld_json($s) { // [blok sayisi, gecersiz blok sayisi]
  preg_match_all('#<script[^>]*type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', $s, $m);
  $bad = 0; foreach ($m[1] as $j) { json_decode($j); if (json_last_error() !== JSON_ERROR_NONE) $bad++; }
  return [count($m[1]), $bad];
}

// ---- degisiklik tablosu: goreli yol => [[eski, yeni, beklenen sayi], ...]
$ALT = [',"alternateName":"Adinden Turizm"', '', 1];
$P = [];
foreach (['hakkimizda.html', 'iletisim.html', 'en/about-us.html', 'en/contact.html', 'de/ueber-uns.html', 'de/kontakt.html', 'ru/o-nas.html', 'ru/kontakty.html'] as $r) $P[$r] = [$ALT];
$KART = [
  'index.html'    => [['Lara', 'Kundu', 'Konyaaltı', 'Belek', 'Kemer', 'Side', 'Manavgat', 'Alanya'], 'VIP Transfer'],
  'en/index.html' => [['Lara', 'Kundu', 'Konyaaltı', 'Belek', 'Kemer', 'Side', 'Manavgat', 'Alanya'], 'VIP Transfer'],
  'de/index.html' => [['Lara', 'Kundu', 'Konyaaltı', 'Belek', 'Kemer', 'Side', 'Manavgat', 'Alanya'], 'VIP-Transfer'],
  'ru/index.html' => [['Лара', 'Кунду', 'Коньяалты', 'Белек', 'Кемер', 'Сиде', 'Манавгат', 'Аланья'], 'VIP-трансфер'],
];
foreach ($KART as $r => $k) {
  $P[$r] = [$ALT];
  foreach ($k[0] as $ad) $P[$r][] = ["decoding=\"async\"><span><b>$ad {$k[1]}</b></span></a>", "decoding=\"async\"><span><b>$ad<br>{$k[1]}</b></span></a>", 1];
}
$EKSIK = [];
function afis_url($ad) { // /img/afis/AD?v=md5[0..8] ya da false (dosya yok)
  global $PUB; $f = "$PUB/img/afis/$ad";
  if (!is_file($f) || filesize($f) < 1000 || ($m = md5_file($f)) === false) return false;
  return "/img/afis/$ad?v=" . substr($m, 0, 8);
}
// Hakkimizda (4 dil): kare arac-3.jpg -> bolge sayfalarinin yatay arac fotografi (slide-1, 800x436; ?v= = dosya md5'inin ilk 8 hanesi), notr alt metni;
// hemen ardina 3 resimli filo galerisi (img/afis/filo-*-{400,700}.webp; kendi <style> blogu, .filo sinifina sinirli). Tek capa: <img ...><figcaption>Mercedes Vito</figcaption></figure>
$FOTO = [ // sayfa => [eski alt, yeni alt, [[dosya, alt, figcaption] x3]]
  'hakkimizda.html'   => ['Mercedes Vito VIP transfer aracı ön görünüm', 'Mercedes Vito VIP transfer aracı', [
    ['havalimani', "Antalya Havalimanı'nda VIP transfer araçlarımız", 'Antalya Havalimanı'], ['marina', 'Marinada VIP transfer araçlarımız', 'Marina'],
    ['golf', 'Belek golf otelinde VIP transfer araçlarımız', 'Belek golf oteli']]],
  'en/about-us.html'  => ['Mercedes Vito VIP transfer vehicle, front view', 'Mercedes Vito VIP transfer vehicle', [
    ['havalimani', 'Our VIP transfer vehicles at Antalya Airport', 'Antalya Airport'], ['marina', 'Our VIP transfer vehicles at the marina', 'Marina'],
    ['golf', 'Our VIP transfer vehicles at a golf hotel in Belek', 'Golf hotel in Belek']]],
  'de/ueber-uns.html' => ['Mercedes Vito VIP-Transferfahrzeug, Frontansicht', 'Mercedes Vito VIP-Transferfahrzeug', [
    ['havalimani', 'Unsere VIP-Transferfahrzeuge am Flughafen Antalya', 'Flughafen Antalya'], ['marina', 'Unsere VIP-Transferfahrzeuge an der Marina', 'Marina'],
    ['golf', 'Unsere VIP-Transferfahrzeuge an einem Golfhotel in Belek', 'Golfhotel in Belek']]],
  'ru/o-nas.html'     => ['VIP-автомобиль Mercedes Vito, вид спереди', 'VIP-автомобиль Mercedes Vito', [
    ['havalimani', 'Наши автомобили для VIP-трансфера в аэропорту Анталии', 'Аэропорт Анталии'], ['marina', 'Наши автомобили для VIP-трансфера у марины', 'Марина'],
    ['golf', 'Наши автомобили для VIP-трансфера у гольф-отеля в Белеке', 'Гольф-отель в Белеке']]],
];
$FILO_CSS = '<style>.filo{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin:0 0 20px}.filo figure{margin:0}.filo figcaption{text-align:center}@media(max-width:600px){.filo{grid-template-columns:1fr}}</style>';
foreach ($FOTO as $r => $a) {
  $g = ''; 
  foreach ($a[2] as $x) {
    $u4 = afis_url("filo-{$x[0]}-400.webp"); $u7 = afis_url("filo-{$x[0]}-700.webp");
    if ($u4 === false || $u7 === false) { $EKSIK[$r] = "img/afis/filo-{$x[0]}-*.webp yok/okunamiyor"; break; }
    $g .= "<figure><img src=\"$u7\" srcset=\"$u4 400w, $u7 700w\" sizes=\"(max-width:600px) calc(100vw - 66px), 240px\" width=\"895\" height=\"1120\" alt=\"{$x[1]}\" loading=\"lazy\" decoding=\"async\"><figcaption>{$x[2]}</figcaption></figure>";
  }
  if (isset($EKSIK[$r])) continue;
  $P[$r][] = [
    "<img src=\"/img/arac-3.jpg?v=1951b425\" width=\"800\" height=\"797\" alt=\"{$a[0]}\" loading=\"lazy\" style=\"max-width:420px\"><figcaption>Mercedes Vito</figcaption></figure>",
    "<img src=\"/img/slide-1-800.webp?v=e121a8e7\" srcset=\"/img/slide-1-400.webp?v=fe16c5ed 400w, /img/slide-1-600.webp?v=116aea18 600w, /img/slide-1-800.webp?v=e121a8e7 800w\" sizes=\"(max-width:600px) calc(100vw - 40px), 560px\" width=\"800\" height=\"436\" alt=\"{$a[1]}\" loading=\"lazy\" style=\"max-width:560px;width:100%;height:auto\"><figcaption>Mercedes Vito</figcaption></figure>"
      . $FILO_CSS . "<div class=\"filo\">$g</div>", 1];
}
// Bolge kartlari her genislikte TAM 2 satir, yazi en az 13px (yazi tipi gelmese de): .reg b font-size = max(13px, min(25px, akiskan calc)).
// Kutu genisligi (sayfa duzeni): <=700px (100vw-17px)/2-47px, 701-1100px (100vw-17px)/4-52.5px (17px = masaustu kaydirma cubugu payi);
// font = 25 * (kutu - 6.8px harf araligi+pay) / en genis satir (25px'te, web yazi tipi ya da yedek Liberation Sans/Arial hangisi genisse).
// >=1101px (kartlar en dar) 25px'in sigmadigi bantta: metin kutusu yan bosluklari 14/12px -> 8/6px ve letter-spacing 0 (kutu (100vw-17px)/4-180.5px,
// font = 25 * (kutu - 2px) / en genis satir); bandin ustunde varsayilan 25px ve normal bosluk. Playwright taramasi 320-1920px, iki yazi tipi modu.
// .reg b kuralinin hemen ardina, 4 ana sayfa, TAM 1 kez.
$KCSS = '.reg b{display:block;font:700 25px/1.02 "Barlow Condensed","Barlow Condensed Fallback",sans-serif;color:var(--t3);letter-spacing:.4px}';
$KFIT = [ // dil => [<=700 calc, 701-1100 calc, >=1101 calc, >=1101 bandinin ust siniri px]
  'index.html'    => ['11.05vw - 13.9px', '5.52vw - 14.2px', '5.52vw - 41.5px', 1280],   // en genis: "Konyaaltı" / "VIP Transfer" 112.7px
  'en/index.html' => ['11.05vw - 13.9px', '5.52vw - 14.2px', '5.52vw - 41.5px', 1280],
  'de/index.html' => ['10.75vw - 13.5px', '5.37vw - 13.8px', '5.37vw - 40.4px', 1290],   // "VIP-Transfer" 115.9px
  'ru/index.html' => ['7.9vw - 9.9px', '3.95vw - 10.1px', '3.95vw - 29.7px', 1460],      // "VIP-трансфер" yedek yazi tipinde 157.8px
];
foreach ($KFIT as $r => $f) $P[$r][] = [$KCSS . '.y-note{', $KCSS . "@media(max-width:700px){.reg b{font-size:max(13px,min(25px,calc({$f[0]})))}}"
  . "@media(min-width:701px) and (max-width:1100px){.reg b{font-size:max(13px,min(25px,calc({$f[1]})))}}"
  . "@media(min-width:1101px) and (max-width:{$f[3]}px){.reg span{left:8px;right:6px}.reg b{letter-spacing:0;font-size:max(13px,min(25px,calc({$f[2]})))}}.y-note{", 1];
// Bolge afisleri (16 sayfa): genel arac resmi slide-1-800.webp -> o sayfanin dilindeki bolge afisi img/afis/BOLGE-DIL-{480,720,895}.webp
// (.cpanel.yml img/afis'i once kopyalar; ?v= = dosya md5'inin ilk 8 hanesi, diskten). <figure> ve <figcaption> AYNI kalir.
$AFIS = [ // sayfa => [bolge, dil, eski alt, yeni alt]
  'antalya-havalimani-side-transfer.html'  => ['side', 'tr', 'Mercedes Vito ile Antalya Havalimanı Side VIP transfer', 'Antalya Havalimanı Side VIP transfer – Mercedes Vito'],
  'antalya-havalimani-kemer-transfer.html' => ['kemer', 'tr', 'Mercedes Vito ile Antalya Havalimanı Kemer VIP transfer', 'Antalya Havalimanı Kemer VIP transfer – Mercedes Vito'],
  'antalya-havalimani-belek-transfer.html' => ['belek', 'tr', 'Mercedes Vito ile Antalya Havalimanı Belek VIP transfer', 'Antalya Havalimanı Belek VIP transfer – Mercedes Vito'],
  'antalya-havalimani-sehir-ici-transfer.html' => ['kaleici', 'tr', 'Mercedes Vito ile Antalya Havalimanı Şehir İçi VIP transfer', 'Antalya Havalimanı Şehir İçi (Kaleiçi) VIP transfer – Mercedes Vito'],
  'en/antalya-airport-side-transfer.html'  => ['side', 'en', 'Antalya Airport to Side VIP transfer in a Mercedes Vito', 'Antalya Airport Side VIP transfer – Mercedes Vito'],
  'en/antalya-airport-kemer-transfer.html' => ['kemer', 'en', 'Antalya Airport to Kemer VIP transfer in a Mercedes Vito', 'Antalya Airport Kemer VIP transfer – Mercedes Vito'],
  'en/antalya-airport-belek-transfer.html' => ['belek', 'en', 'Antalya Airport to Belek VIP transfer in a Mercedes Vito', 'Antalya Airport Belek VIP transfer – Mercedes Vito'],
  'en/antalya-airport-city-centre-transfer.html' => ['kaleici', 'en', 'Antalya Airport to Antalya City Centre VIP transfer in a Mercedes Vito', 'Antalya Airport City Centre (Kaleiçi) VIP transfer – Mercedes Vito'],
  'de/flughafen-antalya-side-transfer.html'  => ['side', 'de', 'VIP-Transfer vom Flughafen Antalya nach Side im Mercedes Vito', 'Flughafen Antalya Side VIP-Transfer – Mercedes Vito'],
  'de/flughafen-antalya-kemer-transfer.html' => ['kemer', 'de', 'VIP-Transfer vom Flughafen Antalya nach Kemer im Mercedes Vito', 'Flughafen Antalya Kemer VIP-Transfer – Mercedes Vito'],
  'de/flughafen-antalya-belek-transfer.html' => ['belek', 'de', 'VIP-Transfer vom Flughafen Antalya nach Belek im Mercedes Vito', 'Flughafen Antalya Belek VIP-Transfer – Mercedes Vito'],
  'de/flughafen-antalya-stadtzentrum-transfer.html' => ['kaleici', 'de', 'VIP-Transfer vom Flughafen Antalya nach Antalya Stadtzentrum im Mercedes Vito', 'Flughafen Antalya Stadtzentrum (Kaleiçi) VIP-Transfer – Mercedes Vito'],
  'ru/transfer-aeroport-antalya-side.html'  => ['side', 'ru', 'VIP-трансфер из аэропорта Анталии в Сиде на Mercedes Vito', 'VIP-трансфер аэропорт Анталья – Сиде, Mercedes Vito'],
  'ru/transfer-aeroport-antalya-kemer.html' => ['kemer', 'ru', 'VIP-трансфер из аэропорта Анталии в Кемер на Mercedes Vito', 'VIP-трансфер аэропорт Анталья – Кемер, Mercedes Vito'],
  'ru/transfer-aeroport-antalya-belek.html' => ['belek', 'ru', 'VIP-трансфер из аэропорта Анталии в Белек на Mercedes Vito', 'VIP-трансфер аэропорт Анталья – Белек, Mercedes Vito'],
  'ru/transfer-aeroport-antalya-centr-goroda.html' => ['kaleici', 'ru', 'VIP-трансфер из аэропорта Анталии в Центр Анталии на Mercedes Vito', 'VIP-трансфер аэропорт Анталья – центр Анталии (Калеичи), Mercedes Vito'],
];
foreach ($AFIS as $r => $a) {
  $v = []; $eksik = '';
  foreach ([480, 720, 895] as $w) {
    $f = "$PUB/img/afis/{$a[0]}-{$a[1]}-$w.webp";
    if (!is_file($f) || filesize($f) < 1000 || ($m = md5_file($f)) === false) { $eksik = "img/afis/{$a[0]}-{$a[1]}-$w.webp"; break; }
    $v[$w] = "/img/afis/{$a[0]}-{$a[1]}-$w.webp?v=" . substr($m, 0, 8);
  }
  if ($eksik !== '') { $EKSIK[$r] = "$eksik yok/okunamiyor"; $P[$r] = []; continue; } // sayfaya dokunulmaz, HATA
  $P[$r] = [["<figure><img src=\"/img/slide-1-800.webp?v=e121a8e7\" width=\"1100\" height=\"600\" alt=\"{$a[2]}\" loading=\"lazy\"><figcaption>",
    "<figure style=\"text-align:center\"><img src=\"{$v[720]}\" srcset=\"{$v[480]} 480w, {$v[720]} 720w, {$v[895]} 895w\" sizes=\"(max-width:520px) calc(100vw - 40px), 460px\" width=\"895\" height=\"1120\" alt=\"{$a[3]}\" loading=\"lazy\" decoding=\"async\" style=\"max-width:460px;margin:0 auto\"><figcaption>", 1]];
}
$APP = ['app/index.html' => [['private transfers (Adinden Turizm). Choose', 'private transfers. Choose', 1]],
        'app/sw.js'      => [['var SHELL = "aav-shell-v20";', 'var SHELL = "aav-shell-v21";', 1]]];

// Bir dosyanin yeni halini hazirlar: ['eski', yeni metin] | ['zaten', null] | ['hata', sebep]
function hazirla($rel, $s, $ciftler) {
  $hepsi = true; $hic = true;
  foreach ($ciftler as $c) { $n = substr_count($s, $c[0]); if ($n !== $c[2]) $hepsi = false; if ($n !== 0) $hic = false; }
  $html = substr($rel, -5) === '.html';
  if ($hic) {
    foreach ($ciftler as $c) if ($c[1] !== '' && substr_count($s, $c[1]) < $c[2]) return ['hata', 'capalar ne eski ne yeni halde'];
    if ($html && adinden_say($s) !== 0) return ['hata', 'zaten yeni gorunuyor ama "adinden" var'];
    return ['zaten', null];
  }
  if (!$hepsi) {
    $d = []; foreach ($ciftler as $c) { $n = substr_count($s, $c[0]); if ($n !== $c[2]) $d[] = strip_tags($c[0]) . " $n kez (beklenen {$c[2]})"; }
    return ['hata', 'capa sayisi tutmadi: ' . implode('; ', $d)];
  }
  $y = $s; $uz = strlen($s); $yn = [];
  foreach ($ciftler as $c) { if ($c[1] !== '') $yn[$c[1]] = substr_count($s, $c[1]); }
  foreach ($ciftler as $c) { $y = str_replace($c[0], $c[1], $y); $uz += $c[2] * (strlen($c[1]) - strlen($c[0])); }
  if (strlen($y) !== $uz) return ['hata', 'yeni boy dogrulanamadi'];
  foreach ($ciftler as $c) {
    if (substr_count($y, $c[0]) !== 0) return ['hata', 'eski metin kaldi'];
    if ($c[1] !== '' && substr_count($y, $c[1]) !== $yn[$c[1]] + $c[2]) return ['hata', 'yeni metin sayisi tutmadi'];
  }
  if ($html) {
    if (adinden_say($y) !== 0) return ['hata', 'sonucta "adinden" kaldi'];
    $l0 = ld_json($s); $l1 = ld_json($y);
    if ($l1[0] !== $l0[0] || $l1[1] !== 0) return ['hata', "JSON-LD dogrulanamadi (once {$l0[0]} blok/{$l0[1]} gecersiz, sonra {$l1[0]}/{$l1[1]})"];
  }
  return ['eski', $y];
}

// ---- 1) + 2) site sayfalari
foreach ($P as $rel => $ciftler) {
  if (isset($EKSIK[$rel])) { $hata[] = "$rel: {$EKSIK[$rel]}; dokunulmadi"; continue; }
  $s = oku("$PUB/$rel"); if ($s === false) { $hata[] = "$rel yok/okunamiyor/yazilamiyor"; continue; }
  $h = hazirla($rel, $s, $ciftler);
  if ($h[0] === 'zaten') { $zaten++; continue; }
  if ($h[0] === 'hata') { $hata[] = "$rel: {$h[1]}; dokunulmadi"; continue; }
  $e = yaz("$PUB/$rel", $h[1], $rel); if ($e) $hata[] = "$rel: $e"; else $deg[] = $rel;
}

// ---- 3) uygulama: ya ikisi birden ya hicbiri
$ai = oku("$PUB/app/index.html"); $sw = oku("$PUB/app/sw.js");
if ($ai === false || $sw === false) $hata[] = 'app/index.html ya da app/sw.js yok/okunamiyor/yazilamiyor; uygulamaya dokunulmadi';
else {
  $ha = hazirla('app/index.html', $ai, $APP['app/index.html']);
  if ($ha[0] === 'zaten') $zaten++;
  elseif ($ha[0] === 'hata') $hata[] = "app/index.html: {$ha[1]}; uygulamaya dokunulmadi";
  else {
    $hs = hazirla('app/sw.js', $sw, $APP['app/sw.js']);
    if ($hs[0] !== 'eski') $hata[] = 'app/sw.js: aav-shell-v20 tam 1 kez degil' . ($hs[0] === 'hata' ? " ({$hs[1]})" : ' (zaten v21?)') . '; uygulamaya dokunulmadi';
    else {
      $e = yaz("$PUB/app/index.html", $ha[1], 'app/index.html');
      if ($e) $hata[] = "app/index.html: $e; uygulamaya dokunulmadi";
      else {
        $e = yaz("$PUB/app/sw.js", $hs[1], 'app/sw.js');
        if ($e) { @copy("$BAK/app/index.html", "$PUB/app/index.html"); $hata[] = "app/sw.js: $e; app/index.html yedekten geri kondu"; }
        else { $deg[] = 'app/index.html'; $deg[] = 'app/sw.js (aav-shell-v20 -> v21)'; }
      }
    }
  }
}

// ---- son tarama: hicbir sayfada "adinden" kalmamali (yalniz rapor)
$kalan = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($PUB, FilesystemIterator::SKIP_DOTS));
foreach ($it as $fi) {
  $f = $fi->getPathname(); $rel = substr($f, strlen($PUB) + 1);
  if (substr($f, -5) !== '.html' || preg_match('#(^|/)yedek#', $rel) || is_link($f) || !$fi->isFile()) continue;
  $s = @file_get_contents($f); if ($s !== false && adinden_say($s) !== 0) $kalan[] = $rel;
}
if ($kalan) $hata[] = 'hala "adinden" gecen sayfa ' . count($kalan) . ': ' . implode(', ', array_slice($kalan, 0, 8));

$ozet = 'degisen ' . count($deg) . ($deg ? ' (' . implode(', ', $deg) . ')' : '') . ", zaten $zaten";
if ($hata) $ozet .= ', HATA ' . count($hata) . ': ' . implode(' | ', array_slice($hata, 0, 8));
echo "$ozet\n";
exit($hata ? 2 : 0);
