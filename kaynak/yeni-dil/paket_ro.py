"""Romence metin paketi (Romanya + Moldova). Bölge metinleri bolge_ro.txt, ana sayfa ana_ro.txt (okuyan: oku.py). ș ț = virgüllü harf (U+0219, U+021B); Türkçe adlardaki ş ayrı harftir."""
import oku
AD='Română'; DIGER='Alte limbi'; OG='ro_RO'
D=oku.ana('ro',lambda b:f'Transfer aeroport Antalya – {b}',lambda b:f'{b} – transfer de la aeroportul Antalya, preț',lambda b:f'Transfer {b}')
BOLGE=dict(zip(oku.KODLAR,oku.MARKA)); B=oku.bolge('ro',lambda a:f'la {a}',lambda a:f'în {a}')
adres=lambda k:f'/ro/transfer-aeroport-antalya-{k}.html'
LISTE='/ro/transferuri-populare.html'
HAVA_MENU='Aeroport'; MERKEZ_MENU='centrul Antalya'; ANAMENU='Meniu principal'; ANASAYFA='Acasă'; TRANSFERLER='Transferuri'
GRUP=['Antalya și împrejurimi','Belek și Manavgat','Kemer și împrejurimi','Alanya și împrejurimi']
TUM='Toate zonele de transfer'; FIYAT='Prețuri'; NEDEN='De ce noi'; C_NEDEN='de-ce'; SSS='Întrebări'; ILETISIM='Contact'; C_ILET='contact'; REZ='Rezervare'
IPTAL='Condiții de anulare (EN)'; GIZLI='Confidențialitate și cookie-uri (EN)'; UYG='Instalați aplicația'; DAHA='MAI MULTE DESTINAȚII'; FOTOG='Fotografia'
# --- bölge sayfaları
POP='Transferuri populare'; HIZMET='Transfer de la aeroport'; TEK=['1–3 pasageri, un singur sens','4–6 pasageri, un singur sens','7–11 pasageri (Sprinter), un singur sens']
YAKIN='În apropiere'; OTELLER='hoteluri'; VITO='Transfer privat cu un Mercedes Vito'; KIRINTI='Cale de navigare'
MESAFE='Distanță'; MESAFE2='Distanța de la aeroport'; SURE='Durata estimată'; Y13='1–3 pasageri'; Y46='4–6 pasageri'; Y1346='1–3 / 4–6 pasageri'
REZ_SIMDI='Rezervați acum'; WAYAZ='Scrieți-ne pe WhatsApp'; CT='Rezervați transferul'; C1='Rezervare'; GEZ='De văzut în împrejurimi'; SURE_H='Durata drumului și distanța'
HNOT='Numele hotelurilor apar doar ca repere pentru zonă; nu avem o legătură oficială cu aceste hoteluri. Dacă hotelul nu este în listă, scrieți numele sau adresa lui în formular, la „Unde (destinația)”.'
DAKIKA='Rezervarea prin formularul de mai sus durează câteva minute.'; TH=['Pasageri','Un singur sens','Dus-întors (2 transferuri)']
TD=['1–3 pasageri (Mercedes Vito)','4–6 pasageri (Mercedes Vito)','7–11 pasageri (Mercedes Sprinter)']
SSS_H='Întrebări frecvente'; YAKIN_H='Transferuri în apropiere'; ONEMLI='Informații esențiale'; KISACA='Pe scurt'; BOLGE_DT='Zonă'; ODEME='Plata'; ODEME2='La șofer, în mașină'
KISACA_AD=lambda ad:f'{ad} pe scurt'
IY=lambda k,g:'Transfer centrul Antalya' if k=='centrum' else f"Transfer {g['ad']}"
h1=lambda g:f"Transfer de la aeroportul Antalya {g['do']}"
FOTO={'alanya':'Alanya – Turnul Roșu și zidurile cetății deasupra golfului','avsallar':'Plaja cu nisip din Avsallar','belek':'Belek – parcul tematic The Land of Legends','kemer':'Kemer – turnul cu ceas și Munții Taurus','kundu':'Kundu – hoteluri și plajă văzute de sus','lara':'Plaja și hotelurile din Lara','side':'Side – ruinele Templului lui Apollo la apus','centrum':'Antalya – portul vechi din Kaleiçi'}
def dakika(n):
    """Romencede 20 ve üstünde sayıdan sonra 'de' gelir: 16 minute, 57 de minute, 100 de minute, 105 minute"""
    x=int(n)%100; return f"{n} {'' if 0<x<20 else 'de '}minute"
def metin(k,g,c,km,dk,a,b6,sp,a2,ca,fark):
    do,w=g['do'],g['w']; mrk=k=='centrum'; dkm=dakika(dk)
    TIT='Transfer aeroport – centrul Antalya: preț și durata drumului' if mrk else f"Transfer aeroport Antalya – {g['ad']}: preț și durata drumului"
    if len(TIT)>62: TIT=f"Transfer aeroport Antalya – {g['ad']}: preț și durată"
    bas='Transfer privat de la aeroport în centrul Antalya' if mrk else f'Transfer privat de la aeroportul Antalya {do}'
    DES=f'{bas}: {km} km, aprox. {dk} min. Preț fix pe mașină, întâmpinare gratuită, plata la șofer. TÜRSAB 13848.'
    if len(DES)>160: DES=DES.replace(' TÜRSAB 13848.','')
    hv='de la aeroport' if mrk else 'de la aeroportul Antalya'
    cev='Da.' if fark==0 else 'Aproape.' if fark<=150 else 'Nu.'
    cc=(f'Pentru 1–3 pasageri, un singur sens costă {a} spre ambele destinații.' if fark==0 else f"Pentru 1–3 pasageri, un singur sens costă {a} {do} și {ca} {c['do']}.")
    FAQ=[(f'Cât costă un transfer {hv} {do}?',f'Un singur sens {do} costă {a} pentru 1–3 pasageri, {b6} pentru 4–6 pasageri și {sp} pentru 7–11 pasageri (Mercedes Sprinter). Prețul este pentru întregul vehicul și este același în ambele direcții; în funcție de adresa exactă poate diferi puțin. În formular vedeți prețul și în euro.'),
    (f'Cât durează drumul {hv} {do}?',f'Distanța este de aproximativ {km} km, iar drumul durează în jur de {dkm}. Durata depinde de trafic, de sezon și de vreme.'),
    (f"Costă un transfer {do} la fel ca unul {c['do']}?",f'{cev} {cc} Prețul depinde de distanța dintre aeroport și adresa dumneavoastră; suma exactă o vedeți imediat ce alegeți adresa în formular.'),
    ('Pot rezerva dus-întors dintr-o dată?',f'Da, bifați în formular „Dus-întors”. Sunt două transferuri separate, iar pe fiecare îl plătiți șoferului în ziua lui. Pentru 1–3 pasageri, dus-întors {do} costă în total {a2}.'),
    (f'Cum rezerv un transfer {do}?','Scrieți la „De unde (locul preluării)” și „Unde (destinația)” aeroportul și hotelul sau adresa și alegeți-le din listă; prețul apare imediat. Completați apoi datele dumneavoastră și trimiteți formularul. Voucherul de rezervare (PDF) îl primiți pe e-mail.'),
    ('Ce fac dacă hotelul sau adresa mea nu este în listă?','Scrieți numele străzii, al cartierului sau al unui loc cunoscut din apropiere și alegeți-l din listă. Calculăm prețul până acolo. Numărul casei sau numele vilei îl scrieți la detaliile adresei; la nevoie, vă cerem locația pe WhatsApp.'),
    ('Ce se întâmplă dacă zborul întârzie sau mi se schimbă planurile?','Urmărim ora aterizării după numărul zborului și, dacă întârzie, așteptăm gratuit. Dacă anulați cu cel puțin 24 de ore înainte de transfer, suma plătită se returnează integral; cu mai puțin de 24 de ore înainte se returnează 50%. Dacă anulați cu mai puțin de 4 ore înainte sau nu vă prezentați, suma nu se returnează. Anunțați-ne cât mai repede pe WhatsApp orice modificare sau anulare.')]
    return dict(tit=TIT,des=DES,faq=FAQ,h1='Transfer de la aeroport în centrul orașului Antalya' if mrk else h1(g),h2='Mașină privată de la aeroport în centrul orașului' if mrk else f"Mașină privată de la aeroportul Antalya {do}",
     otel=(f'La ce hoteluri {w} mergem?',f'De la aeroportul Antalya ducem oaspeții la hoteluri {w}, dar și la apartamente, pensiuni și adrese private. Mai jos vedeți câteva exemple; nu toate hotelurile din zonă sunt în listă.'),
     adres=(f'La orice adresă {w}',f'De la aeroportul Antalya ducem oaspeții la hoteluri, case și apartamente {w}. Scrieți în formular numele hotelului, al ansamblului rezidențial sau al străzii. Mai jos vedeți exemple de hoteluri din localitățile vecine.'),
     fig=f"{g['ad']}, la aproximativ {dkm} de mers cu mașina de aeroportul Antalya",vito=f'Mercedes Vito – transfer privat {hv} {do}',
     giris=f'Antalya Airport VIP vă duce cu o mașină privată {hv} (AYT) {do} și înapoi. Mașina este rezervată doar pentru dumneavoastră: nu urcă alți pasageri și nu oprim la alte hoteluri.',
     sure=f"{hv[0].upper()+hv[1:]} {do} sunt aproximativ <strong>{km} km</strong>, iar drumul durează în jur de <strong>{dkm}</strong>. Durata depinde de trafic, de sezon și de vreme.",
     fiyat_h=f'Prețuri pentru transferul {do}',tablo='Prețurile sunt pentru întregul vehicul și sunt aceleași de la aeroport la hotel și de la hotel la aeroport. '+('Tabelul arată prețurile până în centrul orașului' if mrk else f"Tabelul arată prețurile până în centrul localității {g['ad']}")+'; formularul calculează suma exactă pentru adresa dumneavoastră. Fiecare transfer îl plătiți șoferului, în mașină.')
# --- liste sayfası
LTIT='Transferuri de la aeroportul Antalya – prețuri, 48 de zone'
LDES='Transferuri private de la aeroportul Antalya la Lara, Belek, Kemer, Side, Alanya, Kaş și altele: 48 de zone cu distanță, durată și preț pe vehicul.'
LGRUP={'Antalya City Centre and Surroundings':'Antalya – centru și împrejurimi','Belek and Serik':'Belek și Serik','Kemer and Surroundings':'Kemer și împrejurimi','Taurus Mountains and Highland Towns':'Localități din Munții Taurus',
 'Side and Manavgat':'Side și Manavgat','Alanya and Surroundings':'Alanya și împrejurimi','Lycian Coast – from Olympos to Kaş':'Coasta Liciană – de la Olympos la Kaş'}
LAD='Transferuri de la aeroportul Antalya'; LH1='Transferuri populare de la aeroportul Antalya'
LLEAD='Transferuri private între aeroportul Antalya (AYT) și 48 de zone, de la Lara la Alanya și de la Kemer la Kaş. Alegeți o localitate și vedeți distanța, durata estimată, prețurile și hotelurile.'
LMETIN='''<h2>De ce depinde prețul unui transfer?</h2>
<p>Calculăm prețul după distanța reală dintre aeroport și adresa dumneavoastră. Pe drumurile cu serpentine spre Kemer și la munte se adaugă un mic supliment în funcție de distanță; el este deja inclus în prețurile afișate. Prețurile de pe carduri sunt până în centrul localității, separat pentru 1–3 și 4–6 pasageri; grupurile de 7–11 persoane călătoresc într-un Mercedes Sprinter. De la aeroport la hotel și de la hotel la aeroport plătiți la fel.</p>
<p>Dus-întors înseamnă două transferuri separate, pe care le plătiți șoferului, fiecare în ziua lui. Dacă zborul întârzie, așteptăm gratuit.</p>
<h2>Cum văd prețul pentru adresa mea?</h2>
<p>Scrieți în formular, la „De unde (locul preluării)” și „Unde (destinația)”, aeroportul și numele hotelului, al ansamblului sau al cartierului și alegeți-le din listă; prețul exact apare imediat. Așa vedeți și prețul unui drum între două localități, de exemplu de la Lara la Kemer. Dacă adresa nu este în listă, scrieți numele străzii, al cartierului sau al satului.</p>
<p>Duratele și distanțele sunt estimative și depind de trafic, de sezon și de vreme.</p>'''
