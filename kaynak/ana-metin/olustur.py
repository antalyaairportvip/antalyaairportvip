#!/usr/bin/env python3
"""Ana sayfa metni (sahibin istegi 2026-12-29, "Ana sayfadan baslayalim"): 4 ana sayfada (tr en de ru) "Otelinize Ozel VIP Transfer" metninin hemen altina
4 kutu: fiyata neler dahil, dort adim, taksi ve servisten farki, bolgelere yol. Var olan SSS kutusu (.fq) kullanilir; telefonda yalniz ilki acik gelir.
Kullanim: python3 kaynak/ana-metin/olustur.py && python3 kaynak/app-gorunum/yeni_dil.py
Cikti: ana-metin/dosya/<dil>.html (site, deploy: ana-metin-calistir.sh) + app-gorunum/dosya/icerik/{tr,en,de,ru}.json "g3" + gorunum.css/ek.css (uygulama). Idempotent.
KURAL: metinde duz yazi fiyat olamaz (fiyat-sayfa sayfalardaki fiyati kendisi yazar); bebek koltugu yalniz {baby} ile. Sureler ana sayfadaki fiyat kartlariyla ayni olmali."""
import re,json,os,hashlib
B=os.path.dirname(os.path.abspath(__file__)); K=f'{B}/../..'; A=f'{K}/app-gorunum/dosya'
oku=lambda p:open(p,encoding='utf-8').read()
def yaz(p,s): open(p,'w',encoding='utf-8').write(s)
BAS,SON='<!--ana-metin-->','<!--/ana-metin-->'
CSS=oku(f'{B}/bolum.css').strip().replace('\n','')
M=json.loads(oku(f'{B}/metin.json'))
def govde(l):
    m=M[l]; L=m['bag']
    def s(t):
        t=t.replace('{baby}','<span data-ex="baby">200 TL</span>').replace('{tel}','<a class="nt" href="tel:+905433442072">+90 543 344 20 72</a>')
        t=re.sub(r'(≈\d+) ',r'\1&nbsp;',t); t=re.sub(r'(\d)–(\d)',r'\1&#8288;–&#8288;\2',t)   # "≈17 dk" ve "1–6" satir sonunda bolunmesin
        t=re.sub(r'\{wa:([^}]*)\}',r'<a href="https://wa.me/905433442072" target="_blank" rel="noopener">\1</a>',t)
        t=re.sub(r'\{(\w+):([^}]*)\}',lambda x:f'<a href="{L[x[1]]}">{x[2]}</a>',t); assert '{' not in t,(l,t); return t
    r=''
    for k in m['kutu']:
        r+=f'<details class="fq"><summary><h3>{k["b"]}</h3></summary>'
        for p in k['p']: r+=f'<p>{s(p)}</p>' if isinstance(p,str) else '<{0}>{1}</{0}>'.format(*[(t,''.join(f'<li>{s(x)}</li>' for x in v)) for t,v in p.items()][0])
        r+='</details>'
    return r
for l in M:
    g=govde(l); duz=re.sub('<[^>]+>',' ',re.sub(r'<span data-ex="baby">200 TL</span>','',g)); assert not re.search(r'\d\s*(TL|₺|€|\$|£|EUR|USD)',duz),l
    yaz(f'{K}/ana-metin/dosya/{l}.html',f'{BAS}<style>{CSS}</style><div class="y-faq" id="nasil">{g}</div>{SON}')
    # uygulama: site baglantilari yeni sekmede acilir, stil gorunum.css'te
    ag=re.sub(r'<a href="(/[^"]*)">',r'<a href="\1" target="_blank" rel="noopener">',g); f=f'{A}/icerik/{l}.json'; o=json.loads(oku(f))
    t=re.sub(re.escape(BAS)+r'[\s\S]*?'+re.escape(SON),'',o['g3']); c='</div></article>'; assert t.count(c)==1,l
    o['g3']=t.replace(c,c+f'{BAS}<div class="y-faq" id="nasil">{ag}</div>{SON}'); yaz(f,json.dumps(o,ensure_ascii=False,separators=(',',':'))+'\n')
BL='/* ana sayfa metni (kaynak/ana-metin/bolum.css) */\n'+CSS+'\n/* ana sayfa metni son */\n'; RX=re.compile(r'/\* ana sayfa metni \(kaynak[\s\S]*?ana sayfa metni son \*/\n')
for f in [f'{A}/gorunum.css',f'{K}/kaynak/app-gorunum/ek.css']:
    s=oku(f); s=RX.sub(lambda m:BL,s) if RX.search(s) else s.rstrip('\n')+'\n'+BL; yaz(f,s)
x=oku(f'{A}/index.html'); x,n=re.subn(r'gorunum\.css\?v=\w+','gorunum.css?v='+hashlib.md5(oku(f'{A}/gorunum.css').encode()).hexdigest()[:8],x); assert n==1; yaz(f'{A}/index.html',x)
print('tamam',{l:len(re.sub('<[^>]+>',' ',govde(l)).split()) for l in M})
