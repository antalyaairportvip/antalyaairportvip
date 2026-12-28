<?php
// Rezervasyon belgesi (voucher PDF + e-posta) icin ek diller: pl, nl, uk, ar, fr, cs (sahibin istegi 2026-12-26), ro, lt, sv, hu, it (2026-12-28). Uygulama "bdil" alaniyla bildirir.
// rezervasyon.php bu dosyayi include eder ve donen metinleri $TX'e ekler. Dosya yoksa ya da bozuksa misafir eskisi gibi Ingilizce belge alir.
// Arapca: harf birlestirme + sagdan sola dizim AavPdfAr sinifinda; yazi tipi assets/pdf/dejavu-ar-*.  Ayar, sifre, musteri verisi ICERMEZ.
if (!class_exists('AavPdf', false)) { http_response_code(404); exit; }

// Arapca harf bicimleri: harf => (yalin, son, bas, orta); yalniz iki bicim varsa harf sonrakine baglanmaz
function vd_bicim() { static $T = null; if ($T === null) $T = array(/*BICIM*/ 0x621 => array(0xFE80), 0x622 => array(0xFE81, 0xFE82), 0x623 => array(0xFE83, 0xFE84), 0x624 => array(0xFE85, 0xFE86), 0x625 => array(0xFE87, 0xFE88), 0x626 => array(0xFE89, 0xFE8A, 0xFE8B, 0xFE8C), 0x627 => array(0xFE8D, 0xFE8E), 0x628 => array(0xFE8F, 0xFE90, 0xFE91, 0xFE92), 0x629 => array(0xFE93, 0xFE94), 0x62A => array(0xFE95, 0xFE96, 0xFE97, 0xFE98), 0x62B => array(0xFE99, 0xFE9A, 0xFE9B, 0xFE9C), 0x62C => array(0xFE9D, 0xFE9E, 0xFE9F, 0xFEA0), 0x62D => array(0xFEA1, 0xFEA2, 0xFEA3, 0xFEA4), 0x62E => array(0xFEA5, 0xFEA6, 0xFEA7, 0xFEA8), 0x62F => array(0xFEA9, 0xFEAA), 0x630 => array(0xFEAB, 0xFEAC), 0x631 => array(0xFEAD, 0xFEAE), 0x632 => array(0xFEAF, 0xFEB0), 0x633 => array(0xFEB1, 0xFEB2, 0xFEB3, 0xFEB4), 0x634 => array(0xFEB5, 0xFEB6, 0xFEB7, 0xFEB8), 0x635 => array(0xFEB9, 0xFEBA, 0xFEBB, 0xFEBC), 0x636 => array(0xFEBD, 0xFEBE, 0xFEBF, 0xFEC0), 0x637 => array(0xFEC1, 0xFEC2, 0xFEC3, 0xFEC4), 0x638 => array(0xFEC5, 0xFEC6, 0xFEC7, 0xFEC8), 0x639 => array(0xFEC9, 0xFECA, 0xFECB, 0xFECC), 0x63A => array(0xFECD, 0xFECE, 0xFECF, 0xFED0), 0x641 => array(0xFED1, 0xFED2, 0xFED3, 0xFED4), 0x642 => array(0xFED5, 0xFED6, 0xFED7, 0xFED8), 0x643 => array(0xFED9, 0xFEDA, 0xFEDB, 0xFEDC), 0x644 => array(0xFEDD, 0xFEDE, 0xFEDF, 0xFEE0), 0x645 => array(0xFEE1, 0xFEE2, 0xFEE3, 0xFEE4), 0x646 => array(0xFEE5, 0xFEE6, 0xFEE7, 0xFEE8), 0x647 => array(0xFEE9, 0xFEEA, 0xFEEB, 0xFEEC), 0x648 => array(0xFEED, 0xFEEE), 0x649 => array(0xFEEF, 0xFEF0, 0xFBE8, 0xFBE9), 0x64A => array(0xFEF1, 0xFEF2, 0xFEF3, 0xFEF4), 0x67E => array(0xFB56, 0xFB57, 0xFB58, 0xFB59), 0x686 => array(0xFB7A, 0xFB7B, 0xFB7C, 0xFB7D), 0x698 => array(0xFB8A, 0xFB8B), 0x6A9 => array(0xFB8E, 0xFB8F, 0xFB90, 0xFB91), 0x6AF => array(0xFB92, 0xFB93, 0xFB94, 0xFB95), 0x6CC => array(0xFBFC, 0xFBFD, 0xFBFE, 0xFBFF)); return $T; }
function vd_arapca($s) { return (bool)preg_match('/[\x{0600}-\x{06FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFC}]/u', (string)$s); }

// Belge satirlari (etiket, deger, kalin): Arapca belgede Latin harfli degerler, tutarlar ve km kendi icinde soldan saga kalir
function vd_satirlar($rows) {
  $L = "\u{2066}"; $P = "\u{2069}";
  foreach ($rows as $i => $r) {
    $o = array();
    foreach (explode("\n", str_replace(' → ', ' ← ', (string)$r[1])) as $s) {
      if ($s === '' || $s === '✓') { $o[] = $s; continue; }
      if (preg_match('/^(\d+\. )(.+?)( \([^()]*\))?$/u', $s, $m) && (!isset($m[3]) || vd_arapca($m[3]))) { $o[] = $m[1] . "\u{2068}" . $m[2] . $P . ($m[3] ?? ''); continue; }
      if (!vd_arapca($s)) { $o[] = $L . $s . $P; continue; }
      $o[] = preg_replace('/\d\d\.\d\d\.\d{4} \d\d:\d\d|≈ \d[\d.,]*(?: km)?|\d[\d.,]* (?:€|\$|£|TL|₺)/u', $L . '$0' . $P, $s);
    }
    $rows[$i][1] = implode("\n", $o);
  }
  return $rows;
}
function vd_bolumler($out) { foreach ($out as $i => $b) $out[$i][1] = vd_satirlar($b[1]); return $out; }
// E-posta govdesi: sagdan sola
function vd_html($x) {
  return str_replace(
    array('<html lang="ar">', '<body style="', 'cellspacing="0" style="width:100%;max-width:640px;', 'padding:5px 12px 5px 0', '<td valign="top" align="right"', 'letter-spacing:.6px;', '<div>Tel / WhatsApp: '),
    array('<html lang="ar" dir="rtl">', '<body dir="rtl" style="direction:rtl;', 'cellspacing="0" dir="rtl" style="direction:rtl;text-align:right;width:100%;max-width:640px;', 'padding:5px 0 5px 12px', '<td valign="top" align="left"', '', '<div dir="ltr" style="text-align:right">Tel / WhatsApp: '), $x);
}

// Arapca harf birlestirme + iki yonlu dizim. $rtl: sayfa aynalanir (Arapca belge); degilse yalniz Arapca yazilmis adlar duzgun basilir (firma kopyasi)
class AavPdfAr extends AavPdf {
  var $rtl = false;
  var $bel = array();
  function width($k, $text, $size, $sp = 0) { return parent::width($k, $this->gor($text), $size, vd_arapca($text) ? 0 : $sp); }
  function text($x, $y, $k, $size, $text, $rgb, $sp = 0) {
    if (vd_arapca($text)) $sp = 0;
    if ($this->rtl) $x = $this->W - $x - $this->width($k, $text, $size, $sp);
    parent::text($x, $y, $k, $size, $this->gor($text), $rgb, $sp);
  }
  function rect($x, $y, $w, $h, $rgb) { parent::rect($this->rtl ? $this->W - $x - $w : $x, $y, $w, $h, $rgb); }
  function image($x, $y, $w, $h) { parent::image($this->rtl ? $this->W - $x - $w : $x, $y, $w, $h); }
  function gor($s) { // mantik sirasi -> gorunen sira
    $s = (string)$s;
    if (!isset($this->bel[$s])) {
      $r = $this->dizi($this->birlestir(u8cp($s)), $this->rtl && preg_match('/^\d+\. /', $s));
      $o = ''; foreach ($r as $c) $o .= $c < 0x80 ? chr($c) : ($c < 0x800 ? chr(0xC0 | $c >> 6) . chr(0x80 | $c & 63) : chr(0xE0 | $c >> 12) . chr(0x80 | $c >> 6 & 63) . chr(0x80 | $c & 63));
      $this->bel[$s] = $o;
    }
    return $this->bel[$s];
  }
  function birlestir($c) {
    $T = vd_bicim(); $a = array();
    foreach ($c as $x) if (!($x >= 0x64B && $x <= 0x65F) && $x !== 0x670) $a[] = $x; // harekeler basilmaz
    $LA = array(0x622 => 0xFEF5, 0x623 => 0xFEF7, 0x625 => 0xFEF9, 0x627 => 0xFEFB); $o = array(); $n = count($a); $bag = false;
    for ($i = 0; $i < $n; $i++) {
      $x = $a[$i];
      if ($x === 0x640) { $o[] = $x; $bag = true; continue; }
      if (!isset($T[$x])) { $o[] = $x; $bag = false; continue; }
      if ($x === 0x644 && $i + 1 < $n && isset($LA[$a[$i + 1]])) { $o[] = $LA[$a[$i + 1]] + ($bag ? 1 : 0); $bag = false; $i++; continue; }
      $f = $T[$x]; $son = $i + 1 < $n ? $a[$i + 1] : 0;
      $ileri = count($f) === 4 && ($son === 0x640 || (isset($T[$son]) && count($T[$son]) > 1)); $geri = $bag && count($f) > 1;
      $o[] = $geri ? ($ileri ? $f[3] : $f[1]) : ($ileri ? $f[2] : $f[0]);
      $bag = $ileri;
    }
    return $o;
  }
  static function ar($c) { return ($c >= 0x600 && $c <= 0x6FF && !($c >= 0x660 && $c <= 0x669) && $c !== 0x60C) || ($c >= 0xFB50 && $c <= 0xFDFF) || ($c >= 0xFE70 && $c <= 0xFEFC); }
  function dizi($c, $zorla = false) { // Unicode iki yonlu yazimin bu belgeye yeten kismi (rakam, para, ayrac, yalitim isaretleri)
    $var = $zorla; foreach ($c as $x) if (self::ar($x)) { $var = true; break; }
    if (!$var) { $o = array(); foreach ($c as $x) if ($x < 0x2066 || $x > 0x2069) $o[] = $x; return $o; }
    $tab = $this->rtl; $B = $tab ? 'R' : 'L'; $U = array(); $t = array(); $n = count($c);
    for ($i = 0; $i < $n; $i++) {
      $x = $c[$i];
      if ($x >= 0x2066 && $x <= 0x2068) {
        $d = 1; for ($j = $i + 1; $j < $n; $j++) { if ($c[$j] >= 0x2066 && $c[$j] <= 0x2068) $d++; elseif ($c[$j] === 0x2069 && --$d === 0) break; }
        if ($j < $n) { $ic = array_slice($c, $i + 1, $j - $i - 1); $r = false; foreach ($ic as $z) if (self::ar($z)) $r = true; $U[] = $this->dizi($ic); $t[] = $r ? 'R' : 'L'; $i = $j; }
        continue;
      }
      if ($x === 0x2069) continue;
      $U[] = array($x);
      if (self::ar($x)) $t[] = 'R';
      elseif (($x >= 48 && $x <= 57) || ($x >= 0x660 && $x <= 0x669)) $t[] = 'N';
      elseif ($x === 46 || $x === 44 || $x === 58 || $x === 47) $t[] = 'C';
      elseif ($x === 43 || $x === 45) $t[] = 'S';
      elseif ($x === 36 || $x === 37 || $x === 0xA3 || $x === 0x20AC) $t[] = 'T';
      elseif (($x >= 65 && $x <= 90) || ($x >= 97 && $x <= 122) || ($x >= 0xC0 && $x < 0x2000 && $x !== 0xD7 && $x !== 0xF7 && $x !== 0x60C)) $t[] = 'L';
      else $t[] = 'O';
    }
    $n = count($t); $son = $B;
    for ($i = 0; $i < $n; $i++) { if ($t[$i] === 'R' || $t[$i] === 'L') $son = $t[$i]; elseif ($t[$i] === 'N') $t[$i] = $son === 'R' && ($i > 0 && in_array('R', array_slice($t, 0, $i), true)) ? 'A' : 'N'; }
    for ($i = 1; $i < $n - 1; $i++) if (($t[$i] === 'C' && $t[$i - 1] === $t[$i + 1] && ($t[$i - 1] === 'N' || $t[$i - 1] === 'A')) || ($t[$i] === 'S' && $t[$i - 1] === 'N' && $t[$i + 1] === 'N')) $t[$i] = $t[$i - 1];
    for ($i = 0; $i < $n; $i++) if ($t[$i] === 'T' && (($i > 0 && $t[$i - 1] === 'N') || ($i + 1 < $n && $t[$i + 1] === 'N'))) $t[$i] = 'N';
    $son = $B;
    for ($i = 0; $i < $n; $i++) { if ($t[$i] === 'R' || $t[$i] === 'L') $son = $t[$i]; elseif ($t[$i] === 'N') { if ($son === 'L') $t[$i] = 'L'; } elseif ($t[$i] !== 'A') $t[$i] = 'O'; }
    for ($i = 0; $i < $n; $i++) if ($t[$i] === 'O') {
      for ($j = $i; $j < $n && $t[$j] === 'O'; $j++);
      $a = $i ? ($t[$i - 1] === 'L' ? 'L' : 'R') : $B; $b = $j < $n ? ($t[$j] === 'L' ? 'L' : 'R') : $B;
      for (; $i < $j; $i++) $t[$i] = $a === $b ? $a : $B;
      $i--;
    }
    $lv = array(); foreach ($t as $x) $lv[] = $x === 'R' ? 1 : ($x === 'L' && !$tab ? 0 : 2);
    $ay = array(40 => 41, 41 => 40, 91 => 93, 93 => 91, 0xAB => 0xBB, 0xBB => 0xAB, 60 => 62, 62 => 60);
    foreach ($lv as $i => $l) if ($l === 1 && count($U[$i]) === 1 && isset($ay[$U[$i][0]])) $U[$i] = array($ay[$U[$i][0]]);
    foreach (array(2, 1) as $s) for ($i = 0; $i < $n; $i++) if ($lv[$i] >= $s) {
      for ($j = $i; $j < $n && $lv[$j] >= $s; $j++);
      array_splice($U, $i, $j - $i, array_reverse(array_slice($U, $i, $j - $i))); array_splice($lv, $i, $j - $i, array_reverse(array_slice($lv, $i, $j - $i))); $i = $j - 1;
    }
    $o = array(); foreach ($U as $u) foreach ($u as $x) $o[] = $x;
    return $o;
  }
}

return array(
 'pl' => array('title' => 'VOUCHER REZERWACJI', 'ref' => 'Nr rezerwacji', 'gen' => 'INFORMACJE OGÓLNE', 'status' => 'Status',
   'statusv' => 'Zgłoszenie przyjęte – nasz zespół potwierdzi przez WhatsApp', 'service' => 'Rodzaj usługi', 'servicev' => 'Transfer lotniskowy (prywatny pojazd)',
   'ttype' => 'Rodzaj transferu', 'ow' => 'W jedną stronę', 'rt' => 'W obie strony', 'dt' => 'Data i godzina transferu', 'rdt' => 'Data powrotu i godzina odlotu',
   'total' => 'RAZEM', 'dist' => 'Odległość', 'dur' => 'Szacowany czas', 'min' => 'min', 'pax' => 'Liczba pasażerów',
   'route' => 'TRASA', 'from' => 'Miejsce odbioru', 'to' => 'Miejsce docelowe', 'retr' => 'Trasa powrotna', 'veh' => 'POJAZD', 'vname' => 'Pojazd', 'quote' => 'Cena na zapytanie', 'midi' => 'Midibus',
   'vtype' => 'Typ pojazdu', 'vtypev' => 'Pojazd prywatny – niewspółdzielony', 'ext' => 'DODATKI', 'meet' => 'Bezpłatne powitanie na lotnisku',
   'baby' => 'Fotelik dziecięcy', 'beer' => 'Piwo', 'redbull' => 'Red Bull', 'flower' => 'Bukiet kwiatów', 'champ' => 'Szampan', 'free' => 'bezpłatnie', 'extot' => 'Suma dodatków', 'rdt2' => 'Data powrotu i godzina lądowania', 'rpk' => 'Godzina odbioru', 'cli' => 'DANE KLIENTA', 'name' => 'Imię i nazwisko', 'pass' => 'Pasażerowie',
   'mail' => 'E-mail', 'phone' => 'Telefon', 'flight' => 'Numer lotu', 'contact' => 'KONTAKT', 'subj' => 'Twój voucher rezerwacji', 'pg' => 'Strona', 'iss' => 'Wystawiono', 'pdfnote' => 'Voucher rezerwacji znajduje się w załączniku do tego e-maila jako plik PDF. Możesz go wydrukować i mieć przy sobie w dniu transferu.', 'pu' => 'osoba kontaktowa',
   'ap' => 'Lotnisko Antalya (AYT)', 'pers' => 'os.',
   'leg0' => 'TRANSFER', 'leg1' => 'TRANSFER 1 – DOJAZD', 'leg2' => 'TRANSFER 2 – POWRÓT', 'dt_a' => 'Data i godzina lądowania', 'dt_p' => 'Data i godzina odbioru', 'rdt_p' => 'Powrót: data i godzina odbioru', 'km' => 'Odległość / czas', 'kmmap' => 'Odległość widoczna na mapie', 'tah' => 'szacunkowo', 'tprice' => 'Cena transferu', 'ltot' => 'Kwota za ten transfer', 'pay' => 'Płatność', 'payv' => 'Tę kwotę płaci się kierowcy w pojeździe podczas transferu.', 'pays' => 'PŁATNOŚĆ I WARUNKI', 'two' => '(Dwie osobne płatności: {a} za dojazd, {b} za powrót)', 'incl' => 'Cena obejmuje wszystko, nie ma dodatkowych opłat.', 'cond' => 'Warunki', 'rules' => "Za każdy transfer płaci się kierowcy w pojeździe.\nOczekiwanie w razie opóźnienia lotu jest bezpłatne.\nAnulowanie jest bezpłatne.\nO zmianie lub anulowaniu prosimy jak najszybciej poinformować przez WhatsApp.", 'adr' => 'Szczegóły adresu', 'servicev2' => 'Transfer prywatny (prywatny pojazd)',
   'note' => 'Ten dokument jest podsumowaniem zgłoszenia rezerwacji. Nasz zespół potwierdzi rezerwację przez WhatsApp. W razie zmian lub pytań prosimy o kontakt; dane znajdują się poniżej.',
   'pbl' => 'Waluta płatności', 'pbk' => 'kurs', 'fdt' => 'Godzina odlotu'),
 'nl' => array('title' => 'BOEKINGSBON (VOUCHER)', 'ref' => 'Boekingsnummer', 'gen' => 'ALGEMEEN', 'status' => 'Status',
   'statusv' => 'Aanvraag ontvangen – ons team bevestigt via WhatsApp', 'service' => 'Soort dienst', 'servicev' => 'Luchthaventransfer (privévoertuig)',
   'ttype' => 'Soort transfer', 'ow' => 'Enkele reis', 'rt' => 'Heen en terug', 'dt' => 'Datum en tijd van de transfer', 'rdt' => 'Datum terugreis en vertrektijd vlucht',
   'total' => 'TOTAAL', 'dist' => 'Afstand', 'dur' => 'Geschatte duur', 'min' => 'min', 'pax' => 'Aantal passagiers',
   'route' => 'ROUTE', 'from' => 'Ophaalpunt', 'to' => 'Bestemming', 'retr' => 'Route terugreis', 'veh' => 'VOERTUIG', 'vname' => 'Voertuig', 'quote' => 'Prijs op aanvraag', 'midi' => 'Midibus',
   'vtype' => 'Type voertuig', 'vtypev' => 'Privévoertuig – niet gedeeld', 'ext' => 'EXTRA’S', 'meet' => 'Gratis ontvangst op de luchthaven',
   'baby' => 'Kinderzitje', 'beer' => 'Bier', 'redbull' => 'Red Bull', 'flower' => 'Boeket bloemen', 'champ' => 'Champagne', 'free' => 'gratis', 'extot' => 'Totaal extra’s', 'rdt2' => 'Datum terugreis en landingstijd', 'rpk' => 'Ophaaltijd', 'cli' => 'KLANTGEGEVENS', 'name' => 'Voor- en achternaam', 'pass' => 'Passagiers',
   'mail' => 'E-mailadres', 'phone' => 'Telefoonnummer', 'flight' => 'Vluchtnummer', 'contact' => 'CONTACT', 'subj' => 'Uw boekingsbon', 'pg' => 'Pagina', 'iss' => 'Opgesteld', 'pdfnote' => 'Uw boekingsbon (voucher) is als PDF bij deze e-mail gevoegd. U kunt hem afdrukken en op de dag van de transfer bij u houden.', 'pu' => 'contactpersoon',
   'ap' => 'Luchthaven Antalya (AYT)', 'pers' => 'pers.',
   'leg0' => 'TRANSFER', 'leg1' => 'TRANSFER 1 – HEENREIS', 'leg2' => 'TRANSFER 2 – TERUGREIS', 'dt_a' => 'Datum en landingstijd', 'dt_p' => 'Datum en ophaaltijd', 'rdt_p' => 'Terugreis: datum en ophaaltijd', 'km' => 'Afstand / duur', 'kmmap' => 'Afstand zichtbaar op de kaart', 'tah' => 'geschat', 'tprice' => 'Prijs transfer', 'ltot' => 'Bedrag voor deze transfer', 'pay' => 'Betaling', 'payv' => 'Dit bedrag betaalt u tijdens de transfer in het voertuig aan de chauffeur.', 'pays' => 'BETALING EN VOORWAARDEN', 'two' => '(Twee aparte betalingen: {a} op de heenreis, {b} op de terugreis)', 'incl' => 'Alles is bij de prijs inbegrepen; er zijn geen extra kosten.', 'cond' => 'Voorwaarden', 'rules' => "Elke transfer wordt in het voertuig aan de chauffeur betaald.\nWachten bij vluchtvertraging is gratis.\nAnnuleren is gratis.\nGeef een wijziging of annulering zo snel mogelijk via WhatsApp door.", 'adr' => 'Adresgegevens', 'servicev2' => 'Privétransfer (privévoertuig)',
   'note' => 'Dit document is een samenvatting van uw boekingsaanvraag. Ons team bevestigt uw boeking via WhatsApp. Voor wijzigingen of vragen kunt u contact met ons opnemen via onderstaande gegevens.',
   'pbl' => 'Betaalvaluta', 'pbk' => 'koers', 'fdt' => 'Vertrektijd vlucht'),
 'ro' => array('title' => 'VOUCHER DE REZERVARE', 'ref' => 'Numărul rezervării', 'gen' => 'GENERAL', 'status' => 'Stare',
   'statusv' => 'Cerere primită – echipa noastră confirmă pe WhatsApp', 'service' => 'Tipul serviciului', 'servicev' => 'Transfer de aeroport (mașină privată)',
   'ttype' => 'Tipul transferului', 'ow' => 'Un singur sens', 'rt' => 'Dus-întors', 'dt' => 'Data și ora transferului', 'rdt' => 'Data întoarcerii și ora decolării',
   'total' => 'TOTAL', 'dist' => 'Distanță', 'dur' => 'Durata estimată', 'min' => 'min', 'pax' => 'Numărul de pasageri',
   'route' => 'RUTĂ', 'from' => 'Locul preluării', 'to' => 'Destinație', 'retr' => 'Ruta de întoarcere', 'veh' => 'VEHICUL', 'vname' => 'Vehicul', 'quote' => 'Preț la cerere', 'midi' => 'Midibus',
   'vtype' => 'Tipul vehiculului', 'vtypev' => 'Mașină privată – fără alți pasageri', 'ext' => 'EXTRA', 'meet' => 'Întâmpinare gratuită la aeroport',
   'baby' => 'Scaun pentru copil', 'beer' => 'Bere', 'redbull' => 'Red Bull', 'flower' => 'Buchet de flori', 'champ' => 'Șampanie', 'free' => 'gratuit', 'extot' => 'Total extra', 'rdt2' => 'Data întoarcerii și ora aterizării', 'rpk' => 'Ora preluării', 'cli' => 'DATELE CLIENTULUI', 'name' => 'Nume și prenume', 'pass' => 'Pasageri',
   'mail' => 'E-mail', 'phone' => 'Telefon', 'flight' => 'Numărul zborului', 'contact' => 'CONTACT', 'subj' => 'Voucherul dumneavoastră de rezervare', 'pg' => 'Pagina', 'iss' => 'Emis la', 'pdfnote' => 'Voucherul de rezervare este atașat acestui e-mail în format PDF. Îl puteți tipări și păstra la dumneavoastră în ziua transferului.', 'pu' => 'persoană de contact',
   'ap' => 'Aeroportul Antalya (AYT)', 'pers' => 'pers.',
   'leg0' => 'TRANSFER', 'leg1' => 'TRANSFERUL 1 – DUS', 'leg2' => 'TRANSFERUL 2 – ÎNTORS', 'dt_a' => 'Data și ora aterizării', 'dt_p' => 'Data și ora preluării', 'rdt_p' => 'Întoarcere: data și ora preluării', 'km' => 'Distanță / durată', 'kmmap' => 'Distanța se vede pe hartă', 'tah' => 'estimat', 'tprice' => 'Prețul transferului', 'ltot' => 'Suma pentru acest transfer', 'pay' => 'Plata', 'payv' => 'Această sumă se plătește șoferului, în mașină, în timpul transferului.', 'pays' => 'PLATĂ ȘI CONDIȚII', 'two' => '(Două plăți separate: {a} la dus, {b} la întors)', 'incl' => 'Totul este inclus în preț; nu există costuri suplimentare.', 'cond' => 'Condiții', 'rules' => "Fiecare transfer se plătește șoferului, în mașină.\nDacă zborul întârzie, așteptarea este gratuită.\nVă rugăm să ne anunțați cât mai repede pe WhatsApp orice modificare sau anulare.", 'adr' => 'Detaliile adresei', 'servicev2' => 'Transfer privat (mașină privată)',
   'note' => 'Acest document este un rezumat al cererii dumneavoastră de rezervare. Echipa noastră confirmă rezervarea pe WhatsApp. Pentru modificări sau întrebări, contactați-ne la datele de mai jos.',
   'pbl' => 'Moneda de plată', 'pbk' => 'curs', 'fdt' => 'Ora decolării'),
 'lt' => array('title' => 'REZERVACIJOS VAUČERIS', 'ref' => 'Rezervacijos numeris', 'gen' => 'BENDRA INFORMACIJA', 'status' => 'Būsena',
   'statusv' => 'Užklausa gauta – mūsų komanda patvirtins per WhatsApp', 'service' => 'Paslaugos rūšis', 'servicev' => 'Oro uosto pervežimas (privatus automobilis)',
   'ttype' => 'Pervežimo tipas', 'ow' => 'Į vieną pusę', 'rt' => 'Pirmyn ir atgal', 'dt' => 'Pervežimo data ir laikas', 'rdt' => 'Grįžimo data ir išvykimo laikas',
   'total' => 'IŠ VISO', 'dist' => 'Atstumas', 'dur' => 'Apytikslė trukmė', 'min' => 'min', 'pax' => 'Keleivių skaičius',
   'route' => 'MARŠRUTAS', 'from' => 'Paėmimo vieta', 'to' => 'Kelionės tikslas', 'retr' => 'Grįžimo maršrutas', 'veh' => 'AUTOMOBILIS', 'vname' => 'Automobilis', 'quote' => 'Kaina pagal užklausą', 'midi' => 'Midi autobusas',
   'vtype' => 'Automobilio tipas', 'vtypev' => 'Privatus automobilis – be kitų keleivių', 'ext' => 'PRIEDAI', 'meet' => 'Nemokamas pasitikimas oro uoste',
   'baby' => 'Vaikiška kėdutė', 'beer' => 'Alus', 'redbull' => 'Red Bull', 'flower' => 'Gėlių puokštė', 'champ' => 'Šampanas', 'free' => 'nemokamai', 'extot' => 'Priedai iš viso', 'rdt2' => 'Grįžimo data ir atvykimo laikas', 'rpk' => 'Paėmimo laikas', 'cli' => 'KLIENTO DUOMENYS', 'name' => 'Vardas ir pavardė', 'pass' => 'Keleiviai',
   'mail' => 'El. paštas', 'phone' => 'Telefonas', 'flight' => 'Skrydžio numeris', 'contact' => 'KONTAKTAI', 'subj' => 'Jūsų rezervacijos vaučeris', 'pg' => 'Puslapis', 'iss' => 'Išduota', 'pdfnote' => 'Rezervacijos vaučeris PDF formatu pridėtas prie šio laiško. Galite jį atsispausdinti ir turėti su savimi pervežimo dieną.', 'pu' => 'kontaktinis asmuo',
   'ap' => 'Antalijos oro uostas (AYT)', 'pers' => 'asm.',
   'leg0' => 'PERVEŽIMAS', 'leg1' => 'PERVEŽIMAS 1 – PIRMYN', 'leg2' => 'PERVEŽIMAS 2 – ATGAL', 'dt_a' => 'Atvykimo data ir laikas', 'dt_p' => 'Paėmimo data ir laikas', 'rdt_p' => 'Grįžimas: paėmimo data ir laikas', 'km' => 'Atstumas / trukmė', 'kmmap' => 'Atstumas matomas žemėlapyje', 'tah' => 'apytiksliai', 'tprice' => 'Pervežimo kaina', 'ltot' => 'Suma už šį pervežimą', 'pay' => 'Mokėjimas', 'payv' => 'Ši suma mokama vairuotojui automobilyje pervežimo metu.', 'pays' => 'MOKĖJIMAS IR SĄLYGOS', 'two' => '(Du atskiri mokėjimai: {a} vykstant pirmyn, {b} grįžtant)', 'incl' => 'Į kainą įskaičiuota viskas, papildomų mokesčių nėra.', 'cond' => 'Sąlygos', 'rules' => "Už kiekvieną pervežimą mokama vairuotojui automobilyje.\nJei skrydis vėluoja, laukiame nemokamai.\nApie pakeitimą ar atšaukimą kuo greičiau praneškite per WhatsApp.", 'adr' => 'Adreso informacija', 'servicev2' => 'Privatus pervežimas (privatus automobilis)',
   'note' => 'Šis dokumentas yra jūsų rezervacijos užklausos santrauka. Rezervaciją mūsų komanda patvirtina per WhatsApp. Dėl pakeitimų ar klausimų susisiekite su mumis toliau nurodytais kontaktais.',
   'pbl' => 'Mokėjimo valiuta', 'pbk' => 'kursas', 'fdt' => 'Išvykimo laikas'),
 'sv' => array('title' => 'BOKNINGSVOUCHER', 'ref' => 'Bokningsnummer', 'gen' => 'ALLMÄNT', 'status' => 'Status',
   'statusv' => 'Förfrågan mottagen – vårt team bekräftar på WhatsApp', 'service' => 'Typ av tjänst', 'servicev' => 'Flygplatstransfer (privat bil)',
   'ttype' => 'Typ av transfer', 'ow' => 'Enkel resa', 'rt' => 'Tur och retur', 'dt' => 'Datum och tid för transfern', 'rdt' => 'Datum för återresan och flygets avgångstid',
   'total' => 'TOTALT', 'dist' => 'Avstånd', 'dur' => 'Uppskattad restid', 'min' => 'min', 'pax' => 'Antal passagerare',
   'route' => 'RESVÄG', 'from' => 'Upphämtningsplats', 'to' => 'Resmål', 'retr' => 'Resväg för återresan', 'veh' => 'BIL', 'vname' => 'Bil', 'quote' => 'Pris på förfrågan', 'midi' => 'Midibuss',
   'vtype' => 'Typ av bil', 'vtypev' => 'Privat bil – utan andra passagerare', 'ext' => 'TILLVAL', 'meet' => 'Gratis möte på flygplatsen',
   'baby' => 'Bilbarnstol', 'beer' => 'Öl', 'redbull' => 'Red Bull', 'flower' => 'Blombukett', 'champ' => 'Champagne', 'free' => 'gratis', 'extot' => 'Tillval totalt', 'rdt2' => 'Datum för återresan och landningstid', 'rpk' => 'Upphämtningstid', 'cli' => 'KUNDUPPGIFTER', 'name' => 'För- och efternamn', 'pass' => 'Passagerare',
   'mail' => 'E-post', 'phone' => 'Telefon', 'flight' => 'Flightnummer', 'contact' => 'KONTAKT', 'subj' => 'Din bokningsvoucher', 'pg' => 'Sida', 'iss' => 'Utfärdad', 'pdfnote' => 'Din bokningsvoucher är bifogad i PDF-format. Du kan skriva ut den och ha den med dig på transferdagen.', 'pu' => 'kontaktperson',
   'ap' => 'Antalya flygplats (AYT)', 'pers' => 'pers.',
   'leg0' => 'TRANSFER', 'leg1' => 'TRANSFER 1 – UTRESA', 'leg2' => 'TRANSFER 2 – ÅTERRESA', 'dt_a' => 'Datum och landningstid', 'dt_p' => 'Datum och upphämtningstid', 'rdt_p' => 'Återresa: datum och upphämtningstid', 'km' => 'Avstånd / restid', 'kmmap' => 'Avståndet visas på kartan', 'tah' => 'uppskattat', 'tprice' => 'Pris för transfern', 'ltot' => 'Belopp för den här transfern', 'pay' => 'Betalning', 'payv' => 'Beloppet betalas till chauffören i bilen under transfern.', 'pays' => 'BETALNING OCH VILLKOR', 'two' => '(Två separata betalningar: {a} på utresan, {b} på återresan)', 'incl' => 'Allt ingår i priset. Inga extra avgifter tillkommer.', 'cond' => 'Villkor', 'rules' => "Varje transfer betalas till chauffören i bilen.\nVi väntar gratis om flyget är försenat.\nMeddela ändringar och avbokningar så snart som möjligt på WhatsApp.", 'adr' => 'Adressuppgifter', 'servicev2' => 'Privat transfer (privat bil)',
   'note' => 'Det här dokumentet är en sammanfattning av din bokningsförfrågan. Vårt team bekräftar bokningen på WhatsApp. Kontakta oss via uppgifterna nedan om du har frågor eller vill ändra något.',
   'pbl' => 'Betalningsvaluta', 'pbk' => 'kurs', 'fdt' => 'Flygets avgångstid'),
 'hu' => array('title' => 'FOGLALÁSI VOUCHER', 'ref' => 'Foglalási szám', 'gen' => 'ÁLTALÁNOS ADATOK', 'status' => 'Állapot',
   'statusv' => 'Foglalási kérés beérkezett – munkatársaink WhatsAppon igazolják vissza', 'service' => 'Szolgáltatás', 'servicev' => 'Repülőtéri transzfer (privát autó)',
   'ttype' => 'Transzfer típusa', 'ow' => 'Egy út', 'rt' => 'Oda-vissza', 'dt' => 'A transzfer dátuma és időpontja', 'rdt' => 'A visszaút dátuma és a felszállás időpontja',
   'total' => 'ÖSSZESEN', 'dist' => 'Távolság', 'dur' => 'Becsült menetidő', 'min' => 'perc', 'pax' => 'Utasok száma',
   'route' => 'ÚTVONAL', 'from' => 'Felvétel helye', 'to' => 'Úti cél', 'retr' => 'A visszaút útvonala', 'veh' => 'AUTÓ', 'vname' => 'Autó', 'quote' => 'Ár kérésre', 'midi' => 'Midibusz',
   'vtype' => 'Autó típusa', 'vtypev' => 'Privát autó – más utasok nélkül', 'ext' => 'EXTRÁK', 'meet' => 'Ingyenes fogadás a repülőtéren',
   'baby' => 'Gyerekülés', 'beer' => 'Sör', 'redbull' => 'Red Bull', 'flower' => 'Virágcsokor', 'champ' => 'Pezsgő', 'free' => 'ingyenes', 'extot' => 'Extrák összesen', 'rdt2' => 'A visszaút dátuma és a leszállás időpontja', 'rpk' => 'Felvétel ideje', 'cli' => 'ÜGYFÉLADATOK', 'name' => 'Teljes név', 'pass' => 'Utas',
   'mail' => 'E-mail', 'phone' => 'Telefon', 'flight' => 'Járatszám', 'contact' => 'KAPCSOLAT', 'subj' => 'Az Ön foglalási vouchere', 'pg' => 'Oldal', 'iss' => 'Kiállítva', 'pdfnote' => 'Foglalási voucherét PDF-formátumban mellékeltük. Kinyomtathatja, és magával viheti a transzfer napján.', 'pu' => 'kapcsolattartó',
   'ap' => 'Antalyai repülőtér (AYT)', 'pers' => 'fő',
   'leg0' => 'TRANSZFER', 'leg1' => '1. TRANSZFER – ODAÚT', 'leg2' => '2. TRANSZFER – VISSZAÚT', 'dt_a' => 'Dátum és leszállási idő', 'dt_p' => 'Dátum és felvételi idő', 'rdt_p' => 'Visszaút: dátum és felvételi idő', 'km' => 'Távolság / menetidő', 'kmmap' => 'A távolság a térképen látható', 'tah' => 'becsült', 'tprice' => 'A transzfer ára', 'ltot' => 'A transzfer teljes összege', 'pay' => 'Fizetés', 'payv' => 'Ezt az összeget a transzfer közben, az autóban fizeti a sofőrnek.', 'pays' => 'FIZETÉS ÉS FELTÉTELEK', 'two' => '(Két külön fizetés: odaút {a}, visszaút {b})', 'incl' => 'Az ár mindent tartalmaz, további költség nincs.', 'cond' => 'Feltételek', 'rules' => "Minden transzfert a sofőrnek kell fizetni az autóban.\nHa a járat késik, ingyen várunk.\nA módosítást vagy lemondást kérjük minél előbb jelezze WhatsAppon.", 'adr' => 'Címadatok', 'servicev2' => 'Privát transzfer (privát autó)',
   'note' => 'Ez a dokumentum a foglalási kérésének összefoglalója. A foglalást munkatársaink WhatsAppon igazolják vissza. Módosítás vagy kérdés esetén az alábbi elérhetőségeken keressen minket.',
   'pbl' => 'Fizetési pénznem', 'pbk' => 'árfolyam', 'fdt' => 'Felszállás időpontja'),
 'it' => array('title' => 'VOUCHER DI PRENOTAZIONE', 'ref' => 'Numero di prenotazione', 'gen' => 'DATI GENERALI', 'status' => 'Stato',
   'statusv' => 'Richiesta ricevuta – il nostro team confermerà su WhatsApp', 'service' => 'Servizio', 'servicev' => 'Transfer aeroportuale (auto privata)',
   'ttype' => 'Tipo di transfer', 'ow' => 'Sola andata', 'rt' => 'Andata e ritorno', 'dt' => 'Data e ora del transfer', 'rdt' => 'Data del ritorno e ora di decollo',
   'total' => 'TOTALE', 'dist' => 'Distanza', 'dur' => 'Durata stimata', 'min' => 'min', 'pax' => 'Numero di passeggeri',
   'route' => 'PERCORSO', 'from' => 'Luogo di partenza', 'to' => 'Destinazione', 'retr' => 'Percorso di ritorno', 'veh' => 'VEICOLO', 'vname' => 'Veicolo', 'quote' => 'Prezzo su richiesta', 'midi' => 'Midibus',
   'vtype' => 'Tipo di veicolo', 'vtypev' => 'Auto privata – non condivisa', 'ext' => 'EXTRA', 'meet' => 'Accoglienza gratuita in aeroporto',
   'baby' => 'Seggiolino', 'beer' => 'Birra', 'redbull' => 'Red Bull', 'flower' => 'Mazzo di fiori', 'champ' => 'Champagne', 'free' => 'gratuito', 'extot' => 'Totale extra', 'rdt2' => 'Data del ritorno e ora di atterraggio', 'rpk' => 'Ora di partenza', 'cli' => 'DATI DEL CLIENTE', 'name' => 'Nome e cognome', 'pass' => 'Passeggeri',
   'mail' => 'E-mail', 'phone' => 'Telefono', 'flight' => 'Numero del volo', 'contact' => 'CONTATTI', 'subj' => 'Il tuo voucher di prenotazione', 'pg' => 'Pagina', 'iss' => 'Emesso il', 'pdfnote' => 'Trovi il voucher della prenotazione in formato PDF in allegato a questa e-mail. Puoi stamparlo e portarlo con te il giorno del transfer.', 'pu' => 'persona di contatto',
   'ap' => 'Aeroporto di Antalya (AYT)', 'pers' => 'pers.',
   'leg0' => 'TRANSFER', 'leg1' => 'TRANSFER 1 – ANDATA', 'leg2' => 'TRANSFER 2 – RITORNO', 'dt_a' => 'Data e ora di atterraggio', 'dt_p' => 'Data e ora di partenza', 'rdt_p' => 'Ritorno: data e ora di partenza', 'km' => 'Distanza / durata', 'kmmap' => 'Distanza indicata sulla mappa', 'tah' => 'stima', 'tprice' => 'Prezzo del transfer', 'ltot' => 'Importo totale del transfer', 'pay' => 'Pagamento', 'payv' => 'Paghi questo importo all’autista, in auto, durante il transfer.', 'pays' => 'PAGAMENTO E CONDIZIONI', 'two' => '(Due pagamenti distinti: andata {a}, ritorno {b})', 'incl' => 'Il prezzo comprende tutto; non ci sono costi aggiuntivi.', 'cond' => 'Condizioni', 'rules' => "Ogni transfer si paga all’autista, in auto.\nSe il volo è in ritardo, l’attesa è gratuita.\nComunicaci il prima possibile su WhatsApp qualsiasi modifica o cancellazione.", 'adr' => 'Dettagli dell’indirizzo', 'servicev2' => 'Transfer privato (auto privata)',
   'note' => 'Questo documento riassume la tua richiesta di prenotazione. Il nostro team confermerà la prenotazione su WhatsApp. Per modifiche o domande contattaci ai recapiti qui sotto.',
   'pbl' => 'Valuta di pagamento', 'pbk' => 'cambio', 'fdt' => 'Ora di decollo del volo'),
 'uk' => array('title' => 'ВАУЧЕР БРОНЮВАННЯ', 'ref' => 'Номер бронювання', 'gen' => 'ЗАГАЛЬНЕ', 'status' => 'Статус',
   'statusv' => 'Заявку отримано – наша команда підтвердить у WhatsApp', 'service' => 'Тип послуги', 'servicev' => 'Трансфер з/до аеропорту (окремий автомобіль)',
   'ttype' => 'Тип трансферу', 'ow' => 'В один бік', 'rt' => 'Туди й назад', 'dt' => 'Дата й час трансферу', 'rdt' => 'Дата повернення й час вильоту',
   'total' => 'РАЗОМ', 'dist' => 'Відстань', 'dur' => 'Орієнтовний час', 'min' => 'хв', 'pax' => 'Кількість пасажирів',
   'route' => 'МАРШРУТ', 'from' => 'Місце подачі', 'to' => 'Місце призначення', 'retr' => 'Зворотний маршрут', 'veh' => 'АВТОМОБІЛЬ', 'vname' => 'Автомобіль', 'quote' => 'Ціна за запитом', 'midi' => 'Мінібус',
   'vtype' => 'Тип автомобіля', 'vtypev' => 'Окремий автомобіль – без попутників', 'ext' => 'ДОДАТКОВО', 'meet' => 'Безкоштовна зустріч в аеропорту',
   'baby' => 'Дитяче крісло', 'beer' => 'Пиво', 'redbull' => 'Red Bull', 'flower' => 'Букет квітів', 'champ' => 'Шампанське', 'free' => 'безкоштовно', 'extot' => 'Разом за додаткові послуги', 'rdt2' => 'Дата повернення й час прильоту', 'rpk' => 'Час подачі', 'cli' => 'ДАНІ КЛІЄНТА', 'name' => 'Ім’я та прізвище', 'pass' => 'Пасажири',
   'mail' => 'E-mail', 'phone' => 'Телефон', 'flight' => 'Номер рейсу', 'contact' => 'КОНТАКТИ', 'subj' => 'Ваш ваучер бронювання', 'pg' => 'Стор.', 'iss' => 'Дата видачі', 'pdfnote' => 'Ваш ваучер бронювання додано до цього листа у форматі PDF. Ви можете роздрукувати його й мати при собі в день трансферу.', 'pu' => 'контактна особа',
   'ap' => 'Аеропорт Анталії (AYT)', 'pers' => 'ос.',
   'leg0' => 'ТРАНСФЕР', 'leg1' => 'ТРАНСФЕР 1 – ТУДИ', 'leg2' => 'ТРАНСФЕР 2 – НАЗАД', 'dt_a' => 'Дата й час прильоту', 'dt_p' => 'Дата й час подачі', 'rdt_p' => 'Назад: дата й час подачі', 'km' => 'Відстань / час', 'kmmap' => 'Відстань показано на карті', 'tah' => 'приблизно', 'tprice' => 'Вартість трансферу', 'ltot' => 'Сума за цей трансфер', 'pay' => 'Оплата', 'payv' => 'Цю суму сплачують водієві в автомобілі під час трансферу.', 'pays' => 'ОПЛАТА ТА УМОВИ', 'two' => '(Дві окремі оплати: {a} – туди, {b} – назад)', 'incl' => 'У ціну включено все, доплат немає.', 'cond' => 'Умови', 'rules' => "Кожен трансфер оплачується водієві в автомобілі.\nОчікування в разі затримки рейсу безкоштовне.\nСкасування безкоштовне.\nБудь ласка, повідомте про зміну або скасування якнайшвидше через WhatsApp.", 'adr' => 'Деталі адреси', 'servicev2' => 'Індивідуальний трансфер (окремий автомобіль)',
   'note' => 'Цей документ – короткий опис вашої заявки на бронювання. Наша команда підтвердить бронювання у WhatsApp. Щодо змін або запитань звертайтеся до нас за контактами нижче.',
   'pbl' => 'Валюта оплати', 'pbk' => 'курс', 'fdt' => 'Час вильоту'),
 'fr' => array('title' => 'BON DE RÉSERVATION (VOUCHER)', 'ref' => 'N° de réservation', 'gen' => 'GÉNÉRAL', 'status' => 'Statut',
   'statusv' => 'Demande reçue – notre équipe confirmera par WhatsApp', 'service' => 'Type de service', 'servicev' => 'Transfert aéroport (véhicule privé)',
   'ttype' => 'Type de transfert', 'ow' => 'Aller simple', 'rt' => 'Aller-retour', 'dt' => 'Date et heure du transfert', 'rdt' => 'Date de retour et heure de départ du vol',
   'total' => 'TOTAL', 'dist' => 'Distance', 'dur' => 'Durée estimée', 'min' => 'min', 'pax' => 'Nombre de passagers',
   'route' => 'TRAJET', 'from' => 'Lieu de prise en charge', 'to' => 'Destination', 'retr' => 'Trajet retour', 'veh' => 'VÉHICULE', 'vname' => 'Véhicule', 'quote' => 'Prix sur demande', 'midi' => 'Midibus',
   'vtype' => 'Type de véhicule', 'vtypev' => 'Véhicule privé – non partagé', 'ext' => 'SUPPLÉMENTS', 'meet' => 'Accueil gratuit à l’aéroport',
   'baby' => 'Siège enfant', 'beer' => 'Bière', 'redbull' => 'Red Bull', 'flower' => 'Bouquet de fleurs', 'champ' => 'Champagne', 'free' => 'gratuit', 'extot' => 'Total des suppléments', 'rdt2' => 'Date de retour et heure d’arrivée du vol', 'rpk' => 'Heure de prise en charge', 'cli' => 'COORDONNÉES DU CLIENT', 'name' => 'Nom et prénom', 'pass' => 'Passagers',
   'mail' => 'E-mail', 'phone' => 'Téléphone', 'flight' => 'Numéro de vol', 'contact' => 'CONTACT', 'subj' => 'Votre bon de réservation', 'pg' => 'Page', 'iss' => 'Émis le', 'pdfnote' => 'Votre bon de réservation (voucher) est joint à cet e-mail au format PDF. Vous pouvez l’imprimer et le garder avec vous le jour du transfert.', 'pu' => 'personne à contacter',
   'ap' => 'Aéroport d’Antalya (AYT)', 'pers' => 'pers.',
   'leg0' => 'TRANSFERT', 'leg1' => 'TRANSFERT 1 – ALLER', 'leg2' => 'TRANSFERT 2 – RETOUR', 'dt_a' => 'Date et heure d’arrivée du vol', 'dt_p' => 'Date et heure de prise en charge', 'rdt_p' => 'Retour : date et heure de prise en charge', 'km' => 'Distance / durée', 'kmmap' => 'Distance indiquée sur la carte', 'tah' => 'estimation', 'tprice' => 'Prix du transfert', 'ltot' => 'Montant de ce transfert', 'pay' => 'Paiement', 'payv' => 'Ce montant est payé au chauffeur dans le véhicule pendant le transfert.', 'pays' => 'PAIEMENT ET CONDITIONS', 'two' => '(Deux paiements séparés : {a} à l’aller, {b} au retour)', 'incl' => 'Tout est compris dans le prix ; il n’y a pas de frais supplémentaires.', 'cond' => 'Conditions', 'rules' => "Chaque transfert est payé au chauffeur dans le véhicule.\nL’attente est gratuite en cas de retard du vol.\nL’annulation est gratuite.\nMerci de nous signaler toute modification ou annulation par WhatsApp dès que possible.", 'adr' => 'Détails de l’adresse', 'servicev2' => 'Transfert privé (véhicule privé)',
   'note' => 'Ce document résume votre demande de réservation. Notre équipe confirmera votre réservation par WhatsApp. Pour toute modification ou question, contactez-nous aux coordonnées ci-dessous.',
   'pbl' => 'Devise de paiement', 'pbk' => 'taux', 'fdt' => 'Heure de départ du vol'),
 'cs' => array('title' => 'POTVRZENÍ REZERVACE (VOUCHER)', 'ref' => 'Číslo rezervace', 'gen' => 'OBECNÉ', 'status' => 'Stav',
   'statusv' => 'Žádost přijata – náš tým potvrdí přes WhatsApp', 'service' => 'Druh služby', 'servicev' => 'Letištní transfer (soukromé vozidlo)',
   'ttype' => 'Typ transferu', 'ow' => 'Jednosměrný', 'rt' => 'Zpáteční', 'dt' => 'Datum a čas transferu', 'rdt' => 'Datum návratu a čas odletu',
   'total' => 'CELKEM', 'dist' => 'Vzdálenost', 'dur' => 'Odhadovaná doba', 'min' => 'min', 'pax' => 'Počet cestujících',
   'route' => 'TRASA', 'from' => 'Místo vyzvednutí', 'to' => 'Cílové místo', 'retr' => 'Zpáteční trasa', 'veh' => 'VOZIDLO', 'vname' => 'Vozidlo', 'quote' => 'Cena na vyžádání', 'midi' => 'Midibus',
   'vtype' => 'Typ vozidla', 'vtypev' => 'Soukromé vozidlo – nesdílené', 'ext' => 'DOPLŇKY', 'meet' => 'Bezplatné přivítání na letišti',
   'baby' => 'Dětská sedačka', 'beer' => 'Pivo', 'redbull' => 'Red Bull', 'flower' => 'Kytice květin', 'champ' => 'Šampaňské', 'free' => 'zdarma', 'extot' => 'Doplňky celkem', 'rdt2' => 'Datum návratu a čas příletu', 'rpk' => 'Čas vyzvednutí', 'cli' => 'ÚDAJE O ZÁKAZNÍKOVI', 'name' => 'Jméno a příjmení', 'pass' => 'Cestující',
   'mail' => 'E-mail', 'phone' => 'Telefon', 'flight' => 'Číslo letu', 'contact' => 'KONTAKT', 'subj' => 'Potvrzení vaší rezervace', 'pg' => 'Strana', 'iss' => 'Vystaveno', 'pdfnote' => 'Potvrzení rezervace (voucher) najdete v příloze tohoto e-mailu ve formátu PDF. Můžete si je vytisknout a mít v den transferu u sebe.', 'pu' => 'kontaktní osoba',
   'ap' => 'Letiště Antalya (AYT)', 'pers' => 'os.',
   'leg0' => 'TRANSFER', 'leg1' => 'TRANSFER 1 – CESTA TAM', 'leg2' => 'TRANSFER 2 – CESTA ZPĚT', 'dt_a' => 'Datum a čas příletu', 'dt_p' => 'Datum a čas vyzvednutí', 'rdt_p' => 'Zpět: datum a čas vyzvednutí', 'km' => 'Vzdálenost / doba', 'kmmap' => 'Vzdálenost je uvedena na mapě', 'tah' => 'odhad', 'tprice' => 'Cena transferu', 'ltot' => 'Částka za tento transfer', 'pay' => 'Platba', 'payv' => 'Tato částka se platí řidiči ve vozidle během transferu.', 'pays' => 'PLATBA A PODMÍNKY', 'two' => '(Dvě samostatné platby: {a} za cestu tam, {b} za cestu zpět)', 'incl' => 'Cena zahrnuje vše, žádné další poplatky.', 'cond' => 'Podmínky', 'rules' => "Každý transfer se platí řidiči ve vozidle.\nČekání při zpoždění letu je zdarma.\nZrušení je zdarma.\nZměnu nebo zrušení nám prosím oznamte co nejdříve přes WhatsApp.", 'adr' => 'Podrobnosti adresy', 'servicev2' => 'Soukromý transfer (soukromé vozidlo)',
   'note' => 'Tento dokument shrnuje vaši žádost o rezervaci. Náš tým rezervaci potvrdí přes WhatsApp. V případě změn nebo dotazů nás kontaktujte na níže uvedených údajích.',
   'pbl' => 'Měna platby', 'pbk' => 'kurz', 'fdt' => 'Čas odletu'),
 'ar' => array('rtl' => 1, 'title' => 'إيصال الحجز (Voucher)', 'ref' => 'رقم الحجز', 'gen' => 'معلومات عامة', 'status' => 'الحالة',
   'statusv' => 'تم استلام الطلب – سيؤكد فريقنا الحجز عبر واتساب', 'service' => 'نوع الخدمة', 'servicev' => 'نقل من/إلى المطار (سيارة خاصة)',
   'ttype' => 'نوع النقل', 'ow' => 'ذهاب فقط', 'rt' => 'ذهاب وعودة', 'dt' => 'تاريخ ووقت النقل', 'rdt' => 'تاريخ العودة ووقت إقلاع الرحلة',
   'total' => 'المجموع', 'dist' => 'المسافة', 'dur' => 'المدة التقديرية', 'min' => 'دقيقة', 'pax' => 'عدد الركاب',
   'route' => 'المسار', 'from' => 'نقطة الانطلاق', 'to' => 'الوجهة', 'retr' => 'مسار العودة', 'veh' => 'السيارة', 'vname' => 'السيارة', 'quote' => 'السعر عند الطلب', 'midi' => 'ميدي باص',
   'vtype' => 'نوع السيارة', 'vtypev' => 'سيارة خاصة – غير مشتركة', 'ext' => 'خدمات إضافية', 'meet' => 'استقبال مجاني في المطار',
   'baby' => 'مقعد أطفال', 'beer' => 'بيرة', 'redbull' => 'ريد بول', 'flower' => 'باقة زهور', 'champ' => 'شمبانيا', 'free' => 'مجاني', 'extot' => 'مجموع الخدمات الإضافية', 'rdt2' => 'تاريخ العودة ووقت هبوط الرحلة', 'rpk' => 'وقت الاصطحاب', 'cli' => 'بيانات العميل', 'name' => 'الاسم الكامل', 'pass' => 'الركاب',
   'mail' => 'البريد الإلكتروني', 'phone' => 'رقم الهاتف', 'flight' => 'رقم الرحلة', 'contact' => 'للتواصل', 'subj' => 'إيصال حجزك', 'pg' => 'صفحة', 'iss' => 'تاريخ الإصدار', 'pdfnote' => 'إيصال حجزك مرفق بهذه الرسالة بصيغة PDF. يمكنك طباعته والاحتفاظ به معك في يوم النقل.', 'pu' => 'مسؤول التواصل',
   'ap' => 'مطار أنطاليا (AYT)', 'pers' => 'أشخاص',
   'leg0' => 'النقل', 'leg1' => 'النقل 1 – الذهاب', 'leg2' => 'النقل 2 – العودة', 'dt_a' => 'التاريخ ووقت هبوط الرحلة', 'dt_p' => 'التاريخ ووقت الاصطحاب', 'rdt_p' => 'العودة: التاريخ ووقت الاصطحاب', 'km' => 'المسافة / المدة', 'kmmap' => 'المسافة موضحة على الخريطة', 'tah' => 'تقديري', 'tprice' => 'سعر النقل', 'ltot' => 'المبلغ لهذا النقل', 'pay' => 'الدفع', 'payv' => 'يُدفع هذا المبلغ للسائق في السيارة أثناء النقل.', 'pays' => 'الدفع والشروط', 'two' => '(دفعتان منفصلتان: {a} عند الذهاب، {b} عند العودة)', 'incl' => 'السعر يشمل كل شيء ولا توجد رسوم إضافية.', 'cond' => 'الشروط', 'rules' => "تُدفع أجرة كل نقل للسائق في السيارة.\nالانتظار مجاني عند تأخر الرحلة.\nالإلغاء مجاني.\nيرجى إبلاغنا بأي تغيير أو إلغاء عبر واتساب في أقرب وقت ممكن.", 'adr' => 'تفاصيل العنوان', 'servicev2' => 'نقل خاص (سيارة خاصة)',
   'note' => 'هذا المستند ملخص لطلب حجزك. سيؤكد فريقنا الحجز عبر واتساب. للتغييرات أو الاستفسارات يرجى التواصل معنا عبر البيانات أدناه.',
   'pbl' => 'عملة الدفع', 'pbk' => 'سعر الصرف', 'fdt' => 'وقت إقلاع الرحلة'),
);
