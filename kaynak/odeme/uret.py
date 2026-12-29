#!/usr/bin/env python3
"""Mesafeli satis sozlesmesi sayfasi (sahibin istegi 2026-12-29). Yalniz Turkce.
Kullanim: python3 -I kaynak/odeme/uret.py   -> mesafeli-satis-sozlesmesi.html (depo koku), odeme/veri.json
Kabuk: kabuk.html (canli iptal-ve-iade-politikasi.html kopyasi, 2026-12-29). Sirket bilgisi yalniz firma.json'dan.
Odeme sayfasi YOK: online odeme sahibin karariyla beklemede (KURALLAR 18)."""
import re, json, os, html
B = os.path.dirname(os.path.abspath(__file__)); KOK = os.path.dirname(os.path.dirname(B))
oku = lambda p: open(p, encoding='utf-8').read()
F = json.loads(oku(f'{B}/firma.json')); K = oku(f'{B}/kabuk.html'); e = html.escape
SITE = 'https://antalyaairportvip.com'; IPT = '/iptal-ve-iade-politikasi.html'; IPTB = 'İptal ve İade Politikası'

# Alt bilgi: iptal baglantisinin ardina sozlesme baglantisi (odeme/uygula.php canlidaki sayfalara ayni eki koyar)
CAPA = f'<a href="{IPT}">{IPTB}</a>'
EK = '<a href="/mesafeli-satis-sozlesmesi.html">Mesafeli Satış Sözleşmesi</a>'

def tek(s, a, b):
    assert s.count(a) == 1, (s.count(a), a[:80]); return s.replace(a, b)

def sayfa(yol, baslik, h1, kirinti, acik, lead, govde, robots, ek_stil='', ek_js=''):
    s = K; url = f'{SITE}/{yol}'
    s = re.sub(r'<title>.*?</title>', f'<title>{e(baslik)}</title>', s, count=1)
    s = re.sub(r'(<meta name="description" content=")[^"]*', lambda m: m[1] + e(acik), s, count=1)
    s = re.sub(r'(<meta property="og:title" content=")[^"]*', lambda m: m[1] + e(baslik), s, count=1)
    s = re.sub(r'(<meta property="og:description" content=")[^"]*', lambda m: m[1] + e(acik), s, count=1)
    s = re.sub(r'(<meta property="og:url" content=")[^"]*', lambda m: m[1] + url, s, count=1)
    s = re.sub(r'(<link rel="canonical" href=")[^"]*', lambda m: m[1] + url, s, count=1)
    s = re.sub(r'<link rel="alternate" hreflang="[^>]*>\n?', '', s)            # yalniz Turkce: karsiligi olmayan dile hreflang yazilmaz
    s = re.sub(r'<meta property="og:locale:alternate"[^>]*>\n?', '', s)
    s = re.sub(r'(<meta name="robots" content=")[^"]*', lambda m: m[1] + robots, s, count=1)
    ld = [{"@context": "https://schema.org", "@type": "BreadcrumbList", "itemListElement": [
            {"@type": "ListItem", "position": 1, "name": "Anasayfa", "item": SITE + "/"},
            {"@type": "ListItem", "position": 2, "name": kirinti, "item": url}]},
          {"@context": "https://schema.org", "@type": "WebPage", "name": h1, "url": url, "inLanguage": "tr",
           "isPartOf": {"@type": "WebSite", "name": "Antalya Airport VIP", "url": SITE + "/"}}]
    s, n = re.subn(r'(<script type="application/ld\+json">.*?</script>\n?)+', lambda m: ''.join(
        '<script type="application/ld+json">%s</script>\n' % json.dumps(x, ensure_ascii=False, separators=(',', ':')) for x in ld), s, count=1, flags=re.S)
    assert n == 1
    if ek_stil: s = tek(s, '</head>', f'<style>{ek_stil}</style>\n</head>')
    # dil dugmeleri: bu sayfanin baska dili yok, o dilin ana sayfasi acilir
    s = tek(s, f'<a class="lg on" data-l="tr" href="{IPT}"', f'<a class="lg on" data-l="tr" href="/{yol}"')
    for d in ('en', 'de', 'ru'):
        s, n = re.subn(rf'(<a class="lg" data-l="{d}" href=")[^"]*', rf'\g<1>/{d}/', s); assert n == 1
    s = s.replace(CAPA, CAPA + EK); assert s.count(EK) == 2
    ana = f'''<main id="main">
<div class="ph"><div class="wrap"><nav class="bc" aria-label="Sayfa yolu"><a href="/">Anasayfa</a><i>›</i><span aria-current="page">{e(kirinti)}</span></nav>
<h1>{e(h1)}</h1>
<p class="lead">{lead}</p></div></div>
{govde}
</main>'''
    i, j = s.index('<main id="main">'), s.index('</main>') + 7
    s = s[:i] + ana + s[j:]
    if ek_js: s = tek(s, '</body>', f'<script>{ek_js}</script>\n</body>')
    assert 'iptal-ve-iade-politikasi.html"/>' not in s
    open(f'{KOK}/{yol}', 'w', encoding='utf-8').write(s)

FIRMA_DL = (f'<dt>Unvan</dt><dd>{e(F["unvan"])}</dd><dt>MERSİS No</dt><dd>{F["mersis"]}</dd><dt>Merkez adresi</dt><dd>{e(F["adres"])}</dd>')
TELMAIL = ('<dt>Telefon / WhatsApp</dt><dd><a href="tel:+905433442072">+90 543 344 20 72</a></dd>'
           '<dt>E-posta</dt><dd><a href="mailto:info@antalyaairportvip.com">info@antalyaairportvip.com</a></dd>')
KURAL = ('<ul><li>Transfer saatinden <b>en az 24 saat önce</b> yapılan iptallerde ödenen ücretin tamamı iade edilir.</li>'
         '<li>Transfer saatine <b>24 saatten az</b> kala yapılan iptallerde ücretin %50’si iade edilir.</li>'
         '<li>Transfer saatine <b>4 saatten az</b> kala yapılan iptallerde ya da yolcunun gelmemesi durumunda iade yapılmaz.</li></ul>')

# ---------------------------------------------------------------- sozlesme
soz = f'''<section><div class="wrap"><div class="agrid">
<article class="art">
<h2>1. Taraflar</h2>
<h3>1.1. Satıcı (hizmeti veren)</h3>
<dl class="fdl">{FIRMA_DL}{TELMAIL}<dt>Web sitesi</dt><dd>antalyaairportvip.com (Antalya Airport VIP)</dd></dl>
<h3>1.2. Alıcı (rezervasyonu yapan)</h3>
<p>Rezervasyon formunda adı, soyadı, telefonu ve e-posta adresi yazılı olan kişidir. Formda verilen bilgiler bu sözleşmenin parçasıdır.</p>
<h2>2. Konu</h2>
<p>Bu metin, Alıcının antalyaairportvip.com üzerinden rezervasyon yaptığı özel transfer hizmetine ilişkin ön bilgilendirmeyi ve tarafların hak ve yükümlülüklerini içerir. Online ödemede Alıcı, ödeme yapmadan önce bu metni okuyup onaylar.</p>
<h2>3. Hizmetin özellikleri</h2>
<ul><li>Hizmet, seçilen alış noktasından varış noktasına, seçilen tarih ve saatte, gruba özel araçla ve sürücüyle yapılan yolcu transferidir.</li>
<li>Araç tipi yolcu sayısına göre belirlenir: 1–6 kişi için Mercedes Vito, 7–11 kişi için Mercedes Sprinter. Daha kalabalık gruplarla ayrıca anlaşılır.</li>
<li>Havalimanında isim tabelasıyla karşılama ücrete dahildir.</li>
<li>Güzergâh, tarih, saat, yolcu sayısı, seçilen ek hizmetler ve toplam ücret rezervasyon formunda ve Alıcının e-postasına gönderilen rezervasyon belgesinde yazar.</li></ul>
<h2>4. Ücret ve ödeme</h2>
<ul><li>Ücret kişi başı değil, araç başınadır ve rezervasyon gönderilmeden önce formda toplam tutar olarak gösterilir. Bölgelere göre fiyatlar <a href="/#fiyatlar">Fiyatlar</a> bölümündedir.</li>
<li>Bebek koltuğu ya da içecek gibi ek hizmetler seçilirse tutarları formdaki toplam ücrete eklenir.</li>
<li>Ödeme, transfer sırasında araçta sürücüye yapılır. Rezervasyonda online ödeme seçeneği sunuluyorsa Alıcı dilerse kartla da ödeyebilir.</li>
<li>Online ödeme seçeneği sunulduğunda ödeme Türk lirası, euro ya da ABD doları ile yapılır. Dövizli tutar, rezervasyon sırasında gösterilen kurla hesaplanır. Kartı veren bankanın uygulayabileceği kur farkı ve masraflar Alıcı ile bankası arasındadır.</li>
<li>Kart bilgileri Satıcı tarafından saklanmaz.</li></ul>
<h2>5. Hizmetin yerine getirilmesi</h2>
<ul><li>Hizmet, rezervasyonda yazan tarih, saat ve yerde verilir.</li>
<li>Havalimanından alışlarda uçuş, verilen uçuş numarasından takip edilir; uçuş gecikmesinde bekleme ücretsizdir.</li>
<li>Alıcı; uçuş, adres, saat, yolcu sayısı ve telefon bilgilerini doğru vermekle yükümlüdür. Yanlış ya da eksik bilgi yüzünden verilemeyen hizmetten Satıcı sorumlu tutulamaz.</li>
<li>Hizmet, Satıcıdan kaynaklanan bir nedenle verilemezse ödenen ücretin tamamı iade edilir.</li></ul>
<h2>6. İptal, değişiklik ve iade</h2>
{KURAL}
<p>Rezervasyon değişiklikleri, transferden en az 12 saat önce bildirilirse ücretsizdir; araç ve sürücü uygunluğuna bağlıdır.</p>
<p>İptal ve değişiklik bildirimi WhatsApp’tan ya da e-postayla yapılır. Kartla yapılan ödemelerin iadesi aynı karta yapılır. Onaylanan iadeler 3 ila 7 iş günü içinde gerçekleştirilir; tutarın karta yansıma süresi kartı veren bankaya göre değişebilir. Ayrıntılar <a href="{IPT}">{IPTB}</a> sayfasındadır.</p>
<h2>7. Cayma hakkı</h2>
<p>Yolcu taşıma hizmetleri, bilgilendirmeye ilişkin bazı hükümler dışında Mesafeli Sözleşmeler Yönetmeliği’nin kapsamı dışındadır (madde 2). Bu nedenle 14 günlük cayma hakkı bu hizmette uygulanmaz; Alıcı, rezervasyonunu 6. maddedeki koşullarla iptal edebilir.</p>
<h2>8. Mücbir sebepler</h2>
<p>Doğal afet, olağanüstü hava koşulları, yolun resmî makamlarca kapatılması gibi tarafların kontrolü dışındaki olaylar yüzünden hizmet verilemezse taraflar sorumlu tutulmaz. Bu durumda transfer ileri bir tarihe alınır ya da ödenen ücret iade edilir.</p>
<h2>9. Kişisel veriler</h2>
<p>Alıcının kişisel verileri, <a href="/gizlilik-ve-cerez-politikasi.html">Gizlilik ve Çerez Politikası</a> sayfasında açıklandığı şekilde işlenir.</p>
<h2>10. Şikâyet ve uyuşmazlıklar</h2>
<p>Şikâyetler 1. maddedeki telefon ve e-posta adresine iletilebilir. Uyuşmazlıklarda, Ticaret Bakanlığınca her yıl belirlenen parasal sınırlar içinde Alıcının yerleşim yerindeki ya da işlemin yapıldığı yerdeki tüketici hakem heyetleri, bu sınırların üzerinde tüketici mahkemeleri yetkilidir.</p>
<h2>11. Yürürlük</h2>
<p>Ücretin araçta ödendiği rezervasyonlarda sözleşme, rezervasyonun Satıcı tarafından onaylanmasıyla kurulur.</p>
<p>Online ödemede Alıcı, ödemeden önce onay kutusunu işaretleyerek bu metni okuduğunu ve kabul ettiğini bildirir; sözleşme bu onayla kurulur.</p>
<p>Son güncelleme: 30 Aralık 2026</p>
</article>
<aside class="side"><div class="box"><h2>İlgili sayfalar</h2><a class="lk" href="{IPT}">{IPTB}</a><a class="lk" href="/gizlilik-ve-cerez-politikasi.html">Gizlilik ve Çerez Politikası</a><a class="lk" href="/iletisim.html">İletişim</a></div></aside>
</div></div></section>'''
FDL = '.fdl{margin:0 0 16px}.fdl dt{font-size:14px;opacity:.85}.fdl dd{margin:0 0 10px;font-weight:600;overflow-wrap:anywhere}'
sayfa('mesafeli-satis-sozlesmesi.html', 'Mesafeli Satış Sözleşmesi | Antalya Airport VIP', 'Ön Bilgilendirme ve Mesafeli Satış Sözleşmesi',
      'Mesafeli Satış Sözleşmesi', 'Antalya Havalimanı VIP transfer rezervasyonları için ön bilgilendirme ve mesafeli satış sözleşmesi: ücret, ödeme, iptal ve iade koşulları.',
      'Antalya Havalimanı VIP transfer rezervasyonlarında geçerli ön bilgilendirme ve sözleşme koşulları.', soz, 'index,follow,max-image-preview:large',
      FDL + '.art ul{margin:0 0 16px;padding-left:20px;line-height:1.7}.art li{margin:0 0 6px;max-width:70ch}')

KEP = f'<dt>KEP adresi</dt><dd>{e(F["kep"])}</dd>' if F.get('kep') else ''   # yalniz Iletisim (zorunlu); sozlesmeye yazilmaz
# ---------------------------------------------------------------- canlidaki sayfalara ek (odeme/uygula.php okur)
VERI = {'capa': CAPA, 'ek': EK,
        'iletisim_eski': '<dt>Firma</dt><dd>Antalya Airport VIP</dd>\n<dt>TÜRSAB No</dt><dd>13848</dd>\n<dt>Web</dt><dd>antalyaairportvip.com</dd></dl>',
        'iletisim_ek': f'\n<h3 class="yasal" style="margin:18px 0 8px">Şirket Bilgileri</h3>\n<dl>{FIRMA_DL}{KEP}</dl>',
        'harita_capa': '<li><a href="/iptal-ve-iade-politikasi.html">İptal ve İade Politikası</a></li>',
        'harita_ek': '<li><a href="/mesafeli-satis-sozlesmesi.html">Mesafeli Satış Sözleşmesi</a></li>',
        'sitemap': f'<url><loc>{SITE}/mesafeli-satis-sozlesmesi.html</loc><lastmod>2026-12-30</lastmod><priority>0.5</priority></url>'}
open(f'{KOK}/odeme/veri.json', 'w', encoding='utf-8').write(json.dumps(VERI, ensure_ascii=False, indent=1) + '\n')
print('tamam')
