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
