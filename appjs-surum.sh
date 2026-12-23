#!/bin/bash
# HER deploy'da calisir (isaret dosyasi YOK): sayfalarin /assets/app.js?v= anahtarini app.js'in GERCEK icerigiyle tutarli tutar.
# app.js tarayicida 1 yil "immutable" onbelleklenir; YENI anahtar ancak app.js'te gelismis Consent Mode (cerez-v2) bloklari diskte
# dogrulanmisken kullanilir. Kural (yalnizca bu iki anahtar arasinda; style.css ve data.js anahtarlarina DOKUNMAZ):
#  - app.js'te 5 yeni blok VAR -> sayfalardaki ?v=$ESKI -> ?v=$YENI
#  - YOK / yarim / okunamiyor  -> sayfalardaki ?v=$YENI -> ?v=$ESKI (geri alma; or. yedekteki eski app.js geri konduysa)
# Depodaki blog/tur sayfalari ESKI anahtarla gelir; deploy kopyaladiktan sonra bu betik (app.js dogrulanmissa) yeniler.
# Her dosya: <dosya>.ajs-yeni.PID'e sed ile yazilir, dogrulanir (bos degil, bayt ve satir sayisi ayni, anahtar disinda bayt bayt ayni,
# eski anahtar kalmadi), yedeklenir (ayni icerik daha once yedeklendiyse tekrar yedeklenmez: ~/.appjs-surum-yedekler), izinler korunur,
# mv ile yerine konur, diskte dogrulanir. Here-document / process substitution / perl / TMPDIR KULLANMAZ. Her durumda cikis 0.
# Kapsam: site kokundeki *.html + en/ de/ ru/ blog/ turlar/ alti (symlink izlenmez, yedek-* klasorleri atlanir).
# Kullanim: appjs-surum.sh [site_koku] [blok_klasoru]   Gunluk: $HOME/blog-menu-gunluk.txt
ROOT="${1:-$HOME/public_html}"; ROOT="${ROOT%/}"
BD="${2:-$(cd "$(dirname "$0")" && pwd)/cerez-v2}"; BD="${BD%/}"
export LC_ALL=C
ESKI='20261215b'; YENI='20261217a'
LOG="$HOME/blog-menu-gunluk.txt"
STAMP=$(date +%Y%m%d-%H%M%S)
BAK="$HOME/yedek-appjs-surum-$STAMP"
MAN="$HOME/.appjs-surum-yedekler"
F="$ROOT/assets/app.js"
LIST="$HOME/.appjs-surum-liste.$$"
trap 'rm -f "$LIST" "$LIST.aday" "$F.ajs-k.$$"' EXIT
same() { if command -v cmp >/dev/null 2>&1; then cmp -s "$1" "$2"; else [ "$(cksum < "$1")" = "$(cksum < "$2")" ]; fi; }
bytes() { wc -c < "$1" | tr -d ' '; }
lines() { wc -l < "$1" | tr -d ' '; }
kac() { grep -oF -- "$1" "$2" 2>/dev/null | wc -l | tr -d ' '; }
blok_var() { local b="$1" a j n
  a=$(head -n 1 "$b" 2>/dev/null); [ -n "$a" ] || return 1; [ "$(kac "$a" "$F")" = 1 ] || return 1
  j=$(grep -boF -- "$a" "$F" | head -n 1 | cut -d: -f1); n=$(bytes "$b")
  tail -c +"$((j + 1))" "$F" | head -c "$n" > "$F.ajs-k.$$"; same "$F.ajs-k.$$" "$b"; }
js_ok() { [ -f "$F" ] && [ ! -L "$F" ] && [ -r "$F" ] || return 1; local i; for i in 1 2 3 4 5; do blok_var "$BD/yeni-$i.txt" || return 1; done; return 0; }
sayfalar() { find "$ROOT" -maxdepth 1 -type f -name '*.html' 2>/dev/null
  for d in en de ru blog turlar; do [ -d "$ROOT/$d" ] && [ ! -L "$ROOT/$d" ] && find "$ROOT/$d" -type d -name 'yedek-*' -prune -o -type f -name '*.html' -print 2>/dev/null; done; }
artiklar() { find "$ROOT" -maxdepth 1 -type f -name '*.ajs-yeni.*' 2>/dev/null
  for d in en de ru blog turlar; do [ -d "$ROOT/$d" ] && [ ! -L "$ROOT/$d" ] && find "$ROOT/$d" -type f -name '*.ajs-yeni.*' 2>/dev/null; done
  find "$HOME" -maxdepth 1 -type f -name '.appjs-surum-liste.*' ! -name ".appjs-surum-liste.$$" 2>/dev/null
  find "$ROOT/assets" -maxdepth 1 -type f -name 'app.js.ajs-k.*' 2>/dev/null; }
k() { printf 'assets/app.js?v=%s"' "$1"; }
ks() { printf 'assets/app\\.js?v=%s"' "$1"; }
{
echo "=== APPJS-SURUM $STAMP ROOT=$ROOT"
art=0; artiklar > "$LIST"; while IFS= read -r x; do rm -f "$x" && art=$((art+1)); done < "$LIST"
[ $art -gt 0 ] && echo "tani: onceki calismadan kalan $art gecici dosya silindi"
if js_ok; then KAY="$ESKI"; HED="$YENI"; echo "app.js'te cerez-v2 bloklari DOGRULANDI -> ?v=$ESKI -> ?v=$HED"
else KAY="$YENI"; HED="$ESKI"; echo "app.js'te cerez-v2 YOK/yarim/okunamiyor -> (varsa) ?v=$YENI -> ?v=$HED geri alinir"; fi
sayfalar > "$LIST"
top=0; okunmaz=0; deg=0; hata=0
# aday listesi: anahtari tasiyan sayfalar TEK grep ile (xargs, ayni sayfa listesi; dosya basina grep calistirmaz). Davranis ayni.
declare -A ADAY; tr '\n' '\000' < "$LIST" | xargs -0 -r grep -lF -- "$(k "$KAY")" 2>/dev/null > "$LIST.aday"
while IFS= read -r x; do ADAY["$x"]=1; done < "$LIST.aday"; rm -f "$LIST.aday"
while IFS= read -r f; do
  top=$((top+1)); rel="${f#"$ROOT"/}"
  if [ ! -r "$f" ]; then okunmaz=$((okunmaz+1)); echo "HATA (okunamiyor): $rel"; continue; fi
  [ -n "${ADAY["$f"]+x}" ] || continue
  t="$f.ajs-yeni.$$"; why=""
  if [ ! -w "$f" ]; then why="yazilamiyor"
  else
    sed "s#$(ks "$KAY")#$(k "$HED")#g" "$f" > "$t"
    if [ ! -s "$t" ]; then why="sed ciktisi BOS"
    elif [ "$(bytes "$t")" != "$(bytes "$f")" ]; then why="bayt sayisi degisti"
    elif [ "$(lines "$t")" != "$(lines "$f")" ]; then why="satir sayisi degisti"
    elif grep -qF -- "$(k "$KAY")" "$t"; then why="eski anahtar kaldi"
    elif [ "$(sed "s#$(ks "$KAY")#V#g; s#$(ks "$HED")#V#g" "$t" | cksum)" != "$(sed "s#$(ks "$KAY")#V#g; s#$(ks "$HED")#V#g" "$f" | cksum)" ]; then why="anahtar disinda fark var"
    else
      ck=$(cksum < "$f"); satir="$ck $rel"
      if ! grep -qxF -- "$satir" "$MAN" 2>/dev/null; then
        mkdir -p "$(dirname "$BAK/$rel")" && cp -p "$f" "$BAK/$rel" && same "$f" "$BAK/$rel" && printf '%s\n' "$satir" >> "$MAN" || why="yedek alinamadi ($BAK/$rel)"
      fi
      if [ -z "$why" ]; then
        sum=$(cksum < "$t"); chmod "$(stat -c %a "$f")" "$t" 2>/dev/null
        if ! mv -f "$t" "$f"; then why="mv basarisiz"
        elif [ "$(cksum < "$f")" != "$sum" ]; then why="mv sonrasi diskteki icerik beklenenden farkli"; fi
      fi
    fi
  fi
  rm -f "$t"
  if [ -z "$why" ]; then deg=$((deg+1)); else hata=$((hata+1)); echo "HATA ($rel): $why"; fi
done < "$LIST"
sayfalar > "$LIST"; yeni_n=0; eski_n=0
yeni_n=$(tr '\n' '\000' < "$LIST" | xargs -0 -r grep -lF -- "$(k "$YENI")" 2>/dev/null | wc -l | tr -d ' ')
eski_n=$(tr '\n' '\000' < "$LIST" | xargs -0 -r grep -lF -- "$(k "$ESKI")" 2>/dev/null | wc -l | tr -d ' ')
if js_ok; then c=1; else c=0; fi
if [ $c -eq 1 ] && [ $eski_n -eq 0 ] && [ $okunmaz -eq 0 ] && [ $hata -eq 0 ]; then s="TAMAM"
elif [ $c -eq 0 ] && [ $yeni_n -eq 0 ]; then s="TAMAM (yeni anahtar kullanilmiyor)"
else s="EKSIK"; fi
[ -d "$BAK" ] && bk="$BAK ($(find "$BAK" -type f | wc -l) dosya)" || bk="yok"
echo "SON DOGRULAMA appjs-surum: $s; cerez-v2=$c, sayfa=$top (okunamayan $okunmaz), degisen=$deg, hata=$hata, ?v=$YENI: $yeni_n, ?v=$ESKI: $eski_n; yedek: $bk"
} >> "$LOG" 2>&1
grep -E '^(=== APPJS-SURUM|SON DOGRULAMA appjs-surum)' "$LOG" | tail -n 2
exit 0
