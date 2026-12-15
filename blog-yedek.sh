#!/bin/bash
# Dağıtımdan ÖNCE, üzerine yazılacak mevcut blog klasörlerinin ve veri CSV'sinin yedeğini alır (yalnızca bir kez).
# Yedek: $HOME/yedek-blog-TARIH   İşaret: $HOME/.blog-yedek-v2
MARK="$HOME/.blog-yedek-v2"; PUB="$HOME/public_html"
[ -f "$MARK" ] && { echo "Blog yedegi zaten alindi, atlandi."; exit 0; }
STAMP=$(date +%Y%m%d-%H%M%S); BAK="$HOME/yedek-blog-$STAMP"; n=0
for d in blog en/blog de/blog ru/blog veri; do
  if [ -d "$PUB/$d" ]; then mkdir -p "$BAK/$d" && cp -a "$PUB/$d/." "$BAK/$d/" && n=$((n+1)); fi
done
echo "blog yedegi: $n klasor -> $BAK" >> "$HOME/blog-menu-gunluk.txt"
date > "$MARK"
exit 0
