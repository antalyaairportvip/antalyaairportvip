#!/bin/bash
# Otomatik dil secimi Turkce ic sayfalarda da: telefonu/tarayicisi Almanca (Ingilizce, Rusca; diger diller Ingilizce) olan misafir Turkce bir ic sayfaya
# (or. /antalya-havalimani-lara-transfer.html, /blog/, /turlar/...) gelince, sayfada o dil icin <link rel="alternate" hreflang> karsiligi varsa ona gecer.
# Karsiligi olmayan sayfada yonlendirme yok. Ana adres (/) ayni; oturumda tek sefer (lgr), bot istisnasi aynen kalir. Dil dugmesine (a.lg) basilinca
# secim localStorage "lg2"ye kalici yazilir (onceden hic yazilmiyordu; dilSec() hic cagrilmiyor), boylece TR secen misafir sonraki ziyarette de Turkce kalir.
# assets/app.js'te dil-oto/eski.txt -> dil-oto/yeni.txt (dil-oto-ekle.sh). YALNIZCA BIR KEZ calisir; isaret $HOME/.dil-oto-eklendi yalnizca betik 0 donerse konur.
# Her durumda cikis 0. Yedek: ~/yedek-dil-oto-TARIH. Tekrar icin isaret dosyasini silin. Onbellek anahtari dil-oto-surum.sh ile degisir.
MARK="$HOME/.dil-oto-eklendi"; PUB="$HOME/public_html"; LOG="$HOME/blog-menu-gunluk.txt"
if [ -f "$MARK" ]; then echo "dil-oto zaten eklendi, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 0
/bin/bash ./dil-oto-ekle.sh "$PUB/assets/app.js" "$PWD/dil-oto/eski.txt" "$PWD/dil-oto/yeni.txt" yedek-dil-oto; rc=$?
if [ "$rc" -eq 0 ]; then date > "$MARK"; m="isaret kondu ($MARK)"; else m="isaret KONMADI (betik kodu $rc) - sonraki deploy'da yeniden denenecek"; fi
echo "$(date '+%F %T') dil-oto-calistir: $m" >> "$LOG" 2>/dev/null; echo "dil-oto-calistir: $m"
exit 0
