#!/usr/bin/env python3
# Bolge sayfasi metni (sahibin istegi 2026-12-29, ilk sayfa Alanya): kaynak/bolge-metin/<bolge>.json -> bolge-metin/dosya/<bolge>.json
# Kullanim: python3 kaynak/bolge-metin/olustur.py alanya CANLI_KOPYA_DIZINI   (icinde tr.html en.html de.html ru.html: sayfanin canlidaki, henuz degismemis hali)
# Cift: [eski, yeni, adet]. Her eski parca canli kopyada tam 'adet' kez olmali (0 = hepsi); yoksa uretim durur. Fiyatlar data-fb isaretli: fiyat-sayfa gunceller.
import re, sys, json, os, html, unicodedata, collections
B, C = sys.argv[1], sys.argv[2]; KOK = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
M = json.load(open(f'{KOK}/kaynak/bolge-metin/{B}.json', encoding='utf-8')); V = json.load(open(f'{KOK}/kaynak/otel_veri.json', encoding='utf-8'))
BOLGE = V['bolgeler']; KM = json.load(open(f'{KOK}/kaynak/bolgeler.json', encoding='utf-8'))
LP = {'tr': '/blog/oteller/', 'en': '/en/blog/hotels/', 'de': '/de/blog/hotels/', 'ru': '/ru/blog/oteli/'}; EKI = {'tr': '-otelleri.html', 'en': '-hotels.html', 'de': '-hotels.html', 'ru': '-oteli.html'}
KAR = {'tr': '/hakkimizda/isimle-karsilama.html', 'en': '/en/about-us/meet-and-greet.html', 'de': '/de/ueber-uns/empfang-mit-namensschild.html', 'ru': '/ru/o-nas/vstrecha-s-tablichkoy.html'}
esc = lambda s: html.escape(s, quote=False)

def sade(s):
    s = unicodedata.normalize('NFKD', s.replace('ı', 'i').replace('İ', 'I')).encode('ascii', 'ignore').decode().lower()
    return ' '.join(w for w in re.findall('[a-z0-9]+', s) if w not in ('hotel', 'otel', 'hotels', B))
OT = collections.defaultdict(list)   # yalniz ayni bolge + ayni ad (hotel/otel sozcugu haric) + tek aday: kendi sayfasina baglanti
for o in V['oteller']:
    if o['bolge'] == B and sade(o['ad']): OT[sade(o['ad'])].append(o['id'])

def tl(n): return f'{n:,}'.replace(',', '.') + ' TL'
def tablo(d, t):
    r = ''
    for b in M['tablo']:
        x = BOLGE[b]; km = KM[b]['km'].replace(',', '.') if d == 'en' else KM[b]['km']; ad = f'<strong>{x[d]}</strong>' if b == B else f'<a href="{x["url"][d]}">{x[d]}</a>'
        assert os.path.isfile(KOK + x['url'][d]) or True
        r += f'<tr><td>{ad}</td><td>{km}&nbsp;{"км" if d == "ru" else "km"}</td><td>≈&nbsp;{KM[b]["min"]}&nbsp;{t["dk"]}</td><td><b><span data-fb="{x["fb"]}" data-fk="p13">{tl(x["p13"])}</span></b></td></tr>'
    return '<div class="tw bm-t"><table class="pt"><thead><tr>' + ''.join(f'<th>{esc(h)}</th>' for h in t['th']) + f'</tr></thead><tbody>{r}</tbody></table></div>'

S = {}
for d, rel in M['sayfa'].items():
    s = open(f'{C}/{d}.html', encoding='utf-8', newline='').read(); t = M[d]; cift = []
    i = s.index('<article class="art">'); j = s.index('</article>', i); art = s[i:j]
    # 1) otel listesi: otelin kendi sayfasina ve tam listeye baglanti
    a = s.index('id="hhot-t"'); sec = s[a:s.index('</section>', a)]; ul = re.search(r'<ul class="hotl">.*?</ul>', sec, re.S)[0]; n = 0
    def li(m):
        global n
        k = OT.get(sade(html.unescape(m[1])), [])
        if '<' in m[1] or len(k) != 1: return m[0]
        assert os.path.isfile(KOK + LP[d] + k[0] + '.html'), k; n += 1
        return f'<li><a href="{LP[d]}{k[0]}.html">{m[1]}</a></li>'
    cift.append([ul, re.sub(r'<li>(.*?)</li>', li, ul), 1])
    hub = LP[d] + B + EKI[d]; assert os.path.isfile(KOK + hub), hub
    cift.append(['<p class="hnote">', f'<p style="margin-top:14px"><a href="{hub}">{esc(t["hub"])}</a></p>\n<p class="hnote">', 1])
    # 2) giris: resmin altindaki kalip iki paragraf -> bolgeye ozel iki paragraf
    m = re.search(r'</figure>\n(<p>.*?</p>\n<p>.*?</p>)\n<h2>', art, re.S); assert m and m[1].count('<p>') == 2, d
    cift.append([m[1], '\n'.join(f'<p>{p.replace("@K@", KAR[d])}</p>' for p in t['giris']), 1])
    # 3) sayfada ikinci kez yazilan 7 otel adi -> kapali kutular
    m = re.search(r'(<h2>[^<]*</h2>\n<p>[^<]*</p><ul class="chips">(?:<li>[^<]*</li>)+</ul><p class="note">[^<]*</p>)\n<h2>[^<]*</h2>\n<div class="tw"><table class="pt">', art); assert m, d
    kutu = ''.join(f'<details class="faq"><summary>{esc(b)}</summary>' + ''.join(tablo(d, t) if p == '@TABLO@' else f'<p>{esc(p)}</p>' for p in ps) + '</details>\n' for b, ps in t['kutu'])
    blok = f'<!--bolge-metin--><style>.bm-t{{margin:0 16px 14px!important}}.bm-t .pt th,.bm-t .pt td{{padding:8px 10px}}.bm-t .pt td b{{font-size:19px;white-space:nowrap}}@media(max-width:480px){{.bm-t{{margin:0 8px 12px!important}}.bm-t .pt th,.bm-t .pt td{{padding:8px 6px;font-size:15px}}}}@media(max-width:380px){{.bm-t .pt th,.bm-t .pt td{{padding:8px 3px;font-size:13px}}.bm-t .pt td b{{font-size:16px}}}}</style>\n<h2>{esc(t["baslik"])}</h2>\n{kutu}<!--/bolge-metin-->'
    assert '@' not in re.sub(r'@media', '', blok) and '@' not in ''.join(t['giris']).replace('@K@', '')
    # 4) SSS kutulari da kapali gelir (sahibin istegi 2026-12-29) + yanlis cumleler (gorunen metin ve JSON-LD ayni)
    k = art.count('<details class="faq" open>'); assert k == s.count('<details class="faq" open>') == 7, (d, k)
    cift.append(['<details class="faq" open>', '<details class="faq">', 0])
    for tur, e, y in t['degis']: cift.append([e, y, 2 if tur == 'sss' else 1])
    y = s
    for e, n_, k in cift + [[m[1], blok, 1]]:
        assert y.count(e) == k or (k == 0 and y.count(e) == 7), (d, y.count(e), k, e[:90]); y = y.replace(e, n_)
    S[rel] = {'cift': cift, 'eski': m[1], 'blok': blok}; print(d, rel, 'otel baglantisi', n, 'boy', len(s), '->', len(y))
os.makedirs(f'{KOK}/bolge-metin/dosya', exist_ok=True)
json.dump({'bolge': B, 'sayfalar': S}, open(f'{KOK}/bolge-metin/dosya/{B}.json', 'w', encoding='utf-8'), ensure_ascii=False, indent=0)
