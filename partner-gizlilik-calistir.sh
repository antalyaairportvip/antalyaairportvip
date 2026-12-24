#!/bin/bash
# Gizlilik politikasi sayfalarina (4 dil) "Partner basvurulari" paragrafi (metin: partner/gizlilik.json, betik: partner/gizlilik.php).
# VARSAYILAN KAPALI: .cpanel.yml'de bu betigin satiri "#" ile kapali. Sahip metni onaylarsa satirin basindaki "#" kaldirilir; sonra her deploy'da
# idempotent calisir (zaten varsa dokunmaz). Capa tam 1 kez degilse o sayfaya dokunulmaz, gunluge HATA yazilir.
# Yedek: degisen sayfalar ~/yedek-partner-gizlilik-TARIH/. Gunluk ~/blog-menu-gunluk.txt ("partner-gizlilik:"). Her durumda cikis 0.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "partner-gizlilik: $1"; echo "$(date '+%F %T') partner-gizlilik: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"
[ -d "$PUB" ] && [ -f partner/gizlilik.php ] && [ -f partner/gizlilik.json ] || { say "HATA: public_html ya da partner/gizlilik.* yok; dokunulmadi"; exit 0; }
find "$PUB" -maxdepth 2 -name '*.partner-yeni.*' -type f -delete 2>/dev/null
BAK="$HOME/yedek-partner-gizlilik-$(date +%Y%m%d-%H%M%S)"
out=$("$PHP" partner/gizlilik.php "$PUB" "$BAK" 2>&1); rc=$?
printf '%s\n' "$out" | while IFS= read -r l; do [ -n "$l" ] && say "$l (kod $rc)"; done
[ -d "$BAK" ] && [ -z "$(find "$BAK" -type f 2>/dev/null | head -1)" ] && rm -rf "$BAK"
case "$out" in *"degisen 0,"*) ;; *) [ -d "$BAK" ] && say "yedek: $BAK" ;; esac
exit 0
