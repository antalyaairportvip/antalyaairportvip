#!/bin/bash
# Hakkimizda sayfalarinin (4 dil) sonuna, "Hemen Rezervasyon" bandindan once, 6 alt sayfa + Antalya Otelleri baglanti blogu ekler.
# satir-ekle.sh ile: capa tam 1 kez olmali, yedek ~/yedek-hak-baglanti-TARIH, zaten varsa dokunmaz. Yalniz 4'u de tamamsa isaret dosyasi olusur.
# Tekrar calistirmak icin: $HOME/.hak-baglanti-eklendi silinir. Gunluk: $HOME/blog-menu-gunluk.txt
export LC_ALL=C
MARK="$HOME/.hak-baglanti-eklendi"
if [ -f "$MARK" ]; then echo "Hakkimizda baglantilari zaten yapildi, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 0
P="$HOME/public_html"; ok=0
for x in "tr hakkimizda.html" "en en/about-us.html" "de de/ueber-uns.html" "ru ru/o-nas.html"; do
  l=${x%% *}; f=${x#* }
  /bin/bash ./satir-ekle.sh "$P/$f" hak-baglanti/capa.txt "hak-baglanti/$l.html" yedek-hak-baglanti && ok=$((ok + 1))
done
if [ "$ok" = 4 ]; then date > "$MARK"; fi
exit 0
