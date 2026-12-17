#!/bin/bash
# Mobil uygulama: app/index.html icine canonical satiri (https://antalyaairportvip.com/app/); ?yukle=1 gibi adresler kopya sayilmaz. sw.js surumu +1.
# satir-ekle.sh'i YALNIZCA BIR KEZ calistirir; isaret $HOME/.app-canonical-eklendi yalnizca betik 0 donerse konur. Her durumda cikis 0.
# Yedek: ~/yedek-app-canonical-TARIH. Tekrar icin isaret dosyasini silin.
MARK="$HOME/.app-canonical-eklendi"; PUB="$HOME/public_html"; LOG="$HOME/blog-menu-gunluk.txt"
if [ -f "$MARK" ]; then echo "app-canonical zaten eklendi, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 0
/bin/bash ./satir-ekle.sh "$PUB/app/index.html" "$PWD/app-canonical/capa.txt" "$PWD/app-canonical/blok.txt" yedek-app-canonical sw; rc=$?
if [ "$rc" -eq 0 ]; then date > "$MARK"; m="isaret kondu ($MARK)"; else m="isaret KONMADI (betik kodu $rc) - sonraki deploy'da yeniden denenecek"; fi
echo "$(date '+%F %T') app-canonical-calistir: $m" >> "$LOG" 2>/dev/null; echo "app-canonical-calistir: $m"
exit 0
