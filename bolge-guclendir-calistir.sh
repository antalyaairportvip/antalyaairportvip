#!/bin/bash
# 6 bolge sayfasi x 4 dil: otel baglantilari, bolgeye ozel karsilama metni, yeni SSS, yanlis otel kayitlarinin cikarilmasi (sahibin onayi 2026-12-25).
# Ayrinti: tema/bolge-guclendir/uygula.php basligi. Form, fiyatlar, app.js/data.js, PHP, paneller, yonlendirmeler DEGISMEZ.
# Bir kez: isaret ~/.bolge-guclendir-20261225-eklendi (yalniz hatasiz bitince). Yedek ~/yedek-bolge-guclendir-TARIH/. Gunluk ~/blog-menu-gunluk.txt.
# Geri alma: yedek klasorundeki dosyalari public_html altinda yerine koyun. Her durumda cikis 0.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"; MARK="$HOME/.bolge-guclendir-20261225-eklendi"
say() { echo "bolge-guclendir: $1"; echo "$(date '+%F %T') bolge-guclendir: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
if [ -f "$MARK" ]; then say "zaten yapildi, atlandi."; exit 0; fi
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"; [ -d "$PUB" ] || { say "HATA: public_html yok"; exit 0; }
BAK="$HOME/yedek-bolge-guclendir-$(date +%Y%m%d-%H%M%S)"
out=$("$PHP" tema/bolge-guclendir/uygula.php "$PUB" "$BAK" 2>&1); rc=$?
say "$out (kod $rc)"
if [ "$rc" = 0 ]; then date > "$MARK"; say "isaret kondu ($MARK)"; fi
rmdir "$BAK" 2>/dev/null
exit 0
