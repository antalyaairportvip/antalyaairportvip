# Yeni site dilleri (ilk dil: Lehçe, 2026-12-28)

- Yayındaki sayfalar: `pl/` (50 dosya). Yayın betiği: `yeni-dil-calistir.sh` → `yeni-dil/uygula.php`, adres tablosu `yeni-dil/tablo.json`.
- Dil dosyaları: `yeni-dil/js/pl.js` (form metinleri, `window.EKDIL` + `T.pl`), `yeni-dil/js/ortak.js` (tüm yeni diller için ortak). Yer türleri `EKDIL.tur` içinde; yeni dilde `kaynak/yer-turu/tur.py` tablosuna sütun eklenir. `assets/app.js` ve `data.js` değişmez.
- Sunucuya giden istek: `lang:"en"` + `bdil:"pl"` (belge Lehçe, panel İngilizce kayıt).
- Fiyatlar sayfada TL yazılıdır, `data-fb` alanları canlı hesapla yenilenir; ilk para birimi euro.

## Sayfaları yeniden üretmek
Boş bir çalışma klasöründe `pl/` içine bu klasörün dosyaları + `yeni-dil/js/pl.js` → `dil-pl.js`, `ortak.js` → `dil-ortak.js`; yanına `canli/` (canlı `home-en.html`, `app.js`, `data.js`, `tema.css`, `bolge/en_*.html`, `bolge/en_popular.html`), `pl/varlik/` (canlı resimler) ve `pl/cikti/site/pl/`.
`python3 yap_bolge.py` → `cikti/site/pl/*.html` → depodaki `pl/`. Metinler `bolge1.py`, `bolge2.py`, `sozluk.py`. `kayit/yanit.json` = canlı fiyat yanıtlarının kaydı (fiyat tarifesi değişince yenilenir).
`dil-*.js` değişince sayfalardaki `/assets/dil/*.js?v=` anahtarı (md5'in ilk 8 hanesi) de değişmeli; tutmazsa `uygula.php` hiçbir sayfayı koymaz.

## Yeni dil eklerken
1. Sayfalar + `js/<dil>.js` + `tablo.json` kaydı (sıra = düğme sırası). 2. Önceki yeni dillerin sayfalarına da karşılıklı hreflang ve düğme. 3. `aav-analiz.php` dil listesi, `app-gorunum/pgdil-yeni.txt` ve uygulama içerikleri (`kaynak/app-gorunum/uret.py`). 4. Dil düğmesi sayısı telefonda 5'i geçince açılır liste gerekir (320 px'te 5 düğme tam sığıyor).
