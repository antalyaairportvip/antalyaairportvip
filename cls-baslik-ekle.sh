#!/bin/bash
# Masaüstü başlık CLS yaması v2 (PageSpeed masaüstü CLS 0,54 -> ~0,02).
# Neden: masaüstünde (>=1024px) başlık satırı (.bar) flex-wrap:wrap; Barlow yazı tipi gelmeden önceki yedek yazı tipi daha geniş olduğu için
# dil düğmeleri + Rezervasyon ikinci satıra düşüyor, Barlow gelince birinci satıra (~800 px sağa) zıplıyor ve tüm sayfa 43 px yukarı kayıyor.
# Yaptıkları (yalnızca kalıp birebir bulunursa; YALNIZCA ekleme yapar, mevcut kurallara dokunmaz):
#  1) assets/style.css sonuna CSS bloğu: başlık >=1024px'te tek satır (satır kırılmaz -> CLS yok), menü bağlantı boşluğu 8->6 px,
#     Rusça menü 14 px (Barlow'da Kiril yok, sistem yazı tipiyle sığsın); başlık genişliği ESKİSİ GİBİ 1100 px (içerik sütunuyla hizalı).
#     Sığmayan aşırı durumda (web yazı tipi hiç gelmezse) menü yazıları satır kırmak yerine "…" ile kısalır (son çare).
#  2) Satır içi <style> kullanan sayfalar (/, /en/, /de/, /ru/ ana sayfaları) -> aynı blok, .bar kuralından sonraki ilk </style>'ın önüne.
# ?v= sürüm değişikliğini BU BETİK YAPMAZ: her deploy'da çalışan stil-surum.sh, style.css'te bu blok doğrulanırsa yapar.
# Here-document / process substitution / perl KULLANMAZ: yeni içerik head -c / printf / tail -c ile <dosya>.cls-yeni.PID'e yazılır,
# doğrulanır (boş değil, bayt ve satır farkı, eklenen yerin öncesi/sonrası orijinalle bayt bayt aynı, kurallar 1 kez), yedek (mkdir -p + cp -p,
# cmp) alınır, izinler korunur, mv ile yerine konur, diskte yeniden doğrulanır. Geçici dosyalar yalnızca hedefin yanında ve $HOME'da (TMPDIR yok).
# Kapsam: site kökündeki *.html + en/ de/ ru/ blog/ turlar/ altı (symlink izlenmez, yedek-* klasörleri atlanır; eklenti alan adı klasörlerine girilmez).
# Kullanım: cls-baslik-ekle.sh <site_kökü>
# Çıkış: 0 = son bağımsız doğrulamada style.css + satır içi sayfalar tamam; 2 = eksik/hata; 3 = ön koşul yok (hiçbir dosyaya dokunulmadı)
ROOT="${1:?site kökü gerekli}"; ROOT="${ROOT%/}"
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
STAMP=$(date +%Y%m%d-%H%M%S)
BAK="$HOME/yedek-cls-baslik-$STAMP"
RES="$HOME/.cls-baslik-sonuc"
CSS="$ROOT/assets/style.css"
LIST="$HOME/.cls-baslik-liste.$$"
trap 'rm -f "$LIST"' EXIT
rm -f "$RES"

# ---- eklenecek blok (her kural tek satır; grep -F ile satır satır denetlenir). stil-surum.sh AYNI satırları denetler. ----
P='/* --- cls-baslik v2: masaustu baslik tek satir (yazi tipi gec gelince satir degismez -> CLS yok) --- */'
C1='@media(min-width:1024px){#hdr .bar{flex-wrap:nowrap}#hdr .brand,#hdr .tools{flex:none}#hdr .nav{min-width:0}#hdr .nav>a,#hdr .dd,#hdr .ddb{flex:0 1 auto;min-width:0}#hdr .dd{display:flex}#hdr .nav>a,#hdr .ddb{white-space:nowrap;overflow:hidden;text-overflow:ellipsis;padding:8px 6px}}'
C2='@media(min-width:1024px){html[lang=ru] #hdr .bar{gap:6px}html[lang=ru] #hdr .nav{gap:0}html[lang=ru] #hdr .nav>a,html[lang=ru] #hdr .ddb{font-size:14px;padding:8px 4px}}'
NL=$'\n'
BLK="$NL$P$NL$C1$NL$C2$NL"
# satır içi CSS'li sayfayı tanıyan kalıp (başlık satırı kuralı; style.css'te de aynısı var)
BAR='.bar{max-width:1100px;margin:auto;padding:10px 16px;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}'

same() { if command -v cmp >/dev/null 2>&1; then cmp -s "$1" "$2"; else [ "$(cksum < "$1")" = "$(cksum < "$2")" ]; fi; }
bytes() { wc -c < "$1" | tr -d ' '; }
lines() { wc -l < "$1" | tr -d ' '; }
cnt() { grep -cF -- "$1" "$2" 2>/dev/null; }      # kalıbı içeren satır sayısı
blk_done() { [ "$(cnt "$P" "$1")" = 1 ] && [ "$(cnt "$C1" "$1")" = 1 ] && [ "$(cnt "$C2" "$1")" = 1 ]; }
konum() { grep -boF -- "$1" "$2" 2>/dev/null | head -n 1 | cut -d: -f1; }   # ilk geçişin bayt konumu (0'dan)
# sitenin kendi sayfaları: kökteki *.html + bilinen dil/bölüm klasörleri; symlink izlenmez (-L yok), yedek-* klasörleri budanır
sayfalar() { find "$ROOT" -maxdepth 1 -type f -name '*.html' 2>/dev/null
  for d in en de ru blog turlar; do [ -d "$ROOT/$d" ] && [ ! -L "$ROOT/$d" ] && find "$ROOT/$d" -type d -name 'yedek-*' -prune -o -type f -name '*.html' -print 2>/dev/null; done; }
# kalıntılar: hedeflerin yanındaki <dosya>.cls-yeni.PID[.a|.b] ve $HOME'daki liste/ön test dosyaları
artiklar() { find "$ROOT" "$ROOT/assets" -maxdepth 1 -type f -name '*.cls-yeni.*' 2>/dev/null
  for d in en de ru blog turlar; do [ -d "$ROOT/$d" ] && [ ! -L "$ROOT/$d" ] && find "$ROOT/$d" -type f -name '*.cls-yeni.*' 2>/dev/null; done
  find "$HOME" -maxdepth 1 -type f \( -name '.cls-baslik-liste.*' -o -name '.cls-baslik-ontest.*' \) ! -name ".cls-baslik-liste.$$" 2>/dev/null; }
yedekle() { local rel="${1#"$ROOT"/}"; mkdir -p "$(dirname "$BAK/$rel")" && cp -p "$1" "$BAK/$rel" && same "$1" "$BAK/$rel"; }
yerine_koy() {   # yerine_koy <dosya> <yeni> : yedek al, izinleri koru, mv, diskte yeni içerik mi? (0 = tamam)
  local f="$1" t="$2" sum rel="${1#"$ROOT"/}"
  yedekle "$f" || { echo "HATA: yedek alinamadi ($f -> $BAK)"; return 1; }
  sum=$(cksum < "$t"); chmod "$(stat -c %a "$f")" "$t" 2>/dev/null
  mv -f "$t" "$f" || { echo "HATA: mv basarisiz ($f)"; return 1; }
  [ -s "$f" ] || { echo "HATA: mv sonrasi $f BOS, yedekten geri konuyor"; cp -p "$BAK/$rel" "$f"; return 1; }
  [ "$(cksum < "$f")" = "$sum" ] || { echo "HATA: mv sonrasi diskteki $f beklenenden farkli"; return 1; }
  return 0
}
ekle() {   # ekle <dosya> <bayt_konumu> : BLK'yi konuma ekler; konumdan önceki ve sonraki kısım AYNEN kalmalı (0 = tamam)
  local f="$1" j="$2" t="$1.cls-yeni.$$" o why=""
  o=$(bytes "$f")
  { head -c "$j" "$f"; printf '%s' "$BLK"; tail -c +"$((j + 1))" "$f"; } > "$t"
  if [ ! -s "$t" ]; then why="yeni dosya bos"
  elif [ "$(bytes "$t")" != "$((o + ${#BLK}))" ]; then why="bayt farki beklenmedik ($(bytes "$t") != $o + ${#BLK})"
  elif [ "$(lines "$t")" != "$(( $(lines "$f") + 4 ))" ]; then why="satir sayisi +4 degil"
  elif ! { head -c "$j" "$t" > "$t.a" && head -c "$j" "$f" > "$t.b" && same "$t.a" "$t.b"; }; then why="eklenen yerden onceki kisim orijinalle ayni degil"
  elif ! { tail -c "$((o - j))" "$t" > "$t.a" && tail -c "$((o - j))" "$f" > "$t.b" && same "$t.a" "$t.b"; }; then why="eklenen yerden sonraki kisim orijinalle ayni degil"
  elif ! blk_done "$t"; then why="yeni kurallar bulunamadi"
  fi
  rm -f "$t.a" "$t.b"
  if [ -z "$why" ] && yerine_koy "$f" "$t" && blk_done "$f"; then rm -f "$t"; return 0; fi
  echo "HATA: ${f#"$ROOT"/} degismedi: ${why:-yerine koyma/dogrulama}"; rm -f "$t"; return 1
}

{
echo "=== CLS-BASLIK v2 $STAMP ROOT=$ROOT"
echo "tani: kullanici=$(id -un 2>&1) HOME=$HOME bash=$BASH_VERSION TMPDIR=${TMPDIR:-yok} /dev/fd: $([ -d /dev/fd ] && echo var || echo YOK)"
# önceki yarıda kesilmiş (ör. kill -9) çalışmalardan kalan geçici dosyalar (yalnızca bu betiğin adlandırmasıyla eşleşenler)
art=0
artiklar > "$LIST"
while IFS= read -r x; do rm -f "$x" && art=$((art+1)); done < "$LIST"
[ $art -gt 0 ] && echo "tani: onceki calismadan kalan $art gecici dosya silindi"
pre=0
[ -f "$CSS" ] && [ ! -L "$CSS" ] && [ -r "$CSS" ] && [ -w "$CSS" ] || { echo "HATA: $CSS yok/okunamiyor/yazilamiyor/symlink"; pre=1; }
TST="$HOME/.cls-baslik-ontest.$$"
if [ $pre -eq 0 ]; then   # araç ön testi: grep -b bayt konumu ve head/tail -c ekleme (UTF-8 çok baytlı karakterle)
  printf '\xc3\x96z<style>a{b:c}</style>son\n' > "$TST"
  j=$(konum '</style>' "$TST")
  { head -c "$j" "$TST"; printf '%s' 'X'; tail -c +"$((j + 1))" "$TST"; } > "$TST.out"
  printf '\xc3\x96z<style>a{b:c}X</style>son\n' > "$TST.bek"
  if [ "$j" != 16 ] || ! same "$TST.out" "$TST.bek"; then echo "HATA: arac on testi BASARISIZ (konum '$j'); hicbir dosyaya dokunulmadi"; pre=1
  else echo "tani: arac on testi gecti"; fi
fi
rm -f "$TST" "$TST.out" "$TST.bek"
if [ $pre -ne 0 ]; then echo "on kosul yok: hicbir dosyaya dokunulmadi"; echo 3 > "$RES"; else

# ---- 1) assets/style.css: sona blok ----
if blk_done "$CSS"; then echo "style.css zaten yamali"
elif [ "$(cnt "cls-baslik v" "$CSS")" != 0 ]; then echo "HATA: style.css'te baska/yarim cls-baslik blogu var; dokunulmadi"
elif [ "$(cnt "$BAR" "$CSS")" != 1 ]; then echo "HATA: style.css ATLANDI: .bar kurali tam 1 kez bulunamadi (dosya degismis olabilir)"
elif ekle "$CSS" "$(bytes "$CSS")"; then echo "style.css guncellendi (+${#BLK} bayt)"
fi

# ---- 2) satır içi CSS'li sayfalar (okunamayan sayfa = hata) ----
n_ic=0; ic_ok=0; ic_hata=0; okunmaz=0
sayfalar > "$LIST"
while IFS= read -r f; do [ -r "$f" ] || { okunmaz=$((okunmaz+1)); echo "HATA (okunamiyor): ${f#"$ROOT"/}"; }; done < "$LIST"
while IFS= read -r f; do
  [ -r "$f" ] && grep -qF -- "$BAR" "$f" || continue
  n_ic=$((n_ic+1)); rel="${f#"$ROOT"/}"
  if [ ! -w "$f" ]; then echo "HATA ($rel): yazilamiyor"; ic_hata=$((ic_hata+1)); continue; fi
  if blk_done "$f"; then echo "zaten yamali: $rel"; ic_ok=$((ic_ok+1)); continue; fi
  if [ "$(cnt "cls-baslik v" "$f")" != 0 ]; then echo "HATA ($rel): baska/yarim blok var; dokunulmadi"; ic_hata=$((ic_hata+1)); continue; fi
  if [ "$(grep -oF -- "$BAR" "$f" | wc -l)" != 1 ]; then echo "HATA ($rel): .bar kurali tam 1 kez degil; atlandi"; ic_hata=$((ic_hata+1)); continue; fi
  i=$(konum "$BAR" "$f"); j=""
  for k in $(grep -boF '</style>' "$f" | cut -d: -f1); do if [ "$k" -gt "$i" ]; then j=$k; break; fi; done
  if [ -z "$i" ] || [ -z "$j" ]; then echo "HATA ($rel): .bar sonrasinda </style> yok; atlandi"; ic_hata=$((ic_hata+1)); continue; fi
  if ekle "$f" "$j"; then ic_ok=$((ic_ok+1)); echo "satir ici CSS guncellendi: $rel"; else ic_hata=$((ic_hata+1)); fi
done < "$LIST"
echo "kapsam: $(wc -l < "$LIST" | tr -d ' ') html (okunamayan: $okunmaz); satir ici .bar kurali olan: $n_ic, yamali: $ic_ok, hata: $ic_hata"

# ---- son bağımsız doğrulama (diskten) ----
a=0; blk_done "$CSS" && a=1
b=1; nb=0; sayfalar > "$LIST"
while IFS= read -r f; do [ -r "$f" ] || { b=0; continue; }; grep -qF -- "$BAR" "$f" || continue; nb=$((nb+1)); blk_done "$f" || b=0; done < "$LIST"
[ $nb -gt 0 ] || b=0
for f in index.html en/index.html de/index.html ru/index.html; do blk_done "$ROOT/$f" || { b=0; echo "HATA: $f yamali degil (.bar kurali beklenen bicimde degil olabilir; elle incelenmeli)"; }; done
if [ -d "$BAK" ]; then bk="$BAK ($(find "$BAK" -type f | wc -l) dosya)"; else bk="yok (degisen dosya yok)"; fi
echo "SON DOGRULAMA: style.css=$a satir-ici=$b ($nb sayfa); yedek: $bk"
if [ $a -eq 1 ] && [ $b -eq 1 ]; then echo 0; else echo 2; fi > "$RES"
fi
} >> "$LOG" 2>&1
grep -E '^(=== CLS-BASLIK v2|SON DOGRULAMA: style|HATA)' "$LOG" | tail -n 4
r=$(cat "$RES" 2>/dev/null); case "$r" in 0|2|3) exit "$r";; *) exit 2;; esac
