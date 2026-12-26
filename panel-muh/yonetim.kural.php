<?php
// Muhasebe duzeltmeleri (sahibin onayi 2026-12-26) – yonetim.php icin dogrulamali degisiklikler (panel-partner/degistir.php ile uygulanir).
//  1) "Odeme yok" / "No show" denen arac ici odemeli iste alinan tutar 0 sayilir; donus surucusu iki yonu topladiysa tamami onda gorunur
//  2) tik konan genel masraflar da "Hesap goruldu" ile kapanir   3) okunamayan tutar ("1500 abc") kaydi SILMEZ, uyarir; "1500 TL" okunur
//  4) secim / kaydedilmemis tutar varken 60 sn'lik yenileme bekler   5) Excel ve "Surucu bazinda" tablosu genel masraflari da icerir
//  7) "Hesap goruldu" dugmesi yalniz tikli satirda gorunur (tiksiz satirda basinca baska tikli isi kapatiyordu)
//  6) her iste odeme etiketi (muhasebeden duzeltilebilir). Onceden odenen / ilk transferde alinan islerin hesabi DEGISMEZ. Partner isleri yine disarida.
return array(
  // ---- tutar okuma
  array('eski' => <<<'A'
function mh_sayi($s) { // "10.000,50" / "10000.5" / "10 000" → float (negatif ve aşırı büyük değerler 0 sayılır)
  $s = trim(str_replace(array(' ', "\xC2\xA0"), '', (string)$s));
A
  , 'yeni' => <<<'A'
function mh_temiz($s) { // "1.500 TL" / "₺1500" / "1500.-" / "1,500" → yalnız rakamlar
  $s = str_replace(array(' ', "\xC2\xA0"), '', (string)$s); $b = '(TL|TRY|₺|L[İIi]RA|€|EURO?|\$|USD|DOLAR|£|GBP|POUND)';
  $s = (string)preg_replace(array('/^' . $b . '/iu', '/' . $b . '$/iu', '/[.,]-$/u'), '', $s);
  return preg_match('/^\d{1,3}(,\d{3})+(\.\d{1,2})?$/', $s) ? str_replace(',', '', $s) : $s;
}
function mh_yaziPb($s) { // kutuya yazılan para birimi (yoksa '')
  foreach (array('EUR' => '/€|EUR/iu', 'USD' => '/\$|USD|DOLAR/iu', 'GBP' => '/£|GBP|POUND/iu', 'TRY' => '/₺|TL|TRY|L[İIi]RA/iu') as $pb => $d) if (preg_match($d, (string)$s)) return $pb;
  return '';
}
function mh_tutarHata($s, $pb, $ad) { // yazılan tutar okunamıyorsa uyarı metni, sorun yoksa ''
  if (trim((string)$s) === '') return '';
  $y = mh_yaziPb($s);
  if ($y !== '' && $y !== $pb) return $ad . ' “' . $s . '”: yazdığınız para birimi ile yandaki kutuda seçili olan (' . AV_PB[$pb] . ') farklı.';
  return (mh_sayi($s) > 0 || preg_match('/^0+([.,]0+)?$/', mh_temiz($s))) ? '' : $ad . ' “' . $s . '” okunamadı; yalnız rakam yazın (ör. 1500 veya 1500,50).';
}
function mh_sayi($s) { // "10.000,50" / "10000.5" / "10 000" → float (negatif ve aşırı büyük değerler 0 sayılır)
  $s = mh_temiz($s);
A
  ),
  // ---- alinan tutar: odeme durumuna gore
  array('eski' => <<<'A'
function mh_satir($r) { // bir işin hesabı: pb => [al, hk, ms, kalan]
A
  , 'yeni' => <<<'A'
function mh_odemeDurum($r) { // araçta ödemeli iş: alindi | yok | noshow | '' (bildirilmedi); diğerleri: ilk | once
  $o = (string)($r['odeme'] ?? 'arac'); if ($o !== 'arac' && $o !== '') return $o === 'ilk' ? 'ilk' : 'once';
  if (($r['odeme_durum'] ?? '') === 'noshow') return 'noshow';
  $s = $r['surucu_odeme'] ?? ''; return ($s === 'alindi' || $s === 'yok') ? $s : '';
}
const MH_ODEME = array('alindi' => 'Ödeme alındı', 'yok' => 'Ödeme yok', 'noshow' => 'No show', '' => 'Bildirilmedi', 'ilk' => 'İlk transferde alındı', 'once' => 'Önceden ödendi');
function mh_alinan($r) { // hesaba giren tutar: [tutar, pb, 1. transferden gelen]. "Ödeme yok" / "No show" → 0
  $t = mh_sayi($r['tahsil'] ?? ''); $pb = mh_pb($r['tahsil_pb'] ?? AV_PB_VARSAYILAN); $d = mh_odemeDurum($r);
  if ($d === 'yok' || $d === 'noshow') return array(0.0, $pb, '');
  if ($d === 'alindi' && (int)($r['ayak'] ?? 1) > 1 && function_exists('av_tahsilGoster')) { // 1. yönde alınmadıysa 2. yönün sürücüsü ikisini birden toplar (voucher ile aynı)
    $g = av_tahsilGoster($r);
    if (is_array($g) && !empty($g['toplam']) && mh_sayi((string)($g['tutar'] ?? '')) > $t) return array(mh_sayi((string)$g['tutar']), mh_pb($g['pb'] ?? $pb), mh_fmt(mh_sayi((string)($g['onceki'] ?? '')), mh_pb($g['pb'] ?? $pb)));
  }
  return array($t, $pb, '');
}
function mh_odemeHtml($r, $form = '') { // ödeme etiketi; $form verilirse araçta ödemeli işte düzeltilebilir kutu
  $d = mh_odemeDurum($r); $renk = $d === 'alindi' ? '#14753c' : ($d === 'yok' || $d === 'noshow' ? '#c0392b' : '#5a4c79');
  if ($form !== '' && $d !== 'ilk' && $d !== 'once') {
    $o = '<select name="mh_odeme" form="' . av_h($form) . '" aria-label="Ödeme durumu" class="mhod" style="color:' . $renk . '">';
    foreach (MH_ODEME as $k => $e) if ($k !== 'ilk' && $k !== 'once' && ($k !== '' || $d === '')) $o .= '<option value="' . $k . '"' . ($k === $d ? ' selected' : '') . '>' . $e . '</option>';
    $o .= '</select>';
  } else $o = '<b style="color:' . $renk . '">' . MH_ODEME[$d] . '</b>';
  $al = mh_alinan($r);
  if (($d === 'yok' || $d === 'noshow') && mh_sayi($r['tahsil'] ?? '') > 0) $o .= '<br><small class="kirmizi">tutar hesaba katılmadı</small>';
  elseif ($d === '' && $al[0] > 0) $o .= '<br><small class="gri">alındı sayılıyor</small>';
  if ($al[2] !== '') $o .= '<br><small class="gri mhnt">1. transferin ' . av_h($al[2]) . ' tutarı dahil: ' . av_h(mh_fmt($al[0], $al[1])) . '</small>';
  return $o;
}
function mh_satir($r) { // bir işin hesabı: pb => [al, hk, ms, kalan]
A
  ),
  array('eski' => <<<'A'
  if (($r['tahsil'] ?? '') !== '') $ekle($r['tahsil_pb'] ?? AV_PB_VARSAYILAN, 'al', mh_sayi($r['tahsil']));
A
  , 'yeni' => <<<'A'
  $al = mh_alinan($r); if (($r['tahsil'] ?? '') !== '' || $al[0] > 0) $ekle($al[1], 'al', $al[0]);
A
  ),
  // ---- genel masraf suzgeci (ekran + Excel ortak)
  array('eski' => <<<'A'
function ym_partnerRozet($r, $detay = false) {
A
  , 'yeni' => <<<'A'
function mh_genelSuz($d1, $d2, $sf, $df) { // ekrandaki süzgece uyan genel masraflar (dış firma / dış acenta görünümünde yok)
  $o = array(); if ($sf === '_tanimsiz' || $df !== '') return $o;
  foreach (mh_genelOku() as $g) {
    if (!is_array($g) || ($d1 !== '' && ($g['tarih'] ?? '') < $d1) || ($d2 !== '' && ($g['tarih'] ?? '') > $d2)) continue;
    if ($sf !== '' && av_adN($g['surucu'] ?? '') !== av_adN($sf)) continue;
    $o[] = $g;
  }
  return $o;
}
function ym_partnerRozet($r, $detay = false) {
A
  ),
  // ---- hesap goruldu: tikli genel masraflar da
  array('eski' => <<<'A'
      ym_flash($n > 0 ? ($gv ? $n . ' iş için hesap görüldü; işler sürücü panelindeki “Tamamlanan işler”den kaldırıldı ve açık bakiyeden düşüldü.' : $n . ' işin hesabı yeniden açıldı; sürücü panelinde tekrar görünür.') : 'İşlem yapılacak iş bulunamadı.', $n > 0 ? 'ok' : 'hata');
A
  , 'yeni' => <<<'A'
      $ng = 0; $gi = array(); // tik konan genel masraflar da aynı anda kapanır
      if ($gv && isset($_POST['gg']) && is_array($_POST['gg'])) foreach ($_POST['gg'] as $z1) if (is_string($z1) && preg_match('/^[a-f0-9]{1,16}$/', $z1)) $gi[$z1] = 1;
      if ($gi) {
        $g = mh_genelOku();
        foreach ($g as $i2 => $x) if (isset($gi[$x['id'] ?? '-']) && empty($x['hesap_goruldu'])) { $g[$i2]['hesap_goruldu'] = date('c'); $ng++; }
        if ($ng > 0 && !mh_genelYaz($g)) { ym_flash(($n > 0 ? $n . ' işin hesabı görüldü ama ' : '') . 'genel masraflar kaydedilemedi; onları tekrar deneyin.', 'hata'); ym_git($hedef); }
      }
      if ($n > 0) ym_flash($gv ? $n . ' iş' . ($ng > 0 ? ' ve ' . $ng . ' genel masraf' : '') . ' için hesap görüldü; işler sürücü panelindeki “Tamamlanan işler”den kaldırıldı ve açık bakiyeden düşüldü.' : $n . ' işin hesabı yeniden açıldı; sürücü panelinde tekrar görünür.');
      elseif ($ng > 0) ym_flash($ng . ' genel masraf için hesap görüldü; açık bakiyeden düşüldü.');
      else ym_flash('İşlem yapılacak iş bulunamadı.', 'hata');
A
  ),
  // ---- tutar / masraf kaydi: okunamayan yazi kaydi silmez
  array('eski' => <<<'A'
      if ($islem === 'muh_genel') {
        $tu = mh_sayi(
A
  , 'yeni' => <<<'A'
      if ($islem === 'muh_genel') {
        $hy = mh_tutarHata(ym_in('tutar', 20), mh_pb(ym_in('pb', 3)), 'Tutar'); if ($hy !== '') { ym_flash($hy . ' Masraf eklenmedi.', 'hata'); ym_git($hedef); }
        $tu = mh_sayi(
A
  ),
  array('eski' => <<<'A'
    if ($islem === 'muh_tutar') {
A
  , 'yeni' => <<<'A'
    if ($islem === 'muh_tutar') {
      $hy = trim(mh_tutarHata(ym_in('tahsil', 20), mh_pb(ym_in('tahsil_pb', 3)), 'Alınan') . ' ' . mh_tutarHata(ym_in('hakedis', 20), mh_pb(ym_in('hakedis_pb', 3)), 'Hak ediş'));
      if ($hy !== '') { ym_flash($r['ref'] . ' – ' . $hy . ' Kaydedilmedi, eski tutarlar duruyor.', 'hata'); ym_git($hedef); }
      $od = ym_in('mh_odeme', 10); $odE = mh_odemeDurum($r); // ödeme etiketi muhasebeden düzeltildiyse
      if (in_array($od, array('alindi', 'yok', 'noshow'), true) && $od !== $odE && !in_array($odE, array('ilk', 'once'), true)) {
        if ($od === 'noshow') $r['odeme_durum'] = 'noshow';
        else {
          if (($r['odeme_durum'] ?? '') === 'noshow') $r['odeme_durum'] = $od === 'alindi' ? 'tamam' : 'bekliyor';
          if (($r['surucu_odeme'] ?? '') !== $od) { $r['surucu_odeme'] = $od; $r['surucu_odeme_zaman'] = date('c'); $r['surucu_odeme_kaynak'] = 'muhasebe'; }
        }
        av_iz('MUH odeme ' . $r['ref'] . ' ' . $odE . ' > ' . $od);
      }
A
  ),
  array('eski' => <<<'A'
      ym_flash($r['ref'] . ' tutarları güncellendi.');
A
  , 'yeni' => <<<'A'
      ym_flash($r['ref'] . ' tutarları güncellendi.' . ($r['tahsil'] !== '' && in_array(mh_odemeDurum($r), array('yok', 'noshow'), true) ? ' Ödeme durumu “' . MH_ODEME[mh_odemeDurum($r)] . '” olduğu için alınan tutar hesaba katılmıyor.' : ''));
A
  ),
  array('eski' => <<<'A'
    } elseif ($islem === 'muh_masraf') {
A
  , 'yeni' => <<<'A'
    } elseif ($islem === 'muh_masraf') {
      $hy = mh_tutarHata(ym_in('tutar', 20), mh_pb(ym_in('pb', 3)), 'Masraf'); if ($hy !== '') { ym_flash($hy . ' Masraf eklenmedi.', 'hata'); ym_git($hedef); }
A
  ),
  // ---- Excel: odeme sutunu + genel masraflar + ekrandakiyle ayni toplamlar
  array('eski' => <<<'A'
    array('Alınan', 16, 's'), array('Araç hak edişi', 16, 's'), array('Masraflar', 34, 's'),
A
  , 'yeni' => <<<'A'
    array('Ödeme', 22, 's'), array('Alınan', 16, 's'), array('Araç hak edişi', 16, 's'), array('Masraflar', 34, 's'),
A
  ),
  array('eski' => <<<'A'
  $hh = array();
  foreach ($liste as $x) {
    $h = mh_satir($x); $hh[] = $h;
A
  , 'yeni' => <<<'A'
  $hh = array('AÇIK' => array(), 'GÖRÜLEN' => array(), 'TOPLAM' => array());
  foreach ($liste as $x) {
    $h = mh_satir($x); $hh['TOPLAM'][] = $h; $hh[empty($x['hesap_goruldu']) ? 'AÇIK' : 'GÖRÜLEN'][] = $h;
A
  ),
  array('eski' => <<<'A'
$x['saat'] ?? '', $x['ref'], $x['surucu_ad'], implode(' + ', $al),
A
  , 'yeni' => <<<'A'
$x['saat'] ?? '', $x['ref'], $x['surucu_ad'], MH_ODEME[mh_odemeDurum($x)], implode(' + ', $al),
A
  ),
  array('eski' => <<<'A'
  $tp = mh_pbSirala(mh_topla($hh)); $satir[] = array('', '', '', '', '', '', '', '', '');
  foreach ($tp as $pb => $v) $satir[] = array('', '', 'TOPLAM ' . $pb, '', mh_fmt($v['al'], $pb), mh_fmt($v['hk'], $pb), mh_fmt($v['ms'], $pb), mh_fmt($v['al'] - $v['hk'] - $v['ms'], $pb), '');
A
  , 'yeni' => <<<'A'
  $gmT = array('AÇIK' => array(), 'GÖRÜLEN' => array(), 'TOPLAM' => array()); $gen = mh_genelSuz($d1, $d2, $sf, $df);
  if ($gen) $satir[] = array('', '', '', '', '', '', '', '', '', '');
  foreach ($gen as $g) { // genel masraflar: ekrandaki bakiyeyle aynı olsun
    $pb = mh_pb($g['pb'] ?? AV_PB_VARSAYILAN); $tu = mh_sayi($g['tutar'] ?? 0); $gz = !empty($g['hesap_goruldu']) ? strtotime($g['hesap_goruldu']) : false;
    foreach (array('TOPLAM', empty($g['hesap_goruldu']) ? 'AÇIK' : 'GÖRÜLEN') as $k) $gmT[$k][$pb] = ($gmT[$k][$pb] ?? 0) + $tu;
    $satir[] = array(ym_tarihOk($g['tarih'] ?? '') ? (int)(strtotime($g['tarih'] . ' 00:00:00 UTC') / 86400) + 25569 : '', '', 'Genel masraf', $g['surucu'] ?? '', '', '', '', ($g['ad'] ?? '') . ' ' . mh_fmt($tu, $pb), mh_fmt(-$tu, $pb), $gz ? date('d.m.Y', $gz) : '');
  }
  $satir[] = array('', '', '', '', '', '', '', '', '', '');
  foreach ($hh as $k => $h1) {
    $tp = mh_topla($h1); foreach ($gmT[$k] as $pb => $v) { if (!isset($tp[$pb])) $tp[$pb] = array('al' => 0, 'hk' => 0, 'ms' => 0, 'gm' => 0); $tp[$pb]['gm'] = $v; }
    foreach (mh_pbSirala($tp) as $pb => $v) $satir[] = array('', '', $k . ' ' . $pb, '', '', mh_fmt($v['al'], $pb), mh_fmt($v['hk'], $pb), $v['gm'] > 0 ? 'iş ' . mh_fmt($v['ms'], $pb) . ' + genel ' . mh_fmt($v['gm'], $pb) : mh_fmt($v['ms'], $pb), mh_fmt($v['al'] - $v['hk'] - $v['ms'] - $v['gm'], $pb), '');
  }
A
  ),
  // ---- ekran: genel masraflar (ayni suzgec) + surucu basina acik genel masraf
  array('eski' => <<<'A'
  foreach (mh_genelOku() as $g) {
    if ($d1 !== '' && ($g['tarih'] ?? '') < $d1) continue; if ($d2 !== '' && ($g['tarih'] ?? '') > $d2) continue;
    if ($sf === '_tanimsiz' || $df !== '') continue;
    if ($sf !== '' && av_adN($g['surucu'] ?? '') !== av_adN($sf)) continue;
A
  , 'yeni' => <<<'A'
  $genS = array(); $genSAd = array(); // sürücü adına göre açık genel masraflar ("Sürücü bazında" tablosu)
  foreach (mh_genelSuz($d1, $d2, $sf, $df) as $g) {
    if (empty($g['hesap_goruldu'])) { $gn = av_adN($g['surucu'] ?? ''); $pb = mh_pb($g['pb'] ?? AV_PB_VARSAYILAN); $genSAd[$gn] = $g['surucu'] ?? ''; $genS[$gn][$pb] = ($genS[$gn][$pb] ?? 0) + mh_sayi($g['tutar'] ?? 0); }
A
  ),
  array('eski' => <<<'A'
$gr[$kk]['h'][] = $hes[$x['token']]; }
  ksort($gr);
A
  , 'yeni' => <<<'A'
$gr[$kk]['h'][] = $hes[$x['token']]; $grN[av_adN($x['surucu_ad'] ?? '')] = $kk; }
  foreach ($genS as $gn => $gm1) { // genel masraf ilgili sürücünün satırına; bağlı değilse ayrı satıra
    $gn = (string)$gn; $kk = ($gn !== '' && isset($grN[$gn])) ? $grN[$gn] : "\xFF" . $gn;
    if (!isset($gr[$kk])) $gr[$kk] = array('ad' => $gn === '' ? 'Sürücüye bağlı olmayan masraflar' : $genSAd[$gn], 'n' => 0, 'h' => array());
    $gr[$kk]['gm'] = $gm1;
  }
  ksort($gr, SORT_STRING);
A
  ),
  array('eski' => <<<'A'
<th>Hak ediş</th><th>Masraf</th><th>Kalan</th><th>Kalan (TL)</th></tr></thead><tbody>
    <?php foreach ($gr as $g): $tt = mh_pbSirala(mh_topla($g['h'])); if (!$tt) $tt = array(AV_PB_VARSAYILAN => array('al' => 0, 'hk' => 0, 'ms' => 0)); foreach ($tt as $pb => $v): $kal = $v['al'] - $v['hk'] - $v['ms']; ?>
A
  , 'yeni' => <<<'A'
<th>Hak ediş</th><th>İş masrafı</th><th>Genel masraf</th><th>Kalan</th><th>Kalan (TL)</th></tr></thead><tbody>
    <?php foreach ($gr as $g): $tt = mh_topla($g['h']); foreach (($g['gm'] ?? array()) as $pb => $v) { if (!isset($tt[$pb])) $tt[$pb] = array('al' => 0, 'hk' => 0, 'ms' => 0, 'gm' => 0); $tt[$pb]['gm'] = $v; } $tt = mh_pbSirala($tt);
      if (!$tt) $tt = array(AV_PB_VARSAYILAN => array('al' => 0, 'hk' => 0, 'ms' => 0, 'gm' => 0)); foreach ($tt as $pb => $v): $kal = $v['al'] - $v['hk'] - $v['ms'] - $v['gm']; ?>
A
  ),
  array('eski' => <<<'A'
<td class="sag2"><?= av_h(mh_fmt($v['ms'], $pb)) ?></td><td class="sag2"><b class=
A
  , 'yeni' => <<<'A'
<td class="sag2"><?= av_h(mh_fmt($v['ms'], $pb)) ?></td><td class="sag2"><?= av_h(mh_fmt($v['gm'], $pb)) ?></td><td class="sag2"><b class=
A
  ),
  // ---- ekran: aciklama, onay metni, odeme sutunu
  array('eski' => <<<'A'
Her para birimi kendi içinde hesaplanır;
A
  , 'yeni' => <<<'A'
“Ödeme yok” ve “No show” işlerde alınan tutar sayılmaz. Her para birimi kendi içinde hesaplanır;
A
  ),
  array('eski' => <<<'A'
data-onay="Seçilen işlerin hesabı görüldü olarak işaretlensin mi? Sürücü panelindeki Tamamlanan işlerden kalkar."
A
  , 'yeni' => <<<'A'
data-onay="Tik koyduğunuz işlerin (ve tik koyduğunuz genel masrafların) hesabı görüldü olarak işaretlensin mi? İşler sürücü panelindeki Tamamlanan işlerden kalkar."
A
  ),
  array('eski' => <<<'A'
id="muhtbl"><thead><tr><th>Hesap görüldü</th><th>Tarih</th><th>Saat</th><th>Rez. no</th><th>Sürücü</th>
A
  , 'yeni' => <<<'A'
id="muhtbl"><thead><tr><th>Hesap görüldü</th><th>Tarih</th><th>Saat</th><th>Rez. no</th><th>Sürücü</th><th>Ödeme</th>
A
  ),
  array('eski' => <<<'A'
<?= $tanimli($x) ? '' : ' <small class="gri">(dış acenta)</small>' ?></td>
A
  , 'yeni' => <<<'A'
<?= $tanimli($x) ? '' : ' <small class="gri">(dış acenta)</small>' ?></td>
      <td><?= mh_odemeHtml($x, 't-' . $t) ?></td>
A
  ),
  array('eski' => <<<'A'
Alınan tutarı ve araç hak edişini doğrudan satırda düzeltip “Kaydet”e basın.
A
  , 'yeni' => <<<'A'
Alınan tutarı, araç hak edişini ve ödeme durumunu doğrudan satırda düzeltip “Kaydet”e basın. “Hesap görüldü” düğmesi, işe tik koyunca çıkar.
A
  ),
  array('eski' => <<<'A'
id="muhtblg"><thead><tr><th>Seç</th><th>Hesap görüldü</th><th>Tarih</th><th>Saat</th><th>Rez. no</th><th>Sürücü</th>
A
  , 'yeni' => <<<'A'
id="muhtblg"><thead><tr><th>Seç</th><th>Hesap görüldü</th><th>Tarih</th><th>Saat</th><th>Rez. no</th><th>Sürücü</th><th>Ödeme</th>
A
  ),
  array('eski' => <<<'A'
      <td><b><?= av_h(($x['surucu_ad'] ?? '') !== '' ? $x['surucu_ad'] : '—') ?></b></td>
A
  , 'yeni' => <<<'A'
      <td><b><?= av_h(($x['surucu_ad'] ?? '') !== '' ? $x['surucu_ad'] : '—') ?></b></td><td><?= mh_odemeHtml($x) ?></td>
A
  ),
  array('eski' => <<<'A'
<input type="checkbox" class="gmk" data-g=
A
  , 'yeni' => <<<'A'
<input type="checkbox" class="gmk" name="gg[]" form="fh" value="<?= av_h($g['id'] ?? '') ?>" data-g=
A
  ),
  // ---- "Hesap goruldu" dugmeleri tik konana kadar gizli kalsin (.btn{display} hidden'i eziyordu: tiksiz satirda basinca BASKA tikli is kapaniyordu)
  array('eski' => <<<'A'
.hgk{width:20px;height:20px;cursor:pointer}
A
  , 'yeni' => <<<'A'
.hgk{width:20px;height:20px;cursor:pointer}.btn.hgb[hidden],#hgtop[hidden],#hgtopg[hidden]{display:none}.gmk,.hgk2{width:20px;height:20px;cursor:pointer}select.mhod{width:132px;padding:6px 4px;font-size:13px;font-weight:700}.mhnt{display:inline-block;max-width:132px;white-space:normal}
A
  ),
  // ---- tarayici: 60 sn yenileme secim/yazi varken bekler; sayac genel masraflari da sayar
  array('eski' => <<<'A'
      if(document.querySelector('.hz.kay,.hzs.h'))return;
A
  , 'yeni' => <<<'A'
      if(document.getElementById('secozet')&&[].some.call(document.querySelectorAll('input,select'),function(x){if(x.type==='hidden')return false;if(x.type==='checkbox')return x.checked!==x.defaultChecked;if(x.tagName==='SELECT'){var d=[].findIndex.call(x.options,function(o){return o.defaultSelected});return x.selectedIndex!==(d<0?0:d)}return x.value!==x.defaultValue}))return; /* muhasebede tik ya da kaydedilmemiş yazı varsa yenileme */
      if(document.querySelector('.hz.kay,.hzs.h'))return;
A
  ),
  array('eski' => <<<'A'
  (function(){var ks=[].slice.call(document.querySelectorAll('.hgk')),top=document.getElementById('hgtop'),n=document.getElementById('hgn');if(!ks.length)return;
A
  , 'yeni' => <<<'A'
  (function(){var ks=[].slice.call(document.querySelectorAll('.hgk')),gm=[].slice.call(document.querySelectorAll('.gmk')),top=document.getElementById('hgtop'),n=document.getElementById('hgn');if(!ks.length)return;
A
  ),
  array('eski' => <<<'A'
if(b)b.hidden=!k.checked;if(k.checked)c++});if(top){top.hidden=!c;n.textContent=c}}
    ks.forEach(function(k){k.addEventListener('change',g)});g();
A
  , 'yeni' => <<<'A'
if(b)b.hidden=!k.checked;if(k.checked)c++});gm.forEach(function(k){if(k.checked)c++});if(top){top.hidden=!c;n.textContent=c}}
    ks.concat(gm).forEach(function(k){k.addEventListener('change',g)});g();
A
  ),
);
