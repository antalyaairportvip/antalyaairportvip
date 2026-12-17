#!/bin/bash
# public_html/assets/data.js icindeki Google Ads donusum etiketlerinden BOS olan uc tanesini doldurur (yedekli, idempotent, atomik):
#   "wa": ""  -> WhatsApp tiklamasi   "tg": "" -> Telegram tiklamasi   "tel": "" -> Telefon tiklamasi
# Baska hicbir satira dokunmaz ("book" ve "mail" degismez). Her desen dosyada TAM BIR KEZ bulunmazsa dokunmaz.
# Geri alma: ~/yedek-ads-etiket-TARIH/data.js dosyasini geri koyun.
# Cikis: 0 = etiketler dosyada (yeni eklendi ya da zaten vardi); 1 = eklenmedi
PUB="${1:-$HOME/public_html}"; F="$PUB/assets/data.js"; LOG="$HOME/blog-menu-gunluk.txt"
say(){ echo "$1"; echo "$(date '+%F %T') ads-etiket: $1" >> "$LOG" 2>/dev/null; }
WA='F5NgCJHFjs4dENjT46xF'; TG='pgIOCIP-j84dENjT46xF'; TEL='MzdBCP7ejs4dENjT46xF'
[ -f "$F" ] || { say "data.js bulunamadi, atlandi (dokunulmadi)"; exit 1; }
[ -L "$F" ] && { say "data.js symlink, atlandi (dokunulmadi)"; exit 1; }
if grep -qF "\"wa\": \"$WA\"" "$F" && grep -qF "\"tg\": \"$TG\"" "$F" && grep -qF "\"tel\": \"$TEL\"" "$F"; then say "zaten ekli"; exit 0; fi
for k in wa tg tel; do
  c=$(grep -oF "\"$k\": \"\"" "$F" | wc -l)
  [ "$c" -eq 1 ] || { say "\"$k\": \"\" deseni $c kez bulundu (1 bekleniyordu), elle incelenmeli (dokunulmadi)"; exit 1; }
done
grep -qF '"id": "AW-18615953880"' "$F" || { say "Ads kimligi bulunamadi, elle incelenmeli (dokunulmadi)"; exit 1; }
B="$HOME/yedek-ads-etiket-$(date +%Y%m%d-%H%M%S)"; mkdir -p "$B" && cp -p "$F" "$B/data.js" && cmp -s "$F" "$B/data.js" || { say "yedek alinamadi, atlandi"; exit 1; }
T="$F.ads-yeni.$$"; cp -p "$F" "$T" && cmp -s "$F" "$T" || { rm -f "$T"; say "gecici dosya olusmadi"; exit 1; }
sed -i "s/\"wa\": \"\"/\"wa\": \"$WA\"/; s/\"tg\": \"\"/\"tg\": \"$TG\"/; s/\"tel\": \"\"/\"tel\": \"$TEL\"/" "$T"
o=$(wc -c < "$F"); n=$(wc -c < "$T"); d=$(( ${#WA} + ${#TG} + ${#TEL} ))
dl=$(diff "$F" "$T" | grep -c '^[<>]')
if [ "$n" -eq $((o + d)) ] && [ "$dl" -eq 2 ] && grep -qF "\"wa\": \"$WA\"" "$T" && grep -qF "\"tg\": \"$TG\"" "$T" && grep -qF "\"tel\": \"$TEL\"" "$T" \
   && grep -qF '"book": "W1-OCJbF0cYdENjT46xF"' "$T"; then
  s=$(cksum < "$T")
  if mv -f "$T" "$F" && [ "$(cksum < "$F")" = "$s" ]; then say "eklendi (yedek: $B)"; exit 0; fi
  say "HATA: mv sonrasi dogrulama basarisiz, yedek geri konuyor"; cp -p "$B/data.js" "$F"; exit 1
fi
rm -f "$T"; say "yazma kontrolu basarisiz (boyut $o->$n, beklenen +$d; degisen satir $dl), dokunulmadi"; exit 1
