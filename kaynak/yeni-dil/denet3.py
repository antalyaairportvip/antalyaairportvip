import re,json,sys,xml.etree.ElementTree as ET
U='https://antalyaairportvip.com'; K=sys.argv[1]; E='ev_nl0/public_html'
D=json.load(open('/home/user/antalyaairportvip/antalyaairportvip/yeni-dil/tablo.json'))['diller']; G={}
for l,d in D.items():
    for r in d['sayfa']: G.setdefault(r[1],dict(zip(['tr','en','de','ru'],r[1:])))[l]=r[0]
f=lambda k,u:open(k+(u+'index.html' if u.endswith('/') else u),encoding='utf-8').read(); h=0;n=0
for g in G.values():
    ist={a:U+u for a,u in g.items()}; ist['x-default']=U+g['tr']; assert len(g)==4+len(D)
    for a,u in g.items():
        n+=1; s=f(K,u); x=re.findall(r'<link rel="alternate" hreflang="([^"]*)" href="([^"]*)">',s[:s.index('</head>')])
        ok=len(x)==len(ist) and dict(x)==ist and s.count(f'<link rel="canonical" href="{U}{u}">')==1 and 'noindex' not in s and f'<html lang="{a}"' in s
        ok&=all(s.count(f'data-l="{b}" href="{v}"')==1 for b,v in g.items()) and s.count('<details class="y-dl"')==1 and s.count('<style id="y-dl">')==1
        if not ok: h+=1; print('SORUN',u,len(x))
print('sayfa',n,'sorun',h)
N={'s':'http://www.sitemaps.org/schemas/sitemap/0.9','x':'http://www.w3.org/1999/xhtml'}
def oku(p): return {x.find('s:loc',N).text:(x.findtext('s:lastmod',None,N),[(l.get('hreflang'),l.get('href')) for l in x.findall('x:link',N)]) for x in ET.parse(p).getroot().findall('s:url',N)}
a,b=oku(E+'/sitemap.xml'),oku(K+'/sitemap.xml'); top={U+u for g in G.values() for u in g.values()}
print('sitemap',len(a),'->',len(b),'eksilen',set(a)-set(b)); assert all(a[u]==b[u] for u in a if u not in top) and all(a[u][0]==b[u][0] for u in a)
for g in G.values():
    ist=sorted([(x,U+u) for x,u in g.items()]+[('x-default',U+g['tr'])]); assert all(sorted(b[U+u][1])==ist for u in g.values()),g
print('sitemap karşılıklı tamam')
