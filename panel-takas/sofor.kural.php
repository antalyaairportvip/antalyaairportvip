<?php
// Is takasi (2027-01-01): takasla verilen iste surucu sayfasinda "kalan bakiyeyi hesaba gonderin" + IBAN notu cikmaz (parayi isi yapan alir). Diger islerde hicbir sey DEGISMEZ.
return array(
array('eski' => <<<'KURAL'
if ($hak !== '') $odemeHtml .=
KURAL,
'yeni' => <<<'KURAL'
if (is_file(__DIR__ . '/aav-cari.php')) require_once __DIR__ . '/aav-cari.php'; // takasi da o yukler; acentanin yeni adi ve farkli yazimi icin gerekli
$takas = function_exists('atk_yapanOrtak') && atk_yapanOrtak($r); // iş takası (panel-takas 2027-01-01): parayı işi yapan alır; hak ediş ve bize gönderilecek tutar yok
if (!$takas && $hak !== '') $odemeHtml .=
KURAL),
array('eski' => <<<'KURAL'
if (!$iptal && $odeme === 'arac' && ($tg['tutar'] ?? '') !== '' && sf_sayi($tg['tutar']) > 0) {
KURAL,
'yeni' => <<<'KURAL'
if (!$takas && !$iptal && $odeme === 'arac' && ($tg['tutar'] ?? '') !== '' && sf_sayi($tg['tutar']) > 0) {
KURAL),
);
