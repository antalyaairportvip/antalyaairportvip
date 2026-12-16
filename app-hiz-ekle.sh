#!/bin/bash
# Mobil uygulama (/app/) hız yaması v1: CLS düzeltmesi, WebP/AVIF logolar, betikler head+defer+blocking=render, SW önbellek sürümü +1.
# Yaptıkları (yalnızca kalıp birebir bulunursa; index.html beklenen durumda değilse ya da 4 kaynak görselden biri yoksa HİÇBİR dosyaya DOKUNMAZ):
#  1) img/app/{logo-300.avif,logo-300.webp,tursab-290.webp,logo-s-90.webp} -> app/img/ (yalnız yoksa; varsa aynı olmalı, ezilmez)
#  2) app/style.css sonuna 3 kural: kurulu uygulamada (#inst) gizli + picture{display:contents} + picture>source{display:none}
#  3) app/index.html: boş hero/rezervasyon metinlerine Türkçe varsayılan metin (hs,k1-k4,bs) (#inst'in "hidden"ı KORUNUR),
#     3 betik gövde sonundan <head>'e "defer blocking=render" ile taşınır (sıra aynı), 3 logo <picture> (AVIF/WebP + PNG yedek)
#     içine alınır. (3) ancak (1) ve (2) doğrulanınca yapılır.
#  4) app/sw.js: önbellek sürümü N -> N+1 ve FILES listesine 4 yeni görsel. (4) ancak (3) doğrulanınca yapılır.
# Here-document / process substitution KULLANMAZ; perl yalnız komut satırı programıdır (-0777 -pe), metinler ortam değişkeniyle verilir.
# Her dosya: yeni içerik <dosya>.app-hiz-yeni.PID'e yazılır, doğrulanır (boş değil, yeni kalıplar 1 kez, eski kalıplar 0, satır sayısı
# ve bayt farkı beklenen kadar), yedek (mkdir -p + cp -p, cmp ile doğrulanır) alınır, mv ile yerine konur, diskte yeniden doğrulanır.
# Kullanım: app-hiz-ekle.sh <site_kökü> [görsel_kaynak_klasörü (varsayılan: <site_kökü>/img/app)]
# Çıkış: 0 = son bağımsız doğrulamada 4 bileşen de tamam; 2 = eksik/hata; 3 = ön koşul yok (hiçbir dosyaya dokunulmadı)
ROOT="${1:?site kökü gerekli}"; ROOT="${ROOT%/}"
SRC="${2:-$ROOT/img/app}"; SRC="${SRC%/}"
export LC_ALL=C
APP="$ROOT/app"
LOG="$HOME/blog-menu-gunluk.txt"
STAMP=$(date +%Y%m%d-%H%M%S)
BAK="$HOME/yedek-app-hiz-$STAMP"
RES="$HOME/.app-hiz-sonuc"
IMGS="logo-300.avif logo-300.webp tursab-290.webp logo-s-90.webp"
MARKER='/* --- app-hiz v1:'
rm -f "$RES"

same() { if command -v cmp >/dev/null 2>&1; then cmp -s "$1" "$2"; else [ "$(cksum < "$1")" = "$(cksum < "$2")" ]; fi; }
bytes() { wc -c < "$1" | tr -d ' '; }
lines() { wc -l < "$1" | tr -d ' '; }
cnt() { grep -cF -- "$1" "$2" 2>/dev/null; }      # kalıbı içeren satır sayısı (kalıplar tek satırlık)
yedekle() { mkdir -p "$BAK" && cp -p "$1" "$BAK/$(basename "$1")" && same "$1" "$BAK/$(basename "$1")"; }
# yerine_koy <dosya> <yeni> : yedek al, izinleri koru, mv, diskte yeni içerik mi? (0 = tamam)
yerine_koy() {
  local f="$1" t="$2" sum
  yedekle "$f" || { echo "HATA: yedek alinamadi ($f -> $BAK)"; return 1; }
  sum=$(cksum < "$t"); chmod "$(stat -L -c %a "$f")" "$t" 2>/dev/null
  mv -f "$t" "$f" || { echo "HATA: mv basarisiz ($f)"; return 1; }
  [ -s "$f" ] || { echo "HATA: mv sonrasi $f BOS, yedekten geri konuyor"; cp -p "$BAK/$(basename "$f")" "$f"; return 1; }
  [ "$(cksum < "$f")" = "$sum" ] || { echo "HATA: mv sonrasi diskteki $f beklenenden farkli"; return 1; }
  return 0
}

# ---- değiştirme çiftleri (eski -> yeni), perl'e ortam değişkeniyle gider ----
P='/* --- app-hiz v1: CLS (kurulu uygulamada yukle dugmeleri gizli) + picture sarmalayici yerlesimi degistirmez --- */'
CSSBLK="
$P
@media (display-mode: standalone){#inst{display:none}}
picture{display:contents}
picture>source{display:none}
"
NL=$'\n'
HS='<p data-t="hs">Özel araçla havalimanı transferi. Sabit net fiyat, ücretsiz havalimanı karşılaması.</p>'
KS='<span data-t="k1">Özel araç</span><span data-t="k2">Ücretsiz karşılama</span><span data-t="k3">Uçuş takibi</span><span data-t="k4">Ücretsiz bekleme</span>'
BS='<p class="sub" data-t="bs">Bilgileri doldurun, rezervasyon belgeniz e-postanıza gelsin.</p>'
S1='<script src="i18n.js"></script>'; S2='<script src="i18n2.js"></script>'; S3='<script src="app.js"></script>'
R1='<script src="i18n.js" defer blocking="render"></script>'; R2='<script src="i18n2.js" defer blocking="render"></script>'; R3='<script src="app.js" defer blocking="render"></script>'
LK='<link rel="stylesheet" href="style.css">'
G1='<img class="blogo" src="img/logo-s.png" alt="" width="44" height="28">'
G2='<img src="img/tursab.png" alt="TÜRSAB 13848" width="145" height="66">'
G3='<img src="img/logo.png" alt="Antalyaairportvip.com" width="150" height="93">'
P1="<picture><source srcset=\"img/logo-s-90.webp\" type=\"image/webp\">$G1</picture>"
P2="<picture><source srcset=\"img/tursab-290.webp\" type=\"image/webp\">$G2</picture>"
P3="<picture><source srcset=\"img/logo-300.avif\" type=\"image/avif\"><source srcset=\"img/logo-300.webp\" type=\"image/webp\">$G3</picture>"
# perl'e giden çiftler (eski -> yeni). 5: gövde sonundaki 3 betik satırı silinir; 6: aynı betikler <head>'e, stil dosyasının hemen arkasına
# "defer blocking=render" ile taşınır (sıra korunur; Chrome ilk boyamayı dil uygulanana dek bekletir -> metin değişiminden kayma olmaz).
I_O=(); I_N=()
I_O+=('<p data-t="hs"></p>');                                                         I_N+=("$HS")
I_O+=('<span data-t="k1"></span><span data-t="k2"></span><span data-t="k3"></span><span data-t="k4"></span>'); I_N+=("$KS")
I_O+=('<p class="sub" data-t="bs"></p>');                                              I_N+=("$BS")
I_O+=("$S1$NL$S2$NL$S3$NL");                                                           I_N+=('')
I_O+=("$LK");                                                                          I_N+=("$LK$NL$R1$NL$R2$NL$R3")
I_O+=("$G1"); I_N+=("$P1")
I_O+=("$G2"); I_N+=("$P2")
I_O+=("$G3"); I_N+=("$P3")
# tek satırlık denetim listeleri (grep -F satır bazlı çalışır)
ONCE_BEFORE=('<p data-t="hs"></p>' "${I_O[1]}" '<p class="sub" data-t="bs"></p>' '<div class="inst" id="inst" hidden>' "$S1" "$S2" "$S3" "$LK" "$G1" "$G2" "$G3")
ONCE_AFTER=("$HS" "$KS" "$BS" '<div class="inst" id="inst" hidden>' "$R1" "$R2" "$R3" "$LK" "$P1" "$P2" "$P3")
NONE_AFTER=('<p data-t="hs"></p>' "${I_O[1]}" '<p class="sub" data-t="bs"></p>' "$S1" "$S2" "$S3")
SW_FO='"img/tursab.png", '
SW_FN='"img/tursab.png", "img/logo-300.avif", "img/logo-300.webp", "img/tursab-290.webp", "img/logo-s-90.webp", '

# Perl: AH_N çift; her AH_Oi metni dosyada TAM 1 kez geçmeli (yoksa die -> çıktı yok), AH_Ni ile değiştirilir. Bayt olarak çalışır.
PROG='for my $i (1..$ENV{AH_N}) { my ($o, $n) = ($ENV{"AH_O$i"}, $ENV{"AH_N$i"}); my $c = () = /\Q$o\E/g; die "kalip $i: $c kez\n" unless $c == 1; s/\Q$o\E/$n/; }'
# uygula <dosya> <çıktı> : AH_* ortamıyla perl'i çalıştırır
uygula() { perl -0777 -pe "$PROG" "$1" > "$2" < /dev/null; }
idx_ok() { local x; for x in "${ONCE_BEFORE[@]}"; do [ "$(cnt "$x" "$1")" = 1 ] || return 1; done; return 0; }    # eski kalıpların hepsi 1 kez
# yeni kalıpların hepsi 1 kez, eski metin/hidden/betik satırları hiç yok, betikler </head>'den önce (<img> kalıpları <picture> içinde aynen kalır)
idx_done() { local x h a; for x in "${ONCE_AFTER[@]}"; do [ "$(cnt "$x" "$1")" = 1 ] || return 1; done
  for x in "${NONE_AFTER[@]}"; do [ "$(cnt "$x" "$1")" = 0 ] || return 1; done
  h=$(grep -nF '</head>' "$1" | head -n 1 | cut -d: -f1); a=$(grep -nF "$R3" "$1" | head -n 1 | cut -d: -f1)
  [ -n "$h" ] && [ -n "$a" ] && [ "$a" -lt "$h" ]; }
css_done() { [ "$(cnt "$P" "$1")" = 1 ] && [ "$(cnt '@media (display-mode: standalone){#inst{display:none}}' "$1")" = 1 ] && [ "$(cnt 'picture{display:contents}' "$1")" = 1 ] && [ "$(cnt 'picture>source{display:none}' "$1")" = 1 ]; }
sw_done() { local f; for f in $IMGS; do [ "$(cnt "\"img/$f\"" "$1")" = 1 ] || return 1; done; grep -q 'var SHELL = "aav-shell-v[0-9][0-9]*";' "$1"; }
img_done() { local f; for f in $IMGS; do [ -s "$APP/img/$f" ] && [ -s "$SRC/$f" ] && same "$SRC/$f" "$APP/img/$f" || return 1; done; return 0; }

{
echo "=== APP-HIZ v1 $STAMP ROOT=$ROOT SRC=$SRC"
echo "tani: kullanici=$(id -un 2>&1) HOME=$HOME bash=$BASH_VERSION perl=$(command -v perl || echo YOK) ($(perl -e 'print $^V' 2>&1)) /dev/fd: $([ -d /dev/fd ] && echo var || echo YOK)"
pre=0
for f in index.html style.css sw.js; do [ -f "$APP/$f" ] && [ ! -L "$APP/$f" ] && [ -r "$APP/$f" ] || { echo "HATA: $APP/$f yok/okunamiyor/symlink"; pre=1; }; done
command -v perl >/dev/null 2>&1 || { echo "HATA: perl yok"; pre=1; }
# perl ön testi: küçük örnekte beklenen sonuç mu? (ortam değişkeni ve -0777 -pe gerçekten çalışıyor mu)
TST="$HOME/.app-hiz-ontest.$$"
if [ $pre -eq 0 ]; then
  printf 'a<p data-t="hs"></p>b\nc\n' > "$TST"
  AH_N=1 AH_O1='<p data-t="hs"></p>' AH_N1='<p data-t="hs">Öz "x" $a \1</p>' uygula "$TST" "$TST.out"; trc=$?
  printf 'a<p data-t="hs">Öz "x" $a \\1</p>b\nc\n' > "$TST.bek"
  if [ $trc -ne 0 ] || ! same "$TST.out" "$TST.bek"; then echo "HATA: perl on testi BASARISIZ (kod $trc, cikti $(bytes "$TST.out" 2>/dev/null) bayt)"; pre=1
  else echo "tani: perl on testi gecti"; fi
  AH_N=1 AH_O1='YOK-KALIP' AH_N1='x' uygula "$TST" "$TST.out" 2>/dev/null; trc=$?
  if [ $trc -eq 0 ]; then echo "HATA: perl on testi: bulunamayan kalipta hata vermedi"; pre=1; fi
fi
rm -f "$TST" "$TST.out" "$TST.bek"
if [ $pre -ne 0 ]; then echo "on kosul yok: hicbir dosyaya dokunulmadi"; echo 3 > "$RES"; else

# ---- 0) ön kapı: index.html yamalanabilir (ya da zaten yamalı) değilse HİÇBİR dosyaya dokunma; 4 kaynak görselin hepsi var mı? ----
go=1
if ! idx_done "$APP/index.html" && ! idx_ok "$APP/index.html"; then
  go=0; echo "index.html beklenen durumda degil (ne orijinal kaliplar tam 1 kez ne de yamali); HICBIR dosyaya dokunulmadi:"
  for x in "${ONCE_BEFORE[@]}"; do echo "  $(cnt "$x" "$APP/index.html") satir: $(printf '%s' "$x" | head -c 60)"; done
fi
for f in $IMGS; do [ -s "$SRC/$f" ] || { echo "HATA: kaynak gorsel yok: $SRC/$f; hicbir dosyaya dokunulmadi"; go=0; }
  if [ -e "$APP/img/$f" ] && [ -s "$SRC/$f" ] && ! same "$SRC/$f" "$APP/img/$f"; then echo "HATA: $APP/img/$f var ama farkli (ezilmez); hicbir dosyaya dokunulmadi"; go=0; fi; done
img_ok=0; css_ok=0
if [ $go -eq 1 ]; then
# ---- 1) görseller ----
img_ok=1
mkdir -p "$APP/img"
for f in $IMGS; do
  s="$SRC/$f"; d="$APP/img/$f"
  if [ ! -s "$s" ]; then echo "HATA: kaynak gorsel yok: $s"; img_ok=0; continue; fi
  if [ -e "$d" ]; then
    if same "$s" "$d"; then echo "gorsel zaten var (ayni): $d"; else echo "HATA: $d var ama farkli; EZILMEDI"; img_ok=0; fi
    continue
  fi
  cp -p "$s" "$d.app-hiz-yeni.$$" && same "$s" "$d.app-hiz-yeni.$$" && mv -f "$d.app-hiz-yeni.$$" "$d" && same "$s" "$d" && echo "gorsel kopyalandi: $d" || { echo "HATA: gorsel kopyalanamadi: $d"; img_ok=0; rm -f "$d.app-hiz-yeni.$$"; }
done

# ---- 2) style.css ----
F="$APP/style.css"; css_ok=0
if css_done "$F"; then echo "style.css zaten yamali"; css_ok=1
elif [ "$(cnt "$MARKER" "$F")" != 0 ]; then echo "HATA: style.css'te yarim app-hiz blogu var; dokunulmadi"
else
  T="$F.app-hiz-yeni.$$"
  { cat "$F"; printf '%s' "$CSSBLK"; } > "$T"
  o=$(bytes "$F"); why=""
  if [ ! -s "$T" ]; then why="yeni dosya bos"
  elif [ "$(bytes "$T")" != "$((o + ${#CSSBLK}))" ]; then why="bayt farki beklenmedik ($(bytes "$T") != $o + ${#CSSBLK})"
  elif ! { head -c "$o" "$T" > "$T.bas" && same "$T.bas" "$F"; }; then why="ilk $o bayt orijinalle ayni degil"
  elif ! css_done "$T"; then why="yeni kurallar bulunamadi"
  fi
  if [ -z "$why" ] && yerine_koy "$F" "$T" && css_done "$F"; then css_ok=1; echo "style.css guncellendi (+${#CSSBLK} bayt)"
  else echo "HATA: style.css degismedi: ${why:-yerine koyma/dogrulama}"; fi
  rm -f "$T" "$T.bas"
fi
fi   # go

# ---- 3) index.html ----
F="$APP/index.html"; idx_ok_=0
if idx_done "$F"; then echo "index.html zaten yamali"; idx_ok_=1
elif [ $img_ok -ne 1 ] || [ $css_ok -ne 1 ]; then echo "index.html ATLANDI: gorseller ($img_ok) / style.css ($css_ok) hazir degil"
elif ! idx_ok "$F"; then
  echo "index.html ATLANDI: beklenen kaliplarin hepsi tam 1 kez bulunamadi (dosya degismis olabilir):"
  for x in "${ONCE_BEFORE[@]}"; do echo "  $(cnt "$x" "$F") satir: $(printf '%s' "$x" | head -c 60)"; done
else
  T="$F.app-hiz-yeni.$$"; delta=0; n=0
  for i in "${!I_O[@]}"; do n=$((n+1)); export "AH_O$n=${I_O[$i]}" "AH_N$n=${I_N[$i]}"; delta=$((delta + ${#I_N[$i]} - ${#I_O[$i]})); done
  AH_N=$n uygula "$F" "$T"; prc=$?; why=""
  if [ $prc -ne 0 ]; then why="perl kod $prc"
  elif [ ! -s "$T" ]; then why="perl ciktisi BOS"
  elif [ "$(bytes "$T")" != "$(( $(bytes "$F") + delta ))" ]; then why="bayt farki beklenmedik ($(bytes "$T") != $(bytes "$F") + $delta)"
  elif [ "$(lines "$T")" != "$(lines "$F")" ]; then why="satir sayisi degisti"
  elif ! idx_done "$T"; then why="yeni kaliplar dogrulanamadi"
  fi
  if [ -z "$why" ] && yerine_koy "$F" "$T" && idx_done "$F"; then idx_ok_=1; echo "index.html guncellendi ($n degisiklik, +$delta bayt)"
  else echo "HATA: index.html degismedi: ${why:-yerine koyma/dogrulama}"; fi
  rm -f "$T"
  i=1; while [ $i -le $n ]; do unset "AH_O$i" "AH_N$i"; i=$((i+1)); done
fi

# ---- 4) sw.js ----
F="$APP/sw.js"; sw_ok=0
if sw_done "$F"; then echo "sw.js zaten yamali ($(grep -o 'aav-shell-v[0-9]*' "$F"))"; sw_ok=1
elif [ $idx_ok_ -ne 1 ]; then echo "sw.js ATLANDI: index.html yamali degil"
else
  v=$(grep -o 'var SHELL = "aav-shell-v[0-9][0-9]*";' "$F" | head -n 1 | tr -cd '0-9')
  if [ -z "$v" ] || [ "$(grep -c 'var SHELL = "aav-shell-v[0-9][0-9]*";' "$F")" != 1 ] || [ "$(cnt "$SW_FO" "$F")" != 1 ]; then
    echo "sw.js ATLANDI: surum satiri ya da FILES kalibi tam 1 kez bulunamadi"
  else
    w=$((v+1)); T="$F.app-hiz-yeni.$$"
    export AH_O1="var SHELL = \"aav-shell-v$v\";" AH_N1="var SHELL = \"aav-shell-v$w\";" AH_O2="$SW_FO" AH_N2="$SW_FN"
    delta=$(( ${#AH_N1} - ${#AH_O1} + ${#AH_N2} - ${#AH_O2} ))
    AH_N=2 uygula "$F" "$T"; prc=$?; why=""
    if [ $prc -ne 0 ]; then why="perl kod $prc"
    elif [ ! -s "$T" ]; then why="perl ciktisi BOS"
    elif [ "$(bytes "$T")" != "$(( $(bytes "$F") + delta ))" ]; then why="bayt farki beklenmedik"
    elif [ "$(lines "$T")" != "$(lines "$F")" ]; then why="satir sayisi degisti"
    elif ! sw_done "$T" || [ "$(cnt "aav-shell-v$w\"" "$T")" != 1 ]; then why="yeni surum/dosyalar dogrulanamadi"
    fi
    if [ -z "$why" ] && yerine_koy "$F" "$T" && sw_done "$F"; then sw_ok=1; echo "sw.js guncellendi (aav-shell-v$v -> v$w, +4 gorsel)"
    else echo "HATA: sw.js degismedi: ${why:-yerine koyma/dogrulama}"; fi
    rm -f "$T"; unset AH_O1 AH_N1 AH_O2 AH_N2
  fi
fi

# ---- son bağımsız doğrulama (diskten) ----
a=0; img_done && a=$((a+1)); b=0; css_done "$APP/style.css" && b=1; c=0; idx_done "$APP/index.html" && c=1; d=0; sw_done "$APP/sw.js" && d=1
if [ -d "$BAK" ]; then bk="$BAK ($(find "$BAK" -type f | wc -l) dosya)"; else bk="yok (degisen dosya yok)"; fi
echo "SON DOGRULAMA: gorseller=$a style.css=$b index.html=$c sw.js=$d ($(grep -o 'aav-shell-v[0-9]*' "$APP/sw.js" 2>/dev/null)); yedek: $bk"
if [ $a -eq 1 ] && [ $b -eq 1 ] && [ $c -eq 1 ] && [ $d -eq 1 ]; then echo 0; else echo 2; fi > "$RES"
fi
} >> "$LOG" 2>&1
grep -E '^(=== APP-HIZ v1|SON DOGRULAMA|HATA)' "$LOG" | tail -n 4
r=$(cat "$RES" 2>/dev/null); case "$r" in 0|2|3) exit "$r";; *) exit 2;; esac
