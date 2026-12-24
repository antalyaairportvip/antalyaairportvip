<?php
// Partner Yönetim – 2. aşama bölümleri (partner-yonetim.php tek satırla yükler; tek başına çalışmaz):
//   'hesaplar'        onaylanan Acenta + Sürücü partnerlere uygulama hesabı: oluştur, şifre yenile, pasif/aktif, WhatsApp ile davet (şifre yalnız bir kez gösterilir)
//   'acenta_muhasebe' acenta hesap defteri: bakiye (para birimine göre), hareketler, elle ödeme girişi (alındı/ödendi, iptal = işaret), ekstre PDF; indirim oranı ayarı
// Mevcut muhasebeden (yonetim.php / muhasebe.php) AYRIDIR. Veriler: aav-partner-hesap.php, aav-partner-defter.php.
// pya_muhasebe($tip, $bolum) genel yazıldı: sürücü muhasebesi de aynı ekranı kullanabilir (pya_muhasebe('surucu', 'surucu_muhasebe')).
if (!isset($BOLUM) || !function_exists('apy_git')) return;
require_once __DIR__ . '/aav-partner-defter.php';
if (is_file(__DIR__ . '/aav-partner-havuz.php')) require_once __DIR__ . '/aav-partner-havuz.php'; // 3. aşama: sürücü hareketleri sağlayıcısı (varsa)
$ayarAd = $BOLUM['ayarlar'] ?? null; unset($BOLUM['ayarlar']);
$BOLUM['hesaplar'] = 'Partner hesapları';
$BOLUM['acenta_muhasebe'] = 'Acenta Muhasebe';
if ($ayarAd !== null) $BOLUM['ayarlar'] = $ayarAd; // ayarlar en sonda kalsın
unset($ayarAd);

function pya_hid($k) { $v = $_POST[$k] ?? ($_GET[$k] ?? ''); return is_string($v) && aph_hidOk($v) ? $v : ''; }
function pya_tarihG($k) { $v = $_GET[$k] ?? ''; return is_string($v) && apd_tarihOk($v) ? $v : ''; }
function pya_bolum($v) { global $BOLUM; return is_string($v) && isset($BOLUM[$v]) && substr($v, -9) === 'muhasebe' ? $v : 'acenta_muhasebe'; }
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
    $id = apd_manuelEkle($h, array('tarih' => apy_in('tarih', 10), 'tur' => $T[$tur], 'tutar' => $tutar, 'pb' => apy_in('pb', 3), 'aciklama' => isset($ON[$tur]) ? $ON[$tur] . ($ac !== '' ? ' – ' . $ac : '') : $ac));
    apy_flash($id !== '' ? 'Hareket eklendi.' : 'Eklenemedi: tarih, tutar ve para birimini kontrol edin.', $id !== '' ? 'ok' : 'hata'); apy_git($geri);
  }
  if ($is === 'ph_fiyat' && $h !== '') { // fiyat sorunuz (midibus) acenta isi: sahip site fiyatini girer (kaydin para biriminde); acenta fiyati indirimle hesaplanir
    $tk = is_string($_POST['k'] ?? null) && av_tokenOk($_POST['k']) ? $_POST['k'] : ''; $v = apd_tutar(apy_in('fiyat', 20)); $ok = false;
    if ($tk !== '' && $v > 0 && $v < 10000000) {
      $y = av_trYol($tk); $fh = @fopen($y . '.lock', 'c'); if ($fh) @flock($fh, LOCK_EX);
      $x = av_transfer($tk); $p = $x['partner'] ?? null;
      if ($x && is_array($p) && ($p['acenta'] ?? '') === $h && !empty($p['fiyat_bekliyor'])) {
        $pb = apd_pbOk($p['pb'] ?? '') ? $p['pb'] : 'TRY'; $v = round($v, 2);
        $p['site_fiyat'] = $v; $p['acenta_fiyat'] = apd_acentaFiyat($v, (float)($p['indirim_oran'] ?? 0), $pb); unset($p['fiyat_bekliyor']); $p['fiyat_girildi'] = date('Y-m-d H:i:s');
        $x['partner'] = $p; if (($p['odeme'] ?? '') === 'arac') { $x['tahsil'] = av_para((string)$v); $x['tahsil_pb'] = $pb; }
        $x['guncelleme'] = date('c'); $ok = av_kaydet($x);
        if ($ok) apa_log('acenta fiyat girildi ' . $h . ' ' . ($x['ref'] ?? '') . ' ' . $v . ' ' . $pb);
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
        . '<div class="ak"><a class="bt ik" href="partner-yonetim.php?b=' . av_h($h['basvuru_id']) . '">Başvuru</a>'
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
        . '<p class="kc"><b>Cari</b>: acenta indirimli fiyatı borçlanır, araçta tahsilat yapılmaz. <b>Araçta ödeme</b>: misafir site fiyatını sürücüye öder, acentanın indirim payı alacak yazılır. İptal edilen transfer hesaba yansımaz.</p></section>';
    }
    $L = aph_liste($tip);
    $o .= '<section class="kart"><h2>' . ($tip === 'acenta' ? 'Acentalar' : 'Sürücüler') . '</h2>';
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
      $o .= '<section class="kart" style="border:2px solid #b45309"><h2>Fiyatı bekleyen rezervasyonlar (' . count($FB) . ')</h2><p class="kc">Midibüs (fiyat sorunuz): site fiyatını girin; acenta fiyatı indirim oranıyla hesaplanır ve hesaba o zaman yazılır. Araçta ödemede tahsil tutarı da bu fiyat olur.</p>';
      foreach ($FB as $i => $x) { $p = $x['partner']; $ay = (int)($x['ayak_toplam'] ?? 1) > 1 ? ' (' . (int)$x['ayak'] . '/' . (int)$x['ayak_toplam'] . ')' : '';
        $o .= '<form method="post" action="partner-yonetim.php" style="margin:10px 0;padding-top:10px;border-top:1px solid #eee">' . $c . '<input type="hidden" name="islem" value="ph_fiyat"><input type="hidden" name="h" value="' . av_h($hid) . '"><input type="hidden" name="geri" value="' . av_h($bolum) . '"><input type="hidden" name="k" value="' . av_h($x['token']) . '">'
          . '<p><b>' . av_h(($x['ref'] ?? '') . $ay) . '</b> · ' . av_h(av_tarih($x['tarih'] ?? '') . ' ' . ($x['saat'] ?? '')) . ' · ' . av_h(($x['nereden'] ?? '') . ' → ' . ($x['nereye'] ?? '')) . ' · ' . (int)($x['kisi'] ?? 0) . ' kişi · ' . (($p['odeme'] ?? '') === 'cari' ? 'cari' : 'araçta ödeme') . '</p>'
          . '<label for="fy' . $i . '">Site fiyatı (' . av_h(AV_PB[$p['pb'] ?? 'TRY'] ?? 'TL') . ')</label><input id="fy' . $i . '" name="fiyat" inputmode="decimal" required placeholder="ör. 4500"><div class="ak"><button class="bt" type="submit">Fiyatı kaydet</button></div></form>'; }
      $o .= '</section>';
    }
  }
  // elle hareket
  $o .= '<form class="kart" method="post" action="partner-yonetim.php">' . $c . '<input type="hidden" name="islem" value="ph_odeme"><input type="hidden" name="h" value="' . av_h($hid) . '"><input type="hidden" name="geri" value="' . av_h($bolum) . '"><h2>Ödeme / düzeltme gir</h2><div class="g2">'
    . '<div><label for="tur">İşlem</label><select id="tur" name="tur" required><option value="alindi">Ödeme alındı (partner bize ödedi → alacak)</option><option value="odendi">Ödeme yapıldı (biz partnere ödedik → borç)</option><option value="borc">Borç ekle (düzeltme)</option><option value="alacak">Alacak ekle (düzeltme)</option></select></div>'
    . '<div><label for="tarih">Tarih</label><input id="tarih" name="tarih" type="date" value="' . date('Y-m-d') . '" required></div>'
    . '<div><label for="tutar">Tutar</label><input id="tutar" name="tutar" type="text" inputmode="decimal" maxlength="20" required placeholder="ör. 1500"></div>'
    . '<div><label for="pb">Para birimi</label><select id="pb" name="pb">' . implode('', array_map(function ($k) { return '<option value="' . $k . '">' . $k . ' (' . av_h(AV_PB[$k]) . ')</option>'; }, array('TRY', 'EUR', 'USD', 'GBP'))) . '</select></div></div>'
    . '<label for="aciklama">Açıklama (isteğe bağlı)</label><input id="aciklama" name="aciklama" type="text" maxlength="160" placeholder="ör. Havale, dekont no">'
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
