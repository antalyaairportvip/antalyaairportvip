<?php
// surucu.php (2027-01-01): surucu panelindeki bekleyen is kartlarinda da sofor.php linkiyle ayni "Arac hazir" dugmesi (aav-hazir.php). Baska hicbir sey DEGISMEZ.
return array(
array('eski' => <<<'KURAL'
require __DIR__ . '/aav-ortak.php';
KURAL,
'yeni' => <<<'KURAL'
require __DIR__ . '/aav-ortak.php';
require_once __DIR__ . '/aav-hazir.php'; // "Araç hazır" düğmesi (panel-donus 2027-01-01)
KURAL),
array('eski' => <<<'KURAL'
  if ($islem === 'noshow') { // misafir gelmedi: iş kapanır, tutar muhasebede sayılmaz (sofor.php ile aynı)
KURAL,
'yeni' => <<<'KURAL'
  if ($islem === 'hazir') { // araç misafirin alınacağı yerde (sofor.php ile aynı); durum ve ödeme değişmez
    $k = isset($_POST['k']) && is_string($_POST['k']) ? $_POST['k'] : '';
    $r = av_tokenOk($k) ? av_transfer($k) : null;
    if ($r && sp_benim($r) && ahz_olur($r)) $_SESSION['flash'] = av_kaydet(ahz_isle($r, 'panel')) ? 'Araç hazır olarak işaretlendi.' : 'Kaydedilemedi, tekrar deneyin.';
    sp_git('surucu.php');
  }
  if ($islem === 'noshow') { // misafir gelmedi: iş kapanır, tutar muhasebede sayılmaz (sofor.php ile aynı)
KURAL),
array('eski' => <<<'KURAL'
    $h .= '<div class="btns">';
KURAL,
'yeni' => <<<'KURAL'
    $h .= '<div style="margin-top:10px">' . ahz_kutu($r, '<form method="post" action="surucu.php" data-onay="' . AHZ_SORU . '"><input type="hidden" name="c" value="' . av_h($csrf) . '"><input type="hidden" name="islem" value="hazir"><input type="hidden" name="k" value="' . av_h($r['token']) . '">') . '</div><div class="btns">';
KURAL),
);
