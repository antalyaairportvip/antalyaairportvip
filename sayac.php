<?php
// Cerezsiz ziyaret sayaci – kayit noktasi (Analiz ekrani, sahibin istegi 2026-12-26). app.js sayfa acilinca, 20 sn'de bir ve WhatsApp/telefon/rezervasyon
// tiklamasinda buraya kucuk bir not gonderir. Cerez yazmaz, IP saklamaz (bkz. aav-sayac.php basi). Her durumda bos cevap (204): site hicbir zaman etkilenmez.
@ini_set('display_errors', '0');
require __DIR__ . '/aav-sayac.php';
header('Cache-Control: no-store'); header('X-Robots-Tag: noindex'); http_response_code(204);
(function () {
  if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') return;
  $or = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
  if ($or !== '' && !preg_match('#^https?://(www\.)?antalyaairportvip\.com$#', $or)) return;
  $ip = (string)($_SERVER['REMOTE_ADDR'] ?? ''); $ag = asy_ag($ip); $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 400);
  if ($ag === '' || asy_bot($ua)) return;
  $j = json_decode((string)file_get_contents('php://input', false, null, 0, 1200), true); if (!is_array($j)) return;
  $m = function ($k) use ($j) { return isset($j[$k]) && is_string($j[$k]) ? $j[$k] : ''; };
  $o = $m('o'); if (!in_array($o, array('ac', 'nb', 'wa', 'tg', 'tel', 'mail', 'rez'), true)) return;
  $s = $m('s'); if (!preg_match('#^/[A-Za-z0-9_\-./%~+]{0,200}$#', $s)) return;
  $s = preg_replace('#/index\.html$#', '/', $s);
  $r = $m('r'); if (!preg_match('/^[a-z0-9.\-]{0,100}$/i', $r)) $r = '';
  $g = $m('g'); if (!preg_match('/^[\w\-]{6,200}$/', $g)) $g = '';
  $t = time(); $gun = asy_gun($t); $gt = asy_tuz('gun', $gun); if ($gt === '') return;
  $k = asy_ozet($gt, $ag . '|' . $ua); $hk = asy_ozet($gt, 'hat|' . $ag);
  $at = $g !== '' ? asy_tuz('ay', (string)intdiv($t, 86400 * ASY_SAKLA)) : '';
  $rk = $g !== '' ? asy_ozet($at, $ag) : ''; $gi = $g !== '' ? asy_ozet($at, 'tik|' . $g) : ''; $ck = $g !== '' ? asy_ozet($at, 'cihaz|' . $ua) : '';
  $sa = isset($_COOKIE['aavyon']) ? 1 : 0; // panelde oturum acilan tarayici: "siz" diye gorunur, sayilara girmez
  $yaz = null;
  asy_canli(function ($c) use ($o, $s, $r, $g, $t, $k, $hk, $rk, $gi, $ck, $sa, $ip, $ua, &$yaz) {
    foreach ($c['z'] as $i => $x) if (!is_array($x) || (int)($x['t'] ?? 0) < $t - ASY_UNUT) unset($c['z'][$i]);
    foreach ($c['h'] as $i => $x) if (!is_array($x) || (int)($x[0] ?? 0) < $t - 600) unset($c['h'][$i]);
    $x = $c['z'][$k] ?? null;
    if (!$x) {
      if (count($c['z']) >= 800) return $c; // asiri yuk / saldiri: yeni kayit alinmaz
      $y = asy_yer($ip); $x = array('b' => $t, 'n' => 0, 'ul' => $y[0], 'se' => $y[1], 'il' => $y[2], 'c' => asy_cihaz($ua), 'ka' => '', 'o' => array());
      if ($o === 'nb') $x['n'] = 1;
    }
    $x['t'] = $t; $x['s'] = $s; if ($sa) $x['sa'] = 1;
    if ($rk !== '') { $x['rk'] = $rk; $x['ck'] = $ck; }
    if ($o !== 'nb') {
      $h = $c['h'][$hk] ?? array($t, 0); $h[1]++; $c['h'][$hk] = $h; // ayni hattan 10 dk'da en cok 150 kayit
      if ($h[1] <= 150) {
        $ka = asy_kaynak($r, $g !== ''); if ($o === 'ac') { $x['n']++; if ($x['ka'] === '' || $g !== '') $x['ka'] = $ka !== '' ? $ka : $x['ka']; } elseif (!in_array($o, $x['o'], true)) $x['o'][] = $o;
        $yaz = array('t' => $t, 'o' => $o, 'k' => $k, 's' => $s, 'ul' => $x['ul'], 'se' => $x['se'], 'il' => $x['il'], 'c' => $x['c']);
        if ($o === 'ac' && $ka !== '') $yaz['ka'] = $ka;
        if (!empty($x['rk'])) { $yaz['rk'] = $x['rk']; $yaz['ck'] = $x['ck']; } if ($gi !== '' && $o === 'ac') $yaz['gi'] = $gi;
        if (!empty($x['sa'])) $yaz['sa'] = 1;
      }
    }
    $c['z'][$k] = $x; return $c;
  });
  if (!$yaz) return;
  $d = asy_dir('gun'); if ($d === '') return; $f = "$d/$gun.jsonl"; $yeni = !is_file($f);
  if (!$yeni && filesize($f) > ASY_GUN_BAYT) return;
  @file_put_contents($f, json_encode($yaz, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) . "\n", FILE_APPEND | LOCK_EX);
  if ($yeni) { $sin = asy_gun($t - ASY_SAKLA * 86400); foreach (glob("$d/*.jsonl") ?: array() as $e) if (basename($e, '.jsonl') < $sin) @unlink($e); }
})();
