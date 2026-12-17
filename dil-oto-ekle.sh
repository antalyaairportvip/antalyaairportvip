#!/bin/bash
# Genel yardimci (satir-ekle.sh'in "degistir" esi): <dosya> icinde TAM 1 KEZ gecen <eski> metnini (cok satirli olabilir) <yeni> metniyle degistirir.
# Baska yere dokunmaz. Eski metnin yeri ilk satirindan bulunur (ilk satir tam 1 kez olmali), tum metin bayt bayt karsilastirilir.
# Yeni icerik gecici dosyada head -c / cat / tail -c ile kurulur ve dogrulanir (bayt ve satir sayisi, oncesi/sonrasi orijinalle ayni,
# yeni metin 1 kez, eski metin kalmadi; sunucuda node varsa ayrica node --check); yedek ~/<yedek_adi>-TARIH altina alinir, izinler korunur,
# mv ile yerine konur, diskte dogrulanir. Here-document / process substitution / perl / TMPDIR KULLANMAZ.
# Kullanim: dil-oto-ekle.sh <dosya> <eski_dosyasi> <yeni_dosyasi> <yedek_adi>
# Cikis: 0 = degistirildi ya da zaten degismis; 2 = hata (dokunulmadi ya da yedekten geri konuldu); 3 = on kosul yok (dokunulmadi)
F="${1:?dosya gerekli}"; ESK="${2:?eski dosyasi gerekli}"; YEN="${3:?yeni dosyasi gerekli}"; AD="${4:?yedek adi gerekli}"
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
BAK="$HOME/$AD-$(date +%Y%m%d-%H%M%S)"
same() { if command -v cmp >/dev/null 2>&1; then cmp -s "$1" "$2"; else [ "$(cksum < "$1")" = "$(cksum < "$2")" ]; fi; }
bytes() { wc -c < "$1" | tr -d ' '; }
lines() { wc -l < "$1" | tr -d ' '; }
kac() { grep -oF -- "$1" "$2" 2>/dev/null | wc -l | tr -d ' '; }
say() { echo "$AD: $1"; echo "$(date '+%F %T') $AD: $1" >> "$LOG" 2>/dev/null; }
[ -s "$ESK" ] && [ -s "$YEN" ] || { say "HATA: eski/yeni dosyasi yok; dokunulmadi"; exit 3; }
E1=$(head -n 1 "$ESK"); Y1=$(head -n 1 "$YEN")
[ -n "$E1" ] && [ -n "$Y1" ] && [ "$E1" != "$Y1" ] || { say "HATA: eski/yeni ilk satiri bos ya da ayni; dokunulmadi"; exit 3; }
# metin_ok <dosya> <metin_dosyasi>: metnin ilk satiri dosyada tam 1 kez var ve o noktadan itibaren tum metin bayt bayt ayni
metin_ok() { local a j n r; a=$(head -n 1 "$2"); [ "$(kac "$a" "$1")" = 1 ] || return 1
  j=$(grep -boF -- "$a" "$1" | head -n 1 | cut -d: -f1); [ -n "$j" ] || return 1
  n=$(bytes "$2"); tail -c +"$((j + 1))" "$1" | head -c "$n" > "$1.do-k.$$"; same "$1.do-k.$$" "$2"; r=$?; rm -f "$1.do-k.$$"; return $r; }
rm -f "$F".do-yeni.* "$F".do-k.* 2>/dev/null
[ -f "$F" ] && [ ! -L "$F" ] && [ -r "$F" ] && [ -w "$F" ] || { say "HATA: $F yok/okunamiyor/yazilamiyor/symlink; dokunulmadi"; exit 3; }
if [ "$(kac "$Y1" "$F")" != 0 ]; then
  if [ "$(kac "$E1" "$F")" = 0 ] && metin_ok "$F" "$YEN"; then say "yeni metin zaten var; dokunulmadi"; exit 0; fi
  say "HATA: $F icinde yarim/farkli yeni metin var; elle incelenmeli"; exit 3; fi
metin_ok "$F" "$ESK" || { say "HATA: eski metin $F icinde tam 1 kez ve bayt bayt ayni degil; dokunulmadi"; exit 3; }
j=$(grep -boF -- "$E1" "$F" | head -n 1 | cut -d: -f1); ne=$(bytes "$ESK"); ny=$(bytes "$YEN")
T="$F.do-yeni.$$"; { head -c "$j" "$F"; cat "$YEN"; tail -c +"$((j + ne + 1))" "$F"; } > "$T"
why=""
if [ "$(bytes "$T")" != "$(( $(bytes "$F") - ne + ny ))" ]; then why="bayt farki"
elif [ "$(lines "$T")" != "$(( $(lines "$F") - $(lines "$ESK") + $(lines "$YEN") ))" ]; then why="satir sayisi farki"
elif ! { head -c "$j" "$T" > "$T.a" && head -c "$j" "$F" > "$T.b" && same "$T.a" "$T.b"; }; then why="oncesi farkli"
elif ! { r=$(( $(bytes "$F") - j - ne )); tail -c "$r" "$T" > "$T.a" && tail -c "$r" "$F" > "$T.b" && same "$T.a" "$T.b"; }; then why="sonrasi farkli"
elif ! metin_ok "$T" "$YEN"; then why="yeni metin dogrulanamadi"
elif [ "$(kac "$E1" "$T")" != 0 ]; then why="eski metin kaldi"
elif command -v node >/dev/null 2>&1 && ! { cp "$T" "$T.c.js" && node --check "$T.c.js" >/dev/null 2>&1; }; then why="node --check sozdizimi hatasi"; fi
rm -f "$T.a" "$T.b" "$T.c.js"
[ -z "$why" ] || { rm -f "$T"; say "HATA: $why; dokunulmadi"; exit 2; }
mkdir -p "$BAK" && cp -p "$F" "$BAK/" && same "$F" "$BAK/$(basename "$F")" || { rm -f "$T"; say "HATA: yedek alinamadi; dokunulmadi"; exit 2; }
chmod "$(stat -c %a "$F")" "$T" 2>/dev/null; s1=$(cksum < "$T")
if mv -f "$T" "$F" && [ "$(cksum < "$F")" = "$s1" ] && metin_ok "$F" "$YEN"; then say "degistirildi: $F (yedek: $BAK)"; exit 0; fi
say "HATA: mv sonrasi dogrulama basarisiz, yedek geri konuyor"; cp -p "$BAK/$(basename "$F")" "$F"; rm -f "$T"; exit 2
