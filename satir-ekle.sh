#!/bin/bash
# Genel yardimci: <dosya> icinde TAM 1 KEZ gecen <capa> metninin hemen arkasina yeni satir + <blok> ekler. Baska yere dokunmaz.
# Istege bagli 4. arguman "sw": ayni klasordeki sw.js'te 'var SHELL = "aav-shell-vN";' surumunu +1 yapar (yalnizca /app/ icin).
# Yeni icerik gecici dosyada head -c / printf / cat / tail -c ile kurulur ve dogrulanir (bayt farki, oncesi/sonrasi orijinalle ayni,
# blok 1 kez); yedek ~/<yedek_adi>-TARIH altina alinir, izinler korunur, mv ile yerine konur, diskte dogrulanir.
# Here-document / process substitution / perl / TMPDIR KULLANMAZ.
# Kullanim: satir-ekle.sh <dosya> <capa_dosyasi> <blok_dosyasi> <yedek_adi> [sw]
# Cikis: 0 = eklendi ya da zaten ekli; 2 = hata (dokunulmadi ya da yedekten geri konuldu); 3 = on kosul yok (dokunulmadi)
F="${1:?dosya gerekli}"; CAPA_D="${2:?capa dosyasi gerekli}"; BLK="${3:?blok dosyasi gerekli}"; AD="${4:?yedek adi gerekli}"; SW="$5"
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
BAK="$HOME/$AD-$(date +%Y%m%d-%H%M%S)"
W="$(dirname "$F")/sw.js"
same() { if command -v cmp >/dev/null 2>&1; then cmp -s "$1" "$2"; else [ "$(cksum < "$1")" = "$(cksum < "$2")" ]; fi; }
bytes() { wc -c < "$1" | tr -d ' '; }
kac() { grep -oF -- "$1" "$2" 2>/dev/null | wc -l | tr -d ' '; }
say() { echo "$AD: $1"; echo "$(date '+%F %T') $AD: $1" >> "$LOG" 2>/dev/null; }
[ -s "$CAPA_D" ] && [ -s "$BLK" ] || { say "HATA: capa/blok dosyasi yok; dokunulmadi"; exit 3; }
CAPA=$(cat "$CAPA_D"); B1=$(head -n 1 "$BLK")
blok_ok() { local j n r; j=$(grep -boF -- "$CAPA" "$1" | head -n 1 | cut -d: -f1); [ -n "$j" ] || return 1
  n=$(bytes "$BLK"); tail -c +"$((j + ${#CAPA} + 2))" "$1" | head -c "$n" > "$1.se-k.$$"; same "$1.se-k.$$" "$BLK"; r=$?; rm -f "$1.se-k.$$"; return $r; }
rm -f "$F".se-yeni.* "$F".se-k.* "$W".se-yeni.* 2>/dev/null
[ -f "$F" ] && [ ! -L "$F" ] && [ -r "$F" ] && [ -w "$F" ] || { say "HATA: $F yok/okunamiyor/yazilamiyor/symlink; dokunulmadi"; exit 3; }
if [ "$(kac "$B1" "$F")" != 0 ]; then
  if [ "$(kac "$B1" "$F")" = 1 ] && blok_ok "$F"; then say "blok zaten var; dokunulmadi"; exit 0; fi
  say "HATA: $F icinde yarim/farkli blok var; elle incelenmeli"; exit 3; fi
[ "$(kac "$CAPA" "$F")" = 1 ] || { say "HATA: capa satiri $F icinde tam 1 kez degil; dokunulmadi"; exit 3; }
if [ "$SW" = sw ]; then
  [ -f "$W" ] && [ ! -L "$W" ] && [ -w "$W" ] || { say "HATA: $W yok/yazilamiyor; dokunulmadi"; exit 3; }
  V=$(grep -oE 'var SHELL = "aav-shell-v[0-9]+";' "$W"); [ "$(printf '%s\n' "$V" | grep -c .)" = 1 ] || { say "HATA: sw.js'te SHELL surumu tam 1 kez yok; dokunulmadi"; exit 3; }
  N=${V#*aav-shell-v}; N=${N%%\"*}; V2="var SHELL = \"aav-shell-v$((N + 1))\";"
fi
j=$(grep -boF -- "$CAPA" "$F" | head -n 1 | cut -d: -f1); k=$((j + ${#CAPA}))
T="$F.se-yeni.$$"; { head -c "$k" "$F"; printf '\n'; cat "$BLK"; tail -c +"$((k + 1))" "$F"; } > "$T"
why=""
if [ "$(bytes "$T")" != "$(( $(bytes "$F") + 1 + $(bytes "$BLK") ))" ]; then why="bayt farki"
elif ! { head -c "$k" "$T" > "$T.a" && head -c "$k" "$F" > "$T.b" && same "$T.a" "$T.b"; }; then why="oncesi farkli"
elif ! { r=$(( $(bytes "$F") - k )); tail -c "$r" "$T" > "$T.a" && tail -c "$r" "$F" > "$T.b" && same "$T.a" "$T.b"; }; then why="sonrasi farkli"
elif ! blok_ok "$T"; then why="blok dogrulanamadi"; fi
rm -f "$T.a" "$T.b"
if [ -z "$why" ] && [ "$SW" = sw ]; then
  TW="$W.se-yeni.$$"; sed "s/$V/$V2/" "$W" > "$TW"
  if [ "$(kac "$V2" "$TW")" != 1 ] || [ "$(kac "$V" "$TW")" != 0 ] || [ "$(diff "$W" "$TW" | grep -c '^[<>]')" != 2 ]; then why="sw.js surum degisimi dogrulanamadi"; fi
fi
[ -z "$why" ] || { rm -f "$T" "$TW"; say "HATA: $why; dokunulmadi"; exit 2; }
mkdir -p "$BAK" && cp -p "$F" "$BAK/" && same "$F" "$BAK/$(basename "$F")" || { rm -f "$T" "$TW"; say "HATA: yedek alinamadi; dokunulmadi"; exit 2; }
if [ "$SW" = sw ]; then cp -p "$W" "$BAK/" && same "$W" "$BAK/sw.js" || { rm -f "$T" "$TW"; say "HATA: sw.js yedegi alinamadi; dokunulmadi"; exit 2; }; fi
chmod "$(stat -c %a "$F")" "$T" 2>/dev/null; s1=$(cksum < "$T")
if [ "$SW" = sw ]; then chmod "$(stat -c %a "$W")" "$TW" 2>/dev/null; s2=$(cksum < "$TW"); fi
if mv -f "$T" "$F" && [ "$(cksum < "$F")" = "$s1" ]; then
  if [ "$SW" != sw ]; then say "eklendi: $F (yedek: $BAK)"; exit 0; fi
  if mv -f "$TW" "$W" && [ "$(cksum < "$W")" = "$s2" ]; then say "eklendi: $F; sw.js aav-shell-v$N -> v$((N + 1)) (yedek: $BAK)"; exit 0; fi
fi
say "HATA: mv sonrasi dogrulama basarisiz, yedekler geri konuyor"; cp -p "$BAK/$(basename "$F")" "$F"; [ "$SW" = sw ] && cp -p "$BAK/sw.js" "$W"; rm -f "$T" "$TW"; exit 2
