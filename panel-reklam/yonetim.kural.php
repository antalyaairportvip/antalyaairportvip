<?php
// Google reklami isareti (sahibin istegi 2026-12-29: "panelde rezervasyon Google'dan geldiginde bir isaret olsun, renkli bir nokta bile olabilir")
// yonetim.php icin dogrulamali degisiklikler (panel-partner/degistir.php ile uygulanir). SALT OKUNUR: kayitlara, forma, rezervasyon.php'ye,
// fiyat/tahsil/hakedis, muhasebe hesabina, WhatsApp/onay metinlerine DOKUNMAZ. Yalniz listede ve kayit basliginda kucuk turuncu "Google" rozeti.
//  Nasil anlasilir: sitedeki cerezsiz sayac (sayac.php, ~/aav-analiz/gun/*.jsonl, 30 gun) reklamla gelen ziyaretcinin "rezervasyon yapti" anini
//  kaydeder (o gun rk'li satiri olan ziyaretci kodunun 'rez' satiri). Site rezervasyonunun olusturma saatinden en cok 1 dk once / 10 dk sonra boyle bir an varsa, en yakin cift eslesir.
//  Ziyaret kayitlari 30 gun sonra silindigi icin rozet 30 gun gorunur. Manuel ve acenta (partner) kayitlarinda rozet yok.
return array(
  array('eski' => <<<'A'
function ym_havuzIs($x) {
A
  , 'yeni' => <<<'A'
function ym_reklamRozet($r) { // Google reklami rozeti (bkz. ym_reklamEslestir); eslesmeyen kayitta bos metin
  static $M = null;
  if ($M === null) { $M = array(); try { $M = ym_reklamEslestir(); } catch (Throwable $e) { $M = array(); } }
  $ref = (string)($r['ref'] ?? '');
  if ($ref === '' || empty($M[$ref])) return '';
  return ' <span title="Google reklamından geldi" style="display:inline-block;background:#fdeccf;color:#7a4b00;border:1px solid #f3c98b;border-radius:8px;padding:0 6px;font-size:12px;font-weight:700;white-space:nowrap;vertical-align:middle">'
    . '<span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#e37400;margin-right:4px;vertical-align:middle"></span>Google</span>';
}
function ym_reklamEslestir() { // ref => 1: reklamla gelen ziyaretcinin 'rez' ani ile site rezervasyonunun olusturma saati eslesirse (her an en cok 1 rezervasyona)
  if (!is_file(__DIR__ . '/aav-sayac.php')) return array();
  require_once __DIR__ . '/aav-sayac.php';
  $t0 = time(); $alt = $t0 - (ASY_SAKLA + 1) * 86400; $B = array(); $G = array();
  foreach (av_tumu() as $x) {
    if (!is_array($x) || ($x['kaynak'] ?? '') === 'manuel' || !empty($x['partner'])) continue;
    $ref = (string)($x['ref'] ?? ''); $z = strtotime((string)($x['olusturma'] ?? '')) ?: 0;
    if ($ref === '' || $z < $alt || $z > $t0 + 60) continue;
    if (!isset($B[$ref]) || $z < $B[$ref]) $B[$ref] = $z;
  }
  foreach ($B as $z) { $G[asy_gun($z - 60)] = 1; $G[asy_gun($z + 600)] = 1; }
  $d = asy_dir('gun'); if ($d === '' || !$B) return array();
  $E = array();
  foreach (array_keys($G) as $g) { // o gun reklamla gelmis ziyaretci kodlari (ayni gun sonra tekrar gelip rezervasyon yapan da sayilir)
    $h = @fopen("$d/$g.jsonl", 'rb'); if (!$h) continue; $RK = array(); $RZ = array();
    while (($l = fgets($h)) !== false) {
      $rz = strpos($l, '"o":"rez"') !== false; if (!$rz && strpos($l, '"rk"') === false) continue;
      $j = json_decode($l, true); if (!is_array($j) || !empty($j['sa']) || !isset($j['t'], $j['k'])) continue;
      if (!empty($j['rk'])) $RK[(string)$j['k']] = 1;
      if ($rz && ($j['o'] ?? '') === 'rez') $RZ[] = array((int)$j['t'], (string)$j['k']);
    }
    fclose($h);
    foreach ($RZ as $z) if (isset($RK[$z[1]])) $E[] = $z[0];
  }
  if (!$E) return array();
  $C = array();
  foreach ($E as $i => $e) foreach ($B as $ref => $z) { $f = $e - $z; if ($f >= -60 && $f <= 600) $C[] = array(abs($f), $i, (string)$ref); }
  usort($C, function ($a, $b) { return $a[0] <=> $b[0]; });
  $M = array(); $kul = array();
  foreach ($C as $c) { if (isset($kul[$c[1]]) || isset($M[$c[2]])) continue; $kul[$c[1]] = 1; $M[$c[2]] = 1; }
  return $M;
}
function ym_havuzIs($x) {
A
  ),
  array('eski' => <<<'A'
av_yonKod($r['yon']) ?></span> <span class="ref"><?= av_h($r['ref']) ?></span><?= (int)$r['ayak_toplam'] > 1 ? ' <small>(' . (int)$r['ayak'] . '/' . (int)$r['ayak_toplam'] . ')</small>' : '' ?><?= ym_partnerRozet($r) ?>
A
  , 'yeni' => <<<'A'
av_yonKod($r['yon']) ?></span> <span class="ref"><?= av_h($r['ref']) ?></span><?= (int)$r['ayak_toplam'] > 1 ? ' <small>(' . (int)$r['ayak'] . '/' . (int)$r['ayak_toplam'] . ')</small>' : '' ?><?= ym_partnerRozet($r) ?><?= ym_reklamRozet($r) ?>
A
  ),
  array('eski' => <<<'A'
<td data-v="<?= av_h($r['ref']) ?>"><span class="ref"><?= av_h($r['ref']) ?></span><?= (int)$r['ayak_toplam'] > 1 ? ' <small>(' . (int)$r['ayak'] . '/' . (int)$r['ayak_toplam'] . ')</small>' : '' ?><?= ym_partnerRozet($r) ?></td>
A
  , 'yeni' => <<<'A'
<td data-v="<?= av_h($r['ref']) ?>"><span class="ref"><?= av_h($r['ref']) ?></span><?= (int)$r['ayak_toplam'] > 1 ? ' <small>(' . (int)$r['ayak'] . '/' . (int)$r['ayak_toplam'] . ')</small>' : '' ?><?= ym_partnerRozet($r) ?><?= ym_reklamRozet($r) ?></td>
A
  ),
  array('eski' => <<<'A'
<div class="alt"><span class="ref"><?= av_h($r['ref']) ?><?= (int)$r['ayak_toplam'] > 1 ? ' (' . (int)$r['ayak'] . '/' . (int)$r['ayak_toplam'] . ')' : '' ?></span><?= ym_partnerRozet($r) ?>
A
  , 'yeni' => <<<'A'
<div class="alt"><span class="ref"><?= av_h($r['ref']) ?><?= (int)$r['ayak_toplam'] > 1 ? ' (' . (int)$r['ayak'] . '/' . (int)$r['ayak_toplam'] . ')' : '' ?></span><?= ym_partnerRozet($r) ?><?= ym_reklamRozet($r) ?>
A
  ),
  array('eski' => <<<'A'
<?= $yeniKayit ? '' : ym_partnerRozet($r, true) ?></h1>
A
  , 'yeni' => <<<'A'
<?= $yeniKayit ? '' : ym_partnerRozet($r, true) . ym_reklamRozet($r) ?></h1>
A
  ),
);
