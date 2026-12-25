#!/usr/bin/env python3
# 6 bolge sayfasi x 4 dil icin tema/bolge-guclendir/tablo.json uretir (sahibin onayi 2026-12-25).
# Kullanim: python3 kaynak/bolge_guclendir.py CANLI_KOPYA_DIZINI  (icinde <bolge>-<dil>.html, harita.json, esle.json)
# esle.json: {"<bolge>|<listedeki ad>": "<otel sayfasi id>"}; yalniz ad + ilce + konumla dogrulanmis eslesmeler.
import re, sys, json, os, html
C = sys.argv[1]; KOK = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
H = json.load(open(C + '/harita.json')); E = json.load(open(C + '/esle.json')); M = json.load(open(KOK + '/tema/bolge-guclendir/metin.json'))
LP = {'tr': '/blog/oteller/', 'en': '/en/blog/hotels/', 'de': '/de/blog/hotels/', 'ru': '/ru/blog/oteli/'}
EKI = {'tr': '-otelleri.html', 'en': '-hotels.html', 'de': '-hotels.html', 'ru': '-oteli.html'}
KAR = {'tr': '/hakkimizda/isimle-karsilama.html', 'en': '/en/about-us/meet-and-greet.html', 'de': '/de/ueber-uns/empfang-mit-namensschild.html', 'ru': '/ru/o-nas/vstrecha-s-tablichkoy.html'}
SURE = {'tr': 'Transfer Süresi ve Mesafe', 'en': 'Transfer Time and Distance', 'de': 'Fahrzeit und Entfernung', 'ru': 'Время в пути и расстояние'}
YAKIN = {'tr': 'Yakın Bölgeler', 'en': 'Nearby Areas', 'de': 'Nachbargebiete', 'ru': 'Соседние районы'}
HUB = {'tr': 'Bütün {} otelleri: havalimanına mesafe, süre ve fiyat', 'en': 'All {} hotels with airport distance, time and price',
       'de': 'Alle Hotels in {} mit Entfernung, Fahrzeit und Preis', 'ru': 'Все отели ({}): расстояние, время и цена'}
AD = {'tr': dict(belek='Belek', lara='Lara', kundu='Kundu', kemer='Kemer', side='Side', manavgat='Manavgat'),
      'ru': dict(belek='Белек', lara='Лара', kundu='Кунду', kemer='Кемер', side='Сиде', manavgat='Манавгат')}
SIL = {'manavgat': ['Ferah Ogrenci Yurdu', 'Ay Işığı (eski)', 'Uygulama Oteli', 'Sazak Hotel'], 'kundu': ['Side Premium Hotel'], 'belek': ['The Land of Legends Kingdom']}
bagli = 0; T = {}
for k, u in H.items():
    b, d = k.split('-'); h = open(f'{C}/{k}.html', encoding='utf-8', newline='').read(); cift = []
    i = h.index('id="hhot-t"'); j = h.index('</section>', i); sec = h[i:j]
    # 1) otel listeleri: kendi sayfasi olan otele baglanti; yanlis/tekrar kayitlar cikar
    for part in re.split(r'(?=<h3>)', sec):
        m = re.match(r'<h3>[^<]*<a href="([^"]+)"', part); r = b
        if m: r = next((x for x in ('lara', 'belek', 'konyaalti', 'goynuk', 'kiris', 'camyuva', 'side', 'sorgun', 'colakli') if x in m[1]), None); assert r, m[1]
        ul = re.search(r'<ul class="hotl">.*?</ul>', part, re.S)[0]
        def li(x):
            global bagli
            if x[1] in SIL.get(b, []): return ''
            i_ = E.get(f'{r}|{x[1]}')
            if not i_: return x[0]
            assert os.path.isfile(KOK + LP[d] + i_ + '.html'), (d, i_); bagli += 1
            return f'<li><a href="{LP[d]}{i_}.html">{x[1]}</a></li>'
        cift.append([ul, re.sub(r'<li>(.*?)</li>', li, ul)])
    for x in re.findall(r'<ul class="chips">.*?</ul>', h[j:], re.S):
        y = x
        for s in SIL.get(b, []): y = y.replace(f'<li>{s}</li>', '')
        if y != x: cift.append([x, y])
    # 2) bolgenin tam otel listesine baglanti
    hub = LP[d] + b + EKI[d]; assert os.path.isfile(KOK + hub), hub
    cift.append(['<p class="hnote">', f'<p style="margin-top:14px"><a href="{hub}">{HUB[d].format(AD.get(d, AD["tr"])[b])}</a></p><p class="hnote">'])
    # 3) karsilama bolumu + 4) SSS (gorunen + JSON-LD ayni metin)
    t = M[b][d]; a = f'<h2>{SURE[d]}</h2>'
    cift.append([a, f'<h2>{t["h"]}</h2>\n<p>{t["p"].replace("@K@", KAR[d])}</p>\n{a}'])
    esc = lambda s: html.escape(s, quote=False)
    a = f'</details>\n<h2>{YAKIN[d]}</h2>'
    cift.append([a, '</details>' + ''.join(f'<details class="faq" open><summary>{esc(q)}</summary><p>{esc(c)}</p></details>' for q, c in t['s']) + a[len('</details>'):]])
    fq = re.search(r'<script type="application/ld\+json">\{"@context":"https://schema.org","@type":"FAQPage".*?</script>', h, re.S)[0]
    ek = ''.join(',' + json.dumps({'@type': 'Question', 'name': q, 'acceptedAnswer': {'@type': 'Answer', 'text': c}}, ensure_ascii=False, separators=(',', ':')) for q, c in t['s'])
    a = fq[-150:]; assert a.endswith('}}]}</script>'); cift.append([a, a[:-len(']}</script>')] + ek + ']}</script>'])
    y = h
    for o, n in cift: assert y.count(o) == 1, (k, y.count(o), o[:90]); assert o != n or o.startswith('<ul'), k; y = y.replace(o, n)
    T[u.split('.com/')[1]] = [c for c in cift if c[0] != c[1]]
    os.makedirs(C + '/yeni', exist_ok=True); open(f'{C}/yeni/{k}.html', 'w', encoding='utf-8', newline='').write(y)
json.dump({'surum': 'bolge-guclendir-20261225', 'dosyalar': T}, open(KOK + '/tema/bolge-guclendir/tablo.json', 'w', encoding='utf-8'), ensure_ascii=False, indent=0)
print('sayfa', len(T), 'otel baglantisi', bagli)
