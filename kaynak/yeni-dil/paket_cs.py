"""Çekçe metin paketi. Bölge metinleri bolge_cs.txt (yer adları çekimli: @kod|ad|do …|v …), ana sayfa ana_cs.txt (okuyan: oku.py). Bu dilde MARKA kartlarında yalın ad kullanılır."""
import oku
AD='Čeština'; DIGER='Další jazyky'; OG='cs_CZ'
D=oku.ana('cs',lambda b:f'Letiště Antalya – {b} transfer',lambda b:f'{b} – cena transferu z letiště Antalya',lambda b:f'Transfer {b}')
BOLGE=dict(zip(oku.KODLAR,oku.MARKA)); B=oku.bolge('cs',lambda a:f'do {a}',lambda a:f'v {a}')
adres=lambda k:f'/cs/transfer-letiste-antalya-{k}.html'
LISTE='/cs/oblibene-transfery.html'
HAVA_MENU='Letiště'; MERKEZ_MENU='centrum Antalye'; ANAMENU='Hlavní menu'; ANASAYFA='Domů'; TRANSFERLER='Transfery'
GRUP=['Antalya a okolí','Belek a Manavgat','Kemer a okolí','Alanya a okolí']
TUM='Všechny oblasti transferů'; FIYAT='Ceny'; NEDEN='Proč my'; C_NEDEN='proc'; SSS='Otázky'; ILETISIM='Kontakt'; C_ILET='kontakt'; REZ='Rezervace'
IPTAL='Storno podmínky (EN)'; GIZLI='Ochrana údajů a cookies (EN)'; UYG='Instalovat aplikaci'; DAHA='DALŠÍ MÍSTA'; FOTOG='Fotografie'
# --- bölge sayfaları
POP='Oblíbené transfery'; HIZMET='Transfer z letiště'; TEK=['1–3 cestující, jedna cesta','4–6 cestujících, jedna cesta','7–11 cestujících (Sprinter), jedna cesta']
YAKIN='V okolí'; OTELLER='hotely'; VITO='Soukromý transfer v Mercedesu Vito'; KIRINTI='Navigační cesta'
MESAFE='Vzdálenost'; MESAFE2='Vzdálenost od letiště'; SURE='Odhad doby jízdy'; Y13='1–3 cestující'; Y46='4–6 cestujících'; Y1346='1–3 / 4–6 cestujících'
REZ_SIMDI='Rezervovat'; WAYAZ='Napsat na WhatsApp'; CT='Rezervovat transfer'; C1='Rezervace'; GEZ='Co vidět v okolí'; SURE_H='Doba jízdy a vzdálenost'
HNOT='Názvy hotelů slouží jen k orientaci v oblasti; s těmito hotely nemáme oficiální spojení. Pokud váš hotel v seznamu není, napište jeho název nebo adresu do formuláře do pole „Kam (cíl cesty)“.'
DAKIKA='Rezervace přes formulář výše zabere pár minut.'; TH=['Cestující','Jedna cesta','Tam a zpět (2 transfery)']
TD=['1–3 cestující (Mercedes Vito)','4–6 cestujících (Mercedes Vito)','7–11 cestujících (Mercedes Sprinter)']
SSS_H='Časté otázky'; YAKIN_H='Transfery v okolí'; ONEMLI='Důležité informace'; KISACA='Stručně'; BOLGE_DT='Oblast'; ODEME='Platba'; ODEME2='Řidiči v autě'
KISACA_AD=lambda ad:f'{ad} stručně'
IY=lambda k,g:'Transfer centrum Antalye' if k=='centrum' else f"Transfer {g['ad']}"
h1=lambda g:f"Transfer z letiště Antalya {g['do']}"
FOTO={'alanya':'Alanya – Rudá věž a hradby nad zálivem','avsallar':'Písečná pláž v Avsallaru','belek':'Belek – zábavní park The Land of Legends','kemer':'Kemer – hodinová věž a pohoří Taurus','kundu':'Kundu – hotely a pláž z výšky','lara':'Pláž a hotely v Laře','side':'Side – ruiny Apollónova chrámu při západu slunce','centrum':'Antalya – starý přístav v Kaleiçi'}
def dakika(n):
    """1 minuta, 2–4 minuty, 5+ minut (21, 22 … da minut)"""
    x=int(n); return f"{n} {'minuta' if x==1 else 'minuty' if 1<x<5 else 'minut'}"
def metin(k,g,c,km,dk,a,b6,sp,a2,ca,fark):
    do,w=g['do'],g['w']; mrk=k=='centrum'; dkm=dakika(dk)
    TIT='Transfer letiště – centrum Antalye: cena a doba jízdy' if mrk else f"Transfer letiště Antalya – {g['ad']}: cena a doba jízdy"
    bas='Soukromý transfer z letiště do centra Antalye' if mrk else f'Soukromý transfer z letiště Antalya {do}'
    DES=f'{bas}: {km} km, asi {dk} min. Pevná cena za auto, přivítání zdarma, platba řidiči v autě. TÜRSAB 13848.'
    if len(DES)>160: DES=DES.replace(' TÜRSAB 13848.','')
    hv='z letiště' if mrk else 'z letiště Antalya'
    cev='Ano.' if fark==0 else 'Skoro.' if fark<=150 else 'Ne.'
    cc=(f'Pro 1–3 cestující stojí jedna cesta do obou míst {a}.' if fark==0 else f"Pro 1–3 cestující stojí jedna cesta {do} {a} a {c['do']} {ca}.")
    FAQ=[(f'Kolik stojí transfer {hv} {do}?',f'Jedna cesta {do} stojí {a} pro 1–3 cestující, {b6} pro 4–6 cestujících a {sp} pro 7–11 cestujících (Mercedes Sprinter). Cena platí za celé vozidlo a v obou směrech je stejná; podle přesné adresy se může mírně lišit. Ve formuláři vidíte cenu i v eurech.'),
    (f'Jak dlouho trvá cesta {hv} {do}?',f'Vzdálenost je asi {km} km a cesta trvá přibližně {dkm}. Doba jízdy závisí na provozu, sezóně a počasí.'),
    (f"Stojí transfer {do} stejně jako {c['do']}?",f'{cev} {cc} Cena závisí na vzdálenosti mezi letištěm a vaší adresou; přesnou částku uvidíte hned, jak ve formuláři vyberete adresu.'),
    ('Můžu rezervovat cestu tam i zpět najednou?',f'Ano, ve formuláři zaškrtněte „Tam a zpět“. Jsou to dva samostatné transfery a každý platíte řidiči v jeho den. Pro 1–3 cestující stojí cesta {do} a zpět celkem {a2}.'),
    (f'Jak si rezervuji transfer {do}?','Do polí „Odkud (místo vyzvednutí)“ a „Kam (cíl cesty)“ napište letiště a hotel nebo adresu a vyberte je ze seznamu; cena se hned ukáže. Pak vyplňte své údaje a formulář odešlete. Rezervační voucher (PDF) vám přijde e-mailem.'),
    ('Co když můj hotel nebo adresa v seznamu není?','Napište název ulice, čtvrti nebo známého místa poblízku a vyberte ho ze seznamu. Cenu spočítáme tam. Číslo domu nebo název vily napište do podrobností adresy; v případě potřeby vás na WhatsAppu požádáme o polohu.'),
    ('Co když má let zpoždění nebo se mi změní plány?','Čas přistání sledujeme podle čísla letu a při zpoždění čekáme zdarma. Pokud zrušíte rezervaci nejméně 24 hodin před transferem, vrátíme zaplacenou částku v plné výši; méně než 24 hodin předem vracíme 50 %. Pokud zrušíte méně než 4 hodiny předem nebo se nedostavíte, částku nevracíme. O každé změně nebo zrušení nám dejte vědět co nejdříve na WhatsAppu.')]
    return dict(tit=TIT,des=DES,faq=FAQ,h1='Transfer z letiště do centra Antalye' if mrk else h1(g),h2='Soukromým autem z letiště do centra města' if mrk else f"Soukromým autem z letiště Antalya {do}",
     otel=(f'Ke kterým hotelům {w} jezdíme?',f'Z letiště Antalya vozíme hosty k hotelům {w} i k apartmánům, penzionům a na soukromé adresy. Níže najdete několik příkladů; v seznamu nejsou všechny hotely v oblasti.'),
     adres=(f'Na jakoukoli adresu {w}',f'Z letiště Antalya vozíme hosty k hotelům, domům a bytům {w}. Napište do formuláře název hotelu, obytného areálu nebo ulice. Níže najdete příklady hotelů v sousedních místech.'),
     fig=f"{g['ad']}, asi {dkm} autem od letiště Antalya",vito=f'Mercedes Vito – soukromý transfer {hv} {do}',
     giris=f'Antalya Airport VIP vás soukromým autem odveze {hv} (AYT) {do} a zpět. Auto je rezervované jen pro vás: nikdo další nepřistupuje a u jiných hotelů nezastavujeme.',
     sure=f"{hv[0].upper()+hv[1:]} {do} je to asi <strong>{km} km</strong> a cesta trvá přibližně <strong>{dkm}</strong>. Doba jízdy závisí na provozu, sezóně a počasí.",
     fiyat_h=f'Ceny transferu {do}',tablo='Ceny platí za celé vozidlo a jsou stejné z letiště do hotelu i z hotelu na letiště. '+('Tabulka ukazuje ceny do centra města' if mrk else f"Tabulka ukazuje ceny do středu místa {g['ad']}")+'; přesnou částku pro vaši adresu spočítá formulář. Každý transfer platíte řidiči v autě.')
# --- liste sayfası
LTIT='Transfery z letiště Antalya – ceny pro 48 oblastí'
LDES='Soukromé transfery z letiště Antalya do Lary, Beleku, Kemeru, Side, Alanye, Kaşe a dalších míst: 48 oblastí se vzdáleností, dobou jízdy a cenou.'
LGRUP={'Antalya City Centre and Surroundings':'Antalya – centrum a okolí','Belek and Serik':'Belek a Serik','Kemer and Surroundings':'Kemer a okolí','Taurus Mountains and Highland Towns':'Místa v pohoří Taurus',
 'Side and Manavgat':'Side a Manavgat','Alanya and Surroundings':'Alanya a okolí','Lycian Coast – from Olympos to Kaş':'Lýkijské pobřeží – od Olymposu po Kaş'}
LAD='Transfery z letiště Antalya'; LH1='Oblíbené transfery z letiště Antalya'
LLEAD='Soukromé transfery mezi letištěm Antalya (AYT) a 48 oblastmi, od Lary po Alanyi a od Kemeru po Kaş. Vyberte místo a uvidíte vzdálenost, odhad doby jízdy, ceny a hotely.'
LMETIN='''<h2>Na čem závisí cena transferu?</h2>
<p>Cenu počítáme podle skutečné vzdálenosti mezi letištěm a vaší adresou. Na klikatých trasách ke Kemeru a v horách se podle vzdálenosti přidává malý příplatek; v uvedených cenách už je započítaný. Ceny na kartách platí do středu daného místa, zvlášť pro 1–3 a 4–6 cestujících; skupiny 7–11 osob jezdí v Mercedesu Sprinter. Z letiště do hotelu i z hotelu na letiště platíte stejně.</p>
<p>Cesta tam a zpět jsou dva samostatné transfery a každý platíte řidiči v jeho den. Pokud má let zpoždění, čekáme zdarma.</p>
<h2>Jak zjistím cenu na svou adresu?</h2>
<p>Do polí „Odkud (místo vyzvednutí)“ a „Kam (cíl cesty)“ ve formuláři napište letiště a název hotelu, areálu nebo čtvrti a vyberte je ze seznamu; přesná cena se hned ukáže. Stejně zjistíte i cenu cesty mezi dvěma místy, například z Lary do Kemeru. Pokud vaše adresa v seznamu není, napište název ulice, čtvrti nebo vesnice.</p>
<p>Doby jízdy a vzdálenosti jsou orientační a závisí na provozu, sezóně a počasí.</p>'''
