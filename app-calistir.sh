#!/bin/bash
# Uygulama menüsü yamasını YALNIZCA BİR KEZ çalıştırır (işaret dosyası yalnızca değişiklik olursa oluşur).
# Tekrar çalıştırmak için: $HOME/.blog-app-eklendi dosyasını silin. Günlük: $HOME/blog-menu-gunluk.txt
MARK="$HOME/.blog-app-eklendi"
if [ -f "$MARK" ]; then echo "App menusu zaten eklendi, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 0
if /bin/bash ./app-menu-ekle.sh "$HOME/public_html"; then date > "$MARK"; fi
exit 0
