# Yeni site dilleri (Lehçe 2026-12-28, Felemenkçe, Ukraynaca 2026-12-28)

- Yayındaki sayfalar: `pl/`, `nl/`, `uk/` (50'şer dosya). Yayın betiği: `yeni-dil-calistir.sh` → `yeni-dil/uygula.php`, adres tablosu `yeni-dil/tablo.json` (sıra = listedeki sıra), dil seçicinin biçimi `yeni-dil/secici.json`.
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
1. `paket_`, `ana_`, `bolge_` dosyaları + `yeni-dil/js/<dil>.js` + `ortak.py` `DILLER` + `tablo.json` kaydı. 2. BÜTÜN dillerin sayfaları yeniden üretilir (karşılıklı hreflang ve liste). 3. `aav-analiz.php` dil listesi; `app-gorunum/pg<dil>-*.txt` + `uygula.php`; `icerik/<dil>.json` içindeki `/en/` bağlantıları, ardından `AAV_ICERIK` ve `gorunum.js?v=`. 4. `yeni-dil-calistir.sh` klasör listesi. 5. Belge dili `voucher-dil/` (hu, ro, sv, lt, it, el eksik).
Denetim: `denet3.py` (hreflang, canonical, sitemap), `say.js` (tüm sayfalar + form gönderimi), `ust3.js` (üst bant 14 genişlik + liste).
