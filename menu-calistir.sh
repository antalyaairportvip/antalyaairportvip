#!/bin/bash
# Menü ekleme betiğini çalıştırır; işaret dosyası YALNIZCA en az 1 sayfa değiştiyse oluşturulur.
# Tekrar çalıştırmak için: $HOME/.blog-menu-eklendi-v2 dosyasını silin. Günlük: $HOME/blog-menu-gunluk.txt
MARK="$HOME/.blog-menu-eklendi-v2"
if [ -f "$MARK" ]; then echo "Menu zaten eklendi, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 0
if /bin/bash ./menu-ekle.sh "$HOME/public_html"; then date > "$MARK"; fi
exit 0
