#!/bin/bash
# Rezervasyon belgesi Romence de olur (sahibin istegi 2026-12-28): rezervasyon.php belge dilini artik aav-voucher-dil.php'deki dillerden secer (2 metin; voucher-dil/dil-listesi.kural.php).
# Bir kez (isaret ~/.belge-dil-eklendi), voucher-dil-calistir.sh'den SONRA. Her metin tam 1 kez degilse DOKUNULMAZ; php -l; yedek ~/yedek-belge-dil-TARIH. Yama yoksa misafir Ingilizce belge alir.
# Fiyat, kayit, paneller, TR/EN/DE/RU belgeler DEGISMEZ. Geri alma: yedekteki rezervasyon.php'yi public_html'e koyun (isareti silmeyin). Gunluk "belge-dil:". Her durumda cikis 0.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "belge-dil: $1"; echo "$(date '+%F %T') belge-dil: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
MARK="$HOME/.belge-dil-eklendi"; F="$HOME/public_html/rezervasyon.php"; T="$HOME/.belge-dil-yeni.$$"; rm -f "$HOME"/.belge-dil-yeni.* 2>/dev/null
[ -f "$MARK" ] && { echo "belge-dil: zaten yapildi, atlandi."; exit 0; }
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
[ -f "$F" ] && [ ! -L "$F" ] && [ -r "$F" ] && [ -w "$F" ] || { say "HATA: rezervasyon.php yok/yazilamiyor; dokunulmadi"; exit 0; }
"$PHP" -l "$F" >/dev/null 2>&1 || { say "HATA: mevcut rezervasyon.php php -l hatasi veriyor; dokunulmadi"; exit 0; }
out=$("$PHP" panel-pb/degistir.php voucher-dil/dil-listesi.kural.php "$F" "$T" 2>&1); rc=$?
if [ $rc -eq 1 ]; then rm -f "$T"; date > "$MARK"; say "rezervasyon.php zaten yamali; isaret kondu"; exit 0; fi
[ $rc -eq 0 ] && [ -s "$T" ] || { rm -f "$T"; say "HATA: yama uygulanamadi ($out); dokunulmadi"; exit 0; }
"$PHP" -l "$T" >/dev/null 2>&1 || { rm -f "$T"; say "HATA: yeni rezervasyon.php php -l gecmedi; dokunulmadi"; exit 0; }
BAK="$HOME/yedek-belge-dil-$(date +%Y%m%d-%H%M%S)"
mkdir -p "$BAK" && cp -p "$F" "$BAK/rezervasyon.php" && [ "$(cksum < "$F")" = "$(cksum < "$BAK/rezervasyon.php")" ] || { rm -f "$T"; say "HATA: yedek alinamadi; dokunulmadi"; exit 0; }
chmod "$(stat -c %a "$F")" "$T" 2>/dev/null; sum=$(cksum < "$T")
if { mv -f "$T" "$F" || cp "$T" "$F"; } && [ "$(cksum < "$F")" = "$sum" ] && "$PHP" -l "$F" >/dev/null 2>&1; then
  rm -f "$T"; date > "$MARK"; say "TAMAM: rezervasyon.php yamalandi, php -l temiz (yedek: $BAK/rezervasyon.php)"; exit 0; fi
cp -p "$BAK/rezervasyon.php" "$F"; rm -f "$T"; say "HATA: yerine koyma dogrulanamadi; yedek geri kondu"
exit 0
