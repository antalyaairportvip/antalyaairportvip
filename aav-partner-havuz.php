<?php
// Antalya Airport VIP – Sürücü Partner İŞ HAVUZU + Sürücü Muhasebe kaynağı (3. aşama). Tek başına çalıştırılmaz.
// aav-ortak.php'den SONRA yüklenir (av_transfer, av_tumu, av_trYol, av_oku, av_yaz, av_soforLink, av_telWa, av_zaman, av_tahsilGoster).
// Kullananlar: surucu-api.php (sürücü uygulaması /surucu-app/) ve partner-yonetim-surucu.php (Partner Yönetim: Havuz + Sürücü Muhasebe).
//
// Transfer kaydındaki işaret (sözleşme): $r['partner'] dizisinin 3. aşama anahtarları
//   havuz ('' | 'acik' | 'alindi'), ucret, ucret_pb, surucu (hesap hid), havuz_tarih, alis_tarih.
//   Havuza konan HER kayıtta (normal site rezervasyonu dahil) 'partner' dolu olur → ana muhasebe toplamlarına girmez (2. aşama yaması).
//   Sahip işi havuzdan geri alınca 3. aşama anahtarları silinir; başka anahtar (acenta) kalmazsa 'partner' kaldırılır → kayıt normal muhasebeye döner.
// Yazma: her oku-değiştir-yaz <transfer>.json.lock üzerinde flock ile (ilk kabul eden kazanır). yonetim.php ve sofor.php DEĞİŞMEZ.
// Havuz listesinde misafir adı/telefonu/adres/uçuş/otel adı YOKTUR; iş bir anahtarla (HMAC) tanınır, transfer kodu (sofor.php bağlantısı) yalnız işi alan sürücüye verilir.
if (defined('AAV_PARTNER_HAVUZ')) return;
define('AAV_PARTNER_HAVUZ', 1);
require_once __DIR__ . '/aav-partner.php';
require_once __DIR__ . '/aav-partner-hesap.php';
require_once __DIR__ . '/aav-partner-defter.php';

const AHV_MISAFIR_TEL = false; // sofor.php kurali: misafir telefonu surucuye gosterilmez. Sahip isterse true yapilir (yalniz kendi isinde arama/WhatsApp).
const AHV_PB = array('TRY', 'EUR', 'USD', 'GBP');

// ------------------------------------------------------------ yardımcılar
function ahv_tumu($tazele = false) { static $t = null; if ($t === null || $tazele) $t = av_tumu(); return $t; }
function ahv_p($r) { return (isset($r['partner']) && is_array($r['partner'])) ? $r['partner'] : array(); }
function ahv_durum($r) { $p = ahv_p($r); $h = (string)($p['havuz'] ?? ''); return in_array($h, array('acik', 'alindi'), true) ? $h : ''; }
function ahv_kimlik($t) { return substr(hash_hmac('sha256', (string)$t, apa_gizli() . 'havuz'), 0, 20); } // havuzdaki işin açık anahtarı (transfer kodu değil)
function ahv_idOk($id) { return is_string($id) && preg_match('/^[a-f0-9]{20}$/', $id) === 1; }
function ahv_hidOk($h) { return is_string($h) && preg_match('/^[A-Za-z0-9_-]{4,64}$/', $h) === 1; }
function ahv_zaman($r) { // transfer zamanı; saat yoksa gün sonu (o gün içinde alınabilir)
  $s = (string)($r['saat'] ?? ''); if (!preg_match('/^\d{2}:\d{2}$/', $s)) $s = (string)($r['ucus_saat'] ?? '');
  if (!preg_match('/^\d{2}:\d{2}$/', $s)) $s = '23:59';
  $t = strtotime((string)($r['tarih'] ?? '') . ' ' . $s . ':00'); return $t ? $t : 0;
}
function ahv_gecti($r) { return ahv_zaman($r) < time(); }
function ahv_tutar($s) { $v = av_para((string)$s); return $v === '' ? 0.0 : (float)$v; }
function ahv_paraYaz($tutar, $pb) { $v = av_para((string)$tutar); return av_paraYaz($v === '' ? '0' : $v, $pb); }
function ahv_kilit($t) { $y = av_trYol($t); if ($y === '') return null; $h = @fopen($y . '.lock', 'c'); if (!$h) return null; if (!@flock($h, LOCK_EX)) { fclose($h); return null; } return $h; }
function ahv_kilitBirak($h) { if ($h) { @flock($h, LOCK_UN); @fclose($h); } }
function ahv_ham($t) { $y = av_trYol($t); $r = $y !== '' && is_file($y) ? av_oku($y) : null; return (is_array($r) && ($r['token'] ?? '') === $t) ? $r : null; }
function ahv_yaz($r) { $y = av_trYol($r['token'] ?? ''); return $y !== '' && av_yaz($y, $r); }
function ahv_aracAd($r) { $k = (string)($r['arac_turu'] ?? ''); return isset(AV_ARAC[$k]) ? AV_ARAC[$k] : (string)($r['arac_tipi'] ?? ''); }
// Bölge (havuz listesi için): havalimanı ise etiketin kendisi; "Otel adı (Lara, Muratpaşa)" → "Lara, Muratpaşa"; yoksa son virgülden sonrası / kayıttaki bölge.
function ahv_bolge($lab, $r, $otelUcu) {
  $lab = trim((string)$lab);
  if ($lab === '') return '';
  if (preg_match('/havaliman|airport|flughafen|аэропорт|\(AYT\)|\(GZP\)/iu', $lab)) return av_kes1($lab, 40);
  if (preg_match('/\(([^()]{2,80})\)\s*$/u', $lab, $m)) return av_kes1(trim($m[1]), 40);
  if ($otelUcu && trim((string)($r['bolge'] ?? '')) !== '' && trim((string)$r['bolge']) !== $lab) return av_kes1(trim((string)$r['bolge']), 40);
  $p = preg_split('/\s*,\s*/u', $lab); return av_kes1(trim((string)end($p)), 40);
}
function ahv_rota($r) {
  $o = (string)($r['otel'] ?? '');
  return array(ahv_bolge($r['nereden'] ?? '', $r, $o !== '' && $o === ($r['nereden'] ?? '')), ahv_bolge($r['nereye'] ?? '', $r, $o === '' || $o === ($r['nereye'] ?? '')));
}
// Hesap ve onaylı başvuru (araçlar). Doner: array('hesap'=>..,'basvuru'=>..,'araclar'=>[[plaka, ad], ..], 'ad', 'tel', 'onayli'=>bool)
function ahv_surucu($hid) {
  $h = ahv_hidOk($hid) ? aph_hesap($hid) : null;
  if (!is_array($h) || ($h['tip'] ?? '') !== 'surucu') return null;
  $b = !empty($h['basvuru_id']) ? apa_kayit((string)$h['basvuru_id']) : null;
  $ar = array();
  foreach ((array)($b['araclar'] ?? array()) as $x) {
    $pl = av_upper(trim((string)($x['plaka'] ?? ''))); if ($pl === '' || isset($ar[av_plakaN($pl)])) continue;
    $ar[av_plakaN($pl)] = array('plaka' => $pl, 'ad' => trim((string)($x['marka'] ?? '')), 'koltuk' => (string)($x['koltuk'] ?? ''));
  }
  $ad = trim((string)($h['ad'] ?? '')); if ($ad === '') $ad = trim((string)($b['alanlar']['ad'] ?? ''));
  $tel = trim((string)($h['tel'] ?? '')); if ($tel === '') $tel = trim((string)($b['alanlar']['tel'] ?? ''));
  return array('hesap' => $h, 'basvuru' => $b, 'araclar' => array_values($ar), 'ad' => av_kes1($ad, 80), 'tel' => av_kes1($tel, 24),
    'onayli' => !empty($h['aktif']) && is_array($b) && ($b['durum'] ?? '') === 'onaylandi' && ($b['tip'] ?? '') === 'surucu');
}

// ------------------------------------------------------------ sahip: havuza koy / ücret değiştir / geri al
// Havuza konabilir mi (sürücüsü yok, iptal değil, tarihi geçmemiş). $r ham kayıt.
function ahv_konabilir($r) {
  if (!is_array($r) || in_array($r['durum'] ?? '', array('iptal', 'alindi', 'tamam'), true)) return false;
  if (trim((string)($r['surucu_ad'] ?? '')) !== '' || ahv_durum($r) === 'alindi') return false;
  return (string)($r['tarih'] ?? '') >= date('Y-m-d') && !ahv_gecti($r);
}
// Panel listesi: bugünden sonraki, iptal olmayan, sürücüsü olmayan transferler + havuzdaki (açık/alınmış) tüm gelecek işler. Zamana göre.
function ahv_panelListe() {
  $o = array(); $bugun = date('Y-m-d');
  foreach (ahv_tumu() as $r) {
    if ((string)($r['tarih'] ?? '') < $bugun) continue;
    $d = ahv_durum($r);
    if ($d === '' && (($r['durum'] ?? '') === 'iptal' || trim((string)($r['surucu_ad'] ?? '')) !== '' || in_array($r['durum'] ?? '', array('alindi', 'tamam'), true))) continue;
    $o[] = $r;
  }
  usort($o, function ($a, $b) { return (ahv_zaman($a) <=> ahv_zaman($b)) ?: strcmp((string)($a['ref'] ?? ''), (string)($b['ref'] ?? '')); });
  return $o;
}
function ahv_havuzaKoy($t, $ucret, $pb) {
  $u = av_para((string)$ucret);
  if ($u === '' || (float)$u <= 0) return array(false, 'Ücret geçersiz (ör. 1500 veya 45,50).');
  if (!in_array($pb, AHV_PB, true)) return array(false, 'Para birimi geçersiz.');
  if (!av_tokenOk($t)) return array(false, 'Kayıt bulunamadı.');
  $K = ahv_kilit($t); if (!$K) return array(false, 'Kayıt kilitlenemedi, tekrar deneyin.');
  $r = ahv_ham($t);
  if (!$r) { ahv_kilitBirak($K); return array(false, 'Kayıt bulunamadı.'); }
  $d = ahv_durum($r);
  if ($d === 'alindi') { ahv_kilitBirak($K); return array(false, 'Bu iş bir sürücü tarafından alındı; önce geri alın.'); }
  if (!ahv_konabilir($r)) { ahv_kilitBirak($K); return array(false, 'Bu transfer havuza konamaz (sürücüsü var, iptal ya da zamanı geçmiş).'); }
  $p = ahv_p($r); $eski = $d === 'acik' ? av_paraYaz((string)($p['ucret'] ?? ''), (string)($p['ucret_pb'] ?? '')) : '';
  $p['havuz'] = 'acik'; $p['ucret'] = $u; $p['ucret_pb'] = $pb; $p['surucu'] = ''; $p['alis_tarih'] = '';
  if ($d !== 'acik' || empty($p['havuz_tarih'])) $p['havuz_tarih'] = date('c');
  $r['partner'] = $p; $r['guncelleme'] = date('c');
  $ok = ahv_yaz($r); ahv_kilitBirak($K); ahv_tumu(true);
  av_iz('HAVUZ koy ' . ($r['ref'] ?? '') . ' ' . $u . ' ' . $pb . ' ok=' . ($ok ? 1 : 0));
  if (!$ok) return array(false, 'Kaydedilemedi.');
  return array(true, $d === 'acik' ? 'Ücret güncellendi (' . $eski . ' → ' . av_paraYaz($u, $pb) . ').' : 'İş havuza kondu: ' . ($r['ref'] ?? '') . ' – ' . av_paraYaz($u, $pb) . '.');
}
// Geri al: açık iş havuzdan çıkar; alınmış iş (misafir henüz alınmadıysa) sürücüden geri alınır, sürücü alanları boşalır, durum 'bekliyor'.
function ahv_geriAl($t) {
  if (!av_tokenOk($t)) return array(false, 'Kayıt bulunamadı.');
  $K = ahv_kilit($t); if (!$K) return array(false, 'Kayıt kilitlenemedi, tekrar deneyin.');
  $r = ahv_ham($t); $d = $r ? ahv_durum($r) : '';
  if (!$r || $d === '') { ahv_kilitBirak($K); return array(false, 'Bu iş havuzda değil.'); }
  $p = ahv_p($r); $msj = 'İş havuzdan geri alındı.';
  if ($d === 'alindi') {
    if (in_array($r['durum'] ?? '', array('alindi', 'tamam'), true)) { ahv_kilitBirak($K); return array(false, 'Misafir alınmış ya da transfer tamamlanmış; geri alınamaz.'); }
    $s = ahv_surucu((string)($p['surucu'] ?? ''));
    if (!$s || av_adN($r['surucu_ad'] ?? '') === av_adN($s['ad'])) { $r['surucu_id'] = ''; $r['surucu_ad'] = ''; $r['surucu_tel'] = ''; $r['plaka'] = ''; }
    if (in_array($r['durum'] ?? '', array('atandi', 'gonderildi'), true) && trim((string)$r['surucu_ad']) === '') $r['durum'] = 'bekliyor';
    $msj = 'İş sürücüden geri alındı' . ($s ? ' (' . $s['ad'] . ')' : '') . '.';
  }
  foreach (array('havuz', 'ucret', 'ucret_pb', 'surucu', 'havuz_tarih', 'alis_tarih') as $k) unset($p[$k]);
  $bos = true; foreach ($p as $v) if ($v !== '' && $v !== null && $v !== array()) { $bos = false; break; }
  if ($bos) unset($r['partner']); else $r['partner'] = $p;
  $r['guncelleme'] = date('c');
  $ok = ahv_yaz($r); ahv_kilitBirak($K); ahv_tumu(true);
  av_iz('HAVUZ geri ' . ($r['ref'] ?? '') . ' ' . $d . ' ok=' . ($ok ? 1 : 0));
  return $ok ? array(true, $msj) : array(false, 'Kaydedilemedi.');
}

// ------------------------------------------------------------ sürücü: açık işler / kabul / kendi işleri
function ahv_acikIsler() {
  $o = array();
  foreach (ahv_tumu() as $r) if (ahv_durum($r) === 'acik' && ahv_konabilir($r)) $o[] = $r;
  usort($o, function ($a, $b) { return ahv_zaman($a) <=> ahv_zaman($b); });
  return $o;
}
// Havuz kartı: YALNIZ tarih, saat, bölge→bölge, kişi, araç türü, ücret (misafir verisi yok)
function ahv_ozet($r) {
  $p = ahv_p($r); list($a, $b) = ahv_rota($r);
  $s = (string)($r['saat'] ?? ''); if (!preg_match('/^\d{2}:\d{2}$/', $s)) $s = preg_match('/^\d{2}:\d{2}$/', (string)($r['ucus_saat'] ?? '')) ? (string)$r['ucus_saat'] : '';
  return array('id' => ahv_kimlik($r['token']), 'tarih' => (string)$r['tarih'], 'saat' => $s, 'nereden' => $a, 'nereye' => $b,
    'kisi' => (int)($r['kisi'] ?? 0), 'arac' => ahv_aracAd($r), 'ucret' => av_para((string)($p['ucret'] ?? '')), 'pb' => (string)($p['ucret_pb'] ?? 'TRY'));
}
// Kabul (atomik): ilk kabul eden kazanır. Doner: array(ok, kod, mesaj, kayit|null). kod: ok|yok|alinmis|iptal|gecti|onay|arac|hata
function ahv_kabul($hid, $id, $plaka) {
  $s = ahv_surucu($hid);
  if (!$s || !$s['onayli']) return array(false, 'onay', 'Hesabınız iş almaya açık değil.', null);
  $pl = null; foreach ($s['araclar'] as $x) if (av_plakaN($x['plaka']) === av_plakaN((string)$plaka) && av_plakaN((string)$plaka) !== '') $pl = $x['plaka'];
  if ($pl === null) return array(false, 'arac', 'Araç seçin (başvurunuzdaki araçlardan).', null);
  if (!ahv_idOk($id)) return array(false, 'yok', 'İş bulunamadı.', null);
  $t = ''; foreach (ahv_tumu(true) as $r) if (ahv_durum($r) !== '' && hash_equals(ahv_kimlik($r['token']), $id)) { $t = $r['token']; break; }
  if ($t === '') return array(false, 'yok', 'İş bulunamadı ya da havuzdan kaldırıldı.', null);
  $K = ahv_kilit($t); if (!$K) return array(false, 'hata', 'Sunucu meşgul, tekrar deneyin.', null);
  $r = ahv_ham($t); $kod = '';
  if (!$r || ahv_durum($r) === '') $kod = 'yok';
  elseif (ahv_durum($r) === 'alindi' || trim((string)($r['surucu_ad'] ?? '')) !== '') $kod = 'alinmis';
  elseif (($r['durum'] ?? '') === 'iptal') $kod = 'iptal';
  elseif (!ahv_konabilir($r)) $kod = 'gecti';
  if ($kod !== '') {
    ahv_kilitBirak($K);
    $m = array('yok' => 'İş havuzdan kaldırıldı.', 'alinmis' => 'Bu iş başka bir sürücü tarafından alındı.', 'iptal' => 'Bu transfer iptal edildi.', 'gecti' => 'Bu işin zamanı geçti.');
    return array(false, $kod, $m[$kod], null);
  }
  $p = ahv_p($r);
  $r['surucu_id'] = ''; $r['surucu_ad'] = $s['ad']; $r['surucu_tel'] = $s['tel']; $r['plaka'] = $pl; // yonetim.php "rehberde olmayan sürücü" ile aynı alanlar
  if (in_array($r['durum'] ?? '', array('bekliyor', 'atandi', ''), true)) $r['durum'] = 'atandi';
  $p['havuz'] = 'alindi'; $p['surucu'] = $hid; $p['alis_tarih'] = date('c');
  $r['partner'] = $p; $r['guncelleme'] = date('c');
  $ok = ahv_yaz($r); ahv_kilitBirak($K); ahv_tumu(true);
  av_iz('HAVUZ al ' . ($r['ref'] ?? '') . ' ' . $hid . ' ok=' . ($ok ? 1 : 0));
  return $ok ? array(true, 'ok', 'İş sizin. Detaylar “İşlerim” bölümünde.', $r) : array(false, 'hata', 'Kaydedilemedi, tekrar deneyin.', null);
}
function ahv_benim($r, $hid) { return ahv_durum($r) === 'alindi' && hash_equals((string)(ahv_p($r)['surucu'] ?? ''), (string)$hid) && $hid !== ''; }
// Sürücünün işleri (son 30 gün + gelecek), en yakın önce
function ahv_islerim($hid) {
  $o = array(); $sinir = date('Y-m-d', time() - 30 * 86400);
  foreach (ahv_tumu() as $r) if (ahv_benim($r, $hid) && (string)($r['tarih'] ?? '') >= $sinir) $o[] = $r;
  usort($o, function ($a, $b) { $ga = ahv_zaman($a) < time() - 6 * 3600; $gb = ahv_zaman($b) < time() - 6 * 3600; return ($ga <=> $gb) ?: ($ga ? ahv_zaman($b) <=> ahv_zaman($a) : ahv_zaman($a) <=> ahv_zaman($b)); });
  return $o;
}
// Kendi işinin tam ayrıntısı (yalnız sahibi sürücüye). İptal edilen işte misafir verisi verilmez.
function ahv_detay($r) {
  $p = ahv_p($r); list($a, $b) = ahv_rota($r); $iptal = ($r['durum'] ?? '') === 'iptal';
  $o = ahv_ozet($r); unset($o['id']);
  $o += array('ref' => (string)($r['ref'] ?? ''), 'ayak' => (int)($r['ayak'] ?? 1), 'ayak_toplam' => (int)($r['ayak_toplam'] ?? 1), 'durum' => (string)($r['durum'] ?? ''),
    'durum_ad' => AV_DURUM[$r['durum'] ?? ''] ?? (string)($r['durum'] ?? ''), 'plaka' => (string)($r['plaka'] ?? ''), 'iptal' => $iptal, 'odeme' => (string)($r['surucu_odeme'] ?? ''));
  if ($iptal) return $o;
  $th = function_exists('av_tahsilGoster') ? av_tahsilGoster($r) : array('tutar' => (string)($r['tahsil'] ?? ''), 'pb' => (string)($r['tahsil_pb'] ?? 'TRY'));
  $tel = AHV_MISAFIR_TEL ? trim((string)($r['tel'] ?? '')) : '';
  $ek = array(); foreach ((array)($r['ek'] ?? array()) as $x) if (is_string($x) && $x !== '') $ek[] = $x;
  $o += array('nereden_tam' => (string)($r['nereden'] ?? ''), 'nereye_tam' => (string)($r['nereye'] ?? ''), 'adres' => (string)($r['adres'] ?? ''),
    'ucus_no' => (string)($r['ucus_no'] ?? ''), 'ucus_saat' => (string)($r['ucus_saat'] ?? ''), 'misafir' => (string)($r['misafir'] ?? ''),
    'yolcular' => array_values(array_filter(array_map('strval', (array)($r['yolcular'] ?? array())))), 'ek' => $ek, 'karsilama' => !empty($r['karsilama']),
    'tahsil' => ($r['odeme'] ?? 'arac') === 'arac' ? av_para((string)$th['tutar']) : '', 'tahsil_pb' => (string)$th['pb'],
    'tel' => $tel, 'wa' => $tel !== '' ? av_telWa($tel) : '', 'link' => av_soforLink($r['token']), 'kapali' => !empty($r['hesap_goruldu']));
  return $o;
}

// ------------------------------------------------------------ bildirim (sahibe): WhatsApp'ta misafir verisi YOK
function ahv_bildir($r, $hid) {
  $s = ahv_surucu($hid); $ad = $s ? $s['ad'] : $hid; $ref = (string)($r['ref'] ?? '') . ((int)($r['ayak_toplam'] ?? 1) > 1 ? ' (' . (int)$r['ayak'] . '/' . (int)$r['ayak_toplam'] . ')' : '');
  $link = APA_SITE . '/partner-yonetim.php?s=havuz';
  $w = apa_wa('✅ Havuz işi alındı: ' . $ref . ' – Sürücü: ' . $ad . ' – Panel: ' . $link);
  $e = array(false);
  if (!function_exists('apm_gonder') && is_file(__DIR__ . '/aav-partner-mail.php')) require_once __DIR__ . '/aav-partner-mail.php';
  if (function_exists('apm_gonder')) {
    $p = ahv_p($r); list($a, $b) = ahv_rota($r); $MA = apm_ayar();
    $sat = array('Rezervasyon' => $ref, 'Tarih / saat' => av_tarih((string)$r['tarih']) . ' ' . ahv_ozet($r)['saat'], 'Güzergâh' => $a . ' → ' . $b,
      'Sürücü' => $ad, 'Telefon' => $s ? $s['tel'] : '', 'Plaka' => (string)($r['plaka'] ?? ''), 'Ücret' => ahv_paraYaz($p['ucret'] ?? '', (string)($p['ucret_pb'] ?? 'TRY')));
    $tb = ''; $dz = '';
    foreach ($sat as $k => $v) { $tb .= '<tr><td style="padding:3px 10px 3px 0;color:#555">' . av_h($k) . '</td><td style="padding:3px 0"><b>' . av_h($v) . '</b></td></tr>'; $dz .= $k . ': ' . $v . "\n"; }
    $html = '<div style="font-family:Arial,sans-serif;font-size:15px;color:#222"><h2 style="margin:0 0 8px">Havuz işi alındı</h2><table cellspacing="0">' . $tb . '</table>'
      . '<p style="margin:16px 0"><a href="' . av_h($link) . '" style="background:#5b2a86;color:#fff;padding:10px 16px;border-radius:8px;text-decoration:none">Partner Yönetim – Havuz</a></p></div>';
    $e = apm_gonder($MA['bildirim_eposta'], 'Havuz işi alındı: ' . $ref . ' – ' . av_kes1($ad, 60), $html, "Havuz işi alındı\n\n" . $dz . "\nPanel: $link\n");
  }
  apa_log('havuz alindi ' . ($r['ref'] ?? '') . ' whatsapp ' . $w[1] . ' eposta ' . (!empty($e[0]) ? 'ok' : 'hata'));
}

// ------------------------------------------------------------ Sürücü Muhasebe: otomatik hareketler (defter kaynağı 'surucu')
// alacak (biz sürücüye borçluyuz) = havuz ücreti, transfer 'tamam' olunca. borc (sürücü bize borçlu) = araçta alınan ödeme
// (surucu_odeme 'alindi', ödeme 'arac', tutar > 0; gidiş-dönüşte 1. yönde "ödeme yok" denince 2. yön toplamı av_tahsilGoster ile). İptal: hareket yok.
function ahv_hareketler($hid) {
  $o = array(); if (!ahv_hidOk($hid)) return $o;
  foreach (ahv_tumu() as $r) {
    if (!ahv_benim($r, $hid) || ($r['durum'] ?? '') === 'iptal') continue;
    $p = ahv_p($r); list($a, $b) = ahv_rota($r); $ref = (string)($r['ref'] ?? ''); $id = 'h' . substr(sha1((string)$r['token']), 0, 12);
    $yer = $a . ' → ' . $b . ((int)($r['ayak_toplam'] ?? 1) > 1 ? ' (' . (int)$r['ayak'] . '/' . (int)$r['ayak_toplam'] . ')' : '');
    $u = ahv_tutar($p['ucret'] ?? '');
    if (($r['durum'] ?? '') === 'tamam' && $u > 0)
      $o[] = array('id' => $id . 'u', 'tarih' => (string)$r['tarih'], 'tur' => 'alacak', 'tutar' => $u, 'pb' => in_array($p['ucret_pb'] ?? '', AHV_PB, true) ? $p['ucret_pb'] : 'TRY',
        'aciklama' => 'Transfer ücreti – ' . $yer, 'ref' => $ref, 'kaynak' => 'oto');
    if (($r['surucu_odeme'] ?? '') === 'alindi' && ($r['odeme'] ?? 'arac') === 'arac') {
      $th = function_exists('av_tahsilGoster') ? av_tahsilGoster($r) : array('tutar' => (string)($r['tahsil'] ?? ''), 'pb' => (string)($r['tahsil_pb'] ?? 'TRY'));
      $tt = ahv_tutar($th['tutar']);
      if ($tt > 0) $o[] = array('id' => $id . 't', 'tarih' => (string)$r['tarih'], 'tur' => 'borc', 'tutar' => $tt, 'pb' => isset(AV_PB[$th['pb']]) ? $th['pb'] : 'TRY',
        'aciklama' => 'Araçta misafirden alınan ödeme – ' . $yer, 'ref' => $ref, 'kaynak' => 'oto');
    }
  }
  return $o;
}
apd_kaynakEkle('surucu', 'ahv_hareketler');
