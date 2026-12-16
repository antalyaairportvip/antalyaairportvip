# -*- coding: utf-8 -*-
"""Bölge yazıları + rehber/veri yazıları: govde/*.html üretir ve yazilar.json'a ekler (yinelemesiz)."""
import json, os, html, csv, re
from bolge_metinleri import GRUPLAR, AD, M, deTR
from tur_metinleri import UI as TUI
D = os.path.dirname(os.path.abspath(__file__)); os.chdir(D)
LANGS = ["tr", "en", "de", "ru"]
SITE = "https://antalyaairportvip.com"
PFX = {"tr": "", "en": "/en", "de": "/de", "ru": "/ru"}
R = json.load(open("bolgeler.json", encoding="utf-8"))
SZ = json.load(open("img/boyutlar.json"))
esc = lambda s: html.escape(s, True)
TARIH = "2026-12-15"

def num(s, l):  # "33,8" -> dile göre
    s = s.strip()
    if l in ("tr", "de", "ru"): return s
    return s.replace(",", ".")
UNIT = {"tr": ("km", "dk"), "en": ("km", "min"), "de": ("km", "Min."), "ru": ("км", "мин")}

S = {
 "tr": dict(dist="Havalimanından Bölgelere Mesafe ve Süre", th=("Bölge", "Yol (km)", "Süre (dk)", "Transfer sayfası"), go="Fiyat ve rezervasyon",
   hot="Bölgelere Göre Oteller", hotp="Aşağıdaki listeler, ilgili bölgelerin transfer sayfalarındaki konaklama adlarından (otel, apart, pansiyon, villa) derlenmiştir ve bölgedeki tüm tesisleri kapsamaz.",
   hn="Otel adları yalnızca konum bilgisi için verilmiştir; ilgili işletmelerle resmi bir bağlantımız yoktur. Otelinizi listede göremiyorsanız rezervasyon formunda Nereye alanına otelinizin ya da adresinizin adını yazmanız yeterlidir.",
   hcf="{n} konaklama", why="Neden Özel Araçlı VIP Transfer?",
   wb=["Araç yalnızca size ayrılır; paylaşımlı değildir.", "Fiyat rezervasyon sırasında net olarak belirlenir.", "Uçuşunuz gecikirse bekleme ücretsizdir.", "Gece varışlarında ek ücret alınmaz.", "Ödeme transfer sırasında araçta sürücüye yapılır.", "1–6 kişi için Mercedes Vito, 7–11 kişi için Mercedes Sprinter, 12–20 kişi için midibüs."],
   faq="Sık Sorulan Sorular", q1="Antalya Havalimanı'ndan {r} bölgesine ne kadar sürer?", a1="Antalya Havalimanı ile {r} arasındaki yol yaklaşık {km} km, tahmini süre yaklaşık {dk} dakikadır. Süre; trafik, sezon ve hava koşullarına göre değişebilir.",
   q2="Transfer fiyatı nasıl belirlenir?", a2="Fiyat, araç türüne ve adresinizin tam konumuna göre rezervasyon formunda net olarak hesaplanır. Ayrıntılı fiyatlar için bölge sayfasına bakabilirsiniz.",
   cta="Rezervasyon için bölge sayfamıza gidin", wa="WhatsApp ile yazın", more="Tüm bölgeler"),
 "en": dict(dist="Distance and Travel Time from the Airport", th=("Area", "Road (km)", "Time (min)", "Transfer page"), go="Price and booking",
   hot="Hotels by Area", hotp="The lists below are compiled from the hotel names on the transfer pages of the respective areas and do not cover every hotel in the area.",
   hn="Hotel names are given for location information only; we have no official connection with the businesses concerned. If you cannot find your hotel in the list, simply write its name or your address in the destination field of the booking form.",
   hcf="places to stay: {n}", why="Why a Private VIP Transfer?",
   wb=["Your vehicle is reserved for you alone; it is not shared.", "The price is fixed when you book.", "If your flight is delayed, waiting is free.", "There is no surcharge for night arrivals.", "Payment is made to the driver in the vehicle during the transfer.", "Mercedes Vito for 1–6 passengers, Mercedes Sprinter for 7–11, midibus for 12–20."],
   faq="Frequently Asked Questions", q1="How long does it take from Antalya Airport to {r}?", a1="The road between Antalya Airport and {r} is about {km} km, with an estimated travel time of about {dk} minutes. The time can vary with traffic, season and weather.",
   q2="How is the transfer price determined?", a2="The price is calculated in the booking form according to the vehicle type and the exact location of your address. See the area page for detailed prices.",
   cta="Go to our area page to book", wa="Write on WhatsApp", more="All areas"),
 "de": dict(dist="Entfernung und Fahrzeit ab Flughafen", th=("Gebiet", "Strecke (km)", "Zeit (Min.)", "Transferseite"), go="Preis und Buchung",
   hot="Hotels nach Gebiet", hotp="Die folgenden Listen wurden aus den Hotelnamen auf den Transferseiten der jeweiligen Gebiete zusammengestellt und umfassen nicht alle Hotels vor Ort.",
   hn="Hotelnamen dienen nur der Ortsangabe; zu den genannten Betrieben besteht keine offizielle Verbindung. Wenn Sie Ihr Hotel nicht finden, tragen Sie im Buchungsformular im Feld „Nach“ einfach den Hotelnamen oder Ihre Adresse ein.",
   hcf="Unterkünfte: {n}", why="Warum ein privater VIP-Transfer?",
   wb=["Ihr Fahrzeug ist nur für Sie reserviert; es wird nicht geteilt.", "Der Preis wird bei der Buchung festgelegt.", "Bei Flugverspätung ist die Wartezeit kostenlos.", "Für nächtliche Ankünfte fällt kein Zuschlag an.", "Die Zahlung erfolgt während des Transfers im Fahrzeug an den Fahrer.", "Mercedes Vito für 1–6 Personen, Mercedes Sprinter für 7–11, Midibus für 12–20."],
   faq="Häufige Fragen", q1="Wie lange dauert die Fahrt vom Flughafen Antalya nach {r}?", a1="Die Strecke zwischen dem Flughafen Antalya und {r} beträgt etwa {km} km, die geschätzte Fahrzeit etwa {dk} Minuten. Die Zeit kann je nach Verkehr, Saison und Wetter variieren.",
   q2="Wie wird der Transferpreis bestimmt?", a2="Der Preis wird im Buchungsformular nach Fahrzeugtyp und genauem Standort Ihrer Adresse berechnet. Detaillierte Preise finden Sie auf der Gebietsseite.",
   cta="Zur Gebietsseite für die Buchung", wa="Per WhatsApp schreiben", more="Alle Gebiete"),
 "ru": dict(dist="Расстояние и время в пути от аэропорта", th=("Район", "Дорога (км)", "Время (мин)", "Страница трансфера"), go="Цена и бронирование",
   hot="Отели по районам", hotp="Списки ниже составлены по названиям отелей на страницах трансфера соответствующих районов и не охватывают все отели района.",
   hn="Названия отелей приведены только для указания местоположения; официальной связи с этими заведениями у нас нет. Если вы не нашли свой отель в списке, просто укажите его название или адрес в поле «Куда» формы бронирования.",
   hcf="варианты размещения: {n}", why="Почему частный VIP-трансфер?",
   wb=["Автомобиль закреплён только за вами, он не сборный.", "Цена фиксируется при бронировании.", "При задержке рейса ожидание бесплатное.", "За ночной прилёт доплата не взимается.", "Оплата производится водителю в автомобиле во время трансфера.", "Mercedes Vito для 1–6 человек, Mercedes Sprinter для 7–11, миниавтобус для 12–20."],
   faq="Частые вопросы", q1="Сколько ехать от аэропорта Анталии до района {r}?", a1="От аэропорта Анталии до района {r} около {km} км, ориентировочное время в пути – около {dk} минут. Время зависит от трафика, сезона и погоды.",
   q2="Как определяется цена трансфера?", a2="Цена рассчитывается в форме бронирования по типу автомобиля и точному местоположению вашего адреса. Подробные цены смотрите на странице района.",
   cta="Перейдите на страницу района для бронирования", wa="Написать в WhatsApp", more="Все районы"),
}
S["de"] = deTR(S["de"])
HTN = {"antalya": {"tr": "Antalya Şehir Merkezi", "en": "Antalya City", "de": "Antalya Stadt", "ru": "Анталии"},
       "belek": {"tr": "Belek ve Serik", "en": "Belek and Serik", "de": "Belek und Serik", "ru": "Белека и Серика"},
       "kemer": {"tr": "Kemer", "en": "Kemer", "de": "Kemer", "ru": "Кемера"},
       "side": {"tr": "Side ve Manavgat", "en": "Side and Manavgat", "de": "Side und Manavgat", "ru": "Сиде и Манавгата"},
       "alanya": {"tr": "Alanya", "en": "Alanya", "de": "Alanya", "ru": "Аланьи"},
       "likya": {"tr": "Likya Kıyısı", "en": "Lycian Coast", "de": "Lykische Küste", "ru": "Ликийского побережья"},
       "toroslar": {"tr": "Korkuteli, Elmalı ve Akseki", "en": "Korkuteli, Elmali and Akseki", "de": "Korkuteli, Elmalı und Akseki", "ru": "Коркутели, Эльмалы и Аксеки"}}
HP = {"tr": ("{n} Otelleri – Havalimanına Uzaklık ve Süre", "{n} Otelleri – Havalimanına Mesafe ve Süre 2026"),
      "en": ("{n} Hotels – Distance and Time from the Airport", "{n} Hotels – Airport Distance and Travel Time 2026"),
      "de": ("Hotels {n} – Entfernung und Fahrzeit ab Flughafen", "Hotels {n} – Entfernung zum Flughafen Antalya 2026"),
      "ru": ("Отели {n}: расстояние и время в пути от аэропорта", "Отели {n}: расстояние от аэропорта Анталии 2026")}
KT = {"tr": "Korkuteli, Elmalı, Akseki Otelleri – Havalimanına Mesafe", "en": "Korkuteli, Elmali, Akseki Hotels – Airport Distance",
      "de": "Hotels Korkuteli, Elmalı, Akseki – Flughafen-Entfernung", "ru": "Отели Коркутели, Эльмалы, Аксеки – от аэропорта"}
ILL = {"tr": "temsili görsel", "en": "illustration", "de": "Illustration", "ru": "иллюстрация"}
FIGCAP = {"tr": "Antalya Airport VIP – özel araçlı transfer", "en": "Antalya Airport VIP – private vehicle transfer",
          "de": "Antalya Airport VIP – privater Fahrzeugtransfer", "ru": "Antalya Airport VIP – частный трансфер"}
CITE = {"tr": ("Bu sayfadaki bilgileri kaynak göstererek kullanabilirsiniz. Önerilen bağlantı:", ),
        "en": ("You are welcome to use the information on this page with attribution. Suggested link:", ),
        "de": ("Sie dürfen die Informationen dieser Seite unter Quellenangabe verwenden. Vorgeschlagener Link:", ),
        "ru": ("Вы можете использовать информацию с этой страницы со ссылкой на источник. Рекомендуемая ссылка:", )}

def img(name, l, alt, big=False):
    key = f"blog/{name}-{l}" if f"blog/{name}-{l}" in SZ else f"blog/{name}"
    w, h = SZ[key]
    return (f'<figure><img src="/img/{key}.webp" srcset="/img/{key}-480.webp 480w, /img/{key}.webp {w}w" sizes="(min-width:700px) 340px, 90vw" '
            f'width="{w}" height="{h}" alt="{esc(alt)}" loading="lazy" decoding="async"></figure>'), "/img/" + key + ".webp"

def figs(names, l, alt):
    out = []; first = None
    for n, a in zip(names, alt):
        f, p = img(n, l, a); out.append(f); first = first or p
    return '<div class="fg">' + "".join(out) + '</div>', first

def cite_box(l, url):
    return (f'<div class="cite"><b>{CITE[l][0]}</b><code>&lt;a href="{SITE}{url}"&gt;Antalya Airport VIP&lt;/a&gt;</code></div>')

def write(path, txt):
    os.makedirs(os.path.dirname(path), exist_ok=True); open(path, "w", encoding="utf-8").write(txt)

def faq_ld(qas):
    return {"@context": "https://schema.org", "@type": "FAQPage", "mainEntity": [
        {"@type": "Question", "name": q, "acceptedAnswer": {"@type": "Answer", "text": a}} for q, a in qas]}

yz = json.load(open("yazilar.json", encoding="utf-8"))
yz["kategoriler"] = [k for k in yz["kategoriler"] if k["slug"] == "ulasim"]
yz["kategoriler"] += [
  {"slug": "bolgeler", "ad": {"tr": "Bölgeler ve Oteller", "en": "Areas and Hotels", "de": "Gebiete und Hotels", "ru": "Районы и отели"},
   "aciklama": {"tr": "Transfer bölgelerine göre havalimanı mesafesi, süre ve otel listeleri.", "en": "Airport distance, travel time and hotel lists by transfer area.",
                "de": "Flughafenentfernung, Fahrzeit und Hotellisten nach Transfergebiet.", "ru": "Расстояние от аэропорта, время в пути и списки отелей по районам трансфера."}},
  {"slug": "rehber", "ad": {"tr": "Rehberler ve Veri", "en": "Guides and Data", "de": "Ratgeber und Daten", "ru": "Руководства и данные"},
   "aciklama": {"tr": "Alıntılanabilir tablolar, veri dosyaları ve pratik transfer rehberleri.", "en": "Citable tables, data files and practical transfer guides.",
                "de": "Zitierfähige Tabellen, Datendateien und praktische Transfer-Ratgeber.", "ru": "Таблицы для цитирования, файлы данных и практические руководства по трансферу."}}]
yz["yazilar"] = [y for y in yz["yazilar"] if y["id"] == "otel-mesafe"]
os.makedirs("govde", exist_ok=True)

# ---- 1) Bölge grubu yazıları ----
for gid, g in GRUPLAR.items():
    ent = {"id": "bolge-" + gid, "kategori": "bolgeler", "tarih": TARIH, "diller": {}}
    for l in LANGS:
        m = M[gid][l]; s = S[l]; ref = R[g["ref"]]; rn = AD[l][g["ref"]]
        km, dk = num(ref["km"], l), ref["min"]
        u_km, u_dk = UNIT[l]
        gn = HTN[gid][l]
        m = dict(m); m["baslik"] = HP[l][0].format(n=gn); m["title"] = HP[l][1].format(n=gn)
        if gid == "toroslar": m["title"] = KT[l]
        about = "".join(f"<p>{esc(p.format(km=km, dk=dk))}</p>" for p in m["about"])
        alt2 = [f'{m["alt"]} ({ILL[l]})', f'{FIGCAP[l]} – {g["alt_ad"][l]} ({ILL[l]})']
        fg, og = figs(g["img"], l, alt2)
        rows = "".join(f'<tr><td><b>{esc(AD[l][k])}</b></td><td class="n">{num(R[k]["km"], l)}</td><td class="n">≈{R[k]["min"]}</td>'
                       f'<td><a href="{R[k]["urls"][l]}">{esc(s["go"])}</a></td></tr>' for k in g["keys"])
        table = (f'<div class="dtw"><table class="dt"><thead><tr><th>{s["th"][0]}</th><th class="n">{s["th"][1]}</th><th class="n">{s["th"][2]}</th><th>{s["th"][3]}</th></tr></thead>'
                 f'<tbody>{rows}</tbody></table></div>')
        hot = ""
        for k in g["keys"]:
            hs = list(dict.fromkeys(R[k]["hotels"]))
            if hs: hot += (f'<details class="dg" id="{k}"><summary>{esc(AD[l][k])} ({s["hcf"].format(n=len(hs))})</summary><ul class="chips">'
                           + "".join(f"<li>{esc(x)}</li>" for x in hs) + "</ul></details>\n")
        why = "<ul>" + "".join(f"<li>{esc(x)}</li>" for x in s["wb"]) + "</ul>"
        qas = [(s["q1"].format(r=rn), s["a1"].format(r=rn, km=km, dk=dk)), (s["q2"], s["a2"]), m["q3"]]
        faq = "".join(f'<details class="faq"><summary>{esc(q)}</summary><p>{esc(a)}</p></details>' for q, a in qas)
        body = (f'{about}\n{fg}\n<p><small>{TUI[l]["note"]}</small></p>\n<h2>{s["dist"]}</h2>\n{table}\n<h2>{s["hot"]}</h2>\n<p>{s["hotp"]}</p>\n{hot}<p class="note">{s["hn"]}</p>\n'
                f'<h2>{s["why"]}</h2>\n{why}\n<h2>{s["faq"]}</h2>\n{faq}\n'
                f'<p><a class="btn p" href="{ref["urls"][l]}">{s["cta"]}</a> &nbsp; <a class="btn g" href="https://wa.me/905433442072" rel="noopener">{s["wa"]}</a> &nbsp; '
                f'<a class="btn g" href="{ {"tr":"/populer-transferler.html","en":"/en/popular-transfers.html","de":"/de/beliebte-transfers.html","ru":"/ru/populyarnye-transfery.html"}[l] }">{s["more"]}</a></p>\n')
        fn = f"govde/bolge-{gid}.{l}.html"; write(fn, body)
        ent["diller"][l] = dict(slug=m["slug"], baslik=m["baslik"], ozet=m["ozet"], title=m["title"], aciklama=m["aciklama"], lead=m["lead"], govde=fn, og=og,
                                ld_extra=[faq_ld(qas)])
    yz["yazilar"].append(ent)

# ---- 2) Veri/rehber yazıları ----
# 2a) mesafe tablosu (tüm 48 bölge)
CSVP = "/veri/antalya-havalimani-bolge-mesafe.csv"
os.makedirs("veri", exist_ok=True)
with open("veri/antalya-havalimani-bolge-mesafe.csv", "w", encoding="utf-8-sig", newline="") as f:
    w = csv.writer(f); w.writerow(["Bolge", "Grup", "Havalimani_yol_km", "Tahmini_sure_dk", "Sayfa"])
    for gid, g in GRUPLAR.items():
        for k in g["keys"]: w.writerow([AD["tr"][k], GRUPLAR[gid]["alt_ad"]["tr"], R[k]["km"], R[k]["min"], SITE + R[k]["urls"]["tr"]])
T2 = {
 "tr": dict(slug="antalya-havalimani-bolge-mesafe-sure-tablosu", baslik="Antalya Havalimanı'ndan 48 Bölgeye Mesafe ve Süre Tablosu",
   title="Antalya Havalimanı Mesafe Tablosu – 48 Bölgeye Km ve Süre (CSV)", ozet="Havalimanından Lara, Belek, Kemer, Side, Alanya, Kaş dahil 48 bölgeye yol mesafesi ve tahmini süre. CSV indirilebilir.",
   aciklama="Antalya Havalimanı'ndan Lara, Belek, Kemer, Side, Alanya, Kaş dahil 48 bölgeye yol mesafesi ve süre tablosu. CSV indirilebilir.",
   lead="Antalya Havalimanı'ndan 48 transfer bölgesine yol mesafesi (km) ve tahmini süre (dk). Tablo kaynak gösterilerek kullanılabilir; CSV olarak indirilebilir.",
   intro="Aşağıdaki tablo, Antalya Havalimanı (AYT) ile 48 transfer bölgesinin merkezi arasındaki yol mesafesini ve tahmini süreyi gösterir. Değerler, Antalya Airport VIP'in bölge sayfalarında yayımlanan bilgilerdir; süre trafik, sezon ve hava koşullarına göre değişebilir.",
   csv="CSV indir (48 bölge)", grp="Grup", dn="Antalya Havalimanı – bölge mesafe ve süre tablosu"),
 "en": dict(slug="antalya-airport-distance-travel-time-table-48-areas", baslik="Antalya Airport Distance and Travel Time Table for 48 Areas",
   title="Antalya Airport Distance Table – 48 Areas, Km and Time", ozet="Road distance and estimated travel time from the airport to 48 areas including Lara, Belek, Kemer, Side, Alanya and Kas. CSV download.",
   aciklama="Road distance and travel time from Antalya Airport to 48 areas incl. Lara, Belek, Kemer, Side, Alanya and Kas. CSV download.",
   lead="Road distance (km) and estimated travel time (min) from Antalya Airport to 48 transfer areas. Free to use with attribution; available as a CSV download.",
   intro="The table below shows the road distance and estimated travel time between Antalya Airport (AYT) and the centre of 48 transfer areas. The values are the figures published on Antalya Airport VIP's area pages; travel time can vary with traffic, season and weather.",
   csv="Download CSV (48 areas)", grp="Group", dn="Antalya Airport – distance and travel time to areas"),
 "de": dict(slug="flughafen-antalya-entfernung-fahrzeit-tabelle-48-gebiete", baslik="Flughafen Antalya: Entfernungs- und Fahrzeittabelle für 48 Gebiete",
   title="Flughafen Antalya: Entfernung und Zeit zu 48 Gebieten (CSV)", ozet="Straßenentfernung und geschätzte Fahrzeit vom Flughafen zu 48 Gebieten, u. a. Lara, Belek, Kemer, Side, Alanya und Kaş. CSV-Download.",
   aciklama="Straßenentfernung und Fahrzeit vom Flughafen Antalya zu 48 Gebieten, u. a. Lara, Belek, Kemer, Side, Alanya und Kaş. CSV-Download.",
   lead="Straßenentfernung (km) und geschätzte Fahrzeit (Min.) vom Flughafen Antalya zu 48 Transfergebieten. Mit Quellenangabe frei nutzbar; als CSV herunterladbar.",
   intro="Die folgende Tabelle zeigt Straßenentfernung und geschätzte Fahrzeit zwischen dem Flughafen Antalya (AYT) und dem Zentrum von 48 Transfergebieten. Die Werte entsprechen den Angaben auf den Gebietsseiten von Antalya Airport VIP; die Fahrzeit kann je nach Verkehr, Saison und Wetter variieren.",
   csv="CSV herunterladen (48 Gebiete)", grp="Gruppe", dn="Flughafen Antalya – Entfernung und Fahrzeit zu Gebieten"),
 "ru": dict(slug="aeroport-antalii-tablica-rasstoyaniy-48-rayonov", baslik="Аэропорт Анталии: таблица расстояний и времени в пути до 48 районов",
   title="Аэропорт Анталии: расстояния до 48 районов (км, мин, CSV)", ozet="Расстояние по дорогам и время в пути от аэропорта до 48 районов, включая Лару, Белек, Кемер, Сиде, Аланью и Каш. Скачать CSV.",
   aciklama="Расстояние и время в пути от аэропорта Анталии до 48 районов, включая Лару, Белек, Кемер, Сиде и Аланью. Скачать CSV.",
   lead="Расстояние по дорогам (км) и ориентировочное время в пути (мин) от аэропорта Анталии до 48 районов трансфера. Можно использовать со ссылкой на источник; доступен CSV.",
   intro="В таблице ниже указаны расстояние по дорогам и ориентировочное время в пути между аэропортом Анталии (AYT) и центром 48 районов трансфера. Значения взяты со страниц районов Antalya Airport VIP; время в пути зависит от трафика, сезона и погоды.",
   csv="Скачать CSV (48 районов)", grp="Группа", dn="Аэропорт Анталии – расстояние и время в пути до районов"),
}
T2["de"] = deTR(T2["de"])
ent = {"id": "mesafe-tablosu", "kategori": "rehber", "tarih": TARIH, "diller": {}}
for l in LANGS:
    t = T2[l]; s = S[l]; url = f'{PFX[l]}/blog/{t["slug"]}.html'
    fg, og = figs(["havalimani-filo-2", "sahil-filo"], l, [f"{FIGCAP[l]} ({ILL[l]})", f"{FIGCAP[l]} – {t['baslik']} ({ILL[l]})"])
    secs = ""
    for gid, g in GRUPLAR.items():
        rows = "".join(f'<tr><td><a href="{R[k]["urls"][l]}">{esc(AD[l][k])}</a></td><td class="n">{num(R[k]["km"], l)}</td><td class="n">≈{R[k]["min"]}</td></tr>' for k in g["keys"])
        secs += (f'<details class="dg" open><summary>{esc(g["alt_ad"][l])}</summary><div class="dtw"><table class="dt"><thead><tr><th>{s["th"][0]}</th>'
                 f'<th class="n">{s["th"][1]}</th><th class="n">{s["th"][2]}</th></tr></thead><tbody>{rows}</tbody></table></div></details>\n')
    OT = {"tr": ("Otel bazında mesafe için:", "Antalya Otelleri Havalimanına Kaç Km?", "antalya-otelleri-havalimana-uzaklik"), "en": ("For distances by hotel:", "How Far Are Antalya Hotels from the Airport?", "antalya-hotels-distance-to-airport"),
          "de": ("Entfernungen je Hotel:", "Wie weit sind die Hotels in Antalya vom Flughafen entfernt?", "hotels-antalya-entfernung-zum-flughafen"), "ru": ("Расстояния по отелям:", "Как далеко отели Анталии от аэропорта?", "otely-antalii-rasstoyanie-do-aeroporta")}[l]
    body = (f'<p>{t["intro"]}</p>\n<p>{OT[0]} <a href="{PFX[l]}/blog/{OT[2]}.html">{OT[1]}</a></p>\n<p><a class="btn p" href="{CSVP}" download>{t["csv"]}</a></p>\n{secs}{fg}\n<p><small>{TUI[l]["note"]}</small></p>\n{cite_box(l, url)}\n')
    fn = f"govde/mesafe-tablosu.{l}.html"; write(fn, body)
    dn = {"@context": "https://schema.org", "@type": "Dataset", "name": t["dn"], "description": t["aciklama"], "url": SITE + url, "dateModified": TARIH,
          "inLanguage": l, "creator": {"@type": "Organization", "name": "Antalya Airport VIP", "url": SITE + "/"},
          "distribution": {"@type": "DataDownload", "encodingFormat": "text/csv", "contentUrl": SITE + CSVP}}
    ent["diller"][l] = dict(slug=t["slug"], baslik=t["baslik"], ozet=t["ozet"], title=t["title"], aciklama=t["aciklama"], lead=t["lead"], govde=fn, og=og, ld_extra=[dn])
yz["yazilar"].append(ent)

# 2b) kontrol listesi
T3 = {
 "tr": dict(slug="antalya-havalimani-transfer-oncesi-kontrol-listesi", baslik="Antalya Havalimanı Transfer Öncesi Kontrol Listesi",
   title="Antalya Havalimanı Transfer Kontrol Listesi – Rezervasyon Öncesi", ozet="Havalimanı transferi rezervasyonu yapmadan önce hazırlamanız gereken bilgiler ve sık yapılan hatalar.",
   aciklama="Antalya Havalimanı transferi rezervasyonu öncesi kontrol listesi: uçuş bilgisi, otel adresi, yolcu ve bagaj sayısı, araç seçimi ve ödeme hakkında kısa rehber.",
   lead="Havalimanı transferini sorunsuz geçirmek için rezervasyon öncesi hazırlayacağınız bilgiler. Kısa, kopyalanabilir kontrol listesi.",
   h=["Rezervasyondan önce hazırlayın", "Araç seçimi", "Varışta bilmeniz gerekenler"],
   a=["Uçuş numaranız ve iniş saatiniz (gecikmeler takip edilebilsin diye).", "Otelin tam adı ve mümkünse adresi; listede olmayan otel, villa ya da ev için adres yeterlidir.", "Yolcu sayısı ve valiz sayısı; araç seçimi bu iki bilgiye göre yapılır.", "WhatsApp'tan ulaşabileceğiniz bir telefon numarası.", "Özel bir ihtiyacınız varsa (örneğin golf çantası) rezervasyon sırasında belirtin."],
   b=["1–6 yolcu için Mercedes Vito, 7–11 yolcu için Mercedes Sprinter, 12–20 yolcu için midibüs.", "Valiz sayısı fazlaysa bir üst araç seçeneğini değerlendirin."],
   c=["Araç yalnızca size ayrılır; paylaşımlı değildir.", "Uçuşunuz gecikirse bekleme ücretsizdir; gece varışlarında ek ücret yoktur.", "Ödeme transfer sırasında araçta sürücüye yapılır.", "Fiyat rezervasyon sırasında, adresinizin konumuna göre net olarak hesaplanır."],
   go="Fiyat ve rezervasyon için bölge listesi"),
 "en": dict(slug="antalya-airport-transfer-checklist", baslik="Antalya Airport Transfer Checklist",
   title="Antalya Airport Transfer Checklist – Before You Book", ozet="The details to prepare before booking an airport transfer, and common mistakes to avoid.",
   aciklama="Checklist before booking an Antalya Airport transfer: flight details, hotel address, passenger and luggage count, vehicle choice and payment, in a short guide.",
   lead="The information to prepare before booking so your airport transfer runs smoothly. A short checklist you can copy.",
   h=["Prepare before you book", "Choosing the vehicle", "What to know on arrival"],
   a=["Your flight number and landing time (so delays can be followed).", "The full name of the hotel and, if possible, its address; for a hotel, villa or home not on the list, the address is enough.", "Number of passengers and number of suitcases; the vehicle is chosen from these two details.", "A phone number you can be reached on via WhatsApp.", "If you have a special need (for example golf bags), mention it when booking."],
   b=["Mercedes Vito for 1–6 passengers, Mercedes Sprinter for 7–11, midibus for 12–20.", "If you have a lot of luggage, consider the next vehicle size up."],
   c=["Your vehicle is reserved for you alone; it is not shared.", "If your flight is delayed, waiting is free; there is no surcharge for night arrivals.", "Payment is made to the driver in the vehicle during the transfer.", "The price is fixed when you book, calculated from the location of your address."],
   go="Area list for prices and booking"),
 "de": dict(slug="flughafen-antalya-transfer-checkliste", baslik="Flughafen Antalya: Checkliste vor dem Transfer",
   title="Flughafen Antalya Transfer-Checkliste vor der Buchung", ozet="Angaben, die Sie vor der Buchung eines Flughafentransfers bereithalten sollten, und häufige Fehler.",
   aciklama="Checkliste vor der Buchung eines Transfers ab Flughafen Antalya: Flug, Hoteladresse, Personen- und Gepäckzahl, Fahrzeugwahl, Zahlung.",
   lead="Die Angaben, die Sie vor der Buchung bereithalten sollten, damit Ihr Flughafentransfer reibungslos klappt. Eine kurze, kopierbare Checkliste.",
   h=["Vor der Buchung bereithalten", "Fahrzeugwahl", "Was bei der Ankunft wichtig ist"],
   a=["Ihre Flugnummer und Landezeit (damit Verspätungen verfolgt werden können).", "Der vollständige Hotelname und möglichst die Adresse; für Hotels, Villen oder Häuser, die nicht in der Liste stehen, genügt die Adresse.", "Anzahl der Personen und Koffer; das Fahrzeug wird anhand dieser beiden Angaben gewählt.", "Eine Telefonnummer, unter der Sie per WhatsApp erreichbar sind.", "Bei besonderen Anforderungen (z. B. Golfgepäck) bitte bei der Buchung angeben."],
   b=["Mercedes Vito für 1–6 Personen, Mercedes Sprinter für 7–11, Midibus für 12–20.", "Bei viel Gepäck lohnt der Blick auf die nächstgrößere Fahrzeugklasse."],
   c=["Ihr Fahrzeug ist nur für Sie reserviert; es wird nicht geteilt.", "Bei Flugverspätung ist die Wartezeit kostenlos; für nächtliche Ankünfte fällt kein Zuschlag an.", "Die Zahlung erfolgt während des Transfers im Fahrzeug an den Fahrer.", "Der Preis wird bei der Buchung nach dem Standort Ihrer Adresse festgelegt."],
   go="Gebietsliste für Preise und Buchung"),
 "ru": dict(slug="aeroport-antalii-transfer-chek-list", baslik="Аэропорт Анталии: чек-лист перед трансфером",
   title="Чек-лист трансфера из аэропорта Анталии перед бронированием", ozet="Что подготовить перед бронированием трансфера из аэропорта и каких ошибок избегать.",
   aciklama="Чек-лист перед бронированием трансфера из аэропорта Анталии: рейс, адрес отеля, пассажиры и багаж, выбор автомобиля, оплата.",
   lead="Что подготовить перед бронированием, чтобы трансфер из аэропорта прошёл без проблем. Краткий чек-лист, который можно скопировать.",
   h=["Подготовьте перед бронированием", "Выбор автомобиля", "Что важно знать по прилёту"],
   a=["Номер рейса и время посадки (чтобы можно было отслеживать задержки).", "Полное название отеля и, по возможности, адрес; для отеля, виллы или дома, которых нет в списке, достаточно адреса.", "Число пассажиров и чемоданов; автомобиль подбирается по этим двум данным.", "Номер телефона, по которому с вами можно связаться в WhatsApp.", "Если у вас особые потребности (например, гольф-сумки), укажите это при бронировании."],
   b=["Mercedes Vito для 1–6 пассажиров, Mercedes Sprinter для 7–11, миниавтобус для 12–20.", "Если багажа много, рассмотрите автомобиль класса выше."],
   c=["Автомобиль закреплён только за вами, он не сборный.", "При задержке рейса ожидание бесплатное; за ночной прилёт доплата не взимается.", "Оплата производится водителю в автомобиле во время трансфера.", "Цена фиксируется при бронировании по расположению вашего адреса."],
   go="Список районов с ценами и бронированием"),
}
T3["de"] = deTR(T3["de"])
ent = {"id": "kontrol-listesi", "kategori": "rehber", "tarih": TARIH, "diller": {}}
POP = {"tr": "/populer-transferler.html", "en": "/en/popular-transfers.html", "de": "/de/beliebte-transfers.html", "ru": "/ru/populyarnye-transfery.html"}
for l in LANGS:
    t = T3[l]; url = f'{PFX[l]}/blog/{t["slug"]}.html'
    fg, og = figs(["otel-filo", "golf-filo"], l, [f"{FIGCAP[l]} ({ILL[l]})", f"{FIGCAP[l]} – {t['baslik']} ({ILL[l]})"])
    ul = lambda xs: "<ul>" + "".join(f"<li>{esc(x)}</li>" for x in xs) + "</ul>"
    body = (f'<h2>{t["h"][0]}</h2>{ul(t["a"])}<h2>{t["h"][1]}</h2>{ul(t["b"])}<h2>{t["h"][2]}</h2>{ul(t["c"])}\n{fg}\n'
            f'<p><a class="btn p" href="{POP[l]}">{t["go"]}</a> &nbsp; <a class="btn g" href="https://wa.me/905433442072" rel="noopener">{S[l]["wa"]}</a></p>\n{cite_box(l, url)}\n')
    fn = f"govde/kontrol-listesi.{l}.html"; write(fn, body)
    ent["diller"][l] = dict(slug=t["slug"], baslik=t["baslik"], ozet=t["ozet"], title=t["title"], aciklama=t["aciklama"], lead=t["lead"], govde=fn, og=og)
yz["yazilar"].append(ent)

json.dump(yz, open("yazilar.json", "w", encoding="utf-8"), ensure_ascii=False, indent=1)
print("yazı sayısı:", len(yz["yazilar"]))
