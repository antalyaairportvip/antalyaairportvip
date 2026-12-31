#!/bin/bash
# VIP uygulamasindaki (/isler.php) "Onay" ve "Tur" dugmelerinin metni (sahibin istegi 2026-12-31): canli yonetim.php'deki mesaj islevleri aynen public_html/aav-mesaj.php dosyasina alinir.
# HER deploy'da; yonetim.php'yi degistiren TUM betiklerden SONRA. yonetim.php yalniz OKUNUR. Yeni dosya php -l ve deneme mesajindan gecmezse eskisi kalir (hic yoksa dugmeler "panelden gonderin" der).
# Her durumda cikis 0. Gunluk ~/blog-menu-gunluk.txt ("vip-mesaj:"). Geri alma: bu satiri .cpanel.yml'den kaldirin, public_html/aav-mesaj.php'yi silin.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "vip-mesaj: $1"; echo "$(date '+%F %T') vip-mesaj: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"; F="$PUB/aav-mesaj.php"; T="$HOME/.vip-mesaj-yeni.$$.php"
rm -f "$HOME"/.vip-mesaj-yeni.*.php 2>/dev/null
out=$("$PHP" vip-mesaj/cikar.php "$PUB/yonetim.php" "$T" 2>&1) && [ -s "$T" ] || { rm -f "$T"; say "$(printf '%s' "$out" | head -c 300); aav-mesaj.php'ye dokunulmadi"; exit 0; }
ad="$out"
"$PHP" -l "$T" >/dev/null 2>&1 || { rm -f "$T"; say "HATA: cikan dosya php -l gecmedi; dokunulmadi"; exit 0; }
out=$("$PHP" vip-mesaj/cikar.php dene "$PUB" "$T" 2>&1) || { rm -f "$T"; say "HATA: deneme mesaji olusmadi ($(printf '%s' "$out" | tr '\n' ' ' | head -c 300)); dokunulmadi"; exit 0; }
if cmp -s "$T" "$F"; then rm -f "$T"; say "zaten guncel"; exit 0; fi
sum=$(cksum < "$T"); chmod 644 "$T"
{ mv -f "$T" "$F" || cp "$T" "$F"; } && [ "$(cksum < "$F")" = "$sum" ] && say "tamam: aav-mesaj.php kondu ($ad)" || say "HATA: aav-mesaj.php yazilamadi"
rm -f "$T"
exit 0
