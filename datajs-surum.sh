#!/bin/bash
# Sayfalardaki /assets/data.js?v=20261215b anahtarini ?v=20261217a yapar. Neden: data.js tarayicida 1 yil "immutable" onbelleklenir;
# 2026-12-17'de data.js'e WhatsApp/Telegram/Telefon donusum etiketleri eklendi, ama siteye daha once girmis ziyaretcilerin tarayicisi
# eski (etiketsiz) kopyayi kullanmaya devam eder. Yeni anahtar tarayiciyi yeni data.js'i indirmeye zorlar.
# On kosul: data.js'te uc etiket de VAR (yoksa yeni anahtar kullanilmaz; eski icerik yeni anahtarla 1 yil onbelleklenmesin).
# YALNIZCA data.js anahtarina dokunur (app.js ve style.css anahtarlari degismez). Ayni uzunlukta degisim: sed ile <dosya>.djs-yeni.PID'e yazilir,
# dogrulanir (bos degil, bayt ve satir sayisi ayni, anahtar disinda bayt bayt ayni, eski anahtar kalmadi), yedeklenir (~/yedek-datajs-surum-TARIH),
# izinler korunur, mv ile yerine konur, diskte dogrulanir. Here-document / process substitution / perl / TMPDIR KULLANMAZ.
# Kapsam: site kokundeki *.html + en/ de/ ru/ blog/ turlar/ alti (symlink izlenmez, yedek-* klasorleri atlanir).
# Kullanim: datajs-surum.sh <site_koku>   Cikis: 0 = eski anahtarli sayfa kalmadi; 2 = eksik/hata; 3 = on kosul yok (dokunulmadi)
ROOT="${1:?site koku gerekli}"; ROOT="${ROOT%/}"
export LC_ALL=C
ESKI='20261215b'; YENI='20261217a'
LOG="$HOME/blog-menu-gunluk.txt"
STAMP=$(date +%Y%m%d-%H%M%S)
BAK="$HOME/yedek-datajs-surum-$STAMP"
RES="$HOME/.datajs-surum-sonuc"
LIST="$HOME/.datajs-surum-liste.$$"
DJS="$ROOT/assets/data.js"
trap 'rm -f "$LIST"' EXIT
rm -f "$RES"
same() { if command -v cmp >/dev/null 2>&1; then cmp -s "$1" "$2"; else [ "$(cksum < "$1")" = "$(cksum < "$2")" ]; fi; }
bytes() { wc -c < "$1" | tr -d ' '; }
lines() { wc -l < "$1" | tr -d ' '; }
sayfalar() { find "$ROOT" -maxdepth 1 -type f -name '*.html' 2>/dev/null
  for d in en de ru blog turlar; do [ -d "$ROOT/$d" ] && [ ! -L "$ROOT/$d" ] && find "$ROOT/$d" -type d -name 'yedek-*' -prune -o -type f -name '*.html' -print 2>/dev/null; done; }
artiklar() { find "$ROOT" -maxdepth 1 -type f -name '*.djs-yeni.*' 2>/dev/null
  for d in en de ru blog turlar; do [ -d "$ROOT/$d" ] && [ ! -L "$ROOT/$d" ] && find "$ROOT/$d" -type f -name '*.djs-yeni.*' 2>/dev/null; done
  find "$HOME" -maxdepth 1 -type f -name '.datajs-surum-liste.*' ! -name ".datajs-surum-liste.$$" 2>/dev/null; }
k() { printf 'assets/data.js?v=%s"' "$1"; }
ks() { printf 'assets/data\\.js?v=%s"' "$1"; }
etiket_ok() { [ -f "$DJS" ] && [ -r "$DJS" ] && grep -qF '"wa": "F5NgCJHFjs4dENjT46xF"' "$DJS" && grep -qF '"tg": "pgIOCIP-j84dENjT46xF"' "$DJS" \
  && grep -qF '"tel": "MzdBCP7ejs4dENjT46xF"' "$DJS" && grep -qF '"id": "AW-18615953880"' "$DJS"; }
{
echo "=== DATAJS-SURUM $STAMP ROOT=$ROOT"
art=0; artiklar > "$LIST"; while IFS= read -r x; do rm -f "$x" && art=$((art+1)); done < "$LIST"
[ $art -gt 0 ] && echo "tani: onceki calismadan kalan $art gecici dosya silindi"
if ! etiket_ok; then echo "HATA: data.js'te uc etiket bulunamadi; yeni anahtar KULLANILMADI, hicbir sayfaya dokunulmadi"; echo 3 > "$RES"; else
sayfalar > "$LIST"
top=0; okunmaz=0; deg=0; hata=0
while IFS= read -r f; do
  top=$((top+1)); rel="${f#"$ROOT"/}"
  if [ ! -r "$f" ]; then okunmaz=$((okunmaz+1)); echo "HATA (okunamiyor): $rel"; continue; fi
  grep -qF -- "$(k "$ESKI")" "$f" || continue
  t="$f.djs-yeni.$$"; why=""
  if [ ! -w "$f" ]; then why="yazilamiyor"
  else
    sed "s#$(ks "$ESKI")#$(k "$YENI")#g" "$f" > "$t"
    if [ ! -s "$t" ]; then why="sed ciktisi BOS"
    elif [ "$(bytes "$t")" != "$(bytes "$f")" ]; then why="bayt sayisi degisti"
    elif [ "$(lines "$t")" != "$(lines "$f")" ]; then why="satir sayisi degisti"
    elif grep -qF -- "$(k "$ESKI")" "$t"; then why="eski anahtar kaldi"
    elif [ "$(sed "s#$(ks "$ESKI")#V#g; s#$(ks "$YENI")#V#g" "$t" | cksum)" != "$(sed "s#$(ks "$ESKI")#V#g; s#$(ks "$YENI")#V#g" "$f" | cksum)" ]; then why="anahtar disinda fark var"
    elif ! { mkdir -p "$(dirname "$BAK/$rel")" && cp -p "$f" "$BAK/$rel" && same "$f" "$BAK/$rel"; }; then why="yedek alinamadi ($BAK/$rel)"
    else
      sum=$(cksum < "$t"); chmod "$(stat -c %a "$f")" "$t" 2>/dev/null
      if ! mv -f "$t" "$f"; then why="mv basarisiz"
      elif [ "$(cksum < "$f")" != "$sum" ]; then why="mv sonrasi diskteki icerik beklenenden farkli"; fi
    fi
  fi
  rm -f "$t"
  if [ -z "$why" ]; then deg=$((deg+1)); else hata=$((hata+1)); echo "HATA ($rel): $why"; fi
done < "$LIST"
sayfalar > "$LIST"; eski_n=0; yeni_n=0
while IFS= read -r f; do [ -r "$f" ] || continue; grep -qF -- "$(k "$ESKI")" "$f" && eski_n=$((eski_n+1)); grep -qF -- "$(k "$YENI")" "$f" && yeni_n=$((yeni_n+1)); done < "$LIST"
[ -d "$BAK" ] && bk="$BAK ($(find "$BAK" -type f | wc -l) dosya)" || bk="yok"
echo "SON DOGRULAMA datajs-surum: sayfa=$top (okunamayan $okunmaz), degisen=$deg, hata=$hata, ?v=$YENI: $yeni_n, ?v=$ESKI kalan: $eski_n; yedek: $bk"
if [ $eski_n -eq 0 ] && [ $okunmaz -eq 0 ] && [ $hata -eq 0 ]; then echo 0; else echo 2; fi > "$RES"
fi
} >> "$LOG" 2>&1
grep -E '^(=== DATAJS-SURUM|SON DOGRULAMA datajs-surum|HATA)' "$LOG" | tail -n 3
r=$(cat "$RES" 2>/dev/null); case "$r" in 0|2|3) exit "$r";; *) exit 2;; esac
