#!/bin/bash
# Menüye "Turlar" bağlantısı ekler (Blog bağlantısının hemen arkasına). Yedek alır, aynı sayfaya iki kez eklemez.
# Kullanım: turlar-menu-ekle.sh <site_kökü>   Çıkış kodu: 0 = en az 1 sayfa değişti, 2 = hiçbiri değişmedi
ROOT="${1:?site kökü gerekli}"
LOG="$HOME/blog-menu-gunluk.txt"
STAMP=$(date +%Y%m%d-%H%M%S)
BAK="$HOME/yedek-turlar-menu-$STAMP"
{
echo "=== TURLAR $STAMP ROOT=$ROOT perl: $(command -v perl || echo YOK)"
total=0; changed=0; has=0; nomatch=0
LIST="$HOME/.turlar-menu-liste.$$"
find -L "$ROOT" -name '*.html' -type f > "$LIST"
while IFS= read -r f; do
  total=$((total+1))
  case "$f" in "$ROOT"/blog/*|"$ROOT"/en/blog/*|"$ROOT"/de/blog/*|"$ROOT"/ru/blog/*|"$ROOT"/turlar/*|"$ROOT"/en/tours/*|"$ROOT"/de/touren/*|"$ROOT"/ru/tury/*|"$ROOT"/veri/*|"$ROOT"/veri-harita/*|"$ROOT"/app/*) continue;; esac
  if grep -qE '<a href="/(turlar|en/tours|de/touren|ru/tury)/">' "$f"; then has=$((has+1)); continue; fi
  grep -qE '^ *<a href="/(en/|de/|ru/)?blog/">[^<]*</a>[[:space:]]*$' "$f" || { nomatch=$((nomatch+1)); continue; }
  rel="${f#$ROOT/}"; mkdir -p "$BAK/$(dirname "$rel")"; cp -p "$f" "$BAK/$rel"
  perl -CSD -Mutf8 -i -pe '
    if (m{^( *)<a href="/((?:en|de|ru)/)?blog/">[^<]*</a>(\r?)$}) {
      my ($sp,$p,$cr) = ($1, $2 // "", $3);
      my ($u,$t) = ($p eq "en/") ? ("en/tours/","Tours") : ($p eq "de/") ? ("de/touren/","Touren") : ($p eq "ru/") ? ("ru/tury/","Туры") : ("turlar/","Turlar");
      $_ .= "${sp}<a href=\"/${u}\">$t</a>${cr}\n";
    }' "$f" && changed=$((changed+1))
done < "$LIST"
rm -f "$LIST"
echo "bulunan html: $total, eklendi: $changed, zaten var: $has, blog satiri bulunamadi: $nomatch, yedek: $BAK"
echo "$changed" > "$HOME/.turlar-menu-sayi"
} >> "$LOG" 2>&1
tail -n 3 "$LOG"
[ "$(cat "$HOME/.turlar-menu-sayi" 2>/dev/null)" -gt 0 ] 2>/dev/null && exit 0 || exit 2
