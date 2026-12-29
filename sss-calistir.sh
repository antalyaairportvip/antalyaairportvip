#!/bin/bash
# Ana sayfa "Sikca sorulan sorular" (sahibin istegi 2026-12-29): 14 ana sayfada kapali kutular ve 9 soru. Ayrinti: sss/uygula.php basligi.
# HER deploy'da, idempotent. Yedek ~/yedek-sss-TARIH (yalniz degisen sayfalar). Gunluk ~/blog-menu-gunluk.txt ("sss:"). Her durumda cikis 0.
# Geri alma: bu satiri .cpanel.yml'den kaldirin, yedekteki sayfalari geri koyun.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "sss: $1"; echo "$(date '+%F %T') sss: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"; [ -d "$PUB" ] || { say "HATA: public_html yok"; exit 0; }
find "$PUB" -name '*.sss-yeni.*' -type f -delete 2>/dev/null
BAK="$HOME/yedek-sss-$(date +%Y%m%d-%H%M%S)"
out=$("$PHP" sss/uygula.php "$PUB" "$BAK" 2>&1); rc=$?
printf '%s\n' "$out" | while IFS= read -r l; do [ -n "$l" ] && say "$l"; done
[ -d "$BAK" ] && say "yedek: $BAK"
exit 0
