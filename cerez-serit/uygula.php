<?php
// Cerez seridi (sahibin istegi 2026-12-19: "bant kalsin ... ince bir serit olsun"). Kullanim: php cerez-serit/uygula.php PUBLIC_HTML_DIZINI YEDEK_DIZINI GECICI_DOSYA
// 1) assets/app.js : cerez-serit/blok.js dosyanin SONUNA bir kez eklenir. Onceki bloklar (cerez-v2, menu-kaydir, dil-oto, ga4) bayt bayt AYNI kalir;
//    onlarin dogrulamalari bozulmaz. Blok cerez penceresini ince serit yapar, WhatsApp/Telegram/Ara/Uygulama dugmelerini seridin ustune kaydirir,
//    serit cumlesini 4 dilde kisaltir (yalnizca tarayicida; data.js ve sayfa metinleri DEGISMEZ). Izin mantigi DEGISMEZ.
// 2) Site sayfalari (*.html; app/ ve yedek klasorleri HARIC): assets/app.js?v=20261219a -> 20261220a, yalnizca app.js'te ga4 VE cerez-serit
//    bloklari diskte dogrulanmissa. Dogrulanmazsa 20261220a -> 20261219a geri alinir.
// data.js, sayfa metinleri, gizlilik metinleri ve mobil uygulama (/app/) DEGISMEZ. Her dosya ayri: yedek YEDEK_DIZINI/<goreli yol>.
// Her deploy'da guvenle calisir (idempotent). Cikti: tek satir ozet. Cikis kodu: 0 sorunsuz, 2 bazi dosyalar atlandi, 3 kullanim hatasi.
if ($argc < 4) { fwrite(STDERR, "kullanim: php uygula.php PUB BAK TMP\n"); exit(3); }
$PUB = rtrim($argv[1], '/'); $BAK = rtrim($argv[2], '/'); $TMP = $argv[3]; $SRC = __DIR__;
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

// ---- 1) app.js
$AJS = "$PUB/assets/app.js"; $ajs_ok = false;
$BLOK = file_get_contents("$SRC/blok.js");
$GA4 = file_get_contents("$SRC/../ga4/blok.js");
if ($BLOK === false || strpos($BLOK, '/* cerez-serit (sahibin istegi 2026-12-19)') !== 0 || substr($BLOK, -1) !== "\n") $hata[] = 'cerez-serit/blok.js okunamadi';
elseif ($GA4 === false || $GA4 === '') $hata[] = 'ga4/blok.js okunamadi';
elseif (is_file($AJS) && !is_link($AJS)) {
  $s = file_get_contents($AJS);
  if (strpos($s, $BLOK) === false) {
    if (strpos($s, '/* cerez-serit (') !== false) $hata[] = 'assets/app.js: cerez-serit blogu farkli bir halde var; dokunulmadi';
    elseif (substr_count($s, $GA4) !== 1) $hata[] = 'assets/app.js: ga4 blogu dogrulanamadi; dokunulmadi';
    elseif ($s === '' || substr($s, -1) !== "\n") $hata[] = 'assets/app.js: dosya sonu beklenen halde degil; dokunulmadi';
    else {
      $y = $s . $BLOK;
      if (strlen($y) !== strlen($s) + strlen($BLOK) || substr_count($y, $BLOK) !== 1 || strncmp($y, $s, strlen($s)) !== 0) $hata[] = 'assets/app.js: yeni hal dogrulanamadi';
      else { $e = yaz($AJS, $y, 'assets/app.js'); if ($e) $hata[] = "assets/app.js: $e"; else $deg++; }
    }
  }
  $s = file_get_contents($AJS);
  $ajs_ok = substr_count($s, $BLOK) === 1 && substr_count($s, $GA4) === 1;
} else $hata[] = 'assets/app.js yok';

// ---- 2) site sayfalari (app/ ve yedek klasorleri haric): onbellek anahtari
$AK = ['assets/app.js?v=20261219a"', 'assets/app.js?v=20261220a"'];
$sayfa = 0;
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($PUB, FilesystemIterator::SKIP_DOTS));
foreach ($it as $fi) {
  $f = $fi->getPathname(); $rel = substr($f, strlen($PUB) + 1);
  if (substr($f, -5) !== '.html' || strpos($rel, 'app/') === 0 || preg_match('#(^|/)yedek#', $rel) || is_link($f) || !$fi->isFile()) continue;
  $s = file_get_contents($f);
  $y = $ajs_ok ? str_replace($AK[0], $AK[1], $s) : str_replace($AK[1], $AK[0], $s);
  if ($y === $s) continue;
  $e = yaz($f, $y, $rel);
  if ($e) $hata[] = "$rel: $e"; else { $deg++; $sayfa++; }
}

$ozet = "degisen $deg, sayfa $sayfa, app.js " . ($ajs_ok ? 'tamam' : 'YOK (anahtarlar 20261219a)');
if ($hata) $ozet .= ', HATA ' . count($hata) . ': ' . implode(' | ', array_slice($hata, 0, 8));
echo "$ozet\n";
exit($hata ? 2 : 0);
