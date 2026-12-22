#!/bin/bash
# Hiz duzeltmesi (PageSpeed mobil 100 hedefi, 2026-12-21). GORUNUM DEGISMEZ. Rezervasyon formu, app.js/data.js, GA4/gtag/cerez kodu,
# PHP dosyalari, paneller, yonlendirmeler ve /app/ (Barlow kullanmiyor) DEGISMEZ.
#  - Yazi tipleri: Barlow 400/600 ve Barlow Condensed 600/700 icin "latin + Turkce" TEK dosya (hiz/fonts/*.woff2 -> assets/fonts/, YENI dosyalar).
#    Glifler canlidaki dosyalarin aynisi (latin dosyasinin tamami + latin-ext'ten yalniz Ğ ğ İ Ş ş ₺). TR/EN/DE sayfalari 6 yerine 3 yazi tipi indirir.
#    assets/style.css ve 4 dil ana sayfasinin satir ici <style>'inda bastaki 8 @font-face kurali (hiz/yuz-eski.css) -> hiz/yuz-yeni.css.
#    Eski latin-ext dosyalari silinmez; yeni dosyada olmayan nadir harfler (bugun sitede yok) icin yedek kalir. Kiril (Rusca) DEGISMEZ.
#  - Turlar ana sayfalari (4 dil) depodan gelir (kaynak/tur_olustur.py ile uretildi): ilk kart gorseli eager + fetchpriority="high", 640w ara boyut
#    (img/turlar/*-640.webp, mevcut img/turlar kopyasiyla gelir). Bu betik onlara yalniz anahtar/preload adimiyla dokunur.
# Bir kez calisir (isaret ~/.hiz-20261221-eklendi; tekrar icin silinir). HER deploy'da ayrica (anahtar adimi, idempotent): sayfalardaki
# style.css?v=20261221a -> 20261221b ve yazi tipi preload'lari (barlow-latin-400 / barlow-condensed-latin-700 -> barlow-tr-400 / barlow-condensed-tr-700),
# yalniz yeni kurallar + yazi tipi dosyalari + mobil blogu diskte dogrulanmissa; degilse geri alinir. Ana sayfalarda preload kendi satir ici kuralina gore.
# .cpanel.yml'de mobil-calistir.sh'tan SONRA calisir (mobil anahtari 20261216a -> 20261221a'yi o yapar). Her durumda cikis 0.
# Yedek ~/yedek-hiz-TARIH/<goreli yol>. Gunluk ~/blog-menu-gunluk.txt ("hiz:" satirlari).
# Geri alma: .cpanel.yml'den bu satiri kaldirin, ~/yedek-hiz-TARIH altindaki assets/style.css ve 4 ana sayfayi yerine koyun;
# sonraki deploy'da (betik yine calisirsa) sayfa anahtarlari ve preload'lar kendiliginden eski hale doner. assets/fonts/ altindaki yeni 4 dosya zararsizdir.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"; MARK="$HOME/.hiz-20261221-eklendi"
say() { echo "hiz: $1"; echo "$(date '+%F %T') hiz: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"
[ -d "$PUB" ] || { say "HATA: public_html yok"; exit 0; }
find "$PUB" -name '*.hiz-yeni.*' -type f -delete 2>/dev/null
BAK="$HOME/yedek-hiz-$(date +%Y%m%d-%H%M%S)"
if [ -f "$MARK" ]; then say "yama zaten yapildi, atlandi."
else
  out=$("$PHP" hiz/uygula.php yama "$PUB" "$BAK" 2>&1); rc=$?
  say "$out (kod $rc)"
  if [ "$rc" = 0 ]; then date > "$MARK"; say "isaret kondu ($MARK)"; fi
fi
out=$("$PHP" hiz/uygula.php anahtar "$PUB" "$BAK" 2>&1); rc=$?
say "$out (kod $rc)"
rmdir "$BAK" 2>/dev/null
exit 0
