#!/bin/bash
# Menüye "Blog" bağlantısı ekler. Güvenli: yedek alır, aynı sayfaya iki kez eklemez.
# Kullanım: menu-ekle.sh <site_kökü>   Çıkış kodu: 0 = en az 1 sayfa değişti, 2 = hiçbiri değişmedi
ROOT="${1:?site kökü gerekli}"
LOG="$HOME/blog-menu-gunluk.txt"
STAMP=$(date +%Y%m%d-%H%M%S)
BAK="$HOME/yedek-menu-$STAMP"
{
echo "=== $STAMP ROOT=$ROOT HOME=$HOME"
echo "root gercek yol: $(readlink -f "$ROOT")  perl: $(command -v perl || echo YOK)"
total=0; changed=0; has=0; nomatch=0
LIST="$HOME/.blog-menu-liste.$$"
find -L "$ROOT" -name '*.html' -type f > "$LIST"
while IFS= read -r f; do
  total=$((total+1))
  case "$f" in "$ROOT"/blog/*|"$ROOT"/en/blog/*|"$ROOT"/de/blog/*|"$ROOT"/ru/blog/*|"$ROOT"/veri/*|"$ROOT"/veri-harita/*) continue;; esac
  if grep -qE '<a href="/(en/|de/|ru/)?blog/">' "$f"; then has=$((has+1)); continue; fi
  grep -qE '^ *<a href="/(en/|de/|ru/)?(iletisim|contact|kontakt|kontakty)\.html" data-t="m4"[^>]*>[^<]*</a>[[:space:]]*$' "$f" || { nomatch=$((nomatch+1)); continue; }
  rel="${f#$ROOT/}"; mkdir -p "$BAK/$(dirname "$rel")"; cp -p "$f" "$BAK/$rel"
  perl -i -pe '
    if (m{^( *)<a href="/((?:en|de|ru)/)?(?:iletisim|contact|kontakt|kontakty)\.html" data-t="m4"[^>]*>[^<]*</a>(\r?)$}) {
      my ($sp,$p,$cr) = ($1, $2 // "", $3); my $t = ($p eq "ru/") ? "Блог" : "Blog";
      $_ .= "${sp}<a href=\"/${p}blog/\">$t</a>${cr}\n";
    }' "$f" && changed=$((changed+1))
done < "$LIST"
rm -f "$LIST"
echo "bulunan html: $total, eklendi: $changed, zaten var: $has, menu satiri bulunamadi: $nomatch, yedek: $BAK"
echo "$changed" > "$HOME/.blog-menu-sayi"
} >> "$LOG" 2>&1
tail -n 3 "$LOG"
[ "$(cat "$HOME/.blog-menu-sayi" 2>/dev/null)" -gt 0 ] 2>/dev/null && exit 0 || exit 2
