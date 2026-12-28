#!/usr/bin/env python3
"""Uygulama (/app/) alt bilgisine Yandex Haritalar simgesi, TripAdvisor'in yanina (sahibin istegi 2026-12-28); sitedeki karsiligi tripadvisor/uygula.php.
uret.py canli ana sayfalardan yeniden uretilirse simge kendiliginden gelir; bu betik uretim yapmadan ayni sonucu icerik/*.json'a isler. Idempotent.
Kullanim: python3 kaynak/app-gorunum/yandex.py && python3 kaynak/app-gorunum/yeni_dil.py"""
import json,re,os
D=os.path.dirname(os.path.abspath(__file__))+'/../../app-gorunum/dosya'
RX=re.compile(r'(<a class="gs11 y-soc" href="https://www\.tripadvisor\.com[^>]*>.*?</a>)(</div>)')
for l in ['tr','en','de','ru','pl','nl','uk','ar','fr','cs']:   # digerlerini yeni_dil.py en.json'dan uretir
    f=f'{D}/icerik/{l}.json'; o=json.loads(open(f,encoding='utf-8').read())
    if 'aria-label="Yandex"' in o['ft']: continue
    e='<a class="gs11 y-soc" href="https://yandex.%s/maps/org/antalya_airport_vip/161594202753/" target="_blank" rel="noopener" aria-label="Yandex"><img src="/yd/img/yandex.svg" width="30" height="30" alt="" loading="lazy" decoding="async" class="gs12"></a>'%{'tr':'com.tr','ru':'ru'}.get(l,'com')
    o['ft'],n=RX.subn(lambda m:m[1]+e+m[2],o['ft']); assert n==1,l
    open(f,'w',encoding='utf-8').write(json.dumps(o,ensure_ascii=False,separators=(',',':'))+'\n')
print('tamam')
