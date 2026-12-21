<?php
// TÜRSAB Dijital Doğrulama logosu + alt bilgi (e-posta, havalimanı haritası, telif satırı) — sahibin isteği 2026-12-18.
// Kullanım: php tursab-dds/uygula.php PUBLIC_HTML_DIZINI YEDEK_DIZINI GECICI_DOSYA
// Site: tüm *.html (app/ hariç). Her düzenleme ayrı: yeni hali varsa atlanır, eski metin TAM 1 kez yoksa o dosyaya HİÇ dokunulmaz.
// Uygulama: app/index.html, app/style.css (sona blok), app/sw.js (sürüm v15->v16 + yeni resimler).
// Resimler: tursab-dds/*.png|webp -> public_html/img/ ve app/img/ (yoksa kopyalanır; varsa aynı olmalı).
// Her değişen dosyanın aslı YEDEK_DIZINI/<göreli yol> altına alınır. Çıktı: tek satır özet. Çıkış kodu: 0 sorunsuz, 2 bazı dosyalar atlandı.
if ($argc < 4) { fwrite(STDERR, "kullanim\n"); exit(3); }
$PUB = rtrim($argv[1], '/'); $BAK = rtrim($argv[2], '/'); $TMP = $argv[3]; $SRC = __DIR__;
$deg = 0; $ayni = 0; $hata = []; $atla = 0;

function yaz($f, $yeni, $rel) {
  global $BAK, $TMP;
  $eski = file_get_contents($f);
  if (file_put_contents($TMP, $yeni) !== strlen($yeni)) return 'gecici yazilamadi';
  $hb = "$BAK/$rel"; @mkdir(dirname($hb), 0700, true);
  if (!copy($f, $hb) || md5_file($hb) !== md5($eski)) { @unlink($TMP); return 'yedek alinamadi'; }
  if (!copy($TMP, $f) || md5_file($f) !== md5($yeni)) { @copy($hb, $f); @unlink($TMP); return 'yazma dogrulanamadi, yedek geri kondu'; }
  @unlink($TMP); return '';
}
// [eski, yeni, yeni-var-mi-isareti]
function uygula($s, $kurallar, &$neden) {
  $d = false;
  foreach ($kurallar as $i => $k) {
    if (!empty($k[3]) ? strpos($s, $k[0]) === false : strpos($s, $k[2]) !== false) continue;
    $n = substr_count($s, $k[0]);
    if (!empty($k[3]) ? $n < 1 : $n !== 1) { $neden = 'kural ' . ($i + 1) . ' eslesmedi'; return null; }
    $s = str_replace($k[0], $k[1], $s); $d = true;
    if (!empty($k[3]) ? strpos($s, $k[0]) !== false : substr_count($s, $k[2]) < 1) { $neden = 'kural ' . ($i + 1) . ' dogrulanamadi'; return null; }
  }
  return $d ? $s : false;
}

// ---- 1) resimler
$RES = ['tursab-dds-tr.png', 'tursab-dds-tr-160.webp', 'tursab-dds-tr-290.webp', 'tursab-dds-en.png', 'tursab-dds-en-160.webp', 'tursab-dds-en-290.webp'];
$v = [];
foreach ($RES as $r) {
  $v[$r] = substr(md5_file("$SRC/$r"), 0, 8);
  $hedefler = ["$PUB/img/$r"]; if (substr($r, -9) !== '-160.webp' && is_dir("$PUB/app/img")) $hedefler[] = "$PUB/app/img/$r";
  foreach ($hedefler as $h) {
    if (is_file($h)) { if (md5_file($h) !== md5_file("$SRC/$r")) $hata[] = "$h farkli (ezilmedi)"; continue; }
    if (!copy("$SRC/$r", $h) || md5_file($h) !== md5_file("$SRC/$r")) { $hata[] = "$h kopyalanamadi"; continue; }
    @chmod($h, 0644); $deg++;
  }
}
foreach ($RES as $r) if (!is_file("$PUB/img/$r")) { echo "HATA: resimler yok, sayfalara dokunulmadi\n"; exit(2); }

// ---- 2) site sayfalari
$ESKI_TSB = '<a class="tsb" href="https://www.tursab.org.tr/digital-verification-system" target="_blank" rel="noopener nofollow"><img src="/img/tursab-dogrulama.png?v=1d892ace" srcset="/img/tursab-dogrulama-160.webp?v=77ec7167 160w, /img/tursab-dogrulama-290.webp?v=3f39ad46 290w" sizes="160px" width="290" height="132" alt="TÜRSAB Dijital Doğrulama Sistemi – Belge No 13848" loading="lazy" decoding="async">';
$A = '<a class="tsb" href="https://www.tursab.org.tr/tr/ddsv" target="_blank" rel="noopener nofollow" referrerpolicy="origin" style="width:130px">';
$IMG_EN = '<img src="/img/tursab-dds-en.png?v=' . $v['tursab-dds-en.png'] . '" srcset="/img/tursab-dds-en-160.webp?v=' . $v['tursab-dds-en-160.webp'] . ' 160w, /img/tursab-dds-en-290.webp?v=' . $v['tursab-dds-en-290.webp'] . ' 290w" sizes="130px" width="290" height="132" alt="%s" loading="lazy" decoding="async" style="width:130px">';
$IMG_TR = '<img src="/img/tursab-dds-tr.png?v=' . $v['tursab-dds-tr.png'] . '" srcset="/img/tursab-dds-tr-160.webp?v=' . $v['tursab-dds-tr-160.webp'] . ' 160w, /img/tursab-dds-tr-290.webp?v=' . $v['tursab-dds-tr-290.webp'] . ' 290w" sizes="130px" width="290" height="132" alt="TÜRSAB Dijital Doğrulama Sistemi – Belge No 13848" loading="lazy" decoding="async" style="width:130px">';
$DIL = [
  'tr' => ['tsb' => $A . $IMG_TR,
           'map' => 'Antalya Havalimanı (AYT) – Google Haritalar',
           'hak' => '© 2026 Antalya Airport VIP · Davut Şahin. Bu web sitesinin tasarımı ve tüm hakları Davut Şahin’e aittir; izinsiz kopyalanamaz ve kullanılamaz.'],
  'en' => ['tsb' => $A . sprintf($IMG_EN, 'TÜRSAB Digital Verification System – Licence No 13848'),
           'map' => 'Antalya Airport (AYT) – Google Maps',
           'hak' => '© 2026 Antalya Airport VIP · Davut Şahin. The design of this website and all rights belong to Davut Şahin; it may not be copied or used without permission.'],
  'de' => ['tsb' => $A . sprintf($IMG_EN, 'TÜRSAB Digitales Verifizierungssystem – Lizenz-Nr. 13848'),
           'map' => 'Flughafen Antalya (AYT) – Google Maps',
           'hak' => '© 2026 Antalya Airport VIP · Davut Şahin. Das Design dieser Website und alle Rechte liegen bei Davut Şahin; Kopieren und Verwenden ohne Genehmigung ist untersagt.'],
  'ru' => ['tsb' => $A . sprintf($IMG_EN, 'TÜRSAB — система цифровой проверки, лицензия № 13848'),
           'map' => 'Аэропорт Анталья (AYT) — Google Карты',
           'hak' => '© 2026 Antalya Airport VIP · Davut Şahin. Дизайн этого сайта и все права принадлежат Davut Şahin; копирование и использование без разрешения запрещены.'],
];
$WA = '<a href="https://wa.me/905433442072" target="_blank" rel="noopener" style="color:var(--gl);font-weight:600">WhatsApp: +90 543 344 20 72</a></div>';
$MAIL = '<a href="mailto:info@antalyaairportvip.com" style="color:var(--gl);font-weight:600">info@antalyaairportvip.com</a>';
$MAPSTIL = 'display:block;width:100%;max-width:340px;height:200px;border:0;border-radius:8px;margin-top:10px';

$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($PUB, FilesystemIterator::SKIP_DOTS));
foreach ($it as $fi) {
  $f = $fi->getPathname(); $rel = substr($f, strlen($PUB) + 1);
  if (substr($f, -5) !== '.html' || strpos($rel, 'app/') === 0 || is_link($f) || !$fi->isFile()) continue;
  $s = file_get_contents($f);
  if (strpos($s, 'class="tsb"') === false) continue;           // alt bilgisi olmayan sayfa (panel vb.) — dokunma
  $dil = preg_match('/<html lang="(tr|en|de|ru)"/', $s, $m) ? $m[1] : 'en'; $D = $DIL[$dil];
  $mapsrc = 'https://maps.google.com/maps?hl=' . $dil . '&amp;q=Antalya%20Airport%20(AYT)&amp;z=12&amp;output=embed';
  $K = [
    [$ESKI_TSB, $D['tsb'], 'tursab.org.tr/tr/ddsv'],
    [$WA, substr($WA, 0, -6) . $MAIL . '<iframe class="fmap" src="' . $mapsrc . '" title="' . $D['map'] . '" loading="lazy" referrerpolicy="no-referrer-when-downgrade" style="' . $MAPSTIL . '"></iframe></div>', 'class="fmap"'],
    ['<small>Adinden Turizm • TÜRSAB No: 13848</small>', '<small>TÜRSAB No: 13848</small>', '<small>TÜRSAB No: 13848</small>'],
    ['<span class="fb">Antalya Airport VIP</span><br>Adinden Turizm<br>TÜRSAB No: 13848<br>', '<span class="fb">Antalya Airport VIP</span><br>TÜRSAB No: 13848<br>', '<span class="fb">Antalya Airport VIP</span><br>TÜRSAB No: 13848<br>'],
    ['</div></footer>', '<p class="osm hak">' . $D['hak'] . '</p>' . "\n" . '</div></footer>', 'class="osm hak"'],
  ];
  $neden = ''; $y = uygula($s, $K, $neden);
  if ($y === false) { $ayni++; continue; }
  if ($y === null) { $atla++; if (count($hata) < 8) $hata[] = "$rel: $neden"; continue; }
  $e = yaz($f, $y, $rel); if ($e) { $hata[] = "$rel: $e"; $atla++; } else $deg++;
}

// ---- 3) mobil uygulama
$HK = ['tr' => $DIL['tr']['hak'], 'en' => $DIL['en']['hak'], 'de' => $DIL['de']['hak'], 'ru' => $DIL['ru']['hak']];
$hakHtml = ''; foreach ($HK as $k => $t) $hakHtml .= '<small class="hak hk-' . $k . '">' . $t . '</small>';
$APP = [
  'app/index.html' => [
    ['<a href="https://www.tursab.org.tr/digital-verification-system" target="_blank" rel="noopener nofollow" aria-label="TÜRSAB"><picture><source srcset="img/tursab-290.webp" type="image/webp"><img src="img/tursab.png" alt="TÜRSAB 13848" width="145" height="66"></picture></a>',
     '<a href="https://www.tursab.org.tr/tr/ddsv" target="_blank" rel="noopener nofollow" referrerpolicy="origin" aria-label="TÜRSAB"><picture><source srcset="img/tursab-dds-en-290.webp" type="image/webp"><img class="ts-en" src="img/tursab-dds-en.png" alt="TÜRSAB 13848" width="145" height="66"></picture><picture><source srcset="img/tursab-dds-tr-290.webp" type="image/webp"><img class="ts-tr" src="img/tursab-dds-tr.png" alt="TÜRSAB 13848" width="145" height="66"></picture></a>',
     'tursab.org.tr/tr/ddsv'],
    ["<span data-t=\"ft\"></span>\n</footer>",
     '<span data-t="ft"></span><br><a href="mailto:info@antalyaairportvip.com">info@antalyaairportvip.com</a><iframe class="fmap" src="https://maps.google.com/maps?q=Antalya%20Airport%20(AYT)&amp;z=12&amp;output=embed" title="Antalya Airport (AYT) – Google Maps" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>' . $hakHtml . "\n</footer>",
     'class="fmap"'],
    ["object-src 'none'\">", "object-src 'none'; frame-src https://maps.google.com https://www.google.com\">", 'frame-src https://maps.google.com'],
  ],
  'app/style.css' => [
    ["picture>source{display:none}\n",
     "picture>source{display:none}\n"
     . "/* --- tursab-dds 2026-12-18: TR'de Turkce TURSAB logosu, alt bilgide harita ve telif satiri (dile gore) --- */\n"
     . ".ts-tr,.hak{display:none}\nhtml:lang(tr) .ts-tr{display:inline}\nhtml:lang(tr) .ts-en{display:none}\n"
     . "html:lang(tr) .hk-tr,html:lang(de) .hk-de,html:lang(ru) .hk-ru{display:block}\n"
     . "html:not(:lang(tr)):not(:lang(de)):not(:lang(ru)) .hk-en{display:block}\n"
     . ".logos{justify-content:space-evenly}\n.logos>picture>img{max-height:88px;max-width:46%}\n.logos a{flex:0 1 auto;min-width:0}\n.logos a img.ts-en,.logos a img.ts-tr{height:76px;width:auto;max-width:100%;max-height:none}\n"
     . ".fmap{display:block;width:100%;height:200px;border:0;border-radius:10px;margin:6px 0 10px}\n"
     . ".hak{font-size:11.5px;line-height:1.5;margin-top:8px;opacity:.85}\n",
     'tursab-dds 2026-12-18'],
  ],
  'app/i18n.js' => [
    ['ft:"Adinden Turizm · ', 'ft:"', '', true],
  ],
  'app/sw.js' => [
    ['var SHELL = "aav-shell-v15";', 'var SHELL = "aav-shell-v16";', 'aav-shell-v16', true], // v15 yoksa gecer (sonraki surumler v17+ hata sayilmaz)
    ['"img/tursab.png", ', '"img/tursab-dds-en.png", "img/tursab-dds-tr.png", ', 'img/tursab-dds-en.png'],
    ['"img/tursab-290.webp", ', '"img/tursab-dds-en-290.webp", "img/tursab-dds-tr-290.webp", ', 'img/tursab-dds-tr-290.webp'],
  ],
];
// Uygulamada ya hepsi ya hiçbiri: önce üç dosya da denenir.
$hazir = []; $appSorun = '';
foreach ($APP as $rel => $K) {
  $f = "$PUB/$rel"; if (!is_file($f) || is_link($f)) { $appSorun = "$rel yok"; break; }
  $neden = ''; $y = uygula(file_get_contents($f), $K, $neden);
  if ($y === null) { $appSorun = "$rel: $neden"; break; }
  if ($y !== false) $hazir[$rel] = $y; else $ayni++;
}
if ($appSorun) { $hata[] = "uygulama atlandi ($appSorun)"; $atla++; }
else foreach ($hazir as $rel => $y) { $e = yaz("$PUB/$rel", $y, $rel); if ($e) { $hata[] = "$rel: $e"; $atla++; } else $deg++; }

echo "degisen $deg, zaten yeni $ayni, atlanan $atla" . ($hata ? ' | ' . implode('; ', $hata) : '') . "\n";
exit($hata ? 2 : 0);
