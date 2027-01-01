<?php
// "Donus ekle" (sahibin istegi 2027-01-01): tek yon isin donusu, bilgiler tek tek yazilmadan yeni bir rezervasyon olarak acilir; yalniz tarih ve saat girilir. yonetim.php yukler; tek basina acilinca bos sayfa verir.
// YENI kayit, "+ Yeni transfer" ile ayni alanlarla yazilir; eski kayit HIC DEGISMEZ. Yeni kaydin kendi rezervasyon numarasi vardir ve tek yondur (1/1): odemesi eski isle birlesmez, muhasebede ayri istir.
// Kopyalanan: misafir, telefonlar, WhatsApp adi, e-posta, dil, kisi, yolcular, ekstralar, arac turu, adres, konum, tutar, isi veren acenta. Nereden / nereye ve yon ters doner.
// Kopyalanmayan: surucu, plaka, odeme ve is isaretleri, hakedis, ucus, masraf, onay / tur isareti, partner, takas ve kopru alanlari (acikca yazilan listeden baska alan GECMEZ).
// Yeni kaydin tek ek alani donus_kaynak = eski isin rezervasyon no'su (listede "Donusu: ..." baglantisi ve cift kayit korumasi icin).
if (defined('AAV_DONUS')) return;
define('AAV_DONUS', 1);
const ADN_AYNEN = array('misafir', 'tel', 'wa_ad', 'tel2', 'eposta', 'dil', 'kisi', 'yolcular', 'ek', 'arac_turu', 'adres', 'konum_notu', 'bolge', 'otel', 'veren_ad', 'veren_tel');

function adn_gelen($r) { // isi baskasinin sistemi actiysa donusu de orasi acar: 'acenta' (partner uygulamasi) | 'kopru' (takas ortaginin paneli)
  $p = is_array($r['partner'] ?? null) ? $r['partner'] : array(); if (trim((string)($p['acenta'] ?? '')) !== '' || trim((string)($p['acenta_ad'] ?? '')) !== '') return 'acenta';
  return is_array($r['kopru'] ?? null) && ($r['kopru']['yon'] ?? '') === 'gelen' ? 'kopru' : '';
}
function adn_olur($r) {
  return is_array($r) && ($r['durum'] ?? '') !== 'iptal' && ($r['odeme_durum'] ?? '') !== 'noshow' && (int)($r['ayak_toplam'] ?? 1) < 2 && ($r['donus_kaynak'] ?? '') === '' // donusun donusu olmaz
    && trim((string)($r['nereden'] ?? '')) !== '' && trim((string)($r['nereye'] ?? '')) !== '' && adn_gelen($r) === '';
}
function adn_donusu($r) { // bu isten acilmis, iptal edilmemis donus kaydi
  static $I = null;
  if ($I === null) { $I = array(); foreach (av_tumu() as $x) if (is_array($x) && ($x['donus_kaynak'] ?? '') !== '' && ($x['durum'] ?? '') !== 'iptal') $I[(string)$x['donus_kaynak']][] = $x; }
  $o = null; foreach ($I[(string)($r['ref'] ?? '')] ?? array() as $x) if (($x['token'] ?? '') !== ($r['token'] ?? '') && (!$o || $x['tarih'] > $o['tarih'])) $o = $x;
  return $o;
}
function adn_dugme($r, $sinif = 'btn kucuk') { return '<a class="' . $sinif . '" style="background:#0d6b4b;color:#fff" href="yonetim.php?a=donus&amp;k=' . av_h($r['token']) . '" title="Aynı misafirin dönüşünü ekle: yalnız tarih ve saat yazılır">↩ Dönüş ekle</a>'; }
function adn_bagla($x) { return '<a class="yesil" href="yonetim.php?a=duzenle&amp;k=' . av_h($x['token']) . '">↩ Dönüşü: ' . av_h(av_tarih($x['tarih']) . (($x['saat'] ?? '') !== '' ? ' ' . $x['saat'] : '')) . '</a>'; }
function adn_liste($r, $sor) { // liste: biten ya da gunu gecmis tek yon iste dugme; donusu aciliysa ona baglanti. $sor: var olan "Donus sor" kutusu
  if (!adn_olur($r) || (($r['durum'] ?? '') !== 'tamam' && (string)$r['tarih'] >= date('Y-m-d'))) return $sor;
  $x = adn_donusu($r); return $x ? '<div style="margin:6px 0">' . adn_bagla($x) . '</div>' : $sor . '<div style="margin:6px 0">' . adn_dugme($r) . '</div>';
}
function adn_duzen($r) { // transferin kendi sayfasi, en ustteki dugmeler
  if (adn_olur($r)) { $x = adn_donusu($r); return adn_dugme($r, 'btn') . ($x ? ' <span style="align-self:center">' . adn_bagla($x) . '</span>' : ''); }
  $g = (int)($r['ayak_toplam'] ?? 1) < 2 && ($r['durum'] ?? '') !== 'iptal' ? adn_gelen($r) : ''; return $g === '' ? '' : '<span class="gri" style="align-self:center;font-size:13px">' . ($g === 'acenta' ? 'Dönüşü, işi açan acenta kendi uygulamasından ekler.' : 'Dönüşü, işi veren ortak kendi panelinden ekler.') . '</span>';
}
function adn_kayit($r, $d) { // eski is + yazilan tarih, saat, ucus, tutar => yeni kayit
  $n = array(); foreach (ADN_AYNEN as $a) if (array_key_exists($a, $r)) $n[$a] = $r[$a];
  $n += array('tel' => '', 'eposta' => '', 'dil' => 'tr', 'kisi' => 1, 'yolcular' => array(), 'arac_turu' => 'vito', 'bolge' => '', 'otel' => '');
  if (!isset($n['ek'])) $n['ek'] = array_values(array_filter(array_map(function ($e) { return is_array($e) && ($e['ad'] ?? '') !== '' ? $e['ad'] . ' × ' . (int)($e['adet'] ?? 1) : ''; }, (array)($r['ek_detay'] ?? array())))); // ek_detay (sitenin fiyatli kalemleri) gecmez: elle eklenen islerdeki gibi yalniz yazi
  $y = (string)($r['yon'] ?? 'gelis'); $n['yon'] = $y === 'gelis' ? 'gidis' : ($y === 'gidis' ? 'gelis' : $y);
  $n['nereden'] = $r['nereye']; $n['nereye'] = $r['nereden'];
  foreach (array('nereden_ll' => 'nereye_ll', 'nereye_ll' => 'nereden_ll') as $a => $b) if (array_key_exists($b, $r)) $n[$a] = $r[$b];
  if ($n['yon'] !== $y) { $n['karsilama'] = $n['yon'] === 'gelis'; $n['kaptan'] = false; if ($n['yon'] === 'gelis') $n['karsilama_tip'] = 'var'; } // karsilama yalniz havalimanindan aliste ("Gidis-donus ekle" ile ayni kural)
  else foreach (array('karsilama', 'kaptan', 'karsilama_tip') as $a) if (array_key_exists($a, $r)) $n[$a] = $r[$a];
  foreach (array('surucu_id', 'surucu_ad', 'surucu_tel', 'plaka', 'tedarikci', 'tedarikci_tel', 'hakedis') as $a) $n[$a] = '';
  if (trim((string)($n['veren_ad'] ?? '')) !== '') { $n['veren_hak'] = ''; $n['veren_hak_pb'] = $r['veren_hak_pb'] ?? AV_PB_VARSAYILAN; } else unset($n['veren_ad'], $n['veren_tel']);
  $z = date('c');
  return array_merge($n, $d, array('arac_tipi' => AV_ARAC[$n['arac_turu']] ?? '', 'hakedis_pb' => AV_PB_VARSAYILAN, 'odeme' => 'arac', 'odeme_durum' => 'bekliyor', 'durum' => 'bekliyor', 'ucus_saat' => '',
    'ref' => av_yeniRef(), 'token' => av_yeniToken(), 'ayak' => 1, 'ayak_toplam' => 1, 'rez_toplam' => null, 'kaynak' => 'manuel', 'olusturma' => $z, 'guncelleme' => $z, 'donus_kaynak' => (string)$r['ref']));
}
function adn_post() { // POST donus_ekle (giris ve c denetimi yonetim.php'de yapildi)
  $k = isset($_POST['k']) && is_string($_POST['k']) ? $_POST['k'] : ''; $r = av_tokenOk($k) ? av_transfer($k) : null;
  if (!$r) { ym_flash('Kayıt bulunamadı.', 'hata'); ym_git('yonetim.php'); }
  if (!adn_olur($r)) { ym_flash('Bu işe buradan dönüş eklenemez.', 'hata'); ym_git('yonetim.php?a=duzenle&k=' . $k); }
  $pb = ym_in('tahsil_pb', 3); $tu = ym_in('tahsil', 12); $hata = array();
  $d = array('tarih' => ym_in('tarih', 10), 'saat' => ym_in('saat', 5), 'ucus_no' => ym_in('ucus_no', 20), 'tahsil' => av_para($tu), 'tahsil_pb' => isset(AV_PB[$pb]) ? $pb : AV_PB_VARSAYILAN, 'not' => !empty($_POST['not_al']) ? (string)($r['not'] ?? '') : '');
  if (!ym_tarihOk($d['tarih'])) $hata[] = 'Dönüş tarihini yazın.'; elseif ($d['tarih'] < $r['tarih']) $hata[] = 'Dönüş tarihi gidişten (' . av_tarih($r['tarih']) . ') önce olamaz.';
  if (!ym_saatOk($d['saat'])) $hata[] = 'Saat geçersiz.';
  if ($tu !== '' && $d['tahsil'] === '') $hata[] = 'Tutar geçersiz (ör. 1500 veya 1500,50).';
  if ($hata) { $_SESSION['donus'] = array('k' => $k, 'tahsil' => $tu) + $d; ym_flash(implode(' ', $hata), 'hata'); ym_git('yonetim.php?a=donus&k=' . $k); }
  $x = adn_donusu($r); if ($x && $x['tarih'] === $d['tarih']) { ym_flash('Bu dönüş zaten eklenmiş (' . $x['ref'] . '), ikinci kez eklenmedi.'); ym_git('yonetim.php?a=duzenle&k=' . $x['token']); } // dugmeye iki kez basildi
  $n = adn_kayit($r, $d); $y = av_trYol($n['token']);
  if ($y === '' || !av_yaz($y, $n)) { ym_flash('Dönüş yazılamadı, tekrar deneyin.', 'hata'); ym_git('yonetim.php?a=donus&k=' . $k); }
  av_iz('DONUS ' . $r['ref'] . ' -> ' . $n['ref']);
  ym_flash('Dönüş eklendi: ' . $n['ref'] . ', ' . av_tarih($n['tarih']) . ($n['saat'] !== '' ? ' ' . $n['saat'] : '') . '. Yeni bir rezervasyon olarak listede.' . ($n['tarih'] < date('Y-m-d') ? ' Tarih geçmişte kaldığı için “Geçmiş” bölümünde görünür.' : ' Sürücüyü şimdi ya da sonra atayabilirsiniz.')); ym_git('yonetim.php?a=duzenle&k=' . $n['token']);
}
function adn_sayfa($csrf) {
  $k = isset($_GET['k']) && is_string($_GET['k']) ? $_GET['k'] : ''; $r = av_tokenOk($k) ? av_transfer($k) : null;
  if (!$r || !adn_olur($r)) { echo '<p class="geri"><a href="yonetim.php">← Transferler</a></p><div class="kart gri">' . ($r ? 'Bu işe buradan dönüş eklenemez.' : 'Kayıt bulunamadı.') . '</div>'; return; }
  $T = $_SESSION['donus'] ?? null; unset($_SESSION['donus']); $v = is_array($T) && ($T['k'] ?? '') === $k ? $T : array('tahsil' => $r['tahsil'] ?? '', 'tahsil_pb' => $r['tahsil_pb'] ?? AV_PB_VARSAYILAN);
  $n = adn_kayit($r, array('tarih' => '', 'saat' => '')); $x = adn_donusu($r); $s = function ($e, $d) { return trim((string)$d) === '' ? '' : '<div style="display:flex;gap:10px;padding:5px 0;border-top:1px solid #ece6f7"><span class="gri" style="flex:0 0 92px;font-size:14px">' . $e . '</span><b style="flex:1;min-width:0;overflow-wrap:anywhere">' . av_h($d) . '</b></div>'; };
  $pb = array(); foreach (AV_PB as $a => $b) $pb[$a] = $a . ' ' . $b;
  echo '<p class="geri"><a href="yonetim.php?a=duzenle&amp;k=' . av_h($k) . '">← ' . av_h($r['ref']) . '</a></p><h1>Dönüş ekle <small>' . av_h($r['misafir']) . '</small></h1>';
  if ($x) echo '<div class="flash hata">Bu işin dönüşü daha önce eklenmiş: ' . adn_bagla($x) . '. Yine de ikinci bir dönüş ekleyebilirsiniz.</div>';
  echo '<form method="post" action="yonetim.php" class="kart form"><input type="hidden" name="c" value="' . av_h($csrf) . '"><input type="hidden" name="islem" value="donus_ekle"><input type="hidden" name="k" value="' . av_h($k) . '">'
    . '<div class="ozet" style="font-size:16px"><b>' . av_h($n['nereden']) . ' → ' . av_h($n['nereye']) . '</b></div>'
    . '<div class="iki">' . ym_fld('tarih', 'Dönüş tarihi', $v['tarih'] ?? '', 'date', 'required min="' . av_h($r['tarih']) . '"') . ym_fld('saat', $n['yon'] === 'gidis' ? 'Otelden alınış saati' : ($n['yon'] === 'gelis' ? 'Uçağın iniş saati' : 'Alınış saati'), $v['saat'] ?? '', 'time') . '</div>'
    . '<div class="tutar">' . ym_fld('tahsil', 'Tutar (gidişten geldi)', $v['tahsil'] ?? '', 'text', 'inputmode="decimal" maxlength="12"') . ym_sel('tahsil_pb', 'Para birimi', $v['tahsil_pb'] ?? AV_PB_VARSAYILAN, $pb) . '</div>'
    . ym_fld('ucus_no', 'Uçuş numarası (isteğe bağlı)', $v['ucus_no'] ?? '', 'text', 'maxlength="20" autocapitalize="characters" autocomplete="off"')
    . (trim((string)($r['not'] ?? '')) !== '' ? '<label class="cb"><input type="checkbox" name="not_al" value="1"' . (($v['not'] ?? '') !== '' ? ' checked' : '') . '> <span>Şoför notunu da kopyala: <span class="gri">“' . av_h($r['not']) . '”</span></span></label>' : '')
    . '<div class="btns"><button class="btn" type="submit">Dönüşü oluştur</button><a class="btn ikinci" href="yonetim.php?a=duzenle&amp;k=' . av_h($k) . '">Vazgeç</a></div>'
    . '<h2 style="margin-top:18px">Gidişten kopyalanacak bilgiler</h2>'
    . $s('Misafir', $n['misafir'] . ' · ' . (int)$n['kisi'] . ' kişi') . $s('Telefon', ($n['tel'] ?? '') !== '' ? $n['tel'] : (($n['wa_ad'] ?? '') !== '' ? '@' . $n['wa_ad'] : '')) . $s('2. numara', $n['tel2'] ?? '') . $s('E-posta', $n['eposta'] ?? '')
    . $s('Yolcular', implode(', ', array_filter((array)$n['yolcular'], 'is_string'))) . $s('Araç', AV_ARAC[$n['arac_turu']] ?? '') . $s('Ekstralar', implode(', ', array_filter((array)$n['ek'], 'is_string'))) . $s('Adres', $n['adres'] ?? '') . $s('Konum', $n['konum_notu'] ?? '') . $s('İşi veren', $n['veren_ad'] ?? '')
    . '<p class="ipucu" style="margin-top:8px">Sürücü, ödeme ve hakediş kopyalanmaz. Gidiş kaydı ve hesabı değişmez.</p></form>';
}
