---
name: aav-site
description: antalyaairportvip.com sitesinde (statik HTML 4 dil + PHP paneller + /app/ PWA, cPanel) herhangi bir değişiklik, kontrol, SEO, deploy ya da hata incelemesi yapmadan ÖNCE kullan. Site yapısı, deploy düzeni, önbellek anahtarları, güncel durum ve yasaklar.
---

# antalyaairportvip.com — site ve dağıtım bilgisi

## 1. Nerede ne var
| Şey | Yer |
|---|---|
| Canlı site | `/home/antaly62/public_html` (cPanel kullanıcı `antaly62`, sunucu `codex.wlsrv.com`) |
| Veri (kayıtlar, ayarlar, kur önbelleği) | `/home/antaly62/aav-veri` (public_html DIŞI) |
| Bu depo (sunucudaki kopyası) | `/home/antaly62/repositories/antalya-blog` ← GitHub `antalyaairportvip/antalyaairportvip` (main, **public**) |
| Deploy günlüğü | `~/blog-menu-gunluk.txt` |
| Yedekler | `~/yedek-<ad>-<TARİH>/` |
| Tek seferlik betik işaretleri | `~/.<ad>-eklendi` (silinirse betik bir sonraki deploy'da yeniden çalışır) |
| Harita verisi | GitHub `antalyaairportvip/antalya-harita` (dal `veri`), aylık |

- Ağ: bulut oturumunun proxy'si yalnız 443 geçirir; `codex.wlsrv.com:2083` açılmaz. cPanel API token **kapalı** (hosting). Yani sunucuya doğrudan erişim YOK; her şey bu depo + deploy betikleri ile yapılır.
- Canlı siteyi okumak serbest: `curl https://antalyaairportvip.com/...` (PHP kaynağı okunamaz, yalnız çıktısı).
- Özel depo `antalya-reklam-gizli`'ye dokunma.

## 2. Sitenin parçaları
- **Statik sayfalar:** TR kökte (`/`, `antalya-havalimani-*-transfer.html` …), `/en/`, `/de/`, `/ru/`. Ortak `assets/app.js`, `assets/data.js`, `assets/style.css` (1 yıl immutable önbellek → içerik değişince sayfalardaki `?v=` anahtarı değişmeli).
- **Blog / Turlar** (bu depoda üretilir): `blog/`, `en|de|ru/blog/`, `turlar/`, `en/tours`, `de/touren`, `ru/tury`; üretici `kaynak/` (`blog_olustur.py`, `tur_olustur.py`).
- **Mobil uygulama `/app/`** (PWA): `app/app.js` (menü `PG`), `app/i18n2.js`, `app/sw.js` (`aav-shell-vN`, şu an **v25** — 2026-12-24 partner deploy sonrası). Sitedeki her değişiklik uygulamada da yapılır (KURALLAR 10); logo istisnası (uygulama mor logosunu korur).
- **PHP:** `rezervasyon.php` (form → mail + PDF voucher + kayıt), `harita.php` (`?islem=ara|fiyat|kur|uzak|ayar|liste|guncelle`), `aav-harita.php` (TL tarife, `av_tl`), `aav-ortak.php` (ortak; `av_transferKaydet`, `av_kurlar` TCMB, `av_paraYaz`, AV_HASH ve IBAN içerir → **asla public depoya koyma**), `yonetim.php` (panel; `muhasebe.php` onu AAV_MUH ile çağırır), `sofor.php` (sürücü voucher linki), `surucu.php` (sürücü paneli), `aav-excel.php`, `aav-uetds.php`, `aav-yedek.php` (cron yedek), `mail-ayar.php` (SMTP şifresi — **asla isteme, asla yayımlama**).
- **Partner sistemi** (2026-12-24): `partner-yonetim.php`, `acenta-app/`, `surucu-app/`, `aav-partner*.php`, `partner/` — ayrıntı `kaynak/SITE-DURUMU.md` §7. Herkese açık sayfalarda ticari koşul yazılmaz.
- **Para birimi:** fiyatlar TL hesaplanır. Misafir EUR/USD/GBP seçerse `rezervasyon.php` sunucu kuruyla (`av_kurlar`, TCMB; yoksa tarayıcı `pk` makul aralıktaysa) her transferi 5'in katına yukarı yuvarlar → `$F['pb']` (`kod, kur, l1, l2, toplam`). Kayıtta `tahsil` = döviz tutarı, `tahsil_pb` = kod; `yol_tutar`, `ek_detay`, `rez_toplam` **TL** kalır. Misafire görünen her yerde döviz seçildiyse yalnız döviz gösterilir (2026-12-18'de mail/PDF/WhatsApp düzeltildi).
- **Sürücü akışı (sofor.php):** önce Misafir alındı (yeşil) + No-show (kırmızı, işi kapatır, tahsilat sayılmaz) → Misafir alındı'dan sonra No-show kalkar → Ödeme alındı / Ödeme yok seçilmeden "Misafir bırakıldı" basılamaz → bırakıldıktan sonra ödeme düğmeleri kilitli → muhasebede "Hesap görüldü" (`hesap_goruldu`) işaretlenince link "Bağlantı kapatıldı" (410).

## 3. Deploy düzeni (.cpanel.yml)
- `.cpanel.yml` yeni klasörleri `cp` ile kopyalar, sonra `*-calistir.sh` betiklerini çalıştırır. Var olan dosyaya dokunan her betik: **tek seferlik (işaret dosyası), yedekli, doğrulamalı, her durumda `exit 0`**, günlüğe yazar.
- Betik kuralları (sunucu CageFS, sınırlı bash): `export LC_ALL=C`; here-doc / process substitution / perl / `/dev/fd` / TMPDIR YOK; geçici dosya hedefin yanında ya da `~/.ad-yeni.PID`; önce-sonra doğrula (bayt/sayı/tam 1 eşleşme), yedek `~/yedek-ad-TARİH`, izinleri koru, `mv`, diskte yeniden doğrula. Beklenen metin tam 1 kez yoksa **dokunma**, günlüğe HATA yaz.
- Hazır yardımcılar: `satir-ekle.sh` (çapa satırından sonra blok ekler, isteğe bağlı sw.js artırır), `panel-pb/degistir.php` (PHP dosyalarında doğrulamalı metin değiştirme — bkz. `aav-panel-yama` becerisi).
- **app.js önbellek anahtarı zinciri** (her deploy'da sırayla çalışır, her biri yalnız kendi bloğu doğrulanırsa ileri, değilse geri alır):
  `appjs-surum.sh` 20261215b→**20261217a** (cerez-v2) → `menu-kaydir-surum.sh` →**20261217b** → `dil-oto-surum.sh` →20261217c → `ga4-calistir.sh` →20261219a (aynı betik data.js 20261217a→**20261219a** yapar, KURALLAR 14) → `cerez-serit-calistir.sh` →**20261220a** (güncel; çerez şeridi, KURALLAR 15). Yeni bir app.js değişikliği = yeni halka 20261220a→yeni değer, `cerez-serit-calistir.sh`'tan SONRA, öncekilerin SONRASINA eklenir. 72 sayfa her deploy'da 20261215b'den yeniden zincirden geçer; bu normal.
- style.css: `stil-surum.sh` (20261216a). data.js: `datajs-surum.sh` (20261215b→20261217a) → `ga4-calistir.sh` (→20261219a).
- Yeni değişiklik akışı: 1) canlıdan ilgili dosyayı `curl` ile al (PHP için sahipten Dosya Yöneticisi > İndir), 2) kopyada dene, 3) betik + `.cpanel.yml` satırı, sahte HOME ile iki kez çalıştır (ikincisi "zaten yapıldı" olmalı), 4) sahibe Türkçe özet + onay sorusu, 5) onayla commit+push, 6) sahip Deploy'a basar, 7) günlükten doğrula.
- Git: commit yazarı `Claude <noreply@anthropic.com>` (repo içi `git config`), mesaj sonuna oturumun verdiği Co-Authored-By satırları.

## 4. YASAKLAR / dikkat
- **Eski zip/yedek paketlerini sunucuya yükletme.** `public_html-TAM.zip`, `sadece-php.zip`, `antalyaairportvip-site-TAM-2026-12-18.zip` gibi paketler canlıdan ESKİDİR; yüklenirse blog, app, çerez, dil, döviz çalışmaları silinir ve tek seferlik betikler işaretleri yüzünden tekrar çalışmaz.
- Sahibin gönderdiği bir zip'e "canlının kopyası" diye güvenme: önce `curl` ile canlıyla karşılaştır (ör. `app.js?v=`, `harita.php?islem=kur` cevabı).
- Panel PHP dosyaları, `aav-ortak.php`, `mail-ayar.php`, müşteri verisi public depoya konmaz. Kural dosyalarında yalnız değiştirilecek kod parçacıkları olabilir.
- 404 sayfası bilerek `noindex` + 404 döner; PageSpeed'de olmayan bir adres (ör. `/du`) ölçülürse SEO 54 çıkar — hata değildir.
- Search Console "yönlendirmeli sayfa" (www/http → https) doğru 301'lerdir; düzeltme gerekmez. `/app/` canonical'ı eklendi.

## 0. ÖNCE OKU: "web sitemiz" kesinleşmiş hali
`kaynak/SITE-DURUMU.md` (2026-12-18, deploy 5598cd6; + GA4 72d49a4, 2026-12-19; + çerez şeridi 621d95b, 2026-12-20; parmak izi `canli-durum-2026-12-20.tsv`) sitenin ve uygulamanın dondurulmuş halidir (KURALLAR 13). Bir işe başlamadan `bash kaynak/canli-karsilastir.sh` ile canlının bu halde olduğunu doğrula; farklıysa sahibe sor (sahibin cPanel'den yaptığı bir değişiklik olabilir). Onaylı değişiklikten sonra SITE-DURUMU.md + yeni `canli-durum-TARİH.tsv` üret.

## 5. Güncel durum (2026-12-18 02:04 deploy, HEAD 2615d11) — canlıda
- Menü kaydırınca kapanır + `/app/` canonical (421469f)
- yonetim.php WhatsApp onay: Tarih ve Alınış saati ayrı satır, kalın (fb09bcb)
- Otomatik dil: telefon dili DE/EN/RU (diğerleri EN) → TR iç sayfalarda da hreflang karşılığına geçer; dil düğmesi seçimi kalıcı (9648646)
- Döviz seçilince WhatsApp onay / onay maili / PDF'te TL yok; sürücü linkinde bırakıldı sonrası ödeme kilidi (79755a0, 2615d11)
- TÜRSAB doğrulama + alt bilgi (`tursab-dds-calistir.sh`, `tursab-dds/uygula.php`, her deploy'da çalışır, idempotent): logo bağlantısı `https://www.tursab.org.tr/tr/ddsv` + `referrerpolicy="origin"` (TÜRSAB talimatı; `rel="noreferrer"` KONMAZ, uygulamadaki `<meta referrer no-referrer>` bu nitelikle aşılır). TR sayfalarda Türkçe logo `img/tursab-dds-tr*`, EN/DE/RU'da İngilizce logo `img/tursab-dds-en*` (eski `tursab-dogrulama*` ve uygulamadaki `tursab.png`/`tursab-290.webp` artık kullanılmaz); uygulamada dile göre CSS. Alt bilgi İletişim'de `info@antalyaairportvip.com` + Antalya Havalimanı Google Haritalar iframe'i (`class="fmap"`); sitede logo 130px (inline style), uygulamada 76px yüksek, araba logosu 88px, `.logos` space-evenly (ortalı, eşit boşluk); en altta 4 dilde telif satırı (`class="osm hak"`, hak sahibi "Davut Şahin"); üst ve alt bilgide ve uygulamada (`app/i18n.js` `ft`) "Adinden Turizm" kaldırıldı, yalnız TÜRSAB No (JSON-LD, gizlilik ve hakkımızda metinlerindeki resmi firma adı duruyor). Uygulama CSP'sine yalnız `frame-src https://maps.google.com https://www.google.com` eklendi.
- Açık küçük not: `cls-baslik` betiği `antalya-havaalanı-vip-tek-dosya-1.html` adlı artık bir dosyada atlıyor (adres canlıda 404; sahip isterse silebilir).
- Sahibin isteği beklenen: canlı `yonetim.php` / `sofor.php` kopyaları (ilk panel zip'indeki `aav-ortak.php` eski çıkmıştı).
