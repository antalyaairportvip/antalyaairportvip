"""İsveççe metin paketi. Bölge metinleri bolge_sv.txt, ana sayfa ana_sv.txt (okuyan: oku.py). Misafire "du" denir."""
import oku
AD='Svenska'; DIGER='Fler språk'; OG='sv_SE'
D=oku.ana('sv',lambda b:f'Transfer Antalya flygplats – {b}',lambda b:f'{b} – transfer från Antalya flygplats, pris',lambda b:f'Transfer {b}')
BOLGE=dict(zip(oku.KODLAR,oku.MARKA)); B=oku.bolge('sv',lambda a:f'till {a}',lambda a:f'i {a}')
adres=lambda k:f'/sv/transfer-antalya-flygplats-{k}.html'
LISTE='/sv/populara-transfers.html'
HAVA_MENU='Flygplatsen'; MERKEZ_MENU='Antalya centrum'; ANAMENU='Huvudmeny'; ANASAYFA='Hem'; TRANSFERLER='Transfers'
GRUP=['Antalya med omnejd','Belek och Manavgat','Kemer med omnejd','Alanya med omnejd']
TUM='Alla transferområden'; FIYAT='Priser'; NEDEN='Varför oss'; C_NEDEN='varfor'; SSS='Frågor'; ILETISIM='Kontakt'; C_ILET='kontakt'; REZ='Boka'
IPTAL='Avbokningsvillkor (EN)'; GIZLI='Integritet och cookies (EN)'; UYG='Installera appen'; DAHA='FLER RESMÅL'; FOTOG='Foto'
# --- bölge sayfaları
POP='Populära transfers'; HIZMET='Flygplatstransfer'; TEK=['1–3 passagerare, enkel resa','4–6 passagerare, enkel resa','7–11 passagerare (Sprinter), enkel resa']
YAKIN='I närheten'; OTELLER='hotell'; VITO='Privat transfer med Mercedes Vito'; KIRINTI='Sökväg'
MESAFE='Avstånd'; MESAFE2='Avstånd från flygplatsen'; SURE='Uppskattad restid'; Y13='1–3 passagerare'; Y46='4–6 passagerare'; Y1346='1–3 / 4–6 passagerare'
REZ_SIMDI='Boka nu'; WAYAZ='Skriv på WhatsApp'; CT='Boka din transfer'; C1='Boka'; GEZ='Sevärdheter i närheten'; SURE_H='Restid och avstånd'
HNOT='Vi nämner hotellnamnen bara för att visa läget och har inget officiellt samarbete med hotellen. Saknas ditt hotell skriver du namnet eller adressen i formuläret under ”Till (resmål)”.'
DAKIKA='Det tar några minuter att boka via formuläret ovan.'; TH=['Passagerare','Enkel resa','Tur och retur (2 transfers)']
TD=['1–3 passagerare (Mercedes Vito)','4–6 passagerare (Mercedes Vito)','7–11 passagerare (Mercedes Sprinter)']
SSS_H='Vanliga frågor'; YAKIN_H='Transfers i närheten'; ONEMLI='Det viktigaste'; KISACA='Kort om orten'; BOLGE_DT='Område'; ODEME='Betalning'; ODEME2='Till chauffören i bilen'
KISACA_AD=lambda ad:f'Kort om {ad}'
IY=lambda k,g:'Transfer Antalya centrum' if k=='centrum' else f"Transfer {g['ad']}"
h1=lambda g:f"Transfer från Antalya flygplats {g['do']}"
FOTO={'alanya':'Alanya – Röda tornet och borgmurarna ovanför bukten','avsallar':'Sandstranden i Avsallar','belek':'Belek – nöjesparken The Land of Legends','kemer':'Kemer – klocktornet och Taurusbergen','kundu':'Kundu – hotell och strand från luften','lara':'Strand och hotell i Lara','side':'Side – Apollontemplets ruiner i solnedgången','centrum':'Antalya – den gamla hamnen i Kaleiçi'}
def metin(k,g,c,km,dk,a,b6,sp,a2,ca,fark):
    do,w=g['do'],g['w']; mrk=k=='centrum'
    TIT=f"Transfer Antalya flygplats {do} – pris och restid"
    if len(TIT)>62: TIT=f"Transfer Antalya flygplats {do}"
    if mrk: TIT='Transfer Antalya flygplats till centrum – pris och restid'
    DES=f'Privat transfer från Antalya flygplats {do}: {km} km, cirka {dk} min. Fast pris per bil, gratis möte och betalning till chauffören. TÜRSAB 13848.'
    if len(DES)>160: DES=DES.replace(' TÜRSAB 13848.','')
    cev='Ja.' if fark==0 else 'Nästan.' if fark<=150 else 'Nej.'
    cc=(f'För 1–3 passagerare kostar en enkel resa till båda orterna {a}.' if fark==0 else f"För 1–3 passagerare kostar en enkel resa {a} {do} och {ca} {c['do']}.")
    FAQ=[(f'Vad kostar en transfer från Antalya flygplats {do}?',f'En enkel resa {do} kostar {a} för 1–3 passagerare, {b6} för 4–6 passagerare och {sp} för 7–11 passagerare (Mercedes Sprinter). Priset gäller hela bilen och är detsamma åt båda hållen. Det kan skilja lite beroende på den exakta adressen. I formuläret ser du även priset i euro.'),
    (f'Hur lång tid tar resan från Antalya flygplats {do}?',f'Vägen är ungefär {km} km lång och resan tar uppskattningsvis {dk} minuter. Restiden beror på trafiken, säsongen och vädret.'),
    (f"Kostar en transfer {do} lika mycket som {c['do']}?",f'{cev} {cc} Priset beror på avståndet mellan flygplatsen och din adress. Det exakta beloppet ser du när du väljer adressen i formuläret.'),
    ('Kan jag boka tur och retur på en gång?',f'Ja, kryssa i ”Tur och retur” i formuläret. Det är två separata transfers, och du betalar varje resa till chauffören samma dag som du åker. För 1–3 passagerare kostar tur och retur {do} sammanlagt {a2}.'),
    (f'Hur bokar jag en transfer {do}?','Skriv flygplatsen och ditt hotell eller din adress i fälten ”Från (upphämtningsplats)” och ”Till (resmål)” och välj dem i listan, så visas priset direkt. Fyll sedan i dina uppgifter och skicka formuläret. Du får din voucher (PDF) via e-post.'),
    ('Vad gör jag om mitt hotell eller min adress inte finns i listan?','Skriv namnet på gatan, stadsdelen eller en känd plats i närheten och välj den i listan. Vi räknar ut priset för den platsen. Husnumret eller villans namn fyller du i bland adressuppgifterna. Vid behov ber vi om din position på WhatsApp.'),
    ('Vad händer om mitt flyg är försenat eller mina planer ändras?','Vi följer landningstiden via ditt flightnummer och väntar gratis om flyget är försenat. Avbokar du minst 24 timmar före transfern får du tillbaka hela det betalda beloppet, och vid mindre än 24 timmar 50 %. Avbokar du mindre än 4 timmar före eller inte dyker upp får du inga pengar tillbaka. Meddela oss ändringar och avbokningar så snart som möjligt på WhatsApp.')]
    return dict(tit=TIT,des=DES,faq=FAQ,h1=h1(g),h2=f"Privat transfer från Antalya flygplats {'till centrum' if mrk else do}",
     otel=(f'Vilka hotell {w} kör vi till?',f'Vi kör gäster från Antalya flygplats till hotell {w} och även till lägenheter, pensionat och privata adresser. Nedan ser du några exempel. Alla hotell i området finns inte med i listan.'),
     adres=(f'Till alla adresser {w}',f'Vi kör gäster från Antalya flygplats till hotell, hus och lägenheter {w}. Skriv hotellets, bostadsområdets eller gatans namn i formuläret. Nedan ser du exempel på hotell på orter i närheten.'),
     fig=f"{g['ad']}, ungefär {dk} minuter med bil från Antalya flygplats",vito=f'Mercedes Vito – privat transfer från Antalya flygplats {do}',
     giris=f'Antalya Airport VIP kör dig i privat bil från Antalya flygplats (AYT) {do} och tillbaka igen. Bilen är bokad bara för dig: inga främmande passagerare kliver på, och vi stannar inte vid andra hotell.',
     sure=f'Från Antalya flygplats {do} är det ungefär <strong>{km} km</strong>, och resan tar uppskattningsvis <strong>{dk} minuter</strong>. Restiden beror på trafiken, säsongen och vädret.',
     fiyat_h=f'Transferpriser {do}',tablo='Priserna gäller hela bilen och är desamma från flygplatsen till hotellet och från hotellet till flygplatsen. '+('Tabellen visar priserna till stadens centrum' if mrk else f"Tabellen visar priserna till centrum i {g['ad']}")+'. Formuläret räknar ut det exakta beloppet för din adress. Du betalar varje transfer till chauffören i bilen.')
# --- liste sayfası
LTIT='Transfers från Antalya flygplats – priser till 48 orter'
LDES='Privata transfers från Antalya flygplats till Lara, Belek, Kemer, Side, Alanya, Kaş och fler orter: 48 områden med avstånd, restid och pris per bil.'
LGRUP={'Antalya City Centre and Surroundings':'Antalya – centrum med omnejd','Belek and Serik':'Belek och Serik','Kemer and Surroundings':'Kemer med omnejd','Taurus Mountains and Highland Towns':'Orter i Taurusbergen',
 'Side and Manavgat':'Side och Manavgat','Alanya and Surroundings':'Alanya med omnejd','Lycian Coast – from Olympos to Kaş':'Lykiska kusten – från Olympos till Kaş'}
LAD='Transfers från Antalya flygplats'; LH1='Populära transfers från Antalya flygplats'
LLEAD='Privata transfers mellan Antalya flygplats (AYT) och 48 områden, från Lara till Alanya och från Kemer till Kaş. Välj en ort och se avstånd, uppskattad restid, priser och hotell.'
LMETIN='''<h2>Vad beror priset på en transfer på?</h2>
<p>Vi räknar ut priset efter det verkliga avståndet mellan flygplatsen och din adress. På de kurviga vägarna mot Kemer och i bergen tillkommer ett litet tillägg per sträcka, som redan ingår i priserna som visas. Priserna på korten gäller till ortens centrum, separat för 1–3 och 4–6 passagerare. Grupper på 7–11 personer åker i en Mercedes Sprinter. Du betalar lika mycket från flygplatsen till hotellet som från hotellet till flygplatsen.</p>
<p>Tur och retur är två separata transfers, och du betalar var och en till chauffören samma dag som du åker. Är flyget försenat väntar vi gratis.</p>
<h2>Hur ser jag priset till min adress?</h2>
<p>Skriv flygplatsen och namnet på ditt hotell, bostadsområde eller din stadsdel i fälten ”Från (upphämtningsplats)” och ”Till (resmål)” i formuläret och välj dem i listan, så visas det exakta priset direkt. På samma sätt ser du priset för en resa mellan två orter, till exempel från Lara till Kemer. Finns din adress inte i listan skriver du namnet på gatan, stadsdelen eller byn.</p>
<p>Restider och avstånd är uppskattade och beror på trafiken, säsongen och vädret.</p>'''
