#!/bin/bash
# public_html/.htaccess dosyasina ErrorDocument 404 satirini BIR KEZ ekler (yedekli, idempotent, atomik).
# Mevcut kurallara dokunmaz; yalnizca dosyanin sonuna isaretli bir blok ekler.
# Geri alma: yedegi geri koyun veya "# BEGIN custom-404" ile "# END custom-404" arasini silin.
PUB="${1:-$HOME/public_html}"; HT="$PUB/.htaccess"; LOG="$HOME/blog-menu-gunluk.txt"
say(){ echo "$1"; echo "$(date '+%F %T') hata404: $1" >> "$LOG" 2>/dev/null; }
[ -f "$PUB/404.html" ] || { say "404.html yok, atlandi"; exit 1; }
[ -f "$HT" ] || { say ".htaccess bulunamadi, atlandi (dokunulmadi)"; exit 1; }
if grep -qF "# BEGIN custom-404" "$HT"; then say "zaten ekli"; exit 0; fi
if grep -qiE '^[[:space:]]*ErrorDocument[[:space:]]+404' "$HT"; then say "mevcut ErrorDocument 404 var, elle incelenmeli (dokunulmadi)"; exit 1; fi
B="$HOME/yedek-htaccess-$(date +%Y%m%d-%H%M%S)"; mkdir -p "$B" && cp -p "$HT" "$B/.htaccess" || { say "yedek alinamadi, atlandi"; exit 1; }
T="$HT.yeni"; cp -p "$HT" "$T" || { say "gecici dosya olusmadi"; exit 1; }
printf '\n# BEGIN custom-404\nErrorDocument 404 /404.html\n# END custom-404\n' >> "$T"
if grep -qF "ErrorDocument 404 /404.html" "$T" && [ "$(wc -c < "$T")" -gt "$(wc -c < "$HT")" ]; then mv "$T" "$HT" && say "eklendi (yedek: $B)"; else rm -f "$T"; say "yazma kontrolu basarisiz, dokunulmadi"; exit 1; fi
