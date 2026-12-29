<?php
// rezervasyon.php: isteğe bağlı ikinci irtibat numarası (tel2; sahibin isteği 2026-12-29: misafir Almanya numarasını veriyor ama Türkiye'de Türk numarasını kullanıyor).
// Boşsa belge, e-posta, kayıt AYNEN eskisi gibi. Geçersiz ya da birinciyle aynıysa yok sayılır (rezervasyon isteğe bağlı bir alan yüzünden reddedilmez; form zaten uyarır).
return array(
  array('eski' => <<<'SON'
  'tel'     => temiz($d['tel'] ?? '', 20),
SON
  , 'yeni' => <<<'SON'
  'tel'     => temiz($d['tel'] ?? '', 20),
  'tel2'    => (preg_match('/^\+\d{8,15}$/D', temiz($d['tel2'] ?? '', 20)) && temiz($d['tel2'], 20) !== temiz($d['tel'] ?? '', 20)) ? temiz($d['tel2'], 20) : '', // panel-tel2: isteğe bağlı ikinci numara
SON
  ),
  array('eski' => <<<'SON'
// sürücü voucher / yönetim paneli için transfer kaydı (veri klasörü web kökünün dışındadır; hata olsa bile e-posta akışı etkilenmez)
SON
  , 'yeni' => <<<'SON'
// panel-tel2: ikinci numara transfer kaydına ayrı alan (tel2) olarak yazılır; gidiş-dönüşte iki kayda da. Doner: yazılan kayıt sayısı
function tel2Kaydet($B) {
  $rk = function ($t) { return preg_replace('/\D+/', '', (string)$t); };
  $yaz = function ($tok) use ($B, $rk) {
    if (!av_tokenOk($tok)) return 0;
    $y = av_trYol($tok); $fh = @fopen($y . '.lock', 'c'); if ($fh) @flock($fh, LOCK_EX);
    $x = av_transfer($tok); $ok = 0;
    if ($x && $rk($x['tel'] ?? '') === $rk($B['tel'])) { $x['tel2'] = $B['tel2']; $ok = av_kaydet($x) ? 1 : 0; }
    if ($fh) { @flock($fh, LOCK_UN); @fclose($fh); }
    return $ok;
  };
  $n = 0; $idx = av_alt('idx');
  for ($i = 1; $i <= ($B['gd'] ? 2 : 1); $i++) $n += $idx !== '' ? $yaz(trim((string)@file_get_contents($idx . '/' . $B['ref'] . '-' . $i))) : 0;
  if (!$n) foreach (av_tumu() as $x) // dizinden bulunamazsa: son iki dakikada açılan, aynı misafir ve telefonlu kayıt
    if (is_array($x) && $rk($x['tel'] ?? '') === $rk($B['tel']) && ($x['misafir'] ?? '') === $B['name'] && abs(time() - (int)strtotime((string)($x['olusturma'] ?? ''))) < 120) $n += $yaz((string)($x['token'] ?? ''));
  return $n;
}
// sürücü voucher / yönetim paneli için transfer kaydı (veri klasörü web kökünün dışındadır; hata olsa bile e-posta akışı etkilenmez)
SON
  ),
  array('eski' => <<<'SON'
    $panelVar = (av_kok() !== '');
SON
  , 'yeni' => <<<'SON'
    $panelVar = (av_kok() !== '');
    if ($B['tel2'] !== '' && $panelVar) { try { if (!tel2Kaydet($B)) error_log('rezervasyon ' . $B['ref'] . ': ikinci numara kayda yazilamadi (e-postada var)'); } catch (Throwable $e) { error_log('rezervasyon tel2: ' . $e->getMessage()); } }
SON
  ),
  array('eski' => <<<'SON'
  $cli[] = array($t['phone'], $B['tel']);
SON
  , 'yeni' => <<<'SON'
  $cli[] = array($t['phone'], $B['tel'] . (($B['tel2'] ?? '') !== '' ? "\n" . $B['tel2'] : ''));
SON
  ),
);
