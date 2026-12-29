<?php
// surucu.php (sahibin istegi 2026-12-29: "bütün işlerde ... aynı düzenleme"): surucu panelindeki is kartlari sofor.php linkiyle ayni duzende. Once "Misafir alındı" + "No-show";
// "Misafir alındı"dan sonra eski duzen. No-show: is kapanir, panelde zaten var olan "No show" odeme durumu yazilir (ayrinti sofor.kural.php). Biten no-show is "Tamamlandı" yerine "No-show" gorunur.
return array(
array('eski' => <<<'KURAL'
        $r['durum'] = 'alindi'; $r['alindi_zaman'] = date('c');
KURAL,
'yeni' => <<<'KURAL'
        $r['durum'] = 'alindi'; $r['alindi_zaman'] = date('c'); if (($r['odeme_durum'] ?? '') === 'noshow') { $r['odeme_durum'] = 'bekliyor'; unset($r['noshow_zaman'], $r['partner']['noshow']); } // yönetim işi yeniden açtıysa eski no-show silinir
KURAL),
array('eski' => <<<'KURAL'
    $gr = array(); foreach ($tamam as $x) $gr[av_surucuAnahtar($x)][] = $x; ksort($gr);
KURAL,
'yeni' => <<<'KURAL'
    $gr = array(); foreach ($tamam as $x) $gr[av_surucuAnahtar($x)][] = $x; ksort($gr);
    $nsz = function ($l) { return array_values(array_filter($l, function ($x) { return ($x['odeme_durum'] ?? '') !== 'noshow'; })); }; // no-show: tahsil edilen yok
KURAL),
array('eski' => <<<'KURAL'
av_toplamlar($ls, 'tahsil', 'tahsil_pb', true)
KURAL,
'yeni' => <<<'KURAL'
av_toplamlar($nsz($ls), 'tahsil', 'tahsil_pb', true)
KURAL),
array('eski' => <<<'KURAL'
av_toplamlar($tamam, 'tahsil', 'tahsil_pb', true)
KURAL,
'yeni' => <<<'KURAL'
av_toplamlar($nsz($tamam), 'tahsil', 'tahsil_pb', true)
KURAL),
array('eski' => <<<'KURAL'
  if ($islem === 'odeme_alindi' || $islem === 'odeme_yok') {
KURAL,
'yeni' => <<<'KURAL'
  if ($islem === 'noshow') { // misafir gelmedi: iş kapanır, tutar muhasebede sayılmaz (sofor.php ile aynı)
    $k = isset($_POST['k']) && is_string($_POST['k']) ? $_POST['k'] : '';
    $r = av_tokenOk($k) ? av_transfer($k) : null; $ok = false;
    if ($r && sp_benim($r) && !in_array($r['durum'] ?? '', array('alindi', 'tamam', 'iptal'), true)) {
      $r['durum'] = 'tamam'; $r['odeme_durum'] = 'noshow'; $r['noshow_zaman'] = date('c'); $r['surucu_odeme'] = '';
      if (!empty($r['partner']['acenta'])) $r['partner']['noshow'] = true;
      $r['guncelleme'] = date('c'); $ok = av_kaydet($r);
      $_SESSION['flash'] = $ok ? 'No-show (misafir gelmedi) olarak işaretlendi; iş “Tamamlanan işler” ekranına aktarıldı.' : 'Kaydedilemedi, tekrar deneyin.';
    }
    sp_git('surucu.php' . ($ok ? '?a=tamam' : ''));
  }
  if ($islem === 'odeme_alindi' || $islem === 'odeme_yok') {
KURAL),
array('eski' => <<<'KURAL'
  if ($bitti) $odmH = '<div class="bitti"' . ($so === 'alindi'
KURAL,
'yeni' => <<<'KURAL'
  $ns = $bitti && ($r['odeme_durum'] ?? '') === 'noshow';
  if ($ns || (!$bitti && $durum !== 'alindi')) $odmH = ''; elseif ($bitti) $odmH = '<div class="bitti"' . ($so === 'alindi'
KURAL),
array('eski' => <<<'KURAL'
    $h .= '<div class="bitti">✔ Tamamlandı: ' . av_h(!empty($r['tamam_zaman']) ? date('d.m.Y H:i', strtotime($r['tamam_zaman'])) : '') . '</div>';
KURAL,
'yeni' => <<<'KURAL'
    if ($ns) $h .= '<div class="bitti" style="color:#c0392b">✖ No-show (misafir gelmedi)' . (!empty($r['noshow_zaman']) ? ': ' . av_h(date('d.m.Y H:i', strtotime($r['noshow_zaman']))) : '') . '</div>';
    else $h .= '<div class="bitti">✔ Tamamlandı: ' . av_h(!empty($r['tamam_zaman']) ? date('d.m.Y H:i', strtotime($r['tamam_zaman'])) : '') . '</div>';
KURAL),
array('eski' => <<<'KURAL'
    $h .= '<form method="post" action="surucu.php" data-onay="Misafir bırakıldı ve iş tamamlandı olarak işaretlensin mi?">
KURAL,
'yeni' => <<<'KURAL'
    if ($durum !== 'alindi') $h .= '<form method="post" action="surucu.php" data-onay="Misafir gelmedi (no-show) olarak işaretlensin mi? Transfer kapanır, geri alınamaz."><input type="hidden" name="c" value="' . av_h($csrf) . '"><input type="hidden" name="islem" value="noshow"><input type="hidden" name="k" value="' . av_h($r['token']) . '"><button class="b1" style="background:#c0141c" type="submit">No-show</button></form>';
    else $h .= '<form method="post" action="surucu.php" data-onay="Misafir bırakıldı ve iş tamamlandı olarak işaretlensin mi?">
KURAL),
array('eski' => <<<'KURAL'
    if ($so === '') $h .= '<div class="uyr">
KURAL,
'yeni' => <<<'KURAL'
    if ($durum === 'alindi' && $so === '') $h .= '<div class="uyr">
KURAL),
);
