#!/bin/bash
# Site sekme simgesi (favicon) degisimi: sayfalardaki mor-altin "A" harfli satir ici SVG simgesi yerine yeni logo (mor zemin, altin minibus + VIP).
# Yaptiklari (yalnizca kalip birebir bulunursa):
#  1) Sayfalarda ESKI <link rel="icon" ...> metni (tam 1 kez) -> YENI 3 <link> (48px PNG, 192px PNG, apple-touch-icon); img/logo/ altindaki dosyalar.
#  2) $ROOT/favicon.ico -> depodaki img/logo/favicon.ico (16/32/48 px). Eskisi yedeklenir.
# Mobil uygulamaya (/app/) DOKUNMAZ (sahibin karari: uygulamada mor logo kalir; zaten kendi simgeleri var).
# Here-document / process substitution / perl / TMPDIR KULLANMAZ. Yeni icerik head -c / printf / tail -c ile <dosya>.fav-yeni.PID'e yazilir,
# dogrulanir (bayt farki, satir sayisi, degisen yerin oncesi/sonrasi orijinalle bayt bayt ayni, eski metin 0 / yeni metin 1 kez),
# yedeklenir (~/yedek-favicon-TARIH), izinler korunur, mv ile yerine konur, diskte dogrulanir.
# Kapsam: site kokundeki *.html + en/ de/ ru/ blog/ turlar/ alti (symlink izlenmez, yedek-* klasorleri atlanir).
# Kullanim: favicon-ekle.sh <site_koku> <yeni_favicon.ico>   Gunluk: $HOME/blog-menu-gunluk.txt
# Cikis: 0 = son dogrulamada tum sayfalar + favicon.ico tamam; 2 = eksik/hata; 3 = on kosul yok (hicbir dosyaya dokunulmadi)
# Geri alma: ~/yedek-favicon-TARIH altindaki dosyalari ayni yollara geri kopyalayin.
ROOT="${1:?site koku gerekli}"; ROOT="${ROOT%/}"; ICO="${2:?favicon.ico kaynagi gerekli}"
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
STAMP=$(date +%Y%m%d-%H%M%S)
BAK="$HOME/yedek-favicon-$STAMP"
RES="$HOME/.favicon-sonuc"
LIST="$HOME/.favicon-liste.$$"
trap 'rm -f "$LIST"' EXIT
rm -f "$RES"
ESKI="<link rel=\"icon\" href=\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%232a1b4d'/%3E%3Cpath d='M32 12 14 52h9l3.5-9h11L41 52h9L32 12zm0 17 3.6 9h-7.2L32 29z' fill='%23d4af37'/%3E%3C/svg%3E\">"
YENI='<link rel="icon" href="/img/logo/favicon-48.png" sizes="48x48" type="image/png"><link rel="icon" href="/img/logo/favicon-192.png" sizes="192x192" type="image/png"><link rel="apple-touch-icon" href="/img/logo/apple-touch-icon.png">'

same() { if command -v cmp >/dev/null 2>&1; then cmp -s "$1" "$2"; else [ "$(cksum < "$1")" = "$(cksum < "$2")" ]; fi; }
bytes() { wc -c < "$1" | tr -d ' '; }
lines() { wc -l < "$1" | tr -d ' '; }
kac() { grep -oF -- "$1" "$2" 2>/dev/null | wc -l | tr -d ' '; }   # kalibin gecis sayisi
konum() { grep -boF -- "$1" "$2" 2>/dev/null | head -n 1 | cut -d: -f1; }
sayfalar() { find "$ROOT" -maxdepth 1 -type f -name '*.html' 2>/dev/null
  for d in en de ru blog turlar; do [ -d "$ROOT/$d" ] && [ ! -L "$ROOT/$d" ] && find "$ROOT/$d" -type d -name 'yedek-*' -prune -o -type f -name '*.html' -print 2>/dev/null; done; }
artiklar() { find "$ROOT" -maxdepth 1 -type f -name '*.fav-yeni.*' 2>/dev/null
  for d in en de ru blog turlar; do [ -d "$ROOT/$d" ] && [ ! -L "$ROOT/$d" ] && find "$ROOT/$d" -type f -name '*.fav-yeni.*' 2>/dev/null; done
  find "$HOME" -maxdepth 1 -type f -name '.favicon-liste.*' ! -name ".favicon-liste.$$" 2>/dev/null; }
yedekle() { local rel="${1#"$ROOT"/}"; mkdir -p "$(dirname "$BAK/$rel")" && cp -p "$1" "$BAK/$rel" && same "$1" "$BAK/$rel"; }
yerine_koy() {   # yerine_koy <dosya> <yeni> (0 = tamam)
  local f="$1" t="$2" sum rel="${1#"$ROOT"/}"
  yedekle "$f" || { echo "HATA: yedek alinamadi ($f -> $BAK)"; return 1; }
  sum=$(cksum < "$t"); chmod "$(stat -c %a "$f")" "$t" 2>/dev/null
  mv -f "$t" "$f" || { echo "HATA: mv basarisiz ($f)"; return 1; }
  [ -s "$f" ] || { echo "HATA: mv sonrasi $f BOS, yedekten geri konuyor"; cp -p "$BAK/$rel" "$f"; return 1; }
  [ "$(cksum < "$f")" = "$sum" ] || { echo "HATA: mv sonrasi diskteki $f beklenenden farkli"; return 1; }
  return 0
}
degistir() {   # degistir <dosya> : ESKI'yi (tam 1 kez) YENI ile degistirir (0 = tamam)
  local f="$1" t="$1.fav-yeni.$$" o j r why=""
  o=$(bytes "$f"); j=$(konum "$ESKI" "$f"); r=$((o - j - ${#ESKI}))
  { head -c "$j" "$f"; printf '%s' "$YENI"; tail -c +"$((j + ${#ESKI} + 1))" "$f"; } > "$t"
  if [ ! -s "$t" ]; then why="yeni dosya bos"
  elif [ "$(bytes "$t")" != "$((o - ${#ESKI} + ${#YENI}))" ]; then why="bayt farki beklenmedik"
  elif [ "$(lines "$t")" != "$(lines "$f")" ]; then why="satir sayisi degisti"
  elif ! { head -c "$j" "$t" > "$t.a" && head -c "$j" "$f" > "$t.b" && same "$t.a" "$t.b"; }; then why="degisen yerden onceki kisim ayni degil"
  elif ! { tail -c "$r" "$t" > "$t.a" && tail -c "$r" "$f" > "$t.b" && same "$t.a" "$t.b"; }; then why="degisen yerden sonraki kisim ayni degil"
  elif [ "$(kac "$ESKI" "$t")" != 0 ] || [ "$(kac "$YENI" "$t")" != 1 ]; then why="eski/yeni metin sayisi beklenmedik"
  fi
  rm -f "$t.a" "$t.b"
  if [ -z "$why" ] && yerine_koy "$f" "$t"; then rm -f "$t"; return 0; fi
  echo "HATA: ${f#"$ROOT"/} degismedi: ${why:-yerine koyma/dogrulama}"; rm -f "$t"; return 1
}

{
echo "=== FAVICON $STAMP ROOT=$ROOT"
art=0; artiklar > "$LIST"; while IFS= read -r x; do rm -f "$x" && art=$((art+1)); done < "$LIST"
[ $art -gt 0 ] && echo "tani: onceki calismadan kalan $art gecici dosya silindi"
pre=0
[ -d "$ROOT" ] && [ -f "$ROOT/index.html" ] || { echo "HATA: $ROOT/index.html yok"; pre=1; }
[ -f "$ICO" ] && [ -s "$ICO" ] || { echo "HATA: yeni favicon.ico kaynagi yok: $ICO"; pre=1; }
TST="$HOME/.favicon-ontest.$$"
if [ $pre -eq 0 ]; then   # arac on testi: grep -b bayt konumu + head/tail -c degistirme (UTF-8 cok baytli karakterle)
  printf '\xc3\x96z<a>ESKI</a>son\n' > "$TST"
  j=$(konum 'ESKI' "$TST")
  { head -c "$j" "$TST"; printf '%s' 'YENI_'; tail -c +"$((j + 5))" "$TST"; } > "$TST.out"
  printf '\xc3\x96z<a>YENI_</a>son\n' > "$TST.bek"
  if [ "$j" != 6 ] || ! same "$TST.out" "$TST.bek"; then echo "HATA: arac on testi BASARISIZ (konum '$j'); hicbir dosyaya dokunulmadi"; pre=1
  else echo "tani: arac on testi gecti"; fi
  rm -f "$TST" "$TST.out" "$TST.bek"
fi
if [ $pre -ne 0 ]; then echo "on kosul yok: hicbir dosyaya dokunulmadi"; echo 3 > "$RES"; else

# ---- 1) sayfalar ----
top=0; deg=0; zaten=0; hata=0; okunmaz=0
sayfalar > "$LIST"
while IFS= read -r f; do
  top=$((top+1)); rel="${f#"$ROOT"/}"
  [ -r "$f" ] || { okunmaz=$((okunmaz+1)); echo "HATA (okunamiyor): $rel"; continue; }
  n=$(kac "$ESKI" "$f")
  if [ "$n" = 0 ]; then [ "$(kac "$YENI" "$f")" = 1 ] && zaten=$((zaten+1)); continue; fi
  if [ "$n" != 1 ]; then echo "HATA ($rel): eski simge $n kez var (1 bekleniyordu); dokunulmadi"; hata=$((hata+1)); continue; fi
  if [ ! -w "$f" ]; then echo "HATA ($rel): yazilamiyor"; hata=$((hata+1)); continue; fi
  if degistir "$f"; then deg=$((deg+1)); else hata=$((hata+1)); fi
done < "$LIST"
echo "sayfalar: $top html (okunamayan $okunmaz), degisen $deg, zaten yeni $zaten, hata $hata"

# ---- 2) favicon.ico ----
F="$ROOT/favicon.ico"
if [ -f "$F" ] && same "$F" "$ICO"; then echo "favicon.ico zaten yeni"
elif [ -L "$F" ]; then echo "HATA: favicon.ico symlink; dokunulmadi"
else
  t="$F.fav-yeni.$$"
  if cp "$ICO" "$t" && same "$ICO" "$t"; then
    if [ -f "$F" ]; then
      chmod "$(stat -c %a "$F")" "$t" 2>/dev/null
      yerine_koy "$F" "$t" && echo "favicon.ico degisti" || rm -f "$t"
    else chmod 644 "$t"; mv -f "$t" "$F" && same "$F" "$ICO" && echo "favicon.ico eklendi (once yoktu)"; fi
  else rm -f "$t"; echo "HATA: favicon.ico gecici kopya olusmadi"; fi
fi

# ---- son bagimsiz dogrulama (diskten) ----
a=1; kalan=0; sayfalar > "$LIST"
while IFS= read -r f; do [ -r "$f" ] || { a=0; continue; }; [ "$(kac "$ESKI" "$f")" = 0 ] || { a=0; kalan=$((kalan+1)); }; done < "$LIST"
grep -qF -- "$YENI" "$ROOT/index.html" || a=0
b=0; [ -f "$F" ] && same "$F" "$ICO" && b=1
[ -d "$BAK" ] && bk="$BAK ($(find "$BAK" -type f | wc -l) dosya)" || bk="yok (degisen dosya yok)"
echo "SON DOGRULAMA favicon: sayfalar=$a (eski simgesi kalan $kalan) favicon.ico=$b; yedek: $bk"
if [ $a -eq 1 ] && [ $b -eq 1 ]; then echo 0; else echo 2; fi > "$RES"
fi
} >> "$LOG" 2>&1
grep -E '^(=== FAVICON|SON DOGRULAMA favicon|HATA)' "$LOG" | tail -n 4
r=$(cat "$RES" 2>/dev/null); case "$r" in 0|2|3) exit "$r";; *) exit 2;; esac
