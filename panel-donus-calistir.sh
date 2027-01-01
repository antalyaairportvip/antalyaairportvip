#!/bin/bash
# "Donus ekle" + "Arac hazir" (sahibin istegi 2027-01-01).
#  0) aav-hazir.php, aav-donus.php (yeni kutuphaneler) -> public_html (her deploy'da; php -l temizse ve degistiyse). Ikisi konmadan hicbir panele dokunulmaz.
#  1) sofor.php, surucu.php: "Misafir alindi"nin ustunde "Arac hazir" dugmesi (kayda yalniz hazir_zaman + hazir_kim yazilir; durum ve odeme degismez)
#  2) yonetim.php: biten tek yon iste "Donus ekle" (?a=donus; yalniz tarih ve saat, YENI kayit acilir, eski kayit degismez) + listede "Arac hazir 13:42" isareti
# VIP uygulamasindaki isaret ve bildirim aav-isler.php + isler.php ile gider (aav-hazir.php yoksa kendiliginden susar). Form, fiyat, muhasebe, Excel DEGISMEZ.
# Dosya basina bir kez; isaret ~/.panel-donus-AD-eklendi, yedek ~/yedek-panel-donus-TARIH/AD.php. Beklenen metin TAM 1 kez bulunmazsa DOKUNULMAZ. Her durumda cikis 0. Gunluk ~/blog-menu-gunluk.txt.
# Geri alma: yedekteki dosyayi public_html/ altina geri koyun (isaretleri silmeyin); aav-hazir.php ve aav-donus.php yerinde kalabilir, acilmis donus kayitlari siradan kayittir.
# panel-takas'tan SONRA, vip-mesaj'dan ONCE calisir.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "panel-donus: $1"; echo "$(date '+%F %T') panel-donus: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
for f in panel-partner/degistir.php aav-hazir.php aav-donus.php panel-donus/yonetim.kural.php panel-donus/sofor.kural.php panel-donus/surucu.kural.php; do [ -f "$f" ] || { say "HATA: $f yok; dokunulmadi"; exit 0; }; done
BAK="$HOME/yedek-panel-donus-$(date +%Y%m%d-%H%M%S)-$$"
yama() { # $1 = dosya adi; donus 0 = canlida yamali
  local AD="$1" MARK="$HOME/.panel-donus-$1-eklendi" F="$HOME/public_html/$1.php" K="panel-donus/$1.kural.php" T out rc lint sum
  if [ -f "$MARK" ]; then echo "panel-donus $AD zaten yapildi, atlandi."
    grep -q 'aav-hazir.php' "$F" 2>/dev/null || say "UYARI: canli $AD.php'de panel-donus yamasi yok (geri alinmis); dokunulmadi"; return 0; fi
  [ -f "$F" ] && [ ! -L "$F" ] && [ -r "$F" ] && [ -w "$F" ] || { say "HATA: $F yok/okunamiyor/yazilamiyor/symlink; dokunulmadi"; return 1; }
  "$PHP" -l "$F" >/dev/null 2>&1 || { say "HATA: mevcut $AD.php zaten php -l hatasi veriyor; dokunulmadi"; return 1; }
  rm -f "$HOME/.panel-donus-yeni.$AD."* 2>/dev/null; T="$HOME/.panel-donus-yeni.$AD.$$"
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
kitaplik() { # $1 = dosya; donus 0 = canlida guncel
  local L="$1" F="$HOME/public_html/$1" T="$HOME/.panel-donus-yeni.lib.$$"
  if [ -f "$F" ] && cmp -s "$L" "$F"; then return 0; fi
  "$PHP" -l "$L" >/dev/null 2>&1 || { say "HATA: $L php -l gecmedi; dokunulmadi"; return 1; }
  if [ -f "$F" ]; then mkdir -p "$BAK" && cp -p "$F" "$BAK/$L" || { say "HATA: $L yedegi alinamadi; dokunulmadi"; return 1; }; fi
  if cp "$L" "$T" && cmp -s "$L" "$T" && chmod 644 "$T" && mv -f "$T" "$F" && cmp -s "$L" "$F"; then say "$L kondu"; return 0; fi
  rm -f "$T"; [ -f "$BAK/$L" ] && ! cmp -s "$BAK/$L" "$F" && cp -p "$BAK/$L" "$F"; say "HATA: $L kopyalanamadi"; return 1
}
kitaplik aav-hazir.php && kitaplik aav-donus.php || { say "panellere dokunulmadi"; exit 0; }
yama sofor; yama surucu; yama yonetim
exit 0
