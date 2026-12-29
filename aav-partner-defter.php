<?php
// Antalya Airport VIP – partner hesap defteri (Acenta + Surucu ortak). Mevcut muhasebeden (yonetim.php / muhasebe.php) TAMAMEN AYRIDIR.
// aav-ortak.php, aav-partner.php, aav-partner-hesap.php'den SONRA yuklenir.
// Hareket: {id, tarih (Y-m-d), tur ('borc'|'alacak'), tutar (float), pb, aciklama, ref (REZ no ya da ''), kaynak ('oto'|'manuel'), iptal?}
//   borc = partner bize borclu; alacak = biz partnere borcluyuz. Bakiye (para birimine gore) = alacak - borc (arti: partnere borcluyuz, eksi: partner bize borclu).
// Elle girilen hareketler: aav-veri/partner/defter/<hid>.json (yalniz eklenir; silmek = 'iptal' isareti + islem kaydi, kayit hic kaldirilmaz).
// Otomatik hareketler kayitli DEGILDIR: her okumada transfer kayitlarindan (av_tumu, $r['partner']) hesaplanir: apd_kaynakEkle($tip, fn($hid) => [hareket...]).
//   Iptal edilen transfer hareket uretmez. Acenta saglayicisi bu dosyanin sonunda; surucu saglayicisi kendi dosyasinda kaydolur.
// Ekstre PDF: apd_pdf() kendi kucuk PDF yazicimizla (dis kutuphane / zip eklentisi yok); yazi tipi sitedeki assets/pdf/ (DejaVu alt kumesi,
//   rezervasyon voucher'iyla ayni dosyalar; Turkce, Almanca, Rusca harfler ve € ₺ var). Metin kopyalanabilir/aranabilir (ToUnicode).
if (defined('AAV_PARTNER_DEFTER')) return;
define('AAV_PARTNER_DEFTER', 1);
require_once __DIR__ . '/aav-partner-hesap.php';

$GLOBALS['APD_KAYNAK'] = isset($GLOBALS['APD_KAYNAK']) && is_array($GLOBALS['APD_KAYNAK']) ? $GLOBALS['APD_KAYNAK'] : array();
function apd_tumu($tazele = false) { static $t = null; if ($t === null || $tazele) $t = av_tumu(); return $t; } // istek basina bir kez okunur (cok hesapli listeler)
function apd_kaynakEkle($tip, callable $fn) { $GLOBALS['APD_KAYNAK'][$tip][] = $fn; }
function apd_yol($hid) { $d = apa_dir('defter'); return ($d !== '' && aph_hidOk($hid)) ? $d . '/' . $hid . '.json' : ''; }
function apd_dosya($hid) { $y = apd_yol($hid); $a = $y !== '' ? av_oku($y) : null; return is_array($a) ? $a + array('hid' => $hid, 'kayitlar' => array(), 'islemler' => array()) : array('hid' => $hid, 'kayitlar' => array(), 'islemler' => array()); }
function apd_tarihOk($t) { return is_string($t) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $t, $m) === 1 && checkdate((int)$m[2], (int)$m[3], (int)$m[1]); }
function apd_pbOk($p) { return is_string($p) && isset(AV_PB[$p]); }
function apd_tutar($s) { // "1.250,50" / "1250.5" -> float (0 = gecersiz)
  $s = trim(str_replace(array(' ', "\xC2\xA0"), '', (string)$s));
  if (strpos($s, ',') !== false) $s = str_replace(',', '.', str_replace('.', '', $s)); elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) $s = str_replace('.', '', $s);
  if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $s)) return 0.0;
  $n = round((float)$s, 2); return ($n > 0 && $n <= 99999999) ? $n : 0.0;
}
// Elle hareket ekle. $e: tarih, tur, tutar, pb, aciklama. Doner: yeni id ya da ''.
function apd_manuelEkle($hid, $e) {
  $h = aph_hesap($hid); if (!$h || !is_array($e)) return '';
  $tarih = (string)($e['tarih'] ?? ''); $tur = (string)($e['tur'] ?? ''); $pb = (string)($e['pb'] ?? ''); $tutar = is_float($e['tutar'] ?? null) || is_int($e['tutar'] ?? null) ? round((float)$e['tutar'], 2) : apd_tutar($e['tutar'] ?? '');
  if (!apd_tarihOk($tarih) || !in_array($tur, array('borc', 'alacak'), true) || !apd_pbOk($pb) || !($tutar > 0) || $tutar > 99999999) return '';
  $y = apd_yol($hid); if ($y === '') return '';
  $K = apa_kilit($y); $D = apd_dosya($hid);
  $id = 'm' . date('ymdHis') . bin2hex(random_bytes(3));
  $ref = strtoupper(trim((string)($e['ref'] ?? ''))); if (!preg_match('/^[A-Z0-9-]{0,24}$/', $ref)) return ''; // istege bagli rezervasyon no (or. surucu no-show iadesi)
  $k = array('id' => $id, 'tarih' => $tarih, 'tur' => $tur, 'tutar' => $tutar, 'pb' => $pb, 'aciklama' => av_kes1((string)($e['aciklama'] ?? ''), 160), 'ref' => $ref, 'kaynak' => 'manuel', 'eklendi' => date('Y-m-d H:i:s'));
  $D['kayitlar'][] = $k;
  apa_iz($D, 'Elle hareket eklendi', '', $tarih . ' ' . ($tur === 'borc' ? 'borç' : 'alacak') . ' ' . $tutar . ' ' . $pb . ($k['aciklama'] !== '' ? ' – ' . $k['aciklama'] : '') . ($ref !== '' ? ' [' . $ref . ']' : '') . ' (' . $id . ')');
  $ok = av_yaz($y, $D); apa_kilitBirak($K);
  return $ok ? $id : '';
}
function apd_manuelIptal($hid, $id) {
  $y = apd_yol($hid); if ($y === '' || !is_string($id) || !preg_match('/^m\d{12}[a-f0-9]{6}$/', $id)) return false;
  $K = apa_kilit($y); $D = apd_dosya($hid); $bul = false;
  foreach ($D['kayitlar'] as $i => $k) if (($k['id'] ?? '') === $id && empty($k['iptal'])) { $D['kayitlar'][$i]['iptal'] = date('Y-m-d H:i:s'); $bul = $k; }
  if (!$bul) { apa_kilitBirak($K); return false; }
  apa_iz($D, 'Elle hareket iptal edildi', $bul['tarih'] . ' ' . ($bul['tur'] === 'borc' ? 'borç' : 'alacak') . ' ' . $bul['tutar'] . ' ' . $bul['pb'] . ' (' . $id . ')', 'iptal');
  $ok = av_yaz($y, $D); apa_kilitBirak($K);
  return $ok;
}
function apd_manuelTumu($hid) { $D = apd_dosya($hid); return array_values(array_filter((array)$D['kayitlar'], 'is_array')); } // iptaller dahil (panelde gosterim)
function apd_norm($e, $kaynak) {
  if (!is_array($e) || !apd_tarihOk($e['tarih'] ?? '') || !in_array($e['tur'] ?? '', array('borc', 'alacak'), true) || !apd_pbOk($e['pb'] ?? '')) return null;
  $t = round((float)($e['tutar'] ?? 0), 2); if (!($t > 0)) return null;
  $o = array('id' => (string)($e['id'] ?? ''), 'tarih' => $e['tarih'], 'tur' => $e['tur'], 'tutar' => $t, 'pb' => $e['pb'], 'aciklama' => (string)($e['aciklama'] ?? ''), 'ref' => (string)($e['ref'] ?? ''), 'kaynak' => $kaynak);
  foreach (array('konu', 'site', 'eklendi') as $k) if (isset($e[$k])) $o[$k] = $e[$k];
  return $o;
}
// Gecerli hareketler (iptal edilmis elle hareketler HARIC), tarihe gore. $bas/$bit: Y-m-d (bos = sinirsiz)
function apd_hareketler($hid, $bas = '', $bit = '') {
  $h = aph_hesap($hid); if (!$h) return array();
  $o = array();
  foreach ((array)($GLOBALS['APD_KAYNAK'][$h['tip']] ?? array()) as $fn) foreach ((array)call_user_func($fn, $hid) as $e) { $x = apd_norm($e, 'oto'); if ($x) $o[] = $x; }
  foreach (apd_manuelTumu($hid) as $e) { if (!empty($e['iptal'])) continue; $x = apd_norm($e, 'manuel'); if ($x) $o[] = $x; }
  if ($bas !== '' || $bit !== '') $o = array_values(array_filter($o, function ($x) use ($bas, $bit) { return ($bas === '' || $x['tarih'] >= $bas) && ($bit === '' || $x['tarih'] <= $bit); }));
  usort($o, function ($a, $b) { return strcmp($a['tarih'], $b['tarih']) ?: (strcmp($a['kaynak'], $b['kaynak']) ?: strcmp($a['ref'] . $a['id'], $b['ref'] . $b['id'])); });
  return $o;
}
function apd_topla($liste) { $t = array(); foreach ($liste as $x) $t[$x['pb']] = round(($t[$x['pb']] ?? 0) + ($x['tur'] === 'alacak' ? $x['tutar'] : -$x['tutar']), 2); return $t; }
function apd_bakiye($hid) { $t = apd_topla(apd_hareketler($hid)); $o = array(); foreach (array('TRY', 'EUR', 'USD', 'GBP') as $pb) if (isset($t[$pb])) $o[$pb] = $t[$pb]; return $o; }
// Cari bakiye, dort para biriminde (alacak - borc; bekleyen cari isler dahil; eksi = acenta bize borclu). SINIR YOK: acenta bakiyesi olmasa da cari
// rezervasyon yapar ve hesabi borca duser (sahip 2026-12-29; onceki "borca dusemez" kurali kaldirildi).
function apd_cariBakiye($hid) { $b = apd_bakiye($hid); $o = array(); foreach (array('TRY', 'EUR', 'USD', 'GBP') as $pb) $o[$pb] = round((float)($b[$pb] ?? 0), 2); return $o; }
function apd_iki($dil) { return $dil === 'fr' ? ' : ' : ': '; } // Fransizcada iki noktadan once bosluk
function apd_para($n, $pb, $dil = 'tr') {
  $n = round((float)$n, 2); $z = $n < 0 ? '-' : '';
  $s = $dil === 'en' ? number_format(abs($n), 2, '.', ',') : (in_array($dil, array('ru', 'pl', 'uk', 'cs', 'fr', 'lt', 'sv', 'hu'), true) ? number_format(abs($n), 2, ',', ' ') : number_format(abs($n), 2, ',', '.'));
  return $z . $s . ' ' . (AV_PB[$pb] ?? $pb);
}
// Hareket aciklamasi (otomatik hareketlerde dile gore)
const APD_DIL = array(
  'tr' => array('baslik' => 'Hesap ekstresi', 'acenta' => 'Acenta Partner', 'surucu' => 'Sürücü Partner', 'donem' => 'Dönem', 'hazir' => 'Hazırlanma', 'tumu' => 'tüm zamanlar',
    'tarih' => 'Tarih', 'acik' => 'Açıklama', 'ref' => 'Rez. no', 'borc' => 'Borç', 'alacak' => 'Alacak', 'bakiye' => 'Bakiye', 'devir' => 'Dönem başı bakiye (devir)', 'son' => 'Dönem sonu bakiye',
    'pb' => 'Para birimi', 'yok' => 'Bu dönemde hareket yok.', 'cari' => 'Transfer – cari (indirimli fiyat)', 'indirim' => 'İndirim payı – araçta ödeme (site fiyatı', 'manuel' => 'Elle girilen',
    'not' => 'Bakiye = alacak − borç. Artı bakiye: Antalya Airport VIP partnere borçlu; eksi bakiye: partner Antalya Airport VIP’e borçlu. İptal edilen transferler hesaba katılmaz.', 'sayfa' => 'Sayfa', 'guncel' => 'Güncel bakiye'),
  'en' => array('baslik' => 'Account statement', 'acenta' => 'Agency Partner', 'surucu' => 'Driver Partner', 'donem' => 'Period', 'hazir' => 'Prepared', 'tumu' => 'all time',
    'tarih' => 'Date', 'acik' => 'Description', 'ref' => 'Booking', 'borc' => 'Debit', 'alacak' => 'Credit', 'bakiye' => 'Balance', 'devir' => 'Opening balance', 'son' => 'Closing balance',
    'pb' => 'Currency', 'yok' => 'No transactions in this period.', 'cari' => 'Transfer – on account (discounted price)', 'indirim' => 'Discount share – paid in vehicle (site price', 'manuel' => 'Manual entry',
    'not' => 'Balance = credit − debit. Positive: Antalya Airport VIP owes the partner; negative: the partner owes Antalya Airport VIP. Cancelled transfers are not included.', 'sayfa' => 'Page', 'guncel' => 'Current balance'),
  'de' => array('baslik' => 'Kontoauszug', 'acenta' => 'Agentur-Partner', 'surucu' => 'Fahrer-Partner', 'donem' => 'Zeitraum', 'hazir' => 'Erstellt', 'tumu' => 'gesamter Zeitraum',
    'tarih' => 'Datum', 'acik' => 'Beschreibung', 'ref' => 'Buchung', 'borc' => 'Soll', 'alacak' => 'Haben', 'bakiye' => 'Saldo', 'devir' => 'Anfangssaldo', 'son' => 'Endsaldo',
    'pb' => 'Währung', 'yok' => 'Keine Buchungen in diesem Zeitraum.', 'cari' => 'Transfer – auf Rechnung (rabattierter Preis)', 'indirim' => 'Rabattanteil – Zahlung im Fahrzeug (Webpreis', 'manuel' => 'Manuelle Buchung',
    'not' => 'Saldo = Haben − Soll. Positiv: Antalya Airport VIP schuldet dem Partner; negativ: der Partner schuldet Antalya Airport VIP. Stornierte Transfers sind nicht enthalten.', 'sayfa' => 'Seite', 'guncel' => 'Aktueller Saldo'),
  'ru' => array('baslik' => 'Выписка по счёту', 'acenta' => 'Агентство-партнёр', 'surucu' => 'Водитель-партнёр', 'donem' => 'Период', 'hazir' => 'Сформировано', 'tumu' => 'за всё время',
    'tarih' => 'Дата', 'acik' => 'Описание', 'ref' => 'Бронь', 'borc' => 'Дебет', 'alacak' => 'Кредит', 'bakiye' => 'Сальдо', 'devir' => 'Начальное сальдо', 'son' => 'Конечное сальдо',
    'pb' => 'Валюта', 'yok' => 'За этот период операций нет.', 'cari' => 'Трансфер – по счёту (цена со скидкой)', 'indirim' => 'Доля скидки – оплата в машине (цена сайта', 'manuel' => 'Ручная запись',
    'not' => 'Сальдо = кредит − дебет. Плюс: Antalya Airport VIP должен партнёру; минус: партнёр должен Antalya Airport VIP. Отменённые трансферы не учитываются.', 'sayfa' => 'Стр.', 'guncel' => 'Текущее сальдо'),
  'pl' => array('baslik' => 'Wyciąg z konta', 'acenta' => 'Partner – biuro podróży', 'surucu' => 'Partner – kierowca', 'donem' => 'Okres', 'hazir' => 'Sporządzono', 'tumu' => 'cały okres',
    'tarih' => 'Data', 'acik' => 'Opis', 'ref' => 'Nr rez.', 'borc' => 'Obciążenie', 'alacak' => 'Uznanie', 'bakiye' => 'Saldo', 'devir' => 'Saldo początkowe', 'son' => 'Saldo końcowe',
    'pb' => 'Waluta', 'yok' => 'Brak operacji w tym okresie.', 'cari' => 'Transfer – z konta (cena po rabacie)', 'indirim' => 'Rabat – płatność w pojeździe (cena na stronie', 'manuel' => 'Wpis ręczny',
    'not' => 'Saldo = uznania − obciążenia. Dodatnie: Antalya Airport VIP ma do zapłaty partnerowi; ujemne: partner ma do zapłaty Antalya Airport VIP. Anulowane transfery nie są uwzględniane.', 'sayfa' => 'Strona', 'guncel' => 'Aktualne saldo'),
  'nl' => array('baslik' => 'Rekeningoverzicht', 'acenta' => 'Partner – reisbureau', 'surucu' => 'Partner – chauffeur', 'donem' => 'Periode', 'hazir' => 'Opgesteld', 'tumu' => 'hele periode',
    'tarih' => 'Datum', 'acik' => 'Omschrijving', 'ref' => 'Boeking', 'borc' => 'Af', 'alacak' => 'Bij', 'bakiye' => 'Saldo', 'devir' => 'Beginsaldo', 'son' => 'Eindsaldo',
    'pb' => 'Valuta', 'yok' => 'Geen mutaties in deze periode.', 'cari' => 'Transfer – op rekening (prijs met korting)', 'indirim' => 'Korting – betaald in de auto (websiteprijs', 'manuel' => 'Handmatige boeking',
    'not' => 'Saldo = bij − af. Positief: Antalya Airport VIP is de partner geld verschuldigd; negatief: de partner is Antalya Airport VIP geld verschuldigd. Geannuleerde transfers tellen niet mee.', 'sayfa' => 'Pagina', 'guncel' => 'Huidig saldo'),
  'uk' => array('baslik' => 'Виписка з рахунку', 'acenta' => 'Агентство-партнер', 'surucu' => 'Водій-партнер', 'donem' => 'Період', 'hazir' => 'Складено', 'tumu' => 'за весь час',
    'tarih' => 'Дата', 'acik' => 'Опис', 'ref' => 'Бронь', 'borc' => 'Списання', 'alacak' => 'Зарахування', 'bakiye' => 'Баланс', 'devir' => 'Початковий баланс', 'son' => 'Кінцевий баланс',
    'pb' => 'Валюта', 'yok' => 'За цей період операцій немає.', 'cari' => 'Трансфер – з рахунку (ціна зі знижкою)', 'indirim' => 'Знижка – оплата в авто (ціна на сайті', 'manuel' => 'Ручний запис',
    'not' => 'Баланс = зарахування − списання. Додатний: Antalya Airport VIP винен партнеру; від’ємний: партнер винен Antalya Airport VIP. Скасовані трансфери не враховуються.', 'sayfa' => 'Стор.', 'guncel' => 'Поточний баланс'),
  'ro' => array('baslik' => 'Extras de cont', 'acenta' => 'Partener – agenție de turism', 'surucu' => 'Partener – șofer', 'donem' => 'Perioada', 'hazir' => 'Întocmit', 'tumu' => 'toată perioada',
    'tarih' => 'Data', 'acik' => 'Descriere', 'ref' => 'Rezervare', 'borc' => 'Debit', 'alacak' => 'Credit', 'bakiye' => 'Sold', 'devir' => 'Sold inițial', 'son' => 'Sold final',
    'pb' => 'Moneda', 'yok' => 'Nicio operațiune în această perioadă.', 'cari' => 'Transfer – din cont (preț cu reducere)', 'indirim' => 'Reducere – plată în mașină (prețul de pe site', 'manuel' => 'Înregistrare manuală',
    'not' => 'Sold = credit − debit. Pozitiv: Antalya Airport VIP datorează partenerului; negativ: partenerul datorează către Antalya Airport VIP. Transferurile anulate nu sunt incluse.', 'sayfa' => 'Pagina', 'guncel' => 'Sold curent'),
  'cs' => array('baslik' => 'Výpis z účtu', 'acenta' => 'Partner – cestovní agentura', 'surucu' => 'Partner – řidič', 'donem' => 'Období', 'hazir' => 'Vyhotoveno', 'tumu' => 'celé období',
    'tarih' => 'Datum', 'acik' => 'Popis', 'ref' => 'Rezervace', 'borc' => 'Odečteno', 'alacak' => 'Připsáno', 'bakiye' => 'Zůstatek', 'devir' => 'Počáteční zůstatek', 'son' => 'Konečný zůstatek',
    'pb' => 'Měna', 'yok' => 'V tomto období nejsou žádné pohyby.', 'cari' => 'Transfer – z účtu (cena po slevě)', 'indirim' => 'Sleva – platba v autě (cena na webu', 'manuel' => 'Ruční zápis',
    'not' => 'Zůstatek = připsáno − odečteno. Kladný: Antalya Airport VIP dluží partnerovi; záporný: partner dluží Antalya Airport VIP. Zrušené transfery se nezapočítávají.', 'sayfa' => 'Strana', 'guncel' => 'Aktuální zůstatek'),
  'fr' => array('baslik' => 'Relevé de compte', 'acenta' => 'Partenaire – agence de voyages', 'surucu' => 'Partenaire – chauffeur', 'donem' => 'Période', 'hazir' => 'Établi le', 'tumu' => 'toute la période',
    'tarih' => 'Date', 'acik' => 'Description', 'ref' => 'Réservation', 'borc' => 'Débit', 'alacak' => 'Crédit', 'bakiye' => 'Solde', 'devir' => 'Solde initial', 'son' => 'Solde final',
    'pb' => 'Devise', 'yok' => 'Aucune opération sur cette période.', 'cari' => 'Transfert – sur compte (prix remisé)', 'indirim' => 'Remise – paiement dans le véhicule (prix du site', 'manuel' => 'Écriture manuelle',
    'not' => 'Solde = crédit − débit. Positif : Antalya Airport VIP doit cette somme au partenaire ; négatif : le partenaire la doit à Antalya Airport VIP. Les transferts annulés ne sont pas comptés.', 'sayfa' => 'Page', 'guncel' => 'Solde actuel'),
  'lt' => array('baslik' => 'Sąskaitos išrašas', 'acenta' => 'Partneris – kelionių agentūra', 'surucu' => 'Partneris – vairuotojas', 'donem' => 'Laikotarpis', 'hazir' => 'Parengta', 'tumu' => 'visas laikotarpis',
    'tarih' => 'Data', 'acik' => 'Aprašymas', 'ref' => 'Rezervacija', 'borc' => 'Nurašyta', 'alacak' => 'Įskaityta', 'bakiye' => 'Likutis', 'devir' => 'Pradinis likutis', 'son' => 'Galutinis likutis',
    'pb' => 'Valiuta', 'yok' => 'Šiuo laikotarpiu operacijų nėra.', 'cari' => 'Pervežimas – iš sąskaitos (kaina su nuolaida)', 'indirim' => 'Nuolaida – mokėjimas automobilyje (kaina svetainėje', 'manuel' => 'Rankinis įrašas',
    'not' => 'Likutis = įskaityta − nurašyta. Teigiamas: Antalya Airport VIP skolinga partneriui; neigiamas: partneris skolingas Antalya Airport VIP. Atšaukti pervežimai neskaičiuojami.', 'sayfa' => 'Puslapis', 'guncel' => 'Dabartinis likutis'),
  'sv' => array('baslik' => 'Kontoutdrag', 'acenta' => 'Partner – resebyrå', 'surucu' => 'Partner – chaufför', 'donem' => 'Period', 'hazir' => 'Skapat', 'tumu' => 'hela perioden',
    'tarih' => 'Datum', 'acik' => 'Beskrivning', 'ref' => 'Bokning', 'borc' => 'Debet', 'alacak' => 'Kredit', 'bakiye' => 'Saldo', 'devir' => 'Ingående saldo', 'son' => 'Utgående saldo',
    'pb' => 'Valuta', 'yok' => 'Inga transaktioner under perioden.', 'cari' => 'Transfer – från kontot (rabatterat pris)', 'indirim' => 'Rabatt – betalning i bilen (pris på webbplatsen', 'manuel' => 'Manuell post',
    'not' => 'Saldo = kredit − debet. Positivt: Antalya Airport VIP är skyldigt partnern pengar. Negativt: partnern är skyldig Antalya Airport VIP pengar. Avbokade transfers räknas inte med.', 'sayfa' => 'Sida', 'guncel' => 'Aktuellt saldo'),
  'hu' => array('baslik' => 'Számlakivonat', 'acenta' => 'Partner – utazási iroda', 'surucu' => 'Partner – sofőr', 'donem' => 'Időszak', 'hazir' => 'Készült', 'tumu' => 'teljes időszak',
    'tarih' => 'Dátum', 'acik' => 'Leírás', 'ref' => 'Foglalás', 'borc' => 'Tartozik', 'alacak' => 'Követel', 'bakiye' => 'Egyenleg', 'devir' => 'Nyitó egyenleg', 'son' => 'Záró egyenleg',
    'pb' => 'Pénznem', 'yok' => 'Ebben az időszakban nincs tétel.', 'cari' => 'Transzfer – számláról (kedvezményes ár)', 'indirim' => 'Kedvezmény – fizetés az autóban (ár a weboldalon', 'manuel' => 'Kézi tétel',
    'not' => 'Egyenleg = követel − tartozik. Pozitív: az Antalya Airport VIP tartozik a partnernek. Negatív: a partner tartozik az Antalya Airport VIP-nek. A lemondott transzferek nem számítanak bele.', 'sayfa' => 'Oldal', 'guncel' => 'Aktuális egyenleg'),
  'it' => array('baslik' => 'Estratto conto', 'acenta' => 'Partner – agenzia di viaggi', 'surucu' => 'Partner – autista', 'donem' => 'Periodo', 'hazir' => 'Emesso il', 'tumu' => 'intero periodo',
    'tarih' => 'Data', 'acik' => 'Descrizione', 'ref' => 'Prenotazione', 'borc' => 'Dare', 'alacak' => 'Avere', 'bakiye' => 'Saldo', 'devir' => 'Saldo iniziale', 'son' => 'Saldo finale',
    'pb' => 'Valuta', 'yok' => 'Nessun movimento in questo periodo.', 'cari' => 'Transfer – sul conto (prezzo scontato)', 'indirim' => 'Sconto – pagamento in auto (prezzo del sito', 'manuel' => 'Registrazione manuale',
    'not' => 'Saldo = avere − dare. Positivo: Antalya Airport VIP deve l’importo al partner. Negativo: il partner deve l’importo ad Antalya Airport VIP. I transfer annullati non vengono conteggiati.', 'sayfa' => 'Pagina', 'guncel' => 'Saldo attuale'));
function apd_aciklama($x, $dil = 'tr') {
  $L = APD_DIL[$dil] ?? APD_DIL['tr']; $k = (string)($x['konu'] ?? '');
  if ($k === 'cari') return $L['cari'] . ($x['aciklama'] !== '' ? apd_iki($dil) . $x['aciklama'] : '');
  if ($k === 'indirim') return $L['indirim'] . ' ' . apd_para((float)($x['site'] ?? 0), $x['pb'], $dil) . ')' . ($x['aciklama'] !== '' ? apd_iki($dil) . $x['aciklama'] : '');
  return $x['aciklama'] !== '' ? $x['aciklama'] : ($x['kaynak'] === 'manuel' ? $L['manuel'] : '');
}

// ------------------------------------------------------------ Acenta saglayicisi (Partner 2. asama)
// Transfer kaydinda $r['partner'] = {acenta (hid), acenta_ad, odeme ('cari'|'arac'), site_fiyat, indirim_oran, acenta_fiyat, pb, ...} (acenta-api.php yazar).
//   cari: acenta indirimli fiyati BORCLANIR. arac: misafir araçta soforumuze oder; indirimi acenta seçer (sahip 2026-12-29, partner.indirim_kime):
//     'acenta' (ya da alan yok): misafir site fiyatini oder, acentanin payi (site - acenta fiyati) ALACAK yazilir. 'misafir': misafir indirimli fiyati oder, pay yazilmaz.
//   Iptal edilen transfer hareket uretmez; istisna: cari isin iptal talebi alinistan APD_GEC_IPTAL_SAAT saatten az once geldiyse (partner.gec_iptal)
//   ya da sahip 'Misafir gelmedi' isaretlediyse (partner.noshow) borc kalir. Hareket tarihi = transfer tarihi.
// Aracta odemede misafirin odeyecegi tutar
function apd_misafirFiyat($p) { return round((float)((($p['odeme'] ?? '') === 'arac' && ($p['indirim_kime'] ?? '') === 'misafir') ? ($p['acenta_fiyat'] ?? 0) : ($p['site_fiyat'] ?? 0)), 2); }
const APD_GEC_IPTAL_SAAT = 12; // ucretsiz iptal: alinis saatinden bu kadar saat oncesine kadar (sahip 2026-12)
function apd_acentaHareket($hid) {
  $o = array();
  foreach (apd_tumu() as $x) {
    $p = $x['partner'] ?? null;
    if (!is_array($p) || ($p['acenta'] ?? '') !== $hid || !empty($p['fiyat_bekliyor'])) continue; // fiyat sorunuz (midibus): sahip fiyat girene kadar hareket yok
    // iptal: hareket yok; YALNIZ cari + (gec iptal talebi < APD_GEC_IPTAL_SAAT ya da misafir gelmedi) ise borc kalir (sahip 2026-12: ucret iade edilmez)
    if (($x['durum'] ?? '') === 'iptal' && !(($p['odeme'] ?? '') === 'cari' && (!empty($p['gec_iptal']) || !empty($p['noshow'])))) continue;
    $pb = apd_pbOk($p['pb'] ?? '') ? $p['pb'] : 'TRY'; $site = round((float)($p['site_fiyat'] ?? 0), 2); $af = round((float)($p['acenta_fiyat'] ?? 0), 2);
    $ay = (int)($x['ayak_toplam'] ?? 1) > 1 ? ' (' . (int)($x['ayak'] ?? 1) . '/' . (int)$x['ayak_toplam'] . ')' : '';
    $rota = av_kes1((string)($x['nereden'] ?? ''), 60) . ' → ' . av_kes1((string)($x['nereye'] ?? ''), 60);
    $id = 'o' . substr((string)$x['token'], 0, 12);
    // arac: sahip 2026-12-24 - misafir gelmez / odemezse acentaya pay yazilmaz; pay yalniz is tamamlanip (durum tamam) aracta odeme alindiysa (surucu_odeme alindi)
    if (($p['odeme'] ?? '') === 'cari' && $af > 0) $o[] = array('id' => $id, 'tarih' => (string)$x['tarih'], 'tur' => 'borc', 'tutar' => $af, 'pb' => $pb, 'aciklama' => $rota . $ay, 'ref' => (string)($x['ref'] ?? ''), 'konu' => 'cari');
    elseif (($p['odeme'] ?? '') === 'arac' && ($p['indirim_kime'] ?? '') !== 'misafir' && ($x['durum'] ?? '') === 'tamam' && ($x['surucu_odeme'] ?? '') === 'alindi' && round($site - $af, 2) > 0) $o[] = array('id' => $id, 'tarih' => (string)$x['tarih'], 'tur' => 'alacak', 'tutar' => round($site - $af, 2), 'pb' => $pb, 'aciklama' => $rota . $ay, 'ref' => (string)($x['ref'] ?? ''), 'konu' => 'indirim', 'site' => $site);
  }
  return $o;
}
apd_kaynakEkle('acenta', 'apd_acentaHareket');
// ------------------------------------------------------------ PDF (kendi kucuk yazicimiz: Type0 / CIDFontType2 / Identity-H + ToUnicode, A4)
function apd_u8($s) {
  $o = array(); $s = (string)$s; $n = strlen($s);
  for ($i = 0; $i < $n;) {
    $c = ord($s[$i]);
    if ($c < 0x80) { $o[] = $c; $i++; }
    elseif ($c >= 0xC2 && $c < 0xE0 && $i + 1 < $n) { $o[] = (($c & 0x1F) << 6) | (ord($s[$i + 1]) & 0x3F); $i += 2; }
    elseif ($c >= 0xE0 && $c < 0xF0 && $i + 2 < $n) { $o[] = (($c & 0x0F) << 12) | ((ord($s[$i + 1]) & 0x3F) << 6) | (ord($s[$i + 2]) & 0x3F); $i += 3; }
    elseif ($c >= 0xF0 && $c < 0xF5 && $i + 3 < $n) { $o[] = 63; $i += 4; }
    else { $o[] = 63; $i++; }
  }
  return $o;
}
class ApdPdf {
  public $W = 595.28; public $H = 841.89; public $F = array(); public $P = array(); public $c = -1; public $img = null; // img: array(jpeg baytlari, genislik, yukseklik)
  function resim($x, $y, $w, $h) { if ($this->img) $this->P[$this->c] .= sprintf("q %.2F 0 0 %.2F %.2F %.2F cm /Im1 Do Q\n", $w, $h, $x, $this->H - $y - $h); }
  function __construct($F) { $this->F = $F; foreach ($this->F as $k => $v) $this->F[$k]['u'] = array(); }
  function sayfa() { $this->P[] = ''; $this->c = count($this->P) - 1; }
  function g($k, $s) { $o = array(); $m = $this->F[$k]['c']; foreach (apd_u8($s) as $cp) { if ($cp === 0xA0 || $cp === 9) $cp = 32; if ($cp < 32) continue; if ($cp === 0x2212) $cp = 45; if (!isset($m[$cp])) $cp = 63; if (!isset($m[$cp])) continue; $o[] = array((int)$m[$cp], $cp); } return $o; }
  function gen($k, $s, $pt) { $w = 0; foreach ($this->g($k, $s) as $x) $w += (int)($this->F[$k]['w'][$x[0]] ?? 600); return $w * $pt / 1000; }
  function renk($c) { return sprintf('%.3F %.3F %.3F', $c[0], $c[1], $c[2]); }
  function yaz($x, $y, $k, $pt, $s, $rgb, $hiza = 'l') {
    $hex = ''; foreach ($this->g($k, $s) as $z) { $this->F[$k]['u'][$z[0]] = $z[1]; $hex .= sprintf('%04X', $z[0]); }
    if ($hex === '') return;
    if ($hiza === 'r') $x -= $this->gen($k, $s, $pt);
    $this->P[$this->c] .= sprintf("BT /%s %.2F Tf %s rg 1 0 0 1 %.2F %.2F Tm <%s> Tj ET\n", $k === 'b' ? 'F2' : 'F1', $pt, $this->renk($rgb), $x, $this->H - $y, $hex);
  }
  function kutu($x, $y, $w, $h, $rgb) { $this->P[$this->c] .= sprintf("%s rg %.2F %.2F %.2F %.2F re f\n", $this->renk($rgb), $x, $this->H - $y - $h, $w, $h); }
  function cizgi($x1, $x2, $y, $rgb, $lw) { $this->P[$this->c] .= sprintf("q %s RG %.2F w %.2F %.2F m %.2F %.2F l S Q\n", $this->renk($rgb), $lw, $x1, $this->H - $y, $x2, $this->H - $y); }
  function sar($k, $s, $pt, $max) { // kelime kelime satirlara bol
    $L = array(); $cur = '';
    foreach (preg_split('/[ \t\r\n]+/', trim((string)$s)) ?: array() as $w) { // bolunmez bosluk (U+00A0) satiri bolmez
      if ($w === '') continue; $t = $cur === '' ? $w : $cur . ' ' . $w;
      if ($this->gen($k, $t, $pt) <= $max) { $cur = $t; continue; }
      if ($cur !== '') $L[] = $cur;
      $cur = $w;
      while ($this->gen($k, $cur, $pt) > $max && av_len($cur) > 1) { $n = av_len($cur); $i = $n - 1; while ($i > 1 && $this->gen($k, av_sub($cur, $i), $pt) > $max) $i--; $L[] = av_sub($cur, $i); $cur = function_exists('mb_substr') ? mb_substr($cur, $i, null, 'UTF-8') : substr($cur, $i); }
    }
    if ($cur !== '' || !$L) $L[] = $cur;
    return $L;
  }
  function stm($d, $v) { $f = ''; if (function_exists('gzcompress')) { $z = @gzcompress($v, 6); if ($z !== false && $z !== '') { $v = $z; $f = ' /Filter /FlateDecode'; } } return '<< ' . $d . $f . ' /Length ' . strlen($v) . " >>\nstream\n" . $v . "\nendstream"; }
  function us($s) { $h = ''; foreach (apd_u8($s) as $cp) $h .= sprintf('%04X', $cp > 0xFFFF ? 63 : $cp); return '<FEFF' . $h . '>'; }
  function cikti($baslik) {
    $o = array('', ''); $ek = function ($b) use (&$o) { $o[] = $b; return count($o); }; $R = array();
    foreach ($this->F as $k => $f) {
      $u = $f['u']; ksort($u); $ad = ($k === 'b' ? 'AAVSTB' : 'AAVSTR') . '+DejaVuSans' . ($k === 'b' ? '-Bold' : '');
      $ff = $ek($this->stm('/Length1 ' . strlen($f['ttf']), $f['ttf']));
      $fd = $ek('<< /Type /FontDescriptor /FontName /' . $ad . ' /Flags 4 /FontBBox [' . implode(' ', array_map('intval', $f['bbox'])) . '] /ItalicAngle 0 /Ascent ' . (int)$f['asc'] . ' /Descent ' . (int)$f['desc'] . ' /CapHeight 729 /StemV ' . ($k === 'b' ? 150 : 80) . ' /FontFile2 ' . $ff . ' 0 R >>');
      $w = ''; foreach ($u as $gid => $cp) $w .= $gid . ' [' . (int)($f['w'][$gid] ?? 600) . '] ';
      $cid = $ek('<< /Type /Font /Subtype /CIDFontType2 /BaseFont /' . $ad . ' /CIDSystemInfo << /Registry (Adobe) /Ordering (Identity) /Supplement 0 >> /FontDescriptor ' . $fd . ' 0 R /CIDToGIDMap /Identity /DW 600 /W [' . $w . '] >>');
      $cm = "/CIDInit /ProcSet findresource begin\n12 dict begin\nbegincmap\n/CIDSystemInfo << /Registry (Adobe) /Ordering (UCS) /Supplement 0 >> def\n/CMapName /Adobe-Identity-UCS def\n/CMapType 2 def\n1 begincodespacerange\n<0000> <FFFF>\nendcodespacerange\n";
      foreach (array_chunk($u, 100, true) as $ch) { $cm .= count($ch) . " beginbfchar\n"; foreach ($ch as $gid => $cp) $cm .= sprintf("<%04X> <%04X>\n", $gid, $cp); $cm .= "endbfchar\n"; }
      $cm .= "endcmap\nCMapName currentdict /CMap defineresource pop\nend\nend";
      $tu = $ek($this->stm('', $cm));
      $R[$k] = $ek('<< /Type /Font /Subtype /Type0 /BaseFont /' . $ad . ' /Encoding /Identity-H /DescendantFonts [' . $cid . ' 0 R] /ToUnicode ' . $tu . ' 0 R >>');
    }
    $kids = array(); $xo = '';
    if ($this->img) $xo = ' /XObject << /Im1 ' . $ek('<< /Type /XObject /Subtype /Image /Width ' . (int)$this->img[1] . ' /Height ' . (int)$this->img[2] . ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' . strlen($this->img[0]) . " >>\nstream\n" . $this->img[0] . "\nendstream") . ' 0 R >>';
    foreach ($this->P as $c) { $cs = $ek($this->stm('', $c)); $kids[] = $ek('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $this->W . ' ' . $this->H . '] /Resources << /Font << /F1 ' . $R['r'] . ' 0 R /F2 ' . $R['b'] . ' 0 R >>' . $xo . ' >> /Contents ' . $cs . ' 0 R >>') . ' 0 R'; }
    $info = $ek('<< /Title ' . $this->us($baslik) . ' /Author ' . $this->us('Antalya Airport VIP') . ' /Creator ' . $this->us('Antalya Airport VIP') . ' /CreationDate (D:' . date('YmdHis') . ') >>');
    $o[0] = '<< /Type /Catalog /Pages 2 0 R >>'; $o[1] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
    $b = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n"; $off = array();
    foreach ($o as $i => $v) { $off[$i] = strlen($b); $b .= ($i + 1) . " 0 obj\n" . $v . "\nendobj\n"; }
    $x = strlen($b); $b .= "xref\n0 " . (count($o) + 1) . "\n0000000000 65535 f \n"; foreach ($off as $f) $b .= sprintf("%010d 00000 n \n", $f);
    return $b . "trailer\n<< /Size " . (count($o) + 1) . ' /Root 1 0 R /Info ' . $info . " 0 R >>\nstartxref\n" . $x . "\n%%EOF\n";
  }
}
function apd_pdfDizin() { $d = __DIR__ . '/assets/pdf'; $e = getenv('AAV_PDF_DIZIN'); if (is_string($e) && $e !== '' && is_dir($e)) $d = $e; return $d; } // ortam degiskeni yalniz yerel deneme
function apd_yaziTipi() {
  $d = apd_pdfDizin();
  $m = @json_decode((string)@file_get_contents($d . '/dejavu-map.json'), true);
  if (!is_array($m) || !isset($m['r']['c'], $m['b']['c'])) return null;
  $F = array();
  foreach (array('r', 'b') as $k) {
    $f = basename((string)($m[$k]['file'] ?? '')); $ttf = $f !== '' ? @file_get_contents($d . '/' . $f) : false;
    if ($ttf === false || $ttf === '') return null;
    $c = array(); foreach ($m[$k]['c'] as $cp => $gid) $c[(int)$cp] = (int)$gid;
    $F[$k] = array('c' => $c, 'w' => $m[$k]['w'], 'asc' => (int)$m[$k]['asc'], 'desc' => (int)$m[$k]['desc'], 'bbox' => $m[$k]['bbox'], 'ttf' => $ttf);
  }
  return $F;
}
// Ekstre PDF baytlari ya da '' (yazi tipi dosyalari yoksa). $bas/$bit: Y-m-d ya da ''.
function apd_pdfVeri($hid, $bas, $bit, $dil = 'tr') {
  $h = aph_hesap($hid); $F = apd_yaziTipi(); if (!$h || !$F) return '';
  $dil = isset(APD_DIL[$dil]) ? $dil : 'tr'; $L = APD_DIL[$dil];
  $bas = apd_tarihOk($bas) ? $bas : ''; $bit = apd_tarihOk($bit) ? $bit : ''; if ($bas !== '' && $bit !== '' && $bas > $bit) { $t = $bas; $bas = $bit; $bit = $t; }
  $TUM = apd_hareketler($hid); $pbs = array();
  foreach ($TUM as $x) $pbs[$x['pb']] = 1;
  $p = new ApdPdf($F); $Lx = 40; $Rx = $p->W - 40; $BOT = $p->H - 48;
  $MOR = array(.357, .165, .525); $KOYU = array(.133, .086, .184); $GRI = array(.38, .33, .43); $ACIK = array(.953, .933, .973); $CIZ = array(.84, .80, .88); $KIR = array(.62, .1, .08); $YES = array(.08, .4, .2);
  $tf = function ($t) { return av_tarih($t); };
  $donem = ($bas === '' && $bit === '') ? $L['tumu'] : (($bas !== '' ? $tf($bas) : '…') . ' – ' . ($bit !== '' ? $tf($bit) : '…'));
  $C = array(array($Lx, 58, 'l'), array($Lx + 58, 0, 'l'), array(0, 64, 'l'), array(0, 70, 'r'), array(0, 70, 'r'), array(0, 80, 'r')); // tarih, aciklama, ref, borc, alacak, bakiye
  $C[5][0] = $Rx; $C[4][0] = $Rx - 84; $C[3][0] = $C[4][0] - 72; $C[2][0] = $C[3][0] - 70 - 64; $C[1][1] = $C[2][0] - $C[1][0] - 8;
  $y = 0;
  $ust = function () use ($p, &$y, $Lx, $Rx, $L, $h, $dil, $donem, $MOR, $KOYU, $GRI, $CIZ) {
    $p->sayfa(); $p->kutu(0, 0, $p->W, 6, $MOR);
    $p->yaz($Lx, 40, 'b', 17, 'Antalya Airport VIP', $MOR); $p->yaz($Rx, 40, 'b', 13, $L['baslik'], $KOYU, 'r');
    $p->yaz($Lx, 58, 'r', 9, 'antalyaairportvip.com · info@antalyaairportvip.com · ' . AV_TEL_FIRMA, $GRI);
    $p->yaz($Lx, 82, 'b', 11.5, $h['ad'], $KOYU); $p->yaz($Rx, 82, 'r', 9.5, $L[$h['tip']] . ' · ' . $h['kullanici'], $GRI, 'r');
    $p->yaz($Lx, 98, 'r', 9.5, $L['donem'] . apd_iki($dil) . $donem, $KOYU); $p->yaz($Rx, 98, 'r', 9, $L['hazir'] . apd_iki($dil) . date('d.m.Y H:i') . ' · ' . $L['sayfa'] . ' ' . (count($p->P)), $GRI, 'r');
    $p->cizgi($Lx, $Rx, 108, $CIZ, .8); $y = 126;
  };
  $ust();
  $baslikSatir = function () use ($p, &$y, $C, $L, $ACIK, $KOYU) {
    $p->kutu($C[0][0] - 4, $y - 11, $C[5][0] - $C[0][0] + 8, 16, $ACIK);
    foreach (array('tarih', 'acik', 'ref', 'borc', 'alacak', 'bakiye') as $i => $k) $p->yaz($C[$i][0], $y, 'b', 8.5, $L[$k], $KOYU, $C[$i][2]);
    $y += 16;
  };
  $yer = function ($gerek) use (&$y, $BOT, $ust, $baslikSatir) { if ($y + $gerek > $BOT) { $ust(); $baslikSatir(); } };
  if (!$pbs) { $p->yaz($Lx, $y, 'r', 10, $L['yok'], $KOYU); $y += 20; }
  foreach (array('TRY', 'EUR', 'USD', 'GBP') as $pb) {
    if (!isset($pbs[$pb])) continue;
    $dev = 0.0; $don = array();
    foreach ($TUM as $x) { if ($x['pb'] !== $pb) continue; $v = $x['tur'] === 'alacak' ? $x['tutar'] : -$x['tutar']; if ($bas !== '' && $x['tarih'] < $bas) $dev += $v; elseif ($bit === '' || $x['tarih'] <= $bit) $don[] = $x; }
    $yer(70);
    $p->yaz($Lx, $y + 4, 'b', 11, $L['pb'] . apd_iki($dil) . (AV_PB[$pb] ?? $pb) . ' (' . $pb . ')', $MOR); $y += 20;
    $baslikSatir();
    $bk = round($dev, 2);
    $p->yaz($C[1][0], $y, 'r', 8.5, $L['devir'], $GRI); $p->yaz($C[5][0], $y, 'b', 8.5, apd_para($bk, $pb, $dil), $bk < 0 ? $KIR : $KOYU, 'r'); $y += 14;
    if (!$don) { $p->yaz($C[1][0], $y, 'r', 8.5, $L['yok'], $GRI); $y += 14; }
    foreach ($don as $x) {
      $bk = round($bk + ($x['tur'] === 'alacak' ? $x['tutar'] : -$x['tutar']), 2);
      $sat = $p->sar('r', apd_aciklama($x, $dil), 8.5, $C[1][1]); $yuk = 11 * count($sat) + 4;
      $yer($yuk + 4);
      $p->yaz($C[0][0], $y, 'r', 8.5, $tf($x['tarih']), $KOYU);
      foreach ($sat as $i => $s) $p->yaz($C[1][0], $y + 11 * $i, 'r', 8.5, $s, $KOYU);
      $p->yaz($C[2][0], $y, 'r', 8.5, $x['ref'], $KOYU);
      $p->yaz($C[$x['tur'] === 'borc' ? 3 : 4][0], $y, 'r', 8.5, apd_para($x['tutar'], $pb, $dil), $KOYU, 'r');
      $p->yaz($C[5][0], $y, 'b', 8.5, apd_para($bk, $pb, $dil), $bk < 0 ? $KIR : $KOYU, 'r');
      $p->cizgi($C[0][0] - 4, $C[5][0] + 4, $y + $yuk - 8, $CIZ, .4); $y += $yuk;
    }
    $yer(30);
    $p->yaz($C[1][0], $y + 4, 'b', 9.5, $L['son'] . ' (' . $pb . ')', $KOYU); $p->yaz($C[5][0], $y + 4, 'b', 10, apd_para($bk, $pb, $dil), $bk < 0 ? $KIR : $YES, 'r'); $y += 30;
  }
  $yer(50);
  foreach ($p->sar('r', $L['not'], 8.5, $Rx - $Lx) as $s) { $p->yaz($Lx, $y, 'r', 8.5, $s, $GRI); $y += 11; }
  return $p->cikti('Antalya Airport VIP – ' . $L['baslik'] . ' – ' . $h['ad']);
}
// ------------------------------------------------------------ Acenta voucher (rezervasyon onayi, misafire verilir). 10 dil. Acenta fiyati GOSTERILMEZ.
// arac: misafirin surucuye odeyecegi tutar (apd_misafirFiyat); cari: 'odendi'. Logo: sitedeki voucher'in TURSAB logosu (assets/pdf/logo.jpg, varsa).
const APD_VDIL = array(
  'tr' => array('hava' => 'Antalya Havalimanı (AYT)', 'baslik' => 'Transfer onayı (voucher)', 'ref' => 'Rezervasyon no', 'tarih' => 'Tarih', 'saatAl' => 'Alınış saati', 'saatInis' => 'Uçak iniş saati', 'kalkis' => 'Uçuş kalkış saati',
    'nereden' => 'Nereden', 'nereye' => 'Nereye', 'ucus' => 'Uçuş', 'kisi' => 'Kişi sayısı', 'arac' => 'Araç', 'misafir' => 'Misafir', 'odeme' => 'Ödeme', 'yapan' => 'Rezervasyonu yapan',
    'aref' => 'Acenta referansı', 'odendi' => 'Ödendi (ön ödemeli)', 'aracOde' => 'Araçta ödeme – misafir sürücüye öder', 'bildirilecek' => 'Araçta ödeme – tutar Antalya Airport VIP tarafından bildirilecek',
    'iletisim' => 'İletişim (7/24)', 'yon' => 'Transfer', 'midi' => 'Midibüs', 'iptal' => 'İPTAL EDİLDİ'),
  'en' => array('hava' => 'Antalya Airport (AYT)', 'baslik' => 'Transfer voucher', 'ref' => 'Booking no', 'tarih' => 'Date', 'saatAl' => 'Pick-up time', 'saatInis' => 'Flight landing time', 'kalkis' => 'Flight departure time',
    'nereden' => 'From', 'nereye' => 'To', 'ucus' => 'Flight', 'kisi' => 'Passengers', 'arac' => 'Vehicle', 'misafir' => 'Guest', 'odeme' => 'Payment', 'yapan' => 'Booked by',
    'aref' => 'Agency reference', 'odendi' => 'Paid (prepaid)', 'aracOde' => 'Pay in vehicle – the guest pays the driver', 'bildirilecek' => 'Pay in vehicle – the amount will be confirmed by Antalya Airport VIP',
    'iletisim' => 'Contact (24/7)', 'yon' => 'Transfer', 'midi' => 'Midibus', 'iptal' => 'CANCELLED'),
  'de' => array('hava' => 'Flughafen Antalya (AYT)', 'baslik' => 'Transfer-Voucher', 'ref' => 'Buchungsnummer', 'tarih' => 'Datum', 'saatAl' => 'Abholzeit', 'saatInis' => 'Landezeit', 'kalkis' => 'Abflugzeit',
    'nereden' => 'Von', 'nereye' => 'Nach', 'ucus' => 'Flug', 'kisi' => 'Personen', 'arac' => 'Fahrzeug', 'misafir' => 'Gast', 'odeme' => 'Zahlung', 'yapan' => 'Gebucht von',
    'aref' => 'Referenz der Agentur', 'odendi' => 'Bezahlt (Vorauszahlung)', 'aracOde' => 'Zahlung im Fahrzeug – der Gast zahlt beim Fahrer', 'bildirilecek' => 'Zahlung im Fahrzeug – der Betrag wird von Antalya Airport VIP mitgeteilt',
    'iletisim' => 'Kontakt (24/7)', 'yon' => 'Transfer', 'midi' => 'Midibus', 'iptal' => 'STORNIERT'),
  'ru' => array('hava' => 'Аэропорт Анталии (AYT)', 'baslik' => 'Ваучер на трансфер', 'ref' => 'Номер брони', 'tarih' => 'Дата', 'saatAl' => 'Время подачи', 'saatInis' => 'Время посадки самолёта', 'kalkis' => 'Время вылета',
    'nereden' => 'Откуда', 'nereye' => 'Куда', 'ucus' => 'Рейс', 'kisi' => 'Пассажиров', 'arac' => 'Машина', 'misafir' => 'Гость', 'odeme' => 'Оплата', 'yapan' => 'Забронировано',
    'aref' => 'Номер агентства', 'odendi' => 'Оплачено (предоплата)', 'aracOde' => 'Оплата в машине – гость платит водителю', 'bildirilecek' => 'Оплата в машине – сумму сообщит Antalya Airport VIP',
    'iletisim' => 'Контакты (24/7)', 'yon' => 'Трансфер', 'midi' => 'Микроавтобус', 'iptal' => 'ОТМЕНЕНО'),
  'pl' => array('hava' => 'Lotnisko Antalya (AYT)', 'baslik' => 'Voucher na transfer', 'ref' => 'Nr rezerwacji', 'tarih' => 'Data', 'saatAl' => 'Godzina odbioru', 'saatInis' => 'Godzina przylotu', 'kalkis' => 'Godzina odlotu',
    'nereden' => 'Skąd', 'nereye' => 'Dokąd', 'ucus' => 'Lot', 'kisi' => 'Liczba pasażerów', 'arac' => 'Pojazd', 'misafir' => 'Gość', 'odeme' => 'Płatność', 'yapan' => 'Rezerwacja przez',
    'aref' => 'Nr ref. biura', 'odendi' => 'Opłacone (przedpłata)', 'aracOde' => 'Płatność w pojeździe – gość płaci kierowcy', 'bildirilecek' => 'Płatność w pojeździe – kwotę poda Antalya Airport VIP',
    'iletisim' => 'Kontakt (24/7)', 'yon' => 'Transfer', 'midi' => 'Midibus', 'iptal' => 'ANULOWANO'),
  'nl' => array('hava' => 'Luchthaven Antalya (AYT)', 'baslik' => 'Transfervoucher', 'ref' => 'Boekingsnummer', 'tarih' => 'Datum', 'saatAl' => 'Ophaaltijd', 'saatInis' => 'Landingstijd', 'kalkis' => 'Vertrektijd vlucht',
    'nereden' => 'Van', 'nereye' => 'Naar', 'ucus' => 'Vlucht', 'kisi' => 'Aantal passagiers', 'arac' => 'Voertuig', 'misafir' => 'Gast', 'odeme' => 'Betaling', 'yapan' => 'Geboekt door',
    'aref' => 'Referentie van het reisbureau', 'odendi' => 'Betaald (vooruitbetaling)', 'aracOde' => 'Betalen in de auto – de gast betaalt de chauffeur', 'bildirilecek' => 'Betalen in de auto – Antalya Airport VIP geeft het bedrag door',
    'iletisim' => 'Contact (24/7)', 'yon' => 'Transfer', 'midi' => 'Midibus', 'iptal' => 'GEANNULEERD'),
  'uk' => array('hava' => 'Аеропорт Анталії (AYT)', 'baslik' => 'Ваучер на трансфер', 'ref' => 'Номер бронювання', 'tarih' => 'Дата', 'saatAl' => 'Час подачі', 'saatInis' => 'Час посадки', 'kalkis' => 'Час вильоту',
    'nereden' => 'Звідки', 'nereye' => 'Куди', 'ucus' => 'Рейс', 'kisi' => 'Кількість пасажирів', 'arac' => 'Авто', 'misafir' => 'Гість', 'odeme' => 'Оплата', 'yapan' => 'Заброньовано',
    'aref' => 'Номер агентства', 'odendi' => 'Оплачено (передоплата)', 'aracOde' => 'Оплата в авто – гість платить водієві', 'bildirilecek' => 'Оплата в авто – суму повідомить Antalya Airport VIP',
    'iletisim' => 'Контакти (24/7)', 'yon' => 'Трансфер', 'midi' => 'Мінібус', 'iptal' => 'СКАСОВАНО'),
  'ro' => array('hava' => 'Aeroportul Antalya (AYT)', 'baslik' => 'Voucher de transfer', 'ref' => 'Numărul rezervării', 'tarih' => 'Data', 'saatAl' => 'Ora preluării', 'saatInis' => 'Ora aterizării', 'kalkis' => 'Ora decolării',
    'nereden' => 'De unde', 'nereye' => 'Unde', 'ucus' => 'Zbor', 'kisi' => 'Număr de pasageri', 'arac' => 'Vehicul', 'misafir' => 'Client', 'odeme' => 'Plată', 'yapan' => 'Rezervat de',
    'aref' => 'Referința agenției', 'odendi' => 'Plătit (în avans)', 'aracOde' => 'Plată în mașină – clientul plătește șoferului', 'bildirilecek' => 'Plată în mașină – suma va fi comunicată de Antalya Airport VIP',
    'iletisim' => 'Contact (24/7)', 'yon' => 'Transfer', 'midi' => 'Midibus', 'iptal' => 'ANULAT'),
  'cs' => array('hava' => 'Letiště Antalya (AYT)', 'baslik' => 'Voucher na transfer', 'ref' => 'Číslo rezervace', 'tarih' => 'Datum', 'saatAl' => 'Čas vyzvednutí', 'saatInis' => 'Čas příletu', 'kalkis' => 'Čas odletu',
    'nereden' => 'Odkud', 'nereye' => 'Kam', 'ucus' => 'Let', 'kisi' => 'Počet cestujících', 'arac' => 'Vozidlo', 'misafir' => 'Host', 'odeme' => 'Platba', 'yapan' => 'Rezervoval',
    'aref' => 'Reference agentury', 'odendi' => 'Zaplaceno (předem)', 'aracOde' => 'Platba v autě – host platí řidiči', 'bildirilecek' => 'Platba v autě – částku sdělí Antalya Airport VIP',
    'iletisim' => 'Kontakt (24/7)', 'yon' => 'Transfer', 'midi' => 'Midibus', 'iptal' => 'ZRUŠENO'),
  'fr' => array('hava' => 'Aéroport d’Antalya (AYT)', 'baslik' => 'Bon de transfert (voucher)', 'ref' => 'N° de réservation', 'tarih' => 'Date', 'saatAl' => 'Heure de prise en charge', 'saatInis' => 'Heure d’arrivée du vol', 'kalkis' => 'Heure de départ du vol',
    'nereden' => 'De', 'nereye' => 'Vers', 'ucus' => 'Vol', 'kisi' => 'Nombre de passagers', 'arac' => 'Véhicule', 'misafir' => 'Client', 'odeme' => 'Paiement', 'yapan' => 'Réservé par',
    'aref' => 'Référence de l’agence', 'odendi' => 'Payé (d’avance)', 'aracOde' => 'À régler au chauffeur, dans le véhicule', 'bildirilecek' => 'Paiement dans le véhicule – le montant sera communiqué par Antalya Airport VIP',
    'iletisim' => 'Contact (24h/24)', 'yon' => 'Transfert', 'midi' => 'Midibus', 'iptal' => 'ANNULÉ'),
  'lt' => array('hava' => 'Antalijos oro uostas (AYT)', 'baslik' => 'Pervežimo vaučeris', 'ref' => 'Rezervacijos numeris', 'tarih' => 'Data', 'saatAl' => 'Paėmimo laikas', 'saatInis' => 'Atvykimo laikas', 'kalkis' => 'Išvykimo laikas',
    'nereden' => 'Iš kur', 'nereye' => 'Į kur', 'ucus' => 'Skrydis', 'kisi' => 'Keleivių skaičius', 'arac' => 'Automobilis', 'misafir' => 'Svečias', 'odeme' => 'Mokėjimas', 'yapan' => 'Rezervavo',
    'aref' => 'Agentūros užsakymo nr.', 'odendi' => 'Apmokėta (iš anksto)', 'aracOde' => 'Mokėjimas automobilyje – svečias moka vairuotojui', 'bildirilecek' => 'Mokėjimas automobilyje – sumą praneš Antalya Airport VIP',
    'iletisim' => 'Kontaktai (24/7)', 'yon' => 'Pervežimas', 'midi' => 'Midi autobusas', 'iptal' => 'ATŠAUKTA'),
  'sv' => array('hava' => 'Antalya flygplats (AYT)', 'baslik' => 'Transfervoucher', 'ref' => 'Bokningsnummer', 'tarih' => 'Datum', 'saatAl' => 'Upphämtningstid', 'saatInis' => 'Landningstid', 'kalkis' => 'Flygets avgångstid',
    'nereden' => 'Från', 'nereye' => 'Till', 'ucus' => 'Flyg', 'kisi' => 'Antal passagerare', 'arac' => 'Bil', 'misafir' => 'Gäst', 'odeme' => 'Betalning', 'yapan' => 'Bokat av',
    'aref' => 'Resebyråns referens', 'odendi' => 'Betalt (i förskott)', 'aracOde' => 'Betalning i bilen – gästen betalar till chauffören', 'bildirilecek' => 'Betalning i bilen – Antalya Airport VIP meddelar beloppet',
    'iletisim' => 'Kontakt (dygnet runt)', 'yon' => 'Transfer', 'midi' => 'Midibuss', 'iptal' => 'AVBOKAD'),
  'hu' => array('hava' => 'Antalyai repülőtér (AYT)', 'baslik' => 'Transzfervoucher', 'ref' => 'Foglalási szám', 'tarih' => 'Dátum', 'saatAl' => 'Felvétel ideje', 'saatInis' => 'Leszállás időpontja', 'kalkis' => 'Felszállás időpontja',
    'nereden' => 'Honnan', 'nereye' => 'Hová', 'ucus' => 'Járat', 'kisi' => 'Utasok száma', 'arac' => 'Autó', 'misafir' => 'Vendég', 'odeme' => 'Fizetés', 'yapan' => 'Foglalta',
    'aref' => 'Az iroda hivatkozási száma', 'odendi' => 'Fizetve (előre)', 'aracOde' => 'Fizetés az autóban – a vendég a sofőrnek fizet', 'bildirilecek' => 'Fizetés az autóban – az összeget az Antalya Airport VIP közli',
    'iletisim' => 'Kapcsolat (éjjel-nappal)', 'yon' => 'Transzfer', 'midi' => 'Midibusz', 'iptal' => 'LEMONDVA'),
  'it' => array('hava' => 'Aeroporto di Antalya (AYT)', 'baslik' => 'Voucher del transfer', 'ref' => 'Numero di prenotazione', 'tarih' => 'Data', 'saatAl' => 'Ora di partenza', 'saatInis' => 'Ora di atterraggio', 'kalkis' => 'Ora di decollo',
    'nereden' => 'Da', 'nereye' => 'A', 'ucus' => 'Volo', 'kisi' => 'Passeggeri', 'arac' => 'Veicolo', 'misafir' => 'Ospite', 'odeme' => 'Pagamento', 'yapan' => 'Prenotato da',
    'aref' => 'Riferimento dell’agenzia', 'odendi' => 'Pagato (in anticipo)', 'aracOde' => 'Pagamento in auto – l’ospite paga all’autista', 'bildirilecek' => 'Pagamento in auto – l’importo sarà comunicato da Antalya Airport VIP',
    'iletisim' => 'Contatti (24 ore su 24)', 'yon' => 'Transfer', 'midi' => 'Midibus', 'iptal' => 'ANNULLATO'));
// $x: transfer kaydi (partner isareti olan). Doner: PDF baytlari ya da '' (yazi tipi yoksa)
function apd_voucherVeri($x, $dil = 'en') {
  $F = apd_yaziTipi(); $p = is_array($x['partner'] ?? null) ? $x['partner'] : null; if (!$F || !$p) return '';
  $dil = isset(APD_VDIL[$dil]) ? $dil : 'en'; $L = APD_VDIL[$dil];
  $pdf = new ApdPdf($F); $d = apd_pdfDizin(); $jpg = @file_get_contents($d . '/logo.jpg'); $gi = $jpg ? @getimagesize($d . '/logo.jpg') : false;
  if ($jpg && $gi && (int)$gi[2] === 2) $pdf->img = array($jpg, (int)$gi[0], (int)$gi[1]);
  $Lx = 48; $Rx = $pdf->W - 48; $MOR = array(.357, .165, .525); $KOYU = array(.133, .086, .184); $GRI = array(.38, .33, .43); $ACIK = array(.953, .933, .973); $CIZ = array(.84, .80, .88); $KIR = array(.62, .1, .08);
  $pdf->sayfa(); $pdf->kutu(0, 0, $pdf->W, 6, $MOR);
  $pdf->yaz($Lx, 50, 'b', 20, 'Antalya Airport VIP', $MOR);
  $pdf->yaz($Lx, 68, 'r', 9.5, 'TÜRSAB No 13848 · antalyaairportvip.com', $GRI);
  if ($pdf->img) { $lw = 120; $lh = round($lw * $pdf->img[2] / max(1, $pdf->img[1]), 2); $pdf->resim($Rx - $lw, 24, $lw, $lh); }
  $pdf->yaz($Lx, 106, 'b', 15, $L['baslik'], $KOYU);
  $ref = (string)($x['ref'] ?? '') . ((int)($x['ayak_toplam'] ?? 1) > 1 ? ' (' . (int)($x['ayak'] ?? 1) . '/' . (int)$x['ayak_toplam'] . ')' : '');
  $pdf->yaz($Rx, 106, 'b', 13, $ref, $MOR, 'r');
  $y = 122;
  if (($x['durum'] ?? '') === 'iptal') { $pdf->kutu($Lx, $y, $Rx - $Lx, 24, array(.99, .89, .87)); $pdf->yaz($Lx + 10, $y + 16, 'b', 12, $L['iptal'], $KIR); $y += 34; }
  $gelis = ($x['yon'] ?? '') === 'gelis';
  $arac = ($x['arac_turu'] ?? '') === 'midi' ? $L['midi'] : (AV_ARAC[$x['arac_turu'] ?? ''] ?? '');
  $pb = apd_pbOk($p['pb'] ?? '') ? $p['pb'] : 'TRY';
  if (($p['odeme'] ?? '') === 'cari') $od = $L['odendi'];
  else $od = !empty($p['fiyat_bekliyor']) || !((float)($p['site_fiyat'] ?? 0) > 0) ? $L['bildirilecek'] : $L['aracOde'] . apd_iki($dil) . str_replace(' ', "\u{00A0}", apd_para(apd_misafirFiyat($p), $pb, $dil)); // tutar ile para birimi ayrilmaz
  $S = array(array($L['ref'], $ref), array($L['tarih'], av_tarih((string)($x['tarih'] ?? ''))));
  if ((string)($x['saat'] ?? '') !== '') $S[] = array($gelis ? $L['saatInis'] : $L['saatAl'], (string)$x['saat']);
  if ((string)($x['ucus_saat'] ?? '') !== '' && !$gelis) $S[] = array($L['kalkis'], (string)$x['ucus_saat']);
  $yer = function ($s) use ($L) { return $s === APD_VDIL['tr']['hava'] ? $L['hava'] : (string)$s; }; // kayitta havalimani hep Turkce adiyla durur
  $S[] = array($L['nereden'], $yer($x['nereden'] ?? '')); $S[] = array($L['nereye'], $yer($x['nereye'] ?? ''));
  if (trim((string)($x['ucus_no'] ?? '')) !== '') $S[] = array($L['ucus'], (string)$x['ucus_no']);
  $S[] = array($L['kisi'], (string)(int)($x['kisi'] ?? 0)); $S[] = array($L['arac'], $arac); $S[] = array($L['misafir'], (string)($x['misafir'] ?? ''));
  $S[] = array($L['odeme'], $od);
  $S[] = array($L['yapan'], (string)($p['acenta_ad'] ?? ''));
  if ((string)($p['acenta_ref'] ?? '') !== '') $S[] = array($L['aref'], (string)$p['acenta_ref']);
  $c2 = $Lx + 172; $gw = $Rx - $c2;
  foreach ($S as $i => $r) {
    $kal = $i === 0 || $r[0] === $L['odeme'] ? 'b' : 'r'; $sat = $pdf->sar($kal, $r[1], 10.5, $gw - 4); $h = 14 * count($sat) + 10;
    if ($i % 2 === 0) $pdf->kutu($Lx, $y, $Rx - $Lx, $h, $ACIK);
    $pdf->yaz($Lx + 8, $y + 15, 'b', 9.5, $r[0], $GRI);
    foreach ($sat as $k => $t) $pdf->yaz($c2, $y + 15 + 14 * $k, $kal, 10.5, $t, $KOYU);
    $y += $h;
  }
  $pdf->cizgi($Lx, $Rx, $y + 14, $CIZ, .8); $y += 34;
  $pdf->yaz($Lx, $y, 'b', 10.5, $L['iletisim'], $KOYU); $y += 16;
  $pdf->yaz($Lx, $y, 'r', 10, 'Tel / WhatsApp: ' . AV_TEL_FIRMA . ' · info@antalyaairportvip.com · antalyaairportvip.com', $KOYU);
  return $pdf->cikti('Antalya Airport VIP – ' . $L['baslik'] . ' – ' . (string)($x['ref'] ?? ''));
}
// Ekstreyi tarayiciya gonderir (cikmaz; cagiran exit eder). Doner: true/false
function apd_pdf($hid, $bas, $bit, $dil = 'tr') {
  $v = apd_pdfVeri($hid, $bas, $bit, $dil); if ($v === '') return false;
  $h = aph_hesap($hid);
  while (ob_get_level()) @ob_end_clean();
  header('Content-Type: application/pdf');
  header('Content-Disposition: inline; filename="ekstre-' . preg_replace('/[^a-z0-9]/', '', (string)$h['kullanici']) . '-' . date('Ymd') . '.pdf"');
  header('Content-Length: ' . strlen($v));
  header('Cache-Control: private, no-store, max-age=0');
  header('X-Content-Type-Options: nosniff');
  header('X-Robots-Tag: noindex, nofollow');
  echo $v;
  return true;
}
// Acenta indirim orani (TUM acentalar icin tek oran, %; sahip Partner Yonetim > Acenta Muhasebe'de girer). Girilmediyse 0 (uydurma deger yok).
// aav-veri/partner/acenta-ayar.json {indirim_oran, islemler[]}. Oran rezervasyon aninda kayda yazilir; sonradan degismesi eski isleri etkilemez.
function apd_acentaAyarYol() { $d = apa_dir(); return $d !== '' ? $d . '/acenta-ayar.json' : ''; }
function apd_acentaOran() { $y = apd_acentaAyarYol(); $a = $y !== '' ? av_oku($y) : null; $o = is_array($a) ? (float)($a['indirim_oran'] ?? 0) : 0.0; return ($o >= 0 && $o < 100) ? round($o, 2) : 0.0; }
function apd_acentaOranYaz($oran) {
  $oran = round((float)$oran, 2); if ($oran < 0 || $oran >= 100) return false;
  $y = apd_acentaAyarYol(); if ($y === '') return false;
  $K = apa_kilit($y); $a = av_oku($y); if (!is_array($a)) $a = array('indirim_oran' => 0, 'islemler' => array());
  $eski = (float)($a['indirim_oran'] ?? 0); $a['indirim_oran'] = $oran;
  if ($eski != $oran) apa_iz($a, 'Acenta indirim oranı', '%' . $eski, '%' . $oran);
  $ok = av_yaz($y, $a); apa_kilitBirak($K);
  return $ok;
}
// Acenta fiyati = site fiyati x (100 - oran) / 100. Site fiyati secilen para birimindedir (dovizde sitedeki gibi 5'in katina yukari yuvarlanmis).
// Yuvarlama: TL kurus hassasiyetinde (2 hane); EUR/USD/GBP tam birime (yarim yukari), ornek 45 EUR %10 -> 40,50 -> 41 EUR.
function apd_acentaFiyat($site, $oran, $pb = 'TRY') { $v = (float)$site * (100 - (float)$oran) / 100; return $pb === 'TRY' ? round($v, 2) : (float)round($v, 0); }
