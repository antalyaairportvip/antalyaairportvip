<?php
// Partner Yönetim – 3. aşama bölümleri: "Havuz" (sürücü iş havuzu) ve "Sürücü Muhasebe". partner-yonetim.php tek satırla yükler.
// Burada: $BOLUM kaydı, bu bölümlerin POST işlemleri (CSRF + giriş denetimi partner-yonetim.php'nin apy_* yardımcılarıyla) ve görünüm işlevleri.
// Sürücü muhasebesi ANA muhasebeden AYRIDIR (aav-partner-defter.php); havuza konan her kayıt 'partner' işaretini taşır.
if (!isset($BOLUM) || !function_exists('apy_csrf')) return;
require_once __DIR__ . '/aav-partner-havuz.php';
require_once __DIR__ . '/aav-partner-zaman.php';
apz_sozde(); // zamanlanmış uyarılar: en çok 5 dakikada bir, yanıttan sonra (cron kurulmasa da çalışır)

$BOLUM['havuz'] = 'Havuz';
$BOLUM['surucu_muhasebe'] = 'Sürücü Muhasebe';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && !empty($giris)) apu_bekleyen(); // bekletilen toplu havuz bildirimi (yanıttan sonra gönderilir)

function apys_pb($sec) { $o = ''; foreach (AHV_PB as $pb) $o .= '<option value="' . $pb . '"' . ($pb === $sec ? ' selected' : '') . '>' . av_h(AV_PB[$pb] ?? $pb) . '</option>'; return $o; }
function apys_tarihOk($v) { return is_string($v) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]); }
function apys_bakiyeHtml($B) {
  $o = array();
  foreach ((array)$B as $pb => $v) { $v = round((float)$v, 2); if (abs($v) < 0.005) continue; $o[] = '<b class="' . ($v < 0 ? 'eksi' : 'arti') . '">' . ($v < 0 ? '−' : '') . av_h(ahv_paraYaz(abs($v), $pb)) . '</b>'; }
  return $o ? implode(' · ', $o) : '<span class="kc">0</span>';
}

// ------------------------------------------------------------ ekstre PDF (yalnız girişli; GET, salt okuma)
if (isset($_GET['s'], $_GET['pdf']) && $_GET['s'] === 'surucu_muhasebe') {
  $h = isset($_GET['h']) && is_string($_GET['h']) ? $_GET['h'] : '';
  if (empty($giris)) { http_response_code(403); header('Content-Type: text/plain; charset=utf-8'); exit('Giriş gerekli.'); }
  if (!ahv_surucu($h)) { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); exit('Hesap bulunamadı.'); }
  $bas = isset($_GET['bas']) && apys_tarihOk($_GET['bas']) ? $_GET['bas'] : date('Y-m-01');
  $bit = isset($_GET['bit']) && apys_tarihOk($_GET['bit']) ? $_GET['bit'] : date('Y-m-d');
  if ($bas > $bit) { $x = $bas; $bas = $bit; $bit = $x; }
  apa_log('surucu ekstre ' . $h . ' ' . $bas . ' ' . $bit);
  if (!apd_pdf($h, $bas, $bit, 'tr')) { http_response_code(503); header('Content-Type: text/plain; charset=utf-8'); echo 'PDF hazırlanamadı.'; }
  exit;
}

// ------------------------------------------------------------ işlemler (yalnız bu bölümlerin işlem adları)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['islem']) && in_array($_POST['islem'], array('hv_koy', 'hv_geri', 'hv_normal', 'sm_ekle', 'sm_iptal', 'sm_puan', 'sm_aktif'), true)) {
  $isl = $_POST['islem'];
  if (!apy_csrf()) { apy_flash('Oturum doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.', 'hata'); apy_git(); }
  if (empty($giris)) { apy_flash('Oturum süresi doldu. Lütfen tekrar giriş yapın.', 'hata'); apy_git(); }
  if ($isl === 'hv_koy' || $isl === 'hv_geri' || $isl === 'hv_normal') {
    $k = isset($_POST['k']) && is_string($_POST['k']) ? $_POST['k'] : '';
    $s = $isl === 'hv_koy' ? ahv_havuzaKoy($k, apy_in('ucret', 12), apy_in('pb', 3)) : ($isl === 'hv_geri' ? ahv_geriAl($k) : ahv_normaleDondur($k));
    apa_log('havuz ' . $isl . ' ' . ($s[0] ? 'ok' : 'hata'));
    apy_flash($s[1], $s[0] ? 'ok' : 'hata'); apy_git('s=havuz');
  }
  $h = isset($_POST['h']) && is_string($_POST['h']) ? $_POST['h'] : ''; $S = ahv_surucu($h);
  if (!$S) { apy_flash('Sürücü hesabı bulunamadı.', 'hata'); apy_git('s=surucu_muhasebe'); }
  $q = 's=surucu_muhasebe&h=' . rawurlencode($h);
  if ($isl === 'sm_ekle') {
    $tur = apy_in('tur', 10); $t = av_para(apy_in('tutar', 12)); $pb = apy_in('pb', 3); $tr = apy_in('tarih', 10); $ac = av_kes1(apy_in('aciklama', 200), 200);
    if (!in_array($tur, array('odedik', 'aldik'), true) || $t === '' || (float)$t <= 0 || !in_array($pb, AHV_PB, true) || !apys_tarihOk($tr)) { apy_flash('Tür, tutar, para birimi ve tarih gerekli (tutar ör. 1500 veya 45,50).', 'hata'); apy_git($q . '#ekle'); }
    // borc = sürücü bize borçlu (biz ödeyince alacağı azalır); alacak = biz borçluyuz (sürücü bize nakit teslim edince borcu azalır)
    $e = array('tarih' => $tr, 'tur' => $tur === 'odedik' ? 'borc' : 'alacak', 'tutar' => (float)$t, 'pb' => $pb,
      'aciklama' => ($tur === 'odedik' ? 'Sürücüye ödeme' : 'Sürücüden alınan ödeme') . ($ac !== '' ? ' – ' . $ac : ''), 'ref' => '');
    $id = apd_manuelEkle($h, $e);
    apa_log('surucu muhasebe ekle ' . $h . ' ' . $e['tur'] . ' ' . $t . ' ' . $pb . ' ' . ($id ? 'ok' : 'hata'));
    apy_flash($id ? 'Ödeme kaydedildi: ' . av_paraYaz($t, $pb) . '.' : 'Kaydedilemedi.', $id ? 'ok' : 'hata'); apy_git($q);
  }
  if ($isl === 'sm_puan') {
    $k = isset($_POST['k']) && is_string($_POST['k']) ? $_POST['k'] : ''; $r = av_tokenOk($k) ? ahv_ham($k) : null;
    if (!$r || !ahv_benim($r, $h)) { apy_flash('İş bu sürücünün değil.', 'hata'); apy_git($q . '#puan'); }
    $s = ahv_puanla($k, (int)apy_in('puan', 1), apy_in('not', 300), apy_in('sorun', 10));
    apy_flash($s[1], $s[0] ? 'ok' : 'hata'); apy_git($q . '#puan');
  }
  if ($isl === 'sm_aktif') {
    $ak = apy_in('deger', 1) === '1'; $ok = aph_aktif($h, $ak);
    apa_log('surucu hesap ' . ($ak ? 'aktif' : 'pasif') . ' ' . $h . ' ' . ($ok ? 'ok' : 'hata'));
    apy_flash($ok ? ($ak ? 'Hesap aktif edildi.' : 'Hesap pasife alındı: sürücü giriş yapamaz, havuzu ve bildirimleri göremez.') : 'Değiştirilemedi.', $ok ? 'ok' : 'hata'); apy_git($q);
  }
  if ($isl === 'sm_iptal') {
    $id = apy_in('id', 64);
    $ok = $id !== '' && apd_manuelIptal($h, $id);
    apa_log('surucu muhasebe iptal ' . $h . ' ' . $id . ' ' . ($ok ? 'ok' : 'hata'));
    apy_flash($ok ? 'Kayıt iptal edildi (silinmez, iptal olarak kalır).' : 'İptal edilemedi.', $ok ? 'ok' : 'hata'); apy_git($q);
  }
}

// ------------------------------------------------------------ görünüm: Havuz
function apys_paylasMetni($L) {
  $m = '🚐 Antalya Airport VIP – açık işler (' . date('d.m.Y H:i') . ")\n"; $i = 0;
  foreach ($L as $r) { $o = ahv_ozet($r); $i++;
    $m .= "\n" . $i . ') ' . av_tarih($o['tarih']) . ($o['saat'] !== '' ? ' ' . $o['saat'] : '') . ' · ' . $o['nereden'] . ' → ' . $o['nereye'] . ' · ' . $o['kisi'] . ' kişi · ' . $o['arac'] . ' · ' . ahv_paraYaz($o['ucret'], $o['pb']); }
  return $m . "\n\nİşi ilk alan sürücü yapar. Sürücü uygulaması: " . APA_SITE . '/surucu-app/';
}
// Geri alınan (sürücüden) işler + KONTROL uyarıları. Eski sürücü kaydı 'partner.onceki_surucu' içinde; iş o yüzden ana muhasebeye girmez.
function apys_geriAlinanlar() {
  $c = apy_c(); $li = ''; $n = 0; $sinir = date('Y-m-d', time() - 400 * 86400);
  foreach (ahv_tumu() as $r) {
    $p = ahv_p($r); if (empty($p['onceki_surucu']) || (string)($r['tarih'] ?? '') < $sinir) continue;
    $n++; $G = ahv_geriKontrol($r); $tok = av_h($r['token']);
    $ad = implode(', ', array_map(function ($e) { return (string)($e['ad'] ?? '') . ' (' . apy_tarih(str_replace('T', ' ', substr((string)($e['tarih'] ?? ''), 0, 16))) . ')'; }, (array)$p['onceki_surucu']));
    $li .= '<li class="kt hk"><span class="ust"><b>' . av_h(av_tarih((string)$r['tarih']) . ' · ' . ($r['ref'] ?? '') . ' · ' . ahv_yer($r)) . '</b>'
      . ($G ? '<span class="rz r-r">KONTROL</span>' : '<span class="rz">' . av_h(AV_DURUM[$r['durum'] ?? ''] ?? ($r['durum'] ?? '')) . '</span>') . '</span>'
      . '<span class="alt">Geri alınan sürücü: ' . av_h($ad) . ' · Şimdiki sürücü: ' . av_h(trim((string)($r['surucu_ad'] ?? '')) !== '' ? $r['surucu_ad'] : '—') . ' · Durum: ' . av_h(AV_DURUM[$r['durum'] ?? ''] ?? '') . (($r['surucu_odeme'] ?? '') !== '' ? ' · Ödeme: ' . av_h($r['surucu_odeme'] === 'alindi' ? 'alındı' : 'yok') : '') . '</span>';
    foreach ($G as $g) $li .= '<p class="fs hata">KONTROL: geri alınan iş yine de yürütüldü' . ($g['guclu'] ? ' – eski sürücü (' . av_h($g['ad']) . ') yürütmüş olabilir; araçta alınan ödeme onun Sürücü Muhasebe’sine borç yazıldı.' : ' – yeni sürücü atanmış; eski sürücü de aynı bağlantıyı biliyor, kim yürüttü kontrol edin.') . '</p>';
    if (ahv_durum($r) === '')
      $li .= '<form method="post" action="partner-yonetim.php" data-onay="Eski sürücü kaydı kaldırılsın mı? İş (acenta işi değilse) normal muhasebeye döner ve partner hesabında görünmez.">' . $c . '<input type="hidden" name="islem" value="hv_normal"><input type="hidden" name="k" value="' . $tok . '"><button class="bt ik" type="submit">Kontrol ettim – normal muhasebeye döndür</button></form>';
    $li .= '</li>';
  }
  $ad = array(); foreach (ahv_kontroller('') as $k) if (strpos($k['aciklama'], 'yönetimde sürücü adı') !== false) $ad[] = '<li>' . av_h(av_tarih($k['tarih']) . ' · ' . $k['ref'] . ' · ' . $k['aciklama']) . '</li>';
  if (!$n && !$ad) return '';
  return '<section class="kart" style="margin-top:14px"><h2>Geri alınan işler ve kontroller</h2><p class="kc">Sürücüden geri alınan işin eski sürücü bağlantısı değişmez. İş sonradan yürütülürse burada “KONTROL” çıkar. Kontrol edince kaydı normal muhasebeye döndürebilirsiniz.</p>'
    . ($ad ? '<ul class="kc">' . implode('', $ad) . '</ul>' : '') . '</section>' . ($li !== '' ? '<ul class="ls">' . $li . '</ul>' : '');
}
// Belgesi dolmuş (havuzu göremez) ve 7 gün içinde dolacak sürücüler
function apys_belgeKart() {
  $E = ''; $Y = '';
  foreach (aph_liste('surucu') as $h) {
    $hid = (string)($h['hid'] ?? ''); if (!ahv_hidOk($hid) || !aph_gecerli($h)) continue; $s = ahv_surucu($hid); if (!$s) continue;
    $ad = '<a href="partner-yonetim.php?b=' . av_h(rawurlencode((string)($h['basvuru_id'] ?? ''))) . '#gecerlilik">' . av_h($s['ad']) . '</a>';
    if ($s['engel']) $E .= '<li>' . $ad . ': ' . av_h(implode(', ', array_map(function ($x) { return ahv_belgeAd($x[0]) . ' ' . av_tarih($x[1]); }, $s['belge']['gecmis']))) . '</li>';
    if ($s['belge']['yakin']) $Y .= '<li>' . $ad . ': ' . av_h(implode(', ', array_map(function ($x) { return ahv_belgeAd($x[0]) . ' ' . av_tarih($x[1]) . ' (' . $x[2] . ' gün)'; }, $s['belge']['yakin']))) . '</li>';
  }
  if ($E === '' && $Y === '') return '';
  return '<section class="kart" style="margin-top:14px" id="belge"><h2>Sürücü belgeleri</h2>'
    . ($E !== '' ? '<p class="fs hata">Belgesi dolmuş sürücüler havuzu göremez ve iş alamaz (aldıkları işleri görmeye devam eder). Yenilenen belgeyi başvuruya ekleyip tarihi güncelleyin.</p><ul>' . $E . '</ul>' : '')
    . ($Y !== '' ? '<p class="fs uy">' . AHV_BELGE_UYARI . ' gün içinde dolacak belgeler (sürücüye uygulamada uyarı ve bir bildirim gider):</p><ul>' . $Y . '</ul>' : '') . '</section>';
}
// Zamanlanmış görevler: son çalışma + cPanel Cron satırı
function apys_zamanKart() {
  $D = apz_durum(); $son = $D['son'] !== '' ? apy_tarih(str_replace('T', ' ', substr($D['son'], 0, 16))) . ' (' . ($D['kaynak'] === 'cron' ? 'cron' : ($D['kaynak'] === 'http' ? 'bağlantı' : 'panel/uygulama isteği')) . ')' : 'henüz çalışmadı';
  return '<section class="kart" style="margin-top:14px" id="zamanli"><h2>Otomatik uyarılar</h2><p class="kc">Havuzdaki iş alışa 3 saat kala hâlâ alınmadıysa uyarı VIP uygulamasından (“Sürücü atanmadı”) gelir; işi alan sürücüye alışa 2 saat kala bildirim; belgesi 7 gün içinde dolacak sürücüye bir bildirim. Her uyarı bir kez gider, misafir bilgisi yoktur.</p>'
    . '<p>Son çalışma: <b>' . av_h($son) . '</b>' . ($D['ozet'] !== '' ? ' <span class="kc">· ' . av_h($D['ozet']) . '</span>' : '') . '</p>'
    . '<p class="kc">Panel ya da sürücü uygulaması açıkken en çok 5 dakikada bir kendiliğinden çalışır. Kimse açmasa da zamanında gitmesi için cPanel → Cron Jobs’a şu satırı ekleyin (her 10 dakika):</p>'
    . '<label for="cron">Cron satırı</label><input id="cron" type="text" readonly value="' . av_h(apz_cronSatiri()) . '">'
    . '<details><summary>Cron yerine bağlantı ile (gizli)</summary><label for="cronu">Çağrılacak adres (kimseyle paylaşmayın)</label><input id="cronu" type="text" readonly value="' . av_h(apz_cronUrl()) . '"></details></section>';
}
function apy_bolum_havuz() {
  global $nonce;
  $c = apy_c(); $L = ahv_panelListe(); $acik = array(); $li = '';
  foreach ($L as $r) {
    $d = ahv_durum($r); $p = ahv_p($r); $o = ahv_ozet($r); $tok = av_h($r['token']);
    $ust = '<span class="ust"><b>' . av_h(av_tarih($o['tarih']) . ($o['saat'] !== '' ? ' ' . $o['saat'] : '')) . ' · ' . av_h($o['nereden'] . ' → ' . $o['nereye']) . '</b>';
    $alt = av_h(($r['ref'] ?? '') . ((int)($r['ayak_toplam'] ?? 1) > 1 ? ' (' . (int)$r['ayak'] . '/' . (int)$r['ayak_toplam'] . ')' : '') . ' · ' . $o['kisi'] . ' kişi · ' . $o['arac'] . ' · ' . (AV_DURUM[$r['durum'] ?? ''] ?? ($r['durum'] ?? '')))
      . (!empty($p['acenta_ad']) ? ' · Acenta: ' . av_h($p['acenta_ad']) : '');
    $f = '';
    if ($d === 'acik') {
      $uyar = trim((string)($r['surucu_ad'] ?? '')) !== '' ? '<p class="fs hata">Yönetim panelinde sürücü atanmış (' . av_h($r['surucu_ad']) . '); havuz sürücüleri bu işi alamaz. Havuzdan geri alın.</p>'
        : (($r['durum'] ?? '') === 'iptal' ? '<p class="fs hata">Transfer iptal edildi; havuzdan geri alın.</p>' : (ahv_gecti($r) ? '<p class="fs uy">Zamanı geçti; havuzdan geri alın.</p>' : ''));
      if ($uyar === '') $acik[] = $r;
      $ust .= '<span class="rz r-y">Havuzda · ' . av_h(ahv_paraYaz($p['ucret'] ?? '', (string)($p['ucret_pb'] ?? 'TRY'))) . '</span></span>';
      $f = $uyar . '<form method="post" action="partner-yonetim.php" class="hv">' . $c . '<input type="hidden" name="islem" value="hv_koy"><input type="hidden" name="k" value="' . $tok . '">'
        . '<label for="u-' . $tok . '">Ücret</label><input id="u-' . $tok . '" name="ucret" type="text" inputmode="decimal" maxlength="12" required value="' . av_h($p['ucret'] ?? '') . '">'
        . '<label for="p-' . $tok . '">Para birimi</label><select id="p-' . $tok . '" name="pb">' . apys_pb((string)($p['ucret_pb'] ?? 'TRY')) . '</select>'
        . '<button class="bt ik" type="submit">Ücreti güncelle</button></form>'
        . '<form method="post" action="partner-yonetim.php" data-onay="Bu iş havuzdan geri alınsın mı?">' . $c . '<input type="hidden" name="islem" value="hv_geri"><input type="hidden" name="k" value="' . $tok . '"><button class="bt sil" type="submit">Havuzdan geri al</button></form>';
    } elseif ($d === 'alindi') {
      $s = ahv_surucu((string)($p['surucu'] ?? '')); $sad = $s ? $s['ad'] : '(hesap bulunamadı)';
      $ust .= '<span class="rz r-o">Alındı · ' . av_h($sad) . '</span></span>';
      $alt .= ' · Ücret ' . av_h(ahv_paraYaz($p['ucret'] ?? '', (string)($p['ucret_pb'] ?? 'TRY'))) . ' · Plaka ' . av_h($r['plaka'] ?? '') . ' · Alış ' . av_h(apy_tarih(str_replace('T', ' ', substr((string)($p['alis_tarih'] ?? ''), 0, 16))));
      if (!$s || !ahv_adUyumlu($r, $s)) $f .= '<p class="fs hata">KONTROL: ücret ve araçta alınan ödeme ' . av_h($sad) . ' hesabına yazılmıyor (yönetimdeki sürücü adı farklı).</p>';
      if (!in_array($r['durum'] ?? '', array('alindi', 'tamam'), true))
        $f .= '<p class="fs uy">Geri alırsanız ' . av_h($sad) . ' adlı sürücüye mutlaka haber verin: eski sürücü bağlantısı (sofor.php) çalışmaya devam eder.</p>'
          . '<form method="post" action="partner-yonetim.php" data-onay="' . av_h('Bu iş ' . $sad . ' adlı sürücüden geri alınsın mı? Eski sürücü bağlantısı çalışmaya devam eder: sürücüye mutlaka haber verin. Sürücü bilgileri yönetim kaydından silinir.') . '">' . $c . '<input type="hidden" name="islem" value="hv_geri"><input type="hidden" name="k" value="' . $tok . '"><button class="bt sil" type="submit">Sürücüden geri al</button></form>';
    } else {
      $ust .= '</span>';
      $f = '<form method="post" action="partner-yonetim.php" class="hv">' . $c . '<input type="hidden" name="islem" value="hv_koy"><input type="hidden" name="k" value="' . $tok . '">'
        . '<label for="u-' . $tok . '">Sürücüye ödenecek ücret</label><input id="u-' . $tok . '" name="ucret" type="text" inputmode="decimal" maxlength="12" required placeholder="ör. 1500">'
        . '<label for="p-' . $tok . '">Para birimi</label><select id="p-' . $tok . '" name="pb">' . apys_pb('TRY') . '</select>'
        . '<button class="bt" type="submit">Havuza koy</button></form>';
    }
    $li .= '<li class="kt hk">' . $ust . '<span class="alt">' . $alt . '</span>' . $f . '</li>';
  }
  $o2 = apys_geriAlinanlar();
  $m = apys_paylasMetni($acik);
  $nc = apu_cihazToplam();
  $o = '<section class="kart"><h2>Sürücü iş havuzu</h2><p><b>Bildirim alacak sürücü cihazı: ' . $nc . '</b></p><p class="kc">Havuza yeni iş koyduğunuzda, uygulamada “Bildirimleri aç” diyen onaylı sürücülerin telefonuna bildirim gider (art arda konan işler için tek bildirim; misafir bilgisi yok). Sürücüsü olmayan gelecek transferler. Ücreti yazıp “Havuza koy” deyin; onaylı Sürücü Partnerler işi uygulamada görür (misafir adı ve telefonu görünmez), ilk kabul eden alır. '
    . 'Alınan iş yönetim panelinde atanmış sürücü olarak görünür. Havuzdaki işler ana muhasebeye girmez; ücret Sürücü Muhasebe’de izlenir.</p></section>';
  $o .= $li !== '' ? '<ul class="ls">' . $li . '</ul>' : '<p class="bos">Sürücüsü olmayan gelecek transfer yok.</p>';
  $o .= $o2 . apys_belgeKart() . apys_zamanKart();
  $o .= '<section class="kart" style="margin-top:14px"><h2>Havuz listesini paylaş</h2><p class="kc">WhatsApp grubunuza yapıştırmak için (misafir bilgisi yok). Açık iş: ' . count($acik) . '.</p>'
    . '<label for="paylas">Paylaşım metni</label><textarea id="paylas" rows="8" readonly>' . av_h($m) . '</textarea>'
    . '<div class="ak"><button class="bt ik" type="button" id="kopyala">Metni kopyala</button><a class="bt wa" href="https://wa.me/?text=' . rawurlencode($m) . '" target="_blank" rel="noopener">WhatsApp’ta paylaş</a></div></section>'
    . '<script nonce="' . av_h($nonce) . '">(function(){var b=document.getElementById("kopyala"),t=document.getElementById("paylas");if(!b||!t)return;b.addEventListener("click",function(){t.select();var ok=false;try{if(navigator.clipboard){navigator.clipboard.writeText(t.value);ok=true}else ok=document.execCommand("copy")}catch(e){}b.textContent=ok?"Kopyalandı ✓":"Metni seçip kopyalayın"})})();</script>'
    . '<style>.hk form{margin-top:8px}.hk .hv{display:grid;grid-template-columns:1fr;gap:0 10px}@media(min-width:700px){.hk .hv{grid-template-columns:1fr 160px auto;align-items:end}.hk .hv label{grid-row:1}.hk .hv input,.hk .hv select,.hk .hv .bt{grid-row:2}}</style>';
  return $o;
}

// ------------------------------------------------------------ görünüm: Sürücü Muhasebe
function apys_puanMetin($po) {
  return ($po['ort'] !== null ? '★ ' . number_format($po['ort'], 1, ',', '') . ' (' . $po['sayi'] . ' puan)' : 'puan yok') . ' · ' . $po['is'] . ' tamamlanan iş'
    . ' · geç kaldı ' . $po['gec'] . ' · gelmedi ' . $po['gelmedi'] . ' · şikayet ' . $po['sikayet'];
}
function apys_toplam($T) { $o = array(); foreach ((array)$T as $pb => $v) if (abs($v) >= 0.005) $o[] = ahv_paraYaz($v, $pb); return $o ? implode(' · ', $o) : '0'; }
// Ödeme/tahsil düğmesi: bakiye tutarıyla doldurulmuş "Ödeme gir" formunu açar; sahip kontrol edip Kaydet'e basar
function apys_odemeDugme($hid, $B, $hafta) {
  $o = '';
  foreach ((array)$B as $pb => $v) { $v = round((float)$v, 2); if (abs($v) < 0.005) continue;
    $q = 'partner-yonetim.php?s=surucu_muhasebe&h=' . rawurlencode($hid) . '&on_tur=' . ($v > 0 ? 'odedik' : 'aldik') . '&on_tutar=' . rawurlencode(number_format(abs($v), 2, '.', '')) . '&on_pb=' . $pb . '&on_ac=' . rawurlencode('Haftalık ' . av_tarih($hafta[0]) . '–' . av_tarih($hafta[1])) . '#ekle';
    $o .= '<a class="bt' . ($v > 0 ? '' : ' ik') . '" href="' . av_h($q) . '">' . ($v > 0 ? 'Ödeme yapıldı: ' : 'Tahsil edildi: ') . av_h(ahv_paraYaz(abs($v), $pb)) . '</a>'; }
  return $o;
}
function apys_haftaListe($L) {
  $hf = ahv_hafta(); $li = '';
  foreach ($L as $x) { $hid = (string)($x['hid'] ?? ''); if (!ahv_hidOk($hid)) continue; $s = ahv_surucu($hid); $W = ahv_haftaOzet($hid);
    if (!$W['hareket'] && !array_filter($W['bakiye'], function ($v) { return abs($v) >= 0.005; })) continue;
    $li .= '<li class="kt hk"><span class="ust"><b><a href="partner-yonetim.php?s=surucu_muhasebe&amp;h=' . av_h(rawurlencode($hid)) . '&amp;hafta=' . av_h($hf[0]) . '#hafta">' . av_h($s ? $s['ad'] : $hid) . '</a></b><span>' . apys_bakiyeHtml($W['bakiye']) . '</span></span>'
      . '<span class="alt">Bu hafta kazanılan: ' . av_h(apys_toplam($W['kazanc'])) . ' · araçta alınan: ' . av_h(apys_toplam($W['tahsil'])) . ' · ödenen: ' . av_h(apys_toplam($W['odenen'])) . '</span>'
      . '<div class="ak">' . apys_odemeDugme($hid, $W['bakiye'], $hf) . '</div></li>'; }
  return '<section class="kart" id="haftalik"><h2>Bu hafta ödenecekler</h2><p class="kc">' . av_h(av_tarih($hf[0]) . ' – ' . av_tarih($hf[1])) . ' (Pazartesi–Pazar). Bakiye tüm zamanların toplamıdır; düğme “Ödeme gir” formunu bu tutarla doldurur, siz kontrol edip kaydedersiniz.</p></section>'
    . ($li !== '' ? '<ul class="ls">' . $li . '</ul>' : '<p class="bos">Bu hafta hareketi ya da açık bakiyesi olan sürücü yok.</p>');
}
// Sürücü detayında: seçilen haftanın hareketleri
function apys_haftaDetay($h) {
  $g = isset($_GET['hafta']) && apys_tarihOk($_GET['hafta']) ? $_GET['hafta'] : null; $W = ahv_haftaOzet($h, $g); $hq = av_h(rawurlencode($h));
  $on = date('Y-m-d', strtotime($W['bas'] . ' -7 days')); $so = date('Y-m-d', strtotime($W['bas'] . ' +7 days'));
  $o = '<section class="kart" id="hafta"><h2>Haftalık görünüm</h2><p><b>' . av_h(av_tarih($W['bas']) . ' – ' . av_tarih($W['bit'])) . '</b> (Pazartesi–Pazar)</p>'
    . '<div class="ak"><a class="bt ik" href="partner-yonetim.php?s=surucu_muhasebe&amp;h=' . $hq . '&amp;hafta=' . $on . '#hafta">← Önceki hafta</a><a class="bt ik" href="partner-yonetim.php?s=surucu_muhasebe&amp;h=' . $hq . '#hafta">Bu hafta</a><a class="bt ik" href="partner-yonetim.php?s=surucu_muhasebe&amp;h=' . $hq . '&amp;hafta=' . $so . '#hafta">Sonraki hafta →</a></div>'
    . '<p>Kazanılan (tamamlanan işler): <b>' . av_h(apys_toplam($W['kazanc'])) . '</b> · Araçta alınan: <b>' . av_h(apys_toplam($W['tahsil'])) . '</b> · Ödenen: <b>' . av_h(apys_toplam($W['odenen'])) . '</b> · Sürücüden alınan: <b>' . av_h(apys_toplam($W['alinan'])) . '</b></p>';
  if ($W['hareket']) { $o .= '<ul class="kc">'; foreach ($W['hareket'] as $e) $o .= '<li>' . av_h(av_tarih($e['tarih']) . ' · ' . (function_exists('apd_aciklama') ? apd_aciklama($e) : $e['aciklama']) . ' · ' . ($e['tur'] === 'alacak' ? '+' : '−') . ahv_paraYaz($e['tutar'], $e['pb'])) . '</li>'; $o .= '</ul>'; }
  else $o .= '<p class="kc">Bu hafta hareket yok.</p>';
  return $o . '<p>Bakiye (tüm zamanlar): ' . apys_bakiyeHtml($W['bakiye']) . '</p><div class="ak">' . apys_odemeDugme($h, $W['bakiye'], array($W['bas'], $W['bit'])) . '</div></section>';
}
// Sürücü detayında: işler için puan + sorun işareti (notlar sürücüye gösterilmez)
function apys_puanKart($h) {
  $c = apy_c(); $L = ahv_puanIsler($h); $po = ahv_puanOzet($h);
  $o = '<section class="kart" id="puan"><h2>Puan ve sorunlar</h2><p>' . av_h(apys_puanMetin($po)) . '</p><p class="kc">Yıldız yalnız tamamlanan işe verilir; “Sorun” her işe konabilir. Notlar ve puanlar sürücüye gösterilmez' . (AHV_PUAN_GOSTER ? ' (yalnız ortalama görünür)' : '') . '.</p>';
  if (!$L) return $o . '<p class="kc">Puanlanacak iş yok (tamamlanan ya da zamanı geçmiş havuz işi).</p></section>';
  $o .= '<ul class="ls">';
  foreach ($L as $r) { $p = ahv_p($r); $oz = ahv_ozet($r); $tok = av_h($r['token']); $tm = ($r['durum'] ?? '') === 'tamam';
    $sp = '<option value="0">—</option>'; for ($i = 5; $i >= 1; $i--) $sp .= '<option value="' . $i . '"' . ((int)($p['puan'] ?? 0) === $i ? ' selected' : '') . '>' . str_repeat('★', $i) . ' ' . $i . '</option>';
    $ss = '<option value="">Sorun yok</option>'; foreach (AHV_SORUN as $k => $v) $ss .= '<option value="' . $k . '"' . (($p['sorun'] ?? '') === $k ? ' selected' : '') . '>' . av_h($v) . '</option>';
    $o .= '<li class="kt hk"><span class="ust"><b>' . av_h(av_tarih($oz['tarih']) . ($oz['saat'] !== '' ? ' ' . $oz['saat'] : '') . ' · ' . ($r['ref'] ?? '') . ' · ' . $oz['nereden'] . ' → ' . $oz['nereye']) . '</b><span class="rz' . ($tm ? '' : ' r-y') . '">' . av_h(AV_DURUM[$r['durum'] ?? ''] ?? ($r['durum'] ?? '')) . '</span></span>'
      . (isset(AHV_SORUN[$p['sorun'] ?? '']) ? '<span class="alt"><span class="rz r-r">' . av_h(AHV_SORUN[$p['sorun']]) . '</span></span>' : '')
      . '<form method="post" action="partner-yonetim.php" class="pf">' . $c . '<input type="hidden" name="islem" value="sm_puan"><input type="hidden" name="h" value="' . av_h($h) . '"><input type="hidden" name="k" value="' . $tok . '">'
      . ($tm ? '<div><label for="pu-' . $tok . '">Puan</label><select id="pu-' . $tok . '" name="puan">' . $sp . '</select></div>' : '<input type="hidden" name="puan" value="0">')
      . '<div><label for="so-' . $tok . '">Sorun</label><select id="so-' . $tok . '" name="sorun">' . $ss . '</select></div>'
      . '<div class="gn"><label for="no-' . $tok . '">Not (yalnız siz görürsünüz)</label><input id="no-' . $tok . '" name="not" type="text" maxlength="300" value="' . av_h((string)($p['puan_not'] ?? '')) . '"></div>'
      . '<button class="bt ik" type="submit">Kaydet</button></form></li>'; }
  return $o . '</ul></section>';
}
function apy_bolum_surucu_muhasebe() {
  $h = isset($_GET['h']) && is_string($_GET['h']) ? $_GET['h'] : '';
  $css = '<style>.eksi{color:#a3261b}.arti{color:#14532d}td.n{text-align:right;white-space:nowrap}tr.ip td{color:#8a8091;text-decoration:line-through}.tf{display:flex;gap:10px;flex-wrap:wrap;align-items:end}.tf>div{flex:1 1 140px}.ak{display:flex;gap:8px;flex-wrap:wrap;margin-top:8px}.pf{display:flex;gap:8px 10px;flex-wrap:wrap;align-items:end;margin-top:8px}.pf>div{flex:1 1 130px}.pf>.gn{flex:3 1 220px}h2.ab{margin:18px 0 8px}</style>';
  if ($h === '') {
    $L = aph_liste('surucu'); $o = $css . '<section class="kart"><h2>Sürücü Muhasebe</h2><p class="kc">Yalnız Sürücü Partner hesapları; ana muhasebeden ayrıdır. Bakiye <b class="arti">artı</b>: biz sürücüye borçluyuz · <b class="eksi">eksi</b>: sürücü bize borçlu (araçta aldığı ödemeler).</p></section>';
    if (function_exists('pe_dugme')) $o .= pe_dugme(array('surucu')); // panelden sürücü ekleme (partner-yonetim-ekle.php)
    if (!$L) return $o . '<p class="bos">Henüz Sürücü Partner hesabı yok (Hesaplar bölümünden onaylı başvuruya hesap açılır).</p>';
    $o .= apys_haftaListe($L) . '<h2 class="ab">Sürücüler</h2><ul class="ls">';
    foreach ($L as $x) { $hid = (string)($x['hid'] ?? ''); if (!ahv_hidOk($hid)) continue; $s = ahv_surucu($hid);
      $nk = count(ahv_kontroller($hid)); $po = ahv_puanOzet($hid);
      $o .= '<li><a class="kt" href="partner-yonetim.php?s=surucu_muhasebe&amp;h=' . av_h(rawurlencode($hid)) . '"><span class="ust"><b>' . av_h($s ? $s['ad'] : $hid) . ($nk ? ' <span class="rz r-r">KONTROL ' . $nk . '</span>' : '') . '</b><span>' . apys_bakiyeHtml(apd_bakiye($hid)) . '</span></span>'
        . '<span class="alt">' . av_h((string)($x['kullanici'] ?? '')) . (empty($x['aktif']) ? ' · pasif' : '') . ($s && $s['engel'] ? ' · belgesi dolmuş' : '') . ' · ' . apys_puanMetin($po) . '</span></a></li>'; }
    return $o . '</ul>';
  }
  $S = ahv_surucu($h);
  if (!$S) return '<p class="bos">Sürücü hesabı bulunamadı.</p><p><a class="bt ik" href="partner-yonetim.php?s=surucu_muhasebe">← Sürücü Muhasebe</a></p>';
  $bas = isset($_GET['bas']) && apys_tarihOk($_GET['bas']) ? $_GET['bas'] : date('Y-m-01', strtotime('-2 months', strtotime(date('Y-m-01'))));
  $bit = isset($_GET['bit']) && apys_tarihOk($_GET['bit']) ? $_GET['bit'] : date('Y-m-d', strtotime('+60 days'));
  if ($bas > $bit) { $x = $bas; $bas = $bit; $bit = $x; }
  $c = apy_c(); $hq = av_h(rawurlencode($h));
  $o = $css . '<p><a class="bt ik" href="partner-yonetim.php?s=surucu_muhasebe">← Sürücü Muhasebe</a></p>'
    . '<section class="kart"><h2>' . av_h($S['ad']) . '</h2><p class="kc">' . av_h((string)($S['hesap']['kullanici'] ?? '')) . ($S['onayli'] ? '' : ' · iş almaya kapalı (hesap pasif ya da başvuru onaylı değil)') . '</p>'
    . '<p>Bakiye: ' . apys_bakiyeHtml(apd_bakiye($h)) . '</p><p class="kc">Artı: biz sürücüye borçluyuz · eksi: sürücü bize borçlu.</p>'
    . ($S['engel'] ? '<p class="fs hata">Belgesi dolmuş: ' . av_h(implode(', ', array_map(function ($x) { return ahv_belgeAd($x[0]) . ' ' . av_tarih($x[1]); }, $S['belge']['gecmis']))) . ' – havuzu göremez.</p>' : '')
    . '<form method="post" action="partner-yonetim.php" data-onay="' . (!empty($S['hesap']['aktif']) ? 'Bu sürücü pasife alınsın mı? Giriş yapamaz, havuzu ve bildirimleri göremez. Sonra yeniden aktif edebilirsiniz.' : 'Bu sürücü hesabı yeniden aktif edilsin mi?') . '">' . $c
    . '<input type="hidden" name="islem" value="sm_aktif"><input type="hidden" name="h" value="' . av_h($h) . '"><input type="hidden" name="deger" value="' . (!empty($S['hesap']['aktif']) ? '0' : '1') . '">'
    . '<button class="bt ' . (!empty($S['hesap']['aktif']) ? 'sil' : 'ik') . '" type="submit">' . (!empty($S['hesap']['aktif']) ? 'Pasife al' : 'Aktif et') . '</button></form></section>'
    . apys_haftaDetay($h) . apys_puanKart($h);
  $o .= '<section class="kart"><h2>Hareketler</h2><form method="get" action="partner-yonetim.php" class="tf"><input type="hidden" name="s" value="surucu_muhasebe"><input type="hidden" name="h" value="' . av_h($h) . '">'
    . '<div><label for="bas">Başlangıç</label><input id="bas" name="bas" type="date" value="' . av_h($bas) . '"></div><div><label for="bit">Bitiş</label><input id="bit" name="bit" type="date" value="' . av_h($bit) . '"></div>'
    . '<button class="bt ik" type="submit">Göster</button><a class="bt" href="partner-yonetim.php?s=surucu_muhasebe&amp;h=' . $hq . '&amp;pdf=1&amp;bas=' . av_h($bas) . '&amp;bit=' . av_h($bit) . '">Ekstre PDF</a></form>';
  // dönem hareketleri + yürüyen bakiye (para birimine göre); iptal edilen elle kayıtlar üstü çizili, bakiyeye girmez
  $dev = array(); $L = array();
  foreach (apd_hareketler($h) as $e) { $v = $e['tur'] === 'alacak' ? $e['tutar'] : -$e['tutar']; if ($e['tarih'] < $bas) $dev[$e['pb']] = round(($dev[$e['pb']] ?? 0) + $v, 2); elseif ($e['tarih'] <= $bit) $L[] = $e; }
  foreach (apd_manuelTumu($h) as $e) if (!empty($e['iptal']) && (string)($e['tarih'] ?? '') >= $bas && (string)($e['tarih'] ?? '') <= $bit) { $e['kaynak'] = 'manuel'; $e['__ip'] = 1; $L[] = $e; }
  usort($L, function ($a, $b) { return strcmp((string)$a['tarih'], (string)$b['tarih']) ?: strcmp((string)($a['id'] ?? ''), (string)($b['id'] ?? '')); });
  if ($dev) { $dm = array(); foreach ($dev as $pb => $v) $dm[] = ahv_paraYaz($v, $pb); $o .= '<p class="kc">Dönem başı bakiye: ' . av_h(implode(' · ', $dm)) . '</p>'; }
  if (!$L) $o .= '<p class="kc">Bu aralıkta hareket yok.</p>';
  else {
    $yb = $dev;
    $o .= '<div class="tw" tabindex="0" role="region" aria-label="Hareketler tablosu"><table><thead><tr><th scope="col">Tarih</th><th scope="col">Açıklama</th><th scope="col">Rez.</th><th scope="col">Borç</th><th scope="col">Alacak</th><th scope="col">Bakiye</th><th scope="col"><span class="kc">İşlem</span></th></tr></thead><tbody>';
    foreach ($L as $e) {
      $ip = !empty($e['__ip']); $pb = (string)($e['pb'] ?? 'TRY'); $tt = av_h(ahv_paraYaz($e['tutar'] ?? 0, $pb));
      if (!$ip) $yb[$pb] = round(($yb[$pb] ?? 0) + ($e['tur'] === 'alacak' ? $e['tutar'] : -$e['tutar']), 2);
      $v = $yb[$pb] ?? 0; $kt = strpos((string)($e['aciklama'] ?? ''), 'KONTROL') === 0;
      $o .= '<tr' . ($ip ? ' class="ip"' : '') . '><td>' . av_h(av_tarih((string)$e['tarih'])) . '</td><td>' . ($kt ? '<span class="rz r-r">KONTROL</span> ' : '') . av_h(function_exists('apd_aciklama') && !$ip ? apd_aciklama($e) : (string)($e['aciklama'] ?? '')) . (($e['kaynak'] ?? '') === 'manuel' ? ' <span class="rz">elle</span>' : '') . ($ip ? ' <span class="rz r-r">iptal ' . av_h(apy_tarih((string)$e['iptal'])) . '</span>' : '') . '</td><td>' . av_h((string)($e['ref'] ?? '')) . '</td>'
        . '<td class="n">' . ($e['tur'] === 'borc' ? $tt : '') . '</td><td class="n">' . ($e['tur'] === 'alacak' ? $tt : '') . '</td><td class="n ' . ($ip ? '' : ($v < 0 ? 'eksi' : 'arti')) . '">' . ($ip ? '' : av_h(($v < 0 ? '−' : '') . ahv_paraYaz(abs($v), $pb))) . '</td><td>';
      if (($e['kaynak'] ?? '') === 'manuel' && !$ip)
        $o .= '<form method="post" action="partner-yonetim.php" data-onay="Bu elle girilen kayıt iptal edilsin mi? (Silinmez, iptal olarak görünür.)">' . $c . '<input type="hidden" name="islem" value="sm_iptal"><input type="hidden" name="h" value="' . av_h($h) . '"><input type="hidden" name="id" value="' . av_h((string)$e['id']) . '"><button class="bt ik" type="submit" style="margin:0">İptal</button></form>';
      $o .= '</td></tr>';
    }
    $o .= '</tbody></table></div>';
  }
  $K = ahv_kontroller($h);
  if ($K) {
    $o .= '<h3>Kontrol gereken işler (hesaba yazılmadı, tutar 0)</h3><ul class="kc">';
    foreach ($K as $k) $o .= '<li><span class="rz r-r">KONTROL</span> ' . av_h(av_tarih($k['tarih']) . ' · ' . $k['ref'] . ' · ' . $k['aciklama']) . ' · 0</li>';
    $o .= '</ul><p class="kc">Ayrıntı ve çözüm: Havuz bölümü. Yönetimde sürücü adını havuz sürücüsünün adıyla aynı yaparsanız ücret ve ödeme hesaba kendiliğinden yazılır.</p>';
  }
  // "Ödeme yapıldı / Tahsil edildi" düğmesinden: form bakiye tutarıyla dolu gelir, sahip kontrol edip kaydeder
  $onT = isset($_GET['on_tur']) && in_array($_GET['on_tur'], array('odedik', 'aldik'), true) ? $_GET['on_tur'] : '';
  $onU = $onT !== '' && isset($_GET['on_tutar']) && is_string($_GET['on_tutar']) ? av_para(substr($_GET['on_tutar'], 0, 12)) : '';
  $onP = isset($_GET['on_pb']) && in_array($_GET['on_pb'], AHV_PB, true) ? $_GET['on_pb'] : 'TRY';
  $onA = $onT !== '' && isset($_GET['on_ac']) && is_string($_GET['on_ac']) ? av_kes1($_GET['on_ac'], 100) : '';
  $o .= '</section><section class="kart" id="ekle"><h2>Ödeme gir</h2>' . ($onU !== '' ? '<p class="fs uy">Tutar bakiyeyle dolduruldu: ' . av_h(ahv_paraYaz($onU, $onP)) . '. Kontrol edip “Kaydet”e basın.</p>' : '') . '<form method="post" action="partner-yonetim.php">' . $c . '<input type="hidden" name="islem" value="sm_ekle"><input type="hidden" name="h" value="' . av_h($h) . '">'
    . '<label for="tur">Tür</label><select id="tur" name="tur" required><option value="odedik">Sürücüye ödedik (bakiyeden düşer)</option><option value="aldik"' . ($onT === 'aldik' ? ' selected' : '') . '>Sürücüden aldık (araçta aldığı parayı teslim etti)</option></select>'
    . '<div class="g2"><div><label for="tutar">Tutar</label><input id="tutar" name="tutar" type="text" inputmode="decimal" maxlength="12" required placeholder="ör. 1500" value="' . av_h($onU) . '"></div><div><label for="pb">Para birimi</label><select id="pb" name="pb">' . apys_pb($onP) . '</select></div></div>'
    . '<label for="tarih">Tarih</label><input id="tarih" name="tarih" type="date" required value="' . date('Y-m-d') . '">'
    . '<label for="aciklama">Açıklama (isteğe bağlı)</label><input id="aciklama" name="aciklama" type="text" maxlength="200" placeholder="ör. havale, nakit" value="' . av_h($onA) . '">'
    . '<button class="bt" type="submit">Kaydet</button></form><p class="kc">Kayıtlar silinmez; yanlış kayıt “İptal” ile işaretlenir ve işlem kaydında kalır.</p></section>';
  return $o;
}
