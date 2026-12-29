<?php
// Partner Yönetim – 2. aşama bölümleri (partner-yonetim.php tek satırla yükler; tek başına çalışmaz):
//   (partner-yonetim-ekle.php: panelden acenta / sürücü ekleme ve acenta bilgisi düzenleme)
//   'hesaplar'        onaylanan Acenta + Sürücü partnerlere uygulama hesabı: oluştur, şifre yenile, pasif/aktif, WhatsApp ile davet (şifre yalnız bir kez gösterilir)
//   'acenta_muhasebe' acenta hesap defteri: bakiye (para birimine göre), hareketler, elle ödeme girişi (alındı/ödendi, iptal = işaret), ekstre PDF; indirim oranı ayarı
//   'acenta_talep'    acentalarin degisiklik talepleri ('İşlendi') + iptal talepleri (geç iptal işareti)
//   'sozlesme'        Acenta / Sürücü partner sözleşmesi: dil başına metin, taslak kaydet / yayınla (sürüm), kim hangi sürümü ne zaman kabul etti
// Mevcut muhasebeden (yonetim.php / muhasebe.php) AYRIDIR. Veriler: aav-partner-hesap.php, aav-partner-defter.php.
// pya_muhasebe($tip, $bolum) genel yazıldı: sürücü muhasebesi de aynı ekranı kullanabilir (pya_muhasebe('surucu', 'surucu_muhasebe')).
if (!isset($BOLUM) || !function_exists('apy_git')) return;
require_once __DIR__ . '/aav-partner-defter.php';
if (is_file(__DIR__ . '/aav-partner-havuz.php')) require_once __DIR__ . '/aav-partner-havuz.php'; // 3. aşama: sürücü hareketleri sağlayıcısı (varsa)
if (is_file(__DIR__ . '/partner-yonetim-ekle.php')) require_once __DIR__ . '/partner-yonetim-ekle.php'; // panelden acenta / sürücü ekleme, acenta bilgisi düzenleme
$ayarAd = $BOLUM['ayarlar'] ?? null; unset($BOLUM['ayarlar']);
$BOLUM['hesaplar'] = 'Partner hesapları';
$BOLUM['acenta_muhasebe'] = 'Acenta Muhasebe';
$BOLUM['acenta_talep'] = 'Acenta talepleri';
$BOLUM['sozlesme'] = 'Sözleşme';
if ($ayarAd !== null) $BOLUM['ayarlar'] = $ayarAd; // ayarlar en sonda kalsın
unset($ayarAd);

function pya_hid($k) { $v = $_POST[$k] ?? ($_GET[$k] ?? ''); return is_string($v) && aph_hidOk($v) ? $v : ''; }
function pya_tarihG($k) { $v = $_GET[$k] ?? ''; return is_string($v) && apd_tarihOk($v) ? $v : ''; }
function pya_bolum($v) { global $BOLUM; return is_string($v) && isset($BOLUM[$v]) && substr($v, -9) === 'muhasebe' ? $v : 'acenta_muhasebe'; }
function pya_odemeAd($p) { return ($p['odeme'] ?? '') === 'cari' ? 'cari' : 'araçta ödeme' . (isset($p['indirim_kime']) ? (($p['indirim_kime'] === 'misafir') ? ' (indirim misafire)' : ' (komisyon acentaya)') : ''); }
function pya_tl($v) { return number_format((float)$v, 2, ',', '.'); }

// ------------------------------------------------------------ ekstre PDF (yalnız girişli)
if (isset($_GET['ekstre'])) {
  if (!$giris) { http_response_code(403); header('Content-Type: text/plain; charset=utf-8'); exit('Giriş gerekli.'); }
  $h = pya_hid('ekstre');
  if ($h === '' || !aph_hesap($h)) { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); exit('Hesap bulunamadı.'); }
  if (!apd_pdf($h, pya_tarihG('bas'), pya_tarihG('bit'), 'tr')) { http_response_code(503); header('Content-Type: text/plain; charset=utf-8'); exit('PDF oluşturulamadı (assets/pdf yazı tipi dosyaları bulunamadı).'); }
  apa_log('ekstre pdf ' . $h);
  exit;
}

// ------------------------------------------------------------ işlemler (POST, CSRF; ana dosyanın işlemlerinden ÖNCE)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $giris && apy_csrf() && is_string($_POST['islem'] ?? null) && strncmp($_POST['islem'], 'ph_', 3) === 0) {
  $is = $_POST['islem']; $h = pya_hid('h');
  if ($is === 'ph_hesap') {
    $b = is_string($_POST['b'] ?? null) && apa_idOk($_POST['b']) ? $_POST['b'] : '';
    $o = aph_olustur($b);
    if (!empty($o['hata'])) { apy_flash($o['hata'], 'hata'); apy_git('s=hesaplar'); }
    $_SESSION['ph_davet'] = array('hid' => $o['hid'], 'sifre' => $o['sifre'], 't' => time());
    apy_flash('Hesap oluşturuldu. Giriş bilgilerini şimdi WhatsApp ile gönderin; şifre bu ekrandan ayrılınca bir daha gösterilmez.'); apy_git('s=hesaplar');
  }
  if ($is === 'ph_sifre' && $h !== '') {
    $s = aph_sifreYenile($h);
    if ($s === '') { apy_flash('Şifre yenilenemedi.', 'hata'); apy_git('s=hesaplar'); }
    $_SESSION['ph_davet'] = array('hid' => $h, 'sifre' => $s, 't' => time());
    apa_log('sifre yenilendi ' . $h);
    apy_flash('Yeni şifre oluşturuldu; eski şifre ve açık oturumlar artık geçersiz. Yeni bilgileri WhatsApp ile gönderin.'); apy_git('s=hesaplar');
  }
  if ($is === 'ph_aktif' && $h !== '') {
    $v = ($_POST['v'] ?? '') === '1';
    apy_flash(aph_aktif($h, $v) ? ($v ? 'Hesap yeniden aktif.' : 'Hesap pasif yapıldı; partner giriş yapamaz, açık oturumu kapandı. Kayıtlar ve hesap defteri saklanır.') : 'Kaydedilemedi.', 'ok');
    apy_git('s=hesaplar#h-' . $h);
  }
  if ($is === 'ph_davet_sil') { unset($_SESSION['ph_davet']); apy_git('s=hesaplar'); }
  if ($is === 'ph_soz_taslak' || $is === 'ph_soz_yayin') {
    $tip = is_string($_POST['tip'] ?? null) && aph_tipOk($_POST['tip']) ? $_POST['tip'] : '';
    if ($tip === '') apy_git('s=sozlesme');
    if ($is === 'ph_soz_taslak') {
      $M = array(); foreach (APH_SOZ_DIL[$tip] as $d) $M[$d] = apy_in('m_' . $d, APH_SOZ_UZUN);
      apy_flash(aph_sozlesmeTaslakKaydet($tip, $M) ? 'Taslak kaydedildi (henüz yayınlanmadı; partnerler görmez).' : 'Kaydedilemedi.', 'ok');
    } else {
      $r = aph_sozlesmeYayinla($tip);
      if ($r[0] > 0) apa_log('sozlesme yayinlandi ' . $tip . ' v' . $r[0]);
      apy_flash($r[0] > 0 ? 'Sözleşme yayınlandı: sürüm ' . $r[0] . '. Partnerler uygulamayı açınca yeni metni kabul etmeden işlem yapamaz.' : 'Yayınlanmadı: ' . $r[1], $r[0] > 0 ? 'ok' : 'hata');
    }
    apy_git('s=sozlesme#soz-' . $tip);
  }
  if ($is === 'ph_soz_eski') { // sozlesmedeki eski odeme maddeleri (cari siniri, aracta odeme) -> yeni kural (taslaga yazilir; yayinlamak sahibin karari)
    $ok = aph_sozlesmeEskiDuzelt(); if ($ok) apa_log('sozlesme taslagi: odeme maddeleri duzeltildi');
    apy_flash($ok ? 'Taslaktaki ödeme maddeleri yeni kurallara göre düzeltildi ve kaydedildi. Metni kontrol edip “Yayınla” derseniz acentalar yeni metni onaylar.' : 'Düzeltilemedi.', $ok ? 'ok' : 'hata'); apy_git('s=sozlesme#soz-acenta');
  }
  if ($is === 'ph_deg_islendi' || $is === 'ph_noshow') { // acenta isi: degisiklik talebi islendi / misafir gelmedi (no-show) isareti
    $tk = is_string($_POST['k'] ?? null) && av_tokenOk($_POST['k']) ? $_POST['k'] : ''; $ok = false; $geri2 = $is === 'ph_deg_islendi' ? 's=acenta_talep' : 's=acenta_muhasebe&h=' . $h . '#is';
    if ($tk !== '') {
      $y = av_trYol($tk); $fh = @fopen($y . '.lock', 'c'); if ($fh) @flock($fh, LOCK_EX);
      $x = av_transfer($tk); $p = $x['partner'] ?? null;
      if ($x && is_array($p) && (string)($p['acenta'] ?? '') !== '') {
        if ($is === 'ph_deg_islendi') {
          $tid = apy_in('t', 30);
          foreach ((array)($p['degisiklik_talebi'] ?? array()) as $i => $t) if (is_array($t) && ($t['id'] ?? '') === $tid && ($t['durum'] ?? '') !== 'islendi') {
            $p['degisiklik_talebi'][$i]['durum'] = 'islendi'; $p['degisiklik_talebi'][$i]['islendi'] = date('Y-m-d H:i:s'); apa_iz($p, 'Değişiklik talebi işlendi', 'bekliyor', $tid); $ok = true; }
        } elseif ((string)($p['acenta'] ?? '') === $h) {
          $v = ($_POST['v'] ?? '') === '1';
          if ($v !== !empty($p['noshow'])) { if ($v) $p['noshow'] = true; else unset($p['noshow']); apa_iz($p, 'Misafir gelmedi (no-show)', $v ? '' : 'işaretli', $v ? 'işaretlendi' : 'kaldırıldı'); $ok = true; }
        }
        if ($ok) { $x['partner'] = $p; $x['guncelleme'] = date('c'); $ok = av_kaydet($x); if ($ok) apa_log('acenta ' . ($is === 'ph_noshow' ? 'noshow ' : 'degisiklik islendi ') . ($p['acenta'] ?? '') . ' ' . ($x['ref'] ?? '')); }
      }
      if ($fh) { @flock($fh, LOCK_UN); @fclose($fh); }
    }
    apy_flash($ok ? ($is === 'ph_deg_islendi' ? 'Talep “işlendi” olarak işaretlendi; acenta uygulamada görür.' : 'Kaydedildi. Cari işte ücret iade edilmez (transfer iptal edilse de borç kalır); araçta ödemeli işte pay yazılmaz.') : 'Kaydedilemedi.', $ok ? 'ok' : 'hata');
    apy_git($geri2);
  }
  if ($is === 'ph_oran') {
    $ham = trim(str_replace(array('%', ' '), '', apy_in('oran', 10))); $ham = str_replace(',', '.', $ham);
    if (!preg_match('/^\d{1,2}(\.\d{1,2})?$/', $ham)) { apy_flash('İndirim oranı geçersiz. 0 ile 99 arasında bir sayı yazın (ör. 10 ya da 12,5).', 'hata'); apy_git('s=acenta_muhasebe'); }
    apy_flash(apd_acentaOranYaz((float)$ham) ? 'Acenta indirim oranı kaydedildi: %' . str_replace('.', ',', $ham) . ' (yalnız bundan sonraki rezervasyonlara uygulanır).' : 'Kaydedilemedi.', 'ok');
    apy_git('s=acenta_muhasebe');
  }
  $geri = 's=' . pya_bolum($_POST['geri'] ?? '') . ($h !== '' ? '&h=' . $h : '');
  if ($is === 'ph_odeme' && $h !== '') {
    $tur = apy_in('tur', 10); $T = array('alindi' => 'alacak', 'odendi' => 'borc', 'borc' => 'borc', 'alacak' => 'alacak');
    $ac = apy_in('aciklama', 160); $tutar = apd_tutar(apy_in('tutar', 20));
    $ON = array('alindi' => 'Ödeme alındı', 'odendi' => 'Ödeme yapıldı');
    if (!isset($T[$tur]) || !($tutar > 0)) { apy_flash('Tutar ve işlem türü gerekli (tutar örn. 1500 ya da 1.500,50).', 'hata'); apy_git($geri); }
    $id = apd_manuelEkle($h, array('tarih' => apy_in('tarih', 10), 'tur' => $T[$tur], 'tutar' => $tutar, 'pb' => apy_in('pb', 3), 'ref' => apy_in('ref', 24), 'aciklama' => isset($ON[$tur]) ? $ON[$tur] . ($ac !== '' ? ' – ' . $ac : '') : $ac));
    apy_flash($id !== '' ? 'Hareket eklendi.' : 'Eklenemedi: tarih, tutar, para birimi ve rezervasyon numarasını kontrol edin.', $id !== '' ? 'ok' : 'hata'); apy_git($geri);
  }
  if ($is === 'ph_fiyat' && $h !== '') { // fiyat sorunuz (midibus) acenta isi: sahip site fiyatini girer (kaydin para biriminde); acenta fiyati indirimle hesaplanir
    $tk = is_string($_POST['k'] ?? null) && av_tokenOk($_POST['k']) ? $_POST['k'] : ''; $v = apd_tutar(apy_in('fiyat', 20)); $ok = false;
    if ($tk !== '' && $v > 0 && $v < 10000000) {
      $y = av_trYol($tk); $fh = @fopen($y . '.lock', 'c'); if ($fh) @flock($fh, LOCK_EX);
      $x = av_transfer($tk); $p = $x['partner'] ?? null;
      if ($x && is_array($p) && ($p['acenta'] ?? '') === $h && !empty($p['fiyat_bekliyor'])) {
        $pb = apd_pbOk($p['pb'] ?? '') ? $p['pb'] : 'TRY'; $v = round($v, 2);
        if (($_POST['odeme'] ?? '') === 'arac' && ($p['odeme'] ?? '') === 'cari') { // sahip isterse cari işi araçta ödemeye çevirir
          apa_iz($p, 'Ödeme türü', 'cari', 'araçta ödeme (fiyat girişinde, sahip)'); $p['odeme'] = 'arac'; $p['indirim_kime'] = 'acenta'; $x['odeme'] = 'arac'; }
        $p['site_fiyat'] = $v; $p['acenta_fiyat'] = apd_acentaFiyat($v, (float)($p['indirim_oran'] ?? 0), $pb); unset($p['fiyat_bekliyor']); $p['fiyat_girildi'] = date('Y-m-d H:i:s');
        $x['partner'] = $p; if (($p['odeme'] ?? '') === 'arac') { $x['tahsil'] = av_para((string)apd_misafirFiyat($p)); $x['tahsil_pb'] = $pb; }
        $x['guncelleme'] = date('c'); $ok = av_kaydet($x);
        if ($ok) apa_log('acenta fiyat girildi ' . $h . ' ' . ($x['ref'] ?? '') . ' ' . $v . ' ' . $pb . ' ' . ($p['odeme'] ?? ''));
        apd_tumu(true);
      }
      if ($fh) { @flock($fh, LOCK_UN); @fclose($fh); }
    }
    apy_flash($ok ? 'Fiyat kaydedildi; acenta hesabına yansıdı.' : 'Fiyat kaydedilemedi (tutarı kontrol edin).', $ok ? 'ok' : 'hata'); apy_git($geri);
  }
  if ($is === 'ph_odeme_iptal' && $h !== '') {
    $ok = apd_manuelIptal($h, apy_in('id', 24)); apy_flash($ok ? 'Hareket iptal edildi (kayıt silinmez, iptal olarak saklanır).' : 'İptal edilemedi.', $ok ? 'ok' : 'hata'); apy_git($geri);
  }
  apy_git('s=hesaplar');
}

// ------------------------------------------------------------ görünüm
function pya_waLink($tel, $metin) { $t = av_telWa((string)$tel); return 'https://wa.me/' . (preg_match('/^[1-9]\d{7,14}$/', $t) ? $t : '') . '?text=' . rawurlencode($metin); }
function apy_bolum_hesaplar() {
  global $nonce; $c = apy_c(); $o = '';
  if (in_array($_GET['ekle'] ?? '', array('acenta', 'surucu'), true) && function_exists('pe_ekleForm')) return pe_ekleForm($_GET['ekle']);
  if (function_exists('pe_dugme')) $o .= pe_dugme();
  $D = $_SESSION['ph_davet'] ?? null;
  if (is_array($D) && ($D['t'] ?? 0) > time() - 1800 && ($dh = aph_hesap($D['hid'] ?? ''))) {
    $m = aph_davetMetni($dh['hid'], $D['sifre'], $dh['dil'] ?? 'tr');
    $o .= '<section class="kart" style="border:2px solid #147a3c"><h2>Giriş bilgileri – ' . av_h($dh['ad']) . '</h2><p class="kc">Şifre yalnız şimdi görünür (kayıtlı değildir). WhatsApp ile gönderin; kaybolursa “Şifre yenile” ile yenisini verin.</p>'
      . '<dl><dt>Uygulama</dt><dd>' . av_h(APA_SITE . APH_APP[$dh['tip']]) . '</dd><dt>Kullanıcı adı</dt><dd><b>' . av_h($dh['kullanici']) . '</b></dd><dt>Şifre</dt><dd><b class="kopya">' . av_h($D['sifre']) . '</b></dd></dl>'
      . '<label for="davet">Gönderilecek mesaj</label><textarea id="davet" rows="8" readonly>' . av_h($m) . '</textarea>'
      . '<div class="ak"><a class="bt wa" href="' . av_h(pya_waLink($dh['tel'], $m)) . '" target="_blank" rel="noopener noreferrer">WhatsApp ile gönder' . ($dh['tel'] !== '' ? ' (' . av_h($dh['tel']) . ')' : '') . '</a>'
      . '<button class="bt ik" type="button" id="davetKopya">Mesajı kopyala</button>'
      . '<form method="post" action="partner-yonetim.php">' . $c . '<input type="hidden" name="islem" value="ph_davet_sil"><button class="bt ik" type="submit">Gönderdim, şifreyi gizle</button></form></div>'
      . '<script nonce="' . av_h($nonce) . '">(function(){var b=document.getElementById("davetKopya"),t=document.getElementById("davet");if(b&&t)b.addEventListener("click",function(){t.select();try{navigator.clipboard.writeText(t.value).then(function(){b.textContent="Kopyalandı"},function(){document.execCommand("copy");b.textContent="Kopyalandı"})}catch(e){document.execCommand("copy");b.textContent="Kopyalandı"}})})();</script></section>';
  } elseif ($D) unset($_SESSION['ph_davet']);
  $bek = array(); foreach (apa_liste() as $r) if (($r['durum'] ?? '') === 'onaylandi' && empty($r['hesap'])) $bek[] = $r;
  $o .= '<section class="kart"><h2>Hesap bekleyen onaylı başvurular</h2>';
  if (!$bek) $o .= '<p class="kc">Bekleyen yok. Bir başvuruyu “Onaylandı” yapınca burada “Hesap oluştur” düğmesi çıkar.</p>';
  else { $o .= '<ul class="ls">'; foreach ($bek as $r) $o .= '<li class="kt"><div class="ust"><span><b>' . av_h(apa_basvuranAd($r)) . '</b><span class="alt">' . av_h(APA_TIP[$r['tip']] ?? '') . ' · #' . av_h($r['id']) . '</span></span>'
      . '<form method="post" action="partner-yonetim.php" data-onay="Bu partnere uygulama hesabı açılsın mı?">' . $c . '<input type="hidden" name="islem" value="ph_hesap"><input type="hidden" name="b" value="' . av_h($r['id']) . '"><button class="bt" type="submit">Hesap oluştur</button></form></div></li>';
    $o .= '</ul>'; }
  $o .= '</section>';
  foreach (array('acenta' => 'Acenta Partner hesapları', 'surucu' => 'Sürücü Partner hesapları') as $tip => $bas) {
    $L = aph_liste($tip);
    $o .= '<section class="kart"><h2>' . av_h($bas) . ' (' . count($L) . ')</h2>';
    if (!$L) { $o .= '<p class="kc">Henüz hesap yok.</p></section>'; continue; }
    $o .= '<ul class="ls">';
    foreach ($L as $h) {
      $ok = aph_gecerli($h); $bk = apd_bakiye($h['hid']); $bm = array(); foreach ($bk as $pb => $v) $bm[] = apd_para($v, $pb);
      $o .= '<li class="kt" id="h-' . av_h($h['hid']) . '"><div class="ust"><span><b>' . av_h($h['ad']) . '</b> <span class="rz ' . ($ok ? 'r-o' : 'r-p') . '">' . ($ok ? 'Aktif' : (empty($h['aktif']) ? 'Pasif' : 'Başvuru onaylı değil')) . '</span>'
        . '<span class="alt">Kullanıcı adı: <b>' . av_h($h['kullanici']) . '</b> · Son giriş: ' . av_h($h['son_giris'] !== '' ? apy_tarih($h['son_giris']) : '—') . ' · Bakiye: ' . av_h($bm ? implode(' · ', $bm) : '—') . '</span></span></div>'
        . '<div class="ak"><a class="bt ik" href="partner-yonetim.php?b=' . av_h($h['basvuru_id']) . '">' . ($tip === 'acenta' ? 'Bilgiler' : 'Başvuru') . '</a>'
        . ($tip === 'acenta' ? '<a class="bt ik" href="partner-yonetim.php?s=acenta_muhasebe&amp;h=' . av_h($h['hid']) . '">Hesap defteri</a>' : '<a class="bt ik" href="partner-yonetim.php?ekstre=' . av_h($h['hid']) . '">Ekstre (PDF)</a>')
        . '<form method="post" action="partner-yonetim.php" data-onay="Yeni şifre oluşturulsun mu? Eski şifre ve açık oturum hemen geçersiz olur.">' . $c . '<input type="hidden" name="islem" value="ph_sifre"><input type="hidden" name="h" value="' . av_h($h['hid']) . '"><button class="bt ik" type="submit">Şifre yenile / davet</button></form>'
        . '<form method="post" action="partner-yonetim.php"' . (!empty($h['aktif']) ? ' data-onay="Hesap pasif yapılsın mı? Partner uygulamaya giremez."' : '') . '>' . $c . '<input type="hidden" name="islem" value="ph_aktif"><input type="hidden" name="h" value="' . av_h($h['hid']) . '"><input type="hidden" name="v" value="' . (!empty($h['aktif']) ? '0' : '1') . '"><button class="bt ' . (!empty($h['aktif']) ? 'sil' : '') . '" type="submit">' . (!empty($h['aktif']) ? 'Pasif yap' : 'Aktif yap') . '</button></form></div>'
        . '<details class="iz"><summary>İşlem kaydı</summary><div class="tw" tabindex="0" role="region" aria-label="Tablo"><table><tr><th>Tarih</th><th>İşlem</th><th>Eski</th><th>Yeni</th></tr>'
        . implode('', array_map(function ($x) { return '<tr><td>' . av_h(apy_tarih($x['t'] ?? '')) . '</td><td>' . av_h($x['islem'] ?? '') . '</td><td>' . av_h($x['eski'] ?? '') . '</td><td>' . av_h($x['yeni'] ?? '') . '</td></tr>'; }, array_reverse((array)($h['islemler'] ?? array())))) . '</table></div></details></li>';
    }
    $o .= '</ul></section>';
  }
  return $o . '<p class="kc">Bir partnerle çalışmayı bırakırsanız hesabı “Pasif yap”ın; başvuru, belgeler, hesap ve hareketler denetim için saklanır.</p>';
}
function apy_bolum_acenta_muhasebe() { return pya_muhasebe('acenta', 'acenta_muhasebe'); }
function pya_muhasebe($tip, $bolum) {
  $c = apy_c(); $o = '<style>.hk td,.hk th{white-space:nowrap}.hk td:nth-child(2){white-space:normal;min-width:210px}.bk{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px;margin:8px 0}.bk div{background:#faf7fd;border:1px solid #e1d5ee;border-radius:12px;padding:10px}.bk b{display:block;font-size:20px}.eksi{color:#9b1c13}.arti{color:#14532d}.ipt td{color:#5a5a5a;text-decoration:line-through}td.s{text-align:right;white-space:nowrap}</style>';
  $h = pya_hid('h'); $H = $h !== '' ? aph_hesap($h) : null; if ($H && $H['tip'] !== $tip) $H = null;
  if (!$H) {
    if ($tip === 'acenta') {
      $or = apd_acentaOran();
      $o .= '<section class="kart"><h2>Acenta indirim oranı (tüm acentalar)</h2><p class="kc">Site fiyatından yapılacak indirim. Şu an: <b>%' . av_h(str_replace('.', ',', (string)$or)) . '</b>' . ($or == 0 ? ' (henüz girilmedi; acentalar site fiyatını görür)' : '') . '. Değişiklik yalnız bundan sonraki rezervasyonlara uygulanır; her rezervasyon kendi oranıyla saklanır.</p>'
        . '<form method="post" action="partner-yonetim.php">' . $c . '<input type="hidden" name="islem" value="ph_oran"><label for="oran">İndirim oranı (%)</label><input id="oran" name="oran" type="text" inputmode="decimal" maxlength="6" value="' . av_h(str_replace('.', ',', (string)$or)) . '" style="max-width:160px"><br><button class="bt" type="submit">Kaydet</button></form>'
        . '<p class="kc"><b>Cari</b>: acenta indirimli fiyatı borçlanır, araçta tahsilat yapılmaz; hesabında alacağı olmasa da cari rezervasyon yapabilir (bakiye eksiye düşer). <b>Araçta ödeme</b>: acenta rezervasyonda seçer. “İndirim misafire”: misafir indirimli fiyatı sürücüye öder, acentaya pay yazılmaz. “Komisyon acentaya”: misafir site fiyatını öder, indirim payı acentanın hesabına alacak yazılır. İptal edilen transfer hesaba yansımaz.</p></section>';
    }
    $L = aph_liste($tip);
    $o .= '<section class="kart"><h2>' . ($tip === 'acenta' ? 'Acentalar' : 'Sürücüler') . '</h2>';
    if ($tip === 'acenta' && function_exists('pe_dugme')) $o .= pe_dugme(array('acenta'));
    if (!$L) return $o . '<p class="kc">Henüz hesap yok (Partner hesapları bölümünden açılır).</p></section>';
    $o .= '<ul class="ls">';
    foreach ($L as $x) {
      $bm = array(); foreach (apd_bakiye($x['hid']) as $pb => $v) $bm[] = '<span class="' . ($v < 0 ? 'eksi' : 'arti') . '">' . av_h(apd_para($v, $pb)) . '</span>';
      $o .= '<li><a class="kt" href="partner-yonetim.php?s=' . av_h($bolum) . '&amp;h=' . av_h($x['hid']) . '"><span class="ust"><b>' . av_h($x['ad']) . '</b>' . (empty($x['aktif']) ? ' <span class="rz r-p">Pasif</span>' : '') . '</span><span class="alt">Bakiye: ' . ($bm ? implode(' · ', $bm) : '—') . '</span></a></li>';
    }
    return $o . '</ul><p class="kc">Bakiye = alacak − borç. Eksi (kırmızı): partner bize borçlu. Artı (yeşil): biz partnere borçluyuz.</p></section>';
  }
  $bas = pya_tarihG('bas'); $bit = pya_tarihG('bit'); $hid = $H['hid'];
  $o .= '<p><a class="bt ik" href="partner-yonetim.php?s=' . av_h($bolum) . '">← Tüm liste</a></p><section class="kart"><h2>' . av_h($H['ad']) . '</h2><p class="kc">' . av_h(APA_TIP[$tip] ?? '') . ' · ' . av_h($H['kullanici']) . '</p><div class="bk">';
  $bk = apd_bakiye($hid);
  if (!$bk) $o .= '<div>Bakiye<b>0</b></div>';
  foreach ($bk as $pb => $v) $o .= '<div>' . av_h($pb) . ' bakiye<b class="' . ($v < 0 ? 'eksi' : 'arti') . '">' . av_h(apd_para($v, $pb)) . '</b><small>' . ($v < 0 ? 'partner bize borçlu' : ($v > 0 ? 'biz partnere borçluyuz' : 'hesap kapalı')) . '</small></div>';
  $o .= '</div></section>';
  // süzgeç + PDF
  $q = 'partner-yonetim.php?ekstre=' . rawurlencode($hid) . ($bas !== '' ? '&amp;bas=' . $bas : '') . ($bit !== '' ? '&amp;bit=' . $bit : '');
  $o .= '<form class="kart" method="get" action="partner-yonetim.php"><input type="hidden" name="s" value="' . av_h($bolum) . '"><input type="hidden" name="h" value="' . av_h($hid) . '"><h2>Dönem</h2><div class="g2">'
    . '<div><label for="bas">Başlangıç</label><input id="bas" name="bas" type="date" value="' . av_h($bas) . '"></div><div><label for="bit">Bitiş</label><input id="bit" name="bit" type="date" value="' . av_h($bit) . '"></div></div>'
    . '<div class="ak"><button class="bt" type="submit">Göster</button><a class="bt ik" href="partner-yonetim.php?s=' . av_h($bolum) . '&amp;h=' . av_h($hid) . '&amp;bas=' . date('Y-m-01') . '&amp;bit=' . date('Y-m-t') . '">Bu ay</a><a class="bt ik" href="' . $q . '" target="_blank" rel="noopener">Ekstre PDF</a></div></form>';
  // fiyat bekleyen (midibus / fiyat sorunuz) acenta isleri
  if ($tip === 'acenta') {
    $FB = array(); foreach (apd_tumu() as $x) { $p = $x['partner'] ?? null; if (is_array($p) && ($p['acenta'] ?? '') === $hid && !empty($p['fiyat_bekliyor']) && ($x['durum'] ?? '') !== 'iptal') $FB[] = $x; }
    if ($FB) {
      $ku = apd_cariBakiye($hid);
      $o .= '<section class="kart" style="border:2px solid #b45309"><h2>Fiyatı bekleyen rezervasyonlar (' . count($FB) . ')</h2><p class="kc">Midibüs (fiyat sorunuz): site fiyatını girin; acenta fiyatı indirim oranıyla hesaplanır ve hesaba o zaman yazılır. Araçta ödemede misafirden alınacak tutar: acenta “indirim misafire” seçtiyse indirimli fiyat, “komisyon acentaya” seçtiyse site fiyatı. '
        . 'Cari işte acenta fiyatı hesabına borç yazılır; bakiyesi olması gerekmez.</p>';
      foreach ($FB as $i => $x) { $p = $x['partner']; $ay = (int)($x['ayak_toplam'] ?? 1) > 1 ? ' (' . (int)$x['ayak'] . '/' . (int)$x['ayak_toplam'] . ')' : '';
        $o .= '<form method="post" action="partner-yonetim.php" style="margin:10px 0;padding-top:10px;border-top:1px solid #eee">' . $c . '<input type="hidden" name="islem" value="ph_fiyat"><input type="hidden" name="h" value="' . av_h($hid) . '"><input type="hidden" name="geri" value="' . av_h($bolum) . '"><input type="hidden" name="k" value="' . av_h($x['token']) . '">'
          . '<p><b>' . av_h(($x['ref'] ?? '') . $ay) . '</b> · ' . av_h(av_tarih($x['tarih'] ?? '') . ' ' . ($x['saat'] ?? '')) . ' · ' . av_h(($x['nereden'] ?? '') . ' → ' . ($x['nereye'] ?? '')) . ' · ' . (int)($x['kisi'] ?? 0) . ' kişi · ' . pya_odemeAd($p) . '</p>'
          . (($p['odeme'] ?? '') === 'cari' ? '<p class="kc">Cari bakiyesi (' . av_h($p['pb'] ?? 'TRY') . '): <b>' . av_h(apd_para($ku[apd_pbOk($p['pb'] ?? '') ? $p['pb'] : 'TRY'], $p['pb'] ?? 'TRY')) . '</b></p>' : '')
          . '<label for="fy' . $i . '">Site fiyatı (' . av_h(AV_PB[$p['pb'] ?? 'TRY'] ?? 'TL') . ')</label><input id="fy' . $i . '" name="fiyat" inputmode="decimal" required placeholder="ör. 4500">'
          . (($p['odeme'] ?? '') === 'cari' ? '<label for="fo' . $i . '">Ödeme</label><select id="fo' . $i . '" name="odeme"><option value="cari">Cari (acenta hesabına borç yazılır)</option><option value="arac">Araçta ödemeye çevir (misafir sürücüye öder)</option></select>' : '')
          . '<div class="ak"><button class="bt" type="submit">Fiyatı kaydet</button></div></form>'; }
      $o .= '</section>';
    }
  }
  if ($tip === 'acenta') $o .= pya_acentaIsler($hid, $bolum);
  // elle hareket
  $o .= '<form class="kart" method="post" action="partner-yonetim.php">' . $c . '<input type="hidden" name="islem" value="ph_odeme"><input type="hidden" name="h" value="' . av_h($hid) . '"><input type="hidden" name="geri" value="' . av_h($bolum) . '"><h2>Ödeme / düzeltme gir</h2><div class="g2">'
    . '<div><label for="tur">İşlem</label><select id="tur" name="tur" required><option value="alindi">Ödeme alındı (partner bize ödedi → alacak)</option><option value="odendi">Ödeme yapıldı (biz partnere ödedik → borç)</option><option value="borc">Borç ekle (düzeltme)</option><option value="alacak">Alacak ekle (düzeltme)</option></select></div>'
    . '<div><label for="tarih">Tarih</label><input id="tarih" name="tarih" type="date" value="' . date('Y-m-d') . '" required></div>'
    . '<div><label for="tutar">Tutar</label><input id="tutar" name="tutar" type="text" inputmode="decimal" maxlength="20" required placeholder="ör. 1500"></div>'
    . '<div><label for="pb">Para birimi</label><select id="pb" name="pb">' . implode('', array_map(function ($k) { return '<option value="' . $k . '">' . $k . ' (' . av_h(AV_PB[$k]) . ')</option>'; }, array('TRY', 'EUR', 'USD', 'GBP'))) . '</select></div></div>'
    . '<label for="aciklama">Açıklama (isteğe bağlı)</label><input id="aciklama" name="aciklama" type="text" maxlength="160" placeholder="ör. Havale, dekont no">'
    . '<label for="mref">Rezervasyon no (isteğe bağlı)</label><input id="mref" name="ref" type="text" maxlength="24" autocapitalize="characters" placeholder="ör. AAV-10072 (sürücü gelmedi iadesi vb.)">'
    . '<button class="bt" type="submit">Ekle</button></form>';
  // hareketler (dönem) + yürüyen bakiye
  $T = apd_hareketler($hid); $dev = array(); $D = array();
  foreach ($T as $x) { $v = $x['tur'] === 'alacak' ? $x['tutar'] : -$x['tutar']; if ($bas !== '' && $x['tarih'] < $bas) $dev[$x['pb']] = round(($dev[$x['pb']] ?? 0) + $v, 2); elseif ($bit === '' || $x['tarih'] <= $bit) $D[] = $x; }
  $yb = $dev;
  $o .= '<section class="kart"><h2>Hareketler (' . count($D) . ')</h2>';
  if ($dev) { $dm = array(); foreach ($dev as $pb => $v) $dm[] = apd_para($v, $pb); $o .= '<p class="kc">Dönem başı bakiye: ' . av_h(implode(' · ', $dm)) . '</p>'; }
  if (!$D) $o .= '<p class="kc">Bu dönemde hareket yok.</p>';
  else {
    $o .= '<div class="tw" tabindex="0" role="region" aria-label="Hareketler tablosu"><table class="hk"><tr><th>Tarih</th><th>Açıklama</th><th>Rez. no</th><th>Borç</th><th>Alacak</th><th>Bakiye</th></tr>';
    foreach ($D as $x) { $yb[$x['pb']] = round(($yb[$x['pb']] ?? 0) + ($x['tur'] === 'alacak' ? $x['tutar'] : -$x['tutar']), 2); $v = $yb[$x['pb']];
      $o .= '<tr><td>' . av_h(av_tarih($x['tarih'])) . '</td><td>' . av_h(apd_aciklama($x)) . ($x['kaynak'] === 'manuel' ? ' <span class="rz">elle</span>' : '') . '</td><td>' . av_h($x['ref']) . '</td><td class="s">' . ($x['tur'] === 'borc' ? av_h(apd_para($x['tutar'], $x['pb'])) : '') . '</td><td class="s">' . ($x['tur'] === 'alacak' ? av_h(apd_para($x['tutar'], $x['pb'])) : '') . '</td><td class="s ' . ($v < 0 ? 'eksi' : 'arti') . '">' . av_h(apd_para($v, $x['pb'])) . '</td></tr>'; }
    $o .= '</table></div>';
  }
  $o .= '</section>';
  // elle girilenler (iptaller dahil) + defter işlem kaydı
  $M = array_reverse(apd_manuelTumu($hid));
  $o .= '<section class="kart"><h2>Elle girilen hareketler (' . count($M) . ')</h2>';
  if (!$M) $o .= '<p class="kc">Yok.</p>';
  else {
    $o .= '<div class="tw" tabindex="0" role="region" aria-label="Tablo"><table><tr><th>Tarih</th><th>Tür</th><th>Tutar</th><th>Açıklama</th><th>Giriş</th><th></th></tr>';
    foreach ($M as $x) $o .= '<tr' . (!empty($x['iptal']) ? ' class="ipt"' : '') . '><td>' . av_h(av_tarih($x['tarih'] ?? '')) . '</td><td>' . (($x['tur'] ?? '') === 'borc' ? 'Borç' : 'Alacak') . '</td><td class="s">' . av_h(apd_para($x['tutar'] ?? 0, $x['pb'] ?? 'TRY')) . '</td><td>' . av_h($x['aciklama'] ?? '') . '</td><td>' . av_h(apy_tarih($x['eklendi'] ?? '')) . '</td><td>'
      . (!empty($x['iptal']) ? 'İptal: ' . av_h(apy_tarih($x['iptal'])) : '<form method="post" action="partner-yonetim.php" data-onay="Bu hareket iptal edilsin mi? (Silinmez, iptal olarak saklanır.)">' . $c . '<input type="hidden" name="islem" value="ph_odeme_iptal"><input type="hidden" name="h" value="' . av_h($hid) . '"><input type="hidden" name="geri" value="' . av_h($bolum) . '"><input type="hidden" name="id" value="' . av_h($x['id'] ?? '') . '"><button class="bt ik" type="submit">İptal et</button></form>') . '</td></tr>';
    $o .= '</table></div>';
  }
  $DF = apd_dosya($hid);
  if (!empty($DF['islemler'])) $o .= '<details class="iz"><summary>Defter işlem kaydı</summary><div class="tw" tabindex="0" role="region" aria-label="Tablo"><table><tr><th>Tarih</th><th>İşlem</th><th>Eski</th><th>Yeni</th></tr>' . implode('', array_map(function ($x) { return '<tr><td>' . av_h(apy_tarih($x['t'] ?? '')) . '</td><td>' . av_h($x['islem'] ?? '') . '</td><td>' . av_h($x['eski'] ?? '') . '</td><td>' . av_h($x['yeni'] ?? '') . '</td></tr>'; }, array_reverse($DF['islemler']))) . '</table></div></details>';
  return $o . '</section>';
}

// Acenta isleri (son 60 gun + gelecek): durum, gec iptal / no-show / degisiklik rozetleri, 'Misafir gelmedi' dugmesi (gecmis ve bugunku isler)
function pya_rozet($p, $x) {
  $o = '';
  if (!empty($p['noshow'])) $o .= ' <span class="rz r-p">Misafir gelmedi (no-show)</span>';
  if (!empty($p['gec_iptal'])) $o .= ' <span class="rz r-p">Geç iptal – ücret iade edilmez</span>';
  elseif (!empty($p['iptal_talep']) && ($x['durum'] ?? '') !== 'iptal') $o .= ' <span class="rz">İptal talebi</span>';
  foreach ((array)($p['degisiklik_talebi'] ?? array()) as $t) if (is_array($t) && ($t['durum'] ?? '') !== 'islendi') { $o .= ' <span class="rz">Değişiklik talebi</span>'; break; }
  return $o;
}
function pya_acentaIsler($hid, $bolum) {
  $c = apy_c(); $bas = date('Y-m-d', strtotime('-60 days')); $bugun = date('Y-m-d'); $L = array();
  foreach (apd_tumu() as $x) { $p = $x['partner'] ?? null; if (is_array($p) && ($p['acenta'] ?? '') === $hid && (string)($x['tarih'] ?? '') >= $bas) $L[] = $x; }
  usort($L, function ($a, $b) { return strcmp((string)$b['tarih'] . (string)($b['saat'] ?? ''), (string)$a['tarih'] . (string)($a['saat'] ?? '')); });
  $o = '<section class="kart" id="is"><h2>Rezervasyonlar (son 60 gün ve gelecek: ' . count($L) . ')</h2><p class="kc">“Misafir gelmedi”: cari işte ücret iade edilmez (transferi yönetimde iptal etseniz de borç kalır); araçta ödemeli işte pay yazılmaz. Geç iptal (alınışa ' . APD_GEC_IPTAL_SAAT . ' saatten az kala gelen iptal talebi) cari işte de borç bırakır.</p>';
  if (!$L) return $o . '<p class="kc">Yok.</p></section>';
  $o .= '<ul class="ls">';
  foreach (array_slice($L, 0, 200) as $x) {
    $p = $x['partner']; $ay = (int)($x['ayak_toplam'] ?? 1) > 1 ? ' (' . (int)$x['ayak'] . '/' . (int)$x['ayak_toplam'] . ')' : ''; $ns = !empty($p['noshow']);
    $o .= '<li class="kt"><div class="ust"><span><b>' . av_h(($x['ref'] ?? '') . $ay) . '</b> <span class="rz">' . av_h(AV_DURUM[$x['durum'] ?? 'bekliyor'] ?? ($x['durum'] ?? '')) . '</span>' . pya_rozet($p, $x)
      . '<span class="alt">' . av_h(av_tarih($x['tarih'] ?? '') . ' ' . ($x['saat'] ?? '') . ' · ' . ($x['nereden'] ?? '') . ' → ' . ($x['nereye'] ?? '') . ' · ' . pya_odemeAd($p) . (empty($p['fiyat_bekliyor']) ? ' · ' . (($p['odeme'] ?? '') === 'cari' ? 'acenta fiyatı ' . apd_para((float)($p['acenta_fiyat'] ?? 0), $p['pb'] ?? 'TRY') : 'misafirden ' . apd_para(apd_misafirFiyat($p), $p['pb'] ?? 'TRY')) : '')) . '</span></span>';
    if ((string)($x['tarih'] ?? '') <= $bugun || $ns)
      $o .= '<form method="post" action="partner-yonetim.php" data-onay="' . ($ns ? 'No-show işareti kaldırılsın mı?' : 'Misafir gelmedi (no-show) olarak işaretlensin mi?') . '">' . $c . '<input type="hidden" name="islem" value="ph_noshow"><input type="hidden" name="h" value="' . av_h($hid) . '"><input type="hidden" name="k" value="' . av_h($x['token']) . '"><input type="hidden" name="v" value="' . ($ns ? '0' : '1') . '"><button class="bt ' . ($ns ? 'ik' : 'sil') . '" type="submit">' . ($ns ? 'No-show işaretini kaldır' : 'Misafir gelmedi (no-show)') . '</button></form>';
    $o .= '</div></li>';
  }
  return $o . '</ul></section>';
}
// Acenta talepleri: bekleyen degisiklik talepleri ('İşlendi') + bekleyen iptal talepleri
function apy_bolum_acenta_talep() {
  $c = apy_c(); $B = array(); $I = array(); $S = array();
  $AD = array('date' => 'Tarih', 'time' => 'Saat', 'flight' => 'Uçuş', 'pax' => 'Kişi', 'not' => 'Not');
  foreach (apd_tumu() as $x) {
    $p = $x['partner'] ?? null; if (!is_array($p) || (string)($p['acenta'] ?? '') === '') continue;
    foreach ((array)($p['degisiklik_talebi'] ?? array()) as $t) if (is_array($t)) { if (($t['durum'] ?? '') !== 'islendi') $B[] = array($x, $t); else $S[] = array($x, $t); }
    if (!empty($p['iptal_talep']) && ($x['durum'] ?? '') !== 'iptal') $I[] = $x;
  }
  $sat = function ($x, $t, $dugme) use ($c, $AD) {
    $p = $x['partner']; $ay = (int)($x['ayak_toplam'] ?? 1) > 1 ? ' (' . (int)$x['ayak'] . '/' . (int)$x['ayak_toplam'] . ')' : '';
    $E = (array)($t['eski'] ?? array()); $d = array();
    foreach ((array)($t['istek'] ?? array()) as $k => $v) $d[] = '<dt>' . av_h($AD[$k] ?? $k) . '</dt><dd><b>' . av_h($k === 'date' ? av_tarih((string)$v) : (string)$v) . '</b>' . (isset($E[$k]) ? ' <span class="alt">(şu an: ' . av_h($k === 'date' ? av_tarih((string)$E[$k]) : ((string)$E[$k] !== '' ? (string)$E[$k] : '—')) . ')</span>' : '') . '</dd>';
    return '<li class="kt"><div class="ust"><span><b>' . av_h(($x['ref'] ?? '') . $ay) . '</b> · ' . av_h($p['acenta_ad'] ?? '') . '<span class="alt">Talep: ' . av_h(apy_tarih($t['tarih'] ?? '')) . ($dugme ? '' : ' · İşlendi: ' . av_h(apy_tarih($t['islendi'] ?? ''))) . '</span></span></div><dl>' . implode('', $d) . '</dl>'
      . ($dugme ? '<div class="ak"><a class="bt ik" href="yonetim.php">Yönetim paneli</a><form method="post" action="partner-yonetim.php" data-onay="Değişikliği yönetim panelinde yaptınız mı? Talep “işlendi” olarak işaretlensin mi?">' . $c . '<input type="hidden" name="islem" value="ph_deg_islendi"><input type="hidden" name="k" value="' . av_h($x['token']) . '"><input type="hidden" name="t" value="' . av_h($t['id'] ?? '') . '"><button class="bt" type="submit">İşlendi</button></form></div>' : '') . '</li>';
  };
  $o = '<section class="kart"><h2>Değişiklik talepleri (' . count($B) . ')</h2><p class="kc">Kayıt kendiliğinden değişmez. Değişikliği yönetim panelinde (yonetim.php) yapın, sonra burada “İşlendi” deyin; acenta talebin durumunu uygulamada görür.</p>';
  $o .= $B ? '<ul class="ls">' . implode('', array_map(function ($a) use ($sat) { return $sat($a[0], $a[1], true); }, $B)) . '</ul>' : '<p class="kc">Bekleyen talep yok.</p>';
  $o .= '</section><section class="kart"><h2>İptal talepleri (' . count($I) . ')</h2><p class="kc">Transferi yönetim panelinde “İptal” yapın. Alınışa ' . APD_GEC_IPTAL_SAAT . ' saatten az kala gelen talep “Geç iptal” olarak işaretlenir: cari işte ücret iade edilmez (iptal etseniz de borç kalır).</p>';
  if (!$I) $o .= '<p class="kc">Bekleyen yok.</p>';
  else { $o .= '<ul class="ls">'; foreach ($I as $x) { $p = $x['partner']; $o .= '<li class="kt"><div class="ust"><span><b>' . av_h($x['ref'] ?? '') . '</b> · ' . av_h($p['acenta_ad'] ?? '') . pya_rozet($p, $x) . '<span class="alt">' . av_h(av_tarih($x['tarih'] ?? '') . ' ' . ($x['saat'] ?? '') . ' · talep ' . apy_tarih($p['iptal_talep'] ?? '') . (($p['iptal_neden'] ?? '') !== '' ? ' · ' . $p['iptal_neden'] : '')) . '</span></span></div></li>'; } $o .= '</ul>'; }
  $o .= '</section>';
  if ($S) { usort($S, function ($a, $b) { return strcmp((string)($b[1]['islendi'] ?? ''), (string)($a[1]['islendi'] ?? '')); });
    $o .= '<details class="kart iz"><summary>İşlenen değişiklik talepleri (son 30)</summary><ul class="ls">' . implode('', array_map(function ($a) use ($sat) { return $sat($a[0], $a[1], false); }, array_slice($S, 0, 30))) . '</ul></details>'; }
  return $o;
}
// Sozlesme: tip basina dil metinleri (taslak), yayinla, kabul listesi
function apy_bolum_sozlesme() {
  $c = apy_c(); $o = '<p class="kc">Partner uygulamayı açınca yayındaki metni “Kabul ediyorum” ile onaylamadan işlem yapamaz. Yeni sürüm yayınlarsanız herkes yeniden onaylar. Hiç yayınlamadıysanız onay istenmez. Kabuller (sürüm, tarih, IP özeti) hesapta silinmeden saklanır.</p>';
  $DA = array('tr' => 'Türkçe', 'en' => 'English', 'de' => 'Deutsch', 'ru' => 'Русский');
  foreach (array('acenta' => 'Acenta Partner sözleşmesi', 'surucu' => 'Sürücü Partner sözleşmesi') as $tip => $bas) {
    $D = aph_sozDosya($tip); $TS = aph_sozlesmeTaslak($tip); $s = (int)$D['surum'];
    $o .= '<section class="kart" id="soz-' . $tip . '"><h2>' . av_h($bas) . '</h2><p class="kc">' . ($s > 0 ? 'Yayında: <b>sürüm ' . $s . '</b> (' . av_h(apy_tarih($D['yayin_tarih'])) . ')' : '<b>Henüz yayınlanmadı</b> – partnerlerden onay istenmiyor.')
      . ' · Taslak: ' . (is_array($D['taslak']) ? 'kaydedildi ' . av_h(apy_tarih($D['taslak_tarih'])) : 'ilk taslak (kaydedilmedi)') . '</p>';
    if ($tip === 'acenta' && ($ce = aph_sozlesmeEski()) !== '') $o .= '<div class="fs uy"><p style="margin:0 0 8px">' . ($ce === 'yayin' ? 'Yayındaki metinde' : ($ce === 'taslakhazir' ? 'Taslak düzeltildi, ama yayındaki metinde hâlâ' : 'Taslakta')) . ' eski ödeme kuralları yazıyor. Yeni kurallar: (1) acenta bakiyesi olmasa da cari rezervasyon yapabilir; (2) araçta ödemede indirimi misafire vermeyi ya da komisyon olarak hesabına yazdırmayı seçebilir.'
      . ($ce === 'taslakhazir' ? ' Aşağıdaki “Yayınla” ile yeni metni yayınlayabilirsiniz.</p>' : '</p><form method="post" action="partner-yonetim.php">' . $c . '<input type="hidden" name="islem" value="ph_soz_eski"><button class="bt" type="submit" style="margin:0">Maddeleri taslakta düzelt (4 dil)</button></form>') . '</div>';
    $o .= '<form method="post" action="partner-yonetim.php">' . $c . '<input type="hidden" name="islem" value="ph_soz_taslak"><input type="hidden" name="tip" value="' . $tip . '">';
    foreach (APH_SOZ_DIL[$tip] as $d) $o .= '<label for="m-' . $tip . '-' . $d . '">' . av_h($DA[$d]) . '</label><textarea id="m-' . $tip . '-' . $d . '" name="m_' . $d . '" rows="14" maxlength="' . APH_SOZ_UZUN . '">' . av_h($TS[$d]) . '</textarea>';
    $o .= '<div class="ak"><button class="bt ik" type="submit">Taslak kaydet</button></div></form>';
    $o .= '<form method="post" action="partner-yonetim.php" data-onay="Kaydedilmiş taslak yayınlansın mı? Tüm ' . ($tip === 'acenta' ? 'acentalar' : 'sürücüler') . ' yeni metni kabul etmeden uygulamada işlem yapamaz.">' . $c . '<input type="hidden" name="islem" value="ph_soz_yayin"><input type="hidden" name="tip" value="' . $tip . '"><p class="kc">Yayınla, son KAYDEDİLMİŞ taslağı yayınlar. Metinde “TASLAK” yazdıkça yayınlanmaz.</p><button class="bt" type="submit">Yayınla (sürüm ' . ($s + 1) . ')</button></form>';
    $K = aph_sozlesmeKabuller($tip);
    $o .= '<h3>Kabuller</h3>';
    if (!$K) $o .= '<p class="kc">Hesap yok.</p>';
    else {
      $o .= '<div class="tw" tabindex="0" role="region" aria-label="Kabuller"><table><tr><th>Partner</th><th>Son kabul</th><th>Tarih</th><th>Tüm kabuller</th></tr>';
      foreach ($K as $k) { $son = null; foreach ($k['kabuller'] as $a) if (!$son || (int)$a['surum'] >= (int)$son['surum']) $son = $a;
        $o .= '<tr><td>' . av_h($k['ad']) . (!$k['aktif'] ? ' (pasif)' : '') . '</td><td>' . ($son ? 'sürüm ' . (int)$son['surum'] . ((int)$son['surum'] === $s ? ' ✓' : ' (eski)') : ($s > 0 ? '<b style="color:#9b1c13">kabul etmedi</b>' : '—')) . '</td><td>' . ($son ? av_h(apy_tarih($son['tarih'] ?? '')) : '') . '</td><td>'
          . av_h(implode(' · ', array_map(function ($a) { return 'v' . (int)$a['surum'] . ' ' . apy_tarih($a['tarih'] ?? ''); }, $k['kabuller']))) . '</td></tr>'; }
      $o .= '</table></div>';
    }
    if ($D['gecmis']) $o .= '<details class="iz"><summary>Yayınlanan sürümler (' . count($D['gecmis']) . ')</summary><ul>' . implode('', array_map(function ($g) { return '<li>Sürüm ' . (int)$g['surum'] . ' – ' . av_h(apy_tarih($g['tarih'] ?? '')) . '</li>'; }, array_reverse($D['gecmis']))) . '</ul></details>';
    $o .= '</section>';
  }
  return $o;
}
