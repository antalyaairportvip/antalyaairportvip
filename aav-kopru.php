<?php
// Is takasi koprusu (sahibin istegi 2027-01-01): iki is ortaginin paneli birbirine baglanir. AYNI DOSYA iki sitede de calisir. aav-takas.php yukler; tek basina acilinca bos sayfa verir.
//  - Surucu olarak ortagi atayinca is onun paneline "dis acentadan (bizden) geldi" diye duser, surucusu BOS gelir: o kendi surucusunu atar. Atama geri cekilir ya da kayit silinirse is orada da silinir.
//  - Bitmis ya da parasi alinmis is SILINMEZ (para kaydi kaybolmasin): uyari cikar. Koprunun acildigi anda atanmis olan isler GITMEZ (elle yazilmis olabilir, iki kez sayilmasin).
//  - Durum (misafir alindi, tamamlandi, no-show), odeme (alindi / yok) ve Is Takasi sayfasindaki elle secimler iki yone de gider. Ayni anda ikisi de degistirdiyse isi YAPANIN dedigi gecerlidir.
//  - Misafirin TELEFONU ve E-POSTASI hic gonderilmez; not, ek, ad ve adres icine yazilmissa gizlenir (gonderirken de alirken de).
// Nasil: dakikada bir (isler-zamanli.php) tek POST ile kopru.php'ye kendi durumumuz gider, cevabinda karsinin durumu gelir; tek tarafta Cron olmasi yeter. Karsi site kapaliysa sonraki dakikada yeniden denenir.
// Guvenlik: her ileti ortak anahtarla imzali (HMAC-SHA256), zaman damgali, eskisi kabul edilmez. Anahtar tek kullanimlik, 60 dakikalik bir kodla panelden kurulur; aav-veri/kopru-ayar.json icinde durur, EKRANA YAZILMAZ.
// Kayittaki alan: kopru = [id, yon: giden | gelen, b: son anlasilan durum, v: karsidan son gelen alanlar, kref: karsinin rezervasyon no'su, iki, ib, pk, bo, uy, dk, rd, ev, sofor, plaka, ret, geri, eid]. Kopru kurulmadikca hicbir sey DEGISMEZ.
const KPR_GUN = 35;      // bu kadar gun geriye kadar durum esitlenir
const KPR_KOD_SURE = 3600;
const KPR_AD = array('tarih' => 'tarih', 'saat' => 'saat', 'ucus_no' => 'uçuş', 'nereden' => 'alınış', 'nereye' => 'varış', 'odeme' => 'ödeme', 'tahsil' => 'tahsil edilecek'); // degisince haber verilen alanlar
const KPR_ALAN = array('ayak', 'ayak_toplam', 'tarih', 'saat', 'ucus_saat', 'ucus_no', 'nereden', 'nereye', 'yon', 'kisi', 'arac_turu', 'karsilama', 'karsilama_tip', 'kaptan', 'misafir', 'yolcular', 'ek', 'dil', 'not', 'odeme', 'tahsil', 'tahsil_pb');

// ------------------------------------------------------------ dosyalar
function kpr_yol($ne) { $d = av_kok(); return $d === '' ? '' : $d . '/kopru-' . $ne . '.json'; }
function kpr_oku($ne) { $y = kpr_yol($ne); $a = $y !== '' && is_file($y) ? av_oku($y) : null; return is_array($a) ? $a : array(); }
function kpr_yaz($ne, $a) { $y = kpr_yol($ne); if ($y === '') return false; $ok = av_yaz($y, $a); @chmod($y, 0600); if (!$a) @unlink($y . '.bak'); elseif (is_file($y . '.bak')) @chmod($y . '.bak', 0600); return (bool)$ok; } // kapatinca eski anahtarin kopyasi da kalmaz
function kpr_kilit() { $y = kpr_yol('durum'); $h = $y !== '' ? @fopen($y . '.kilit', 'c') : false; if (!$h) return null; for ($i = 0; $i < 60; $i++) { if (@flock($h, LOCK_EX | LOCK_NB)) return $h; usleep(100000); } fclose($h); return null; }
function kpr_kilitAc($h) { if ($h) { @flock($h, LOCK_UN); @fclose($h); } }
function kpr_bagli() { $a = kpr_oku('ayar'); return is_string($a['anahtar'] ?? null) && strlen($a['anahtar']) === 64 && is_string($a['adres'] ?? null) && $a['adres'] !== ''; }
function kpr_deneme() { return PHP_SAPI !== 'fpm-fcgi' && (string)getenv('AAV_TEST_VERI') !== '' && getenv('AAV_KOPRU_HTTP') === '1'; } // yalniz deneme ortaminda http
function kpr_adres($s) { // "https://www.ornek.com/yonetim.php" -> "www.ornek.com"; gecersizse ''
  $s = strtolower(trim((string)$s)); $s = preg_replace('~^https?://~', '', $s); $s = preg_replace('~[/?#].*$~', '', $s);
  if (kpr_deneme() && preg_match('/^127\.0\.0\.1:\d{2,5}$/', $s)) return $s;
  return strlen($s) <= 190 && preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{1,61}$/', $s) ? $s : '';
}
function kpr_kayit($t, $fn) { // kilit altinda oku-degistir-yaz; $fn($r) degisen kaydi ya da null (dokunma) dondurur
  $y = av_tokenOk($t) ? av_trYol($t) : ''; if ($y === '' || !is_file($y)) return null; $h = @fopen($y . '.lock', 'c'); if ($h) @flock($h, LOCK_EX);
  $r = av_transfer($t); $n = is_array($r) ? $fn($r) : null; if (is_array($n) && $n !== $r) { $n['guncelleme'] = date('c'); if (!av_kaydet($n)) $n = null; } elseif (is_array($n)) $n = $r;
  if ($h) { @flock($h, LOCK_UN); @fclose($h); } return $n;
}

// ------------------------------------------------------------ bir kaydin ozeti
function kpr_gizle($s, $n = 160) { // telefon, e-posta ve @kullanici gizlenir; tarih, saat, fiyat, oda ve ucus no okunur kalir. Kuskuda GIZLENIR
  $s = preg_replace('/[\x00-\x09\x0B-\x1F\x7F]/u', ' ', str_replace("\r\n", "\n", (string)$s)); $s = (string)preg_replace('/\p{Cf}+/u', '', (string)$s); // gorunmez karakterler
  $s = (string)preg_replace_callback('/[\x{0660}-\x{0669}\x{06F0}-\x{06F9}\x{FF10}-\x{FF19}]/u', function ($m) { return (string)(ord(substr($m[0], -1)) % 16); }, $s); // Arap ve tam genislikte rakamlar
  $s = (string)preg_replace('/\S*\s{0,3}(?:@|＠|[(\[]\s?at\s?[)\]])\s{0,3}\S+/iu', '[gizli]', $s);
  $s = (string)preg_replace('/\S*[a-f0-9]{20,}\S*/i', '[gizli]', $s); // surucu / musteri linki
  $s = preg_replace_callback(array('/\+?\(?\d(?:(?:[\s().\-\/_*\x{2010}-\x{2015}\x{2212}]{0,5}|[,:;])\d){7,}/u', '/(?<!\d)(?:\+|0)\d(?:[^\p{L}\p{N}]{0,4}\d){8,}/u'), function ($m) {
    $k = preg_match('/^\(?(?:\+|0\d\d)/', $m[0]) ? $m[0] : preg_replace(array('~(?<![\d.\-/])(?:0?[1-9]|[12]\d|3[01])([.\-/])(?:0?[1-9]|1[0-2])\1(?:20)?\d{2}(?![.\-/]?\d)|(?<!\d)20\d{2}-\d{2}-\d{2}(?!\d)~', '~(?<![\d:])(?:[01]?\d|2[0-3]):[0-5]\d(?![\d:])~'), ' ', $m[0]); // tarih ve saat telefon degildir
    if (!preg_match('/^\(?(?:\+|0)/', $k)) $k = preg_replace('/(?<!\d)07\d{3}(?!\d)/', ' ', $k); // posta kodu (Antalya 07xxx)
    $q = strlen(preg_replace('/\D/', '', $k)); return $q >= 9 || ($q === 8 && preg_match('/^\(?(?:\+|00)|\d{8}/', $k)) ? '[gizli]' : $m[0];
  }, $s);
  return av_kes((string)$s, $n);
}
function kpr_yonu($r) { $y = is_array($r['kopru'] ?? null) ? ($r['kopru']['yon'] ?? '') : ''; return $y === 'giden' || $y === 'gelen' ? $y : ''; }
function kpr_kid($r) { $i = is_array($r['kopru'] ?? null) ? ($r['kopru']['id'] ?? '') : ''; return kpr_idOk($i) ? $i : ''; }
function kpr_idOk($i) { return is_string($i) && preg_match('/^[a-f0-9]{24}$/D', $i) === 1; }
function kpr_giderMi($r) { // bu isi ortak mi yapacak (ve karsidan gelmis bir is degil mi)
  if (!is_array($r) || kpr_yonu($r) === 'gelen' || atk_havuz($r)) return false; if (atk_ver($r)) return true;
  $k = atk_kimler($r); return !$k[1] && ($k[0] || ($k[2] && kpr_yonu($r) === 'giden')); // "Takas degil" denmis ama isi hala o yapiyor
}
function kpr_imza1($r) { return av_adN($r['surucu_ad'] ?? '') . '|' . av_adN($r['tedarikci'] ?? '') . '|' . ($r['acente_yon'] ?? ''); } // kime verildigi: ayar degisince is geri cekilmis sayilmasin
function kpr_bitti($r) { return in_array($r['durum'] ?? '', array('alindi', 'tamam'), true) || ($r['surucu_odeme'] ?? '') === 'alindi'; }
function kpr_nrm($a, $v) { // alan karsilastirma: panelin kendi yazim farklari degisiklik sayilmaz
  if (is_array($v)) return json_encode(array_values($v)); $v = trim((string)preg_replace('/\s+/u', ' ', (string)$v)); if ($a === 'tahsil') return $v === '' ? '' : (string)(float)str_replace(',', '.', $v);
  return $v === '' && $a === 'odeme' ? 'arac' : ($v === '' && $a === 'karsilama_tip' ? 'var' : $v);
}
function kpr_eskiMi($r, $a) { $L = $r['kopru']['ev'][$a] ?? null; return is_array($L) && in_array(kpr_nrm($a, $r[$a] ?? ''), array_map(function ($x) use ($a) { return kpr_nrm($a, $x); }, $L), true); } // gelen iste alan, verenin ESKI degerine donmus: degisiklikten once acilmis form kaydedilmis
function kpr_ayri($r) { // gelen iste bizim bilerek degistirdigimiz alanlar: ad => bizdeki deger
  $v = is_array($r['kopru']['v'] ?? null) ? $r['kopru']['v'] : array(); $o = array(); if (in_array($r['durum'] ?? '', array('tamam', 'iptal'), true)) return $o;
  foreach (array_keys(KPR_AD) as $a) if (isset($v[$a]) && ($a !== 'tahsil' || (($v['odeme'] ?? '') === 'arac' && ($r['odeme'] ?? 'arac') === 'arac')) && kpr_nrm($a, $r[$a] ?? '') !== kpr_nrm($a, $v[$a]) && !kpr_eskiMi($r, $a)) $o[$a] = kpr_gizle($r[$a] ?? '', 160); return $o;
}
function kpr_deger($a, $v) { $v = (string)$v; return $a === 'tarih' ? av_tarih($v) : ($a === 'odeme' ? (array('odendi' => 'ödendi (işi verende)', 'ilk' => 'ilk yönde')[$v] ?? 'araçta ödenecek') : ($v === '' ? '-' : $v)); }
function kpr_is($r) { // giden isin alanlari (karsi panelde yeni transfer olur)
  $es = atk_esYon($r); $beraber = $es && kpr_giderMi($es) && ($es['durum'] ?? '') !== 'iptal'; $m = mh_odemeDurum($r); $o = array('ref' => (string)($r['ref'] ?? ''));
  foreach (KPR_ALAN as $a) $o[$a] = $r[$a] ?? '';
  $o['ayak'] = $beraber ? (int)($r['ayak'] ?? 1) : 1; $o['ayak_toplam'] = $beraber ? 2 : 1;
  foreach (array('misafir' => 80, 'nereden' => 160, 'nereye' => 160, 'not' => 600, 'ucus_no' => 20) as $a => $n) $o[$a] = kpr_gizle($o[$a], $n);
  foreach (array('yolcular', 'ek') as $a) $o[$a] = array_values(array_map(function ($s) { return kpr_gizle(is_string($s) ? $s : '', 80); }, array_slice(is_array($o[$a]) ? $o[$a] : array(), 0, 30)));
  if ($m === 'ilk') $o['odeme'] = $beraber ? 'ilk' : 'odendi'; elseif (in_array($m, array('eft', 'kart', 'once', 'acenta'), true)) $o['odeme'] = 'odendi'; else $o['odeme'] = 'arac'; // odendi: para isi verende
  if ($o['odeme'] === 'arac') { $g = $beraber ? array() : av_tahsilGoster($r); $o['tahsil'] = (string)($g['tutar'] ?? ($r['tahsil'] ?? '')); $o['tahsil_pb'] = (string)($g['pb'] ?? ($r['tahsil_pb'] ?? '')); } // oteki yonu biz yaptik ve odenmediyse ikisinin toplami
  $o['iki'] = $es && !$beraber && atk_toplu($es) && atk_para($es) === 'ortak' ? 1 : 0; $o['ib'] = $o['iki'] ? atk_bolge($es) : ''; $p = $m === 'ilk' || $m === 'yok' ? atk_otoPara($r) : ''; $o['pk'] = $p === '' || $p === '?' ? $p : ($p === 'ortak' ? 'yapan' : 'sahip'); $q = $r; unset($q['takas_bolge']); $o['bo'] = atk_bolge($q); $o['iptal'] = ($r['durum'] ?? '') === 'iptal' ? 1 : 0; // bo: bolgeyi isi veren belirler (iki panelde ayni sayilsin); iki, ib: bu isi yapan, bizim yaptigimiz oteki yonun parasini da aldi ve o yonun bolgesi; pk: karar oteki yone bagliysa (ilk / yok) para kimde; oteki yonu yalniz isi veren bilir
  return $o;
}
function kpr_hal($r) { // iki tarafin esitledigi durum. d: '' | alindi | tamam | noshow | iptal, p: '' | alindi | yok | o (para zaten isi verende), y: '' | yok, b: bolge, e: '' | yapan | sahip | iki (para kimde, elle)
  $ben = kpr_yonu($r) === 'gelen'; $d = (string)($r['durum'] ?? ''); $m = mh_odemeDurum($r); // ben = isi biz yapiyoruz
  $h = array('d' => ($r['odeme_durum'] ?? '') === 'noshow' ? 'noshow' : (in_array($d, array('alindi', 'tamam', 'iptal'), true) ? $d : ''));
  if ($m === 'alindi' || ($ben && ($m === 'eft' || $m === 'kart'))) $h['p'] = 'alindi'; elseif ($m === 'yok' || $m === 'hic') $h['p'] = 'yok'; else $h['p'] = $m === '' || $m === 'noshow' ? '' : 'o';
  $h['y'] = atk_elle($r, 'yon') === 'yok' ? 'yok' : ''; $h['b'] = atk_elle($r, 'bolge'); $e = atk_elle($r, 'para');
  if ($e === '' && $ben && ($m === 'eft' || $m === 'kart') && !in_array((string)($r['odeme'] ?? 'arac'), array('arac', ''), true)) $h['e'] = 'yapan'; // veren "para bende" demisti ama isi yapan EFT / kart ile aldigini isaretledi
  elseif ($e === '' && $ben && atk_yon($r) === 'al' && (($vo = is_array($r['kopru']['v'] ?? null) ? ($r['kopru']['v']['odeme'] ?? '') : '') === 'odendi' ? $h['p'] === 'alindi' || $h['p'] === 'yok' : ($vo === 'arac' ? $h['p'] === 'o' : $vo === 'ilk' && ($h['p'] === 'alindi' || $m === 'once' || $m === 'acenta')))) { $q = atk_para($r); $h['e'] = $q === 'biz' ? 'yapan' : ($q === 'ortak' ? 'sahip' : ''); } // odemeyi veren baska, biz baska yazdik ("onceden odendi", "acentada"): isi yapanin dedigi gecer, karar acikca gonderilir
  else $h['e'] = $e === '' ? '' : (!empty($r['takas_iki']) ? 'iki' : (($e === 'biz') === $ben ? 'yapan' : 'sahip'));
  return $h;
}
function kpr_elle(&$r, $ne, $v) { // aav-takas.php'deki elle secimle ayni alanlar ('' = secimi kaldir)
  if ($v === '') { unset($r['takas_' . $ne], $r['takas_iz'][$ne]); if (empty($r['takas_iz'])) unset($r['takas_iz']); return; }
  $r['takas_' . $ne] = $v; if (!is_array($r['takas_iz'] ?? null)) $r['takas_iz'] = array(); $r['takas_iz'][$ne] = atk_iz($r, $ne);
}
function kpr_uygula(&$r, $k, $v) { // karsidan gelen bir durumu kayda isler; donus: islendi mi
  $ben = kpr_yonu($r) === 'gelen'; $z = date('c');
  if ($k === 'd') {
    if ($v === 'iptal') { if (!$ben) return false; $r['durum'] = 'iptal'; return true; } // isi yapan iptal ederse bizim is iptal olmaz: uyari cikar
    if (!$ben && ($r['durum'] ?? '') === 'iptal' && $v === '') return false; // bizim iptalimiz, karsida eski form kaydedildi diye kalkmaz
    if (($r['odeme_durum'] ?? '') === 'noshow' && $v !== 'noshow') { $r['odeme_durum'] = 'bekliyor'; unset($r['noshow_zaman']); if (is_array($r['partner'] ?? null)) unset($r['partner']['noshow']); }
    if ($v === '') { $r['durum'] = trim((string)($r['surucu_ad'] ?? '')) !== '' ? 'atandi' : 'bekliyor'; return true; }
    if (empty($r['alindi_zaman']) && $v !== 'noshow') $r['alindi_zaman'] = $z;
    if ($v === 'alindi') { $r['durum'] = 'alindi'; return true; }
    $r['durum'] = 'tamam'; $r['tamam_zaman'] = $z;
    if ($v === 'noshow') { $r['odeme_durum'] = 'noshow'; $r['noshow_zaman'] = $z; $r['surucu_odeme'] = ''; if (!empty($r['partner']['acenta'])) $r['partner']['noshow'] = true; }
    elseif (function_exists('av_kurSabit')) $r = av_kurSabit($r);
    return true;
  }
  if ($k === 'p') {
    if ($v === 'o' || !in_array((string)($r['odeme'] ?? 'arac'), array('arac', ''), true) || !empty($r['ofis_odeme']) || ($r['odeme_durum'] ?? '') === 'noshow') return false; // para zaten bizim hesapta
    $r['surucu_odeme'] = $v; if ($v !== '') $r['surucu_odeme_zaman'] = $z; if ($v === 'alindi') $r['odeme_durum'] = 'tamam'; elseif (($r['odeme_durum'] ?? '') === 'tamam') $r['odeme_durum'] = 'bekliyor'; return true;
  }
  if ($k === 'y') { kpr_elle($r, 'yon', $v); return true; }
  if ($k === 'b') { kpr_elle($r, 'bolge', $v); return true; }
  unset($r['takas_iki']); kpr_elle($r, 'para', $v === '' ? '' : (($v === 'sahip') === $ben ? 'ortak' : 'biz')); if ($v === 'iki') $r['takas_iki'] = 1; return true;
}
function kpr_birles(&$r, $R, $B) { // uc yonlu birlestirme. R: karsinin durumu, B: karsinin BIZDE son gordugu durum (bizim karsida son gordugumuz kopru.b'de durur). Bizim halimizi gorup degistirdiyse onunki, gormediyse bizimki; ikisi de degistirdiyse isi YAPANINKI gecerli
  $ben = kpr_yonu($r) === 'gelen';
  foreach (array('d', 'p', 'y', 'b', 'e') as $k) { // sirayla: elle secimin izi odeme durumuna bagli
    $L = kpr_hal($r)[$k]; $v = $R[$k]; $b = is_array($B) ? ($B[$k] ?? null) : null;
    if (($r['kopru']['dk'][$k] ?? $L) !== $L) unset($r['kopru']['dk'][$k]); // karsinin dedigini sonradan biz degistirdik: artik bizim sozumuz
    if ($ben && $v !== $L && $b === $L && ($r['kopru']['dk'][$k] ?? null) !== $L && (($k === 'd' && ($L === 'tamam' || $L === 'noshow' || ($L === 'alindi' && ($v === '' || $v === 'iptal')))) || ($k === 'p' && $L !== '' && $v !== 'o'))) { // BIZIM yaptigimiz ve bildirdigimiz is / odeme karsidan geri alinamaz (eski acik form, gec iptal); kendi dedigini geri alabilir
      if ($k === 'd' && ($r['kopru']['rd'] ?? null) !== $v) $r['kopru']['red'] = $r['kopru']['rd'] = $v; $r['kopru']['b'][$k] = $v; continue; } // red: haber verilecek, rd: verildi
    if ($k === 'd' && $v === $L) unset($r['kopru']['rd']);
    $onun = $ben && (($b !== $v && ($r['kopru']['dk'][$k] ?? null) === $L) || ($k === 'd' && $v === 'iptal' && $L === '')); // bizdeki deger zaten onun eski sozuydu ya da baslamamis isi iptal etti
    if ($v !== $L && ($b === $L || $onun || ($b !== $v && !$ben)) && !kpr_uygula($r, $k, $v) && !$ben) continue; // uygulanamayan: isi biz yapiyorsak "gordum" deriz, bizimki gecerli kalir; karsi yapiyorsa onunki onda kalir (uyari cikar)
    if ($v !== $L && kpr_hal($r)[$k] === $v && ($k === 'd' || $k === 'p')) $r['kopru']['dk'][$k] = $v; // bu degeri karsi soyledi
    $r['kopru']['b'][$k] = $v;
  }
}

// ------------------------------------------------------------ giden ileti
function kpr_mesaj(&$K) { // kilit altinda. K: kopru-durum (giden, sil, alinan, uyari ...)
  $A = kpr_oku('ayar'); $eski = is_array($A['eski'] ?? null) ? $A['eski'] : array(); $sinir = date('Y-m-d', time() - KPR_GUN * 86400);
  foreach (array('giden', 'sil', 'alinan', 'cift') as $x) if (!is_array($K[$x] ?? null)) $K[$x] = array();
  $T = av_tumu(); atk_esYon(array(), true); $is = array(); $du = array(); $var = array(); $hal = array(); $ed = false; $ye = false; $cift = array();
  foreach ($T as $r) { // once kimlik: gidis-donus birlikte gidiyorsa ikisi de ayni iletide olsun
    $t = (string)($r['token'] ?? ''); if (!av_tokenOk($t)) continue;
    $es = kpr_no($r); if (isset($eski[$es]) && !kpr_giderMi($r)) { unset($eski[$es]); $ed = true; } // kopruden once atanmisti, atama kalkti: yeniden atanirsa gider
    if (kpr_kid($r) !== '' || isset($eski[$es]) || !kpr_giderMi($r) || (string)($r['tarih'] ?? '') < $sinir || ($r['durum'] ?? '') === 'iptal') continue; // sonradan girilen bitmis is de gider: sayisi iki tarafta ayni olsun
    if (kpr_kayit($t, function ($x) { if (kpr_kid($x) !== '' || !kpr_giderMi($x)) return null; $e = $x['kopru']['eid'] ?? ''; $x['kopru'] = array('id' => kpr_idOk($e) ? $e : bin2hex(random_bytes(12)), 'yon' => 'giden'); return $x; })) $ye = true;
  }
  if ($ye) { $T = av_tumu(); atk_esYon(array(), true); }
  foreach ($T as $r) {
    $i = kpr_kid($r); if ($i === '') continue; $y = kpr_yonu($r); $ta = (string)($r['tarih'] ?? ''); $t = (string)($r['token'] ?? '');
    if (isset($var[$i])) { $cift[$t] = 1; if (isset($K['cift'][$t])) kpr_kayit($t, function ($x) { unset($x['kopru']); return $x; }); continue; } // kayit kopyalanmis: iki dakika ust uste gorulurse kopya kopruden cikar (surucu linki yenilenirken bir an iki dosya olabilir)
    $var[$i] = 1;
    if ($y === 'gelen') { if ($ta >= $sinir) { $h = kpr_hal($r); if ($h['d'] === '' && !empty($K['hal'][$i])) $K['haber'][] = array('z' => time(), 'b' => '⚠ Biten iş yeniden açıldı', 'm' => kpr_kisa($r) . '. Bilerek yapmadıysanız yeniden "Tamamlandı" yapın.'); if ($h['d'] === 'tamam' || $h['d'] === 'noshow') $hal[$i] = 1; $du[$i] = array('f' => kpr_ayri($r), 'h' => $h, 'b' => $r['kopru']['b'] ?? null, 's' => kpr_gizle($r['surucu_ad'] ?? '', 60), 'pl' => kpr_gizle($r['plaka'] ?? '', 16)); if (!empty($r['kopru']['geri'])) unset($du[$i]); } continue; }
    if (!kpr_giderMi($r)) {
      if (isset($K['giden'][$i]) && ($K['giden'][$i]['kim'] ?? '') === kpr_imza1($r)) continue; // kime verildigi ayni: takas ayari degismis, is geri cekilmedi
      $K['sil'][$i] = time(); unset($K['giden'][$i]); kpr_kayit((string)$r['token'], function ($x) use ($i) { if (kpr_kid($x) !== $i) return null; $x['kopru'] = array('eid' => $i); return $x; }); continue; // eid: yeniden atanirsa karsida AYNI is surer
    }
    if ($ta < $sinir) { unset($K['giden'][$i]); continue; }
    unset($K['sil'][$i]); $K['giden'][$i] = array('t' => (string)$r['token'], 'kim' => kpr_imza1($r)); $is[$i] = array('v' => kpr_is($r), 'h' => kpr_hal($r), 'b' => $r['kopru']['b'] ?? null);
  }
  $oku = $T || is_array(@scandir(av_alt('transfer'))); // klasor okunamiyorsa "silindi" denmez
  if ($oku) foreach ($K['giden'] as $i => $g) if (!isset($var[$i])) { // kayit yok: silinmis mi, yoksa o an okunamadi mi?
    $y = av_trYol((string)($g['t'] ?? '')); clearstatcache(); if ($y !== '' && is_file($y)) continue; $K['sil'][$i] = time(); unset($K['giden'][$i]);
  }
  foreach ($K['alinan'] as $i => $t) if (!isset($var[$i])) { $y = av_trYol((string)$t); clearstatcache(); if ($oku && ($y === '' || !is_file($y))) $du[$i] = array('ret' => 1); } // gelen isi biz sildik
  $K['sil'] = array_filter($K['sil'], function ($z) { return (int)$z > time() - 45 * 86400; }); $K['cift'] = $cift; $K['hal'] = $hal; if (count($K['alinan']) > 3000) $K['alinan'] = array_slice($K['alinan'], -2000, null, true);
  if ($ed) { $A = kpr_oku('ayar'); if (isset($A['anahtar'])) { $A['eski'] = $eski; kpr_yaz('ayar', $A); } }
  return array('s' => 1, 'z' => (int)round(microtime(true) * 1000), 'is' => $is, 'sil' => array_keys($K['sil']), 'du' => $du, 'say' => kpr_sayim($T));
}
function kpr_sayim($T = null) { // karsilastirma icin: yalniz sayilar
  $Y = atk_esitle($T); atk_esYon(array(), true); return array('bas' => atk_ayar()['bas'], 'o' => atk_ozet($Y), 'z' => atk_ozet($Y, true));
}

// ------------------------------------------------------------ gelen ileti
function kpr_dogrula($M) { // tur ve sinir kontrolu; gecersiz parca atlanir. Donus: temiz ileti ya da null
  if (!is_array($M) || ($M['s'] ?? 0) !== 1 || !is_int($M['z'] ?? null)) return null; $O = array('z' => $M['z'], 'is' => array(), 'sil' => array(), 'du' => array(), 'say' => null); $l = function ($v) { return is_array($v) ? $v : array(); };
  $H = function ($h) { if (!is_array($h)) return null; $i = array('d' => array('', 'alindi', 'tamam', 'noshow', 'iptal'), 'p' => array('', 'alindi', 'yok', 'o'), 'y' => array('', 'yok'), 'e' => array('', 'yapan', 'sahip', 'iki'), 'b' => array_merge(array(''), array_keys(ATK_BOLGE))); $o = array(); foreach ($i as $k => $s) { if (!in_array($h[$k] ?? null, $s, true)) return null; $o[$k] = $h[$k]; } return $o; };
  $B = function ($b) { $o = array(); foreach (array('d', 'p', 'y', 'b', 'e') as $k) if (is_array($b) && is_string($b[$k] ?? null)) $o[$k] = $b[$k]; return $o ?: null; };
  $F = function ($f) { $o = array(); foreach (KPR_AD as $a => $ad) if (is_array($f) && is_string($f[$a] ?? null)) $o[$a] = kpr_gizle(str_replace("\n", ' ', $f[$a]), 160); return $o; };
  foreach (array_slice($l($M['is'] ?? null), 0, 500, true) as $i => $x) if (kpr_idOk($i) && is_array($x) && ($h = $H($x['h'] ?? null)) && ($v = kpr_alanlar($x['v'] ?? null))) $O['is'][$i] = array('v' => $v, 'h' => $h, 'b' => $B($x['b'] ?? null));
  foreach (array_slice($l($M['sil'] ?? null), 0, 2000) as $i) if (kpr_idOk($i)) $O['sil'][] = $i;
  foreach (array_slice($l($M['du'] ?? null), 0, 500, true) as $i => $x) if (kpr_idOk($i) && is_array($x)) { if (!empty($x['ret'])) $O['du'][$i] = array('ret' => 1); elseif ($h = $H($x['h'] ?? null)) $O['du'][$i] = array('f' => $F($x['f'] ?? null), 'h' => $h, 'b' => $B($x['b'] ?? null), 's' => kpr_gizle(is_string($x['s'] ?? null) ? $x['s'] : '', 60), 'pl' => kpr_gizle(is_string($x['pl'] ?? null) ? $x['pl'] : '', 16)); }
  if (is_array($M['say'] ?? null)) { $s = array('bas' => preg_match('/^\d{4}-\d{2}-\d{2}$/D', (string)($M['say']['bas'] ?? '')) ? $M['say']['bas'] : '', 'o' => array(), 'z' => array()); foreach (array('o', 'z') as $t) foreach ($l($M['say'][$t] ?? null) as $b => $v) if (isset(ATK_BOLGE[$b]) && is_array($v)) $s[$t][$b] = array('ver' => (int)($v['ver'] ?? 0), 'al' => (int)($v['al'] ?? 0)); $O['say'] = $s; }
  return $O;
}
function kpr_alanlar($v) {
  if (!is_array($v)) return null; $o = array(); $m = function ($k, $n) use ($v) { $s = is_string($v[$k] ?? null) || is_int($v[$k] ?? null) ? (string)$v[$k] : ''; return kpr_gizle($k === 'not' ? $s : str_replace(array("\r", "\n"), ' ', $s), $n); };
  $sa = function ($s) { if (is_string($s) && preg_match('/^\d:\d\d$/D', $s)) $s = '0' . $s; return is_string($s) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $s) ? $s : ''; }; $t = (string)(is_string($v['tarih'] ?? null) ? $v['tarih'] : ''); if (!preg_match('/^(20\d{2})-(\d{2})-(\d{2})$/D', $t, $x) || !checkdate((int)$x[2], (int)$x[3], (int)$x[1])) return null;
  $o['ref'] = substr(preg_replace('/[^A-Za-z0-9\-]/', '', is_string($v['ref'] ?? null) ? $v['ref'] : ''), 0, 24); $o['ayak'] = ($v['ayak'] ?? 1) === 2 ? 2 : 1; $o['ayak_toplam'] = ($v['ayak_toplam'] ?? 1) === 2 ? 2 : 1;
  $o['tarih'] = $t; $o['saat'] = $sa($v['saat'] ?? ''); $o['ucus_saat'] = $sa($v['ucus_saat'] ?? ''); $o['ucus_no'] = $m('ucus_no', 20); $o['nereden'] = $m('nereden', 160); $o['nereye'] = $m('nereye', 160); if ($o['nereden'] === '' && $o['nereye'] === '') return null;
  $o['yon'] = in_array($v['yon'] ?? '', array('gelis', 'gidis', 'tur', 'ara'), true) ? $v['yon'] : 'gelis'; $o['kisi'] = max(1, min(30, (int)($v['kisi'] ?? 1))); $o['arac_turu'] = is_string($v['arac_turu'] ?? null) && isset(AV_ARAC[$v['arac_turu']]) ? $v['arac_turu'] : 'vito';
  $o['karsilama'] = !empty($v['karsilama']); $o['kaptan'] = !empty($v['kaptan']); $o['karsilama_tip'] = in_array($v['karsilama_tip'] ?? '', array('var', 'sizde', 'kaptan'), true) ? $v['karsilama_tip'] : ''; $o['misafir'] = $m('misafir', 80); if ($o['misafir'] === '') $o['misafir'] = 'Misafir';
  foreach (array('yolcular', 'ek') as $a) { $o[$a] = array(); foreach (array_slice(is_array($v[$a] ?? null) ? $v[$a] : array(), 0, 30) as $s) if (is_string($s) && ($s = kpr_gizle($s, 80)) !== '') $o[$a][] = $s; }
  $o['dil'] = is_string($v['dil'] ?? null) && preg_match('/^[a-z]{2}$/D', $v['dil']) ? $v['dil'] : 'tr'; $o['not'] = $m('not', 600); $o['odeme'] = in_array($v['odeme'] ?? '', array('arac', 'odendi', 'ilk'), true) ? $v['odeme'] : 'arac';
  if (is_int($v['tahsil'] ?? null) || is_float($v['tahsil'] ?? null)) $v['tahsil'] = (string)$v['tahsil'];
  $o['tahsil'] = is_string($v['tahsil'] ?? null) && preg_match('/^\d{1,7}([.,]\d{1,2})?$/D', $v['tahsil']) ? $v['tahsil'] : ''; $o['tahsil_pb'] = is_string($v['tahsil_pb'] ?? null) && isset(AV_PB[$v['tahsil_pb']]) ? $v['tahsil_pb'] : AV_PB_VARSAYILAN;
  $o['iki'] = !empty($v['iki']) ? 1 : 0; $o['ib'] = is_string($v['ib'] ?? null) && isset(ATK_BOLGE[$v['ib']]) ? $v['ib'] : ''; $o['pk'] = in_array($v['pk'] ?? '', array('?', 'yapan', 'sahip'), true) ? $v['pk'] : ''; $o['bo'] = is_string($v['bo'] ?? null) && isset(ATK_BOLGE[$v['bo']]) ? $v['bo'] : ''; $o['iptal'] = !empty($v['iptal']) ? 1 : 0; return $o;
}
function kpr_veren($r) { // isi bize veren acenta = ortak (iki panelin kayit bicimi farkli)
  $i = (string)(atk_ayar()['acenta']['id'] ?? ''); $L = function_exists('acr_liste') ? acr_liste() : array(); $ad = (string)($L[$i]['ad'] ?? (atk_ayar()['acenta']['adlar'][0] ?? '')); if ($ad === '') return null;
  if (function_exists('atk_veren')) { $r['tedarikci'] = $ad; $r['acente_yon'] = 'aldik'; $r['tedarikci_tel'] = (string)($L[$i]['tel'] ?? ''); return $r; }
  return function_exists('acr_verenYaz') ? acr_verenYaz($r, $ad, null) : null;
}
function kpr_yeniIs($i, $x, $T) { // karsidan gelen is bizde yeni transfer olur
  $v = $x['v']; $ref = ''; foreach ($T as $q) if (kpr_yonu($q) === 'gelen' && $v['ref'] !== '' && ($q['kopru']['kref'] ?? '') === $v['ref']) $ref = (string)($q['ref'] ?? ''); // oteki yonu de bizdeyse ayni rezervasyon no
  if ($ref === '') { $ku = array(); foreach ($T as $q) $ku[(string)($q['ref'] ?? '')] = 1; for ($n = 0; $n < 30; $n++) { $ref = av_yeniRef(); if (!isset($ku[$ref])) break; } }
  $r = array('token' => av_yeniToken(), 'ref' => $ref); foreach (KPR_ALAN as $a) $r[$a] = $v[$a]; if ($r['karsilama_tip'] === '') unset($r['karsilama_tip']);
  $r += array('tel' => '', 'eposta' => '', 'surucu_id' => '', 'surucu_ad' => '', 'surucu_tel' => '', 'plaka' => '', 'arac_tipi' => AV_ARAC[$r['arac_turu']] ?? '', 'tedarikci' => '', 'tedarikci_tel' => '', 'hakedis' => '', 'hakedis_pb' => AV_PB_VARSAYILAN, 'odeme_durum' => 'bekliyor', 'surucu_odeme' => '',
    'durum' => 'bekliyor', 'kaynak' => 'kopru', 'olusturma' => date('c'), 'guncelleme' => date('c'), 'bolge' => '', 'otel' => '', 'rez_toplam' => null, 'okundu' => false);
  $r['kopru'] = array('id' => $i, 'yon' => 'gelen', 'kref' => $v['ref'], 'v' => $v, 'iki' => $v['iki'], 'ib' => $v['ib'], 'pk' => $v['pk'], 'bo' => $v['bo'], 'b' => array('d' => '', 'p' => '', 'y' => '', 'b' => '', 'e' => '')); $r = kpr_veren($r); if (!$r || !atk_acentasi(function_exists('atk_veren') ? atk_veren($r) : ($r['veren_ad'] ?? ''))) return null;
  kpr_birles($r, $x['h'], kpr_hal($r)); return av_kaydet($r) ? $r : null;
}
function kpr_sil($t) { @unlink(av_trYol($t)); @unlink(av_trYol($t) . '.bak'); @unlink(av_kok() . '/gorulme/' . $t . '.json'); } // panelde "Sil" ile ayni
function kpr_kisa($r) { return $r['ref'] . ', ' . av_tarih($r['tarih']) . ' ' . ($r['saat'] ?? '') . ' ' . $r['nereden'] . ' → ' . $r['nereye']; }
function kpr_haberVer($r) { $s = trim((string)($r['surucu_ad'] ?? '')); return $s !== '' ? '. Sürücünüze haber verin: ' . $s : ''; }
function kpr_degisti($e, &$r, $v, &$K) { // gelen iste karsinin yaptigi degisiklik bildirilir; bizde saat baska yazilmissa bir kez uyarilir
  $h = function ($b, $m) use (&$K) { $K['haber'][] = array('z' => time(), 'b' => $b, 'm' => $m); }; if (isset($r['kopru']['red'])) { $h('⚠ Biten iş değiştirilmedi', $r['ref'] . ': ' . atk_ad() . ($r['kopru']['red'] === 'iptal' ? ' işi iptal etti' : ($r['kopru']['red'] === 'noshow' ? ' "misafir gelmedi" dedi' : ' işin durumunu değiştirdi')) . ', ama işi siz yaptınız; sizdeki kayıt geçerli kaldı.'); unset($r['kopru']['red']); }
  if (($e['durum'] ?? '') === 'tamam' && !in_array($r['durum'] ?? '', array('tamam', 'iptal'), true)) { $h('⚠ İş yeniden açıldı', kpr_kisa($r)); unset($K['hal'][kpr_kid($r)]); }
  if (mh_odemeDurum($e) === 'alindi' && mh_odemeDurum($r) !== 'alindi') $h('⚠ Ödeme bilgisi değişti', kpr_kisa($r) . ': ' . atk_ad() . ' değiştirdi, kontrol edin.'); if (atk_elle($e, 'yon') !== atk_elle($r, 'yon') || atk_elle($e, 'para') !== atk_elle($r, 'para')) $h('⚠ Takas seçimi değişti', kpr_kisa($r) . ': ' . atk_ad() . ' seçti, İş Takası sayfasından bakın.');
  $ip = ($r['durum'] ?? '') === 'iptal'; if ($ip && ($e['durum'] ?? '') !== 'iptal') { $h('⚠ İş iptal edildi', kpr_kisa($r) . kpr_haberVer($r)); return; } if ($ip || ($r['durum'] ?? '') === 'tamam') return;
  $d = array(); foreach (KPR_AD + array('kisi' => 'kişi') as $a => $ad) if (kpr_nrm($a, $e[$a] ?? '') !== kpr_nrm($a, $r[$a] ?? '')) $d[] = $ad . ': ' . kpr_deger($a, $r[$a] ?? '') . ($a === 'tahsil' ? ' ' . ($r['tahsil_pb'] ?? '') : ''); if (kpr_nrm('not', $e['not'] ?? '') !== kpr_nrm('not', $r['not'] ?? '')) $d[] = 'not değişti';
  if ($d) $h('⚠ İş değişti', $r['ref'] . ' ' . implode(', ', $d) . kpr_haberVer($r));
  kpr_uyar($r, kpr_ayri($r), $v, $K, 'sizde', 'işi verende');
}
function kpr_uyar(&$r, $F, $V, &$K, $bir, $iki) { // alan iki panelde farkli yazilmis: her farkli hal icin BIR kez haber. F: bir tarafin farkli alanlari, V: oteki tarafin kaydi
  $d = array(); foreach ($F as $a => $x) if (kpr_nrm($a, $x) !== kpr_nrm($a, $V[$a] ?? '')) $d[] = KPR_AD[$a] . ' ' . $bir . ' ' . kpr_deger($a, $x) . ', ' . $iki . ' ' . kpr_deger($a, $V[$a] ?? '');
  $z = implode('; ', $d); if ($z === '') { unset($r['kopru']['uy']); return; } $z = av_kes($z, 500); if (($r['kopru']['uy'] ?? '') === $z) return; $r['kopru']['uy'] = $z; $K['haber'][] = array('z' => time(), 'b' => '⚠ İki panelde farklı', 'm' => $r['ref'] . ': ' . $z . '.');
}
function kpr_isle($M, &$K) { // kilit altinda: karsinin iletisini uygular
  foreach (array('alinan', 'haber', 'giden') as $x) if (!is_array($K[$x] ?? null)) $K[$x] = array();
  $T = av_tumu(); atk_esYon(array(), true); $I = array(); $yeni = 0; $acik = 0; $gun = 0; $ileri = date('Y-m-d', time() + 550 * 86400); foreach ($T as $r) if (($i = kpr_kid($r)) !== '') { $I[$i] = $r; if (kpr_yonu($r) === 'gelen' && strpos((string)($r['olusturma'] ?? ''), date('Y-m-d')) === 0) $gun++; if (kpr_yonu($r) === 'gelen' && (string)($r['tarih'] ?? '') >= date('Y-m-d') && !in_array($r['durum'] ?? '', array('tamam', 'iptal'), true)) $acik++; } $sinir = date('Y-m-d', time() - (KPR_GUN + 2) * 86400); $sil = array_flip($M['sil']);
  foreach ($M['is'] as $i => $x) {
    if (isset($sil[$i])) continue; $v = $x['v'];
    if (!isset($I[$i])) {
      if (isset($K['alinan'][$i]) || $v['iptal'] || $v['tarih'] < $sinir || $v['tarih'] > $ileri || $yeni >= 50) continue;
      if ($acik >= 300 || $gun >= 400) { if (($K['dolu'] ?? '') !== date('Y-m-d')) { $K['dolu'] = date('Y-m-d'); $K['haber'][] = array('z' => time(), 'b' => '⚠ Yeni iş alınmadı', 'm' => atk_ad() . ' tarafından gelen iş sayısı sınırı aştı.'); } continue; } $yeni++; $acik++; $gun++; // biz sildik: yeniden acilmaz
      $r = kpr_yeniIs($i, $x, $T); if ($r) { $K['alinan'][$i] = $r['token']; $T[] = $r; $K['haber'][] = array('z' => time(), 'b' => 'Yeni iş geldi', 'm' => kpr_kisa($r), 'g' => 1); } continue; // g: bildirimi panelin kendi "yeni rezervasyon"u verir
    }
    $r = $I[$i]; if (kpr_yonu($r) !== 'gelen') continue;
    kpr_kayit((string)$r['token'], function ($r) use ($i, $x, $v, &$K) {
      if (kpr_kid($r) !== $i) return null; $once = $r; $e = is_array($r['kopru']['v'] ?? null) ? $r['kopru']['v'] : array(); $bit = ($r['durum'] ?? '') === 'tamam';
      foreach (KPR_ALAN as $a) { // yalniz karsinin DEGISTIRDIGI alan; bitmis iste tutar ve adres donar
        if ($bit && !in_array($a, array('odeme', 'ayak', 'ayak_toplam'), true)) continue; $ye = !array_key_exists($a, $e) || $v[$a] !== $e[$a];
        if ($ye && array_key_exists($a, $e)) $r['kopru']['ev'][$a] = array_slice(array_merge(is_array($r['kopru']['ev'][$a] ?? null) ? $r['kopru']['ev'][$a] : array(), array($e[$a])), -5); // ev: verenin eski degerleri
        if (!$ye && (kpr_nrm($a, $r[$a] ?? '') === kpr_nrm($a, $v[$a]) || !kpr_eskiMi($r, $a))) continue; // degisiklikten once acilmis form kaydedildiyse yeni deger geri konur
        if ($a === 'not' && $ye && trim((string)($r['not'] ?? '')) !== '' && is_string($e['not'] ?? null)) { $n = str_replace("\r\n", "\n", (string)$r['not']); if ($e['not'] === '') $r['not'] = av_kes(trim($v['not'] . "\n" . $n), 600); else $r['not'] = strpos($n, $e['not']) !== false ? av_kes(trim(str_replace($e['not'], $v['not'], $n)), 600) : $v['not']; } // nota bizim eklediklerimiz kalir
        elseif ($a === 'karsilama_tip' && $v[$a] === '') unset($r[$a]); else $r[$a] = $v[$a]; $e[$a] = $v[$a];
      }
      $e['ref'] = $v['ref']; $r['kopru']['v'] = $e; $r['kopru']['iki'] = $v['iki']; $r['kopru']['ib'] = $v['ib']; $r['kopru']['pk'] = $v['pk']; $r['kopru']['bo'] = $v['bo']; unset($r['kopru']['geri']); kpr_birles($r, $x['h'], $x['b']); kpr_degisti($once, $r, $v, $K); return $r;
    });
  }
  foreach ($M['sil'] as $i) {
    unset($K['alinan'][$i]); $r = $I[$i] ?? null; if (!$r || kpr_yonu($r) !== 'gelen' || !empty($r['kopru']['geri'])) continue; $r = av_transfer((string)$r['token']); if (!$r || kpr_kid($r) !== $i) continue;
    if (kpr_bitti($r) || ($r['odeme_durum'] ?? '') === 'noshow') { kpr_kayit((string)$r['token'], function ($x) { $x['kopru']['geri'] = date('c'); return $x; }); $K['haber'][] = array('z' => time(), 'b' => '⚠ Geri çekilen iş bitmişti', 'm' => $r['ref'] . ' silinmedi. İş Takası sayfasından kontrol edin.'); }
    else { kpr_sil((string)$r['token']); $K['haber'][] = array('z' => time(), 'b' => 'İş geri çekildi', 'm' => kpr_kisa($r) . kpr_haberVer($r)); }
  }
  atk_esYon(array(), true);
  foreach ($M['du'] as $i => $x) {
    $r = $I[$i] ?? null; if (!$r || kpr_yonu($r) !== 'giden') continue;
    kpr_kayit((string)$r['token'], function ($r) use ($i, $x, $sinir, &$K) {
      if (kpr_kid($r) !== $i || (!empty($x['ret']) && (string)($r['tarih'] ?? '') < $sinir)) return null; // eski isin kaydi karsida saklama suresi dolup silinmis: ret degil
      $ret = !empty($x['ret']) || $x['h']['d'] === 'iptal';
      if ($ret && empty($r['kopru']['ret'])) { $r['kopru']['ret'] = date('c'); $K['haber'][] = array('z' => time(), 'b' => '⚠ ' . atk_ad() . ' işi kabul etmedi', 'm' => $r['ref'] . ', ' . av_tarih($r['tarih']) . ' ' . ($r['saat'] ?? '') . '. Başka sürücü atayın.'); } elseif (!$ret) unset($r['kopru']['ret']);
      if (!empty($x['ret'])) return $r; $r['kopru']['sofor'] = $x['s']; $r['kopru']['plaka'] = $x['pl']; $e = (string)($r['durum'] ?? ''); $p = kpr_hal($r)['p']; $g = $r['kopru']['b']['p'] ?? null; kpr_birles($r, $x['h'], $x['b']);
      if ($g === $x['h']['p'] && $p !== $g && kpr_hal($r)['p'] === $g) $K['haber'][] = array('z' => time(), 'b' => '⚠ Ödeme değişikliği geçerli olmadı', 'm' => kpr_kisa($r) . ': işi ' . atk_ad() . ' yaptı, onun yazdığı geçerli' . ($g === 'alindi' ? ' (ödeme alındı).' : ($g === 'yok' ? ' (ödeme yok).' : '.')));
      if ($e === 'iptal' && ($r['durum'] ?? '') !== 'iptal') $K['haber'][] = array('z' => time(), 'b' => '⚠ İptal geçerli olmadı', 'm' => kpr_kisa($r) . ': ' . atk_ad() . ' bu işi yapmış.');
      if ($e === 'tamam' && !in_array($r['durum'] ?? '', array('tamam', 'iptal'), true)) $K['haber'][] = array('z' => time(), 'b' => '⚠ ' . atk_ad() . ' biten işi yeniden açtı', 'm' => kpr_kisa($r)); kpr_uyar($r, $x['f'], $x['f'] ? kpr_is($r) : array(), $K, 'onda', 'sizde'); return $r;
    });
  }
  if ($M['say']) { $K['karsi'] = $M['say']; $K['benim'] = kpr_sayim(); if (kpr_fark($K)) $K['farkz'] = (int)($K['farkz'] ?? 0) ?: time(); else unset($K['farkz']); } // bir dakikalik gecikme fark sayilmaz: kalici olursa uyarilir
  $K['haber'] = array_slice($K['haber'], -20);
}

function kpr_haberler() { // bildirim icin bekleyenler (isler-zamanli.php gonderir); ekranda 3 gun daha durur
  if (!kpr_bagli()) return array(); $h = kpr_kilit(); if (!$h) return array(); $K = kpr_oku('durum'); $L = array(); foreach (is_array($K['haber'] ?? null) ? $K['haber'] : array() as $i => $x) if (empty($x['g'])) { $L[] = $x; $K['haber'][$i]['g'] = 1; } if ($L) kpr_yaz('durum', $K); kpr_kilitAc($h); return $L;
}

// ------------------------------------------------------------ konusma
function kpr_paket($d) { $j = (string)json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); if (function_exists('gzdeflate')) $j = (string)gzdeflate($j, 9); return rtrim(strtr(base64_encode($j), '+/', '-_'), '='); } // sikistirilir: sunucularin istek boyu siniri (128 KB) asilmasin
function kpr_ac($v, $en = 2000000) { $j = is_string($v) && strlen($v) < 3000000 && preg_match('/^[A-Za-z0-9_\-]+$/D', $v) ? base64_decode(strtr($v, '-_', '+/'), true) : false; if ($j !== false && $j !== '' && $j[0] !== '{') $j = function_exists('gzinflate') ? @gzinflate($j, $en) : false; $a = is_string($j) ? json_decode($j, true, 12) : null; return is_array($a) ? $a : null; }
function kpr_imza($v, $ne, $anahtar) { return hash_hmac('sha256', $ne . '|' . $v, $anahtar); } // ne: istek | cevap:<istegin imzasi>
function kpr_gonder($adres, $alan) { // [http kodu, cevap, hata]
  if (!function_exists('curl_init')) return array(0, null, 'curl yok'); $u = (kpr_deneme() ? 'http://' : 'https://') . $adres . '/kopru.php'; $h = curl_init($u); $b = '';
  curl_setopt_array($h, array(CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($alan), CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15, CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => kpr_deneme() ? CURLPROTO_HTTP : CURLPROTO_HTTPS, CURLOPT_USERAGENT => 'Is-Takasi-Kopru', CURLOPT_HTTPHEADER => array('Expect:'),
    CURLOPT_WRITEFUNCTION => function ($c, $s) use (&$b) { $b .= $s; return strlen($b) > 4000000 ? 0 : strlen($s); }));
  curl_exec($h); $k = (int)curl_getinfo($h, CURLINFO_HTTP_CODE); $e = curl_error($h); $yer = (string)curl_getinfo($h, CURLINFO_REDIRECT_URL); $j = json_decode($b, true);
  return array($k, is_array($j) ? $j : null, $k >= 300 && $k < 400 ? 'yonlendirme ' . kpr_adres($yer) : $e);
}
function kpr_konus($ad, $alan) { // ornek.com <-> www.ornek.com yonlendirmesini bir kez izler. Donus: [kod, cevap, hata, gecerli adres]
  for ($n = 0; ; $n++) { list($k, $C, $e) = kpr_gonder($ad, $alan); $y = preg_match('/^yonlendirme (.+)$/', $e, $m) ? $m[1] : ''; if ($n === 0 && $y !== '' && ($y === 'www.' . $ad || 'www.' . $y === $ad)) { $ad = $y; continue; } return array($k, $C, $e, $ad); }
}
const KPR_HATA = array('imza' => 'Karşı panel bağlantıyı tanımıyor (kapatılmış olabilir). Köprüyü iki tarafta kapatıp yeniden kurun.', 'saat' => 'İki sunucunun saati farklı.', 'kapali' => 'Karşı panelde İş Takası kapalı.', 'mesgul' => 'Karşı panel meşgul, birazdan yeniden denenecek.', 'eski' => 'Eski ileti, yeniden denenecek.', 'bozuk' => 'İleti okunamadı.');
function kpr_calis() { // dakikada bir. Donus: '' = kopru yok, yoksa gunluk satiri
  if (!kpr_bagli() || !atk_acik()) return ''; $A = kpr_oku('ayar'); $h = kpr_kilit(); if (!$h) return 'mesgul'; $K = kpr_oku('durum'); $M = kpr_mesaj($K); kpr_yaz('durum', $K); kpr_kilitAc($h); // karsi konusurken kilit TUTULMAZ
  $v = kpr_paket($M); $i = kpr_imza($v, 'istek', $A['anahtar']); list($kod, $C, $hata, $adr) = kpr_konus($A['adres'], array('v' => $v, 'i' => $i)); $R = null;
  if ($kod === 200 && is_array($C) && is_string($C['v'] ?? null) && is_string($C['i'] ?? null) && hash_equals(kpr_imza($C['v'], 'cevap:' . $i, $A['anahtar']), $C['i'])) $R = kpr_dogrula(kpr_ac($C['v']));
  if ($R && abs($R['z'] / 1000 - time()) > 600) { $R = null; $C = array('hata' => 'saat'); }
  $s = $R ? '' : (is_array($C) && is_string($C['hata'] ?? null) && isset(KPR_HATA[$C['hata']]) ? KPR_HATA[$C['hata']] : 'Karşı siteye ulaşılamadı (' . ($kod ?: 'bağlantı yok') . ($hata !== '' ? ', ' . av_kes($hata, 80) : '') . ').');
  $h = kpr_kilit(); if (!$h) return 'mesgul'; $Ay = kpr_oku('ayar'); if (($Ay['anahtar'] ?? '') !== $A['anahtar']) { kpr_kilitAc($h); return 'kapandi'; } // bu arada kapatildi
  if ($R && $adr !== $Ay['adres']) { $Ay['adres'] = $adr; kpr_yaz('ayar', $Ay); }
  $K = kpr_oku('durum'); if ($R) { if ($R['z'] > (int)($K['z'] ?? 0)) { kpr_isle($R, $K); $K['z'] = $R['z']; } $K['son'] = time(); $K['hata'] = ''; } else { $K['hata'] = $s; $K['hataz'] = time(); } kpr_yaz('durum', $K); kpr_kilitAc($h);
  return $R ? 'tamam: giden ' . count($M['is']) . ', gelen ' . count($R['is']) : 'hata: ' . $s;
}
function kpr_cevap($kod, $d) { http_response_code($kod); header('Content-Type: application/json; charset=utf-8'); echo json_encode($d); exit; }
function kpr_kapi() { // kopru.php: karsi panelin istegi
  $v = $_POST['v'] ?? null; if (!is_string($v)) { http_response_code(404); exit; } if (isset($_POST['es'])) kpr_esKapi($v);
  $i = $_POST['i'] ?? null; $A = kpr_oku('ayar'); if (!kpr_bagli() || !is_string($i) || !hash_equals(kpr_imza($v, 'istek', $A['anahtar']), $i)) kpr_cevap(403, array('hata' => 'imza'));
  if (!atk_acik()) kpr_cevap(409, array('hata' => 'kapali')); $M = kpr_dogrula(kpr_ac($v)); if (!$M) kpr_cevap(400, array('hata' => 'bozuk')); if (abs($M['z'] / 1000 - time()) > 600) kpr_cevap(409, array('hata' => 'saat'));
  $h = kpr_kilit(); if (!$h) kpr_cevap(503, array('hata' => 'mesgul')); if ((kpr_oku('ayar')['anahtar'] ?? '') !== $A['anahtar']) { kpr_kilitAc($h); kpr_cevap(403, array('hata' => 'imza')); } // kilidi beklerken kapatildi
  $K = kpr_oku('durum'); if ($M['z'] <= (int)($K['z'] ?? 0)) { kpr_kilitAc($h); kpr_cevap(409, array('hata' => 'eski')); } // ayni ileti ikinci kez islenmez
  kpr_isle($M, $K); $K['z'] = $M['z']; $K['son'] = time(); $K['hata'] = ''; $C = kpr_paket(kpr_mesaj($K)); kpr_yaz('durum', $K); kpr_kilitAc($h); kpr_cevap(200, array('v' => $C, 'i' => kpr_imza($C, 'cevap:' . $i, $A['anahtar'])));
}

// ------------------------------------------------------------ baglanti kurma (tek kullanimlik kod)
function kpr_kodSade($s) { return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$s)); }
function kpr_kodUret() { $h = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'; $s = ''; for ($i = 0; $i < 16; $i++) $s .= $h[random_int(0, 31)]; return $s; } // 80 bit
function kpr_eskiler() { $e = array(); foreach (av_tumu() as $r) if (kpr_giderMi($r) && kpr_kid($r) === '') $e[kpr_no($r)] = 1; return $e; }
function kpr_no($r) { return ($r['ref'] ?? '') . '-' . (int)($r['ayak'] ?? 1); }
function kpr_kur($anahtar, $adres) { kpr_yaz('durum', array_intersect_key(kpr_oku('durum'), array('giden' => 1, 'sil' => 1, 'alinan' => 1))); // kopru kapaliyken geri cekilen ve silinen isler yeniden baglaninca bilinir
  return kpr_yaz('ayar', array('anahtar' => $anahtar, 'adres' => $adres, 'acildi' => date('c'), 'eski' => kpr_eskiler())); }
function kpr_esKapi($v) { // karsi panel bizim urettigimiz kodu girdi
  $h = kpr_kilit(); if (!$h) kpr_cevap(503, array('hata' => 'mesgul')); $A = kpr_oku('ayar'); $k = is_array($A['kod'] ?? null) ? $A['kod'] : null; $M = $k && strlen($v) < 2000 ? kpr_ac($v, 4000) : null; // kod uretilmemisse icerik hic acilmaz
  if (!$k || (int)($k['son'] ?? 0) < time() || !is_array($M)) { kpr_kilitAc($h); kpr_cevap(403, array('hata' => 'kod')); }
  if (!is_string($M['kod'] ?? null) || !hash_equals((string)$k['h'], hash('sha256', kpr_kodSade($M['kod'])))) { kpr_kilitAc($h); // kod 80 bit, 60 dakika: deneme sayaci yok (yabanci biri kodu oldurebilirdi)
    kpr_cevap(403, array('hata' => 'kod')); }
  $ad = kpr_adres(is_string($M['adres'] ?? null) ? $M['adres'] : ''); if ($ad === '' || !atk_acik()) { kpr_kilitAc($h); kpr_cevap(409, array('hata' => $ad === '' ? 'adres' : 'kapali')); }
  $an = bin2hex(random_bytes(32)); $ok = kpr_kur($an, $ad); kpr_kilitAc($h); if (!$ok) kpr_cevap(500, array('hata' => 'yazma')); kpr_cevap(200, array('anahtar' => $an));
}
function kpr_baglan($adres, $kod, $benim) { // bizde kod girildi; donus: '' = oldu, yoksa hata
  $ad = kpr_adres($adres); $be = kpr_adres($benim); if ($ad === '') return 'Site adresi geçersiz (ör. ornek.com).'; if ($be === '') return 'Kendi site adresimiz okunamadı.'; if ($ad === $be) return 'Bu sizin kendi siteniz; karşı tarafın adresini yazın.'; if (strlen(kpr_kodSade($kod)) !== 16) return 'Bağlantı kodu 16 harf ve rakamdan oluşur.';
  list($k, $C, $e, $ad) = kpr_konus($ad, array('es' => '1', 'v' => kpr_paket(array('kod' => kpr_kodSade($kod), 'adres' => $be))));
  if ($k === 200 && is_string($C['anahtar'] ?? null) && preg_match('/^[a-f0-9]{64}$/D', $C['anahtar'])) { $h = kpr_kilit(); if (!$h) return 'Meşgul, tekrar deneyin.'; $ok = kpr_kur($C['anahtar'], $ad); kpr_kilitAc($h); return $ok ? '' : 'Kaydedilemedi.'; }
  $q = is_array($C) ? ($C['hata'] ?? '') : ''; if ($q === 'kod') return 'Kod yanlış ya da süresi dolmuş. Karşı taraf yeni kod üretsin.'; if ($q === 'kapali') return 'Karşı panelde önce Takas ayarı kaydedilmeli.'; if ($k === 404) return 'Karşı sitede köprü dosyası yok (kopru.php).';
  return 'Karşı siteye ulaşılamadı (' . ($k ?: 'bağlantı yok') . ($e !== '' ? ', ' . av_kes($e, 80) : '') . ').';
}

// ------------------------------------------------------------ yonetim ekrani (Is Takasi sayfasinin icinde)
function kpr_post() { // aav-takas.php atk_post cagirir (islem takas_ayar + kopru=...)
  $git = 'yonetim.php?a=takas'; $n = (string)($_POST['kopru'] ?? ''); $soyle = function ($m, $ok) use ($git) { ym_flash($m, $ok ? 'ok' : 'hata'); ym_git($git); };
  if ($n === 'esitle') { $s = kpr_calis(); $soyle(strpos($s, 'tamam') === 0 ? 'İki panel eşitlendi.' : ($s === 'mesgul' ? 'Şu an eşitleniyor, birazdan bakın.' : preg_replace('/^hata: /', '', $s)), strpos($s, 'tamam') === 0); }
  if ($n === 'baglan') { $e = atk_acik() ? kpr_baglan(ym_in('adres', 200), ym_in('kod', 40), (string)($_SERVER['HTTP_HOST'] ?? '')) : 'Önce Takas ayarını kaydedin.'; if ($e === '') kpr_calis(); $soyle($e === '' ? 'Köprü kuruldu. Bundan sonra atadığınız işler karşı panele düşer.' : $e, $e === ''); }
  $h = kpr_kilit(); if (!$h) $soyle('Meşgul, tekrar deneyin.', false);
  if ($n === 'kod') { $k = kpr_kodUret(); $A = kpr_oku('ayar'); $A['kod'] = array('h' => hash('sha256', $k), 'son' => time() + KPR_KOD_SURE); $ok = atk_acik() && !kpr_bagli() && kpr_yaz('ayar', $A); kpr_kilitAc($h); if ($ok) $_SESSION['kopru_kod'] = implode('-', str_split($k, 4)); $soyle($ok ? 'Bağlantı kodu hazır.' : 'Kod üretilemedi.', $ok); }
  if ($n === 'kapat') { $ok = kpr_yaz('ayar', array()); kpr_kilitAc($h); $soyle($ok ? 'Köprü kapatıldı. Var olan işler duruyor, yeni iş gidip gelmez.' : 'Kapatılamadı.', $ok); }
  kpr_kilitAc($h); $soyle('Geçersiz işlem.', false);
}
function kpr_fark($K) { // iki panelin sayilari: karsinin "verdim"i bizim "aldim"imizdir. Donus: [uyarilar]
  $s = $K['karsi'] ?? null; if (!is_array($s)) return array(); $n = is_array($K['benim'] ?? null) ? $K['benim'] : kpr_sayim(); $o = array(); $b = (string)$n['bas']; if (($s['bas'] ?? '') !== $b) return array('Başlangıç günleri farklı: sizde ' . ($b !== '' ? av_tarih($b) : '-') . ', onda ' . (($s['bas'] ?? '') !== '' ? av_tarih($s['bas']) : '-') . '. Takas ayarında aynı günü seçin.');
  foreach (array('o' => false, 'z' => true) as $t => $z) { $B = $n[$t]; $R = is_array($s[$t] ?? null) ? $s[$t] : array();
    foreach (ATK_BOLGE as $k => $m) { $x = $B[$k] ?? array('ver' => 0, 'al' => 0); $y = $R[$k] ?? array('ver' => 0, 'al' => 0); if ((int)$x['ver'] !== (int)$y['al'] || (int)$x['al'] !== (int)$y['ver']) $o[] = ($z ? 'Ödemesiz ' : '') . $m . ': sizde ' . (int)$x['ver'] . ' verdim / ' . (int)$x['al'] . ' aldım, onda ' . (int)$y['ver'] . ' verdim / ' . (int)$y['al'] . ' aldım'; } }
  return $o;
}
function kpr_kart($csrf) { // sayfadaki "Kopru" bolumu
  $ad = av_h(atk_ad()); $gz = '<input type="hidden" name="c" value="' . av_h($csrf) . '"><input type="hidden" name="islem" value="takas_ayar">'; $dg = function ($n, $m, $s = '', $o = '') use ($gz) { return '<form method="post" action="yonetim.php" style="display:inline-block;margin:6px 8px 0 0"' . ($o !== '' ? ' data-onay="' . av_h($o) . '"' : '') . '>' . $gz . '<input type="hidden" name="kopru" value="' . $n . '"><button class="btn ' . $s . '" type="submit">' . $m . '</button></form>'; };
  if (!kpr_bagli()) {
    $kod = $_SESSION['kopru_kod'] ?? ''; unset($_SESSION['kopru_kod']);
    echo '<details class="kart" style="margin-top:14px"' . ($kod !== '' ? ' open' : '') . '><summary><b>Köprü</b> <small class="gri">(iki paneli bağla: atanan iş karşı panele kendiliğinden düşer)</small></summary>';
    if ($kod !== '') echo '<p style="margin:12px 0 4px">Bağlantı kodu (60 dakika geçerli, bir kez kullanılır):</p><p style="font-size:22px;font-weight:800;letter-spacing:1px;margin:0 0 6px;user-select:all">' . av_h($kod) . '</p><p class="gri" style="margin:0">' . $ad . ' bu kodu kendi panelinde İş Takası → Köprü bölümüne yazsın. Site adresiniz: <b>' . av_h(kpr_adres($_SERVER['HTTP_HOST'] ?? '')) . '</b></p>';
    else echo '<p style="margin:12px 0 0"><b>1)</b> Biriniz kod üretir:</p>' . $dg('kod', 'Bağlantı kodu üret') . '<p style="margin:16px 0 4px"><b>2)</b> Öbürünüz kodu kendi panelinde buraya yazar:</p><form class="form" method="post" action="yonetim.php">' . $gz . '<input type="hidden" name="kopru" value="baglan"><div class="iki">' . ym_fld('adres', 'Karşı tarafın site adresi', '', 'text', 'required maxlength="200" placeholder="ornek.com" autocapitalize="none" autocomplete="off"') . ym_fld('kod', 'Bağlantı kodu', '', 'text', 'required maxlength="40" autocomplete="off"') . '</div><div class="btns"><button class="btn" type="submit">Bağlan</button></div></form>';
    echo '</details>'; return;
  }
  $K = kpr_oku('durum'); $A = kpr_oku('ayar'); $son = (int)($K['son'] ?? 0); $dk = (int)floor((time() - $son) / 60); $F = kpr_fark($K); $gec = $son === 0 || $dk > 10; $U = array(); $G = array(); $sn = date('Y-m-d', time() - 2 * 86400);
  foreach (av_tumu() as $r) {
    $y = kpr_yonu($r); if ($y === '') continue; $q = $r['kopru']; $l = '<a href="yonetim.php?a=duzenle&amp;k=' . av_h($r['token']) . '">' . av_h($r['ref']) . '</a> (' . av_h(av_tarih($r['tarih'])) . ')';
    if ($y === 'gelen' && !empty($q['geri'])) { if (atk_yon($r) !== '') $U[] = $l . ': ' . $ad . ' sürücüyü geri çekti, ama iş bitmiş ya da parası alınmıştı; silinmedi. Takas sayılmayacaksa listeden “Takas değil” seçin.'; }
    elseif (!empty($q['uy']) && !in_array($r['durum'] ?? '', array('tamam', 'iptal'), true)) $U[] = $l . ': iki panelde farklı: ' . av_h($q['uy']) . '.';
    elseif ($y === 'gelen' && atk_surucusu($r['surucu_ad'] ?? '')) $U[] = $l . ': bu işi size ' . $ad . ' verdi; sürücü olarak yine ' . $ad . ' seçilmiş. Kendi sürücünüzü seçin.';
    elseif ($y === 'giden' && !empty($q['ret'])) $U[] = $l . ': ' . $ad . ' işi sildi ya da iptal etti. Başka sürücü atayın.';
    if ($y === 'giden' && (string)$r['tarih'] >= $sn && ($r['durum'] ?? '') !== 'iptal') $G[(string)$r['tarih'] . ($r['saat'] ?? '') . $r['token']] = '<p style="margin:8px 0 0;padding-top:8px;border-top:1px solid #e3dcf2"><b>' . av_h(av_tarih($r['tarih']) . ' ' . ($r['saat'] ?? '')) . '</b> · <a href="yonetim.php?a=duzenle&amp;k=' . av_h($r['token']) . '">' . av_h($r['ref']) . '</a> · ' . av_h(AV_DURUM[$r['durum'] ?? ''] ?? '') . '<br><small class="gri">' . av_h($r['nereden'] . ' → ' . $r['nereye']) . '</small><br>' . (trim(($q['sofor'] ?? '') . ($q['plaka'] ?? '')) !== '' ? 'Şoförü: <b>' . av_h(trim(($q['sofor'] ?? '') . ' ' . ($q['plaka'] ?? ''))) . '</b>' : '<small class="gri">' . (isset($q['b']) ? 'Karşı panelde; şoför daha seçilmedi' : 'Gönderiliyor…') . '</small>') . '</p>';
  }
  echo '<div class="kart" style="margin-top:14px"><b>Köprü</b> <small class="gri">' . $ad . ' – ' . av_h($A['adres']) . '</small><p style="margin:8px 0 0">' . ($gec ? '<span class="kirmizi">⚠ ' . ($son ? 'Son görüşme ' . ($dk > 1440 ? (int)floor($dk / 1440) . ' gün' : $dk . ' dakika') . ' önce.' : 'Henüz görüşülmedi.') . '</span>' : (($K['hata'] ?? '') === '' ? '✔ Bağlı, son görüşme ' : 'Son başarılı görüşme ') . ($dk < 1 ? 'az önce' : $dk . ' dakika önce') . '.') . '</p>';
  if (($K['hata'] ?? '') !== '') echo '<p class="kirmizi" style="margin:6px 0 0">⚠ ' . av_h($K['hata']) . '</p>';
  if (isset($K['karsi']) && !$gec && ($K['hata'] ?? '') === '') echo $F && time() - (int)($K['farkz'] ?? 0) < 180 ? '<p class="gri" style="margin:6px 0 0">Sayılar eşitleniyor, birkaç dakika sonra bakın.</p>' : ($F ? '<p class="kirmizi" style="margin:6px 0 0"><b>⚠ Sayılar iki panelde farklı:</b><br>' . implode('<br>', array_map('av_h', $F)) . '</p>' : '<p style="margin:6px 0 0">✔ Sayılar iki panelde aynı.</p>');
  foreach (array_reverse(is_array($K['haber'] ?? null) ? $K['haber'] : array()) as $x) if ((int)($x['z'] ?? 0) > time() - 3 * 86400) echo '<p style="margin:6px 0 0"><small class="gri">' . date('d.m H:i', (int)$x['z']) . '</small> <b>' . av_h($x['b']) . '</b> ' . av_h($x['m']) . '</p>';
  foreach ($U as $u) echo '<p class="kirmizi" style="margin:6px 0 0">⚠ ' . $u . '</p>';
  if ($G) { ksort($G); echo '<p style="margin:14px 0 0"><b>' . $ad . ' tarafına giden işler</b></p>' . implode('', array_slice($G, 0, 60)); }
  echo $dg('esitle', 'Şimdi eşitle') . $dg('kapat', 'Köprüyü kapat', 'sil', 'Köprü kapansın mı? Var olan işler silinmez; yeni iş gidip gelmez.') . '</div>';
}
