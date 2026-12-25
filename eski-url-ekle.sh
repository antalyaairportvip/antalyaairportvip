#!/bin/bash
# Eski WordPress sitesinin adreslerini (hepsi /index.php/... ile baslar; ayrica /YYYY/AA/GG/yazi) yeni karsiliklarina 301 ile yonlendiren blogu
# public_html/.htaccess sonuna BIR KEZ ekler (yedekli, idempotent, atomik). Sahibin istegi 2026-12-25; bu adresler 404 veriyordu.
# Bolge adi gecen -> o bolgenin transfer sayfasi (flughafen gecen -> Almancasi); iletisim/hakkimizda/tur/blog -> kendi sayfasi; kalani -> ana sayfa.
# Yalniz tarayicinin GERCEKTEN istedigi adrese bakar (THE_REQUEST), yalniz GET/HEAD. Sorgu dizesi (gclid, utm) korunur. Mevcut sayfa, form ve panellere dokunmaz.
# Geri alma: "# BEGIN eski-url" ile "# END eski-url" arasini silin ya da yedegi (~/yedek-htaccess-eski-url-TARIH) geri koyun.
# Cikis: 0 = blok dosyada; 1 = eklenmedi
PUB="${1:-$HOME/public_html}"; HT="$PUB/.htaccess"; LOG="$HOME/blog-menu-gunluk.txt"; BLKF="$(cd "$(dirname "$0")" && pwd)/eski-url.htaccess"
say(){ echo "eski-url: $1"; echo "$(date '+%F %T') eski-url: $1" >> "$LOG" 2>/dev/null; }
[ -s "$BLKF" ] || { say "eski-url.htaccess yok, dokunulmadi"; exit 1; }
[ -f "$HT" ] && [ ! -L "$HT" ] || { say ".htaccess yok ya da symlink, dokunulmadi"; exit 1; }
if grep -qF "# BEGIN eski-url" "$HT"; then
  grep -qF "# END eski-url" "$HT" && { say "zaten ekli"; exit 0; }
  say "yarim blok var, elle incelenmeli (dokunulmadi)"; exit 1
fi
[ -e "$PUB/index.php" ] && { say "index.php mevcut, dokunulmadi"; exit 1; }
B="$HOME/yedek-htaccess-eski-url-$(date +%Y%m%d-%H%M%S)"
mkdir -p "$B" && cp -p "$HT" "$B/.htaccess" && cmp -s "$HT" "$B/.htaccess" || { say "yedek alinamadi, dokunulmadi"; exit 1; }
T="$HT.eski-url.$$"; cp -p "$HT" "$T" && { printf '\n'; cat "$BLKF"; } >> "$T" || { rm -f "$T"; say "yazilamadi, dokunulmadi"; exit 1; }
o=$(wc -c < "$HT"); k=$(wc -c < "$BLKF"); n=$(wc -c < "$T")
if [ "$n" -eq $((o + k + 1)) ] && head -c "$o" "$T" | cmp -s - "$HT" && tail -c "$k" "$T" | cmp -s - "$BLKF" && mv -f "$T" "$HT"; then say "eklendi (yedek: $B)"; exit 0; fi
rm -f "$T"; say "dogrulama basarisiz, dokunulmadi"; exit 1
