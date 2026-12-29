<?php
// Antalya Airport VIP – Partner Yönetim paneli (Acenta Partner + Sürücü Partner başvuruları). Adres: /partner-yonetim.php (sitede bağlantı verilmez).
// Giriş: yonetim.php ile AYNI kullanıcı adı/şifre (av_girisDene) ve aynı hatalı deneme kilidi (av_kilitli/av_basarisiz/av_basarili).
// Oturum yonetim.php'den AYRI (çerez adı aavpartner, yalnız bu adrese gönderilir). Her POST'ta CSRF belirteci. Arama motorlarına kapalı.
// Telefona/tablete "Partner Yönetim" uygulaması olarak eklenebilir: /partner-yonetim.webmanifest + /partner-yonetim-sw.js (yalnız bu adres; hiçbir şey önbelleğe alınmaz).
// Bölümler ?s=... ile seçilir; yeni bölüm (ör. acenta/sürücü muhasebe, partner hesapları) $BOLUM dizisine eklenir ve apy_bolum_<ad>() yazılır.
// Kayıt saklama: onaylanmış (bir kez bile onaylanmış) başvuru SİLİNEMEZ, yalnız "Pasif / Arşiv" yapılır; her işlem kayda eklenir (islemler);
// eklenen belge eskisinin üzerine yazılmaz; "Belge dosyası indir" = tüm belgeler + özet (HTML) tek ZIP (yalnız girişli).
// Veri: aav-veri/partner/ (bkz. aav-partner.php). yonetim.php, muhasebe.php, rezervasyon.php ve aav-ortak.php DEĞİŞMEZ.
require __DIR__ . '/aav-ortak.php';
require __DIR__ . '/aav-partner.php';

$nonce = base64_encode(random_bytes(12));
@ini_set('display_errors', '0');
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store, max-age=0');

// ------------------------------------------------------------ oturum
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
$sd = av_alt('oturum/partner'); // aylık tam yedek 'oturum' klasörünü almaz
if ($sd !== '') @session_save_path($sd);
@ini_set('session.use_strict_mode', '1');
@ini_set('session.use_only_cookies', '1');
@ini_set('session.gc_maxlifetime', '43200');
@ini_set('session.gc_probability', '1'); @ini_set('session.gc_divisor', '100'); // ayri oturum klasoru: eski oturumlari PHP kendisi temizlesin
session_name('aavpartner');
if (PHP_VERSION_ID >= 70300) session_set_cookie_params(array('lifetime' => 0, 'path' => '/partner-yonetim.php', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax')); // her degisiklik POST + CSRF; Lax, WhatsApp/e-posta baglantisiyla gelince oturumu korur
else session_set_cookie_params(0, '/partner-yonetim.php; samesite=Lax', '', $https, true);
session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$ip = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '0';
$giris = !empty($_SESSION['pu']) && !empty($_SESSION['pt']) && $_SESSION['pt'] > time() - 43200 && !empty($_SESSION['ps']) && $_SESSION['ps'] > time() - 7200;
if (!$giris && !empty($_SESSION['pu'])) $_SESSION = array('csrf' => $_SESSION['csrf']);
if ($giris) $_SESSION['ps'] = time();

$BOLUM = array('basvurular' => 'Başvurular', 'ayarlar' => 'Bildirim ayarları'); // ileride: 'acenta_muhasebe', 'surucu_muhasebe', 'hesaplar'

function apy_flash($m, $tur = 'ok') { $_SESSION['flash'] = array($m, $tur); }
function apy_git($q = '') { header('Location: partner-yonetim.php' . ($q !== '' ? '?' . $q : ''), true, 303); exit; }
function apy_in($k, $n) { return isset($_POST[$k]) && is_string($_POST[$k]) ? av_sub(trim(str_replace("\r\n", "\n", $_POST[$k])), $n) : ''; }
function apy_csrf() { return isset($_POST['c']) && is_string($_POST['c']) && hash_equals($_SESSION['csrf'], $_POST['c']); }
function apy_c() { return '<input type="hidden" name="c" value="' . av_h($_SESSION['csrf']) . '">'; }
function apy_boy($b) { return $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.') . ' MB' : max(1, round($b / 1024)) . ' KB'; }
function apy_belgeAd($tip, $alan) { $b = apa_belgeSema($tip); return $alan === 'diger' ? 'Diğer belge' : ($b[$alan][0] ?? $alan); }
function apy_tarih($t) { $p = explode(' ', (string)$t); return av_tarih($p[0] ?? '') . (isset($p[1]) ? ' ' . substr($p[1], 0, 5) : ''); }
require __DIR__ . '/partner-yonetim-acenta.php'; // 2. aşama: Partner hesapları + Acenta Muhasebe (bölümler $BOLUM'a eklenir)

// ------------------------------------------------------------ aşama eklentileri: her aşama kendi bölümlerini ($BOLUM + apy_bolum_<ad>() + kendi POST işlemleri) ayrı dosyada kaydeder. Bir satır = bir aşama.
require __DIR__ . '/partner-yonetim-surucu.php'; // 3. aşama: Havuz + Sürücü Muhasebe

// ------------------------------------------------------------ belge görüntüleme (yalnız girişli; sıkı ad denetimi)
if (isset($_GET['dosya'])) {
  $id = isset($_GET['b']) && is_string($_GET['b']) ? $_GET['b'] : ''; $dn = is_string($_GET['dosya']) ? $_GET['dosya'] : '';
  if (!$giris) { http_response_code(403); header('Content-Type: text/plain; charset=utf-8'); exit('Giriş gerekli.'); }
  $r = apa_idOk($id) && apa_dosyaOk($dn) ? apa_kayit($id) : null; $bul = null;
  if ($r) foreach ((array)$r['dosyalar'] as $d) if (($d['ad'] ?? '') === $dn) $bul = $d;
  $bd = $bul ? apa_belgeDir($id) : ''; $f = $bd !== '' ? $bd . '/' . $dn : '';
  if (!$bul || $f === '' || !is_file($f) || is_link($f) || strpos((string)realpath($f), (string)realpath($bd) . '/') !== 0) { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); exit('Belge bulunamadı.'); }
  $ext = pathinfo($dn, PATHINFO_EXTENSION); $CT = array('jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf');
  header('Content-Type: ' . $CT[$ext]);
  header("Content-Security-Policy: sandbox; default-src 'none'; img-src 'self'; style-src 'unsafe-inline'"); // PDF/resim icinde betik calismaz
  header('Content-Length: ' . filesize($f));
  header('Cache-Control: private, no-store, max-age=0');
  header('Content-Disposition: ' . (!empty($_GET['indir']) ? 'attachment' : 'inline') . '; filename="' . $id . '-' . preg_replace('/[^a-z_]/', '', $bul['alan']) . '-' . substr($dn, 0, 6) . '.' . $ext . '"');
  readfile($f); exit;
}

// ------------------------------------------------------------ belge dosyası (ZIP: tüm belgeler + başvuru özeti; yalnız girişli)
function apy_ozetHtml($r) {
  $h = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
  $tr = function ($k, $v) use ($h) { return '<tr><th>' . $h($k) . '</th><td>' . nl2br($h($v)) . '</td></tr>'; };
  $a = (array)($r['alanlar'] ?? array()); $tip = $r['tip'];
  $o = '<!DOCTYPE html><html lang="tr"><head><meta charset="utf-8"><title>' . $h(APA_TIP[$tip] . ' #' . $r['id']) . '</title><style>body{font:14px/1.45 Arial,sans-serif;margin:24px;color:#111}'
    . 'h1{font-size:20px}h2{font-size:16px;margin-top:22px;border-bottom:1px solid #999}table{border-collapse:collapse;width:100%}th,td{border:1px solid #ccc;padding:5px 8px;text-align:left;vertical-align:top}th{width:32%;background:#f4f4f4}</style></head><body>'
    . '<h1>Antalya Airport VIP – ' . $h(APA_TIP[$tip]) . ' kaydı #' . $h($r['id']) . '</h1><p>Hazırlanma: ' . $h(date('d.m.Y H:i')) . ' · Durum: ' . $h(APA_DURUM[$r['durum']] ?? $r['durum']) . ' · Başvuru: ' . $h(apy_tarih($r['tarih'])) . ' · Form dili: ' . $h(strtoupper($r['dil'])) . '</p>'
    . '<h2>Başvuru bilgileri</h2><table>';
  foreach (apa_sema($tip) as $k => $sm) { $v = (string)($a[$k] ?? ''); if ($k === 'basvuru_tipi') $v = $v === 'sirket' ? 'Şirket' : ($v === 'sahis' ? 'Şahıs' : $v); if ($k === 'aylik') $v = APA_AYLIK[$v] ?? $v; $o .= $tr($sm[0], $v); }
  if (!empty($r['bolgeler'])) $o .= $tr('Hizmet bölgeleri', implode(', ', array_map(function ($b) { return APA_BOLGE[$b] ?? $b; }, $r['bolgeler'])));
  $o .= '</table>';
  if (!empty($r['araclar'])) { $o .= '<h2>Araçlar</h2><table><tr>'; foreach (APA_ARAC as $ad) $o .= '<th style="width:auto">' . $h($ad) . '</th>'; $o .= '</tr>'; foreach ($r['araclar'] as $x) { $o .= '<tr>'; foreach (array_keys(APA_ARAC) as $k) $o .= '<td>' . $h($x[$k] ?? '') . '</td>'; $o .= '</tr>'; } $o .= '</table>'; }
  $gs = apa_gecerlilikSema($tip); $gv = (array)($r['gecerlilik'] ?? array());
  $o .= '<h2>Belge geçerlilik tarihleri</h2><table>'; foreach ($gs as $k => $et) $o .= $tr($et, isset($gv[$k]) && $gv[$k] !== '' ? av_tarih($gv[$k]) : '—'); $o .= '</table>';
  $o .= '<h2>Belgeler (bu ZIP içindeki belgeler/ klasörü)</h2><table><tr><th style="width:auto">ZIP içindeki ad</th><th style="width:auto">Belge</th><th style="width:auto">Yüklenen dosya adı</th><th style="width:auto">Boyut</th><th style="width:auto">Eklenme</th></tr>';
  foreach ((array)$r['__zipAd'] as $i => $z) { $d = $r['dosyalar'][$i]; $o .= '<tr><td>' . $h($z) . '</td><td>' . $h(apy_belgeAd($tip, $d['alan'])) . '</td><td>' . $h($d['orijinal'] ?? '') . '</td><td>' . $h(apy_boy((int)$d['boyut'])) . '</td><td>' . $h(apy_tarih($d['eklenme'] ?? $r['tarih'])) . (($d['ekleyen'] ?? '') !== '' ? ' (' . $h($d['ekleyen']) . ')' : '') . '</td></tr>'; }
  $o .= '</table><h2>Durum geçmişi</h2><table>'; foreach ((array)($r['gecmis'] ?? array()) as $g) $o .= $tr(apy_tarih($g['t'] ?? ''), APA_DURUM[$g['durum'] ?? ''] ?? ($g['durum'] ?? '')); $o .= '</table>';
  $o .= '<h2>İşlem kaydı</h2><table><tr><th style="width:auto">Tarih</th><th style="width:auto">İşlem</th><th style="width:auto">Eski</th><th style="width:auto">Yeni</th></tr>';
  foreach ((array)($r['islemler'] ?? array()) as $g) $o .= '<tr><td>' . $h(apy_tarih($g['t'] ?? '')) . '</td><td>' . $h($g['islem'] ?? '') . '</td><td>' . $h($g['eski'] ?? '') . '</td><td>' . $h($g['yeni'] ?? '') . '</td></tr>';
  $o .= '</table>' . (($r['not'] ?? '') !== '' ? '<h2>İç not</h2><p>' . nl2br($h($r['not'])) . '</p>' : '') . '</body></html>';
  return $o;
}
function apy_zipGirdi($r, $on, &$eksik) { // bir kaydin ZIP girdileri: özet + belgeler ($on: zip içi klasör)
  $id = $r['id']; $bd = apa_belgeDir($id); $G = array(); $r['__zipAd'] = array();
  foreach ((array)$r['dosyalar'] as $i => $d) {
    $f = $bd !== '' && apa_dosyaOk($d['ad'] ?? '') ? $bd . '/' . $d['ad'] : '';
    if ($f === '' || !is_file($f) || is_link($f)) { $eksik++; $r['__zipAd'][$i] = '(dosya bulunamadı)'; continue; }
    $z = sprintf('belgeler/%02d-%s-%s', $i + 1, preg_replace('/[^a-z0-9_]/', '', $d['alan']), $d['ad']);
    $r['__zipAd'][$i] = $z; $G[] = array('ad' => $on . $z, 'dosya' => $f, 'sikistirma_yok' => 1);
  }
  array_unshift($G, array('ad' => $on . 'basvuru-ozeti.html', 'icerik' => apy_ozetHtml($r)));
  return $G;
}
function apy_zipGonder($G, $ad) {
  @set_time_limit(0); @ignore_user_abort(false);
  while (ob_get_level()) ob_end_clean();
  header('Content-Type: application/zip');
  header('Content-Disposition: attachment; filename="' . $ad . '"');
  header('Cache-Control: private, no-store, max-age=0');
  header('X-Content-Type-Options: nosniff');
  return apa_zipAkit($G, function ($b) { echo $b; flush(); });
}
if (isset($_GET['zip'])) {
  $id = isset($_GET['b']) && is_string($_GET['b']) ? $_GET['b'] : '';
  if (!$giris) { http_response_code(403); header('Content-Type: text/plain; charset=utf-8'); exit('Giriş gerekli.'); }
  $r = apa_idOk($id) ? apa_kayit($id) : null;
  if (!$r) { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); exit('Başvuru bulunamadı.'); }
  $eksik = 0; $G = apy_zipGirdi($r, $id . '/', $eksik);
  apy_zipGonder($G, 'partner-' . $r['tip'] . '-' . $id . '-' . date('Ymd') . '.zip');
  apa_log('zip ' . $id . ' (' . (count($G) - 1) . ' belge' . ($eksik ? ', ' . $eksik . ' eksik' : '') . ')');
  exit;
}

// ------------------------------------------------------------ işlemler (POST → işlem → 303 yönlendirme)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
  $islem = isset($_POST['islem']) && is_string($_POST['islem']) ? $_POST['islem'] : '';
  if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) { apy_flash('Gönderilen dosya çok büyük (sunucu sınırı aşıldı). Daha küçük bir dosya seçin.', 'hata'); apy_git(); }
  if (!apy_csrf()) { apy_flash('Oturum doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.', 'hata'); apy_git(); }
  if ($islem === 'giris') {
    $git = isset($_POST['git']) && is_string($_POST['git']) && apa_idOk($_POST['git']) ? 'b=' . $_POST['git'] : '';
    $kalan = av_kilitli($ip);
    if ($kalan > 0) { apy_flash('Çok fazla hatalı deneme. ' . ceil($kalan / 60) . ' dakika sonra tekrar deneyin.', 'hata'); apy_git($git); }
    if (av_girisDene(apy_in('u', 60), isset($_POST['p']) && is_string($_POST['p']) ? substr($_POST['p'], 0, 200) : '')) {
      av_basarili($ip);
      session_regenerate_id(true);
      $_SESSION = array('csrf' => bin2hex(random_bytes(16)), 'pu' => 1, 'pt' => time(), 'ps' => time());
      apy_git($git);
    }
    av_basarisiz($ip); usleep(800000);
    apy_flash(av_kilitli($ip) > 0 ? 'Çok fazla hatalı deneme. 15 dakika sonra tekrar deneyin.' : 'Kullanıcı adı veya şifre hatalı.', 'hata');
    apy_git($git);
  }
  if (!$giris) { apy_flash('Oturum süresi doldu. Lütfen tekrar giriş yapın.', 'hata'); apy_git(); }
  if ($islem === 'cikis') {
    if (ini_get('session.use_cookies')) { $c = session_get_cookie_params(); setcookie(session_name(), '', time() - 3600, $c['path'], $c['domain'], $c['secure'], $c['httponly']); }
    session_destroy(); session_start(); $_SESSION['csrf'] = bin2hex(random_bytes(16)); apy_flash('Çıkış yapıldı.'); apy_git();
  }
  if ($islem === 'tumzip') { // tüm kayıtlar + belgeler tek ZIP (e-posta yedeğinde belge yok; sahip kendi kopyasını alır)
    $G = array(); $eksik = 0; $n = 0;
    foreach (apa_liste() as $r) { $n++; $G = array_merge($G, apy_zipGirdi($r, 'partner-belgeleri/' . $r['tip'] . '/' . $r['id'] . '/', $eksik)); }
    if (!$n) { apy_flash('Henüz başvuru yok.', 'hata'); apy_git(); }
    apy_zipGonder($G, 'partner-belgeleri-' . date('Ymd-Hi') . '.zip');
    apa_log('tum zip (' . $n . ' kayit, ' . (count($G) - $n) . ' belge' . ($eksik ? ', ' . $eksik . ' eksik' : '') . ')');
    exit;
  }
  $id = isset($_POST['b']) && is_string($_POST['b']) && apa_idOk($_POST['b']) ? $_POST['b'] : '';
  if (in_array($islem, array('durum', 'not', 'sil', 'tarih', 'belge'), true)) {
    $KH = $id !== '' ? apa_kilit(apa_kayitYol($id)) : null; // kayıt kilidi: oku-değiştir-yaz boyunca (apy_git çıkışta PHP bırakır)
    $r = $id !== '' ? apa_kayit($id) : null;
    if (!$r) { apy_flash('Başvuru bulunamadı.', 'hata'); apy_git(); }
    if ($islem === 'sil') {
      if (!apa_silinebilir($r)) { apy_flash('Bu kayıt silinemez: onaylanmış partnerlerin bilgi ve belgeleri denetimde istenebileceği için saklanır. Çalışmayacaksanız durumu “Pasif / Arşiv” yapın.', 'hata'); apy_git('b=' . $id); }
      apa_kilitBirak($KH);
      if (apa_sil($id)) { apa_log('silindi ' . $id . ' (' . ($r['durum'] ?? '') . ')'); apy_flash('Başvuru ve belgeleri silindi.'); apy_git(); }
      apy_flash('Silinemedi.', 'hata'); apy_git('b=' . $id);
    }
    $mesaj = 'Kaydedildi.';
    if ($islem === 'durum') {
      $d = apy_in('durum', 20);
      if (!isset(APA_DURUM[$d])) { apy_flash('Geçersiz durum.', 'hata'); apy_git('b=' . $id); }
      if ($d === $r['durum']) { apy_flash('Durum zaten ' . APA_DURUM[$d] . '.'); apy_git('b=' . $id); }
      apa_iz($r, 'Durum değişti', APA_DURUM[$r['durum']] ?? $r['durum'], APA_DURUM[$d]);
      $r['durum'] = $d; $r['gecmis'][] = array('t' => date('Y-m-d H:i:s'), 'durum' => $d); $mesaj = 'Durum kaydedildi: ' . APA_DURUM[$d];
    } elseif ($islem === 'not') {
      $n = apy_in('not', 2000);
      if ($n === (string)($r['not'] ?? '')) { apy_flash('Not değişmedi.'); apy_git('b=' . $id); }
      apa_iz($r, 'Not değişti', $r['not'] ?? '', $n); $r['not'] = $n; $mesaj = 'Not kaydedildi.';
    } elseif ($islem === 'tarih') {
      $deg = 0;
      foreach (apa_gecerlilikSema($r['tip']) as $k => $et) {
        $v = apy_in('g_' . $k, 10);
        if ($v !== '' && (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1]) || $m[1] < 1990 || $m[1] > 2100)) { apy_flash('Geçersiz tarih: ' . $et, 'hata'); apy_git('b=' . $id . '#gecerlilik'); }
        $eski = (string)($r['gecerlilik'][$k] ?? '');
        if ($v !== $eski) { apa_iz($r, 'Geçerlilik tarihi: ' . $et, $eski !== '' ? av_tarih($eski) : '—', $v !== '' ? av_tarih($v) : '—'); $deg++; }
        if ($v === '') unset($r['gecerlilik'][$k]); else $r['gecerlilik'][$k] = $v;
      }
      if (!$deg) { apy_flash('Tarihler değişmedi.'); apy_git('b=' . $id . '#gecerlilik'); }
      $mesaj = 'Geçerlilik tarihleri kaydedildi.';
    } else { // belge ekle: aynı dosya denetimleri; eski belgeler kalır (yeni rastgele ad, üzerine yazılmaz)
      $alan = apy_in('alan', 20); $BS = apa_belgeSema($r['tip']);
      if ($alan !== 'diger' && !isset($BS[$alan])) { apy_flash('Belge türünü seçin.', 'hata'); apy_git('b=' . $id . '#belge-ekle'); }
      $F = $_FILES['dosya'] ?? null;
      if (!is_array($F) || is_array($F['name'] ?? null) || (int)($F['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { apy_flash('Dosya seçin.', 'hata'); apy_git('b=' . $id . '#belge-ekle'); }
      $e = (int)$F['error'];
      if ($e === UPLOAD_ERR_INI_SIZE || $e === UPLOAD_ERR_FORM_SIZE) { apy_flash('Dosya çok büyük (PDF en fazla 8 MB, fotoğraf en fazla 10 MB).', 'hata'); apy_git('b=' . $id . '#belge-ekle'); }
      if ($e !== UPLOAD_ERR_OK || !is_uploaded_file($F['tmp_name'])) { apy_flash('Dosya yüklenemedi, tekrar deneyin.', 'hata'); apy_git('b=' . $id . '#belge-ekle'); }
      $tur = apa_dosyaTuru($F['tmp_name']); $boy = (int)@filesize($F['tmp_name']);
      if ($tur === '' || $boy < 100) { apy_flash('Yalnız PDF ya da JPG, PNG, WEBP fotoğraf yüklenebilir.', 'hata'); apy_git('b=' . $id . '#belge-ekle'); }
      if ($boy > apa_sinir($tur)) { apy_flash('Dosya çok büyük (PDF en fazla 8 MB, fotoğraf en fazla 10 MB).', 'hata'); apy_git('b=' . $id . '#belge-ekle'); }
      $bd = apa_belgeDir($id, true); if ($bd === '') { apy_flash('Belge klasörü açılamadı.', 'hata'); apy_git('b=' . $id); }
      do { $dn = bin2hex(random_bytes(8)) . '.' . $tur; } while (is_file($bd . '/' . $dn));
      if (!@move_uploaded_file($F['tmp_name'], $bd . '/' . $dn)) { apy_flash('Dosya kaydedilemedi.', 'hata'); apy_git('b=' . $id); }
      @chmod($bd . '/' . $dn, 0640);
      $aciklama = apy_in('aciklama', 120); $orj = apa_orijinalAd($F['name']);
      $r['dosyalar'][] = array('alan' => $alan, 'ad' => $dn, 'tur' => APA_MIME[$tur], 'boyut' => $boy, 'orijinal' => $orj, 'eklenme' => date('Y-m-d H:i:s'), 'ekleyen' => 'panel', 'aciklama' => $aciklama);
      apa_iz($r, 'Belge eklendi', '', apy_belgeAd($r['tip'], $alan) . ': ' . $orj . ($aciklama !== '' ? ' – ' . $aciklama : ''));
      $mesaj = 'Belge eklendi (önceki belgeler korunur).';
    }
    $ok = apa_kaydet($r);
    if (!$ok && $islem === 'belge' && isset($bd, $dn)) @unlink($bd . '/' . $dn); // kayıt yazılamadıysa sahipsiz dosya kalmasın
    apa_kilitBirak($KH);
    apy_flash($ok ? $mesaj : 'Kaydedilemedi.', $ok ? 'ok' : 'hata');
    apy_git('b=' . $id . ($islem === 'tarih' ? '#gecerlilik' : ($islem === 'belge' ? '#belgeler' : '')));
  }
  if ($islem === 'ayar') {
    $a = apa_ayar();
    $ham = apy_in('wa_tel', 24); $tel = av_telWa($ham);
    if ($ham !== '' && !preg_match('/^[1-9][0-9]{7,14}$/', $tel)) { apy_flash('Telefon numarası geçersiz. Ülke koduyla yazın, ör. +90 543 344 20 72', 'hata'); apy_git('s=ayarlar'); }
    $key = apy_in('wa_key', 64);
    if ($key !== '' && !preg_match('/^[A-Za-z0-9_-]{3,64}$/', $key)) { apy_flash('API anahtarı geçersiz (yalnız harf ve rakam).', 'hata'); apy_git('s=ayarlar'); }
    $a['wa_tel'] = $tel;
    if (!empty($_POST['wa_key_sil'])) $a['wa_key'] = ''; elseif ($key !== '') $a['wa_key'] = $key;
    $a['wa_acik'] = !empty($_POST['wa_acik']) && $a['wa_tel'] !== '' && $a['wa_key'] !== '';
    apy_flash(apa_ayarYaz($a) ? 'Bildirim ayarları kaydedildi.' . (!empty($_POST['wa_acik']) && !$a['wa_acik'] ? ' WhatsApp bildirimi için numara ve API anahtarı gerekli; şimdilik kapalı.' : '') : 'Kaydedilemedi.', 'ok');
    apy_git('s=ayarlar');
  }
  if ($islem === 'test') {
    $a = apa_ayar(); $a['wa_acik'] = true;
    $w = apa_wa('✅ Antalya Airport VIP – Partner Yönetim test mesajı (' . date('d.m.Y H:i') . ')', $a);
    apy_flash($w[0] ? 'Test mesajı gönderildi. WhatsApp’ınızı kontrol edin.' : 'Test mesajı gönderilemedi: ' . $w[1], $w[0] ? 'ok' : 'hata');
    apy_git('s=ayarlar');
  }
  apy_git();
}

// ------------------------------------------------------------ görünüm
header('Content-Type: text/html; charset=utf-8');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self' data:; script-src 'nonce-$nonce'; connect-src 'self'; manifest-src 'self'; worker-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
$S = isset($_GET['s']) && is_string($_GET['s']) && isset($BOLUM[$_GET['s']]) ? $_GET['s'] : 'basvurular';
$B = isset($_GET['b']) && is_string($_GET['b']) && apa_idOk($_GET['b']) ? $_GET['b'] : '';

function apy_rozet($durum) { $r = array('yeni' => 'r-y', 'inceleniyor' => 'r-i', 'onaylandi' => 'r-o', 'reddedildi' => 'r-r', 'pasif' => 'r-p'); return '<span class="rz ' . ($r[$durum] ?? '') . '">' . av_h(APA_DURUM[$durum] ?? $durum) . '</span>'; }
function apy_uyariRozet($r) {
  $u = apa_uyarilar($r); if (!$u) return '';
  $g = 0; foreach ($u as $x) if ($x[2] === 'gecti') $g++;
  return ' <span class="rz ' . ($g ? 'r-r' : 'r-y') . '" title="' . av_h(implode('; ', array_map(function ($x) { return $x[0] . ' ' . av_tarih($x[1]); }, $u))) . '">⚠ ' . ($g ? $g . ' belge süresi geçti' : count($u) . ' belge 30 gün içinde bitiyor') . '</span>';
}
function apy_satir($k, $v, $ham = false) { return $v === '' ? '' : '<dt>' . av_h($k) . '</dt><dd>' . ($ham ? $v : nl2br(av_h($v))) . '</dd>'; }

function apy_bolum_basvurular() {
  global $B;
  if ($B !== '') return apy_detay($B);
  $ekle = function_exists('pe_dugme') ? pe_dugme() : ''; // panelden ekleme (partner-yonetim-ekle.php)
  $tur = isset($_GET['tur']) && is_string($_GET['tur']) && isset(APA_TIP[$_GET['tur']]) ? $_GET['tur'] : '';
  $dur = isset($_GET['durum']) && is_string($_GET['durum']) && isset(APA_DURUM[$_GET['durum']]) ? $_GET['durum'] : '';
  $hep = apa_liste(); $st = array(); $sd = array();
  foreach ($hep as $r) { $st[$r['tip']] = ($st[$r['tip']] ?? 0) + 1; if ($tur === '' || $r['tip'] === $tur) $sd[$r['durum']] = ($sd[$r['durum']] ?? 0) + 1; }
  $q = function ($t, $d) { $x = array_filter(array('tur' => $t, 'durum' => $d)); return 'partner-yonetim.php' . ($x ? '?' . http_build_query($x) : ''); };
  $o = $ekle . '<nav class="fl" aria-label="Tür"><a href="' . av_h($q('', $dur)) . '"' . ($tur === '' ? ' aria-current="true"' : '') . '>Tümü <b>' . count($hep) . '</b></a>';
  foreach (APA_TIP as $k => $ad) $o .= '<a href="' . av_h($q($k, $dur)) . '"' . ($tur === $k ? ' aria-current="true"' : '') . '>' . av_h($ad === 'Acenta Partner' ? 'Acenta' : 'Sürücü') . ' <b>' . ($st[$k] ?? 0) . '</b></a>';
  $o .= '</nav><nav class="fl" aria-label="Durum"><a href="' . av_h($q($tur, '')) . '"' . ($dur === '' ? ' aria-current="true"' : '') . '>Tüm durumlar</a>';
  foreach (APA_DURUM as $k => $ad) $o .= '<a href="' . av_h($q($tur, $k)) . '"' . ($dur === $k ? ' aria-current="true"' : '') . '>' . av_h($ad) . ' <b>' . ($sd[$k] ?? 0) . '</b></a>';
  $o .= '</nav>';
  $n = 0; $li = '';
  foreach ($hep as $r) {
    if (($tur !== '' && $r['tip'] !== $tur) || ($dur !== '' && $r['durum'] !== $dur)) continue;
    $n++; $a = $r['alanlar'];
    $li .= '<li><a class="kt" href="partner-yonetim.php?b=' . av_h($r['id']) . '"><span class="ust"><b>' . av_h(apa_basvuranAd($r) ?: '(adsız)') . '</b><span>' . apy_rozet($r['durum']) . apy_uyariRozet($r) . '</span></span>'
      . '<span class="alt">' . av_h(APA_TIP[$r['tip']]) . ' · ' . (($a['sehir'] ?? '') !== '' ? av_h($a['sehir']) . ' · ' : '') . av_h(apy_tarih($r['tarih'])) . ' · #' . av_h($r['id']) . '</span></a></li>';
  }
  $o .= $n ? '<ul class="ls">' . $li . '</ul>' : '<p class="bos">Bu süzgeçte başvuru yok.</p>';
  return $o . '<section class="kart" style="margin-top:14px"><h2>Belgelerin yedeği</h2><p class="kc">Partner belgeleri güvenlik için aylık e-posta yedeğine <b>girmez</b> (yalnız başvuru bilgileri girer). Belgelerin kendi kopyanızı ara ara buradan indirip saklayın.</p>'
    . '<form method="post" action="partner-yonetim.php">' . apy_c() . '<input type="hidden" name="islem" value="tumzip"><button class="bt ik" type="submit">Tüm partner belgelerini indir (ZIP)</button></form></section>';
}

function apy_detay($id) {
  $r = apa_kayit($id);
  if (!$r) return '<p class="bos">Başvuru bulunamadı (silinmiş olabilir).</p><p><a class="bt ik" href="partner-yonetim.php">← Başvurular</a></p>';
  $a = $r['alanlar']; $c = apy_c(); $tip = $r['tip']; $duzen = $tip === 'acenta' && function_exists('pe_duzenleForm'); $elle = ($r['ekleyen'] ?? '') === 'panel';
  if ($duzen && isset($_GET['duzenle'])) return pe_duzenleForm($r);
  $o = '<p><a class="bt ik" href="partner-yonetim.php?tur=' . av_h($tip) . '">← Başvurular</a></p>';
  $o .= '<section class="kart"><h2>' . av_h(apa_basvuranAd($r) ?: '(adsız)') . ' ' . apy_rozet($r['durum']) . ($elle && function_exists('pe_rozet') ? pe_rozet($r) : '') . '</h2><p class="kc">' . av_h(APA_TIP[$tip]) . ' · #' . av_h($r['id']) . ' · ' . av_h(apy_tarih($r['tarih'])) . ' · dil ' . av_h(strtoupper($r['dil'])) . '</p>';
  $tel = $a['tel'] ?? ''; $wa = av_telWa($tel); $ep = $a['eposta'] ?? '';
  $kim = $tip === 'acenta' ? ($a['yetkili'] ?? '') : ($a['ad'] ?? '');
  foreach (apa_uyarilar($r) as $x) $o .= '<p class="fs ' . ($x[2] === 'gecti' ? 'hata' : 'uy') . '">⚠ ' . av_h($x[0]) . ': ' . av_h(av_tarih($x[1])) . ($x[2] === 'gecti' ? ' – süresi geçti' : ' – ' . ($x[3] === 0 ? 'bugün bitiyor' : $x[3] . ' gün kaldı')) . '</p>';
  $o .= '<div class="ak">';
  if ($wa !== '') $o .= '<a class="bt wa" href="https://wa.me/' . av_h($wa) . '?text=' . rawurlencode('Merhaba' . ($kim !== '' ? ' ' . $kim : '') . ', Antalya Airport VIP partner ' . ($elle ? 'hesabınız' : 'başvurunuz') . ' hakkında yazıyoruz.') . '" target="_blank" rel="noopener">WhatsApp</a>';
  if ($duzen) $o .= '<a class="bt ik" href="partner-yonetim.php?b=' . av_h($id) . '&amp;duzenle=1">Bilgileri düzenle</a>';
  if ($tel !== '') $o .= '<a class="bt" href="tel:' . av_h(preg_replace('/[^0-9+]/', '', $tel)) . '">Ara</a>';
  if ($ep !== '') $o .= '<a class="bt" href="mailto:' . av_h($ep) . '">E-posta</a>';
  $o .= '</div><dl>';
  foreach (apa_sema($tip) as $k => $s) {
    $v = $a[$k] ?? '';
    if ($k === 'basvuru_tipi') $v = $v === 'sirket' ? 'Şirket' : ($v === 'sahis' ? 'Şahıs' : $v);
    if ($k === 'aylik') $v = APA_AYLIK[$v] ?? $v;
    if ($k === 'web' && $v !== '') { $u = preg_match('#^https?://#i', $v) ? $v : 'https://' . $v; $o .= apy_satir($s[0], '<a href="' . av_h($u) . '" target="_blank" rel="noopener noreferrer nofollow">' . av_h($v) . '</a>', true); continue; }
    $o .= apy_satir($s[0], $v);
  }
  if (!empty($r['bolgeler'])) $o .= apy_satir('Hizmet bölgeleri', implode(', ', array_map(function ($b) { return APA_BOLGE[$b] ?? $b; }, $r['bolgeler'])));
  $o .= '</dl>';
  if (!empty($r['araclar'])) {
    $o .= '<h3>Araçlar</h3><div class="tw"><table><thead><tr>'; foreach (APA_ARAC as $k => $ad) $o .= '<th scope="col">' . av_h($ad) . '</th>'; $o .= '</tr></thead><tbody>';
    foreach ($r['araclar'] as $x) { $o .= '<tr>'; foreach (array_keys(APA_ARAC) as $k) $o .= '<td>' . av_h($x[$k] ?? '') . '</td>'; $o .= '</tr>'; }
    $o .= '</tbody></table></div>';
  }
  $o .= '</section><section class="kart" id="belgeler"><h2>Belgeler</h2>'
    . '<p><a class="bt" href="partner-yonetim.php?b=' . av_h(rawurlencode($id)) . '&amp;zip=1">Belge dosyası indir (ZIP)</a></p><p class="kc">ZIP: yüklenen tüm belgeler + başvuru bilgileri, geçerlilik tarihleri, durum geçmişi ve işlem kaydını içeren özet (basvuru-ozeti.html). Denetimde istenirse bu dosyayı verebilirsiniz.</p>';
  $BS = apa_belgeSema($tip); $grup = array();
  foreach ((array)$r['dosyalar'] as $d) $grup[$d['alan']][] = $d;
  if (!empty($grup['diger'])) $BS['diger'] = array('Diğer belge', 0, 0, 99);
  foreach ($BS as $alan => $s) {
    $o .= '<h3>' . av_h($s[0]) . (!$s[1] ? ' <small>(isteğe bağlı)</small>' : '') . '</h3>';
    if (empty($grup[$alan])) { $o .= '<p class="kc">Yüklenmedi.</p>'; continue; }
    $o .= '<div class="bg">';
    foreach ($grup[$alan] as $d) {
      $u = 'partner-yonetim.php?b=' . rawurlencode($id) . '&dosya=' . rawurlencode($d['ad']);
      $o .= '<figure>' . ($d['tur'] === 'application/pdf' ? '<a class="pdf" href="' . av_h($u) . '" target="_blank" rel="noopener">PDF</a>'
          : '<a href="' . av_h($u) . '" target="_blank" rel="noopener"><img src="' . av_h($u) . '" alt="' . av_h($s[0]) . '" loading="lazy"></a>')
        . '<figcaption>' . av_h(av_kes1($d['orijinal'] ?? '', 40)) . ' · ' . apy_boy((int)$d['boyut']) . (($d['ekleyen'] ?? '') === 'panel' ? '<br><small>panelden eklendi ' . av_h(apy_tarih($d['eklenme'] ?? '')) . (($d['aciklama'] ?? '') !== '' ? ' – ' . av_h($d['aciklama']) : '') . '</small>' : '') . '<br><a href="' . av_h($u) . '" target="_blank" rel="noopener">Aç</a> · <a href="' . av_h($u . '&indir=1') . '">İndir</a></figcaption></figure>';
    }
    $o .= '</div>';
  }
  $sec = ''; foreach (apa_belgeSema($tip) as $k => $s) $sec .= '<option value="' . av_h($k) . '">' . av_h($s[0]) . '</option>';
  $o .= '<form id="belge-ekle" method="post" action="partner-yonetim.php" enctype="multipart/form-data">' . $c . '<input type="hidden" name="islem" value="belge"><input type="hidden" name="b" value="' . av_h($id) . '">'
    . '<h3>Belge ekle / yenile</h3><p class="kc">Yenilenen sigorta, muayene vb. belgeyi buradan ekleyin. Eski belge silinmez, ikisi de saklanır. PDF en fazla 8 MB, fotoğraf en fazla 10 MB.</p>'
    . '<label for="alan">Belge türü</label><select id="alan" name="alan" required><option value="">Seçiniz</option>' . $sec . '<option value="diger">Diğer belge</option></select>'
    . '<label for="dosya">Dosya</label><input id="dosya" name="dosya" type="file" accept="application/pdf,image/jpeg,image/png,image/webp" required>'
    . '<label for="aciklama">Açıklama (isteğe bağlı)</label><input id="aciklama" name="aciklama" type="text" maxlength="120" placeholder="ör. 2027 sigorta yenilemesi">'
    . '<button class="bt" type="submit">Belgeyi ekle</button></form></section>';
  $gv = (array)($r['gecerlilik'] ?? array());
  $o .= '<section class="kart" id="gecerlilik"><h2>Belge geçerlilik tarihleri</h2><p class="kc">İsteğe bağlı. Girilen tarihten 30 gün önce listede ve burada uyarı görünür.</p><form method="post" action="partner-yonetim.php">' . $c . '<input type="hidden" name="islem" value="tarih"><input type="hidden" name="b" value="' . av_h($id) . '"><div class="g2">';
  foreach (apa_gecerlilikSema($tip) as $k => $et) $o .= '<div><label for="g_' . $k . '">' . av_h($et) . '</label><input id="g_' . $k . '" name="g_' . $k . '" type="date" min="1990-01-01" max="2100-12-31" value="' . av_h($gv[$k] ?? '') . '"></div>';
  $o .= '</div><button class="bt" type="submit">Tarihleri kaydet</button></form>';
  $o .= '</section><section class="kart"><h2>Durum ve not</h2>'
    . '<form method="post" action="partner-yonetim.php" class="sr">' . $c . '<input type="hidden" name="islem" value="durum"><input type="hidden" name="b" value="' . av_h($id) . '"><label for="durum">Durum</label><select id="durum" name="durum">';
  foreach (APA_DURUM as $k => $ad) $o .= '<option value="' . $k . '"' . ($r['durum'] === $k ? ' selected' : '') . '>' . av_h($ad) . '</option>';
  $o .= '</select><button class="bt" type="submit">Durumu kaydet</button></form>'
    . '<form method="post" action="partner-yonetim.php">' . $c . '<input type="hidden" name="islem" value="not"><input type="hidden" name="b" value="' . av_h($id) . '"><label for="not">İç not (yalnız panelde görünür)</label>'
    . '<textarea id="not" name="not" rows="4" maxlength="2000">' . av_h($r['not'] ?? '') . '</textarea><button class="bt" type="submit">Notu kaydet</button></form>';
  $g = array(); foreach ((array)($r['gecmis'] ?? array()) as $x) $g[] = av_h(apy_tarih($x['t'] ?? '')) . ' ' . av_h(APA_DURUM[$x['durum'] ?? ''] ?? '');
  $bl = (array)($r['bildirim'] ?? array());
  $o .= '<p class="kc">Geçmiş: ' . implode(' → ', $g) . '</p>'
    . ($bl ? '<p class="kc">Bildirim: e-posta ' . av_h(strtok((string)($bl['eposta'] ?? '-'), ' ')) . ', başvurana yanıt ' . av_h(strtok((string)($bl['yanit'] ?? '-'), ' ')) . ', WhatsApp ' . av_h(strtok((string)($bl['whatsapp'] ?? '-'), ' ')) . '</p>' : '')
    . '<details class="iz"><summary>İşlem kaydı (' . count((array)($r['islemler'] ?? array())) . ')</summary><div class="tw"><table><thead><tr><th scope="col">Tarih</th><th scope="col">İşlem</th><th scope="col">Eski</th><th scope="col">Yeni</th></tr></thead><tbody>'
    . implode('', array_map(function ($x) { return '<tr><td>' . av_h(apy_tarih($x['t'] ?? '')) . '</td><td>' . av_h($x['islem'] ?? '') . '</td><td>' . av_h($x['eski'] ?? '') . '</td><td>' . av_h($x['yeni'] ?? '') . '</td></tr>'; }, array_reverse((array)($r['islemler'] ?? array())))) . '</tbody></table></div></details>'
    . '<p class="kc">Partner hesabı: ' . (empty($r['hesap']) ? ($tip === 'acenta' ? 'henüz yok. Durumu “Onaylandı” yapınca “Partner hesapları” bölümünde “Hesap oluştur” düğmesi çıkar.' : 'henüz yok (onaylanan partnerlerin uygulama bağlantısı ve giriş bilgileri sonraki aşamada buradan verilecek).') : ($tip === 'acenta' ? 'var · <a href="partner-yonetim.php?s=hesaplar#h-' . av_h((string)$r['hesap']) . '">giriş bilgileri ve şifre yenileme</a>' : 'var')) . '</p></section>'
    . (apa_silinebilir($r)
      ? '<form class="kart tehlike" method="post" action="partner-yonetim.php" data-onay="Bu başvuru ve tüm belgeleri kalıcı olarak silinsin mi? (Yalnız spam / geçersiz başvurular için.)">' . $c . '<input type="hidden" name="islem" value="sil"><input type="hidden" name="b" value="' . av_h($id) . '"><p class="kc">Yalnız yeni ya da reddedilmiş (hiç onaylanmamış) başvurular silinebilir – spam/geçersiz başvurular için.</p><button class="bt sil" type="submit">Başvuruyu sil</button></form>'
      : '<p class="kart kc">Bu kayıt silinemez: onaylanmış partnerlerin bilgi ve belgeleri denetimde istenebileceği için saklanır. Çalışmayacaksanız durumu “Pasif / Arşiv” yapın.</p>');
  return $o;
}

function apy_bolum_ayarlar() {
  $a = apa_ayar(); $c = apy_c();
  $tel = $a['wa_tel'] !== '' ? '+' . $a['wa_tel'] : '';
  return '<section class="kart"><h2>WhatsApp bildirimi</h2><p>Yeni başvuru gelince telefonunuza WhatsApp mesajı gelir. Mesajda başvuranın bilgileri olmaz; yalnız başvuru türü, numarası ve panel bağlantısı olur. Ücretsiz CallMeBot servisi kullanılır.</p>'
    . '<ol class="nasil"><li>Telefonunuzun rehberine CallMeBot’un WhatsApp numarasını kaydedin (numara <b>callmebot.com</b> sitesinde, “WhatsApp” bölümünde yazar).</li>'
    . '<li>Bu numaraya WhatsApp’tan şu mesajı gönderin: <b class="kopya">I allow callmebot to send me messages</b></li>'
    . '<li>Size gelen cevaptaki <b>apikey</b> numarasını aşağıya yazın, numaranızı ülke koduyla girin, “Açık” kutusunu işaretleyip kaydedin.</li><li>“Test mesajı gönder” ile deneyin.</li></ol>'
    . '<form method="post" action="partner-yonetim.php">' . $c . '<input type="hidden" name="islem" value="ayar">'
    . '<label for="wa_tel">Bildirim gidecek WhatsApp numaranız</label><input id="wa_tel" name="wa_tel" type="tel" inputmode="tel" autocomplete="off" maxlength="24" value="' . av_h($tel) . '" placeholder="+90 5xx xxx xx xx">'
    . '<label for="wa_key">API anahtarı (apikey)</label><input id="wa_key" name="wa_key" type="text" inputmode="numeric" autocomplete="off" maxlength="64" value="" placeholder="' . ($a['wa_key'] !== '' ? 'kayıtlı: ' . av_h(apa_maske($a['wa_key'])) . ' – değiştirmek için yenisini yazın' : 'ör. 123456') . '">'
    . ($a['wa_key'] !== '' ? '<label class="ck"><input type="checkbox" name="wa_key_sil" value="1"> Kayıtlı API anahtarını sil</label>' : '')
    . '<label class="ck"><input type="checkbox" name="wa_acik" value="1"' . (!empty($a['wa_acik']) ? ' checked' : '') . '> Açık (yeni başvuruda WhatsApp mesajı gönder)</label>'
    . '<button class="bt" type="submit">Kaydet</button></form>'
    . '<form method="post" action="partner-yonetim.php">' . $c . '<input type="hidden" name="islem" value="test"><button class="bt ik" type="submit"' . ($a['wa_tel'] === '' || $a['wa_key'] === '' ? ' disabled' : '') . '>Test mesajı gönder</button></form></section>'
    . '<section class="kart"><h2>E-posta bildirimi</h2><p>Her yeni başvuru <b>info@antalyaairportvip.com</b> adresine e-posta ile de bildirilir (belgeler e-postaya eklenmez). Başvurana da kendi dilinde kısa bir “başvurunuz alındı” e-postası gider.</p></section>';
}

$baslik = 'Partner Yönetim';
if ($giris) { $fn = 'apy_bolum_' . $S; $govde = $fn(); }
?><!DOCTYPE html>
<html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="robots" content="noindex,nofollow"><title><?= av_h($baslik) ?> – Antalya Airport VIP</title>
<meta name="theme-color" content="#5b2a86"><link rel="manifest" href="/partner-yonetim.webmanifest">
<link rel="icon" href="/img/logo/favicon-192.png" sizes="192x192" type="image/png"><link rel="apple-touch-icon" href="/img/logo/apple-touch-icon.png">
<meta name="apple-mobile-web-app-capable" content="yes"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="Partner Yönetim">
<style>
*{box-sizing:border-box}body{margin:0;font:16px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;background:#f3eef8;color:#22152f;padding-bottom:env(safe-area-inset-bottom)}
header{background:#5b2a86;color:#fff;padding:calc(10px + env(safe-area-inset-top)) 14px 0;position:sticky;top:0;z-index:5}
header .r{display:flex;align-items:center;gap:10px;justify-content:space-between}header h1{font-size:19px;margin:0}
header nav{display:flex;gap:4px;overflow-x:auto;margin-top:8px}header nav a{color:#f2e3ff;text-decoration:none;padding:10px 14px;border-radius:10px 10px 0 0;white-space:nowrap;font-weight:600}
header nav a[aria-current]{background:#f3eef8;color:#5b2a86}
main{max-width:980px;margin:0 auto;padding:14px}
.bt{display:inline-flex;align-items:center;justify-content:center;min-height:46px;padding:10px 16px;border-radius:10px;border:0;background:#5b2a86;color:#fff;font:600 16px system-ui,sans-serif;text-decoration:none;cursor:pointer}
.bt.ik{background:#fff;color:#5b2a86;border:2px solid #5b2a86}.bt.wa{background:#147a3c}.bt.sil{background:#a3261b}.bt[disabled]{opacity:.5}
header .bt{min-height:40px;background:#fff;color:#5b2a86;padding:6px 12px}
.fl{display:flex;gap:6px;flex-wrap:wrap;margin:0 0 10px}.fl a{display:inline-flex;align-items:center;gap:6px;min-height:44px;padding:8px 12px;border-radius:22px;background:#fff;color:#3d1d5c;text-decoration:none;border:1px solid #d8c8e8}
.fl a[aria-current]{background:#5b2a86;color:#fff;border-color:#5b2a86}.fl b{background:#efe5f8;color:#3d1d5c;border-radius:10px;padding:0 7px;font-size:14px}.fl a[aria-current] b{background:#fff}
.ls{list-style:none;margin:0;padding:0;display:grid;gap:8px}.kt{display:block;background:#fff;border:1px solid #e1d5ee;border-radius:14px;padding:12px 14px;color:inherit;text-decoration:none}
.kt .ust{display:flex;justify-content:space-between;gap:8px;align-items:flex-start}.kt .alt{display:block;color:#5d4a70;font-size:14px;margin-top:4px}
.rz{display:inline-block;font-size:13px;font-weight:700;border-radius:10px;padding:2px 9px;white-space:nowrap;background:#eee;color:#333;vertical-align:middle}
.r-p{background:#e5e1ea;color:#3a3442}.fs.uy{background:#fff1c2;color:#6b4b00}.g2{display:grid;grid-template-columns:1fr;gap:0 14px}@media(min-width:700px){.g2{grid-template-columns:1fr 1fr}}
input[type=date],input[type=file]{width:100%;min-height:46px;padding:8px 10px;border:1px solid #bba6d1;border-radius:10px;font:16px system-ui,sans-serif;background:#fff}.iz{margin:8px 0}.iz summary{cursor:pointer;font-weight:600;min-height:44px;display:flex;align-items:center}
.r-y{background:#fff1c2;color:#6b4b00}.r-i{background:#dbeafe;color:#1e3a8a}.r-o{background:#d9f5e3;color:#14532d}.r-r{background:#fde2df;color:#7f1d1d}
.kart{background:#fff;border:1px solid #e1d5ee;border-radius:14px;padding:14px;margin:0 0 12px}.kart h2{font-size:19px;margin:0 0 6px}.kart h3{font-size:16px;margin:14px 0 6px}.kc{color:#5d4a70;font-size:14px;margin:4px 0}
.ak{display:flex;gap:8px;flex-wrap:wrap;margin:10px 0}dl{display:grid;grid-template-columns:1fr;gap:2px 14px;margin:8px 0}dt{font-weight:700;color:#5d4a70;font-size:14px;margin-top:6px}dd{margin:0;word-break:break-word}
@media(min-width:700px){dl{grid-template-columns:220px 1fr}dt{margin-top:0}}
.tw{overflow-x:auto}table{border-collapse:collapse;width:100%;font-size:15px}th,td{border-bottom:1px solid #eee;padding:8px;text-align:left}
.bg{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:10px}figure{margin:0;background:#faf7fd;border:1px solid #eadff4;border-radius:10px;padding:6px;font-size:13px}
figure img{width:100%;height:120px;object-fit:cover;border-radius:6px;display:block}.pdf{display:flex;align-items:center;justify-content:center;height:120px;background:#5b2a86;color:#fff;border-radius:6px;font-weight:700;text-decoration:none}
figcaption{margin-top:4px;word-break:break-word}figcaption a{color:#5b2a86;font-weight:600;display:inline-block;padding:6px 0}
label{display:block;font-weight:600;margin:10px 0 4px}input[type=text],input[type=tel],input[type=password],select,textarea{width:100%;min-height:46px;padding:10px 12px;border:1px solid #bba6d1;border-radius:10px;font:16px system-ui,sans-serif;background:#fff;color:#22152f}
label.ck{display:flex;gap:10px;align-items:center;font-weight:500;min-height:44px}label.ck input{width:22px;height:22px}
form .bt{margin-top:10px}.sr{margin-bottom:10px}.tehlike{border-color:#f1a9a2}.bos{background:#fff;border-radius:14px;padding:16px;text-align:center;color:#5d4a70}
.fs{border-radius:12px;padding:12px 14px;margin:0 0 12px;font-weight:600}.fs.ok{background:#d9f5e3;color:#14532d}.fs.hata{background:#fde2df;color:#7f1d1d}
.giris{max-width:420px;margin:30px auto}.nasil{padding-left:20px}.nasil li{margin:4px 0}
</style></head><body>
<header><div class="r"><h1><?= av_h($baslik) ?></h1><?php if ($giris): ?><form method="post" action="partner-yonetim.php"><?= apy_c() ?><input type="hidden" name="islem" value="cikis"><button class="bt" type="submit">Çıkış</button></form><?php endif; ?></div>
<?php if ($giris): ?><nav aria-label="Bölümler"><?php foreach ($BOLUM as $k => $ad): ?><a href="partner-yonetim.php<?= $k === 'basvurular' ? '' : '?s=' . av_h($k) ?>"<?= $S === $k ? ' aria-current="page"' : '' ?>><?= av_h($ad) ?></a><?php endforeach; ?></nav><?php else: ?><div style="height:10px"></div><?php endif; ?></header>
<main>
<?php if ($flash): ?><div class="fs <?= $flash[1] === 'hata' ? 'hata' : 'ok' ?>" role="status"><?= av_h($flash[0]) ?></div><?php endif; ?>
<?php if (!$giris): ?>
<form class="kart giris" method="post" action="partner-yonetim.php"><?= apy_c() ?><input type="hidden" name="islem" value="giris"><input type="hidden" name="git" value="<?= av_h($B) ?>">
<h2>Giriş</h2><p class="kc">Yönetim paneliyle aynı kullanıcı adı ve şifre.</p>
<label for="u">Kullanıcı adı</label><input id="u" name="u" type="text" autocomplete="username" autocapitalize="none" maxlength="60" required>
<label for="p">Şifre</label><input id="p" name="p" type="password" autocomplete="current-password" maxlength="200" required>
<button class="bt" type="submit" style="width:100%">Giriş yap</button></form>
<?php else: echo $govde; endif; ?>
</main>
<script nonce="<?= av_h($nonce) ?>">
[].forEach.call(document.querySelectorAll("form[data-onay]"),function(f){f.addEventListener("submit",function(e){if(!confirm(f.getAttribute("data-onay")))e.preventDefault()})});
if("serviceWorker"in navigator)navigator.serviceWorker.register("/partner-yonetim-sw.js",{scope:"/partner-yonetim.php"}).catch(function(){});
</script>
</body></html>
