#!/bin/bash
# "Web sitemiz" TAM YEDEGI (sahibin istegi 2026-12-18): sitenin bugunku hali tek dosyada.
# Icerik: public_html (tum sayfalar 4 dil, blog, turlar, /app/ mobil uygulama, assets stil/js, resimler, TUM PHP panelleri:
#         yonetim, sofor, surucu, muhasebe, rezervasyon, harita, aav-*.php), aav-veri (ayarlar, tarifeler, kayitlar), kaynak/SITE-DURUMU.md (talimat).
# Cikti: ~/yedek-TAM-site-2026-12-18.tar.gz  (public_html DISINDA, internetten erisilemez; sahibi Dosya Yoneticisi > Indir ile alir).
# Icinde sifre/IBAN/musteri bilgisi VAR: yalniz sahibin bilgisayarinda/Drive'inda saklanir, kimseyle paylasilmaz, GitHub'a konmaz.
# Tek sefer: isaret ~/.site-tam-yedek-20261218-eklendi. Boyut siniri 1500 MB (asarsa yapilmaz). Her durumda cikis 0. Gunluk: ~/blog-menu-gunluk.txt
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"; MARK="$HOME/.site-tam-yedek-20261218-eklendi"; OUT="$HOME/yedek-TAM-site-2026-12-18.tar.gz"
say() { echo "site-tam-yedek: $1"; echo "$(date '+%F %T') site-tam-yedek: $1" >> "$LOG" 2>/dev/null; }
if [ -f "$MARK" ]; then echo "site-tam-yedek zaten alindi, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 0
[ -d "$HOME/public_html" ] && [ -f kaynak/SITE-DURUMU.md ] || { say "HATA: public_html ya da kaynak/SITE-DURUMU.md yok"; exit 0; }
command -v tar >/dev/null 2>&1 || { say "HATA: tar yok"; exit 0; }
VERI=""; [ -d "$HOME/aav-veri" ] && VERI="aav-veri"
KB=$(du -sk "$HOME/public_html" $( [ -n "$VERI" ] && echo "$HOME/$VERI" ) 2>/dev/null | awk '{s+=$1} END {print s+0}')
[ "$KB" -gt 0 ] && [ "$KB" -lt 1536000 ] || { say "HATA: boyut $KB KB (sinir 1500 MB); yedek alinmadi"; exit 0; }
T="$OUT.yapiliyor.$$"; rm -f "$OUT".yapiliyor.* 2>/dev/null
if ! tar -czf "$T" --exclude='*.tar.gz' --exclude='*.zip' --exclude='error_log' -C "$HOME" public_html $VERI -C "$PWD" kaynak/SITE-DURUMU.md 2>"$T.hata"; then
  say "HATA: tar basarisiz ($(head -c 300 "$T.hata" | tr '\n' ' ')); yedek alinmadi"; rm -f "$T" "$T.hata"; exit 0; fi
rm -f "$T.hata"
N=$(tar -tzf "$T" 2>/dev/null | wc -l)
for z in public_html/index.html public_html/yonetim.php public_html/rezervasyon.php public_html/app/index.html public_html/assets/style.css kaynak/SITE-DURUMU.md; do
  tar -tzf "$T" "$z" >/dev/null 2>&1 || { say "HATA: yedekte $z yok; yedek silindi"; rm -f "$T"; exit 0; }; done
chmod 600 "$T"; mv -f "$T" "$OUT" || { rm -f "$T"; say "HATA: yedek yerine konamadi"; exit 0; }
date > "$MARK"; say "tamam: $OUT ($N dosya, $(du -k "$OUT" | cut -f1) KB; veri: ${VERI:-yok}). Dosya Yoneticisi > ana klasor > Indir."
exit 0
