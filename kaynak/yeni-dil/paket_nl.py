"""Felemenkçe metin paketi (Hollanda + Belçika). Bölge metinleri bolge_nl.txt, ana sayfa ana_nl.txt (okuyan: oku.py)"""
import oku
AD='Nederlands'; DIGER='Andere talen'; OG='nl_NL'
D=oku.ana('nl',lambda b:f'Transfer luchthaven Antalya – {b}',lambda b:f'{b} – transfer vanaf luchthaven Antalya, prijs',lambda b:f'Transfer {b}')
BOLGE=dict(zip(oku.KODLAR,oku.MARKA)); B=oku.bolge('nl',lambda a:f'naar {a}',lambda a:f'in {a}')
adres=lambda k:f'/nl/transfer-luchthaven-antalya-{k}.html'
LISTE='/nl/populaire-transfers.html'
HAVA_MENU='Luchthaven'; MERKEZ_MENU='centrum Antalya'; ANAMENU='Hoofdmenu'; ANASAYFA='Home'; TRANSFERLER='Transfers'
GRUP=['Antalya en omgeving','Belek en Manavgat','Kemer en omgeving','Alanya en omgeving']
TUM='Alle transfergebieden'; FIYAT='Prijzen'; NEDEN='Waarom wij'; C_NEDEN='waarom'; SSS='Vragen'; ILETISIM='Contact'; C_ILET='contact'; REZ='Boeken'
IPTAL='Annuleringsvoorwaarden (EN)'; GIZLI='Privacy en cookies (EN)'; UYG='App installeren'; DAHA='MEER BESTEMMINGEN'; FOTOG='Foto'
# --- bölge sayfaları
POP='Populaire transfers'; HIZMET='Luchthaventransfer'; TEK=['1–3 passagiers, enkele reis','4–6 passagiers, enkele reis','7–11 passagiers (Sprinter), enkele reis']
YAKIN='In de buurt'; OTELLER='hotels'; VITO='Privétransfer met een Mercedes Vito'; KIRINTI='Kruimelpad'
MESAFE='Afstand'; MESAFE2='Afstand vanaf de luchthaven'; SURE='Geschatte reistijd'; Y13='1–3 passagiers'; Y46='4–6 passagiers'; Y1346='1–3 / 4–6 passagiers'
REZ_SIMDI='Nu boeken'; WAYAZ='Stuur een WhatsApp'; CT='Boek uw transfer'; C1='Boeken'; GEZ='Bezienswaardigheden in de omgeving'; SURE_H='Reistijd en afstand'
HNOT='De namen van hotels noemen we alleen om de ligging aan te geven; we zijn niet officieel aan deze hotels verbonden. Staat uw hotel er niet bij, vul dan de naam of het adres in het formulier in bij ‘Naar (bestemming)’.'
DAKIKA='Boeken via het formulier hierboven duurt een paar minuten.'; TH=['Passagiers','Enkele reis','Heen en terug (2 transfers)']
TD=['1–3 passagiers (Mercedes Vito)','4–6 passagiers (Mercedes Vito)','7–11 passagiers (Mercedes Sprinter)']
SSS_H='Veelgestelde vragen'; YAKIN_H='Transfers in de buurt'; ONEMLI='Belangrijkste informatie'; KISACA='In het kort'; BOLGE_DT='Gebied'; ODEME='Betaling'; ODEME2='Bij de chauffeur in de auto'
KISACA_AD=lambda ad:f'{ad} in het kort'
IY=lambda k,g:'Transfer centrum Antalya' if k=='centrum' else f"Transfer {g['ad']}"
h1=lambda g:f"Transfer van luchthaven Antalya {g['do']}"
FOTO={'alanya':'Alanya – de Rode Toren en de kasteelmuren boven de baai','avsallar':'Het zandstrand van Avsallar','belek':'Belek – themapark The Land of Legends','kemer':'Kemer – de klokkentoren en het Taurusgebergte','kundu':'Kundu – hotels en strand vanuit de lucht','lara':'Strand en hotels in Lara','side':'Side – de ruïnes van de Tempel van Apollo bij zonsondergang','centrum':'Antalya – de oude haven in Kaleiçi'}
def metin(k,g,c,km,dk,a,b6,sp,a2,ca,fark):
    do,w=g['do'],g['w']; mrk=k=='centrum'
    TIT=f"Transfer luchthaven Antalya {do} – prijs en reistijd"
    if len(TIT)>62: TIT=f"Transfer luchthaven Antalya {do}"
    if mrk: TIT='Transfer luchthaven Antalya naar het centrum – prijs en tijd'
    DES=f'Privétransfer van vliegveld Antalya {do}: {km} km, ca. {dk} min. Vaste prijs per voertuig, gratis ontvangst, betalen bij de chauffeur. TÜRSAB 13848.'
    if len(DES)>160: DES=DES.replace(' TÜRSAB 13848.','')
    cev='Ja.' if fark==0 else 'Bijna.' if fark<=150 else 'Nee.'
    cc=(f'Voor 1–3 passagiers kost een enkele reis naar beide bestemmingen {a}.' if fark==0 else f"Voor 1–3 passagiers kost een enkele reis {a} {do} en {ca} {c['do']}.")
    FAQ=[(f'Hoeveel kost een transfer van luchthaven Antalya {do}?',f'Een enkele reis {do} kost {a} voor 1–3 passagiers, {b6} voor 4–6 passagiers en {sp} voor 7–11 passagiers (Mercedes Sprinter). De prijs geldt voor het hele voertuig en is in beide richtingen gelijk; afhankelijk van het exacte adres kan hij iets afwijken. In het formulier ziet u de prijs ook in euro’s.'),
    (f'Hoe lang duurt de rit van het vliegveld van Antalya {do}?',f'De route is ongeveer {km} km lang en de rit duurt naar schatting {dk} minuten. De reistijd hangt af van het verkeer, het seizoen en het weer.'),
    (f"Kost een transfer {do} evenveel als {c['do']}?",f'{cev} {cc} De prijs hangt af van de afstand tussen de luchthaven en uw adres; het exacte bedrag ziet u zodra u het adres in het formulier kiest.'),
    ('Kan ik heen en terug meteen samen boeken?',f'Ja, vink in het formulier ‘Heen en terug’ aan. Het zijn twee aparte transfers en elke rit betaalt u op de dag zelf bij de chauffeur. Voor 1–3 passagiers kost heen en terug {do} samen {a2}.'),
    (f'Hoe boek ik een transfer {do}?','Vul bij ‘Van (ophaalpunt)’ en ‘Naar (bestemming)’ de luchthaven en uw hotel of adres in en kies ze uit de lijst; de prijs verschijnt meteen. Vul daarna uw gegevens in en verstuur het formulier. Uw boekingsbon (PDF) ontvangt u per e-mail.'),
    ('Wat als mijn hotel of adres niet in de lijst staat?','Vul de naam van de straat, de wijk of een bekende plek in de buurt in en kies die uit de lijst. We berekenen de prijs voor die locatie. Het huisnummer of de naam van de villa vult u in bij de adresgegevens; zo nodig vragen we u via WhatsApp om uw locatie.'),
    ('Wat als mijn vlucht vertraging heeft of mijn plannen veranderen?','De landingstijd volgen we via uw vluchtnummer en bij vertraging wachten we gratis. Annuleert u minstens 24 uur voor de transfer, dan krijgt u het betaalde bedrag volledig terug; bij minder dan 24 uur 50%. Bij annulering minder dan 4 uur van tevoren of als u niet komt opdagen, is er geen terugbetaling. Laat ons een wijziging of annulering zo snel mogelijk weten via WhatsApp.')]
    return dict(tit=TIT,des=DES,faq=FAQ,h1=h1(g),h2='Privétransfer van vliegveld Antalya naar het centrum' if mrk else f"Privétransfer van vliegveld Antalya {do}",
     otel=(f'Naar welke hotels {w} rijden we?',f'We brengen gasten van luchthaven Antalya naar hotels {w} en ook naar appartementen, pensions en privéadressen. Hieronder ziet u voorbeelden; niet elk hotel in de omgeving staat in de lijst.'),
     adres=(f'Naar elk adres {w}',f'We brengen gasten van luchthaven Antalya naar hotels, huizen en appartementen {w}. Vul in het formulier de naam van het hotel, het wooncomplex of de straat in. Hieronder ziet u voorbeelden van hotels in plaatsen in de buurt.'),
     fig=f"{g['ad']}, ongeveer {dk} minuten rijden vanaf luchthaven Antalya",vito=f'Mercedes Vito – privétransfer van luchthaven Antalya {do}',
     giris=f'Antalya Airport VIP brengt u met een privéauto van luchthaven Antalya (AYT) {do} en weer terug. Het voertuig is alleen voor u gereserveerd: er stappen geen onbekenden in en we stoppen niet bij andere hotels.',
     sure=f'Van luchthaven Antalya {do} is het ongeveer <strong>{km} km</strong> en de rit duurt naar schatting <strong>{dk} minuten</strong>. De reistijd hangt af van het verkeer, het seizoen en het weer.',
     fiyat_h=f'Transferprijzen {do}',tablo='De prijzen gelden voor het hele voertuig en zijn gelijk van de luchthaven naar het hotel en van het hotel naar de luchthaven. '+('De tabel toont de prijzen tot het stadscentrum' if mrk else f"De tabel toont de prijzen tot het centrum van {g['ad']}")+'; het formulier berekent het exacte bedrag voor uw adres. Elke transfer betaalt u bij de chauffeur in de auto.')
# --- liste sayfası
LTIT='Transfers vanaf luchthaven Antalya – prijzen naar 48 plaatsen'
LDES='Privétransfers vanaf luchthaven Antalya naar Lara, Belek, Kemer, Side, Alanya, Kaş en meer: 48 gebieden met afstand, reistijd en prijs per voertuig.'
LGRUP={'Antalya City Centre and Surroundings':'Antalya – centrum en omgeving','Belek and Serik':'Belek en Serik','Kemer and Surroundings':'Kemer en omgeving','Taurus Mountains and Highland Towns':'Plaatsen in het Taurusgebergte',
 'Side and Manavgat':'Side en Manavgat','Alanya and Surroundings':'Alanya en omgeving','Lycian Coast – from Olympos to Kaş':'Lycische kust – van Olympos tot Kaş'}
LAD='Transfers vanaf luchthaven Antalya'; LH1='Populaire transfers vanaf luchthaven Antalya'
LLEAD='Privétransfers tussen luchthaven Antalya (AYT) en 48 gebieden, van Lara tot Alanya en van Kemer tot Kaş. Kies een plaats en bekijk de afstand, de geschatte reistijd, de prijzen en de hotels.'
LMETIN='''<h2>Waar hangt de prijs van een transfer van af?</h2>
<p>We berekenen de prijs op basis van de werkelijke afstand tussen de luchthaven en uw adres. Op de bochtige wegen richting Kemer en in de bergen komt daar een kleine toeslag per afstand bij; die is al in de getoonde prijzen verwerkt. De prijzen op de kaarten gelden tot het centrum van de plaats, apart voor 1–3 en 4–6 passagiers; groepen van 7–11 personen reizen in een Mercedes Sprinter. Van de luchthaven naar het hotel en van het hotel naar de luchthaven betaalt u hetzelfde.</p>
<p>Heen en terug zijn twee aparte transfers, die u elk op de dag zelf bij de chauffeur betaalt. Heeft uw vlucht vertraging, dan wachten we gratis.</p>
<h2>Hoe zie ik de prijs voor mijn adres?</h2>
<p>Vul in het formulier bij ‘Van (ophaalpunt)’ en ‘Naar (bestemming)’ de luchthaven en de naam van uw hotel, wooncomplex of wijk in en kies ze uit de lijst; de exacte prijs verschijnt meteen. Zo bekijkt u ook de prijs van een rit tussen twee plaatsen, bijvoorbeeld van Lara naar Kemer. Staat uw adres niet in de lijst, vul dan de naam van de straat, de wijk of het dorp in.</p>
<p>Reistijden en afstanden zijn een schatting en hangen af van het verkeer, het seizoen en het weer.</p>'''
