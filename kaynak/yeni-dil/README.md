# Yeni site dilleri (Lehçe, Felemenkçe, Ukraynaca, Romence 2026-12-28)

- Yayındaki sayfalar: `pl/`, `nl/`, `uk/`, `ro/`, `cs/`, `fr/`, `lt/`, `sv/` (50'şer dosya). Yayın betiği: `yeni-dil-calistir.sh` → `yeni-dil/uygula.php`, adres tablosu `yeni-dil/tablo.json` (sıra = listedeki sıra), dil seçicinin biçimi `yeni-dil/secici.json`.
- Dil seçici: TR EN DE RU düğmeleri + 5. düğme (dünya simgesi; yeni dildeki sayfada o dilin kodu) → açılır liste. Bütün yeni diller listeye girer, üst bandın yeri değişmez. Yalnız karşılığı olan 200 sayfada ve yeni dil sayfalarında vardır.
- Dil dosyaları: `yeni-dil/js/<dil>.js` (form metinleri, `window.EKDIL` + `T.<dil>`; yer türleri `EKDIL.tur`), `yeni-dil/js/ortak.js` ortaktır. `assets/app.js` ve `data.js` değişmez.
- Sunucuya giden istek: `lang:"en"` + `bdil:"<dil>"` (belge o dilde, panel İngilizce kayıt).
- Fiyatlar sayfada TL yazılıdır, `data-fb` alanları canlı hesapla yenilenir; ilk para birimi euro.

## Üretici
Çalışma klasöründe `canli/` (canlı `home-en.html`, `app.js`, `data.js`, `tema.css`, `bolge/en_<İngilizce dosya adı>` 49 sayfa) ve `varlik/` (canlı resimler; `/` yerine `_`) bulunur. O klasörde:
`DIL=nl python3 <depo>/kaynak/yeni-dil/yap_bolge.py` → `cikti/site/nl/*.html` → depodaki `nl/`. Dil başına dosyalar:
- `paket_<dil>.py`: menü, başlık, SSS, tablo kalıpları ve adres biçimi. `ana_<dil>.txt`: ana sayfa metinleri (`sozluk_en.txt` ile satır satır aynı sıra). `bolge_<dil>.txt`: 48 bölge metni (biçim `oku.py` başında). Lehçede `sozluk.py`, `bolge1.py`, `bolge2.py`.
- `ortak.py`: `DILLER` listesi, seçici, hreflang. `kayit/yanit.json` = canlı fiyat yanıtlarının kaydı (fiyat tarifesi değişince yenilenir).
- Dil dosyası değişince sayfalar yeniden üretilir (`?v=` anahtarı md5'ten gelir; tutmazsa `uygula.php` o dilin sayfalarını koymaz).

## Kiril yazan dil (Ukraynaca; Yunanca da böyle olur)
- Pakette `YER_KIRIL=True`, `KM`, `DK`, `IL`, `TRANSFER_K`, `KOD` (düğmedeki kısaltma: UA). Yer adları ve çekimleri `bolge_uk.txt` ilk satırlarında (`@kod|ad|до …|у …`).
- Misafirin yazdığı yerel yer adları: `yeni-dil/js/uk.js` `EKDIL.yer` + `ulkeAd` (site; `ortak.js` ekler) ve aynısı `app-gorunum/ukyer-*.txt`, `ukulke-*.txt` (uygulama).

## Yeni dil eklerken
1. `paket_`, `ana_`, `bolge_` dosyaları + `yeni-dil/js/<dil>.js` + `ortak.py` `DILLER` + `tablo.json` kaydı. 2. BÜTÜN dillerin sayfaları yeniden üretilir (karşılıklı hreflang ve liste). 3. `aav-analiz.php` dil listesi; `app-gorunum/pg<dil>-*.txt` + `uygula.php`; `icerik/<dil>.json` içindeki `/en/` bağlantıları, ardından `AAV_ICERIK` ve `gorunum.js?v=`. 4. `yeni-dil-calistir.sh` klasör listesi. 5. Belge dili `voucher-dil/` (hu, sv, lt, it, el eksik). 6. Acenta uygulaması (aşağıda).
Denetim: `denet3.py` (hreflang, canonical, sitemap), `say.js` (tüm sayfalar + form gönderimi), `ust3.js` (üst bant 14 genişlik + liste).

## Uygulamada ve belgede hiç olmayan dil (Romence ile başladı; lt, sv, hu, it, el de böyle)
- Uygulama: `kaynak/app-gorunum/dil-ek.json` (dil kaydı + 148 arayüz metni), `ceviri.json` (125 metin), `form.json`. `python3 kaynak/app-gorunum/yeni_dil.py` dosyaları üretir; önce canlı nl ve cs içeriklerini birebir üretip üretemediğini denetler. Canlı `i18n.js` değişmez, metinler `gorunum.js` ile gelir. `app-gorunum/uygula.php` `$DIL` listesi ve `app.js` çapaları: `pg<dil>`, `royer` (havalimanı yazımları), `roulke`, `roucus`, `rokod` örnek alınır. Her yeni `-yeni.txt` öncekinin metnini bozmamalı. Çapalardan sonra `yeni_dil.py` yeniden çalıştırılır (`app.js?v=` anahtarı).
- Belge: yalnız `voucher-dil/aav-voucher-dil.php`'ye dil bloğu eklenir. `belge-dil-calistir.sh` yamasından sonra `rezervasyon.php` dili bu dosyadan okur, bir daha yama gerekmez (dil adları hu, sv, lt, it, el için de hazır).
- Romence yazım: ș/ț virgüllü (U+0219/U+021B), Türkçe adlarda ş kalır; 20 ve üstü sayılarda "de" (`dakika()`).

## Acenta uygulaması (/acenta-app/): her yeni dilde
Sahibin kuralı (2026-12-28): sitedeki her değişiklik acenta uygulamasında da yapılır; sürücü uygulamasında dil çalışması yapılmaz.
- `acenta-app/diller.js` dil bloğu (148 metin, `hvAd` dahil), `acenta-app/index.html` iki dil listesi; `acenta-app/app.js` `BOSLUK` (binlik ayracı boşluk olan diller).
- `aav-partner.php` `APA_DIL_EK`; `aav-partner-defter.php` `APD_DIL` (ekstre), `APD_VDIL` (voucher, `hava` dahil), gerekirse `apd_para` / `apd_iki`.
- `node kaynak/partner-dil/yer.js <yamalı app/app.js>` → `acenta-app/yer.js`; `node kaynak/partner-dil/denet.js`; `index.html` ve `sw.js` içinde `?v=` ile sw sürümü bir artar.
- Transfer kaydının `dil` alanı tr/en/de/ru kalır (ek dilde en); misafirin dili `partner.gdil`. Sözleşme metni 4 dildedir, ek dilde İngilizcesi gösterilir.

## Uygulamada zaten olan dil (Çekçe, Fransızca)
- `yeni_dil.py` `KONTROL` listesindeki dilin `icerik/<dil>.json` bağlantılarını `tablo.json`'dan yeniler. Çapa: `pg<dil>`, gerekirse `<dil>yer` ve `<dil>ulke` (`TAKMA0`/`ULKE` içinde önceki `-yeni.txt` metinlerini bölmeyen yere).
- Çekçede yer adları çekilir: `bolge_cs.txt` ilk satırları `@kod|ad|do …|v …`; sayı `dakika()` (1 minuta, 2–4 minuty, 5+ minut).
- İki kelimelik havalimanı adı olan dilde (lt: "oro uostas") `EKDIL.havaRe` yazılır; `ortak.js` tüm ifadeyi havalimanı sayar. Uygulamada karşılığı `app-gorunum/lthava-*.txt`.
- `TR_IY=True` (lt): alt bölüm ve kart bağlantılarında "Pervežimas į Beleką" gibi yönlü hal kullanılır. Dakika sözcüğünün çoğulu `paket_lt.py` `dakika(n, hal)`.
- `yeni-dil/js/ortak.js` ya da bir `<dil>.js` değişirse o dosyayı kullanan BÜTÜN dillerin sayfaları yeniden üretilip depoya kopyalanır; yoksa `uygula.php` "anahtari tutmuyor" deyip o dili koymaz.
