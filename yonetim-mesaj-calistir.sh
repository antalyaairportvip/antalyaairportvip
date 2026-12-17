#!/bin/bash
# yonetim.php "Onay" WhatsApp mesaji: tarih ve alinis saati ayri satirda ve kalin (sahibin istegi 2026-12-17).
# yonetim-mesaj/yama.php YALNIZCA iki degisiklik yapar: $O dizisine her dil icin 'tr1'/'sa1' anahtarlari; $bac dongusundeki iki satir -> uc satir.
# Gecici dosya public_html DISINDA (~/.yonetim-mesaj-yeni.PID) kurulur, "php -l" ile denetlenir, yedek ~/yedek-yonetim-mesaj-TARIH/yonetim.php,
# izinler korunur, yerine konur, yerinde yeniden "php -l". Beklenen yapi bulunmazsa ya da php yoksa DOKUNULMAZ.
# YALNIZCA BIR KEZ basariyla calisir: isaret ~/.yonetim-mesaj-eklendi. Her durumda cikis 0. Gunluk: ~/blog-menu-gunluk.txt
# Geri alma: ~/yedek-yonetim-mesaj-TARIH/yonetim.php dosyasini public_html/ altina geri koyun.
MARK="$HOME/.yonetim-mesaj-eklendi"; F="$HOME/public_html/yonetim.php"; LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "yonetim-mesaj: $1"; echo "$(date '+%F %T') yonetim-mesaj: $1" >> "$LOG" 2>/dev/null; }
if [ -f "$MARK" ]; then echo "yonetim-mesaj zaten yapildi, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
[ -f "$F" ] && [ ! -L "$F" ] && [ -r "$F" ] && [ -w "$F" ] || { say "HATA: $F yok/okunamiyor/yazilamiyor/symlink; dokunulmadi"; exit 0; }
"$PHP" -l "$F" >/dev/null 2>&1 || { say "HATA: mevcut yonetim.php zaten php -l hatasi veriyor; dokunulmadi"; exit 0; }
T="$HOME/.yonetim-mesaj-yeni.$$"; rm -f "$HOME"/.yonetim-mesaj-yeni.* 2>/dev/null
out=$("$PHP" yonetim-mesaj/yama.php "$F" "$T" 2>&1); rc=$?
if [ $rc -eq 1 ]; then date > "$MARK"; say "zaten yamali; isaret kondu"; rm -f "$T"; exit 0; fi
[ $rc -eq 0 ] && [ -s "$T" ] || { rm -f "$T"; say "HATA: yama uygulanamadi ($out); dokunulmadi"; exit 0; }
lint=$("$PHP" -l "$T" 2>&1) || { rm -f "$T"; say "HATA: yeni dosya php -l gecmedi ($lint); dokunulmadi"; exit 0; }
BAK="$HOME/yedek-yonetim-mesaj-$(date +%Y%m%d-%H%M%S)"
mkdir -p "$BAK" && cp -p "$F" "$BAK/yonetim.php" && cmp -s "$F" "$BAK/yonetim.php" || { rm -f "$T"; say "HATA: yedek alinamadi; dokunulmadi"; exit 0; }
chmod "$(stat -c %a "$F")" "$T" 2>/dev/null; sum=$(cksum < "$T")
if { mv -f "$T" "$F" || cp "$T" "$F"; } && [ "$(cksum < "$F")" = "$sum" ] && "$PHP" -l "$F" >/dev/null 2>&1; then
  rm -f "$T"; date > "$MARK"; say "tamam: tarih ve alinis saati ayri satir, kalin; php -l temiz (yedek: $BAK)"; exit 0; fi
cp -p "$BAK/yonetim.php" "$F"; rm -f "$T"; say "HATA: yerine koyma dogrulanamadi; yedek geri kondu"; exit 0
