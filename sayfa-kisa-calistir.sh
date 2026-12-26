#!/bin/bash
# 4 ana sayfa: form alt yazisi, 320 px tasma, telefonda kisa SSS + alt bilgi (sahibin istegi 2026-12-26). Ayrinti: sayfa-kisa/uygula.php basligi.
# HER deploy'da, idempotent. Yedek ~/yedek-sayfa-kisa-TARIH. Gunluk ~/blog-menu-gunluk.txt ("sayfa-kisa:"). Her durumda cikis 0.
# Geri alma: .cpanel.yml satirini kaldirin, yedekteki dosyalari yerine koyun.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "sayfa-kisa: $1"; echo "$(date '+%F %T') sayfa-kisa: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"; [ -d "$PUB" ] || { say "HATA: public_html yok"; exit 0; }
rm -f "$PUB"/index.html.kisa-yeni.* "$PUB"/en/index.html.kisa-yeni.* "$PUB"/de/index.html.kisa-yeni.* "$PUB"/ru/index.html.kisa-yeni.* 2>/dev/null
out=$("$PHP" sayfa-kisa/uygula.php "$PUB" "$HOME/yedek-sayfa-kisa-$(date +%Y%m%d-%H%M%S)" 2>&1); rc=$?
say "$out (kod $rc)"
exit 0
