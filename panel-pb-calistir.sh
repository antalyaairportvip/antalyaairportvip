#!/bin/bash
# Panel yamasi (sahibin istegi 2026-12-17):
#  yonetim.php: misafir EUR/USD/GBP sectiyse WhatsApp onay mesajinda TL "Transfer ucreti" ve TL ekstra fiyatlari yazilmaz; kayit duzenleme
#               ozetinde TL rezervasyon toplami yerine misafirin para birimindeki tutarlar (panel-pb/yonetim.kural.php)
#  sofor.php:   "Misafir birakildi" sonrasinda "Odeme alindi"/"Odeme yok" kapanir; sunucu da degisikligi reddeder (panel-pb/sofor.kural.php)
#  rezervasyon.php: misafir doviz sectiyse onay e-postasi ve PDF voucher'da TL tutar yazilmaz, yalniz secilen para birimi (panel-pb/rezervasyon.kural.php)
# Her dosya ayri: gecici dosya public_html DISINDA (~/.panel-pb-yeni.AD.PID), once/sonra "php -l", yedek ~/yedek-panel-pb-TARIH/, izinler korunur.
# Beklenen metin TAM 1 kez bulunmazsa o dosyaya DOKUNULMAZ. Isaret: ~/.panel-pb-AD-eklendi (tekrar icin silin). Her durumda cikis 0.
# Gunluk: ~/blog-menu-gunluk.txt   Geri alma: ~/yedek-panel-pb-TARIH/AD.php dosyasini public_html/ altina geri koyun.
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "panel-pb: $1"; echo "$(date '+%F %T') panel-pb: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
BAK="$HOME/yedek-panel-pb-$(date +%Y%m%d-%H%M%S)"
for AD in yonetim sofor rezervasyon; do
  MARK="$HOME/.panel-pb-$AD-eklendi"; F="$HOME/public_html/$AD.php"; K="panel-pb/$AD.kural.php"
  if [ -f "$MARK" ]; then echo "panel-pb $AD zaten yapildi, atlandi."; continue; fi
  [ -f "$F" ] && [ ! -L "$F" ] && [ -r "$F" ] && [ -w "$F" ] || { say "HATA: $F yok/okunamiyor/yazilamiyor/symlink; dokunulmadi"; continue; }
  "$PHP" -l "$F" >/dev/null 2>&1 || { say "HATA: mevcut $AD.php zaten php -l hatasi veriyor; dokunulmadi"; continue; }
  T="$HOME/.panel-pb-yeni.$AD.$$"; rm -f "$HOME/.panel-pb-yeni.$AD."* 2>/dev/null
  out=$("$PHP" panel-pb/degistir.php "$K" "$F" "$T" 2>&1); rc=$?
  if [ $rc -eq 1 ]; then date > "$MARK"; say "$AD zaten yamali; isaret kondu"; rm -f "$T"; continue; fi
  [ $rc -eq 0 ] && [ -s "$T" ] || { rm -f "$T"; say "HATA: $AD yamasi uygulanamadi ($out); dokunulmadi"; continue; }
  lint=$("$PHP" -l "$T" 2>&1) || { rm -f "$T"; say "HATA: yeni $AD.php php -l gecmedi ($lint); dokunulmadi"; continue; }
  mkdir -p "$BAK" && cp -p "$F" "$BAK/$AD.php" && cmp -s "$F" "$BAK/$AD.php" || { rm -f "$T"; say "HATA: $AD yedegi alinamadi; dokunulmadi"; continue; }
  chmod "$(stat -c %a "$F")" "$T" 2>/dev/null; sum=$(cksum < "$T")
  if { mv -f "$T" "$F" || cp "$T" "$F"; } && [ "$(cksum < "$F")" = "$sum" ] && "$PHP" -l "$F" >/dev/null 2>&1; then
    rm -f "$T"; date > "$MARK"; say "tamam: $AD.php yamalandi; php -l temiz (yedek: $BAK/$AD.php)"; continue; fi
  cp -p "$BAK/$AD.php" "$F"; rm -f "$T"; say "HATA: $AD yerine koyma dogrulanamadi; yedek geri kondu"
done
exit 0
