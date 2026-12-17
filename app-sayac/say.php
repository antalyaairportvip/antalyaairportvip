<?php
/* Uygulama (PWA) yükleme sayacı – isimsiz.
   Uygulama bir cihazda "yüklü uygulama" olarak İLK kez açıldığında app.js buraya {"t":"kur","p":"android|ios|diger"} gönderir;
   her gün ilk açılışta {"t":"ac",...} gönderir (günlük aktif cihaz). İsim, telefon, IP ya da cihaz kimliği SAKLANMAZ.
   Kayıt public_html DIŞINDA: ~/uygulama-sayac/sayim.json (ham sayılar) ve ~/uygulama-sayac/ozet.txt (okunur özet).
   Sahibi özeti cPanel > Dosya Yöneticisi > uygulama-sayac > ozet.txt ile görür. */
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('yalnizca POST'); }
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && !preg_match('#^https://(www\.)?antalyaairportvip\.com$#', $origin)) { http_response_code(403); exit('kaynak'); }
$raw = file_get_contents('php://input', false, null, 0, 200);
$j = json_decode((string)$raw, true);
$t = is_array($j) ? ($j['t'] ?? '') : '';
$p = is_array($j) ? ($j['p'] ?? '') : '';
if (!in_array($t, ['kur', 'ac'], true) || !in_array($p, ['android', 'ios', 'diger'], true)) { http_response_code(400); exit('veri'); }

$dir = dirname(__DIR__, 2) . '/uygulama-sayac';   // public_html/app/say.php -> ~/uygulama-sayac
if (!is_dir($dir) && !@mkdir($dir, 0700, true)) { http_response_code(500); exit('klasor'); }
$fp = @fopen($dir . '/sayim.json', 'c+');
if (!$fp) { http_response_code(500); exit('dosya'); }
flock($fp, LOCK_EX);
$a = json_decode(stream_get_contents($fp) ?: '{}', true);
if (!is_array($a)) $a = [];
$gun = (new DateTime('now', new DateTimeZone('Europe/Istanbul')))->format('Y-m-d');
if ($t === 'kur') $a['kurulum'][$p] = ($a['kurulum'][$p] ?? 0) + 1;
$a['gun'][$gun][$t][$p] = ($a['gun'][$gun][$t][$p] ?? 0) + 1;
ksort($a['gun']);
while (count($a['gun']) > 400) array_shift($a['gun']);   // en fazla ~13 ay günlük kayıt
$a['guncelleme'] = (new DateTime('now', new DateTimeZone('Europe/Istanbul')))->format('Y-m-d H:i');
ftruncate($fp, 0); rewind($fp);
fwrite($fp, json_encode($a, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
fflush($fp);

// okunur özet
$k = $a['kurulum'] ?? [];
$top = array_sum($k);
$s = "ANTALYA AIRPORT VIP – UYGULAMA SAYACI\nSon güncelleme: {$a['guncelleme']} (Türkiye saati)\n\n";
$s .= "TOPLAM YÜKLEYEN CİHAZ: $top\n";
$s .= "  Android: " . ($k['android'] ?? 0) . "   iPhone/iPad: " . ($k['ios'] ?? 0) . "   Bilgisayar/diğer: " . ($k['diger'] ?? 0) . "\n\n";
$s .= "SON 30 GÜN (yeni yükleme / o gün uygulamayı açan cihaz):\n";
foreach (array_slice(array_reverse($a['gun'], true), 0, 30, true) as $g => $v) {
  $s .= sprintf("  %s   yeni: %3d   açan: %3d\n", $g, array_sum($v['kur'] ?? []), array_sum($v['ac'] ?? []));
}
$s .= "\nNot: Sayım bu sayacın eklendiği günden başlar. Uygulamayı silen cihazlar görülemez.\n";
@file_put_contents($dir . '/ozet.txt', $s, LOCK_EX);
flock($fp, LOCK_UN); fclose($fp);
echo 'ok';
