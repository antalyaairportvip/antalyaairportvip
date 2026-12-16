#!/bin/bash
# Alt metin yamasını (v2) YALNIZCA BİR KEZ çalıştırır. Eski işaret ($HOME/.alt-duzeltildi, v1) dikkate ALINMAZ:
# v1 "değişti" dediği hâlde dosyalara yazmamıştı. Yeni işaret $HOME/.alt-duzeltildi-v2 YALNIZCA son bağımsız
# denetimde $HOME/public_html altında @@VA içeren .html kalmadıysa konur. Her durumda çıkış 0 (deploy kırılmaz).
# Tekrar çalıştırmak için: $HOME/.alt-duzeltildi-v2 dosyasını silin (placeholder yoksa hiçbir dosyaya dokunmaz).
# Günlük: $HOME/blog-menu-gunluk.txt
MARK="$HOME/.alt-duzeltildi-v2"
PUB="$HOME/public_html"
LOG="$HOME/blog-menu-gunluk.txt"
if [ -f "$MARK" ]; then echo "Alt metin duzeltmesi (v2) zaten yapildi, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 0
/bin/bash ./alt-duzelt.sh "$PUB"; rc=$?
n=$(find -L "$PUB" -name '*.html' -type f -not -path '*/yedek-*' 2>/dev/null | wc -l)
k=$(find -L "$PUB" -name '*.html' -type f -not -path '*/yedek-*' -exec grep -l '@@VA[0-9]@@' {} + 2>/dev/null | wc -l)
if [ "$rc" -eq 0 ] && [ "$n" -gt 0 ] && [ "$k" -eq 0 ]; then
  date > "$MARK"; m="isaret kondu ($MARK)"
else
  m="isaret KONMADI (betik kodu $rc, html: $n, @@VA kalan: $k) - sonraki deploy'da yeniden denenecek"
fi
echo "$(date '+%F %T') alt-calistir v2: $m" >> "$LOG" 2>/dev/null; echo "alt-calistir v2: $m"
exit 0
