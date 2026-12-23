#!/bin/bash
# Adds a block ONCE to the end of public_html/.htaccess so browsers check for a fresh copy of every HTML page
# (owner's request 2026-12-24). The block is backed up, idempotent and written atomically.
# Why: HTML pages had no Cache-Control, so browsers kept the old page for hours after a deploy.
# "no-cache" means the browser keeps its copy but asks the server each time (Last-Modified -> 304),
# so pages stay fast. No redirect, no URL change, no effect on indexing. Only *.html / *.htm files.
# Existing rules are untouched; only a marked block is appended to the end of the file.
# Undo: put the backup back, or delete everything between "# BEGIN html-onbellek" and "# END html-onbellek".
# Exit: 0 = block is in the file (newly added or already there); 1 = not added
export LC_ALL=C
PUB="${1:-$HOME/public_html}"; HT="$PUB/.htaccess"; LOG="$HOME/blog-menu-gunluk.txt"
say(){ echo "$1"; echo "$(date '+%F %T') html-onbellek: $1" >> "$LOG" 2>/dev/null; }
R1='Header set Cache-Control "no-cache"'
[ -f "$HT" ] || { say ".htaccess bulunamadi, atlandi (dokunulmadi)"; exit 1; }
[ -L "$HT" ] && { say ".htaccess symlink, atlandi (dokunulmadi)"; exit 1; }
if grep -qF "# BEGIN html-onbellek" "$HT"; then
  if grep -qF "$R1" "$HT" && grep -qF "# END html-onbellek" "$HT"; then say "zaten ekli"; exit 0; fi
  say "HATA: yarim html-onbellek blogu var, elle incelenmeli (dokunulmadi)"; exit 1
fi
# HTML already has an Expires rule: do not add a second one (they would conflict)
if grep -qiE '^[[:space:]]*(ExpiresByType[[:space:]]+text/html|ExpiresDefault)' "$HT"; then
  say "HATA: .htaccess'te HTML icin mevcut onbellek kurali var, elle incelenmeli (dokunulmadi)"; exit 1
fi
B="$HOME/yedek-htaccess-onbellek-$(date +%Y%m%d-%H%M%S)"; mkdir -p "$B" && cp -p "$HT" "$B/.htaccess" && cmp -s "$HT" "$B/.htaccess" || { say "HATA: yedek alinamadi, atlandi"; exit 1; }
T="$HT.onbellek-yeni.$$"; cp -p "$HT" "$T" && cmp -s "$HT" "$T" || { rm -f "$T"; say "HATA: gecici dosya olusmadi"; exit 1; }
BLK=$'\n# BEGIN html-onbellek\n<IfModule mod_headers.c>\n<FilesMatch "\\.html?$">\n'"$R1"$'\n</FilesMatch>\n</IfModule>\n# END html-onbellek\n'
printf '%s' "$BLK" >> "$T"
o=$(wc -c < "$HT"); n=$(wc -c < "$T")
if [ "$n" -eq $((o + ${#BLK})) ] && grep -qF "$R1" "$T" && grep -qF "# END html-onbellek" "$T" && head -c "$o" "$T" | cmp -s - "$HT"; then
  s=$(cksum < "$T")
  if mv -f "$T" "$HT" && [ "$(cksum < "$HT")" = "$s" ]; then say "eklendi (yedek: $B)"; exit 0; fi
  say "HATA: mv sonrasi dogrulama basarisiz, yedek geri konuyor"; cp -p "$B/.htaccess" "$HT"; exit 1
fi
rm -f "$T"; say "HATA: yazma kontrolu basarisiz, dokunulmadi"; exit 1
