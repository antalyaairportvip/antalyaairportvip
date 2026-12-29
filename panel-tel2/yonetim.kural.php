<?php
// yonetim.php: müşteri iletişimde isteğe bağlı ikinci irtibat numarası (tel2; sahibin isteği 2026-12-29). panel-wa'dan SONRA uygulanır.
// Numara yoksa kayıt, mesajlar ve ekran çıktısı eskisi gibi (yalnız formda boş kutu). Onay / Tur / Teyit düğmeleri birinci numarayla açılmaya devam eder.
return array(
  array('eski' => <<<'SON'
    $ep = ym_in('eposta', 120); $r['eposta'] = ($ep === '' || filter_var($ep, FILTER_VALIDATE_EMAIL)) ? $ep : '';
    $sid = ym_in('surucu_id', 16);
SON
  , 'yeni' => <<<'SON'
    $t2 = ym_in('tel2', 40); unset($r['tel2']); // panel-tel2 2026-12-29: ikinci irtibat numarası (isteğe bağlı)
    if ($t2 !== '') { $r['tel2'] = $t2; if (!av_telOk($t2) || strlen(preg_replace('/\D+/', '', $t2)) < 8) $hata[] = 'İkinci irtibat numarası geçersiz. Ülke koduyla yazın (ör. +90 532 123 45 67) ya da boş bırakın.'; }
    $ep = ym_in('eposta', 120); $r['eposta'] = ($ep === '' || filter_var($ep, FILTER_VALIDATE_EMAIL)) ? $ep : '';
    $sid = ym_in('surucu_id', 16);
SON
  ),
  array('eski' => <<<'SON'
      if (($r['tel'] ?? '') !== '') $v[] = '📞 ' . $l[10] . ': ' . $r['tel'];
      if (($r['eposta'] ?? '') !== '') $v[] = '✉️ ' . $l[11] . ': ' . $r['eposta'];
      if ($arac !== '' && is_string($arac)) $v[] = '🚘 ' . $l[6] . ': ' . $arac;
SON
  , 'yeni' => <<<'SON'
      $tl = ym_tel12($r); if ($tl !== '') $v[] = '📞 ' . $l[10] . ': ' . $tl;
      if (($r['eposta'] ?? '') !== '') $v[] = '✉️ ' . $l[11] . ': ' . $r['eposta'];
      if ($arac !== '' && is_string($arac)) $v[] = '🚘 ' . $l[6] . ': ' . $arac;
SON
  ),
  array('eski' => <<<'SON'
      if (($r['tel'] ?? '') !== '') $v[] = '📞 ' . $l[10] . ': ' . $r['tel'];
      if (($r['eposta'] ?? '') !== '') $v[] = '✉️ ' . $l[11] . ': ' . $r['eposta'];
      $bo = trim(
SON
  , 'yeni' => <<<'SON'
      $tl = ym_tel12($r); if ($tl !== '') $v[] = '📞 ' . $l[10] . ': ' . $tl;
      if (($r['eposta'] ?? '') !== '') $v[] = '✉️ ' . $l[11] . ': ' . $r['eposta'];
      $bo = trim(
SON
  ),
  array('eski' => <<<'SON'
function ym_waMetin($r, $tur) {
SON
  , 'yeni' => <<<'SON'
function ym_tel12($r) { // panel-tel2: mesajdaki telefon satırı ("+49… / +90…"; ikincisi yoksa eskisi gibi)
  return implode(' / ', array_filter(array((string)($r['tel'] ?? ''), (string)($r['tel2'] ?? '')), 'strlen'));
}
function ym_waMetin($r, $tur) {
SON
  ),
  array('eski' => <<<'SON'
target="_blank" rel="noopener noreferrer">WhatsApp</a> (yalnızca sizde görünür)<?php endif; ?></div>
SON
  , 'yeni' => <<<'SON'
target="_blank" rel="noopener noreferrer">WhatsApp</a> (yalnızca sizde görünür)<?php endif; ?><?php if (($r['tel2'] ?? '') !== ''): ?><br>Müşterinin 2. numarası: <a href="tel:<?= av_h(preg_replace('/[^\d+]/', '', $r['tel2'])) ?>"><?= av_h($r['tel2']) ?></a> · <a href="https://wa.me/<?= av_h(av_telWa($r['tel2'])) ?>" target="_blank" rel="noopener noreferrer">WhatsApp</a> (yalnızca sizde görünür)<?php endif; ?></div>
SON
  ),
  array('eski' => <<<'SON'
    <div class="iki"><?= ym_sel('dil', 'Misafir dili (WhatsApp mesajları bu dilde gider)',
SON
  , 'yeni' => <<<'SON'
    <div class="iki"><?= ym_fld('tel2', 'İkinci irtibat numarası (isteğe bağlı)', $r['tel2'] ?? '', 'tel', 'maxlength="40" autocomplete="off" placeholder="+90 532 123 45 67"') ?><?= ym_sel('dil', 'Misafir dili (WhatsApp mesajları bu dilde gider)',
SON
  ),
);
