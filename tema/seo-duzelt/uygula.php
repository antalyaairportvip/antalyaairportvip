<?php
// SEO / mobil denetim duzeltmeleri (2026-12-23). Kullanim: php tema/seo-duzelt/uygula.php PUBLIC_HTML_DIZINI YEDEK_DIZINI   (bir kez; isareti seo-duzelt-calistir.sh koyar)
// Rezervasyon formu (alanlar, id/name/option), assets/app.js + data.js (ve ?v=), app/app.js, POST verisi, PHP dosyalari, paneller, favicon, yonlendirmeler,
// canonical/hreflang/robots ve FAQPage JSON-LD DEGISMEZ. Depodaki sayfalar (blog, turlar, hakkimizda alt sayfalari) ve yd/*.css depoda zaten yeni halde gelir -> "zaten".
//  Site sayfalari (*.html; app/ ve yedek klasorleri HARIC):
//   1) SSS cevaplari gorunur: her <details class="faq"> -> <details class="faq" open> (sayfadaki hepsi).
//   2) Rusca sayfalar (ru/, /yd/tema.css ya da satir ici yazi tipi kullanan; capa barlow-condensed-tr-700 preload'u TAM 1 kez): ardina Onest 400 +
//      Roboto Condensed 700 Kiril dosyalarinin preload'u (yd/tema.css'te bu yuzler artik font-display:swap; Rusca basliklar ve metin gercekten Onest/Roboto Condensed).
//   3) TURSAB yazimi dile gore tek bicim: TR/EN "TÜRSAB No 13848", DE "TÜRSAB-Nr. 13848", RU "TÜRSAB № 13848" ("TÜRSAB 13848", "TÜRSAB No: 13848",
//      "TÜRSAB No. 13848" -> o dilin bicimi; JSON-LD "identifier" her dilde "TÜRSAB No 13848"). EN bolge aciklamalari 155 karakteri gecmesin diye
//      "Fixed net price per vehicle, meet & greet, pay in the car. TÜRSAB 13848." -> "Fixed net price per car, meet & greet, pay on board. TÜRSAB No 13848."
//   4) Hakkimizda (4 dil) + 21 sayfa daha (156-160 karakter; $ACK) meta description + og:description 150-155 karakter (ayni anlam, ayni anahtar kelimeler).
//   5) 4 ana sayfa satir ici stil: Kiril yuzleri font-display:optional -> swap (8), Kiril icin olculu yedek yuzler (Arial, size-adjust; CLS olmasin),
//      dil dugmeleri (<=560px) 11.5px -> 12px, "7/24 TELEFON VE WHATSAPP" 11.5px -> 12px (harf araligi 1.5 -> 1.2px, genislik ayni).
//      (Taze kurulumda tema/ana/*.html zaten bu halde gelir -> "zaten".)
//  Uygulama /app/ (ya hepsi ya hicbiri):
//   app/index.html: <title> + description (TR, varsayilan dil), 4 gizli pencere (menu, dil, ekstralar, yukle; id/icerik AYNI) </main> ile <footer> arasina
//     (baslik sirasi h1 -> h2; pencereler position:fixed, gorunum ayni), "TÜRSAB 13848" -> "TÜRSAB No 13848" (cip + 2 logo alt);
//   app/style.css sonuna blok: Rusca (html[lang=ru]) metin Onest, basliklar Roboto Condensed (sitedeki /yd/fonts dosyalari, yalniz Kiril harfleri,
//     yalniz Rusca secilince iner), #lgc / telif / ₺ en az 12px; app/i18n.js ft: "TÜRSAB No: 13848" -> "TÜRSAB No 13848", "TÜRSAB-Nr.: 13848" -> "TÜRSAB-Nr. 13848";
//   app/sw.js var SHELL = "aav-shell-vN"; -> vN+1.
// Dosya basina: capa beklenen sayida degilse O DOSYAYA DOKUNULMAZ, HATA. Zaten yeni haldeyse "zaten". Her sayfada once/sonra ayni olmali:
// JSON-LD blok sayisi/gecerliligi, FAQPage bloklari (bayt bayt), form ogeleri (input/select/option/textarea/button/form etiketleri), id listesi, app.js/data.js anahtarlari.
// Gecici dosya hedefin yaninda (<dosya>.seo-yeni.PID), izinler korunur, rename ile yerine konur, diskte md5 ile dogrulanir.
// Yedek: YEDEK_DIZINI/<goreli yol>. Cikti: ozet satiri + her hata icin "HATA ..." satiri. Cikis: 0 sorunsuz, 2 hata var, 3 kullanim.
if ($argc < 3) { fwrite(STDERR, "kullanim: php uygula.php PUB BAK\n"); exit(3); }
$PUB = rtrim($argv[1], '/'); $BAK = rtrim($argv[2], '/');
$hata = []; $say = ['faq' => 0, 'ru' => 0, 'tursab' => 0, 'hak' => 0, 'acik' => 0, 'ana' => 0]; $sd = 0; $sz = 0;

function oku($f) { return (is_file($f) && !is_link($f) && is_readable($f) && is_writable($f)) ? file_get_contents($f) : false; }
function yaz($f, $yeni, $rel) {
  global $BAK;
  $eski = file_get_contents($f); $t = $f . '.seo-yeni.' . getmypid();
  if (file_put_contents($t, $yeni) !== strlen($yeni) || md5_file($t) !== md5($yeni)) { @unlink($t); return 'gecici dosya yazilamadi'; }
  $hb = "$BAK/$rel"; if (!is_dir(dirname($hb))) @mkdir(dirname($hb), 0700, true);
  if (!is_file($hb) && (!copy($f, $hb) || md5_file($hb) !== md5($eski))) { @unlink($hb); @unlink($t); return 'yedek alinamadi'; }
  @chmod($t, fileperms($f) & 0777);
  if (!rename($t, $f)) { @unlink($t); return 'yerine konamadi'; }
  clearstatcache(); if (md5_file($f) !== md5($yeni)) { @copy($hb, $f); return 'diskte dogrulanamadi, yedek geri kondu'; }
  return '';
}
// dokunulmamasi gerekenlerin parmak izi
function iz($s) {
  preg_match_all('#<script[^>]*type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', $s, $m);
  $bad = 0; $faq = '';
  foreach ($m[1] as $j) { json_decode($j); if (json_last_error() !== JSON_ERROR_NONE) $bad++; if (strpos($j, '"@type":"FAQPage"') !== false) $faq .= md5($j); }
  preg_match_all('#assets/(?:app|data)\.js\?v=[0-9a-z]+#', $s, $k);
  preg_match_all('#<(?:input|select|option|textarea|button|form)\b[^>]*>#i', $s, $fo); $fo = $fo[0]; sort($fo);
  preg_match_all('#\sid="([^"]*)"#', $s, $id); $id = $id[1]; sort($id);
  return count($m[1]) . '/' . $bad . '|' . md5($faq) . '|' . implode(',', $k[0]) . '|' . md5(implode("\n", $fo)) . '|' . md5(implode(',', $id));
}
// Ciftler: [eski, yeni, sayi]. sayi>=1: eski TAM o kadar (ya da yeni en az o kadar -> zaten); -1: eskinin hepsi (en az 1; yoksa yeni en az 1 -> zaten);
// 0: istege bagli (eski varsa hepsi, yoksa atla). Sirayla, guncel metin uzerinde. Donus: ['eski', yeni, [etiketler]] | ['zaten'] | ['hata', sebep]
function hazirla($s, $ciftler) {
  $y = $s; $etk = [];
  foreach ($ciftler as $c) {
    list($e, $n, $k, $et) = $c; $ne = substr_count($y, $e); $nn = substr_count($y, $n);
    $icinde = strpos($n, $e) !== false;
    if ($k >= 1) {
      if ($nn >= $k && ($icinde || $ne === 0)) continue;
      if ($ne !== $k) { preg_match('/^.{0,70}/su', str_replace(['<', '>'], '', $e), $kq); return ['hata', '"' . ($kq[0] ?? '') . "\" $ne kez (beklenen $k)"]; }
    } elseif ($k === -1) {
      if ($ne === 0) { if ($nn >= 1) continue; return ['hata', '"' . substr(strip_tags($e), 0, 50) . '" yok (ne eski ne yeni)']; }
    } else { if ($ne === 0) continue; }
    $uz = strlen($y) + $ne * (strlen($n) - strlen($e));
    $y2 = str_replace($e, $n, $y);
    if (strlen($y2) !== $uz || substr_count($y2, $n) !== $nn + $ne || (!$icinde && substr_count($y2, $e) !== 0))
      return ['hata', 'yeni metin dogrulanamadi: ' . substr(strip_tags($e), 0, 40)];
    $y = $y2; $etk[$et] = 1;
  }
  if ($y === $s) return ['zaten'];
  if (iz($y) !== iz($s)) return ['hata', 'JSON-LD/FAQPage, form ogeleri, id listesi ya da app.js/data.js anahtari degisirdi'];
  return ['eski', $y, array_keys($etk)];
}

// ---- veri
$PRA = '<link rel="preload" as="font" type="font/woff2" href="/assets/fonts/barlow-condensed-tr-700-normal.woff2" crossorigin>';
$PRY = $PRA . "\n" . '<link rel="preload" as="font" type="font/woff2" href="/yd/fonts/onest-cyrillic-400-normal.woff2" crossorigin>'
     . "\n" . '<link rel="preload" as="font" type="font/woff2" href="/yd/fonts/roboto-condensed-cyrillic-700-normal.woff2" crossorigin>';
$TB = ['tr' => 'TÜRSAB No 13848', 'en' => 'TÜRSAB No 13848', 'de' => 'TÜRSAB-Nr. 13848', 'ru' => 'TÜRSAB № 13848'];
$HAK = [
  'hakkimizda.html' => ['Antalya Airport VIP (TÜRSAB 13848): Antalya Havalimanı çıkışlı Mercedes Vito VIP transfer, otel transferi, özel şoförlü ulaşım, şehirlerarası ve kurumsal transfer.',
                        'Antalya Airport VIP (TÜRSAB No 13848): Antalya Havalimanı’ndan Mercedes Vito VIP transfer, otel transferi, özel şoförlü, şehirlerarası ve kurumsal ulaşım.'],
  'en/about-us.html' => ['Antalya Airport VIP (TÜRSAB 13848): Mercedes Vito VIP transfers from Antalya Airport, hotel transfers, private driver services, intercity and corporate transfers.',
                         'Antalya Airport VIP (TÜRSAB No 13848): Mercedes Vito VIP transfers from Antalya Airport, hotel transfers, private driver, intercity &amp; corporate transfers.'],
  'de/ueber-uns.html' => ['Antalya Airport VIP (TÜRSAB 13848): VIP-Transfers im Mercedes Vito ab Flughafen Antalya, Hoteltransfers, Fahrdienst mit Chauffeur, Überland- und Firmentransfers.',
                          'Antalya Airport VIP (TÜRSAB-Nr. 13848): Mercedes Vito VIP-Transfers ab Flughafen Antalya, Hoteltransfers, Chauffeurdienst, Überland- und Firmentransfers.'],
  'ru/o-nas.html' => ['Antalya Airport VIP (TÜRSAB 13848): VIP-трансферы на Mercedes Vito из аэропорта Анталии, трансферы в отели, услуги водителя, междугородние и корпоративные трансферы.',
                      'Antalya Airport VIP (TÜRSAB № 13848): VIP-трансфер на Mercedes Vito из аэропорта Анталии, в отели, услуги водителя, междугородние и корпоративные поездки.'],
];
// 156-160 karakterlik aciklamalar 150-155'e (anlam/anahtar kelime ayni; description + og:description)
$ACK = [
  'blog/antalya-havalimani-transfer-oncesi-kontrol-listesi.html' => ['Antalya Havalimanı transferi rezervasyonu öncesi kontrol listesi: uçuş bilgisi, otel adresi, yolcu ve bagaj sayısı, araç seçimi ve ödeme hakkında kısa rehber.',
    'Antalya Havalimanı transferi rezervasyonu öncesi kontrol listesi: uçuş bilgisi, otel adresi, yolcu ve bagaj sayısı, araç seçimi ve ödeme için kısa rehber.'],
  'de/datenschutz.html' => ['Datenschutz- und Cookie-Richtlinie von Antalya Airport VIP: welche Daten wir verarbeiten, an wen wir sie weitergeben, wie lange wir sie speichern, Ihre Rechte.',
    'Datenschutz- und Cookierichtlinie von Antalya Airport VIP: welche Daten wir verarbeiten, wem wir sie weitergeben, wie lange wir sie speichern, Ihre Rechte.'],
  'de/touren/side-antike-stadt-tour.html' => ['Privater VIP-Tagesausflug mit Chauffeur von Antalya zur antiken Stadt Side, zum Apollotempel und nach Manavgat. Bequemes Privatfahrzeug, flexibles Programm.',
    'Privater VIP-Tagesausflug mit Chauffeur von Antalya zur antiken Stadt Side, zum Apollotempel und nach Manavgat. Bequemer Privatwagen, flexibles Programm.'],
  'en/blog/antalya-airport-transfer-checklist.html' => ['Checklist before booking an Antalya Airport transfer: flight details, hotel address, passenger and luggage count, vehicle choice and payment, in a short guide.',
    'A short checklist before booking your Antalya Airport transfer: flight details, hotel address, passenger and luggage count, vehicle choice and payment.'],
  'en/blog/korkuteli-elmali-akseki-airport-distance.html' => ['Korkuteli, Elmali and Akseki: distance, travel time and private transfer information from Antalya Airport to the highland districts of the Taurus Mountains.',
    'Korkuteli, Elmali and Akseki: distance, travel time and private transfer details from Antalya Airport to the highland districts of the Taurus Mountains.'],
  'en/blog/lycian-coast-hotels-airport-distance.html' => ['Hotels in Olimpos, Adrasan, Kumluca, Finike, Demre, Kas and Kalkan: distance and travel time from the airport, hotel list and long-distance private transfer.',
    'Hotels in Olimpos, Adrasan, Kumluca, Finike, Demre, Kas, Kalkan: distance and travel time from the airport, hotel list and long-distance private transfer.'],
  'en/cancellation-policy.html' => ['Cancellation and refund policy for Antalya Airport VIP transfers: full refund up to 24 hours before, free booking changes and refund times. Antalya Airport VIP.',
    'Cancellation &amp; refund policy for Antalya Airport VIP transfers: full refund up to 24 hours before, free booking changes and refund times. TÜRSAB No 13848.'],
  'en/tours/aspendos-tour.html' => ['Private chauffeur-driven VIP day culture tour from Antalya to the Aspendos Roman Theatre. Comfortable private vehicle for the theatre, Serik and surroundings.',
    'Private chauffeur-driven VIP day culture tour from Antalya to the Aspendos Roman Theatre. Comfortable private vehicle for the theatre, Serik and the area.'],
  'iptal-ve-iade-politikasi.html' => ['Antalya Havalimanı VIP transfer iptal ve iade politikası: 24 saat öncesine kadar tam iade, ücretsiz rezervasyon değişikliği ve iade süresi. Antalya Airport VIP.',
    'Antalya Havalimanı VIP transfer iptal ve iade politikası: 24 saat öncesine kadar tam iade, ücretsiz rezervasyon değişikliği, iade süresi. TÜRSAB No 13848.'],
  'ru/index.html' => ['Индивидуальный VIP трансфер из аэропорта Анталии в Лару, Белек, Кемер, Сиде, Аланью, Каш: фиксированная цена за автомобиль, бесплатная встреча, оплата водителю.',
    'Частный VIP трансфер из аэропорта Анталии в Лару, Белек, Кемер, Сиде, Аланью, Каш: фиксированная цена за автомобиль, бесплатная встреча, оплата водителю.'],
  'ru/transfer-aeroport-antalya-centr-goroda.html' => ['Индивидуальный VIP трансфер из аэропорта Анталии в Центр Анталии: ≈15,5 км, ≈16 мин. Фиксированная цена за автомобиль, встреча с табличкой, оплата водителю.',
    'Индивидуальный VIP трансфер из аэропорта Анталии в Центр Анталии: ≈15,5 км, ≈16 мин. Фиксированная цена за машину, встреча с табличкой, оплата водителю.'],
  'de/flughafen-antalya-bogazkent-transfer.html' => ['Privater VIP-Transfer vom Flughafen Antalya (AYT) nach Boğazkent: ≈41,8 km, ≈41 Min. Festpreis pro Fahrzeug, Abholung mit Namensschild, Zahlung beim Fahrer.',
    'VIP-Privattransfer ab Flughafen Antalya (AYT) nach Boğazkent: ≈41,8 km, ≈41 Min. Festpreis pro Fahrzeug, Abholung mit Namensschild, Zahlung beim Fahrer.'],
  'de/flughafen-antalya-dosemealti-transfer.html' => ['Privater VIP-Transfer vom Flughafen Antalya (AYT) nach Döşemealtı: ≈34,6 km, ≈32 Min. Festpreis pro Fahrzeug, Abholung mit Namensschild, Zahlung beim Fahrer.',
    'VIP-Privattransfer ab Flughafen Antalya (AYT) nach Döşemealtı: ≈34,6 km, ≈32 Min. Festpreis pro Fahrzeug, Abholung mit Namensschild, Zahlung beim Fahrer.'],
  'de/flughafen-antalya-evrenseki-transfer.html' => ['Privater VIP-Transfer vom Flughafen Antalya (AYT) nach Evrenseki: ≈60,1 km, ≈50 Min. Festpreis pro Fahrzeug, Abholung mit Namensschild, Zahlung beim Fahrer.',
    'VIP-Privattransfer ab Flughafen Antalya (AYT) nach Evrenseki: ≈60,1 km, ≈50 Min. Festpreis pro Fahrzeug, Abholung mit Namensschild, Zahlung beim Fahrer.'],
  'de/flughafen-antalya-kemeragzi-transfer.html' => ['Privater VIP-Transfer vom Flughafen Antalya (AYT) nach Kemerağzı: ≈13,1 km, ≈17 Min. Festpreis pro Fahrzeug, Abholung mit Namensschild, Zahlung beim Fahrer.',
    'VIP-Privattransfer ab Flughafen Antalya (AYT) nach Kemerağzı: ≈13,1 km, ≈17 Min. Festpreis pro Fahrzeug, Abholung mit Namensschild, Zahlung beim Fahrer.'],
  'de/flughafen-antalya-kizilagac-transfer.html' => ['Privater VIP-Transfer vom Flughafen Antalya (AYT) nach Kızılağaç: ≈79,9 km, ≈64 Min. Festpreis pro Fahrzeug, Abholung mit Namensschild, Zahlung beim Fahrer.',
    'VIP-Privattransfer ab Flughafen Antalya (AYT) nach Kızılağaç: ≈79,9 km, ≈64 Min. Festpreis pro Fahrzeug, Abholung mit Namensschild, Zahlung beim Fahrer.'],
  'de/flughafen-antalya-konyaalti-transfer.html' => ['Privater VIP-Transfer vom Flughafen Antalya (AYT) nach Konyaaltı: ≈23,5 km, ≈22 Min. Festpreis pro Fahrzeug, Abholung mit Namensschild, Zahlung beim Fahrer.',
    'VIP-Privattransfer ab Flughafen Antalya (AYT) nach Konyaaltı: ≈23,5 km, ≈22 Min. Festpreis pro Fahrzeug, Abholung mit Namensschild, Zahlung beim Fahrer.'],
  'de/flughafen-antalya-korkuteli-transfer.html' => ['Privater VIP-Transfer vom Flughafen Antalya (AYT) nach Korkuteli: ≈75,6 km, ≈62 Min. Festpreis pro Fahrzeug, Abholung mit Namensschild, Zahlung beim Fahrer.',
    'VIP-Privattransfer ab Flughafen Antalya (AYT) nach Korkuteli: ≈75,6 km, ≈62 Min. Festpreis pro Fahrzeug, Abholung mit Namensschild, Zahlung beim Fahrer.'],
  'de/flughafen-antalya-mahmutlar-transfer.html' => ['Privater VIP-Transfer vom Flughafen Antalya (AYT) nach Mahmutlar: ≈141 km, ≈109 Min. Festpreis pro Fahrzeug, Abholung mit Namensschild, Zahlung beim Fahrer.',
    'VIP-Privattransfer ab Flughafen Antalya (AYT) nach Mahmutlar: ≈141 km, ≈109 Min. Festpreis pro Fahrzeug, Abholung mit Namensschild, Zahlung beim Fahrer.'],
  'de/flughafen-antalya-okurcalar-transfer.html' => ['Privater VIP-Transfer vom Flughafen Antalya (AYT) nach Okurcalar: ≈97,5 km, ≈77 Min. Festpreis pro Fahrzeug, Abholung mit Namensschild, Zahlung beim Fahrer.',
    'VIP-Privattransfer ab Flughafen Antalya (AYT) nach Okurcalar: ≈97,5 km, ≈77 Min. Festpreis pro Fahrzeug, Abholung mit Namensschild, Zahlung beim Fahrer.'],
  'de/flughafen-antalya-titreyen-gol-transfer.html' => ['Privater VIP-Transfer vom Flughafen Antalya (AYT) nach Titreyen Göl: ≈71,2 km, ≈59 Min. Festpreis pro Fahrzeug, Abholung mit Namensschild, Zahlung beim Fahrer.',
    'VIP-Privattransfer ab Flughafen Antalya (AYT) nach Titreyen Göl: ≈71,2 km, ≈59 Min. Festpreis pro Fahrzeug, Abholung mit Namensschild, Zahlung beim Fahrer.'],
];
$ENB = ['Fixed net price per vehicle, meet &amp; greet, pay in the car. TÜRSAB 13848."', 'Fixed net price per car, meet &amp; greet, pay on board. TÜRSAB No 13848."'];
// ana sayfa satir ici stil (yd/tema.css ile ayni kurallar)
$CYR = 'unicode-range:U+0301,U+0400-045F,U+0490-0491,U+04B0-04B1,U+2116}';
$FBA = '@font-face{font-family:"Barlow Condensed Fallback";font-weight:700;src:local("Arial Bold"),local("Arial-BoldMT"),local("Liberation Sans Bold"),local("Helvetica Bold");size-adjust:75.43%;ascent-override:132.58%;descent-override:26.52%;line-gap-override:0%;unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD,U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF}';
$RG = 'src:local("Arial"),local("ArialMT"),local("Liberation Sans"),local("Helvetica");'; $BD = 'src:local("Arial Bold"),local("Arial-BoldMT"),local("Liberation Sans Bold"),local("Helvetica Bold");';
$FBK = '@font-face{font-family:"Barlow Fallback";font-weight:400;' . $RG . 'size-adjust:103.5%;ascent-override:93.72%;descent-override:29.47%;line-gap-override:0%;' . $CYR
     . '@font-face{font-family:"Barlow Fallback";font-weight:600;' . $BD . 'size-adjust:98.32%;ascent-override:98.66%;descent-override:31.02%;line-gap-override:0%;' . $CYR
     . '@font-face{font-family:"Barlow Condensed Fallback";font-weight:600;' . $BD . 'size-adjust:84.24%;ascent-override:110.13%;descent-override:28.98%;line-gap-override:0%;' . $CYR
     . '@font-face{font-family:"Barlow Condensed Fallback";font-weight:700;' . $BD . 'size-adjust:84.44%;ascent-override:109.88%;descent-override:28.91%;line-gap-override:0%;' . $CYR;
$ANAC = [['font-display:optional;src:url(/yd/fonts/', 'font-display:swap;src:url(/yd/fonts/', 8, 'ana'],
         [$FBA, $FBA . $FBK, 1, 'ana'],
         ['.y-langs a{min-width:25px;font-size:11.5px;padding:3px}', '.y-langs a{min-width:25px;font-size:12px;padding:3px}', 1, 'ana'],
         ['.y-hot small{display:block;font-size:11.5px;letter-spacing:1.5px;', '.y-hot small{display:block;font-size:12px;letter-spacing:1.2px;', 1, 'ana']];
$ANA = ['index.html' => 1, 'en/index.html' => 1, 'de/index.html' => 1, 'ru/index.html' => 1];

// ---- 1) site sayfalari
$LIS = []; $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($PUB, FilesystemIterator::SKIP_DOTS));
foreach ($it as $fi) { $rel = substr($fi->getPathname(), strlen($PUB) + 1);
  if (substr($rel, -5) === '.html' && strpos($rel, 'app/') !== 0 && !preg_match('#(^|/)yedek#', $rel) && !is_link($fi->getPathname()) && $fi->isFile()) $LIS[] = $rel; }
sort($LIS);
foreach (array_merge(array_keys($ANA), array_keys($HAK), array_keys($ACK)) as $rel) if (!in_array($rel, $LIS, true)) $hata[] = "$rel yok; dokunulmadi";
foreach ($LIS as $rel) {
  $s = oku("$PUB/$rel"); if ($s === false) { $hata[] = "$rel okunamiyor/yazilamiyor; dokunulmadi"; continue; }
  $l = preg_match('#^(en|de|ru)/#', $rel, $mm) ? $mm[1] : 'tr'; $c = [];
  if (isset($HAK[$rel])) $c[] = ['content="' . $HAK[$rel][0] . '"', 'content="' . $HAK[$rel][1] . '"', 2, 'hak'];
  if (isset($ACK[$rel])) $c[] = ['content="' . $ACK[$rel][0] . '"', 'content="' . $ACK[$rel][1] . '"', 2, 'acik'];
  if ($l === 'en' && strpos($s, $ENB[0]) !== false) $c[] = [$ENB[0], $ENB[1], -1, 'tursab'];
  $c[] = ['"identifier":"TÜRSAB No: 13848"', '"identifier":"TÜRSAB No 13848"', 0, 'tursab'];
  foreach (['TÜRSAB 13848', 'TÜRSAB No: 13848', 'TÜRSAB No. 13848'] as $e) $c[] = [$e, $TB[$l], 0, 'tursab'];
  if (strpos($s, '<details class="faq"') !== false) $c[] = ['<details class="faq">', '<details class="faq" open>', -1, 'faq'];
  if ($l === 'ru' && (strpos($s, '/yd/tema.css?v=') !== false || isset($ANA[$rel]))) $c[] = [$PRA, $PRY, 1, 'ru'];
  if (isset($ANA[$rel])) foreach ($ANAC as $x) $c[] = $x;
  $h = hazirla($s, $c);
  if ($h[0] === 'zaten') { $sz++; continue; }
  if ($h[0] === 'hata') { $hata[] = "$rel: {$h[1]}; dokunulmadi"; continue; }
  $e = yaz("$PUB/$rel", $h[1], $rel); if ($e) { $hata[] = "$rel: $e"; continue; }
  $sd++; foreach ($h[2] as $et) $say[$et]++;
}

// ---- 2) uygulama: ya hepsi ya hicbiri
$app = 'degismedi';
$AT = ['<title>VIP – Antalya Airport</title>', '<title>Antalya Havalimanı VIP Transfer – Rezervasyon Uygulaması</title>'];
$AD = ['<meta name="description" content="Antalya Havalimanı VIP transfer rezervasyonu">',
       '<meta name="description" content="Antalya Havalimanı (AYT) VIP transfer uygulaması: güzergâhı seçin, araç başı net fiyatı TL, EUR, USD ya da GBP görün, rezervasyonu hemen gönderin.">'];
$PB = '<div class="lgd mnd" id="mnd" hidden>'; $MA = "\n\n<main>"; $FO = "</main>\n\n<footer>";
// kisa tutuldu: style.css her acilista engelleyici; yalniz temel Kiril yuzleri (Rusca metin icin yeterli)
$ACSS = "\n/* seo-2026-12-23: Rusca yazi tipi (Onest/Roboto Condensed, /yd/fonts) + en az 12px */\n";
foreach ([['AAV Kiril', 400, 'onest'], ['AAV Kiril', 600, 'onest'], ['AAV Kiril Dar', 600, 'roboto-condensed'], ['AAV Kiril Dar', 700, 'roboto-condensed']] as $x)
  $ACSS .= '@font-face{font-family:"' . $x[0] . '";font-weight:' . $x[1] . ';font-display:swap;src:url(/yd/fonts/' . $x[2] . '-cyrillic-' . $x[1] . '-normal.woff2) format("woff2");unicode-range:U+0400-045F,U+0490-0491,U+04B0-04B1,U+2116}' . "\n";
$SY = 'system-ui,-apple-system,"Segoe UI",Roboto,sans-serif';
$ACSS .= 'html[lang=ru] body,html[lang=ru] .btn,html[lang=ru] .lgb,html[lang=ru] .lgl button,html[lang=ru] .lgl a,html[lang=ru] .xbtn{font-family:"AAV Kiril",' . $SY . "}\n"
       . 'html[lang=ru] h1,html[lang=ru] h2,html[lang=ru] h3{font-family:"AAV Kiril Dar","AAV Kiril",' . $SY . "}\n"
       . ".lgb small,.hak,#curopts small{font-size:12px}\n";
$fi = "$PUB/app/index.html"; $fs = "$PUB/app/style.css"; $fn = "$PUB/app/i18n.js"; $fw = "$PUB/app/sw.js";
$si = oku($fi); $ss = oku($fs); $sn = oku($fn); $sw = oku($fw);
if ($si === false || $ss === false || $sn === false || $sw === false) $hata[] = 'app/index.html, style.css, i18n.js ya da sw.js yok/okunamiyor/yazilamiyor; uygulamaya dokunulmadi';
else {
  $zi = substr_count($si, $AT[1]) === 1 && substr_count($si, $AD[1]) === 1 && substr_count($si, "</main>\n\n" . $PB) === 1 && strpos($si, 'TÜRSAB 13848') === false;
  $zs = substr_count($ss, $ACSS) === 1 && substr($ss, -strlen($ACSS)) === $ACSS;
  $zn = strpos($sn, 'ft:"TÜRSAB No: 13848"') === false && strpos($sn, 'ft:"TÜRSAB-Nr.: 13848"') === false && substr_count($sn, 'ft:"TÜRSAB No 13848"') === 2;
  if ($zi && $zs && $zn) $app = 'zaten';
  elseif ($zi || $zs || strpos($ss, '/* seo-2026-12-23') !== false) $hata[] = 'app: seo blogu yarim/farkli halde var; uygulamaya dokunulmadi';
  else {
    $p = strpos($si, "\n\n" . $PB); $q = strpos($si, $MA);
    $ok = substr_count($si, $AT[0]) === 1 && substr_count($si, $AD[0]) === 1 && substr_count($si, $PB) === 1 && substr_count($si, $MA) === 1 && substr_count($si, $FO) === 1
      && substr_count($si, '<span>TÜRSAB 13848</span>') === 1 && substr_count($si, 'alt="TÜRSAB 13848"') === 2 && substr_count($si, 'TÜRSAB 13848') === 3 && $p !== false && $q !== false && $p < $q;
    $B = $ok ? substr($si, $p + 2, $q - $p - 2) : '';   // "\n\n" + B + "\n\n<main>"  ->  B </main> ile <footer> arasina
    // pencere blogu: yalniz 4 gizli .lgd penceresi, icinde main/form/h1 yok
    if ($ok && (substr_count($B, '<div class="lgd') !== 4 || preg_match('#<main|<form|<h1|<section|<footer#', $B) || substr_count($B, ' id="lgd" hidden>') !== 1 || substr_count($B, ' id="xd" hidden>') !== 1 || substr_count($B, ' id="ind" hidden>') !== 1)) $ok = false;
    if (!$ok) $hata[] = 'app/index.html: capalar (title, description, pencere blogu, main/footer, TÜRSAB 13848 x3) beklenen sayida degil; uygulamaya dokunulmadi';
    elseif (substr_count($ss, '.lgb small{') !== 1 || substr_count($ss, '.hak{font-size:11.5px') !== 1) $hata[] = 'app/style.css: .lgb small / .hak capasi yok; uygulamaya dokunulmadi';
    elseif (substr_count($sn, 'ft:"TÜRSAB No: 13848"') !== 2 || substr_count($sn, 'ft:"TÜRSAB-Nr.: 13848"') !== 1) $hata[] = 'app/i18n.js: ft capasi beklenen sayida degil; uygulamaya dokunulmadi';
    elseif (preg_match_all('#var SHELL = "aav-shell-v(\d+)";#', $sw, $m) !== 1) $hata[] = 'app/sw.js: var SHELL = "aav-shell-vN"; tam 1 kez degil; uygulamaya dokunulmadi';
    else {
      $yi = substr($si, 0, $p) . substr($si, $q);
      $yi = str_replace($FO, "</main>\n\n" . $B . "\n\n<footer>", $yi);
      $yi = str_replace([$AT[0], $AD[0], '<span>TÜRSAB 13848</span>', 'alt="TÜRSAB 13848"'], [$AT[1], $AD[1], '<span>TÜRSAB No 13848</span>', 'alt="TÜRSAB No 13848"'], $yi);
      $ys = $ss . $ACSS;
      $yn = str_replace(['ft:"TÜRSAB No: 13848"', 'ft:"TÜRSAB-Nr.: 13848"'], ['ft:"TÜRSAB No 13848"', 'ft:"TÜRSAB-Nr. 13848"'], $sn);
      $n = (int)$m[1][0]; $ysw = str_replace($m[0][0], 'var SHELL = "aav-shell-v' . ($n + 1) . '";', $sw);
      $h1 = strpos($yi, '<h1'); $h2 = strpos($yi, '<h2');
      if (iz($yi) !== iz($si) || $h1 === false || $h2 === false || $h1 > $h2 || strpos($yi, 'TÜRSAB 13848') !== false || substr_count($yi, $PB) !== 1
          || strlen($yi) - strlen($si) !== (strlen($AT[1]) - strlen($AT[0])) + (strlen($AD[1]) - strlen($AD[0])) + 9 || substr_count($yi, $B) !== 1 || strlen($yn) !== strlen($sn) - 3 || strpos($ysw, 'aav-shell-v' . ($n + 1)) === false)
        $hata[] = 'app: yeni hal dogrulanamadi; uygulamaya dokunulmadi';
      else {
        $yapilan = [];
        foreach ([['app/index.html', $fi, $yi], ['app/style.css', $fs, $ys], ['app/i18n.js', $fn, $yn], ['app/sw.js', $fw, $ysw]] as $x) {
          $e = yaz($x[1], $x[2], $x[0]);
          if ($e) { foreach ($yapilan as $g) @copy("$BAK/$g[0]", $g[1]); $hata[] = "$x[0]: $e; uygulama dosyalari yedekten geri kondu"; $yapilan = null; break; }
          $yapilan[] = $x;
        }
        if ($yapilan !== null) $app = "index.html + style.css + i18n.js + sw.js (aav-shell-v$n -> v" . ($n + 1) . ')';
      }
    }
  }
}
echo "yama: degisen sayfa $sd (SSS acik {$say['faq']}, Rusca preload {$say['ru']}, TURSAB yazimi {$say['tursab']}, hakkimizda aciklama {$say['hak']}, diger aciklama {$say['acik']}, ana sayfa stil {$say['ana']}), zaten $sz; uygulama: $app"
  . ($hata ? ', HATA ' . count($hata) : '') . "\n";
foreach (array_slice($hata, 0, 20) as $h) echo "HATA $h\n";
exit($hata ? 2 : 0);
