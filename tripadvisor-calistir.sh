#!/bin/bash
# Alt bilgiye TripAdvisor ve Yandex Haritalar simgeleri (sahibin istegi 2026-12-28), Instagram ve Facebook ile ayni sirada. Ayrinti: tripadvisor/uygula.php basligi.
# HER deploy'da, idempotent (degisiklik yoksa "sayfa degisen 0"). Yedek ~/yedek-tripadvisor-TARIH (yalniz degisen sayfalar). Gunluk ~/blog-menu-gunluk.txt ("tripadvisor:"). Her durumda cikis 0.
# Geri alma: bu satiri .cpanel.yml'den kaldirin, yedekteki sayfalari public_html'e geri koyun, depodaki sayfalari onceki commit'e dondurun.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "tripadvisor: $1"; echo "$(date '+%F %T') tripadvisor: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"; [ -d "$PUB" ] || { say "HATA: public_html yok"; exit 0; }
find "$PUB" -name '*.trip-yeni.*' -type f -delete 2>/dev/null
BAK="$HOME/yedek-tripadvisor-$(date +%Y%m%d-%H%M%S)"
out=$("$PHP" tripadvisor/uygula.php "$PUB" "$BAK" 2>&1); rc=$?
printf '%s\n' "$out" | while IFS= read -r l; do [ -n "$l" ] && say "$l"; done
[ -d "$BAK" ] && say "yedek: $BAK"
exit 0
