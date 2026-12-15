#!/bin/bash
# Sitemap yamasını YALNIZCA BİR KEZ çalıştırır. Tekrar için: $HOME/.sitemap-eklendi dosyasını silin.
MARK="$HOME/.sitemap-eklendi"
if [ -f "$MARK" ]; then echo "Sitemap zaten eklendi, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 0
if /bin/bash ./sitemap-ekle.sh "$HOME/public_html"; then date > "$MARK"; fi
exit 0
