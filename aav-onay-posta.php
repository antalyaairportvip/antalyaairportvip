<?php
// Onay e-postası (sahibin isteği 2027-01-02): panelde ya da VIP uygulamasında "Onay"a basılınca WhatsApp'taki onay metni, PDF belgesiyle birlikte misafirin kayıtlı e-postasına da gider.
// Metin tek yerdedir: ym_waMetin($r, 'onay'). Belge görünüşü ve SMTP, sitenin rezervasyon.php dosyasından gelir (aav-posta.php; onay-posta/cikar.php her kurulumda üretir).
// Aynı bilgi aynı adrese "Onay" ile iki kez gitmez; bilgi ya da adres değiştiyse yenisi gider. "E-posta" düğmesi sorup yeniden gönderir.
// Kayda yalnız onay_posta (zaman), onay_posta_adres, onay_posta_iz, onay_posta_hata yazılır. Durum, tutar, ödeme DEĞİŞMEZ.
if (!function_exists('av_transfer')) { http_response_code(404); exit; }
if (!defined('AOP_DIZIN')) define('AOP_DIZIN', __DIR__);

function aop_adres($r) { $e = trim((string)($r['eposta'] ?? '')); return $e !== '' && strlen($e) <= 120 && filter_var($e, FILTER_VALIDATE_EMAIL) && !preg_match('/[\r\n,;<>\s]/', $e) ? $e : ''; }
function aop_gelen($r) { return is_array($r['kopru'] ?? null) && ($r['kopru']['yon'] ?? '') === 'gelen'; } // ortağın işi: misafir onun misafiri
function aop_var($r) { return aop_adres($r) !== '' && !aop_gelen($r); }
function aop_zaman($z) { $t = strtotime((string)$z); return $t ? date('d.m.Y H:i', $t) : ''; }

// WhatsApp onay metni; telefonu olmayan misafirde de (yalnız bağlantıdaki numara uydurulur, metinde görünmez)
function aop_metin($r) {
  if (!function_exists('ym_waMetin')) foreach (array('aav-harita.php', 'aav-mesaj.php') as $f) if (is_file(AOP_DIZIN . '/' . $f)) require_once AOP_DIZIN . '/' . $f;
  if (!function_exists('ym_waMetin')) return '';
  $u = (string)ym_waMetin($r, 'onay'); if ($u === '') { $r['wa_ad'] = 'misafir'; $u = (string)ym_waMetin($r, 'onay'); }
  $i = strpos($u, '?text='); return $i === false ? '' : rawurldecode(substr($u, $i + 6));
}
// Metni belge bölümlerine ayırır: array(giriş cümlesi, array(array(başlık, array(array(etiket, değer, kalın), ...)), ...))
function aop_bol($m, $sonBaslik) {
  $m = str_replace("\r\n", "\n", trim($m)); $m = preg_replace('/\n+Antalya Airport VIP$/D', '', $m);
  $i = strpos($m, "\n\n*"); if ($i === false) return array($m, array());
  $B = array(); $yon = array(); $yeni = false; $son = null;
  foreach (explode("\n", substr($m, $i + 2)) as $l) {
    $l = rtrim($l); if ($l === '') { $yeni = true; continue; }
    $ik = preg_match('/^([\x{2139}\x{231A}-\x{2BFF}\x{1F000}-\x{1FAFF}])[\x{FE0F}\x{200D}]*\s+(.*)$/usD', $l, $x) ? $x[1] : ''; if ($ik !== '') $l = $x[2];
    $kal = strlen($l) > 2 && $l[0] === '*' && substr($l, -1) === '*'; if ($kal) $l = substr($l, 1, -1);
    if ($kal && ($ik === '🚐' || ($ik === '' && !$B))) { if ($ik !== '') $yon[] = count($B); $B[] = array($l, array()); $yeni = false; $son = null; continue; }
    if ($ik === '' && $son !== null) { $B[count($B) - 1][1][$son][1] .= "\n" . $l; continue; } // çok satırlı not
    if (!$B || $yeni) { if (!$B || $B[count($B) - 1][0] !== $sonBaslik) $B[] = array($sonBaslik, array()); $yeni = false; }
    $p = $ik === 'ℹ' ? false : strpos($l, ': ');
    if ($ik === 'ℹ') $s = array('', $l, 0); elseif ($p === false) $s = array($l, '✓', 0); else $s = array(substr($l, 0, $p), substr($l, $p + 2), $kal ? 1 : 0);
    if (preg_match('/^\*(.+)\*$/sD', $s[1], $y)) { $s[1] = $y[1]; $s[2] = 1; }
    $B[count($B) - 1][1][] = $s; $son = count($B[count($B) - 1][1]) - 1;
  }
  if (count($yon) > 1) foreach ($yon as $i2) $B[$i2][1] = array_values(array_filter($B[$i2][1], function ($s) { return $s[0] !== ''; })); // gidiş-dönüş: "sürücüye ödenir" cümlesi koşullarda zaten var, belge tek sayfaya sığsın
  return array(substr($m, 0, $i), array_values(array_filter($B, function ($b) { return (bool)$b[1]; })));
}
function aopr_bolumler($B, $t, $F) { return $F['bolum']; } // belge satırları (aav-posta.php içinden çağrılır)

function aop_hazirla($r, $metin) { // gönderilecek postayı kurar (göndermez)
  require_once defined('AOP_POSTA') ? AOP_POSTA : AOP_DIZIN . '/aav-posta.php';
  $dil = in_array($r['dil'] ?? 'tr', array('tr', 'en', 'de', 'ru'), true) ? ($r['dil'] ?? 'tr') : 'tr'; $A = aopr_ayar(); $TX = aopr_metinler(); $t = $TX[$dil];
  $E = array(
    'tr' => array('Rezervasyonunuz onaylandı', 'Onaylandı', 'Bu belge onaylanan rezervasyonunuzu gösterir. Değişiklik ve sorularınız için aşağıdaki iletişim bilgilerinden bize ulaşabilirsiniz.'),
    'en' => array('Your reservation is confirmed', 'Confirmed', 'This document shows your confirmed booking. For changes or questions, please contact us using the details below.'),
    'de' => array('Ihre Reservierung ist bestätigt', 'Bestätigt', 'Dieser Beleg zeigt Ihre bestätigte Buchung. Bei Änderungen oder Fragen erreichen Sie uns unter den untenstehenden Kontaktdaten.'),
    'ru' => array('Ваше бронирование подтверждено', 'Подтверждено', 'Этот документ показывает ваше подтверждённое бронирование. По вопросам и изменениям свяжитесь с нами по контактам ниже.'))[$dil];
  list($gir, $bol) = aop_bol($metin, $t['pays']); if (!$bol) return array('hata' => 'metin');
  array_unshift($bol[0][1], array($t['status'], $E[1], 1)); $t['note'] = $E[2]; $ref = (string)($r['ref'] ?? '');
  $tum = ''; foreach ($bol as $b) foreach ($b[1] as $s) $tum .= ' ' . $s[1];
  $B = array('ref' => $ref, 'name' => (string)($r['misafir'] ?? ''), 'others' => array(), 'adr' => $tum, 'alab' => '', 'blab' => ''); $F = array('bolum' => $bol);
  if (!function_exists('vd_arapca') && is_file(AOP_DIZIN . '/aav-voucher-dil.php')) @include_once AOP_DIZIN . '/aav-voucher-dil.php'; // Arapça yazılmış ad/adres
  $pdf = ''; $ph = ''; try { $pdf = (string)aopr_voucherPdf($B, $t, $A, $F, AOP_DIZIN . '/assets/pdf'); if ($pdf === '') $ph = 'assets/pdf eksik'; } catch (Throwable $e) { $pdf = ''; $ph = $e->getMessage(); }
  $logo = AOP_DIZIN . '/' . $A['logo']; $ust = nl2br(aopr_h($gir), false) . ($pdf !== '' ? '<br><br>' . aopr_h($t['pdfnote']) : '');
  return array('hata' => '', 'ayar' => $A, 'konu' => $E[0] . ' – ' . $ref . ' | Antalya Airport VIP', 'html' => aopr_voucherHtml($B, $t, $dil, $A, $F, is_file($logo), $ust), 'logo' => $logo, 'pdf' => $pdf, 'pdf_hata' => $ph,
    'duz' => aopr_voucherMetin($B, $t, $A, $F, $gir . ($pdf !== '' ? "\n\n" . $t['pdfnote'] : '')), 'ek' => $pdf !== '' ? array('ad' => 'Voucher-' . $ref . '.pdf', 'icerik' => $pdf) : null);
}

function aop_yaz($L, $fn) { // rezervasyonun bütün yönlerine işaret koyar; kayıt yeniden okunur (gönderim sürerken yapılan değişiklik kaybolmasın)
  foreach ($L as $k) { $y = av_trYol($k); if ($y === '' || !is_file($y)) continue; $K = @fopen($y . '.lock', 'c'); if ($K) @flock($K, LOCK_EX);
    $x = av_transfer($k); if ($x) { $fn($x); av_kaydet($x); } if ($K) { @flock($K, LOCK_UN); @fclose($K); } }
}
// $elle: "E-posta" düğmesi (sahibi onayladı). Döner: array(durum, mesaj). durum: gitti | once (aynısı zaten gitmiş) | yok (e-posta yok ya da gerekmiyor) | hata
function aop_gonder($k, $elle = false) {
  $r = av_tokenOk($k) ? av_transfer($k) : null; if (!$r) return array('hata', 'Kayıt bulunamadı. Sayfayı yenileyin.');
  if (aop_gelen($r)) return array('yok', 'Bu misafir ortağınızın misafiri; e-postayı o gönderir.');
  $adres = aop_adres($r); if ($adres === '') return array('yok', 'Misafirin e-posta adresi kayıtlı değil.');
  if (($r['durum'] ?? '') === 'iptal') return array('yok', 'Bu iş iptal edilmiş; onay e-postası gönderilmedi.');
  @ignore_user_abort(true); @set_time_limit(150);
  $KK = @fopen(av_kok() . '/onay-posta.lock', 'c'); if ($KK) @flock($KK, LOCK_EX); // iki kez basılırsa ikincisi bekler, sonra "zaten gitti" der
  try {
    $r = av_transfer($k); if (!$r) return array('hata', 'Kayıt bulunamadı. Sayfayı yenileyin.');
    $L = array($r); if ((int)($r['ayak_toplam'] ?? 1) > 1 && ($r['ref'] ?? '') !== '') foreach (av_tumu() as $x) if (($x['ref'] ?? '') === $r['ref'] && $x['token'] !== $r['token']) $L[] = $x;
    usort($L, function ($a, $b) { return (int)($a['ayak'] ?? 1) <=> (int)($b['ayak'] ?? 1); });
    if (!$elle && max(array_map(function ($x) { return (string)($x['tarih'] ?? ''); }, $L)) < date('Y-m-d')) return array('yok', 'Transfer tarihi geçmiş; onay e-postası gönderilmedi.');
    $metin = aop_metin($L[0]); $iz = sha1(strtolower($adres) . "\n" . ($r['dil'] ?? '') . "\n" . $metin); $once = (string)($r['onay_posta'] ?? '');
    if ($once !== '' && ($r['onay_posta_iz'] ?? '') === $iz && (!$elle || time() - (int)strtotime($once) < 60)) return array('once', 'Bu onay ' . aop_zaman($once) . ' tarihinde zaten gönderildi.');
    $h = ''; $pdfYok = false;
    try {
      $b = $metin === '' ? array('hata' => 'metin') : aop_hazirla($L[0], $metin);
      if ($b['hata'] !== '') $h = 'metin hazırlanamadı';
      else { $pdfYok = $b['ek'] === null; $g = aopr_postaGonder($adres, $b['konu'], $b['html'], $b['duz'], $b['logo'], $b['ayar'], $b['ayar']['sirket_eposta'], $b['ek']);
        if (!$g[0]) { $h = stripos($g[2], 'RCPT TO') !== false ? 'adres kabul edilmedi, yazımını kontrol edin' : 'posta sunucusuna ulaşılamadı'; error_log('onay-posta ' . ($r['ref'] ?? '') . ': ' . str_replace($adres, '***', $g[2])); } }
    } catch (Throwable $e) { $h = 'belge hazırlanamadı'; error_log('onay-posta ' . ($r['ref'] ?? '') . ': ' . $e->getMessage()); }
    $z = date('c'); aop_yaz(array_map(function ($x) { return (string)$x['token']; }, $L), function (&$x) use ($h, $z, $adres, $iz) {
      if ($h !== '') { $x['onay_posta_hata'] = $h; return; } unset($x['onay_posta_hata']); $x['onay_posta'] = $z; $x['onay_posta_adres'] = $adres; $x['onay_posta_iz'] = $iz; });
    av_iz('ONAY E-POSTA ' . ($r['ref'] ?? '') . ' ' . ($h === '' ? 'ok' . ($pdfYok ? ' (PDF yok)' : '') : 'HATA: ' . $h));
    return $h === '' ? array('gitti', 'Onay e-postası gönderildi: ' . $adres) : array('hata', 'E-posta gönderilemedi: ' . $h . '.');
  } finally { if ($KK) { @flock($KK, LOCK_UN); @fclose($KK); } }
}

// ------------------------------------------------------------ yönetim paneli
function aop_yanit($k, $elle) { // yonetim.php'nin "Onay" ve "E-posta" isteklerinin cevabı
  if (session_status() === PHP_SESSION_ACTIVE) session_write_close(); // posta giderken panel beklemesin
  $s = aop_gonder($k, $elle); $r = av_tokenOk($k) ? av_transfer($k) : null; while (ob_get_level() > 0) @ob_end_clean();
  header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
  echo json_encode(array('d' => $s[0], 'm' => $s[1]) + ($r && aop_var($r) ? aop_gorunum($r) : array()), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); exit;
}
function aop_gorunum($r) { // düğmenin yazısı, sınıfı, açıklaması ve basınca sorulacak soru
  $a = aop_adres($r); $z = aop_zaman($r['onay_posta'] ?? ''); $h = (string)($r['onay_posta_hata'] ?? '');
  if ($h !== '') return array('y' => '✉ Gitmedi', 's' => 'gitmedi', 'b' => 'E-posta gitmedi: ' . $h, 'o' => "Onay e-postası gitmedi: $h.\n\n$a adresine yeniden gönderilsin mi?");
  if ($z !== '' && strcasecmp((string)($r['onay_posta_adres'] ?? $a), $a) === 0) return array('y' => '✔ E-posta', 's' => 'onaylandi', 'b' => 'Onay e-postası gönderildi: ' . $z . ' → ' . ($r['onay_posta_adres'] ?? $a), 'o' => "Onay e-postası $z tarihinde gönderildi.\n\n$a adresine yeniden gönderilsin mi?");
  return array('y' => '✉ E-posta', 's' => '', 'b' => 'Onayı ve PDF belgesini misafirin e-postasına gönder: ' . $a, 'o' => "Onay ve PDF belgesi $a adresine gönderilsin mi?");
}
function aop_btn($r) { // e-postası olmayan misafirde düğme çıkmaz
  if (!aop_var($r) || ($r['durum'] ?? '') === 'iptal') return ''; $g = aop_gorunum($r);
  return '<button type="button" class="btn kucuk onayb' . ($g['s'] !== '' ? ' ' . $g['s'] : '') . '" data-postak="' . av_h($r['token']) . '" data-soru="' . av_h($g['o']) . '" title="' . av_h($g['b']) . '">' . av_h($g['y']) . '</button> ';
}
function aop_satir($r) { $b = aop_btn($r); return $b === '' ? '' : '<div class="odk">' . $b . '</div>'; } // kart görünümü: düğmeler satırı dolu, altına konur
