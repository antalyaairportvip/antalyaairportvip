#!/bin/bash
# Yeni duzen alt sayfalari (Rehber > Oteller 13 sayfa + Hakkimizda alt sayfalari 6, x4 dil = 76 adres) sitemap.xml'e BIR KEZ eklenir.
# sitemap-ekle.sh var olan adresi iki kez eklemez, yedek alir (~/yedek-sitemap-TARIH.xml). Tekrar icin: $HOME/.sitemap-yd-eklendi silinir.
MARK="$HOME/.sitemap-yd-eklendi"
if [ -f "$MARK" ]; then echo "sitemap-yd zaten eklendi, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 0
if /bin/bash ./sitemap-ekle.sh "$HOME/public_html"; then date > "$MARK"; fi
exit 0
