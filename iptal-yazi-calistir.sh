#!/bin/bash
# "Ucretsiz iptal" yazisi kalkar, iptal sayfasindaki 24 / 4 saat kurallari gelir (sahibin istegi 2026-12-28). HER deploy'da calisir, idempotent; metin degistiren
# adimlardan SONRA olmali. Ayrinti iptal-yazi/uygula.php. Yedek ~/yedek-iptal-yazi-TARIH/. Gunluk ~/blog-menu-gunluk.txt. Her durumda cikis 0.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "iptal-yazi: $1"; echo "$(date '+%F %T') iptal-yazi: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"; [ -d "$PUB" ] || { say "HATA: public_html yok"; exit 0; }
BAK="$HOME/yedek-iptal-yazi-$(date +%Y%m%d-%H%M%S)"
out=$("$PHP" iptal-yazi/uygula.php "$PUB" "$BAK" 2>&1); rc=$?
case "$rc:$out" in "0:degisen sayfa 0,"*) echo "iptal-yazi: $out" ;; *) say "$out (kod $rc)" ;; esac
exit 0
