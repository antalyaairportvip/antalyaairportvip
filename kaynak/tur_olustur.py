# -*- coding: utf-8 -*-
"""Turlar bölümü üretici: /turlar/, /en/tours/, /de/touren/, /ru/tury/ (ana sayfa + 6 tur x 4 dil). Çıktı: cikti/"""
import json, os, html, re
D = os.path.dirname(os.path.abspath(__file__)); os.chdir(D)
_src = open("blog_olustur.py", encoding="utf-8").read().split("kat = {")[0]
exec(_src)   # head(), bc(), BAND, TAIL, PFX, TP, SITE, esc ... (blog yazılarını üretmez)
from tur_metinleri import TURLAR, KAT, REF, REFAD, UI as TUI, T
R = json.load(open("bolgeler.json", encoding="utf-8")); SZ = json.load(open("img/boyutlar.json"))
TARIH = "2026-12-15"
TDIR = {"tr": "/turlar", "en": "/en/tours", "de": "/de/touren", "ru": "/ru/tury"}
fmt = lambda s, l: s if l != "en" else s.replace(",", ".")

def turl(t, l): return f'{TDIR[l]}/{T[t][l]["slug"]}.html'
# gorsel-ad 2026-12-23: resim dosyalari anahtar kelimeli adlarla (img/turlar/<RAD>-<dil>[-480|-640].webp); boyutlar.json anahtari eski ad kalir.
RAD = {"akvaryum": "antalya-akvaryum-vip-tur-ozel-soforlu", "aspendos": "aspendos-antik-tiyatro-vip-tur-ozel-soforlu",
       "koprulu-kanyon": "koprulu-kanyon-vip-tur-ozel-soforlu", "land-of-legends": "the-land-of-legends-vip-tur-ozel-soforlu",
       "pamukkale": "pamukkale-vip-tur-ozel-soforlu", "side-antik-kent": "side-antik-kent-vip-tur-ozel-soforlu"}
def timg(t, l): return f"/img/turlar/{RAD[t]}-{l}.webp"
def imgtag(t, l, alt, eager=False, w=None, hub=False, fp=False):
    W, H = SZ[f"turlar/{t}-{l}"]; key = f"turlar/{RAD[t]}-{l}"
    # hiz-2026-12-21: turlar ana sayfasi kartlari (hub=True) 640w ara boyutu + gercek kart genisligine gore sizes (tek sutun: 100vw-62px, 2+ sutun: <=280px);
    # ilk kart (LCP) eager + fetchpriority="high" (fp=True), digerleri lazy kalir. Tur detay sayfalarinda (hub=False) boyutlar ayni; ust resim (LCP) fetchpriority="high" (tema 2026-12-22).
    ss, sz = (f"/img/{key}-480.webp 480w, /img/{key}-640.webp 640w, /img/{key}.webp {W}w", "(min-width:440px) 280px, calc(100vw - 62px)") if hub else \
             (f"/img/{key}-480.webp 480w, /img/{key}-640.webp 640w, /img/{key}.webp {W}w", "(min-width:700px) 380px, 92vw")  # seo-2026-12-23: detayda da 640w
    return (f'<img src="/img/{key}.webp" srcset="{ss}" sizes="{sz}" width="{W}" height="{H}" '
            f'alt="{esc(alt)}" {"" if eager else "loading=\"lazy\" "}{"fetchpriority=\"high\" " if fp else ""}decoding="async" style="width:100%;height:auto;border-radius:14px;display:block">')

os.makedirs("cikti", exist_ok=True); sm = []
CSS2 = ('<style>.tg{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:14px;margin-top:10px}.tg a{display:block;color:inherit;text-decoration:none}'
        '.tg img{width:100%;height:auto;border-radius:12px;display:block}.tg b{display:block;margin-top:6px}.tg small{display:block;opacity:.8}'
        '.tw2{display:flex;flex-wrap:wrap;gap:18px;align-items:flex-start}.tw2 figure{margin:0;flex:0 1 380px;max-width:100%}.tw2 .tx{flex:1 1 320px}</style>\n')

for l in LANGS:
    u = TUI[l]; os.makedirs(f"cikti{TDIR[l]}", exist_ok=True)
    U_hub = {x: TDIR[x] + "/" for x in LANGS}
    # ---- tur sayfaları ----
    for t in TURLAR:
        d = T[t][l]; url = turl(t, l); U = {x: turl(t, x) for x in LANGS}
        ref = REF.get(t); refs = ""
        if ref:
            rr = R[ref]; refs = u["refs"].format(r=REFAD[l][ref], km=fmt(rr["km"], l), dk=rr["min"])
        plan = d["plan"].replace("{refs}", refs).strip()
        qas = [(d["q1"], d["a1"]), (u["q2"], u["a2"])]
        # seo-2026-12-23: SSS cevaplari acik (gorunur); FAQPage JSON-LD ayni
        faq = "".join(f'<details class="faq" open><summary>{esc(q)}</summary><p>{esc(a)}</p></details>' for q, a in qas)
        others = "".join(f'<a href="{turl(o, l)}"><b>{esc(T[o][l]["baslik"])}</b><small>{esc(T[o][l]["ozet"])}</small></a>' for o in TURLAR if o != t)
        alt = d["ozet"] + " (" + {"tr": "temsili görsel", "en": "illustration", "de": "Illustration", "ru": "иллюстрация"}[l] + ")"
        body = (f'<div class="tw2"><figure>{imgtag(t, l, alt, True, fp=True)}<figcaption><small>{u["note"]}</small></figcaption></figure><div class="tx">'
                f'<h2>{u["sec"]["about"]}</h2>' + "".join(f"<p>{esc(p)}</p>" for p in d["p"]) +
                f'<h2>{u["sec"]["see"]}</h2><ul>' + "".join(f"<li>{esc(x)}</li>" for x in d["see"]) + '</ul></div></div>\n'
                f'<h2>{u["sec"]["plan"]}</h2><p>{esc(plan)}</p>\n<h2>{u["sec"]["why"]}</h2><ul>' + "".join(f"<li>{esc(x)}</li>" for x in u["why"]) + '</ul>\n'
                f'<h2>{u["sec"]["faq"]}</h2>{faq}\n<h2>{u["sec"]["book"]}</h2>'
                f'<p><a class="btn p" href="https://wa.me/905433442072" rel="noopener">{u["wa"]}</a> &nbsp; <a class="btn g" href="{u["pop"]}">{u["tr_btn"]}</a></p>\n'
                f'<h2>{u["sec"]["other"]}</h2><div class="bl">{others}</div>\n')
        ld = [bc(l, [(u["home"], PFX[l] + "/"), (u["hub"], U_hub[l]), (d["baslik"], url)]),
              {"@context": "https://schema.org", "@type": "TouristTrip", "name": d["baslik"], "description": d["aciklama"], "url": SITE + url, "inLanguage": l,
               "image": SITE + timg(t, l), "touristType": {"tr": "Aileler ve çiftler", "en": "Families and couples", "de": "Familien und Paare", "ru": "Семьи и пары"}[l],
               "provider": {"@type": "Organization", "name": "Antalya Airport VIP", "url": SITE + "/"}},
              {"@context": "https://schema.org", "@type": "FAQPage", "mainEntity": [{"@type": "Question", "name": q, "acceptedAnswer": {"@type": "Answer", "text": a}} for q, a in qas]}]
        main = (f'<main id="main">\n<div class="ph"><div class="wrap"><nav class="bc" aria-label="Breadcrumb"><a href="{PFX[l]}/">{u["home"]}</a><i>›</i><a href="{U_hub[l]}">{u["hub"]}</a><i>›</i>'
                f'<span aria-current="page">{esc(d["baslik"])}</span></nav>\n<h1>{esc(d["baslik"])}</h1>\n<p class="lead">{esc(d["lead"])}</p></div></div>\n'
                f'<section><div class="wrap">\n{body}</div></section>\n{BAND[l]}')
        h = head(l, d["title"], d["aciklama"], U, ld, timg(t, l), "tur").replace("</head>", CSS2 + "</head>", 1)
        open(f"cikti{url}", "w", encoding="utf-8").write(h + main + TAIL[l]); sm.append((url, TARIH))
    # ---- ana sayfa ----
    secs = ""
    for i, (ck, (cn, cd)) in enumerate(u["cats"].items()):
        ts = [t for t in TURLAR if KAT[t] == ck]
        cards = "".join(f'<a href="{turl(t, l)}">{imgtag(t, l, T[t][l]["ozet"], eager=(i == 0 and j == 0), hub=True, fp=(i == 0 and j == 0))}<b>{esc(T[t][l]["baslik"])}</b><small>{esc(T[t][l]["ozet"])}</small></a>' for j, t in enumerate(ts))
        secs += f'<details class="dg" id="{ck}" open><summary>{esc(cn)} ({len(ts)})</summary><p>{esc(cd)}</p><div class="tg">{cards}</div></details>\n'
    ld = [bc(l, [(u["home"], PFX[l] + "/"), (u["hub"], U_hub[l])]),
          {"@context": "https://schema.org", "@type": "CollectionPage", "name": "Antalya Airport VIP " + u["hub"], "url": SITE + U_hub[l], "inLanguage": l},
          {"@context": "https://schema.org", "@type": "ItemList", "itemListElement": [{"@type": "ListItem", "position": i, "url": SITE + turl(t, l), "name": T[t][l]["baslik"]} for i, t in enumerate(TURLAR, 1)]}]
    main = (f'<main id="main">\n<div class="ph"><div class="wrap"><nav class="bc" aria-label="Breadcrumb"><a href="{PFX[l]}/">{u["home"]}</a><i>›</i><span aria-current="page">{u["hub"]}</span></nav>\n'
            f'<h1>{u["hub"]}</h1>\n<p class="lead">{esc(u["lead"])}</p></div></div>\n<section><div class="wrap">\n<p><small>{u["note"]}</small></p>\n{secs}</div></section>\n{BAND[l]}')
    h = head(l, u["t"], u["d"], U_hub, ld, timg("pamukkale", l), "tur").replace("</head>", CSS2 + "</head>", 1)
    open(f"cikti{TDIR[l]}/index.html", "w", encoding="utf-8").write(h + main + TAIL[l]); sm.insert(0, (U_hub[l], TARIH))

old = open("cikti/sitemap-eklenecek.txt", encoding="utf-8").read() if os.path.exists("cikti/sitemap-eklenecek.txt") else ""
old = "".join(x for x in old.splitlines(True) if "/turlar/" not in x and "/en/tours/" not in x and "/de/touren/" not in x and "/ru/tury/" not in x)
open("cikti/sitemap-eklenecek.txt", "w", encoding="utf-8").write(old + "".join(f"<url><loc>{SITE}{u}</loc><lastmod>{d}</lastmod></url>\n" for u, d in sm))
print("tur sayfası:", len(sm))
