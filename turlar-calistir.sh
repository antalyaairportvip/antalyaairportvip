#!/bin/bash
# Turlar menüsü yamasını YALNIZCA BİR KEZ çalıştırır (işaret dosyası yalnızca değişiklik olursa oluşur).
# Tekrar çalıştırmak için: $HOME/.turlar-menu-eklendi dosyasını silin. Günlük: $HOME/blog-menu-gunluk.txt
MARK="$HOME/.turlar-menu-eklendi"
if [ -f "$MARK" ]; then echo "Turlar menusu zaten eklendi, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 0
if /bin/bash ./turlar-menu-ekle.sh "$HOME/public_html"; then date > "$MARK"; fi
exit 0
