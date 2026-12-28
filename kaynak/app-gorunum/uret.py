#!/usr/bin/env python3
"""Uygulama (/app/) gorunumu = sitenin mobil gorunumu. Kaynak: 4 canli ana sayfa + site metinleri + bu klasordeki ceviriler.
Kullanim: python3 -I uret.py <kaynak klasoru: home-{tr,en,de,ru}.html, site-T.json, app/index.html> <cikti klasoru (app-gorunum/dosya)>
Cikti: index.html, gorunum.css, gorunum.js, icerik/<dil>.json. app.js, i18n*.js ve style.css'e DOKUNULMAZ."""
import re,json,sys,os,html,hashlib
K,C=sys.argv[1],sys.argv[2]; B=os.path.dirname(os.path.abspath(__file__))
def oku(p): return open(p,encoding='utf-8').read()
CEV=json.loads(oku(f'{B}/ceviri.json')); FRM=json.loads(oku(f'{B}/form.json')); ST=json.loads(oku(f'{K}/site-T.json'))
D4=['tr','en','de','ru']; D6=['pl','nl','uk','ar','fr','cs']
def ara(s,a,b,ic=True):
    i=s.index(a); j=s.index(b,i+len(a)); return s[i+len(a):j] if ic else s[i:j]
def bol(s):
    s=re.sub(r'<(script|style)[\s\S]*?</\1>','',s[s.index('<body'):])
    h=ara(s,'<section class="y-hero"','</section>'); r={}
    r['info']=ara(s,'<div class="y-info">','</div>'); r['nav']=re.search(r'<nav class="y-nav"[^>]*>([\s\S]*?)</nav>',s)[1]
    tr=re.findall(r'<span><b>([^<]*)</b><small>([^<]*)</small></span>',h[h.index('y-trust'):]); assert len(tr)==4
    r['h']={'geye':ara(h,'<div class="y-eye">','<'),'hs':re.search(r'<p data-t="hs">([^<]*)',h)[1],'gc1':re.search(r'href="#rezervasyon">([^<]*)',h)[1],
      'gc2':re.search(r'</svg>\s*([^<]+)</a>',h)[1].strip(),'ghot':re.search(r'<span><small>([^<]*)',h[h.index('y-hot'):])[1]}
    for i,(b,k) in enumerate(tr): r['h'][f'gt{i}']=b; r['h'][f'gk{i}']=k
    i=s.index('</section>',s.index('<section class="y-hero"'))+10; r['g1']=re.sub(r'</div>\s*$','',s[i:s.index('<aside')])
    j=s.index('<section class="y-full"'); f=s[j:s.index('</section>',j)]; f=f[f.index('>')+1:]
    k=f.index('<div class="y-mini">'); r['g2'],r['g3']=f[:k],f[k:]
    p=s[s.index('id="is-ortagi"'):]; p=p[p.index('>')+1:p.index('</section>')]; r['ptn']=p
    r['ft']=re.search(r'<footer class="y-ft">([\s\S]*?)</footer>',s)[1]
    return r
SITE_ANA={'tr':'/','en':'/en/','de':'/de/','ru':'/ru/'}
STIL={}
def stil(m):
    v=m[1].strip(';'); 
    if v not in STIL: STIL[v]='gs%d'%(len(STIL)+1)
    return ' data-gs="%s"'%STIL[v]
def bag(s,l):
    ana=SITE_ANA.get(l,'/en/')
    def a(m):
        t=m[0]; h=re.search(r'href="([^"]*)"',t)[1]
        if h==ana: return t.replace(f'href="{h}"','href="#main"')
        if h.startswith(ana+'#'): return t.replace(f'href="{h}"','href="%s"'%h[len(ana):])
        if h=='#is-ortagi': return t.replace(h,'#ptn')
        if h.startswith('/app/'): return '<a href="#" data-yukle>'
        if h.startswith('#') or h.startswith('tel:') or h.startswith('mailto:') or 'target=' in t: return t
        return t[:-1]+' target="_blank" rel="noopener">'
    s=re.sub(r'<a\b[^>]*>',a,s); s=re.sub(r'<a href="#" class="ckp"[^>]*>[^<]*</a>','',s)
    s=re.sub(r' style="([^"]*)"',stil,s)
    def sinif(m):
        t=m[0]; g=re.search(r' data-gs="(\w+)"',t)
        if not g: return t
        t=t.replace(g[0],''); return t.replace('class="','class="%s '%g[1],1) if 'class="' in t else t[:-1]+' class="%s">'%g[1]
    s=re.sub(r'<\w+\b[^>]*>',sinif,s)
    return re.sub(r'>\s+<','><',s).strip()
def kart(s):
    def k(m):
        g=m[0]; h=re.search(r'href="([^"]*)"',g)[1]; b=re.search(r'data-fb="([^"]*)"',g)[1]
        g=re.sub(r'^<a[^>]*>','<div class="pc"><button type="button" class="pcb" data-b="%s" aria-label="%s"></button>'%(b,b),g)
        g=re.sub(r'(<em[^>]*>)[^<]*',r'\1…',g)
        g=re.sub(r'<span class="po">([^<]*)</span>\s*</a>$',lambda x:'<span class="po"><a href="%s" target="_blank" rel="noopener">%s</a></span></div>'%(h,x[1]),g)
        assert g.endswith('</div>'); return g
    s,n=re.subn(r'<a class="pc"[\s\S]*?</a>',k,s); assert n==12,n; return s
YER={'uk':dict(Lara='Лара',Kundu='Кунду',Konyaaltı='Коньяалти',Belek='Белек',Beldibi='Бельдібі',Kemer='Кемер',Side='Сіде',Manavgat='Манавгат',Alanya='Аланія',Tekirova='Текірова',Avsallar='Авсаллар',Mahmutlar='Махмутлар')}
KAL={'pl':('Lotnisko – {} transfer VIP','Hotele {}','Transfer {}','km','min'),'nl':('Luchthaven – {} VIP-transfer','Hotels {}','Transfer {}','km','min'),
 'uk':('Аеропорт – {} VIP-трансфер','Готелі {}','Трансфер {}','км','хв'),'ar':('المطار – {} نقل VIP','فنادق {}','نقل {}','كم','دقيقة'),
 'fr':('Aéroport – {} transfert VIP','Hôtels {}','Transfert {}','km','min'),'cs':('Letiště – {} VIP transfer','Hotely {}','Transfer {}','km','min')}
MERKEZ=dict(pl='Centrum',nl='Centrum',uk='Центр міста',ar='وسط المدينة',fr='Centre-ville',cs='Centrum')
eks=set()
def cev(s,l):
    A,H,T_,km,dk=KAL[l]; Y=YER.get(l,{})
    def y(x): return Y.get(x,x)
    def c(t):
        if t in CEV: return CEV[t][l]
        m=re.fullmatch(r'Airport – (.+) VIP Transfer',t)
        if m: return A.format(MERKEZ[l] if m[1]=='City Centre' else y(m[1]))
        ok=' ←' if l=='ar' else ' →'
        m=re.fullmatch(r'(\w+) Hotels( →)?',t)
        if m: return H.format(y(m[1]))+(ok if m[2] else '')
        m=re.fullmatch(r'(\w+) Transfer',t)
        if m: return T_.format(y(m[1]))
        m=re.fullmatch(r'(?:(\w+) · )?([\d.]+) km · ≈(\d+) min',t)
        if m: return (y(m[1])+('\u200f' if l=='ar' else '')+' · ' if m[1] else '')+(m[2] if l=='ar' else m[2].replace('.',','))+(f' {km} · \u2066≈{m[3]}\u2069 {dk}' if l=='ar' else f' {km} · ≈{m[3]} {dk}')
        if t in Y: return Y[t]
        if re.search(r'[A-Za-z]{3}',t): eks.add(t)
        return t
    def g(m):
        t=html.unescape(m[1]); k=t.strip()
        if not k: return m[0]
        i=t.index(k); return '>'+html.escape(t[:i]+c(k)+t[i+len(k):],quote=False)+'<'
    s=re.sub(r'>([^<>]+)<',g,'>'+s+'<')[1:-1]
    return s
P={}
for l in D4: P[l]=bol(oku(f'{K}/home-{l}.html'))
for l in D6:
    P[l]={k:(cev(v,l) if k!='h' else {a:cev(b,l) for a,b in v.items()}) for k,v in P['en'].items()}
os.makedirs(f'{C}/icerik',exist_ok=True)
D={}; SURUM=hashlib.md5()
# sitede kendi sayfasi olan yeni diller (yeni-dil/tablo.json): /en/ adresi -> o dilin adresi
YD={l:{r[2]:r[0] for r in x['sayfa']} for l,x in json.loads(oku(f'{B}/../../yeni-dil/tablo.json'))['diller'].items()}
for l in D4+D6:
    p=P[l]; o={k:bag(kart(p[k]) if k=='g2' else p[k],l) for k in ('nav','g1','g2','g3','ptn','ft')}
    if l in YD: o={k:re.sub(r'href="(/en/[^"#]*)"',lambda m:'href="%s"'%YD[l].get(m[1],m[1]),v) for k,v in o.items()}
    o['g3']=o['g3'].replace('<details class="fq" open','<details class="fq" open')
    t=json.dumps(o,ensure_ascii=False,separators=(',',':')); assert 'style=' not in t and 'onclick' not in t and '<script' not in t,l
    open(f'{C}/icerik/{l}.json','w',encoding='utf-8').write(t+'\n'); SURUM.update(t.encode())
    d={k:html.unescape(v) for k,v in p['h'].items()}; d['ginfo']=p['info']
    s=ST.get(l,{}); f=FRM[l]
    for y,k in dict(glnf='lnf',glnt='lnt',grq='rq',glv='lv',gvmb='vmb',geh='eh',gek='ek2',gpfn='pfn',gpfn2='pfn2',gvqn='vqn',grm='rm',gum='um',guk='uk',gpp='pp',gow='ow',grt='rt',grpb='rpb',grpx='rpx',grpl='rpl',gyn='yn',gpe='pe').items():
        d[y]=f.get(k) or s.get(k) or ('km' if k=='uk' else None); assert d[y],(l,k)
    d['gpp']=d['gpp'].lower() if l in('tr','en') else d['gpp']
    for k in ('gpx','gtu','gbr'): d[k]=f[{'gtu':'tu'}.get(k,k)]
    d['gpa']=f.get('pa') or s.get('pa') or s['la']; d['gkp']=f.get('pp') or s['pp']
    # sitede olan 4 dilde form yazilari siteyle ayni
    if s.get('send'):
        for a,b in dict(sd='send',nm='la',tel='lp',em='le',fl='lu',gd='gd',t1='lsa',t2='lsp',rd='lrd',glr1='lrs',glr2='lrs2',glr3='lrs3').items(): d[a]=s[b]
    D[l]=d
if eks: print('CEVRILMEYEN:',sorted(eks))
sur=SURUM.hexdigest()[:8]
js='/* URETILMIS DOSYA: kaynak/app-gorunum/uret.py + gorunum.js. Uygulamanin sitenin mobil gorunumuyle ayni gorunmesi. */\n'
js+='(function(){var G='+json.dumps(D,ensure_ascii=False,separators=(',',':'))+';for(var l in G)if(window.AAV_T&&AAV_T[l])for(var k in G[l])AAV_T[l][k]=G[l][k]})();\nvar AAV_ICERIK="'+sur+'";\n'+oku(f'{B}/gorunum.js')
open(f'{C}/gorunum.js','w',encoding='utf-8').write(js)
# ---- index.html: bas kismi (baslik, aciklama, canonical, CSP...) canli dosyadan aynen
e=oku(f'{K}/app/index.html'); yeni=oku(f'{B}/govde.html')
svg={}
ana=oku(f'{K}/home-tr.html'); hero=ara(ana,'<section class="y-hero"','</section>')
IMG=re.findall(r'<img class="hs[\s\S]*?>',hero); assert len(IMG)==7
IMG[1:]=[re.sub(r' alt="[^"]*"',' alt=""',x) for x in IMG[1:]]
ik=re.findall(r'<svg class="i"[\s\S]*?</svg>',hero[hero.index('y-trust'):]); assert len(ik)==4
yeni=yeni.replace('{{SLAYT}}','\n'.join(IMG)).replace('{{GUVEN}}',''.join(f'<div>{x}<span><b data-t="gt{i}">{html.escape(D["tr"][f"gt{i}"])}</b><small data-t="gk{i}">{html.escape(D["tr"][f"gk{i}"])}</small></span></div>' for i,x in enumerate(ik)))
ar=re.findall(r'<span class="vimg"><img [^>]*></span>',ana); assert len(ar)==3,len(ar)
for i,x in enumerate(ar): yeni=yeni.replace('{{ARAC%d}}'%i,x)
fab=re.search(r'<div class="y-fab"[\s\S]*?</div>',ana)[0]; fs=re.findall(r'<svg[\s\S]*?</svg>',fab); assert len(fs)==4
for i,x in enumerate(fs): yeni=yeni.replace('{{FAB%d}}'%i,x)
yeni=yeni.replace('{{WA}}',re.search(r'<a class="y-btn ol"[^>]*>(<svg[\s\S]*?</svg>)',hero)[1]).replace('{{HARITA}}',re.search(r'<div class="map">\s*(<svg[\s\S]*?</svg>)',ana)[1])
yeni=re.sub(r'\{\{T:(\w+)\}\}',lambda m:D['tr'][m[1]],yeni)
pre=''.join(x+'\n' for x in re.findall(r'<link rel="preload" as="font"[^>]*>',ana)); assert pre
# ---- css: sitenin satir ici stili, kullanilmayan kurallar ayiklanir, sonra uygulama ekleri
css='\n'.join(re.findall(r'<style>([\s\S]*?)</style>',ana)); css=re.sub(r'/\*[\s\S]*?\*/','',css).replace('#is-ortagi','#ptn')
kul=yeni+js+oku(f'{K}/app/app.js')+''.join(oku(f'{C}/icerik/{l}.json') for l in D4+D6)
def var(a): return re.search(r'(?<![\w-])'+re.escape(a)+r'(?![\w-])',kul) is not None
onb={}
def sec(s):
    r=[]
    for x in re.split(r',(?![^(]*\))',s):
        ad=re.findall(r'[.#]([A-Za-z][\w-]*)',re.sub(r':not\([^)]*\)','',x))
        if all(onb.setdefault(a,var(a)) for a in ad): r.append(x)
    return ','.join(r)
def ayikla(s):
    o='';i=0
    while i<len(s):
        j=s.find('{',i)
        if j<0: break
        b=s[i:j].strip(); n=1;k=j+1
        while n: n+={'{':1,'}':-1}.get(s[k],0); k+=1
        g=s[j+1:k-1]; i=k
        if b.startswith('@media'):
            g=ayikla(g); o+=f'{b}{{\n{g}}}\n' if g else ''
        elif b.startswith('@'): o+=f'{b}{{{g}}}\n'
        else:
            b=sec(b); o+=f'{b}{{{g}}}\n' if b else ''
    return o
css=ayikla(css)
css='/* URETILMIS DOSYA: sitenin mobil stili + kaynak/app-gorunum/ek.css */\n'+css+'\n'+''.join('.%s{%s!important}\n'%(c,v.replace(';','!important;')) for v,c in STIL.items())+oku(f'{B}/ek.css')
open(f'{C}/gorunum.css','w',encoding='utf-8').write(css)
# app.js: tek degisiklik = donuste otelden alinis saati (rpick); ayni degisikligi canlida uygula.php yapar
AE,AY=(oku(f'{C}/../rpick-%s.txt'%x).strip('\n') for x in ('eski','yeni')); APPJS=oku(f'{K}/app/app.js'); assert APPJS.count(AE)==1; APPJS=APPJS.replace(AE,AY)
h=lambda t:hashlib.md5(t.encode()).hexdigest()[:8]
bas=e[:e.index('<body>')]
for a,b in (('<link rel="stylesheet" href="style.css">',pre+f'<link rel="stylesheet" href="gorunum.css?v={h(css)}">'),('<script src="app.js"',f'<script src="gorunum.js?v={h(js)}" defer blocking="render"></script>\n<script src="app.js?v={h(APPJS)}"')):
    assert bas.count(a)==1; bas=bas.replace(a,b)
sf=bas+yeni; assert '{{' not in sf and not re.search(r'\sstyle="|onclick=|onchange=',sf)
ids=re.findall(r'\sid="([^"]+)"',sf); assert len(ids)==len(set(ids)),[x for x in ids if ids.count(x)>1]
eski=set(re.findall(r'\sid="([^"]+)"',e)); print('eksik id:',eski-set(ids))
open(f'{C}/index.html','w',encoding='utf-8').write(sf)
print('css',len(css),'js',len(js),'index',len(sf),{l:os.path.getsize(f'{C}/icerik/{l}.json') for l in D4+D6}, 'stil',STIL)
