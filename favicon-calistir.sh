#!/bin/bash
# Favicon degisimini (favicon-ekle.sh) YALNIZCA BIR KEZ calistirir. Isaret $HOME/.favicon-eklendi yalnizca betik 0 donerse konur;
# aksi halde sonraki deploy'da yeniden denenir (betik idempotent). Her durumda cikis 0 (deploy kirilmaz).
# Tekrar calistirmak icin: $HOME/.favicon-eklendi dosyasini silin. Gunluk: $HOME/blog-menu-gunluk.txt
# Geri alma: ~/yedek-favicon-TARIH altindaki dosyalari ayni yollara geri kopyalayin.
MARK="$HOME/.favicon-eklendi"
PUB="$HOME/public_html"
LOG="$HOME/blog-menu-gunluk.txt"
if [ -f "$MARK" ]; then echo "Favicon degisimi zaten yapildi, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 0
/bin/bash ./favicon-ekle.sh "$PUB" "$PWD/img/logo/favicon.ico"; rc=$?
if [ "$rc" -eq 0 ]; then date > "$MARK"; m="isaret kondu ($MARK)"
else m="isaret KONMADI (betik kodu $rc) - sonraki deploy'da yeniden denenecek"; fi
echo "$(date '+%F %T') favicon-calistir: $m" >> "$LOG" 2>/dev/null; echo "favicon-calistir: $m"
exit 0
