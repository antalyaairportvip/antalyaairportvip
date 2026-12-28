#!/bin/bash
# Sayfalarda yazili fiyatlar = rezervasyon formunun guncel fiyatlari (sahibin istegi 2026-12-28), 14 dil. Ayrinti: fiyat-sayfa/aav-fiyat-sayfa.php basligi.
#  1) aav-fiyat-sayfa.php + aav-fiyat-veri.php public_html'e konur (php -l temizse). Panelde fiyat degisince isler-zamanli.php (cron, dakikada bir) bunlarla sayfalari gunceller.
#  2) HER deploy'da bir kez calisir: depodan gelen sayfalarda eski fiyat yazabilir, burada guncellenir. Tum sayfa betiklerinden SONRA.
# Ilk calismada yalniz canlida duran sayfalarin yedegi ~/yedek-fiyat-sayfa-TARIH.tar.gz (isaret ~/.fiyat-sayfa-yedek). Fiyatlar okunamazsa hicbir sayfaya DOKUNULMAZ.
# Form, fiyat hesabi, paneller, kayitlar DEGISMEZ. Gunluk ~/blog-menu-gunluk.txt ("fiyat-sayfa:") ve aav-veri/fiyat-sayfa/gunluk.txt. Her durumda cikis 0.
# Geri alma: public_html/aav-fiyat-sayfa.php silinir (zamanlayici dosya yoksa hicbir sey yapmaz), bu satir .cpanel.yml'den kaldirilir.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "fiyat-sayfa: $1"; echo "$(date '+%F %T') fiyat-sayfa: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"; [ -d "$PUB" ] || { say "HATA: public_html yok"; exit 0; }
for f in aav-fiyat-veri.php aav-fiyat-sayfa.php; do
  "$PHP" -l "fiyat-sayfa/$f" >/dev/null 2>&1 || { say "HATA: $f php -l gecmedi; dokunulmadi"; exit 0; }
  cmp -s "fiyat-sayfa/$f" "$PUB/$f" && continue
  T="$PUB/$f.yeni.$$"; if cp "fiyat-sayfa/$f" "$T" && cmp -s "fiyat-sayfa/$f" "$T" && chmod 644 "$T" && mv -f "$T" "$PUB/$f"; then say "$f kondu"; else rm -f "$T"; say "HATA: $f yazilamadi; dokunulmadi"; exit 0; fi
done
if [ ! -f "$HOME/.fiyat-sayfa-yedek" ]; then
  B="$HOME/yedek-fiyat-sayfa-$(date +%Y%m%d-%H%M%S).tar.gz"
  if (cd "$PUB" && tar czf "$B" *.html en/*.html de/*.html ru/*.html hakkimizda en/about-us de/ueber-uns ru/o-nas) >/dev/null 2>&1 && [ -s "$B" ]; then date > "$HOME/.fiyat-sayfa-yedek"; say "yedek: $B"
  else rm -f "$B"; say "HATA: yedek alinamadi; sayfalara dokunulmadi"; exit 0; fi
fi
out=$("$PHP" fiyat-sayfa/calistir.php "$PUB" 2>&1); rc=$?
if [ $rc -eq 4 ]; then say "fiyat servisi yanit vermedi, sunucu islevleri deneniyor"; out=$("$PHP" fiyat-sayfa/calistir.php "$PUB" islev 2>&1); rc=$?; fi
[ -n "$out" ] || out="HATA: cikti yok (kod $rc)"
printf '%s\n' "$out" | while IFS= read -r l; do [ -n "$l" ] && say "$l"; done
exit 0
