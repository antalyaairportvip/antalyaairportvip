#!/bin/bash
# HER deploy'da çalışır (işaret dosyası YOK): sayfaların /assets/style.css?v= anahtarını style.css'in GERÇEK içeriğiyle tutarlı tutar.
# style.css tarayıcıda 1 yıl "immutable" önbelleklenir; bu yüzden YENİ anahtar ($YENI) ancak style.css'te cls-baslik v2 bloğu diskte
# doğrulanmışken kullanılabilir. Kural (yalnızca bu iki anahtar arasında; başka ?v= değerlerine DOKUNMAZ):
#  - style.css'te blok VAR (3 satırın her biri tam 1 kez)  -> sayfalardaki ?v=$ESKI  -> ?v=$YENI
#  - style.css'te blok YOK / yarım / dosya okunamıyor       -> sayfalardaki ?v=$YENI -> ?v=$ESKI (geri alma; ör. eski style.css yeniden yüklendiyse)
# Depodaki blog/tur sayfaları ve şablonlar ESKİ anahtarla gelir; deploy kopyaladıktan sonra bu betik (CSS doğrulanmışsa) yeniler.
# Böylece hiçbir an, yamasız style.css YENİ anahtarla sunulmaz (önbellek zehirlenmez).
# Kapsam: site kökündeki *.html + en/ de/ ru/ blog/ turlar/ altı (symlink izlenmez, yedek-* klasörleri atlanır). Okunamayan sayfa = hata.
# Her dosya: <dosya>.stil-yeni.PID'e sed ile yazılır, doğrulanır (boş değil, bayt ve satır sayısı aynı, anahtar dışında bayt bayt aynı,
# eski anahtar kalmadı), yedeklenir (aynı içerik daha önce yedeklendiyse tekrar yedeklenmez: ~/.stil-surum-yedekler listesi), izinler korunur,
# mv ile yerine konur, diskte doğrulanır. Here-document / process substitution / perl / TMPDIR KULLANMAZ. Her durumda çıkış 0.
# Kullanım: stil-surum.sh [site_kökü]   Günlük: $HOME/blog-menu-gunluk.txt
ROOT="${1:-$HOME/public_html}"; ROOT="${ROOT%/}"
export LC_ALL=C
ESKI='20261215b'; YENI='20261216a'
LOG="$HOME/blog-menu-gunluk.txt"
STAMP=$(date +%Y%m%d-%H%M%S)
BAK="$HOME/yedek-stil-surum-$STAMP"
MAN="$HOME/.stil-surum-yedekler"
CSS="$ROOT/assets/style.css"
LIST="$HOME/.stil-surum-liste.$$"
trap 'rm -f "$LIST" "$LIST.aday"' EXIT
P='/* --- cls-baslik v2: masaustu baslik tek satir (yazi tipi gec gelince satir degismez -> CLS yok) --- */'
C1='@media(min-width:1024px){#hdr .bar{flex-wrap:nowrap}#hdr .brand,#hdr .tools{flex:none}#hdr .nav{min-width:0}#hdr .nav>a,#hdr .dd,#hdr .ddb{flex:0 1 auto;min-width:0}#hdr .dd{display:flex}#hdr .nav>a,#hdr .ddb{white-space:nowrap;overflow:hidden;text-overflow:ellipsis;padding:8px 6px}}'
C2='@media(min-width:1024px){html[lang=ru] #hdr .bar{gap:6px}html[lang=ru] #hdr .nav{gap:0}html[lang=ru] #hdr .nav>a,html[lang=ru] #hdr .ddb{font-size:14px;padding:8px 4px}}'

same() { if command -v cmp >/dev/null 2>&1; then cmp -s "$1" "$2"; else [ "$(cksum < "$1")" = "$(cksum < "$2")" ]; fi; }
bytes() { wc -c < "$1" | tr -d ' '; }
lines() { wc -l < "$1" | tr -d ' '; }
cnt() { grep -cF -- "$1" "$2" 2>/dev/null; }
css_ok() { [ -f "$CSS" ] && [ ! -L "$CSS" ] && [ -r "$CSS" ] && [ "$(cnt "$P" "$CSS")" = 1 ] && [ "$(cnt "$C1" "$CSS")" = 1 ] && [ "$(cnt "$C2" "$CSS")" = 1 ]; }
sayfalar() { find "$ROOT" -maxdepth 1 -type f -name '*.html' 2>/dev/null
  for d in en de ru blog turlar; do [ -d "$ROOT/$d" ] && [ ! -L "$ROOT/$d" ] && find "$ROOT/$d" -type d -name 'yedek-*' -prune -o -type f -name '*.html' -print 2>/dev/null; done; }
artiklar() { find "$ROOT" -maxdepth 1 -type f -name '*.stil-yeni.*' 2>/dev/null
  for d in en de ru blog turlar; do [ -d "$ROOT/$d" ] && [ ! -L "$ROOT/$d" ] && find "$ROOT/$d" -type f -name '*.stil-yeni.*' 2>/dev/null; done
  find "$HOME" -maxdepth 1 -type f -name '.stil-surum-liste.*' ! -name ".stil-surum-liste.$$" 2>/dev/null; }
# anahtar <v> : sayfadaki tam bağlantı metni (kapanış tırnağıyla; 20261216a, 20261216ab'nin öneki sayılmasın)
k() { printf 'assets/style.css?v=%s"' "$1"; }
ks() { printf 'assets/style\\.css?v=%s"' "$1"; }   # sed kalıbı (BRE: ? harfi harfine)

{
echo "=== STIL-SURUM $STAMP ROOT=$ROOT"
art=0; artiklar > "$LIST"; while IFS= read -r x; do rm -f "$x" && art=$((art+1)); done < "$LIST"
[ $art -gt 0 ] && echo "tani: onceki calismadan kalan $art gecici dosya silindi"
if css_ok; then KAY="$ESKI"; HED="$YENI"; durum="style.css'te cls-baslik v2 blogu DOGRULANDI -> ?v=$ESKI -> ?v=$HED"
else KAY="$YENI"; HED="$ESKI"; durum="style.css'te blok YOK/yarim/okunamiyor -> (varsa) ?v=$YENI -> ?v=$HED geri alinir"; fi
echo "$durum"
sayfalar > "$LIST"
top=0; okunmaz=0; deg=0; hata=0
# aday listesi: anahtari tasiyan sayfalar TEK grep ile (xargs, ayni sayfa listesi; dosya basina grep calistirmaz). Davranis ayni.
declare -A ADAY; tr '\n' '\000' < "$LIST" | xargs -0 -r grep -lF -- "$(k "$KAY")" 2>/dev/null > "$LIST.aday"
while IFS= read -r x; do ADAY["$x"]=1; done < "$LIST.aday"; rm -f "$LIST.aday"
while IFS= read -r f; do
  top=$((top+1)); rel="${f#"$ROOT"/}"
  if [ ! -r "$f" ]; then okunmaz=$((okunmaz+1)); echo "HATA (okunamiyor): $rel"; continue; fi
  [ -n "${ADAY["$f"]+x}" ] || continue
  t="$f.stil-yeni.$$"; why=""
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
        elif [ "$(cksum < "$f")" != "$sum" ]; then why="mv sonrasi diskteki icerik beklenenden farkli"
        fi
      fi
    fi
  fi
  rm -f "$t"
  if [ -z "$why" ]; then deg=$((deg+1)); else hata=$((hata+1)); echo "HATA ($rel): $why"; fi
done < "$LIST"
# son bağımsız doğrulama: CSS durumu yeniden okunur; yamasız CSS'te YENİ anahtarlı sayfa KALMAMALI
sayfalar > "$LIST"; yeni_n=0; eski_n=0
yeni_n=$(tr '\n' '\000' < "$LIST" | xargs -0 -r grep -lF -- "$(k "$YENI")" 2>/dev/null | wc -l | tr -d ' ')
eski_n=$(tr '\n' '\000' < "$LIST" | xargs -0 -r grep -lF -- "$(k "$ESKI")" 2>/dev/null | wc -l | tr -d ' ')
if css_ok; then c=1; else c=0; fi
if [ $c -eq 1 ] && [ $eski_n -eq 0 ] && [ $okunmaz -eq 0 ] && [ $hata -eq 0 ]; then s="TAMAM"
elif [ $c -eq 0 ] && [ $yeni_n -eq 0 ]; then s="TAMAM (yeni anahtar kullanilmiyor)"
else s="EKSIK"; fi
[ -d "$BAK" ] && bk="$BAK ($(find "$BAK" -type f | wc -l) dosya)" || bk="yok"
echo "SON DOGRULAMA stil-surum: $s; css-blok=$c, sayfa=$top (okunamayan $okunmaz), degisen=$deg, hata=$hata, ?v=$YENI: $yeni_n, ?v=$ESKI: $eski_n; yedek: $bk"
} >> "$LOG" 2>&1
grep -E '^(=== STIL-SURUM|SON DOGRULAMA stil-surum)' "$LOG" | tail -n 2
exit 0
