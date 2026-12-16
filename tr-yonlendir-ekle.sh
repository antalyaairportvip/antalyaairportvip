#!/bin/bash
# public_html/.htaccess dosyasina /tr ve /tr/ (ve /tr/index.html) adreslerini ana sayfaya (/) 301 ile yonlendiren blogu BIR KEZ ekler
# (yedekli, idempotent, atomik). Turkce icerik kok dizinde (/); /tr klasoru yok, bu adresler bugun 404 veriyor.
# Yalnizca TAM yol eslesir (^tr/?$ ve ^tr/index.html$, buyuk/kucuk harf duyarsiz); /transfer..., /turlar/, /tr-... gibi adreslere DOKUNMAZ.
# Sorgu dizesi (?utm=...) korunur. Mevcut kurallara dokunmaz; yalnizca dosyanin sonuna isaretli bir blok ekler.
# Geri alma: yedegi geri koyun veya "# BEGIN tr-yonlendir" ile "# END tr-yonlendir" arasini silin.
# Cikis: 0 = blok dosyada (yeni eklendi ya da zaten vardi); 1 = eklenmedi
PUB="${1:-$HOME/public_html}"; HT="$PUB/.htaccess"; LOG="$HOME/blog-menu-gunluk.txt"
say(){ echo "$1"; echo "$(date '+%F %T') tr-yonlendir: $1" >> "$LOG" 2>/dev/null; }
R1='RewriteRule ^tr/?$ / [R=301,L,NC]'
R2='RewriteRule ^tr/index\.html$ / [R=301,L,NC]'
[ -f "$HT" ] || { say ".htaccess bulunamadi, atlandi (dokunulmadi)"; exit 1; }
[ -L "$HT" ] && { say ".htaccess symlink, atlandi (dokunulmadi)"; exit 1; }
if grep -qF "# BEGIN tr-yonlendir" "$HT"; then
  if grep -qF "$R1" "$HT" && grep -qF "# END tr-yonlendir" "$HT"; then say "zaten ekli"; exit 0; fi
  say "yarim tr-yonlendir blogu var, elle incelenmeli (dokunulmadi)"; exit 1
fi
if [ -e "$PUB/tr" ]; then say "$PUB/tr mevcut (klasor/dosya), yonlendirme eklenmedi (dokunulmadi)"; exit 1; fi
# yalnizca GERCEK bir /tr kurali (^tr, ^/tr, ^(tr) ardindan / ? $ bosluk \ ya da satir sonu; Redirect /tr); ^transfer, ^turlar, ^tr-x ESLESMEZ
TRRE='^[[:space:]]*(Rewrite(Rule|Cond)|Redirect(Match|Permanent)?)[[:space:]].*(\^\(?/?tr\)?([/?$[:space:]]|\\|$)|[[:space:]]/tr([/?[:space:]]|$))'
if grep -qiE "$TRRE" "$HT"; then say "mevcut /tr kurali var, elle incelenmeli (dokunulmadi)"; exit 1; fi
B="$HOME/yedek-htaccess-tr-$(date +%Y%m%d-%H%M%S)"; mkdir -p "$B" && cp -p "$HT" "$B/.htaccess" && cmp -s "$HT" "$B/.htaccess" || { say "yedek alinamadi, atlandi"; exit 1; }
T="$HT.tr-yeni.$$"; cp -p "$HT" "$T" && cmp -s "$HT" "$T" || { rm -f "$T"; say "gecici dosya olusmadi"; exit 1; }
BLK=$'\n# BEGIN tr-yonlendir\n<IfModule mod_rewrite.c>\nRewriteEngine On\n'"$R1"$'\n'"$R2"$'\n</IfModule>\n# END tr-yonlendir\n'
printf '%s' "$BLK" >> "$T"
o=$(wc -c < "$HT"); n=$(wc -c < "$T")
if [ "$n" -eq $((o + ${#BLK})) ] && grep -qF "$R1" "$T" && grep -qF "$R2" "$T" && grep -qF "# END tr-yonlendir" "$T" && head -c "$o" "$T" | cmp -s - "$HT"; then
  s=$(cksum < "$T")
  if mv -f "$T" "$HT" && [ "$(cksum < "$HT")" = "$s" ]; then say "eklendi (yedek: $B)"; exit 0; fi
  say "HATA: mv sonrasi dogrulama basarisiz, yedek geri konuyor"; cp -p "$B/.htaccess" "$HT"; exit 1
fi
rm -f "$T"; say "yazma kontrolu basarisiz, dokunulmadi"; exit 1
