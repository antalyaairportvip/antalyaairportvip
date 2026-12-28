#!/usr/bin/env python3
"""Uygulama (/app/) alt bilgisine TripAdvisor simgesi (sahibin istegi 2026-12-28); sitedeki karsiligi tripadvisor/uygula.php.
uret.py canli ana sayfalardan yeniden uretilirse simge kendiliginden gelir; bu betik uretim yapmadan ayni sonucu icerik/*.json'a isler. Idempotent.
Kullanim: python3 kaynak/app-gorunum/tripadvisor.py && python3 kaynak/app-gorunum/yeni_dil.py"""
import json,hashlib,re,os
D=os.path.dirname(os.path.abspath(__file__))+'/../../app-gorunum/dosya'
def oku(p): return open(p,encoding='utf-8').read()
def yaz(p,s): open(p,'w',encoding='utf-8').write(s)
Y='/Attraction_Review-g297962-d34870934-Reviews-Antalyaairportvip-Antalya_Turkish_Mediterranean_Coast.html'
RX=re.compile(r'(<a class="gs8 y-soc" href="https://www\.instagram\.com/[^>]*>.*?</a><a class="gs8 y-soc" href="https://www\.facebook\.com/[^>]*>.*?</a>)(</div></div><div>)')
for l in ['tr','en','de','ru','pl','nl','uk','ar','fr','cs']:   # digerlerini yeni_dil.py en.json'dan uretir
    f=f'{D}/icerik/{l}.json'; o=json.loads(oku(f))
    if 'aria-label="Tripadvisor"' in o['ft']: continue
    e='<a class="gs11 y-soc" href="https://www.tripadvisor.com%s" target="_blank" rel="noopener" aria-label="Tripadvisor"><img src="/yd/img/tripadvisor.svg" width="30" height="30" alt="" loading="lazy" decoding="async" class="gs12"></a>'%(('.tr' if l=='tr' else '')+Y)
    o['ft'],n=RX.subn(lambda m:'<div class="gs10">'+m[1]+e+'</div>'+m[2],o['ft']); assert n==1,l
    yaz(f,json.dumps(o,ensure_ascii=False,separators=(',',':'))+'\n')
c=oku(f'{D}/gorunum.css'); a='.gs9{font-weight:600!important;color:var(--t6)!important}\n'; assert c.count(a)==1
if '.gs10{' not in c:
    c=c.replace(a,a+'.gs10{display:flex!important;gap:8px!important;width:100%!important}\n.gs11{display:inline-grid!important;border:0!important;padding:0!important}\n.gs12{width:100%!important;height:100%!important}\n'); yaz(f'{D}/gorunum.css',c)
ix,n=re.subn(r'gorunum\.css\?v=\w+','gorunum.css?v='+hashlib.md5(c.encode()).hexdigest()[:8],oku(f'{D}/index.html')); assert n==1; yaz(f'{D}/index.html',ix); print('tamam')
