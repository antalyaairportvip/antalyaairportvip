"""Macarca metin paketi. Bölge metinleri bolge_hu.txt (yer adları ekli: @kod|ad|…-ba/-be|…-ban/-ben), ana sayfa ana_hu.txt (okuyan: oku.py). Misafire "Ön" denir.
TR_IY: menüde yer adı ekli yazılır (Transzfer Alanyába). Tutarlara ek GETİRİLMEZ (1.500 TL-ba … yazılmaz)."""
import oku
AD='Magyar'; DIGER='További nyelvek'; OG='hu_HU'; TR_IY=True; DK='perc'
B=oku.bolge('hu',lambda a:a,lambda a:a)
D=oku.ana('hu',lambda b:f'Antalyai repülőtér – {b}',lambda b:f'{b} – transzferár az antalyai repülőtérről',lambda b:f'Transzfer: {b}')
for _m,_k in zip(oku.MARKA,oku.KODLAR): D[f'{_m} Hotels']=D[f'{_m} Transfer']=f"Transzfer {B[_k]['do']}"; D[f'{_m} Hotels →']=D[f'{_m} Hotels']+' →'
BOLGE=dict(zip(oku.KODLAR,oku.MARKA))
adres=lambda k:f'/hu/transzfer-antalya-repuloter-{k}.html'
LISTE='/hu/nepszeru-transzferek.html'
HAVA_MENU='Repülőtér'; MERKEZ_MENU='Antalya központja'; ANAMENU='Főmenü'; ANASAYFA='Kezdőlap'; TRANSFERLER='Transzferek'
GRUP=['Antalya és környéke','Belek és Manavgat','Kemer és környéke','Alanya és környéke']
TUM='Összes úti cél'; FIYAT='Árak'; NEDEN='Miért mi?'; C_NEDEN='miert'; SSS='Kérdések'; ILETISIM='Kapcsolat'; C_ILET='kapcsolat'; REZ='Foglalás'
IPTAL='Lemondási feltételek (EN)'; GIZLI='Adatvédelem és sütik (EN)'; UYG='Alkalmazás telepítése'; DAHA='TOVÁBBI ÚTI CÉLOK'; FOTOG='Fotó'
# --- bölge sayfaları
POP='Népszerű transzferek'; HIZMET='Repülőtéri transzfer'; TEK=['1–3 utas, egy út','4–6 utas, egy út','7–11 utas (Sprinter), egy út']
YAKIN='A közelben'; OTELLER='szállodák'; VITO='Privát transzfer Mercedes Vitóval'; KIRINTI='Navigációs útvonal'
MESAFE='Távolság'; MESAFE2='Távolság a repülőtértől'; SURE='Becsült menetidő'; Y13='1–3 utas'; Y46='4–6 utas'; Y1346='1–3 / 4–6 utas'
REZ_SIMDI='Foglalás'; WAYAZ='Írjon WhatsAppon'; CT='Transzfer foglalása'; C1='Foglalás'; GEZ='Látnivalók a közelben'; SURE_H='Menetidő és távolság'
HNOT='A szállodák nevét csak a hely megjelölésére tüntetjük fel, hivatalos kapcsolatban nem állunk velük. Ha az Ön szállodája nem szerepel a listában, írja be a nevét vagy a címét az űrlap „Hová (úti cél)” mezőjébe.'
DAKIKA='A fenti űrlapon néhány perc a foglalás.'; TH=['Utasok','Egy út','Oda-vissza (2 transzfer)']
TD=['1–3 utas (Mercedes Vito)','4–6 utas (Mercedes Vito)','7–11 utas (Mercedes Sprinter)']
SSS_H='Gyakori kérdések'; YAKIN_H='Transzferek a környező helyekre'; ONEMLI='A legfontosabb tudnivalók'; KISACA='Röviden'; BOLGE_DT='Hely'; ODEME='Fizetés'; ODEME2='A sofőrnek, az autóban'
KISACA_AD=lambda ad:f'{ad} röviden'
IY=lambda k,g:f"Transzfer {g['do']}"
h1=lambda g:f"Transzfer az antalyai repülőtérről {g['do']}"
FOTO={'alanya':'Alanya – a Vörös torony és a vár falai az öböl felett','avsallar':'Homokos strand Avsallarban','belek':'Belek – a The Land of Legends élménypark','kemer':'Kemer – az óratorony és a Taurusz-hegység','kundu':'Kundu – szállodák és strand a magasból','lara':'Strand és szállodák Larában','side':'Side – az Apollón-templom romjai naplementekor','centrum':'Antalya – Kaleiçi régi kikötője'}
def metin(k,g,c,km,dk,a,b6,sp,a2,ca,fark):
    do,w,ad=g['do'],g['w'],g['ad']; mrk=k=='centrum'
    TIT=f'Antalya repülőtér – {ad} transzfer: ár és menetidő'
    if mrk: TIT='Transzfer az antalyai repülőtérről a belvárosba: ár, menetidő'
    if len(TIT)>62: TIT=f'Antalya repülőtér – {ad} transzfer'
    DES=f'Privát transzfer az antalyai repülőtérről {do}: {km} km, kb. {dk} perc. Fix ár autónként, ingyenes fogadás, fizetés a sofőrnél. TÜRSAB 13848.'
    if len(DES)>160: DES=DES.replace(' TÜRSAB 13848.','')
    cev='Igen.' if fark==0 else 'Majdnem.' if fark<=150 else 'Nem.'
    cc=(f'1–3 utasnak egy út mindkét helyre {a}.' if fark==0 else f"1–3 utasnak egy út {do} {a}, {c['do']} pedig {ca}.")
    FAQ=[(f'Mennyibe kerül a transzfer az antalyai repülőtérről {do}?',f'Egy út {do} 1–3 utasnak {a}, 4–6 utasnak {b6}, 7–11 utasnak (Mercedes Sprinter) {sp}. Az ár a teljes autóra vonatkozik, és mindkét irányban ugyanannyi. A pontos címtől függően kissé eltérhet. Az űrlapon euróban is látja az árat.'),
    (f'Mennyi ideig tart az út az antalyai repülőtérről {do}?',f'A távolság körülbelül {km} km, a becsült menetidő {dk} perc. Ez a forgalomtól, az évszaktól és az időjárástól függ.'),
    (f"Ugyanannyiba kerül a transzfer {do}, mint {c['do']}?",f'{cev} {cc} Az ár a repülőtér és az Ön címe közötti távolságtól függ. A pontos összeget akkor látja, amikor kiválasztja a címet az űrlapon.'),
    ('Lefoglalhatom egyszerre az oda- és a visszautat?',f'Igen, jelölje be az űrlapon az „Oda-vissza” lehetőséget. Ez két külön transzfer, és mindegyiket az utazás napján fizeti ki a sofőrnek. 1–3 utasnak az oda-vissza út {do} összesen {a2}.'),
    (f'Hogyan foglalhatok transzfert {do}?','Írja be a repülőteret és a szállodáját vagy a címét a „Honnan (felvétel helye)” és a „Hová (úti cél)” mezőbe, majd válassza ki őket a listából; az ár azonnal megjelenik. Ezután adja meg az adatait, és küldje el az űrlapot. A foglalási voucherét (PDF) e-mailben kapja meg.'),
    ('Mit tegyek, ha a szállodám vagy a címem nincs a listában?','Írja be az utca, a városrész vagy egy közeli ismert hely nevét, és válassza ki a listából. Az árat eddig a helyig számoljuk ki. A házszámot vagy a villa nevét a címadatoknál adhatja meg. Szükség esetén WhatsAppon elkérjük a pontos helyzetét.'),
    ('Mi történik, ha késik a járatom, vagy változnak a terveim?','A leszállás idejét a járatszáma alapján követjük, és késés esetén ingyen várunk. Ha legalább 24 órával a transzfer előtt mondja le, a teljes befizetett összeget visszakapja, 24 óránál rövidebb idővel előtte pedig az 50%-át. Ha 4 óránál rövidebb idővel előtte mondja le, vagy nem jelenik meg, nem jár visszatérítés. A módosítást vagy lemondást kérjük minél előbb jelezze WhatsAppon.')]
    return dict(tit=TIT,des=DES,faq=FAQ,h1=h1(g),h2=f'Privát autóval az antalyai repülőtérről {do}',
     otel=(f'Mely szállodákhoz járunk {w}?',f'Az antalyai repülőtérről szállodákhoz, apartmanokhoz, panziókhoz és magáncímekre is visszük vendégeinket {w}. Alább néhány példát talál; a lista nem tartalmazza az összes szállodát.'),
     adres=(f'Bármely címre {w}',f'Az antalyai repülőtérről szállodákhoz, házakhoz és lakásokhoz is visszük vendégeinket {w}. Írja be az űrlapba a szálloda, a lakópark vagy az utca nevét. Alább a környező helyek szállodáiból talál példákat.'),
     fig=f'{ad}: körülbelül {dk} perc autóval az antalyai repülőtértől',vito=f'Mercedes Vito – privát transzfer az antalyai repülőtérről {do}',
     giris=f'Az Antalya Airport VIP privát autóval viszi az antalyai repülőtérről (AYT) {do} és vissza. Az autó csak az Önöké: nem szállnak be idegen utasok, és nem állunk meg más szállodáknál.',
     sure=f'Az antalyai repülőtérről {do} körülbelül <strong>{km} km</strong> az út, a becsült menetidő <strong>{dk} perc</strong>. Ez a forgalomtól, az évszaktól és az időjárástól függ.',
     fiyat_h=f'Transzferárak {do}',tablo='Az árak a teljes autóra vonatkoznak, és a repülőtérről a szállodába ugyanannyit fizet, mint a szállodából a repülőtérre. '+('A táblázat a városközpontig tartó út árait mutatja' if mrk else f'A táblázat az úti cél ({ad}) központjáig tartó út árait mutatja')+'; a címére érvényes pontos összeget az űrlap számolja ki. Minden transzfert a sofőrnek fizet az autóban.')
# --- liste sayfası
LTIT='Transzferek az antalyai repülőtérről – árak 48 helyre'
LDES='Privát transzferek az antalyai repülőtérről Larába, Belekbe, Kemerbe, Sidébe, Alanyába, Kaşba és máshová: 48 úti cél távolsággal, menetidővel és árral.'
LGRUP={'Antalya City Centre and Surroundings':'Antalya – a központ és környéke','Belek and Serik':'Belek és Serik','Kemer and Surroundings':'Kemer és környéke','Taurus Mountains and Highland Towns':'A Taurusz-hegység városai',
 'Side and Manavgat':'Side és Manavgat','Alanya and Surroundings':'Alanya és környéke','Lycian Coast – from Olympos to Kaş':'Lükiai partvidék – Olympostól Kaşig'}
LAD='Transzferek az antalyai repülőtérről'; LH1='Népszerű transzferek az antalyai repülőtérről'
LLEAD='Privát transzferek az antalyai repülőtér (AYT) és 48 úti cél között, Larától Alanyáig és Kemertől Kaşig. Válasszon egy helyet, és nézze meg a távolságot, a becsült menetidőt, az árakat és a szállodákat.'
LMETIN='''<h2>Mitől függ a transzfer ára?</h2>
<p>Az árat a repülőtér és az Ön címe közötti valós távolság alapján számoljuk ki. A Kemer felé vezető és a hegyi kanyargós utakon a távolsághoz kis felár társul; ezt a feltüntetett árak már tartalmazzák. A kártyákon látható árak az adott hely központjáig érvényesek, külön 1–3 és 4–6 utasra; a 7–11 fős csoportok Mercedes Sprinterrel utaznak. A repülőtérről a szállodába ugyanannyit fizet, mint a szállodából a repülőtérre.</p>
<p>Az oda-vissza út két külön transzfer, és mindegyiket az utazás napján fizeti ki a sofőrnek. Ha a gép késik, ingyen várunk.</p>
<h2>Hogyan tudhatom meg az árat a címemig?</h2>
<p>Az űrlap „Honnan (felvétel helye)” és „Hová (úti cél)” mezőjébe írja be a repülőteret és a szálloda, a lakópark vagy a városrész nevét, majd válassza ki őket a listából; a pontos ár azonnal megjelenik. Ugyanígy láthatja két hely közötti út árát is, például Larából Kemerbe. Ha a címe nincs a listában, írja be az utca, a városrész vagy a falu nevét.</p>
<p>A menetidők és a távolságok becsült értékek, a forgalomtól, az évszaktól és az időjárástól függnek.</p>'''
