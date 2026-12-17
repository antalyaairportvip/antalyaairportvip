#!/bin/bash
# datajs-surum.sh'i YALNIZCA BIR KEZ calistirir; isaret $HOME/.datajs-surum-eklendi yalnizca betik 0 donerse konur (betik idempotent).
# Her durumda cikis 0. Tekrar icin isaret dosyasini silin. Geri alma: ~/yedek-datajs-surum-TARIH altindaki dosyalari geri kopyalayin.
MARK="$HOME/.datajs-surum-eklendi"; PUB="$HOME/public_html"; LOG="$HOME/blog-menu-gunluk.txt"
if [ -f "$MARK" ]; then echo "data.js surum anahtari zaten yenilendi, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 0
/bin/bash ./datajs-surum.sh "$PUB"; rc=$?
if [ "$rc" -eq 0 ]; then date > "$MARK"; m="isaret kondu ($MARK)"; else m="isaret KONMADI (betik kodu $rc) - sonraki deploy'da yeniden denenecek"; fi
echo "$(date '+%F %T') datajs-surum-calistir: $m" >> "$LOG" 2>/dev/null; echo "datajs-surum-calistir: $m"
exit 0
