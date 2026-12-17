#!/bin/bash
# Gelismis Google Consent Mode v2 (sahibin karari, 2026-12-17): assets/app.js icinde 5 blogu degistirir.
#   Eski davranis: Google etiketi YALNIZCA "Kabul et" denince yuklenir.
#   Yeni davranis: etiket her ziyarette yuklenir; varsayilan izin "denied" (onceki secim "Kabul" ise "granted");
#   "Kabul et" -> granted, "Reddet" -> denied + Google cerezleri silinir. Izin yokken Google cerez yazmaz, cerezsiz sinyal gider
#   (ads_data_redaction acik). Donusum olaylari (rezervasyon, WhatsApp, Telegram, e-posta, telefon) izin olmasa da cerezsiz gonderilir.
# Bloklar depoda cerez-v2/eski-N.txt -> cerez-v2/yeni-N.txt (N=1..5). Her eski blok dosyada TAM 1 KEZ ve bayt bayt ayni bulunmazsa
# HICBIR seye dokunulmaz. Yeni icerik gecici dosyada head -c / cat / tail -c ile kurulur, dogrulanir (bayt farki, her yeni blok 1 kez),
# yedeklenir (~/yedek-cerez-v2-TARIH/app.js), izinler korunur, mv ile yerine konur, diskte dogrulanir.
# Here-document / process substitution / perl / TMPDIR KULLANMAZ.
# Kullanim: cerez-v2-ekle.sh <site_koku> <blok_klasoru>   Gunluk: $HOME/blog-menu-gunluk.txt
# Cikis: 0 = app.js yeni bloklarla (yeni yamalandi ya da zaten yamaliydi); 2 = hata; 3 = on kosul yok (dokunulmadi)
# Geri alma: ~/yedek-cerez-v2-TARIH/app.js dosyasini public_html/assets/app.js olarak geri koyun (appjs-surum.sh sonraki deploy'da anahtari geri alir).
ROOT="${1:?site koku gerekli}"; ROOT="${ROOT%/}"; BD="${2:?blok klasoru gerekli}"; BD="${BD%/}"
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
STAMP=$(date +%Y%m%d-%H%M%S)
BAK="$HOME/yedek-cerez-v2-$STAMP"
F="$ROOT/assets/app.js"
T="$F.cv2-yeni.$$"
same() { if command -v cmp >/dev/null 2>&1; then cmp -s "$1" "$2"; else [ "$(cksum < "$1")" = "$(cksum < "$2")" ]; fi; }
bytes() { wc -c < "$1" | tr -d ' '; }
kac() { grep -oF -- "$1" "$2" 2>/dev/null | wc -l | tr -d ' '; }
# blok_yeri <dosya> <blok_dosyasi> : blogun ilk satiri dosyada tam 1 kez VE oradan itibaren blok bayt bayt ayniysa bayt konumunu yazar (0 doner)
blok_yeri() {
  local f="$1" b="$2" a j n
  a=$(head -n 1 "$b"); [ -n "$a" ] || return 1
  [ "$(kac "$a" "$f")" = 1 ] || return 1
  j=$(grep -boF -- "$a" "$f" | head -n 1 | cut -d: -f1); n=$(bytes "$b")
  tail -c +"$((j + 1))" "$f" | head -c "$n" > "$f.cv2-k.$$"
  if same "$f.cv2-k.$$" "$b"; then rm -f "$f.cv2-k.$$"; echo "$j"; return 0; fi
  rm -f "$f.cv2-k.$$"; return 1
}
hepsi_yeni() { local i; for i in 1 2 3 4 5; do blok_yeri "$1" "$BD/yeni-$i.txt" > /dev/null || return 1; done; return 0; }
say() { echo "$1"; echo "$(date '+%F %T') cerez-v2: $1" >> "$LOG" 2>/dev/null; }
rm -f "$ROOT"/assets/app.js.cv2-* 2>/dev/null
for i in 1 2 3 4 5; do [ -s "$BD/eski-$i.txt" ] && [ -s "$BD/yeni-$i.txt" ] || { say "HATA: blok dosyasi eksik ($BD, $i); dokunulmadi"; exit 3; }; done
[ -f "$F" ] && [ ! -L "$F" ] && [ -r "$F" ] && [ -w "$F" ] || { say "HATA: $F yok/okunamiyor/yazilamiyor/symlink; dokunulmadi"; exit 3; }
if hepsi_yeni "$F"; then say "app.js zaten gelismis modda (5 yeni blok dogrulandi)"; exit 0; fi
for i in 1 2 3 4 5; do
  blok_yeri "$F" "$BD/eski-$i.txt" > /dev/null || { say "HATA: eski blok $i app.js'te tam 1 kez / birebir bulunamadi (dosya degismis olabilir); dokunulmadi"; exit 3; }
done
cp -p "$F" "$T" && same "$F" "$T" || { rm -f "$T"; say "HATA: gecici kopya olusmadi"; exit 2; }
fark=0
for i in 1 2 3 4 5; do
  e="$BD/eski-$i.txt"; y="$BD/yeni-$i.txt"
  j=$(blok_yeri "$T" "$e") || { rm -f "$T" "$T.s"; say "HATA: blok $i uygulama sirasinda bulunamadi; dokunulmadi"; exit 2; }
  { head -c "$j" "$T"; cat "$y"; tail -c +"$((j + $(bytes "$e") + 1))" "$T"; } > "$T.s" && mv -f "$T.s" "$T"
  fark=$((fark + $(bytes "$y") - $(bytes "$e")))
done
if [ ! -s "$T" ] || [ "$(bytes "$T")" != "$(( $(bytes "$F") + fark ))" ] || ! hepsi_yeni "$T"; then
  rm -f "$T"; say "HATA: yeni app.js dogrulanamadi (bayt farki/blok); dokunulmadi"; exit 2; fi
mkdir -p "$BAK" && cp -p "$F" "$BAK/app.js" && same "$F" "$BAK/app.js" || { rm -f "$T"; say "HATA: yedek alinamadi ($BAK); dokunulmadi"; exit 2; }
sum=$(cksum < "$T"); chmod "$(stat -c %a "$F")" "$T" 2>/dev/null
if mv -f "$T" "$F" && [ "$(cksum < "$F")" = "$sum" ] && hepsi_yeni "$F"; then say "app.js gelismis moda gecirildi (+$fark bayt; yedek: $BAK/app.js)"; exit 0; fi
say "HATA: mv sonrasi dogrulama basarisiz, yedek geri konuyor"; cp -p "$BAK/app.js" "$F"; exit 2
