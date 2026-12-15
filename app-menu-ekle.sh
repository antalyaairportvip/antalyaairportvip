#!/bin/bash
# Mobil uygulamanın (/app/) menüsüne "Blog" ekler. Yedek alır, aynı değişikliği ikinci kez yapmaz.
# Kullanım: app-menu-ekle.sh <site_kökü>   Çıkış kodu: 0 = en az 1 dosya değişti, 2 = hiçbiri değişmedi
ROOT="${1:?site kökü gerekli}"
APP="$ROOT/app"
LOG="$HOME/blog-menu-gunluk.txt"
STAMP=$(date +%Y%m%d-%H%M%S)
BAK="$HOME/yedek-app-$STAMP"
changed=0
yedekle() { mkdir -p "$BAK"; cp -p "$1" "$BAK/$(basename "$1")"; }
{
echo "=== APP $STAMP APP=$APP perl: $(command -v perl || echo YOK)"
# 1) app.js: her dil listesine blog adresi
F="$APP/app.js"
if [ -f "$F" ] && ! grep -q '"/blog/"\]' "$F" && grep -q '"/iletisim.html"\]' "$F"; then
  yedekle "$F"
  perl -i -pe 's{"/iletisim\.html"\]}{"/iletisim.html","/blog/"]}; s{"/en/contact\.html"\]}{"/en/contact.html","/en/blog/"]}; s{"/de/kontakt\.html"\]}{"/de/kontakt.html","/de/blog/"]}; s{"/ru/kontakty\.html"\]}{"/ru/kontakty.html","/ru/blog/"]}' "$F" && changed=$((changed+1)) && echo "app.js guncellendi"
else echo "app.js atlandi (zaten var ya da beklenen satir yok)"; fi
# 2) i18n2.js: 10 dilde mn5 etiketi (mn4'ten sonra)
F="$APP/i18n2.js"
if [ -f "$F" ] && ! grep -q 'mn5:' "$F" && grep -q 'mn4:"' "$F"; then
  yedekle "$F"
  perl -CSD -Mutf8 -i -pe 's{(mn4:"([^"]*)",)}{ my ($all,$v) = ($1,$2); my $l = ($v =~ /^Контакт/) ? "Блог" : ($v eq "اتصل بنا") ? "المدونة" : "Blog"; $all."mn5:\"$l\"," }ge' "$F" && changed=$((changed+1)) && echo "i18n2.js guncellendi ($(grep -o 'mn5:"' "$F" | wc -l) dil)"
else echo "i18n2.js atlandi"; fi
# 3) sw.js: önbellek sürümü
F="$APP/sw.js"
if [ -f "$F" ] && grep -q 'aav-shell-v10"' "$F"; then
  yedekle "$F"
  perl -i -pe 's{aav-shell-v10"}{aav-shell-v11"}' "$F" && changed=$((changed+1)) && echo "sw.js guncellendi"
else echo "sw.js atlandi"; fi
echo "app: degisen dosya: $changed, yedek: $BAK"
echo "$changed" > "$HOME/.blog-app-sayi"
} >> "$LOG" 2>&1
tail -n 5 "$LOG"
[ "$(cat "$HOME/.blog-app-sayi" 2>/dev/null)" -gt 0 ] 2>/dev/null && exit 0 || exit 2
