#!/bin/bash
# 404 yapilandirmasini YALNIZCA BIR KEZ ekler. Tekrar icin: $HOME/.hata404-eklendi dosyasini silin.
MARK="$HOME/.hata404-eklendi"
if [ -f "$MARK" ]; then echo "404 zaten ayarli, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 0
if /bin/bash ./hata404-ekle.sh "$HOME/public_html"; then date > "$MARK"; fi
exit 0
