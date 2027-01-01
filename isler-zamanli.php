<?php
// Antalya Airport VIP – "İşler" uygulamasının bildirim zamanlayıcısı. YALNIZ cPanel Cron Jobs (komut satırı); web'den açılınca 404.
// Eklenecek satır uygulamada Ayarlar > Zamanlayıcı bölümünde hazır yazar (dakikada bir). Rezervasyon kayıtlarını yalnız okur.
if (PHP_SAPI !== 'cli') { http_response_code(404); header('X-Robots-Tag: noindex'); exit; }
if (empty($_SERVER['DOCUMENT_ROOT'])) $_SERVER['DOCUMENT_ROOT'] = __DIR__;
require __DIR__ . '/aav-ortak.php';
require __DIR__ . '/aav-isler.php';
@set_time_limit(50);
$o = ais_calistir();
echo $o['mesgul'] ? "mesgul\n" : (($o['ok'] ? 'tamam' : 'hata') . ': yeni ' . $o['yeni'] . ', hatirlat ' . $o['hatirlat'] . ', surucusuz ' . $o['surucusuz'] . ', sabah ' . $o['sabah'] . "\n");
// Fiyat ayarları değiştiyse sayfalarda yazılı fiyatlar da güncellenir (aav-fiyat-sayfa.php, sahibin isteği 2026-12-28). Bildirimlerden SONRA çalışır; hatası onları etkilemez.
if (is_file(__DIR__ . '/aav-fiyat-sayfa.php') && is_file(__DIR__ . '/aav-fiyat-veri.php')) {
  try {
    require_once __DIR__ . '/aav-fiyat-sayfa.php'; $afs = afs_zaman(__DIR__);
    if ($afs === 'harita') { require_once __DIR__ . '/aav-harita.php'; $afs = afs_zaman(__DIR__); }
    if ($afs !== '') echo 'fiyat-sayfa ' . $afs . "\n";
  } catch (Throwable $e) { if (function_exists('apa_log')) apa_log('fiyat-sayfa: ' . substr($e->getMessage(), 0, 150)); }
}
// İş takası köprüsü (sahibin isteği 2027-01-01): ortağın paneliyle atanan işleri, durumları ve sayıları eşitler. Kurulmadıysa hiçbir şey yapmaz; hatası ötekileri etkilemez: EN SONDA çalışır.
if (is_file(__DIR__ . '/kopru-yukle.php') && is_file(av_kok() . '/kopru-ayar.json')) {
  try {
    require_once __DIR__ . '/kopru-yukle.php'; $kpr = kpr_calis(); if ($kpr !== '') echo 'kopru ' . $kpr . "\n";
    $kpL = array(); foreach (kpr_haberler() as $n => $x) $kpL[] = ais_olay('kopru' . $x['z'] . '-' . $n, (string)$x['b'], (string)$x['m'], time() + 86400); if ($kpL) { ais_kuyruk($kpL); ais_gonder(); }
  } catch (Throwable $e) { if (function_exists('apa_log')) apa_log('kopru: ' . substr($e->getMessage(), 0, 150)); }
}
