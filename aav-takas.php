<?php
// Is takasi (sahibin istegi 2027-01-01): bir is ortagiyla para yerine IS sayilir ("bir Side'ye bir Side"). yonetim.php, aav-cari.php ve sofor.php yukler; tek basina acilinca bos sayfa verir.
// Kim: panelde secilir, koda isim YAZILMAZ. Kayitli surucu = ortak -> isi BIZ verdik (ver). Isi veren acenta = ortagin acentasi -> isi BIZ aldik (al).
// Para kurali: isi YAPAN alir; surucu linkinde "bize gonderin" yazmaz, komisyon / borc hesaplanmaz (aav-cari.php). Muhasebeye yalniz BIZE gelen para girer.
// Odemesiz is (sahibin uyarisi 2027-01-01): isi yapan para almadiysa (Odeme yok, EFT, kart, onceden odendi, oteki yonde oteki taraf aldi) para oteki tarafta kalmistir; bu isler AYRI sayilir ve borc TERSINE isler: odemesiz is yapan alacaklidir.
// Ayar: aav-veri/takas-ayar.json. Sayim: aav-veri/takas-isler.json - transfer kayitlari AV_SAKLAMA_GUN sonra silindigi icin ayri tutulur (misafir adi, adres YAZILMAZ).
// Kayittaki YENI alanlar (yalniz elle duzeltilince): takas_yon = ver | al | yok,  takas_bolge = ATK_BOLGE anahtari,  takas_para = biz | ortak (para kimde),  takas_iki = 1 (isi yapan, oteki tarafin yaptigi yonun parasini da aldi; yonler ayri ayri kayitliysa).  takas_kapandi = 1: "Hesap goruldu" damgasini takas koydu (geri alinabilir).
// takas_iz: elle secimin yapildigi andaki durum (surucu / acenta ortak mi, odeme durumu, adres). Bunlar sonradan degisirse elle secim GECERSIZ olur, sistem yeniden kendi hesaplar.
// Ayar yapilmamissa hicbir sey DEGISMEZ. Iki paneli baglayan kopru: aav-kopru.php (kayitta 'kopru' alani).
if (is_file(__DIR__ . '/aav-kopru.php')) require_once __DIR__ . '/aav-kopru.php';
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
  'kemer' => 'kemer|goynuk|beldibi|camyuva|tekirova|kiris|кемер|гейнюк|гёйнюк|бельдиби|чамьюва|текирова|кириш',
  'konyaalti' => 'konyaalti|коньяалты', 'dosemealti' => 'dosemealti', 'korkuteli' => 'korkuteli|elmali', 'kumluca' => 'kumluca|finike|mavikent', 'akseki' => 'akseki', 'demre' => 'demre|kekova', 'gazipasa' => 'gazipasa',
  'kas' => 'kas|kalkan|patara|каш|калкан', 'fethiye' => 'fethiye|oludeniz|hisaronu|gocek|фетхие|олюдениз|олудениз', 'merkez' => 'muratpasa|kepez|kaleici');
const ATK_ZAYIF = array('merkez' => 'antalya|анталья|анталия', // baska hicbir yer adi yoksa
  'diger' => 'pamukkale|denizli|bodrum|marmaris|dalaman|dalyan|koycegiz|mugla|isparta|burdur|konya|kapadokya|cappadocia|nevsehir|goreme|urgup|izmir|cesme|kusadasi|ankara|istanbul|mersin|anamur|adana|памуккале|каппадокия|стамбул');

// ------------------------------------------------------------ ayar
function atk_yol($ad) { $d = av_kok(); return $d === '' ? '' : $d . '/takas-' . $ad . '.json'; }
function atk_ayar($tazele = false) { // ad: ortagin adi, surucu: [kayit no => [adlar]], acenta: [id, adlar], bas: sayimin basladigi gun, devir: bolge => [ver, al], kapali: takas durduruldu, bozuk: dosya okunamadi. n / an / as: eslesen adlar
  static $A = null; if ($A !== null && !$tazele) return $A;
  $y = atk_yol('ayar'); $var = $y !== '' && is_file($y); $a = $var ? av_oku($y) : null; $bozuk = $var && !is_array($a); $a = is_array($a) ? $a : array(); $m = function ($v) { return is_string($v) || is_int($v) ? trim((string)$v) : ''; }; $l = function ($v) { return is_array($v) ? $v : array(); };
  $ac = $l($a['acenta'] ?? null); $bas = $m($a['bas'] ?? ''); if ($ac) $ac = array('id' => $m($ac['id'] ?? ''), 'adlar' => $l($ac['adlar'] ?? null));
  $A = array('ad' => $m($a['ad'] ?? ''), 'surucu' => $l($a['surucu'] ?? null), 'acenta' => $ac, 'bas' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $bas) ? $bas : '', 'devir' => $l($a['devir'] ?? null), 'kapali' => !empty($a['kapali']), 'bozuk' => $bozuk, 'n' => array(), 'an' => array(), 'as' => array());
  if ($A['kapali']) return $A;
  $S = $A['surucu'] ? av_suruculer() : array(); $L = $ac && function_exists('acr_liste') ? acr_liste() : array(); // rehberde adi degistirilirse eski ad da yeni ad da gecerli
  foreach ($A['surucu'] as $i => $v) foreach (array_merge((array)$v, array($S[$i]['ad'] ?? '')) as $s) if (is_string($s) && av_adN($s) !== '') $A['n'][av_adN($s)] = 1;
  if ($ac) foreach (array_merge($ac['adlar'], array($L[$ac['id']]['ad'] ?? '')) as $s) if (is_string($s) && av_adN($s) !== '') $A['an'][av_adN($s)] = 1;
  if ($A['an'] && function_exists('acr_sade')) { // "Ortak-Tur" = "ortak tur"; baska bir kayitli acentaya da uyuyorsa eslenmez
    $b = array(); foreach ($L as $i => $v) if ((string)$i !== $ac['id']) $b[acr_sade($v['ad'] ?? '')] = 1; foreach ($A['an'] as $s => $_) { $s = acr_sade((string)$s); if ($s !== '' && !isset($b[$s])) $A['as'][$s] = 1; }
  }
  return $A;
}
function atk_acik() { $a = atk_ayar(); return $a['n'] || $a['an']; }
function atk_ad() { $a = atk_ayar(); return $a['ad'] !== '' ? $a['ad'] : 'Ortağınız'; }

// ------------------------------------------------------------ bir isin yonu
function atk_surucusu($ad) { return isset(atk_ayar()['n'][av_adN((string)$ad)]); } // ortagin surucusu mu
function atk_acentasi($ad) { $a = atk_ayar(); $n = av_adN((string)$ad); return $n !== '' && (isset($a['an'][$n]) || ($a['as'] && isset($a['as'][acr_sade((string)$ad)]))); } // ortagin acentasi mi
function atk_kimler($r) { return array(atk_surucusu($r['surucu_ad'] ?? ''), atk_acentasi($r['veren_ad'] ?? ''), atk_acentasi($r['tedarikci'] ?? '')); } // ortak mi: [surucu, isi veren, isi verdigimiz]
function atk_iz($r, $ne) { // elle secimin dayandigi bilgi (ne: yon | para | bolge)
  if ($ne === 'bolge') return substr(md5(av_adN($r['nereden'] ?? '') . '|' . av_adN($r['nereye'] ?? '')), 0, 12);
  $k = atk_kimler($r); return ($k[0] ? '1' : '0') . ($k[1] ? '1' : '0') . ($k[2] ? '1' : '0') . ($ne === 'para' ? '|' . atk_izOdeme($r) : '');
}
function atk_izOdeme($r) { // EFT = kart (ikisi de bizim hesap). Bu yonde odenmediyse para oteki yonde alinmis olabilir: o yon bitince secim yeniden sorulur
  $n = function ($x) { $d = mh_odemeDurum($x); return $d === 'kart' ? 'eft' : $d; }; $d = $n($r); $b = $d === 'yok' || $d === 'ilk' ? atk_esYon($r) : null;
  return $d . ($b && ($b['durum'] ?? '') === 'tamam' ? '|' . implode('', array_map('intval', atk_kimler($b))) . $n($b) : '');
}
function atk_elle($r, $ne) { // elle secilen deger ('' = yok ya da is sonradan degisti)
  $v = (string)($r['takas_' . $ne] ?? ''); if ($v === '') return ''; $i = is_array($r['takas_iz'] ?? null) ? ($r['takas_iz'][$ne] ?? null) : null;
  if ($i === null || $i === ($z = atk_iz($r, $ne))) return $v;
  return $ne === 'para' && strpos((string)$i, $z . '|') === 0 && !atk_esYon($r) ? $v : ''; // oteki yonun kaydi saklama suresi dolup silinmis: secim durur
}
function atk_havuz($r) { return is_array($r['partner'] ?? null) && ($r['partner']['havuz'] ?? '') === 'alindi'; } // surucu partnerin havuzdan aldigi is: hesabi Partner Yonetim'de
function atk_yon($r) { // '' takas degil | ver | al | ? (belirsiz: sahibe sorulur, sayilmaz, muhasebede eskisi gibi kalir)
  if (!is_array($r) || !atk_acik() || atk_havuz($r)) return '';
  list($s, $v, $t) = atk_kimler($r); if (!$s && !$v && !$t) return '';
  $e = atk_elle($r, 'yon'); if ($e === 'yok') return ''; if ($e === 'ver' || $e === 'al') return $e; // elle secildi
  if ($v) return $s || $t ? '?' : 'al';
  return $s ? 'ver' : '?'; // yalniz "isi bir dis acentaya mi verdik" kutusunda: verdik mi aldik mi belli degil
}
function atk_ver($r) { return atk_yon($r) === 'ver'; }
function atk_al($r) { return atk_yon($r) === 'al'; }
function atk_onun($r) { if (!is_array($r) || !atk_acik() || atk_havuz($r)) return false; $k = atk_kimler($r); return $k[0] && $k[1] && atk_elle($r, 'yon') === 'yok'; } // ortagin KENDI isi ve kendisi yapti (gidis-donusun bir yonu olabilir): bizde ne isi ne parasi sayilir
function atk_yapanOrtak($r) { return atk_ver($r) || atk_onun($r); } // surucu hesabi, hakedis, "bize gonderin" yazisi YOK
function atk_esYon($r, $tazele = false) { // gidis-donusun oteki yonu (ayni rezervasyon no) ya da null
  static $I = null; if ($I === null || $tazele) { $I = array(); foreach (av_tumu() as $x) if (($x['ref'] ?? '') !== '' && (int)($x['ayak_toplam'] ?? 1) > 1) $I[$x['ref']][(int)($x['ayak'] ?? 1)] = $x; }
  return (int)($r['ayak_toplam'] ?? 1) > 1 || (int)($r['ayak'] ?? 1) > 1 ? ($I[$r['ref'] ?? ''][(int)($r['ayak'] ?? 1) > 1 ? 1 : 2] ?? null) : null;
}
function atk_toplu($r) { // TAKAS OLMAYAN kendi isimiz (biz yaptik), misafir bu yonde odemedi; oteki yonu ortak yapti ve iki yonun parasini birden aldi: bu yon "ben yaptim, para onda" sayilir
  $don = (int)($r['ayak'] ?? 1) > 1; if (atk_yon($r) !== '' || atk_elle($r, 'yon') === 'yok' || atk_havuz($r) || !atk_bitti($r) || !in_array(mh_odemeDurum($r), $don ? array('ilk', 'yok') : array('yok', ''), true)) return false;
  $b = atk_esYon($r); return $b && ($b['durum'] ?? '') === 'tamam' && atk_yon($b) === 'ver' && mh_odemeDurum($b) === 'alindi' && (atk_para($b) === 'ortak' || atk_elle($r, 'para') === 'ortak'); // ortak yalniz KENDI yonunun parasini bize verdiyse (bu yon elle "ortakta") bu yon yine sayilir
}
function atk_topluAldi($r) { $b = (int)($r['ayak'] ?? 1) > 1 ? atk_esYon($r) : null; return $b && mh_odemeDurum($b) === 'yok' && atk_tutar($b) !== true; } // donuste iki yonun parasi birden alindi; 1. yonun tutari ayrica sayilmadi
function atk_ayriOrtak($r) { $b = (int)($r['ayak'] ?? 1) > 1 ? atk_esYon($r) : null; return $b && (atk_yon($b) !== '' || atk_toplu($b)) && atk_elle($b, 'para') === 'ortak'; } // 1. yonun parasi elle "ortakta" secildi (payi verildi): donuste toplam degil yalniz bu yonun tutari bizim
function atk_otoPara($r) { // misafirin parasi kimde kaldi, sistemin buldugu: biz | ortak | ? (belli degil: sahibe sorulur)
  $y = atk_yon($r); $o = $y === '' && atk_onun($r); $don = (int)($r['ayak'] ?? 1) > 1; $d = mh_odemeDurum($r); if ($y === '?') return '?';
  if ($y === '' && !$o) { // kendi isimiz: para bizde; oteki yonde ortak toplu aldiysa onda
    if (!atk_toplu($r)) return 'biz'; return $d === '' || ($don && $d === 'yok' && mh_sayi($r['tahsil'] ?? '') > 0) ? '?' : 'ortak'; }
  $yapan = $y === 'al' ? 'biz' : 'ortak'; $sahip = $y === 'ver' ? 'biz' : 'ortak'; $bas = atk_ayar()['bas'];
  if ($d === 'alindi') return $yapan; if ($d === '') return $o || ($bas !== '' && (string)($r['tarih'] ?? '') < $bas) ? $yapan : '?'; // sayim baslamadan onceki isler sorulmaz: isi yapan almistir
  if ($d === 'eft' || $d === 'kart') return 'biz'; // bizim hesaba geldi
  $b = atk_esYon($r); $pk = $y === 'al' && ($d === 'ilk' || $d === 'yok') ? ($r['kopru']['pk'] ?? '') : ''; if ($pk !== '') return $pk === '?' ? '?' : ($pk === 'yapan' ? $yapan : $sahip); // kopruden gelen is: oteki yonu isi veren bilir, karar ondan gelir
  if ($d === 'yok' && !$don && $b && ($b['durum'] ?? '') !== 'iptal') { // donuste toplu odenebilir
    if (($b['durum'] ?? '') !== 'tamam') return $o ? $sahip : '?'; return mh_odemeDurum($b) === 'alindi' ? atk_para($b) : $sahip; }
  if (($d === 'ilk' || $d === 'yok') && $don && $b && ($d === 'ilk' || in_array(mh_odemeDurum($b), array('alindi', 'eft', 'kart', 'once', 'acenta'), true))) { $p = atk_para($b); return $o && $p === '?' ? $sahip : $p; } // donus odemesi 1. yonde alindiysa para onu alandadir
  return $sahip; // once | acenta | hic odenmedi: isin sahibi tarafinda
}
function atk_para($r) { // para kimde: elle secildiyse o, yoksa sistemin buldugu
  $y = atk_yon($r); if ($y === '?') return '?'; if ($y === '' && !atk_onun($r) && !atk_toplu($r)) return 'biz';
  $e = atk_elle($r, 'para'); return $e === 'biz' || $e === 'ortak' ? $e : atk_otoPara($r);
}
function atk_odemesiz($r) { $y = atk_yon($r); $p = atk_para($r); return ($y === 'ver' && $p === 'biz') || ($y === 'al' && $p === 'ortak'); } // isi yapan para almadi
function atk_disi($r) { return atk_yapanOrtak($r) && atk_para($r) !== 'biz'; } // isi ortak yapti, parasi bize gelmedi
function atk_gizli($r) { $v = (string)($r['veren_ad'] ?? ''); return atk_disi($r) && empty($r['masraflar']) && (av_adN($v) === '' || atk_acentasi($v)); } // muhasebeye hic girmez; bizim odedigimiz masraf ya da isi bize veren BASKA acentaya komisyon varsa is 0 tutarla gorunur, onlar duser
function atk_tutar($r) { // mh_alinan: null = eski hesap | false = para ortakta, 0 say | true = "para bizde" diye elle secildi, tutari say
  $y = atk_yon($r); if ($y === '?' || ($y === '' && !atk_onun($r) && !atk_toplu($r))) return null;
  $p = atk_para($r); if ($p === 'ortak') return false; if ($p === '?') return $y === 'ver' ? false : null;
  return atk_elle($r, 'para') === 'biz' && atk_otoPara($r) !== 'biz' ? true : null; // para zaten bizdeyse eski hesap (donuste toplu alinan para donus satirinda: iki kez sayilmaz)
}
function atk_bitti($r) { return ($r['durum'] ?? '') === 'tamam' && ($r['odeme_durum'] ?? '') !== 'noshow' && empty($r['partner']['noshow']); } // tamamlanan is; iptal ve No-show sayilmaz
function atk_sayilir($r) { $b = atk_ayar()['bas']; return atk_bitti($r) && ($b === '' || (string)($r['tarih'] ?? '') >= $b); }
function atk_iki($r) { // isi yapan, oteki tarafin yaptigi yonun parasini da aldi: elle secildi ya da kopruden geldi
  $e = atk_esYon($r); if ($e && atk_toplu($e)) return false; // oteki yon bizde ve zaten ayrica sayiliyor
  return (!empty($r['takas_iki']) && atk_elle($r, 'para') !== '') || (!empty($r['kopru']['iki']) && atk_al($r));
}

// ------------------------------------------------------------ bolge
function atk_duz($s) { // kucuk harf, Turkce harfler sade, yalniz harf ve bosluk
  $s = strtr((string)$s, array('İ' => 'i', 'I' => 'i', 'ı' => 'i', 'Ş' => 's', 'ş' => 's', 'Ğ' => 'g', 'ğ' => 'g', 'Ü' => 'u', 'ü' => 'u', 'Ö' => 'o', 'ö' => 'o', 'Ç' => 'c', 'ç' => 'c', 'Â' => 'a', 'â' => 'a', 'Î' => 'i', 'î' => 'i'));
  $s = function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
  return trim((string)preg_replace('/[^\p{L}]+/u', ' ', $s));
}
function atk_yolsuz($q) { return preg_replace('/ \p{L}+ (yolu|cad|cd|caddesi|cadde|bulvari|blv|blvd|bulv|sokak|sokagi|sok|sk|street|road)(?= )/u', ' ', $q); } // "Side, Kemer Caddesi" Side'dedir: yol adindaki yer sayilmaz
function atk_havalimani($s) {
  if (preg_match('/\((?!\s*(AYT|GZP)\s*\))[^()]+\)\s*$/iu', (string)$s)) return false; // "Airport Pansiyon (Mahalle, Ilce)" bir oteldir
  $q = ' ' . atk_duz($s) . ' '; $z = atk_yolsuz($q); if ($z !== $q && !preg_match('/hava ?(liman|alan)|airport/u', $z) && !preg_match('/\((AYT|GZP)\)/i', (string)$s)) return false; // "Havaalanı Caddesi, Muratpaşa"
  if (preg_match('/hava ?(liman|alan)/u', atk_duz($s)) && !preg_match('/ (hotel|otel) /u', ' ' . atk_duz($s) . ' ')) return true; // HAVALİMANI, hava alanı, havaalanı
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
    $son = -1; $en = ''; foreach (array_unique(array(atk_yolsuz($hep), $hep)) as $h) if ($en === '') foreach (ATK_KELIME as $b => $k) if (preg_match_all('/ (' . $k . ')(?= )/u', $h, $m, PREG_OFFSET_CAPTURE)) { $z = end($m[1])[1]; if ($z > $son) { $son = $z; $en = $b; } } // en SONDAKI yer adi: "Side Hill Hotel Alanya" Alanya'dadir
    if (($en === 'kemer' || $en === 'kumluca') && preg_match('/ (' . ATK_KELIME['olimpos'] . ') /u', $hep)) return 'olimpos';
    if ($en === 'merkez' && preg_match('/ (' . ATK_KELIME['lara'] . ') /u', $hep)) return 'lara';
    if ($en !== '') return $en;
  }
  foreach (ATK_ZAYIF as $b => $k) if (preg_match('/ (' . $k . ') /u', ' ' . atk_duz($s) . ' ')) return $b;
  return '';
}
function atk_bolge($r) {
  $e = atk_elle($r, 'bolge'); if (isset(ATK_BOLGE[$e])) return $e; // elle duzeltildi
  $e = $r['kopru']['bo'] ?? ''; if (is_string($e) && isset(ATK_BOLGE[$e])) return $e; // kopruden gelen is: bolgeyi isi veren belirler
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
function atk_kopya($ne) { // okunamayan dosyanin kopyasi (takas-isler.json.bozuk-TARIH); ayni icerik iki kez alinmaz; donus: kopya var
  $y = atk_yol($ne); $k = glob($y . '.bozuk-*') ?: array(); $m = @md5_file($y); if ($m !== false && $k && $m === @md5_file(end($k))) return true;
  return @copy($y, $y . '.bozuk-' . date('Ymd-His'));
}
function atk_bozuk() { clearstatcache(); $y = atk_yol('isler'); return $y !== '' && is_file($y) && !is_array(av_oku($y)); } // sayim dosyasi var ama okunamiyor
function atk_suz($Y) { $b = atk_ayar()['bas']; $k = (string)(atk_ayar()['acenta']['id'] ?? ''); return array_filter($Y, function ($e) use ($b, $k) { return is_array($e) && ($b === '' || (string)($e['tarih'] ?? '') >= $b) && (string)($e['kim'] ?? $k) === $k; }); } // dosyada hepsi durur; ekranda bu ortagin, baslangic gununden sonraki isleri
function atk_esitle($T = null) { // sayimi transferlerle esitler; doner: token => [ref, ayak, tarih, yon, bolge, odemesiz, kim, iki, toplu]
  if (!atk_acik()) { if (atk_ayar()['kapali']) foreach ($T === null ? av_tumu() : $T as $r) if (is_array($r) && !empty($r['takas_kapandi'])) atk_damgaAl((string)($r['token'] ?? '')); return array(); } // kapatma yarida kesildiyse tamamlanir
  if ($T === null) $T = av_tumu(); $h = atk_kilit(); if (!$h) return atk_suz(atk_isler());
  $bz = atk_bozuk(); $yz = !$bz || atk_kopya('isler'); // okunamayan dosyanin ustune kopyasi alinmadan yazilmaz
  $E = atk_isler(); $Y = array(); $var = array(); $kim = (string)(atk_ayar()['acenta']['id'] ?? ''); atk_esYon(array(), true);
  foreach ($T as $r) {
    if (!is_array($r) || !is_string($r['token'] ?? null)) continue; $t = $r['token']; $var[$t] = 1; $y = atk_yon($r);
    if ($y !== '?' && atk_bitti($r) && ($p = atk_para($r)) !== '?') {
      $e = array('ref' => (string)($r['ref'] ?? ''), 'ayak' => (int)($r['ayak'] ?? 1), 'tarih' => (string)($r['tarih'] ?? ''), 'yon' => $y, 'bolge' => '', 'odemesiz' => atk_odemesiz($r), 'kim' => $kim);
      if ($y !== '') $Y[$t] = $e + (!$e['odemesiz'] && atk_iki($r) ? array('iki' => true) + (isset(ATK_BOLGE[$r['kopru']['ib'] ?? '']) ? array('ikib' => $r['kopru']['ib']) : array()) : array());
      elseif (atk_toplu($r)) $Y[$t] = array('yon' => 'al', 'odemesiz' => $p === 'ortak') + $e + array('toplu' => true);
      elseif ($p === 'biz' && atk_onun($r)) $Y[$t] = array('yon' => 'ver', 'odemesiz' => true) + $e + array('onun' => true); // onun isi, kendi yapti ama parasi bize geldi
      if (isset($Y[$t])) { $Y[$t]['bolge'] = atk_bolge($r); if ($e['ayak'] > 1) $Y[$t]['od'] = mh_odemeDurum($r); } // od: karar hangi odeme durumunda verildi
    }
    if (!isset($Y[$t]) && !empty($E[$t]['toplu']) && $y === '' && atk_elle($r, 'yon') !== 'yok' && atk_bitti($r) && in_array(mh_odemeDurum($r), array('ilk', 'yok'), true) && (int)($r['ayak'] ?? 1) > 1 && !atk_esYon($r)) $Y[$t] = $E[$t]; // ortagin yaptigi 1. yonun kaydi silindi: "para onda" isi sayimda kalir
    if (isset($Y[$t], $E[$t]['odemesiz']) && in_array($E[$t]['od'] ?? 'ilk', array('ilk', 'yok'), true) && atk_elle($r, 'para') === '' && in_array(mh_odemeDurum($r), array('ilk', 'yok'), true) && (int)($r['ayak'] ?? 1) > 1 && !atk_esYon($r)) $Y[$t]['odemesiz'] = $E[$t]['odemesiz']; // 1. yonun kaydi saklama suresi dolup silindiyse karar degismez
    if (atk_gizli($r) && ($r['durum'] ?? '') === 'tamam') atk_kapat($r); elseif (!empty($r['takas_kapandi'])) atk_damgaAl($t); // ayar, yon ya da durum degisti: bizim koydugumuz damga geri alinir, hesap yeniden acilir
  }
  $sinir = date('Y-m-d', time() - (max(2, (int)AV_SAKLAMA_GUN) - 1) * 86400); // bundan eski kayitlar sistemce silinmis olabilir: sayimda KALIR
  foreach ($E as $t => $e) if (is_array($e) && !isset($Y[$t]) && ((string)($e['kim'] ?? $kim) !== $kim || (!isset($var[$t]) && (!$var || (string)($e['tarih'] ?? '') <= $sinir)))) $Y[$t] = $e; // baska ortagin sayimi ve kayitlar hic okunamadiysa da silinmez
  uasort($Y, function ($a, $b) { return strcmp($b['tarih'] . $b['ref'] . $b['ayak'], $a['tarih'] . $a['ref'] . $a['ayak']); });
  if ($yz && ($bz || $Y !== $E)) av_yaz(atk_yol('isler'), $Y);
  atk_kilitAc($h); return atk_suz($Y);
}
function atk_damgaAl($t) { $r = av_transfer($t); if (!$r || empty($r['takas_kapandi'])) return; unset($r['hesap_goruldu'], $r['takas_kapandi']); $r['guncelleme'] = date('c'); av_kaydet($r); } // kayit yeniden okunur: sayfa acilirken degismis olabilir
function atk_kapat($r) { // verdigimiz ve parasi ortakta kalan is: hesabi yok, bitince 7 gun sonra ortagin surucu sayfasindan kalkar ("Hesap goruldu" damgasi)
  if (($r['durum'] ?? '') !== 'tamam' || !empty($r['hesap_goruldu']) || !empty($r['partner'])) return;
  $z = strtotime((string)($r['tamam_zaman'] ?? '')) ?: strtotime((string)($r['tarih'] ?? '') . ' 23:59'); if (!$z || $z > time() - 7 * 86400 || atk_para($r) === '?') return;
  $r = av_transfer($r['token'] ?? ''); if (!$r || ($r['durum'] ?? '') !== 'tamam' || !empty($r['hesap_goruldu']) || !atk_gizli($r)) return; // kayit yeniden okunur: sayfa acilirken degismis ya da silinmis olabilir
  $r['hesap_goruldu'] = date('c'); $r['takas_kapandi'] = 1; $r['guncelleme'] = date('c'); av_kaydet($r);
}
function atk_ozet($Y, $odemesiz = false) { // bolge => [ver, al]; odemeli islerde baslangic sayilari dahil
  $o = array(); if (!$odemesiz) foreach (atk_ayar()['devir'] as $b => $d) if (isset(ATK_BOLGE[$b]) && is_array($d)) $o[$b] = array('ver' => max(0, (int)($d['ver'] ?? 0)), 'al' => max(0, (int)($d['al'] ?? 0)));
  foreach ($Y as $e) {
    if (!empty($e['toplu']) && empty($e['odemesiz'])) continue; // kendi isimizin parasi sonradan bize verildi: sayilacak bir sey kalmadi
    if (!empty($e['iki']) && $odemesiz) $e = array('yon' => $e['yon'] === 'ver' ? 'al' : 'ver', 'odemesiz' => true) + (isset($e['ikib']) ? array('bolge' => $e['ikib']) : array()) + $e; // oteki yonu oteki taraf yapti, parasi bunda: 1 odemesiz is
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
  if (atk_ayar()['bozuk']) return '<p class="kart kirmizi"><b>⚠ İş takası ayarı okunamıyor.</b> Takas şu an hesaba katılmıyor, aşağıdaki toplamlar eski kurala göre. Ayarı <a href="yonetim.php?a=takas">İş Takası</a> sayfasından yeniden kaydedin.</p>';
  return atk_acik() ? '<p class="ipucu" style="margin:0 2px 10px">🤝 ' . av_h(atk_ad()) . ' ile takas: bu ekranda yalnız size gelen para sayılır; onda kalan para sayılmaz, hak ediş, komisyon ve borç hesaplanmaz. İş sayısı için: <a href="yonetim.php?a=takas">İş Takası</a></p>' : '';
}
function atk_devirOku() { $d = array(); foreach (ATK_BOLGE as $b => $_) { $v = array('ver' => min(9999, max(0, (int)ym_in('dv_' . $b, 5))), 'al' => min(9999, max(0, (int)ym_in('da_' . $b, 5)))); if ($v['ver'] || $v['al']) $d[$b] = $v; } return $d; }
function atk_sec($gz, $t, $ne, $sec, $secili, $elle, $stil = '') { // listedeki kutu: secince kaydedilir. Elle secildiyse en altta "Kendiliğinden" (elle secimi kaldirir)
  $o = '<form method="post" action="yonetim.php" style="margin:0">' . $gz . '<input type="hidden" name="islem" value="takas_is"><input type="hidden" name="k" value="' . av_h($t) . '"><select name="' . $ne . '" autocomplete="off" data-oto="1" aria-label="' . array('yon' => 'İş', 'bolge' => 'Bölge', 'para' => 'Para kimde')[$ne] . '" style="' . $stil . '">';
  foreach ($sec as $k => $m) $o .= '<option value="' . av_h($k) . '"' . ((string)$k === $secili ? ' selected' : '') . '>' . av_h($m) . '</option>';
  return $o . ($elle ? '<option value="oto">↺ Kendiliğinden</option>' : '') . '</select></form>';
}
function atk_post($islem) { // takas_ayar | takas_is
  if (isset($_POST['kopru']) && function_exists('kpr_post')) { kpr_post(); return; } // iki paneli baglayan kopru (aav-kopru.php)
  $git = 'yonetim.php?a=takas';
  if ($islem === 'takas_is') { // bir isin bolgesi, yonu ya da parasinin kimde oldugu elle duzeltilir
    $k = isset($_POST['k']) && is_string($_POST['k']) ? $_POST['k'] : ''; $b = ym_in('bolge', 12); $y = ym_in('yon', 4); $p = ym_in('para', 5); $iki = $p === 'iki'; $r = av_tokenOk($k) ? av_transfer($k) : null; // oto = elle secimi kaldir, sistem bulsun
    if (($b !== '' && $b !== 'oto' && !isset(ATK_BOLGE[$b])) || ($y !== '' && !in_array($y, array('ver', 'al', 'yok', 'oto'), true)) || ($p !== '' && !in_array($p, array('biz', 'ortak', 'iki', 'oto'), true)) || (!$r && in_array('oto', array($b, $y, $p), true)) || ($b === '' && $y === '' && $p === '')) { ym_flash('Geçersiz seçim.', 'hata'); ym_git($git); }
    if ($r) {
      $yaz = function ($ne, $v) use (&$r) { if ($v === 'oto') { unset($r['takas_' . $ne], $r['takas_iz'][$ne]); if (empty($r['takas_iz'])) unset($r['takas_iz']); return; } $r['takas_' . $ne] = $v; if (!is_array($r['takas_iz'] ?? null)) $r['takas_iz'] = array(); $r['takas_iz'][$ne] = atk_iz($r, $ne); };
      if ($b !== '') $yaz('bolge', $b); if ($y !== '') { $yaz('yon', $y); $yaz('para', 'oto'); unset($r['takas_iki']); }
      if ($p !== '') { unset($r['takas_iki']); $yaz('para', $iki ? (atk_yon($r) === 'ver' ? 'ortak' : 'biz') : $p); if ($iki) $r['takas_iki'] = 1; }
      $r['guncelleme'] = date('c'); $ok = av_kaydet($r);
    }
    else { $ok = false; $h = atk_kilit(); $E = $h ? atk_isler() : array(); // transferi coktan silinmis eski is: yalniz sayimdaki satir
      if (isset($E[$k])) { if ($b !== '') $E[$k]['bolge'] = $b; if ($y === 'yok') unset($E[$k]); elseif ($y !== '') $E[$k]['yon'] = $y; if ($p !== '' && isset($E[$k])) { $E[$k]['odemesiz'] = !$iki && ($E[$k]['yon'] === 'ver') === ($p === 'biz'); unset($E[$k]['iki']); if ($iki) $E[$k]['iki'] = true; } $ok = av_yaz(atk_yol('isler'), $E); } atk_kilitAc($h); }
    ym_flash($ok ? 'Takas kaydı düzeltildi.' : 'Kaydedilemedi, tekrar deneyin.', $ok ? 'ok' : 'hata'); ym_git($git);
  }
  if (!empty($_POST['kapat'])) { // takasi durdur: muhasebe eski kurala doner, takasin koydugu "Hesap goruldu" damgalari geri alinir; sayim ve ayar SILINMEZ
    $y = atk_yol('ayar'); $a = $y !== '' && is_file($y) ? av_oku($y) : null; $ok = is_array($a) && av_yaz($y, array('kapali' => 1) + $a); atk_ayar(true); $n = 0;
    if ($ok) foreach (av_tumu() as $r) if (is_array($r) && !empty($r['takas_kapandi'])) { atk_damgaAl((string)($r['token'] ?? '')); $n++; }
    ym_flash($ok ? 'Takas kapatıldı; muhasebe eski hesabına döndü. Sayılan işler duruyor.' : 'Kapatılamadı, tekrar deneyin.', $ok ? 'ok' : 'hata'); ym_git($git);
  }
  $_SESSION['takas_taslak'] = array('ad' => ym_in('ad', 40), 'bas' => ym_in('bas', 10), 'surucu' => array_flip(array_filter((array)($_POST['surucu'] ?? array()), 'is_string')), 'acenta' => array('id' => ym_in('acenta', 16)), 'devir' => atk_devirOku()); // hata olursa form bosalmasin
  $S = av_suruculer(); $L = acr_liste(); $E = atk_ayar(); $s = array(); foreach ((array)($_POST['surucu'] ?? array()) as $i) if (is_string($i) && isset($S[$i]) && ($S[$i]['ad'] ?? '') !== '') $s[$i] = array_values(array_unique(array_merge((array)($E['surucu'][$i] ?? array()), array($S[$i]['ad']))));
  $a = ym_in('acenta', 16); $bas = ym_in('bas', 10); if (!ym_tarihOk($bas)) { ym_flash('Başlangıç tarihi geçersiz.', 'hata'); ym_git($git); }
  $ac = !isset($L[$a]) ? array() : array('id' => $a, 'adlar' => array_values(array_unique(array_merge(($E['acenta']['id'] ?? '') === $a ? (array)($E['acenta']['adlar'] ?? array()) : array(), array((string)($L[$a]['ad'] ?? ''))))));
  if (!$s || !$ac) { ym_flash('Hem sürücüyü hem acentayı seçin. Listede yoksa önce Sürücüler ya da Acentalar sayfasından ekleyin.', 'hata'); ym_git($git); }
  $dv = atk_devirOku(); $nt = ''; $ei = (string)($E['acenta']['id'] ?? '');
  if ($ei !== '' && $ei !== $a) { // ortak degisti
    $ad = array_map('av_adN', array_filter((array)($E['acenta']['adlar'] ?? array()), 'is_string'));
    if (!isset($L[$ei]) && in_array(av_adN($L[$a]['ad'] ?? ''), $ad, true)) { // ayni acenta silinip yeniden eklenmis: eski isleri de onundur
      $ac['adlar'] = array_values(array_unique(array_merge($E['acenta']['adlar'], $ac['adlar']))); $h = atk_kilit();
      if ($h && !atk_bozuk()) { $I = atk_isler(); foreach ($I as $t => $e) if (is_array($e) && (string)($e['kim'] ?? $ei) === $ei) $I[$t]['kim'] = $a; av_yaz(atk_yol('isler'), $I); } atk_kilitAc($h);
    } elseif ($dv && $dv == $E['devir']) { $dv = array(); $nt = ' Başlangıç sayıları önceki ortağındı, sıfırlandı; yenisininkini yazıp yeniden kaydedin.'; }
  }
  if (atk_ayar()['bozuk']) atk_kopya('ayar'); // okunamayan ayarin kopyasi kalsin (baslangic sayilari)
  $ok = av_yaz(atk_yol('ayar'), array('ad' => ym_in('ad', 40), 'surucu' => $s, 'acenta' => $ac, 'bas' => $bas, 'devir' => $dv));
  if ($ok) unset($_SESSION['takas_taslak']); atk_ayar(true); ym_flash($ok ? 'Takas ayarı kaydedildi.' . $nt : 'Kaydedilemedi, tekrar deneyin.', $ok ? 'ok' : 'hata'); ym_git($git);
}
function atk_sayfa($csrf) {
  $gz = '<input type="hidden" name="c" value="' . av_h($csrf) . '">'; $A = atk_ayar(); $acik = atk_acik(); $ad = av_h(atk_ad());
  echo '<h1>İş Takası' . ($acik ? ' – ' . $ad : '') . ' <small class="gri">– para değil, iş sayılır</small></h1>';
  if ($A['bozuk']) echo '<p class="kart kirmizi"><b>⚠ Takas ayarı okunamıyor.</b> Aşağıdan yeniden kaydedin; kaydedene kadar takas hesaba katılmaz.</p>';
  if ($A['kapali']) echo '<p class="kart"><b>Takas kapalı.</b> Muhasebe eski kuralla hesaplanıyor; sayılan işler duruyor. Yeniden açmak için aşağıdaki ayarda “Kaydet”e basın.</p>';
  $T = av_tumu(); $Y = atk_esitle($T); // kapaliyken yalniz kalan damgalari geri alir
  $bz = array_filter(glob(atk_yol('isler') . '.bozuk-*') ?: array(), function ($f) { return (int)@filemtime($f) > time() - 30 * 86400; }); // uyari 30 gun durur
  if (atk_bozuk()) echo '<p class="kart kirmizi"><b>⚠ Sayım dosyası okunamıyor ve yenilenemiyor.</b> Aşağıdaki sayılar eksik olabilir; eski işler dosyada duruyor.</p>'; elseif ($bz) echo '<p class="kart kirmizi"><b>⚠ Sayım dosyası ' . av_h(date('d.m.Y H:i', (int)@filemtime(end($bz)))) . ' tarihinde bozulmuştu.</b> Sayım, kayıtlı transferlerden yeniden kuruldu; transferi silinmiş çok eski işler eksik olabilir. Bozuk dosyanın kopyası sunucuda duruyor (takas-isler.json.bozuk).</p>';
  if ($acik) {
    $O = atk_ozet($Y); $OZ = atk_ozet($Y, true); $K = array(); $sor = array(); $haric = array();
    foreach ($T as $r) { $K[$r['token']] = $r; $q = atk_yon($r); if (($q === '?' && ($r['durum'] ?? '') !== 'iptal' && ($A['bas'] === '' || $r['tarih'] >= $A['bas'])) || ($q !== '?' && atk_sayilir($r) && atk_para($r) === '?')) $sor[] = $r; elseif ($q === '' && !isset($Y[$r['token']]) && atk_elle($r, 'yon') === 'yok' && ($A['bas'] === '' || $r['tarih'] >= $A['bas'])) $haric[] = $r; }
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
        $q = atk_yon($r); $d = mh_odemeDurum($r); $don = (int)($r['ayak'] ?? 1) > 1; $ikisi = $q === '?' && atk_surucusu($r['surucu_ad'] ?? '') && atk_acentasi($r['veren_ad'] ?? '');
        $kim = $q === '?' ? 'İşi kim verdi?' : ($q === 'ver' ? 'İşi siz verdiniz.' : ($q === 'al' ? 'İşi siz aldınız.' : 'Bu yönü siz yaptınız, ' . ($don ? 'gidişi ' : 'dönüşü ') . $ad . '.'));
        $ne = $q === '?' ? '' : ($d !== 'yok' ? ' Ödeme bildirilmemiş: para kimde?' : ($don ? ' Ödeme yok: misafir iki yönün parasını gidişte ona mı verdi? Para kimde?' : ' Ödeme yok; dönüş bitince kendiliğinden belli olur. Bekleyin ya da seçin: para kimde?'));
        echo '<div class="surucu" style="flex-wrap:wrap"><div class="bil" style="flex:1 1 260px"><b>' . av_h(av_tarih($r['tarih'])) . '</b> · ' . av_h($r['ref']) . '<br><small>' . av_h($r['nereden'] . ' → ' . $r['nereye']) . '</small><br><b>' . $kim . $ne . '</b></div><div class="btns2">';
        foreach ($q === '?' ? array('ver' => 'Ben verdim', 'al' => 'Ben aldım', 'yok' => $ikisi ? 'Onun işi, kendi yaptı' : 'Takas değil') : array('biz' => 'Para bende', 'ortak' => 'Para onda') as $y => $m) echo '<form method="post" action="yonetim.php" style="margin:0">' . $gz . '<input type="hidden" name="islem" value="takas_is"><input type="hidden" name="k" value="' . av_h($r['token']) . '"><input type="hidden" name="' . ($q === '?' ? 'yon' : 'para') . '" value="' . $y . '"><button class="btn kucuk' . ($y === 'yok' ? ' ikinci' : '') . '" type="submit">' . $m . '</button></form>';
        echo '</div></div>';
      }
      echo '</div>';
    }
    if ($Y) {
      echo '<h2>Sayılan işler (' . count($Y) . ') <small class="gri">– yanlış olanı kutudan değiştirin</small></h2><div class="tw"><table class="tbl nof"><thead><tr><th>Tarih</th><th>İş</th><th>Bölge</th><th>Para kimde</th><th>Güzergâh</th></tr></thead><tbody>';
      foreach ($Y as $t => $e) {
        $r = $K[$t] ?? null; $oz = !empty($e['odemesiz']); $biz = ($e['yon'] === 'ver') === $oz; // para bizde mi
        $tu = $r ? mh_sayi($r['tahsil'] ?? '') : 0; $tp = !empty($e['toplu']); $on = !empty($e['onun']); $don = $e['ayak'] > 1;
        $n = $oz ? 'Ödemesiz' . ($tu > 0 ? ' (' . av_h(mh_fmt($tu, mh_pb($r['tahsil_pb'] ?? AV_PB_VARSAYILAN))) . ')' : '') . ': ' . ($biz ? 'işi ' . $ad . ' yaptı, para sizde' : 'işi siz yaptınız, para ' . $ad . ' tarafında') . ($tp ? ($don ? ' (gidişte toplu aldı)' : ' (dönüşte toplu aldı)') : '') : ($tp ? 'Parası sizde; sayılmıyor' : (!empty($e['iki']) ? 'İki yönün parası birlikte alındı: öteki yön için 1 ödemesiz iş eklendi' : ''));
        $ds = array(); if ($r) foreach (array('yon' => 'İş', 'bolge' => 'Bölge', 'para' => 'Para') as $q => $m) if (($r['takas_' . $q] ?? '') !== '' && atk_elle($r, $q) === '') $ds[] = $m;
        if ($ds) $n .= ($n !== '' ? '<br>⚠ ' : '') . implode(', ', $ds) . ' seçiminiz kalktı: iş sonradan değişti, doğruysa dokunmayın'; // ↺ ile bu yazi da kalkar
        $yn = $r ? atk_yon($r) : ''; $ye = $r && ($r['takas_yon'] ?? '') !== ''; $kr = $r ? atk_kimler($r) : array(true, true, true); // yon kutusu: yalniz anlamli secenekler
        $ys = $on || $tp ? array('' => $on ? 'Onun işi' : 'Benim işim') : array(); if (!$on && !$tp) { if ($e['yon'] === 'ver' || $kr[0] + $kr[1] + $kr[2] > 1 || $kr[2]) $ys['ver'] = 'Ben verdim'; if ($e['yon'] === 'al' || $kr[0] + $kr[1] + $kr[2] > 1 || $kr[2]) $ys['al'] = 'Ben aldım'; }
        if (!$on) $ys['yok'] = $tp ? 'Sayma' : ($r && $kr[0] && $kr[1] ? 'Onun işi, kendi yaptı' : 'Takas değil');
        $pe = $r && ($r['takas_para'] ?? '') !== ''; $ps = array('biz' => 'Bende', 'ortak' => atk_ad()); if (!$tp && !$on && !($r && (int)($r['ayak_toplam'] ?? 1) > 1)) $ps['iki'] = ($e['yon'] === 'ver' ? atk_ad() : 'Bende') . ' (iki yönün parası)';
        echo '<tr><td><b>' . av_h(av_tarih($e['tarih'])) . '</b><br>' . ($r ? '<a class="ref" href="yonetim.php?a=duzenle&amp;k=' . av_h($t) . '">' . av_h($e['ref']) . '</a>' : av_h($e['ref'])) . ($don ? ' <small>(dönüş)</small>' : '') . '</td><td>' . atk_sec($gz, $t, 'yon', $ys, $on || $tp ? '' : $e['yon'], $ye, 'min-width:150px;font-weight:700;color:' . ($e['yon'] === 'ver' ? '#14753c' : '#c0392b')) . '</td><td>' . atk_sec($gz, $t, 'bolge', ATK_BOLGE, $e['bolge'], $r && ($r['takas_bolge'] ?? '') !== '', 'min-width:120px') . '</td>'
          . '<td>' . atk_sec($gz, $t, 'para', $ps, !empty($e['iki']) ? 'iki' : ($biz ? 'biz' : 'ortak'), $pe, 'min-width:110px;max-width:190px') . '</td><td class="wrap">' . ($r ? av_h($r['nereden'] . ' → ' . $r['nereye']) : '<span class="gri">eski kayıt</span>') . ($n !== '' ? '<br><small style="color:#c0392b">⚠ ' . $n . '</small>' : '') . '</td></tr>';
      }
      echo '</tbody></table></div>';
    }
    if ($haric) {
      echo '<details class="kart"><summary><b>“Takas değil” dedikleriniz (' . count($haric) . ')</b> <small class="gri">(sayılmayan işler; yanlışlıkla bastıysanız geri alın)</small></summary>';
      foreach ($haric as $r) echo '<div class="surucu" style="flex-wrap:wrap"><div class="bil" style="flex:1 1 260px"><b>' . av_h(av_tarih($r['tarih'])) . '</b> · ' . av_h($r['ref']) . (atk_onun($r) ? ' · onun işi, kendi yaptı' : '') . '<br><small>' . av_h($r['nereden'] . ' → ' . $r['nereye']) . '</small></div><form method="post" action="yonetim.php" style="margin:0">' . $gz . '<input type="hidden" name="islem" value="takas_is"><input type="hidden" name="k" value="' . av_h($r['token']) . '"><input type="hidden" name="yon" value="oto"><button class="btn kucuk ikinci" type="submit">Geri al</button></form></div>';
      echo '</details>';
    }
  }
  if ($acik && function_exists('kpr_kart')) kpr_kart($csrf);
  $ts = $_SESSION['takas_taslak'] ?? null; unset($_SESSION['takas_taslak']); if (is_array($ts)) $A = $ts + $A; // hatali gonderilen form geri dolar
  echo '<details class="kart" style="margin-top:14px"' . ($acik && !is_array($ts) ? '' : ' open') . '><summary><b>Takas ayarı</b> <small class="gri">(kiminle, ne zamandan beri, eski işler, kapatma)</small></summary><form class="form" method="post" action="yonetim.php">' . $gz . '<input type="hidden" name="islem" value="takas_ayar">';
  echo '<div class="iki">' . ym_fld('ad', 'Kiminle takas yapıyorsunuz? (adı)', $A['ad'], 'text', 'required maxlength="40"') . ym_fld('bas', 'Sayım hangi günden başlasın?', $A['bas'] !== '' ? $A['bas'] : date('Y-m-d'), 'date', 'required') . '</div>';
  echo '<p style="margin:10px 0 4px"><b>Kayıtlı sürücülerde hangisi o?</b> <small class="gri">Onu sürücü seçince işi siz vermiş olursunuz.</small></p>';
  foreach (av_suruculer() as $i => $s) if (($s['ad'] ?? '') !== '') echo '<label class="cb"><input type="checkbox" name="surucu[]" value="' . av_h($i) . '"' . (isset($A['surucu'][$i]) ? ' checked' : '') . '> ' . av_h($s['ad'] . (($s['plaka'] ?? '') !== '' ? ' – ' . $s['plaka'] : '')) . '</label>';
  echo '<label class="f"><span>Kayıtlı acentalarda hangisi o? (işi veren acenta o olunca işi siz almış olursunuz)</span><select name="acenta" required><option value="">— seçin —</option>';
  foreach (acr_liste() as $i => $a) echo '<option value="' . av_h($i) . '"' . ((string)($A['acenta']['id'] ?? '') === (string)$i ? ' selected' : '') . '>' . av_h($a['ad'] ?? '') . '</option>';
  echo '</select></label><details><summary>Eski işler: başlangıç sayıları <small class="gri">(isteğe bağlı; başlangıç gününden önceki işler)</small></summary><table class="fy"><thead><tr><th>Bölge</th><th>Ben verdim</th><th>Ben aldım</th></tr></thead><tbody>';
  foreach (ATK_BOLGE as $b => $m) { $d = is_array($A['devir'][$b] ?? null) ? $A['devir'][$b] : array(); echo '<tr><td>' . av_h($m) . '</td>'; foreach (array('dv_' => 'ver', 'da_' => 'al') as $o => $y) echo '<td><input type="number" min="0" max="9999" name="' . $o . $b . '" value="' . (!empty($d[$y]) ? (int)$d[$y] : '') . '" placeholder="0" aria-label="' . av_h($m . ($y === 'ver' ? ' verdim' : ' aldım')) . '"></td>'; echo '</tr>'; }
  echo '</tbody></table></details><div class="btns"><button class="btn" type="submit">Kaydet</button></div></form>';
  if ($acik) echo '<form method="post" action="yonetim.php" style="margin-top:14px" data-onay="Takas kapansın mı? Muhasebe eski hesabına döner. Sayılan işler silinmez, istediğinizde yeniden açabilirsiniz.">' . $gz . '<input type="hidden" name="islem" value="takas_ayar"><input type="hidden" name="kapat" value="1"><button class="btn sil" type="submit">Takası kapat</button></form>';
  echo '</details>';
}
