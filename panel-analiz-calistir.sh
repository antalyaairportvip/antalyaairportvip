#!/bin/bash
# Analiz (sahibin istegi 2026-12-26):
#  1) IP -> sehir tablosu ~/aav-analiz/sehir.bin (analiz/kur.php; ayniysa dokunmaz). Olmazsa yalniz sehirler gorunmez.
#  2) yonetim.php'ye "Analiz" dugmesi + ekran (panel-analiz/yonetim.kural.php). Bir kez; isaret ~/.panel-analiz-yonetim-eklendi, yedek ~/yedek-panel-analiz-TARIH/yonetim.php.
#     Beklenen metin TAM 1 kez bulunmazsa DOKUNULMAZ. aav-analiz.php canlida yoksa yama yapilmaz. Diger panel yamalarindan bagimsiz.
# Sayfalardaki sayac kodu assets/app.js + app/app.js icindedir (komsu-otel-calistir.sh adimi koyar). Her durumda cikis 0. Gunluk ~/blog-menu-gunluk.txt.
# Geri alma: yedekteki yonetim.php'yi public_html/ altina geri koyun (isareti silmeyin); sayaci durdurmak icin public_html/sayac.php'yi silin (site etkilenmez).
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "panel-analiz: $1"; echo "$(date '+%F %T') panel-analiz: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
[ -f panel-partner/degistir.php ] && [ -f panel-analiz/yonetim.kural.php ] || { say "HATA: panel-partner/ dosyalari yok; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"; [ -d "$PUB" ] || { say "HATA: public_html yok"; exit 0; }
out=$("$PHP" analiz/kur.php "$PUB" 2>&1); rc=$?
if [ "$rc" = 0 ] && [ "$out" = "sehir tablosu zaten guncel" ]; then echo "panel-analiz: $out"; else say "$out (kod $rc)"; fi
[ -f "$PUB/aav-analiz.php" ] && [ -f "$PUB/aav-sayac.php" ] || { say "HATA: aav-analiz.php / aav-sayac.php canlida yok; yonetim.php'ye dokunulmadi"; exit 0; }
AD=yonetim; MARK="$HOME/.panel-analiz-$AD-eklendi"; F="$HOME/public_html/$AD.php"; K="panel-analiz/$AD.kural.php"
if [ -f "$MARK" ]; then echo "panel-analiz $AD zaten yapildi, atlandi."; exit 0; fi
[ -f "$F" ] && [ ! -L "$F" ] && [ -r "$F" ] && [ -w "$F" ] || { say "HATA: $F yok/okunamiyor/yazilamiyor/symlink; dokunulmadi"; exit 0; }
"$PHP" -l "$F" >/dev/null 2>&1 || { say "HATA: mevcut $AD.php zaten php -l hatasi veriyor; dokunulmadi"; exit 0; }
T="$HOME/.panel-analiz-yeni.$AD.$$"; rm -f "$HOME/.panel-analiz-yeni.$AD."* 2>/dev/null
out=$("$PHP" panel-partner/degistir.php "$K" "$F" "$T" 2>&1); rc=$?
if [ $rc -eq 1 ]; then date > "$MARK"; say "$AD zaten yamali; isaret kondu"; rm -f "$T"; exit 0; fi
[ $rc -eq 0 ] && [ -s "$T" ] || { rm -f "$T"; say "HATA: $AD yamasi uygulanamadi ($out); dokunulmadi"; exit 0; }
lint=$("$PHP" -l "$T" 2>&1) || { rm -f "$T"; say "HATA: yeni $AD.php php -l gecmedi ($lint); dokunulmadi"; exit 0; }
BAK="$HOME/yedek-panel-analiz-$(date +%Y%m%d-%H%M%S)-$$"
mkdir -p "$BAK" && cp -p "$F" "$BAK/$AD.php" && cmp -s "$F" "$BAK/$AD.php" || { rm -f "$T"; say "HATA: $AD yedegi alinamadi; dokunulmadi"; exit 0; }
chmod "$(stat -c %a "$F")" "$T" 2>/dev/null; sum=$(cksum < "$T")
if { mv -f "$T" "$F" || cp "$T" "$F"; } && [ "$(cksum < "$F")" = "$sum" ] && "$PHP" -l "$F" >/dev/null 2>&1; then
  rm -f "$T"; date > "$MARK"; say "tamam: $AD.php yamalandi; php -l temiz (yedek: $BAK/$AD.php)"; exit 0; fi
cp -p "$BAK/$AD.php" "$F"; rm -f "$T"; say "HATA: $AD yerine koyma dogrulanamadi; yedek geri kondu"
exit 0
