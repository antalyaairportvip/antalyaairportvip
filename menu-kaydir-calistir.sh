#!/bin/bash
# Ana menudeki "Populer Transferler" acilir listesi: sayfa kaydirilinca kapanir (yalnizca genis ekran duzeni, >=960px).
# satir-ekle.sh'i YALNIZCA BIR KEZ calistirir; isaret $HOME/.menu-kaydir-eklendi yalnizca betik 0 donerse konur. Her durumda cikis 0.
# Yedek: ~/yedek-menu-kaydir-TARIH. Tekrar icin isaret dosyasini silin.
MARK="$HOME/.menu-kaydir-eklendi"; PUB="$HOME/public_html"; LOG="$HOME/blog-menu-gunluk.txt"
if [ -f "$MARK" ]; then echo "menu-kaydir zaten eklendi, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 0
/bin/bash ./satir-ekle.sh "$PUB/assets/app.js" "$PWD/menu-kaydir/capa.txt" "$PWD/menu-kaydir/blok.txt" yedek-menu-kaydir; rc=$?
if [ "$rc" -eq 0 ]; then date > "$MARK"; m="isaret kondu ($MARK)"; else m="isaret KONMADI (betik kodu $rc) - sonraki deploy'da yeniden denenecek"; fi
echo "$(date '+%F %T') menu-kaydir-calistir: $m" >> "$LOG" 2>/dev/null; echo "menu-kaydir-calistir: $m"
exit 0
