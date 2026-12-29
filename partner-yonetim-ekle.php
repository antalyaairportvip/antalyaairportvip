<?php
// Partner Yönetim – acenta / sürücü ekleme ve acenta bilgisini düzenleme (sahip 2026-12-29). partner-yonetim-acenta.php yükler; tek başına çalışmaz.
//   "+ Yeni acenta ekle" / "+ Yeni sürücü ekle": ZORUNLU ALAN YOK. Kayıt başvuru formundakiyle aynı biçimde (aav-veri/partner/basvuru/<id>.json, ekleyen = 'panel', durumu Onaylandı) yazılır,
//   hesabı hemen açılır (aph_olustur). Kullanıcı adı ve şifreyi sahip yazabilir; boş bırakılırsa otomatik üretilir. Şifre yalnız bir kez, var olan "Giriş bilgileri" kartında görünür.
//   "Bilgileri düzenle": YALNIZ acenta kaydında; değişen her alan eski/yeni değeriyle işlem kaydına yazılır, hesaptaki ad/telefon kopyası da yenilenir.
// Sürücü bölümüne yalnız EKLE düğmesi kondu (sahip 2026-12-29: "Sürücü partner bölümüne sadece ekle butonunu ilave edeceksin diğer işlemler sadece acenta partner bölümünde").
if (!isset($BOLUM) || !function_exists('apy_git')) return;

const PE_AD = array('acenta' => 'acenta', 'surucu' => 'sürücü');
const PE_AD1 = array('acenta' => 'Acenta', 'surucu' => 'Sürücü');
const PE_ALAN = array('acenta' => array('marka' => 'Acenta adı', 'yetkili' => 'Yetkili ad soyad', 'tel' => 'Telefon / WhatsApp', 'eposta' => 'E-posta', 'sehir' => 'Şehir', 'ulke' => 'Ülke'),
  'surucu' => array('ad' => 'Ad soyad', 'tel' => 'Telefon / WhatsApp', 'eposta' => 'E-posta', 'sehir' => 'Şehir'));
const PE_ALAN2 = array('acenta' => array('firma' => 'Firma unvanı (resmî)', 'belge_no' => 'TÜRSAB belge no / lisans no', 'vergi' => 'Vergi dairesi / vergi no', 'web' => 'Web sitesi'),
  'surucu' => array('firma' => 'Firma unvanı', 'diller' => 'Bildiği diller'));
const PE_DIL = array('acenta' => array('tr' => 'Türkçe', 'en' => 'İngilizce', 'de' => 'Almanca', 'ru' => 'Rusça'), 'surucu' => array('tr' => 'Türkçe', 'en' => 'İngilizce')); // sürücü uygulaması TR + EN
const PE_ARAC_SAT = 4; // sürücü ekleme formunda en fazla araç

function pe_temiz($v, $n) { return trim(av_sub(trim((string)preg_replace('/[\s\x00-\x1F\x7F]+/u', ' ', (string)$v)), $n)); }
function pe_al($tip) { // formdaki bilgiler (uzunluk sınırları başvuru formuyla aynı)
  $S = apa_sema($tip); $o = array();
  foreach (array_keys(PE_ALAN[$tip] + PE_ALAN2[$tip]) as $k) $o[$k] = pe_temiz(apy_in($k, 400), (int)$S[$k][3]);
  return $o;
}
function pe_araclar() { // sürücünün araçları; hiçbir hücresi dolu olmayan satır atlanır
  $o = array();
  for ($i = 0; $i < PE_ARAC_SAT; $i++) {
    $r = array(); foreach (array_keys(APA_ARAC) as $k) { $v = $_POST['a_' . $k][$i] ?? ''; $r[$k] = is_string($v) ? pe_temiz($v, $k === 'marka' ? 80 : 12) : ''; }
    foreach (array('yil' => 4, 'koltuk' => 2) as $k => $n) $r[$k] = substr((string)preg_replace('/\D+/', '', $r[$k]), 0, $n);
    $r['plaka'] = av_upper($r['plaka']);
    if (implode('', $r) !== '') $o[] = $r;
  }
  return $o;
}
function pe_dilAl($tip) { $d = apy_in('dil', 2); return isset(PE_DIL[$tip][$d]) ? $d : 'tr'; }
function pe_adVar($V) { foreach (array('marka', 'firma', 'yetkili', 'ad') as $k) if (($V[$k] ?? '') !== '') return true; return false; }
function pe_siradakiAd($tip) { // hiç ad yazılmadıysa: Acenta 1, Acenta 2 … / Sürücü 1 …
  $n = 0; foreach (aph_liste($tip) as $h) if (preg_match('/^' . PE_AD1[$tip] . ' (\d{1,6})$/u', (string)($h['ad'] ?? ''), $m)) $n = max($n, (int)$m[1]);
  return PE_AD1[$tip] . ' ' . ($n + 1);
}
// Engellemeyen uyarılar (kayıt yine yapılır)
function pe_uyari($tip, $V, $ad, $hid, $AR = array()) {
  $u = array(); $w = av_telWa($V['tel']);
  if ($V['tel'] !== '' && !preg_match('/^[1-9]\d{7,14}$/', $w)) $u[] = 'telefon numarası eksik ya da hatalı görünüyor';
  if ($V['eposta'] !== '' && !filter_var($V['eposta'], FILTER_VALIDATE_EMAIL)) $u[] = 'e-posta adresi hatalı görünüyor';
  if ($tip === 'surucu') { $pl = 0; foreach ($AR as $x) if ($x['plaka'] !== '') $pl++; if (!$pl) $u[] = 'plaka yazılmadı, bu sürücü havuzdan iş alamaz'; }
  foreach (aph_liste($tip) as $h) {
    if (($h['hid'] ?? '') === $hid) continue;
    $t = av_telWa((string)($h['tel'] ?? ''));
    if (av_lower((string)($h['ad'] ?? '')) === av_lower($ad)) { $u[] = 'aynı adda başka bir ' . PE_AD[$tip] . ' hesabı da var (' . $h['kullanici'] . ')'; break; }
    if ($w !== '' && $t === $w) { $u[] = 'aynı telefonla başka bir ' . PE_AD[$tip] . ' hesabı da var (' . $h['ad'] . ')'; break; }
  }
  return $u ? ' Dikkat: ' . implode('; ', $u) . '.' : '';
}

// ------------------------------------------------------------ işlemler (POST, CSRF)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $giris && apy_csrf() && is_string($_POST['islem'] ?? null) && strncmp($_POST['islem'], 'pe_', 3) === 0) {
  $is = $_POST['islem'];
  if ($is === 'pe_ekle') {
    $tk = apy_in('tk', 16); $tk = preg_match('/^[a-f0-9]{16}$/D', $tk) ? $tk : '';
    if ($tk !== '' && isset($_SESSION['pe_biten'][$tk])) apy_git('s=hesaplar'); // düğmeye iki kez basıldı: ikinci kayıt açılmaz
    $tip = ($_POST['tip'] ?? '') === 'surucu' ? 'surucu' : 'acenta'; $V = pe_al($tip); $dil = pe_dilAl($tip); $not = apy_in('not', 2000); $AR = $tip === 'surucu' ? pe_araclar() : array();
    $kulHam = apy_in('kul', 60); $kul = aph_kulDuzelt($kulHam); $sifre = apy_in('sifre', 100); $hata = '';
    if ($kulHam !== '' && !aph_kulOk($kul)) $hata = 'Kullanıcı adı en az 3 karakter olmalı (harf ve rakam). İsterseniz boş bırakın, otomatik oluşturulur.';
    elseif ($kul !== '' && aph_kullaniciVar($kul)) $hata = '“' . $kul . '” kullanıcı adı başka bir partnerde var. Başka bir ad yazın ya da boş bırakın.';
    elseif ($sifre !== '' && !aph_sifreOk($sifre)) $hata = 'Şifre en az ' . APH_SIFRE_EN_AZ . ' karakter olmalı. İsterseniz boş bırakın, otomatik oluşturulur.';
    if ($hata === '') {
      if (!pe_adVar($V)) $V[$tip === 'acenta' ? 'marka' : 'ad'] = pe_siradakiAd($tip);
      $r = apa_yeniKayit($tip, $dil, ''); $t = date('Y-m-d H:i:s');
      $r['ekleyen'] = 'panel'; $r['alanlar'] = $V; $r['araclar'] = $AR; $r['not'] = $not; $r['durum'] = 'onaylandi';
      $r['gecmis'] = array(array('t' => $t, 'durum' => 'onaylandi'));
      $r['islemler'] = array(array('t' => $t, 'islem' => PE_AD1[$tip] . ' panelden eklendi', 'eski' => '', 'yeni' => APA_DURUM['onaylandi']));
      $o = apa_kaydet($r) ? aph_olustur($r['id'], $kul, $sifre) : array('hata' => 'Kaydedilemedi, tekrar deneyin.');
      if (!empty($o['hata'])) { apa_sil($r['id']); $hata = $o['hata']; } // hesap açılamadıysa yarım kayıt kalmasın
    }
    if ($hata !== '') { $_SESSION['pe_form'] = array('tip' => $tip, 'V' => $V, 'AR' => $AR, 'dil' => $dil, 'not' => $not, 'kul' => $kulHam, 't' => time()); apy_flash($hata, 'hata'); apy_git('s=hesaplar&ekle=' . $tip); }
    unset($_SESSION['pe_form']);
    if ($tk !== '') { $_SESSION['pe_biten'][$tk] = 1; $_SESSION['pe_biten'] = array_slice($_SESSION['pe_biten'], -20, null, true); }
    $_SESSION['ph_davet'] = array('hid' => $o['hid'], 'sifre' => $o['sifre'], 't' => time());
    apa_log($tip . ' panelden eklendi ' . $r['id'] . ' ' . $o['hid']);
    apy_flash(PE_AD1[$tip] . ' eklendi: ' . aph_adBul($r) . '. Giriş bilgilerini aşağıdan gönderin.' . pe_uyari($tip, $V, aph_adBul($r), $o['hid'], $AR));
    apy_git('s=hesaplar');
  }
  if ($is === 'pe_duzenle') {
    $id = apy_in('b', 40); if (!apa_idOk($id)) apy_git();
    $K = apa_kilit(apa_kayitYol($id)); $r = apa_kayit($id);
    if (!$r || ($r['tip'] ?? '') !== 'acenta') { apa_kilitBirak($K); apy_flash('Kayıt bulunamadı.', 'hata'); apy_git(); }
    $V = pe_al('acenta'); $dil = pe_dilAl('acenta'); $DL = PE_DIL['acenta']; $S = apa_sema('acenta'); $n = 0; $eskiAd = aph_adBul($r); $eskiA = (array)$r['alanlar']; $E = array();
    if (!pe_adVar($V)) $V['marka'] = $eskiAd !== '' ? $eskiAd : pe_siradakiAd('acenta'); // adsız kayıt olmasın
    foreach ($V as $k => $v) {
      $e = (string)($eskiA[$k] ?? ''); if ($e === $v) continue;
      apa_iz($r, 'Bilgi değişti (panel): ' . $S[$k][0], $e, $v); $r['alanlar'][$k] = $v; $n++;
      if ($k === 'yetkili' || $k === 'tel' || $k === 'eposta') $E[$k] = $v;
    }
    if ($dil !== (string)($r['dil'] ?? 'tr')) { apa_iz($r, 'Bilgi değişti (panel): Dil', $DL[$r['dil'] ?? ''] ?? '', $DL[$dil]); $r['dil'] = $dil; $E['dil'] = $dil; $n++; }
    if (!$n) { apa_kilitBirak($K); apy_flash('Değişiklik yok.'); apy_git('b=' . $id); }
    $ok = apa_kaydet($r); apa_kilitBirak($K); $hid = is_string($r['hesap'] ?? null) ? $r['hesap'] : '';
    if ($ok && aph_adBul($r) !== $eskiAd) $E['ad'] = aph_adBul($r);
    if ($ok && $hid !== '' && $E) $ok = aph_bilgiEsitle($hid, $E);
    if ($ok) apa_log('acenta bilgisi duzenlendi ' . $id);
    apy_flash($ok ? 'Bilgiler kaydedildi.' . pe_uyari('acenta', $V, aph_adBul($r), $hid) : 'Kaydedilemedi, tekrar deneyin.', $ok ? 'ok' : 'hata'); apy_git('b=' . $id);
  }
  apy_git('s=hesaplar');
}

// ------------------------------------------------------------ görünüm
function pe_dugme($T = array('acenta', 'surucu')) { $o = '<p class="ak">'; foreach ($T as $t) $o .= '<a class="bt" href="partner-yonetim.php?s=hesaplar&amp;ekle=' . $t . '">+ Yeni ' . PE_AD[$t] . ' ekle</a>'; return $o . '</p>'; }
function pe_rozet($r) { return ($r['ekleyen'] ?? '') === 'panel' ? ' <span class="rz r-i">Siz eklediniz</span>' : ''; }
function pe_girdi($k, $et, $v, $n) {
  $ek = array('tel' => 'inputmode="tel" placeholder="+90 5xx xxx xx xx"', 'eposta' => 'inputmode="email" autocapitalize="none" spellcheck="false"', 'web' => 'inputmode="url" autocapitalize="none" spellcheck="false"', 'marka' => 'placeholder="ör. Güneş Tur"');
  return '<div><label for="pe_' . $k . '">' . av_h($et) . '</label><input id="pe_' . $k . '" name="' . $k . '" type="text" autocomplete="off" maxlength="' . (int)$n . '" value="' . av_h($v) . '" ' . ($ek[$k] ?? '') . '></div>';
}
function pe_alanlar($tip, $V, $dil, $acik, $ek = '') {
  $S = apa_sema($tip); $o = '<div class="g2">'; $o2 = '';
  foreach (PE_ALAN[$tip] as $k => $et) $o .= pe_girdi($k, $et, $V[$k] ?? '', $S[$k][3]);
  foreach (PE_ALAN2[$tip] as $k => $et) { $o2 .= pe_girdi($k, $et, $V[$k] ?? '', $S[$k][3]); if (($V[$k] ?? '') !== '') $acik = true; }
  $o .= '<div><label for="pe_dil">Mesaj dili</label><select id="pe_dil" name="dil">';
  foreach (PE_DIL[$tip] as $k => $et) $o .= '<option value="' . $k . '"' . ($k === $dil ? ' selected' : '') . '>' . $et . '</option>';
  return $o . '</select></div></div>' . $ek . '<details class="iz"' . ($acik ? ' open' : '') . '><summary>Diğer bilgiler (' . ($tip === 'acenta' ? 'resmî unvan, TÜRSAB no, vergi no, web' : 'firma, bildiği diller') . ')</summary><div class="g2">' . $o2 . '</div></details>';
}
function pe_aracForm($AR) {
  $sat = function ($i) use ($AR) { $o = '<div class="g2">'; foreach (APA_ARAC as $k => $et) $o .= '<div><label for="pe_a' . $k . $i . '">' . av_h($et) . '</label><input id="pe_a' . $k . $i . '" name="a_' . $k . '[' . $i . ']" type="text" autocomplete="off" maxlength="' . ($k === 'marka' ? 80 : 12) . '"'
      . ($k === 'yil' || $k === 'koltuk' ? ' inputmode="numeric"' : '') . ($k === 'plaka' ? ' autocapitalize="characters" placeholder="07 ABC 123"' : ($k === 'marka' ? ' placeholder="ör. Mercedes Vito"' : '')) . ' value="' . av_h($AR[$i][$k] ?? '') . '"></div>'; return $o . '</div>'; };
  $o = '<h3>Araç</h3><p class="kc">Sürücünün havuzdan iş alabilmesi için plaka gerekir. Şimdi bilmiyorsanız boş bırakabilirsiniz.</p>' . $sat(0) . '<details class="iz"' . (count($AR) > 1 ? ' open' : '') . '><summary>Başka araçları da var</summary>';
  for ($i = 1; $i < PE_ARAC_SAT; $i++) $o .= '<h3>' . ($i + 1) . '. araç</h3>' . $sat($i);
  return $o . '</details>';
}
function pe_ekleForm($tip) {
  $tip = $tip === 'surucu' ? 'surucu' : 'acenta'; $ac = $tip === 'acenta';
  global $nonce; $F = $_SESSION['pe_form'] ?? null; unset($_SESSION['pe_form']);
  if (!is_array($F) || ($F['t'] ?? 0) < time() - 1800 || $F['tip'] !== $tip) $F = array('V' => array(), 'AR' => array(), 'dil' => 'tr', 'not' => '', 'kul' => '');
  return '<p><a class="bt ik" href="partner-yonetim.php?s=hesaplar">← Partner hesapları</a></p>'
    . '<form class="kart" id="pe_f" method="post" action="partner-yonetim.php" autocomplete="off">' . apy_c() . '<input type="hidden" name="islem" value="pe_ekle"><input type="hidden" name="tip" value="' . $tip . '"><input type="hidden" name="tk" value="' . bin2hex(random_bytes(8)) . '">'
    . '<h2>Yeni ' . PE_AD[$tip] . ' ekle</h2><p class="kc">Hiçbir alan zorunlu değil. Bildiklerinizi yazın' . ($ac ? ', kalanını sonra “Bilgileri düzenle” ile ekleyebilirsiniz' : '') . '.</p>'
    . pe_alanlar($tip, $F['V'], $F['dil'], false, $ac ? '' : pe_aracForm($F['AR']))
    . '<h3>Uygulama giriş bilgileri</h3><p class="kc">Kullanıcı adı ve şifreyi siz belirleyebilirsiniz. Boş bırakırsanız otomatik oluşturulur.' . ($ac ? ' Acenta isterse sonra uygulamasından değiştirir.' : '') . '</p><div class="g2">'
    . '<div><label for="pe_kul">Kullanıcı adı</label><input id="pe_kul" name="kul" type="text" autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false" maxlength="30" value="' . av_h($F['kul']) . '" placeholder="boş = otomatik"></div>'
    . '<div><label for="pe_sifre">Şifre (en az ' . APH_SIFRE_EN_AZ . ' karakter)</label><input id="pe_sifre" name="sifre" type="text" autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false" maxlength="72" value="" placeholder="boş = otomatik"></div></div>'
    . '<label for="pe_not">İç not (yalnız panelde görünür)</label><textarea id="pe_not" name="not" rows="2" maxlength="2000">' . av_h($F['not']) . '</textarea>'
    . '<button class="bt" type="submit">' . ($ac ? 'Acentayı ekle' : 'Sürücüyü ekle') . '</button></form>'
    . '<script nonce="' . av_h($nonce) . '">(function(){var f=document.getElementById("pe_f"),g=0;f.addEventListener("submit",function(e){if(g){e.preventDefault();return}var d=[].some.call(f.querySelectorAll("input[type=text],textarea"),function(i){return i.value.trim()!==""});'
    . 'if(!d&&!confirm("Hiçbir bilgi yazmadınız. “' . av_h(pe_siradakiAd($tip)) . '” adıyla eklensin mi?")){e.preventDefault();return}g=1;setTimeout(function(){g=0},8000)})})();</script>';
}
function pe_duzenleForm($r) {
  return '<p><a class="bt ik" href="partner-yonetim.php?b=' . av_h($r['id']) . '">← Acentaya dön</a></p>'
    . '<form class="kart" method="post" action="partner-yonetim.php" autocomplete="off">' . apy_c() . '<input type="hidden" name="islem" value="pe_duzenle"><input type="hidden" name="b" value="' . av_h($r['id']) . '">'
    . '<h2>Bilgileri düzenle</h2><p class="kc">Hiçbir alan zorunlu değil. Değişiklikler eski ve yeni hâliyle işlem kaydına yazılır. Kullanıcı adı ve şifre burada değişmez; şifre için Partner hesapları bölümündeki “Şifre yenile” kullanılır.</p>'
    . pe_alanlar('acenta', (array)$r['alanlar'], isset(PE_DIL['acenta'][$r['dil'] ?? '']) ? $r['dil'] : 'tr', true)
    . '<button class="bt" type="submit">Kaydet</button></form>';
}
