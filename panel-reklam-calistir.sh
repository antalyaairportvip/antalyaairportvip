#!/bin/bash
# Google reklami isareti – yonetim.php yamasi (sahibin istegi 2026-12-29; kurallar panel-reklam/yonetim.kural.php):
#  - Transfer listesi (yeni gelenler, tablo, kart) ve kayit basligi: reklamla gelen ziyaretcinin rezervasyonuna kucuk turuncu "Google" rozeti.
#  - SALT OKUNUR: kayitlar, form, rezervasyon.php, fiyat/tahsil/hakedis, muhasebe, WhatsApp/onay metinleri DEGISMEZ. Bilgi ~/aav-analiz/gun/ (30 gun).
# panel-partner'in koydugu satirlara baglidir: panel-partner'dan (ve panel-muh/yorum/yandex'ten) SONRA calisir.
# Gecici dosya public_html DISINDA (~/.panel-reklam-yeni.yonetim.PID), once/sonra "php -l", yedek ~/yedek-panel-reklam-TARIH/yonetim.php, izin korunur.
# Beklenen metin TAM 1 kez bulunmazsa DOKUNULMAZ (gunluge HATA). Isaret: ~/.panel-reklam-yonetim-eklendi (tekrar icin silin). Her durumda cikis 0.
# Gunluk: ~/blog-menu-gunluk.txt ("panel-reklam:"). Geri alma: yedekteki yonetim.php'yi public_html/ altina geri koyun (isareti silmeyin).
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "panel-reklam: $1"; echo "$(date '+%F %T') panel-reklam: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
[ -f panel-partner/degistir.php ] && [ -f panel-reklam/yonetim.kural.php ] || { say "HATA: panel-partner/degistir.php veya panel-reklam/ dosyasi yok; dokunulmadi"; exit 0; }
AD=yonetim; MARK="$HOME/.panel-reklam-$AD-eklendi"; F="$HOME/public_html/$AD.php"; K="panel-reklam/$AD.kural.php"
if [ -f "$MARK" ]; then echo "panel-reklam $AD zaten yapildi, atlandi."; exit 0; fi
[ -f "$F" ] && [ ! -L "$F" ] && [ -r "$F" ] && [ -w "$F" ] || { say "HATA: $F yok/okunamiyor/yazilamiyor/symlink; dokunulmadi"; exit 0; }
"$PHP" -l "$F" >/dev/null 2>&1 || { say "HATA: mevcut $AD.php zaten php -l hatasi veriyor; dokunulmadi"; exit 0; }
T="$HOME/.panel-reklam-yeni.$AD.$$"; rm -f "$HOME/.panel-reklam-yeni.$AD."* 2>/dev/null
out=$("$PHP" panel-partner/degistir.php "$K" "$F" "$T" 2>&1); rc=$?
if [ $rc -eq 1 ]; then date > "$MARK"; say "$AD zaten yamali; isaret kondu"; rm -f "$T"; exit 0; fi
[ $rc -eq 0 ] && [ -s "$T" ] || { rm -f "$T"; say "HATA: $AD yamasi uygulanamadi ($out); dokunulmadi"; exit 0; }
lint=$("$PHP" -l "$T" 2>&1) || { rm -f "$T"; say "HATA: yeni $AD.php php -l gecmedi ($lint); dokunulmadi"; exit 0; }
BAK="$HOME/yedek-panel-reklam-$(date +%Y%m%d-%H%M%S)-$$"
mkdir -p "$BAK" && cp -p "$F" "$BAK/$AD.php" && cmp -s "$F" "$BAK/$AD.php" || { rm -f "$T"; say "HATA: $AD yedegi alinamadi; dokunulmadi"; exit 0; }
chmod "$(stat -c %a "$F")" "$T" 2>/dev/null; sum=$(cksum < "$T")
if { mv -f "$T" "$F" || cp "$T" "$F"; } && [ "$(cksum < "$F")" = "$sum" ] && "$PHP" -l "$F" >/dev/null 2>&1; then
  rm -f "$T"; date > "$MARK"; say "tamam: $AD.php yamalandi (Google rozeti); php -l temiz (yedek: $BAK/$AD.php)"; exit 0; fi
cp -p "$BAK/$AD.php" "$F"; rm -f "$T"; say "HATA: $AD yerine koyma dogrulanamadi; yedek geri kondu"
exit 0
