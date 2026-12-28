<?php
// "Tur" WhatsApp mesajinin altina TripAdvisor yorum istegi (sahibin istegi 2026-12-28) – yonetim.php icin dogrulamali degisiklik (panel-partner/degistir.php ile uygulanir).
// Yalniz Tur mesajinin metni uzar; Onay, Teyit, Donus mesajlari ve kayitlar DEGISMEZ. Adres alt bilgideki profil adresiyle ayni (TR .com.tr, digerleri .com).
return array(
  array('eski' => <<<'A'
    $metin .= "\n\n" . $TY[$dil][0] . ($yorum !== '' ? "\n" . $TY[$dil][1] . ' ' . $yorum : '');
A
  , 'yeni' => <<<'A'
    $metin .= "\n\n" . $TY[$dil][0] . ($yorum !== '' ? "\n" . $TY[$dil][1] . ' ' . $yorum : '');
    // panel-yorum 2026-12-28: TripAdvisor yorum isteği
    $TA = array('tr' => 'Lütfen bizim için TripAdvisor’da kısa bir yorum bırakın, deneyiminizi paylaşın:',
                'en' => 'Please leave us a short review on TripAdvisor and share your experience:',
                'de' => 'Bitte hinterlassen Sie uns eine kurze Bewertung auf TripAdvisor und teilen Sie Ihre Erfahrung:',
                'ru' => 'Пожалуйста, оставьте нам короткий отзыв на TripAdvisor и поделитесь впечатлениями:');
    $metin .= "\n\n⭐ " . $TA[$dil] . "\nhttps://www.tripadvisor.com" . ($dil === 'tr' ? '.tr' : '') . '/Attraction_Review-g297962-d34870934-Reviews-Antalyaairportvip-Antalya_Turkish_Mediterranean_Coast.html' . "\n";
A
  ),
  array('eski' => '(Tur mesajının sonuna eklenir; boşsa yalnızca teşekkür yazılır)', 'yeni' => '(Tur mesajına eklenir; boşsa Google satırı yazılmaz, TripAdvisor satırı hep yazılır)'),
);
