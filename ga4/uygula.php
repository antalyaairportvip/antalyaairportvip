<?php
// Google Analytics 4 (sahibin istegi 2026-12-19). Kullanim: php ga4/uygula.php PUBLIC_HTML_DIZINI YEDEK_DIZINI GECICI_DOSYA
// 1) assets/data.js : ADS.ga = olcum kimligi + cerez penceresi metni (ck2) 4 dilde "Google Ads, Google Analytics".
// 2) assets/app.js  : ga4/blok.js, adsEv fonksiyonunun hemen ardina eklenir (cerez-v2 bloklari bayt bayt AYNI kalir; appjs-surum.sh dogrulamasi bozulmaz).
// 3) Site sayfalari (*.html, app/ HARIC - uygulamaya dokunulmaz):
//    - cerez penceresi cumlesi (ck2) 4 dilde,
//    - gizlilik politikasi: "Reklam olcumu (yalnizca izninizle)" paragrafindan sonra tek bir Analytics paragrafi, 4 dilde,
//    - onbellek anahtarlari: assets/app.js?v=20261217c -> 20261219a ve assets/data.js?v=20261217a -> 20261219a
//      (yalnizca app.js VE data.js diskte dogrulanmissa; dogrulanmazsa anahtarlar geri alinir).
// Her dosya ayri: yeni hali varsa atlanir; eski metin TAM 1 kez yoksa o dosyaya HIC dokunulmaz. Yedek: YEDEK_DIZINI/<goreli yol>.
// Her deploy'da guvenle calisir (idempotent). Cikti: tek satir ozet. Cikis kodu: 0 sorunsuz, 2 bazi dosyalar atlandi, 3 kullanim hatasi.
if ($argc < 4) { fwrite(STDERR, "kullanim: php uygula.php PUB BAK TMP\n"); exit(3); }
$PUB = rtrim($argv[1], '/'); $BAK = rtrim($argv[2], '/'); $TMP = $argv[3]; $SRC = __DIR__;
$GA = 'G-2TH6YSXYTF';
$deg = 0; $hata = [];

function yaz($f, $yeni, $rel) {
  global $BAK, $TMP;
  $eski = file_get_contents($f);
  if (file_put_contents($TMP, $yeni) !== strlen($yeni)) return 'gecici yazilamadi';
  $hb = "$BAK/$rel"; @mkdir(dirname($hb), 0700, true);
  if (!copy($f, $hb) || md5_file($hb) !== md5($eski)) { @unlink($TMP); return 'yedek alinamadi'; }
  $izin = fileperms($f) & 0777;
  if (!copy($TMP, $f) || md5_file($f) !== md5($yeni)) { @copy($hb, $f); @unlink($TMP); return 'yazma dogrulanamadi, yedek geri kondu'; }
  @chmod($f, $izin); @unlink($TMP); return '';
}
// Kurallar: [eski, yeni]. Yeni metin zaten varsa kural atlanir; yoksa eski metin TAM 1 kez olmali. Hata olursa null.
function uygula($s, $kurallar, &$neden) {
  foreach ($kurallar as $i => $k) {
    if (strpos($s, $k[1]) !== false) continue;
    $n = substr_count($s, $k[0]);
    if ($n !== 1) { $neden = 'kural ' . ($i + 1) . " eslesmedi ($n)"; return null; }
    $s = str_replace($k[0], $k[1], $s);
    if (substr_count($s, $k[1]) !== 1 || strpos($s, $k[0]) !== false && strpos($k[1], $k[0]) === false) { $neden = 'kural ' . ($i + 1) . ' dogrulanamadi'; return null; }
  }
  return $s;
}

// ---- metinler
$CK = [ // [eski, yeni] cerez penceresi ck2 (sayfada <p data-t="ck2"> icinde ve data.js sozlugunde ayni metin)
  'tr' => ['Sitenin çalışması için gerekli kayıtlar her zaman kullanılır. Reklam ölçümü (Google Ads) için çerez ve benzeri teknolojileri yalnızca izin verirseniz kullanırız. Tercihinizi istediğiniz zaman değiştirebilirsiniz.',
           'Sitenin çalışması için gerekli kayıtlar her zaman kullanılır. Reklam ölçümü ve site istatistikleri (Google Ads, Google Analytics) için çerez ve benzeri teknolojileri yalnızca izin verirseniz kullanırız. Tercihinizi istediğiniz zaman değiştirebilirsiniz.'],
  'en' => ['Records needed to run the site are always used. We use cookies and similar technologies for advertising measurement (Google Ads) only if you allow it. You can change your choice at any time.',
           'Records needed to run the site are always used. We use cookies and similar technologies for advertising measurement and site statistics (Google Ads, Google Analytics) only if you allow it. You can change your choice at any time.'],
  'de' => ['Für den Betrieb der Website notwendige Daten werden immer verwendet. Für die Werbemessung (Google Ads) setzen wir Cookies und ähnliche Technologien nur mit Ihrer Einwilligung ein. Sie können Ihre Auswahl jederzeit ändern.',
           'Für den Betrieb der Website notwendige Daten werden immer verwendet. Für die Werbemessung und Website-Statistik (Google Ads, Google Analytics) setzen wir Cookies und ähnliche Technologien nur mit Ihrer Einwilligung ein. Sie können Ihre Auswahl jederzeit ändern.'],
  'ru' => ['Данные, необходимые для работы сайта, используются всегда. Для измерения эффективности рекламы (Google Ads) мы используем cookie и аналогичные технологии только с вашего согласия. Вы можете изменить выбор в любое время.',
           'Данные, необходимые для работы сайта, используются всегда. Для измерения эффективности рекламы и статистики сайта (Google Ads, Google Analytics) мы используем cookie и аналогичные технологии только с вашего согласия. Вы можете изменить выбор в любое время.'],
];
$PV = [ // gizlilik politikasi: [mevcut paragraf, mevcut paragraf + yeni Analytics paragrafi]
  'tr' => '<p>Reklam ölçümü (yalnızca izninizle): Google Ads reklamlarımızın sonuçlarını ölçmek için Google etiketi ve Google’ın reklam çerezleri (ör. _gcl_aw, _gcl_au) kullanılır. “Reddet” derseniz ya da hiç seçim yapmazsanız Google etiketi yüklenmez ve bu çerezler yerleştirilmez.</p>',
  'en' => '<p>Advertising measurement (only with your consent): to measure the results of our Google Ads, the Google tag and Google’s advertising cookies (e.g. _gcl_aw, _gcl_au) are used. If you choose “Decline” or make no choice, the Google tag is not loaded and these cookies are not set.</p>',
  'de' => '<p>Werbemessung (nur mit Ihrer Einwilligung): Zur Messung der Ergebnisse unserer Google-Ads-Anzeigen werden das Google-Tag und Googles Werbe-Cookies (z. B. _gcl_aw, _gcl_au) verwendet. Wenn Sie „Ablehnen“ wählen oder keine Auswahl treffen, wird das Google-Tag nicht geladen und diese Cookies werden nicht gesetzt.</p>',
  'ru' => '<p>Измерение рекламы (только с вашего согласия): для оценки результатов рекламы Google Ads используются тег Google и рекламные cookie Google (например, _gcl_aw, _gcl_au). Если вы выберете «Отклонить» или не сделаете выбор, тег Google не загружается и эти cookie не устанавливаются.</p>',
];
$PY = [
  'tr' => '<p>Site istatistikleri (yalnızca izninizle): sitenin nasıl kullanıldığını (ziyaret edilen sayfalar, cihaz türü, yaklaşık konum, rezervasyon/WhatsApp/telefon tıklamaları) ölçmek için Google Analytics ve çerezleri (ör. _ga, _ga_*) kullanılır. “Kabul et” demezseniz bu çerezler yerleştirilmez; Google’a yalnızca çerez içermeyen, kimliksiz sinyaller gidebilir.</p>',
  'en' => '<p>Site statistics (only with your consent): to measure how the site is used (pages visited, device type, approximate location, booking/WhatsApp/phone clicks), Google Analytics and its cookies (e.g. _ga, _ga_*) are used. If you do not choose “Accept”, these cookies are not set; only cookieless, anonymous signals may be sent to Google.</p>',
  'de' => '<p>Website-Statistik (nur mit Ihrer Einwilligung): Um zu messen, wie die Website genutzt wird (besuchte Seiten, Gerätetyp, ungefährer Standort, Klicks auf Buchung/WhatsApp/Telefon), werden Google Analytics und seine Cookies (z. B. _ga, _ga_*) verwendet. Wenn Sie nicht „Akzeptieren“ wählen, werden diese Cookies nicht gesetzt; an Google können nur cookielose, anonyme Signale gesendet werden.</p>',
  'ru' => '<p>Статистика сайта (только с вашего согласия): чтобы понимать, как используется сайт (просмотренные страницы, тип устройства, приблизительное местоположение, нажатия на бронирование/WhatsApp/телефон), используются Google Analytics и его cookie (например, _ga, _ga_*). Если вы не выберете «Принять», эти cookie не устанавливаются; в Google могут передаваться только анонимные сигналы без cookie.</p>',
];

// ---- 1) data.js
$DJS = "$PUB/assets/data.js"; $djs_ok = false;
$ADS_ESKI = '"tel": "MzdBCP7ejs4dENjT46xF"}};';
$ADS_YENI = $ADS_ESKI . 'ADS.ga="' . $GA . '";';
if (is_file($DJS) && !is_link($DJS)) {
  $s = file_get_contents($DJS);
  $K = [[$ADS_ESKI, $ADS_YENI]];
  foreach ($CK as $c) $K[] = ['"ck2": "' . $c[0] . '"', '"ck2": "' . $c[1] . '"'];
  $neden = ''; $y = uygula($s, $K, $neden);
  if ($y === null) $hata[] = "assets/data.js: $neden";
  elseif ($y !== $s) { $e = yaz($DJS, $y, 'assets/data.js'); if ($e) $hata[] = "assets/data.js: $e"; else $deg++; }
  $s = file_get_contents($DJS);
  $djs_ok = substr_count($s, $ADS_YENI) === 1;
  foreach ($CK as $c) if (strpos($s, '"ck2": "' . $c[1] . '"') === false) $djs_ok = false;
} else $hata[] = 'assets/data.js yok';

// ---- 2) app.js
$AJS = "$PUB/assets/app.js"; $ajs_ok = false;
$BLOK = file_get_contents("$SRC/blok.js");
$CAPA = '  try{gtag("event","conversion",o)}catch(e){}}' . "\n";
if ($BLOK === false || strpos($BLOK, '/* ga4 (sahibin istegi 2026-12-19)') !== 0) $hata[] = 'ga4/blok.js okunamadi';
elseif (is_file($AJS) && !is_link($AJS)) {
  $s = file_get_contents($AJS);
  if (strpos($s, $BLOK) === false) {
    if (strpos($s, '/* ga4 (sahibin istegi') !== false) $hata[] = 'assets/app.js: ga4 blogu farkli bir halde var; dokunulmadi';
    elseif (substr_count($s, $CAPA) !== 1) $hata[] = 'assets/app.js: capa satiri tam 1 kez yok; dokunulmadi';
    else {
      $y = str_replace($CAPA, $CAPA . $BLOK, $s);
      if (strlen($y) !== strlen($s) + strlen($BLOK) || substr_count($y, $BLOK) !== 1) $hata[] = 'assets/app.js: yeni hal dogrulanamadi';
      else { $e = yaz($AJS, $y, 'assets/app.js'); if ($e) $hata[] = "assets/app.js: $e"; else $deg++; }
    }
  }
  $ajs_ok = substr_count(file_get_contents($AJS), $BLOK) === 1;
} else $hata[] = 'assets/app.js yok';

// ---- 3) site sayfalari (app/ ve yedek klasorleri haric)
$tamam = $ajs_ok && $djs_ok;
$AK = ['assets/app.js?v=20261217c"', 'assets/app.js?v=20261219a"'];
$DK = ['assets/data.js?v=20261217a"', 'assets/data.js?v=20261219a"'];
$sayfa = 0; $atla = 0;
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($PUB, FilesystemIterator::SKIP_DOTS));
foreach ($it as $fi) {
  $f = $fi->getPathname(); $rel = substr($f, strlen($PUB) + 1);
  if (substr($f, -5) !== '.html' || strpos($rel, 'app/') === 0 || preg_match('#(^|/)yedek#', $rel) || is_link($f) || !$fi->isFile()) continue;
  $s = file_get_contents($f); $y = $s; $neden = '';
  $dil = preg_match('/<html lang="(tr|en|de|ru)"/', $s, $m) ? $m[1] : '';
  if ($tamam) {
    // cerez penceresi cumlesi
    if ($dil && strpos($y, 'data-t="ck2"') !== false) {
      $r = uygula($y, [['<p data-t="ck2">' . $CK[$dil][0] . '</p>', '<p data-t="ck2">' . $CK[$dil][1] . '</p>']], $neden);
      if ($r === null) { $hata[] = "$rel: cerez metni $neden"; $atla++; continue; } $y = $r;
    }
    // gizlilik politikasi paragrafi
    if ($dil && (strpos($y, $PV[$dil]) !== false || strpos($y, $PY[$dil]) !== false)) {
      $r = uygula($y, [[$PV[$dil], $PV[$dil] . $PY[$dil]]], $neden);
      if ($r === null) { $hata[] = "$rel: gizlilik $neden"; $atla++; continue; } $y = $r;
    }
    $y = str_replace([$AK[0], $DK[0]], [$AK[1], $DK[1]], $y);
  } else {
    $y = str_replace([$AK[1], $DK[1]], [$AK[0], $DK[0]], $y); // dogrulanamadi: anahtarlari geri al
  }
  if ($y === $s) continue;
  $e = yaz($f, $y, $rel);
  if ($e) { $hata[] = "$rel: $e"; $atla++; } else { $deg++; $sayfa++; }
}

$ozet = "degisen $deg, sayfa $sayfa, app.js " . ($ajs_ok ? 'tamam' : 'YOK') . ', data.js ' . ($djs_ok ? 'tamam' : 'YOK');
if ($hata) $ozet .= ', HATA ' . count($hata) . ': ' . implode(' | ', array_slice($hata, 0, 8));
echo "$ozet\n";
exit($hata ? 2 : 0);
