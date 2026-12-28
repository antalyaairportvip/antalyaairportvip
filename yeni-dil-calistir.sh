#!/bin/bash
# Yeni site dilleri (sahibin istegi 2026-12-28; Lehce /pl/, Felemenkce /nl/, Ukraynaca /uk/, Romence /ro/, Cekce /cs/, Fransizca /fr/, Litvanca /lt/, Isvecce /sv/, Macarca /hu/, Italyanca /it/). Ayrinti: yeni-dil/uygula.php basligi.
# HER deploy'da, idempotent (degisiklik yoksa "sayfa 0/50 … dort dilde ek 0/200, sitemap +0"). Yedek ~/yedek-yeni-dil-TARIH (yalniz degisen dosyalar). Gunluk ~/blog-menu-gunluk.txt ("yeni-dil:"). Her durumda cikis 0.
# panel-saat ve form-js'ten SONRA calismali (app.js?v= anahtari Ingilizce sayfadan alinir).
# Geri alma: bu satiri .cpanel.yml'den kaldirin, yedekteki dosyalari public_html'e geri koyun, public_html/pl, public_html/nl, public_html/uk, public_html/ro, public_html/cs, public_html/fr, public_html/lt, public_html/sv, public_html/hu, public_html/it ve public_html/assets/dil klasorlerini silin.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "yeni-dil: $1"; echo "$(date '+%F %T') yeni-dil: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"; [ -d "$PUB" ] || { say "HATA: public_html yok"; exit 0; }
for d in "$PUB" "$PUB/en" "$PUB/de" "$PUB/ru" "$PUB/pl" "$PUB/nl" "$PUB/uk" "$PUB/ro" "$PUB/cs" "$PUB/fr" "$PUB/lt" "$PUB/sv" "$PUB/hu" "$PUB/it" "$PUB/assets/dil"; do [ -d "$d" ] && find "$d" -maxdepth 1 -name '*.yenidil-yeni.*' -type f -delete 2>/dev/null; done
BAK="$HOME/yedek-yeni-dil-$(date +%Y%m%d-%H%M%S)"
out=$("$PHP" yeni-dil/uygula.php "$PUB" "$BAK" 2>&1); rc=$?
say "$out (kod $rc)"
[ -d "$BAK" ] && say "yedek: $BAK"
exit 0
