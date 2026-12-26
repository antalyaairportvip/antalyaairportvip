#!/bin/bash
# Muhasebe duzeltmeleri (sahibin onayi 2026-12-26):
#  1) yonetim.php (muhasebe.php de bunu calistirir): "Odeme yok"/"No show" tutari sayilmaz, odeme etiketi, tikli genel masraf da kapanir, okunamayan tutar kaydi silmez,
#     secim varken sayfa yenilenmez, Excel + "Surucu bazinda" genel masraflari icerir (panel-muh/yonetim.kural.php)
#  2) surucu.php: misafir birakildiktan sonra odeme durumu kilitli (panel-muh/surucu.kural.php). YALNIZ 1) canlida ise uygulanir (duzeltme yeri muhasebedeki etikettir).
# Kayitlara (aav-veri) DOKUNMAZ. Dosya basina bir kez; isaret ~/.panel-muh-AD-eklendi, yedek ~/yedek-panel-muh-TARIH/AD.php.
# Beklenen metin TAM 1 kez bulunmazsa DOKUNULMAZ. Her durumda cikis 0. Gunluk ~/blog-menu-gunluk.txt.
# Geri alma: yedekteki dosyalari public_html/ altina geri koyun (isaretleri silmeyin). panel-analiz-calistir.sh'tan SONRA calisir.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "panel-muh: $1"; echo "$(date '+%F %T') panel-muh: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
[ -f panel-partner/degistir.php ] && [ -f panel-muh/yonetim.kural.php ] && [ -f panel-muh/surucu.kural.php ] || { say "HATA: kural dosyalari yok; dokunulmadi"; exit 0; }
BAK="$HOME/yedek-panel-muh-$(date +%Y%m%d-%H%M%S)-$$"
yama() { # $1 = dosya adi; donus 0 = canlida yamali
  local AD="$1" MARK="$HOME/.panel-muh-$1-eklendi" F="$HOME/public_html/$1.php" K="panel-muh/$1.kural.php" T out rc lint sum
  if [ -f "$MARK" ]; then echo "panel-muh $AD zaten yapildi, atlandi."; return 0; fi
  [ -f "$F" ] && [ ! -L "$F" ] && [ -r "$F" ] && [ -w "$F" ] || { say "HATA: $F yok/okunamiyor/yazilamiyor/symlink; dokunulmadi"; return 1; }
  "$PHP" -l "$F" >/dev/null 2>&1 || { say "HATA: mevcut $AD.php zaten php -l hatasi veriyor; dokunulmadi"; return 1; }
  rm -f "$HOME/.panel-muh-yeni.$AD."* 2>/dev/null; T="$HOME/.panel-muh-yeni.$AD.$$"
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
if yama yonetim; then yama surucu; else say "yonetim.php yamalanmadigi icin surucu.php'ye dokunulmadi"; fi
exit 0
