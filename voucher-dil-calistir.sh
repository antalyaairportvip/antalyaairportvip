#!/bin/bash
# Rezervasyon belgesi (PDF + e-posta) misafirin dilinde: pl, nl, uk, ar, fr, cs (sahibin istegi 2026-12-26). TR/EN/DE/RU ciktisi, fiyat, kayit ve paneller DEGISMEZ.
#  1) yeni dosyalar (HER deploy'da, farkliysa): public_html/aav-voucher-dil.php (metinler + Arapca dizim), assets/pdf/dejavu-ar-{map.json,r.ttf,b.ttf}
#  2) rezervasyon.php (bir kez, isaret ~/.voucher-dil-eklendi): voucher-dil/rezervasyon.kural.php; her metin tam 1 kez degilse DOKUNULMAZ; php -l; yedek ~/yedek-voucher-dil-TARIH
# Uygulama "lang":"en" + "bdil":"pl" gonderir: yama yoksa misafir eskisi gibi Ingilizce belge alir. Panele kayit dili eskisi gibi "en" yazilir.
# Geri alma: yedekteki rezervasyon.php'yi public_html'e koyun (isareti silmeyin). Gunluk "voucher-dil:". Her durumda cikis 0.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "voucher-dil: $1"; echo "$(date '+%F %T') voucher-dil: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"; [ -d "$PUB/assets/pdf" ] || { say "HATA: public_html/assets/pdf yok"; exit 0; }
"$PHP" -l voucher-dil/aav-voucher-dil.php >/dev/null 2>&1 || { say "HATA: aav-voucher-dil.php php -l gecmedi; dokunulmadi"; exit 0; }
BAK="$HOME/yedek-voucher-dil-$(date +%Y%m%d-%H%M%S)"
koy() { # kaynak hedef
  if [ -f "$2" ]; then [ "$(cksum < "$1")" = "$(cksum < "$2")" ] && return 0; mkdir -p "$BAK" && cp -p "$2" "$BAK/" || return 1; fi
  t="$2.vd-yeni.$$"; cp "$1" "$t" && chmod 644 "$t" && [ "$(cksum < "$1")" = "$(cksum < "$t")" ] && mv -f "$t" "$2" && [ "$(cksum < "$1")" = "$(cksum < "$2")" ] || { rm -f "$t"; return 1; }
  yeni=$((yeni+1)); }
yeni=0; rm -f "$PUB"/aav-voucher-dil.php.vd-yeni.* "$PUB"/assets/pdf/*.vd-yeni.* "$HOME"/.voucher-dil-yeni.* 2>/dev/null
for f in r.ttf b.ttf map.json; do koy "voucher-dil/pdf/dejavu-ar-$f" "$PUB/assets/pdf/dejavu-ar-$f" || { say "HATA: dejavu-ar-$f konamadi; rezervasyon.php'ye dokunulmadi"; exit 0; }; done
koy voucher-dil/aav-voucher-dil.php "$PUB/aav-voucher-dil.php" || { say "HATA: aav-voucher-dil.php konamadi; rezervasyon.php'ye dokunulmadi"; exit 0; }
[ $yeni -gt 0 ] && say "$yeni dosya kondu"
MARK="$HOME/.voucher-dil-eklendi"; F="$PUB/rezervasyon.php"; T="$HOME/.voucher-dil-yeni.$$"
[ -f "$MARK" ] && { echo "voucher-dil: rezervasyon.php zaten yapildi, atlandi."; exit 0; }
[ -f "$F" ] && [ ! -L "$F" ] && [ -r "$F" ] && [ -w "$F" ] || { say "HATA: rezervasyon.php yok/yazilamiyor; dokunulmadi"; exit 0; }
"$PHP" -l "$F" >/dev/null 2>&1 || { say "HATA: mevcut rezervasyon.php php -l hatasi veriyor; dokunulmadi"; exit 0; }
out=$("$PHP" panel-pb/degistir.php voucher-dil/rezervasyon.kural.php "$F" "$T" 2>&1); rc=$?
if [ $rc -eq 1 ]; then rm -f "$T"; date > "$MARK"; say "rezervasyon.php zaten yamali; isaret kondu"; exit 0; fi
[ $rc -eq 0 ] && [ -s "$T" ] || { rm -f "$T"; say "HATA: yama uygulanamadi ($out); rezervasyon.php'ye dokunulmadi"; exit 0; }
"$PHP" -l "$T" >/dev/null 2>&1 || { rm -f "$T"; say "HATA: yeni rezervasyon.php php -l gecmedi; dokunulmadi"; exit 0; }
mkdir -p "$BAK" && cp -p "$F" "$BAK/rezervasyon.php" && [ "$(cksum < "$F")" = "$(cksum < "$BAK/rezervasyon.php")" ] || { rm -f "$T"; say "HATA: yedek alinamadi; dokunulmadi"; exit 0; }
chmod "$(stat -c %a "$F")" "$T" 2>/dev/null; sum=$(cksum < "$T")
if { mv -f "$T" "$F" || cp "$T" "$F"; } && [ "$(cksum < "$F")" = "$sum" ] && "$PHP" -l "$F" >/dev/null 2>&1; then
  rm -f "$T"; date > "$MARK"; say "TAMAM: rezervasyon.php yamalandi, php -l temiz (yedek: $BAK/rezervasyon.php)"; exit 0; fi
cp -p "$BAK/rezervasyon.php" "$F"; rm -f "$T"; say "HATA: yerine koyma dogrulanamadi; yedek geri kondu"
exit 0
