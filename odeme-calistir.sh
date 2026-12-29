#!/bin/bash
# Mesafeli Satis Sozlesmesi baglantisi, Iletisim'de sirket bilgileri, sitemap (sahibin istegi 2026-12-29). Ayrinti: odeme/uygula.php basligi.
# HER deploy'da, idempotent. Yedek ~/yedek-odeme-TARIH (yalniz canlida duran, depoda olmayan sayfalar). Gunluk ~/blog-menu-gunluk.txt ("odeme:"). Her durumda cikis 0.
# Geri alma: .cpanel.yml'den "odeme" satirlarini kaldirin, yedekteki sayfalari public_html'e geri koyun, public_html'den mesafeli-satis-sozlesmesi.html'i silin.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "odeme: $1"; echo "$(date '+%F %T') odeme: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"; [ -d "$PUB" ] || { say "HATA: public_html yok"; exit 0; }
find "$PUB" -name '*.odeme-yeni.*' -type f -delete 2>/dev/null
BAK="$HOME/yedek-odeme-$(date +%Y%m%d-%H%M%S)"
out=$("$PHP" odeme/uygula.php "$PUB" "$BAK" "$PWD" 2>&1); rc=$?
printf '%s\n' "$out" | while IFS= read -r l; do [ -n "$l" ] && say "$l"; done
[ -d "$BAK" ] && say "yedek: $BAK"
exit 0
