<?php
// Is takasi (sahibin istegi 2027-01-01): bir is ortagiyla para yerine IS sayilir ("bir Side'ye bir Side"). yonetim.php, aav-cari.php ve sofor.php yukler; tek basina acilinca bos sayfa verir.
// Kim: panelde secilir, koda isim YAZILMAZ. Kayitli surucu = ortak -> isi BIZ verdik (ver). Isi veren acenta = ortagin acentasi -> isi BIZ aldik (al).
// Para kurali: isi YAPAN alir; surucu linkinde "bize gonderin" yazmaz, komisyon / borc hesaplanmaz (aav-cari.php). Muhasebeye yalniz BIZE gelen para girer.
// Odemesiz is (sahibin uyarisi 2027-01-01): isi yapan para almadiysa (Odeme yok, EFT, kart, onceden odendi, oteki yonde oteki taraf aldi) para oteki tarafta kalmistir; bu isler AYRI sayilir ve borc TERSINE isler: odemesiz is yapan alacaklidir.
// Ayar: aav-veri/takas-ayar.json. Sayim: aav-veri/takas-isler.json - transfer kayitlari AV_SAKLAMA_GUN sonra silindigi icin ayri tutulur (misafir adi, adres YAZILMAZ).
// Kayittaki YENI alanlar (yalniz elle duzeltilince): takas_yon = ver | al | yok,  takas_bolge = ATK_BOLGE anahtari,  takas_para = biz | ortak (para kimde),  takas_iki = 1 (isi yapan, oteki tarafin yaptigi yonun parasini da aldi; yonler ayri ayri kayitliysa).  takas_kapandi = 1: "Hesap goruldu" damgasini takas koydu (geri alinabilir).
// Ayar yapilmamissa hicbir sey DEGISMEZ.
const ATK_BOLGE = array( // yakindan uzaga (iki adres arasi islerde uzak olan sayilir)
  'merkez' => 'Antalya merkez', 'lara' => 'Lara - Kundu', 'konyaalti' => 'Konyaaltı', 'dosemealti' => 'Döşemealtı', 'belek' => 'Belek', 'kemer' => 'Kemer', 'side' => 'Side', 'korkuteli' => 'Korkuteli - Elmalı',
  'olimpos' => 'Çıralı - Olimpos', 'kumluca' => 'Kumluca - Finike', 'akseki' => 'Akseki', 'alanya' => 'Alanya', 'demre' => 'Demre', 'gazipasa' => 'Gazipaşa', 'kas' => 'Kaş - Kalkan', 'fethiye' => 'Fethiye', 'diger' => 'Diğer');
const ATK_ILCE = array('muratpasa' => 'merkez', 'kepez' => 'merkez', 'aksu' => 'lara', 'konyaalti' => 'konyaalti', 'dosemealti' => 'dosemealti', 'serik' => 'belek', 'kemer' => 'kemer', 'manavgat' => 'side', 'korkuteli' => 'korkuteli',
  'elmali' => 'korkuteli', 'kumluca' => 'kumluca', 'finike' => 'kumluca', 'akseki' => 'akseki', 'ibradi' => 'akseki', 'gundogmus' => 'akseki', 'alanya' => 'alanya', 'demre' => 'demre', 'gazipasa' => 'gazipasa', 'kas' => 'kas', 'fethiye' => 'fethiye', 'seydikemer' => 'fethiye');
const ATK_KELIME = array( // ilce yazmiyorsa adresin icinde aranir (tam kelime)
  'olimpos' => 'cirali|olimpos|olympos|adrasan|чирали|олимпос|адрасан',
  'lara' => 'lara|kundu|kemeragzi|guzeloba|aksu|лара|кунду',
  'belek' => 'belek|kadriye|bogazkent|serik|белек|кадрие|богазкент',
  'side' => 'side|manavgat|kumkoy|colakli|evrenseki|gundogdu|sorgun|titreyengol|titreyen gol|kizilagac|kizilot|ilica|сиде|манавгат|чолаклы|эвренсеки|кумкей|кызылагач',
  'alanya' => 'alanya|mahmutlar|avsallar|incekum|okurcalar|turkler|konakli|payallar|kestel|tosmur|oba|cikcilli|kargicak|demirtas|аланья|алания|аланию|махмутлар|авсаллар|конаклы|окурджалар',
  'kemer' => 'kemer|goynuk|beldibi|camyuva|tekirova|kiris|кемер|гейнюк|бельдиби|чамьюва|текирова|кириш',
  'konyaalti' => 'konyaalti|коньяалты', 'dosemealti' => 'dosemealti', 'korkuteli' => 'korkuteli|elmali', 'kumluca' => 'kumluca|finike|mavikent', 'akseki' => 'akseki', 'demre' => 'demre|kekova', 'gazipasa' => 'gazipasa',
  'kas' => 'kas|kalkan|patara|каш|калкан', 'fethiye' => 'fethiye|oludeniz|hisaronu|gocek|фетхие', 'merkez' => 'muratpasa|kepez|kaleici|antalya|анталья|анталия');

// ------------------------------------------------------------ ayar
function atk_yol($ad) { $d = av_kok(); return $d === '' ? '' : $d . '/takas-' . $ad . '.json'; }
function atk_ayar($tazele = false) { // ad: ortagin adi, surucu: [kayit no => [adlar]], acenta: [id, adlar], bas: sayimin basladigi gun, devir: bolge => [ver, al]. n / an: eslesen adlar
  static $A = null; if ($A !== null && !$tazele) return $A;
  $y = atk_yol('ayar'); $a = $y !== '' && is_file($y) ? av_oku($y) : null; $a = is_array($a) ? $a : array();
  $A = array('ad' => trim((string)($a['ad'] ?? '')), 'surucu' => is_array($a['surucu'] ?? null) ? $a['surucu'] : array(), 'acenta' => is_array($a['acenta'] ?? null) ? $a['acenta'] : array(), 'bas' => (string)($a['bas'] ?? ''), 'devir' => is_array($a['devir'] ?? null) ? $a['devir'] : array());
  $S = $A['surucu'] ? av_suruculer() : array(); $L = $A['acenta'] && function_exists('acr_liste') ? acr_liste() : array(); $A['n'] = array(); $A['an'] = array(); // rehberde adi degistirilirse eski ad da yeni ad da gecerli
  foreach ($A['surucu'] as $i => $l) foreach (array_merge((array)$l, array($S[$i]['ad'] ?? '')) as $s) if (is_string($s) && av_adN($s) !== '') $A['n'][av_adN($s)] = 1;
  foreach (array_merge((array)($A['acenta']['adlar'] ?? array()), array($L[$A['acenta']['id'] ?? '']['ad'] ?? '')) as $s) if (is_string($s) && av_adN($s) !== '') $A['an'][av_adN($s)] = 1;
  return $A;
}
function atk_acik() { $a = atk_ayar(); return $a['n'] || $a['an']; }
function atk_ad() { $a = atk_ayar(); return $a['ad'] !== '' ? $a['ad'] : 'Ortağınız'; }

// ------------------------------------------------------------ bir isin yonu
function atk_yon($r) { // '' takas degil | ver | al | ? (belirsiz: sahibe sorulur, sayilmaz, muhasebede eskisi gibi kalir)
  if (!is_array($r) || !atk_acik()) return ''; $a = atk_ayar();
  if (is_array($r['partner'] ?? null) && ($r['partner']['havuz'] ?? '') === 'alindi') return ''; // surucu partnerin havuzdan aldigi is: hesabi Partner Yonetim'de
  $s = isset($a['n'][av_adN($r['surucu_ad'] ?? '')]); $es = function ($ad) use ($a) { return isset($a['an'][av_adN((string)$ad)]); };
  $v = $es($r['veren_ad'] ?? ''); $t = $es($r['tedarikci'] ?? '');
  if (!$s && !$v && !$t) return '';
  $e = (string)($r['takas_yon'] ?? ''); if ($e === 'yok') return ''; if ($e === 'ver' || $e === 'al') return $e; // elle secildi
  if ($v) return $s || $t ? '?' : 'al';
  return $s ? 'ver' : '?'; // yalniz "isi bir dis acentaya mi verdik" kutusunda: verdik mi aldik mi belli degil
}
function atk_ver($r) { return atk_yon($r) === 'ver'; }
function atk_al($r) { return atk_yon($r) === 'al'; }
function atk_acentasi($ad) { return isset(atk_ayar()['an'][av_adN((string)$ad)]); } // ortagin acentasi mi
function atk_esYon($r, $tazele = false) { // gidis-donusun oteki yonu (ayni rezervasyon no) ya da null
  static $I = null; if ($I === null || $tazele) { $I = array(); foreach (av_tumu() as $x) if (($x['ref'] ?? '') !== '' && (int)($x['ayak_toplam'] ?? 1) > 1) $I[$x['ref']][(int)($x['ayak'] ?? 1)] = $x; }
  return (int)($r['ayak_toplam'] ?? 1) > 1 || (int)($r['ayak'] ?? 1) > 1 ? ($I[$r['ref'] ?? ''][(int)($r['ayak'] ?? 1) > 1 ? 1 : 2] ?? null) : null;
}
function atk_toplu($r) { // 1. yon TAKAS DEGIL (biz yaptik), misafir odemedi; 2. yonu ortak yapti ve iki yonun parasini birden aldi: 1. yon "ben yaptim, para onda" sayilir
  if ((int)($r['ayak'] ?? 1) > 1 || atk_yon($r) !== '' || ($r['takas_yon'] ?? '') === 'yok' || ($r['partner']['havuz'] ?? '') === 'alindi' || !atk_sayilir($r) || !in_array(mh_odemeDurum($r), array('yok', ''), true)) return false;
  $b = atk_esYon($r); return $b && ($b['durum'] ?? '') === 'tamam' && atk_yon($b) === 'ver' && mh_odemeDurum($b) === 'alindi' && atk_para($b) === 'ortak';
}
function atk_para($r) { // misafirin parasi kimde kaldi: biz | ortak | ? (surucu hicbir sey bildirmedi: sahibe sorulur)
  $y = atk_yon($r); if ($y === '?') return '?'; $ver = $y === 'ver'; $yapan = $ver ? 'ortak' : 'biz'; $oteki = $ver ? 'biz' : 'ortak';
  $e = (string)($r['takas_para'] ?? ''); if ($y !== '' && ($e === 'biz' || $e === 'ortak')) return $e; // elle secildi
  if ($y === '') { if (!atk_toplu($r)) return 'biz'; return $e === 'biz' || $e === 'ortak' ? $e : (mh_odemeDurum($r) === 'yok' ? 'ortak' : '?'); } // takas olmayan yon: para bizde (donuste ortak toplu aldiysa onda)
  $d = mh_odemeDurum($r); if ($d === 'alindi') return $yapan; if ($d === '') return '?';
  $b = atk_esYon($r);
  if ($d === 'yok' && (int)($r['ayak'] ?? 1) === 1 && $b && ($b['durum'] ?? '') !== 'iptal') { // donuste toplu odenebilir
    if (($b['durum'] ?? '') !== 'tamam') return '?'; if (mh_odemeDurum($b) === 'alindi') return atk_para($b); return $oteki; }
  if ($d === 'ilk' || $d === 'yok') { if ($b && (int)($r['ayak'] ?? 1) > 1 && ($d === 'ilk' || in_array(mh_odemeDurum($b), array('alindi', 'eft', 'kart', 'once', 'acenta'), true))) return atk_para($b); return $oteki; } // donus odemesi 1. yonde alindiysa para onu alandadir
  if ($d === 'eft' || $d === 'kart') return 'biz'; // bizim hesaba geldi
  return $oteki; // once | acenta: isi veren tarafta
}
function atk_odemesiz($r) { $y = atk_yon($r); $p = atk_para($r); return ($y === 'ver' && $p === 'biz') || ($y === 'al' && $p === 'ortak'); } // isi yapan para almadi
function atk_disi($r) { return atk_yon($r) === 'ver' && atk_para($r) !== 'biz'; } // parasi bize gelmeyen is: muhasebeye girmez
function atk_tutar($r) { // mh_alinan: null = eski hesap | false = para ortakta, 0 say | true = "para bizde" diye elle secildi, tutari say
  $y = atk_yon($r); if ($y === '') return ($r['takas_para'] ?? '') === 'biz' && atk_toplu($r) ? true : null; if ($y === '?') return null; if (atk_para($r) === 'ortak') return false;
  return ($r['takas_para'] ?? '') === 'biz' ? true : null;
}
function atk_sayilir($r) { // tamamlanan is; iptal ve No-show sayilmaz
  if (($r['durum'] ?? '') !== 'tamam' || ($r['odeme_durum'] ?? '') === 'noshow' || !empty($r['partner']['noshow'])) return false;
  $b = atk_ayar()['bas']; return $b === '' || (string)($r['tarih'] ?? '') >= $b;
}

// ------------------------------------------------------------ bolge
function atk_duz($s) { // kucuk harf, Turkce harfler sade, yalniz harf ve bosluk
  $s = strtr((string)$s, array('İ' => 'i', 'I' => 'i', 'ı' => 'i', 'Ş' => 's', 'ş' => 's', 'Ğ' => 'g', 'ğ' => 'g', 'Ü' => 'u', 'ü' => 'u', 'Ö' => 'o', 'ö' => 'o', 'Ç' => 'c', 'ç' => 'c', 'Â' => 'a', 'â' => 'a', 'Î' => 'i', 'î' => 'i'));
  $s = function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
  return trim((string)preg_replace('/[^\p{L}]+/u', ' ', $s));
}
function atk_havalimani($s) {
  if (preg_match('/\((?!\s*(AYT|GZP)\s*\))[^()]+\)\s*$/iu', (string)$s)) return false; // "Airport Pansiyon (Mahalle, Ilce)" bir oteldir
  return preg_match('/havaliman|airport|flughafen|аэропорт|aeroport|lotnisk|luchthaven|\((AYT|GZP)\)/iu', (string)$s) === 1 && !preg_match('/hotel|otel\b|отель/iu', (string)$s);
}
function atk_yerBolge($s) { // bir adresin bolgesi ('' = bulunamadi)
  $s = (string)$s; $metin = preg_match('/\(([^()]{2,120})\)\s*$/u', $s, $m) ? $m[1] : $s; // "Otel adi (Mahalle, Ilce)"
  foreach (array_unique(array($metin, $s)) as $x) {
    $p = array(); foreach (preg_split('~[,/;]~u', $x) as $q) { $q = atk_duz($q); if ($q !== '') $p[] = $q; }
    $hep = ' ' . implode(' ', $p) . ' ';
    foreach (count($p) > 1 || $x !== $s ? array_reverse($p) : array() as $q) { // once ilce, sondan basa: Manavgat'ta da "Kemer", Muratpasa'da da "Elmali" mahallesi var
      if (!isset(ATK_ILCE[$q])) continue; $b = ATK_ILCE[$q];
      if ($b === 'merkez' && preg_match('/ (' . ATK_KELIME['lara'] . ') /u', $hep)) return 'lara';
      if (($b === 'kemer' || $b === 'kumluca') && preg_match('/ (' . ATK_KELIME['olimpos'] . ') /u', $hep)) return 'olimpos';
      return $b;
    }
    foreach (ATK_KELIME as $b => $k) if (preg_match('/ (' . $k . ') /u', $hep)) return $b;
  }
  return '';
}
function atk_bolge($r) {
  $e = (string)($r['takas_bolge'] ?? ''); if (isset(ATK_BOLGE[$e])) return $e; // elle duzeltildi
  $sira = array_flip(array_keys(ATK_BOLGE)); $en = '';
  foreach (array('nereden', 'nereye') as $k) { if (atk_havalimani($r[$k] ?? '')) continue; $b = atk_yerBolge($r[$k] ?? ''); if ($b !== '' && ($en === '' || $sira[$b] > $sira[$en])) $en = $b; }
  if ($en === '') foreach (array('bolge', 'otel', 'adres') as $k) if (is_string($r[$k] ?? null) && ($en = atk_yerBolge($r[$k])) !== '') break;
  if ($en === '' && preg_match('/gazipa|\(GZP\)/iu', ($r['nereden'] ?? '') . ' ' . ($r['nereye'] ?? ''))) $en = 'gazipasa';
  return $en === '' ? 'diger' : $en;
}

// ------------------------------------------------------------ sayim dosyasi
function atk_kilit() { $y = atk_yol('isler'); if ($y === '') return null; $h = @fopen($y . '.kilit', 'c'); if (!$h) return null; if (!@flock($h, LOCK_EX)) { fclose($h); return null; } return $h; }
function atk_kilitAc($h) { if ($h) { @flock($h, LOCK_UN); @fclose($h); } }
function atk_isler() { $y = atk_yol('isler'); $a = $y !== '' && is_file($y) ? av_oku($y) : null; return is_array($a) ? $a : array(); }
function atk_esitle($T = null) { // sayimi transferlerle esitler; doner: token => [ref, ayak, tarih, yon, bolge, odemesiz, iki, toplu]
  if (!atk_acik()) return array();
  if ($T === null) $T = av_tumu(); $h = atk_kilit(); if (!$h) return atk_isler();
  $E = atk_isler(); $Y = array(); $var = array(); atk_esYon(array(), true);
  foreach ($T as $r) {
    if (!is_array($r) || !is_string($r['token'] ?? null)) continue; $t = $r['token']; $var[$t] = 1; $y = atk_yon($r);
    if (($y === 'ver' || $y === 'al') && atk_sayilir($r) && atk_para($r) !== '?') $Y[$t] = array('ref' => (string)($r['ref'] ?? ''), 'ayak' => (int)($r['ayak'] ?? 1), 'tarih' => (string)($r['tarih'] ?? ''), 'yon' => $y, 'bolge' => atk_bolge($r), 'odemesiz' => atk_odemesiz($r)) + (!empty($r['takas_iki']) && !atk_odemesiz($r) ? array('iki' => true) : array());
    elseif ($y === '' && atk_toplu($r) && atk_para($r) !== '?') $Y[$t] = array('ref' => (string)($r['ref'] ?? ''), 'ayak' => 1, 'tarih' => (string)($r['tarih'] ?? ''), 'yon' => 'al', 'bolge' => atk_bolge($r), 'odemesiz' => atk_para($r) === 'ortak', 'toplu' => true);
    if (isset($Y[$t], $E[$t]['odemesiz']) && empty($r['takas_para']) && (int)($r['ayak'] ?? 1) > 1 && !atk_esYon($r)) $Y[$t]['odemesiz'] = $E[$t]['odemesiz']; // 1. yonun kaydi saklama suresi dolup silindiyse karar degismez
    if (atk_disi($r)) atk_kapat($r); elseif (!empty($r['takas_kapandi'])) { unset($r['hesap_goruldu'], $r['takas_kapandi']); $r['guncelleme'] = date('c'); av_kaydet($r); } // ayar ya da yon degisti: bizim koydugumuz damga geri alinir, hesap yeniden acilir
  }
  $sinir = date('Y-m-d', time() - (max(2, (int)AV_SAKLAMA_GUN) - 1) * 86400); $bas = atk_ayar()['bas']; // bundan eski kayitlar sistemce silinmis olabilir: sayimda KALIR
  foreach ($E as $t => $e) if (is_array($e) && !isset($Y[$t]) && !isset($var[$t]) && (!$var || (string)($e['tarih'] ?? '') <= $sinir) && ($bas === '' || (string)($e['tarih'] ?? '') >= $bas)) $Y[$t] = $e; // kayitlar hic okunamadiysa da silinmez
  uasort($Y, function ($a, $b) { return strcmp($b['tarih'] . $b['ref'] . $b['ayak'], $a['tarih'] . $a['ref'] . $a['ayak']); });
  if ($Y !== $E) av_yaz(atk_yol('isler'), $Y);
  atk_kilitAc($h); return $Y;
}
function atk_kapat($r) { // verdigimiz ve parasi ortakta kalan is: hesabi yok, bitince 7 gun sonra ortagin surucu sayfasindan kalkar ("Hesap goruldu" damgasi)
  if (($r['durum'] ?? '') !== 'tamam' || !empty($r['hesap_goruldu']) || !empty($r['partner'])) return;
  $z = strtotime((string)($r['tamam_zaman'] ?? '')) ?: strtotime((string)($r['tarih'] ?? '') . ' 23:59'); if (!$z || $z > time() - 7 * 86400 || atk_para($r) === '?') return;
  $r['hesap_goruldu'] = date('c'); $r['takas_kapandi'] = 1; $r['guncelleme'] = date('c'); av_kaydet($r);
}
function atk_ozet($Y, $odemesiz = false) { // bolge => [ver, al]; odemeli islerde baslangic sayilari dahil
  $o = array(); if (!$odemesiz) foreach (atk_ayar()['devir'] as $b => $d) if (isset(ATK_BOLGE[$b]) && is_array($d)) $o[$b] = array('ver' => max(0, (int)($d['ver'] ?? 0)), 'al' => max(0, (int)($d['al'] ?? 0)));
  foreach ($Y as $e) {
    if (!empty($e['toplu']) && empty($e['odemesiz'])) continue; // kendi isimizin parasi sonradan bize verildi: sayilacak bir sey kalmadi
    if (!empty($e['iki']) && $odemesiz) $e = array('yon' => $e['yon'] === 'ver' ? 'al' : 'ver', 'odemesiz' => true) + $e; // oteki yonu oteki taraf yapti, parasi bunda: 1 odemesiz is
    if (!empty($e['odemesiz']) !== $odemesiz) continue; $b = isset(ATK_BOLGE[$e['bolge'] ?? '']) ? $e['bolge'] : 'diger'; if (!isset($o[$b])) $o[$b] = array('ver' => 0, 'al' => 0); $o[$b][$e['yon'] === 'al' ? 'al' : 'ver']++; }
  $s = array(); foreach (ATK_BOLGE as $b => $_) if (isset($o[$b]) && ($o[$b]['ver'] || $o[$b]['al'])) $s[$b] = $o[$b];
  return $s;
}
function atk_durumMetin($v, $b, $odemesiz = false) { // "Ali size 2 Side borçlu". Odemesiz iste TERSI: yapan alacakli
  $f = ($v['ver'] - $v['al']) * ($odemesiz ? -1 : 1); if ($f === 0) return 'Eşit'; $ad = ($odemesiz ? 'ödemesiz ' : '') . ATK_BOLGE[$b];
  return $f > 0 ? atk_ad() . ' size ' . $f . ' ' . $ad . ' borçlu' : 'Siz ' . -$f . ' ' . $ad . ' borçlusunuz';
}

// ------------------------------------------------------------ yonetim ekrani (yalniz yonetim.php'den cagrilir: ym_*, mh_*, acr_* orada)
function atk_rozet($r) { // transfer listesindeki rozet
  $y = atk_yon($r); if ($y === '') return '';
  return ' <span title="İş takası" style="display:inline-block;background:#e9f7e4;color:#1d5b1a;border:1px solid #add6a2;border-radius:8px;padding:0 6px;font-size:12px;font-weight:700;white-space:nowrap;vertical-align:middle">Takas: ' . ($y === 'ver' ? 'siz verdiniz' : ($y === 'al' ? 'siz aldınız' : 'kontrol edin')) . '</span>';
}
function atk_muhNot() { // muhasebe ekraninin ustunde kisa not
  return atk_acik() ? '<p class="ipucu" style="margin:0 2px 10px">🤝 ' . av_h(atk_ad()) . ' ile takas: bu ekranda yalnız size gelen para sayılır; onda kalan para sayılmaz, komisyon ve borç hesaplanmaz. İş sayısı için: <a href="yonetim.php?a=takas">İş Takası</a></p>' : '';
}
function atk_post($islem) { // takas_ayar | takas_is
  $git = 'yonetim.php?a=takas';
  if ($islem === 'takas_is') { // bir isin bolgesi, yonu ya da parasinin kimde oldugu elle duzeltilir
    $k = isset($_POST['k']) && is_string($_POST['k']) ? $_POST['k'] : ''; $b = ym_in('bolge', 12); $y = ym_in('yon', 4); $p = ym_in('para', 5); $iki = $p === 'iki'; $r = av_tokenOk($k) ? av_transfer($k) : null;
    if (($b !== '' && !isset(ATK_BOLGE[$b])) || ($y !== '' && !in_array($y, array('ver', 'al', 'yok'), true)) || ($p !== '' && !$iki && $p !== 'biz' && $p !== 'ortak') || ($b === '' && $y === '' && $p === '')) { ym_flash('Geçersiz seçim.', 'hata'); ym_git($git); }
    if ($r) { if ($b !== '') $r['takas_bolge'] = $b; if ($y !== '') { $r['takas_yon'] = $y; unset($r['takas_para'], $r['takas_iki']); } if ($p !== '') { unset($r['takas_iki']); if ($iki) { $p = atk_yon($r) === 'ver' ? 'ortak' : 'biz'; $r['takas_iki'] = 1; } $r['takas_para'] = $p; } $r['guncelleme'] = date('c'); $ok = av_kaydet($r); }
    else { $ok = false; $h = atk_kilit(); $E = $h ? atk_isler() : array(); // transferi coktan silinmis eski is: yalniz sayimdaki satir
      if (isset($E[$k])) { if ($b !== '') $E[$k]['bolge'] = $b; if ($y === 'yok') unset($E[$k]); elseif ($y !== '') $E[$k]['yon'] = $y; if ($p !== '' && isset($E[$k])) { $E[$k]['odemesiz'] = !$iki && ($E[$k]['yon'] === 'ver') === ($p === 'biz'); unset($E[$k]['iki']); if ($iki) $E[$k]['iki'] = true; } $ok = av_yaz(atk_yol('isler'), $E); } atk_kilitAc($h); }
    ym_flash($ok ? 'Takas kaydı düzeltildi.' : 'Kaydedilemedi, tekrar deneyin.', $ok ? 'ok' : 'hata'); ym_git($git);
  }
  $S = av_suruculer(); $L = acr_liste(); $E = atk_ayar(); $s = array(); foreach ((array)($_POST['surucu'] ?? array()) as $i) if (is_string($i) && isset($S[$i]) && ($S[$i]['ad'] ?? '') !== '') $s[$i] = array_values(array_unique(array_merge((array)($E['surucu'][$i] ?? array()), array($S[$i]['ad']))));
  $a = ym_in('acenta', 16); $bas = ym_in('bas', 10); if (!ym_tarihOk($bas)) { ym_flash('Başlangıç tarihi geçersiz.', 'hata'); ym_git($git); }
  $ac = !isset($L[$a]) ? array() : array('id' => $a, 'adlar' => array_values(array_unique(array_merge(($E['acenta']['id'] ?? '') === $a ? (array)($E['acenta']['adlar'] ?? array()) : array(), array((string)($L[$a]['ad'] ?? ''))))));
  if (!$s || !$ac) { ym_flash('Hem sürücüyü hem acentayı seçin. Listede yoksa önce Sürücüler ya da Acentalar sayfasından ekleyin.', 'hata'); ym_git($git); }
  $dv = array(); foreach (ATK_BOLGE as $b => $_) { $v = array('ver' => min(9999, max(0, (int)ym_in('dv_' . $b, 5))), 'al' => min(9999, max(0, (int)ym_in('da_' . $b, 5)))); if ($v['ver'] || $v['al']) $dv[$b] = $v; }
  $ok = av_yaz(atk_yol('ayar'), array('ad' => ym_in('ad', 40), 'surucu' => $s, 'acenta' => $ac, 'bas' => $bas, 'devir' => $dv));
  atk_ayar(true); ym_flash($ok ? 'Takas ayarı kaydedildi.' : 'Kaydedilemedi, tekrar deneyin.', $ok ? 'ok' : 'hata'); ym_git($git);
}
function atk_sayfa($csrf) {
  $gz = '<input type="hidden" name="c" value="' . av_h($csrf) . '">'; $A = atk_ayar(); $acik = atk_acik(); $ad = av_h(atk_ad());
  echo '<h1>İş Takası' . ($acik ? ' – ' . $ad : '') . ' <small class="gri">– para değil, iş sayılır</small></h1>';
  if ($acik) {
    $T = av_tumu(); $Y = atk_esitle($T); $O = atk_ozet($Y); $OZ = atk_ozet($Y, true); $K = array(); $sor = array();
    foreach ($T as $r) { $K[$r['token']] = $r; $q = atk_yon($r); if (($q === '?' && ($r['durum'] ?? '') !== 'iptal' && ($A['bas'] === '' || $r['tarih'] >= $A['bas'])) || (($q === 'ver' || $q === 'al') && atk_sayilir($r) && atk_para($r) === '?') || ($q === '' && atk_toplu($r) && atk_para($r) === '?')) $sor[] = $r; }
    echo '<div class="kart"><h2>Ödemeli işler <small class="gri">(işi yapan parasını aldı)</small></h2>';
    if (!$O) echo '<p class="gri">Henüz tamamlanan takas işi yok. İş tamamlanınca burada kendiliğinden sayılır.</p>';
    else {
      echo '<div class="tw"><table class="tbl nof" style="min-width:0"><thead><tr><th>Bölge</th><th style="white-space:normal">Ben verdim</th><th style="white-space:normal">Ben aldım</th><th>Durum</th></tr></thead><tbody>';
      foreach ($O as $b => $v) echo '<tr><td><b>' . av_h(ATK_BOLGE[$b]) . '</b></td><td>' . $v['ver'] . '</td><td>' . $v['al'] . '</td><td class="wrap" style="min-width:0;white-space:normal"><b class="' . ($v['ver'] === $v['al'] ? 'gri' : ($v['ver'] > $v['al'] ? 'yesil' : 'kirmizi')) . '">' . av_h(atk_durumMetin($v, $b)) . '</b></td></tr>';
      echo '</tbody></table></div>';
    }
    echo '<p class="ipucu">Yalnız “misafir bırakıldı” ile tamamlanan işler sayılır; iptal ve No-show sayılmaz. Gidiş ve dönüş ayrı birer iştir. </p></div>';
    if ($OZ) {
      echo '<div class="kart"><h2>Ödemesiz işler <small class="gri">(işi yapan para almadı; para öteki tarafta kaldı)</small></h2><div class="tw"><table class="tbl nof" style="min-width:0"><thead><tr><th>Bölge</th><th style="white-space:normal">O yaptı, para bende</th><th style="white-space:normal">Ben yaptım, para onda</th><th>Durum</th></tr></thead><tbody>';
      foreach ($OZ as $b => $v) echo '<tr><td><b>' . av_h(ATK_BOLGE[$b]) . '</b></td><td>' . $v['ver'] . '</td><td>' . $v['al'] . '</td><td class="wrap" style="min-width:0;white-space:normal"><b class="' . ($v['ver'] === $v['al'] ? 'gri' : ($v['al'] > $v['ver'] ? 'yesil' : 'kirmizi')) . '">' . av_h(atk_durumMetin($v, $b, true)) . '</b></td></tr>';
      echo '</tbody></table></div><p class="ipucu">Parasını sonradan verdiyseniz ya da aldıysanız aşağıdaki listede “Para kimde” kutusunu değiştirin; iş ödemeli tarafa geçer.</p></div>';
    }
    if ($sor) {
      echo '<div class="kart" style="border:2px solid #d4af37"><h2>Kontrol edin <small class="gri">(belli olmayan işler; seçene kadar sayılmaz)</small></h2>';
      foreach ($sor as $r) {
        echo '<div class="surucu" style="flex-wrap:wrap"><div class="bil" style="flex:1 1 260px"><b>' . av_h(av_tarih($r['tarih'])) . '</b> · ' . av_h($r['ref']) . '<br><small>' . av_h($r['nereden'] . ' → ' . $r['nereye']) . '</small><br><b>' . (atk_yon($r) === '?' ? 'İşi kim verdi?' : (atk_yon($r) === 'ver' ? 'İşi siz verdiniz' : (atk_yon($r) === 'al' ? 'İşi siz aldınız' : 'Bu yönü siz yaptınız, dönüşü ' . $ad)) . '. ' . (mh_odemeDurum($r) === 'yok' ? 'Ödeme yok; dönüş bitince kendiliğinden belli olur. Bekleyin ya da seçin: para kimde?' : 'Ödeme bildirilmemiş: para kimde?')) . '</b></div><div class="btns2">';
        $al = atk_yon($r) === '?' ? 'yon' : 'para'; foreach ($al === 'yon' ? array('ver' => 'Ben verdim', 'al' => 'Ben aldım', 'yok' => 'Takas değil') : array('biz' => 'Para bende', 'ortak' => 'Para onda') as $y => $m) echo '<form method="post" action="yonetim.php" style="margin:0">' . $gz . '<input type="hidden" name="islem" value="takas_is"><input type="hidden" name="k" value="' . av_h($r['token']) . '"><input type="hidden" name="' . $al . '" value="' . $y . '"><button class="btn kucuk' . ($y === 'yok' ? ' ikinci' : '') . '" type="submit">' . $m . '</button></form>';
        echo '</div></div>';
      }
      echo '</div>';
    }
    if ($Y) {
      echo '<h2>Sayılan işler (' . count($Y) . ') <small class="gri">– bölge ya da para yanlışsa kutudan değiştirin</small></h2><div class="tw"><table class="tbl nof"><thead><tr><th>Tarih</th><th>İş</th><th>Bölge</th><th>Para kimde</th><th>Güzergâh</th><th>Rez. no</th></tr></thead><tbody>';
      foreach ($Y as $t => $e) {
        $r = $K[$t] ?? null; $oz = !empty($e['odemesiz']); $biz = ($e['yon'] === 'ver') === $oz; // para bizde mi
        $tu = $r ? mh_sayi($r['tahsil'] ?? '') : 0; $n = $oz ? 'Ödemesiz' . ($tu > 0 ? ' (' . av_h(mh_fmt($tu, mh_pb($r['tahsil_pb'] ?? AV_PB_VARSAYILAN))) . ')' : '') . ': ' . ($biz ? 'işi ' . $ad . ' yaptı, para sizde' : 'işi siz yaptınız, para ' . $ad . ' tarafında') . (!empty($e['toplu']) ? ' (dönüşte toplu aldı)' : '') : (!empty($e['toplu']) ? 'Parası size verildi; sayılmıyor' : (!empty($e['iki']) ? 'İki yönün parası birlikte alındı: öteki yön için 1 ödemesiz iş eklendi' : ''));
        echo '<tr><td><b>' . av_h(av_tarih($e['tarih'])) . '</b></td><td><b class="' . ($e['yon'] === 'ver' ? 'yesil' : 'kirmizi') . '">' . ($e['yon'] === 'ver' ? 'Ben verdim' : (!empty($e['toplu']) ? 'Benim işim' : 'Ben aldım')) . '</b></td>'
          . '<td><form method="post" action="yonetim.php" style="margin:0">' . $gz . '<input type="hidden" name="islem" value="takas_is"><input type="hidden" name="k" value="' . av_h($t) . '"><select name="bolge" data-oto="1" aria-label="Bölge" style="min-width:120px">';
        foreach (ATK_BOLGE as $b => $m) echo '<option value="' . $b . '"' . ($b === $e['bolge'] ? ' selected' : '') . '>' . av_h($m) . '</option>';
        echo '</select></form></td><td><form method="post" action="yonetim.php" style="margin:0">' . $gz . '<input type="hidden" name="islem" value="takas_is"><input type="hidden" name="k" value="' . av_h($t) . '"><select name="para" data-oto="1" aria-label="Para kimde" style="min-width:110px;max-width:190px"><option value="biz"' . ($biz ? ' selected' : '') . '>Bende</option><option value="ortak"' . ($biz ? '' : ' selected') . '>' . $ad . '</option>' . (!empty($e['toplu']) || ($r && (int)($r['ayak_toplam'] ?? 1) > 1) ? '' : '<option value="iki"' . (!empty($e['iki']) ? ' selected' : '') . '>' . ($e['yon'] === 'ver' ? $ad : 'Bende') . ' (iki yönün parası)</option>') . '</select></form></td><td class="wrap">' . ($r ? av_h($r['nereden'] . ' → ' . $r['nereye']) : '<span class="gri">eski kayıt</span>') . ($n !== '' ? '<br><small style="color:#c0392b">⚠ ' . $n . '</small>' : '') . '</td>'
          . '<td>' . ($r ? '<a class="ref" href="yonetim.php?a=duzenle&amp;k=' . av_h($t) . '">' . av_h($e['ref']) . '</a>' : av_h($e['ref'])) . ($e['ayak'] > 1 ? ' <small>(dönüş)</small>' : '') . '</td></tr>';
      }
      echo '</tbody></table></div>';
    }
  }
  echo '<details class="kart" style="margin-top:14px"' . ($acik ? '' : ' open') . '><summary><b>Takas ayarı</b> <small class="gri">(kiminle, ne zamandan beri, eski işler)</small></summary><form class="form" method="post" action="yonetim.php">' . $gz . '<input type="hidden" name="islem" value="takas_ayar">';
  echo '<div class="iki">' . ym_fld('ad', 'Kiminle takas yapıyorsunuz? (adı)', $A['ad'], 'text', 'required maxlength="40"') . ym_fld('bas', 'Sayım hangi günden başlasın?', $A['bas'] !== '' ? $A['bas'] : date('Y-m-d'), 'date', 'required') . '</div>';
  echo '<p style="margin:10px 0 4px"><b>Kayıtlı sürücülerde hangisi o?</b> <small class="gri">Onu sürücü seçince işi siz vermiş olursunuz.</small></p>';
  foreach (av_suruculer() as $i => $s) if (($s['ad'] ?? '') !== '') echo '<label class="cb"><input type="checkbox" name="surucu[]" value="' . av_h($i) . '"' . (isset($A['surucu'][$i]) ? ' checked' : '') . '> ' . av_h($s['ad'] . (($s['plaka'] ?? '') !== '' ? ' – ' . $s['plaka'] : '')) . '</label>';
  echo '<label class="f"><span>Kayıtlı acentalarda hangisi o? (işi veren acenta o olunca işi siz almış olursunuz)</span><select name="acenta" required><option value="">— seçin —</option>';
  foreach (acr_liste() as $i => $a) echo '<option value="' . av_h($i) . '"' . ((string)($A['acenta']['id'] ?? '') === (string)$i ? ' selected' : '') . '>' . av_h($a['ad'] ?? '') . '</option>';
  echo '</select></label><details><summary>Eski işler: başlangıç sayıları <small class="gri">(isteğe bağlı; başlangıç gününden önceki işler)</small></summary><table class="fy"><thead><tr><th>Bölge</th><th>Ben verdim</th><th>Ben aldım</th></tr></thead><tbody>';
  foreach (ATK_BOLGE as $b => $m) { $d = is_array($A['devir'][$b] ?? null) ? $A['devir'][$b] : array(); echo '<tr><td>' . av_h($m) . '</td>'; foreach (array('dv_' => 'ver', 'da_' => 'al') as $o => $y) echo '<td><input type="number" min="0" max="9999" name="' . $o . $b . '" value="' . (!empty($d[$y]) ? (int)$d[$y] : '') . '" placeholder="0" aria-label="' . av_h($m . ($y === 'ver' ? ' verdim' : ' aldım')) . '"></td>'; echo '</tr>'; }
  echo '</tbody></table></details><div class="btns"><button class="btn" type="submit">Kaydet</button></div></form></details>';
}
