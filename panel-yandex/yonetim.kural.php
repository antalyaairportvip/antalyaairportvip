<?php
// "Tur" WhatsApp mesajinda yorum icin iki secenek: TripAdvisor ve Yandex Haritalar (sahibin istegi 2026-12-28) – yonetim.php icin dogrulamali degisiklik (panel-partner/degistir.php ile uygulanir).
// panel-yorum yamasinin (yalniz TripAdvisor) yerine gecer, ondan SONRA uygulanir. Yalniz Tur mesajinin metni degisir; Onay, Teyit, Donus mesajlari ve kayitlar DEGISMEZ.
// Yandex: sahibin dogrulanmis profili 161594202753 (TR yandex.com.tr, RU yandex.ru, digerleri yandex.com). Rusca mesajda Yandex ustte, digerlerinde TripAdvisor.
return array(
  array('eski' => <<<'A'
    // panel-yorum 2026-12-28: TripAdvisor yorum isteği
    $TA = array('tr' => 'Lütfen bizim için TripAdvisor’da kısa bir yorum bırakın, deneyiminizi paylaşın:',
                'en' => 'Please leave us a short review on TripAdvisor and share your experience:',
                'de' => 'Bitte hinterlassen Sie uns eine kurze Bewertung auf TripAdvisor und teilen Sie Ihre Erfahrung:',
                'ru' => 'Пожалуйста, оставьте нам короткий отзыв на TripAdvisor и поделитесь впечатлениями:');
    $metin .= "\n\n⭐ " . $TA[$dil] . "\nhttps://www.tripadvisor.com" . ($dil === 'tr' ? '.tr' : '') . '/Attraction_Review-g297962-d34870934-Reviews-Antalyaairportvip-Antalya_Turkish_Mediterranean_Coast.html' . "\n";
A
  , 'yeni' => <<<'A'
    // panel-yandex 2026-12-28: yorum isteği, misafir seçer (TripAdvisor ya da Yandex)
    $YS = array('tr' => 'Lütfen bizim için kısa bir yorum bırakın. Hangisini kullanıyorsanız onu seçebilirsiniz:',
                'en' => 'Please leave us a short review. Choose whichever you prefer:',
                'de' => 'Bitte hinterlassen Sie uns eine kurze Bewertung. Wählen Sie einfach, was Ihnen lieber ist:',
                'ru' => 'Пожалуйста, оставьте нам короткий отзыв там, где вам удобнее:');
    $YB = array("TripAdvisor:\nhttps://www.tripadvisor.com" . ($dil === 'tr' ? '.tr' : '') . '/Attraction_Review-g297962-d34870934-Reviews-Antalyaairportvip-Antalya_Turkish_Mediterranean_Coast.html',
                ($dil === 'ru' ? 'Яндекс Карты' : 'Yandex') . ":\nhttps://yandex." . ($dil === 'tr' ? 'com.tr' : ($dil === 'ru' ? 'ru' : 'com')) . '/maps/org/161594202753/reviews/');
    if ($dil === 'ru') $YB = array_reverse($YB);
    $metin .= "\n\n⭐ " . $YS[$dil] . "\n\n" . implode("\n\n", $YB) . "\n";
A
  ),
  array('eski' => 'TripAdvisor satırı hep yazılır)', 'yeni' => 'TripAdvisor ve Yandex bağlantıları hep yazılır)'),
);
