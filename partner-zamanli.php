<?php
// Antalya Airport VIP – Partner zamanlanmış görevleri (aav-partner-zaman.php). Her 10 dakikada bir cPanel Cron Jobs ile:
//   */10 * * * * /usr/local/bin/php /home/KULLANICI/public_html/partner-zamanli.php >/dev/null 2>&1   (tam satır Partner Yönetim > Havuz'da yazar)
// HTTP ile yalnız gizli anahtarla: /partner-zamanli.php?t=<anahtar>. Anahtarsız istek 403. Aynı anda tek çalışma; her uyarı bir kez.
$cli = PHP_SAPI === 'cli';
if ($cli && empty($_SERVER['DOCUMENT_ROOT'])) $_SERVER['DOCUMENT_ROOT'] = __DIR__; // veri dizini web kökünün bir üstünde (aav-veri)
require __DIR__ . '/aav-ortak.php';
require __DIR__ . '/aav-partner-zaman.php';
if (!$cli) {
  @ini_set('display_errors', '0');
  header('X-Robots-Tag: noindex, nofollow, noarchive'); header('X-Content-Type-Options: nosniff'); header('Cache-Control: no-store, max-age=0');
  header('Content-Type: text/plain; charset=utf-8'); header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
  $t = isset($_GET['t']) && is_string($_GET['t']) ? $_GET['t'] : '';
  $a = apz_anahtar();
  if ($a === '' || !hash_equals($a, $t)) { usleep(300000); http_response_code(403); exit("403\n"); }
}
$o = apz_calistir($cli ? 'cron' : 'http');
echo $o['mesgul'] ? "mesgul\n" : ($o['ok'] ? 'tamam: acik3 ' . $o['acik3'] . ', yak2 ' . $o['yak2'] . ', belge ' . $o['belge'] . "\n" : "hata\n");
// Fiyat ayarları değiştiyse sayfalarda yazılı fiyatlar da güncellenir (aav-fiyat-sayfa.php, sahibin isteği 2026-12-28). Partner görevlerinden SONRA çalışır (isler-zamanli.php kurulu değilse de iş görülsün); hatası onları etkilemez.
if ($cli && is_file(__DIR__ . '/aav-fiyat-sayfa.php') && is_file(__DIR__ . '/aav-fiyat-veri.php')) {
  try {
    require_once __DIR__ . '/aav-fiyat-sayfa.php'; $afs = afs_zaman(__DIR__);
    if ($afs === 'harita') { require_once __DIR__ . '/aav-harita.php'; $afs = afs_zaman(__DIR__); }
    if ($afs !== '') echo 'fiyat-sayfa ' . $afs . "\n";
  } catch (Throwable $e) { if (function_exists('apa_log')) apa_log('fiyat-sayfa: ' . substr($e->getMessage(), 0, 150)); }
}
exit(0);
