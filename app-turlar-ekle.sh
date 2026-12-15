#!/bin/bash
# Mobil uygulama (/app/) menüsüne "Turlar" ekler (Blog'un arkasına). Yedek alır, aynı değişikliği ikinci kez yapmaz.
# Kullanım: app-turlar-ekle.sh <site_kökü>   Çıkış kodu: 0 = en az 1 dosya değişti, 2 = hiçbiri değişmedi
ROOT="${1:?site kökü gerekli}"
APP="$ROOT/app"
LOG="$HOME/blog-menu-gunluk.txt"
STAMP=$(date +%Y%m%d-%H%M%S)
BAK="$HOME/yedek-app-turlar-$STAMP"
changed=0
yedekle() { mkdir -p "$BAK"; cp -p "$1" "$BAK/$(basename "$1")"; }
{
echo "=== APP-TURLAR $STAMP APP=$APP perl: $(command -v perl || echo YOK)"
F="$APP/app.js"
if [ -f "$F" ] && ! grep -q '"/turlar/"\]' "$F" && grep -q '"/blog/"\]' "$F"; then
  yedekle "$F"
  perl -i -pe 's{"/blog/"\]}{"/blog/","/turlar/"]}; s{"/en/blog/"\]}{"/en/blog/","/en/tours/"]}; s{"/de/blog/"\]}{"/de/blog/","/de/touren/"]}; s{"/ru/blog/"\]}{"/ru/blog/","/ru/tury/"]}' "$F" && changed=$((changed+1)) && echo "app.js guncellendi"
else echo "app.js atlandi (zaten var ya da beklenen satir yok)"; fi
F="$APP/i18n2.js"
if [ -f "$F" ] && ! grep -q 'mn6:' "$F" && grep -q 'mn5:"' "$F"; then
  yedekle "$F"
  perl -CSD -Mutf8 -i -pe '
    my %L = (tr=>"Turlar", en=>"Tours", de=>"Touren", ru=>"Туры", pl=>"Wycieczki", nl=>"Tours", uk=>"Тури", ar=>"جولات", fr=>"Excursions", cs=>"Výlety");
    if (/^([a-z][a-z]):\{/ && exists $L{$1}) { my $k = $1; s{(mn5:"[^"]*",)}{$1 . "mn6:\"" . $L{$k} . "\","}e; }' "$F" && changed=$((changed+1)) && echo "i18n2.js guncellendi ($(grep -o 'mn6:"' "$F" | wc -l) dil)"
else echo "i18n2.js atlandi"; fi
F="$APP/sw.js"
if [ -f "$F" ] && grep -q 'aav-shell-v11"' "$F"; then
  yedekle "$F"
  perl -i -pe 's{aav-shell-v11"}{aav-shell-v12"}' "$F" && changed=$((changed+1)) && echo "sw.js guncellendi"
else echo "sw.js atlandi"; fi
echo "app-turlar: degisen dosya: $changed, yedek: $BAK"
echo "$changed" > "$HOME/.turlar-app-sayi"
} >> "$LOG" 2>&1
tail -n 5 "$LOG"
[ "$(cat "$HOME/.turlar-app-sayi" 2>/dev/null)" -gt 0 ] 2>/dev/null && exit 0 || exit 2
