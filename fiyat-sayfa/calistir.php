<?php
// php fiyat-sayfa/calistir.php PUBLIC_HTML_DIZINI [islev] : guncelleme (deploy) sonrasi sayfalardaki fiyatlari formun guncel fiyatlariyla ayni yapar.
// Fiyatlar once harita.php'den okunur; yanit yoksa "harita" yazar, betik "islev" ile yeniden cagirir (aav-ortak.php + aav-harita.php yuklenir). Cikis: 0 tamam, 2 hata, 4 harita.
if (PHP_SAPI !== 'cli' || $argc < 2) exit(3);
$PUB = rtrim($argv[1], '/'); $_SERVER['DOCUMENT_ROOT'] = $PUB;
if (($argv[2] ?? '') === 'islev') { require $PUB . '/aav-ortak.php'; require_once $PUB . '/aav-harita.php'; }
require $PUB . '/aav-fiyat-sayfa.php';
$m = afs_zaman($PUB, true); echo $m . "\n"; exit($m === 'harita' ? 4 : (strncmp($m, 'tamam', 5) ? 2 : 0));
