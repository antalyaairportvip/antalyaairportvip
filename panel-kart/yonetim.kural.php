<?php
// yonetim.php (sahibin istegi 2027-01-02): telefonda kart gorunumunde islem dugmeleri (Duzenle, Onay, Tur, UETDS, Teyit, WhatsApp) tek siraya sigmayip sagdan tasiyordu; 3 + 3 esit boy, iki sira olur.
// Yalniz dar ekran stili; dugmelerin isi, tablo gorunumu, genis ekran, kayitlar ve hesaplar DEGISMEZ.
return array(
array('eski' => <<<'KURAL'
.sag{grid-column:1/-1;flex-direction:row}.sag .btn{flex:1}}
KURAL,
'yeni' => <<<'KURAL'
.sag{grid-column:1/-1;display:grid;grid-template-columns:repeat(3,minmax(0,1fr))}.sag .btn{padding:9px 4px;white-space:nowrap}}
KURAL),
);
