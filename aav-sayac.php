<?php
// Analiz (sahibin istegi 2026-12-26): cerezsiz ziyaret sayacinin ortak dosyasi. Tek basina bir sey yapmaz; sayac.php (kayit) ve aav-analiz.php (panel ekrani) yukler.
// Veri public_html DISINDA ~/aav-analiz/ (aav-veri'nin DISINDA: aylik e-posta yedegine girmez):
//   gun/GGGG-AA-GG.jsonl  o gunun sayfa acilislari + tiklamalari (30 gun sonra silinir)     canli.json  su an sitede olanlar
//   tuz-*                 rastgele anahtarlar                                                sehir.bin   IP -> sehir tablosu (DB-IP City Lite, CC BY 4.0)
// GIZLILIK: IP adresi ve tarayici metni HICBIR dosyaya yazilmaz. Ziyaretci kodu = gunluk anahtarla karistirilmis ozet; anahtar ertesi gun silinir,
// yani ayni kisi baska gun taninmaz. Yalniz Google reklamindan gelenlerde rakip/gecersiz tiklama kontrolu icin 30 gunluk ikinci bir kod tutulur.
const ASY_SAKLA = 30;      // gun
const ASY_CANLI = 60;      // sn: bu sureden yeni sinyali olan "su an sitede"
const ASY_UNUT = 1800;     // sn: canli listeden dusme
const ASY_GUN_BAYT = 12000000;
function asy_dir($alt = '') {
  $d = dirname(__DIR__) . '/aav-analiz' . ($alt === '' ? '' : '/' . $alt);
  return is_dir($d) || @mkdir($d, 0700, true) || is_dir($d) ? $d : '';
}
function asy_gun($t = null) { return (new DateTime('@' . ($t === null ? time() : (int)$t)))->setTimezone(new DateTimeZone('Europe/Istanbul'))->format('Y-m-d'); }
function asy_saat($t, $b = 'H:i') { return (new DateTime('@' . (int)$t))->setTimezone(new DateTimeZone('Europe/Istanbul'))->format($b); }
function asy_tuz($on, $ad) { // rastgele anahtar; ayni turun eski anahtarlari silinir
  $d = asy_dir(); if ($d === '') return '';
  $f = "$d/tuz-$on-$ad"; $s = (string)@file_get_contents($f);
  if (strlen($s) === 32) return $s;
  $h = @fopen("$d/tuz.kilit", 'c'); if (!$h) return '';
  flock($h, LOCK_EX); $s = (string)@file_get_contents($f);
  if (strlen($s) !== 32) {
    foreach (glob("$d/tuz-$on-*") ?: array() as $e) @unlink($e);
    $s = random_bytes(32); if (@file_put_contents($f, $s) !== 32) $s = ''; else @chmod($f, 0600);
  }
  flock($h, LOCK_UN); fclose($h); return $s;
}
function asy_ozet($tuz, $m) { return $tuz === '' ? '' : substr(hash_hmac('sha256', $m, $tuz), 0, 12); }
function asy_ag($ip) { $b = @inet_pton($ip); return $b === false ? '' : (strlen($b) === 16 ? substr($b, 0, 8) : $b); } // IPv6'da ev/telefon hatti = ilk 64 bit

// IP -> array(ulke kodu, sehir, il). Tablo bicimi: kaynak/sehir_olustur.py
function asy_yer($ip, $dosya = null) {
  $bos = array('', '', ''); $b = @inet_pton($ip); if ($b === false) return $bos;
  if (strlen($b) === 16 && strncmp($b, str_repeat("\0", 10) . "\xff\xff", 12) === 0) $b = substr($b, 12);
  if ($dosya === null) $dosya = asy_dir() . '/sehir.bin';
  $h = @fopen($dosya, 'rb'); if (!$h) return $bos;
  $u = fread($h, 24); if (strlen($u) !== 24 || strncmp($u, 'AAVS1', 5) !== 0) { fclose($h); return $bos; }
  $o = unpack('N4', substr($u, 8)); list($n4, $n6, $ny) = array($o[1], $o[2], $o[3]);
  $v6 = strlen($b) === 16; $ks = $v6 ? 8 : 4; $en = $ks + 3; $bas = 24 + ($v6 ? $n4 * 7 : 0); $n = $v6 ? $n6 : $n4; $ara = substr($b, 0, $ks);
  $a = 0; $c = $n - 1; $y = 0;
  while ($a <= $c) {
    $m = ($a + $c) >> 1; fseek($h, $bas + $m * $en); $k = fread($h, $en); if (strlen($k) !== $en) { fclose($h); return $bos; }
    if (strcmp(substr($k, 0, $ks), $ara) <= 0) { $x = unpack('N', "\0" . substr($k, $ks)); $y = $x[1]; $a = $m + 1; } else $c = $m - 1;
  }
  if ($y <= 0 || $y >= $ny) { fclose($h); return $bos; }
  $t = 24 + $n4 * 7 + $n6 * 11; fseek($h, $t + $y * 4); $o = unpack('N2', (string)fread($h, 8));
  fseek($h, $t + ($ny + 1) * 4 + $o[1]); $s = $o[2] > $o[1] ? (string)fread($h, $o[2] - $o[1]) : ''; fclose($h);
  $p = explode("\t", $s); return count($p) === 3 ? $p : $bos;
}
function asy_bot($ua) { return $ua === '' || preg_match('~bot|crawl|spider|slurp|headless|lighthouse|page ?speed|pingdom|uptime|monitor|preview|facebookexternal|whatsapp/|telegram|curl|wget|python|java/|go-http|okhttp|mediapartners|google-inspection|googleother|bytespider|scan~i', $ua) === 1; }
function asy_cihaz($ua) {
  if (strpos($ua, 'iPhone') !== false) return 'iPhone';
  if (strpos($ua, 'iPad') !== false) return 'iPad';
  if (strpos($ua, 'Android') !== false) return strpos($ua, 'Mobile') !== false ? 'Android telefon' : 'Android tablet';
  if (strpos($ua, 'Windows') !== false) return 'Windows bilgisayar';
  if (strpos($ua, 'Macintosh') !== false) return 'Mac';
  return 'Bilgisayar';
}
function asy_kaynak($r, $g) { // ziyaretci nereden geldi
  if ($g) return 'Google reklamı';
  $r = preg_replace('/^www\./', '', strtolower((string)$r));
  if ($r === '') return 'Doğrudan';
  if (preg_match('/(^|\.)antalyaairportvip\.com$/', $r)) return '';
  if (preg_match('/(^|\.)google\.[a-z.]{2,6}$/', $r)) return $r === 'gemini.google.com' ? 'Yapay zekâ (Gemini)' : 'Google arama';
  foreach (array('googlequicksearchbox' => 'Google arama', 'bing.com' => 'Bing', 'yandex.' => 'Yandex', 'ya.ru' => 'Yandex', 'yahoo.' => 'Yahoo', 'duckduckgo.com' => 'DuckDuckGo', 'ecosia.org' => 'Ecosia', 'chatgpt.com' => 'Yapay zekâ (ChatGPT)',
    'openai.com' => 'Yapay zekâ (ChatGPT)', 'perplexity.ai' => 'Yapay zekâ (Perplexity)', 'claude.ai' => 'Yapay zekâ (Claude)', 'instagram.com' => 'Instagram', 'facebook.com' => 'Facebook', 'youtube.com' => 'YouTube', 'tripadvisor.' => 'TripAdvisor', 't.me' => 'Telegram', 'telegram.' => 'Telegram', 'whatsapp.com' => 'WhatsApp') as $k => $v)
    if ($r === $k || strpos('.' . $r, '.' . $k) !== false) return $v;
  return substr($r, 0, 60);
}
function asy_canli($is) { // canli.json: kilit altinda oku-degistir-yaz; $is null ise yalniz okur
  $d = asy_dir(); if ($d === '') return array('z' => array(), 'h' => array());
  $h = @fopen("$d/canli.json", 'c+'); if (!$h) return array('z' => array(), 'h' => array());
  flock($h, $is === null ? LOCK_SH : LOCK_EX);
  $c = json_decode((string)stream_get_contents($h), true);
  if (!is_array($c) || !isset($c['z'], $c['h']) || !is_array($c['z']) || !is_array($c['h'])) $c = array('z' => array(), 'h' => array());
  if ($is !== null) { $c = $is($c); $y = json_encode($c, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); if ($y !== false) { rewind($h); ftruncate($h, 0); fwrite($h, $y); fflush($h); } }
  flock($h, LOCK_UN); fclose($h); return $c;
}
