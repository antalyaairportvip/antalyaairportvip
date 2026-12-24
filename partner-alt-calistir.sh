#!/bin/bash
# Acenta Partner + Surucu Partner baglantilari (sahibin istegi 2026-12-24). Ayrinti: partner/uygula.php basligi; adresler partner/tablo.json.
#  - HER deploy'da, idempotent (isaret dosyasi yok): tum sayfalarin alt bilgisinde "Uygulamayi Yukle" baglantisinin ardina iki baglanti,
#    4 site haritasi sayfasi, sitemap.xml (+8 adres), /app/ menusu (app/app.js PG + app/i18n2.js mn8/mn9 + app/sw.js SHELL +1).
#    Zaten yapilmis olan dosyaya dokunulmaz ("zaten"); depodan kopyalanan sayfalar baglantilarla gelir, yalniz canlida olan sayfalar ilk deploy'da degisir.
#  - Capa tam 1 kez degilse o dosyaya dokunulmaz, gunluge HATA yazilir; bir sonraki deploy yeniden dener.
# .cpanel.yml'de otel-sayfa, seo-duzelt ve panel-saat'ten SONRA, html-onbellek'ten ONCE calisir. Form, assets/app.js/data.js (ve ?v=), PHP, paneller DEGISMEZ.
# Yedek: yalniz degisen dosyalar, tek dosya ~/yedek-partner-alt-TARIH.tar.gz. Gunluk ~/blog-menu-gunluk.txt ("partner-alt:" satirlari). Her durumda cikis 0.
# Geri alma: .cpanel.yml'den bu satiri ve partner sayfalarinin cp satirlarini kaldirin; tar.gz'yi public_html icine acin (tar -xzf DOSYA -C ~/public_html),
# app/sw.js geri konduysa SHELL'i bir artirin. Depodaki sayfalar onceki commit'e donmelidir (yoksa cp ile baglantilar yine gelir).
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "partner-alt: $1"; echo "$(date '+%F %T') partner-alt: $1" >> "$LOG" 2>/dev/null; }
yazdir() { printf '%s\n' "$1" | while IFS= read -r l; do [ -n "$l" ] && say "$l"; done; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"
[ -d "$PUB" ] || { say "HATA: public_html yok"; exit 0; }
[ -f partner/uygula.php ] && [ -f partner/tablo.json ] || { say "HATA: partner/uygula.php ya da partner/tablo.json yok; dokunulmadi"; exit 0; }
find "$PUB" -name '*.partner-yeni.*' -type f -delete 2>/dev/null
BAK="$HOME/yedek-partner-alt-$(date +%Y%m%d-%H%M%S)"
out=$("$PHP" partner/uygula.php yama "$PUB" "$BAK" 2>&1); rc=$?
case "$out" in "yama: degisen sayfa 0 (site haritasi 0), zaten "*) if [ "$rc" = 0 ]; then echo "partner-alt: $out"; say "zaten (degisiklik yok)"; else yazdir "$out (kod $rc)"; fi ;; *) yazdir "$out (kod $rc)" ;; esac
if [ -d "$BAK" ]; then
  n=$(find "$BAK" -type f | wc -l)
  if [ "$n" -gt 0 ] && tar -czf "$BAK.tar.gz" -C "$BAK" . 2>/dev/null && [ "$(tar -tzf "$BAK.tar.gz" 2>/dev/null | grep -vc '/$')" = "$n" ]; then
    rm -rf "$BAK"; say "yedek: $BAK.tar.gz ($n dosya)"
  elif [ "$n" -gt 0 ]; then rm -f "$BAK.tar.gz"; say "yedek klasor olarak kaldi: $BAK ($n dosya; tar.gz dogrulanamadi)"
  else rm -rf "$BAK"; fi
fi
exit 0
