<?php
// "Arac hazir" dugmesi (sahibin istegi 2027-01-01: "sofor araci otelin onune goturdugunde arac hazir butonuna basacak"). sofor.php, surucu.php, yonetim.php ve aav-isler.php (VIP uygulamasi) yukler; tek basina acilinca bos sayfa verir.
// Kayda yalniz iki alan yazilir: hazir_zaman (basilan an) ve hazir_kim (o anki surucu). 'durum', odeme, tutar ve muhasebe DEGISMEZ; "Misafir alindi" bundan bagimsiz calisir.
// Surucu degisirse ya da is ileri bir gune alinirsa eski isaret kendiliginden gecersiz olur (dugme yeniden cikar).
if (defined('AAV_HAZIR')) return;
define('AAV_HAZIR', 1);
const AHZ_ERKEN = 21600;  // dugme isten en cok 6 saat once (ya da is gunu) acilir: linke erkenden bakan surucu yanlislikla basmasin
const AHZ_GECER = 43200;  // isten 12 saatten once basilmis isaret sayilmaz (is baska gune alinmis)

function ahz_an($r) { // isin zamani; saat yazilmamissa gunun basi
  $s = ''; foreach (array('saat', 'ucus_saat') as $a) if ($s === '' && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)($r[$a] ?? ''))) $s = (string)$r[$a];
  return strtotime((string)($r['tarih'] ?? '') . ' ' . ($s === '' ? '00:00' : $s) . ':00') ?: 0;
}
function ahz_zaman($r) { // gecerli isaretin ani; yoksa 0
  $z = is_string($r['hazir_zaman'] ?? null) ? (strtotime($r['hazir_zaman']) ?: 0) : 0;
  return $z && trim((string)($r['hazir_kim'] ?? '')) === trim((string)($r['surucu_ad'] ?? '')) && $z >= ahz_an($r) - AHZ_GECER ? $z : 0;
}
function ahz_saat($r) { $z = ahz_zaman($r); return $z ? date('H:i', $z) : ''; }
function ahz_bekler($r) { return !in_array($r['durum'] ?? '', array('alindi', 'tamam', 'iptal'), true); } // misafir henuz alinmadi
function ahz_acik($r, $s = null) { $s = $s ?? time(); return (string)($r['tarih'] ?? '9') <= date('Y-m-d', $s) || ahz_an($r) - AHZ_ERKEN <= $s; }
function ahz_eski($r) { return (string)($r['tarih'] ?? '') < date('Y-m-d', time() - 86400); } // kapatilmadan kalmis eski is: dugme cikmaz (gece yarisini gecen is icin 1 gun pay)
function ahz_olur($r) { return ahz_bekler($r) && ahz_zaman($r) === 0 && ahz_acik($r) && !ahz_eski($r); }
function ahz_isle($r, $kaynak) { // surucu basti
  $r['hazir_zaman'] = date('c'); $r['hazir_kim'] = trim((string)($r['surucu_ad'] ?? '')); $r['guncelleme'] = date('c'); $r['islem_kaynak'] = $kaynak;
  return $r;
}
function ahz_kutu($r, $form) { // surucu ekraninda "Misafir alindi"nin ustundeki satir. $form: gizli alanlariyla acilis etiketi
  if (!ahz_bekler($r)) return '';
  $s = ahz_saat($r); $k = 'margin:0 0 10px;padding:13px 12px;border-radius:12px;background:#e2eefb;color:#0b4a8f;font-weight:700;text-align:center';
  if ($s !== '') return '<div style="' . $k . '">✔ Araç hazır ' . $s . ' <small style="font-weight:400">(operasyon görüyor)</small></div>';
  if (ahz_eski($r)) return '';
  if (!ahz_acik($r)) return '<div style="margin:0 0 10px;font-size:14px;color:#5a4c79">“Araç hazır” düğmesi transfer günü burada açılır.</div>';
  return $form . '<button type="submit" style="width:100%;background:#0b5cad;color:#fff;font:700 17px Arial,sans-serif;padding:15px 12px;border:0;border-radius:12px;cursor:pointer">Araç hazır</button>'
    . '<div style="margin:5px 0 0;font-size:13px;color:#5a4c79">Araç, misafirin alınacağı yere gelince basın.</div></form>';
}
const AHZ_SORU = 'Araç, misafirin alınacağı yerde hazır mı?';
function ahz_rozet($r) { // yonetim listesi: misafir alinana kadar durumun yaninda
  return ahz_bekler($r) && ($s = ahz_saat($r)) !== '' ? ' <span class="rz" style="background:#cfe3fa;color:#0b4a8f;white-space:nowrap">🚐 Araç hazır ' . $s . '</span>' : '';
}
function ahz_kucuk($r) { $s = ahz_bekler($r) ? '' : ahz_saat($r); return $s === '' ? '' : '<small class="yesil">araç hazır ' . $s . '</small> '; } // misafir alindiktan sonra "alindi / birakildi" saatlerinin onunde
