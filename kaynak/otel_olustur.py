# -*- coding: utf-8 -*-
"""Otel tanitim sayfalari + bolge otel listeleri (4 dil) ureticisi.

Kullanim (depo kokunden):  python3 kaynak/otel_olustur.py
Veri: kaynak/otel_veri.json (otel kayitlari + bolge tarifeleri), metinler: kaynak/otel_metin.py.
Yeni otel eklemek / bilgi duzeltmek = otel_veri.json'u duzenleyip yeniden calistirmak. Cikti her calistirmada bayt bayt aynidir.

Uretilenler:
  blog/oteller/<id>.html, en/blog/hotels/<id>.html, de/blog/hotels/<id>.html, ru/blog/oteli/<id>.html   (her kayit, 4 dil)
  12 mevcut bolge listesi (4 dil): otel adlari tanitim sayfasina baglanti; eksik kayitlar eklenir; sayilar guncellenir
  yeni bolge listeleri (4 dil) + oteller ana sayfasinda "Diger bolgeler" bolumu ve kart sayilari
  sitemap-oteller.xml (hreflang'li), sitemap-yeni-duzen.xml (yeni listeler + lastmod), tema/otel-sayfa/tablo.json (canli sitemap.xml icin),
  kaynak/otel_birlestir.tsv okunur: bina parcasi / tesis ici nokta adlari ve tekrar kayitlar ait olduklari otele katilir (sayfasiz, satirsiz)
Kurallar: yalniz veride olan bilgi; OpenStreetMap bilgisi yalniz guvenilir eslesmede (osm alani); mesafeler kus ucusu;
fiyat yalniz bolge tarifesi (data.js ile ayni; sayfada data-fb ile canli guncellenir); puan/yorum/resim yok.
"""
import copy
import json, re, os, hashlib, html, math, sys
from urllib.parse import quote, urlparse

KOK = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
sys.path.insert(0, os.path.join(KOK, 'kaynak'))
from otel_metin import BANK, ILCE_RU

SITE = 'https://antalyaairportvip.com'
WA = '905433442072'
DILLER = ('tr', 'en', 'de', 'ru')
LP = {'tr': '/blog/oteller/', 'en': '/en/blog/hotels/', 'de': '/de/blog/hotels/', 'ru': '/ru/blog/oteli/'}
EKI = {'tr': '-otelleri.html', 'en': '-hotels.html', 'de': '-hotels.html', 'ru': '-oteli.html'}
ANA = {'tr': '/', 'en': '/en/', 'de': '/de/', 'ru': '/ru/'}
LOC = {'tr': 'tr_TR', 'en': 'en_GB', 'de': 'de_DE', 'ru': 'ru_RU'}
ESKI_HUB = ['lara', 'kundu', 'konyaalti', 'belek', 'beldibi', 'kemer', 'tekirova', 'manavgat', 'side', 'avsallar', 'alanya', 'mahmutlar']
YENI_HUB = {  # anahtar: (slug tr,en,de,ru), (baslik tr,en,de,ru), (yer tr,en,de,ru)
 'sehir-merkezi': (('antalya-sehir-merkezi', 'antalya-city-centre', 'antalya-stadtzentrum', 'centr-antalii'),
                   ('Antalya Şehir Merkezi Otelleri', 'Antalya City Centre Hotels', 'Hotels im Stadtzentrum von Antalya', 'Отели в центре Анталии'),
                   ('Antalya şehir merkezi', 'Antalya city centre', 'Stadtzentrum von Antalya', 'центр Анталии')),
 'cirali': (('cirali', 'cirali', 'cirali', 'chiraly'), ('Çıralı Otelleri', 'Çıralı Hotels', 'Hotels in Çıralı', 'Отели Чиралы'),
            ('Çıralı', 'Çıralı', 'Çıralı', 'Чиралы')),
 'kumluca': (('kumluca-olimpos-adrasan', 'kumluca-olympos-adrasan', 'kumluca-olympos-adrasan', 'kumludzha-olimpos-adrasan'),
             ('Kumluca, Olimpos ve Adrasan Otelleri', 'Kumluca, Olympos and Adrasan Hotels', 'Hotels in Kumluca, Olympos und Adrasan', 'Отели Кумлуджи, Олимпоса и Адрасана'),
             ('Kumluca, Olimpos ve Adrasan', 'Kumluca, Olympos and Adrasan', 'Kumluca, Olympos und Adrasan', 'Кумлуджа, Олимпос и Адрасан')),
 'kas': (('kas-kalkan', 'kas-kalkan', 'kas-kalkan', 'kash-kalkan'), ('Kaş ve Kalkan Otelleri', 'Kaş and Kalkan Hotels', 'Hotels in Kaş und Kalkan', 'Отели Каша и Калкана'),
         ('Kaş ve Kalkan', 'Kaş and Kalkan', 'Kaş und Kalkan', 'Каш и Калкан')),
 'demre': (('demre', 'demre', 'demre', 'demre'), ('Demre Otelleri', 'Demre Hotels', 'Hotels in Demre', 'Отели Демре'), ('Demre', 'Demre', 'Demre', 'Демре')),
 'finike': (('finike', 'finike', 'finike', 'finike'), ('Finike Otelleri', 'Finike Hotels', 'Hotels in Finike', 'Отели Финике'), ('Finike', 'Finike', 'Finike', 'Финике')),
 'gazipasa': (('gazipasa', 'gazipasa', 'gazipasa', 'gazipasha'), ('Gazipaşa Otelleri', 'Gazipaşa Hotels', 'Hotels in Gazipaşa', 'Отели Газипаши'),
              ('Gazipaşa', 'Gazipaşa', 'Gazipaşa', 'Газипаша')),
 'ic-bolge': (('akseki-korkuteli-elmali', 'akseki-korkuteli-elmali', 'akseki-korkuteli-elmali', 'akseki-korkuteli-elmaly'),
              ('Akseki, Korkuteli ve Elmalı Otelleri', 'Akseki, Korkuteli and Elmalı Hotels', 'Hotels in Akseki, Korkuteli und Elmalı', 'Отели Аксеки, Коркутели и Элмалы'),
              ('Akseki, Korkuteli ve Elmalı', 'Akseki, Korkuteli and Elmalı', 'Akseki, Korkuteli und Elmalı', 'Аксеки, Коркутели и Элмалы')),
}
YENI_SIRA = ['sehir-merkezi', 'cirali', 'kumluca', 'kas', 'demre', 'finike', 'gazipasa', 'ic-bolge']
IDX = {'tr': 0, 'en': 1, 'de': 2, 'ru': 3}
GORSEL_ANA = '/yd/img/antalya-kaleici-marina-toros-manzarasi-vip-transfer'
WA_SVG = '<svg viewBox="0 0 24 24"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.9 11.9 0 0 0 4.6 4c1.7.7 2.4.8 3.2.7.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3z"/></svg>'
STIL = ('<style id="otel-st">.p-t td:first-child a{display:block;padding:11px 0;margin:-9px 0;color:var(--t1);text-decoration:underline;'
        'text-decoration-color:rgba(227,198,127,.55);text-underline-offset:3px}.p-hero.o1{grid-template-columns:1fr}'
        '.p-near{margin:0 0 12px;padding-left:20px;line-height:1.7}.p-az{display:flex;flex-wrap:wrap;gap:4px;margin:4px 0 8px}'
        '.p-az a{display:inline-flex;align-items:center;justify-content:center;min-width:44px;min-height:44px;border:1px solid var(--cc);'
        'border-radius:8px;color:var(--t1);text-decoration:none;font-weight:600}.p-sec a.w{color:var(--t3)}'
        '.y-bc a{display:inline-block;min-height:24px;line-height:24px}.y-fb a{display:inline-flex;align-items:center;min-height:24px}main .y-btn{min-height:44px}</style>')

def h(n, slot, k):
    return int(hashlib.md5((n + '|' + slot).encode()).hexdigest(), 16) % k


def sec(lst, n, slot):
    return lst[h(n, slot, len(lst))]


def esc(s):
    return html.escape(s, quote=True)


def trlow(s):
    return s.replace('I', 'ı').replace('İ', 'i').lower()


def tr_ek(w, ek):
    """Turkce ozel ada ek: ek in da/dan/a/in. Unlu uyumu, sert unsuz, iyelikli bilesik (Mahallesi, Konyaaltı...) n kaynastirmasi."""
    low = trlow(w)
    un = [c for c in low if c in 'aeıioöuü']
    son = un[-1] if un else 'e'
    on = son in 'eiöü'
    iye = any(low.endswith(t) for t in ('mahallesi', 'köyü', 'havalimanı', 'merkezi', 'altı', 'teli', 'sitesi', 'mevkii', 'ağzı', 'içi'))
    sesli = low[-1] in 'aeıioöuü'
    sert = low[-1] in 'fstkçşhp'
    a = 'e' if on else 'a'
    if ek in ('da', 'dan'):
        e = ('n' if iye else '') + ('t' if sert and not iye else 'd') + a + ('n' if ek == 'dan' else '')
    elif ek == 'a':
        e = ('n' if iye else 'y' if sesli else '') + a
    else:
        v = {'a': 'ı', 'ı': 'ı', 'e': 'i', 'i': 'i', 'o': 'u', 'u': 'u', 'ö': 'ü', 'ü': 'ü'}[son]
        e = ('n' if (sesli or iye) else '') + v + 'n'
    return w + '’' + e


def temiz(n):
    n = re.sub(r',?\s*Room\s*Nr\.?\s*\S+$', '', n)
    return re.sub(r'\s*\d?\*+\s*$', '', n).replace('`', '’').strip()


RU_LAT = dict(zip('абвгдеёжзийклмнопрстуфхцчшщъыьэюя', ['a', 'b', 'v', 'g', 'd', 'e', 'yo', 'zh', 'z', 'i', 'y', 'k', 'l', 'm', 'n', 'o', 'p', 'r', 's', 't', 'u', 'f',
                                                     'kh', 'ts', 'ch', 'sh', 'shch', '', 'y', '', 'e', 'yu', 'ya']))


def latin(s):
    """EN/DE sayfalarinda Kiril ad -> Latin harf (basit transliterasyon)."""
    if not re.search('[а-яёА-ЯЁ]', s):
        return s
    out = ''
    for c in s:
        l = RU_LAT.get(c.lower())
        out += c if l is None else (l[:1].upper() + l[1:] if c.isupper() else l)
    return out


def ad(o, d):
    return latin(o['N']) if d in ('en', 'de') else o['N']


def km_yaz(km, dil):
    km = re.sub(r'[.,]0$', '', km)
    return km.replace(',', '.') if dil == 'en' else km.replace('.', ',')


def kmf(km):
    return float(km.replace(',', '.'))


def tl(p):
    return '{:,}'.format(p).replace(',', '.') + ' TL'


def ru_cok(n, b1, b2, b5):
    n = abs(n)
    if n % 10 == 1 and n % 100 != 11:
        return b1
    if 2 <= n % 10 <= 4 and not 12 <= n % 100 <= 14:
        return b2
    return b5


def ld(o):
    return '<script type="application/ld+json">' + json.dumps(o, ensure_ascii=False, separators=(',', ':')).replace('</', '<\\/') + '</script>'


def mesafe(a, b):
    la1, lo1, la2, lo2 = map(math.radians, (a['lat'], a['lon'], b['lat'], b['lon']))
    x = math.sin((la2 - la1) / 2) ** 2 + math.cos(la1) * math.cos(la2) * math.sin((lo2 - lo1) / 2) ** 2
    return 6371 * 2 * math.asin(math.sqrt(x))


def oku(p):
    with open(os.path.join(KOK, p), encoding='utf-8') as f:
        return f.read()


YAZILAN = []


TURSAB_DIL = {'de/': 'TÜRSAB-Nr. 13848', 'ru/': 'TÜRSAB № 13848'}  # site geneli dil yazimi (gorunen metin; JSON-LD'ye dokunulmaz)


def yaz(p, s):
    if p.endswith('.html'):
        for on, t in TURSAB_DIL.items():
            if p.startswith(on):
                s = s.replace('>TÜRSAB No 13848<', '>%s<' % t)
    f = os.path.join(KOK, p)
    os.makedirs(os.path.dirname(f), exist_ok=True)
    eski = open(f, encoding='utf-8').read() if os.path.exists(f) else None
    if eski != s:
        with open(f, 'w', encoding='utf-8', newline='\n') as g:
            g.write(s)
    YAZILAN.append(p)


# ---------------- veri ----------------
V = json.loads(oku('kaynak/otel_veri.json'))
TARIH = V['surum']
BOL = V['bolgeler']
OT = V['oteller']
# birlestirme (kaynak/otel_birlestir.tsv; sahibin karari 2026-12-23: "supheli otel" diye bir sey olmasin):
#  a-parca: bina/blok/oda/tesis ici nokta adi -> 300 m icindeki ayni bolgedeki gercek otele aittir (ust "-" ise ait oldugu otel yok);
#  b-*: ayni otelin tekrar kaydi -> verisi zengin olan kalir. Her iki durumda kayit: sayfa YOK, liste satiri YOK, site haritasi YOK.
#  b-*: kalan kayitta olmayan gercek alan (web, yildiz, oda) tekrardan alinir; ikisinde de varsa ve farkliysa (celiski) alinmaz.
KALDIR = {}
ALINAN = []
for sat in oku('kaynak/otel_birlestir.tsv').splitlines()[1:]:
    x = sat.split('\t')
    KALDIR[x[0]] = (x[2], x[5])
_ID = {o['id']: o for o in OT}
assert all(k in _ID and (u == '-' or (u in _ID and u not in KALDIR)) for k, (u, _) in KALDIR.items()), 'otel_birlestir.tsv: gecersiz id'
def _zengin(o):
    x = o.get('osm') or {}
    return (bool(x.get('web')), bool(x.get('yildiz')), bool(x.get('oda')), len(x.get('yakin') or []))


for k, (u, tur) in sorted(KALDIR.items()):
    if tur.startswith('b') and _zengin(_ID[k]) > _zengin(_ID[u]):
        # "+dolu-ad": sayfa adi/adresi dolu addan (u), veri zengin kayittan (k)
        P = _ID[u]
        eski_osm = copy.deepcopy(P.get('osm') or {})
        for f in ('osm', 'mah', 'km', 'dk', 'lat', 'lon', 'bolge', 'tip'):
            P.pop(f, None)
            if f in _ID[k]:
                P[f] = copy.deepcopy(_ID[k][f])
        ALINAN.append((u, 'veri<-' + k))
        _ID[k] = dict(_ID[k], osm=eski_osm)  # dolu ad kaydinin kendi alanlari (web/yildiz/oda) asagida celiskisizse eklenir
for k, (u, tur) in sorted(KALDIR.items()):
    if tur.startswith('b'):
        tekrar = _ID[k].get('osm') or {}
        for f in ('web', 'yildiz', 'oda'):
            if tekrar.get(f) and not (_ID[u].get('osm') or {}).get(f):
                _ID[u].setdefault('osm', {})[f] = tekrar[f]
                ALINAN.append((u, f))
OT = [o for o in OT if o['id'] not in KALDIR]
for o in OT:
    o['N'] = temiz(o['ad'])
    o['konak'] = o.get('tip') == 'konaklama'
# haric tutulan kayitlar (kaynak/otel_haric.txt, satir basina bir id; # ile baslayan satir aciklama):
# sayfasi olmaz, listede ad duz metin kalir (baglantisiz), site haritasina girmez, komsu baglantilarinda gorunmez.
HARIC = set()
if os.path.exists(os.path.join(KOK, 'kaynak/otel_haric.txt')):
    HARIC = set(x.strip() for x in oku('kaynak/otel_haric.txt').splitlines() if x.strip() and not x.strip().startswith('#'))
assert not HARIC - set(o['id'] for o in OT), 'otel_haric.txt: bilinmeyen id: %s' % sorted(HARIC - set(o['id'] for o in OT))[:5]
SAYFALI = [o for o in OT if o['id'] not in HARIC]
# bolgesi (fiyat bolgesi) olmayan kayitlar icin ilcenin transfer sayfasi (yalniz baglanti/form; fiyat UYDURULMAZ)
ILCE_SAYFA = {'Kaş': 'kas', 'Kumluca': 'kumluca', 'Manavgat': 'manavgat', 'Kemer': 'kemer', 'Alanya': 'alanya', 'Konyaaltı': 'konyaalti',
              'Aksu': 'aksu', 'Demre': 'demre', 'Finike': 'finike', 'Serik': 'serik', 'Muratpaşa': 'sehir-ici', 'Kepez': 'kepez',
              'Döşemealtı': 'dosemealti', 'Elmalı': 'elmali', 'Korkuteli': 'korkuteli', 'Akseki': 'akseki'}
for o in OT:
    if o.get('bolge') not in BOL and ILCE_SAYFA.get(o['ilce']) in BOL:
        o['ilce_bolge'] = ILCE_SAYFA[o['ilce']]


def hub_slug(k, dil):
    if k in YENI_HUB:
        return YENI_HUB[k][0][IDX[dil]]
    return 'konyaalty' if (k == 'konyaalti' and dil == 'ru') else k


def hub_url(k, dil):
    return LP[dil] + hub_slug(k, dil) + EKI[dil]


def otel_url(o, dil):
    return LP[dil] + o['id'] + '.html'


# ---------------- sayfa iskeleti (oteller ana sayfasindan) ----------------
ISK = {}
for d in DILLER:
    s = oku(LP[d].lstrip('/') + 'index.html')
    head = s[:s.index('</head>')]
    ikon = re.search(r'\n(<link rel="icon".*?)\n', head).group(1)
    css = re.search(r'\n(<link rel="preload".*?yd\.css[^>]*>)', head).group(1)
    ust = s[s.index('<body>'):s.index('<nav class="y-bc"')]
    ust = ust.replace(' aria-current="page"', '')
    bc_aria = re.search(r'<nav class="y-bc" aria-label="([^"]*)"', s).group(1)
    alt = s[s.index('</main>'):]
    gorsel_alt = re.search(r'alt="([^"]*)" fetchpriority', s).group(1)
    ISK[d] = dict(ikon=ikon, css=css, ust=ust, bc_aria=bc_aria, alt=alt, galt=gorsel_alt)


def dil_linkleri(ust, urls):
    return re.sub(r'(data-l="(tr|en|de|ru)" href=")[^"]*', lambda m: m.group(1) + urls[m.group(2)], ust)


def bas(d, title, desc, url_d, og_img, jl, og_type='article'):
    alts = ''.join('<link rel="alternate" hreflang="%s" href="%s">' % (x, SITE + url_d[x]) for x in DILLER)
    alts += '<link rel="alternate" hreflang="x-default" href="%s">' % (SITE + url_d['tr'])
    t, ds = esc(title), esc(desc)
    return ('<!DOCTYPE html>\n<html lang="%s"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">\n'
            '<title>%s</title>\n<meta name="description" content="%s">\n<link rel="canonical" href="%s">\n%s\n'
            '<meta name="robots" content="index,follow,max-image-preview:large">\n<meta name="theme-color" content="#542A7D">\n'
            '<meta property="og:type" content="%s"><meta property="og:site_name" content="Antalya Airport VIP"><meta property="og:locale" content="%s">'
            '<meta property="og:title" content="%s"><meta property="og:description" content="%s"><meta property="og:url" content="%s">'
            '<meta property="og:image" content="%s"><meta name="twitter:card" content="summary_large_image">\n%s\n%s%s\n%s\n</head>\n'
            % (d, t, ds, SITE + url_d[d], alts, og_type, LOC[d], t, ds, SITE + url_d[d], SITE + og_img, ISK[d]['ikon'], ISK[d]['css'], STIL, ''.join(jl)))


def kirinti(d, adimlar):
    li = ''.join('<li><a href="%s">%s</a></li>' % (u, esc(a)) for a, u in adimlar[:-1])
    return '<nav class="y-bc" aria-label="%s"><ol>%s<li aria-current="page">%s</li></ol></nav>\n' % (ISK[d]['bc_aria'], li, esc(adimlar[-1][0]))


def bc_ld(adimlar):
    return {'@context': 'https://schema.org', '@type': 'BreadcrumbList', 'itemListElement': [
        {'@type': 'ListItem', 'position': i + 1, 'name': a, 'item': SITE + u} for i, (a, u) in enumerate(adimlar)]}


def sayfa(d, title, desc, urls, og_img, jl, adimlar, govde, og_type='article'):
    return (bas(d, title, desc, urls, og_img, jl, og_type) + dil_linkleri(ISK[d]['ust'], urls) + kirinti(d, adimlar)
            + '<main id="main">\n' + govde + '\n' + ISK[d]['alt'])


# ---------------- hub bilgileri ----------------
HUBAD = {}   # (hub, dil) -> liste basligi (kirinti)
HUBIMG = {}
for k in ESKI_HUB:
    for d in DILLER:
        s = oku(hub_url(k, d).lstrip('/'))
        HUBAD[(k, d)] = html.unescape(re.search(r'<li aria-current="page">(.*?)</li>', s).group(1))
    HUBIMG[k] = re.search(r'og:image" content="https://antalyaairportvip\.com([^"]+)"', oku(hub_url(k, 'tr').lstrip('/'))).group(1)
for k, v in YENI_HUB.items():
    for d in DILLER:
        HUBAD[(k, d)] = v[1][IDX[d]]
    HUBIMG[k] = GORSEL_ANA + '-1200.webp'

HUBLER = ESKI_HUB + YENI_SIRA
UYE = {k: [] for k in HUBLER}
for o in OT:
    UYE[o['hub']].append(o)
for k in HUBLER:
    UYE[k].sort(key=lambda o: (kmf(o['km']), o.get('sira', 10 ** 6), o['N'].casefold(), o['id']))
IDLER = set(o['id'] for o in OT)
for k in HUBLER:
    for d in DILLER:
        assert hub_slug(k, d) + EKI[d][:-5] not in IDLER and 'index' not in IDLER, 'kimlik hub adiyla cakisiyor'

# ayirt edici ad (baslik/H1)
GENEL_MAH = {'Merkez', 'Yeni', 'Yalı', 'Cumhuriyet', 'Atatürk', 'Hürriyet', 'İstiklal', 'Barbaros', 'Kültür', 'Çarşı', 'Sahil',
             'Liman', 'Kızılot', 'Fevzi Çakmak', 'Gazi', 'Kurtuluş', 'Yenimahalle', 'Mimar Sinan', 'Fatih', 'Yeşilbahçe', 'Şirinyalı'}


def stil_koy(s, d):
    if 'id="otel-st"' in s:
        return re.sub(r'<style id="otel-st">.*?</style>', lambda m: STIL, s, count=1, flags=re.S)
    return s.replace(ISK[d]['css'], ISK[d]['css'] + STIL, 1)


GENEL_SOZ = re.compile(r'(?<![\w])(hotel|otel|oteli|pansiyon|pension|motel|hostel|apart|apartments|resort|suites|residence|butik|boutique)(?![\w])')


def bas_harf(nm):
    """Baslik/H1 icin: adin icindeki kucuk harfli genel sozcuk (hotel, otel, pansiyon...) buyuk harfle baslar. Marka yazimina baska dokunulmaz."""
    return GENEL_SOZ.sub(lambda m: m.group(1)[0].upper() + m.group(1)[1:], nm)


def mah_kisa(o):
    m = o.get('mah') or ''
    return re.sub(r'\s+Mahallesi$', '', m).strip()


ETIKET = {}
for d in DILLER:
    say = {}
    for o in SAYFALI:
        say.setdefault(ad(o, d).casefold(), []).append(o)
    for grup in say.values():
        if len(grup) == 1:
            ETIKET[(grup[0]['id'], d)] = ad(grup[0], d)
            continue
        adaylar = {}
        for o in grup:
            ek = mah_kisa(o) or (ILCE_RU.get(o['ilce'], o['ilce']) if d == 'ru' else o['ilce'])
            adaylar[o['id']] = ad(o, d) + ' – ' + ek
        for kat in (1, 2, 3):
            cnt = {}
            for v in adaylar.values():
                cnt[v.casefold()] = cnt.get(v.casefold(), 0) + 1
            if all(cnt[v.casefold()] == 1 for v in adaylar.values()):
                break
            sayac = {}
            for o in sorted(grup, key=lambda o: o['id']):
                v = adaylar[o['id']]
                if cnt[v.casefold()] > 1:
                    sayac[v.casefold()] = sayac.get(v.casefold(), 0) + 1
                    if kat == 1:
                        adaylar[o['id']] = v + ', ' + (ILCE_RU.get(o['ilce'], o['ilce']) if d == 'ru' else o['ilce'])
                    elif kat == 2:
                        adaylar[o['id']] = v + ' (' + km_yaz(o['km'], d) + (' км' if d == 'ru' else ' km') + ')'
                    else:
                        adaylar[o['id']] = v + ' · ' + str(sayac[v.casefold()])
        for o in grup:
            ETIKET[(o['id'], d)] = adaylar[o['id']]

# komsular (ayni hub, en yakin 4)
KOMSU = {}
for k in HUBLER:
    u = [o for o in UYE[k] if o['id'] not in HARIC]
    for o in u:
        KOMSU[o['id']] = [x for _, _, x in sorted((mesafe(o, x), x['id'], x) for x in u if x['id'] != o['id'])[:4]]


def ilce_ad(o, d):
    return ILCE_RU.get(o['ilce'], o['ilce']) if d == 'ru' else o['ilce']


def bolge_ad(o, d):
    b = o.get('bolge')
    return BOL[b][d] if b in BOL else ilce_ad(o, d)


def yakin_ad(y, d):
    if d != 'tr' and len(y) > 3 and y[3].get(d):
        a = y[3][d]
        if len(a.split()) >= 2 or len(a) >= 0.6 * len(y[0]):
            return a
    return y[0]


def k1(x, d):
    v = max(0.1, round(x, 1))
    s = ('%.1f' % v)
    return s if d == 'en' else s.replace('.', ',')


def yildiz_ok(o):
    s = str(o.get('osm', {}).get('yildiz', ''))
    return s if re.fullmatch(r'[1-5]', s) else ''


def kurulus_ok(o):
    y = o.get('osm', {}).get('kurulus')
    try:
        y = int(str(y)[:4])
    except ValueError:
        return ''
    return str(y) if 1900 <= y <= 2026 else ''


def web_ok(o):
    w = o.get('osm', {}).get('web', '')
    return w if re.match(r'https?://[^\s"<>]+$', w or '') else ''


# ---------------- otel sayfasi ----------------
SAYAC = {'web': 0, 'kurulus': 0, 'yildiz': 0, 'oda': 0, 'yakin': 0, 'fiyat': 0, 'osm': 0}
METIN = {}  # (id, dil) -> govde duz metni (ortusme olcumu icin)


def degiskenler(o, d):
    N = ad(o, d)
    konak = o['konak']
    v = {'N': N, 'L': ETIKET[(o['id'], d)], 'KM': km_yaz(o['km'], d), 'DK': str(o['dk']), 'I': ilce_ad(o, d), 'B': bolge_ad(o, d),
         'HB': HUBAD[(o['hub'], d)]}
    if d == 'ru':
        n = int(o['dk'])
        v['M_gen'] = 'минуты' if n % 10 == 1 and n % 100 != 11 else 'минут'
        v['M_nom'] = ru_cok(n, 'минута', 'минуты', 'минут')
        v['M_acc'] = ru_cok(n, 'минуту', 'минуты', 'минут')
    m = o.get('mah') or ''
    if m in GENEL_MAH:
        m += ' Mahallesi'
    v['M'] = m if d == 'tr' else mah_kisa(o)
    if d == 'tr':
        T = 'konaklama tesisi' if konak else 'otel'
        v.update(T=T, T_dat=('konaklama tesisine' if konak else 'otele'), T_gen=('konaklama tesisinin' if konak else 'otelin'),
                 T_abl=('konaklama tesisinden' if konak else 'otelden'), T_Cap=T[0].upper() + T[1:],
                 T_Cap2=('Konaklama tesisinin' if konak else 'Otelin'), I_loc=tr_ek(o['ilce'], 'da'), I_gen=tr_ek(o['ilce'], 'in'))
    elif d == 'en':
        v.update(T='property' if konak else 'hotel')
    elif d == 'de':
        if konak:
            q = '„%s“' % N
            v.update(H_nom='die Unterkunft ' + q, H_Nom='Die Unterkunft ' + q, H_akk='die Unterkunft ' + q, H_dat='der Unterkunft ' + q,
                     H_gen='der Unterkunft ' + q, HZ='zur Unterkunft ' + q, LZ='zur Unterkunft „%s“' % v['L'])
        else:
            core = N[6:] if N.startswith('Hotel ') and len(N) > 6 else N
            q = '„%s“' % core
            lz = v['L'][6:] if v['L'].startswith('Hotel ') else v['L']
            v.update(H_nom='das Hotel ' + q, H_Nom='Das Hotel ' + q, H_akk='das Hotel ' + q, H_dat='dem Hotel ' + q,
                     H_gen='des Hotels ' + q, HZ='zum Hotel ' + q, LZ='zum Hotel „%s“' % lz)
    else:
        q = '«%s»' % N
        if konak:
            v.update(T='объект размещения', T_Cap='Объект размещения', RN_nom='объект размещения ' + q, RN_Nom='Объект размещения ' + q,
                     RN_gen='объекта размещения ' + q, RN_ins='объектом размещения ' + q, RN_prep='объекте размещения ' + q)
        else:
            v.update(T='отель', T_Cap='Отель', RN_nom='отель ' + q, RN_Nom='Отель ' + q, RN_gen='отеля ' + q, RN_ins='отелем ' + q, RN_prep='отеле ' + q)
    b = o.get('bolge')
    if b in BOL:
        bo = BOL[b]
        v['PT'] = tl(bo['p13'])
        span = lambda fk, p: '<span data-fb="%s" data-fk="%s">%s</span>' % (esc(bo['fb']), fk, tl(p))
        v['_P'] = span('p13', bo['p13'])
        v['_P46'] = span('p46', bo['p46'])
        v['_PSP'] = span('psp', bo['psp'])
    return v


def doldur(tpl, v, html_mi=True):
    vals = {}
    for k, x in v.items():
        if k.startswith('_'):
            vals[k[1:]] = x if html_mi else re.sub('<[^>]+>', '', x)
        else:
            vals[k] = esc(x) if html_mi else x
    return tpl.format(**vals)


def sigdir(secenekler, sinir):
    for s in secenekler:
        if len(s) <= sinir:
            return s
    return min(secenekler, key=len)


def otel_sayfasi(o, d):
    B, TUR = BANK[d]
    n = o['id'] + d
    v = degiskenler(o, d)
    fiyat = 'PT' in v
    if d == 'ru':
        S = yildiz_ok(o)
        v['S_ru'] = ('указана 1 звезда' if S == '1' else 'указано %s %s' % (S, ru_cok(int(S), 'звезда', 'звезды', 'звёзд'))) if S else ''
    urls = {x: otel_url(o, x) for x in DILLER}
    # baslik ve H1 icin ad: genel sozcuk buyuk harfle (Duruk hotel -> Duruk Hotel)
    N0, L0 = v['N'], v['L']
    vb = {kk: (vv.replace(L0, bas_harf(L0)).replace(N0, bas_harf(N0)) if isinstance(vv, str) else vv) for kk, vv in v.items()}
    # baslik, aciklama, H1
    t_idx = h(n, 'title', len(B['title']))
    adaylar = [B['title'][(t_idx + i) % len(B['title'])] for i in range(len(B['title']))] + B['title_kisa']
    title = sigdir([doldur(x, vb, False) for x in adaylar], 60)
    core = [doldur(x, v, False) for x in B['d_core']]
    tail = [doldur(x, v, False) for x in (B['d_fiyat'] if fiyat else B['d_yok'])]
    ci, ti = h(n, 'dc', len(core)), h(n, 'dt', len(tail))
    desc_ad = [core[(ci + i) % len(core)] + ' ' + tail[(ti + j) % len(tail)] for i in range(len(core)) for j in range(len(tail))]
    desc = sigdir(desc_ad, 155)
    if len(desc) > 155:
        desc = desc[:152].rsplit(' ', 1)[0] + '…'
    h1 = doldur(sec(B['h1'], n, 'h1'), vb)
    lead = doldur(sec(B['lead'], n, 'lead'), v)
    # fiyat kutulari ve CTA
    wa_txt = doldur(sec(B['wa_msg'], n, 'wam'), v, False)
    wa = 'https://wa.me/%s?text=%s' % (WA, quote(wa_txt, safe=''))
    b = o.get('bolge')
    blk = b if b in BOL else o.get('ilce_bolge')
    form = (BOL[blk]['url'][d] if blk in BOL else ANA[d]) + '#rezervasyon'
    facts = '<ul class="p-facts"><li><b>%s km</b><small>%s</small></li><li><b>≈%s %s</b><small>%s</small></li>' % (
        v['KM'] if d != 'ru' else v['KM'], B['f_km'], v['DK'], B['dk'], B['f_dk'])
    if d == 'ru':
        facts = facts.replace(' km</b>', ' км</b>', 1)
    facts += ('<li><b>%s</b><small>%s</small></li></ul>' % (v['_P'], B['f_p'])) if fiyat else ('<li><b>WhatsApp</b><small>%s</small></li></ul>' % B['f_py'])
    cta = '<div class="p-cta"><a class="y-btn" href="%s">%s</a><a class="y-btn ol" href="%s" target="_blank" rel="noopener">%s %s</a></div>' % (
        esc(form), sec(B['form_et'], n, 'fe'), esc(wa), WA_SVG, sec(B['wa_et'], n, 'we'))
    hero = '<section class="p-hero o1"><div class="tx"><h1>%s</h1><p class="lead">%s</p>%s%s</div></section>' % (h1, lead, facts, cta)
    # konum bolumu
    osm = 'osm' in o
    if osm:
        SAYAC['osm'] += d == 'tr'
    cumle = []
    if o.get('mah'):
        cumle.append(doldur(sec(B['konum_m'], n, 'km'), v))
    else:
        cumle.append(doldur(sec(B['konum'], n, 'kn'), v))
    ek_c = []
    Y = kurulus_ok(o) if osm else ''
    if Y:
        v['Y'] = Y
        ek_c.append(doldur(sec(B['kur'], n, 'kur'), v))
        SAYAC['kurulus'] += d == 'tr'
    S = yildiz_ok(o) if osm else ''
    if S:
        v['S'] = S
        ek_c.append(doldur(sec(B['yildiz'], n, 'yz'), v))
        SAYAC['yildiz'] += d == 'tr'
    if osm and o['osm'].get('oda'):
        v['R'] = str(o['osm']['oda'])
        c = doldur(sec(B['oda'], n, 'oda'), v)
        if o['osm'].get('yatak'):
            v['Z'] = str(o['osm']['yatak'])
            c += ' ' + doldur(sec(B['yatak'], n, 'yt'), v)
        ek_c.append(c)
        SAYAC['oda'] += d == 'tr'
    W = web_ok(o) if osm else ''
    if W:
        dom = urlparse(W).netloc
        dom = dom[4:] if dom.startswith('www.') else dom
        v['_W'] = '<a class="w" href="%s" target="_blank" rel="nofollow noopener">%s</a>' % (esc(W), esc(dom))
        ek_c.append(doldur(sec(B['web'], n, 'web'), v))
        SAYAC['web'] += d == 'tr'
    if ek_c:
        r = h(n, 'sira', 97)
        ek_c = sorted(ek_c, key=lambda x: hashlib.md5((str(r) + x).encode()).hexdigest())
    konum = '<section class="p-sec"><h2>%s</h2><p>%s</p></section>' % (doldur(sec(B['h_konum'], n, 'hk'), v), ' '.join(cumle + ek_c))
    # yakin yerler
    yakin = ''
    ys = (o.get('osm') or {}).get('yakin') or []
    if ys:
        SAYAC['yakin'] += d == 'tr'
        if d != 'ru':
            ys = [y for y in ys if not re.search('[а-яёА-ЯЁ]', yakin_ad(y, d))]
        ys = ys[:6]
        oge = ''.join(B['oge'].format(X=esc(yakin_ad(y, d)), TUR=TUR.get(y[1], y[1]), K=k1(y[2], d)) for y in ys)
        pl = [y for y in ys if y[1] == 'plaj']
        p2 = ''
        if pl and h(n, 'plv', 3):
            p2 = '<p>' + sec(B['plaj'], n, 'pl').format(X=esc(yakin_ad(pl[0], d)), K=k1(pl[0][2], d)) + '</p>'
        yakin = '<section class="p-sec"><h2>%s</h2><p>%s</p><ul class="p-near">%s</ul>%s</section>' % (
            doldur(sec(B['h_yakin'], n, 'hy'), v), doldur(sec(B['yakin_g'], n, 'yg'), v), oge, p2)
    # transfer
    if fiyat:
        SAYAC['fiyat'] += d == 'tr'
        t1 = doldur(sec(B['tr_f'], n, 'tf'), v)
    else:
        t1 = doldur(sec(B['tr_y'], n, 'ty'), v)
    e1 = h(n, 'e1', len(B['ek']))
    e2 = (e1 + 1 + h(n, 'e2', len(B['ek']) - 1)) % len(B['ek'])
    t2 = doldur(B['ek'][e1], v) + ' ' + doldur(B['ek'][e2], v)
    kutu = ''
    if fiyat:
        kutu = '<div class="p-prices"><div><small>%s</small><b>%s</b></div><div><small>%s</small><b>%s</b></div><div><small>%s</small><b>%s</b></div></div><p class="p-note">%s</p>' % (
            B['p13'], v['_P'], B['p46'], v['_P46'], B['psp'], v['_PSP'], B['pnot'])
    paras = [t1, t2] if h(n, 'tsr', 2) else [t2, t1]
    tr = '<section class="p-sec"><h2>%s</h2><p>%s</p><p>%s</p>%s</section>' % (doldur(sec(B['h_tr'], n, 'ht'), v), paras[0], paras[1], kutu)
    bl = [konum, yakin, tr]
    sira = [[0, 1, 2], [2, 0, 1], [0, 2, 1]][h(n, 'blk', 3)]
    orta = ''.join(bl[i] for i in sira)
    # baglantilar
    lk = ['<a href="%s">%s</a>' % (hub_url(o['hub'], d), doldur(sec(B['b_hub'], n, 'bh'), v))]
    if blk in BOL:
        lk.append('<a href="%s">%s</a>' % (BOL[blk]['url'][d], doldur(sec(B['b_bolge'], n, 'bb'), dict(v, B=BOL[blk][d]))))
    else:
        lk.append('<a href="%s">%s</a>' % ('/populer-transferler.html' if d == 'tr' else ANA[d] + ('popular-transfers.html' if d == 'en' else 'beliebte-transfers.html' if d == 'de' else 'populyarnye-transfery.html'), B['b_bolge_yok']))
    lk.append('<a href="%s">%s</a>' % (LP[d], sec(B['b_index'], n, 'bi')))
    km_ = ''.join('<a href="%s.html">%s</a>' % (x['id'], esc(ETIKET[(x['id'], d)])) for x in KOMSU[o['id']])
    bag = '<section class="p-sec"><h2>%s</h2><div class="p-links">%s</div>%s</section>' % (
        sec(B['h_bag'], n, 'hb'), ''.join(lk), ('<h3>%s</h3><div class="p-links">%s</div>' % (doldur(sec(B['h_kom'], n, 'hko'), v), km_)) if km_ else '')
    src = '<p class="p-src">%s</p>' % B['kaynak'].format(TARIH=TARIH)
    govde = '<div class="p-wrap">' + hero + orta + bag + src + '</div>'
    METIN[(o['id'], d)] = re.sub(r'\s+', ' ', html.unescape(re.sub(r'<[^>]+>', ' ', hero + orta))).strip()
    # JSON-LD
    adim = [(B['bc'][0], ANA[d]), (B['bc'][1], ANA[d] + 'blog/'), (B['bc'][2], LP[d]), (HUBAD[(o['hub'], d)], hub_url(o['hub'], d)), (ETIKET[(o['id'], d)], urls[d])]
    tesis = {'@type': 'LodgingBusiness' if o['konak'] else 'Hotel', 'name': ad(o, d),
             'address': {'@type': 'PostalAddress', 'addressLocality': o['ilce'], 'addressRegion': 'Antalya', 'addressCountry': 'TR'},
             'geo': {'@type': 'GeoCoordinates', 'latitude': round(o['lat'], 6), 'longitude': round(o['lon'], 6)}}
    if o.get('mah'):
        tesis['address']['streetAddress'] = o['mah']
    if W:
        tesis['url'] = W
        tesis['sameAs'] = W
    wp = {'@context': 'https://schema.org', '@type': 'WebPage', '@id': SITE + urls[d], 'url': SITE + urls[d], 'name': title, 'description': desc,
          'inLanguage': d, 'dateModified': TARIH, 'isPartOf': {'@type': 'WebSite', 'name': 'Antalya Airport VIP', 'url': SITE + '/'},
          'primaryImageOfPage': SITE + HUBIMG[o['hub']], 'about': tesis}
    svc = {'@context': 'https://schema.org', '@type': 'Service', 'serviceType': 'Airport transfer', 'name': re.sub('<[^>]+>', '', h1),
           'provider': {'@type': 'TravelAgency', '@id': SITE + '/#firma', 'name': 'Antalya Airport VIP', 'url': SITE + '/'},
           'areaServed': {'@type': 'Place', 'name': bolge_ad(o, d)}, 'url': SITE + urls[d]}
    if fiyat:
        bo = BOL[b]
        svc['offers'] = [{'@type': 'Offer', 'name': B['p13'], 'price': bo['p13'], 'priceCurrency': 'TRY'},
                         {'@type': 'Offer', 'name': B['p46'], 'price': bo['p46'], 'priceCurrency': 'TRY'},
                         {'@type': 'Offer', 'name': B['psp'], 'price': bo['psp'], 'priceCurrency': 'TRY'}]
    return sayfa(d, title, desc, urls, HUBIMG[o['hub']], [ld(bc_ld(adim)), ld(wp), ld(svc)], adim, govde)


# ---------------- hub tablolari ----------------
SATIR_FMT = {'tr': ('%s km', '≈%s dk'), 'en': ('%s km', '≈%s min'), 'de': ('%s km', '≈%s Min.'), 'ru': ('%s км', '≈%s мин')}


def hub_satir(o, d, satir_id=''):
    B = BANK[d][0]
    b = o.get('bolge')
    alt = bolge_ad(o, d)
    if b in BOL:
        f = '<span data-fb="%s" data-fk="p13">%s</span>' % (esc(BOL[b]['fb']), tl(BOL[b]['p13']))
    else:
        f = B['sor']
    kmf_, dkf = SATIR_FMT[d]
    ad_ = esc(ad(o, d)) if o['id'] in HARIC else '<a href="%s.html">%s</a>' % (o['id'], esc(ad(o, d)))
    return '<tr%s><td>%s</td><td class="hm">%s</td><td class="n">%s</td><td class="n">%s</td><td class="n">%s</td></tr>' % (
        satir_id, ad_, esc(alt), kmf_ % km_yaz(o['km'], d), dkf % o['dk'], f)


def sayi_degistir(s, eski, yeni, d):
    if eski == yeni:
        return s, 0
    pat = re.compile(r'(?<![\d.,≈/:+ -]\d)(?<![\d.,≈/:-])%d(?=(?: otel| hotels| Hotels| Hotel| отел|</b><small>|\)</caption>))' % eski)
    s2, k = pat.subn(str(yeni), s)
    if d == 'ru':
        def ru(m):
            nn = int(m.group(2))
            if m.group(1).endswith('для '):
                w = ru_cok(nn, 'отеля', 'отелей', 'отелей')
            else:
                w = ru_cok(nn, 'отель', 'отеля', 'отелей')
            return m.group(1) + m.group(2) + m.group(3) + w
        s2 = re.sub(r'((?:для )?)(\d+)((?:</b><small>)? ?)(отелей|отеля|отель)(?![а-я])', ru, s2)
    return s2, k


UYARI = []
HUBSAYI = {}


def itemlist_ayikla(s, k, d, uye):
    """Listenin JSON-LD ItemList'inden birlestirilen (sayfasiz) kayitlarin adlarini cikarir, siralari yeniden numaralar.
    Adi listede kalan bir kayitla ayni olan ogeye dokunulmaz. Diger her sey (bicim dahil) ayni kalir."""
    kalan = set()
    for o in uye:
        kalan |= {o['ad'], o['ad'].replace('`', '’'), temiz(o['ad']), ad(o, d)}
    giden = set()
    for i in KALDIR:
        if _ID[i]['hub'] == k:
            giden |= {_ID[i]['ad'], _ID[i]['ad'].replace('`', '’'), temiz(_ID[i]['ad'])}
    giden -= kalan

    def duzelt(m):
        j = m.group(1)
        o = json.loads(j)
        if json.dumps(o, ensure_ascii=False, separators=(',', ':')) != j:
            return m.group(0)
        deg = [False]

        def gez(x):
            if isinstance(x, dict):
                if x.get('@type') == 'ItemList' and isinstance(x.get('itemListElement'), list):
                    el = [e for e in x['itemListElement'] if (e.get('item') or {}).get('name') not in giden]
                    if len(el) != len(x['itemListElement']):
                        for n_, e in enumerate(el):
                            e['position'] = n_ + 1
                        x['itemListElement'] = el
                        if 'numberOfItems' in x:
                            x['numberOfItems'] = len(el)
                        deg[0] = True
                for v in x.values():
                    gez(v)
            elif isinstance(x, list):
                for v in x:
                    gez(v)
        gez(o)
        return m.group(0) if not deg[0] else '<script type="application/ld+json">%s</script>' % json.dumps(o, ensure_ascii=False, separators=(',', ':'))
    return re.sub(r'<script type="application/ld\+json">(.*?)</script>', duzelt, s, flags=re.S)


def eski_hub(k, d):
    p = hub_url(k, d).lstrip('/')
    s = oku(p)
    j = s.index('<table class="p-t" id="ot">')
    t0 = s.index('<tbody>', j) + 7
    t1 = s.index('</tbody>', t0)
    eski_govde = s[t0:t1]
    eski_n = eski_govde.count('<tr')
    uye = UYE[k]
    yeni_govde = ''.join(hub_satir(o, d) for o in uye)
    s = s[:t0] + yeni_govde + s[t1:]
    # eski sayi: olgu kutusundaki 3. deger
    m = re.search(r'<ul class="p-facts">(?:<li>.*?</li>){2}<li><b>(\d+)</b>', s)
    sayi0 = int(m.group(1))
    s, kac = sayi_degistir(s, sayi0, len(uye), d)
    if sayi0 != len(uye) and kac != 5:
        UYARI.append('%s: sayi %d->%d, %d yerde degisti' % (p, sayi0, len(uye), kac))
    # en yakin / en uzak cumlesi
    satir = lambda x: re.findall(r'<tr><td>(?:<a [^>]*>)?(.*?)(?:</a>)?</td><td class="hm">.*?</td><td class="n">(.*?)</td><td class="n">(.*?)</td>', x)
    e, y = satir(eski_govde), satir(yeni_govde)
    for a, bq in ((e[0], y[0]), (e[-1], y[-1])):
        if a != bq:
            ea, ya = '%s (%s, %s)' % a, '%s (%s, %s)' % bq
            r2 = re.compile(re.escape(a[0]) + r'([^()<]{0,60}?)\(' + re.escape('%s, %s' % a[1:]) + r'\)')
            if s.count(ea) in (1, 2):
                s = s.replace(ea, ya)
            elif len(r2.findall(s)) in (1, 2):
                s = r2.sub(lambda m: bq[0] + m.group(1) + '(%s, %s)' % bq[1:], s)
            else:
                UYARI.append('%s: uc deger cumlesi bulunamadi (%s)' % (p, ea))
    s = itemlist_ayikla(s, k, d, uye)
    for o in uye:
        a0 = o['ad'].replace('`', '’')
        if ad(o, d) != a0:
            for x, y in ((json.dumps(a0, ensure_ascii=False), json.dumps(ad(o, d), ensure_ascii=False)), ('>' + esc(a0) + '<', '>' + esc(ad(o, d)) + '<')):
                s = s.replace(x, y)
    s = stil_koy(s, d)
    HUBSAYI[(k, d)] = (eski_n, len(uye))
    yaz(p, s)


def az_harf(nm):
    c = nm.strip()[:1].upper()
    c = {'Ç': 'C', 'Ş': 'S', 'Ö': 'O', 'Ü': 'U', 'İ': 'I', 'Ğ': 'G'}.get(c, c)
    return c if ('A' <= c <= 'Z') else '#'


YH = {
 'tr': dict(title='{HB} VIP Transfer | Antalya Airport VIP', h1='{HB} ve Antalya Havalimanı VIP Transfer',
            desc='Antalya Havalimanı’ndan {Y} bölgesindeki {n} tesise {k1}–{k2} km, ≈{d1}–{d2} dk. Tesis bazında mesafe, süre ve araç başı transfer fiyatı.',
            lead='Bu sayfada {Y} bölgesindeki {n} konaklama tesisinin Antalya Havalimanı’na yol mesafesini ve tahmini süresini bulabilirsiniz. Havalimanından yolculuk ≈{d1} ile ≈{d2} dakika arasında sürer',
            lead_f='; 1–3 kişilik Vito fiyatı {P}’den başlar.', f1='havalimanından yol', f2='tahmini süre', f3='tesis listede',
            cta1='Otelime Göre Fiyat Al', cta2='WhatsApp’tan Sor', h_y='{Y}',
            p_y='Liste {ALT} çevresindeki tesisleri kapsar. Her satırda tesisin havalimanına yol mesafesi, tahmini süresi ve bölge tarifemize göre 1–3 kişilik fiyat yer alır; tesis adına dokunarak o tesisin tanıtım sayfasını açabilirsiniz.',
            p_y2='Bölgesi kesinleşmemiş tesislerde fiyat sütununda “Sorun” yazar; bu tesisler için fiyatı WhatsApp’tan bildiriyoruz.',
            h_f='Transfer fiyatı', h_alt='Alt bölgelere göre fiyatlar', alt_th=('Bölge', 'Yol', 'Süre'),
            h_l='{HB}: havalimanı mesafesi ve süre', ara='Otel ara', ara_ph='Otel adı yazın…',
            yok='Bu adla otel bulunamadı. Otelinizin adını WhatsApp’tan gönderin, fiyatı hemen bildirelim.',
            cap='{Y} bölgesindeki {n} tesisin Antalya Havalimanı’na yol mesafesi ve tahmini süresi (A–Z)', th=('Otel', 'Bölge', 'Yol', 'Süre', '1–3 kişi'),
            az='Harfe göre atla', sss='SIKÇA SORULAN SORULAR',
            q=[('{HB} için havalimanından transfer ne kadar sürer?', 'Listedeki tesislere Antalya Havalimanı’ndan yol {k1} ile {k2} km arasındadır ve yolculuk yaklaşık {d1}–{d2} dakika sürer. Süre trafiğe, mevsime ve tesisin konumuna göre değişebilir. Uçağınız gecikirse sizi ücretsiz bekliyoruz.'),
               ('Transfer fiyatı kişi başına mı?', 'Hayır, ücret araç başınadır. Mercedes Vito’da 1–3 ve 4–6 kişi için iki ayrı tarife, 7–11 kişi için Mercedes Sprinter tarifesi vardır. Ödemeyi yolculuk sonunda araçta sürücüye yaparsınız, ön ödeme yoktur.'),
               ('Otelim listede yoksa ne yapmalıyım?', 'Rezervasyon formunda otelinizin adını ya da adresini yazıp listeden seçin. Bulamazsanız otelinizin adını WhatsApp’tan +90 543 344 20 72 numarasına gönderin; fiyatı size biz onaylayalım. Bu listede şu an {n} tesis var.')],
            ilgili='İlgili sayfalar', diger='Diğer bölgeler', idx='Antalya Otelleri Rehberi', pnot='Tek yön, araç başına fiyat. Otelinizin tam konumuna göre ücret rezervasyon formunda kesinleşir.',
            kaynak='Mesafe ve süre: Antalya Airport VIP hesaplaması; tesis konumları © OpenStreetMap katkıcıları, <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">ODbL</a> lisansıyla. · Son güncelleme: {T}',
            yok_f='Bu bölgedeki tesisler için sabit bölge fiyatı yayımlamıyoruz; fiyat için WhatsApp’tan sorun.', say='{n} otel →', diger_h='Diğer bölgelerdeki oteller', diger_p='Antalya şehir merkezi, Çıralı, Kumluca, Kaş, Demre, Finike, Gazipaşa ve iç bölgedeki tesislerin listeleri:'),
 'en': dict(title='{HB} Airport VIP Transfer | Antalya Airport VIP', h1='{HB} and Antalya Airport VIP Transfer',
            desc='From Antalya Airport to {n} places to stay in {Y}: {k1}–{k2} km, ≈{d1}–{d2} min. Distance, time and price per vehicle for each property.',
            lead='This page lists the road distance and estimated travel time from Antalya Airport to {n} places to stay in {Y}. The ride from the airport takes ≈{d1} to ≈{d2} minutes',
            lead_f=' and a Vito for 1–3 people starts at {P}.', f1='by road from AYT', f2='estimated time', f3='properties listed',
            cta1='Get a Price for My Hotel', cta2='Ask on WhatsApp', h_y='{Y}',
            p_y='The list covers properties in and around {ALT}. Each row shows the road distance and estimated time to the airport and the 1–3 person price of our area fare; tap a name to open that property’s own page.',
            p_y2='Where the exact area is not confirmed, the price column says “Ask us”; we quote those on WhatsApp.',
            h_f='Transfer price', h_alt='Prices by sub-area', alt_th=('Area', 'Road', 'Time'),
            h_l='{HB}: distance and time to the airport', ara='Find your hotel', ara_ph='Type a hotel name…',
            yok='No hotel found with this name. Send your hotel’s name on WhatsApp and we will quote the price right away.',
            cap='Road distance and estimated travel time from Antalya Airport to {n} properties in {Y} (A–Z)', th=('Hotel', 'Area', 'Road', 'Time', '1–3 people'),
            az='Jump to letter', sss='FREQUENTLY ASKED QUESTIONS',
            q=[('How long is the airport transfer for {HB}?', 'The road from Antalya Airport to the properties in this list is {k1} to {k2} km and the drive takes about {d1}–{d2} minutes. Traffic, season and the exact location can change this. If your flight is delayed, we wait for free.'),
               ('Is the transfer price per person?', 'No, the price is per vehicle. A Mercedes Vito has two fares, for 1–3 and 4–6 people, and a Mercedes Sprinter fare applies to 7–11 people. You pay the driver in the vehicle at the end of the ride, with no prepayment.'),
               ('What if my hotel is not in the list?', 'Type your hotel’s name or address in the booking form and pick it from the list. If you cannot find it, send the hotel name on WhatsApp to +90 543 344 20 72 and we will confirm the price. This list currently has {n} properties.')],
            ilgili='Related pages', diger='Other areas', idx='Antalya Hotels Guide', pnot='One way, price per vehicle. The exact fare for your hotel’s location is shown in the booking form.',
            kaynak='Distance and time: Antalya Airport VIP calculation; property locations © OpenStreetMap contributors, available under the <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">ODbL</a>. · Last updated: {T}',
            yok_f='We do not publish a fixed area fare for these properties; ask on WhatsApp for the price.', say='{n} hotels →', diger_h='Hotels in other areas', diger_p='Lists for Antalya city centre, Çıralı, Kumluca, Kaş, Demre, Finike, Gazipaşa and the inland districts:'),
 'de': dict(title='{HB}: VIP-Flughafentransfer | Antalya Airport VIP', h1='{HB} und VIP-Transfer vom Flughafen Antalya',
            desc='Vom Flughafen Antalya zu {n} Unterkünften in {Y}: {k1}–{k2} km, ≈{d1}–{d2} Min. Entfernung, Fahrzeit und Preis pro Fahrzeug je Unterkunft.',
            lead='Hier finden Sie die Straßenentfernung und die geschätzte Fahrzeit vom Flughafen Antalya zu {n} Unterkünften in {Y}. Die Fahrt vom Flughafen dauert ≈{d1} bis ≈{d2} Minuten',
            lead_f='; ein Vito für 1–3 Personen kostet ab {P}.', f1='Straße ab AYT', f2='geschätzte Fahrzeit', f3='Unterkünfte gelistet',
            cta1='Preis für mein Hotel', cta2='Über WhatsApp fragen', h_y='{Y}',
            p_y='Die Liste umfasst Unterkünfte in und um {ALT}. Jede Zeile zeigt die Straßenentfernung und Fahrzeit zum Flughafen sowie den Preis für 1–3 Personen nach unserem Gebietstarif; tippen Sie auf einen Namen, um die Seite der Unterkunft zu öffnen.',
            p_y2='Wo das genaue Gebiet nicht feststeht, steht in der Preisspalte „Anfragen“; diese Preise nennen wir per WhatsApp.',
            h_f='Transferpreis', h_alt='Preise nach Teilgebiet', alt_th=('Gebiet', 'Strecke', 'Fahrzeit'),
            h_l='{HB}: Entfernung und Fahrzeit zum Flughafen', ara='Hotel suchen', ara_ph='Hotelnamen eingeben…',
            yok='Kein Hotel mit diesem Namen gefunden. Senden Sie den Hotelnamen per WhatsApp, wir nennen Ihnen sofort den Preis.',
            cap='Straßenentfernung und geschätzte Fahrzeit vom Flughafen Antalya zu {n} Unterkünften in {Y} (A–Z)', th=('Hotel', 'Gebiet', 'Strecke', 'Fahrzeit', '1–3 Personen'),
            az='Zum Buchstaben springen', sss='HÄUFIGE FRAGEN',
            q=[('Wie lange dauert der Flughafentransfer: {HB}?', 'Die Strecke vom Flughafen Antalya zu den Unterkünften dieser Liste beträgt {k1} bis {k2} km, die Fahrt dauert etwa {d1}–{d2} Minuten. Verkehr, Saison und genaue Lage können das ändern. Bei Flugverspätung warten wir kostenlos.'),
               ('Gilt der Transferpreis pro Person?', 'Nein, der Preis gilt pro Fahrzeug. Für den Mercedes Vito gibt es zwei Tarife (1–3 und 4–6 Personen), für 7–11 Personen gilt der Mercedes-Sprinter-Tarif. Sie bezahlen am Ende der Fahrt im Fahrzeug beim Fahrer, ohne Vorauszahlung.'),
               ('Was tun, wenn mein Hotel nicht in der Liste steht?', 'Geben Sie den Namen oder die Adresse Ihres Hotels im Buchungsformular ein und wählen Sie es aus der Liste. Finden Sie es nicht, senden Sie den Hotelnamen per WhatsApp an +90 543 344 20 72; wir bestätigen Ihnen den Preis. Diese Liste enthält derzeit {n} Unterkünfte.')],
            ilgili='Weitere Seiten', diger='Andere Gebiete', idx='Hotels in Antalya – Übersicht', pnot='Einfache Fahrt, Preis pro Fahrzeug. Der genaue Preis für die Lage Ihres Hotels steht im Buchungsformular.',
            kaynak='Entfernung und Fahrzeit: Berechnung von Antalya Airport VIP; Lage der Unterkünfte © OpenStreetMap-Mitwirkende, verfügbar unter der <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">ODbL</a>. · Zuletzt aktualisiert: {T}',
            yok_f='Für diese Unterkünfte veröffentlichen wir keinen festen Gebietstarif; fragen Sie den Preis per WhatsApp an.', say='{n} Hotels →', diger_h='Hotels in weiteren Gebieten', diger_p='Listen für das Stadtzentrum von Antalya, Çıralı, Kumluca, Kaş, Demre, Finike, Gazipaşa und das Hinterland:'),
 'ru': dict(title='{HB}: VIP-трансфер из аэропорта | Antalya Airport VIP', h1='{HB} и VIP-трансфер из аэропорта Анталии',
            desc='Аэропорт Анталии — {Y}: {k1}–{k2} км, ≈{d1}–{d2} мин. Расстояние, время и цена за автомобиль для каждого из {n} объектов размещения.',
            lead='Здесь указаны расстояние по дороге и примерное время от аэропорта Анталии для {n} объектов размещения (район: {Y}). Дорога из аэропорта занимает от ≈{d1} до ≈{d2} минут',
            lead_f='; Vito для 1–3 человек — от {P}.', f1='по дороге от AYT', f2='примерное время', f3='объектов в списке',
            cta1='Узнать цену для моего отеля', cta2='Спросить в WhatsApp', h_y='{Y}',
            p_y='В списке объекты размещения в районе: {ALT}. В каждой строке — расстояние по дороге и время до аэропорта, а также цена для 1–3 человек по тарифу района; нажмите на название, чтобы открыть страницу объекта.',
            p_y2='Если район не уточнён, в столбце цены написано «Уточнить»; такую цену мы назовём в WhatsApp.',
            h_f='Стоимость трансфера', h_alt='Цены по районам', alt_th=('Район', 'Путь', 'Время'),
            h_l='{HB}: расстояние и время до аэропорта', ara='Найти отель', ara_ph='Введите название отеля…',
            yok='Отель с таким названием не найден. Отправьте название отеля в WhatsApp — мы сразу назовём цену.',
            cap='Расстояние по дороге и примерное время от аэропорта Анталии (район: {Y}; в списке: {n}; А–Я по латинице)', th=('Отель', 'Район', 'Путь', 'Время', '1–3 чел.'),
            az='Перейти к букве', sss='ЧАСТЫЕ ВОПРОСЫ',
            q=[('Сколько ехать из аэропорта? ({HB})', 'Дорога из аэропорта Анталии до объектов этого списка — от {k1} до {k2} км, поездка занимает примерно {d1}–{d2} минут. Время зависит от трафика, сезона и расположения. Если рейс задерживается, мы ждём бесплатно.'),
               ('Цена трансфера указана за человека?', 'Нет, цена указана за автомобиль. У Mercedes Vito два тарифа (1–3 и 4–6 человек), для 7–11 человек действует тариф Mercedes Sprinter. Оплата водителю в машине в конце поездки, без предоплаты.'),
               ('Что делать, если моего отеля нет в списке?', 'Введите название или адрес отеля в форме бронирования и выберите его из списка. Если не нашли, отправьте название отеля в WhatsApp на номер +90 543 344 20 72 — мы подтвердим цену. Сейчас в этом списке объектов: {n}.')],
            ilgili='Полезные страницы', diger='Другие районы', idx='Отели Анталии: обзор', pnot='В одну сторону, цена за автомобиль. Точная стоимость для адреса вашего отеля видна в форме бронирования.',
            kaynak='Расстояние и время: расчёт Antalya Airport VIP; расположение объектов © участники OpenStreetMap, лицензия <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">ODbL</a>. · Обновлено: {T}',
            yok_f='Для этих объектов мы не публикуем фиксированный тариф; узнайте цену в WhatsApp.', say='{n} {w} →', diger_h='Отели в других районах', diger_p='Списки для центра Анталии, Чиралы, Кумлуджи, Каша, Демре, Финике, Газипаши и внутренних районов:'),
}


def yeni_hub(k, d):
    Y = YH[d]
    B = BANK[d][0]
    uye = sorted(UYE[k], key=lambda o: (az_harf(o['N']) == '#', o['N'].casefold(), o['id']))
    nn = len(uye)
    kms = [kmf(o['km']) for o in uye]
    dks = [o['dk'] for o in uye]
    fmtkm = lambda x: km_yaz(('%.1f' % x).rstrip('0').rstrip('.').replace('.', ','), d)
    HB = HUBAD[(k, d)]
    yer = YENI_HUB[k][2][IDX[d]]
    alt_b = {}
    for o in uye:
        if o.get('bolge') in BOL:
            alt_b.setdefault(o['bolge'], []).append(o)
    altlar = sorted(alt_b, key=lambda b: (BOL[b]['p13'], b))
    ALT = ', '.join(BOL[b][d] for b in sorted(alt_b, key=lambda b: -len(alt_b[b]))) or ', '.join(sorted(set(ilce_ad(o, d) for o in uye)))
    deg = dict(HB=HB, Y=yer, n=nn, k1=fmtkm(min(kms)), k2=fmtkm(max(kms)), d1=min(dks), d2=max(dks), T=TARIH, ALT=ALT)
    urls = {x: hub_url(k, x) for x in DILLER}
    P = ''
    if altlar:
        b0 = altlar[0]
        P = '<span data-fb="%s" data-fk="p13">%s</span>' % (esc(BOL[b0]['fb']), tl(BOL[b0]['p13']))
    title = Y['title'].format(**deg)
    if len(title) > 60:
        title = title.rsplit(' | ', 1)[0]
    if len(title) > 60:
        title = title.replace('VIP-', '').replace(' VIP ', ' ')
    desc = Y['desc'].format(**deg)
    if len(desc) > 155:
        desc = desc.split('. ')[0] + '.'
    lead = esc(Y['lead'].format(**deg)) + (Y['lead_f'].format(P=P) if P else '.')
    km_f = '%s–%s %s' % (deg['k1'], deg['k2'], 'км' if d == 'ru' else 'km')
    f3w = Y['f3'] if d != 'ru' else ru_cok(nn, 'объект в списке', 'объекта в списке', 'объектов в списке')
    hero = ('<section class="p-hero"><div class="tx"><h1>%s</h1><p class="lead">%s</p><ul class="p-facts"><li><b>%s</b><small>%s</small></li>'
            '<li><b>≈%s–%s %s</b><small>%s</small></li><li><b>%d</b><small>%s</small></li></ul><div class="p-cta"><a class="y-btn" href="%s#rezervasyon">%s</a>'
            '<a class="y-btn ol" href="https://wa.me/%s" target="_blank" rel="noopener">%s %s</a></div></div><picture><img src="%s-640.webp" srcset="%s-640.webp 640w, %s-1200.webp 1200w" '
            'sizes="(max-width:860px) 100vw, 540px" width="1200" height="661" alt="%s" fetchpriority="high" decoding="async"></picture></section>') % (
        esc(Y['h1'].format(**deg)), lead, km_f, Y['f1'], deg['d1'], deg['d2'], B['dk'], Y['f2'], nn, f3w, ANA[d], Y['cta1'], WA, WA_SVG, Y['cta2'],
        GORSEL_ANA, GORSEL_ANA, GORSEL_ANA, ISK[d]['galt'])
    sol = '<div><h2>%s</h2><p>%s</p>%s</div>' % (esc(yer), esc(Y['p_y'].format(**deg)),
                                                  ('<p>%s</p>' % esc(Y['p_y2'])) if any(o.get('bolge') not in BOL for o in uye) else '')
    if altlar:
        bo = BOL[altlar[0]]
        sp = lambda fk, p: '<span data-fb="%s" data-fk="%s">%s</span>' % (esc(bo['fb']), fk, tl(p))
        sag = ('<div><h2>%s</h2><div class="p-prices"><div><small>%s</small><b>%s</b></div><div><small>%s</small><b>%s</b></div><div><small>%s</small><b>%s</b></div></div>'
               '<p class="p-note">%s</p></div>') % (Y['h_f'], B['p13'], sp('p13', bo['p13']), B['p46'], sp('p46', bo['p46']), B['psp'], sp('psp', bo['psp']), Y['pnot'])
    else:
        sag = '<div><h2>%s</h2><p>%s</p></div>' % (Y['h_f'], Y['yok_f'])
    blok = '<section class="p-sec p-grid2">%s%s</section>' % (sol, sag)
    if altlar:
        th = Y['alt_th']
        satirlar = ''
        for b in altlar:
            bo = BOL[b]
            sp = lambda fk, p: '<span data-fb="%s" data-fk="%s">%s</span>' % (esc(bo['fb']), fk, tl(p))
            o0 = min(alt_b[b], key=lambda o: kmf(o['km']))
            satirlar += '<tr><td><b>%s</b></td><td class="n">%s</td><td class="n">%s</td><td class="n">%s</td><td class="n">%s</td><td class="n">%s</td></tr>' % (
                esc(bo[d]), SATIR_FMT[d][0] % km_yaz(o0['km'], d), SATIR_FMT[d][1] % o0['dk'], sp('p13', bo['p13']), sp('p46', bo['p46']), sp('psp', bo['psp']))
        blok += ('<section class="p-sec"><h2>%s</h2><div class="p-tw"><table class="p-t"><thead><tr><th scope="col">%s</th><th class="n" scope="col">%s</th><th class="n" scope="col">%s</th>'
                 '<th class="n" scope="col">%s</th><th class="n" scope="col">%s</th><th class="n" scope="col">%s</th></tr></thead><tbody>%s</tbody></table></div><p class="p-note">%s</p></section>') % (
            Y['h_alt'], th[0], th[1], th[2], B['p13'], B['p46'], B['psp'], satirlar, Y['pnot'])
    # liste (A-Z) + harf atlama
    harfler, rows = [], ''
    for o in uye:
        c = az_harf(o['N'])
        sid = ''
        if c not in harfler:
            harfler.append(c)
            sid = ' id="az-%s"' % ('0' if c == '#' else c.lower())
        rows += hub_satir(o, d, sid)
    az = ''
    if nn >= 30:
        az = '<nav class="p-az" aria-label="%s">%s</nav>' % (Y['az'], ''.join('<a href="#az-%s">%s</a>' % ('0' if c == '#' else c.lower(), c) for c in harfler))
    th = Y['th']
    liste = ('<section class="p-sec" id="oteller"><h2>%s</h2>%s<div class="p-find"><label for="pq">%s</label><input id="pq" type="search" placeholder="%s" autocomplete="off"></div>'
             '<p class="p-note" id="pqn" hidden>%s <a href="https://wa.me/%s" target="_blank" rel="noopener" style="color:var(--t6)">WhatsApp</a></p><div class="p-tw"><table class="p-t" id="ot">'
             '<caption>%s</caption><thead><tr><th scope="col">%s</th><th scope="col" class="hm">%s</th><th scope="col" class="n">%s</th><th scope="col" class="n">%s</th><th scope="col" class="n">%s</th></tr></thead>'
             '<tbody>%s</tbody></table></div></section>') % (esc(Y['h_l'].format(**deg)), az, Y['ara'], Y['ara_ph'], Y['yok'], WA, esc(Y['cap'].format(**deg)), th[0], th[1], th[2], th[3], th[4], rows)
    faq = '<section class="p-faq" aria-labelledby="sss-b"><h2 class="y-h" id="sss-b"><span>%s</span></h2>%s</section>' % (
        Y['sss'], ''.join('<details class="fq" open><summary>%s</summary><p>%s</p></details>' % (esc(q.format(**deg)), esc(a.format(**deg))) for q, a in Y['q']))
    lk = ''.join('<a href="%s">%s</a>' % (BOL[b]['url'][d], esc(BANK[d][0]['b_bolge'][0].format(B=BOL[b][d]))) for b in altlar)
    lk += '<a href="%s">%s</a>' % (LP[d], Y['idx'])
    dg = ''.join('<a href="%s">%s</a>' % (hub_url(x, d), esc(HUBAD[(x, d)])) for x in YENI_SIRA if x != k)
    ilg = '<section class="p-sec"><h2>%s</h2><div class="p-links">%s</div><h3>%s</h3><div class="p-links">%s</div></section>' % (Y['ilgili'], lk, Y['diger'], dg)
    src = '<p class="p-src">%s</p>' % Y['kaynak'].format(T=TARIH)
    govde = '<div class="p-wrap">' + hero + blok + liste + faq + ilg + src + '</div>'
    adim = [(B['bc'][0], ANA[d]), (B['bc'][1], ANA[d] + 'blog/'), (B['bc'][2], LP[d]), (HB, urls[d])]
    wp = {'@context': 'https://schema.org', '@type': 'WebPage', '@id': SITE + urls[d], 'url': SITE + urls[d], 'name': title, 'description': desc, 'inLanguage': d,
          'dateModified': TARIH, 'isPartOf': {'@type': 'WebSite', 'name': 'Antalya Airport VIP', 'url': SITE + '/'}, 'primaryImageOfPage': SITE + GORSEL_ANA + '-1200.webp',
          'about': {'@type': 'Place', 'name': yer, 'containedInPlace': {'@type': 'AdministrativeArea', 'name': 'Antalya'}},
          'mainEntity': {'@type': 'ItemList', 'name': Y['h_l'].format(**deg), 'numberOfItems': nn, 'itemListElement': [
              {'@type': 'ListItem', 'position': i + 1, 'url': SITE + otel_url(o, d), 'name': ad(o, d)} for i, o in enumerate([x for x in uye if x['id'] not in HARIC][:60])]}}
    jl = [ld(bc_ld(adim)), ld(wp)]
    if altlar:
        bo = BOL[altlar[0]]
        jl.append(ld({'@context': 'https://schema.org', '@type': 'Service', 'serviceType': 'Airport transfer', 'name': Y['h1'].format(**deg),
                      'provider': {'@type': 'TravelAgency', '@id': SITE + '/#firma', 'name': 'Antalya Airport VIP', 'url': SITE + '/'},
                      'areaServed': {'@type': 'Place', 'name': yer}, 'url': SITE + urls[d],
                      'offers': [{'@type': 'Offer', 'name': B[x], 'price': bo[x], 'priceCurrency': 'TRY'} for x in ('p13', 'p46', 'psp')]}))
    jl.append(ld({'@context': 'https://schema.org', '@type': 'FAQPage', 'mainEntity': [
        {'@type': 'Question', 'name': q.format(**deg), 'acceptedAnswer': {'@type': 'Answer', 'text': a.format(**deg)}} for q, a in Y['q']]}))
    HUBSAYI[(k, d)] = (0, nn)
    yaz(urls[d].lstrip('/'), sayfa(d, title, desc, urls, GORSEL_ANA + '-1200.webp', jl, adim, govde))


def index_guncelle(d):
    p = LP[d].lstrip('/') + 'index.html'
    s = oku(p)
    Y = YH[d]
    top0 = 0
    for k in ESKI_HUB:
        u = hub_url(k, d)
        m = re.search(r'(<a class="pc" href="%s">.*?<span class="po">)(\d+)( [^<]*→</span>)' % re.escape(u), s)
        top0 += int(m.group(2))
        nn = len(UYE[k])
        w = m.group(3)
        if d == 'ru':
            w = ' ' + ru_cok(nn, 'отель', 'отеля', 'отелей') + ' →</span>'
        s = s[:m.start()] + m.group(1) + str(nn) + w + s[m.end():]
    top = sum(len(UYE[k]) for k in ESKI_HUB)
    lead0 = re.search(r'<p class="lead">.*?</p>', s).group(0)
    lead1, kac = sayi_degistir(lead0, top0, top, d)
    if top0 != top and kac != 1:
        UYARI.append('%s: toplam %d->%d %d yerde' % (p, top0, top, kac))
    if d == 'ru':
        lead1 = re.sub(r'(\d+) отел(?:ей|я|ь)(?= в 12)', lambda m: m.group(1) + ' ' + ru_cok(int(m.group(1)), 'отель', 'отеля', 'отелей'), lead1)
    s = s.replace(lead0, lead1)
    blok = '<section class="p-sec" id="diger-bolgeler"><h2>%s</h2><p>%s</p><div class="p-links">%s</div></section>' % (
        Y['diger_h'], Y['diger_p'], ''.join('<a href="%s">%s (%d)</a>' % (hub_url(k, d), esc(HUBAD[(k, d)]), len(UYE[k])) for k in YENI_SIRA))
    if 'id="diger-bolgeler"' in s:
        s = re.sub(r'<section class="p-sec" id="diger-bolgeler">.*?</section>', lambda m: blok, s, flags=re.S)
    else:
        i = s.index('<div class="p-cards">')
        j = s.index('</div>', i) + 6
        s = s[:j] + blok + s[j:]
    s = stil_koy(s, d)
    yaz(p, s)


# ---------------- calistir ----------------
# ---------------- son hal: HER deploy'daki anahtar adimlarinin kendi kodu ----------------
# Depodaki sayfalar her deploy'da cp ile gelir; mobil-calistir.sh, form-js-calistir.sh, sosyal-ikon-calistir.sh ve panel-saat-calistir.sh "anahtar" adimlari
# sonra ?v= anahtarlarini yeniden yazar (ve her degisen dosyayi yedekler). Bu sayfalar o adimlarin SONUC halinde uretilir ki canlida
# "degisen sayfa 0" olsun: adimlarin kendi uygula.php "anahtar" kodu, gecici bir public_html kopyasinda, deploy'daki varliklarla
# (panel-saat/md5.txt'teki yeni app.js -- form-saat sonrasi canli hal --, yd/yd.css, yd/tema.css) ayni sirayla calistirilir; sonuc depoya yazilir.
# Birlesmeden (seo-duzelt, form-saat) sonra yeniden uretmek icin: python3 kaynak/otel_olustur.py
SON_ADIMLAR = ['mobil/uygula.php', 'tema/form-js/uygula.php', 'tema/sosyal-ikon/uygula.php', 'panel-saat/uygula.php']


def son_hal(dosyalar):
    import hashlib
    import shutil
    import subprocess
    import tempfile
    php = shutil.which('php')
    assert php, 'php bulunamadi (son hal adimi icin gerekli)'
    tmp = tempfile.mkdtemp(prefix='otel-son-')
    try:
        pub, bak = os.path.join(tmp, 'public_html'), os.path.join(tmp, 'yedek')
        for p in dosyalar:
            os.makedirs(os.path.dirname(os.path.join(pub, p)), exist_ok=True)
            shutil.copyfile(os.path.join(KOK, p), os.path.join(pub, p))
        md = {}
        for sat in oku('panel-saat/md5.txt').split('\n'):
            x = sat.split()
            if len(x) == 4:
                md[x[0]] = x
        yol = os.path.join(KOK, 'panel-saat', md['assets/app.js'][3])
        assert hashlib.md5(open(yol, 'rb').read()).hexdigest() == md['assets/app.js'][2], 'panel-saat: yeni app.js md5 tutmuyor'
        os.makedirs(os.path.join(pub, 'assets'))
        shutil.copyfile(yol, os.path.join(pub, 'assets/app.js'))
        os.makedirs(os.path.join(pub, 'yd'))
        for f in ('yd/yd.css', 'yd/tema.css'):
            shutil.copyfile(os.path.join(KOK, f), os.path.join(pub, f))
        cikti = []
        for adim in SON_ADIMLAR:
            r = subprocess.run([php, os.path.join(KOK, adim), 'anahtar', pub, bak], capture_output=True, text=True)
            o = (r.stdout + r.stderr).strip()
            assert r.returncode == 0 and 'HATA' not in o, '%s anahtar: %s' % (adim, o[:300])
            cikti.append('%s: %s' % (adim.split('/')[-2], o.split(';')[0][:60]))
        for p in dosyalar:
            yaz(p, open(os.path.join(pub, p), encoding='utf-8').read())
        print('son hal:', ' | '.join(cikti))
    finally:
        shutil.rmtree(tmp, ignore_errors=True)


def eski_sayfalari_sil(dosyalar):
    """Hotel klasorlerinde artik uretilmeyen (haric tutulan / adi degisen) otel sayfalarini siler. Yalniz bu ureticinin yaptigi
    sayfalar (otel-st stili tasiyan ve bu calismada yazilmayan) silinir; listeler ve ana sayfa her calismada yazildigi icin korunur."""
    tut = set(dosyalar)
    n = 0
    for d in DILLER:
        k = LP[d].strip('/')
        for f in sorted(os.listdir(os.path.join(KOK, k))):
            p = k + '/' + f
            if not f.endswith('.html') or p in tut:
                continue
            s = oku(p)
            if 'id="otel-st"' in s:
                os.remove(os.path.join(KOK, p))
                n += 1
    return n


def main():
    for k in ESKI_HUB:
        for d in DILLER:
            eski_hub(k, d)
    for k in YENI_SIRA:
        for d in DILLER:
            yeni_hub(k, d)
    for d in DILLER:
        index_guncelle(d)
    boy = []
    for o in SAYFALI:
        for d in DILLER:
            s = otel_sayfasi(o, d)
            boy.append(len(s.encode()))
            yaz(otel_url(o, d).lstrip('/'), s)
    html_ler = sorted(set(p for p in YAZILAN if p.endswith('.html')))
    print('silinen eski otel sayfasi:', eski_sayfalari_sil(html_ler))
    son_hal(html_ler)
    # site haritasi (otel sayfalari)
    x = ['<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">']
    for o in SAYFALI:
        alts = ''.join('<xhtml:link rel="alternate" hreflang="%s" href="%s"/>' % (dd, SITE + otel_url(o, dd)) for dd in DILLER)
        alts += '<xhtml:link rel="alternate" hreflang="x-default" href="%s"/>' % (SITE + otel_url(o, 'tr'))
        for d in DILLER:
            x.append('<url><loc>%s</loc><lastmod>%s</lastmod>%s</url>' % (SITE + otel_url(o, d), TARIH, alts))
    x.append('</urlset>')
    yaz('sitemap-oteller.xml', '\n'.join(x) + '\n')
    # sitemap-yeni-duzen.xml: degisen listeler lastmod, yeni listeler eklenir
    sm = oku('sitemap-yeni-duzen.xml')
    degisen = [hub_url(k, d) for k in ESKI_HUB for d in DILLER] + [LP[d] for d in DILLER]
    for u in degisen:
        sm = re.sub(r'(<loc>%s</loc><lastmod>)[^<]*' % re.escape(SITE + u), lambda m: m.group(1) + TARIH, sm)
    yeni_sat = []
    for k in YENI_SIRA:
        alts = ''.join('<xhtml:link rel="alternate" hreflang="%s" href="%s"/>' % (dd, SITE + hub_url(k, dd)) for dd in DILLER)
        alts += '<xhtml:link rel="alternate" hreflang="x-default" href="%s"/>' % (SITE + hub_url(k, 'tr'))
        for d in DILLER:
            u = SITE + hub_url(k, d)
            if '<loc>%s</loc>' % u not in sm:
                sm = sm.replace('</urlset>', '<url><loc>%s</loc><lastmod>%s</lastmod>%s</url>\n</urlset>' % (u, TARIH, alts))
            yeni_sat.append('<url><loc>%s</loc><lastmod>%s</lastmod></url>' % (u, TARIH))
    yaz('sitemap-yeni-duzen.xml', sm)
    # canli sitemap.xml icin tablo (tema/otel-sayfa/uygula.php)
    yaz('tema/otel-sayfa/tablo.json', json.dumps({'surum': 'otel-sayfa-20261223', 'lastmod_eski': '2026-12-21', 'lastmod_yeni': TARIH,
                                                    'degisen': [SITE + u for u in degisen], 'yeni': yeni_sat,
                                                    'robots_sonra': 'Sitemap: https://antalyaairportvip.com/sitemap-gorseller.xml',
                                                    'robots_yeni': 'Sitemap: https://antalyaairportvip.com/sitemap-oteller.xml'}, ensure_ascii=False, indent=1) + '\n')
    print('otel sayfasi: %d, en buyuk %d B, ortalama %d B' % (len(boy), max(boy), sum(boy) // len(boy)))
    print('kapsam (kayit):', SAYAC, 'toplam', len(OT))
    print('birlestirilen (sayfasiz, satirsiz):', len(KALDIR), 'kalan kayit:', len(OT), 'tekrardan alinan alan:', ALINAN)
    for k in HUBLER:
        print('hub %s: %s' % (k, HUBSAYI[(k, 'tr')]))
    for u in UYARI:
        print('UYARI', u)


if __name__ == '__main__':
    main()
