import re,json,html,base64,sys,subprocess,os,hashlib
KLS=os.path.dirname(os.path.abspath(__file__)); sys.path.insert(0,KLS)
from ortak import DIL,DILLER,PK,ADR,SURUM,CSS_DL,secici,hrefler,temizle
M=PK[DIL]; D=M.D; BOLGE=M.BOLGE; KOD=getattr(M,'KOD',DIL.upper()); KM=getattr(M,'KM','km'); DK=getattr(M,'DK','min'); TRK=getattr(M,'TRANSFER_K','Transfer'); KIR=getattr(M,'YER_KIRIL',False)
TYAD=lambda k,n:M.IY(k,M.B[k]) if getattr(M,'TR_IY',False) else TRK+' '+YAD(k,n)   # alt menü bağlantısı; TR_IY: yer adını çeken dil (Litvanca: Pervežimas į Beleką)
YAD=lambda k,n:M.B[k]['ad'] if KIR else n           # menüdeki yer adı: Kiril yazan dilde bölge metninden
s=temizle(open('canli/home-en.html',encoding='utf-8').read())
V=json.load(open(KLS+'/kayit/yanit.json'))
def tek(a,b,n=1):
    global s
    c=s.count(a)
    assert c>=1 and (n is None or c==n),(c,a[:90])
    s=s.replace(a,b)
def rx(p,r,n=1,f=re.S):
    global s
    s,c=re.subn(p,r,s,flags=f); assert (c==n if n else c>0),(c,p[:90])
U='https://antalyaairportvip.com'
# --- head
tek('<html lang="en">',f'<html lang="{DIL}">')
tek(f'<link rel="canonical" href="{U}/en/">',f'<link rel="canonical" href="{U}/{DIL}/">')
tek(f'<link rel="alternate" hreflang="ru" href="{U}/ru/">',f'<link rel="alternate" hreflang="ru" href="{U}/ru/">\n'+hrefler(''))
tek('<meta property="og:locale:alternate" content="tr_TR">','<meta property="og:locale:alternate" content="tr_TR">\n<meta property="og:locale:alternate" content="en_GB">')
tek(f'<meta property="og:url" content="{U}/en/">',f'<meta property="og:url" content="{U}/{DIL}/">')
# --- menü: yalnız o dilde bulunacak sayfalar
def bl(k,ad=None): return f'<a href="{M.adres(k)}">{ad or BOLGE.get(k)}</a>'
G=lambda t,ks:'<div class="ddg"><b>'+t+'</b>'+''.join(bl(k,M.HAVA_MENU+' – '+(n if k=='centrum' else YAD(k,n))) for k,n in ks)+'</div>'
nav=(f'<nav class="y-nav" aria-label="{M.ANAMENU}"><a href="/{DIL}/" class="on" aria-current="page">{M.ANASAYFA}</a><div class="y-dd"><button type="button" aria-expanded="false">{M.TRANSFERLER}</button><div class="y-ddm">'
 +G(M.GRUP[0],[('lara','Lara'),('kundu','Kundu'),('konyaalti','Konyaaltı'),('centrum',M.MERKEZ_MENU)])
 +G(M.GRUP[1],[('belek','Belek'),('side','Side'),('manavgat','Manavgat')])
 +G(M.GRUP[2],[('beldibi','Beldibi'),('kemer','Kemer'),('tekirova','Tekirova')])
 +G(M.GRUP[3],[('avsallar','Avsallar'),('alanya','Alanya'),('mahmutlar','Mahmutlar')])
 +f'<a class="ddall" href="{M.LISTE}">{M.TUM} →</a></div></div>'
 f'<a href="/{DIL}/#fiyatlar">{M.FIYAT}</a><a href="/{DIL}/#{M.C_NEDEN}">{M.NEDEN}</a><a href="/{DIL}/#sss">{M.SSS}</a><a href="/{DIL}/#{M.C_ILET}">{M.ILETISIM}</a></nav>')
rx(r'<nav class="y-nav".*?</nav>',lambda m:nav)
tek('<a class="lg on" data-l="en" href="/en/" hreflang="en" lang="en" aria-current="true">EN</a>','<a class="lg" data-l="en" href="/en/" hreflang="en" lang="en">EN</a>')
rx(r'(<a class="lg" data-l="ru"[^>]*>RU</a>)',lambda m:m[1]+secici(''))
# --- hizmet kartları
tek('<a class="svc" href="/en/tours/">','<a class="svc" href="https://wa.me/905433442072" target="_blank" rel="noopener">')
# --- otel listesi → bölge sayfaları
def otl(m):
    b=re.search(r'<span>(\w+) ·',m[0])[1]; k={v:k for k,v in BOLGE.items()}[b]
    return re.sub(r'href="[^"]*"',f'href="{M.adres(k)}"',m[0])
i=s.index('<div class="y-hl">');j=s.index('</aside>')
h,n=re.subn(r'<a href="/en/blog/hotels/[^"]*"><b>.*?</a>',otl,s[i:j]);assert n==16
s=s[:i]+h+s[j:]
tek('href="/en/blog/antalya-hotels-distance-to-airport.html"','href="#rezervasyon"')
# --- fiyat kartları: bölge sayfasına gider; ham fiyat güncel (canlı) TL
s=re.sub(r'<a class="pc" href="/en/blog/hotels/([a-z]+)-hotels\.html"',lambda m:f'<a class="pc" href="{M.adres(m[1])}"',s)
P={k.split(':')[1].split('|')[0]:v['p13'] for k,v in V['liste']['f'].items()}
def tl(n): return f'{n:,}'.replace(',','.')+' TL'
s,n=re.subn(r'(<em data-fb="([^"]+)" data-fk="p13">)[^<]*',lambda m:m[1]+tl(P[m[2]]),s);assert n==12
tek('<a class="y-lk" href="/en/blog/hotels/">Antalya Hotels Guide</a>','')
# --- neden biz: ayrıntı sayfaları Lehçede yok → bağlantısız kart
rx(r'<a href="/en/about-us/[a-z0-9-]+\.html">(<svg.*?</small>)<u>Details →</u></a>',r'<a>\1</a>',6)
tek('<h2 class="y-h" style="margin-top:44px">',f'<h2 class="y-h" id="{M.C_NEDEN}" style="margin-top:44px">')
rx(r'<section class="y-full" id="is-ortagi".*?</section>\s*','')
# --- alt bilgi
f0=s.index('<h2 class="fh">ANTALYA AIRPORT VIP</h2>');f1=s.index('</div>',f0)
s=s[:f0]+(f'<h2 class="fh">ANTALYA AIRPORT VIP</h2><a href="/{DIL}/#fiyatlar">{M.FIYAT}</a><a href="/{DIL}/#{M.C_NEDEN}">{M.NEDEN}</a><a href="/{DIL}/#sss">{M.SSS}</a><a href="/{DIL}/#rezervasyon">{M.REZ}</a>'
 f'<a href="/en/cancellation-policy.html" hreflang="en">{M.IPTAL}</a><a href="/en/privacy-policy.html" hreflang="en">{M.GIZLI}</a><a href="/app/">{M.UYG}</a>')+s[f1:]
f0=s.index('<h2 class="fh">ANTALYA HOTELS VIP TRANSFER</h2>');f1=s.index('</div>',f0)
D8=[('bogazkent','Boğazkent'),('evrenseki','Evrenseki'),('colakli','Çolaklı'),('okurcalar','Okurcalar'),('konakli','Konaklı'),('camyuva','Çamyuva'),('cirali','Çıralı'),('kas','Kaş')]
s=s[:f0]+f'<h2 class="fh">{M.DAHA}</h2>'+''.join(bl(k,TYAD(k,n)) for k,n in D8)+f'<a href="{M.LISTE}" style="font-weight:600;color:var(--t6)">{M.TUM} →</a>'+s[f1:]
tek('<div><h2 class="fh">CONTACT</h2>',f'<div id="{M.C_ILET}"><h2 class="fh">CONTACT</h2>')
i=s.index('<div class="y-fb"><nav>');j=s.index('<a href="#" class="ckp"',i)
s=s[:i]+f'<div class="y-fb"><nav><a href="/en/cancellation-policy.html" hreflang="en">{M.IPTAL}</a><a href="/en/privacy-policy.html" hreflang="en">{M.GIZLI}</a>'+s[j:]
# --- kalan adresler
s=s.replace('/en/antalya-airport-city-centre-transfer.html',M.adres('centrum'))
s=re.sub(r'/en/antalya-airport-([a-z-]+)-transfer\.html',lambda m:M.adres(m[1]),s)
s=s.replace('/en/popular-transfers.html',M.LISTE)
s=s.replace('class="y-brand" href="/en/"',f'class="y-brand" href="/{DIL}/"')
s=s.replace('L="Image %d"',f'L="{M.FOTOG} %d"')
# --- metinler
JS=os.path.normpath(KLS+f'/../../yeni-dil/js/{DIL}.js')
T=json.loads(subprocess.run(['node','-e',"const fs=require('fs'),vm=require('vm');const c={};c.window=c;vm.createContext(c);vm.runInContext(fs.readFileSync('canli/data.js','utf8')+fs.readFileSync('"+JS+"','utf8')+';this.__T=T',c);process.stdout.write(JSON.stringify({e:c.__T.en,p:c.__T[c.EKDIL.kod]}))"],capture_output=True,text=True).stdout)
S=dict(D)
for k,v in T['e'].items(): S.setdefault(v,T['p'][k])
eksik=set()
IZIN=re.compile(r'^(Antalya Airport VIP|ANTALYA AIRPORT VIP|Mercedes (Vito|Sprinter)|WHATSAPP|TELEGRAM|E-MAIL|@Antalyaairportvip|info@.*|Instagram|Facebook|TR|EN|DE|RU|'+'|'.join([x.upper() for x in DILLER]+[PK[x].AD for x in DILLER])+'|(TL|EUR|USD|GBP) .|[0-9.]+ TL|AYT|.*(Hotel|Resort|Antalya|Belek|Sungate|Kemer|Carya|Prestige|Bay)|'+'|'.join(BOLGE.values())+')$')
def birim(k):
    k=k.replace('.',',')
    if ' · ' in k and not re.match(r'^[\d,]+ km',k): a,b=k.split(' · ',1); k=(S.get(a,a) if KIR else a)+' · '+b
    return re.sub(r' min$',' '+DK,k.replace(' km',' '+KM))
def cev(t):
    raw=t.strip()
    if not raw or not re.search(r'[A-Za-zÀ-ž]',raw): return t
    k=html.unescape(raw); r=None
    if k in S: r=S[k]
    elif re.match(r'^[\w ]+ · [\d.]+ km · ≈\d+ min$',k) or re.match(r'^[\d.]+ km · ≈\d+ min$',k): r=birim(k)
    elif re.match(r'^Passenger (\d) – Full Name \(optional\)$',k): r=T['p']['yn'].replace('{n}',k[10])
    else:
        for e in ('ebk','ebr','erb','efl','esh'):
            p=re.escape(T['e'][e]).replace(re.escape('{p}'),r'([\d.]+ TL)'); m=re.match('^'+p+'$',k)
            if m: r=T['p'][e].replace('{p}',m[1])
    if r is None:
        if not IZIN.match(k) and raw not in CEVRILI: eksik.add(raw)
        return t
    return t.replace(raw,html.escape(r,quote=False))
# yapıda doğrudan Lehçe yazdıklarımız
CEVRILI=set(re.findall(r'>([^<>]+)<',nav))|{KOD,M.ANAMENU,f'{KOD} – {M.DIGER}',M.DAHA,M.FIYAT,M.NEDEN,M.SSS,M.REZ,M.IPTAL,M.GIZLI,M.UYG,M.TUM+' →'}|{TYAD(k,n) for k,n in D8}
out=[];
for blk in re.split(r'(<script.*?</script>|<style.*?</style>|<!--.*?-->|<!DOCTYPE[^>]*>)',s,flags=re.S):
    if blk.startswith('<script type="application/ld+json"') or 'application/ld+json' in blk[:60]:
        a,js,z=re.match(r'(<script[^>]*>)(.*)(</script>)',blk,re.S).groups(); o=json.loads(js)
        def w(x):
            if isinstance(x,dict): return {k:(w(v) if k in('mainEntity','acceptedAnswer','name','text','description') else v) for k,v in x.items()}
            if isinstance(x,list): return [w(v) for v in x]
            if isinstance(x,str): return html.unescape(cev(html.escape(x,quote=False)))
            return x
        o=w(o)
        if o['@type']=='WebSite': o['url']=U+f'/{DIL}/';o['inLanguage']=DIL
        out.append(a+json.dumps(o,ensure_ascii=False,separators=(',',':'))+z)
    elif blk.startswith(('<script','<style','<!')): out.append(blk)
    else:
        def tag(m):
            if m[2]: return cev(m[2])
            return re.sub(r'\b(alt|title|aria-label|content)="([^"]*)"',lambda a:a[0] if a[1]=='content' and re.match(r'(width=|index|website|https?:|summary|#|[a-z]{2}_[A-Z]{2}$)',a[2]) and a[2]!='en_GB_' else f'{a[1]}="'+cev(a[2]).replace('"','&quot;')+'"',m[1])
        out.append(re.sub(r'(<[^>]+>)|([^<]+)',tag,blk))
s=''.join(out)
s=s.replace('<meta property="og:locale" content="en_GB">',f'<meta property="og:locale" content="{M.OG}">')
tek('</head>','<style>.y-hero h1{padding-bottom:.12em}.vopt small .pp{text-transform:none!important}.y-right-col .sub{text-wrap:balance}</style>\n'+CSS_DL+'</head>')
# --- betikler: Lehçe metin app.js'ten önce; euro, +48 ve uçuş etiketi app.js'ten sonra
def betik(x):
    a=re.findall(r'<script src="/assets/app\.js\?v=\w+"></script>',x); assert len(a)==1
    return x.replace(a[0],f'<script src="/assets/dil/{DIL}.js?v={SURUM(DIL)}"></script>\n{a[0]}\n<script src="/assets/dil/ortak.js?v={SURUM("ortak")}"></script>')
s=betik(s)
print('ÇEVRİLMEYEN:',sorted(eksik))
print('kalan /en/ bağlantıları:',sorted(set(re.findall(r'href="(/en/[^"]*)"',s))))
os.makedirs(f'cikti/site/{DIL}',exist_ok=True)

# ================= ÖRNEK (tek dosya, çevrimdışı) =================
import mimetypes
def veri(u):
    f='varlik/'+re.sub(r'\?.*','',u).replace('/','_')
    mt='font/woff2' if f.endswith('woff2') else 'image/webp' if f.endswith('webp') else mimetypes.guess_type(f)[0]
    return f'data:{mt};base64,'+base64.b64encode(open(f,'rb').read()).decode()
sc=lambda x:'<script>'+x.replace('</script','<\\/script')+'</script>'
def ornek(o,yol):
    o=re.sub(r'<script>/\* sayfa yenilenince.*?</script>','',o,count=1,flags=re.S)
    o=re.sub(r'<link rel="(preload|icon|apple-touch-icon|canonical|alternate)"[^>]*>\n?','',o)
    o=o.replace('content="index,follow,max-image-preview:large"','content="noindex,nofollow"')
    o=re.sub(r' (?:data-)?srcset="[^"]*"','',o); o=o.replace('x.srcset=x.dataset.srcset;','')
    def k1(m):
        u=m[2]
        return m[1]+veri(u)+'"' if os.path.exists('varlik/'+re.sub(r'\?.*','',u).replace('/','_')) else m[0]
    o=re.sub(r'((?:data-)?src=")(/(?:yd|img)[^"]*)"',k1,o)
    o=re.sub(r'@font-face\{[^}]*cyrillic[^}]*\}','',o)
    o=re.sub(r'url\((/assets/fonts/[^)]*)\)',lambda m:'url('+veri(m[1])+')',o)
    o=o.replace(' loading="lazy"','')
    appjs=open('canli/app.js',encoding='utf-8').read(); data=open('canli/data.js',encoding='utf-8').read()
    kok=open(KLS+'/ornek-kok.js',encoding='utf-8').read().replace('__DIL__',DIL).replace('__YANIT__',json.dumps(V,ensure_ascii=False,separators=(',',':')))
    o=re.sub(r'<link rel="stylesheet"[^>]*>',lambda m:'<style>'+re.sub(r'@font-face\{[^}]*cyrillic[^}]*\}','',re.sub(r'url\((/assets/fonts/[^)]*)\)',lambda k:'url('+veri(k[1])+')',open('canli/tema.css',encoding='utf-8').read()))+'</style>',o)
    o=re.sub(r'<script src="/assets/data\.js[^"]*"></script>',lambda m:sc(kok)+sc(data+';window.ADS={id:"",etiket:{}};'),o)
    o=o.replace(f'<script src="/assets/dil/{DIL}.js?v={SURUM(DIL)}"></script>',sc(open(JS,encoding='utf-8').read()))
    o=o.replace(f'<script src="/assets/dil/ortak.js?v={SURUM("ortak")}"></script>',sc(open(os.path.dirname(JS)+'/ortak.js',encoding='utf-8').read()))
    o=re.sub(r'<script src="/assets/app\.js\?v=\w+"></script>',lambda m:sc(appjs.replace('var LIVE=!/claude/i.test(location.hostname)','var LIVE=false')),o)
    o=re.sub(r'<body([^>]*)>',lambda m:'<body'+m[1]+'><div id="ornk" lang="tr">ÖRNEK SAYFA – yayında değil. Formu deneyebilirsiniz, hiçbir yere gönderilmez.</div><style>#ornk{background:#b3261e;color:#fff;text-align:center;font:600 13.5px/1.35 Barlow,sans-serif;padding:7px 12px}#ornt{position:fixed;left:50%;bottom:90px;transform:translateX(-50%);z-index:9999;background:#222;color:#fff;padding:12px 18px;border-radius:10px;font:600 15px/1.35 Barlow,sans-serif;max-width:88vw;text-align:center}</style>',o,count=1)
    kalan=set(re.findall(r'(?:src|href)="(/(?:yd|img|assets)[^"]*)"',o))|set(re.findall(r'url\((/[^)]*)\)',o))
    print('örnekte dışarıya giden dosya:',kalan, 'boyut MB',round(len(o)/1e6,2))
    open(yol,'w',encoding='utf-8').write(o)


if __name__=='__main__': ornek(s,f'cikti/{DIL}-ana-sayfa-ornegi.html')
