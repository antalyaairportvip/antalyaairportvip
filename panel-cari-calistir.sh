#!/bin/bash
# Muhasebe: EFT / kredi karti odemesi, dis acenta hesabi, kayitli Acentalar, odeme durumu kutusu, "Donus sor" (sahibin istekleri 2026-12-30):
#  0) aav-cari.php (yeni kutuphane) -> public_html (her deploy'da; php -l temizse ve degistiyse)
#  1) aav-ortak.php: gidis-donuste 1. yonun parasi EFT / kartla geldiyse 2. yonun surucusu ikisini birden istemez (panel-cari/aav-ortak.kural.php)
#  2) yonetim.php: panel-cari/yonetim.kural.php. YALNIZ 0) ve 1) canlida ise (yoksa misafirden iki kez para istenebilirdi).
#  3) surucu.php, sofor.php: surucu odemeyi isaretleyince kayittaki "Odeme durumu" da degisir. YALNIZ 2) canlida ise.
# Eski kayitlar DEGISMEZ; yeni alan kullanilmayan islerde tutarlar ve Excel ayni kalir. Dosya basina bir kez; isaret ~/.panel-cari-AD-eklendi, yedek ~/yedek-panel-cari-TARIH/AD.php.
# Beklenen metin TAM 1 kez bulunmazsa DOKUNULMAZ. Her durumda cikis 0. Gunluk ~/blog-menu-gunluk.txt.
# Geri alma: yedekteki dosyalari public_html/ altina geri koyun (isaretleri silmeyin). panel-muh, panel-reklam, panel-tel2, panel-saat ve panel-noshow'dan SONRA calisir.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "panel-cari: $1"; echo "$(date '+%F %T') panel-cari: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
for f in panel-partner/degistir.php aav-cari.php panel-cari/aav-ortak.kural.php panel-cari/yonetim.kural.php panel-cari/surucu.kural.php panel-cari/sofor.kural.php; do [ -f "$f" ] || { say "HATA: $f yok; dokunulmadi"; exit 0; }; done
BAK="$HOME/yedek-panel-cari-$(date +%Y%m%d-%H%M%S)-$$"
yama() { # $1 = dosya adi; donus 0 = canlida yamali
  local AD="$1" MARK="$HOME/.panel-cari-$1-eklendi" F="$HOME/public_html/$1.php" K="panel-cari/$1.kural.php" T out rc lint sum
  if [ -f "$MARK" ]; then echo "panel-cari $AD zaten yapildi, atlandi."; return 0; fi
  [ -f "$F" ] && [ ! -L "$F" ] && [ -r "$F" ] && [ -w "$F" ] || { say "HATA: $F yok/okunamiyor/yazilamiyor/symlink; dokunulmadi"; return 1; }
  "$PHP" -l "$F" >/dev/null 2>&1 || { say "HATA: mevcut $AD.php zaten php -l hatasi veriyor; dokunulmadi"; return 1; }
  rm -f "$HOME/.panel-cari-yeni.$AD."* 2>/dev/null; T="$HOME/.panel-cari-yeni.$AD.$$"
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
kitaplik() { # aav-cari.php; donus 0 = canlida guncel
  local F="$HOME/public_html/aav-cari.php" T="$HOME/.panel-cari-yeni.lib.$$"
  if [ -f "$F" ] && cmp -s aav-cari.php "$F"; then return 0; fi
  "$PHP" -l aav-cari.php >/dev/null 2>&1 || { say "HATA: aav-cari.php php -l gecmedi; dokunulmadi"; return 1; }
  if [ -f "$F" ]; then mkdir -p "$BAK" && cp -p "$F" "$BAK/aav-cari.php" || { say "HATA: aav-cari.php yedegi alinamadi; dokunulmadi"; return 1; }; fi
  if cp aav-cari.php "$T" && cmp -s aav-cari.php "$T" && chmod 644 "$T" && mv -f "$T" "$F" && cmp -s aav-cari.php "$F"; then say "aav-cari.php kondu"; return 0; fi
  rm -f "$T"; [ -f "$BAK/aav-cari.php" ] && cp -p "$BAK/aav-cari.php" "$F"; say "HATA: aav-cari.php kopyalanamadi"; return 1
}
kitaplik || { [ -f "$HOME/.panel-cari-yonetim-eklendi" ] || say "yonetim.php'ye dokunulmadi"; exit 0; }
if yama aav-ortak && yama yonetim; then yama surucu; yama sofor; else say "aav-ortak.php ya da yonetim.php yamalanmadigi icin sonraki dosyalara dokunulmadi"; fi
exit 0
