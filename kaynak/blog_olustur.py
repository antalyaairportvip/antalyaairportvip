#!/usr/bin/env python3
"""Blog sistemi (TR/EN/DE/RU): yazilar.json + govde/*.html -> cikti/ (+ sitemap satırları, blog-yukle.zip).
Mevcut hiçbir site dosyasını değiştirmez; yalnızca yeni dosya üretir. Kurallar: KURALLAR.md"""
import json, re, html, os, shutil, zipfile
D = os.path.dirname(os.path.abspath(__file__)); os.chdir(D)
cfg = json.load(open("yazilar.json", encoding="utf-8"))
SITE = cfg["site"]
LANGS = ["tr", "en", "de", "ru"]
PFX = {"tr": "", "en": "/en", "de": "/de", "ru": "/ru"}
UI = {
 "tr": dict(home="Anasayfa", blog="Blog", t="Blog – Antalya Havalimanı Ulaşım Rehberleri | Antalya Airport VIP",
            d="Antalya Havalimanı ulaşımı, otel ve bölge mesafeleri, nasıl gidilir rehberleri.",
            lead="Antalya Havalimanı ulaşımı, bölgeler arası mesafeler ve nasıl gidilir rehberleri. Kategoriyi açın, yazıyı seçin.", ncls='/iletisim.html'),
 "en": dict(home="Home", blog="Blog", t="Blog – Antalya Airport Transport Guides | Antalya Airport VIP",
            d="Guides to Antalya Airport transport, distances between hotels and regions, and how to get there.",
            lead="Guides on getting to and from Antalya Airport, distances between regions and how to get there. Open a category and pick an article."),
 "de": dict(home="Startseite", blog="Blog", t="Blog – Ratgeber Flughafen Antalya | Antalya Airport VIP",
            d="Ratgeber zu Transport ab Flughafen Antalya, Entfernungen zwischen Hotels und Regionen und zur Anfahrt.",
            lead="Ratgeber zur An- und Abreise am Flughafen Antalya, zu Entfernungen zwischen den Regionen und zur Anfahrt. Kategorie öffnen, Artikel auswählen."),
 "ru": dict(home="Главная", blog="Блог", t="Блог – транспорт из аэропорта Анталии | Antalya Airport VIP",
            d="Руководства по транспорту из аэропорта Анталии, расстояния между отелями и районами, как добраться.",
            lead="Руководства по поездке в аэропорт Анталии и обратно, расстояния между районами и как добраться. Откройте категорию и выберите статью."),
}
CSS = ('<style>.dt{width:100%;border-collapse:collapse;font-size:15px}.dt th,.dt td{padding:8px 10px;border-bottom:1px solid rgba(0,0,0,.1);text-align:left}'
       '.dt td.n,.dt th.n{text-align:right;white-space:nowrap}details.dg{display:block!important;margin:10px 0;border:1px solid rgba(0,0,0,.12);border-radius:12px;padding:6px 14px}'
       'details.dg>summary{display:block!important;width:100%;cursor:pointer;font-weight:700;padding:8px 0}.dtw{display:block;width:100%;overflow-x:auto}'
       '.bl a{display:block;color:inherit;padding:10px 0;border-top:1px solid rgba(0,0,0,.08);text-decoration:none}.bl a:first-child{border-top:0}.bl b{display:block}.bl small{display:block;opacity:.8}.fg{display:flex;flex-wrap:wrap;gap:12px;margin:14px 0}.fg figure{margin:0;flex:1 1 220px;max-width:340px}.fg img{width:100%;height:auto;border-radius:14px;display:block}.cite{border:1px dashed rgba(0,0,0,.25);border-radius:12px;padding:12px 14px;margin:16px 0}.cite code{display:block;white-space:pre-wrap;word-break:break-all;font-size:13px;margin-top:6px}</style>\n')
esc = lambda s: html.escape(s, True)
T = {l: open(f"sablon/pop-{l}.html", encoding="utf-8").read() for l in LANGS}
HEAD = {l: T[l][:T[l].index('<main id="main">')] for l in LANGS}
TAIL = {l: T[l][T[l].index('</main>'):] for l in LANGS}
# Sahibin onayı (2026-12-21): blog yazısında sayfa yenilenince ziyaretçi aynı yazıda kalır; yalnız dizin sayfaları yenilenince en üstten açılır.
# Aynı ekleme canlı sayfalara deploy'da başka betikle yapılır; ekleme zaten varsa tekrar yapılmaz (şablon dosyaları değişmez).
_ANA_ESKI = r'var a=location.pathname.replace(/[^\/]*$/,"");'
_ANA_YENI = _ANA_ESKI + r'if(location.pathname!==a&&!/\/index\.html$/.test(location.pathname))return;'
for l in LANGS:
    if _ANA_YENI not in HEAD[l]:
        assert HEAD[l].count(_ANA_ESKI) == 1, l
        HEAD[l] = HEAD[l].replace(_ANA_ESKI, _ANA_YENI)
BAND = {l: re.search(r'<div class="band">.*?</div>\n?', T[l][T[l].index('<main id="main">'):], re.S).group(0) for l in LANGS}

def urls_for(kind, y=None):
    return {l: PFX[l] + ("/blog/" if kind == "index" else f'/blog/{y["diller"][l]["slug"]}.html') for l in LANGS}

CA = ' aria-current="page"'
TP = {"tr": "/turlar/", "en": "/en/tours/", "de": "/de/touren/", "ru": "/ru/tury/"}
TL = {"tr": "Turlar", "en": "Tours", "de": "Touren", "ru": "Туры"}

def head(l, title, desc, urls, ld, og=None, cur="blog"):
    h = HEAD[l]
    h = re.sub(r'<title>.*?</title>', f'<title>{esc(title)}</title>', h, flags=re.S)
    h = re.sub(r'(<meta name="description" content=")[^"]*"', lambda m: m.group(1) + esc(desc) + '"', h)
    h = re.sub(r'<link rel="canonical"[^>]*>', f'<link rel="canonical" href="{SITE}{urls[l]}">', h)
    alts = "".join(f'<link rel="alternate" hreflang="{x}" href="{SITE}{urls[x]}">\n' for x in LANGS) + f'<link rel="alternate" hreflang="x-default" href="{SITE}{urls["tr"]}">\n'
    h = re.sub(r'<link rel="alternate" hreflang[^>]*>\n?', '', h)
    h = h.replace('<meta name="robots"', alts + '<meta name="robots"', 1)
    h = re.sub(r'(<meta property="og:title" content=")[^"]*"', lambda m: m.group(1) + esc(title) + '"', h)
    h = re.sub(r'(<meta property="og:description" content=")[^"]*"', lambda m: m.group(1) + esc(desc) + '"', h)
    h = re.sub(r'(<meta property="og:url" content=")[^"]*"', lambda m: m.group(1) + SITE + urls[l] + '"', h)
    h = re.sub(r'<script type="application/ld\+json">.*?</script>\n?', '', h, flags=re.S)
    # dil değiştirme bağlantıları bu yazının/sayfanın diğer dillerine gitsin
    for x in LANGS:
        h, n = re.subn(rf'(<a class="lg(?: on)?" data-l="{x}" href=")[^"]*"', lambda m, x=x: m.group(1) + urls[x] + '"', h)
        assert n == 1, (l, x)
    # menü (yeni düzen, 2026-12-22): Blog ve Turlar menüde zaten var; bulunulan bölüm işaretlenir
    if cur == "tur":
        o = f'<a href="{TP[l]}">{TL[l]}</a>'; assert h.count(o) == 1, l
        h = h.replace(o, f'<a href="{TP[l]}"{CA}>{TL[l]}</a>')
    else:
        o = re.findall(r'<button type="button" aria-expanded="false">[^<]*</button><div class="y-ddm s r">', h); assert len(o) == 1, l
        h = h.replace(o[0], o[0].replace('<button type="button"', '<button type="button" class="on"'))
    if og: h = re.sub(r'(<meta property="og:image" content=")[^"]*"', lambda m: m.group(1) + SITE + og + '"', h)
    ldh = ''.join(f'<script type="application/ld+json">{json.dumps(x, ensure_ascii=False, separators=(",", ":"))}</script>\n' for x in ld)
    return h.replace('</head>', ldh + CSS + '</head>', 1)

def bc(l, items):
    return {"@context": "https://schema.org", "@type": "BreadcrumbList",
            "itemListElement": [{"@type": "ListItem", "position": i, "name": n, "item": SITE + u} for i, (n, u) in enumerate(items, 1)]}

kat = {k["slug"]: k for k in cfg["kategoriler"]}
sm = []
for l in LANGS:
    os.makedirs(f"cikti{PFX[l]}/blog", exist_ok=True)

for y in cfg["yazilar"]:
    k = kat[y["kategori"]]; U = urls_for("yazi", y)
    for l in LANGS:
        d = y["diller"][l]; u = UI[l]; url = U[l]
        ld = [bc(l, [(u["home"], PFX[l] + "/"), (u["blog"], PFX[l] + "/blog/"), (k["ad"][l], f'{PFX[l]}/blog/#{k["slug"]}'), (d["baslik"], url)])]
        if y.get("csv"):
            ld.append({"@context": "https://schema.org", "@type": "Dataset", "name": d["dataset"], "description": d["aciklama"], "url": SITE + url,
                       "dateModified": y["tarih"], "inLanguage": l, "license": "https://opendatacommons.org/licenses/odbl/1-0/",
                       "creator": {"@type": "Organization", "name": "Antalya Airport VIP", "url": SITE + "/"},
                       "isBasedOn": "https://www.openstreetmap.org/copyright",
                       "distribution": {"@type": "DataDownload", "encodingFormat": "text/csv", "contentUrl": SITE + y["csv"]}})
        else:
            # seo-2026-12-23: datePublished (yazilar.json "tarih"; git gecmisi 2026-12-19'da sifirlandi), image (yazinin ust resmi = og), publisher.logo (sitenin logosu)
            art = {"@context": "https://schema.org", "@type": "Article", "headline": d["baslik"], "description": d["aciklama"], "datePublished": y["tarih"], "dateModified": y["tarih"],
                   "inLanguage": l, "mainEntityOfPage": SITE + url}
            if d.get("og"): art["image"] = SITE + d["og"]
            art["author"] = {"@type": "Organization", "name": "Antalya Airport VIP"}
            art["publisher"] = {"@type": "Organization", "name": "Antalya Airport VIP",
                                "logo": {"@type": "ImageObject", "url": SITE + "/yd/img/logo-altin.webp", "width": 480, "height": 305}}
            ld.append(art)
        ld.extend(d.get("ld_extra", []))
        body = open(d["govde"], encoding="utf-8").read()
        main = (f'<main id="main">\n<div class="ph"><div class="wrap"><nav class="bc" aria-label="Breadcrumb"><a href="{PFX[l]}/">{u["home"]}</a><i>›</i><a href="{PFX[l]}/blog/">{u["blog"]}</a><i>›</i>'
                f'<a href="{PFX[l]}/blog/#{k["slug"]}">{esc(k["ad"][l])}</a><i>›</i><span aria-current="page">{esc(d["baslik"])}</span></nav>\n'
                f'<h1>{esc(d["baslik"])}</h1>\n<p class="lead">{esc(d["lead"])}</p></div></div>\n<section><div class="wrap">\n{body}\n</div></section>\n{BAND[l]}')
        open(f'cikti{url}', "w", encoding="utf-8").write(head(l, d["title"], d["aciklama"], U, ld, d.get("og")) + main + TAIL[l])
        sm.append((url, y["tarih"]))
    if y.get("csv"):
        os.makedirs(os.path.dirname("cikti" + y["csv"]), exist_ok=True)
        shutil.copy(y["csv"].lstrip("/"), "cikti" + y["csv"])

U = urls_for("index"); last = max(y["tarih"] for y in cfg["yazilar"])
for l in LANGS:
    u = UI[l]; secs = ""
    for i, k in enumerate(cfg["kategoriler"]):
        ys = [y for y in cfg["yazilar"] if y["kategori"] == k["slug"]]
        if not ys: continue
        cards = "".join(f'<a href="{PFX[l]}/blog/{y["diller"][l]["slug"]}.html"><b>{esc(y["diller"][l]["baslik"])}</b><small>{esc(y["diller"][l]["ozet"])}</small></a>' for y in ys)
        secs += (f'<details class="dg" id="{k["slug"]}"{" open" if i == 0 else ""}><summary>{esc(k["ad"][l])} ({len(ys)})</summary>'
                 f'<p>{esc(k["aciklama"][l])}</p><div class="bl">{cards}</div></details>\n')
    if os.path.exists("oteller-rehber.json"):  # Rehber > Oteller (yeni duzen sayfalari) bolumu
        orh = json.load(open("oteller-rehber.json", encoding="utf-8")); ps = orh["sayfalar"][l]
        cards = "".join(f'<a href="{p["url"]}"><b>{esc(p["baslik"])}</b><small>{esc(p["ozet"])}</small></a>' for p in ps)
        secs += (f'<details class="dg" id="oteller"><summary>{esc(orh["ad"][l])} ({len(ps)})</summary>'
                 f'<p>{esc(orh["aciklama"][l])}</p><div class="bl">{cards}</div></details>\n')
    ld = [bc(l, [(u["home"], PFX[l] + "/"), (u["blog"], PFX[l] + "/blog/")]),
          {"@context": "https://schema.org", "@type": "CollectionPage", "name": "Antalya Airport VIP " + u["blog"], "url": SITE + U[l], "inLanguage": l}]
    main = (f'<main id="main">\n<div class="ph"><div class="wrap"><nav class="bc" aria-label="Breadcrumb"><a href="{PFX[l]}/">{u["home"]}</a><i>›</i><span aria-current="page">{u["blog"]}</span></nav>\n'
            f'<h1>{u["blog"]}</h1>\n<p class="lead">{esc(u["lead"])}</p></div></div>\n<section><div class="wrap">\n{secs}</div></section>\n{BAND[l]}')
    open(f'cikti{U[l]}index.html', "w", encoding="utf-8").write(head(l, u["t"], u["d"], U, ld) + main + TAIL[l])
    sm.insert(0, (U[l], last))

for f in os.listdir("veri"):
    os.makedirs("cikti/veri", exist_ok=True); shutil.copy("veri/" + f, "cikti/veri/" + f)
if os.path.isdir("img"):
    shutil.rmtree("cikti/img", ignore_errors=True); shutil.copytree("img", "cikti/img", ignore=shutil.ignore_patterns("*.json"))
open("cikti/sitemap-eklenecek.txt", "w").write("".join(f'<url><loc>{SITE}{u}</loc><lastmod>{d}</lastmod></url>\n' for u, d in sm))
with zipfile.ZipFile("blog-yukle.zip", "w", zipfile.ZIP_DEFLATED) as z:
    for r, _, fs in os.walk("cikti"):
        for f in fs:
            p = os.path.join(r, f); z.write(p, os.path.relpath(p, "cikti"))
print("tamam:"); [print(" ", os.path.join(r, f)) for r, _, fs in os.walk("cikti") for f in sorted(fs)]
