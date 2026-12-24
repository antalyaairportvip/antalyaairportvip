<?php
// Partner 2. asama (sahibin istegi 2026-12-24) – yonetim.php icin dogrulamali degisiklikler (panel-pb/degistir.php ile uygulanir).
//  1) Muhasebe ekrani ve muhasebe Excel'i: $r['partner'] dolu kayitlar (acenta/surucu partner isleri) ATLANIR; onlarin hesabi Partner Yonetim'de ayridir.
//     partner alani olmayan (normal) kayitlarda cikti bayt bayt AYNIDIR.
//  1b) Hesaplar ekrani (a=hesap) ve "hesap goruldu" islemi: havuz isleri (partner.havuz === 'alindi', surucu partner) ATLANIR; acentanin
//     KENDI surucumuzle yapilan isleri Hesaplar'da KALIR (kendi surucunun aractaki tahsilati yalniz orada izlenir).
//  2) Transfer listesi (yeni gelenler, tablo, kart) ve kayit basligi: acenta rezervasyonunda kucuk "Acenta: <ad>" rozeti; ayrica iptal talebi
//     (geç iptal), no-show ve bekleyen "Değişiklik talebi" rozetleri (talep Partner Yonetim > Acenta talepleri'nde "İşlendi" yapilinca kalkar).
// Fiyat, tahsil/hakedis, kayit alanlari, WhatsApp/onay metinleri DEGISMEZ.
return array(
  array('eski' => <<<'A'
function mh_genelYaz($a) {
A
  , 'yeni' => <<<'A'
function ym_partnerRozet($r, $detay = false) { // Partner: acenta rezervasyonu rozeti (normal kayitta bos metin; hesabi Partner Yonetim'de ayri)
  $p = isset($r['partner']) && is_array($r['partner']) ? $r['partner'] : array();
  if ((string)($p['acenta_ad'] ?? '') === '') return '';
  $o = ' <span style="display:inline-block;background:#efe5f8;color:#3d1d5c;border:1px solid #cdb6e3;border-radius:8px;padding:0 6px;font-size:12px;font-weight:700;white-space:nowrap;vertical-align:middle">Acenta: ' . av_h($p['acenta_ad'])
    . ($detay ? ' · ' . (($p['odeme'] ?? '') === 'cari' ? 'cari' : 'araçta ödeme') : '') . '</span>';
  $kr = ' <span style="display:inline-block;background:#fde2df;color:#7f1d1d;border-radius:8px;padding:0 6px;font-size:12px;font-weight:700;white-space:nowrap;vertical-align:middle">';
  if (!empty($p['iptal_talep']) && ($r['durum'] ?? '') !== 'iptal') $o .= $kr . (!empty($p['gec_iptal']) ? 'Geç iptal talebi' : 'İptal talebi') . '</span>';
  if (!empty($p['noshow'])) $o .= $kr . 'No-show</span>';
  foreach ((array)($p['degisiklik_talebi'] ?? array()) as $t) if (is_array($t) && ($t['durum'] ?? '') !== 'islendi') { $o .= ' <span style="display:inline-block;background:#fff3c4;color:#5c3d00;border-radius:8px;padding:0 6px;font-size:12px;font-weight:700;white-space:nowrap;vertical-align:middle">Değişiklik talebi</span>'; break; }
  return $o;
}
function ym_havuzIs($x) { // Partner: havuzdan surucu partnerin aldigi is (hesabi Partner Yonetim > Surucu Muhasebe'de; Hesaplar'da sayilmaz)
  return isset($x['partner']) && is_array($x['partner']) && ($x['partner']['havuz'] ?? '') === 'alindi';
}
function mh_genelYaz($a) {
A
  ),
  array('eski' => <<<'A'
    if (($x['durum'] ?? '') !== 'tamam') continue;
    if ($d1 !== '' && $x['tarih'] < $d1) continue;
A
  , 'yeni' => <<<'A'
    if (($x['durum'] ?? '') !== 'tamam') continue;
    if (!empty($x['partner'])) continue; // partner isi: hesabi Partner Yonetim'de ayri (bu muhasebeye girmez)
    if ($d1 !== '' && $x['tarih'] < $d1) continue;
A
  ),
  array('eski' => <<<'A'
    if (($x['durum'] ?? '') !== 'tamam') continue;
    if (($d1 !== '' &&
A
  , 'yeni' => <<<'A'
    if (($x['durum'] ?? '') !== 'tamam') continue;
    if (!empty($x['partner'])) continue; // partner isi: muhasebe Excel'ine girmez (Partner Yonetim'de ayri)
    if (($d1 !== '' &&
A
  ),
  array('eski' => <<<'A'
av_yonKod($r['yon']) ?></span> <span class="ref"><?= av_h($r['ref']) ?></span><?= (int)$r['ayak_toplam'] > 1 ? ' <small>(' . (int)$r['ayak'] . '/' . (int)$r['ayak_toplam'] . ')</small>' : '' ?>
A
  , 'yeni' => <<<'A'
av_yonKod($r['yon']) ?></span> <span class="ref"><?= av_h($r['ref']) ?></span><?= (int)$r['ayak_toplam'] > 1 ? ' <small>(' . (int)$r['ayak'] . '/' . (int)$r['ayak_toplam'] . ')</small>' : '' ?><?= ym_partnerRozet($r) ?>
A
  ),
  array('eski' => <<<'A'
<td data-v="<?= av_h($r['ref']) ?>"><span class="ref"><?= av_h($r['ref']) ?></span><?= (int)$r['ayak_toplam'] > 1 ? ' <small>(' . (int)$r['ayak'] . '/' . (int)$r['ayak_toplam'] . ')</small>' : '' ?></td>
A
  , 'yeni' => <<<'A'
<td data-v="<?= av_h($r['ref']) ?>"><span class="ref"><?= av_h($r['ref']) ?></span><?= (int)$r['ayak_toplam'] > 1 ? ' <small>(' . (int)$r['ayak'] . '/' . (int)$r['ayak_toplam'] . ')</small>' : '' ?><?= ym_partnerRozet($r) ?></td>
A
  ),
  array('eski' => <<<'A'
<div class="alt"><span class="ref"><?= av_h($r['ref']) ?><?= (int)$r['ayak_toplam'] > 1 ? ' (' . (int)$r['ayak'] . '/' . (int)$r['ayak_toplam'] . ')' : '' ?></span>
A
  , 'yeni' => <<<'A'
<div class="alt"><span class="ref"><?= av_h($r['ref']) ?><?= (int)$r['ayak_toplam'] > 1 ? ' (' . (int)$r['ayak'] . '/' . (int)$r['ayak_toplam'] . ')' : '' ?></span><?= ym_partnerRozet($r) ?>
A
  ),
  array('eski' => <<<'A'
. '. yön)</small>' : '') ?></h1>
A
  , 'yeni' => <<<'A'
. '. yön)</small>' : '') ?><?= $yeniKayit ? '' : ym_partnerRozet($r, true) ?></h1>
A
  ),
  array('eski' => <<<'A'
      if (($x['durum'] ?? '') !== 'tamam' || !empty($x['hesap_goruldu'])) continue;
      if ($hedef !== '*' &&
A
  , 'yeni' => <<<'A'
      if (($x['durum'] ?? '') !== 'tamam' || !empty($x['hesap_goruldu'])) continue;
      if (ym_havuzIs($x)) continue; // havuz isi: Hesaplar'da yok, damgalanmaz
      if ($hedef !== '*' &&
A
  ),
  array('eski' => <<<'A'
    if (($x['durum'] ?? '') !== 'tamam' || !empty($x['hesap_goruldu'])) continue;
    $grup[av_surucuAnahtar($x)][] = $x; $hepsi[] = $x;
A
  , 'yeni' => <<<'A'
    if (($x['durum'] ?? '') !== 'tamam' || !empty($x['hesap_goruldu'])) continue;
    if (ym_havuzIs($x)) continue; // havuz isi (surucu partner): hesabi Partner Yonetim > Surucu Muhasebe'de
    $grup[av_surucuAnahtar($x)][] = $x; $hepsi[] = $x;
A
  ),
);
