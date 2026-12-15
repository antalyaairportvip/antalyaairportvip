#!/bin/bash
# Menüye "Blog" bağlantısı ekler. Güvenli: yedek alır, aynı sayfaya iki kez eklemez.
# Kullanım: menu-ekle.sh <site_kökü>
ROOT="${1:?site kökü gerekli}"
STAMP=$(date +%Y%m%d-%H%M%S)
BAK="$HOME/yedek-menu-$STAMP"
changed=0; skipped=0
while IFS= read -r f; do
  case "$f" in "$ROOT"/blog/*|"$ROOT"/en/blog/*|"$ROOT"/de/blog/*|"$ROOT"/ru/blog/*|"$ROOT"/veri/*) continue;; esac
  if grep -qE '<a href="/(en/|de/|ru/)?blog/">' "$f"; then skipped=$((skipped+1)); continue; fi
  grep -qE '^      <a href="/(en/|de/|ru/)?(iletisim|contact|kontakt|kontakty)\.html" data-t="m4"[^>]*>[^<]*</a>$' "$f" || { skipped=$((skipped+1)); continue; }
  rel="${f#$ROOT/}"; mkdir -p "$BAK/$(dirname "$rel")"; cp -p "$f" "$BAK/$rel"
  perl -i -pe '
    if (m{^      <a href="/((?:en|de|ru)/)?(?:iletisim|contact|kontakt|kontakty)\.html" data-t="m4"[^>]*>[^<]*</a>$}) {
      my $p = $1 // ""; my $t = ($p eq "ru/") ? "Блог" : "Blog";
      $_ .= "      <a href=\"/${p}blog/\">$t</a>\n";
    }' "$f"
  changed=$((changed+1))
done < <(find "$ROOT" -name '*.html' -type f)
echo "Eklendi: $changed, atlandi: $skipped, yedek: $BAK"
