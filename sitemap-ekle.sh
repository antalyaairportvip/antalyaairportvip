#!/bin/bash
# sitemap.xml'e sitemap-eklenecek.txt içindeki YENİ adresleri ekler ve <urlset> satırının ÜSTÜNE yanlışlıkla konmuş <url> satırlarını içeri taşır.
# Yedek alır; var olan adresi iki kez eklemez. Kullanım: sitemap-ekle.sh <site_kökü>   Çıkış: 0 = dosya değişti, 2 = değişmedi
ROOT="${1:?site kökü gerekli}"; SM="$ROOT/sitemap.xml"; SRC="$(dirname "$0")/sitemap-eklenecek.txt"
LOG="$HOME/blog-menu-gunluk.txt"; STAMP=$(date +%Y%m%d-%H%M%S)
{
echo "=== SITEMAP $STAMP SM=$SM"
if [ ! -f "$SM" ] || [ ! -f "$SRC" ] || ! grep -q '</urlset>' "$SM" || ! grep -q '<urlset' "$SM"; then echo "sitemap atlandi (dosya yok ya da beklenen yapi yok)"; echo 0 > "$HOME/.sitemap-sayi"; else
  CLEAN="$HOME/.sitemap-temiz.$$"; STRAY="$HOME/.sitemap-dis.$$"; NEW="$HOME/.sitemap-yeni.$$"; TMP="$HOME/.sitemap-tmp.$$"
  : > "$STRAY"
  # <urlset satirindan ONCE duran <url> satirlarini ayir (yanlis yere konmus)
  awk -v s="$STRAY" 'BEGIN{b=1} /<urlset/{b=0} { if (b && $0 ~ /^<url>.*<\/url>[ \t\r]*$/) print > s; else print }' "$SM" > "$CLEAN"
  cat "$STRAY" > "$NEW"
  while IFS= read -r line; do
    loc=$(echo "$line" | sed -n 's#.*<loc>\([^<]*\)</loc>.*#\1#p'); [ -z "$loc" ] && continue
    grep -qF "<loc>$loc</loc>" "$CLEAN" || grep -qF "<loc>$loc</loc>" "$NEW" || echo "$line" >> "$NEW"
  done < "$SRC"
  n=$(wc -l < "$NEW"); s=$(wc -l < "$STRAY")
  if [ "$n" -gt 0 ] || [ "$s" -gt 0 ]; then
    cp -p "$SM" "$HOME/yedek-sitemap-$STAMP.xml"
    if awk -v f="$NEW" '/<\/urlset>/ && !d { while ((getline l < f) > 0) print l; d=1 } { print }' "$CLEAN" > "$TMP" && grep -q '</urlset>' "$TMP" && cp -p "$TMP" "$SM.yeni" && mv -f "$SM.yeni" "$SM"; then OK=1; else OK=0; rm -f "$SM.yeni"; echo "sitemap YAZILAMADI, dosya degismedi"; fi
  fi
  [ "${OK:-1}" = "1" ] || n=0
  echo "sitemap: eklenen/yerine tasinan adres: $n (dis konmus: $s), yedek: $HOME/yedek-sitemap-$STAMP.xml"; echo "$n" > "$HOME/.sitemap-sayi"
  rm -f "$CLEAN" "$STRAY" "$NEW" "$TMP"
fi
} >> "$LOG" 2>&1
tail -n 2 "$LOG"
[ "$(cat "$HOME/.sitemap-sayi" 2>/dev/null)" -gt 0 ] 2>/dev/null && exit 0 || exit 2
