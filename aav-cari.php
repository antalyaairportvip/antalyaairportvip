<?php
// Dis acentalar + ofise gelen odeme (sahibin istegi 2026-12-30). yonetim.php / muhasebe.php yukler (panel-cari/yonetim.kural.php); tek basina acilinca bos sayfa verir.
// Kayittaki YENI alanlar (yalniz kullanilinca yazilir; eski kayitlar AYNEN kalir):
//   ofis_odeme  : eft | kart | acenta  -> para surucude degil (bizim hesapta / isi veren acentada). ofis_arac: is bitmeden isaretlendi, odeme tipi 'odendi' yapildi (surucu para istemez). ofis_so: isaretten onceki surucu_odeme.
//   odeme_elle  : odeme durumu listeden elle degistirildi (zaman); surucunun daha eski isaretinin onune gecer.
//   veren_ad, veren_tel : isi BIZE veren dis acenta;  veren_hak, veren_hak_pb : o iste BIZIM hakedisimiz;  veren_goruldu : o acentayla bu isin hesabi kapandi.
//   KOMISYON YAZILMAZ, HESAPLANIR (sahibin kurali 2026-12-30): misafirden alinan - hakedis. Yuzde yok, hep para. Isi biz verdiysek fark bizim, bize verdilerse onlarin komisyonu.
//   Ekranda tek "Hakedis" kutusu var: isi bize acenta verdiyse ve kendi surucumuz yapiyorsa oraya yazilan BIZIM hakedisimizdir, veren_hak'a kaydedilir ('hakedis' bos kalir: gider sayilmaz, surucu gormez).
//   Is hem alinip hem baska acentaya verildiyse 'hakedis' = onlara verecegimiz, 'veren_hak' = bizim alacagimiz (ayri kutu).
//   PARA BIRIMLERI FARKLIYSA (50 EUR'ya satildi, hakedis 1.500 TL) ikisi de TL'ye cevrilir, komisyon TL olur (sahibin istegi 2026-12-30). Kur: TCMB doviz alis, surucu sayfasiyla ayni (av_kurlar);
//   is tamamlaninca o gunun kuru kayda yazilir (kur_sabit; av_kurSabit / av_kurIs aav-ortak.php'de), hesap sonradan oynamaz.
//   Isi BIZIM verdigimiz acenta = var olan 'tedarikci' (bossa rehberde olmayan surucunun adi) ve 'hakedis'; hesabi "Hesap goruldu" (hesap_goruldu) ile kapanir.
// Kayitli acentalar: aav-veri/acentalar.json. Partner programinin (aav-partner*.php) defterine DOKUNMAZ; partner isleri buraya girmez.
if (is_file(__DIR__ . '/aav-takas.php')) require_once __DIR__ . '/aav-takas.php'; // is takasi (2027-01-01)
const ACR_OFIS = array('eft' => 'EFT / havale geldi', 'kart' => 'Kredi kartı ile ödendi', 'acenta' => 'İşi veren acenta aldı');

// ------------------------------------------------------------ kayit okuma
function acr_takasAl($r) { return function_exists('atk_onun') && (atk_al($r) || atk_onun($r)); } // is takasiyla ALINAN is: para bizim; komisyon, borc, eksik tutar uyarisi YOK (isi yapan alir). Ortagin kendi yaptigi kendi isi de boyle
function acr_takasVer($r) { return function_exists('atk_yapanOrtak') && atk_yapanOrtak($r); } // isi takas ortagi yapti: hak edis ve acenta borcu YOK (borc is olarak sayilir)
function acr_taban($r) { // komisyonun hesaplandigi tutar: misafirden alinan. Isi takas ortagi yapip parayi aldiysa bize gelen 0'dir ama isi veren baska acentaya komisyon yine bizim borcumuz
  return acr_takasVer($r) && atk_disi($r) ? array(mh_sayi($r['tahsil'] ?? ''), mh_pb($r['tahsil_pb'] ?? AV_PB_VARSAYILAN), '') : mh_alinan($r);
}
function acr_veren($r) { return trim((string)($r['veren_ad'] ?? '')); }
function acr_ofis($r) { // para surucu disinda bir yerdeyse: eft | kart | acenta
  $o = (string)($r['ofis_odeme'] ?? '');
  return isset(ACR_OFIS[$o]) && ($o !== 'acenta' || acr_veren($r) !== '') ? $o : '';
}
function acr_ofiste($r) { return in_array(mh_odemeDurum($r), array('eft', 'kart', 'acenta', 'once'), true); } // tutar surucunun elinde degil
function acr_komisyon($r) { // isi veren acentanin komisyonu = misafirden alinan - bizim hakedisimiz [pb => tutar]; hesaplanamiyorsa bos. Eksi = acentanin bize verecegi
  if (acr_takasAl($r) || acr_veren($r) === '' || acr_verenEksik($r) !== '') return array();
  $d = mh_odemeDurum($r); if ($d === 'noshow' || ($d === 'yok' && !(acr_takasVer($r) && atk_para($r) === 'ortak'))) return array();
  return acr_fark($r, acr_taban($r), acr_bizimHak($r));
}
function acr_bizimHak($r) { return array(mh_sayi($r['veren_hak'] ?? ''), mh_pb($r['veren_hak_pb'] ?? AV_PB_VARSAYILAN)); }
function acr_karisik($a, $b) { return round($a[0], 2) != 0 && round($b[0], 2) != 0 && $a[1] !== $b[1]; }
function acr_fark($r, $a, $b) { // [tutar, pb] - [tutar, pb] => pb => fark. Para birimleri farkliysa TL (surucu sayfasindaki "Gonderilecek tutar" ile ayni hesap); kur yoksa iki birim ayri kalir
  if (acr_karisik($a, $b)) { $K = av_kurIs($r); $x = av_trlKarsilik($a[0], $a[1], $K); $y = av_trlKarsilik($b[0], $b[1], $K); if ($x !== null && $y !== null) return acr_top(array(array($x, 'TRY'), array(-$y, 'TRY'))); }
  return acr_top(array($a, array(-$b[0], $b[1])));
}
function acr_kurNot($r, $a, $b) { // "1 € = 50,0000 TL (29.12.2026)"
  if (!acr_karisik($a, $b)) return ''; $K = av_kurIs($r); $o = array();
  foreach (array($a[1], $b[1]) as $pb) if ($pb !== 'TRY') { if (!$K || empty($K[$pb])) return 'kur alınamadı'; $o[] = '1 ' . AV_PB[$pb] . ' = ' . number_format((float)$K[$pb], 4, ',', '.') . ' TL'; }
  return implode(', ', $o) . (!empty($r['kur_sabit']) ? (($K['tarih'] ?? '') !== '' ? ' (' . $K['tarih'] . ')' : '') : ' (bugünkü kur)');
}
function acr_verenEksik($r) { // komisyonun hesaplanmasi icin eksik olan tutar
  $d = mh_odemeDurum($r); if ($d === 'yok' || $d === 'noshow' || acr_takasAl($r)) return '';
  if (($r['veren_hak'] ?? '') === '') return 'hakedişimiz yazılmamış';
  return acr_taban($r)[0] <= 0 && $d !== 'acenta' && $d !== 'ilk' ? 'ödeme tutarı yazılmamış' : '';
}
function acr_top($l) { $t = array(); foreach ($l as $e) if (round($e[0], 2) != 0) $t[$e[1]] = round(($t[$e[1]] ?? 0) + $e[0], 2); return array_filter($t, function ($v) { return $v != 0; }); } // [tutar, pb] listesi => pb => toplam
function acr_satirEkle($o, $r) { // mh_satir: isi veren acentanin komisyonu is masrafi gibi duser; acentanin bize verecegi tutar alinana eklenir
  if (acr_takasVer($r)) foreach ($o as $pb => $v) { $o[$pb]['hk'] = 0; if (!$v['al'] && !$v['ms'] && count($o) > 1) unset($o[$pb]); }
  $al = mh_alinan($r); $kom = acr_komisyon($r); if ($kom && mh_odemeDurum($r) === 'acenta') { $bh = acr_bizimHak($r); $kom = acr_top(array($al, array(-$bh[0], $bh[1]))); } // para acentada: bize gelecek olan tam hakedisimiz, kendi para biriminde
  foreach ($kom as $pb => $v) {
    if (!isset($o[$pb])) $o[$pb] = array('al' => 0, 'hk' => 0, 'ms' => 0);
    if ($v > 0) { $o[$pb]['ms'] += $v; $o[$pb]['km'] = $v; } else { $o[$pb]['al'] -= $v; $o[$pb]['of'] = -$v; }
  }
  if ($al[0] > 0 && acr_ofiste($r)) $o[$al[1]]['of'] = ($o[$al[1]]['of'] ?? 0) + $al[0]; // alinan tutarin surucude olmayan kismi (EFT, kart, onceden odeme)
  return $o;
}
function acr_tanimli($x) { // surucu rehberimizde kayitli mi
  static $N = null;
  if ($N === null) { $N = array(); foreach (av_suruculer() as $s) if (($s['ad'] ?? '') !== '') $N[av_adN($s['ad'])] = 1; }
  $a = trim((string)($x['surucu_ad'] ?? '')); return $a !== '' && isset($N[av_adN($a)]);
}
function acr_alan($x) { // isi BIZIM verdigimiz dis acenta / dis surucu ('' = kendi surucumuz)
  $t = trim((string)($x['tedarikci'] ?? '')); if ($t !== '') return $t;
  $s = trim((string)($x['surucu_ad'] ?? '')); return $s !== '' && !acr_tanimli($x) ? $s : '';
}
function acr_uyar($x, $df) { // muhasebedeki "Dis acenta" suzgeci: verdigimiz ya da aldigimiz is
  $n = av_adN($df);
  foreach (array(acr_alan($x), acr_veren($x)) as $a) if ($a !== '' && strpos(av_adN($a), $n) !== false) return true;
  return false;
}
function acr_rozet($r) { $o = acr_ofis($r); return $o === '' ? '' : '<span class="sodm a">' . ACR_OFIS[$o] . '</span>'; }
function acr_verenRozet($r) { // listede "Isi veren" rozeti (yalniz yonetim; surucu ve misafir gormez)
  $t = function_exists('atk_rozet') ? atk_rozet($r) : ''; $a = acr_veren($r); if ($a === '') return $t;
  return $t . ' <span title="Bu işi bize veren dış acenta" style="display:inline-block;background:#e3f1f4;color:#0f4c5c;border:1px solid #a9d3dc;border-radius:8px;padding:0 6px;font-size:12px;font-weight:700;white-space:nowrap;vertical-align:middle">İşi veren: ' . av_h($a) . '</span>';
}

// ------------------------------------------------------------ kayitli acentalar
function acr_liste() { $d = av_kok(); if ($d === '') return array(); $a = av_oku($d . '/acentalar.json'); return is_array($a) ? $a : array(); }
function acr_listeYaz($a) {
  $d = av_kok(); if ($d === '') return false;
  uasort($a, function ($x, $y) { return strcmp(av_adN($x['ad'] ?? ''), av_adN($y['ad'] ?? '')); });
  return av_yaz($d . '/acentalar.json', $a);
}
function acr_sade($s) { // "GAFFİ-X" = "gaffi x": buyuk/kucuk harf, Turkce harf, bosluk ve isaret farki yok sayilir
  return (string)preg_replace('/[^\p{L}\p{N}]+/u', '', strtr(av_adN($s), array('ı' => 'i', 'ş' => 's', 'ğ' => 'g', 'ü' => 'u', 'ö' => 'o', 'ç' => 'c', 'â' => 'a', 'î' => 'i')));
}
function acr_kayitli($ad) { // kayitli acenta; ad elle biraz farkli yazildiysa da (tek aday varsa) bulunur
  $n = av_adN($ad); if ($n === '') return null; $L = acr_liste(); foreach ($L as $a) if (av_adN($a['ad'] ?? '') === $n) return $a;
  $s = acr_sade($ad); $b = array(); if ($s !== '') foreach ($L as $a) if (acr_sade($a['ad'] ?? '') === $s) $b[] = $a;
  return count($b) === 1 ? $b[0] : null;
}
function acr_adlar() { // yazarken onerilecek adlar: kayitli acentalar + islerde gecenler
  $o = array(); foreach (av_tumu() as $x) { if (!empty($x['partner'])) continue; foreach (array($x['tedarikci'] ?? '', $x['veren_ad'] ?? '') as $a) { $a = trim((string)$a); if ($a !== '') $o[av_adN($a)] = $a; } }
  foreach (acr_liste() as $a) if (($a['ad'] ?? '') !== '') $o[av_adN($a['ad'])] = $a['ad'];
  asort($o); return $o;
}
function acr_verenYaz($r, $ad, $tel) { // $tel null = dokunma. Ad silinirse alanlar kayittan kalkar
  if ($ad === '') { unset($r['veren_ad'], $r['veren_tel'], $r['veren_hak'], $r['veren_hak_pb'], $r['veren_goruldu']); if (($r['ofis_odeme'] ?? '') === 'acenta') $r = acr_ofisSil($r); return $r; }
  $k = acr_kayitli($ad); if ($k) $ad = $k['ad']; $e = (string)($r['veren_ad'] ?? ''); $fark = av_adN($e) !== av_adN($ad) && (acr_sade($ad) === '' || acr_sade($e) !== acr_sade($ad)); // yalniz yazimi duzelen ad ayni acentadir
  if ($fark) { unset($r['veren_goruldu']); if ($tel === null) $tel = ''; } // baska acenta: hesap yeniden acilir, eskisinin telefonu kalmaz
  if ($k && ($tel === '' || ($tel === null && ($r['veren_tel'] ?? '') === ''))) $tel = (string)($k['tel'] ?? '');
  $r['veren_ad'] = $ad; if ($tel !== null) $r['veren_tel'] = $tel; elseif (!isset($r['veren_tel'])) $r['veren_tel'] = '';
  return $r;
}
function acr_hakYaz($r) { // 'hakedis' kayda konduktan SONRA cagrilir: tutar kimin hakedisi?
  if (acr_veren($r) === '') return $r;
  if (acr_alan($r) === '') { $r['veren_hak'] = $r['hakedis']; $r['veren_hak_pb'] = $r['hakedis_pb']; $r['hakedis'] = ''; } // isi kendimiz yapiyoruz: bizim alacagimiz
  elseif (isset($_POST['veren_hak'])) { $r['veren_hak'] = mh_norm(mh_sayi(ym_in('veren_hak', 20))); $r['veren_hak_pb'] = mh_pb(ym_in('veren_hak_pb', 3)); } // is baska acentada: iki ayri hakedis
  return $r;
}
function acr_hakKutu($r) { // "Hakedis" kutusunda gorunecek [tutar, pb]
  return acr_veren($r) !== '' && acr_alan($r) === '' && ($r['veren_hak'] ?? '') !== '' ? array($r['veren_hak'], mh_pb($r['veren_hak_pb'] ?? AV_PB_VARSAYILAN)) : array((string)($r['hakedis'] ?? ''), mh_pb($r['hakedis_pb'] ?? AV_PB_VARSAYILAN));
}
function acr_hakEk($r) { return acr_veren($r) !== '' && ($r['veren_hak'] ?? '') !== '' ? '<br><small class="yesil">bizim: ' . av_h(mh_fmt(mh_sayi($r['veren_hak']), mh_pb($r['veren_hak_pb'] ?? AV_PB_VARSAYILAN))) . '</small>' : ''; }

// ------------------------------------------------------------ odeme durumu (muhasebe satiri + transfer listesindeki kutu)
function acr_arac($r) { return in_array((string)($r['odeme'] ?? 'arac'), array('arac', ''), true) || !empty($r['ofis_arac']); }
function acr_odemeSec($r) { // muhasebe satirinda secilebilecek durumlar
  $d = mh_odemeDurum($r); $arac = acr_arac($r); $v = acr_veren($r) !== '';
  $o = $arac ? array('alindi', 'eft', 'kart') : ($v ? array('eft', 'kart') : array('once', 'eft', 'kart'));
  if ($v) $o[] = 'acenta';
  if ($arac) { $o[] = 'yok'; $o[] = 'noshow'; if ($d === '') $o[] = ''; }
  return $o;
}
function acr_ofisSil($r) { // EFT / kart / acenta isareti geri alinir; isaretten onceki hal doner
  if (!empty($r['ofis_arac']) && ($r['odeme'] ?? '') === 'odendi') $r['odeme'] = 'arac';
  if (isset($r['ofis_so']) && ($r['surucu_odeme_kaynak'] ?? '') === 'muhasebe') { $r['surucu_odeme'] = $r['ofis_so']; unset($r['surucu_odeme_kaynak']); }
  unset($r['ofis_odeme'], $r['ofis_zaman'], $r['ofis_arac'], $r['ofis_so']); return $r;
}
function acr_odemeYaz($r, $od) { // secilen durumu kayda isler: eft | kart | acenta | alindi | yok | noshow | once
  $eski = acr_ofis($r); if (!isset(ACR_OFIS[$od]) || $eski === '') $r = acr_ofisSil($r);
  $z = date('c'); $arac = in_array((string)($r['odeme'] ?? 'arac'), array('arac', ''), true);
  if (isset(ACR_OFIS[$od])) {
    $r['ofis_odeme'] = $od; $r['ofis_zaman'] = $z; $r['odeme_durum'] = 'tamam';
    if ($arac && ($r['durum'] ?? '') !== 'tamam') { $r['ofis_arac'] = 1; $r['odeme'] = 'odendi'; } // is daha bitmedi: surucu misafirden ikinci kez para istemesin
    elseif ($arac && ($r['surucu_odeme'] ?? '') !== 'yok') { $r['ofis_so'] = (string)($r['surucu_odeme'] ?? ''); $r['surucu_odeme'] = 'yok'; $r['surucu_odeme_zaman'] = $z; $r['surucu_odeme_kaynak'] = 'muhasebe'; } // surucu linkinde "gonderilecek tutar yok"
    return $r;
  }
  if (!$arac) return $r;
  if ($od === 'noshow') $r['odeme_durum'] = 'noshow';
  elseif ($od === 'alindi' || $od === 'yok') {
    $r['odeme_durum'] = $od === 'alindi' ? 'tamam' : 'bekliyor'; unset($r['odeme_elle']);
    if (($r['surucu_odeme'] ?? '') !== $od) { $r['surucu_odeme'] = $od; $r['surucu_odeme_zaman'] = $z; $r['surucu_odeme_kaynak'] = 'muhasebe'; }
  }
  return $r;
}
const ACR_DURUM = array('bekliyor' => 'Ödeme bekliyor', 'tamam' => 'Ödeme tamamlandı', 'eft' => 'EFT / havale geldi', 'kart' => 'Kredi kartı ile ödendi', 'acenta' => 'İşi veren acenta aldı', 'yok' => 'Ödeme yok', 'noshow' => 'No show');
function acr_durum($r) { // listede gorunen durum: surucu isaretleyince kutu da degisir (eski kayitlarda da); elle sonradan degistirilen korunur
  $o = (string)($r['odeme_durum'] ?? 'bekliyor'); if ($o === 'noshow') return 'noshow';
  $f = acr_ofis($r); if ($f !== '') return $f;
  if ($o === 'tamam') return 'tamam';
  $s = $r['surucu_odeme'] ?? ''; if ($s !== 'alindi' && $s !== 'yok') return 'bekliyor';
  if (!empty($r['odeme_elle']) && (strtotime($r['odeme_elle']) ?: 0) > (strtotime((string)($r['surucu_odeme_zaman'] ?? '')) ?: 0)) return 'bekliyor';
  return $s === 'alindi' ? 'tamam' : (acr_arac($r) ? 'yok' : 'bekliyor');
}
function acr_durum3($r) { $d = acr_durum($r); return $d === 'noshow' ? 'noshow' : ($d === 'bekliyor' || $d === 'yok' ? 'bekliyor' : 'tamam'); } // transfer formundaki uc secenek
function acr_durumSec($r) { // listedeki kutunun secenekleri. Partner isinde EFT / kart yok (hesabi Partner Yonetim'de)
  $d = acr_durum($r); $o = array('bekliyor', 'tamam');
  if (empty($r['partner']) && ($r['odeme'] ?? '') !== 'ilk') { $o[] = 'eft'; $o[] = 'kart'; if (acr_veren($r) !== '') $o[] = 'acenta'; }
  if ($d === 'yok' || ($r['surucu_odeme'] ?? '') === 'yok') $o[] = 'yok';
  $o[] = 'noshow'; return $o;
}
function acr_durumYaz($r, $od) { // listeden secim
  if (!in_array($od, acr_durumSec($r), true)) $od = 'bekliyor';
  if (isset(ACR_OFIS[$od]) || $od === 'yok') return acr_odemeYaz($r, $od);
  $r = acr_ofisSil($r); $r['odeme_durum'] = $od; $r['odeme_elle'] = date('c'); return $r;
}
function acr_formOdeme($r) { // transfer formu kaydedilirken: odeme tipi ile EFT / kart isareti celismesin
  if (empty($r['ofis_odeme'])) return $r;
  if (!empty($r['ofis_arac'])) { if (($r['odeme'] ?? '') !== 'odendi') { unset($r['ofis_odeme'], $r['ofis_zaman'], $r['ofis_arac'], $r['ofis_so']); if (($r['odeme_durum'] ?? '') === 'tamam') $r['odeme_durum'] = 'bekliyor'; } } // para artık araçta alınacak
  elseif (($r['odeme'] ?? '') === 'arac' && ($r['durum'] ?? '') !== 'tamam') { $r['ofis_arac'] = 1; $r['odeme'] = 'odendi'; }
  return $r;
}
function acr_soruHtml($r) { // elle "Ödeme tamamlandı" denmis ama surucu "Ödeme yok" demis: para nasil geldi?
  return acr_arac($r) && empty($r['partner']) && acr_ofis($r) === '' && ($r['odeme_durum'] ?? '') === 'tamam' && ($r['surucu_odeme'] ?? '') === 'yok' ? '<small class="kirmizi acrs">Para EFT ya da kartla geldiyse kutudan onu seçin</small>' : '';
}

// ------------------------------------------------------------ donus sorma: misafirin ters yonde baska isi varsa sorulmaz
function acr_donusVar($r) {
  static $I = null;
  $uc = function ($x) { // misafiri taniyan bilgiler
    $o = array(); foreach (array('tel', 'tel2') as $a) { $t = preg_replace('/\D+/', '', (string)($x[$a] ?? '')); if (strlen($t) >= 8) $o['t' . substr($t, -10)] = 1; }
    foreach (array('wa_ad' => 'w', 'eposta' => 'e') as $a => $k) { $t = av_adN(ltrim((string)($x[$a] ?? ''), '@')); if ($t !== '') $o[$k . $t] = 1; }
    return $o;
  };
  $gun = function ($x) { return strtotime(($x['tarih'] ?? '') . ' 12:00:00') ?: 0; };
  if ($I === null) { $I = array(); foreach (av_tumu() as $x) if (is_array($x) && ($x['durum'] ?? '') !== 'iptal') $I[] = array($x['token'] ?? '', (string)($x['ref'] ?? ''), $x['yon'] ?? '', av_adN($x['nereden'] ?? ''), av_adN($x['nereye'] ?? ''), $gun($x), $uc($x), av_adN($x['misafir'] ?? '')); }
  $u = $uc($r); $g = $gun($r); $ad = av_adN($r['misafir'] ?? ''); $y = $r['yon'] ?? ''; $n1 = av_adN($r['nereden'] ?? ''); $n2 = av_adN($r['nereye'] ?? '');
  foreach ($I as $x) {
    if ($x[0] === ($r['token'] ?? '')) continue;
    if ($x[1] !== '' && $x[1] === (string)($r['ref'] ?? '')) return true; // ayni rezervasyon numarasi
    $ters = ($y === 'gelis' && $x[2] === 'gidis') || ($y === 'gidis' && $x[2] === 'gelis') || ($n1 !== '' && $n1 === $x[4] && $n2 === $x[3]);
    if (!$ters || abs($x[5] - $g) > 60 * 86400) continue;
    if ($u && $x[6] ? (bool)array_intersect_key($u, $x[6]) : ($ad !== '' && strpos($ad, ' ') !== false && $ad === $x[7])) return true; // telefon / WhatsApp / e-posta ayni; biri yazilmamissa ad soyad ayni
  }
  return false;
}

// ------------------------------------------------------------ dis acenta hesabi
function acr_kalem($x) { // bir isin acenta kalemleri: [tur ver|al, acenta, komisyon[pb], borc[pb] (+ acenta bize / - biz acentaya), acik, uyari]
  $o = array(); $al = mh_alinan($x); $of = acr_ofiste($x);
  if (($a = acr_alan($x)) !== '' && !((acr_takasAl($x) || acr_takasVer($x)) && (atk_acentasi($a) || atk_surucusu($a)))) { // isi biz verdik: kalan tutar bizim komisyonumuz (takas ortagiyla yapilan is haric)
    $bos = ($x['hakedis'] ?? '') === ''; $hk = mh_sayi($x['hakedis'] ?? ''); $hp = mh_pb($x['hakedis_pb'] ?? AV_PB_VARSAYILAN);
    $bz = acr_komisyon($x) ? acr_bizimHak($x) : $al; $h2 = array($hk, $hp); // isi baska acentadan alip bunlara verdiysek kazancimiz bizim hakedisimizden hesaplanir
    $o[] = array('tur' => 'ver', 'ad' => $a, 'kom' => $bos ? array() : acr_fark($x, $bz, $h2), 'borc' => $bos ? array() : acr_fark($x, array($of ? 0 : $al[0], $al[1]), $h2), 'kur' => acr_kurNot($x, $bz, $h2),
      'acik' => empty($x['hesap_goruldu']), 'uyari' => $bos ? 'hak ediş yazılmamış' : '');
  }
  if (($a = acr_veren($x)) !== '' && !acr_takasAl($x)) { // isi onlar verdi: komisyon onlarin
    $k = acr_komisyon($x); $l = array(); if (mh_odemeDurum($x) === 'acenta') { if (acr_verenEksik($x) === '') $l[] = acr_bizimHak($x); } else foreach ($k as $pb => $v) $l[] = array(-$v, $pb); // para acentadaysa bize tam hakedisimizi verir
    $o[] = array('tur' => 'al', 'ad' => $a, 'kom' => array_filter($k, function ($v) { return $v > 0; }) ? $k : array(), 'borc' => acr_top($l), 'kur' => $k ? acr_kurNot($x, $al, acr_bizimHak($x)) : '',
      'acik' => empty($x['veren_goruldu']), 'uyari' => acr_verenEksik($x));
  }
  return $o;
}
function acr_hesap($isler) { // acenta => toplamlar (muhasebedeki suzgece uyan tamamlanmis isler)
  $H = array();
  foreach ($isler as $x) foreach (acr_kalem($x) as $k) {
    $n = av_adN($k['ad']); if (!isset($H[$n])) $H[$n] = array('ad' => $k['ad'], 'ver' => 0, 'al' => 0, 'kver' => array(), 'kal' => array(), 'net' => array(), 'acik' => array(), 'kapali' => array(), 'uyari' => 0);
    $H[$n][$k['tur']]++; foreach ($k['kom'] as $pb => $v) $H[$n]['k' . $k['tur']][$pb] = round(($H[$n]['k' . $k['tur']][$pb] ?? 0) + $v, 2);
    if ($k['uyari'] !== '') $H[$n]['uyari']++;
    if ($k['acik']) { foreach ($k['borc'] as $pb => $v) $H[$n]['net'][$pb] = round(($H[$n]['net'][$pb] ?? 0) + $v, 2); $H[$n]['acik'][] = array($x, $k); } else $H[$n]['kapali'][] = array($x, $k);
  }
  ksort($H, SORT_STRING); return $H;
}
function acr_para($t, $bos = '—') { $o = array(); foreach (mh_pbSirala($t) as $pb => $v) if ($v != 0) $o[] = av_h(mh_fmt($v, $pb)); return $o ? implode('<br>', $o) : '<span class="gri">' . $bos . '</span>'; }
function acr_tl($t, $KUR, $borc = false) { // birden cok para birimi ya da yalniz doviz varsa TL karsiligi (yalniz bilgi)
  $t = array_filter($t, function ($v) { return $v != 0; }); if (!$t || (count($t) === 1 && isset($t['TRY']))) return '';
  $n = 0; foreach ($t as $pb => $v) { $k = av_trlKarsilik($v, $pb, $KUR); if ($k === null) return ''; $n += $k; }
  if ($borc) return '<br><small class="gri">' . (count($t) > 1 ? ($n < 0 ? 'toplamda biz veririz ' : 'toplamda acenta verir ') : '') . '≈ ' . av_h(mh_fmt(abs($n), 'TRY')) . '</small>'; // yon ustte yazili, eksi isareti kafa karistirmasin
  return '<br><small class="gri">' . (count($t) > 1 ? 'toplamı ' : '') . '≈ ' . av_h(mh_fmt($n, 'TRY')) . '</small>';
}
function acr_borcHtml($t) { // + : onlar bize verecek, - : biz onlara verecegiz
  $o = array(); foreach (mh_pbSirala($t) as $pb => $v) if ($v != 0) $o[] = '<b class="' . ($v < 0 ? 'kirmizi' : 'yesil') . '">' . ($v < 0 ? 'Biz acentaya vereceğiz: ' : 'Acenta bize verecek: ') . av_h(mh_fmt(abs($v), $pb)) . '</b>';
  return $o ? implode('<br>', $o) : '<span class="gri">Borç yok</span>';
}
function acr_kart($H, $geriM, $csrf, $df) { // muhasebe ekranindaki "Dis acentalar" karti
  if (!$H) return '';
  $KUR = av_kurlar(); $o = '<div class="kart" id="acentalar"><h2>Dış acentalar <small class="gri">(iş verdiğimiz ve iş aldığımız acentalar)</small></h2>'
    . '<div class="tw"><table class="tbl nof"><thead><tr><th>Dış acenta</th><th>Verdiğimiz iş</th><th>Bizim komisyonumuz</th><th>Aldığımız iş</th><th>Acentanın komisyonu</th><th>Açık hesap</th></tr></thead><tbody>';
  foreach ($H as $h) {
    $tl = acr_tl($h['net'], $KUR, true);
    $o .= '<tr><td><a href="yonetim.php?a=muhasebe&amp;df=' . rawurlencode($h['ad']) . '"><b>' . av_h($h['ad']) . '</b></a>' . ($h['uyari'] ? '<br><small class="kirmizi">⚠ ' . $h['uyari'] . ' işte tutar eksik</small>' : '') . '</td><td>' . $h['ver'] . '</td><td class="sag2">' . acr_para($h['kver']) . acr_tl($h['kver'], $KUR)
      . '</td><td>' . $h['al'] . '</td><td class="sag2">' . acr_para($h['kal']) . acr_tl($h['kal'], $KUR) . '</td><td>' . acr_borcHtml($h['net']) . $tl . '</td></tr>';
  }
  $o .= '</tbody></table></div>';
  foreach ($H as $n => $h) {
    if (!$h['acik'] && !$h['kapali']) continue;
    $o .= '<details class="acd"' . ($df !== '' ? ' open' : '') . '><summary>▸ ' . av_h($h['ad']) . ' <small class="gri">– ' . count($h['acik']) . ' açık, ' . count($h['kapali']) . ' kapanmış iş</small></summary>';
    if ($h['acik']) {
      $o .= '<form method="post" action="yonetim.php" data-onay="' . av_h($h['ad']) . ': işaretlenen işlerin hesabı kapansın mı? (Para alışverişi yapıldıysa Tamam deyin.)"><input type="hidden" name="c" value="' . av_h($csrf) . '"><input type="hidden" name="islem" value="muh_acenta"><input type="hidden" name="v" value="1"><input type="hidden" name="geri" value="' . av_h($geriM) . '">'
        . '<div class="tw"><table class="tbl nof"><thead><tr><th>Seç</th><th>Tarih</th><th>Rez. no</th><th>İş</th><th>Ödeme</th><th>Misafirden alınan</th><th>Komisyon</th><th>Açık hesap</th></tr></thead><tbody>';
      foreach ($h['acik'] as $e) $o .= acr_satir($e[0], $e[1], true);
      $o .= '</tbody></table></div><div class="btns" style="margin:8px 0"><button class="btn kucuk" type="submit">Tik koyduklarımın hesabı kapandı</button> <button class="btn kucuk ikinci" type="submit" name="hepsi" value="1">Bu acentanın hepsi kapandı</button></div></form>';
      foreach ($h['acik'] as $e) if (acr_cevrilir($e[0], $e[1])) $o .= '<form id="cv-' . av_h($e[0]['token']) . '" method="post" action="yonetim.php" data-onay="' . av_h($e[0]['ref'] . ': bu işi bize ' . $h['ad'] . ' mi verdi? Tamam derseniz araçta ödenen para onların, hak ediş bizim sayılır.') . '"><input type="hidden" name="c" value="' . av_h($csrf) . '"><input type="hidden" name="islem" value="muh_acenta"><input type="hidden" name="v" value="1"><input type="hidden" name="cevir" value="' . av_h($e[0]['token']) . '"><input type="hidden" name="geri" value="' . av_h($geriM) . '"></form>';
    }
    if ($h['kapali']) {
      $o .= '<p class="ipucu" style="margin:8px 0 4px">Kapanan işler:</p><div class="tw"><table class="tbl nof"><thead><tr><th></th><th>Tarih</th><th>Rez. no</th><th>İş</th><th>Ödeme</th><th>Misafirden alınan</th><th>Komisyon</th><th>Hesap</th></tr></thead><tbody>';
      foreach ($h['kapali'] as $e) $o .= acr_satir($e[0], $e[1], false, $geriM, $csrf);
      $o .= '</tbody></table></div>';
    }
    $o .= '</details>';
  }
  return $o . '<p class="ipucu">“Bizim komisyonumuz” = misafirden alınan − acentaya verilen hak ediş. “Acentanın komisyonu” = misafirden alınan − bizim hak edişimiz. Komisyonu siz yazmazsınız, sistem hesaplar; para birimleri farklıysa Merkez Bankası döviz alış kuruyla TL yazar (sürücü sayfasıyla aynı kur, iş tamamlanınca sabitlenir). İş masrafları bu tabloya girmez. İş bize acentadan geldiyse işin satırındaki “İşi veren acenta” yazısına dokunup adını yazın.</p></div>';
}
function acr_satir($x, $k, $acik, $geriM = '', $csrf = '') {
  $t = $x['token']; $al = mh_alinan($x); $ver = $k['tur'] === 'ver';
  $h = '<tr><td class="hgc">' . ($acik ? '<input type="checkbox" class="acrk" name="' . ($ver ? 'va' : 'vb') . '[]" value="' . av_h($t) . '" aria-label="Seç">' . '<input type="hidden" name="' . ($ver ? 'ha' : 'hb') . '[]" value="' . av_h($t) . '">' : '<span class="yesil">✔</span>') . '</td>'
    . '<td><b>' . av_h(av_tarih($x['tarih'])) . '</b></td><td><a class="ref" href="sofor.php?k=' . av_h($t) . '" target="_blank" rel="noopener">' . av_h($x['ref']) . '</a></td><td>' . ($ver ? 'Biz verdik' : 'Biz aldık') . ($acik && acr_cevrilir($x, $k) ? '<br><button class="mini" type="submit" form="cv-' . av_h($t) . '">Bu işi onlar verdi</button>' : '') . '</td><td>' . mh_odemeHtml($x) . '</td>'
    . '<td class="sag2">' . ($al[0] > 0 ? av_h(mh_fmt($al[0], $al[1])) : '<span class="gri">0</span>') . '</td><td class="sag2">' . ($k['uyari'] !== '' ? '<small class="kirmizi">⚠ ' . $k['uyari'] . '</small>' : acr_para($k['kom'], '0') . '<br><small class="gri">' . ($ver ? 'bizim' : 'acentanın') . '</small>' . ($k['kur'] !== '' ? '<small class="gri acn">' . av_h($k['kur']) . '</small>' : '')) . '</td><td>';
  if ($acik) return $h . acr_borcHtml($k['borc']) . '</td></tr>';
  return $h . '<form method="post" action="yonetim.php" style="margin:0" data-onay="Bu işin acenta hesabı yeniden açılsın mı?"><input type="hidden" name="c" value="' . av_h($csrf) . '"><input type="hidden" name="islem" value="muh_acenta"><input type="hidden" name="v" value="0"><input type="hidden" name="geri" value="' . av_h($geriM) . '"><input type="hidden" name="' . ($ver ? 'va' : 'vb') . '[]" value="' . av_h($t) . '"><button class="mini" type="submit">Geri aç</button></form></td></tr>';
}
function acr_cevrilir($x, $k) { return $k['tur'] === 'ver' && trim((string)($x['tedarikci'] ?? '')) !== '' && acr_veren($x) === ''; } // "Dis firma" kutusuna isi BIZE veren acenta yazilmis olabilir
function acr_cevir($t) { // "Bu isi onlar verdi": tedarikci -> veren_ad, hakedis -> bizim hakedisimiz
  $x = is_string($t) && av_tokenOk($t) ? av_transfer($t) : null;
  if (!$x || ($x['durum'] ?? '') !== 'tamam' || !empty($x['partner']) || !empty($x['hesap_goruldu']) || !acr_cevrilir($x, array('tur' => 'ver'))) return '';
  $ad = trim((string)$x['tedarikci']); $tel = (string)($x['tedarikci_tel'] ?? ''); $x['tedarikci'] = ''; $x['tedarikci_tel'] = '';
  $x = acr_verenYaz($x, $ad, $tel); $x['veren_hak'] = (string)($x['hakedis'] ?? ''); $x['veren_hak_pb'] = mh_pb($x['hakedis_pb'] ?? AV_PB_VARSAYILAN); $x['hakedis'] = ''; $x = av_kurSabit($x);
  $x['guncelleme'] = date('c'); if (!av_kaydet($x)) return ''; av_iz('MUH acenta ' . $x['ref'] . ' isi veren: ' . $ad); return $x['ref'] . ' artık “' . $ad . ' bize verdi” olarak hesaplanıyor.';
}
function acr_kapat($gv) { // POST muh_acenta: va = bizim verdigimiz isler (hesap_goruldu), vb = bize verilen isler (veren_goruldu)
  $hepsi = $gv && !empty($_POST['hepsi']); $n = 0;
  foreach (array('a' => 'hesap_goruldu', 'b' => 'veren_goruldu') as $s => $alan) {
    $l = $_POST[($hepsi ? 'h' : 'v') . $s] ?? array(); if (!is_array($l)) continue; $gor = array();
    foreach ($l as $t) {
      if (!is_string($t) || !av_tokenOk($t) || isset($gor[$t])) continue; $gor[$t] = 1;
      $x = av_transfer($t); if (!$x || ($x['durum'] ?? '') !== 'tamam' || !empty($x['partner']) || empty($x[$alan]) !== (bool)$gv) continue;
      if ($s === 'b' && acr_veren($x) === '') continue;
      if ($gv) { $x[$alan] = date('c'); $x = av_kurSabit($x); } elseif ($alan === 'veren_goruldu') unset($x[$alan]); else $x[$alan] = '';
      $x['guncelleme'] = date('c'); if (av_kaydet($x)) $n++;
    }
  }
  return $n;
}

// ------------------------------------------------------------ muhasebe satirindaki "Isi veren acenta" kutusu
function acr_satirSec($a, $f) { // elle yazmak yok: kayitli acentalardan secilir (sahibin istegi 2027-01-01)
  $L = acr_liste(); if (!$L) return '<input type="text" name="veren_ad" form="' . $f . '" value="' . av_h($a) . '" list="dflist" maxlength="80" autocomplete="off" placeholder="Acenta adı" aria-label="İşi veren acenta">';
  $v = false; $o = ''; foreach ($L as $k) { $n = (string)($k['ad'] ?? ''); if ($n === '') continue; $s = $a !== '' && av_adN($n) === av_adN($a); $v = $v || $s; $o .= '<option value="' . av_h($n) . '"' . ($s ? ' selected' : '') . '>' . av_h($n) . '</option>'; }
  return '<select name="veren_ad" form="' . $f . '" aria-label="İşi veren acenta"><option value="">— acenta vermedi —</option>' . ($a !== '' && !$v ? '<option value="' . av_h($a) . '" selected>' . av_h($a) . ' (listede yok)</option>' : '') . $o . '</select>';
}
function acr_satirVeren($x, $pbSel) {
  $a = acr_veren($x); $f = 't-' . av_h($x['token']); $m = acr_masrafMetin($x); $e = $a !== '' ? acr_verenEksik($x) : '';
  return '<details class="acv"><summary>' . ($a === '' ? '<small>+ İşi veren acenta</small>' : '<small class="acvd">İşi veren: <b>' . av_h($a) . '</b>' . ($e !== '' ? '<br><span class="kirmizi">' . $e . '</span>' : '') . '</small>') . '</summary>'
    . acr_satirSec($a, $f)
    . ($a !== '' && acr_alan($x) !== '' ? '<small>Bizim hak edişimiz:</small><div class="tutar"><input type="text" inputmode="decimal" name="veren_hak" form="' . $f . '" value="' . av_h($x['veren_hak'] ?? '') . '" placeholder="0" aria-label="Bizim hak edişimiz">' . $pbSel('veren_hak_pb', mh_pb($x['veren_hak_pb'] ?? AV_PB_VARSAYILAN), $f) . '</div>'
      : '<small class="gri acn2">“Hak ediş” kutusuna bizim alacağımızı yazın; aradaki fark acentanın komisyonudur.</small>') . '</details>';
}
function acr_masrafMetin($x) { // "Side Transfer komisyonu 750 TL"
  if (acr_takasAl($x)) return '';
  $a = array(); $e = array(); foreach (mh_pbSirala(acr_komisyon($x)) as $pb => $v) { if ($v > 0) $a[] = mh_fmt($v, $pb); else $e[] = mh_fmt(-$v, $pb); }
  $h = acr_bizimHak($x); if (mh_odemeDurum($x) === 'acenta' && acr_verenEksik($x) === '' && acr_veren($x) !== '' && acr_karisik(mh_alinan($x), $h)) return acr_veren($x) . ' bize verecek ' . mh_fmt($h[0], $h[1]) . ($a && !$e ? ' (komisyonu ' . implode(' + ', $a) . ')' : '');
  if (!$a && !$e) return '';
  return acr_veren($x) . ($a ? ' komisyonu ' . implode(' + ', $a) . ($e ? ' − ' . implode(' − ', $e) : '') : ' bize verecek ' . implode(' + ', $e));
}
function acr_kalanTL($x, $h) { // muhasebe satirinda kalan birden cok para birimindeyse TL karsiligi (yalniz bilgi)
  $t = array(); foreach ($h as $pb => $v) $t[$pb] = $v['kalan']; $t = array_filter($t, function ($v) { return round($v, 2) != 0; });
  return count($t) > 1 ? acr_tl($t, av_kurIs($x)) : '';
}

// ------------------------------------------------------------ transfer formu
function acr_sec($hedefAd, $hedefTel, $secili) { // kayitli acentadan sec -> ad ve telefon dolar; elle yazma kutulari yalniz "Listede yok" secilince acilir (yonetim.php betigi)
  $L = acr_liste(); $k = acr_kayitli($secili); $n = av_adN($k ? $k['ad'] : $secili); $elle = $n !== '' && !$k;
  $o = '<label class="f"><span>Kayıtlı acentadan seç</span><select class="acrsec" data-ad="' . $hedefAd . '" data-tel="' . $hedefTel . '"><option value="">' . ($L ? '— yok —' : '— henüz kayıtlı acenta yok (üst menü: Acentalar) —') . '</option>';
  foreach ($L as $id => $a) $o .= '<option value="' . av_h($id) . '" data-ad="' . av_h($a['ad'] ?? '') . '" data-tel="' . av_h($a['tel'] ?? '') . '"' . ($n !== '' && av_adN($a['ad'] ?? '') === $n ? ' selected' : '') . '>' . av_h($a['ad'] ?? '') . '</option>';
  return $o . '<option value="elle"' . ($elle ? ' selected' : '') . '>Listede yok, elle yazacağım</option></select></label>';
}
function acr_formVerenUst($r = null) { // "Isi bize kim verdi": formun en ustunde. Argumansiz: yukarida gosterildi mi
  static $v = false; if ($r === null) return $v; $v = true;
  return '<h2>Bu işi bize bir dış acenta mı verdi? <small>(yalnız siz görürsünüz; işi kendimiz aldıysak “yok” kalsın)</small></h2>' . acr_sec('v_ad', 'v_tel', $r['veren_ad'] ?? '')
    . '<div class="iki">' . ym_fld('veren_ad', 'İşi veren acentanın adı', $r['veren_ad'] ?? '', 'text', 'id="v_ad" maxlength="80"') . ym_fld('veren_tel', 'Acentanın telefonu', $r['veren_tel'] ?? '', 'tel', 'id="v_tel" maxlength="24"') . '</div>';
}
function acr_formVeren($r) { // odeme bolumundeki aciklama ve ikinci hakedis kutusu
  $PB = array(); foreach (AV_PB as $k => $v) $PB[$k] = $k . ' ' . $v;
  return (acr_formVerenUst() ? '' : acr_formVerenUst($r))
    . '<p class="ipucu">Komisyon yazmanız gerekmez: ödeme tutarını ve hakedişi yazın, aradaki fark acentanın komisyonudur. Örnek: 2.000 TL − 1.250 TL = 750 TL. Biri € diğeri TL ise (50 € satış, 1.500 TL hakediş) sistem kuru kullanıp farkı TL yazar. İşi bize acenta verdiyse yukarıdaki hakediş <b>bizim alacağımızdır</b>; kendi sürücünüz görmez.</p>'
    . '<div id="v_hak"' . (acr_veren($r) !== '' && acr_alan($r) !== '' ? '' : ' hidden') . '><div class="tutar">' . ym_fld('veren_hak', 'Bizim hakedişimiz (bu işi ayrıca başka bir acentaya verdiğimiz için)', $r['veren_hak'] ?? '', 'text', 'inputmode="decimal" maxlength="12"') . ym_sel('veren_hak_pb', 'Para birimi', mh_pb($r['veren_hak_pb'] ?? AV_PB_VARSAYILAN), $PB) . '</div></div>'
    . '<p id="komHesap" class="ipucu acrh" data-kur="' . av_h(json_encode(array_intersect_key(av_kurIs($r) ?: array(), AV_PB))) . '" hidden></p>'
    . '<p class="ipucu">Misafir parayı acentaya ödediyse yukarıda ödeme tipini “Önceden ödendi” seçin; muhasebe acentanın bize ne vereceğini hesaplar.</p>';
}
function acr_adNot($yazilan = null, $kayitli = '') { // elle yazilan ad kayitli bir acentaya baglandiysa kaydet iletisinde soylenir
  static $n = ''; if ($yazilan === null) return $n;
  if (av_adN($yazilan) !== av_adN($kayitli)) $n .= ' Yazdığınız “' . $yazilan . '”, kayıtlı acenta “' . $kayitli . '” olarak kaydedildi; başka bir acentaysa önce Acentalar sayfasına ekleyin.'; return $n;
}
function acr_formOku($r, &$hata) { // yeni / kaydet
  $a = (string)($r['tedarikci'] ?? ''); if (($k = acr_kayitli($a)) !== null) { acr_adNot($a, $k['ad']); $r['tedarikci'] = $k['ad']; } // ad kayittaki gibi yazilir
  if (!isset($_POST['veren_ad'])) return $r;
  $h = mh_tutarHata(ym_in('veren_hak', 20), mh_pb(ym_in('veren_hak_pb', 3)), 'Bizim hakedişimiz'); if ($h !== '') $hata[] = $h;
  $a = ym_in('veren_ad', 80); $k = acr_kayitli($a); if ($k) acr_adNot($a, $k['ad']);
  $tel = ym_in('veren_tel', 24); if ($k && $tel !== '' && !av_telOk($tel)) $tel = ''; if ($tel !== '' && !av_telOk($tel)) $hata[] = 'İşi veren acentanın telefon numarası geçersiz.';
  if (ym_in('veren_ad', 80) === '' && $tel !== '') $hata[] = 'İşi veren acentanın adını da yazın (ya da telefonunu silin).';
  return acr_verenYaz($r, ym_in('veren_ad', 80), $tel);
}

// ------------------------------------------------------------ Acentalar sayfasi (Suruculer gibi)
function acr_post($islem) {
  $L = acr_liste(); $id = ym_in('id', 16);
  if ($islem === 'acentasil') {
    if (isset($L[$id])) { unset($L[$id]); acr_listeYaz($L); }
    ym_flash('Acenta listeden silindi (eski işlerdeki bilgiler korunur).'); ym_git('yonetim.php?a=acentalar');
  }
  $ad = ym_in('ad', 80); $tel = ym_in('tel', 24); $git = 'yonetim.php?a=acentalar' . (isset($L[$id]) ? '&id=' . $id : '');
  if (av_len($ad) < 2) { ym_flash('Acenta adı gerekli.', 'hata'); ym_git($git); }
  if ($tel !== '' && !av_telOk($tel)) { ym_flash('Telefon numarası geçersiz.', 'hata'); ym_git($git); }
  foreach ($L as $i => $a) if ((string)$i !== $id && av_adN($a['ad'] ?? '') === av_adN($ad)) { ym_flash('Bu adla kayıtlı bir acenta zaten var.', 'hata'); ym_git($git); }
  if (!isset($L[$id])) $id = bin2hex(random_bytes(8));
  $L[$id] = array('ad' => $ad, 'yetkili' => ym_in('yetkili', 80), 'tel' => $tel, 'not' => ym_in('not', 200));
  ym_flash(acr_listeYaz($L) ? 'Acenta kaydedildi.' : 'Kaydedilemedi, tekrar deneyin.', 'ok'); ym_git('yonetim.php?a=acentalar');
}
function acr_sayfa($csrf) {
  $L = acr_liste(); $id = isset($_GET['id']) && is_string($_GET['id']) ? $_GET['id'] : ''; if (!isset($L[$id])) $id = '';
  $d = ($id !== '' ? $L[$id] : array()) + array('ad' => '', 'yetkili' => '', 'tel' => '', 'not' => '');
  $gz = '<input type="hidden" name="c" value="' . av_h($csrf) . '"><input type="hidden" name="id" value="' . av_h($id) . '">';
  echo '<h1>Acentalar <small class="gri">– iş verdiğimiz ve iş aldığımız dış acentalar</small></h1><div class="kart">' . ($L ? '' : '<p class="gri">Henüz acenta eklenmedi.</p>');
  foreach ($L as $i => $a) echo '<div class="surucu"><div class="bil"><b>' . av_h($a['ad'] ?? '') . '</b><br><small>' . av_h(trim(implode(' · ', array_filter(array($a['yetkili'] ?? '', $a['tel'] ?? '', $a['not'] ?? ''))))) . '</small></div><a class="btn ikinci kucuk" href="yonetim.php?a=acentalar&amp;id=' . av_h($i) . '">Düzenle</a></div>';
  echo '</div><form class="kart form" method="post" action="yonetim.php"><h2>' . ($id !== '' ? 'Acentayı düzenle' : 'Yeni acenta ekle') . '</h2>' . $gz . '<input type="hidden" name="islem" value="acentakaydet">'
    . '<div class="iki">' . ym_fld('ad', 'Acenta adı', $d['ad'], 'text', 'required maxlength="80"') . ym_fld('tel', 'Telefon', $d['tel'], 'tel', 'maxlength="24"') . '</div>'
    . '<div class="iki">' . ym_fld('yetkili', 'Yetkili kişi (isteğe bağlı)', $d['yetkili'], 'text', 'maxlength="80"') . ym_fld('not', 'Not (IBAN vb., isteğe bağlı)', $d['not'], 'text', 'maxlength="200"') . '</div>'
    . '<p class="ipucu">Buraya kaydettiğiniz acentayı transfer formunda listeden seçersiniz; adı ve telefonu kendiliğinden dolar. Bu bilgileri yalnız siz görürsünüz.</p>'
    . '<div class="btns"><button class="btn" type="submit">Kaydet</button>' . ($id !== '' ? '<a class="btn ikinci" href="yonetim.php?a=acentalar">Yeni acenta ekle</a>' : '') . '</div></form>';
  if ($id !== '') echo '<form class="kart tehlike" method="post" action="yonetim.php" data-onay="Bu acenta listeden silinsin mi?">' . $gz . '<input type="hidden" name="islem" value="acentasil"><button class="btn sil" type="submit">Acentayı sil</button></form>';
}
