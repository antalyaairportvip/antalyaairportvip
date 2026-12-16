#!/bin/bash
# Alt metin yamasını YALNIZCA BİR KEZ çalıştırır (işaret dosyası yalnızca değişiklik olursa oluşur).
# Tekrar çalıştırmak için: $HOME/.alt-duzeltildi dosyasını silin (placeholder yoksa hiçbir şey yapmaz). Günlük: $HOME/blog-menu-gunluk.txt
MARK="$HOME/.alt-duzeltildi"
if [ -f "$MARK" ]; then echo "Alt metin duzeltmesi zaten yapildi, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 0
if /bin/bash ./alt-duzelt.sh "$HOME/public_html"; then date > "$MARK"; fi
exit 0
