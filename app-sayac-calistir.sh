#!/bin/bash
# app-sayac-ekle.sh'i YALNIZCA BIR KEZ calistirir; isaret $HOME/.app-sayac-eklendi yalnizca betik 0 donerse konur. Her durumda cikis 0.
# Tekrar icin isaret dosyasini silin. Sayim sonuclari: ~/uygulama-sayac/ozet.txt (cPanel > Dosya Yoneticisi).
MARK="$HOME/.app-sayac-eklendi"; PUB="$HOME/public_html"; LOG="$HOME/blog-menu-gunluk.txt"
if [ -f "$MARK" ]; then echo "Uygulama sayaci zaten eklendi, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 0
/bin/bash ./app-sayac-ekle.sh "$PUB" "$PWD/app-sayac/sayac-blok.txt"; rc=$?
if [ "$rc" -eq 0 ]; then date > "$MARK"; m="isaret kondu ($MARK)"; else m="isaret KONMADI (betik kodu $rc) - sonraki deploy'da yeniden denenecek"; fi
echo "$(date '+%F %T') app-sayac-calistir: $m" >> "$LOG" 2>/dev/null; echo "app-sayac-calistir: $m"
exit 0
