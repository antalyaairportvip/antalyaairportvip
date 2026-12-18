#!/bin/bash
# Canli siteyi "web sitemiz" parmak iziyle karsilastirir (yalniz okur, hicbir seyi degistirmez).
# Kullanim: bash kaynak/canli-karsilastir.sh [kaynak/canli-durum-2026-12-19.tsv]
# Satir bicimi: HTTPKODU <TAB> md5 <TAB> bayt <TAB> /adres
L="${1:-$(dirname "$0")/canli-durum-2026-12-19.tsv}"; B="https://antalyaairportvip.com"; f=0; n=0; T=$(mktemp)
while IFS=$'\t' read -r kod md5 bayt yol; do
  [ -z "$yol" ] && continue; n=$((n+1))
  yk=$(curl -s -o "$T" -w '%{http_code}' "$B$yol"); ym=$(md5sum < "$T" | cut -c1-32)
  if [ "$ym" != "$md5" ] || [ "$yk" != "$kod" ]; then f=$((f+1)); echo "FARKLI: $yol (kod $kod->$yk, bayt $bayt->$(stat -c %s "$T"))"; fi
done < "$L"
rm -f "$T"; echo "kontrol edilen $n, farkli $f"
