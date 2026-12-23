#!/bin/bash
# SEO / mobil denetim duzeltmeleri (2026-12-23): SSS cevaplari acik, Rusca sayfalar gercekten Onest / Roboto Condensed (Kiril preload + swap),
# TURSAB yazimi dile gore tek bicim, Hakkimizda aciklamalari <=155 karakter, kucuk yazilar en az 12px, /app/ baslik/aciklama/baslik sirasi + Rusca yazi tipi.
# Ayrinti: tema/seo-duzelt/uygula.php basligi.
#  - Depodaki sayfalar (blog, turlar, hakkimizda alt sayfalari) ve yd/tema.css + yd/yd.css depoda guncel (.cpanel.yml her deploy'da kopyalar; ?v= anahtarini
#    sosyal-ikon-calistir.sh her deploy'da diskteki dosyanin md5'ine esitler). Bu betik yalniz canlida duran sayfalara ve /app/'e bir kez dokunur.
#  - Isaret ~/.seo-duzelt-20261223-eklendi yalniz hatasiz bitince konur; HATA varsa sonraki deploy yeniden dener, degismis dosyalar "zaten" sayilir.
# Form, app.js/data.js (ve ?v=), app/app.js, POST, PHP, paneller, favicon, yonlendirmeler DEGISMEZ. .cpanel.yml'de sosyal-ikon-calistir.sh'tan SONRA,
# site-tam-yedek-calistir.sh'tan ONCE calisir. Her durumda cikis 0. Yedek ~/yedek-seo-duzelt-TARIH/<goreli yol>. Gunluk ~/blog-menu-gunluk.txt ("seo-duzelt:" satirlari).
# Geri alma: .cpanel.yml'den bu satiri kaldirin, ~/yedek-seo-duzelt-TARIH altindaki dosyalari yerine koyun (app/sw.js geri konduysa SHELL'i bir artirin).
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"; MARK="$HOME/.seo-duzelt-20261223-eklendi"
say() { echo "seo-duzelt: $1"; echo "$(date '+%F %T') seo-duzelt: $1" >> "$LOG" 2>/dev/null; }
yazdir() { printf '%s\n' "$1" | while IFS= read -r l; do [ -n "$l" ] && say "$l"; done; }
cd "$(dirname "$0")" || exit 0
if [ -f "$MARK" ]; then say "zaten yapildi, atlandi."; exit 0; fi
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"
[ -d "$PUB" ] || { say "HATA: public_html yok"; exit 0; }
[ -f tema/seo-duzelt/uygula.php ] || { say "HATA: tema/seo-duzelt/uygula.php yok; dokunulmadi"; exit 0; }
[ -f "$PUB/yd/fonts/onest-cyrillic-400-normal.woff2" ] && [ -f "$PUB/yd/fonts/roboto-condensed-cyrillic-700-normal.woff2" ] || { say "HATA: yd/fonts Kiril dosyalari yok; dokunulmadi"; exit 0; }
find "$PUB" -name '*.seo-yeni.*' -type f -delete 2>/dev/null
BAK="$HOME/yedek-seo-duzelt-$(date +%Y%m%d-%H%M%S)"
out=$("$PHP" tema/seo-duzelt/uygula.php "$PUB" "$BAK" 2>&1); rc=$?
yazdir "$out (kod $rc)"
if [ "$rc" = 0 ]; then date > "$MARK"; say "isaret kondu ($MARK)"; fi
rmdir "$BAK" 2>/dev/null
exit 0
