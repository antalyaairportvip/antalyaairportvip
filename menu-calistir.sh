#!/bin/bash
# Menü ekleme betiğini YALNIZCA BİR KEZ çalıştırır.
# Tekrar çalıştırmak için: $HOME/.blog-menu-eklendi dosyasını silin.
MARK="$HOME/.blog-menu-eklendi"
if [ -f "$MARK" ]; then echo "Menu zaten eklendi, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 1
if /bin/bash ./menu-ekle.sh "$HOME/public_html"; then date > "$MARK"; fi
exit 0
