#!/bin/bash
# Mobil uygulama (/app/) sitenin telefondaki gorunumunu alir (sahibin istegi 2026-12-26). Ayrinti: app-gorunum/uygula.php basligi.
# HER deploy'da, idempotent. Yedek ~/yedek-app-gorunum-TARIH. Gunluk ~/blog-menu-gunluk.txt ("app-gorunum:"). Her durumda cikis 0.
# Geri alma: bu satiri .cpanel.yml'den kaldirin, yedekteki app/index.html'i geri koyun, app/sw.js SHELL'i bir artirin.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "app-gorunum: $1"; echo "$(date '+%F %T') app-gorunum: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"; [ -d "$PUB/app" ] || { say "HATA: public_html/app yok"; exit 0; }
find "$PUB/app" -name '*.gorunum-yeni.*' -type f -delete 2>/dev/null
BAK="$HOME/yedek-app-gorunum-$(date +%Y%m%d-%H%M%S)"
out=$("$PHP" app-gorunum/uygula.php "$PUB" "$BAK" 2>&1); rc=$?
say "$out (kod $rc)"
[ -d "$BAK" ] && say "yedek: $BAK"
exit 0
