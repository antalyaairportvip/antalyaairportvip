#!/bin/bash
# Mobil uygulama (/app/) yukleme sayaci: app/app.js'e sayac blogu eklenir (app-sayac/sayac-blok.txt), app/sw.js onbellek surumu +1.
# Blok, "function standalone(){...}" satirinin (dosyada TAM 1 KEZ olmali) hemen arkasina yeni satirlar olarak eklenir; baska yere dokunmaz.
# Uygulama yuklu olarak acildiginda say.php'ye isimsiz "+1" gider (ilk acilis = yukleme, gunun ilk acilisi = aktif cihaz).
# Yeni icerik gecici dosyada head -c / printf / cat / tail -c ile kurulur, dogrulanir (bayt farki, oncesi/sonrasi orijinalle ayni, blok 1 kez),
# yedeklenir (~/yedek-app-sayac-TARIH), izinler korunur, mv ile yerine konur. Here-document / process substitution / perl / TMPDIR KULLANMAZ.
# Kullanim: app-sayac-ekle.sh <site_koku> <sayac-blok.txt>   Cikis: 0 = tamam (ya da zaten ekli); 2 = hata; 3 = on kosul yok (dokunulmadi)
# Geri alma: ~/yedek-app-sayac-TARIH altindaki app.js ve sw.js'i public_html/app/ altina geri koyun (sw.js surumunu yine +1 yapin).
ROOT="${1:?site koku gerekli}"; ROOT="${ROOT%/}"; BLK="${2:?blok dosyasi gerekli}"
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
BAK="$HOME/yedek-app-sayac-$(date +%Y%m%d-%H%M%S)"
A="$ROOT/app/app.js"; W="$ROOT/app/sw.js"
ANK='function standalone(){return(window.matchMedia&&matchMedia("(display-mode: standalone)").matches)||navigator.standalone===true}'
ISARET='/* app-sayac v1: yuklu uygulama sayaci (isimsiz) */'
same() { if command -v cmp >/dev/null 2>&1; then cmp -s "$1" "$2"; else [ "$(cksum < "$1")" = "$(cksum < "$2")" ]; fi; }
bytes() { wc -c < "$1" | tr -d ' '; }
kac() { grep -oF -- "$1" "$2" 2>/dev/null | wc -l | tr -d ' '; }
say() { echo "$1"; echo "$(date '+%F %T') app-sayac: $1" >> "$LOG" 2>/dev/null; }
blok_ok() { local j n; [ "$(kac "$ISARET" "$1")" = 1 ] || return 1; j=$(grep -boF -- "$ANK" "$1" | head -n 1 | cut -d: -f1); [ -n "$j" ] || return 1
  n=$(bytes "$BLK"); tail -c +"$((j + ${#ANK} + 2))" "$1" | head -c "$n" > "$1.sy-k.$$"; same "$1.sy-k.$$" "$BLK"; local r=$?; rm -f "$1.sy-k.$$"; return $r; }
rm -f "$ROOT"/app/*.sy-yeni.* "$ROOT"/app/*.sy-k.* 2>/dev/null
[ -s "$BLK" ] || { say "HATA: blok dosyasi yok ($BLK); dokunulmadi"; exit 3; }
for f in "$A" "$W"; do [ -f "$f" ] && [ ! -L "$f" ] && [ -r "$f" ] && [ -w "$f" ] || { say "HATA: $f yok/okunamiyor/yazilamiyor/symlink; dokunulmadi"; exit 3; }; done
[ -f "$ROOT/app/say.php" ] || { say "HATA: app/say.php yok (once kopyalanmali); dokunulmadi"; exit 3; }
if blok_ok "$A"; then say "app.js'te sayac zaten var; dokunulmadi"; exit 0; fi
[ "$(kac "$ISARET" "$A")" = 0 ] || { say "HATA: app.js'te yarim/farkli sayac blogu var; elle incelenmeli"; exit 3; }
[ "$(kac "$ANK" "$A")" = 1 ] || { say "HATA: app.js'te standalone() satiri tam 1 kez degil; dokunulmadi"; exit 3; }
V=$(grep -oE 'var SHELL = "aav-shell-v[0-9]+";' "$W"); [ "$(printf '%s\n' "$V" | grep -c .)" = 1 ] || { say "HATA: sw.js'te SHELL surumu tam 1 kez bulunamadi; dokunulmadi"; exit 3; }
N=${V#*aav-shell-v}; N=${N%%\"*}; V2="var SHELL = \"aav-shell-v$((N + 1))\";"
# app.js
j=$(grep -boF -- "$ANK" "$A" | head -n 1 | cut -d: -f1); k=$((j + ${#ANK}))
TA="$A.sy-yeni.$$"; { head -c "$k" "$A"; printf '\n'; cat "$BLK"; tail -c +"$((k + 1))" "$A"; } > "$TA"
why=""
if [ "$(bytes "$TA")" != "$(( $(bytes "$A") + 1 + $(bytes "$BLK") ))" ]; then why="app.js bayt farki"
elif ! { head -c "$k" "$TA" > "$TA.a" && head -c "$k" "$A" > "$TA.b" && same "$TA.a" "$TA.b"; }; then why="app.js oncesi farkli"
elif ! { r=$(( $(bytes "$A") - k )); tail -c "$r" "$TA" > "$TA.a" && tail -c "$r" "$A" > "$TA.b" && same "$TA.a" "$TA.b"; }; then why="app.js sonrasi farkli"
elif ! blok_ok "$TA"; then why="app.js blok dogrulanamadi"; fi
rm -f "$TA.a" "$TA.b"
# sw.js
TW="$W.sy-yeni.$$"; sed "s/$V/$V2/" "$W" > "$TW"
if [ -z "$why" ]; then
  if [ "$(kac "$V2" "$TW")" != 1 ] || [ "$(kac "$V" "$TW")" != 0 ] || [ "$(diff "$W" "$TW" | grep -c '^[<>]')" != 2 ]; then why="sw.js surum degisimi dogrulanamadi"; fi
fi
[ -z "$why" ] || { rm -f "$TA" "$TW"; say "HATA: $why; dokunulmadi"; exit 2; }
mkdir -p "$BAK" && cp -p "$A" "$BAK/app.js" && cp -p "$W" "$BAK/sw.js" && same "$A" "$BAK/app.js" && same "$W" "$BAK/sw.js" || { rm -f "$TA" "$TW"; say "HATA: yedek alinamadi; dokunulmadi"; exit 2; }
chmod "$(stat -c %a "$A")" "$TA" 2>/dev/null; chmod "$(stat -c %a "$W")" "$TW" 2>/dev/null
sa=$(cksum < "$TA"); sw=$(cksum < "$TW")
if mv -f "$TA" "$A" && [ "$(cksum < "$A")" = "$sa" ] && mv -f "$TW" "$W" && [ "$(cksum < "$W")" = "$sw" ]; then
  say "sayac eklendi; sw.js aav-shell-v$N -> v$((N + 1)) (yedek: $BAK)"; exit 0; fi
say "HATA: mv sonrasi dogrulama basarisiz, yedekler geri konuyor"; cp -p "$BAK/app.js" "$A"; cp -p "$BAK/sw.js" "$W"; rm -f "$TA" "$TW"; exit 2
