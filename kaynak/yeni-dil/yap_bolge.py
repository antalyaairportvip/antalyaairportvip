import re,json,html,os,sys
import yap as Y
from yap import cev,U,V
from bolge2 import B,b
ana=Y.s
b('side','Side','do Side','w Side',"Prywatnym samochodem z lotniska prosto do hotelu w Side, mieście antycznych ruin i szerokich plaż. Cenę za cały pojazd znasz przed rezerwacją.",
"Z lotniska jedziemy na wschód drogą D400, która prowadzi z Antalyi w stronę Alanyi.",
['Side należy do dystryktu Manavgat i słynie z antycznych ruin oraz drobnego piasku na plażach. Stare miasto leży na półwyspie, a wokół niego ciągnie się pas nowoczesnych hoteli, więc łatwo połączyć zwiedzanie z wypoczynkiem nad morzem.','Świątynia Apollina, antyczny teatr i Muzeum Side znajdują się blisko siebie, na półwyspie. Plaże zachodnia i wschodnia leżą po obu jego stronach, a świątynia najpiękniej wygląda o zachodzie słońca. Na północ od Side znajduje się wodospad Manavgat.','Część uliczek starego miasta jest zamknięta dla samochodów. Jeśli nocujesz w pensjonacie lub hotelu butikowym w obrębie starówki, wysadzimy Cię w najbliższym miejscu, do którego może dojechać samochód.'],
["Świątynia Apollina","Teatr antyczny w Side","Muzeum Side","Wodospad Manavgat"],
'W lipcu i sierpniu, zwłaszcza w dni wymiany gości w hotelach, na D400 bywa tłoczno. Lądujesz po północy? Cena jest taka sama, a godzinę lądowania sprawdzamy na podstawie numeru lotu.',
('Jak to wygląda po przylocie','W formularzu podaj numer lotu i nazwę hotelu lub pensjonatu w Side. Zanim wylądujesz, kierowca zna już adres i czeka przy wyjściu z tabliczką z Twoim nazwiskiem. Jeśli numer lotu się zmieni, po prostu wyślij nam nowy. Powitanie na lotnisku jest bezpłatne.'),
[("Czy fotelik dziecięcy można dodać już po rezerwacji?","Tak, napisz do nas na WhatsAppie i podaj numer rezerwacji. Im wcześniej dasz znać, tym łatwiej go przygotować. Pierwszy fotelik w rezerwacji jest bezpłatny.")])
ENS={'centrum':'city-centre'}; TRS={v:k for k,v in ENS.items()}
REG={'centrum':'Şehir İçi','titreyen-gol':'Titreyen Göl'}
FOTO={'alanya':('alanya-otelleri',540,468,'Alanya – Czerwona Wieża i mury zamku nad zatoką'),'avsallar':('avsallar-otelleri',540,468,'Piaszczysta plaża w Avsallar'),'belek':('belek-otelleri',540,468,'Belek – park The Land of Legends'),'kemer':('kemer-otelleri',540,468,'Kemer – wieża zegarowa i góry Taurus'),'kundu':('kundu-otelleri',540,468,'Kundu – hotele i plaża z lotu ptaka'),'lara':('lara-otelleri',540,468,'Plaża i hotele w Larze'),'side':('side-otelleri',540,468,'Side – ruiny świątyni Apollina o zachodzie słońca'),'centrum':('antalya-sehir-ici-vip-transfer-kaleici-limani-520.webp',520,520,'Antalya – stary port w Kaleiçi')}
def bol(x,a,b): i=x.index(a);return x[i:x.index(b,i)+len(b)]
def oku(k): return open(f'../canli/bolge/en_antalya-airport-{ENS.get(k,k)}-transfer.html',encoding='utf-8').read()
def veri(k):
    s=oku(k); reg=re.search(r'data-region="([^"]*)"',s)[1]
    fy=[(i,f) for i,f in V['fiyat'].items() if i.startswith('ayt|b:') and i.split('|')[1][2:]=={'Şehir İçi':'Muratpaşa','Titreyen Göl':'Titreyengöl Mevkii'}.get(reg,reg)]
    assert len(fy)==1,(k,reg,[x for x,_ in fy]); f=fy[0][1]
    st=[html.unescape(re.sub('<[^>]+>','',x)) for x in re.findall(r'<div class="stat"><b>(.*?)</b>',s)]
    km=st[0].split()[0]; dk=int(re.sub(r'\D','',st[1]))
    en=[int(x.replace('.','')) for x in re.findall(r'"price":"?(\d+)',s)]
    if sorted(en)[:3]!=[f['p13'],f['p46'],f['psp']]: print('fiyat farkı: canlı hesap kullanıldı',k,en,[f['p13'],f['p46'],f['psp']])
    assert dk==f['dk'] and abs(float(km)-f['km'])<.6,(k,km,dk,f['km'],f['dk'])
    komsu=[TRS.get(x,x) for x in dict.fromkeys(re.findall(r'href="/en/antalya-airport-([a-z-]+)-transfer\.html"',s[s.index('Nearby Areas'):s.index('</article>')]))]
    cm=html.unescape(re.search(r'Is there a price difference between (.*?)\?',re.sub('<[^>]+>','',s))[1]).split(' and ')[1]
    return dict(s=s,reg=reg,f=f,km=km.replace('.',','),dk=dk,komsu=komsu,cmp=cm)
D={k:veri(k) for k in B}; ENAD={'Antalya City Centre':'centrum','Olympos':'olimpos'}
def kod(n): return ENAD.get(n) or next(k for k in B if B[k]['ad']==n)
L=lambda k:f'/pl/transfer-lotnisko-antalya-{k}.html'
tl=lambda n:Y.tl(n)
P=lambda *a:''.join(f'<p>{x}</p>\n' for x in a)
IY=lambda k:{'centrum':'Transfer do centrum Antalyi'}.get(k,f"Transfer {B[k]['ad']}")
OZET={}
def yap(k):
    g,d=B[k],D[k]; s,f=d['s'],d['f']; AD=L(k); do,w=g['do'],g['w']; km,dk=d['km'],d['dk']; a,b6,sp=f['p13'],f['p46'],f['psp']
    def tek(x,y,n=1):
        nonlocal s
        assert s.count(x)==n,(k,s.count(x),x[:90]); s=s.replace(x,y)
    TIT=f'Transfer z lotniska Antalya {do} – cena i czas przejazdu'
    if len(TIT)>62: TIT=f'Transfer z lotniska Antalya {do} – cena i czas'
    DES=f'Prywatny transfer z lotniska Antalya {do}: {km} km, ok. {dk} min. Stała cena za pojazd, bezpłatne powitanie, płatność u kierowcy. TÜRSAB nr 13848.'
    c=kod(d['cmp']); ca=D[c]['f']['p13']; fark=abs(ca-a)
    cev1='Tak.' if fark==0 else 'Prawie.' if fark<=150 else 'Nie.'
    cc=(f'Dla 1–3 pasażerów przejazd w jedną stronę kosztuje tyle samo: {tl(a)}.' if fark==0 else f"Dla 1–3 pasażerów przejazd w jedną stronę kosztuje {tl(a)} {do} i {tl(ca)} {B[c]['do']}.")
    FAQ=[(f"Ile kosztuje transfer z lotniska Antalya {do}?",f"Przejazd w jedną stronę {do} kosztuje {tl(a)} dla 1–3 pasażerów, {tl(b6)} dla 4–6 pasażerów i {tl(sp)} dla 7–11 pasażerów (Mercedes Sprinter). Cena dotyczy całego pojazdu i jest taka sama w obu kierunkach; zależnie od dokładnego adresu może się nieznacznie różnić. W formularzu zobaczysz ją także w euro."),
    (f"Jak długo jedzie się z lotniska w Antalyi {do}?",f"Trasa ma około {km} km, a przejazd trwa szacunkowo {dk} {dkk(dk)}. Czas zależy od ruchu, sezonu i pogody."),
    (f"Czy transfer {do} kosztuje tyle samo co {B[c]['do']}?",f"{cev1} {cc} Cena zależy od długości trasy między lotniskiem a Twoim adresem; dokładną kwotę zobaczysz po wybraniu adresu w formularzu."),
    ("Czy mogę od razu zarezerwować przejazd w obie strony?",f"Tak, wystarczy zaznaczyć w formularzu „W obie strony”. To dwa osobne transfery i za każdy płacisz kierowcy w dniu przejazdu. Dla 1–3 pasażerów przejazd {do} w obie strony kosztuje razem {tl(2*a)}."),
    (f"Jak zarezerwować transfer {do}?","W polach „Skąd” i „Dokąd” wpisz lotnisko oraz hotel lub adres i wybierz je z listy – cena pojawi się od razu. Uzupełnij dane i wyślij formularz, a voucher rezerwacji (PDF) otrzymasz e-mailem."),
    ("Co zrobić, jeśli mojego hotelu lub adresu nie ma na liście?","Wpisz nazwę ulicy, dzielnicy lub znanego miejsca w pobliżu i wybierz je z listy. Cenę obliczymy dla wskazanej lokalizacji. Numer domu lub nazwę willi podasz w polu ze szczegółami adresu, a w razie potrzeby poprosimy Cię o lokalizację na WhatsAppie."),
    ("Co, jeśli lot się opóźni albo zmienią się moje plany?","Godzinę lądowania sprawdzamy na podstawie numeru lotu, a przy opóźnieniu czekamy bezpłatnie. Przy anulowaniu co najmniej 24 godziny przed transferem zwracamy całą wpłaconą kwotę, a gdy zostało mniej niż 24 godziny – 50%. Przy anulowaniu mniej niż 4 godziny przed transferem lub w razie niestawienia się zwrotu nie ma. O zmianie lub anulowaniu daj nam znać na WhatsAppie jak najszybciej.")]+g['ek']
    i,j=s.index('<script type="application/ld+json">'),s.rindex('</script>',0,s.index('</head>'))+9
    org={"@type":"TravelAgency","@id":U+"/#firma","name":"Antalya Airport VIP","url":U+"/","telephone":"+905433442072"}
    q=lambda n,p:{"@type":"Offer","name":n,"price":str(p),"priceCurrency":"TRY"}
    bc=[("Strona główna",U+"/pl/"),("Popularne transfery",U+"/pl/popularne-transfery.html"),(g['ad'],U+AD)]
    LD=[{"@context":"https://schema.org","@type":"BreadcrumbList","itemListElement":[{"@type":"ListItem","position":n+1,"name":x,"item":y} for n,(x,y) in enumerate(bc)]},
    {"@context":"https://schema.org","@type":"FAQPage","mainEntity":[{"@type":"Question","name":x,"acceptedAnswer":{"@type":"Answer","text":y}} for x,y in FAQ]},
    {"@context":"https://schema.org","@type":"Service","name":f"Transfer z lotniska Antalya {do}","serviceType":"Transfer lotniskowy","provider":org,"areaServed":"Antalya" if k=='centrum' else g['ad']+", Antalya","url":U+AD,"offers":[q("1–3 pasażerów, w jedną stronę",a),q("4–6 pasażerów, w jedną stronę",b6),q("7–11 pasażerów (Sprinter), w jedną stronę",sp)]}]
    s=s[:i]+'\n'.join('<script type="application/ld+json">'+json.dumps(x,ensure_ascii=False,separators=(',',':'))+'</script>' for x in LD)+s[j:]
    s=kafa(s,k,TIT,DES,AD)
    R=d['reg']; fb=lambda fk,v:f'<span data-fb="{R}" data-fk="{fk}">{tl(v)}</span>'
    form=bol(s,'<div class="card" id="rezervasyon">','<section class="hhot')[:-len('<section class="hhot')]
    form=''.join(cev(x) if not x.startswith('<') else re.sub(r'\b(alt|title|aria-label)="([^"]*)"',lambda m:f'{m[1]}="'+cev(m[2])+'"',x) for x in re.findall(r'<[^>]+>|[^<]+',form))
    hx=bol(s,'<section class="hhot hbl"','</section>'); og=[];bas=None
    for t in re.findall(r'Nearby area: hotels for the .*?(?=<ul)|<ul class="hotl[^>]*>.*?</ul>',hx,re.S):
        if t.startswith('Nearby'): bas=kod(html.unescape(re.sub(r'\s+',' ',re.sub('<[^>]+>','',t))).strip()[len('Nearby area: hotels for the '):-len(' transfer')]); continue
        li=list(dict.fromkeys(html.unescape(re.sub('<[^>]+>','',x)).strip() for x in re.findall(r'<li>(.*?)</li>',t,re.S)))
        og.append((bas,[x for x in li if x and not re.fullmatch(r'[A-Z] Blok',x)]))
    assert og[0][0] is None and not any(x is None for x,_ in og[1:]),(k,og)
    kendi=og[0][1]; yakin=[(x,y) for x,y in og[1:] if y]; OZET[k]=(len(kendi),[(x,len(y)) for x,y in yakin])
    ul=lambda y:'<ul class="hotl">'+''.join('<li>'+html.escape(x,quote=False)+'</li>' for x in y)+'</ul>'
    if kendi: hh,hp=f'Do których hoteli {w} jeździmy?',f'Dowozimy gości z lotniska Antalya do hoteli {w} oraz do apartamentów, pensjonatów i prywatnych adresów. Poniżej znajdziesz przykłady; lista nie obejmuje każdego obiektu w okolicy.'
    else: hh,hp=f'Dojazd pod dowolny adres {w}',f'Dowozimy gości z lotniska Antalya do hoteli, domów i mieszkań {w}. Wpisz w formularzu nazwę obiektu, osiedla lub ulicy. Poniżej znajdziesz przykłady hoteli w sąsiednich miejscowościach.'
    hot=(ul(kendi) if kendi else '')+''.join(f'<h3>W pobliżu: <a href="{L(x)}">hotele {B[x]["w"]}</a></h3>'+ul(y) for x,y in yakin)
    if k in FOTO:
        n,W,H,alt=FOTO[k]; src='/yd/img/'+(n if n.endswith('webp') else f'{n}-antalya-havalimani-vip-transfer-{W}.webp')+'?v=20261222a'
        fig=f'<figure style="text-align:center"><img src="{src}" width="{W}" height="{H}" alt="{alt}" loading="lazy" decoding="async" style="max-width:460px;width:100%;height:auto;margin:0 auto;border-radius:14px"><figcaption>{g["ad"]}, około {dk} {dkk(dk)} jazdy z lotniska Antalya</figcaption></figure>'
    else: fig=f'<figure><img src="/img/antalya-havalimani-vip-transfer-siyah-mercedes-vito-800.webp?v=e121a8e7" width="{VW}" height="{VH}" alt="Mercedes Vito – prywatny transfer z lotniska Antalya {do}" loading="lazy" decoding="async"><figcaption>Prywatny transfer Mercedesem Vito</figcaption></figure>'
    kar=f'<h2>{g["kar"][0]}</h2>\n'+P(g['kar'][1]) if g['kar'] else ''
    h2=lambda x:x[0].upper()+x[1:]
    main=f'''<main id="main">
<div class="hero"><div class="wrap hgrid h3">
  <div class="txt ha">
    <nav class="bc" aria-label="Ścieżka nawigacji"><a href="/pl/">Strona główna</a><i>›</i><a href="/pl/popularne-transfery.html">Popularne transfery</a><i>›</i><span aria-current="page">{g['ad']}</span></nav>
    <h1>Transfer z lotniska Antalya {do}</h1>
    <p>{g['lead']}</p>
    <div class="stats"><div class="stat"><b>{km} km</b><span>Odległość od lotniska</span></div><div class="stat"><b>≈{dk} min</b><span>Szacowany czas</span></div><div class="stat"><b>{fb('p13',a)}</b><span>1–3 pasażerów</span></div><div class="stat"><b>{fb('p46',b6)}</b><span>4–6 pasażerów</span></div></div>
    <div class="cta"><a class="btn p" href="#rezervasyon">Zarezerwuj teraz</a><a class="btn g" href="https://wa.me/905433442072" target="_blank" rel="noopener">WhatsApp</a></div>
  </div>
  {form.strip()}
  <section class="hhot hbl" aria-labelledby="hhot-t"><h2 id="hhot-t">{hh}</h2><p>{hp}</p>{hot}<p class="hnote">Nazwy hoteli podajemy wyłącznie w celu wskazania lokalizacji; nie mamy oficjalnych powiązań z tymi obiektami. Jeśli Twojego hotelu nie ma na liście, wpisz jego nazwę lub adres w polu „Dokąd” w formularzu.</p></section>
</div></div>

<section><div class="wrap agrid">
<article class="art">
<h2>Prywatny transfer lotnisko Antalya – {g['ad'] if k!='centrum' else 'centrum miasta'}</h2>
{fig}
{P(f'Antalya Airport VIP wozi gości prywatnym samochodem z lotniska Antalya (AYT) {do} i z powrotem. Pojazd jest zarezerwowany tylko dla Ciebie: nie dosiadają się obcy pasażerowie i nie zatrzymujemy się pod innymi hotelami.',g['giris']+' Rezerwacja przez formularz powyżej zajmuje kilka minut.')}<h2>{g['ad']} w skrócie</h2>
{P(*g['hak'])}<h3>Co zobaczyć w okolicy</h3>
<ul class="chips">{''.join(f'<li>{x}</li>' for x in g['gez'])}</ul>
{kar}<h2>Czas przejazdu i odległość</h2>
<p>Z lotniska Antalya {do} jest około <strong>{km} km</strong>, a przejazd trwa szacunkowo <strong>{dk} {dkk(dk)}</strong>. Czas zależy od ruchu, sezonu i pogody.</p>
{P(g['yol'])}<h2>Ceny transferu {do}</h2>
<div class="tw"><table class="pt"><thead><tr><th>Pasażerowie</th><th>W jedną stronę</th><th>W obie strony (2 transfery)</th></tr></thead><tbody>
<tr><td>1–3 pasażerów (Mercedes Vito)</td><td><b>{fb('p13',a)}</b></td><td><b>{fb('p13x2',2*a)}</b></td></tr>
<tr><td>4–6 pasażerów (Mercedes Vito)</td><td><b>{fb('p46',b6)}</b></td><td><b>{fb('p46x2',2*b6)}</b></td></tr>
<tr><td>7–11 pasażerów (Mercedes Sprinter)</td><td><b>{fb('psp',sp)}</b></td><td><b>{fb('pspx2',2*sp)}</b></td></tr></tbody></table></div>
{P('Ceny dotyczą całego pojazdu i są takie same z lotniska do hotelu i z hotelu na lotnisko. '+('Tabela pokazuje ceny do ścisłego centrum' if k=='centrum' else f"Tabela pokazuje ceny do centrum miejscowości {g['ad']}" if not do.startswith('do dzielnicy') else f"Tabela pokazuje ceny do środka dzielnicy {g['ad']}")+'; dokładną kwotę dla Twojego adresu obliczy formularz. Za każdy transfer płacisz kierowcy w samochodzie.')}<h2>Najczęstsze pytania</h2>
{''.join(f'<details class="faq" open><summary>{x}</summary><p>{y}</p></details>' for x,y in FAQ)}
<h2>Transfery w pobliżu</h2>
<ul class="chips">{''.join(f'<li><a href="{L(x)}">{IY(x)}</a></li>' for x in d['komsu'])}<li><a href="/pl/popularne-transfery.html">Wszystkie regiony</a></li></ul>
</article>
<aside class="side" aria-label="Najważniejsze informacje">
<div class="box"><h2>W skrócie</h2><dl><dt>Region</dt><dd>{g['ad']}</dd><dt>Odległość</dt><dd>≈ {km} km</dd><dt>Szacowany czas</dt><dd>≈ {dk} min</dd><dt>1–3 / 4–6 pasażerów</dt><dd>{fb('p13',a)} / {fb('p46',b6)}</dd><dt>Płatność</dt><dd>U kierowcy w samochodzie</dd></dl>
<a class="btn p" href="#rezervasyon">Zarezerwuj teraz</a><a class="btn g" href="https://wa.me/905433442072" target="_blank" rel="noopener">Napisz na WhatsAppie</a></div>
<div class="box"><h2>W pobliżu</h2>{''.join(f'<a class="lk" href="{L(x)}">{IY(x)}</a>' for x in d['komsu'])}<a class="lk" href="/pl/popularne-transfery.html">Wszystkie regiony</a></div>
</aside>
</div></section>
<div class="band"><h2 data-t="ct">Zarezerwuj transfer</h2><a class="btn k" href="#rezervasyon" data-t="c1">Zarezerwuj</a><a class="btn" href="https://wa.me/905433442072" target="_blank" rel="noopener">WhatsApp</a></div>
</main>'''
    s=s.replace(bol(s,'<main id="main">','</main>'),main)
    return s
def dkk(n): return 'minuty' if n%10 in(2,3,4) and n%100 not in(12,13,14) else 'minut'
def kafa(s,k,TIT,DES,AD):
    """Baş bölüm, menü, alt bilgi: bölge ve liste sayfalarında ortak"""
    def tek(x,y):
        nonlocal s
        assert s.count(x)==1,(k,s.count(x),x[:90]); s=s.replace(x,y)
    en=re.search(r'<link rel="canonical" href="([^"]*)"',s)[1]
    tek('<html lang="en">','<html lang="pl">')
    s=re.sub(r'<title>.*?</title>',f'<title>{TIT}</title>',s,count=1)
    s=re.sub(r'(<meta property="og:title" content=")[^"]*',lambda m:m[1]+TIT,s)
    s=re.sub(r'(<meta (?:name="description"|property="og:description") content=")[^"]*',lambda m:m[1]+DES,s)
    tek(f'<link rel="canonical" href="{en}">',f'<link rel="canonical" href="{U}{AD}">')
    tek(f'<meta property="og:url" content="{en}">',f'<meta property="og:url" content="{U}{AD}">')
    ru=re.search(r'<link rel="alternate" hreflang="ru"[^>]*>',s)[0]; tek(ru,ru+f'\n<link rel="alternate" hreflang="pl" href="{U}{AD}">')
    tek('<meta property="og:locale" content="en_GB">','<meta property="og:locale" content="pl_PL">')
    tek('<meta property="og:locale:alternate" content="tr_TR">','<meta property="og:locale:alternate" content="tr_TR">\n<meta property="og:locale:alternate" content="en_GB">')
    tek('</head>','<style>.vopt small .pp{text-transform:none!important}.stat b span{font:inherit;color:inherit;display:inline;margin:0}.card .sub{text-wrap:balance}</style>\n</head>')
    lang=bol(s,'<div class="y-langs">','</div>').replace('class="lg on"','class="lg"').replace(' aria-current="true"','')
    lang=lang.replace('</div>',f'<a class="lg on" data-l="pl" href="{AD}" hreflang="pl" lang="pl" aria-current="true">PL</a></div>')
    hd=bol(ana,'<a class="skip"','</header>')
    hd=hd.replace(bol(hd,'<div class="y-langs">','</div>'),lang).replace('<a href="/pl/" class="on" aria-current="page">','<a href="/pl/">')
    hd=hd.replace(f'<a href="{AD}">',f'<a href="{AD}" class="on" aria-current="page">')
    s=s.replace(bol(s,'<a class="skip"','</header>'),hd)
    for x,y in (('<footer','</footer>'),('<div class="y-fab"','</div>'),('<div class="ck" id="ck"','</a></div>')): s=s.replace(bol(s,x,y),bol(ana,x,y))
    tek('<script src="/assets/app.js?v=235699ae93"></script>','<script src="/assets/dil/pl.js?v=0d0678f9"></script>\n<script src="/assets/app.js?v=235699ae93"></script>\n<script src="/assets/dil/ortak.js?v=a7225dad"></script>')
    return s
from PIL import Image
VW,VH=Image.open('varlik/_img_antalya-havalimani-vip-transfer-siyah-mercedes-vito-800.webp').size
# --- liste sayfası
def liste():
    s=open('../canli/bolge/en_popular.html',encoding='utf-8').read(); AD='/pl/popularne-transfery.html'
    TIT='Transfery z lotniska Antalya – ceny do 48 miejscowości'
    DES='Prywatne transfery z lotniska Antalya: Lara, Belek, Kemer, Side, Alanya, Kaş i inne, razem 48 regionów. Sprawdź odległość, czas przejazdu i cenę.'
    G={'Antalya City Centre and Surroundings':'Antalya – centrum i okolice','Belek and Serik':'Belek i Serik','Kemer and Surroundings':'Kemer i okolice','Taurus Mountains and Highland Towns':'Miasteczka w górach Taurus'}
    gr=[]
    for h,body in re.findall(r'<div class="grp"><h2>(.*?)</h2><div class="rg">(.*?)</div></div>(?=<div class="grp">|\n)',s,re.S):
        ks=[TRS.get(x,x) for x in re.findall(r'href="/en/antalya-airport-([a-z-]+)-transfer',body)]; gr.append((html.unescape(h),ks))
    assert sum(len(x) for _,x in gr)==48,gr
    print([h for h,_ in gr if h not in G and h not in GR2]); G.update(GR2)
    kart=lambda k:f'<a class="rc" href="{L(k)}"><b>{B[k]["ad"]}</b><small>{D[k]["km"]} km · ≈{D[k]["dk"]} min</small><div class="pr"><span>1–3 pasażerów<i data-fb="{D[k]["reg"]}" data-fk="p13">{tl(D[k]["f"]["p13"])}</i></span><span>4–6 pasażerów<i data-fb="{D[k]["reg"]}" data-fk="p46">{tl(D[k]["f"]["p46"])}</i></span></div><span class="go">{IY(k)} →</span></a>'
    i,j=s.index('<script type="application/ld+json">'),s.rindex('</script>',0,s.index('</head>'))+9
    LD=[{"@context":"https://schema.org","@type":"BreadcrumbList","itemListElement":[{"@type":"ListItem","position":1,"name":"Strona główna","item":U+"/pl/"},{"@type":"ListItem","position":2,"name":"Popularne transfery","item":U+AD}]},
    {"@context":"https://schema.org","@type":"ItemList","name":"Transfery z lotniska Antalya","itemListElement":[{"@type":"ListItem","position":n+1,"name":f"Transfer z lotniska Antalya {B[k]['do']}","url":U+L(k)} for n,k in enumerate(k for _,x in gr for k in x)]}]
    s=s[:i]+'\n'.join('<script type="application/ld+json">'+json.dumps(x,ensure_ascii=False,separators=(',',':'))+'</script>' for x in LD)+s[j:]
    s=kafa(s,'liste',TIT,DES,AD)
    main=f'''<main id="main">
<div class="ph"><div class="wrap"><nav class="bc" aria-label="Ścieżka nawigacji"><a href="/pl/">Strona główna</a><i>›</i><span aria-current="page">Popularne transfery</span></nav>
<h1>Popularne transfery z lotniska Antalya</h1>
<p class="lead">Prywatne transfery między lotniskiem Antalya (AYT) a 48 regionami, od Lary po Alanyę i od Kemer po Kaş. Wybierz miejscowość, a zobaczysz odległość, szacowany czas, ceny i hotele.</p></div></div>
<section><div class="wrap">
{''.join(f'<div class="grp"><h2>{G[h]}</h2><div class="rg">{"".join(map(kart,x))}</div></div>' for h,x in gr)}
<div class="art">
<h2>Od czego zależy cena transferu?</h2>
<p>Cenę obliczamy na podstawie rzeczywistej długości trasy między lotniskiem a Twoim adresem. Na krętych drogach w stronę Kemer i w góry doliczamy niewielki dodatek zależny od odległości; jest on już uwzględniony w podanych cenach. Ceny na kartach dotyczą centrum danej miejscowości: osobno dla 1–3 i 4–6 pasażerów, a grupy 7–11 osób jadą Mercedesem Sprinterem. Z lotniska do hotelu i z hotelu na lotnisko płacisz tyle samo.</p>
<p>Przejazd w obie strony to dwa osobne transfery, a za każdy płacisz kierowcy w dniu przejazdu. Jeśli lot się opóźni, czekamy bezpłatnie.</p>
<h2>Jak sprawdzić cenę dla mojego adresu?</h2>
<p>W polach „Skąd” i „Dokąd” w formularzu wpisz lotnisko oraz nazwę hotelu, osiedla lub dzielnicy i wybierz je z listy; dokładna cena pojawi się od razu. Tak samo sprawdzisz cenę przejazdu między dwiema miejscowościami, na przykład z Lary do Kemer. Jeśli Twojego adresu nie ma na liście, wpisz nazwę ulicy, dzielnicy lub wsi.</p>
<p>Czasy i odległości są szacunkowe i zależą od ruchu, sezonu i pogody.</p>
</div>
</div></section>
<div class="band"><h2 data-t="ct">Zarezerwuj transfer</h2><a class="btn k" href="/pl/#rezervasyon" data-t="c1">Zarezerwuj</a><a class="btn" href="https://wa.me/905433442072" target="_blank" rel="noopener">WhatsApp</a></div>
</main>'''
    return s.replace(bol(s,'<main id="main">','</main>'),main)
GR2={'Side and Manavgat':'Side i Manavgat','Alanya and Surroundings':'Alanya i okolice','Lycian Coast – from Olympos to Kaş':'Wybrzeże licyjskie – od Olympos do Kaş'}
if __name__=='__main__':
    os.makedirs('cikti/site/pl',exist_ok=True)
    try: SL=liste()
    except KeyError as e: print('grup',e); sys.exit(1)
    S={L(k):yap(k) for k in B}; S['/pl/popularne-transfery.html']=SL; S['/pl/index.html']=ana
    for p,x in S.items(): open('cikti/site'+p,'w',encoding='utf-8').write(x)
    print({k:v for k,v in OZET.items() if v[0]<3 or k in('kas','lara')})
    print(len(S),'sayfa; çevrilmeyen:',sorted(Y.eksik))
    kal={}
    for p,x in S.items():
        for h in set(re.findall(r'href="(/(?!pl/|yd/|img/|assets/)[^"]*)"',x)): kal[h]=kal.get(h,0)+1
        for h in set(re.findall(r'href="(/pl/[^"#]*)',x)):
            if h!='/pl/' and h not in S: print('KIRIK',p,h)
    print({h:n for h,n in kal.items() if n>2}); u=[(len(re.search('<title>(.*?)</title>',x)[1]),len(re.search('name="description" content="(.*?)"',x)[1]),p) for p,x in S.items()]
    print('başlık',min(u)[0],max(u)[0],'açıklama',min(x[1] for x in u),max(x[1] for x in u))
