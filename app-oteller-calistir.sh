#!/bin/bash
# Mobil uygulama (/app/) menusune 7. madde "Antalya Otelleri" (Rehber > Oteller) ekler; app.js PG + i18n2.js mn7 (10 dil) + sw.js surum +1.
# Ya hepsi ya hicbiri: once uc dosya da gecici dosyada kurulur ve dogrulanir; yedek ~/yedek-app-oteller-TARIH. Perl/here-doc kullanmaz.
# Bir kez calisir; tekrar icin $HOME/.app-oteller-eklendi silinir. Gunluk: $HOME/blog-menu-gunluk.txt
export LC_ALL=C
MARK="$HOME/.app-oteller-eklendi"
if [ -f "$MARK" ]; then echo "App Oteller zaten yapildi, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 0
A="$HOME/public_html/app"; LOG="$HOME/blog-menu-gunluk.txt"; BAK="$HOME/yedek-app-oteller-$(date +%Y%m%d-%H%M%S)"
say() { echo "app-oteller: $1"; echo "$(date '+%F %T') app-oteller: $1" >> "$LOG" 2>/dev/null; }
kac() { grep -oF -- "$1" "$2" 2>/dev/null | wc -l | tr -d ' '; }
J="$A/app.js"; I="$A/i18n2.js"; W="$A/sw.js"
for f in "$J" "$I" "$W"; do [ -f "$f" ] && [ ! -L "$f" ] && [ -w "$f" ] || { say "HATA: $f yok/yazilamiyor; dokunulmadi"; exit 0; }; done
if [ "$(kac '"/blog/oteller/"' "$J")" = 1 ] && [ "$(kac 'mn7:"' "$I")" = 10 ]; then say "zaten ekli; dokunulmadi"; date > "$MARK"; exit 0; fi
TJ="$J.ao-yeni.$$"; TI="$I.ao-yeni.$$"; TW="$W.ao-yeni.$$"; temizle() { rm -f "$TJ" "$TI" "$TW"; }
why=""
for s in '"/turlar/"]' '"/en/tours/"]' '"/de/touren/"]' '"/ru/tury/"]'; do [ "$(kac "$s" "$J")" = 1 ] || why="app.js: $s tam 1 kez degil"; done
[ "$(kac '/blog/oteller/' "$J")$(kac '/blog/hotels/' "$J")$(kac '/blog/oteli/' "$J")" = 000 ] || why="app.js: otel adresi zaten var (yarim?)"
[ "$(kac 'mn7:' "$I")" = 0 ] || why="i18n2.js: mn7 yarim var"
for l in tr en de ru pl nl uk ar fr cs; do [ "$(grep -c "^$l:{.*mn6:\"[^\"]*\"," "$I")" = 1 ] || why="i18n2.js: $l satirinda mn6 yok"; done
V=$(grep -oE 'var SHELL = "aav-shell-v[0-9]+";' "$W"); [ "$(printf '%s\n' "$V" | grep -c .)" = 1 ] || why="sw.js: SHELL surumu tam 1 kez degil"
[ -z "$why" ] || { say "HATA: $why; dokunulmadi"; exit 0; }
N=${V#*aav-shell-v}; N=${N%%\"*}; V2="var SHELL = \"aav-shell-v$((N + 1))\";"
sed -e 's|"/turlar/"]|"/turlar/","/blog/oteller/"]|' -e 's|"/en/tours/"]|"/en/tours/","/en/blog/hotels/"]|' \
    -e 's|"/de/touren/"]|"/de/touren/","/de/blog/hotels/"]|' -e 's|"/ru/tury/"]|"/ru/tury/","/ru/blog/oteli/"]|' "$J" > "$TJ"
sed -e '/^tr:{/s|\(mn6:"[^"]*",\)|\1mn7:"Antalya Otelleri",|' -e '/^en:{/s|\(mn6:"[^"]*",\)|\1mn7:"Antalya Hotels",|' \
    -e '/^de:{/s|\(mn6:"[^"]*",\)|\1mn7:"Antalya-Hotels",|' -e '/^ru:{/s|\(mn6:"[^"]*",\)|\1mn7:"Отели Анталии",|' \
    -e '/^pl:{/s|\(mn6:"[^"]*",\)|\1mn7:"Hotele w Antalyi",|' -e '/^nl:{/s|\(mn6:"[^"]*",\)|\1mn7:"Hotels in Antalya",|' \
    -e '/^uk:{/s|\(mn6:"[^"]*",\)|\1mn7:"Готелі Анталії",|' -e '/^ar:{/s|\(mn6:"[^"]*",\)|\1mn7:"فنادق أنطاليا",|' \
    -e '/^fr:{/s|\(mn6:"[^"]*",\)|\1mn7:"Hôtels d’Antalya",|' -e '/^cs:{/s|\(mn6:"[^"]*",\)|\1mn7:"Hotely v Antalyi",|' "$I" > "$TI"
sed "s/$V/$V2/" "$W" > "$TW"
d() { diff "$1" "$2" | grep -c '^[<>]'; }
if [ "$(kac '"/blog/oteller/"]' "$TJ")$(kac '"/en/blog/hotels/"]' "$TJ")$(kac '"/de/blog/hotels/"]' "$TJ")$(kac '"/ru/blog/oteli/"]' "$TJ")" != 1111 ]; then why="app.js yeni hali dogrulanamadi"
elif [ "$(d "$J" "$TJ")" != 2 ] || [ "$(( $(wc -c < "$TJ") - $(wc -c < "$J") ))" != 73 ]; then why="app.js farki beklenenden farkli"
elif [ "$(kac 'mn7:"' "$TI")" != 10 ] || [ "$(d "$I" "$TI")" != 20 ]; then why="i18n2.js yeni hali dogrulanamadi"
elif [ "$(kac "$V2" "$TW")" != 1 ] || [ "$(d "$W" "$TW")" != 2 ]; then why="sw.js yeni hali dogrulanamadi"; fi
[ -z "$why" ] || { temizle; say "HATA: $why; dokunulmadi"; exit 0; }
mkdir -p "$BAK" && cp -p "$J" "$I" "$W" "$BAK/" && cmp -s "$J" "$BAK/app.js" && cmp -s "$I" "$BAK/i18n2.js" && cmp -s "$W" "$BAK/sw.js" || { temizle; say "HATA: yedek alinamadi; dokunulmadi"; exit 0; }
for p in "$J:$TJ" "$I:$TI" "$W:$TW"; do chmod "$(stat -c %a "${p%%:*}")" "${p#*:}" 2>/dev/null; done
if mv -f "$TJ" "$J" && mv -f "$TI" "$I" && mv -f "$TW" "$W"; then
  say "eklendi: app.js PG + i18n2.js mn7 (10 dil); sw.js aav-shell-v$N -> v$((N + 1)) (yedek: $BAK)"; date > "$MARK"; exit 0; fi
cp -p "$BAK/app.js" "$J"; cp -p "$BAK/i18n2.js" "$I"; cp -p "$BAK/sw.js" "$W"; temizle; say "HATA: yerine koyma basarisiz, yedekten geri konuldu"; exit 0
