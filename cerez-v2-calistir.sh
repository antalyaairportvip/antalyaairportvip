#!/bin/bash
# cerez-v2-ekle.sh'i (gelismis Consent Mode v2) YALNIZCA BIR KEZ calistirir; isaret $HOME/.cerez-v2-eklendi yalnizca betik 0 donerse konur.
# Her durumda cikis 0. Tekrar icin isaret dosyasini silin. Sayfalardaki app.js ?v= anahtarini bu betik DEGIL, her deploy'da calisan appjs-surum.sh ayarlar.
MARK="$HOME/.cerez-v2-eklendi"; PUB="$HOME/public_html"; LOG="$HOME/blog-menu-gunluk.txt"
if [ -f "$MARK" ]; then echo "Gelismis Consent Mode zaten uygulandi, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 0
/bin/bash ./cerez-v2-ekle.sh "$PUB" "$PWD/cerez-v2"; rc=$?
if [ "$rc" -eq 0 ]; then date > "$MARK"; m="isaret kondu ($MARK)"; else m="isaret KONMADI (betik kodu $rc) - sonraki deploy'da yeniden denenecek"; fi
echo "$(date '+%F %T') cerez-v2-calistir: $m" >> "$LOG" 2>/dev/null; echo "cerez-v2-calistir: $m"
exit 0
