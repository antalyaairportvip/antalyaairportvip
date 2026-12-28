"""Lehçe metin paketi (yap.py + yap_bolge.py). Bölge metinleri bolge1.py/bolge2.py, ana sayfa sözlüğü sozluk.py"""
from sozluk import D,BOLGE
from bolge2 import B
AD='Polski'; DIGER='Inne języki'; OG='pl_PL'
adres=lambda k:f'/pl/transfer-lotnisko-antalya-{k}.html'
LISTE='/pl/popularne-transfery.html'
HAVA_MENU='Lotnisko'; MERKEZ_MENU='centrum Antalyi'; ANAMENU='Menu główne'; ANASAYFA='Strona główna'; TRANSFERLER='Transfery'
GRUP=['Antalya i okolice','Belek i Manavgat','Kemer i okolice','Alanya i okolice']
TUM='Wszystkie regiony'; FIYAT='Cennik'; NEDEN='Dlaczego my'; C_NEDEN='dlaczego'; SSS='Pytania'; ILETISIM='Kontakt'; C_ILET='kontakt'; REZ='Rezerwacja'
IPTAL='Zasady anulowania (EN)'; GIZLI='Prywatność i cookies (EN)'; UYG='Zainstaluj aplikację'; DAHA='WIĘCEJ KIERUNKÓW'; FOTOG='Zdjęcie'
# --- bölge sayfaları
POP='Popularne transfery'; HIZMET='Transfer lotniskowy'; TEK=['1–3 pasażerów, w jedną stronę','4–6 pasażerów, w jedną stronę','7–11 pasażerów (Sprinter), w jedną stronę']
YAKIN='W pobliżu'; OTELLER='hotele'; VITO='Prywatny transfer Mercedesem Vito'; KIRINTI='Ścieżka nawigacji'
MESAFE='Odległość'; MESAFE2='Odległość od lotniska'; SURE='Szacowany czas'; Y13='1–3 pasażerów'; Y46='4–6 pasażerów'; Y1346='1–3 / 4–6 pasażerów'
REZ_SIMDI='Zarezerwuj teraz'; WAYAZ='Napisz na WhatsAppie'; CT='Zarezerwuj transfer'; C1='Zarezerwuj'; GEZ='Co zobaczyć w okolicy'; SURE_H='Czas przejazdu i odległość'
HNOT='Nazwy hoteli podajemy wyłącznie w celu wskazania lokalizacji; nie mamy oficjalnych powiązań z tymi obiektami. Jeśli Twojego hotelu nie ma na liście, wpisz jego nazwę lub adres w polu „Dokąd” w formularzu.'
DAKIKA='Rezerwacja przez formularz powyżej zajmuje kilka minut.'; TH=['Pasażerowie','W jedną stronę','W obie strony (2 transfery)']
TD=['1–3 pasażerów (Mercedes Vito)','4–6 pasażerów (Mercedes Vito)','7–11 pasażerów (Mercedes Sprinter)']
SSS_H='Najczęstsze pytania'; YAKIN_H='Transfery w pobliżu'; ONEMLI='Najważniejsze informacje'; KISACA='W skrócie'; BOLGE_DT='Region'; ODEME='Płatność'; ODEME2='U kierowcy w samochodzie'
KISACA_AD=lambda ad:f'{ad} w skrócie'
IY=lambda k,g:'Transfer do centrum Antalyi' if k=='centrum' else f"Transfer {g['ad']}"
h1=lambda g:f"Transfer z lotniska Antalya {g['do']}"
FOTO={'alanya': 'Alanya – Czerwona Wieża i mury zamku nad zatoką', 'avsallar': 'Piaszczysta plaża w Avsallar', 'belek': 'Belek – park The Land of Legends', 'kemer': 'Kemer – wieża zegarowa i góry Taurus', 'kundu': 'Kundu – hotele i plaża z lotu ptaka', 'lara': 'Plaża i hotele w Larze', 'side': 'Side – ruiny świątyni Apollina o zachodzie słońca', 'centrum': 'Antalya – stary port w Kaleiçi'}
def dkk(n): return 'minuty' if n%10 in(2,3,4) and n%100 not in(12,13,14) else 'minut'
def metin(k,g,c,km,dk,a,b6,sp,a2,ca,fark):
    """a, b6, sp, a2, ca: TL yazılmış fiyatlar; c: karşılaştırılan bölge; fark: TL"""
    do,w=g['do'],g['w']
    TIT=f'Transfer z lotniska Antalya {do} – cena i czas przejazdu'
    if len(TIT)>62: TIT=f'Transfer z lotniska Antalya {do} – cena i czas'
    DES=f'Prywatny transfer z lotniska Antalya {do}: {km} km, ok. {dk} min. Stała cena za pojazd, bezpłatne powitanie, płatność u kierowcy. TÜRSAB nr 13848.'
    cev1='Tak.' if fark==0 else 'Prawie.' if fark<=150 else 'Nie.'
    cc=(f'Dla 1–3 pasażerów przejazd w jedną stronę kosztuje tyle samo: {a}.' if fark==0 else f"Dla 1–3 pasażerów przejazd w jedną stronę kosztuje {a} {do} i {ca} {c['do']}.")
    FAQ=[(f"Ile kosztuje transfer z lotniska Antalya {do}?",f"Przejazd w jedną stronę {do} kosztuje {a} dla 1–3 pasażerów, {b6} dla 4–6 pasażerów i {sp} dla 7–11 pasażerów (Mercedes Sprinter). Cena dotyczy całego pojazdu i jest taka sama w obu kierunkach; zależnie od dokładnego adresu może się nieznacznie różnić. W formularzu zobaczysz ją także w euro."),
    (f"Jak długo jedzie się z lotniska w Antalyi {do}?",f"Trasa ma około {km} km, a przejazd trwa szacunkowo {dk} {dkk(dk)}. Czas zależy od ruchu, sezonu i pogody."),
    (f"Czy transfer {do} kosztuje tyle samo co {c['do']}?",f"{cev1} {cc} Cena zależy od długości trasy między lotniskiem a Twoim adresem; dokładną kwotę zobaczysz po wybraniu adresu w formularzu."),
    ("Czy mogę od razu zarezerwować przejazd w obie strony?",f"Tak, wystarczy zaznaczyć w formularzu „W obie strony”. To dwa osobne transfery i za każdy płacisz kierowcy w dniu przejazdu. Dla 1–3 pasażerów przejazd {do} w obie strony kosztuje razem {a2}."),
    (f"Jak zarezerwować transfer {do}?","W polach „Skąd” i „Dokąd” wpisz lotnisko oraz hotel lub adres i wybierz je z listy – cena pojawi się od razu. Uzupełnij dane i wyślij formularz, a voucher rezerwacji (PDF) otrzymasz e-mailem."),
    ("Co zrobić, jeśli mojego hotelu lub adresu nie ma na liście?","Wpisz nazwę ulicy, dzielnicy lub znanego miejsca w pobliżu i wybierz je z listy. Cenę obliczymy dla wskazanej lokalizacji. Numer domu lub nazwę willi podasz w polu ze szczegółami adresu, a w razie potrzeby poprosimy Cię o lokalizację na WhatsAppie."),
    ("Co, jeśli lot się opóźni albo zmienią się moje plany?","Godzinę lądowania sprawdzamy na podstawie numeru lotu, a przy opóźnieniu czekamy bezpłatnie. Przy anulowaniu co najmniej 24 godziny przed transferem zwracamy całą wpłaconą kwotę, a gdy zostało mniej niż 24 godziny – 50%. Przy anulowaniu mniej niż 4 godziny przed transferem lub w razie niestawienia się zwrotu nie ma. O zmianie lub anulowaniu daj nam znać na WhatsAppie jak najszybciej.")]
    yer=('Tabela pokazuje ceny do ścisłego centrum' if k=='centrum' else f"Tabela pokazuje ceny do centrum miejscowości {g['ad']}" if not do.startswith('do dzielnicy') else f"Tabela pokazuje ceny do środka dzielnicy {g['ad']}")
    return dict(tit=TIT,des=DES,faq=FAQ,h1=h1(g),h2=f"Prywatny transfer lotnisko Antalya – {g['ad'] if k!='centrum' else 'centrum miasta'}",
     otel=(f'Do których hoteli {w} jeździmy?',f'Dowozimy gości z lotniska Antalya do hoteli {w} oraz do apartamentów, pensjonatów i prywatnych adresów. Poniżej znajdziesz przykłady; lista nie obejmuje każdego obiektu w okolicy.'),
     adres=(f'Dojazd pod dowolny adres {w}',f'Dowozimy gości z lotniska Antalya do hoteli, domów i mieszkań {w}. Wpisz w formularzu nazwę obiektu, osiedla lub ulicy. Poniżej znajdziesz przykłady hoteli w sąsiednich miejscowościach.'),
     fig=f"{g['ad']}, około {dk} {dkk(dk)} jazdy z lotniska Antalya",vito=f'Mercedes Vito – prywatny transfer z lotniska Antalya {do}',
     giris=f'Antalya Airport VIP wozi gości prywatnym samochodem z lotniska Antalya (AYT) {do} i z powrotem. Pojazd jest zarezerwowany tylko dla Ciebie: nie dosiadają się obcy pasażerowie i nie zatrzymujemy się pod innymi hotelami.',
     sure=f'Z lotniska Antalya {do} jest około <strong>{km} km</strong>, a przejazd trwa szacunkowo <strong>{dk} {dkk(dk)}</strong>. Czas zależy od ruchu, sezonu i pogody.',
     fiyat_h=f'Ceny transferu {do}',tablo='Ceny dotyczą całego pojazdu i są takie same z lotniska do hotelu i z hotelu na lotnisko. '+yer+'; dokładną kwotę dla Twojego adresu obliczy formularz. Za każdy transfer płacisz kierowcy w samochodzie.')
# --- liste sayfası
LTIT='Transfery z lotniska Antalya – ceny do 48 miejscowości'
LDES='Prywatne transfery z lotniska Antalya: Lara, Belek, Kemer, Side, Alanya, Kaş i inne, razem 48 regionów. Sprawdź odległość, czas przejazdu i cenę.'
LGRUP={'Antalya City Centre and Surroundings':'Antalya – centrum i okolice','Belek and Serik':'Belek i Serik','Kemer and Surroundings':'Kemer i okolice','Taurus Mountains and Highland Towns':'Miasteczka w górach Taurus',
 'Side and Manavgat':'Side i Manavgat','Alanya and Surroundings':'Alanya i okolice','Lycian Coast – from Olympos to Kaş':'Wybrzeże licyjskie – od Olympos do Kaş'}
LAD='Transfery z lotniska Antalya'; LH1='Popularne transfery z lotniska Antalya'
LLEAD='Prywatne transfery między lotniskiem Antalya (AYT) a 48 regionami, od Lary po Alanyę i od Kemer po Kaş. Wybierz miejscowość, a zobaczysz odległość, szacowany czas, ceny i hotele.'
LMETIN='''<h2>Od czego zależy cena transferu?</h2>
<p>Cenę obliczamy na podstawie rzeczywistej długości trasy między lotniskiem a Twoim adresem. Na krętych drogach w stronę Kemer i w góry doliczamy niewielki dodatek zależny od odległości; jest on już uwzględniony w podanych cenach. Ceny na kartach dotyczą centrum danej miejscowości: osobno dla 1–3 i 4–6 pasażerów, a grupy 7–11 osób jadą Mercedesem Sprinterem. Z lotniska do hotelu i z hotelu na lotnisko płacisz tyle samo.</p>
<p>Przejazd w obie strony to dwa osobne transfery, a za każdy płacisz kierowcy w dniu przejazdu. Jeśli lot się opóźni, czekamy bezpłatnie.</p>
<h2>Jak sprawdzić cenę dla mojego adresu?</h2>
<p>W polach „Skąd” i „Dokąd” w formularzu wpisz lotnisko oraz nazwę hotelu, osiedla lub dzielnicy i wybierz je z listy; dokładna cena pojawi się od razu. Tak samo sprawdzisz cenę przejazdu między dwiema miejscowościami, na przykład z Lary do Kemer. Jeśli Twojego adresu nie ma na liście, wpisz nazwę ulicy, dzielnicy lub wsi.</p>
<p>Czasy i odległości są szacunkowe i zależą od ruchu, sezonu i pogody.</p>'''
