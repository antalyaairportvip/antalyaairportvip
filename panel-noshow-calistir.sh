#!/bin/bash
# Surucu linkinde "No-show" dugmesi (sahibin istegi 2026-12-29):
#  1) sofor.php: once "Misafir alindi" + "No-show"; "Misafir alindi"ya basilinca eski duzen (No-show yerine "Misafir birakildi", altta "Odeme alindi / Odeme yok") (panel-noshow/sofor.kural.php)
#  2) surucu.php: surucu panelindeki is kartlarinda ayni duzen (panel-noshow/surucu.kural.php). YALNIZ 1) canlida ise.
#  3) yonetim.php: Hesaplar ve Suruculer raporundaki "Aracta tahsil edilen" toplamlarina No show isler girmez (panel-noshow/yonetim.kural.php). YALNIZ 1) canlida ise.
# Kayitlara (aav-veri), form ve muhasebeye DOKUNMAZ. Dosya basina bir kez; isaret ~/.panel-noshow-AD-eklendi, yedek ~/yedek-panel-noshow-TARIH/AD.php.
# Beklenen metin TAM 1 kez bulunmazsa DOKUNULMAZ. Her durumda cikis 0. Gunluk ~/blog-menu-gunluk.txt.
# Geri alma: yedekteki dosyalari public_html/ altina geri koyun (isaretleri silmeyin). panel-pb, panel-saat ve panel-muh'tan SONRA calisir.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "panel-noshow: $1"; echo "$(date '+%F %T') panel-noshow: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
[ -f panel-partner/degistir.php ] && [ -f panel-noshow/sofor.kural.php ] && [ -f panel-noshow/surucu.kural.php ] || { say "HATA: kural dosyalari yok; dokunulmadi"; exit 0; }
BAK="$HOME/yedek-panel-noshow-$(date +%Y%m%d-%H%M%S)-$$"
yama() { # $1 = dosya adi; donus 0 = canlida yamali
  local AD="$1" MARK="$HOME/.panel-noshow-$1-eklendi" F="$HOME/public_html/$1.php" K="panel-noshow/$1.kural.php" T out rc lint sum
  if [ -f "$MARK" ]; then echo "panel-noshow $AD zaten yapildi, atlandi."; return 0; fi
  [ -f "$F" ] && [ ! -L "$F" ] && [ -r "$F" ] && [ -w "$F" ] || { say "HATA: $F yok/okunamiyor/yazilamiyor/symlink; dokunulmadi"; return 1; }
  "$PHP" -l "$F" >/dev/null 2>&1 || { say "HATA: mevcut $AD.php zaten php -l hatasi veriyor; dokunulmadi"; return 1; }
  rm -f "$HOME/.panel-noshow-yeni.$AD."* 2>/dev/null; T="$HOME/.panel-noshow-yeni.$AD.$$"
  out=$("$PHP" panel-partner/degistir.php "$K" "$F" "$T" 2>&1); rc=$?
  if [ $rc -eq 1 ]; then date > "$MARK"; say "$AD zaten yamali; isaret kondu"; rm -f "$T"; return 0; fi
  [ $rc -eq 0 ] && [ -s "$T" ] || { rm -f "$T"; say "HATA: $AD yamasi uygulanamadi ($out); dokunulmadi"; return 1; }
  lint=$("$PHP" -l "$T" 2>&1) || { rm -f "$T"; say "HATA: yeni $AD.php php -l gecmedi ($lint); dokunulmadi"; return 1; }
  mkdir -p "$BAK" && cp -p "$F" "$BAK/$AD.php" && cmp -s "$F" "$BAK/$AD.php" || { rm -f "$T"; say "HATA: $AD yedegi alinamadi; dokunulmadi"; return 1; }
  chmod "$(stat -c %a "$F")" "$T" 2>/dev/null; sum=$(cksum < "$T")
  if { mv -f "$T" "$F" || cp "$T" "$F"; } && [ "$(cksum < "$F")" = "$sum" ] && "$PHP" -l "$F" >/dev/null 2>&1; then
    rm -f "$T"; date > "$MARK"; say "tamam: $AD.php yamalandi; php -l temiz (yedek: $BAK/$AD.php)"; return 0; fi
  cp -p "$BAK/$AD.php" "$F"; rm -f "$T"; say "HATA: $AD yerine koyma dogrulanamadi; yedek geri kondu"; return 1
}
if yama sofor; then yama surucu; yama yonetim; else say "sofor.php yamalanmadigi icin surucu.php ve yonetim.php'ye dokunulmadi"; fi
exit 0
