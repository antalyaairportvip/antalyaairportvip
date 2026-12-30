<?php
// yonetim.php (sahibin istegi 2026-12-30): EFT / kredi karti odemesi, dis acenta hesabi (verdigimiz / aldigimiz isler, komisyon), kayitli Acentalar, odeme kutusu surucuyle birlikte degisir,
// donusu kayitli misafire "Donus sor" cikmaz. Islevler aav-cari.php'de. Yeni alan kullanilmayan kayitlarda tutarlar ve Excel DEGISMEZ. panel-muh, panel-noshow, panel-reklam ve panel-tel2'den SONRA.
return array(
array('eski' => <<<'KURAL'
require_once __DIR__ . '/aav-excel.php'; // liste süzgeci
KURAL,
'yeni' => <<<'KURAL'
require_once __DIR__ . '/aav-cari.php'; // dış acentalar, EFT / kart ödemesi (panel-cari 2026-12-30)
require_once __DIR__ . '/aav-excel.php'; // liste süzgeci
KURAL),
array('eski' => <<<'KURAL'
  $o = (string)($r['odeme'] ?? 'arac'); if ($o !== 'arac' && $o !== '') return $o === 'ilk' ? 'ilk' : 'once';
  if (($r['odeme_durum'] ?? '') === 'noshow') return 'noshow';
KURAL,
'yeni' => <<<'KURAL'
  $o = (string)($r['odeme'] ?? 'arac'); $of = acr_ofis($r); // eft | kart | acenta: para sürücüde değil
  if ($o !== 'arac' && $o !== '') return $o === 'ilk' ? 'ilk' : ($of !== '' ? $of : (acr_veren($r) !== '' ? 'acenta' : 'once'));
  if (($r['odeme_durum'] ?? '') === 'noshow') return 'noshow';
  if ($of !== '') return $of;
KURAL),
array('eski' => <<<'KURAL'
'ilk' => 'İlk transferde alındı', 'once' => 'Önceden ödendi');
KURAL,
'yeni' => <<<'KURAL'
'ilk' => 'İlk transferde alındı', 'once' => 'Önceden ödendi') + ACR_OFIS;
KURAL),
array('eski' => <<<'KURAL'
$renk = $d === 'alindi' ? '#14753c' : ($d
KURAL,
'yeni' => <<<'KURAL'
$renk = $d === 'alindi' || isset(ACR_OFIS[$d]) ? '#14753c' : ($d
KURAL),
array('eski' => <<<'KURAL'
  if ($form !== '' && $d !== 'ilk' && $d !== 'once') {
KURAL,
'yeni' => <<<'KURAL'
  if ($form !== '' && $d !== 'ilk') {
KURAL),
array('eski' => <<<'KURAL'
    foreach (MH_ODEME as $k => $e) if ($k !== 'ilk' && $k !== 'once' && ($k !== '' || $d === '')) $o .= '<option value="' . $k . '"' . ($k === $d ? ' selected' : '') . '>' . $e . '</option>';
KURAL,
'yeni' => <<<'KURAL'
    foreach (acr_odemeSec($r) as $k) $o .= '<option value="' . $k . '"' . ($k === $d ? ' selected' : '') . '>' . MH_ODEME[$k] . '</option>';
KURAL),
array('eski' => <<<'KURAL'
$o .= '<br><small class="gri">alındı sayılıyor</small>';
KURAL,
'yeni' => <<<'KURAL'
$o .= '<br><small class="gri">alındı sayılıyor</small>';
  if ($form !== '') $o .= acr_soruHtml($r);
  if ($d === 'eft' || $d === 'kart') $o .= '<br><small class="gri">para bizim hesapta, sürücüde değil</small>'; elseif ($d === 'acenta') $o .= '<br><small class="gri">para acentada</small>';
KURAL),
array('eski' => <<<'KURAL'
  foreach ($o as $pb => $v) $o[$pb]['kalan'] = $v['al'] - $v['hk'] - $v['ms'];
KURAL,
'yeni' => <<<'KURAL'
  $o = acr_satirEkle($o, $r); // işi veren acentanın komisyonu (iş masrafı gibi düşülür) ve sürücüde olmayan para (EFT, kart, önceden ödeme)
  foreach ($o as $pb => $v) $o[$pb]['kalan'] = $v['al'] - $v['hk'] - $v['ms'];
KURAL),
array('eski' => <<<'KURAL'
    foreach (array('al', 'hk', 'ms') as $k) $t[$pb][$k] += $v[$k];
KURAL,
'yeni' => <<<'KURAL'
    foreach (array('al', 'hk', 'ms') as $k) $t[$pb][$k] += $v[$k];
    foreach (array('of', 'km') as $k) if (!empty($v[$k])) $t[$pb][$k] = ($t[$pb][$k] ?? 0) + $v[$k];
KURAL),
array('eski' => <<<'KURAL'
  if ((string)($p['acenta_ad'] ?? '') === '') return '';
KURAL,
'yeni' => <<<'KURAL'
  if ((string)($p['acenta_ad'] ?? '') === '') return acr_verenRozet($r);
KURAL),
array('eski' => <<<'KURAL'
'muh_genel_sil', 'muh_hesap', 'muh_genel_hesap'), true)) ym_git('muhasebe.php');
KURAL,
'yeni' => <<<'KURAL'
'muh_genel_sil', 'muh_hesap', 'muh_genel_hesap', 'muh_acenta'), true)) ym_git('muhasebe.php');
KURAL),
array('eski' => <<<'KURAL'
'muh_genel_sil', 'muh_hesap', 'muh_genel_hesap'), true)) { // muhasebe işlemleri
KURAL,
'yeni' => <<<'KURAL'
'muh_genel_sil', 'muh_hesap', 'muh_genel_hesap', 'muh_acenta'), true)) { // muhasebe işlemleri
KURAL),
array('eski' => <<<'KURAL'
    if ($islem === 'muh_hesap') { // seçilen
KURAL,
'yeni' => <<<'KURAL'
    if ($islem === 'muh_acenta') { // dış acentayla hesap kapandı / geri açıldı
      if (isset($_POST['cevir'])) { $m = acr_cevir($_POST['cevir']); if ($m !== '') ym_flash($m); else ym_flash('Bu iş değiştirilemedi.', 'hata'); ym_git($hedef . '#acentalar'); }
      $n = acr_kapat($gv);
      if ($n > 0) ym_flash($gv ? $n . ' işin acenta hesabı kapandı; açık hesaptan düşüldü.' : $n . ' işin acenta hesabı yeniden açıldı.'); else ym_flash('Önce hesabı kapanan işlere tik koyun.', 'hata');
      ym_git($hedef . '#acentalar');
    }
    if ($islem === 'muh_hesap') { // seçilen
KURAL),
array('eski' => <<<'KURAL'
      if ($hy !== '') { ym_flash($r['ref'] . ' – ' . $hy . ' Kaydedilmedi
KURAL,
'yeni' => <<<'KURAL'
      $vk = isset($_POST['veren_ad']); if ($vk) $hy = trim($hy . ' ' . mh_tutarHata(ym_in('veren_hak', 20), mh_pb(ym_in('veren_hak_pb', 3)), 'Bizim hak edişimiz')); // işi veren acenta
      if ($hy !== '') { ym_flash($r['ref'] . ' – ' . $hy . ' Kaydedilmedi
KURAL),
array('eski' => <<<'KURAL'
      if (in_array($od, array('alindi', 'yok', 'noshow'), true) && $od !== $odE && !in_array($odE, array('ilk', 'once'), true)) {
        if ($od === 'noshow') $r['odeme_durum'] = 'noshow';
        else {
          if (($r['odeme_durum'] ?? '') === 'noshow') $r['odeme_durum'] = $od === 'alindi' ? 'tamam' : 'bekliyor';
          if (($r['surucu_odeme'] ?? '') !== $od) { $r['surucu_odeme'] = $od; $r['surucu_odeme_zaman'] = date('c'); $r['surucu_odeme_kaynak'] = 'muhasebe'; }
        }
        av_iz(
KURAL,
'yeni' => <<<'KURAL'
      if ($od !== '' && $od !== $odE && $odE !== 'ilk' && in_array($od, acr_odemeSec($r), true)) {
        $r = acr_odemeYaz($r, $od);
        av_iz(
KURAL),
array('eski' => <<<'KURAL'
      $r['tahsil'] = mh_norm(mh_sayi(ym_in('tahsil', 20)));
KURAL,
'yeni' => <<<'KURAL'
      if ($vk) $r = acr_verenYaz($r, ym_in('veren_ad', 80), null);
      $r['tahsil'] = mh_norm(mh_sayi(ym_in('tahsil', 20)));
KURAL),
array('eski' => <<<'KURAL'
      $r['hakedis'] = mh_norm(mh_sayi(ym_in('hakedis', 20))); $r['hakedis_pb'] = mh_pb(ym_in('hakedis_pb', 3));
KURAL,
'yeni' => <<<'KURAL'
      $r['hakedis'] = mh_norm(mh_sayi(ym_in('hakedis', 20))); $r['hakedis_pb'] = mh_pb(ym_in('hakedis_pb', 3)); if ($vk) $r = acr_hakYaz($r); $r = av_kurSabit($r); // işi acenta verdiyse bizim hak edişimizdir
KURAL),
array('eski' => <<<'KURAL'
    $r['hakedis_pb'] = isset(AV_PB[ym_in('hakedis_pb', 3)]) ? ym_in('hakedis_pb', 3) : AV_PB_VARSAYILAN;
KURAL,
'yeni' => <<<'KURAL'
    $r['hakedis_pb'] = isset(AV_PB[ym_in('hakedis_pb', 3)]) ? ym_in('hakedis_pb', 3) : AV_PB_VARSAYILAN; $r = acr_hakYaz($r); // işi acenta verdiyse bizim hakedişimizdir
KURAL),
array('eski' => <<<'KURAL'
ym_fld('hakedis', 'Araç hakediş tutarı (dış firma için)', $r['hakedis'] ?? '', 'text', 'inputmode="decimal" maxlength="12"') ?><?= ym_sel('hakedis_pb', 'Para birimi', $r['hakedis_pb'] ?? AV_PB_VARSAYILAN,
KURAL,
'yeni' => <<<'KURAL'
ym_fld('hakedis', 'Hakediş tutarı (işi yapanın alacağı)', acr_hakKutu($r)[0], 'text', 'inputmode="decimal" maxlength="12"') ?><?= ym_sel('hakedis_pb', 'Para birimi', acr_hakKutu($r)[1],
KURAL),
array('eski' => <<<'KURAL'
value="<?= av_h($x['hakedis'] ?? '') ?>" placeholder="0" aria-label="Araç hak edişi"><?= $pbSel('hakedis_pb', mh_pb($x['hakedis_pb'] ?? AV_PB_VARSAYILAN), 't-' . $t) ?></div></td>
KURAL,
'yeni' => <<<'KURAL'
value="<?= av_h(acr_hakKutu($x)[0]) ?>" placeholder="0" aria-label="Araç hak edişi"><?= $pbSel('hakedis_pb', acr_hakKutu($x)[1], 't-' . $t) ?></div><?= acr_veren($x) !== '' && acr_alan($x) === '' ? '<small class="yesil">bizim hak edişimiz</small>' : '' ?></td>
KURAL),
array('eski' => <<<'KURAL'
<?= $r['hakedis'] !== '' ? av_h(av_paraYaz($r['hakedis'], $r['hakedis_pb'])) : '<span class="gri">—</span>' ?></td>
KURAL,
'yeni' => <<<'KURAL'
<?= $r['hakedis'] !== '' ? av_h(av_paraYaz($r['hakedis'], $r['hakedis_pb'])) : '<span class="gri">—</span>' ?><?= acr_hakEk($r) ?></td>
KURAL),
array('eski' => <<<'KURAL'
      $od = ym_in('odeme', 10); $r['odeme_durum'] = in_array($od, array('bekliyor', 'tamam', 'noshow'), true) ? $od : 'bekliyor';
KURAL,
'yeni' => <<<'KURAL'
      $of0 = acr_ofis($r); $r = acr_durumYaz($r, ym_in('odeme', 10)); $yenile = $of0 !== acr_ofis($r) || acr_soruHtml($r) !== '';
KURAL),
array('eski' => <<<'KURAL'
'ad' => $r['surucu_ad'], 'tel' => $r['surucu_tel']), JSON_UNESCAPED_UNICODE); exit;
KURAL,
'yeni' => <<<'KURAL'
'ad' => $r['surucu_ad'], 'tel' => $r['surucu_tel']) + (!empty($yenile) ? array('yenile' => 1) : array()), JSON_UNESCAPED_UNICODE); exit;
KURAL),
array('eski' => <<<'KURAL'
if(alan==='surucu'||alan==='ad'){setTimeout
KURAL,
'yeni' => <<<'KURAL'
if(alan==='surucu'||alan==='ad'||j.yenile){setTimeout
KURAL),
array('eski' => <<<'KURAL'
$r['tedarikci_tel'] = ($tt === '' || av_telOk($tt)) ? $tt : '';
KURAL,
'yeni' => <<<'KURAL'
$r['tedarikci_tel'] = ($tt === '' || av_telOk($tt)) ? $tt : '';
    $r = acr_formOku($r, $hata); // işi bize veren dış acenta
KURAL),
array('eski' => <<<'KURAL'
    $r['odeme_durum'] = in_array(ym_in('odeme_durum', 10)
KURAL,
'yeni' => <<<'KURAL'
    if (!$yeni && ym_in('odeme_durum', 10) !== acr_durum3($r)) $r['odeme_elle'] = date('c'); // elle değiştirildi
    $r['odeme_durum'] = in_array(ym_in('odeme_durum', 10)
KURAL),
array('eski' => <<<'KURAL'
    $r['durum'] = $d;
    $r['guncelleme'] = date('c');
    // Gidiş-dönüş
KURAL,
'yeni' => <<<'KURAL'
    $r['durum'] = $d; $r = av_kurSabit(acr_formOdeme($r));
    $r['guncelleme'] = date('c');
    // Gidiş-dönüş
KURAL),
array('eski' => <<<'KURAL'
      $d2['durum'] = 'bekliyor'; $d2['odeme_durum'] = 'bekliyor';
KURAL,
'yeni' => <<<'KURAL'
      $d2['durum'] = 'bekliyor'; $d2['odeme_durum'] = 'bekliyor'; if (isset($d2['veren_hak'])) $d2['veren_hak'] = ''; // dönüşün hakedişi ayrıca yazılır
KURAL),
array('eski' => <<<'KURAL'
  if ($islem === 'surucukaydet' || $islem === 'surucusil') {
KURAL,
'yeni' => <<<'KURAL'
  if ($islem === 'acentakaydet' || $islem === 'acentasil') acr_post($islem); // kayıtlı dış acentalar
  if ($islem === 'surucukaydet' || $islem === 'surucusil') {
KURAL),
array('eski' => <<<'KURAL'
    if ($df !== '' && strpos(av_adN($x['tedarikci'] ?? ''), av_adN($df)) === false) continue; // dış firma
KURAL,
'yeni' => <<<'KURAL'
    if ($df !== '' && !acr_uyar($x, $df)) continue; // dış acenta (verdiğimiz ya da aldığımız iş)
KURAL),
array('eski' => <<<'KURAL'
    $satir[] = array((int)(strtotime($x['tarih'] . ' 00:00:00 UTC') / 86400) + 25569, $x['saat']
KURAL,
'yeni' => <<<'KURAL'
    $km = acr_masrafMetin($x); if ($km !== '') $ms[] = $km;
    $satir[] = array((int)(strtotime($x['tarih'] . ' 00:00:00 UTC') / 86400) + 25569, $x['saat']
KURAL),
array('eski' => <<<'KURAL'
    <div class="iki"><?= ym_fld('tedarikci', 'Dış firma adı (başka firmadan araç alındıysa)', $r['tedarikci'] ?? '', 'text', 'maxlength="80"') ?><?= ym_fld('tedarikci_tel', 'Dış firma telefonu', $r['tedarikci_tel'] ?? '', 'tel', 'maxlength="24"') ?></div>
KURAL,
'yeni' => <<<'KURAL'
    <h2>İşi bir dış acentaya mı verdik? <small>(kendi sürücümüz gidiyorsa boş bırakın)</small></h2>
    <?= acr_sec('t_ad', 't_tel', $r['tedarikci'] ?? '') ?>
    <div class="iki"><?= ym_fld('tedarikci', 'Dış firma adı (başka firmadan araç alındıysa)', $r['tedarikci'] ?? '', 'text', 'id="t_ad" maxlength="80"') ?><?= ym_fld('tedarikci_tel', 'Dış firma telefonu', $r['tedarikci_tel'] ?? '', 'tel', 'id="t_tel" maxlength="24"') ?></div>
KURAL),
array('eski' => <<<'KURAL'
    <div class="iki"><?= ym_sel('odeme_durum', 'Ödeme durumu', $r['odeme_durum'] ?? 'bekliyor',
KURAL,
'yeni' => <<<'KURAL'
    <?php if (acr_ofis($r) !== ''): ?><p class="ipucu">Bu işin parası: <b class="yesil"><?= ACR_OFIS[acr_ofis($r)] ?></b> (sürücüde değil). Değiştirmek için transfer listesindeki “Ödeme durumu” kutusunu kullanın.</p><?php else: ?><p class="ipucu">Misafir önceden EFT ya da kartla ödediyse tutarı yine yazın; listedeki “Ödeme durumu” kutusundan “EFT / havale geldi” ya da “Kredi kartı ile ödendi” seçin. Sürücü misafirden para istemez, muhasebe parayı alınmış sayar.</p><?php endif; ?>
    <div class="iki"><?= ym_sel('odeme_durum', 'Ödeme durumu', acr_durum3($r),
KURAL),
array('eski' => <<<'KURAL'
    <p class="ipucu">Hakediş tutarı yalnızca doldurursanız sürücü sayfasında görünür; kendi sürücünüz için boş bırakın.</p>

KURAL,
'yeni' => <<<'KURAL'
    <p class="ipucu">İşi dış acentaya verdiyseniz onların alacağını yazın (onların sürücü sayfasında görünür). İşi dış acentadan aldıysanız bizim alacağımızı yazın ve aşağıdan acentayı seçin. Dış acenta yoksa boş bırakın. Ödeme tutarı ile hakediş arasındaki fark komisyondur.</p>
    <?= acr_formVeren($r) ?>

KURAL),
array('eski' => <<<'KURAL'
} elseif ($sayfa === 'suruculer') {
KURAL,
'yeni' => <<<'KURAL'
} elseif ($sayfa === 'acentalar') { // kayıtlı dış acentalar (aav-cari.php)
  acr_sayfa($csrf);
} elseif ($sayfa === 'suruculer') {
KURAL),
array('eski' => <<<'KURAL'
      <a href="yonetim.php?a=suruculer"<?= $sayfa === 'suruculer' ? ' class="on"' : '' ?>>Sürücüler</a>
KURAL,
'yeni' => <<<'KURAL'
      <a href="yonetim.php?a=suruculer"<?= $sayfa === 'suruculer' ? ' class="on"' : '' ?>>Sürücüler</a>
      <a href="yonetim.php?a=acentalar"<?= $sayfa === 'acentalar' ? ' class="on"' : '' ?>>Acentalar</a>
KURAL),
array('eski' => <<<'KURAL'
function ($x) { return ($x['odeme_durum'] ?? '') !== 'noshow'; })); }; // no-show: tahsil edilen yok
KURAL,
'yeni' => <<<'KURAL'
function ($x) { return ($x['odeme_durum'] ?? '') !== 'noshow' && acr_ofis($x) === ''; })); }; // no-show, EFT / kart: araçta tahsil edilen yok
KURAL),
array('eski' => <<<'KURAL'
av_toplamlar(array_values(array_filter($s['liste'], function ($x) { return ($x['odeme_durum'] ?? '') !== 'noshow'; })), 'tahsil'
KURAL,
'yeni' => <<<'KURAL'
av_toplamlar(array_values(array_filter($s['liste'], function ($x) { return ($x['odeme_durum'] ?? '') !== 'noshow' && acr_ofis($x) === ''; })), 'tahsil'
KURAL),
array('eski' => <<<'KURAL'
foreach ($liste as $x): $od = $x['odeme_durum'] ?? 'bekliyor'; $odE = array('bekliyor' => 'Ödeme bekliyor', 'tamam' => 'Ödeme tamamlandı', 'noshow' => 'No show'); $so
KURAL,
'yeni' => <<<'KURAL'
foreach ($liste as $x): $od = acr_durum($x); $odE = ACR_DURUM; $so
KURAL),
array('eski' => <<<'KURAL'
  $dfListe = array(); foreach (av_tumu() as $x) { $n0 = trim((string)($x['tedarikci'] ?? '')); if ($n0 !== '') $dfListe[av_adN($n0)] = $n0; }
  asort($dfListe);
KURAL,
'yeni' => <<<'KURAL'
  $dfListe = acr_adlar(); // dış acenta adları: kayıtlılar + işlerde geçenler
KURAL),
array('eski' => <<<'KURAL'
    if ($df !== '' && strpos(av_adN($x['tedarikci'] ?? ''), av_adN($df)) === false) continue;

KURAL,
'yeni' => <<<'KURAL'
    if ($df !== '' && !acr_uyar($x, $df)) continue;

KURAL),
array('eski' => <<<'KURAL'
  $hg = 'acik'; // ana liste
KURAL,
'yeni' => <<<'KURAL'
  $cariH = acr_hesap($isler); // dış acentalar: verdiğimiz / aldığımız işler, komisyonlar, açık hesap
  $hg = 'acik'; // ana liste
KURAL),
array('eski' => <<<'KURAL'
  $baslik = $df !== '' ? 'Dış firma: ' . $df
KURAL,
'yeni' => <<<'KURAL'
  $baslik = $df !== '' ? 'Dış acenta: ' . $df
KURAL),
array('eski' => <<<'KURAL'
<label class="f"><span>Dış firma</span><input type="text" name="df"
KURAL,
'yeni' => <<<'KURAL'
<label class="f"><span>Dış acenta (iş verdiğimiz / aldığımız)</span><input type="text" name="df"
KURAL),
array('eski' => <<<'KURAL'
<td><b><?= av_h($PBS[$pb]) ?></b></td><td class="sag2"><?= av_h(mh_fmt($v['al'], $pb)) ?></td><td class="sag2">− <?= av_h(mh_fmt($v['hk'], $pb)) ?></td><td class="sag2">− <?= av_h(mh_fmt($v['ms'], $pb)) ?></td>
KURAL,
'yeni' => <<<'KURAL'
<td><b><?= av_h($PBS[$pb]) ?></b></td><td class="sag2"><?= av_h(mh_fmt($v['al'], $pb)) ?><?= !empty($v['of']) ? '<small class="gri acn">bunun ' . av_h(mh_fmt($v['of'], $pb)) . ' kısmı sürücüde değil (EFT, kart, önceden)</small>' : '' ?></td><td class="sag2">− <?= av_h(mh_fmt($v['hk'], $pb)) ?></td><td class="sag2">− <?= av_h(mh_fmt($v['ms'], $pb)) ?><?= !empty($v['km']) ? '<small class="gri acn">' . av_h(mh_fmt($v['km'], $pb)) . ' acenta komisyonu dahil</small>' : '' ?></td>
KURAL),
array('eski' => <<<'KURAL'
“Ödeme yok” ve “No show” işlerde alınan tutar sayılmaz.
KURAL,
'yeni' => <<<'KURAL'
“Ödeme yok” ve “No show” işlerde alınan tutar sayılmaz. EFT / havale ya da kredi kartıyla gelen para alınmış sayılır, ama sürücüde değildir. İşi bize veren acentanın komisyonu iş masraflarına eklenir.
KURAL),
array('eski' => <<<'KURAL'
  if (count($gr) > 1): ?>
  <div class="kart"><h2>Sürücü bazında</h2>
KURAL,
'yeni' => <<<'KURAL'
  echo acr_kart($cariH, $geriM, $csrf, $df);
  if (count($gr) > 1 || array_filter($tA, function ($v) { return !empty($v['of']); })): ?>
  <div class="kart"><h2>Sürücü bazında</h2>
KURAL),
array('eski' => <<<'KURAL'
<th>Genel masraf</th><th>Kalan</th><th>Kalan (TL)</th></tr>
KURAL,
'yeni' => <<<'KURAL'
<th>Genel masraf</th><th>Kalan</th><th>Kalan (TL)</th><th>Sürücünün araçta aldığı</th></tr>
KURAL),
array('eski' => <<<'KURAL'
echo $kalTL === null ? '<span class="gri">—</span>' : av_h(mh_fmt($kalTL, 'TRY')); ?></td></tr>
KURAL,
'yeni' => <<<'KURAL'
echo $kalTL === null ? '<span class="gri">—</span>' : av_h(mh_fmt($kalTL, 'TRY')); ?></td><td class="sag2"><?= av_h(mh_fmt($v['al'] - ($v['of'] ?? 0), $pb)) ?></td></tr>
KURAL),
array('eski' => <<<'KURAL'
    </tbody></table></div></div>
  <?php endif; ?>

  <h2>Tamamlanan işler
KURAL,
'yeni' => <<<'KURAL'
    </tbody></table></div><p class="ipucu">“Kalan” bizim kazancımızdır. “Sürücünün araçta aldığı” ise misafirden elden alınan paradır; EFT, kart ve önceden ödenen tutarlar buna girmez.</p></div>
  <?php endif; ?>

  <h2>Tamamlanan işler
KURAL),
array('eski' => <<<'KURAL'
<?= $tanimli($x) ? '' : ' <small class="gri">(dış acenta)</small>' ?></td>
KURAL,
'yeni' => <<<'KURAL'
<?= $tanimli($x) ? '' : ' <small class="gri">(dış acenta)</small>' ?><?= acr_satirVeren($x, $pbSel) ?></td>
KURAL),
array('eski' => <<<'KURAL'
        <div class="msa"><input type="text" name="ad" form="m-
KURAL,
'yeni' => <<<'KURAL'
        <?php $km = acr_masrafMetin($x); if ($km !== ''): ?><div class="msf"><?= av_h($km) ?></div><?php endif; ?>
        <div class="msa"><input type="text" name="ad" form="m-
KURAL),
array('eski' => <<<'KURAL'
<b><?= av_h(mh_fmt(mh_sayi($m['tutar'] ?? 0), mh_pb($m['pb'] ?? AV_PB_VARSAYILAN))) ?></b></div><?php endforeach; ?></td>
KURAL,
'yeni' => <<<'KURAL'
<b><?= av_h(mh_fmt(mh_sayi($m['tutar'] ?? 0), mh_pb($m['pb'] ?? AV_PB_VARSAYILAN))) ?></b></div><?php endforeach; ?><?php $km = acr_masrafMetin($x); if ($km !== ''): ?><div class="msf"><?= av_h($km) ?></div><?php endif; ?></td>
KURAL),
array('eski' => <<<'KURAL'
<?php endforeach; ?></td>
      <td class="isl"><button class="btn kucuk" type="submit" form="t-<?= av_h($t) ?>">Kaydet</button>
KURAL,
'yeni' => <<<'KURAL'
<?php endforeach; ?><?= acr_kalanTL($x, $h) ?></td>
      <td class="isl"><button class="btn kucuk" type="submit" form="t-<?= av_h($t) ?>">Kaydet</button>
KURAL),
array('eski' => <<<'KURAL'
<?php endforeach; ?></td>
      <td class="isl"><button class="btn kucuk ikinci hgb2" type="submit" form="fg" data-t=
KURAL,
'yeni' => <<<'KURAL'
<?php endforeach; ?><?= acr_kalanTL($x, $h) ?></td>
      <td class="isl"><button class="btn kucuk ikinci hgb2" type="submit" form="fg" data-t=
KURAL),
array('eski' => <<<'KURAL'
    $od = $r['odeme_durum'] ?? 'bekliyor'; $ET = array('bekliyor' => 'Ödeme bekliyor', 'tamam' => 'Ödeme tamamlandı', 'noshow' => 'No show');
    if (!isset($ET[$od])) $od = 'bekliyor';
KURAL,
'yeni' => <<<'KURAL'
    $od = acr_durum($r); $ET = array_intersect_key(ACR_DURUM, array_flip(acr_durumSec($r))); // sürücü işaretleyince kutu da değişir
KURAL),
array('eski' => <<<'KURAL'
    return $o . '</select><span class="hzs" aria-live="polite"></span></div>' . $rozet;
KURAL,
'yeni' => <<<'KURAL'
    return $o . '</select><span class="hzs" aria-live="polite"></span></div>' . $rozet . acr_soruHtml($r);
KURAL),
array('eski' => <<<'KURAL'
      <td data-v="<?= av_h($r['odeme_durum'] ?? 'bekliyor') ?>"><?= $odemeH($r) ?></td>
KURAL,
'yeni' => <<<'KURAL'
      <td data-v="<?= av_h(acr_durum($r)) ?>"><?= $odemeH($r) ?></td>
KURAL),
array('eski' => <<<'KURAL'
(int)($r['ayak_toplam'] ?? 1) > 1 || !empty($r['donus_soruldu'])) return '';
KURAL,
'yeni' => <<<'KURAL'
(int)($r['ayak_toplam'] ?? 1) > 1 || !empty($r['donus_soruldu']) || acr_donusVar($r)) return ''; // dönüşü zaten kayıtlıysa sorulmaz
KURAL),
array('eski' => <<<'KURAL'
.hz select.od-noshow{background:#fde8e6;color:#8a1c1c;border-color:#e08a82}
KURAL,
'yeni' => <<<'KURAL'
.hz select.od-noshow,.hz select.od-yok{background:#fde8e6;color:#8a1c1c;border-color:#e08a82}.hz select.od-eft,.hz select.od-kart,.hz select.od-acenta{background:#dcecf9;color:#0f3f63;border-color:#7fb0d6}.hz select.odsel{width:184px;min-width:184px;max-width:none}.acrs{display:block;max-width:190px;white-space:normal}.acd{border-top:1px solid #ddd3ef;padding:8px 0}.acd>summary{font-weight:700;padding:4px 0}.acv{margin-top:4px;min-width:150px}.acv>summary{color:#4a2fa0}.acvd{color:#0f4c5c}.acv input{margin:4px 0;padding:6px 7px;font-size:14px}.acrk{width:20px;height:20px}.acn2{display:block;white-space:normal;max-width:170px}.acrh{font-weight:700;color:#14532d;font-size:15px}.acn{display:block;white-space:normal;max-width:150px;margin-left:auto}.tbl .mhod{width:172px;max-width:none}
KURAL),
array('eski' => <<<'KURAL'
  var s=document.getElementById('surucuSec');
KURAL,
'yeni' => <<<'KURAL'
  [].forEach.call(document.querySelectorAll('.acrsec'),function(q){q.addEventListener('change',function(){var o=q.options[q.selectedIndex],a=document.getElementById(q.getAttribute('data-ad')),t=document.getElementById(q.getAttribute('data-tel'));if(a)a.value=o.getAttribute('data-ad')||'';if(t)t.value=o.getAttribute('data-tel')||'';if(a)a.dispatchEvent(new Event('input',{bubbles:true}))})});
  (function(){ // transfer formu: komisyon = ödeme tutarı − hakediş (yalnız gösterim; hesabı muhasebe yapar)
    var k=document.getElementById('komHesap'),h=document.getElementById('v_hak');if(!k||!h)return;var f=k.closest('form');
    function al(n){var e=f.querySelector('[name="'+n+'"]');return e?e.value.trim():''}
    function sayi(n){var s=al(n).replace(/\s/g,'');if(s.indexOf(',')>=0)s=s.replace(/\./g,'').replace(',','.');else if(/^\d{1,3}(\.\d{3})+$/.test(s))s=s.replace(/\./g,'');return s!==''&&isFinite(s)?+s:null}
    function yaz(x,y){ // [tutar alanı] − [hakediş alanı]
      var a=sayi(x),b=sayi(y);if(a===null||b===null)return '';var p=al(x+'_pb'),q=al(y+'_pb'),T={TRY:'TL',EUR:'€',USD:'$',GBP:'£'},g=function(n,c){return n.toLocaleString('tr-TR',{maximumFractionDigits:2})+' '+(T[c]||c)};
      var w=function(n){return Math.round(n*100)/100},K={},u='',e;try{K=JSON.parse(k.getAttribute('data-kur')||'{}')||{}}catch(_){}
      if(p===q)e=w(a-b);else{if(!K[p]||!K[q])return g(a,p)+' − '+g(b,q)+' (kur alınamadı)';e=w(w(a*K[p])-w(b*K[q]));u=' [kur: '+[p,q].filter(function(c){return c!=='TRY'}).map(function(c){return '1 '+T[c]+' = '+K[c].toLocaleString('tr-TR',{maximumFractionDigits:4})+' TL'}).join(', ')+']'}
      var m=function(n,c){return g(n,c)+(p!==q&&c!=='TRY'?' ('+g(w(n*K[c]),'TRY')+')':'')};
      return m(a,p)+' − '+m(b,q)+' = '+g(e,p===q?p:'TRY')+u+(e<0?'  ⚠ Hakediş ödemeden büyük, para birimini kontrol edin.':'')}
    function hesap(){var v=al('veren_ad'),t=al('tedarikci')||(al('surucu_id')===''?al('surucu_ad'):''),o=[],s;h.hidden=!(v&&t);
      if(v&&(s=yaz('tahsil',t?'veren_hak':'hakedis')))o.push(v+' komisyonu: '+s);
      if(t&&(s=yaz(v?'veren_hak':'tahsil','hakedis')))o.push((v?'Bize kalan: ':'Bizim komisyonumuz: ')+s);
      k.textContent=o.join('  •  ');k.hidden=!o.length}
    // ödeme tutarının para birimi seçilince hakedişinki de ona uyar; kayıtlı hakedişe ve elle seçilene dokunmaz
    var tp=f.querySelector('[name="tahsil_pb"]');['hakedis','veren_hak'].forEach(function(n){var e=f.querySelector('[name="'+n+'_pb"]'),elle=al(n)!=='';if(!e||!tp)return;e.addEventListener('change',function(){elle=true});tp.addEventListener('change',function(){if(!elle)e.value=tp.value})});
    f.addEventListener('input',hesap);f.addEventListener('change',function(){setTimeout(hesap,0)});hesap()})();
  var s=document.getElementById('surucuSec');
KURAL),
);
