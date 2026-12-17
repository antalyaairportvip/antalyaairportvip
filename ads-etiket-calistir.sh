#!/bin/bash
# Google Ads etiketlerini (ads-etiket-ekle.sh) YALNIZCA BIR KEZ ekler. Isaret $HOME/.ads-etiket-eklendi YALNIZCA betik 0 doner VE
# data.js'te uc etiket diskte gorulurse konur. Her durumda cikis 0 (deploy kirilmaz).
# Tekrar icin: $HOME/.ads-etiket-eklendi dosyasini silin (etiketler zaten varsa betik dosyaya dokunmaz).
MARK="$HOME/.ads-etiket-eklendi"
F="$HOME/public_html/assets/data.js"
LOG="$HOME/blog-menu-gunluk.txt"
if [ -f "$MARK" ]; then echo "Ads etiketleri zaten ekli, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 0
/bin/bash ./ads-etiket-ekle.sh "$HOME/public_html"; rc=$?
ok=1
grep -qF '"wa": "F5NgCJHFjs4dENjT46xF"' "$F" 2>/dev/null || ok=0
grep -qF '"tg": "pgIOCIP-j84dENjT46xF"' "$F" 2>/dev/null || ok=0
grep -qF '"tel": "MzdBCP7ejs4dENjT46xF"' "$F" 2>/dev/null || ok=0
if [ "$rc" -eq 0 ] && [ "$ok" -eq 1 ]; then date > "$MARK"; m="isaret kondu ($MARK)"
else m="isaret KONMADI (betik kodu $rc, bagimsiz denetim $ok) - sonraki deploy'da yeniden denenecek"; fi
echo "$(date '+%F %T') ads-etiket-calistir: $m" >> "$LOG" 2>/dev/null; echo "ads-etiket-calistir: $m"
exit 0
