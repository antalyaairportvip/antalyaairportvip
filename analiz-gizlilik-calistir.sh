#!/bin/bash
# Gizlilik politikasina (4 dil) "Cerezsiz ziyaret sayaci" paragrafi (Analiz, 2026-12-26). HER deploy'da, idempotent. Yedek ~/yedek-analiz-gizlilik-TARIH/. Her durumda cikis 0.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "analiz-gizlilik: $1"; echo "$(date '+%F %T') analiz-gizlilik: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"
[ -d "$PUB" ] && [ -f analiz/gizlilik.php ] && [ -f analiz/gizlilik.json ] || { say "HATA: public_html ya da analiz/gizlilik.* yok; dokunulmadi"; exit 0; }
find "$PUB" -maxdepth 2 -name '*.analiz-yeni.*' -type f -delete 2>/dev/null
BAK="$HOME/yedek-analiz-gizlilik-$(date +%Y%m%d-%H%M%S)"
out=$("$PHP" analiz/gizlilik.php "$PUB" "$BAK" 2>&1); rc=$?
printf '%s\n' "$out" | while IFS= read -r l; do [ -n "$l" ] && say "$l (kod $rc)"; done
[ -d "$BAK" ] && [ -z "$(find "$BAK" -type f 2>/dev/null | head -1)" ] && rm -rf "$BAK"
case "$out" in *"degisen 0,"*) ;; *) [ -d "$BAK" ] && say "yedek: $BAK" ;; esac
exit 0
