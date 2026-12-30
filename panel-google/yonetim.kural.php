<?php
// "Tur" WhatsApp mesajinda yorum icin uc secenek: Google, TripAdvisor, Yandex (sahibin istegi 2026-12-30) – yonetim.php icin dogrulamali degisiklik (panel-partner/degistir.php ile uygulanir).
// panel-yandex yamasindan SONRA. Fiyat ve harita sayfasindaki "Google yorum baglantisi" kutusu dolu gelir; kutuda baska baglanti kayitliysa o gecerlidir. Kayitli ayara (aav-veri/fiyat-ayar.json) DOKUNULMAZ.
// Onay, Teyit, Donus mesajlari, fiyatlar ve kayitlar DEGISMEZ. Rusca mesajda Yandex ustte (sitedeki kutularla ayni sira).
return array(
  array('eski' => <<<'A'
    $TY = array('tr' => array('Bizi tercih ettiğiniz için teşekkür ederiz.', 'Hizmetimizden memnun kaldıysanız Google’da kısa bir yorum yazmanız bizi çok mutlu eder:'),
                'en' => array('Thank you for choosing us.', 'If you were happy with our service, we would be very grateful for a short Google review:'),
                'de' => array('Vielen Dank, dass Sie sich für uns entschieden haben.', 'Wenn Sie mit unserem Service zufrieden waren, freuen wir uns sehr über eine kurze Google-Bewertung:'),
                'ru' => array('Благодарим, что выбрали нас.', 'Если вам понравился наш сервис, будем очень благодарны за короткий отзыв в Google:'));
    $yorum = trim((string)(av_fiyatAyar()['yorum_link'] ?? ''));
    $metin .= "\n\n" . $TY[$dil][0] . ($yorum !== '' ? "\n" . $TY[$dil][1] . ' ' . $yorum : '');
    // panel-yandex 2026-12-28: yorum isteği, misafir seçer (TripAdvisor ya da Yandex)
A
  , 'yeni' => <<<'A'
    $TY = array('tr' => 'Bizi tercih ettiğiniz için teşekkür ederiz.', 'en' => 'Thank you for choosing us.',
                'de' => 'Vielen Dank, dass Sie sich für uns entschieden haben.', 'ru' => 'Благодарим, что выбрали нас.');
    $metin .= "\n\n" . $TY[$dil];
    // panel-google 2026-12-30: yorum isteği, misafir seçer (Google, TripAdvisor ya da Yandex)
A
  ),
  array('eski' => <<<'A'
    $YB = array("TripAdvisor:\nhttps://www.tripadvisor.com"
A
  , 'yeni' => <<<'A'
    $YB = array("Google:\n" . ym_googleYorum(), "TripAdvisor:\nhttps://www.tripadvisor.com"
A
  ),
  array('eski' => <<<'A'
    if ($dil === 'ru') $YB = array_reverse($YB);
A
  , 'yeni' => <<<'A'
    if ($dil === 'ru') array_unshift($YB, array_pop($YB)); // Rusçada Yandex üstte
A
  ),
  array('eski' => <<<'A'
function ym_waMetin($r, $tur) {
A
  , 'yeni' => <<<'A'
function ym_googleYorum() { return trim((string)(av_fiyatAyar()['yorum_link'] ?? '')) ?: 'https://g.page/r/CYUkcLvd3wMxEBM/review'; } // panel-google: Fiyat ve harita'daki kutu; boşsa işletmenin bağlantısı
function ym_waMetin($r, $tur) {
A
  ),
  array('eski' => '(Tur mesajına eklenir; boşsa Google satırı yazılmaz, TripAdvisor ve Yandex bağlantıları hep yazılır)', 'yeni' => '(Tur mesajında Google, TripAdvisor ve Yandex birlikte gider; kutuyu boş bırakırsanız işletmenizin bağlantısı kullanılır)'),
  array('eski' => <<<'A'
value="<?= av_h($A['yorum_link'] ?? '') ?>"
A
  , 'yeni' => <<<'A'
value="<?= av_h(ym_googleYorum()) ?>"
A
  ),
);
