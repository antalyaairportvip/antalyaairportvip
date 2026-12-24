#!/bin/bash
# Partner 2. asama – yonetim.php yamasi (sahibin istegi 2026-12-24; kurallar panel-partner/yonetim.kural.php):
#  - Muhasebe ekrani + muhasebe Excel'i: partner isleri ($r['partner'] dolu) ATLANIR (hesaplari Partner Yonetim'de ayri). Normal kayitlarda cikti AYNI.
#  - Transfer listesi (yeni gelenler, tablo, kart) ve kayit basligi: "Acenta: <ad>" rozeti (+ varsa "Iptal talebi").
# panel-pb ve panel-saat gruplarindan BAGIMSIZ (onlarin degistirdigi satirlara dokunmaz; iki haldeki yonetim.php'de de denendi).
# Gecici dosya public_html DISINDA (~/.panel-partner-yeni.yonetim.PID), once/sonra "php -l", yedek ~/yedek-panel-partner-TARIH/yonetim.php, izin korunur.
# Beklenen metin TAM 1 kez bulunmazsa DOKUNULMAZ (gunluge HATA). Isaret: ~/.panel-partner-yonetim-eklendi (tekrar icin silin). Her durumda cikis 0.
# Gunluk: ~/blog-menu-gunluk.txt ("panel-partner:"). Geri alma: yedekteki yonetim.php'yi public_html/ altina geri koyun (isareti silmeyin).
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "panel-partner: $1"; echo "$(date '+%F %T') panel-partner: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
[ -f panel-partner/degistir.php ] && [ -f panel-partner/yonetim.kural.php ] || { say "HATA: panel-partner/ dosyalari yok; dokunulmadi"; exit 0; }
AD=yonetim; MARK="$HOME/.panel-partner-$AD-eklendi"; F="$HOME/public_html/$AD.php"; K="panel-partner/$AD.kural.php"
if [ -f "$MARK" ]; then echo "panel-partner $AD zaten yapildi, atlandi."; exit 0; fi
[ -f "$F" ] && [ ! -L "$F" ] && [ -r "$F" ] && [ -w "$F" ] || { say "HATA: $F yok/okunamiyor/yazilamiyor/symlink; dokunulmadi"; exit 0; }
"$PHP" -l "$F" >/dev/null 2>&1 || { say "HATA: mevcut $AD.php zaten php -l hatasi veriyor; dokunulmadi"; exit 0; }
T="$HOME/.panel-partner-yeni.$AD.$$"; rm -f "$HOME/.panel-partner-yeni.$AD."* 2>/dev/null
out=$("$PHP" panel-partner/degistir.php "$K" "$F" "$T" 2>&1); rc=$?
if [ $rc -eq 1 ]; then date > "$MARK"; say "$AD zaten yamali; isaret kondu"; rm -f "$T"; exit 0; fi
[ $rc -eq 0 ] && [ -s "$T" ] || { rm -f "$T"; say "HATA: $AD yamasi uygulanamadi ($out); dokunulmadi"; exit 0; }
lint=$("$PHP" -l "$T" 2>&1) || { rm -f "$T"; say "HATA: yeni $AD.php php -l gecmedi ($lint); dokunulmadi"; exit 0; }
BAK="$HOME/yedek-panel-partner-$(date +%Y%m%d-%H%M%S)-$$"
mkdir -p "$BAK" && cp -p "$F" "$BAK/$AD.php" && cmp -s "$F" "$BAK/$AD.php" || { rm -f "$T"; say "HATA: $AD yedegi alinamadi; dokunulmadi"; exit 0; }
chmod "$(stat -c %a "$F")" "$T" 2>/dev/null; sum=$(cksum < "$T")
if { mv -f "$T" "$F" || cp "$T" "$F"; } && [ "$(cksum < "$F")" = "$sum" ] && "$PHP" -l "$F" >/dev/null 2>&1; then
  rm -f "$T"; date > "$MARK"; say "tamam: $AD.php yamalandi; php -l temiz (yedek: $BAK/$AD.php)"; exit 0; fi
cp -p "$BAK/$AD.php" "$F"; rm -f "$T"; say "HATA: $AD yerine koyma dogrulanamadi; yedek geri kondu"
exit 0
