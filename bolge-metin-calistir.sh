#!/bin/bash
# Bolge sayfasi metni (sahibin istegi 2026-12-29; ilk bolge Alanya, tr en de ru). Ayrinti: bolge-metin/uygula.php ve kaynak/bolge-metin/olustur.py basligi.
# HER deploy'da, idempotent. Yedek ~/yedek-bolge-metin-TARIH (yalniz degisen sayfalar). Gunluk ~/blog-menu-gunluk.txt ("bolge-metin:"). Her durumda cikis 0.
# Geri alma: bu satiri .cpanel.yml'den kaldirin, ~/yedek-bolge-metin-TARIH altindaki sayfalari public_html altinda yerine koyun.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "bolge-metin: $1"; echo "$(date '+%F %T') bolge-metin: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"; [ -d "$PUB" ] || { say "HATA: public_html yok"; exit 0; }
find "$PUB" -name '*.bolge-metin-yeni.*' -type f -delete 2>/dev/null
BAK="$HOME/yedek-bolge-metin-$(date +%Y%m%d-%H%M%S)"
out=$("$PHP" bolge-metin/uygula.php "$PUB" "$BAK" 2>&1); rc=$?
printf '%s\n' "$out" | while IFS= read -r l; do [ -n "$l" ] && say "$l"; done
[ -d "$BAK" ] && say "yedek: $BAK"
exit 0
