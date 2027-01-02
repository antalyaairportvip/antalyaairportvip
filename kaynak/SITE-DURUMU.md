# "WEB SİTEMİZ" — KESİNLEŞMİŞ HAL (2026-12-18; güncelleme 2026-12-19: GA4; 2026-12-20: çerez şeridi)

Sahip (Davut Şahin) 2026-12-18'de dedi ki: *"Web sitemiz şu an mükemmel ... bir sonraki değişikliğe kadar web sitemiz bu şekilde kalacak. Sana web sitemiz dediğimde şimdiki halini bil, tanı ve hatırla."* Ayrıca: *"Bu kurallar ve işlemler mobil uygulamamız için de geçerli."*

**Kural:** Sahip "web sitemiz" ya da "uygulamamız" dediğinde kastedilen, bu dosyada anlatılan **antalyaairportvip.com + mobil uygulama `/app/`** halidir (deploy: GitHub `main` 5598cd6, 2026-12-18; onaylı değişiklikler: GA4 ölçümü, `main` 72d49a4, canlıya çıkış 2026-12-19 02:05, KURALLAR 14; **son onaylı değişiklik: çerez penceresi ince şerit, `main` 621d95b, canlıya çıkış 2026-12-20 00:15, KURALLAR 15**). Sahip açıkça yeni bir değişiklik isteyip onaylayana kadar hiçbir şey değiştirilmez, "iyileştirilmez", yeniden tasarlanmaz. Her yeni değişiklik sitede ve uygulamada birlikte yapılır (KURALLAR madde 10), önce kopyada denenir, onayla gönderilir, canlıya yalnız sahibin Deploy düğmesiyle çıkar. Yeni değişiklik canlıya çıkınca bu dosya ve `canli-durum-*.tsv` parmak izi yenilenir.

## 1. Sitede görünenler
- **Diller:** TR (kök), `/en/`, `/de/`, `/ru/` — 4 dilde 73'er sayfa = **292 sayfa** (sitemap). Telefon diline göre otomatik yönlendirme YOK (2026-12-21'de sahibin onayıyla kaldırıldı); ziyaretçi açtığı sayfada kalır, dili düğmeyle değiştirir. Yeni diller ve dil şeridi: bölüm 28.
- **Üst bant:** "TÜRSAB No: 13848", net fiyat, 1–6 kişilik araç, ödeme araçta sürücüye, Instagram/Facebook. **Logo altı küçük yazı: yalnız "TÜRSAB No: 13848"** ("Adinden Turizm" görünür yerlerde YOK; JSON-LD, Gizlilik ve Hakkımızda metinlerinde resmi firma adı olarak duruyor).
- **Menü:** kaydırınca kapanır. Blog ve Turlar menüde.
- **Alt bilgi (footer):**
  - Antalya Airport VIP / TÜRSAB No: 13848 / Muratpaşa, Antalya, sosyal ikonlar (2026-12-28: TripAdvisor da, bkz. §23).
  - **TÜRSAB Dijital Doğrulama logosu** — genişlik 130 px; TR sayfalarda Türkçe (`/img/tursab-dds-tr*`), EN/DE/RU'da İngilizce (`/img/tursab-dds-en*`); bağlantı `https://www.tursab.org.tr/tr/ddsv`, `target="_blank" rel="noopener nofollow" referrerpolicy="origin"` (TÜRSAB talimatı: `noreferrer` YASAK). Eski `tursab-dogrulama*` resmi kullanılmaz.
  - Sayfalar, Transfer Bölgeleri, Popüler Aramalar/Güzergâhlar.
  - **İletişim:** WhatsApp +90 543 344 20 72, altında **info@antalyaairportvip.com** (mailto), altında **Antalya Havalimanı (AYT) Google Haritalar** gömmesi (`class="fmap"`, lazy).
  - OpenStreetMap atfı, en altta **telif satırı** (`class="osm hak"`): "© 2026 Antalya Airport VIP · Davut Şahin. Bu web sitesinin tasarımı ve tüm hakları Davut Şahin'e aittir; izinsiz kopyalanamaz ve kullanılamaz." (EN/DE/RU çevirileri).
- **Çerez izni:** Gelişmiş Consent Mode v2 (KURALLAR 12). Pencere **ince şerit** (KURALLAR 15): telefonda ~88 px, "Kabul et" üstte / "Reddet" altta, eşit boy; tablet ve bilgisayarda yan yana, "Reddet" solda. Alttaki WhatsApp/Telegram/Ara/Uygulama çubuğu (bilgisayarda sağdaki düğmeler) şeridin üstüne kayar, karar verilince yerine iner. Kısa cümle 4 dilde. **Logo/favicon:** mor zemin, altın minibüs (KURALLAR 11).
- **404:** bilerek noindex + 404.

## 2. Mobil uygulamada (`/app/`, PWA) görünenler
- Kendi mor/altın logosu (istisna, KURALLAR 11). Menü `app/app.js` PG, etiketler `app/i18n2.js`, 10+ dil.
- **Alt kısım:** solda TÜRSAB doğrulama logosu (dil TR ise Türkçe, diğer dillerde İngilizce; 76 px yükseklik), sağda araba logosu (88 px), ikisi **ortalı, eşit boşluklu** (`.logos{justify-content:space-evenly}`). Altında "Antalya Airport VIP / TÜRSAB No: 13848" (`i18n.js` `ft`), **info@antalyaairportvip.com**, **Antalya Havalimanı haritası**, dile göre **telif satırı (Davut Şahin)**.
- Güvenlik başlığı (CSP): yalnız `frame-src https://maps.google.com https://www.google.com` eklendi; başka gevşetme yok. `<meta name="referrer" content="no-referrer">` durur, TÜRSAB bağlantısı `referrerpolicy="origin"` ile doğrular.
- Service worker önbelleği **`aav-shell-v16`**.

## 3. Rezervasyon, döviz ve paneller (PHP, yalnız sunucuda)
- `rezervasyon.php`: form → e-posta + PDF voucher + kayıt. Misafir EUR/USD/GBP seçerse e-posta/PDF/WhatsApp onayında **yalnız seçilen para birimi** (TL yok). Kur TCMB (`av_kurlar`), 5'in katına yukarı.
- `yonetim.php` (panel), `muhasebe.php` (AAV_MUH), `sofor.php` (sürücü linki), `surucu.php` (sürücü paneli), `harita.php` (`?islem=ara|fiyat|kur|uzak|ayar|liste|guncelle`), `aav-harita.php`, `aav-ortak.php` (AV_HASH, IBAN — public depoya ASLA), `aav-excel.php`, `aav-uetds.php`, `aav-yedek.php` (cron), `mail-ayar.php` (SMTP şifresi — ASLA isteme/yayımlama).
- WhatsApp onayı: Tarih ve Alınış saati ayrı, kalın satır.
- Sürücü akışı: Misafir alındı → Ödeme alındı / Ödeme yok seçilmeden "Misafir bırakıldı" basılamaz → bırakıldıktan sonra ödeme düğmeleri kilitli → muhasebede "Hesap görüldü" ile link kapanır (410).
- Veri: `/home/antaly62/aav-veri` (public_html dışı).

## 4. Teknik anahtarlar (bu halin imzası)
| Şey | Değer |
|---|---|
| `assets/app.js?v=` | `20261220a` (çerez şeridi, KURALLAR 15; önceki 20261219a GA4) |
| `assets/style.css?v=` | `20261216a` |
| `assets/data.js?v=` | `20261219a` (GA4, KURALLAR 14) |
| Uygulama SW | `aav-shell-v25` (2026-12-24 partner deploy: v23→v24 menü, →v25 "İş ortağımız olun" kartı) |
| Parmak izi | `kaynak/canli-durum-2026-12-20.tsv` (çerez şeridi sonrası; her sayfa/dosya: HTTP kodu, md5, bayt, adres). Önceki: `canli-durum-2026-12-19.tsv` (GA4 sonrası), `canli-durum-2026-12-18.tsv` (GA4 öncesi) — geçmiş kaydı |
| Karşılaştırma | `bash kaynak/canli-karsilastir.sh` → canlı, parmak iziyle aynı mı? |

## 5. Yedekler
1. **Tek dosya TAM yedek (sunucuda):** `~/yedek-TAM-site-2026-12-18.tar.gz` — public_html'in tamamı (292 sayfa, blog, turlar, uygulama, stil/js, resimler, TÜM PHP panelleri) + `aav-veri` (ayarlar, tarifeler, kayıtlar) + bu dosya. `site-tam-yedek-calistir.sh` deploy'da bir kez üretir (bu yedek GA4 öncesi haldir; GA4 yamasının kendi yedeği `~/yedek-ga4-TARIH`); günlükte `site-tam-yedek: tamam`. İçinde şifre/IBAN/müşteri bilgisi var: sahip bilgisayarına/Drive'ına indirir, kimseyle paylaşmaz, GitHub'a konmaz.
1b. **YENİ tek dosya TAM yedek (2026-12-29, sahibin isteği):** `~/yedek-TAM-site-2026-12-29.tar.gz` — 18 Aralık'tan sonraki her şey dahil: 14 dil, oteller, `/app/`, `/acenta-app/`, `/surucu-app/`, partner sistemi, muhasebe düzeltmeleri, Analiz, Google rozeti (bütün PHP panelleri) + `aav-veri` (kayıtlar, partnerler) + `aav-analiz` (sayaç kayıtları) + bu dosya. `site-tam-yedek-20261229-calistir.sh` deploy'un EN SON adımında bir kez üretir; günlükte `site-tam-yedek-2: tamam`. 18 Aralık yedeğine dokunmaz. Aynı gizlilik kuralı: yalnız sahipte durur, kimseyle paylaşılmaz, GitHub'a konmaz.
1c. **EN YENİ tek dosya TAM yedek (2027-01-02, sahibin isteği; oluştuğu günlükten doğrulanacak):** `~/yedek-TAM-site-2027-01-02.tar.gz` — 29 Aralık'tan sonrası da dahil: EFT / dış acentalar, İş Takası, köprü, Dönüş ekle, Araç hazır, Onay e-postası; ayrıca `aav-partner-gizli` (öncekilerde yoktu). `site-tam-yedek-20270102-calistir.sh` deploy'un EN SON adımında bir kez üretir; günlükte `site-tam-yedek-3: tamam`. Eski tam yedeklere dokunmaz. Aynı gizlilik kuralı.
2. Her değişikliğin kendi yedeği: `~/yedek-<ad>-<TARİH>/` (değişmeden önceki dosyalar).
3. Panel verisi: `aav-yedek.php` cron yedeği.
4. Bu depo (GitHub `antalyaairportvip/antalyaairportvip`): deploy betikleri, blog/tur üreticisi, kurallar, beceriler.

## 6. Geri dönüş (bir şey bozulursa)
- Tek dosya, tek sayfa: ilgili `~/yedek-<ad>-<TARİH>/<göreli yol>` dosyasını `public_html/` altına geri kopyala.
- Tamamı: cPanel Dosya Yöneticisi'nde EN YENİ tam yedek (`yedek-TAM-site-2027-01-02.tar.gz`; o yoksa `yedek-TAM-site-2026-12-29.tar.gz`) → Extract (ana klasöre) → `public_html` ve `aav-veri` bu hale döner. Bunu yalnız sahip, Claude'un adım adım tarifiyle yapar; önce o anki hal de yedeklenir.
- **ESKİ ZIP'LER (`public_html-TAM.zip`, `sadece-php.zip`, `antalyaairportvip-site-TAM-2026-12-18.zip`) bu halden ESKİDİR, asla yüklenmez.** Doğru tam yedekler yalnızca yukarıdaki `yedek-TAM-site-2027-01-02.tar.gz` (en yeni), `yedek-TAM-site-2026-12-29.tar.gz` ve `yedek-TAM-site-2026-12-18.tar.gz`'dir.

## 7. Partner sistemi (canlı 2026-12-24, `main` 14657930; + tek bildirim)
- **Herkese açık:** alt bilgide "Acenta Partner" / "Sürücü Partner" bağlantıları (tüm sayfalar + `/app/` menüsü), 8 başvuru sayfası (4 dil; üretici `kaynak/partner_olustur.py`), ana sayfalarda alt bilginin üstünde "İş Ortağımız Olun" bölümü (`partner/uygula.php` + `partner/ana.json`). **Herkese açık metinlerde ticari koşul (indirim, cari, ödeme, komisyon) YAZILMAZ** — sahip: misafirler de görüyor.
- **Paneller/uygulamalar:** `partner-yonetim.php` (yonetim.php ile aynı giriş; başvurular, Acenta/Sürücü Muhasebe, Havuz, Sözleşme, Bildirim ayarları), `/acenta-app/`, `/surucu-app/`. API: `acenta-api.php`, `surucu-api.php`. Kütüphaneler `aav-partner*.php`.
- **yonetim.php yaması** `panel-partner-calistir.sh` (tek seferlik): partner kayıtları ana muhasebeye girmez; listede "Acenta: X" rozetleri. Normal kayıtlarda çıktı bayt bayt aynı.
- **Veri:** `aav-veri/partner/` (kayıtlar, yedeğe girer); belgeler/ayarlar `aav-partner-gizli/` (0700, aylık e-posta yedeğine GİRMEZ; sahip ZIP indirir).
- **Kurallar:** tek indirim oranı (panelden); ödeme cari ya da araçta; cari bakiyesiz de kullanılır ve eksiye düşebilir (sahip 2026-12-29, §35); 12 saatten geç iptal ve no-show iade edilmez; araçta ödemede pay yalnız tamam + ödeme alındı; sürücü misafir telefonunu görmez; havuzda ilk alan alır; süresi dolan belge havuzu kilitler; sürücüye haftalık ödeme; sözleşme sahip yayınlayınca zorunlu (taslakta "TASLAK" varken yayınlanamaz); fatura zorunlu değil.
- **Bildirim:** WhatsApp (CallMeBot, sahibin numarası) + e-posta; sürücülere Web Push. 3 saat kala alınmamış iş uyarısı **kapalı** (`APZ_ACIK_UYARI=false`): o uyarıyı VIP uygulaması (`aav-isler.php`, "Sürücü atanmadı") verir — sahip tek bildirim istedi. Zamanlayıcı: `partner-zamanli.php` (cron 10 dk; ayrıca sözde cron).
- **Sunucu:** CloudLinux "PHP Sürüm Seçici" → Options: upload_max_filesize 16M, post_max_size 64M, max_file_uploads 20 (2026-12-24 ayarlandı).

## 8. Formda Fethiye tarafı otelleri (2026-12-25)
- `assets/komsu-otel.js` (`window.TR_KO`): Fethiye, Ölüdeniz, Göcek, Faralya/Kabak konaklama yerleri. Üretici `kaynak/komsu_otel.py`; her deploy'da `komsu-otel-calistir.sh` koyar. Liste değişince app.js'e dokunmak gerekmez (adres haftada bir yenilenir).
- Fiyat otelden değil, sabit fiyat listesindeki (`uzak-fiyatlar.json`) bölge satırından gelir. Faralya/Kabak listede yok → "Fiyat sorunuz".
- `assets/app.js?v=` anahtarı `panel-saat/md5.txt`'teki yeni md5'in ilk 10 hanesi. app.js değişirse `komsu-otel/` ve `panel-saat/` kopyaları + iki md5.txt birlikte güncellenir.
- Kaş otelleri Antalya içidir: `antalya-harita` deposu `betik/oteller.json`.

## 9. Analiz (2026-12-26)
- Yeni PHP: `sayac.php` (kayıt), `aav-sayac.php` (ortak), `aav-analiz.php` (ekran). `yonetim.php`'ye 4 küçük ek: `panel-analiz/yonetim.kural.php`, `panel-analiz-calistir.sh` (bir kez, işaret `~/.panel-analiz-yonetim-eklendi`).
- Şehir tablosu `~/aav-analiz/sehir.bin` (66 MB; depoda `analiz/sehir.bin.gz`, üretici `kaynak/sehir_olustur.py`, kaynak DB-IP City Lite, CC BY 4.0 → ekrandaki DB-IP bağlantısı kaldırılmaz). Yenilemek için: tabloyu üret, `.gz` + `analiz/sehir.md5` güncelle, deploy.
- `~/aav-analiz/` bilerek `aav-veri` DIŞINDA: aylık e-posta yedeğine girmez.
- Durdurmak için `public_html/sayac.php` silinir; site etkilenmez.

## 10. Muhasebe düzeltmeleri (2026-12-26)
- `panel-muh/yonetim.kural.php` + `panel-muh/surucu.kural.php`, `panel-muh-calistir.sh` (bir kez; işaret `~/.panel-muh-AD-eklendi`, yedek `~/yedek-panel-muh-TARIH/`). Kayıtlara dokunmaz.
- **Alınan tutar:** araçta ödemeli işte sürücü "Ödeme yok" dediyse ya da ödeme durumu "No show" ise 0 sayılır (`mh_alinan`). Gidiş-dönüşte 1. yönde alınmadıysa 2. yönün sürücüsünde toplam görünür (`av_tahsilGoster`, voucher ile aynı). "Bildirilmedi" = alındı sayılır. Önceden ödenen / ilk transferde alınan işler eskisi gibi.
- **Ödeme etiketi:** her satırda; araçta ödemeli işte muhasebeden düzeltilir (`surucu_odeme`, `odeme_durum`; `surucu_odeme_kaynak` = 'muhasebe').
- Tikli genel masraflar "Hesap görüldü" ile birlikte kapanır. "Hesap görüldü" düğmesi yalnız tik konunca görünür. Okunamayan tutar kaydı silmez. Tik/yazı varken sayfa kendini yenilemez.
- Excel ve "Sürücü bazında" genel masrafları içerir; Excel'de AÇIK / GÖRÜLEN / TOPLAM satırları ekranla aynıdır.
- `surucu.php`: misafir bırakıldıktan sonra ödeme durumu kilitli (sofor.php ile aynı). "Hesaplar" ekranı ve sürücü panelindeki toplam (`av_toplamlar`, aav-ortak.php) değiştirilmedi.

## 11. Lehçe site (2026-12-28)
- `/pl/` ana sayfa, 48 bölge sayfası (`/pl/transfer-lotnisko-antalya-*.html`), `/pl/popularne-transfery.html`. Blog, tur, otel ve Hakkımızda Lehçede yok; menüde görünmez. Gizlilik ve iptal sayfaları İngilizce açılır.
- Her deploy'da `yeni-dil-calistir.sh` (idempotent): `assets/dil/*.js`, `pl/`, 200 TR/EN/DE/RU sayfasında yalnız hreflang + "PL" düğmesi, `sitemap.xml` (408 → 458 adres). Ayrıntı ve üretim: `kaynak/yeni-dil/README.md`.
- Uygulama Lehçede bölge bağlantılarını `/pl/` sayfalarına açar (`app-gorunum/pgdil-*.txt`, `icerik/pl.json`).
- `partner/uygula.php` yeni dil klasörlerini atlar (iş ortağı sayfalarının o dillerde karşılığı yok; o sayfalara bağlantı eklenmez).

## 12. Arama listesinde yer türü (2026-12-28)
- Formun arama listesindeki "Otel", "Otogar", "Tarihi yer" gibi türler misafirin dilinde. Tablo: `kaynak/yer-turu/tur.py` (EN, DE, RU, PL). EN/DE/RU `assets/app.js` içindeki `TUR`, yeni diller `yeni-dil/js/<kod>.js` içindeki `EKDIL.tur`. TR aynen; tabloda olmayan tür yazılmaz.
- Yalnız görünen yazı değişir: harita servisi, sonuç sırası ve rezervasyonla giden bilgi aynı. Uygulamanın (/app/) listesi tür yazmaz.
- `komsu-otel/uygula.php`: app/app.js'e app-gorunum da dokunduğu için site dosyası artık ondan bağımsız yenilenir.

## 13. "Ücretsiz iptal" kalktı (2026-12-28)
- Sahip online ödemeye hazırlanıyor; "ücretsiz iptal" yazısı site ve uygulamadan kaldırıldı. Geçerli kural `/iptal-ve-iade-politikasi.html`: 24 saat ve öncesi tam iade, 24 saatten az %50, 4 saatten az ya da gelmeme iade yok; değişiklik 12 saat önceye kadar ücretsiz. Yeni metinlerde "ücretsiz iptal" YAZILMAZ.
- Metinler `kaynak/iptal-yazi/uret.py` → `iptal-yazi/tablo.json`; her deploy'da `iptal-yazi-calistir.sh` (idempotent, `bolge-guclendir`'den önce). Uygulama metinleri `app-gorunum/dosya/` içinde.
- Karar: online kart isteğe bağlı olacak, "araçta ödeme" kalır. Online ödeme açılana kadar "ön ödeme yok" yazıları doğru, dokunulmaz.
- Acenta sözleşmesindeki 12 saat kuralı (`aav-partner-hesap.php`, `acenta-api.php`) ayrıdır, değişmedi.
- Açık iş: rezervasyon belgesi (PDF, e-posta) hâlâ "iptal ücretsizdir" diyor: `rezervasyon.php` (TR, EN, DE, RU; yalnız sunucuda) ve `voucher-dil/aav-voucher-dil.php` (pl, nl, uk, ar, fr, cs). İkisi birlikte değişecek.

## 14. Felemenkçe site ve dil listesi (2026-12-28)
- `/nl/`: ana sayfa, 48 bölge, bölge listesi; form Felemenkçe, ilk para birimi euro, belge Felemenkçe. Ayrıntı `kaynak/yeni-dil/README.md`.
- Dil düğmeleri: TR EN DE RU + 5. düğme (açılır liste: Polski, Nederlands). Eski tek "PL" düğmesi listeye taşındı. Sıradaki diller: uk, ro; cs, fr, lt, sv; hu, it, el.
- Uygulama: Felemenkçede bölge bağlantıları ve menüdeki bölge listesi `/nl/`; "nettoprijs" yerine "eindprijs".

## 15. Ukraynaca site (2026-12-28)
- `/uk/`: ana sayfa, 48 bölge (`/uk/transfer-aeroport-antaliya-*.html`), `/uk/populyarni-transfery.html`; form Ukraynaca, ilk para birimi euro, belge Ukraynaca. Düğmede kod "UA", listede "Українська".
- Ukraynaca yazılan yer adları (Сіде, Аланія, Чам’юва, Туреччина) sitede ve uygulamada aranınca bulunur: `EKDIL.yer`, `app-gorunum/ukyer-*.txt`.
- Uygulamada Felemenkçe kalan iki "nettoprijs" düzeltildi. Sıradaki dil: ro.

## 16. Romence site (2026-12-28)
- `/ro/`: ana sayfa, 48 bölge (`/ro/transfer-aeroport-antalya-*.html`), `/ro/transferuri-populare.html`; form Romence, ilk para birimi euro.
- Rezervasyon belgesi (PDF + e-posta) Romence: `voucher-dil/aav-voucher-dil.php` + bir kerelik `belge-dil-calistir.sh` (`rezervasyon.php` 2 metin, yedek `~/yedek-belge-dil-TARIH`). Belgede "iptal ücretsiz" satırı yok; iade kuralı online ödeme eklenince yalnız kartla ödeyene yazılacak.
- Uygulamaya Romence eklendi (11. dil). Panel ve muhasebe değişmedi.

## 17. Çekçe site (2026-12-28)
- `/cs/`: ana sayfa, 48 bölge (`/cs/transfer-letiste-antalya-*.html`), `/cs/oblibene-transfery.html`; form Çekçe, ilk para birimi euro. Belge Çekçesi zaten vardı (`voucher-dil`).
- Uygulamada Çekçe zaten vardı; bölge bağlantıları ve menüdeki bölge listesi `/cs/` oldu. "letiště", "Turecko" ve çekimli yer adları (Alanye, Kemeru, Laře) sitede ve uygulamada aranınca bulunur: `EKDIL.yer`, `app-gorunum/csyer-*.txt`, `csulke-*.txt`.

## 18. Fransızca site ve acenta uygulamasında diller (2026-12-28)
- `/fr/`: ana sayfa, 48 bölge (`/fr/transfert-aeroport-antalya-*.html`), `/fr/transferts-populaires.html`; form Fransızca, ilk para birimi euro. Belge ve uygulama Fransızcası zaten vardı; uygulamadaki bölge bağlantıları `/fr/` oldu. "aéroport d’Antalya", "Turquie" aramaları sitede ve uygulamada çalışır (`EKDIL.yer`, `app-gorunum/fryer-*.txt`).
- Acenta Partner uygulaması artık 10 dilde: TR, EN, DE, RU + PL, NL, UK, RO, CS, FR (ekran, hesap ekstresi, voucher). Havalimanı ve bölge adları yabancı yazımlarıyla aranır, havalimanı adı kartlarda ve voucher'da seçilen dilde görünür.
- Kural: sitedeki her değişiklik `/acenta-app/` içinde de yapılır; `/surucu-app/` için dil çalışması yapılmaz (sürücüler Türkçe bilir).
- Acenta sözleşmesi TR/EN/DE/RU; öteki dillerde İngilizce metin gösterilir. Başvuru sayfaları da bu 4 dildedir.
- Sıradaki diller: lt, sv; sonra hu, it, el.

## 19. Litvanca site (2026-12-28)
- `/lt/`: ana sayfa, 48 bölge (`/lt/pervezimas-antalijos-oro-uostas-*.html`), `/lt/populiarus-pervezimai.html`; form Litvanca, ilk para birimi euro. sitemap 708 → 758 adres.
- Litvanca rezervasyon belgesi (`voucher-dil/aav-voucher-dil.php`), misafir uygulaması (12. dil) ve Acenta Partner uygulaması (11. dil: ekran, ekstre, voucher) aynı pakette eklendi. `rezervasyon.php`'ye yeni yama gerekmez (`belge-dil`, dil adını önceden içeriyor). Belgede "iptal ücretsiz" satırı yok.
- "Oro uostas" (havalimanı) iki kelimedir; tek kelimelik eşleme yetmediği için sitede `EKDIL.havaRe` (`yeni-dil/js/ortak.js`), uygulamada `app-gorunum/lthava-*.txt` bunu tanır. Çekimli yer adları (Beleko, į Sidę, Alanijos) ve "Turkija" da bulunur.

## 20. İsveççe site (2026-12-28)
- `/sv/`: ana sayfa, 48 bölge (`/sv/transfer-antalya-flygplats-*.html`), `/sv/populara-transfers.html`; form İsveççe, ilk para birimi euro. sitemap 758 → 808 adres.
- İsveççe rezervasyon belgesi, misafir uygulaması (13. dil) ve Acenta Partner uygulaması (12. dil: ekran, ekstre, voucher) aynı pakette. Belgede "iptal ücretsiz" satırı yok.
- Misafire "du" denir. "Egen bil" (kendi arabanla diye anlaşılır) KULLANILMAZ; "privat bil (med chaufför)" yazılır.
- "Flygplatsen i Antalya" gibi çok kelimeli yazımlar: sitede `EKDIL.havaRe` (`sv.js`), uygulamada `app-gorunum/svhava-*.txt`.

## 21. Macarca site (2026-12-28)
- `/hu/`: ana sayfa, 48 bölge (`/hu/transzfer-antalya-repuloter-*.html`), `/hu/nepszeru-transzferek.html`; form Macarca, ilk para birimi euro. sitemap 808 → 858 adres.
- Macarca rezervasyon belgesi, misafir uygulaması (14. dil) ve Acenta Partner uygulaması (13. dil: ekran, ekstre, voucher) aynı pakette. Belgede "iptal ücretsiz" satırı yok.
- Misafire "Ön" denir. Yer adları ek alır (Alanyába, Sidében): `bolge_hu.txt` ilk satırları `@kod|ad|…-ba/-be|…-ban/-ben`, menülerde `TR_IY`. Tutarlara ek getirilmez. Dakika "perc".
- Arama ekli yazımları (Alanyába, Beleki, antalyai repülőtérről, Törökország) tanır: `yeni-dil/js/hu.js` ve `app-gorunum/hu*.txt`.
- Yunanca (el) sahibin kararıyla YAPILMAYACAK (2026-12-28).

## 22. İtalyanca site (2026-12-28)
- `/it/`: ana sayfa, 48 bölge (`/it/transfer-aeroporto-antalya-*.html`), `/it/transfer-popolari.html`; form İtalyanca, ilk para birimi euro. sitemap 858 → 908 adres.
- İtalyanca rezervasyon belgesi, misafir uygulaması (15. dil) ve Acenta Partner uygulaması (14. dil: ekran, ekstre, voucher) aynı pakette. Belgede "iptal ücretsiz" satırı yok.
- Misafire "tu", acentaya "voi" denir. A ile başlayan yer adından önce "ad" yazılır (ad Alanya): `paket_it.py` `A_`.
- Arama "dall’aeroporto di Antalya", "Turchia Belek", "centro di Antalya" yazımlarını tanır: `yeni-dil/js/it.js` ve `app-gorunum/it*.txt`. "… centro" için `EKDIL.merkezRe` (`ortak.js`); "Kemer centro" bölge tablosundan bulunur (Kaş'taki Kemer köyü değil).
- Planlanan 10 yeni dil tamamlandı (pl, nl, uk, ro, cs, fr, lt, sv, hu, it).

## 23. Alt bilgide TripAdvisor (2026-12-28)
- Sahibin profili: `https://www.tripadvisor.com.tr/Attraction_Review-g297962-d34870934-Reviews-Antalyaairportvip-Antalya_Turkish_Mediterranean_Coast.html`. Türkçe sayfalarda bu adres, diğer dillerde aynı yolun `www.tripadvisor.com` hali.
- Tüm sayfaların alt bilgisinde Instagram, Facebook ve TripAdvisor simgeleri TÜRSAB ve D2 logolarının altında tek sırada (`<div style="display:flex…">`). Simge `yd/img/tripadvisor.svg`. Üst bant ve İletişim sayfasının gövdesi değişmedi.
- Depodaki sayfalar ve `kaynak/sablon/` güncel; yalnız canlıda duran sayfaları `tripadvisor-calistir.sh` yamalar (her deploy'da, idempotent). `tema/ana/` md5 ile denetlendiği için DEĞİŞTİRİLMEZ.
- Uygulama: `app-gorunum/dosya/` (üretici `kaynak/app-gorunum/tripadvisor.py`, ardından `yeni_dil.py`), `app/sw.js` v41. Acenta ve sürücü uygulamalarında sosyal medya simgesi yoktur, değişmedi.

## 24. Otomatik sayfa fiyatları, telefon diline göre para birimi, Tur mesajında yorum ricası (2026-12-28)
- **Sayfa fiyatları:** 14 dildeki sayfalarda yazılı fiyatlar (kart, tablo, SSS, meta açıklama, JSON-LD) artık elle değiştirilmez. `fiyat-sayfa/aav-fiyat-sayfa.php` + `aav-fiyat-veri.php` (üretici `kaynak/fiyat-sayfa/veri.py`) public_html'e konur; fiyatı `harita.php?islem=liste|ayar` cevabından alır. Çalışma zamanı: her deploy (`fiyat-sayfa-calistir.sh`), panelde `aav-veri/fiyat-ayar.json` değişince ve saatte bir imza denetimiyle (`isler-zamanli.php`, `partner-zamanli.php`).
- Fiyat okunamaz ya da saçma çıkarsa hiçbir sayfaya dokunulmaz. Günlük `aav-veri/fiyat-sayfa/gunluk.txt`, durum `durum.json`; ilk yedek `~/yedek-fiyat-sayfa-TARİH.tar.gz`.
- Sayfalarda gövde fiyatları `<span data-fb data-fk>`, ek hizmet fiyatları `<span data-ex>` ile işaretlidir; yeni sayfa türü eklenirse `afs_plan` da güncellenir.
- **Para birimi:** ilk para birimi telefonun dilinden: ru → USD, tr → TL, diğer → EUR (site `assets/app.js` ve `/app/`). Misafirin seçimi (`aav.cur`) önce gelir; sunucu kuru yoksa TL. Ek hizmetler "250 TL ≈ €5" yazılır. app.js anahtarı `92a9ab70c2`, `app/sw.js` v42.
- **Tur mesajı:** `panel-yorum-calistir.sh` yönetim panelindeki "Tur" WhatsApp mesajının sonuna TripAdvisor yorum ricası ve bağlantısını ekler (tr/en/de/ru).
- Ana sayfadaki yorum bölümü: bölüm 27.

## 25. Acenta Partner uygulamasında para birimi (2026-12-28)
- `/acenta-app/` "Ödeme para birimi" telefonun diline göre açılır: ru → USD, tr → TL, diğer → EUR (site ve `/app/` ile aynı kural). Acenta değiştirirse seçimi o telefonda kalır (`aav_acenta_pb`); rezervasyon gönderilince de korunur. Sunucu kuru yoksa TL.
- Cari bakiye para birimine göre ayrıdır. Sunucu tarafı (`acenta-api.php`) değişmedi. Sürüm `aav-acenta-v9`, `?v=9`.

## 26. Alt bilgide Yandex Haritalar (2026-12-28)
- Sahibin doğrulanmış Yandex profili: `/maps/org/antalya_airport_vip/161594202753/` (Türkçe sayfalarda `yandex.com.tr`, Rusça `yandex.ru`, diğer dillerde `yandex.com`). Simge `yd/img/yandex.svg`, TripAdvisor'ın yanında dördüncü sırada; tüm sayfalar ve `/app/`.
- Sayfaları yine `tripadvisor-calistir.sh` → `tripadvisor/uygula.php` yamalar (iki simge birlikte, idempotent). Uygulama: `kaynak/app-gorunum/yandex.py`, ardından `yeni_dil.py`; `app/sw.js` v43.
- Aynı telefon ve siteyle Yandex'te üç eski, sahibi doğrulanmamış kayıt daha var: 49723335122 (havalimanı, 4,3 puan, 2 yorum), 93209451977, 61227803644. Kayıtlar birleştirilir ya da numara değişirse bağlantı güncellenir.
- **Tur mesajı iki seçenekli:** `panel-yandex-calistir.sh` (panel-yorum'dan sonra) "Tur" WhatsApp mesajındaki yorum ricasını "TripAdvisor ya da Yandex, hangisini isterseniz" biçimine çevirir (tr/en/de/ru; Rusçada Yandex üstte). Yandex yorum adresi `/maps/org/161594202753/reviews/`. (2026-12-30'dan beri Google da listede: bölüm 27.)

## 27. Misafir yorumları bölümü (2026-12-28)
- 14 ana sayfada alt bilginin hemen üstünde, `/app/` içinde 15 dilde. Kaynak `kaynak/yorumlar/yorumlar.json`, üretici `kaynak/yorumlar/olustur.js` (yeni yorum ekleme komutları başlığında), deploy `yorumlar-calistir.sh`.
- Yalnız gerçek, sahibin seçtiği 5 yıldızlı yorum; çeviride "çeviri" yazar; işletme sahibinin adıyla yazılmış yorum konmaz. Yıldız işaretlemesi (schema.org) konmaz.
- **Sıra 4 kutu (sahibin isteği 2026-12-30).** Boş kutular "Lütfen siz de yorum bırakın" der: Google, TripAdvisor, Yandex (Rusçada Yandex önce). Yeni yorum boş kutunun yerini alır; yer kalmayan bağlantılar son boş kutuda birlikte durur. Geniş ekranda 4 yan yana, 760–999 px 2+2, telefonda yorum ve ilk kutu tam genişlikte, ikisi altta yan yana.
- Google yorum bağlantısı (sahibin İşletme Profili): `https://g.page/r/CYUkcLvd3wMxEBM/review`, simge `yd/img/google.svg`.
- **"Tur" mesajı üç seçenekli (2026-12-30):** `panel-google-calistir.sh` (panel-cari'den sonra, bir kez, yalnız `yonetim.php`): Google, TripAdvisor, Yandex tek listede (Rusçada Yandex üstte). Yönetim › Fiyat ve harita › "Google yorum bağlantısı" kutusu dolu gelir; başka bağlantı kaydedilirse o geçerlidir, boş kaydedilirse yine işletmenin bağlantısı kullanılır (`ym_googleYorum`). `aav-veri/fiyat-ayar.json` dosyasına betik dokunmaz.
- Başlığın altındaki "5 yıldızlı yorumlardan seçtiklerimiz" cümlesi kaldırıldı (`main` a16361c1, 14 ana sayfa ve `/app/`).

## 28. Dil şeridi (2026-12-28)
- Yalnız Türkçe ana sayfa (`/`): telefonu Türkçe olmayan ziyaretçiye en üstte kendi dilinde "bu sayfayı ... gör" bağlantısı (13 dil, diğerleri İngilizce). Otomatik yönlendirme yapmaz.
- ✕ ile kapatan ya da TR düğmesini seçmiş olan bir daha görmez. Metin `data-nosnippet`. `dil-serit/blok.html`, deploy `dil-serit-calistir.sh`. `/app/` zaten telefonun dilinde açılır.

## 29. Yönetim panelinde "Google" rozeti (2026-12-29)
- Sahibin isteği: "panelde rezervasyon Google'dan geldiğinde bir işaret olsun". `yonetim.php` listesinde (3 yer) ve kayıt başlığında, Acenta rozetinin yanında turuncu noktalı **"Google"** etiketi. `main` 94c73003; canlıda, sahip gördü.
- SALT OKUNUR: form, `rezervasyon.php`, kayıtlar, muhasebe, mesajlar değişmez. Kural dosyası `panel-reklam/yonetim.kural.php` (`ym_reklamRozet`, `ym_reklamEslestir`), deploy `panel-reklam-calistir.sh` (bir kez, yedek `~/yedek-panel-reklam-TARIH`, işaret `~/.panel-reklam-yonetim-eklendi`), panel-partner ve panel-yandex'ten sonra.
- Eşleştirme: `~/aav-analiz/gun/*.jsonl` içinde o gün reklamla gelmiş (`rk`) ziyaretçi kodunun `rez` satırı, site rezervasyonunun `olusturma` saatinden 1 dk önce ile 10 dk sonra arasındaysa, en yakın çift. Manuel ve acenta kayıtları, panel kullanıcısının tarayıcısı (`sa`) sayılmaz.
- Sınırlar: sayaç kayıtları 30 gün tutulduğu için rozet 30 gün görünür; reklama tıklayıp BAŞKA bir gün dönerek rezervasyon yapanı Google sayar ama rozet çıkmaz.

## 30. Ana sayfa metni: dört kutu (2026-12-29)
- Sahibin isteği: "Ana sayfadan başlayalım" (önemli sayfaları güçlendirme, 1. adım). TR/EN/DE/RU ana sayfada `<article id="hizmet">` metninin hemen altında `<div class="y-faq" id="nasil">`: fiyata neler dahil, rezervasyondan otele dört adım, taksi ve servisten farkı, otel ne kadar uzakta. `/app/` içinde aynı dört dilde. Diğer 10 dilde henüz yok.
- Metin `kaynak/ana-metin/metin.json` → `kaynak/ana-metin/olustur.py`, ardından `kaynak/app-gorunum/yeni_dil.py`; deploy `ana-metin-calistir.sh` (idempotent, yedekli). Metne düz yazı fiyat konmaz; bebek koltuğu fiyatı `data-ex` ile kendiliğinden güncellenir. Süreler fiyat kartlarıyla aynı tutulur.
- Dört kutu telefonda, bilgisayarda ve `/app/` içinde KAPALI gelir, misafir dokununca açılır (sahibin isteği 2026-12-29: "kapalı olarak çıksın"); `open` eklenmez. `sayfa-kisa` kuralı ilk `.y-faq` kutusunu atladığı için telefonda SSS'nin tamamı da kapalı başlar. Başlık, adres, form, fiyat, `app.js`/`data.js`, paneller değişmedi.
- Karşılama bilgisi sahibindendir (2026-12-29): misafir valizini alıp kapıdan çıktığında sürücü hemen karşıda isim yazılı tabelayla bekler. Sitedeki tabela yazıları doğrudur.

## 31. Yönetim panelinde WhatsApp kullanıcı adı ve yer araması (2026-12-29)
- Sahibin istekleri: numarası görünmeyen misafire WhatsApp kullanıcı adıyla onay mesajı gönderebilmek; elle transfer girerken "Nereden / Nereye"yi harf harf yazmamak, listede yoksa yazdığının kabul edilmesi.
- `yonetim.php` transfer ekleme ve düzenleme ekranı, kural dosyası `panel-wa/yonetim.kural.php`, deploy `panel-wa-calistir.sh` (bir kez, yedek `~/yedek-panel-wa-TARIH`, işaret `~/.panel-wa-yonetim-eklendi`), panel-reklam'dan sonra.
- **Kullanıcı adı:** müşteri telefonu kutusuna `@ad`, `ad` ya da `wa.me/ad` yazılabilir. Kayıtta ayrı alan `wa_ad`, `tel` boş kalır; böylece telefonu okuyan diğer ekranlar kullanıcı adını numara sanmaz. Onay, Tur, Teyit ve Dönüş sor düğmeleri `https://wa.me/<ad>?text=...` açar. Numara yazılırsa kayıt ve mesaj eskisiyle aynıdır.
- WhatsApp yardım sayfası `wa.me/KullanıcıAdı` bağlantısını yazıyor; hazır mesajın (`?text=`) kullanıcı adıyla da geldiği resmî kaynakta doğrulanamadı. Bu yüzden düğmeye basınca mesaj panoya da kopyalanır.
- **Yer araması:** `harita.php?islem=ara` + `/assets/komsu-otel.js`, ana sayfadaki formla aynı yazılış ("Otel (Mahalle, İlçe)"). Seçilmezse yazılan aynen kaydedilir; formdaki gibi kendiliğinden seçim YOK.
- VIP uygulaması (`aav-isler.php`): `wa_ad` olan işte WhatsApp düğmesi kullanıcı adıyla açılır. Form, `rezervasyon.php`, `harita.php`, fiyat ve muhasebe değişmedi.

## 32. İkinci irtibat numarası (2026-12-29)
- Sahibin isteği: Alman numarası veren misafir "Türkiye'ye gelince Türk numaramdan ulaşın" diyor; hem rezervasyon formunda hem panelde elle girişte isteğe bağlı ikinci numara yazılabilsin.
- **Form (site 14 dil, `/app/` 15 dil):** telefon kutusunun altında "+ İkinci numara ekle (isteğe bağlı)"; dokununca kutu açılır, ülke kodu +90 gelir. Açılmazsa ya da boşsa hiçbir şey değişmez. Yazılıp 8–15 hane değilse uyarır; birinciyle aynıysa boş gider. `/acenta-app/` formunda da var (14 dil).
- **Kayıt:** alan adı `tel2` (`+` ve 8–15 hane; panelde elle yazılan biçimde), gidiş ve dönüşe birlikte yazılır, yoksa alan hiç açılmaz. Misafir belgesinde (PDF, e-posta) telefon satırının altında ikinci satır.
- **Panel:** Yeni transfer / düzenleme ekranında kutu; "ara" ve WhatsApp bağlantıları. Onay ve Tur düğmeleri yine BİRİNCİ numaraya gider, mesajın telefon satırında iki numara yazar. VIP uygulamasında (`isler.php`) "2. numarayı ara" ve "2. numara WhatsApp".
- Sürücü sayfaları ve partner havuzu ikinci numarayı GÖSTERMEZ (birincisi gibi).
- Kural dosyaları `panel-tel2/`, deploy `panel-tel2-calistir.sh` (panel-wa'dan hemen sonra; dosya başına bir kez, yedek `~/yedek-panel-tel2-TARIH`, işaret `~/.panel-tel2-DOSYA-eklendi`). Form dosyaları `komsu-otel/` ve `app-gorunum/` ile gider; ikisi de canlı `rezervasyon.php` ve `yonetim.php` `tel2`'yi tanımıyorsa form dosyasına DOKUNMAZ.
- Metinler `kaynak/ikinci-numara/metin.json`, üretici `kaynak/ikinci-numara/yap.py`. Yeni `assets/app.js` anahtarı `fb412980d1`, `/app/` `c174c303`, acenta uygulaması `v10`.

## 33. Alanya bölge sayfası metni (2026-12-29)
- Sahibin isteği: "Evet, Alanya sayfasını hazırla" (önemli sayfaları güçlendirme, 2. adım). TR/EN/DE/RU: resmin altındaki kalıp iki paragraf yerine Alanya'ya özel giriş; aynı otel adlarının ikinci kez yazıldığı bölüm yerine dört KAPALI kutu (beldelere göre süre ve fiyat tablosu, Antalya mı Gazipaşa mı, mola ve çocuk koltuğu, dönüşte kaçta çıkmalı); 16 otel adı kendi sayfasına, liste tam otel listesine bağlandı.
- 7 SSS kutusu da kapalı gelir (sahibin isteği: "kapalı olarak çıksın"); `open` eklenmez. "Hazır mesaj WhatsApp'ta açılır" cümlesi yanlıştı (form rezervasyon numarasını gösterir, PDF'yi e-posta ile yollar), bu 4 sayfada düzeldi; diğer 47 bölge sayfasında duruyor.
- Metin `kaynak/bolge-metin/alanya.json` → `python3 kaynak/bolge-metin/olustur.py alanya CANLI_KOPYA` → `bolge-metin/dosya/alanya.json`; deploy `bolge-metin-calistir.sh` (idempotent, yedekli, `fiyat-sayfa`dan önce). Yeni bölge için aynı biçimde yeni json yeter.
- Tablodaki fiyatlar `data-fb` işaretlidir, `fiyat-sayfa` günceller; metne düz yazı fiyat konmaz. "... arasında fiyat farkı var mı?" sorusuna dokunulmaz. Kargıcak ve Gazipaşa çıkışlı fiyatlar o sistemde yok, bu yüzden yazılmadı.
- Başlık, adres, form alanları, `app.js`/`data.js`, PHP, paneller değişmedi. `/app/` bölge bağlantıları aynı sayfayı açtığı için uygulamayı da kapsar.

## 34. Formdaki yer araması: yakın olan önce (2026-12-29)
- Sahibin isteği: aynı adı taşıyan yerlerde havalimanına yakın olan önce çıksın; "Manavgat" yazınca görünen havalimanı kaydı kalksın (Manavgat'ta yolcu havalimanı yok; kayıt OpenStreetMap'ten geliyordu).
- Değişiklik yalnız `antalya-harita` deposunda: `betik/sirala.py` + `betik/duzeltme.json` (aylık işin parçası) ve `veri` dalı. Bu depoda form, app.js, PHP, fiyat değişmedi.
- İstisnalar (`duzeltme.json` → `once`): Kumköy, Ilıca, Selimiye (Manavgat) ve Karaöz (Kumluca) tatil bölgesi oldukları için önce; ilçe merkezleri (Elmalı) hep önce.
- Eski veri: `antalya-harita` deposunda `veri-yedek-2026-12-29` dalı; yönetim paneli > Fiyat ve harita > Harita verisi > Geri al da eski veriye döner.

## 35. Partner: siz ekleyin, bakiyesiz cari, indirim seçimi, giriş değiştirme (2026-12-29)
- **Partner Yönetim › Partner hesapları:** "+ Yeni acenta ekle" ve "+ Yeni sürücü ekle" (`partner-yonetim-ekle.php`). Zorunlu alan YOK; boş kalan ad "Acenta 1" / "Sürücü 1", kullanıcı adı ve şifre kendiliğinden üretilir. Kayıt "onaylandı" + hesap açık olarak oluşur, gönderilecek mesaj ekranda kalır ("Gönderdim, şifreyi gizle"ye basılana kadar). Acentada "Bilgileri düzenle" var; **sürücü bölümüne sahip isteğiyle yalnız ekle düğmesi** kondu.
- **Belgeler:** acenta ve sürücü başvuru formunda hiçbir dosya zorunlu değil, TÜRSAB belge no da zorunlu değil. Belgeleri sahip onaydan sonra ister ("Belge ekle").
- **Cari:** bakiye olmadan rezervasyon yapılır, borç eksi yazılır; sınır yok.
- **Araçta ödemede indirim (`partner.indirim_kime`):** `misafir` = misafir indirimli fiyatı öder, acentaya pay yazılmaz; `acenta` = misafir site fiyatını öder, indirim payı iş tamamlanıp ödeme alınınca hesaba alacak yazılır. Alan yoksa (eski kayıt) = `acenta`.
- **Acenta kendi kullanıcı adını ve şifresini** uygulamada Hesabım bölümünden değiştirir (şu anki şifre sorulur, diğer telefonlardaki oturum kapanır, üst üste yanlışta kilit). Uygulama v11.
- Sözleşme yayında eski ödeme maddesini içeriyorsa Partner Yönetim › Sözleşme uyarır; tek dokunuş taslağı düzeltir, yayınlamak sahibin kararıdır (acentalar yeniden onaylar).

## 36. Ana sayfada sık sorulan sorular (2026-12-29)
- 14 dilde ana sayfa + `/app/`: 9 soru, kutular KAPALI gelir. Metin `sss/metin.json` (üretici `kaynak/sss/sss.py`), deploy `sss-calistir.sh` (her deploy, idempotent). JSON-LD soruları ekrandakiyle aynı.

## 37. Sürücü linkinde No-show (2026-12-29)
- `sofor.php` ve `surucu.php`: önce **Misafir alındı (yeşil)** + **No-show (kırmızı)**. "Misafir alındı"ya basılınca No-show kalkar, yerine "Misafir bırakıldı" gelir; "Ödeme alındı"/"Ödeme yok" seçilmeden basılamaz. Bütün işlerde aynı.
- No-show: `durum=tamam`, `odeme_durum=noshow`, `noshow_zaman`; acenta işinde `partner.noshow`. Tutar "Araçta tahsil edilen" toplamlarına girmez. Yanlış basılırsa yönetimden düzeltilir; yeniden "Misafir alındı" eski işareti siler. Deploy `panel-noshow-calistir.sh` (bir kez).

## 38. VIP uygulamasında sürücü atama ve Tamamlandı (2026-12-29)
- `/isler.php` artık kayda iki işlem yazar: **Sürücü ata / değiştir** (rehberden ya da elle; yönetimdeki hızlı atamayla aynı alanlar) ve **✓ Tamamlandı** (`ais_tamamla`: misafir alındı + araçta ödemeliyse ödeme alındı + bırakıldı; sürücü "Ödeme yok" dediyse korunur; `islem_kaynak=vip`). İleri tarihli iş kapatılamaz. Havuzdan sürücü partnerin aldığı işte sürücü buradan değişmez.
- Son 7 günün kapatılmamış işleri "Kapanmamış" düğmesinde görünür (yalnız varsa). Bildirimler ve zamanlayıcı değişmedi, onlar kayda yazmaz.

## 39. Mesafeli Satış Sözleşmesi ve şirket bilgileri (2026-12-30)
- Yeni sayfa `/mesafeli-satis-sozlesmesi.html` (index, sitemap'te). Yalnız Türkçe; sahip dillere sonra dönecek.
- Üretici `kaynak/odeme/uret.py` (şirket bilgisi `kaynak/odeme/firma.json`), deploy `odeme-calistir.sh` (her deploy, idempotent): Türkçe sayfaların alt bilgisine sözleşme bağlantısı, `iletisim.html` "Şirket Bilgileri", site haritası, sitemap.xml. Uygulama alt bilgisi (Türkçe) `kaynak/odeme/uygulama.py` → `app-gorunum/`.
- **Online ödeme beklemede (sahibin kararı 2026-12-30, KURALLAR 18):** ödeme sayfası siteye konmadı, rezervasyon formu aynı; misafir yalnız rezervasyon yapar.
- Online ödeme açılırken (sahip isteyince): ödeme sayfası, tutar sunucuda rezervasyon kaydıyla karşılaştırılır (ziyaretçinin yazdığı tutara güvenilmez), kart bilgisi saklanmaz; rezervasyon belgesindeki iptal satırı, "ön ödeme yok" yazıları ve sözleşmenin öteki dilleri birlikte ele alınır.

## 40. Muhasebede EFT / kart ve dış acentalar (2026-12-30; canlıya çıkışı günlükten doğrulanacak)
- Yeni kütüphane `aav-cari.php` (işlevler `acr_*`), deploy `panel-cari-calistir.sh`: `aav-ortak`, `yonetim`, `surucu`, `sofor.php`'ye bir kez, yedekli (`~/yedek-panel-cari-TARIH`). `aav-ortak` ya da `yonetim` tutmazsa ötekilere dokunulmaz.
- **Ödeme:** muhasebe satırı ve transfer listesindeki kutuda "EFT / havale geldi", "Kredi kartı ile ödendi" (işi veren acenta varsa "İşi veren acenta aldı"). Para alınmış sayılır ama sürücüde değildir. İş bitmeden seçilirse sürücü misafirden para istemez; gidiş-dönüşte 2. yönün sürücüsü 1. yönün EFT'sini yeniden istemez. "Ödeme yok" tek başına eskisi gibi alınanı 0 sayar.
- **Ödeme durumu kutusu** sürücünün işaretiyle birlikte değişir (eski kayıtlarda da); elle sonradan değiştirilen korunur. "Ödeme tamamlandı" + sürücü "yok" ise "EFT ya da kartla geldiyse seçin" uyarısı çıkar, sistem kendiliğinden EFT saymaz.
- **Komisyon = ödeme tutarı − hakediş (sahibin kuralı 2026-12-30):** yüzde yok, hep para; komisyon yazılmaz, hesaplanır. İşi biz verdiysek fark bizim (1.500 − 1.000 = 500); işi bize verdilerse araçta ödenen para acentanın, hakediş bizim, fark onların komisyonu (2.000 − 1.250 = 750, bize 1.250 kalır).
- Ekranda tek "Hakediş" kutusu: iş acentadan alınıp kendi sürücümüze verildiyse tutar `veren_hak` alanına yazılır, `hakedis` boş kalır (gider sayılmaz, kendi sürücümüz görmez). İş hem alınıp hem başka acentaya verildiyse ikinci kutu "Bizim hakedişimiz" çıkar. Transfer formu komisyonu yazarken gösterir. Ödeme tutarı ve hakediş TL, €, $ ya da £ olabilir (50 € − 30 € = 20 €); ödeme tutarının birimi seçilince boş hakedişin birimi de uyar, hakediş ödemeden büyük çıkarsa uyarı yazılır.
- **Ödeme € , hakediş TL ise (50 € satış, 1.500 TL hakediş) fark TL yazılır:** ikisi de TCMB döviz alış kuruyla TL'ye çevrilir, sürücü sayfasındaki "Gönderilecek tutar" ile aynı hesap. İş tamamlanınca (sürücü paneli, sürücü linki, VIP uygulaması, yönetim) günün kuru `kur_sabit` alanına yazılır, hesap sonradan oynamaz; iş yeniden açılırsa silinir. Alan yalnız iki tutar farklı para birimindeyse yazılır. Parayı işi veren acenta aldıysa bize kur hesabı olmadan tam hakedişimizi verir. İşlevler: `av_kurSabit`, `av_kurIs` (aav-ortak.php yaması), `acr_fark` (aav-cari.php).
- **Dış acentalar kartı (muhasebe):** verdiğimiz iş (`tedarikci`, boşsa rehberde olmayan sürücü) ve aldığımız iş (`veren_ad`), komisyonlar, açık hesap, hesabı kapat / geri aç (`hesap_goruldu`, `veren_goruldu`). İşi veren acenta eskiden "Dış firma" kutusuna yazıldıysa satırdaki "Bu işi onlar verdi" düğmesi yönü düzeltir. Partner programının defteriyle karışmaz.
- **Acentalar** sayfası (`?a=acentalar`, `aav-veri/acentalar.json`): transfer formunda seçilince ad ve telefon dolar.
- **Dönüş sor:** aynı misafirin 60 gün içinde ters yönde işi varsa çıkmaz.
- Yeni kayıt alanları `aav-cari.php`'nin başında yazılı; kullanılmayan kayıtlarda tutarlar ve Excel değişmez.

## 41. VIP uygulamasında uçuş kodu Flightradar24'ü açar (2026-12-30)
- Sahibin isteği: "uçuş koluna bastığımda fly radar açılabilir mi". `/isler.php` iş kartındaki uçuş kodu düğme oldu (`ucusYaz`): iki harfli kod `flightradar24.com/data/flights/pc7289`, üç harfli kod (PGT7289) `flightradar24.com/PGT7289`. Tanınmayan yazı düz kalır; bir satırda iki uçuş varsa ikisi de düğme olur.
- Dışarıya yalnız uçuş kodu gider (`noreferrer`). Yalnız `isler.php` değişti; kayıt, bildirim, form, paneller aynı. Flightradar24 çalışma ortamından açılamadı, adres sahibin telefonunda denenir.

## 42. VIP uygulamasında Ekstralar, Onay / Tur düğmeleri ve Geçmiş (2026-12-31)
- Sahibin isteği: iş kartında misafirin **Ekstraları** (Not'un üstünde; `ek`, o alan hiç yoksa `ek_detay`), eşit boyda iki sıra düğme (**Ara, WhatsApp, Sürücüyü ara / Panel, Onay, Tur**) ve üstte **Geçmiş** düğmesi: son 10 gün (`AIS_GECMIS_GUN`), en yenisi üstte, iptaller hariç, yalnız dokununca yüklenir.
- **Onay / Tur** metni yönetim panelindekinin aynısıdır ve tek yerde durur: `vip-mesaj-calistir.sh` her deploy'da canlı `yonetim.php`'deki `ym_waMetin` ve çağırdığı `ym_*` işlevlerini `public_html/aav-mesaj.php`'ye çıkarır (`vip-mesaj/cikar.php`; yonetim.php yalnız okunur, elle düzenlenmez). **Panelde mesaj metnini değiştiren her yeni betik `.cpanel.yml`'de bu satırdan ÖNCE olmalı.** cPanel'den elle değiştirilen metin uygulamaya sonraki deploy'da geçer.
- Çıkan dosya `php -l` ve dört dilde deneme mesajından geçmezse eskisi kalır; hiç yoksa düğmeler "panelden gönderin" der, uygulamanın kalanı çalışır.
- Bağlantı kart açılınca gelir (`?islem=mesaj`), dokununca WhatsApp açılır ve kayda paneldekiyle aynı işaret konur (`?islem=gonderildi` → `ais_mesajGitti`: `onay_zaman` + `okundu`, `tur_zaman`); düğme yeşil "✔" olur, panelde de öyle görünür. Telefonsuz misafirde düğmeler soluktur.

## 43. İş takası (2027-01-01; canlıya çıkışı günlükten doğrulanacak)
- Sahibin isteği: bir iş ortağıyla para hesabı yapılmaz, **iş sayılır**: bir Side'ye bir Side, bir Belek'e bir Belek. Yönetimde yeni sayfa **İş Takası** (`?a=takas`): bölge, ben verdim, ben aldım, durum. Kiminle olduğu sayfada seçilir, koda isim yazılmaz.
- **Yön:** kayıtlı sürücü ortaksa işi biz verdik; işi veren acenta ortağın acentasıysa biz aldık. İkisi birden ya da ortak yalnız `tedarikci` kutusundaysa belirsizdir: "Kontrol edin" listesinde sorulur, seçilene kadar sayılmaz. Elle seçim kayda `takas_yon`, bölge düzeltmesi `takas_bolge` yazar.
- **Para (sahibin kararı): işi yapan alır.** Muhasebeye ve Excel'e yalnız bize gelen para girer (ortakta kalan para 0); komisyon ve acenta borcu hesaplanmaz. Verilen iş Hesaplar'a girmez, sürücü linkinde "hesaba gönderin" + IBAN çıkmaz.
- **Ödemesiz iş (sahibin uyarısı 2027-01-01):** işi yapan para almadıysa (Ödeme yok, EFT, kart, önceden ödendi, ilk yönde öteki taraf aldı) ayrı tabloda sayılır ve borç tersine işler: ödemesiz işi yapan alacaklıdır. "Para kimde" ödeme düğmelerinden bulunur (`atk_para`), listeden düzeltilir (`takas_para`); para sonradan verilirse iş ödemeli tarafa geçer. **Dönüşte toplu ödeme:** ilk yön "Ödeme yok", dönüşü yapan hepsini aldıysa ilk yönün parası da ondadır (`atk_esYon`, `atk_toplu`); ilk yönü biz yaptıysak o iş "ben yaptım, para onda" sayılır. Yönler ayrı ayrı kayıtlıysa listeden "iki yönün parası" seçilir (`takas_iki`). Ödeme hiç bildirilmediyse "Kontrol edin"de sorulur.
- Yalnız tamamlanan işler sayılır; iptal ve No-show sayılmaz; gidiş ve dönüş ayrı iştir. Eski işler ayardaki başlangıç sayılarıyla eklenir.
- **Transfer formu (sahibin isteği 2027-01-01):** "Bu işi bize bir dış acenta mı verdi?" formun üstüne taşındı; acenta kayıtlı listeden seçilir, elle yazma kutuları yalnız "Listede yok, elle yazacağım" seçilince açılır. Muhasebe satırındaki "İşi veren acenta" da listedir. Elle yazılan ad yalnız harf, boşluk ya da işaret farkıyla kayıtlı bir acentaya uyuyorsa kayıtlı ada çevrilir (`acr_kayitli`).
- **Elle seçimler geri alınır:** listedeki kutularda "↺ Kendiliğinden" elle seçimi kaldırır; "Takas değil" denenler ayrı listede "Geri al" ile durur. Seçim anındaki durum `takas_iz`'e yazılır: sürücü / acenta, ödeme durumu ya da adres sonradan değişirse elle seçim geçersiz olur.
- **Takası kapat** (Takas ayarı içinde): muhasebe eski kurala döner, takasın koyduğu "Hesap görüldü" damgaları (`takas_kapandi`) geri alınır; ayar ve sayım silinmez, Kaydet ile yeniden açılır. Geri almada önce bu, sonra yedek dosyalar; `aav-takas.php` silinmez, eski `aav-cari.php` tek başına geri konmaz.
- Denetim (2027-01-01, dört denetçi; deploy öncesi): para ilk yönde toplu alınınca dönüşün sayılmaması, "Para bende" ile çift sayım, verilen işte hak edişin düşmesi, kapalı acenta hesabının yeniden açılması, geri tuşunda gizli kutuda eski ad, başlangıç günü değişince ya da dosya bozulunca sayım kaybı düzeltildi. Sayım dosyasında bütün işler durur; başlangıç günü ve ortak (`kim`) yalnız ekranda süzer. Bozuk sayım dosyasının kopyası `takas-isler.json.bozuk-TARIH` olur.
- İşi bize **başka** bir acenta verip ortak yaptıysa iş takasta sayılır, o acentaya komisyon borcu muhasebede durur (tutar 0, komisyon düşer). Masraflı verilen iş de gizlenmez, kendiliğinden kapanmaz. "Para kimde" dönüş bitmeden seçildiyse dönüş bitince düşer ve yeniden hesaplanır; düşen seçim listede yazılır. Ortak değişince eskisinin başlangıç sayıları yenisine geçmez.
- Bilinen sınır: Hesaplar sayfası, sürücünün dönüşte toplu aldığı parada eskiden olduğu gibi yalnız o yönün tutarını gösterir; doğru toplam Muhasebe'dedir.
- Kitaplık `aav-takas.php` (`atk_*`), ayar `aav-veri/takas-ayar.json`, sayım `aav-veri/takas-isler.json` (kayıtlar saklama süresi sonunda silindiği için ayrı; misafir bilgisi yazılmaz). Deploy `panel-takas-calistir.sh`, yedek `~/yedek-panel-takas-TARIH`.
- Ayar yapılmadıkça tutarlar, Excel ve sürücü sayfası aynen kalır. Ortağın paneliyle köprü: §44.

## 44. İş takası köprüsü (2027-01-01; canlıya çıkışı günlükten doğrulanacak)

Sahibin isteği: ortağı sürücü seçince iş onun panelinde "dış acentadan geldi" gibi görünsün, o kendi sürücüsünü atasın; o bizi seçince bizde görünsün; atama geri çekilirse iş silinsin; misafirin telefonu gizli kalsın.

- **Dosyalar:** `aav-kopru.php` (iki sitede birebir aynı), `kopru.php` (ortağın paneli buraya yazar; imzasız 403, GET 404), `kopru-yukle.php`. Dakikalık işi `isler-zamanli.php` en sonda yapar (mevcut Cron; ortakta Cron gerekmez). Kurulum: `panel-takas-calistir.sh`.
- **Kurma:** İş Takası > Köprü > "Bağlantı kodu üret"; ortak kendi panelinde adresimizi ve kodu yazar (16 harf, 60 dakika, tek kullanım). Anahtar `aav-veri/kopru-ayar.json` içinde, hiçbir ekranda görünmez. Kurulmadıkça panel, muhasebe ve sayım eskisiyle birebir aynıdır.
- **Ne gider:** tarih, saat, yer, uçuş, kişi, ad, not, tahsilat yalnız işi verenden alana. Tamamlandı, no-show, ödeme, bölge ve elle seçimler iki yöne. Telefon, e-posta, WhatsApp adı ve sürücü linki gitmez; notun içindeki numara `[gizli]` olur (`kpr_gizle`, hem gönderirken hem alırken).
- **Açık kalmış eski form:** alan, verenin değişikliğinden önce açtığı formu kaydederse verenin yeni değerleri geri konur (kayıtta `kopru.ev` verenin eski değerlerini tutar). Bilerek yapılan farklı saat, adres ya da ödeme korunur; iki panele de "iki panelde farklı" haberi gider.
- **Ayrılıkta işi yapanın dediği geçer:** onun bitirdiği iş ve aldığı ödeme karşıdan geri alınamaz, uyarı çıkar. Atama geri çekilince iş silinir; bitmiş ya da parası alınmışsa silinmez. Alan iptal eder ya da silerse verende iptal olmaz, "işi kabul etmedi" uyarısı çıkar.
- **Köprü kurulmadan önce atanmış işler gönderilmez.** İki panelin sayıları her dakika karşılaştırılır, uzun süre farklı kalırsa Köprü kartında yazar.
- Kayıtta alan: `kopru`. Gelen kaydı kopyalayan bir şey yazılırsa bu alan silinmeli. Geri almadan ÖNCE panelden "Köprüyü kapat" (sıra `panel-takas-calistir.sh` başında).

## 45. "Dönüş ekle" ve "Araç hazır" (2027-01-01; canlıya çıkışı günlükten doğrulanacak)

Sahibin isteği: biten tek yön işten dönüş yalnız tarih ve saatle açılsın; şoför linkinde aracın otele vardığını bildiren düğme olsun.

- **Dönüş ekle** (`aav-donus.php`, `?a=donus`): geçmiş ya da tamamlanmış tek yön işte ve işin kendi sayfasında. YENİ kayıt açılır (kendi numarası, 1/1, `kaynak` manuel, `donus_kaynak` = eski işin no'su); eski kayda hiçbir şey yazılmaz. Yalnız `ADN_AYNEN` listesindeki alanlar kopyalanır; kayda yeni alan eklenirse ve dönüşe de geçmesi isteniyorsa bu listeye yazılır. Tutar gidişten gelir, değiştirilebilir.
- Düğme çıkmaz: iptal, No-show, gidiş-dönüşlü iş, dönüşün kendisi, partner acentanın ya da köprüden ortağın açtığı iş (dönüşü kendi panellerinden açarlar). Aynı güne ikinci basış yeni kayıt açmaz.
- **Araç hazır** (`aav-hazir.php`): `sofor.php` ve `surucu.php`'de "Misafir alındı"nın üstünde, transfer günü (ya da 6 saat kala) açılır. Kayda yalnız `hazir_zaman` ve `hazir_kim` yazılır; `durum` ve ödeme değişmez, basılmadan da "Misafir alındı" çalışır. Sürücü değişir ya da iş ileri güne alınırsa işaret geçersiz olur.
- Yönetim listesinde "🚐 Araç hazır 13:42"; VIP uygulamasında aynı rozet ve bir kez bildirim (misafir adı yazmaz). Köprüyle ortağa verilen işte bu işaret gelmez.
- Deploy `panel-donus-calistir.sh` (panel-takas'tan sonra, vip-mesaj'dan önce), yedek `~/yedek-panel-donus-TARIH`.

## 46. "Onay" e-postası (2027-01-02; canlıya çıkışı günlükten doğrulanacak)
Panelden elle açılan rezervasyonda misafire e-posta gitmiyordu (yalnız sitenin formu gönderiyordu). Artık **Onay**'a basınca WhatsApp'taki onay metni, PDF belgesiyle misafirin kayıtlı e-postasına da gider (misafirin dilinde; `aav-onay-posta.php`).
- Yanında **E-posta** düğmesi: durum gösterir (`✉ E-posta` / yeşil `✔ E-posta` / kırmızı `✉ Gitmedi`), sorup yeniden gönderir. E-postası olmayanda, iptalde ve köprüden gelen işte çıkmaz. VIP uygulamasında da aynı.
- Aynı bilgi aynı adrese "Onay" ile iki kez gitmez; saat, tutar, dönüş ya da adres değiştiyse Onay yenisini gönderir. Tarihi geçmiş işte kendiliğinden gitmez. Gidiş-dönüşte tek posta, iki yön de işaretlenir.
- Metin tek yerde: `ym_waMetin`. Belge görünüşü ve SMTP `rezervasyon.php`'den gelir: `onay-posta/cikar.php` her deploy'da `public_html/aav-posta.php`'yi üretir (deneme belgesi yapar, posta göndermez). `mail-ayar.php` olduğu yerde kalır.
- Kayda yalnız `onay_posta`, `onay_posta_adres`, `onay_posta_iz`, `onay_posta_hata` yazılır. Formda geçersiz e-posta artık sessizce silinmez, söylenir.
- Deploy `onay-posta-calistir.sh` (panel-donus'tan sonra, vip-mesaj'dan önce), yedek `~/yedek-onay-posta-TARIH`.

## 47. Telefonda kart görünümü: düğmeler taşmaz (2027-01-02; canlıya çıkışı günlükten doğrulanacak)
Yönetim panelinin kart görünümünde işlem düğmeleri dar ekranda (560 px ve altı) 3 + 3 eşit boy iki sıradır; eskiden WhatsApp sağdan taşıyordu. Yalnız stil: `panel-kart/yonetim.kural.php`, `panel-kart-calistir.sh` (bir kez, yedek `~/yedek-panel-kart-TARIH`). Tablo görünümü, tablet ve bilgisayar aynı.

## 48. VIP uygulamasında misafir adı (2027-01-02; canlıya çıkışı doğrulanacak)
`isler.php`: iş kartının kapalı hâlinde misafir adı, sürücü adının hemen üstünde aynı boyda (mor) yazar; Geçmiş listesinde de. Adı olmayan işte satır çıkmaz. Bildirimlerde misafir adı yine yazmaz.

## 49. Muhasebe'den panele dönüş (2027-01-02; canlıya çıkışı günlükten doğrulanacak)
`muhasebe.php`'de üst menüde yalnız "Muhasebe" ve "Çıkış" vardı; artık her bölümde aynı tam menü var. Uzun sayfada menü görünmez olunca sol altta "‹ Transferler" düğmesi çıkar (liste ve transfer formunda çıkmaz; yazılanlar yanlışlıkla kaybolmasın). Muhasebe yine yalnız `muhasebe.php`'den açılır. `panel-menu/yonetim.kural.php`, `panel-menu-calistir.sh` (bir kez, yedek `~/yedek-panel-menu-TARIH`).
